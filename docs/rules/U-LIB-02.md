# U-LIB-02: Laminas class of a package that Magento does not install from 2.4.8

| | |
|---|---|
| Severity | `error` (`magentoPerf.removedLaminasClass`) |
| Status | experimental, off by default: calibration rounds [23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md) and [24](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-24.md) graded 39 findings, all correct, but 23 break only an admin action or a rare case (impact share 41 %). Enable it with `enabled: true` in `magento-perf-check.neon` |
| Analyzer | PHPStan |
| Upgrade rule | for Magento 2.4.8: runs when the installed version or `--target-version` is 2.4.8 or newer ([configuration](../configuration.md#upgrade-rules)) |
| Protects | compatibility ([ADR 8](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0008-scope-beyond-performance.md)) |

## What it catches

A class of `laminas-crypt`, `laminas-db`, `laminas-file`, `laminas-mail`, `laminas-math`, `laminas-mime` or `laminas-oauth`. Other Laminas packages are still there.

Only code that fails without the class counts: `new`, a static call or property, a class constant, `extends` and `implements`.

Not reported:
- a `catch`, an `instanceof`, `::class`, a type declaration or a doc comment: they do not load the class;
- a class that looks at the version it runs on: it calls `class_exists()`, `interface_exists()`, `method_exists()` or `version_compare()`, or a method that by its name asks for the version of Magento, such as `versionCompare()` or `getMagentoVersion()`, or it calls `getVersion()` and uses `ProductMetadataInterface`. Modules for several Magento versions keep the code of the old ones that way, often behind a check in another method, so the whole class is left out, also when the check is about something else;
- a package that the project keeps: its `composer.json` requires it, or an installed package does that is not from `magento/*`, `mage-os/*` or `laminas/*`. A `require` in a module under `app/code` installs nothing, so it does not count.

## Why it breaks

Magento 2.4.8 sends mail through `symfony/mailer` and dropped these packages from its `composer.json` and `composer.lock`, so such code throws `Error: Class "Laminas\Mime\Part" not found`.

## Example

Bad:

```php
$part = new \Laminas\Mime\Part($content);
```

Good:

```php
$part = new \Symfony\Component\Mime\Part\DataPart($content, $fileName, $type);
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.removedLaminasClass (reason)
```

## Known false positives

- A module that guards the old code in a way the list above does not name.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [composer.json at 2.4.7#L49-L62](https://github.com/magento/magento2/blob/fcebd3a4ad2a6863af2e2092f5e548cbd81cb0f8/composer.json#L49-L62) | B | Requires `laminas-db`, `laminas-file`, `laminas-mail`, `laminas-mime` and `laminas-oauth`; the `composer.lock` of 2.4.7 also has `laminas-crypt` and `laminas-math`. |
| [composer.json at 2.4.8#L88](https://github.com/magento/magento2/blob/94b8544e82fd84d1443060cddb5481b7fd462de2/composer.json#L88) | B | Requires `symfony/mailer` and none of these packages; neither has its `composer.lock`. |

Verified 2026-12-29.
