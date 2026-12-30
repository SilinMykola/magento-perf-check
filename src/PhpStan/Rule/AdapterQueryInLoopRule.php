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
 * P-LOOP-13: a database adapter fetch*() once per item of a loop. P-LOOP-01, P-LOOP-09 and P-LOOP-10
 * see models and repositories only, so the same N+1 written with the adapter went unreported.
 *
 * query() is left out: it also runs DDL and writes, which one statement cannot replace.
 *
 * @implements Rule<MethodCall>
 */
final class AdapterQueryInLoopRule implements Rule
{
    public const ID = 'P-LOOP-13';
    public const IDENTIFIER = 'magentoPerf.loopAdapterQuery';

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
            || !$this->queries->adapterFetch($node, $scope)
            || !AdapterItemLoop::runsPerItem($node, $scope)
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '[%s] %s() on the database adapter is called once per item of a loop: one query per iteration. '
                . 'Fetch the rows of all items before the loop with one IN (...) condition and look them up by key.',
                self::ID,
                $node->name->toString(),
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }
}
