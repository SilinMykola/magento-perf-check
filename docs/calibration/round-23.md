# Calibration, round 23

This round measures seven new rules, P-LOOP-13, P-LOOP-14, P-EXT-03, X-DB-03, U-LIB-01, U-LIB-02 and U-LOG-02, and measures the upgrade rules U-JS-01 and U-LOG-01 again (change add-adapter-library-and-timeout-rules). The verdicts and thresholds are those of round 1 ([`docs/calibration.md`](../calibration.md)): an experimental rule enters the default set with at least 10 graded findings, the precision its severity asks for and an impact share of at least 50 %. Rules not listed keep their earlier result.

## Why snapshots

An upgrade rule finds code that a Magento release breaks. The corpus holds modules in versions that already support Magento 2.4.9, so their authors have fixed that code, and earlier rounds had too few findings to decide on U-JS-01. This round takes the same kind of modules as they were on the day before the release: the last commit of the default branch before 2022-04-12 (2.4.4), 2023-03-14 (2.4.6) and 2025-04-08 (2.4.8).

## Run

- **Projects:**
  - the core: `app/code/Magento` and `lib/internal/Magento` of a checkout of magento/magento2 at a385d02f, installed with Composer from its lock file;
  - the corpus: the modules of the `packagist`, `extended`, `github` and `github2` parts ([`corpus.json`](corpus.json));
  - the modules of 222 GitHub repositories that `corpus.json` lists as skipped, at their current default branch: 254 modules, most of them older than Magento 2.4.6. No earlier round used them;
  - the snapshots, from the 361 repositories of the two GitHub parts, skipped ones included, and 40 more of well-known payment, tax, shipping, search and mail modules, chosen by name before any run. Only modules with a text match for the code a rule looks for were analyzed: 60, 91 and 17 modules, listed with their commits in [`snapshots.json`](snapshots.json).
- **Code:** 0.14.0-dev with the nine rules enabled and `--target-version=2.4.9`, on 2026-12-29, PHP 8.3, PHPStan 2. The runs are not stored.
- **Sample:** every finding, or 30 where there are more. The graded files are in [`graded/round-23/`](graded/round-23/).
- **Grading:** each finding was graded once, by one grader, from the code. For upgrade rules `TP` means that it breaks a storefront, order or integration flow, and `TP-low` that only an admin action, a set-up step or a rare failure path breaks, as in [round 19](round-19.md).
- **Changed while grading:** the first runs showed false positives, and the rules were changed before the final run that the table counts. P-LOOP-13 and P-LOOP-14 now leave out loops over tables, columns, prepared statements and lists for an `IN` condition, literal arrays and setup code; P-EXT-03 file downloads, clients configured elsewhere, admin classes and console commands; U-LIB-01 and U-LIB-02 classes that check the version they run on. So the precision is optimistic for code the rules have not seen.
- **Other rules:** on the corpus, every rule that existed before gives the same 2241 findings before and after this change.
- **Checked by running:** with the Monolog of this Magento, PHP stops at a handler with `isHandling(array $record)` with "must be compatible with Monolog\Handler\AbstractHandler::isHandling(Monolog\LogRecord $record)". `Zend_Json`, `Zend_Validate`, `Zend_Http_Client` and the other ZF1 classes of the graded findings, and `Laminas\Mime`, `Laminas\Mail`, `Laminas\Db` and `Laminas\Crypt`, cannot be loaded there.

## Results

| Rule | Severity | Findings | Sampled | TP | TP-low | FP | Unclear | Precision | Impact share | Decision |
|---|---|---|---|---|---|---|---|---|---|---|
| [P-LOOP-13](../rules/P-LOOP-13.md) | warning | 22 | 22 | 12 | 9 | 1 | 0 | 95 % | 57 % | default set |
| [U-LOG-02](../rules/U-LOG-02.md) | error | 17 | 17 | 16 | 1 | 0 | 0 | 100 % | 94 % | default set |
| [U-JS-01](../rules/U-JS-01.md) | error | 22 | 22 | 11 | 11 | 0 | 0 | 100 % | 50 % | default set |
| [U-LOG-01](../rules/U-LOG-01.md) | error | 221 | 30 | 27 | 3 | 0 | 0 | 100 % | 90 % | default set |
| [U-LIB-01](../rules/U-LIB-01.md) | error | 98 | 30 | 15 | 15 | 0 | 0 | 100 % | 50 % | experimental |
| [U-LIB-02](../rules/U-LIB-02.md) | error | 21 | 21 | 3 | 18 | 0 | 0 | 100 % | 14 % | experimental |
| [P-EXT-03](../rules/P-EXT-03.md) | warning | 32 | 32 | 15 | 17 | 0 | 0 | 100 % | 47 % | experimental |
| [P-LOOP-14](../rules/P-LOOP-14.md) | info | 32 | 32 | 4 | 28 | 0 | 0 | 100 % | 12 % | experimental |
| [X-DB-03](../rules/X-DB-03.md) | info | 27 | 27 | 7 | 20 | 0 | 0 | 100 % | 26 % | experimental |

**P-LOOP-13.** 12 of the 22 findings are one module, the Akeneo connector, and 10 of the 12 `TP`. Without it the rule has 10 findings, 9 of them correct and 2 `TP`. The core has 4, two of them in the product import. The false positive is a loop over product types whose select, built in another method, reads another table each time.

**U-LOG-02.** 7 modules; 9 of the findings are the AvaTax module, without which 7 of 8 are `TP`. Four findings of a second copy of the same files are not counted.

**U-JS-01.** 7 modules; 14 of the findings are one payment module. The impact share is on the line. Rounds [18](round-18.md) and [22](round-22.md) add four other findings, all correct, as two of theirs are in this snapshot too; with the admin script counted as `TP-low`, 14 of 26 are `TP`, 54 %.

**U-LOG-01.** 9 modules, but 181 of the 221 findings and 24 of the sample are one payment module, which logs on its normal path. Together with [round 19](round-19.md), 60 findings are graded, all correct, 39 of them `TP`.

**U-LIB-01.** 29 modules. Every finding needs a class that is not there; 16 of the 30 were graded admin-only, one verdict below the line, which is what the decision was made on; the [re-check of round 24](round-24.md#re-check) moved one of them to `TP`.

**U-LIB-02.** 5 modules, 12 of the findings in one. Most are attachments of e-mails sent from the admin.

**P-EXT-03.** Every finding sends a request with the client's default of 300 seconds. 17 of the 32 are cron jobs, version checks and admin tools outside an `Adminhtml` namespace.

**P-LOOP-14.** Blog imports, clean-up commands and small sets, as for P-LOOP-03.

**X-DB-03.** Every index is the start of a longer key. What it costs was not measured.

## Decision

- P-LOOP-13 joins the default set at `warning`. It meets the thresholds, with the reservation above: most of what matters comes from one module.
- U-LOG-02 joins the default set at `error`.
- U-JS-01 joins the default set at `error`, with the findings of rounds 18 and 22.
- U-LOG-01 joins the default set at `error`. Round 19 left it out for its impact share of 40 % on private stores; the rounds together give 65 %.
- U-LIB-01, U-LIB-02, P-EXT-03, P-LOOP-14 and X-DB-03 stay experimental: all correct, but with an impact share below 50 %.
