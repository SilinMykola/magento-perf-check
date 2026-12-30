# U-LIB-01: Zend Framework 1 class that Magento does not install from 2.4.6

| | |
|---|---|
| Severity | `error` (`magentoPerf.removedZendClass`) |
| Status | default set ([calibration round 24](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-24.md)) |
| Analyzer | PHPStan |
| Upgrade rule | for Magento 2.4.6: runs when the installed version or `--target-version` is 2.4.6 or newer ([configuration](../configuration.md#upgrade-rules)) |
| Protects | compatibility ([ADR 8](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0008-scope-beyond-performance.md)) |

## What it catches

A class of Zend Framework 1, such as `Zend_Json`, `Zend_Validate`, `Zend_Filter_Input`, `Zend_Http_Client`, `Zend_Date` or `Zend_Currency`. `Zend_Cache`, `Zend_Db`, `Zend_Exception`, `Zend_Loader`, `Zend_Log`, `Zend_Memory` and `Zend_Pdf` are left out: Magento still installs them as `magento/zend-*` packages.

Only code that fails without the class counts: `new`, a static call or property, a class constant, `extends` and `implements`.

Not reported:
- a `catch`, an `instanceof`, `::class`, a type declaration or a doc comment: they do not load the class;
- a class that looks at the version it runs on: it calls `class_exists()`, `interface_exists()`, `method_exists()` or `version_compare()`, or a method that by its name asks for the version of Magento, such as `versionCompare()` or `getMagentoVersion()`, or it calls `getVersion()` and uses `ProductMetadataInterface`. Modules for several Magento versions keep the code of the old ones that way, often behind a check in another method, so the whole class is left out, also when the check is about something else;
- a package that the project keeps: its `composer.json` requires it, or an installed package does that Magento did not bring. What Magento requires changes with the upgrade, so it keeps nothing: `colinmollenhour/php-redis-session-abstract` of Magento 2.1.7 requires Zend Framework 1. A `require` in a module under `app/code` installs nothing, so it does not count.

## Why it breaks

Up to 2.4.5 Magento required `magento/zendframework1`. From 2.4.6 it does not, so such code throws `Error: Class "Zend_Json" not found`. In a template that is the whole page. The 2.4.4 and 2.4.5 patch lines keep the package (checked at 2.4.4-p13 and 2.4.5-p14).

## Example

Bad:

```php
$config = \Zend_Json::encode($this->getConfig());
```

Good:

```php
$config = $this->serializer->serialize($this->getConfig()); // Magento\Framework\Serialize\Serializer\Json
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.removedZendClass (reason)
```

## Known false positives

- A class that Magento code generation or a stub of the project provides under the same name.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Backward-incompatible changes, 2.4.6](https://developer.adobe.com/commerce/php/development/backward-incompatible-changes/) | A | `Zend_Filter`, `Zend_HTTP`, `Zend_Json` and `Zend_Validate` are replaced with the laminas packages. |
| [composer.json at 2.4.5#L69](https://github.com/magento/magento2/blob/1df4565907d40f14ee1c753cc2de2ce567bfa8d7/composer.json#L69) | B | Requires `magento/zendframework1`. |
| [composer.json at 2.4.6#L75-L77](https://github.com/magento/magento2/blob/d846142a3ab8b49597dfb8bd7508d875efdab19a/composer.json#L75-L77) | B | Requires only `magento/zend-cache`, `zend-db` and `zend-pdf`. |

Verified 2026-12-29.
