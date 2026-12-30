<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Searches the code of a class without that of the anonymous classes inside it, which NodeFinder walks too.
 */
final class OwnCode extends NodeVisitorAbstract
{
    private bool $found = false;

    /**
     * @param callable(Node): bool $matches
     */
    private function __construct(private $matches)
    {
    }

    /**
     * @param callable(Node): bool $matches
     */
    public static function has(ClassLike $class, callable $matches): bool
    {
        $visitor = new self($matches);
        $traverser = new NodeTraverser();
        $traverser->addVisitor($visitor);
        $traverser->traverse($class->stmts);

        return $visitor->found;
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof ClassLike) {
            return NodeTraverser::DONT_TRAVERSE_CHILDREN;
        }
        if (($this->matches)($node)) {
            $this->found = true;

            return NodeTraverser::STOP_TRAVERSAL;
        }

        return null;
    }
}
