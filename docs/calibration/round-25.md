# Calibration, round 25

This round measures the new upgrade rules U-CSP-01 and U-CSP-02 (change add-checkout-inline-script-rule). The verdicts and thresholds are those of round 1 ([`docs/calibration.md`](../calibration.md)). Rules not listed keep their earlier result.

## Run

- **Projects:** those of [round 23](round-23.md):
  - the core, `app/code/Magento` of magento/magento2 at a385d02f;
  - the corpus, the modules of the `packagist`, `extended`, `github` and `github2` parts ([`corpus.json`](corpus.json));
  - the 254 modules of older GitHub repositories;
  - the three snapshots of 2022-04-12, 2023-03-14 and 2025-04-08. They were chosen for the rules of round 23, by a text match for Zend, Laminas, Monolog and jqXHR code, not for inline scripts, and none is of the day before 2.4.7. What they add here is what happened to be in them.
- **Code:** 0.15.0-dev with both rules enabled and `--target-version=2.4.9`, on 2026-12-30, PHP 8.3, PHPStan 2. The runs are not stored.
- **Sample:** every finding. A script that several projects have, as the same module in the corpus and in a snapshot, is counted once, in the earliest. The graded files are in [`graded/round-25/`](graded/round-25/).
- **Grading:** each finding was graded once, by one grader, from the template and the layout that places it. A finding is correct when the layout puts the template on the checkout page and the tag is an inline script without a nonce, so that the browser does not run it under the policy of 2.4.7. `TP` means that payment, address, tax or order handling on the checkout page stops, or the store's measurement of the checkout step: a tag manager, an analytics or marketing tracker, abandoned-cart capture. `TP-low` means a script for something the checkout page does not use (search, a login popup of the header, review widgets, link prefetch, developer tools) or browser error reporting.
- **Changed while grading:** the first run had one rule and reported 19 scripts of Hyvä templates that call `$hyvaCsp->registerInlineScript()` after the script; those are now left out. The findings then fell into two classes with very different shares of `TP`, by the layout that places the template, so the rule was split in two. In a store on Magento 2.1 the rule reported the login popup that Magento_Checkout removes from the checkout page in current releases; the block is now always left out. The table counts the runs after these changes.
- **The core** has no finding: at 2.4.9 its templates on the checkout page render their scripts through `$secureRenderer`.
- **Private stores:** the seven stores of [round 24](round-24.md), with its rules on what is published. The project index and the rule's own check were run on them, without PHPStan, on 2026-12-31; only `app/code` and `app/design`, the default paths, are counted. U-CSP-01 has no finding there. U-CSP-02 has 13 in five stores: two analytics trackers (`TP`), and a cookie notice, a chat widget, theme scripts, a tax switch, six scripts of social buttons and a script that unregisters service workers (`TP-low`). A theme file that two stores share and a module template with its theme copy are counted once.
- **Outside the count:** in the `vendor` directories of those stores, which the default paths leave out, U-CSP-01 finds scripts of four third-party modules that a checkout layout places: tax address validation, a 3-D Secure library, a payment form and a consent field for text messages.

## Results

| Rule | Severity | Findings | Sampled | TP | TP-low | FP | Unclear | Precision | Impact share | Decision |
|---|---|---|---|---|---|---|---|---|---|---|
| [U-CSP-01](../rules/U-CSP-01.md) | error | 10 | 10 | 10 | 0 | 0 | 0 | 100 % | 100 % | experimental |
| [U-CSP-02](../rules/U-CSP-02.md) | warning | 63 | 63 | 18 | 45 | 0 | 0 | 100 % | 29 % | experimental |

**U-CSP-01.** 7 templates of 6 modules: two payment modules (PAYONE, PagSeguro), tax address validation (AvaTax), an address lookup, a telephone input and the `begin_checkout` event of a tag manager. The numbers meet the entry bar of the default set, 10 graded findings with a precision of 90 % for an `error`, but only just, and the private stores add nothing in their own code. The rule stays experimental until the owner decides.

**U-CSP-02.** 34 templates of 23 modules, and 13 findings of five stores. Every finding is a script that the checkout page of Magento 2.4.7 does not run, but 45 of the 63 are of no use on that page: search, login popups of the header, review widgets, link prefetch, developer tools. The 18 `TP` are tag managers, analytics and marketing trackers, abandoned-cart capture and the settings of two payment modules that `default.xml` places (Amazon Pay, Bolt). With an impact share of 29 % the rule stays experimental.

## Limits

- One grader, and the split between `TP` and `TP-low` is a judgement about what a store needs on its checkout page.
- No snapshot of the day before 2.4.7, so the number of findings says little about how often an upgrade to 2.4.7 meets this.
- The stores were not run through PHPStan: the same method of the rule was called on the templates that the index lists.
- `ifconfig` and conditions in templates and blocks are not followed: a finding can be a script that a given store never renders.
