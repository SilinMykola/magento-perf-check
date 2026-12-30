# loop-rules Specification

## Purpose
N+1 rules: catch database work repeated once per iteration of a loop where one batched query would do.

## Requirements

### Requirement: P-LOOP-01 model load or repository get in a loop
P-LOOP-01 SHALL report, in loop context, either:
- A call to `load()` on an object whose type is a subtype of `Magento\Framework\Model\AbstractModel`.
- A call to `get()` or `getById()` on an object whose type is an interface, or implements an interface, whose short name ends with `RepositoryInterface`.

Severity: `error`. The message SHALL name the class and the method.

#### Scenario: Model load in foreach
- **WHEN** `$product->load($id)` is called inside a `foreach` body and `$product` is a `Magento\Catalog\Model\Product`
- **THEN** P-LOOP-01 reports an error

#### Scenario: Repository get in for
- **WHEN** `$this->productRepository->getById($id)` is called inside a `for` body and the property type is `Magento\Catalog\Api\ProductRepositoryInterface`
- **THEN** P-LOOP-01 reports an error

#### Scenario: Repository get inside array_map
- **WHEN** `$this->customerRepository->get($email)` is called inside a closure passed to `array_map`
- **THEN** P-LOOP-01 reports an error

### Requirement: P-LOOP-01 scope
P-LOOP-01 SHALL NOT report:
- The same calls outside loop context, including in the iterable expression of `foreach`.
- `load()` on collections or resource models.
- `get()` on types that are not repositories (for example a config or registry object).
- Receivers whose type PHPStan cannot resolve.
- `load()` on `Magento\Directory\Model\Currency`, which only sets the currency code.
- `get()` or `getById()` on `Magento\Store\Api\StoreRepositoryInterface`, `WebsiteRepositoryInterface` or `GroupRepositoryInterface`, which read cached configuration.
- `get()` or `getById()` on a repository that keeps what it loaded for the rest of the request (`Magento\Catalog\Api\ProductRepositoryInterface`, `CategoryRepositoryInterface`, `ProductAttributeRepositoryInterface`, `Magento\Customer\Api\CustomerRepositoryInterface`, `Magento\Sales\Api\OrderRepositoryInterface`, `Magento\Quote\Api\CartRepositoryInterface`, `Magento\Eav\Api\AttributeRepositoryInterface`), when every argument is a literal, a constant, or a variable that no enclosing loop statement changes: assigns, increments, unsets, iterates, catches, declares `static` or `global`, passes to a function, method or constructor other than `get()`, `getById()` or `load()`, or takes as a closure parameter or by-reference use; the parameters of a callback that an iterating function such as `array_map()` calls SHALL count as changed too. Every variable SHALL count as changed in a loop with a variable variable, `extract()` or `parse_str()`, a call of a callable held in a variable, `include`, `eval`, or a `save()`, `delete()` or `deleteById()` call, and in a function that makes a reference. A fourth argument, `ProductRepository`'s `$forceReload`, SHALL be absent or the literal `false`, and no argument SHALL be passed by name. Such a call queries in the first iteration only.

#### Scenario: Outside a loop
- **WHEN** `$this->productRepository->getById($id)` is called once in a method body without a loop
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Batch fetch before loop
- **WHEN** `foreach ($this->productRepository->getList($criteria)->getItems() as $product)` iterates the result
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Collection load in loop
- **WHEN** `$collection->load()` is called inside a loop
- **THEN** P-LOOP-01 reports nothing (collection rules cover this)

#### Scenario: Non-repository get
- **WHEN** `$this->scopeConfig->getValue(...)` or `$this->request->get('id')` is called inside a loop
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Unknown type
- **WHEN** the receiver's type is `mixed`
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Load that runs no query
- **WHEN** `$currency->load($code)` or `$this->storeRepository->getById($id)` is called inside a loop
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Same id in every iteration
- **WHEN** `$this->productRepository->getById($id)` is called in a loop over stores and `$id` is a parameter of the method that the loop does not change
- **THEN** P-LOOP-01 reports nothing
- **WHEN** the argument is the loop variable, a variable assigned in the loop, a variable that an enclosing loop changes, or the receiver is a model's `load($id)`
- **THEN** P-LOOP-01 reports the call

