## ADDED Requirements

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
