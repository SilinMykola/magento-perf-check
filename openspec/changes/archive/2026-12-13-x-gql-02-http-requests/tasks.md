## 1. Tests first

- [x] 1.1 Fixture: direct requests in resolvers for each client, an async request, other client methods; called methods with a request, a kept request; a method with a request called in a loop outside a resolver
- [x] 1.2 Tests in ResolverQueryRuleTest, ResolverCallQueryRuleTest and LoopCallQueryRuleTest

## 2. Implementation

- [x] 2.1 `QueryCall::httpRequest()`; stubs for the client types
- [x] 2.2 `QueryCallCollector` `http` flag; `CollectionForeachCollector` shape; `ResolverCallCollector` skip
- [x] 2.3 Messages in `ResolverQueryRule` and `ResolverCallQueryRule`
- [x] 2.4 Mutations killed

## 3. Documentation and measurement

- [x] 3.1 `docs/rules/X-GQL-02.md`: requests, what is not seen, Basis
- [x] 3.2 Calibration before and after on the whole corpus and the eight stores; every new finding read and graded
- [x] 3.3 CHANGELOG; independent review; all checks; archive
