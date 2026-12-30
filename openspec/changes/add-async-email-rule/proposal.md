# Proposal

## Why

Synchronous sales e-mails locked in `app/etc/config.php` is a store-wide performance setting that Adobe documents. Found while comparing other Magento report tools (PiotrSiejczuk/m2-performance-review reads the same setting from the database). Sources: A: [Adobe: Sales emails](https://experienceleague.adobe.com/en/docs/commerce-admin/config/sales/sales-emails) ("It is recommended that you enable Asynchronous sending."); [Adobe: Configuration best practices](https://experienceleague.adobe.com/en/docs/commerce-operations/performance-best-practices/configuration). B: [OrderSender.php](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/Sales/Model/Order/Email/Sender/OrderSender.php#L107) reads it from the global config; default 0 in [Sales config.xml](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/Sales/etc/config.xml#L38).

Measured on 2026-12-19: 0 such values in the `config.php` of the six private stores and the calibration project, and the corpus has no `system` section (as in round 14 for C-02). **Gate:** implement this change only after a store that locks the setting is found, so the rule can be calibrated; until then it stays a plan.

## What Changes

- New experimental rule C-04: `sales_email/general/async_sending` set to the value Adobe advises against in `app/etc/config.php`, at `warning`.
- Asynchronous sending needs cron; a store without cron is the reason someone locks it off, so the message names that.

## Capabilities

### New Capabilities

### Modified Capabilities
- `settings-rules`: adds the requirement for C-04.

## Impact

- A rule class next to `src/Project/MergeJsFilesRule.php`, reusing `src/Project/ConfigPhpValues.php`; fixtures; `docs/rules/C-04.md` with a Basis section; SPEC section 4.8; `docs/rules.md`; CHANGELOG `Added`.
- Rule IDs are a cross-repository contract only when named elsewhere; this one is new.
