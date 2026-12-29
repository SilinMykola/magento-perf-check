<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\ConditionalContextVisitor;
use Silin\MagentoPerfCheck\PhpStan\OutsideObjectManager;

/**
 * U-LOG-02: a Monolog handler, formatter or processor whose method takes the record as an array.
 * Monolog 3, which Magento 2.4.8 requires, passes a LogRecord and declares it in the
 * signatures, so PHP cannot load such a class. A named class in an if branch is left out:
 * it is usually one variant behind a version check.
 *
 * @implements Rule<InClassNode>
 */
final class MonologRecordParameterRule implements Rule
{
    public const ID = 'U-LOG-02';
    public const IDENTIFIER = 'magentoPerf.monologRecordParameter';

    /** Interface or base class => the methods whose first parameter became a LogRecord. */
    private const RECORD_METHODS = [
        'Monolog\Handler\HandlerInterface' => ['handle', 'ishandling'],
        'Monolog\Handler\AbstractProcessingHandler' => ['write'],
        'Monolog\Formatter\FormatterInterface' => ['format'],
        'Monolog\Processor\ProcessorInterface' => ['__invoke'],
    ];

    private readonly OutsideObjectManager $outside;

    public function __construct()
    {
        $this->outside = new OutsideObjectManager();
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $declaration = $node->getOriginalNode();
        if (($declaration->getAttribute(ConditionalContextVisitor::IN_CONDITIONAL) === true && !$class->isAnonymous())
            || $this->outside->contains($scope->getFile())
        ) {
            return [];
        }
        $errors = [];
        foreach (self::RECORD_METHODS as $type => $methods) {
            if ($class->getAncestorWithClassName($type) === null) {
                continue;
            }
            foreach ($declaration->getMethods() as $method) {
                $parameter = $method->params[0] ?? null;
                if (!in_array($method->name->toLowerString(), $methods, true)
                    || !$parameter?->type instanceof Identifier || $parameter->type->toLowerString() !== 'array'
                ) {
                    continue;
                }
                $errors[] = RuleErrorBuilder::message(sprintf(
                    '[%s] %s() of %s takes the log record as an array. Magento 2.4.8 requires Monolog 3, which passes a Monolog\LogRecord and '
                    . 'declares it in the parent, so PHP cannot load this class. Declare the parameter as Monolog\LogRecord.',
                    self::ID,
                    $method->name->toString(),
                    $class->isAnonymous() ? 'an anonymous class' : $class->getName(),
                ))->identifier(self::IDENTIFIER)->line($method->getStartLine())->build();
            }
        }

        return $errors;
    }
}
