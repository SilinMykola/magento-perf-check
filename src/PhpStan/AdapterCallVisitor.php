<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitorAbstract;

/**
 * Tells P-LOOP-13 and P-LOOP-14 which loops a database adapter call could leave: gives each fetch*(),
 * insert(), update() and delete() call ITEM_LOOPS, the enclosing foreach statements that one statement could replace.
 *
 * One statement can read or write many rows of one table, not of several, so a foreach whose variables,
 * directly or through an assignment in its body, choose the table or the selected columns is left out. So is, for a write, one that reads
 * lastInsertId(): each row needs its own insert. A foreach over batches is left out too, since one statement per batch is
 * the fix: one whose items are the prepared statements, or lists that an "IN (?)" condition takes.
 */
final class AdapterCallVisitor extends NodeVisitorAbstract
{
    /** On a method call: list<Stmt\Foreach_>, innermost last. */
    public const ITEM_LOOPS = 'magentoPerfAdapterItemLoops';

    private const ITERATED = 'magentoPerfAdapterIterated';

    private const FETCHES = ['fetchall', 'fetchrow', 'fetchone', 'fetchcol', 'fetchpairs', 'fetchassoc'];
    private const WRITES = ['insert', 'insertforce', 'update', 'delete'];
    /** Methods of a Select whose first argument is a table. */
    private const TABLE_METHODS = ['from', 'join', 'joininner', 'joinleft', 'joinright', 'joincross', 'joinnatural'];

    /** @var list<Stmt\Foreach_> */
    private array $loops = [];

    /** @var list<Stmt\Foreach_|null> loops whose iterated expression is being visited */
    private array $iterated = [];

    /** @var list<list<Stmt\Foreach_>> the loops around each enclosing function, which its body is not part of */
    private array $outer = [];

    /**
     * @param Node[] $nodes
     */
    public function beforeTraverse(array $nodes): ?array
    {
        $this->loops = [];
        $this->iterated = [];
        $this->outer = [];

        return null;
    }

    public function enterNode(Node $node): ?Node
    {
        if ($node instanceof Stmt\Function_ || $node instanceof Stmt\ClassMethod) {
            $this->outer[] = $this->loops;
            $this->loops = [];
        }
        if ($node instanceof Stmt\Foreach_) {
            $this->loops[] = $node;
            $node->expr->setAttribute(self::ITERATED, true);
        }
        // The iterated expression runs once, before the loop it belongs to.
        if ($node->getAttribute(self::ITERATED) === true) {
            $this->iterated[] = array_pop($this->loops);
        }
        if ($node instanceof Expr\MethodCall && $this->loops !== [] && $node->name instanceof Node\Identifier) {
            $method = $node->name->toLowerString();
            if (in_array($method, [...self::FETCHES, ...self::WRITES], true)) {
                $first = CallArgs::of($node)[0]->value ?? null;
                $node->setAttribute(self::ITEM_LOOPS, array_values(array_filter(
                    // "foreach ($batches as $select)": the statements are prepared, one per batch.
                    $first !== null ? $this->loopsInsideItsBatches($first) : $this->loops,
                    static fn (Stmt\Foreach_ $loop): bool => !self::needsOwnStatement($loop, $node, in_array($method, self::WRITES, true)),
                )));
            }
        }

        return null;
    }

    public function leaveNode(Node $node): ?Node
    {
        if ($node->getAttribute(self::ITERATED) === true) {
            $loop = array_pop($this->iterated);
            if ($loop !== null) {
                $this->loops[] = $loop;
            }
        }
        if ($node instanceof Stmt\Foreach_) {
            array_pop($this->loops);
        }
        if ($node instanceof Stmt\Function_ || $node instanceof Stmt\ClassMethod) {
            $this->loops = array_pop($this->outer) ?? [];
        }

        return null;
    }

