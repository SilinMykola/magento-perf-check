# Tasks

## 1. Batch resolver with a query per request (pin only)

- [x] 1.1 Add a fixture with a `BatchResolverInterface` resolver that calls a repository `getById()` in a `foreach` over `$requests`, and a test that P-LOOP-01 reports it; break P-LOOP-01's loop check, watch the test fail, restore it

## 2. One definition of X-GQL-02's queries

- [x] 2.1 Move `ResolverQueryRule::queryClass()` and `cartOfItem()` into `QueryCall`; `ResolverQueryRule` uses it; verify `ResolverQueryRuleTest` and `ResolverCollectionLoopRuleTest` pass unchanged
- [x] 2.2 `QueryCallCollector` records X-GQL-02 queries too, with `loop` and `resolver` flags; `LoopCallQueryRule` keeps only `loop` entries; verify the P-LOOP-12 tests pass unchanged and a fixture with an adapter fetch in a helper called in a loop is still not reported by P-LOOP-12
- [x] 2.3 Add the `foreach`-over-collection collector with the same entry shape and the same skip as `ResolverCollectionLoopRule`; covered by the tests of group 3

## 3. Follow calls from the resolver

- [x] 3.1 Fixtures first, in `tests/PhpStan/Fixtures/resolver-query*.php` and the fixture schema: reader with `fetchOne()`, reader with repository `getById()`, reader with `foreach` over a collection, reader without a query, two-level reader, reader with a memoized query, memoized reader through `create()`, reader behind an interface, reader returning a closure, deferred call in `ValueFactory::create()`, call in the constructor, batch resolver calling the reader, private method of the resolver with a query, cart of a cart item in a reader, reader with repository `getList()` and search criteria, concrete repository of the analyzed code called from `resolve()`, receiver typed `ReaderA|ReaderB`, reader with a query in a `??` fallback after a parameter; run the tests and see them fail
- [x] 3.2 Make `LoopCallCollector`'s receiver resolution and `perItem` reusable; add `ResolverCallCollector`; verify the P-LOOP-12 tests still pass
- [x] 3.3 Add `ResolverCallQueryRule` (ID `X-GQL-02`, identifier `magentoPerf.resolverQuery`) and register it and the collectors in `extension-experimental.neon`; verify every fixture of 3.1 gives the expected result and the message names the query, its line and file
- [x] 3.4 Break each exclusion in turn (kept range, interface receiver, union receiver, same-class callee, call that is itself a query, deferred closure, fallback, cart of a cart item), watch its test fail, restore it
- [x] 3.5 Rebuild cases A to D of design.md (Context) as a module in a throwaway project whose `vendor` links to the 2.4.9 calibration project (read only) on Magento 2.4.9 and run the command with X-GQL-02 enabled: B is reported, A unchanged, C by P-LOOP-01 only, D not reported

## 4. Documentation

- [x] 4.1 `docs/rules/X-GQL-02.md`: what it catches (called methods, one level), known false positives (readers that query only for some ids), "Not seen" (interfaces, `preference`, second level, a kept result on an object reached from `$value`), and a "How to confirm a finding" section (same listing query with the field on and off through `@include(if: $flag)` at page sizes 6, 24, 48; compare the number of SQL statements that grows with the page size; no time or percentage figures); Basis unchanged
- [x] 4.2 `docs/rules-ru/X-GQL-02.md` in sync with 4.1; verify `composer test` (docs tests) passes
- [x] 4.3 `CHANGELOG.md` entry under Unreleased, Changed: X-GQL-02 also reports queries in a method the resolver calls; no performance numbers

## 5. Verification

- [x] 5.1 `composer test`, `bin/test-phpstan1`, `composer analyse`, `openspec validate --specs` and `openspec validate x-gql-02-follow-resolver-calls` all pass
- [x] 5.1a After the first calibration (8 TP, 14 TP-low, 21 FP): fixtures, code, mutations for results kept in the object's data and for a call the resolver keeps itself
- [x] 5.2 Calibration: X-GQL-02 findings on the whole corpus and the private stores before and after (one run at a time, niced); read and grade every added or removed finding; a previously graded `TP` that disappears stops the change until explained; record run time and memory of the largest store before and after
- [ ] 5.3 Independent review of the whole diff; resolve its findings
- [ ] 5.4 X-GQL-02 stays experimental; no release, no push

## Workflow follow-up

- Archive the change after the owner's review.
