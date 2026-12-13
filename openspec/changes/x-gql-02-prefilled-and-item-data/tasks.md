## 1. Tests first

- [x] 1.1 Fixture: a resolver that calls a data-kept getter on each item in a loop; expect no finding
- [x] 1.2 Fixture: a resolver that returns `$value[$field->getName()]` when set, then runs a query and a reader call; a query before the check; a check on another entry; expect findings only before the check and for the other entry

## 2. Implementation

- [x] 2.1 `ResolverCallQueryRule`: per-item calls skip the `keptInData` ranges
- [x] 2.2 `PrefilledValueVisitor`, registered in `extension.neon`; `ResolverQueryRule::listField()` returns null for a marked node
- [x] 2.3 Mutations of each new condition are killed

## 3. Documentation and measurement

- [x] 3.1 `docs/rules/X-GQL-02.md` (and the local Russian copy): the two exemptions and the three false positives that stay
- [x] 3.2 Calibration before and after on the whole corpus and the eight stores, every changed finding read
- [x] 3.3 CHANGELOG entry updated with the new numbers; independent review; all checks; archive