### Requirement: P-LOOP-02 collection created and loaded in a loop
P-LOOP-02 SHALL report, as `error`, a collection that is created and then loaded within one loop iteration. A collection is created by `create()` returning a database collection, either directly in a chain or through a variable assigned inside the same loop body. It is loaded by `load()`, `getItems()`, `getSize()`, `getFirstItem()` or `count()`. One collection SHALL give one finding, on its first loading call.

#### Scenario: Factory in loop
- **WHEN** a `foreach` body runs `$this->collectionFactory->create()->addFieldToFilter('parent_id', $id)->getItems()`
- **THEN** P-LOOP-02 reports an error

#### Scenario: Variable created in loop
- **WHEN** a loop body assigns `$c = $this->collectionFactory->create();` and later calls `$c->getSize()`
- **THEN** P-LOOP-02 reports an error

#### Scenario: Collection created before the loop
- **WHEN** the collection is created and loaded before the loop and the loop only iterates it
- **THEN** P-LOOP-02 reports nothing

#### Scenario: Several calls on one collection
- **WHEN** a loop body assigns `$c = $this->collectionFactory->create()->load();` and later calls `$c->getSize()` and `$c->getItems()`
- **THEN** P-LOOP-02 reports one error, on `load()`

#### Scenario: Assigned again
- **WHEN** a loop body loads `$c`, assigns `$c = $this->collectionFactory->create();` again and loads it
- **THEN** P-LOOP-02 reports two errors

#### Scenario: Batches
- **WHEN** a `foreach` over `array_chunk($ids, 1000)`, directly or through a variable, creates and loads one collection per batch
- **THEN** P-LOOP-02 reports nothing

### Requirement: P-LOOP-03 save or delete in a loop
P-LOOP-03 SHALL report, as `info`, in loop context:
- `save()` or `delete()` on an `AbstractModel` subtype;
- `save()`, `delete()` or `deleteById()` on a type named `*RepositoryInterface`, or one that implements such an interface;
- `save()` or `delete()` on a resource model (subtype of `Magento\Framework\Model\ResourceModel\Db\AbstractDb`).

Calibration lowered it from `warning`: most correct findings loop over small, capped sets.

#### Scenario: Repository save in foreach
- **WHEN** `$this->productRepository->save($product)` is called inside a `foreach`
- **THEN** P-LOOP-03 reports an info finding

#### Scenario: Save outside loop
- **WHEN** `save()` is called once after the loop
- **THEN** P-LOOP-03 reports nothing

#### Scenario: Save followed by leaving the loop
- **WHEN** a `foreach` runs `if ($bookmark->getCurrent()) { $this->bookmarkRepository->save($bookmark); break; }`
- **THEN** P-LOOP-03 reports nothing
- **WHEN** the save is followed by `return` or `throw`, or sits in a nested `if` that the `break` follows
- **THEN** P-LOOP-03 reports nothing
- **WHEN** a `continue` comes between the save and the `break`, or the `break` only leaves an inner loop or a `switch` that the loop goes on after
- **THEN** P-LOOP-03 reports the call

### Requirement: P-LOOP-07 composite product type methods in a loop
P-LOOP-07 SHALL report, as `warning`, calls in loop context to:
- `getUsedProducts`, `getConfigurableAttributes`, `getChildrenIds`, `getParentIdsByChild`, `getUsedProductIds` or `getAssociatedProducts`, on a subtype of `Magento\Catalog\Model\Product\Type\AbstractType` or on a configurable product type resource model;
- `getIdBySku`, on `Magento\Catalog\Model\Product` or `Magento\Catalog\Model\ResourceModel\Product`.

