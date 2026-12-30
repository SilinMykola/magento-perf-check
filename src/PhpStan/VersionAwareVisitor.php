<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks every node of a class that looks at the version it runs on with VERSION_AWARE: it calls class_exists(),
 * interface_exists(), method_exists() or version_compare(), or a method that by its name asks for the version of
 * Magento: versionCompare(), isVersionAtLeast(), getMagentoVersion(), or getVersion() on the product metadata,
 * known by the name of the receiver or because the class names ProductMetadataInterface.
 * Another getVersion() may be that of an API or of the module itself.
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
            $this->classes[] = OwnCode::has($node, self::checksVersion(...))
                || (OwnCode::has($node, self::namesProductMetadata(...)) && OwnCode::has($node, self::callsGetVersion(...)));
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

        if ((!$node instanceof Expr\MethodCall && !$node instanceof Expr\StaticCall) || !$node->name instanceof Node\Identifier) {
            return false;
        }
        $method = $node->name->toString();
        if (stripos($method, 'version') === false) {
            return false;
        }

        return preg_match('/^(?:get|set|load|save|add|create|update)/i', $method) !== 1
            || stripos($method, 'magento') !== false
            || ($node instanceof Expr\MethodCall && self::isProductMetadata($node->var));
    }

    private static function namesProductMetadata(Node $node): bool
    {
        return $node instanceof Node\Name && in_array($node->getLast(), ['ProductMetadataInterface', 'ProductMetadata'], true);
    }

    private static function callsGetVersion(Node $node): bool
    {
        return $node instanceof Expr\MethodCall && $node->name instanceof Node\Identifier && $node->name->toLowerString() === 'getversion';
    }

    /** "$this->productMetadata" or "$this->getProductMetadata()". */
    private static function isProductMetadata(Expr $receiver): bool
    {
        $name = $receiver instanceof Expr\PropertyFetch || $receiver instanceof Expr\MethodCall || $receiver instanceof Expr\Variable ? $receiver->name : null;

        return stripos($name instanceof Node\Identifier ? $name->toString() : (is_string($name) ? $name : ''), 'productmetadata') !== false;
    }
}
