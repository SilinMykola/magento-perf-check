## ADDED Requirements

### Requirement: P-EXT-03 HTTP client without a timeout
P-EXT-03 SHALL report, as `warning`, a `get()` or `post()` on `Magento\Framework\HTTP\Client\Curl`, `Magento\Framework\HTTP\Client\Socket` or `Magento\Framework\HTTP\ClientInterface` in a class that never sets a timeout. It SHALL NOT report a class that calls `setTimeout()`, names `CURLOPT_TIMEOUT`, `CURLOPT_TIMEOUT_MS` or `CURLOPT_FILE`, or passes options it does not name; a client that is a parameter, the result of another object's method other than `create()`, a property of a parent class or a subclass; a class in an `Adminhtml` namespace; and a console command. It SHALL be experimental.

#### Scenario: Injected client
- **WHEN** a class calls `$this->curl->post($url, $data)` and sets no timeout anywhere
- **THEN** P-EXT-03 reports it

#### Scenario: Timeout in the constructor
- **WHEN** the constructor calls `$this->curl->setTimeout(5)`
- **THEN** P-EXT-03 reports nothing in that class

#### Scenario: Client from a helper
- **WHEN** a method calls `$curl = $this->helper->getClient();` and then `$curl->get($url)`
- **THEN** P-EXT-03 reports nothing
