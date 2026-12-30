# P-LOOP-14: database adapter insert, update or delete once per item of a loop

| | |
|---|---|
| Severity | `info` |
| Status | experimental, off by default: [calibration round 23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md) found 32 findings, all correct, but mostly on small sets, admin imports and clean-up commands (impact share 12 %). Enable it with `enabled: true` in `magento-perf-check.neon` |
| Analyzer | PHPStan, identifier `magentoPerf.loopAdapterWrite` |

## What it catches

A call of `insert()`, `insertForce()`, `update()` or `delete()` on `Magento\Framework\DB\Adapter\AdapterInterface` that runs once per item of a loop. "Per item" has the meaning given on the [P-LOOP-13 page](P-LOOP-13.md), and the same loops are left out. Also not reported:
- a loop that reads `lastInsertId()`: each row needs its own insert;
- `delete($table)` without a condition, which empties a table;
- a call on `$this`, inside an adapter.

## Why it hurts performance

Each call is one statement. The adapter writes many rows with one: `insertMultiple()`, `insertOnDuplicate()`, `delete()` with an `IN` condition, or `update()` with one when every row gets the same values.

## Example

Bad:

```php
foreach ($tagIds as $tagId) {
    $connection->insert($table, ['post_id' => $postId, 'tag_id' => $tagId]);
}
```

Good:

```php
$rows = [];
foreach ($tagIds as $tagId) {
    $rows[] = ['post_id' => $postId, 'tag_id' => $tagId];
}
if ($rows) {
    $connection->insertMultiple($table, $rows);
}
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.loopAdapterWrite (reason)
```

## Known false positives

- Loops over a few rows cost little.
- Rows written one by one on purpose, so that one failure does not stop the others.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Security, performance, and data handling](https://developer.adobe.com/commerce/php/best-practices/extensions/security) | A | "Running SQL queries in a loop often results in a performance bottleneck." |
| [Pdo/Mysql.php#L2180-L2300](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/DB/Adapter/Pdo/Mysql.php#L2180-L2300) | B | `insertOnDuplicate()` and `insertMultiple()` write many rows with one statement. |

Verified 2026-12-29.