#### Scenario: Used products per parent
- **WHEN** `$this->configurableType->getUsedProducts($product)` is called inside a `foreach` over products
- **THEN** P-LOOP-07 reports a warning

#### Scenario: getIdBySku in loop
- **WHEN** `$this->productResource->getIdBySku($sku)` is called inside a loop
- **THEN** P-LOOP-07 reports a warning

#### Scenario: Batch call outside loop
- **WHEN** `getParentIdsByChild($childIds)` is called once with an array before the loop
- **THEN** P-LOOP-07 reports nothing

### Requirement: Batch loops are not loop context
The body of a `foreach` over `array_chunk()`, called directly or held by a variable assigned earlier in the same function, SHALL NOT count as loop context for the loop rules: it runs once per batch. A loop inside that body SHALL count.

#### Scenario: Load per batch
- **WHEN** a `foreach` over `array_chunk($ids, 100)` calls `$this->repository->getList($criteria)`
- **THEN** P-LOOP-09 reports nothing

#### Scenario: Loop inside a batch
- **WHEN** a `foreach` over a batch, inside a `foreach` over `array_chunk($ids, 100)`, creates and loads a collection
- **THEN** P-LOOP-02 reports an error

### Requirement: P-LOOP-09 repository getList per item
P-LOOP-09 SHALL report, as `warning`, `getList()` whose first parameter is a `Magento\Framework\Api\SearchCriteriaInterface`, on a type that is, or implements, an interface named `*RepositoryInterface`, in the body of a `foreach` or of a closure passed straight to `array_map()`, `array_walk()` or `walk()`. It SHALL NOT report `while`, `do` or `for` loops.

#### Scenario: List per item
- **WHEN** a `foreach` body calls `$this->repository->getList($criteria)` on a `ProductRepositoryInterface`
- **THEN** P-LOOP-09 reports a warning

#### Scenario: Paging
- **WHEN** a `do` loop calls `getList()` until a page is empty
- **THEN** P-LOOP-09 reports nothing

#### Scenario: Iterated once
- **WHEN** `foreach ($this->repository->getList($criteria)->getItems() as $item)` iterates the result
- **THEN** P-LOOP-09 reports nothing

#### Scenario: Other first parameter
- **WHEN** a `foreach` body calls `$this->optionRepository->getList($sku)` or `$this->attributeRepository->getList($entityType, $criteria)`
- **THEN** P-LOOP-09 reports nothing

### Requirement: P-LOOP-10 resource model load in a loop
P-LOOP-10 SHALL report, as `warning`, `load()` in loop context on a subtype of `Magento\Framework\Model\ResourceModel\Db\AbstractDb`.

#### Scenario: Load in foreach
- **WHEN** a `foreach` body calls `$this->resource->load($product, $id)`
- **THEN** P-LOOP-10 reports a warning

#### Scenario: Unknown type
- **WHEN** the receiver's type is `object`
- **THEN** P-LOOP-10 reports nothing

### Requirement: P-LOOP-05 getCategoryIds in a loop
P-LOOP-05 SHALL report, as `warning`, `getCategoryIds()` in loop context on `Magento\Catalog\Model\Product`, or on the value variable of a `foreach` over a product collection or its `getItems()`. It SHALL NOT report the call when `addCategoryIds()` is called earlier in the same function.

#### Scenario: Product collection item
- **WHEN** `foreach ($productCollection as $product)` calls `$product->getCategoryIds()`
- **THEN** P-LOOP-05 reports a warning

#### Scenario: Category ids added
- **WHEN** `$collection->addCategoryIds();` precedes that loop in the same function
- **THEN** P-LOOP-05 reports nothing

#### Scenario: Something else
- **WHEN** the receiver is not known to be a product
- **THEN** P-LOOP-05 reports nothing

