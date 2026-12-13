# graphql-rules Specification

## Purpose
Rules on GraphQL schema files (`.graphqls`) that catch declarations which make GraphQL responses uncacheable.

## Requirements

### Requirement: X-GQL-01 @cache without cacheIdentity
X-GQL-01 SHALL report, as `error`, a field of type `Query` (declared or extended) with a `@cache` directive that has neither a `cacheIdentity` argument nor `cacheable: false`. One such field makes the whole response that contains it uncacheable.

#### Scenario: Missing identity
- **WHEN** `schema.graphqls` declares `extend type Query { promoBanners: [Banner] @cache(cacheTag: "promo") }`
- **THEN** X-GQL-01 reports an error on that field's line

#### Scenario: Identity present
- **WHEN** the field has `@cache(cacheIdentity: "Acme\\Promo\\Model\\Resolver\\Identity")`
- **THEN** X-GQL-01 reports nothing

#### Scenario: Deliberately uncacheable
- **WHEN** the field has `@cache(cacheable: false)`
- **THEN** X-GQL-01 reports nothing

#### Scenario: Non-Query type
- **WHEN** a field of type `Mutation` or of an object type has `@cache` without identity
- **THEN** X-GQL-01 reports nothing

### Requirement: Unparsable schema files
A `.graphqls` file that cannot be parsed SHALL be skipped and recorded as an analysis notice, like unparsable XML.

#### Scenario: Syntax error
- **WHEN** a schema file has a syntax error
- **THEN** the summary counts one analysis notice naming that file

### Requirement: X-GQL-03 cache id factor
X-GQL-03 SHALL report, as `info`, each `<item>` of the `idFactorProviders` argument of `Magento\GraphQlCache\Model\CacheId\CacheIdCalculator` in a `di.xml` outside the `Magento_*` modules, whose factors are needed for correct content.

#### Scenario: Factor added
- **WHEN** `etc/graphql/di.xml` adds a provider to `idFactorProviders`
- **THEN** X-GQL-03 reports an info finding that names the item

#### Scenario: Core factor
- **WHEN** a `Magento_*` module adds a provider to `idFactorProviders`
- **THEN** X-GQL-03 reports nothing

#### Scenario: Same argument on another class
- **WHEN** another class has an `idFactorProviders` argument
- **THEN** X-GQL-03 reports nothing

### Requirement: Magento schema dialect
Schema parsing SHALL accept what Magento's `GraphQlReader` accepts: `/* */` and `//` comments between definitions, and `extends` before a type keyword. Comments inside a definition, which Magento rejects, SHALL be accepted as well, because reporting them is not this tool's job. Line numbers SHALL stay those of the file.

#### Scenario: License block and line comment
- **WHEN** `schema.graphqls` starts with `// @codingStandardsIgnoreFile` and a `/** */` block, and a field below has `@cache` without identity
- **THEN** no `graphql` notice is produced and X-GQL-01 reports the field on its line in the file

#### Scenario: A URL in a description
- **WHEN** a `@doc(description: "see https://example.com/*")` contains comment characters
- **THEN** the description is not changed

### Requirement: X-GQL-02 query in a resolver on a list type
X-GQL-02 SHALL report, as `warning`, a database query made in a class implementing `ResolverInterface` that is the `@resolver` of a field on a type reachable from `Query` or `Mutation` through a list, in any module of the project, also through a virtual type. A type in a list also lists what the fields of its interfaces return. A query is `load()` on a model or a flat or EAV resource model, `get()` or `getById()` on a repository, `getList()` with search criteria on a repository, running a database collection, including `foreach`, and a fetch on a database adapter. `get()` on `Magento\Quote\Api\CartRepositoryInterface` whose argument is `getQuoteId()` of a `Magento\Quote\Api\Data\CartItemInterface` SHALL NOT count: the items of a list in a cart share the cart, which the cart query loaded and `QuoteRepository` keeps by id. It is off by default.

