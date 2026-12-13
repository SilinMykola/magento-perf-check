<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\CollectionForeachCollector;
use Silin\MagentoPerfCheck\PhpStan\QueryCallCollector;
use Silin\MagentoPerfCheck\PhpStan\ResolverCallCollector;

/**
 * X-GQL-02, for a call from a resolver on a list field into a method of another class that runs a
 * query on every call, one level deep. A query whose result the method keeps counts only when the
 * receiver is a new object, as for P-LOOP-12, and so does a call the resolver keeps itself.
 *
 * @implements Rule<CollectedDataNode>
 */
final class ResolverCallQueryRule implements Rule
{
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $kept = LoopCallQueryRule::keptRanges($node, ['kept', 'keptInData']);
        // The code that made the items of a loop set their data too; a new object has nothing kept yet.
        $keptInData = LoopCallQueryRule::keptRanges($node, ['keptInData']);
        // A value kept per key, `$this->names[$id] ??= ...`, still runs once per element.
        $keptByResolver = LoopCallQueryRule::keptRanges($node, ['keptOnce']);
        $queries = [];
        // Keyed by file, so the two lists are read one after the other, not merged.
        foreach ([$node->get(QueryCallCollector::class), $node->get(CollectionForeachCollector::class)] as $files) {
            foreach ($files as $calls) {
                foreach ($calls as $call) {
                    if ($call['resolver']) {
                        $queries[LoopCallQueryRule::key($call['class'], $call['method'])][] = $call;
                    }
                }
            }
        }

        $errors = [];
        foreach ($node->get(ResolverCallCollector::class) as $file => $calls) {
            foreach ($calls as $call) {
                // A call that the resolver itself keeps for later elements, as in `if (null === $this->group) { $this->group = ...; }`.
                if (LoopCallQueryRule::inside($call['line'], $keptByResolver[$call['caller']] ?? [])) {
                    continue;
                }
                $key = LoopCallQueryRule::key($call['class'], $call['method']);
                // The first query by line that runs on every call.
                $query = null;
                foreach ($queries[$key] ?? [] as $candidate) {
                    if (($call['fresh'] || !LoopCallQueryRule::inside($candidate['line'], ($call['perItem'] ? $keptInData : $kept)[$key] ?? []))
                        && ($query === null || $candidate['line'] < $query['line'])
                    ) {
                        $query = $candidate;
                    }
                }
                if ($query === null) {
                    continue;
                }
                $words = ResolverQueryRule::words($query['http']);
                $errors[] = RuleErrorBuilder::message(sprintf(
                    '[%s] %s::%s() %s in the resolver of %s, a field on a type returned inside a list: '
                    . 'it %s %s on line %d of %s, one %s per list element. %s',
                    ResolverQueryRule::ID,
                    $query['class'],
                    $query['method'],
                    $words['does'],
                    $call['field'],
                    $words['runs'],
                    $query['query'],
                    $query['line'],
                    $query['file'],
                    $words['unit'],
                    ResolverQueryRule::ADVICE,
                ))->identifier(ResolverQueryRule::IDENTIFIER)->file($file)->line($call['line'])->build();
            }
        }

        return $errors;
    }
}
