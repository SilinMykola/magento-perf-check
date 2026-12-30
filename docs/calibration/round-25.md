# Calibration, round 25

This round measures the new upgrade rule U-CSP-01 (change add-checkout-inline-script-rule). The verdicts and thresholds are those of round 1 ([`docs/calibration.md`](../calibration.md)). Rules not listed keep their earlier result.

## Run

- **Projects:** those of [round 23](round-23.md):
  - the core, `app/code/Magento` of magento/magento2 at a385d02f;
  - the corpus, the modules of the `packagist`, `extended`, `github` and `github2` parts ([`corpus.json`](corpus.json));
  - the 254 modules of older GitHub repositories;
  - the three snapshots of 2022-04-12, 2023-03-14 and 2025-04-08. They were chosen for the rules of round 23, by a text match for Zend, Laminas, Monolog and jqXHR code, not for inline scripts, and none is of the day before 2.4.7. What they add here is what happened to be in them.
- **Code:** 0.15.0-dev with U-CSP-01 enabled and `--target-version=2.4.9`, on 2026-12-30, PHP 8.3, PHPStan 2. The runs are not stored.
- **Sample:** every finding. A script that several projects have, as the same module in the corpus and in a snapshot, is counted once, in the earliest. The graded file is [`graded/round-25/U-CSP-01.md`](graded/round-25/U-CSP-01.md).
- **Grading:** each finding was graded once, by one grader, from the template and the layout that places it. A finding is correct when the layout puts the template on the checkout page and the tag is an inline script without a nonce, so that the browser does not run it under the policy of 2.4.7. `TP` means that payment, address, tax or order handling on the checkout page stops, or the store's measurement of the checkout step: a tag manager, an analytics or marketing tracker, abandoned-cart capture. `TP-low` means a script for something the checkout page does not use (search, a login popup of the header, review widgets, link prefetch, developer tools) or browser error reporting.
- **Changed while grading:** the first run reported 19 scripts of Hyvä templates that call `$hyvaCsp->registerInlineScript()` after the script. The rule now leaves those out, and the table counts the run after that.
- **The core** has no finding: at 2.4.9 its templates on the checkout page render their scripts through `$secureRenderer`.
- **Not run yet:** the seven private stores of [round 24](round-24.md).

## Results

| Rule | Severity | Findings | Sampled | TP | TP-low | FP | Unclear | Precision | Impact share | Decision |
|---|---|---|---|---|---|---|---|---|---|---|
| [U-CSP-01](../rules/U-CSP-01.md) | error | 60 | 60 | 26 | 34 | 0 | 0 | 100 % | 43 % | experimental |

**U-CSP-01.** 41 templates of 28 modules. Every finding is a script that the checkout page of Magento 2.4.7 does not run. The impact share is below the 50 % of the entry bar: 50 of the 60 scripts come from `default.xml`, where a module puts what every page gets, and 34 of those are of no use on the checkout page. The 10 scripts that a `checkout_index_index` layout places are all `TP`. The `TP` findings are payment modules (Amazon Pay, Bolt, PAYONE, PagSeguro), address and tax (AvaTax, an address lookup, a telephone input), and tag managers and trackers.

## Limits

- One grader, and the split between `TP` and `TP-low` is a judgement about what a store needs on its checkout page.
- No private store yet, and no snapshot of the day before 2.4.7, so the number of findings says little about how often an upgrade to 2.4.7 meets this.
- `ifconfig` and conditions in templates and blocks are not followed: a finding can be a script that a given store never renders.
