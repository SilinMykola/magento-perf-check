# Design

## Decisions

1. **A kind of X-GQL-02, not a new rule.** A request per list element is the same N+1 with the same fix (a batch resolver or one batched call). A separate ID would duplicate X-GQL-02's list-field detection and exemptions.
2. **`QueryCall::httpRequest()`.** A map from client type to request methods, without `Magento\Framework\HTTP\ZendClient`, whose `request()` only triggers a deprecation since 2.4.6; a call counts when the receiver's type is an object of that type. Only synchronous calls: an asynchronous one returns a deferred value, which resolvers use to batch.
3. **One more flag in `QueryCallCollector`.** `http` marks a request; `resolver` is true for it, `loop` false, so P-LOOP-12 skips it. `CollectionForeachCollector` entries get `http: false`. `ResolverCallCollector` skips a call that is itself a request, as it does for a query, so a client call is reported once.
4. **Messages.** The words change with the kind: "runs a query … it runs … one query" for a query, "makes an HTTP request … it calls … one request" for a request. Query messages stay as they are, so baselines keep matching.
5. **Functions not covered.** `curl_exec()` and `file_get_contents()` on a URL are function calls; the collectors are built on method calls. Named on the rule page as not seen.
