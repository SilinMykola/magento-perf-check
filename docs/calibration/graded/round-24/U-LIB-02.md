# U-LIB-02: calibration grades, round 24

All 18 findings. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the code; see [round 24](../../round-24.md). The stores are private, so their code is described, not listed; a row with a range is several findings in one class or template.

| # | where | what | verdict | reason |
|---|---|---|---|---|
| 1–9 | store D | a custom e-mail message class set as the `preference` of `EmailMessageInterface` | TP | every e-mail of the store |
| 10–13 | store D | a plugin on the transport builder that adds mail headers | TP | every e-mail of the store |
| 14–18 | store D | a message class for export documents, sent when a shipment is created in the admin | TP-low | admin only |
