<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks with AFTER_PREFILLED every node of `resolve()` that follows
 * `if (isset($value[$field->getName()])) { return $value[$field->getName()]; }` (or `array_key_exists()`):
 * the parent resolver already filled the field, so what follows runs only where it did not,
 * as for the root field of a resolver that also resolves nested children.
 */
final class PrefilledValueVisitor extends NodeVisitorAbstract
{
    public const AFTER_PREFILLED = 'magentoPerfAfterPrefilled';

    public function enterNode(Node $node): ?Node
    {
        if (!$node instanceof Stmt\ClassMethod || $node->name->toLowerString() !== 'resolve' || $node->stmts === null
            || !isset($node->params[3]) || !$node->params[0]->var instanceof Expr\Variable || !$node->params[3]->var instanceof Expr\Variable
        ) {
            return null;
        }
        $field = $node->params[0]->var->name;
        $value = $node->params[3]->var->name;
        if (!is_string($field) || !is_string($value)) {
            return null;
        }
        $after = false;
        foreach ($node->stmts as $stmt) {
            if ($after) {
                foreach ((new NodeFinder())->find([$stmt], static fn (Node $n): bool => true) as $inner) {
                    $inner->setAttribute(self::AFTER_PREFILLED, true);
                }
            } elseif ($stmt instanceof Stmt\If_ && self::returnsFilled($stmt, $field, $value)) {
                $after = true;
            }
        }

        return null;
    }

    private static function returnsFilled(Stmt\If_ $if, string $field, string $value): bool
    {
        $cond = $if->cond;
        $tested = match (true) {
            $cond instanceof Expr\Isset_ && count($cond->vars) === 1 => $cond->vars[0],
            $cond instanceof Expr\FuncCall && $cond->name instanceof Node\Name && $cond->name->toLowerString() === 'array_key_exists'
                && count($cond->args) === 2 && $cond->args[0] instanceof Node\Arg && $cond->args[1] instanceof Node\Arg
                => new Expr\ArrayDimFetch($cond->args[1]->value, $cond->args[0]->value),
            default => null,
        };

        return $tested !== null && self::isEntry($tested, $field, $value)
            && count($if->stmts) === 1 && $if->stmts[0] instanceof Stmt\Return_
            && $if->stmts[0]->expr !== null && self::isEntry($if->stmts[0]->expr, $field, $value);
    }

    /** Whether $expr is `$value[$field->getName()]`. */
    private static function isEntry(Expr $expr, string $field, string $value): bool
    {
        return $expr instanceof Expr\ArrayDimFetch && $expr->var instanceof Expr\Variable && $expr->var->name === $value
            && $expr->dim instanceof Expr\MethodCall && $expr->dim->var instanceof Expr\Variable && $expr->dim->var->name === $field
            && $expr->dim->name instanceof Node\Identifier && $expr->dim->name->toLowerString() === 'getname';
    }
}
