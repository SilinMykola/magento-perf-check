<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Reflection\ReflectionProvider;
use Silin\MagentoPerfCheck\PhpStan\Rule\LoopCallQueryRule;
use Silin\MagentoPerfCheck\PhpStan\Rule\ResolverQueryRule;

/**
 * For X-GQL-02: a method call where a query of a resolver on a list field would be reported, into a
 * method of another class, with the list field and whether the receiver is a new object (`new` or a
 * `create()` result). A call to the resolver's own class or to another resolver on a list field is left
 * out, since their queries are reported in place, and so is a call that is itself a query, which
 * ResolverQueryRule reports.
 *
 * @implements Collector<Expr\CallLike, array{class: string, method: string, line: int, field: string, perItem: bool, fresh: bool, caller: string}>
 */
final class ResolverCallCollector implements Collector
{
    private readonly QueryCall $queries;

    public function __construct(private readonly ReflectionProvider $reflectionProvider, private readonly ProjectIndexProvider $index)
    {
        $this->queries = new QueryCall($reflectionProvider);
    }

    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): ?array
    {
        if (!($node instanceof Expr\MethodCall || $node instanceof Expr\StaticCall) || !$node->name instanceof Node\Identifier) {
            return null;
        }
        $field = ResolverQueryRule::listField($node, $scope, $this->index);
        if ($field === null || ($node instanceof Expr\MethodCall
            && ($this->queries->resolverQuery($node, $scope) ?? $this->queries->httpRequest($node, $scope)) !== null)
        ) {
            return null;
        }
        $class = LoopCallCollector::receiver($node, $scope, $this->reflectionProvider);
        if ($class === null || !$class->hasMethod($node->name->toString())) {
            return null;
        }
        $method = $class->getMethod($node->name->toString(), $scope);
        $declaring = $method->getDeclaringClass()->getName();
        if ($declaring === $scope->getClassReflection()?->getName() || $this->index->get()->listFieldResolvedBy($declaring) !== null) {
            return null;
        }

        return [
            'class' => $declaring,
            'method' => $method->getName(),
            'line' => $node->getStartLine(),
            'field' => $field,
            'perItem' => $node instanceof Expr\MethodCall && LoopCallCollector::perItem($node),
            'fresh' => $node instanceof Expr\MethodCall && LoopCallCollector::perItem($node, false),
            'caller' => LoopCallQueryRule::key((string) $scope->getClassReflection()?->getName(), (string) $scope->getFunction()?->getName()),
        ];
    }
}
