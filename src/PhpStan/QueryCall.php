<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Silin\MagentoPerfCheck\PhpStan\Rule\ModelLoadInLoopRule;

/**
 * The calls that run one query each, as P-LOOP-01, P-LOOP-09 and P-LOOP-10 define them, without
 * the loop context. P-LOOP-12 uses all three to find methods that query on every call.
 * X-GQL-02 counts more kinds (resolverQuery()).
 */
final class QueryCall
{
    /** Calls that run the query of a collection. */
    public const COLLECTION_QUERIES = ['load', 'getitems', 'getsize', 'getfirstitem', 'getlastitem', 'getdata', 'count', 'toarray', 'getcolumnvalues', 'getallids'];
    private const DB_ADAPTER = 'Magento\Framework\DB\Adapter\AdapterInterface';
    private const ADAPTER_QUERIES = ['query', 'fetchall', 'fetchrow', 'fetchone', 'fetchcol', 'fetchpairs', 'fetchassoc'];
    private const CART_REPOSITORY = 'Magento\Quote\Api\CartRepositoryInterface';
    private const CART_ITEM = 'Magento\Quote\Api\Data\CartItemInterface';
    /** Client type => the methods that send a request and wait for the response. */
    private const HTTP_REQUESTS = [
        'Magento\Framework\HTTP\ClientInterface' => ['get', 'post'],
        'Magento\Framework\HTTP\Adapter\Curl' => ['read', 'multirequest'],
        'Laminas\Http\Client' => ['send', 'dispatch'],
        'GuzzleHttp\ClientInterface' => ['send', 'request'],
        'GuzzleHttp\Client' => ['get', 'head', 'put', 'post', 'patch', 'delete'],
        'Psr\Http\Client\ClientInterface' => ['sendrequest'],
    ];