#### Scenario: Field on a core list type
- **WHEN** a module adds `interface ProductInterface { brand: String @resolver(class: "Acme\\Brand") }` and `Brand::resolve()` calls `$this->brandRepository->getById($id)`
- **THEN** X-GQL-02 reports the call

#### Scenario: Collection in a foreach
- **WHEN** such a resolver iterates a database collection with `foreach`
- **THEN** X-GQL-02 reports the `foreach`

#### Scenario: Resolver without a query
- **WHEN** such a resolver only reads `$value`, or calls a method of another service that runs no query
- **THEN** X-GQL-02 reports nothing

#### Scenario: Batch resolver
- **WHEN** the class implements `BatchResolverInterface` or `BatchServiceContractResolverInterface`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Deferred query
- **WHEN** the query is inside a closure or an arrow function, such as one passed to `ValueFactory::create()`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Closure as a loop body
- **WHEN** the query is inside a callback of `array_map()`
- **THEN** X-GQL-02 reports the call

#### Scenario: Constructor
- **WHEN** the query is in the constructor of the resolver
- **THEN** X-GQL-02 reports nothing

#### Scenario: One query, one finding
- **WHEN** a resolver has `foreach ($collection->load() as $row)`
- **THEN** X-GQL-02 reports `load()` and not the `foreach` as well

#### Scenario: Type outside a list
- **WHEN** the field is on a type reached from `Query` only through non-list fields
- **THEN** X-GQL-02 reports nothing

#### Scenario: Interface field used through a list of its implementer
- **WHEN** a field is declared on an interface and only a type implementing it is returned in a list
- **THEN** X-GQL-02 reports queries of its resolver

#### Scenario: Cart of a cart item
- **WHEN** the resolver of a field on cart items calls `$this->cartRepository->get($cartItem->getQuoteId())`
- **THEN** X-GQL-02 reports nothing
- **WHEN** it calls `get()` with an order's quote id, or any other id
- **THEN** X-GQL-02 reports the call

### Requirement: X-GQL-02 query in a method the resolver calls
X-GQL-02 SHALL also report a method call (`->`, `?->` or `::`) made where a query of the resolver would be reported, when the called method is declared in the analyzed code, in a class other than the calling one, and itself runs a query that X-GQL-02 counts. The message SHALL name the called method and that query, with the query's line and file name. The rule SHALL look one call deep.

#### Scenario: Reader with a query
- **WHEN** the resolver of a field on `ProductInterface` returns `$this->reader->read($id)`, and `Reader::read()` runs `fetchOne()` on a database adapter
- **THEN** X-GQL-02 reports the call of `read()` and names `fetchOne()` with its line and `Reader.php`

#### Scenario: Reader that loads through a repository or a collection
- **WHEN** the called method calls `getById()` on a repository, or iterates with `foreach` a database collection it creates through a factory
- **THEN** X-GQL-02 reports the call

#### Scenario: Static and nullsafe calls
- **WHEN** the resolver calls `Reader::read($connection)` or `$this->reader?->read($id)`, and `read()` runs `fetchOne()`
- **THEN** X-GQL-02 reports the call

#### Scenario: Reader without a query
- **WHEN** the called method only formats its argument or reads configuration
- **THEN** X-GQL-02 reports nothing

#### Scenario: Two levels deep
- **WHEN** the called method runs no query itself and calls another method that does
- **THEN** X-GQL-02 reports nothing

#### Scenario: Deferred call
- **WHEN** the call to the reader is inside a closure passed to `ValueFactory::create()`, or in the constructor
- **THEN** X-GQL-02 reports nothing

#### Scenario: Batch resolver calling a reader
- **WHEN** a class implementing `BatchResolverInterface` calls the reader
- **THEN** X-GQL-02 reports nothing

#### Scenario: Method of the resolver itself
- **WHEN** `resolve()` calls a private method of the same resolver class that runs a query
- **THEN** X-GQL-02 reports the query once, where it is, and not the call

