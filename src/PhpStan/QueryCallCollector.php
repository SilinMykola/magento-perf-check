<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;

/**
 * For P-LOOP-12 and X-GQL-02: a call in a class method that runs one query (QueryCall), with the method
 * it is in. `loop` marks a query P-LOOP-12 counts, `resolver` one X-GQL-02 counts in a called method:
 * there, a collection counts only when the method makes it (QueryCall::madeHere()).
 * `list` marks a getList(), which P-LOOP-09 reports only once per item, not in a paging loop.
 * `http` marks a synchronous HTTP request, which only X-GQL-02 counts.
 * A query in a closure counts only when the closure runs in the method's own loop: a closure that
 * the method returns or stores runs no query when the method is called. A query in the fallback of
 * `?:` or `??` runs only when the value before it is empty, so it does not count either.
 *
 * @implements Collector<MethodCall, array{class: string, method: string, query: string, line: int, file: string, list: bool, loop: bool, resolver: bool, http: bool}>
 */
final class QueryCallCollector implements Collector
{
    private readonly QueryCall $queries;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->queries = new QueryCall($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $method = $scope->getFunction();
        $class = $scope->getClassReflection();
        if (!$method instanceof MethodReflection || $class === null
            || ($scope->isInAnonymousFunction() && $node->getAttribute(LoopContextVisitor::IN_LOOP) !== true)
            || $node->getAttribute(ConditionalContextVisitor::IN_FALLBACK) === true
        ) {
            return null;
        }
        $loopQuery = $this->queries->describe($node, $scope);
        $resolverClass = $this->queries->resolverQuery($node, $scope);
        $http = $loopQuery === null && $resolverClass === null ? $this->queries->httpRequest($node, $scope) : null;
        $queried = $resolverClass ?? $http;
        $query = $loopQuery ?? ($queried === null ? null : QueryCall::label($node, $queried));

        return $query === null ? null : [
            'class' => $class->getName(),
            'method' => $method->getName(),
            'query' => $query,
            'line' => $node->getStartLine(),
            // In a trait, getFile() is the file of the class that uses it.
            'file' => basename($scope->getTraitReflection()?->getFileName() ?? $scope->getFile()),
            'list' => $this->queries->repositoryList($node, $scope) !== null,
            'loop' => $loopQuery !== null,
            'resolver' => $http !== null || ($resolverClass !== null
                && ($this->queries->collectionRun($node, $scope) === null || QueryCall::madeHere($node->var, $scope))),
            'http' => $http !== null,
        ];
    }
}
