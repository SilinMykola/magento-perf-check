# P-EXT-03: calibration grades, round 24

All 10 findings. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the code; see [round 24](../../round-24.md). The stores are private, so their code is described, not listed; a row with a range is several findings in one class or template.

| # | where | what | verdict | reason |
|---|---|---|---|---|
| 1 | store C | the ERP client that a queue consumer uses | TP-low | queue consumer |
| 2 | store C | a cache warmer | TP-low | cron job |
| 3 | store C | the contact form, sent to a CRM in a GraphQL mutation | TP | the visitor waits for the answer |
| 4 | store C | the unsubscribe call of an observer after a newsletter subscriber is saved | TP | a storefront action waits for the answer |
| 5–6 | store C | an order client that GraphQL resolvers call | TP | the visitor waits for the answer |
| 7 | store C | a webhook client that plugins call after an entity is saved | TP-low | admin saves |
| 8–10 | store C | a REST client class | TP-low | no caller found in the store |
