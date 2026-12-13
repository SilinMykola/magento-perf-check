# Proposal

## Why

A resolver of a field on a type returned inside a list that calls an external service, such as a stock or delivery API, makes one HTTP request per list element. X-GQL-02 counts only database queries, so it misses this; the change `2026-12-13-x-gql-02-follow-resolver-calls` left it out of scope for want of a level A or B source.

Adobe's own sources now cover both halves:
- [GraphQL resolvers](https://developer.adobe.com/commerce/webapi/graphql/develop/resolvers) (level A): loading per element of a list is expensive; use batch resolvers.
- [Inventory status checks: development and performance considerations](https://experienceleague.adobe.com/en/docs/commerce-learn/tutorials/orders/checking-inventory-status) (level A, Adobe Commerce tutorial, last updated November 13, 2026): "Doing a real-time inventory check to an external system is risky", and it asks "What happens to the response time under load".

## What Changes

- X-GQL-02 counts a synchronous HTTP request where it counts a query, directly in the resolver and in a method the resolver calls, with the same exemptions (batch resolver, deferred closure, constructor, kept result, fallback, value the parent filled).
- A request is a call of `get()` or `post()` on `Magento\Framework\HTTP\ClientInterface`, `send()` or `dispatch()` on `Laminas\Http\Client`, `send()` or `request()` on `GuzzleHttp\ClientInterface`, `get()`, `head()`, `put()`, `post()`, `patch()` or `delete()` on `GuzzleHttp\Client`, `sendRequest()` on `Psr\Http\Client\ClientInterface`, and `read()` or `multiRequest()` on `Magento\Framework\HTTP\Adapter\Curl`. Not `Magento\Framework\HTTP\ZendClient::request()`: since Magento 2.4.6 it only triggers a deprecation and sends nothing (seen in Magento 2.4.9, December 2026).
- Not counted: asynchronous requests (`Magento\Framework\HTTP\AsyncClientInterface`, Guzzle's `*Async()`), which return a deferred value; `curl_exec()` and other functions, which the method-call collectors do not see; `\SoapClient` and payment gateway clients.
- The message says "makes an HTTP request" and "one request per list element"; the identifier, severity and the messages for queries do not change.
- P-LOOP-12 does not count HTTP requests: its scope stays database queries.
- X-GQL-02 stays experimental.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `graphql-rules`: X-GQL-02 also reports a synchronous HTTP request per list element.

## Impact

`QueryCall` (a new `httpRequest()`), `QueryCallCollector` (an `http` flag), `ResolverQueryRule`, `ResolverCallCollector`, `ResolverCallQueryRule`, `CollectionForeachCollector` (entry shape), fixtures and tests, `docs/rules/X-GQL-02.md` with a second level A source in Basis, `CHANGELOG.md`.
