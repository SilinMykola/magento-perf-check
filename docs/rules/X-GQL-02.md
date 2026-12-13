# X-GQL-02: database query or HTTP request in a resolver of a field on a type returned inside a list

| | |
|---|---|
| Severity | `warning` |
| Status | experimental, off by default: [calibration round 22](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-22.md) graded 26 findings on the Magento 2.4.9 core, GitHub modules and a private store, 92 % correct, but only 25 % of the correct ones matter in practice |
| Analyzer | PHPStan and the project's `schema.graphqls` files, identifier `magentoPerf.resolverQuery` |

## What it catches

A query made directly in a class that implements `ResolverInterface` and is the `@resolver` of a field on a type reachable from `Query` or `Mutation` through a list. The schemas of all modules count, so a field that a module adds to core's `ProductInterface` is covered.

A query is `load()` on a model or a flat or EAV resource model, `get()` or `getById()` on a repository, `getList()` with search criteria on a repository, running a database collection, including with `foreach`, and a fetch on a database adapter. Store, website and store group repositories read cached configuration and are not reported.

A synchronous HTTP request counts the same way, with the message "makes an HTTP request": `get()` or `post()` on `Magento\Framework\HTTP\ClientInterface` (such as `Magento\Framework\HTTP\Client\Curl`), `read()` or `multiRequest()` on `Magento\Framework\HTTP\Adapter\Curl`, `send()` or `dispatch()` on `Laminas\Http\Client`, `send()` or `request()` on `GuzzleHttp\ClientInterface`, `get()`, `head()`, `put()`, `post()`, `patch()` or `delete()` on `GuzzleHttp\Client`, and `sendRequest()` on `Psr\Http\Client\ClientInterface`. An asynchronous request (`Magento\Framework\HTTP\AsyncClientInterface`, Guzzle's `*Async()` methods) returns a deferred value and is not reported.

A resolver that only reads `$value` or formats it is not reported: most resolvers on list types are like that, and they cost nothing. A query in a constructor or in a closure is not reported either, because it runs once per request or later for all elements. A closure that is a callback of `array_map()` or `array_walk()` runs per element, so it is reported.

`$cartRepository->get($cartItem->getQuoteId())` with a cart item (`Magento\Quote\Api\Data\CartItemInterface`) is not reported: the items of a list in a cart share the cart, which the cart query loaded and `QuoteRepository` keeps by id.

The rule also follows a call from the resolver into a method of another class of the analyzed code, one level deep, and reports the call when that method runs such a query or request, as in `return $this->reader->read($value['entity_id']);` with a `Reader::read()` that runs `fetchOne()`. The call can be `->`, `?->` or `::`. The message names the query and its line in the other file. In the called method, the rule does not count:
- a result the method keeps for later calls, such as `$this->notes[$id] ??= ...`, unless the resolver calls it on a new object, `new` or a `create()` result. This includes a value kept in the object's own data: the body of an `if` on `_getData('product')`, `getData()` or `hasData()` that sets the same key with `setData('product', ...)` or `setProduct(...)`, as `Magento\Quote\Model\Quote\Item\AbstractItem::getProduct()` does, whose product the quote item collection sets for all items at once (seen in Magento 2.4.9, December 2026). This holds also for a call on each item of a loop, though not on a new object, as for `Magento\Wishlist\Model\Item::getProduct()`, whose product `Magento\Wishlist\Model\ResourceModel\Item\Collection::_assignProducts()` sets (seen in Magento 2.4.9, December 2026);
- a query in a closure that the method returns or stores, or in the fallback of `?:` or `??`;
- a collection that the method reads from a property or receives as a parameter: a database collection that is already loaded does not query again (`Magento\Framework\Data\Collection\AbstractDb::load()` returns early when `isLoaded()`, seen in Magento 2.4.9, December 2026). A collection the method makes, through a factory or `new`, counts.

A call whose result the resolver keeps as one value, as in `if (null === $this->groupId) { $this->groupId = $this->getCustomerGroup->execute(...); }` or `$this->groupId ??= ...`, is not reported; one kept per id, `$this->names[$id] ??= ...`, runs once per element and is.

What follows `if (isset($value[$field->getName()])) { return $value[$field->getName()]; }` as a statement of its own in `resolve()`, or the same with `array_key_exists()`, is not reported, queries and calls alike: the parent already filled the field, so it runs only where it did not, as for the root field of core's `CategoryTree`, which also resolves `children`.

It does not follow a call through an interface or to an abstract method, a call whose receiver may be one of several classes, a method outside the analyzed paths, a method of the resolver's own class or of another resolver on a list field (their queries are reported where they are), or a call that is a query itself, such as `getById()` on a concrete repository.

## Why it hurts performance

GraphQL calls a `ResolverInterface` resolver once per element of the list. A field on `ProductInterface` that loads something runs one query per product of every page: 20 products, 20 queries, for each such field. A request to an external service, such as a stock or delivery API, waits for that service once per product, and Adobe notes that such a service can slow down under load.

## Example

Bad:

```php
class Brand implements ResolverInterface
{
    public function resolve(Field $field, $context, ResolveInfo $info, array $value = null, array $args = null)
    {
        return $this->brandRepository->getById($value['brand_id'])->getName();
    }
}
```

Good: implement `BatchResolverInterface`, which receives all requests of the field at once, and load everything with one query. Or add the ids to a shared collector and return a deferred value:

```php
$this->brandCollector->add($value['brand_id']);

return $this->valueFactory->create(fn () => $this->brandCollector->getName($value['brand_id']));
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.resolverQuery (reason)
```

## Known false positives

- A resolver that returns what the parent already set in another shape, such as `$value['children']` with a literal name, is still reported.
- A field the storefront never asks for in a list costs nothing there; the rule sees the schema, not the queries clients send.
- A resolver whose field another module declares again with its own resolver does not run, as `Magento_InventoryGraphQl` does for `stock_status` and `only_x_left_in_stock`; the rule still reports the resolver it replaces.
- A resolver that returns before its query under a setting, such as core's `quantity` under the default `cataloginventory/options/not_available_message`, is still reported.

- A type reachable through a list that in practice is returned one at a time. `StoreConfig` is an example: `availableStores` returns a list of it, but `storeConfig` is the usual query.
- A list that is always short. The rule does not know the size.
- A list that one module adds to a type another module uses for one object. On a project with both ScandiPWA's quote module and Mollie, `[Order]` from the first makes the `Order` resolvers of the second count, although Mollie returns one order.
- A query memoized in a property, such as `$this->rates ??= $this->collection->getItems()`, runs once but is reported. A query memoized per id runs per distinct id, so that finding is correct when ids repeat rarely.
- A private method that a deferred closure calls is treated as an ordinary method, so its queries are reported.
- A resolver on an interface field that a type overrides with its own resolver, when only that type is returned in a list.
- A called method that runs its query only for some arguments, or keeps results in a way the rule does not see as kept, such as in another object, is reported.
- `$this->collection->addFieldToFilter(...)->getItems()` on a collection held in a property counts as a collection the method makes, since the rule does not follow a method result back to the property; so does a property or a closure's `use` variable copied into a local variable first.
- A getter that keeps its value in the object's data in another shape, such as `if ($this->hasData('key')) { return $this->getData('key'); }` before the query, is reported.
- A value kept in the data of another object than `$this`, as `Magento\Bundle\Model\Product\Type::getOptionsCollection()` keeps a bundle's options in the product's data under a key held in a property, is reported (seen in Magento 2.4.9, December 2026).
- A query whose result an earlier step of the request already loaded, such as the rates that `Magento\Quote\Model\Quote\Address::getAllShippingRates()` reads after the cart totals were collected, is reported (seen in Magento 2.4.9, December 2026).
- A query that runs only when the arguments select one variant, as in `Magento\ConfigurableProductGraphQl\Model\Options\Metadata::getAvailableSelections()`, is reported (seen in Magento 2.4.9, December 2026).
- With [P-LOOP-12](P-LOOP-12.md) also enabled, a resolver that calls such a method inside a loop or an `array_map()` callback is reported by both rules.

Not seen, so unreported: a request made through a function, such as `curl_exec()` or `file_get_contents()` on a URL, through `\SoapClient`, or through a payment gateway client; a query two calls deep, a call through an interface, a resolver replaced through a `preference`, a `resolve()` inherited from a parent class the schema does not name, a query after a check of `$value[$field->getName()]` that a resolver writes although no parent fills the field, and a result kept on an object reached from `$value`, such as `$value['model']`, although that object changes per element.

## How to confirm a finding

Run the same listing query twice on a store with a database query log or a profiler that counts SQL statements: once with the field and once without it, for example with `@include(if: $withField)`. Repeat at page sizes 6, 24 and 48. When the field is N+1, the number of SQL statements with the field grows with the page size, and the difference between the two runs grows with it; without the problem, the difference stays the same. For an HTTP request, count the outgoing requests the same way, in the profiler or in the log of the remote service.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: GraphQL resolvers](https://developer.adobe.com/commerce/webapi/graphql/develop/resolvers) | A | "We recommend using batch resolvers for queries because they improve performance"; loading related products per product "would be expensive performance-wise". |
| [Adobe: inventory status checks, development and performance considerations](https://experienceleague.adobe.com/en/docs/commerce-learn/tutorials/orders/checking-inventory-status) | A | "Doing a real-time inventory check to an external system is risky"; asks "What happens to the response time under load". |

Verified 2026-11-07; the inventory page on 2026-12-13.
