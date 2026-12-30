# Proposal

## Why

CSS merging locked on in `app/etc/config.php` is a store-wide performance setting that Adobe documents. Found while comparing other Magento report tools (PiotrSiejczuk/m2-performance-review reads the same setting from the database). Sources: A: [Adobe: Configuration best practices](https://experienceleague.adobe.com/en/docs/commerce-operations/performance-best-practices/configuration) ("We do not recommend using deprecated settings like merging JS and CSS files"); [Adobe: Optimize resource files](https://experienceleague.adobe.com/en/docs/commerce-operations/implementation-playbook/best-practices/development/optimize-css-js-files) ("Do not merge or bundle files if your deployment uses HTTP/2"); Hyvä: [Getting started](https://docs.hyva.io/hyva-themes/getting-started/index.html) asks for `merge_css_files 0`. B: [View/Asset/Config.php](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/View/Asset/Config.php#L55-L61) reads it per store view.

Measured on 2026-12-19: 0 such values in the `config.php` of the six private stores and the calibration project, and the corpus has no `system` section (as in round 14 for C-02). **Gate:** implement this change only after a store that locks the setting is found, so the rule can be calibrated; until then it stays a plan.

## What Changes

- New experimental rule C-03: `dev/css/merge_css_files` set to the value Adobe advises against in `app/etc/config.php`, at `warning`.
- The playbook page also shows `config:set --lock-config dev/css/merge_css_files 1` for cloud, so Adobe is not unanimous; the rule stays experimental and its page says so.

## Capabilities

### New Capabilities

### Modified Capabilities
- `settings-rules`: adds the requirement for C-03.

## Impact

- A rule class next to `src/Project/MergeJsFilesRule.php`, reusing `src/Project/ConfigPhpValues.php`; fixtures; `docs/rules/C-03.md` with a Basis section; SPEC section 4.8; `docs/rules.md`; CHANGELOG `Added`.
- Rule IDs are a cross-repository contract only when named elsewhere; this one is new.
