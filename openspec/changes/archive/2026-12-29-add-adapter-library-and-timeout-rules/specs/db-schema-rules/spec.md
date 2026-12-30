## ADDED Requirements

### Requirement: X-DB-03 index that is the start of a longer key
X-DB-03 SHALL report, as `info`, a btree `<index>` of a `<table>` in `db_schema.xml` whose columns are the first columns, in the same order, of the primary key, a unique constraint or another btree index of that table in the same file. An index with a twin of exactly the same columns SHALL be left to X-DB-02. Disabled tables, indexes and constraints SHALL be ignored. It SHALL be experimental.

#### Scenario: Start of the primary key
- **WHEN** a table has a primary key on `post_id, tag_id` and an index on `post_id`
- **THEN** X-DB-03 reports the index

#### Scenario: Second column of the primary key
- **WHEN** the same table has an index on `tag_id`
- **THEN** X-DB-03 reports nothing for it
