# P-EXT-03: Magento HTTP client used without a timeout

| | |
|---|---|
| Severity | `warning` |
| Status | experimental, off by default: [calibration round 23](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-23.md) found 32 findings, all correct, but 17 are cron jobs, version checks and admin tools (impact share 47 %). Enable it with `enabled: true` in `magento-perf-check.neon` |
| Analyzer | PHPStan, identifier `magentoPerf.httpClientWithoutTimeout` |

## What it catches

A `get()` or `post()` on `Magento\Framework\HTTP\Client\Curl`, `Magento\Framework\HTTP\Client\Socket` or `Magento\Framework\HTTP\ClientInterface`, which is `Curl` by default, in a class that never sets a timeout.

Not reported:
- a class that calls `setTimeout()`, names `CURLOPT_TIMEOUT` or `CURLOPT_TIMEOUT_MS`, or passes `setOption()` or `setOptions()` a value that may hold one;
- a client that comes from elsewhere and may be configured there: a parameter of the method, the result of another object's method, a property of a parent class, a subclass of the client;
- a class that names `CURLOPT_FILE`: it downloads a file, which may take long;
- classes in an `Adminhtml` namespace and console commands: the rule looks for requests that visitors wait for, although an admin request holds a PHP process too;
- other clients, such as Guzzle, Laminas or `curl_init()`.

## Why it hurts performance

The client waits up to 300 seconds until `setTimeout()` changes it. When the remote service hangs, the PHP process that serves the request waits with it. Requests during checkout or login that wait this way can use up the PHP processes that serve the shop.

## Example

Bad:

```php
$this->curl->post($this->config->getVerifyUrl(), $data);
```

Good:

```php
$this->curl->setTimeout(5);
$this->curl->post($this->config->getVerifyUrl(), $data);
```

Handle the exception that the client throws when the time is up.

## How to suppress

```php
// @phpstan-ignore magentoPerf.httpClientWithoutTimeout (reason)
```

## Known false positives

- A timeout set in `di.xml` through a plugin or a replaced client is not seen.
- A cron job can afford to wait longer than a storefront request.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Client/Curl.php#L75-L79](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/HTTP/Client/Curl.php#L75-L79) | B | `$_timeout = 300`, the request timeout. |
| [Client/Curl.php#L386-L388](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/HTTP/Client/Curl.php#L386-L388) | B | `makeRequest()` passes it to curl as `CURLOPT_TIMEOUT`. |
| [app/etc/di.xml#L215](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/app/etc/di.xml#L215) | B | `ClientInterface` is `Curl`. |
| [Adobe: Backend performance](https://experienceleague.adobe.com/en/docs/commerce-operations/implementation-playbook/best-practices/maintenance/backend-performance) | A | Lists third-party API calls among what to analyze when the backend is slow. |

That a hanging service can take every PHP process is an inference from these sources, not a statement of them. Verified 2026-12-29.
