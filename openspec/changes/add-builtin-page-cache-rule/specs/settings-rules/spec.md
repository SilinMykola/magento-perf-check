## ADDED Requirements

### Requirement: C-06 built-in full page cache locked in app/etc/config.php
C-06 SHALL report each `system` → `full_page_cache` → `caching_application` under `system` → `default` only (core reads it from the global config) in `app/etc/config.php` whose value is `1` or `'1'` (built-in cache), at `warning`, on the line of the value. Other values, the same key in any other place, and settings in `app/etc/env.php` or the database SHALL NOT be reported. The rule SHALL be experimental.

#### Scenario: Locked to the value Adobe advises against
- **WHEN** `system` → `default` → `system` → `full_page_cache` → `caching_application` holds `1` or `'1'` (built-in cache)
- **THEN** C-06 reports it once, naming the default scope

#### Scenario: Recommended value or elsewhere
- **WHEN** the key holds the recommended value, or `system` → `full_page_cache` → `caching_application` appears outside `system`, or under `system` → `websites` or `system` → `stores`
- **THEN** C-06 reports nothing