### Requirement: P-LOOP-04 product URL inside a loop
P-LOOP-04 SHALL report, as `warning`, `getProductUrl()` or `getUrlInStore()` on a product, or `getProductUrl()`, `getUrl()` or `getUrlInStore()` on `Magento\Catalog\Model\Product\Url`, inside a loop, unless `addUrlRewrite()` was called earlier in the same function. It is off by default.

#### Scenario: Loop over a product collection
- **WHEN** a function iterates a product collection and calls `$product->getProductUrl()`
- **THEN** P-LOOP-04 reports the call

#### Scenario: Rewrites added
- **WHEN** the function called `$collection->addUrlRewrite()` before the loop
- **THEN** P-LOOP-04 reports nothing

#### Scenario: Outside a loop
- **WHEN** `getProductUrl()` is called on one product outside a loop
- **THEN** P-LOOP-04 reports nothing

#### Scenario: Another class
- **WHEN** a block's own `getProductUrl($product)` is called in a loop
- **THEN** P-LOOP-04 reports nothing

### Requirement: P-LOOP-06 attribute option text inside a loop
P-LOOP-06 SHALL report, as `warning`, `getAttributeText()` on a product, or `getOptionText()` on `Magento\Eav\Model\Entity\Attribute\Source\Table`, inside a loop. It is off by default.

#### Scenario: Attribute text per product
- **WHEN** a loop over products calls `$product->getAttributeText('color')`
- **THEN** P-LOOP-06 reports the call

#### Scenario: Option text on the table source
- **WHEN** a loop calls `getOptionText()` on a `Source\Table`
- **THEN** P-LOOP-06 reports the call

#### Scenario: Other source model
- **WHEN** a loop calls `getOptionText()` on another source model
- **THEN** P-LOOP-06 reports nothing

#### Scenario: Outside a loop
- **WHEN** `getAttributeText()` is called outside a loop
- **THEN** P-LOOP-06 reports nothing

### Requirement: P-LOOP-02 paging
P-LOOP-02 SHALL not report a collection created in a `while`, `do` or `for` loop outside a loop over items, when `setPageSize()`, `setPage()`, `limit()` or `limitPage()` sets a row count other than the literal 1 on it before it loads: one query per page is what paging is for. A `foreach` and a `for` with `count()` or `sizeof()` in its condition are loops over items. A limit in a loop over items, a limit of one row, and `setCurPage()` alone SHALL still be reported.

#### Scenario: Pages in a while loop
- **WHEN** a `while` loop creates a collection, calls `getSelect()->limit(500)` and loads it
- **THEN** P-LOOP-02 reports nothing

#### Scenario: One row per item
- **WHEN** a `foreach` over ids creates a collection, calls `setPageSize(1)` and `getFirstItem()`
- **THEN** P-LOOP-02 reports the call

#### Scenario: Written in one chain
- **WHEN** a `do` loop has `$c = $factory->create(); $c->setPageSize(100)->setCurPage($p)->load();`
- **THEN** P-LOOP-02 reports nothing

#### Scenario: One row in a while loop
- **WHEN** a `while` loop creates a collection and calls `setPageSize(1)` and `load()`
- **THEN** P-LOOP-02 reports the call

#### Scenario: Loop over a count
- **WHEN** a `for` with `count($ids)` in its condition creates a collection and calls `setPageSize(100)` and `load()`
- **THEN** P-LOOP-02 reports the call

### Requirement: Product interface counts as a product
P-LOOP-04 and P-LOOP-06 SHALL treat a receiver typed `Magento\Catalog\Api\Data\ProductInterface` as a product, because a repository returns that type and the model behind it runs the same queries. P-LOOP-05 SHALL NOT, because `ProductRepository::getList()` returns that type after calling `addCategoryIds()`.

