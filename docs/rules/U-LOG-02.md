# U-LOG-02: Monolog handler, formatter or processor that takes the record as an array

| | |
|---|---|
| Severity | `error` (`magentoPerf.monologRecordParameter`) |
| Status | default set ([calibration round 23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md)) |
| Analyzer | PHPStan |
| Upgrade rule | for Magento 2.4.8: runs when the installed version or `--target-version` is 2.4.8 or newer ([configuration](../configuration.md#upgrade-rules)) |
| Protects | compatibility ([ADR 8](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0008-scope-beyond-performance.md)) |

## What it catches

A class that declares, with `array` as the type of its first parameter:
- `handle()` or `isHandling()` of a `Monolog\Handler\HandlerInterface`, which every handler of a Magento module is, or `write()` of an `AbstractProcessingHandler`, such as `Magento\Framework\Logger\Handler\Base`;
- `format()` of a `Monolog\Formatter\FormatterInterface`;
- `__invoke()` of a `Monolog\Processor\ProcessorInterface`.

A method that the class takes from a trait counts too, and is reported on the line of the class.

Not reported:
- a parameter without a type, which works with both versions;
- a named class in an `if` branch, usually one variant behind a version check;
- a processor that is a plain callable, without the interface;
- Composer plugins.

## Why it breaks

Magento 2.4.8 moved from Monolog 2 to Monolog 3, which passes a `Monolog\LogRecord` object instead of an array and declares it in the signatures. PHP refuses to load a class that still declares `array`:

```
Fatal error: Declaration of Handler::isHandling(array $record): bool must be compatible with
Monolog\Handler\AbstractHandler::isHandling(Monolog\LogRecord $record): bool
```

A handler is built together with its logger, so every class that gets the logger fails, also when nothing is logged. In a payment module that is the checkout.

## Example

Bad:

```php
protected function write(array $record): void
{
    $this->send($record['message']);
}
```

Good:

```php
protected function write(LogRecord $record): void
{
    $this->send($record->message);
}
```

## How to suppress

```php
// @phpstan-ignore magentoPerf.monologRecordParameter (reason)
```

A class for both Monolog versions can leave the type out: `protected function write($record): void`. A `LogRecord` can be read like an array.

## Known false positives

None known: 17 findings graded, all correct.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Adobe: Backward-incompatible changes, 2.4.8](https://developer.adobe.com/commerce/php/development/backward-incompatible-changes/) | A | "The argument type needs to be updated to `LogRecord $record` instead of `array $record`." |
| [composer.json at 2.4.8#L76](https://github.com/magento/magento2/blob/94b8544e82fd84d1443060cddb5481b7fd462de2/composer.json#L76), [at 2.4.7#L78](https://github.com/magento/magento2/blob/fcebd3a4ad2a6863af2e2092f5e548cbd81cb0f8/composer.json#L78) | B | 2.4.8 requires `monolog/monolog` `^3.6`, 2.4.7 `^2.7`. |
| [Logger/Handler/Base.php#L91](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/Logger/Handler/Base.php#L91) | B | Magento's own base handler declares `write(LogRecord $record)`. |

Verified 2026-12-29.
