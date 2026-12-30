<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\AdapterItemLoop;
use Silin\MagentoPerfCheck\PhpStan\QueryCall;

/**
 * P-LOOP-14: a database adapter insert(), update() or delete() once per item of a loop, where the
 * adapter has insertMultiple(), insertOnDuplicate() and delete() with an IN condition.
 *
 * @implements Rule<MethodCall>
 */
final class AdapterWriteInLoopRule implements Rule
{
    public const ID = 'P-LOOP-14';
    public const IDENTIFIER = 'magentoPerf.loopAdapterWrite';

    /** Method => the call that writes many rows at once. */
    private const WRITES = [
        'insert' => 'insertMultiple()',
        'insertforce' => 'insertMultiple()',
        'update' => 'insertOnDuplicate(), or one update() with an IN (...) condition when every row gets the same value',
        'delete' => 'one delete() with an IN (...) condition',
    ];

    private readonly QueryCall $queries;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->queries = new QueryCall($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Node\Identifier
            || !isset(self::WRITES[$node->name->toLowerString()])
            || !$this->queries->onAdapter($node, $scope)
            || !AdapterItemLoop::runsPerItem($node, $scope)
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '[%s] %s() on the database adapter is called once per item of a loop: one write per iteration. '
                . 'Collect the rows and write them in batches with %s.',
                self::ID,
                $node->name->toString(),
                self::WRITES[$node->name->toLowerString()],
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }
}