#### Scenario: Product URL on the interface
- **WHEN** a loop calls `getProductUrl()` on a variable typed `ProductInterface`
- **THEN** P-LOOP-04 reports that call

#### Scenario: Category IDs on the interface
- **WHEN** a loop calls `getCategoryIds()` on a variable typed `ProductInterface`
- **THEN** P-LOOP-05 reports nothing

### Requirement: Calls the loop is left right after are not loop context
A method call SHALL NOT count as loop context for the loop rules when it is in a statement of its own, or in a `return`, and every way on from it in the same iteration reaches `return`, `throw`, or a `break` that leaves the only loop of the function around it, with no `continue`, `break` or `goto` on the way. Such a call runs at most once per run of the loop. For P-LOOP-02 it SHALL NOT take the one finding of its collection either. A `try` outside any loop of the function SHALL NOT change this for the loops in its body, its `catch` blocks or its `finally`: an exception reaches such a `catch` only after leaving the loop. In a `try` inside the loop, each `catch` SHALL go on with what follows the `try`. The `try` body SHALL be followed only when no `catch` goes on with the next iteration, because the call itself can throw and a `catch` can then run it again. The `finally` SHALL go on with what follows the `try` only when neither the `try` nor a `catch` holds `continue`, `break` or `goto`.

#### Scenario: Load returned from a loop
- **WHEN** a `foreach` over ids runs `return $this->productRepository->getById($id);`
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Load returned from a loop inside try
- **WHEN** a method runs `try { foreach ($ids as $id) { return $this->productRepository->getById($id); } } catch (\Throwable $e) { return null; }`
- **THEN** P-LOOP-01 reports nothing

#### Scenario: Load in a try whose catch leaves
- **WHEN** a `foreach` runs `try { $product = $this->productRepository->getById($id); break; } catch (NoSuchEntityException $e) { return null; }`
- **THEN** P-LOOP-01 reports nothing
- **WHEN** the `catch` is empty, or holds `continue`
- **THEN** P-LOOP-01 reports the call

#### Scenario: Delete in a catch that rethrows
- **WHEN** two nested `foreach` loops run `try { $strategy->execute(); } catch (\Exception $e) { $this->repository->delete($set); throw $e; }`
- **THEN** P-LOOP-03 reports nothing

#### Scenario: Resource load before return
- **WHEN** a `foreach` runs `$this->resource->load($product, $id);` and then `return $product;`
- **THEN** P-LOOP-10 reports nothing

#### Scenario: Collection loaded again after a leaving load
- **WHEN** a `foreach` creates a collection, returns `$collection->getItems()` inside an `if`, and otherwise calls `$collection->getItems()` again
- **THEN** P-LOOP-02 reports the second call

#### Scenario: Calls that still count
- **WHEN** a `break` inside a `switch` is followed, after the `switch`, by the end of the loop body
- **THEN** the call before it counts as loop context
- **WHEN** the call is in a closure or in the condition of an `if`, or the `break` leaves only an inner loop
- **THEN** the call counts as loop context
- **WHEN** the call is in a `try` or a `catch` in the loop and the loop goes on after the `try`, or in a `finally` after a `continue`
- **THEN** the call counts as loop context

### Requirement: P-LOOP-11 object manager in a loop
P-LOOP-11 SHALL report, as `error`, a call of `get()` or `create()` on `Magento\Framework\ObjectManagerInterface` in loop context, whether the object manager comes from `ObjectManager::getInstance()` or is injected. Classes whose name ends in `Factory` or `\Proxy` SHALL be left out. A call the loop is left right after SHALL NOT count, as for the other loop rules.

#### Scenario: Injected object manager creates per row
- **WHEN** a `foreach` over rows calls `$this->objectManager->create(Item::class, ['data' => $row])`
- **THEN** P-LOOP-11 reports an error

#### Scenario: Factory builds a list
- **WHEN** a class named `ThingFactory` calls `$this->objectManager->create()` in a loop
- **THEN** P-LOOP-11 reports nothing

