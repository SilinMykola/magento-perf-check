## ADDED Requirements

### Requirement: C-03 css merging locked on in app/etc/config.php
C-03 SHALL report each `dev` → `css` → `merge_css_files` under `system` → `default`, `system` → `websites` → `<code>` or `system` → `stores` → `<code>` in `app/etc/config.php` whose value is true for PHP, as `isSetFlag()` reads it, at `warning`, on the line of the value. Other values, the same key in any other place, and settings in `app/etc/env.php` or the database SHALL NOT be reported. The rule SHALL be experimental.

#### Scenario: Locked to the value Adobe advises against
- **WHEN** `system` → `default` → `dev` → `css` → `merge_css_files` holds true for PHP
- **THEN** C-03 reports it once, naming the default scope

#### Scenario: Recommended value or elsewhere
- **WHEN** the key holds the recommended value, or `dev` → `css` → `merge_css_files` appears outside `system`
- **THEN** C-03 reports nothing
