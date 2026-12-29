# X-DB-03: index that is the start of a longer key

| | |
|---|---|
| Severity | `info` |
| Status | experimental, off by default: [calibration round 23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md) found 27 findings, all correct, most of them on small tables (impact share 26 %). Enable it with `enabled: true` in `magento-perf-check.neon` |
| Analyzer | XML (`db_schema.xml`) |

## What it catches

An `<index>` (btree, or without `indexType`) whose columns are the first columns, in the same order, of the primary key, a unique constraint or another btree index of that table in the same file. An index with exactly the same columns as another key is [X-DB-02](X-DB-02.md)'s. Fulltext and hash indexes, and disabled ones, are not reported.

## Why it hurts performance

MySQL can use the first columns of a longer key like a key of their own, also for a foreign key. The short index then serves the same lookups, and every index adds work to writes. How much depends on the table. This was not measured, which is why the rule is `info`.

## Example

Bad:

```xml
<constraint xsi:type="primary" referenceId="PRIMARY">
    <column name="post_id"/>
    <column name="tag_id"/>
</constraint>
<index referenceId="ACME_POST_TAG_POST_ID" indexType="btree">
    <column name="post_id"/>
</index>
```

Good:

Keep the primary key, and an index on `tag_id` only.

## How to suppress

`<!-- perf-ignore X-DB-03: reason -->` directly before the element.

## Known false positives

- The shorter index can be kept on purpose, since it is smaller to scan than a key with wide columns.
- A longer key declared in another module is not compared.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Security, performance, and data handling](https://developer.adobe.com/commerce/php/best-practices/extensions/security) | A | Indexes "are regenerated during every table INSERT or UPDATE. That can hit performance; only add indexes when necessary." |
| [MySQL: Multiple-column indexes](https://dev.mysql.com/doc/refman/8.4/en/multiple-column-indexes.html) | C | The optimizer can use any leftmost prefix of a multiple-column index. |

Verified 2026-12-29.