### Requirement: P-LOOP-12 method that queries, called in a loop
P-LOOP-12 SHALL report a method call (`->`, `?->` or `::`) in loop context when the called method is declared in the analyzed code and contains a call that P-LOOP-01, P-LOOP-09 or P-LOOP-10 would report in that loop. The message SHALL name the called method and that query, with the query's line and file name. The rule SHALL be experimental, with severity `warning`.

#### Scenario: Helper that loads a product
- **WHEN** a `foreach` body calls `$this->getProductName($id)` and `getProductName()` calls `$this->productRepository->getById($id)`
- **THEN** P-LOOP-12 reports the call in the loop and names `getById()` with its line

#### Scenario: Injected service
- **WHEN** a loop calls `$this->stockReader->qty($sku)` on a concrete class of the analyzed code whose `qty()` loads a model
- **THEN** P-LOOP-12 reports the call

### Requirement: P-LOOP-12 scope
P-LOOP-12 SHALL NOT report:
- a call outside loop context;
- a call whose method has no query of its own, including one that queries only through another method;
- a call resolved to an interface or abstract method, or to a method outside the analyzed paths;
- a call that P-LOOP-01, P-LOOP-09 or P-LOOP-10 reports itself.

#### Scenario: Through an interface
- **WHEN** the loop calls a method on a property typed with an interface of the analyzed code
- **THEN** P-LOOP-12 reports nothing

### Requirement: P-LOOP-12 queries that do not repeat per call
P-LOOP-12 SHALL NOT count a query of the called method when:
- the method keeps that query's result for later calls (the value stored in an element of a property or with `??=` on a property, a query inside an `if` that reads and assigns a property, or the value assigned to a property after an `if` on it that returns early), unless the receiver may be a new object in each iteration: the foreach value, something reached from it, `new` or a `create()` result;
- it is a `getList()` and the loop is a `while`, `do` or `for` loop;
- it is in a closure that the method returns or stores;
- it is in the fallback of `$a ?: $b` or `$a ?? $b`, which runs only when `$a` is empty. A query on the left of `?:` or `??`, or in a branch of a full ternary, SHALL still count. A query in the fallback SHALL still count when `$a` reads a property, or an element of one, that the class declares `private` and never fills: no default other than `[]` or `null`, no assignment of another value to the property in any method of the class, no `++` or `--` on it, no assignment to an element of it, and no trait used by the class, whose methods may fill it. The property is read as `$this->name`, `self::$name`, `static::$name` or through the class's own name; a static property of another class with the same name is not it.

#### Scenario: Cached per key
- **WHEN** the called method returns `$this->products[$id]` and loads the product only when that element is not set
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Paging loop
- **WHEN** a `while` loop calls a method whose only query is a repository `getList()`
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Lazy getter
- **WHEN** a loop calls `$this->currentProduct($id)`, and `currentProduct()` returns `$this->product ??= $this->productRepository->getById($id)`
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Lazy getter on each item
- **WHEN** a `foreach` over order lines calls `$line->product()`, and `product()` returns `$this->product ??= $this->productRepository->getById($this->productId)`
- **THEN** P-LOOP-12 reports the call

#### Scenario: Fallback query
- **WHEN** a loop calls a method that returns `$product ?: $this->product->load($id)` or `$known[$id] ?? $this->productRepository->getById($id)`
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Query before the fallback
- **WHEN** a loop calls a method that returns `$this->product->load($id) ?: null`
- **THEN** P-LOOP-12 reports the call

#### Scenario: Fallback after a property the class never fills
- **WHEN** a loop calls a method that returns `$this->names[$id] ?? $this->productRepository->getById($id)->getName()`, and the class declares `private array $names = []` and assigns it nowhere, or only `[]` or `null`; or the same with a static property
- **THEN** P-LOOP-12 reports the call

