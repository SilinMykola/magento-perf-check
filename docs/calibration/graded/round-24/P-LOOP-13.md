# P-LOOP-13: calibration grades, round 24

All 7 findings. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the code; see [round 24](../../round-24.md). The stores are private, so their code is described, not listed; a row with a range is several findings in one class or template.

| # | where | what | verdict | reason |
|---|---|---|---|---|
| 1 | store C | a lookup of an option value for a cart item, inside a loop with a condition on label and value | FP | the condition holds for one option, so there is at most one query |
| 2 | store D | a console command that looks up every image file of the media gallery | TP-low | clean-up command |
| 3–5 | store F | a collection of help desk departments that fetches the same linkage rows again for every department | TP-low | a store has a few departments |
| 6 | store F | an admin grid of loyalty accounts, the customer row per grid row | TP | a query per row on every load of the grid |
| 7 | store F | a collection of loyalty transactions, the customer row per transaction | TP | a query per transaction wherever the collection is loaded, the storefront included |
