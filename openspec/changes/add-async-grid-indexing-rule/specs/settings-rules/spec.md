## ADDED Requirements

### Requirement: C-05 synchronous sales grid indexing locked in app/etc/config.php
C-05 SHALL report each `dev` → `grid` → `async_indexing` under `system` → `default` only (core reads it from the global config) in `app/etc/config.php` whose value is false for PHP, at `info`, on the line of the value. Other values, the same key in any other place, and settings in `app/etc/env.php` or the database SHALL NOT be reported. The rule SHALL be experimental.

#### Scenario: Locked to the value Adobe advises against
- **WHEN** `system` → `default` → `dev` → `grid` → `async_indexing` holds false for PHP
- **THEN** C-05 reports it once, naming the default scope

#### Scenario: Recommended value or elsewhere
- **WHEN** the key holds the recommended value, or `dev` → `grid` → `async_indexing` appears outside `system`, or under `system` → `websites` or `system` → `stores`
- **THEN** C-05 reports nothing
