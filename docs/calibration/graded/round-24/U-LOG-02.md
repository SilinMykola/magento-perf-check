# U-LOG-02: calibration grades, round 24

All 6 findings. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the code; see [round 24](../../round-24.md). The stores are private, so their code is described, not listed; a row with a range is several findings in one class or template.

| # | where | what | verdict | reason |
|---|---|---|---|---|
| 1–5 | store C | the handler and the three processors of a custom logger that the ERP integration uses | TP | PHP cannot load the classes, so what logs through them fails |
| 6 | store F | the formatter of a module vendor's debug helper | TP-low | debug code |
