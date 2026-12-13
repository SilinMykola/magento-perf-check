<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassMethodNode;

/**
 * For P-LOOP-12: the lines of a method whose result the method keeps for later calls, so a query
 * there runs once, not on every call:
 * - the value stored in an element of a property, `$this->cache[$id] = ...` or `self::$cache[$id] ??= ...`;
 * - the value of `$this->product ??= ...`;
 * - the body of an `if` that reads a property and assigns it (a lazy getter);
 * - the value assigned to a property after an `if` on that property that returns early.
 * An append, `$this->log[] = ...`, keeps nothing for a later call.
 * `keptOnce`, for X-GQL-02 only: the ranges of `kept` that keep one value, not one per key
 * (`$this->product ??= ...`, not `$this->products[$id] = ...`).
 * `keptInData`, for X-GQL-02 only: the body of an `if` on a key of the object's own data (`_getData()`,
 * `getData()` or `hasData()` with a literal key, directly or through a variable) that sets that key
 * (`setData('key', ...)` or `setKey(...)`), as Magento's quote and wish list items keep their product.
 *
 * @implements Collector<InClassMethodNode, array{class: string, method: string, kept: list<array{int, int}>, keptOnce: list<array{int, int}>, keptInData: list<array{int, int}>}>
 */
final class MemoizingMethodCollector implements Collector
{
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $scope->getClassReflection();
        $method = $node->getOriginalNode();
        if ($class === null) {
            return null;
        }
        $finder = new NodeFinder();
        $stmts = $method->stmts ?? [];

        $kept = [];
        $keptOnce = [];
        $returnsEarly = [];
        foreach ($finder->findInstanceOf($stmts, Stmt\If_::class) as $if) {
            $read = self::readProperties($if->cond);
            if ($read === [] || $if->stmts === []) {
                continue;
            }
            $assign = $finder->findFirst($if->stmts, static fn (Node $node): bool => $node instanceof Expr\Assign
                && isset($read[(string) self::property($node->var, null)]));
            if ($assign instanceof Expr\Assign) {
                $range = [$if->stmts[0]->getStartLine(), $if->stmts[count($if->stmts) - 1]->getEndLine()];
                $kept[] = $range;
                if (!$assign->var instanceof Expr\ArrayDimFetch) {
                    $keptOnce[] = $range;
                }
            } elseif ($finder->findFirstInstanceOf($if->stmts, Stmt\Return_::class) !== null) {
                $returnsEarly += $read;
            }
        }
        foreach ($finder->find($stmts, static fn (Node $node): bool => $node instanceof Expr\Assign || $node instanceof Expr\AssignOp\Coalesce) as $assign) {
            /** @var Expr\Assign|Expr\AssignOp\Coalesce $assign */
            $target = $assign->var;
            $property = self::property($target, null);
            if ($property === null) {
                continue;
            }
            $keeps = $target instanceof Expr\ArrayDimFetch
                ? $target->dim !== null
                : $assign instanceof Expr\AssignOp\Coalesce || isset($returnsEarly[$property]);
            if ($keeps) {
                $kept[] = [$assign->expr->getStartLine(), $assign->expr->getEndLine()];
                if (!$target instanceof Expr\ArrayDimFetch) {
                    $keptOnce[] = [$assign->expr->getStartLine(), $assign->expr->getEndLine()];
                }
            }
        }

        $keptInData = self::keptInData($finder, $stmts);

