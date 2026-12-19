## ADDED Requirements

### Requirement: C-04 synchronous sales e-mails locked in app/etc/config.php
C-04 SHALL report each `sales_email` → `general` → `async_sending` under `system` → `default` only (core reads it from the global config) in `app/etc/config.php` whose value is false for PHP, at `warning`, on the line of the value. Other values, the same key in any other place, and settings in `app/etc/env.php` or the database SHALL NOT be reported. The rule SHALL be experimental.

#### Scenario: Locked to the value Adobe advises against
- **WHEN** `system` → `default` → `sales_email` → `general` → `async_sending` holds false for PHP
- **THEN** C-04 reports it once, naming the default scope

#### Scenario: Recommended value or elsewhere
- **WHEN** the key holds the recommended value, or `sales_email` → `general` → `async_sending` appears outside `system`, or under `system` → `websites` or `system` → `stores`
- **THEN** C-04 reports nothing
