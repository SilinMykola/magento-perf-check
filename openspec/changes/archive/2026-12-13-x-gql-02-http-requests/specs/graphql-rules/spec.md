## ADDED Requirements

### Requirement: X-GQL-02 HTTP requests per list element
X-GQL-02 SHALL count a synchronous HTTP request wherever it counts a query, in the resolver and in a method it calls, with the same exemptions. The message SHALL say "makes an HTTP request" and "one request per list element".

#### Scenario: Request in the resolver
- **WHEN** the resolver of a field on a type returned inside a list calls `$this->curl->get($url)` on `Magento\Framework\HTTP\Client\Curl`
- **THEN** X-GQL-02 reports the call as an HTTP request

#### Scenario: Request in a called method
- **WHEN** the resolver calls `StockApi::fetch()`, which calls `request()` on `GuzzleHttp\ClientInterface`
- **THEN** X-GQL-02 reports the call into `StockApi::fetch()`, naming the request and its line

#### Scenario: Asynchronous request
- **WHEN** the resolver calls `requestAsync()` on a Guzzle client or `request()` on `Magento\Framework\HTTP\AsyncClientInterface`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Request kept by the called method
- **WHEN** the called method keeps the response per object, as in `$this->stock ??= $this->client->request('GET', $url)`
- **THEN** X-GQL-02 reports nothing

#### Scenario: Not for P-LOOP-12
- **WHEN** a method that makes an HTTP request is called in a loop outside a resolver
- **THEN** P-LOOP-12 reports nothing for it

#### Scenario: Other client methods
- **WHEN** the resolver calls `setHeaders()` or `getBody()` on `Magento\Framework\HTTP\ClientInterface`
- **THEN** X-GQL-02 reports nothing

### Requirement: X-GQL-02 HTTP request calls
A request SHALL be `get()` or `post()` on `Magento\Framework\HTTP\ClientInterface`, `send()` or `dispatch()` on `Laminas\Http\Client`, `send()` or `request()` on `GuzzleHttp\ClientInterface`, a verb method of `GuzzleHttp\Client`, `sendRequest()` on `Psr\Http\Client\ClientInterface`, or `read()` or `multiRequest()` on `Magento\Framework\HTTP\Adapter\Curl`.

#### Scenario: Each client
- **WHEN** a resolver calls each of these
- **THEN** X-GQL-02 reports each call