#### Scenario: Fallback after a property the class fills
- **WHEN** a loop calls a method that returns `$this->cache[$id] ?? $this->productRepository->getById($id)`, and another method of the class, or the fallback itself, assigns `$this->cache[...]`, even `[]`; or the same with a static property
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Fallback after a property with a value from its declaration
- **WHEN** the property before the fallback has a non-empty default or is promoted from a constructor parameter
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Fallback after a property another class may fill
- **WHEN** the property before the fallback is declared in a parent class or in a trait, or is `protected` or `public`, or the class uses a trait whose method fills it
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Fallback after a static property of another class
- **WHEN** a loop calls a method that returns `FallbackRegistry::$items[$id] ?? $this->productRepository->getById($id)`, and the class declares its own `private static array $items = []` and never fills it
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Fallback after a property changed with ++ or --
- **WHEN** a loop calls a method that returns `$this->hits ?: $this->productRepository->getById($id)`, the class declares `private ?int $hits = null` and another method runs `$this->hits++` or `--$this->hits`
- **THEN** P-LOOP-12 reports nothing

#### Scenario: Fallback after a property named through the class
- **WHEN** a loop calls a method that returns `CountedFallbackReader::$named[$id] ?? $this->productRepository->getById($id)` inside `CountedFallbackReader`, which never fills `$named`
- **THEN** P-LOOP-12 reports the call

#### Scenario: Fallback after a property filled through the class name
- **WHEN** a loop calls a method that returns `self::$own[$id] ?? $this->productRepository->getById($id)`, and another method assigns `CountedFallbackReader::$own[...]` inside `CountedFallbackReader`
- **THEN** P-LOOP-12 reports nothing

### Requirement: P-LOOP-13 adapter fetch in a loop
P-LOOP-13 SHALL report, as `warning`, a call of `fetchAll`, `fetchRow`, `fetchOne`, `fetchCol`, `fetchPairs` or `fetchAssoc` on `Magento\Framework\DB\Adapter\AdapterInterface` that runs once per item of a loop. It SHALL NOT report a call that one query could not replace or that already is one query per batch: a loop whose items choose the table or the selected column, a loop over prepared statements, over lists for an `IN` condition or over `getItems()` of a batch helper, a loop over an array written in the code, a call after which the loop is left, and code in a `Setup` directory. `query()` SHALL NOT be reported.

#### Scenario: Lookup per item
- **WHEN** a `foreach` over URL keys calls `$connection->fetchOne($select)` with a select that filters by the key
- **THEN** P-LOOP-13 reports it

#### Scenario: One table per item
- **WHEN** a `foreach` over type names reads `from('entity_' . $type)`
- **THEN** P-LOOP-13 reports nothing

#### Scenario: Rows of each table
- **WHEN** an inner `foreach` over codes, in a `foreach` over tables, fetches one row per code
- **THEN** P-LOOP-13 reports it, because of the inner loop

#### Scenario: Batches
- **WHEN** a `foreach` over prepared selects fetches each, or a `foreach` over lists of ids filters with `where('id IN (?)', $ids)`
- **THEN** P-LOOP-13 reports nothing

### Requirement: P-LOOP-14 adapter write in a loop
P-LOOP-14 SHALL report, as `info`, a call of `insert`, `insertForce`, `update` or `delete` on the adapter that runs once per item of a loop, with the exceptions of P-LOOP-13. It SHALL NOT report a write in a loop that reads `lastInsertId()`, a `delete()` without a condition, or a call on `$this`. It SHALL be experimental.

#### Scenario: Insert per item
- **WHEN** a `foreach` over tags calls `$connection->insert($table, $row)`
- **THEN** P-LOOP-14 reports it

#### Scenario: New id needed
- **WHEN** the loop inserts a row and reads `$connection->lastInsertId()` for its children
- **THEN** P-LOOP-14 reports nothing for that insert, and reports an insert per child in the inner loop
