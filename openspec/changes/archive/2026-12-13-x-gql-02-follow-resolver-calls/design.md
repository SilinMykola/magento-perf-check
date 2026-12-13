# Design

## Context

X-GQL-02 is two node rules: `ResolverQueryRule` (a query call) and `ResolverCollectionLoopRule` (a `foreach` over a collection). Both ask `ResolverQueryRule::listField()` whether the node runs once per list element; it checks the class implements `ResolverInterface`, the node is not in the constructor or a deferred closure, and the project index names a list field resolved by the class. A node rule sees one file, so it cannot see the body of a method in another class.

P-LOOP-12 solves the same problem for loops with PHPStan collectors and one `CollectedDataNode` rule (`LoopCallQueryRule`):
- `LoopCallCollector`: call sites in loop context, with the class that declares the called method, and whether the receiver may be a new object (`perItem`);
- `QueryCallCollector`: query calls in each method (kinds from `QueryCall`: P-LOOP-01, P-LOOP-09, P-LOOP-10), without queries in a returned or stored closure or in a `?:` / `??` fallback;
- `MemoizingMethodCollector`: line ranges of each method whose result is kept for later calls.

X-GQL-02 knows more query kinds than `QueryCall`: running a database collection (`load()`, `getItems()`, `getSize()` and the others in `ResolverQueryRule::COLLECTION_QUERIES`), a `foreach` over a collection, and a fetch on a database adapter.

Observed on 2026-12-13 with a throwaway module on Magento 2.4.9 (core schema and classes from `vendor/`), X-GQL-02 enabled, one field per case on `extend interface ProductInterface`:
- A: `resolve()` calls `$this->repository->getById()` itself: reported by X-GQL-02.
- B: `resolve()` returns `$this->reader->read($id)`; the concrete `Reader::read()` runs `fetchOne()` through `ResourceConnection`: not reported. The same `fetchOne()` written in `resolve()` is reported, so only the call is missed.
- C: a `BatchResolverInterface` resolver calls `getById()` in a `foreach` over the requests: reported by P-LOOP-01, not by X-GQL-02.
- D: `resolve()` calls Curl `get()`, Laminas `send()` and Guzzle `request()`: not reported.

Case B uses `fetchOne()`, which `QueryCall` does not know, so reusing `QueryCallCollector` unchanged would still miss it.

## Goals / Non-Goals

**Goals:**
- Report case B and its variants with the precision rules P-LOOP-12 already applies to called methods.
- One source for "what X-GQL-02 counts as a query", used by the direct rule and by the called-method path.

**Non-Goals:**
- Following calls more than one level deep, through interfaces, `preference` or virtual types.
- Changing what P-LOOP-12 reports.
- Changing the message, severity or identifier of direct findings.

## Decisions

1. **Collectors plus one `CollectedDataNode` rule, as P-LOOP-12.** A new `ResolverCallCollector` records call sites where `ResolverQueryRule::listField()` is not null: the declaring class and method of the callee, the list field, the line and `perItem`. A new rule, `ResolverCallQueryRule`, joins them with the collected queries and kept ranges and reports with ID `X-GQL-02` and identifier `magentoPerf.resolverQuery`, so one `enabled: true` and one ignore identifier cover both paths. As `LoopCallCollector` does, the collector skips a call that is itself a query X-GQL-02 counts (the shared `QueryCall` method of decision 2): `ResolverQueryRule` reports it, and following it into a concrete repository of the analyzed code would report the same line twice.
   Alternative: read the callee's file from the node rule with a parser, as X-EVT-03 does for XML. Rejected: it duplicates PHPStan's type resolution and the memoization logic that the collectors already have.