#### Scenario: Another resolver on a list field
- **WHEN** `resolve()` calls `resolve()` of another class that the schema names as the resolver of a list field and that runs a query
- **THEN** X-GQL-02 reports the query once, in that class, and not the call

#### Scenario: Concrete repository of the analyzed code
- **WHEN** `resolve()` calls `getById()` on a concrete repository class of the analyzed code whose `getById()` loads a model
- **THEN** X-GQL-02 reports the `getById()` call once, as a query, and does not follow it

#### Scenario: Reader with getList()
- **WHEN** the called method calls `getList()` with search criteria on a repository
- **THEN** X-GQL-02 reports the call

### Requirement: X-GQL-02 called methods it does not follow
X-GQL-02 SHALL NOT follow a call when the receiver is typed with an interface or the method is abstract, when the receiver may be one of several classes, when the method is outside the analyzed paths, or when the method's class is itself the resolver of a list field.

#### Scenario: Reader behind an interface
- **WHEN** the resolver calls `read()` on a property typed with an interface
- **THEN** X-GQL-02 reports nothing

#### Scenario: Abstract method
- **WHEN** the resolver calls `read()` on a property typed with an abstract class whose `read()` is abstract
- **THEN** X-GQL-02 reports nothing

#### Scenario: Receiver of several classes
- **WHEN** the resolver calls `read()` on a property typed `ReaderA|ReaderB`, both concrete classes that query
- **THEN** X-GQL-02 reports nothing

### Requirement: X-GQL-02 queries of a called method that do not count
Of a called method's queries, X-GQL-02 SHALL NOT count those that P-LOOP-12 does not count: a result the method keeps for later calls, unless the receiver is `new` or a `create()` result; a query in a closure the method returns or stores; a query in the fallback of `?:` or `??`. The cart-of-a-cart-item call SHALL NOT count, nor a collection query on a collection read from a property or a parameter.

#### Scenario: Reader that keeps its result per id
- **WHEN** `Reader::read()` returns `$this->notes[$id] ??= $this->connection->fetchOne($select)`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Kept result on a new object
- **WHEN** the resolver calls `$this->readerFactory->create()->read($id)` and `read()` keeps its result in a property
- **THEN** X-GQL-02 reports the call

#### Scenario: Collection kept or passed in
- **WHEN** the called method iterates `$this->collection` or calls `getSize()` on it, or iterates a collection parameter or calls `getItems()` on it
- **THEN** X-GQL-02 reports nothing

#### Scenario: Query in a fallback
- **WHEN** the called method returns `$known ?? $this->connection->fetchOne($select)` with `$known` a parameter
- **THEN** X-GQL-02 reports nothing

#### Scenario: Reader that returns a deferred value
- **WHEN** the called method returns a closure that runs the query
- **THEN** X-GQL-02 reports nothing

#### Scenario: Cart of a cart item in a reader
- **WHEN** the called method runs `$this->cartRepository->get($cartItem->getQuoteId())` on a cart item
- **THEN** X-GQL-02 reports nothing

### Requirement: X-GQL-02 results kept in the object's data
X-GQL-02 SHALL NOT count a query of a called method that runs in the body of an `if` on a key of the object's own data (`_getData()`, `getData()` or `hasData()` with a literal key, directly or through a variable) when that body sets the same key (`setData('key', ...)` or `setKey(...)`). This SHALL hold also when the call is made on an item inside a loop, and SHALL NOT hold for a new object (`new` or a `create()` result), whose data is still empty.

#### Scenario: Product kept in the item's data
- **WHEN** the resolver calls `$item->getProduct()`, and `getProduct()` loads the product only when `$this->_getData('product')` is null and then calls `$this->setProduct($product)`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Product kept in the data of each item in a loop
- **WHEN** the resolver calls `$item->getProduct()` for each `$item` in a loop, and `getProduct()` keeps the product in the item's data as above
- **THEN** X-GQL-02 reports nothing