        return $kept === [] && $keptInData === []
            ? null
            : ['class' => $class->getName(), 'method' => $method->name->toString(), 'kept' => $kept, 'keptOnce' => $keptOnce, 'keptInData' => $keptInData];
    }

    /**
     * @param array<Node\Stmt> $stmts
     * @return list<array{int, int}>
     */
    private static function keptInData(NodeFinder $finder, array $stmts): array
    {
        // Variables assigned a key of the object's data, such as `$product = $this->_getData('product')`.
        $variables = [];
        foreach ($finder->findInstanceOf($stmts, Expr\Assign::class) as $assign) {
            $key = self::dataKey($assign->expr, ['_getdata', 'getdata']);
            if ($key !== null && $assign->var instanceof Expr\Variable && is_string($assign->var->name)) {
                $variables[$assign->var->name] = $key;
            }
        }
        $kept = [];
        foreach ($finder->findInstanceOf($stmts, Stmt\If_::class) as $if) {
            $read = [];
            foreach ($finder->find($if->cond, static fn (Node $node): bool => true) as $node) {
                $key = $node instanceof Expr\Variable && is_string($node->name) ? $variables[$node->name] ?? null : self::dataKey($node, ['_getdata', 'getdata', 'hasdata']);
                if ($key !== null) {
                    $read[$key] = true;
                }
            }
            $sets = $read !== [] && $if->stmts !== [] && $finder->findFirst($if->stmts, static function (Node $node) use ($read): bool {
                if (!$node instanceof Expr\MethodCall || !$node->var instanceof Expr\Variable || $node->var->name !== 'this' || !$node->name instanceof Node\Identifier) {
                    return false;
                }
                $method = $node->name->toLowerString();
                $key = $method === 'setdata' ? self::dataKey($node, ['setdata']) : null;
                foreach (array_keys($read) as $readKey) {
                    // An array key such as '0' becomes an integer.
                    $readKey = (string) $readKey;
                    if ($key === $readKey || $method === 'set' . str_replace('_', '', strtolower($readKey))) {
                        return true;
                    }
                }

                return false;
            }) !== null;
            if ($sets) {
                $kept[] = [$if->stmts[0]->getStartLine(), $if->stmts[count($if->stmts) - 1]->getEndLine()];
            }
        }

        return $kept;
    }

    /**
     * The literal key of `$this->method('key', ...)` when the method is one of $methods (lower case).
     *
     * @param list<string> $methods
     */
    private static function dataKey(Node $node, array $methods): ?string
    {
        $argument = $node instanceof Expr\MethodCall ? (CallArgs::of($node)[0]->value ?? null) : null;

        return $node instanceof Expr\MethodCall && $node->var instanceof Expr\Variable && $node->var->name === 'this'
            && $node->name instanceof Node\Identifier && in_array($node->name->toLowerString(), $methods, true)
            && $argument instanceof Node\Scalar\String_
            ? $argument->value
            : null;
    }

    /**
     * @return array<string, true> the properties an expression reads
     */
    private static function readProperties(Expr $expr): array
    {
        $read = [];
        foreach ((new NodeFinder())->find($expr, static fn (Node $node): bool => self::property($node, null) !== null) as $fetch) {
            $read[(string) self::property($fetch, null)] = true;
        }

        return $read;
    }

    /**
     * "$name" for `$this->name` and "::name" for `self::$name`, `static::$name` or `$class::$name`, also under
     * array offsets. With a null $class, "::name" for a static property of any class: a value kept there
     * outlives the call all the same.
     */
    public static function property(Node $node, ?string $class): ?string
    {
        while ($node instanceof Expr\ArrayDimFetch) {
            $node = $node->var;
        }
        if ($node instanceof Expr\PropertyFetch && $node->var instanceof Expr\Variable && $node->var->name === 'this'
            && $node->name instanceof Node\Identifier
        ) {
            return $node->name->toString();
        }
        if ($node instanceof Expr\StaticPropertyFetch && $node->name instanceof Node\VarLikeIdentifier
            && ($class === null
                || ($node->class instanceof Node\Name
                    && (in_array($node->class->toLowerString(), ['self', 'static'], true) || self::names($node->class, $class))))
        ) {
            return '::' . $node->name->toString();
        }

        return null;
    }

    /**
     * Whether the name is the class. A name that is not fully qualified, as before PHPStan resolves it, is
     * read in the class's namespace: a file cannot import another class under the name of one it declares.
     */
    private static function names(Node\Name $name, string $class): bool
    {
        $class = ltrim($class, '\\');
        $position = strrpos($class, '\\');
        $written = $name->isFullyQualified() || $position === false ? $name->toString() : substr($class, 0, $position) . '\\' . $name->toString();

        return strcasecmp($written, $class) === 0;
    }
}
