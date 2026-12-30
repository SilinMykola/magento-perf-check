<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\RemovedLibraries;
use Silin\MagentoPerfCheck\PhpStan\VersionAwareVisitor;

/**
 * U-LIB-01 and U-LIB-02: code that needs a class of a library Magento no longer installs, Zend Framework 1
 * from 2.4.6 and laminas-mail, laminas-mime, laminas-db and others from 2.4.8.
 *
 * Only uses that fail without the class are reported: new, a static call or property, a constant,
 * extends and implements. A catch, an instanceof, ::class, a type declaration and a doc comment do not
 * load the class. A class that checks the version it runs on, as a module for several Magento versions
 * does, is left out (VersionAwareVisitor), and so is code inside class_exists() in a template.
 *
 * @implements Rule<Node>
 */
final class RemovedLibraryClassRule implements Rule
{
    public const ID = 'U-LIB-01';
    public const IDENTIFIER = 'magentoPerf.removedZendClass';
    public const ID_LAMINAS = 'U-LIB-02';
    public const IDENTIFIER_LAMINAS = 'magentoPerf.removedLaminasClass';

    public function __construct(private readonly RemovedLibraries $libraries)
    {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->getAttribute(VersionAwareVisitor::VERSION_AWARE) === true) {
            return [];
        }
        $errors = [];
        foreach (self::neededClasses($node) as $name) {
            $class = $scope->resolveName($name);
            $package = RemovedLibraries::packageOf($class);
            if ($package === null || $scope->isInClassExists($class) || $this->libraries->keptByProject($package)) {
                continue;
            }
            $zend = $package === RemovedLibraries::ZEND;
            $errors[] = RuleErrorBuilder::message(sprintf(
                $zend
                    ? '[%s] %s belongs to Zend Framework 1 (%s), which Magento does not install from 2.4.6, so this code fails with "Class not found". '
                        . 'Use the laminas/* class that replaced it.'
                    : '[%s] %s belongs to %s, which Magento does not install from 2.4.8, so this code fails with "Class not found". '
                        . 'Replace it, or require the package in the composer.json of the module.',
                $zend ? self::ID : self::ID_LAMINAS,
                $class,
                $package,
            ))->identifier($zend ? self::IDENTIFIER : self::IDENTIFIER_LAMINAS)->line($name->getStartLine())->build();
        }

        return $errors;
    }

    /**
     * @return list<Name>
     */
    private static function neededClasses(Node $node): array
    {
        if ($node instanceof Stmt\Class_) {
            return [...($node->extends !== null ? [$node->extends] : []), ...array_values($node->implements)];
        }
        if ($node instanceof Stmt\Interface_) {
            return array_values($node->extends);
        }
        if ($node instanceof Stmt\Enum_) {
            return array_values($node->implements);
        }
        if ($node instanceof Expr\New_ || $node instanceof Expr\StaticCall || $node instanceof Expr\StaticPropertyFetch) {
            return $node->class instanceof Name ? [$node->class] : [];
        }
        if ($node instanceof Expr\ClassConstFetch && $node->class instanceof Name
            && !($node->name instanceof Node\Identifier && $node->name->toLowerString() === 'class')
        ) {
            return [$node->class];
        }

        return [];
    }
}
