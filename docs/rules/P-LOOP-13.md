# P-LOOP-13: database adapter fetch once per item of a loop

| | |
|---|---|
| Severity | `warning` |
| Status | default set ([calibration round 23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md)) |
| Analyzer | PHPStan, identifier `magentoPerf.loopAdapterQuery` |

## What it catches

A call of `fetchAll()`, `fetchRow()`, `fetchOne()`, `fetchCol()`, `fetchPairs()` or `fetchAssoc()` on `Magento\Framework\DB\Adapter\AdapterInterface` that runs once per item of a loop: in a `foreach`, in a `for` over `count()`, or in a callback of `array_map()`, `array_walk()` or `walk()`. It is the N+1 of [P-LOOP-01](P-LOOP-01.md), written with the adapter instead of a model or repository.

Not reported, because one query cannot replace the loop or the loop is the fix:
- a loop whose items choose the table or the column, such as `from($tableOfThisType)`;
- a loop over batches: `array_chunk()`, prepared selects (`foreach ($batches as $select)`), a list for `where('id IN (?)', $ids)`, or `getItems($documents, $size)` of Magento's batch helper;
- a loop over an array written out in the code;
- code in a module's `Setup` directory, which runs once;
- a call after which the loop is left;
- `query()`, which also runs writes and DDL.

## Why it hurts performance

Each call is one round trip to the database. A product import that looks up one row per variant runs as many queries as there are variants, where one query with an `IN` condition reads them all.

## Example

Bad:

```php
foreach ($skus as $sku) {
    $ids[$sku] = $connection->fetchOne(
        $connection->select()->from($productTable, ['entity_id'])->where('sku = ?', $sku)
    );
}
```

Good:

```php
foreach (array_chunk($skus, 1000) as $batch) {
    $ids += $connection->fetchPairs(
        $connection->select()->from($productTable, ['sku', 'entity_id'])->where('sku IN (?)', $batch)
    );
}
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.loopAdapterQuery (reason)
```

## Known false positives

- A select that another method builds, with another table for each item: the rule does not follow the call.
- A loop over a few items, such as link types or root categories, costs little. Suppress it with a reason.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Security, performance, and data handling](https://developer.adobe.com/commerce/php/best-practices/extensions/security) | A | "Running SQL queries in a loop often results in a performance bottleneck." |
| [Adobe: Code review](https://experienceleague.adobe.com/en/docs/commerce-operations/implementation-playbook/best-practices/development/code-review) | A | "Are queries executed in a loop? This loop can be outside of the edited files." |
| [AdapterInterface.php#L544-L603](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/DB/Adapter/AdapterInterface.php#L544-L603) | B | Each `fetch*()` runs the statement it is given. |

Verified 2026-12-29.
