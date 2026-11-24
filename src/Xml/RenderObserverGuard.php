<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Xml;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use Silin\MagentoPerfCheck\PhpStan\CallArgs;

/**
 * Whether the execute() of an observer on a per-block render event checks first which
 * element or block it got, so that every other element costs one call and one comparison.
 */
final class RenderObserverGuard
{
    /** Calls (lowercase) whose result names the element or block being rendered. */
    private const NAME_CALLS = ['getelementname', 'getnameinlayout'];

    /** Classes (lowercase) that every block is an instance of. */
    private const ANY_BLOCK = [
        'magento\\framework\\view\\element\\abstractblock',
        'magento\\framework\\view\\element\\blockinterface',
        'magento\\framework\\view\\element\\template',
        'magento\\framework\\dataobject',
        'magento\\backend\\block\\abstractblock',
        'magento\\backend\\block\\template',
    ];

    /**
     * @param string $class the observer class, whose execute() is read from the file
     */
    public static function checksElementFirst(string $classFile, string $class): bool
    {
        $code = is_file($classFile) ? @file_get_contents($classFile) : false;
        if ($code === false) {
            return false;
        }
        try {
            $statements = self::parser()->parse($code) ?? [];
        } catch (Error) {
            return false;
        }
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $statements = $traverser->traverse($statements);

        $class = strtolower(ltrim($class, '\\'));
        $classNode = (new NodeFinder())->findFirst(
            $statements,
            static fn (Node $node): bool => $node instanceof Stmt\Class_ && $node->namespacedName !== null
                && $node->namespacedName->toLowerString() === $class,
        );
        $execute = $classNode instanceof Stmt\Class_ ? $classNode->getMethod('execute') : null;
        if ($execute === null || $execute->stmts === null || !isset($execute->params[0])
            || !$execute->params[0]->var instanceof Expr\Variable || !is_string($execute->params[0]->var->name)
        ) {
            return false;
        }

        $vars = new RenderObserverVars($execute->params[0]->var->name);
        $body = array_values(array_filter($execute->stmts, static fn (Stmt $s): bool => !$s instanceof Stmt\Nop));
        $first = 0;
        while (isset($body[$first]) && self::readsEventData($body[$first], $vars)) {
            ++$first;
        }
        $check = $body[$first] ?? null;
        if (!$check instanceof Stmt\If_ || $check->elseifs !== [] || $check->else !== null) {
            return false;
        }
        $after = array_slice($body, $first + 1);

        // if (<this element> && ...) { work } return;
        if (self::isElementCheck(self::firstOperand($check->cond, BinaryOp\BooleanAnd::class), $vars)) {
            return array_filter($after, static fn (Stmt $s): bool => !self::isBareReturn($s)) === [];
        }

        // if (<not this element> || ...) { return; } work
        return isset($check->stmts[0])
            && self::isBareReturn($check->stmts[0])
            && self::isNegatedElementCheck(self::firstOperand($check->cond, BinaryOp\BooleanOr::class), $vars);
    }

    /**
     * $event = $observer->getEvent(); $block = $observer->getEvent()->getBlock(); $name = $block->getNameInLayout();
     */
    private static function readsEventData(Stmt $statement, RenderObserverVars $vars): bool
    {
        if (!$statement instanceof Stmt\Expression || !$statement->expr instanceof Expr\Assign
            || !$statement->expr->var instanceof Expr\Variable || !is_string($statement->expr->var->name)
        ) {
            return false;
        }
        $var = $statement->expr->var->name;
        $value = $statement->expr->expr;
        if (self::isGetEvent($value, $vars)) {
            $vars->observers[$var] = true;
        } elseif (self::isName($value, $vars)) {
            $vars->names[$var] = true;
        } elseif (self::isBlockRead($value, $vars)) {
            $vars->blocks[$var] = true;
        } elseif (!self::isGetterOn($value, $vars->observers, $vars)) {
            return false;
        }

        return true;
    }

    /** $observer->getEvent() */
    private static function isGetEvent(Expr $expr, RenderObserverVars $vars): bool
    {
        return $expr instanceof Expr\MethodCall && self::methodName($expr) === 'getevent'
            && !$expr->isFirstClassCallable() && $expr->getArgs() === [] && self::isVar($expr->var, $vars->observers);
    }

    /**
     * A getter with no argument or one string on a variable of $on, or on the event of the
     * observer: $observer->getEvent()->getData('block').
     *
     * @param array<string, true> $on
     */
    private static function isGetterOn(Expr $expr, array $on, RenderObserverVars $vars): bool
    {
        $name = self::methodName($expr);
        if (!$expr instanceof Expr\MethodCall || $name === null || !str_starts_with($name, 'get') || $expr->isFirstClassCallable()) {
            return false;
        }
        $args = CallArgs::of($expr);
        if (count($args) > 1 || (isset($args[0]) && !$args[0]->value instanceof Node\Scalar\String_)) {
            return false;
        }

        return self::isGetEvent($expr->var, $vars) || self::isVar($expr->var, $on);
    }

