# Proposal

## Why

Magento 2.4.7 enforces the Content Security Policy on the storefront checkout page. An inline `<script>` that a module or theme writes into a template of that page is no longer run by the browser, and nothing on the server shows it: the payment button, the address lookup or the tag manager is just gone. No rule looks at this, and no upgrade rule covers 2.4.7.

| Source | Level | What it says |
|---|---|---|
| [Adobe: Content security policies](https://developer.adobe.com/commerce/php/development/security/content-security-policies/) | A | Payment pages are in restrict mode by default, and their `script-src` has no `unsafe-inline`; an inline script needs `SecureHtmlRenderer`, a nonce or a whitelisted hash. |
| [Magento Open Source 2.4.7 release notes](https://experienceleague.adobe.com/en/docs/commerce-operations/release/notes/magento-open-source/2-4-7) | A | From 2.4.7; before, every page was report-only. The change "might block existing inline scripts on payment pages". |
| [Magento_Checkout etc/config.xml#L60-L74](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/Checkout/etc/config.xml#L60-L74) | B | `report_only` 0, `scripts/inline` 0, `scripts/event_handlers` 1 for `storefront_checkout_index_index`. |

## What Changes

- New upgrade rule U-CSP-01 for Magento 2.4.7, `error`, experimental: an inline script without a nonce in a template that `checkout_index_index` places.
- New upgrade rule U-CSP-02 for Magento 2.4.7, `warning`, experimental: the same in a template that `default.xml` puts on every page, in a container the checkout page keeps.
- The project index records which template files are on the checkout page and by which of the two layouts, whether a module's `config.xml` keeps that page in report-only mode, and the script hashes of `csp_whitelist.xml`.
- Calibration round 25: U-CSP-01 has 10 graded findings, all `TP`; U-CSP-02 has 63, all correct, with an impact share of 29 %. Both stay experimental: U-CSP-02 by the entry bar, U-CSP-01 until the owner decides on a sample that only just meets it.

The default set does not change, so no CI result changes.

## Impact

- `src/PhpStan/Rule/CheckoutInlineScriptRule.php`, `src/Project/ProjectIndex.php`, `src/Project/ProjectIndexBuilder.php`, `src/PhpStan/TemplateMarkup.php`, `src/Rule/catalog.php`, `extension-experimental.neon`
- Docs: rule page, SPEC, rules.md, README, changelog, round 25
