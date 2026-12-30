# U-CSP-01: Inline script without a nonce in a template of the checkout page

| | |
|---|---|
| Severity | `error` (`magentoPerf.checkoutInlineScript`) |
| Status | experimental, off by default: [calibration round 25](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-25.md) graded 60 findings, all correct, but 34 are scripts that the checkout page does not need |
| Analyzer | PHPStan |
| Upgrade rule | for Magento 2.4.7: runs when the installed version or `--target-version` is 2.4.7 or newer ([configuration](../configuration.md#upgrade-rules)) |
| Protects | compatibility ([ADR 8](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0008-scope-beyond-performance.md)) |

## What it catches

A `<script>` with JavaScript in its body, written as plain HTML in a template that layouts place on the storefront checkout page:

- a template of `checkout_index_index`, or of a handle it includes;
- a template that `default`, or a handle it includes, puts into a container that the checkout page keeps: `after.body.start`, `head.additional`, `content`, `before.body.end` and the other containers of Magento's `empty` and `checkout` page layouts. This is where tag managers, trackers and chat widgets usually are.

The module's template and every theme's copy of it are checked. A template named without a module, as `template="widget.phtml"`, belongs to the module of the block class.

Not reported:
- `type="text/x-magento-init"`, `application/ld+json` and other types that the browser does not run;
- a script with `src`: the policy allows it by its host, which is another question;
- a script with a `nonce` attribute, or with attributes that PHP prints;
- a script rendered by `$secureRenderer->renderTag()`, which is PHP, not a tag;
- a script with `registerInlineScript()` right after it, as Hyvä templates do with `$hyvaCsp`, with nothing but PHP in between;
- a script without PHP in its body whose sha256 hash a `csp_whitelist.xml` allows;
- `onclick` and other event handler attributes: Magento_Checkout keeps `event_handlers` on for this page;
- a template in the header or footer containers, which the checkout page does not have, and a block that the checkout handles remove or hide;
- a project in which a module's `config.xml` sets `csp/mode/storefront_checkout_index_index/report_only` to `1`.

## Why it breaks

Up to Magento 2.4.6 the Content Security Policy is sent as `Content-Security-Policy-Report-Only` on every page: the browser reports a violation and runs the script. From 2.4.7 the checkout page gets the enforced header, and its `script-src` has no `'unsafe-inline'`. The browser does not run an inline script without the nonce of the request or a whitelisted hash:

```
Refused to execute inline script because it violates the following Content Security Policy directive: "script-src ..."
```

Nothing fails on the server and no test of the module notices. What stops depends on the script: a payment button that never appears, an address lookup that does nothing, or a tag manager that no longer sees the checkout step.

## Example

Bad:

```php
<script>
    window.acmePay = {key: '<?= $block->escapeJs($block->getPublicKey()) ?>'};
</script>
```

Good:

```php
<?php /** @var \Magento\Framework\View\Helper\SecureHtmlRenderer $secureRenderer */ ?>
<?= /* @noEscape */ $secureRenderer->renderTag(
    'script',
    [],
    "window.acmePay = {key: '" . $block->escapeJs($block->getPublicKey()) . "'};",
    false
) ?>
```

`renderTag()` adds the nonce of the request to the tag when the policy of the page forbids inline scripts ([InlineUtil.php#L210-L224](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/Csp/Helper/InlineUtil.php#L210-L224)). Magento has the class since 2.4.0, so the same template works before and after the upgrade.

## How to suppress

```php
<?php // @phpstan-ignore-next-line magentoPerf.checkoutInlineScript (reason) ?>
```

A project that keeps the checkout page in report-only mode on purpose needs nothing: the rule reads that setting from a module's `config.xml`. A value set only in the Admin or in `app/etc/env.php` is not seen.

## Known false positives

None in 60 graded findings. Not covered, so possible:
- a script that never renders on the checkout page because of an `ifconfig` that is off, or a condition in the template or its block;
- a block that another layout moves out of a container the checkout page keeps;
- a module that adds its hashes to the policy from PHP.

The rule does not see every blocked script either: a script that a block prints from PHP, that an Admin setting or a CMS block holds, or that a `.html` Knockout template or a JavaScript file inserts is outside it. Hyvä Checkout has its own route and policy (`storefront_hyva_checkout_index_index`) and is not followed.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Content security policies](https://developer.adobe.com/commerce/php/development/security/content-security-policies/) | A | "CSP is configured in `restrict-mode` by default for payment pages"; the header has no `unsafe-inline` in `script-src` there. An inline script needs `SecureHtmlRenderer`, a nonce from `CspNonceProvider`, or its hash in `csp_whitelist.xml`. |
| [Magento Open Source 2.4.7 release notes, Security enhancements](https://experienceleague.adobe.com/en/docs/commerce-operations/release/notes/magento-open-source/2-4-7) | A | From 2.4.7 payment pages are in restrict mode and other pages in report-only mode; before, every page was report-only. This "might block existing inline scripts on payment pages". |
| [Adobe KB: storefront checkout page in CSP restricted mode](https://experienceleague.adobe.com/en/docs/commerce-knowledge-base/kb/troubleshooting/payments/storefront-checkout-page-in-csp-restricted-mode) | A | The symptom on 2.4.7: the checkout page is blank or misses components, with "Refused to execute inline script" in the console. |
| [Magento_Checkout etc/config.xml#L60-L74](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/code/Magento/Checkout/etc/config.xml#L60-L74) | B | `csp/mode/storefront_checkout_index_index/report_only` is `0`, `scripts/inline` is `0` and `scripts/event_handlers` is `1`. |
| [Hyvä: CSP compatibility](https://docs.hyva.io/hyva-themes/writing-code/csp/csp-compatibility.html) | A | An inline script is authorized by `$hyvaCsp->registerInlineScript()` on the line below its closing tag: "There must be no other HTML in between." |

Verified 2026-12-30.