    /** $observer->getBlock() or $observer->getData('block'), also through getEvent(). */
    private static function isBlockRead(Expr $expr, RenderObserverVars $vars): bool
    {
        if (!$expr instanceof Expr\MethodCall || !self::isGetterOn($expr, $vars->observers, $vars)) {
            return false;
        }
        $args = CallArgs::of($expr);

        return match (self::methodName($expr)) {
            'getblock' => $args === [],
            'getdata' => isset($args[0]) && $args[0]->value instanceof Node\Scalar\String_ && $args[0]->value->value === 'block',
            default => false,
        };
    }

    private static function methodName(Expr $expr): ?string
    {
        return $expr instanceof Expr\MethodCall && $expr->name instanceof Node\Identifier ? $expr->name->toLowerString() : null;
    }

    /**
     * @param array<string, true> $vars
     */
    private static function isVar(Expr $expr, array $vars): bool
    {
        return $expr instanceof Expr\Variable && is_string($expr->name) && isset($vars[$expr->name]);
    }

    /**
     * @param class-string<BinaryOp> $chain
     */
    private static function firstOperand(Expr $condition, string $chain): Expr
    {
        while ($condition instanceof $chain) {
            $condition = $condition->left;
        }

        return $condition;
    }

    private static function isElementCheck(Expr $condition, RenderObserverVars $vars): bool
    {
        if ($condition instanceof Expr\Instanceof_) {
            return $condition->class instanceof Node\Name
                && !in_array($condition->class->toLowerString(), self::ANY_BLOCK, true)
                && (self::isVar($condition->expr, $vars->blocks) || self::isBlockRead($condition->expr, $vars));
        }
        if ($condition instanceof BinaryOp\Identical || $condition instanceof BinaryOp\Equal) {
            return self::comparesNameWithString($condition, $vars);
        }
        if (!$condition instanceof Expr\FuncCall || !$condition->name instanceof Node\Name
            || $condition->name->toLowerString() !== 'in_array'
        ) {
            return false;
        }
        $args = CallArgs::of($condition);

        return isset($args[0], $args[1])
            && self::isName($args[0]->value, $vars)
            && $args[1]->value instanceof Expr\Array_
            && self::isStringList($args[1]->value);
    }

    private static function isStringList(Expr\Array_ $array): bool
    {
        foreach ($array->items as $item) {
            // An item is null only in nikic/php-parser 4, for a skipped list() element.
            if ($item === null || !$item->value instanceof Node\Scalar\String_) { // @phpstan-ignore identical.alwaysFalse
                return false;
            }
        }

        return true;
    }

    private static function isNegatedElementCheck(Expr $condition, RenderObserverVars $vars): bool
    {
        if ($condition instanceof Expr\BooleanNot) {
            return self::isElementCheck($condition->expr, $vars);
        }

        return ($condition instanceof BinaryOp\NotIdentical || $condition instanceof BinaryOp\NotEqual)
            && self::comparesNameWithString($condition, $vars);
    }

    private static function comparesNameWithString(BinaryOp $comparison, RenderObserverVars $vars): bool
    {
        return (self::isName($comparison->left, $vars) && $comparison->right instanceof Node\Scalar\String_)
            || (self::isName($comparison->right, $vars) && $comparison->left instanceof Node\Scalar\String_);
    }

    /** $observer->getElementName(), $block->getNameInLayout(), or a variable assigned from one. */
    private static function isName(Expr $expr, RenderObserverVars $vars): bool
    {
        return self::isVar($expr, $vars->names)
            || (in_array(self::methodName($expr), self::NAME_CALLS, true)
                && self::isGetterOn($expr, $vars->observers + $vars->blocks, $vars));
    }

    /** return; or return $this; */
    private static function isBareReturn(Stmt $statement): bool
    {
        return $statement instanceof Stmt\Return_
            && ($statement->expr === null || ($statement->expr instanceof Expr\Variable && $statement->expr->name === 'this'));
    }

    private static function parser(): Parser
    {
        $factory = new ParserFactory();
        // Always true for the nikic/php-parser 5 this is analysed with, not for 4.
        if (method_exists($factory, 'createForHostVersion')) { // @phpstan-ignore function.alreadyNarrowedType
            return $factory->createForHostVersion();
        }

        // nikic/php-parser 4.
        // @phpstan-ignore classConstant.notFound, method.notFound, return.type
        return $factory->create(ParserFactory::PREFER_PHP7);
    }
}
