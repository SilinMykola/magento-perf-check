# db-schema-rules Specification

## Purpose
Rules on `db_schema.xml` that catch table definitions which cause problems in replicated or clustered databases.

## Requirements

### Requirement: X-DB-01 table without primary key
X-DB-01 SHALL report, as `error`, a `<table>` in `db_schema.xml` when the project index has no primary key constraint (`<constraint xsi:type="primary">`) for that table name, compared in any case, in any module. Tables marked `disabled="true"` SHALL NOT be reported.

#### Scenario: New table without key
- **WHEN** a module declares `<table name="acme_log">` with columns and no primary constraint, and no other module declares one for it
- **THEN** X-DB-01 reports an error

#### Scenario: Extending a core table
- **WHEN** a module adds a column to `sales_order` without repeating its primary key
- **THEN** X-DB-01 reports nothing, because `Magento_Sales` declares it

#### Scenario: Primary key declared under another case
- **WHEN** a module declares `<table name="acme_log">` without a primary constraint, and another module declares `<table name="Acme_Log">` with one
- **THEN** X-DB-01 reports nothing

### Requirement: X-DB-02 redundant index
X-DB-02 SHALL report, as `info`, an `<index>` of a `<table>` in `db_schema.xml` with the same columns in the same order as the primary key, a unique constraint or an earlier index of that table in the same file. Only `btree` indexes and indexes without `indexType` SHALL be reported. Disabled tables, indexes and constraints SHALL be ignored.

#### Scenario: Index on the primary key
- **WHEN** a table has `<constraint xsi:type="primary">` on `id` and `<index indexType="btree">` on `id`
- **THEN** X-DB-02 reports an info finding on the index

#### Scenario: Same columns in another order
- **WHEN** two indexes cover `code, store_id` and `store_id, code`
- **THEN** X-DB-02 reports nothing

#### Scenario: Fulltext index
- **WHEN** a fulltext index covers the same column as the primary key
- **THEN** X-DB-02 reports nothing

### Requirement: X-DB-03 index that is the start of a longer key
X-DB-03 SHALL report, as `info`, a btree `<index>` (`indexType` `btree` or absent) of a `<table>` in `db_schema.xml` whose columns are the first columns, in the same order, of the primary key, a unique constraint or another btree index of that table in the same file. An index that X-DB-02 reports as the twin of another key SHALL be left to it. Disabled tables, indexes and constraints SHALL be ignored. It SHALL be experimental.

#### Scenario: Start of the primary key
- **WHEN** a table has a primary key on `post_id, tag_id` and an index on `post_id`
- **THEN** X-DB-03 reports the index

#### Scenario: Second column of the primary key
- **WHEN** the same table has an index on `tag_id`
- **THEN** X-DB-03 reports nothing for it
