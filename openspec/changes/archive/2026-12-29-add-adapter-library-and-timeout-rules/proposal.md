# Proposal

## Why

The catalog finds N+1 queries through models, repositories and collections, but not the same loop written with the database adapter, although `fetchOne()` in a loop is as common in modules. For upgrades it covers console commands and two smaller changes, not the ones that break most modules on 2.4.6 and 2.4.8: Zend Framework 1 and laminas-mail are gone, and Monolog 3 refuses handlers that take an array.

| Source | Level | What it says |
|---|---|---|
| [Adobe: Security, performance, and data handling](https://developer.adobe.com/commerce/php/best-practices/extensions/security) | A | "Running SQL queries in a loop often results in a performance bottleneck." Indexes "can hit performance; only add indexes when necessary." |
| [Adobe: Backward-incompatible changes](https://developer.adobe.com/commerce/php/development/backward-incompatible-changes/) | A | 2.4.8: `write(array $record)` must become `write(LogRecord $record)`. 2.4.6: the Zend libraries are replaced with Laminas. |
| [Client/Curl.php#L75-L79](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/HTTP/Client/Curl.php#L75-L79) | B | The timeout of Magento's HTTP client is 300 seconds. |
| `composer.json` and `composer.lock` of the tags 2.4.4 to 2.4.9 | B | Which release dropped which library. |

U-JS-01 and U-LOG-01 were correct in every graded finding, but had too few of them, or too few that mattered, because the corpus holds versions of modules that their authors have already fixed.

## What Changes

- P-LOOP-13 (adapter fetch in a loop, `warning`) and P-LOOP-14 (adapter write in a loop, `info`).
- P-EXT-03 (Magento HTTP client without a timeout, `warning`).
- X-DB-03 (index that is the start of a longer key, `info`).
- U-LIB-01 (Zend Framework 1, 2.4.6), U-LIB-02 (Laminas packages, 2.4.8) and U-LOG-02 (Monolog 3, 2.4.8), at `error`.
- Calibration round 23, which also takes modules as they were on the day before a release. It puts P-LOOP-13, U-LOG-02, U-JS-01 and U-LOG-01 in the default set; the other five stay experimental.

**This can change a CI result:** four rules join the default set, three of them at `error` on a project on the release they name, or with such a `--target-version`.