    private readonly MagentoTypes $types;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->types = new MagentoTypes($reflectionProvider);
    }

    /** P-LOOP-01: the class of a model load() or a repository get()/getById(). */
    public function modelOrRepositoryGet(MethodCall $call, Scope $scope): ?string
    {
        $method = self::method($call);
        if (!in_array($method, ['load', 'get', 'getbyid'], true)) {
            return null;
        }
        $type = $scope->getType($call->var);
        $excluded = $method === 'load' ? ModelLoadInLoopRule::LOAD_WITHOUT_QUERY : ModelLoadInLoopRule::REPOSITORIES_WITHOUT_QUERY;
        foreach ($excluded as $noQuery) {
            if (MagentoTypes::isObjectOf($type, $noQuery)) {
                return null;
            }
        }

        return $method === 'load'
            ? $this->types->subtypeOf($type, MagentoTypes::ABSTRACT_MODEL)
            : $this->types->repository($type);
    }

    /** P-LOOP-09: the class of a repository getList() that takes search criteria. */
    public function repositoryList(MethodCall $call, Scope $scope): ?string
    {
        if (self::method($call) !== 'getlist') {
            return null;
        }
        $type = $scope->getType($call->var);
        $class = $this->types->repository($type);

        return $class !== null && MagentoTypes::takesSearchCriteria($type, $scope) ? $class : null;
    }

    /** P-LOOP-10: the class of a resource model load(). */
    public function resourceLoad(MethodCall $call, Scope $scope): ?string
    {
        return self::method($call) === 'load' ? $this->types->resourceModel($scope->getType($call->var)) : null;
    }

    /** "Class::method()" when the call is any of the three, otherwise null. */
    public function describe(MethodCall $call, Scope $scope): ?string
    {
        $class = $this->modelOrRepositoryGet($call, $scope)
            ?? $this->repositoryList($call, $scope)
            ?? $this->resourceLoad($call, $scope);

        return $class === null ? null : self::label($call, $class);
    }

    /** "Class::method()" for a query call on $class. */
    public static function label(MethodCall $call, string $class): ?string
    {
        return $call->name instanceof Node\Identifier ? $class . '::' . $call->name->toString() . '()' : null;
    }

    /**
     * X-GQL-02: the class of a call that runs a query, also a collection or database adapter fetch.
     * The cart of a cart item is not one: the items of a list share the cart, which the cart query
     * loaded and QuoteRepository keeps by id, so "$cartRepository->get($cartItem->getQuoteId())" queries nothing.
     */
    public function resolverQuery(MethodCall $call, Scope $scope): ?string
    {
        $method = self::method($call);
        if ($method === null || $this->cartOfItem($call, $scope)) {
            return null;
        }
        $type = $scope->getType($call->var);
        $collection = $this->collectionRun($call, $scope);
        if ($collection !== null) {
            return $collection;
        }
        if (in_array($method, self::ADAPTER_QUERIES, true)) {
            return $this->types->subtypeOf($type, self::DB_ADAPTER);
        }
        if ($method === 'load') {
            foreach (ModelLoadInLoopRule::LOAD_WITHOUT_QUERY as $noQuery) {
                if (MagentoTypes::isObjectOf($type, $noQuery)) {
                    return null;
                }
            }

            return $this->types->subtypeOf($type, MagentoTypes::ABSTRACT_MODEL) ?? $this->types->resourceModel($type);
        }
        if (!in_array($method, ['get', 'getbyid', 'getlist'], true)) {
            return null;
        }
        foreach (ModelLoadInLoopRule::REPOSITORIES_WITHOUT_QUERY as $noQuery) {
            if (MagentoTypes::isObjectOf($type, $noQuery)) {
                return null;
            }
        }
        if ($method === 'getlist' && !MagentoTypes::takesSearchCriteria($type, $scope)) {
            return null;
        }

        return $this->types->repository($type);
    }

    /** P-LOOP-13: a fetch*() on the database adapter. query() may also write or change the schema, so it is not one. */
    public function adapterFetch(MethodCall $call, Scope $scope): bool
    {
        return in_array(self::method($call), array_diff(self::ADAPTER_QUERIES, ['query']), true) && $this->onAdapter($call, $scope);
    }

    /** Whether the receiver is the database adapter; getConnection() of a resource model may also return false. */
    public function onAdapter(MethodCall $call, Scope $scope): bool
    {
        return $this->types->subtypeOf($scope->getType($call->var), self::DB_ADAPTER) !== null;
    }

    /** X-GQL-02: the class of a call that makes a synchronous HTTP request. */
    public function httpRequest(MethodCall $call, Scope $scope): ?string
    {
        $method = self::method($call);
        foreach (self::HTTP_REQUESTS as $client => $methods) {
            if (in_array($method, $methods, true)) {
                $class = $this->types->subtypeOf($scope->getType($call->var), $client);
                if ($class !== null) {
                    return $class;
                }
            }
        }

        return null;
    }

    /** The class of a call that runs the query of a database collection. */
    public function collectionRun(MethodCall $call, Scope $scope): ?string
    {
        return in_array(self::method($call), self::COLLECTION_QUERIES, true)
            ? $this->types->subtypeOf($scope->getType($call->var), MagentoTypes::DB_COLLECTION)
            : null;
    }

    /**
     * True when the method makes $collection itself: a method result, `new` or a local variable.
     * A collection loads once, so one held in a property or received as a parameter runs no query
     * on a later call.
     */
    public static function madeHere(Expr $collection, Scope $scope): bool
    {
        while ($collection instanceof Expr\PropertyFetch || $collection instanceof Expr\NullsafePropertyFetch || $collection instanceof Expr\ArrayDimFetch) {
            if (!$collection instanceof Expr\ArrayDimFetch) {
                return false;
            }
            $collection = $collection->var;
        }
        if (!$collection instanceof Expr\Variable) {
            return true;
        }
        foreach ($scope->getFunction()?->getVariants()[0]?->getParameters() ?? [] as $parameter) {
            if ($parameter->getName() === $collection->name) {
                return false;
            }
        }

        return $collection->name !== 'this';
    }

    private function cartOfItem(MethodCall $call, Scope $scope): bool
    {
        $argument = CallArgs::of($call)[0]->value ?? null;

        return self::method($call) === 'get'
            && MagentoTypes::isObjectOf($scope->getType($call->var), self::CART_REPOSITORY)
            && $argument instanceof MethodCall && self::method($argument) === 'getquoteid'
            && MagentoTypes::isObjectOf($scope->getType($argument->var), self::CART_ITEM);
    }

    private static function method(MethodCall $call): ?string
    {
        return $call->name instanceof Node\Identifier ? $call->name->toLowerString() : null;
    }
}