    /**
     * The enclosing loops, without the one whose items are the statements and those around it. A loop inside that one
     * runs the same statement again for each of its items.
     *
     * @return list<Stmt\Foreach_>
     */
    private function loopsInsideItsBatches(Expr $statement): array
    {
        for ($i = count($this->loops) - 1; $i >= 0; $i--) {
            if (self::isItem($this->loops[$i], $statement)) {
                return array_slice($this->loops, $i + 1);
            }
        }

        return $this->loops;
    }

    private static function needsOwnStatement(Stmt\Foreach_ $loop, Expr\MethodCall $call, bool $write): bool
    {
        $first = CallArgs::of($call)[0]->value ?? null;
        if ($first === null) {
            return false;
        }
        // Magento's batch helper: "$this->batch->getItems($documents, $this->batchSize)".
        if ($loop->expr instanceof Expr\MethodCall && $loop->expr->name instanceof Node\Identifier
            && $loop->expr->name->toLowerString() === 'getitems' && count(CallArgs::of($loop->expr)) === 2
        ) {
            return true;
        }
        $changing = self::changingVariables($loop);
        if ($write) {
            return self::usesAny($first, $changing) || self::readsNewId($loop) || self::filtersByList($loop, CallArgs::of($call), $changing)
                // delete($table) without a condition empties the table.
                || ($call->name instanceof Node\Identifier && $call->name->toLowerString() === 'delete' && count(CallArgs::of($call)) === 1);
        }
        $statements = [$first];
        if ($first instanceof Expr\Variable) {
            foreach (self::assignments($loop) as $assign) {
                if ($assign->var instanceof Expr\Variable && $assign->var->name === $first->name) {
                    if (self::isItem($loop, $assign->expr)) {
                        return true;
                    }
                    $statements[] = $assign->expr;
                }
            }
            // "$select->from($table)" on a line of its own.
            foreach ((new NodeFinder())->findInstanceOf($loop->stmts, Expr\MethodCall::class) as $chained) {
                if (self::root($chained) === $first->name) {
                    $statements[] = $chained;
                }
            }
        }
        if (self::filtersByList($loop, $statements, $changing)) {
            return true;
        }
        foreach ($statements as $statement) {
            foreach ((new NodeFinder())->findInstanceOf([$statement], Expr\MethodCall::class) as $select) {
                if ($select->name instanceof Node\Identifier && in_array($select->name->toLowerString(), self::TABLE_METHODS, true)
                    && (self::usesAny(CallArgs::of($select)[0]->value ?? null, $changing)
                        // from($table, [$column]) reads another column in each iteration, not another row.
                        || ($select->name->toLowerString() === 'from' && self::usesAny(CallArgs::of($select)[1]->value ?? null, $changing)))
                ) {
                    return true;
                }
            }
            // SQL text with a changing part: which part it is cannot be told, and a value belongs in a bind.
            foreach ((new NodeFinder())->find([$statement], self::isText(...)) as $text) {
                if (self::usesAny($text, $changing)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function isItem(Stmt\Foreach_ $loop, Expr $expr): bool
    {
        return $expr instanceof Expr\Variable && $loop->valueVar instanceof Expr\Variable && $expr->name === $loop->valueVar->name;
    }

    /**
     * Whether the statement filters by a list that the loop gives, "where('id IN (?)', $ids)" or "['id IN (?)' => $ids]":
     * each iteration is a batch already.
     *
     * @param array<Node> $parts
     * @param array<string, true> $changing
     */
    private static function filtersByList(Stmt\Foreach_ $loop, array $parts, array $changing): bool
    {
        $variables = [];
        foreach ($parts as $part) {
            foreach ((new NodeFinder())->findInstanceOf([$part], Expr\Variable::class) as $variable) {
                $variables[is_string($variable->name) ? $variable->name : ''] = true;
            }
        }
        foreach (self::assignments($loop) as $assign) {
            if ($assign->var instanceof Expr\Variable && is_string($assign->var->name) && isset($variables[$assign->var->name])) {
                $parts[] = $assign->expr;
            }
        }
        $isList = static fn (?Node $node): bool => $node !== null && (new NodeFinder())->findFirst(
            [$node],
            static fn (Node $n): bool => $n instanceof Node\Scalar\String_ && preg_match('/\bIN\s*\(\s*[?:]/i', $n->value) === 1,
        ) !== null;

        return (new NodeFinder())->findFirst($parts, static function (Node $node) use ($isList, $changing): bool {
            if ($node instanceof Expr\MethodCall) {
                $args = CallArgs::of($node);

                return $isList($args[0]->value ?? null) && self::usesAny($args[1]->value ?? null, $changing);
            }

            return in_array($node->getType(), ['Expr_ArrayItem', 'ArrayItem'], true)
                && property_exists($node, 'key') && $node->key instanceof Node && $isList($node->key)
                && property_exists($node, 'value') && $node->value instanceof Node && self::usesAny($node->value, $changing);
        }) !== null;
    }

    /** lastInsertId() gives the id of one insert(), so the rows that need it cannot go into one statement. */
    private static function readsNewId(Stmt\Foreach_ $loop): bool
    {
        return (new NodeFinder())->findFirst($loop->stmts, static fn (Node $node): bool => $node instanceof Expr\MethodCall
            && $node->name instanceof Node\Identifier && $node->name->toLowerString() === 'lastinsertid') !== null;
    }

    /** A string with variables in it, a concatenation, or sprintf(), at the place of the SQL itself. */
    private static function isText(Node $node): bool
    {
        return ($node instanceof Expr\BinaryOp\Concat || $node instanceof Expr\FuncCall && $node->name instanceof Node\Name && $node->name->toLowerString() === 'sprintf'
            || in_array($node->getType(), ['Scalar_Encapsed', 'Scalar_InterpolatedString'], true))
            && (new NodeFinder())->findFirst([$node], static fn (Node $n): bool => property_exists($n, 'value') && is_string($n->value)
                && preg_match('/\b(?:from|join|into|update|table)\b/i', $n->value) === 1) !== null;
    }

    /**
     * The variables of the loop and those its body fills from them, by an assignment, "$ids[] = ..." or an inner foreach.
     *
     * @return array<string, true>
     */
    private static function changingVariables(Stmt\Foreach_ $loop): array
    {
        $changing = [];
        foreach ((new NodeFinder())->findInstanceOf(array_filter([$loop->keyVar, $loop->valueVar]), Expr\Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $changing[$variable->name] = true;
            }
        }
        /** @var list<array{Expr, Expr}> $fills target and what it is filled from */
        $fills = [];
        foreach (self::assignments($loop) as $assign) {
            $fills[] = [$assign->var, $assign->expr];
        }
        foreach ((new NodeFinder())->findInstanceOf($loop->stmts, Stmt\Foreach_::class) as $inner) {
            $fills[] = [$inner->valueVar, $inner->expr];
        }
        do {
            $before = count($changing);
            foreach ($fills as [$target, $from]) {
                while ($target instanceof Expr\ArrayDimFetch) {
                    $target = $target->var;
                }
                if ($target instanceof Expr\Variable && is_string($target->name) && self::usesAny($from, $changing)) {
                    $changing[$target->name] = true;
                }
            }
        } while (count($changing) > $before);

        return $changing;
    }

    /**
     * @return list<Expr\Assign>
     */
    private static function assignments(Stmt\Foreach_ $loop): array
    {
        return array_values((new NodeFinder())->findInstanceOf($loop->stmts, Expr\Assign::class));
    }

    /**
     * @param array<string, true> $names
     */
    private static function usesAny(?Node $node, array $names): bool
    {
        return $node !== null && (new NodeFinder())->findFirst(
            [$node],
            static fn (Node $n): bool => $n instanceof Expr\Variable && is_string($n->name) && isset($names[$n->name]),
        ) !== null;
    }

    private static function root(Expr\MethodCall $call): ?string
    {
        $var = $call->var;
        while ($var instanceof Expr\MethodCall) {
            $var = $var->var;
        }

        return $var instanceof Expr\Variable && is_string($var->name) ? $var->name : null;
    }
}
