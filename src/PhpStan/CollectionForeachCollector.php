<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\Foreach_;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use Silin\MagentoPerfCheck\PhpStan\Rule\ResolverCollectionLoopRule;

/**
 * For X-GQL-02: a foreach over a database collection in a class method, which loads it, in the
 * entry shape of QueryCallCollector, when the method makes the collection (QueryCall::madeHere()).
 * A foreach in a closure counts only when the closure runs in the method's own loop, and a foreach
 * over a collection call that QueryCallCollector records is left out.
 *
 * @implements Collector<Foreach_, array{class: string, method: string, query: string, line: int, file: string, list: bool, loop: bool, resolver: bool, http: bool}>
 */
final class CollectionForeachCollector implements Collector
{
    private readonly MagentoTypes $types;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->types = new MagentoTypes($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return Foreach_::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        $method = $scope->getFunction();
        $class = $scope->getClassReflection();
        if (!$method instanceof MethodReflection || $class === null
            || ($scope->isInAnonymousFunction() && $node->getAttribute(LoopContextVisitor::IN_LOOP) !== true)
            || ResolverCollectionLoopRule::isReportedCall($node->expr)
            || !QueryCall::madeHere($node->expr, $scope)
        ) {
            return null;
        }
        $collection = $this->types->subtypeOf($scope->getType($node->expr), MagentoTypes::DB_COLLECTION);

        return $collection === null ? null : [
            'class' => $class->getName(),
            'method' => $method->getName(),
            'query' => 'foreach over ' . $collection,
            'line' => $node->getStartLine(),
            'file' => basename($scope->getTraitReflection()?->getFileName() ?? $scope->getFile()),
            'list' => false,
            'loop' => false,
            'resolver' => true,
            'http' => false,
        ];
    }
}