2. **Move X-GQL-02's query kinds into `QueryCall`.** `ResolverQueryRule::queryClass()` and `cartOfItem()` move to `QueryCall` as one method that returns the queried class or null. `ResolverQueryRule` calls it, so direct findings stay as they are. `QueryCallCollector` collects every call that either set counts, with two flags: `loop` (P-LOOP-12 counts it: the current `describe()`) and `resolver` (X-GQL-02 counts it). `LoopCallQueryRule` keeps only `loop` entries, so P-LOOP-12 does not change. The resolver rule ignores the `list` flag: X-GQL-02 counts a `getList()` with search criteria wherever it runs, since a resolver has no paging loop.
   Alternative: a second collector for X-GQL-02's queries. Rejected: the exclusions of `QueryCallCollector` (closures, fallbacks, trait file names) would be copied.

3. **A `foreach` over a collection in the called method** is collected by a small `Foreach_` collector with the same entry shape, using the check `ResolverCollectionLoopRule` makes today, including its skip when the iterated expression is itself a reported call. A collector has one node type, so it cannot share `QueryCallCollector`.

4. **Reuse `LoopCallCollector`'s receiver resolution and `perItem`.** Both become reachable from the new collector (static helpers on `LoopCallCollector`) instead of being copied. Outside a loop, `perItem` is true only for `new` and `create()` receivers.

5. **Skip callees whose queries are reported in place.** A method of the resolver class, or of any class the schema names as the resolver of a list field (a parent resolver, or another resolver the class delegates to), already has its queries reported where they are. The collector skips such a callee, which keeps "one query, one finding". A parent class that the schema does not name is followed.

6. **A collection counts only when the called method makes it.** Magento loads a collection once, so a collection the method reads from a property or receives as a parameter runs no query on a later call. In the called method, a collection call or `foreach` counts only when the collection is a method result, `new` or a local variable. This is a heuristic: `$this->collection->addFieldToFilter(...)->getItems()` counts, since a method result is not followed back to the property.

7. **Results kept in the object's data, or by the resolver (after calibration).** The first calibration graded 21 of 43 new findings false; 12 of them were getters such as `Quote\Model\Quote\Item\AbstractItem::getProduct()` and `Wishlist\Model\Item::getProduct()`, which load only when the key is missing from the object's data, while the item collections set it for all items at once, and 2 were calls inside `if (null === $this->customerGroupId)` in the resolver. `MemoizingMethodCollector` gets a second list, `keptInData`, for an `if` on a data key whose body sets that key; only X-GQL-02 reads it, so P-LOOP-12 does not change. A call inside a range of the calling resolver method that keeps one value (`keptOnce`, the ranges of `kept` that are not per key) is not reported; a value kept per key, `$this->names[$id] ??= ...`, still runs once per element and stays reported.

8. **Kept results follow P-LOOP-12.** A query in a kept range does not count unless `perItem`. The direct rule still reports a memoized query in the resolver itself (a known false positive on the rule page); this change does not alter that, to keep direct findings and baselines stable.

## Risks / Trade-offs

- [Most readers are injected by interface, with a `preference`] → They stay unreported; the rule page says so under "Not seen". The calibration run shows how many concrete readers there are.
- [A reader that queries only for some ids, or caches in a way the collector does not see] → Reported; listed on the rule page as a known false positive, as for P-LOOP-12.
- [`QueryCallCollector` now records collection and adapter calls in all analyzed code, also when X-GQL-02 is off] → More collected data per run. Check run time and memory on the largest corpus store before and after; if the growth is noticeable, gate the extra kinds behind the resolver-class check in the collector.
- [The object that changes per element in a resolver is usually reached from `$value`, such as `$value['model']`, not `new` or `create()`] → A method on it that keeps its result in a property counts as kept, so its query is missed. Listed on the rule page as not seen; most such models are core classes outside the analyzed paths, which are not followed anyway.
- [A resolver that calls a reader inside a loop or an `array_map()` callback] → With P-LOOP-12 also enabled, the call is reported by both rules. They are separate rules with separate identifiers; accepted.
- [New findings on enabled projects] → X-GQL-02 is off by default, so the default CI result does not change. Calibration before and after on the whole corpus; every added or removed X-GQL-02 finding is read in the code and graded, and a previously graded `TP` that disappears stops the change.
