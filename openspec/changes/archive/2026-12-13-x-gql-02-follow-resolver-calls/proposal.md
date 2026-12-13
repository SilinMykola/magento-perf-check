# Proposal

## Why

X-GQL-02 sees only queries written in the resolver class itself. A resolver that hands the id to a reader or data provider, `return $this->reader->read($value['entity_id']);`, and lets that class run the query is the same N+1, but the rule reports nothing: `docs/rules/X-GQL-02.md` lists "queries in another class that the resolver calls" under "Not seen". A throwaway project on Magento 2.4.9 confirmed it: the same `fetchOne()` is reported when written in `resolve()` and missed when moved into an injected `Reader::read()`.

## What Changes

- X-GQL-02 follows a call made where it already looks for queries (a method of a `ResolverInterface` resolver of a field on a type returned inside a list, not in the constructor, not in a deferred closure) into the called method of another class, one level deep, as P-LOOP-12 does for a loop. When that method runs a query of the kinds X-GQL-02 knows, the call is reported. The message names the called method and the query, with the query's line and file.
- What P-LOOP-12 does not count does not count here either: a query whose result the called method keeps for later calls, unless the receiver is a new object (`new`, a `create()` result); a query in a closure that the method returns or stores; a query in the fallback of `?:` or `??`. The cart-of-a-cart-item exception of X-GQL-02 applies to the query in the called method too.
- Not followed, as for P-LOOP-12: a call through an interface or to an abstract method, a call whose receiver may be one of several classes, a method outside the analyzed paths, a method of the resolver class itself (its queries are reported where they are), and a second level of calls.
- A test pins that P-LOOP-01, of the default set, already reports a query per request inside the loop of a `BatchResolverInterface` resolver; no rule changes for that case.
- X-GQL-02 stays experimental and off by default; its severity, identifier and message for direct queries do not change, so baselines keep matching.

Out of scope:
- HTTP calls per list element (Curl, Laminas, Guzzle). Adobe's resolver page names loading per product as expensive, not external calls, and no level A or B source for those has been verified; without one and without calibration data no rule is added.
- A batch resolver that maps results by array position instead of by id: not decidable statically with acceptable precision.
- A resolver replaced through a `preference`, and a `resolve()` inherited from a parent class the schema does not name: still not seen.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `graphql-rules`: X-GQL-02 also reports a call from the resolver into a method of another class of the analyzed code that runs a query on every call.

## Impact

- PHPStan rules of X-GQL-02 (`src/PhpStan/Rule/ResolverQueryRule.php`), the query and call collectors shared with P-LOOP-12 (`src/PhpStan/QueryCall.php`, `QueryCallCollector.php`), `extension-experimental.neon`.
- Fixtures and tests under `tests/PhpStan/`.
- `docs/rules/X-GQL-02.md`, `docs/rules-ru/X-GQL-02.md`, `CHANGELOG.md` (Unreleased).
- Findings: only projects that enable X-GQL-02 can see new findings; measured on the calibration corpus before and after.
