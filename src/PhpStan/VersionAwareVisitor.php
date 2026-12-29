<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks every node of a class that looks at the version it runs on with VERSION_AWARE: it calls class_exists(),
 * interface_exists(), method_exists() or version_compare(), or a method with "version" in its name.
 * A module that supports several Magento versions keeps the code of the old ones, often in a method of its own
 * that the check in another method guards, so the whole class counts.
 */
final class VersionAwareVisitor extends NodeVisitorAbstract
{
    public const VERSION_AWARE = 'magentoPerfVersionAware';

    private const CHECKS = ['class_exists', 'interface_exists', 'method_exists', 'version_compare'];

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
            $this->classes[] = (new NodeFinder())->findFirst($node->stmts, self::checksVersion(...)) !== null;
        }
        if (end($this->classes) === true) {
            $node->setAttribute(self::VERSION_AWARE, true);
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

    private static function checksVersion(Node $node): bool
    {
        if ($node instanceof Expr\FuncCall) {
            return $node->name instanceof Node\Name && in_array(strtolower($node->name->getLast()), self::CHECKS, true);
        }

        return ($node instanceof Expr\MethodCall || $node instanceof Expr\StaticCall)
            && $node->name instanceof Node\Identifier && stripos($node->name->toString(), 'version') !== false;
    }
}