#### Scenario: Data-kept getter on a new object
- **WHEN** the resolver calls `getProduct()` as above on `new Item(...)`
- **THEN** X-GQL-02 reports the call

#### Scenario: Another key set
- **WHEN** the called method tests `getData('other')` but sets `setData('different', ...)`
- **THEN** X-GQL-02 reports the call

### Requirement: X-GQL-02 results kept by the resolver
X-GQL-02 SHALL NOT report a call whose result the resolver keeps as one value: in the body of an `if` that tests a property and assigns it, or in `$this->property ??= ...`. A value kept per key SHALL still be reported.

#### Scenario: Value kept by the resolver
- **WHEN** `resolve()` runs `if (null === $this->group) { $this->group = $this->reader->read(1); }`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Value kept per id by the resolver
- **WHEN** `resolve()` returns `$this->names[$value['id']] ??= $this->reader->read($value['id'])`, or assigns `$this->names[$id]` inside `if (!isset($this->names[$id]))`
- **THEN** X-GQL-02 reports the call

### Requirement: X-GQL-02 value filled by the parent
X-GQL-02 SHALL NOT report a query, or a call into another class, in `resolve()` after a statement that returns the value array's entry for the field (`$value[$field->getName()]`, with the names of the method's first and fourth parameters) when `isset()` or `array_key_exists()` finds it set.

#### Scenario: Children filled by the parent
- **WHEN** `resolve()` starts with `if (isset($value[$field->getName()])) { return $value[$field->getName()]; }` and runs a query and a reader call after it
- **THEN** X-GQL-02 reports nothing

#### Scenario: Query before the check
- **WHEN** the query runs before that `if`
- **THEN** X-GQL-02 reports it

#### Scenario: Another entry returned
- **WHEN** the `if` tests `$value['other']`, tests another value besides the entry, or returns something else than the entry it tests
- **THEN** X-GQL-02 reports the queries after it

### Requirement: X-GQL-02 HTTP requests per list element
X-GQL-02 SHALL count a synchronous HTTP request wherever it counts a query, in the resolver and in a method it calls, with the same exemptions. The message SHALL say "makes an HTTP request" and "one request per list element".

#### Scenario: Request in the resolver
- **WHEN** the resolver of a field on a type returned inside a list calls `$this->curl->get($url)` on `Magento\Framework\HTTP\Client\Curl`
- **THEN** X-GQL-02 reports the call as an HTTP request

#### Scenario: Request in a called method
- **WHEN** the resolver calls `StockApi::fetch()`, which calls `request()` on `GuzzleHttp\ClientInterface`
- **THEN** X-GQL-02 reports the call into `StockApi::fetch()`, naming the request and its line

#### Scenario: Asynchronous request
- **WHEN** the resolver calls `requestAsync()` on a Guzzle client or `request()` on `Magento\Framework\HTTP\AsyncClientInterface`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Request kept by the called method
- **WHEN** the called method keeps the response per object, as in `$this->stock ??= $this->client->request('GET', $url)`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Not for P-LOOP-12
- **WHEN** a method that makes an HTTP request is called in a loop outside a resolver
- **THEN** P-LOOP-12 reports nothing for it

#### Scenario: Other client methods
- **WHEN** the resolver calls `setHeaders()` or `getBody()` on `Magento\Framework\HTTP\ClientInterface`
- **THEN** X-GQL-02 reports nothing

### Requirement: X-GQL-02 HTTP request calls
A request SHALL be `get()` or `post()` on `Magento\Framework\HTTP\ClientInterface`, `send()` or `dispatch()` on `Laminas\Http\Client`, `send()` or `request()` on `GuzzleHttp\ClientInterface`, a verb method of `GuzzleHttp\Client`, `sendRequest()` on `Psr\Http\Client\ClientInterface`, or `read()` or `multiRequest()` on `Magento\Framework\HTTP\Adapter\Curl`.

#### Scenario: Each client
- **WHEN** a resolver calls each of these
- **THEN** X-GQL-02 reports each call
