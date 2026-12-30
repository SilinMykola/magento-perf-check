# Proposal

## Why

Built-in Full Page Cache locked in `app/etc/config.php` is a store-wide performance setting that Adobe documents. Found while comparing other Magento report tools (PiotrSiejczuk/m2-performance-review reads the same setting from the database). Sources: A: [Adobe: Configure Varnish](https://experienceleague.adobe.com/en/docs/commerce-operations/configuration-guide/cache/varnish/config-varnish) ("We strongly recommend you use Varnish in production."); [Adobe: System configuration](https://experienceleague.adobe.com/en/docs/commerce-admin/config/advanced/system) ("Built-in Application - Not recommended for the production environment."). B: [PageCache/Model/Config.php](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/PageCache/Model/Config.php#L28-L37) (`BUILT_IN = 1`), default 1 in [PageCache config.xml](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/PageCache/etc/config.xml#L25).

Measured on 2026-12-19: 0 such values in the `config.php` of the six private stores and the calibration project, and the corpus has no `system` section (as in round 14 for C-02). **Gate:** implement this change only after a store that locks the setting is found, so the rule can be calibrated; until then it stays a plan.

## What Changes

- New experimental rule C-06: `system/full_page_cache/caching_application` set to the value Adobe advises against in `app/etc/config.php`, at `warning`.
- The default is already 1, so only an explicit lock is reported, not its absence. Values other than 1, such as the one a CDN module writes, are not reported; which value Fastly writes was not checked.

## Capabilities

### New Capabilities

### Modified Capabilities
- `settings-rules`: adds the requirement for C-06.

## Impact

- A rule class next to `src/Project/MergeJsFilesRule.php`, reusing `src/Project/ConfigPhpValues.php`; fixtures; `docs/rules/C-06.md` with a Basis section; SPEC section 4.8; `docs/rules.md`; CHANGELOG `Added`.
- Rule IDs are a cross-repository contract only when named elsewhere; this one is new.
