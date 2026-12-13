<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use Silin\MagentoPerfCheck\PhpStan\LoopContextVisitor;
use Silin\MagentoPerfCheck\PhpStan\MagentoTypes;
use Silin\MagentoPerfCheck\PhpStan\ProjectIndexProvider;
use Silin\MagentoPerfCheck\PhpStan\PrefilledValueVisitor;
use Silin\MagentoPerfCheck\PhpStan\QueryCall;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * X-GQL-02: a database query in a ResolverInterface resolver of a field on a type returned
 * inside a list runs once per list element. Queries in a closure are deferred, usually
 * so that one query serves all elements, and are left out, unless the closure is itself
 * a loop body. A constructor runs once per request and is left out too.
 *
 * @implements Rule<MethodCall>
 */
final class ResolverQueryRule implements Rule
{
    public const ID = 'X-GQL-02';
    public const IDENTIFIER = 'magentoPerf.resolverQuery';

    private const RESOLVER = 'Magento\Framework\GraphQl\Query\ResolverInterface';
    public const ADVICE = 'Implement BatchResolverInterface, or collect the ids and load them once in a deferred value.';

    private readonly QueryCall $queries;

    public function __construct(ReflectionProvider $reflectionProvider, private readonly ProjectIndexProvider $index)
    {
        $this->queries = new QueryCall($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Node\Identifier) {
            return [];
        }
        $field = self::listField($node, $scope, $this->index);
        if ($field === null) {
            return [];
        }
        $class = $this->queries->resolverQuery($node, $scope);
        $http = $class === null ? $this->queries->httpRequest($node, $scope) : null;
        $queried = $class ?? $http;
        $query = $queried === null ? null : QueryCall::label($node, $queried);

        return $query === null ? [] : [self::error($query, $field, $http !== null)];
    }

    /**
     * The list field whose resolver runs $node once per list element, or null when it runs
     * once per request, as a batch resolver, a deferred closure or a constructor does, or only where
     * the parent did not fill the field.
     */
    public static function listField(Node $node, Scope $scope, ProjectIndexProvider $index): ?string
    {
        $class = $scope->getClassReflection();
        if (!MagentoTypes::implements($class, self::RESOLVER)
            || ($scope->isInAnonymousFunction() && $node->getAttribute(LoopContextVisitor::IN_LOOP) !== true)
            || strtolower((string) $scope->getFunctionName()) === '__construct'
            || $node->getAttribute(PrefilledValueVisitor::AFTER_PREFILLED) === true
        ) {
            return null;
        }

        return $index->get()->listFieldResolvedBy((string) $class?->getName());
    }

    public static function error(string $query, string $field, bool $http = false): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            '[%s] %s %s in the resolver of %s, a field on a type returned inside a list: one %s per list element. %s',
            self::ID,
            $query,
            self::words($http)['does'],
            $field,
            self::words($http)['unit'],
            self::ADVICE,
        ))->identifier(self::IDENTIFIER)->build();
    }

    /**
     * The words of a message for a query or a request.
     *
     * @return array{does: string, runs: string, unit: string}
     */
    public static function words(bool $http): array
    {
        return $http
            ? ['does' => 'makes an HTTP request', 'runs' => 'calls', 'unit' => 'request']
            : ['does' => 'runs a query', 'runs' => 'runs', 'unit' => 'query'];
    }
}
