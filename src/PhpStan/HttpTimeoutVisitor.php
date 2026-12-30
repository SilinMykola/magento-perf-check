<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks the method calls of a class that may set the timeout of an HTTP client with MAY_SET_TIMEOUT:
 * it calls setTimeout(), names CURLOPT_TIMEOUT or CURLOPT_TIMEOUT_MS, or passes setOption() or
 * setOptions() something other than a literal, which may hold a timeout. A class that names CURLOPT_FILE
 * counts too: it downloads a file, which may take longer than a short timeout allows.
 *
 * Marks a call on a variable that the function assigned from a method of another object, other than
 * create(), with CLIENT_FROM_ELSEWHERE: that method may set the timeout.
 */
final class HttpTimeoutVisitor extends NodeVisitorAbstract
{
    public const MAY_SET_TIMEOUT = 'magentoPerfMaySetTimeout';

    public const CLIENT_FROM_ELSEWHERE = 'magentoPerfClientFromElsewhere';

    /** @var list<bool> one entry per enclosing class, innermost last */
    private array $classes = [];

    /**
     * @param Node[] $nodes
     */
    public function beforeTraverse(array $nodes): ?array
    {
        $this->classes = [];

        return null;
    }

    public function enterNode(Node $node): ?Node
    {
        if ($node instanceof ClassLike) {
            $this->classes[] = OwnCode::has($node, self::maySetTimeout(...));
        } elseif ($node instanceof ClassMethod) {
            self::markForeignClients($node);
        } elseif ($node instanceof Expr\MethodCall && end($this->classes) === true) {
            $node->setAttribute(self::MAY_SET_TIMEOUT, true);
        }

        return null;
    }

    public function leaveNode(Node $node): ?Node
    {
        if ($node instanceof ClassLike) {
            array_pop($this->classes);
        }

        return null;
    }

    private static function markForeignClients(ClassMethod $method): void
    {
        $foreign = [];
        foreach ((new NodeFinder())->findInstanceOf($method->stmts ?? [], Expr\Assign::class) as $assign) {
            if ($assign->var instanceof Expr\Variable && is_string($assign->var->name)
                && ($assign->expr instanceof Expr\MethodCall || $assign->expr instanceof Expr\NullsafeMethodCall)
                && !($assign->expr->var instanceof Expr\Variable && $assign->expr->var->name === 'this')
                && !($assign->expr->name instanceof Node\Identifier && $assign->expr->name->toLowerString() === 'create')
            ) {
                $foreign[$assign->var->name] = true;
            }
        }
        foreach ($foreign === [] ? [] : (new NodeFinder())->findInstanceOf($method->stmts ?? [], Expr\MethodCall::class) as $call) {
            if ($call->var instanceof Expr\Variable && is_string($call->var->name) && isset($foreign[$call->var->name])) {
                $call->setAttribute(self::CLIENT_FROM_ELSEWHERE, true);
            }
        }
    }

    private static function maySetTimeout(Node $node): bool
    {
        if ($node instanceof Expr\ConstFetch) {
            return in_array(strtoupper($node->name->getLast()), ['CURLOPT_TIMEOUT', 'CURLOPT_TIMEOUT_MS', 'CURLOPT_FILE'], true);
        }
        if ((!$node instanceof Expr\MethodCall && !$node instanceof Expr\NullsafeMethodCall) || !$node->name instanceof Node\Identifier) {
            return false;
        }
        $first = CallArgs::of($node)[0]->value ?? null;

        return match ($node->name->toLowerString()) {
            'settimeout' => true,
            'setoption' => $first !== null && !$first instanceof Expr\ConstFetch && !$first instanceof Node\Scalar,
            'setoptions' => $first !== null && !self::namesItsOptions($first),
            default => false,
        };
    }

    /** An array literal whose keys are all constants or literals: a timeout in it is found by its name. */
    private static function namesItsOptions(Expr $options): bool
    {
        if (!$options instanceof Expr\Array_) {
            return false;
        }
        foreach ($options->items as $item) {
            if ($item->unpack || (!$item->key instanceof Expr\ConstFetch && !$item->key instanceof Node\Scalar)) {
                return false;
            }
        }

        return true;
    }
}
