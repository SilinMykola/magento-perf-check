# Calibration, round 24

This round runs the rules of [round 23](round-23.md) on private stores, which that round did not have (change promote-zend-class-rule). The verdicts and thresholds are those of round 1 ([`docs/calibration.md`](../calibration.md)). Rules not listed keep their earlier result.

## Run

- **Projects:** seven Magento stores whose code is not public, with the rules of [round 15](round-15.md) on what is published: only counts and neutral descriptions. Four are stores A to D of that round, on Magento 2.4.2 to 2.4.5. Three are new: F on 2.2.3, G and H on 2.1.7. Store E was not at hand.
- **Code:** 0.14.0-dev, every rule enabled, `--target-version=2.4.9`, default paths (`app/code`, `app/design`), on 2026-12-30, PHP 8.1, PHPStan 2.4.0, 3 GB of memory. The projects were mounted read-only. The runs and the real paths stay local.
- **Store F ran in parts.** PHPStan ran out of memory on one obfuscated file of a product feed module, 275 KB, also without the rules of this package. The file was left out, and the other paths were run in groups.
- **Grading:** every finding of the five rules below was graded once, by one grader, from the code around it and from where it is used. The verdicts are in [`graded/round-24/`](graded/round-24/).
- **Other rules:**
  - U-JS-01 gives 2 findings and U-LOG-01 38 in stores A to D, all of them already graded in rounds [18](round-18.md) and [19](round-19.md), so they are not counted again. U-LOG-01 gives 59 more in store F, in the modules of one vendor. They were not graded one by one; the logger class extends `Monolog\Logger` and declares no method.
  - P-LOOP-14 gives 6 findings, not graded, and X-DB-03 none.
  - The rules that existed before round 23 were not graded.
- **Fix during the round:** U-LIB-01 gave nothing in stores G and H, although a template there calls `\Zend_Json::encode()`. The rule leaves out a library that another installed package requires, and `colinmollenhour/php-redis-session-abstract`, which Magento 2.1.7 brings, requires Zend Framework 1. A package that is there only because Magento requires it no longer counts, as the upgrade changes it. Also, a project that keeps the name `magento/project-community-edition` was taken for the core, and what its `composer.json` requires was ignored. The numbers below are after the fix, which adds 3 findings.

## Results

The findings and grades of this round:

| Rule | Findings | TP | TP-low | FP | Precision | Impact share |
|---|---|---|---|---|---|---|
| U-LIB-01 | 66 | 44 | 22 | 0 | 100 % | 67 % |
| P-LOOP-13 | 7 | 2 | 4 | 1 | 86 % | 33 % |
| U-LOG-02 | 6 | 5 | 1 | 0 | 100 % | 83 % |
| U-LIB-02 | 18 | 13 | 5 | 0 | 100 % | 72 % |
| P-EXT-03 | 10 | 4 | 6 | 0 | 100 % | 40 % |

With the grades of round 23:

| Rule | Severity | Findings | Sampled | TP | TP-low | FP | Unclear | Precision | Impact share | Decision |
|---|---|---|---|---|---|---|---|---|---|---|
| [U-LIB-01](../rules/U-LIB-01.md) | error | 164 | 96 | 59 | 37 | 0 | 0 | 100 % | 61 % | default set |
| [P-LOOP-13](../rules/P-LOOP-13.md) | warning | 29 | 29 | 14 | 13 | 2 | 0 | 93 % | 52 % | default set |
| [U-LOG-02](../rules/U-LOG-02.md) | error | 23 | 23 | 21 | 2 | 0 | 0 | 100 % | 91 % | default set |
| [U-LIB-02](../rules/U-LIB-02.md) | error | 39 | 39 | 16 | 23 | 0 | 0 | 100 % | 41 % | experimental |
| [P-EXT-03](../rules/P-EXT-03.md) | warning | 42 | 42 | 19 | 23 | 0 | 0 | 100 % | 45 % | experimental |

**U-LIB-01.** 61 of the 66 findings are store F. Without it, the two rounds have 35 graded findings, 19 of them `TP`, an impact share of 54 %. Counted once per file, this round has 32 files, 18 of them with a `TP`.

**P-LOOP-13.** The false positive is a loop with a condition that one item meets. The impact share is one verdict above the line, and 10 of the 14 `TP` are one module of round 23. The two rounds without that module have 17 findings, 15 of them correct and 4 `TP`. The next round should measure it again.

**U-LIB-02.** All 18 findings are two modules of store D, one of which breaks every e-mail.

## Re-check

On 2026-12-30, after the release of 0.14.0, the owner of the project read twelve verdicts of rounds 23 and 24 with the code: eight of P-LOOP-13 and four of U-LIB-01.

- **P-LOOP-13:** he agreed with seven and asked about one, a filter of blog comments by URL key that was graded `TP-low` because there is usually one key. The callers in the module pass one value or numeric ids, which skip the query, so the verdict stays.
- **U-LIB-01:** he agreed with one and left three to the grader. Two of them changed from `TP-low` to `TP`, four findings in all, and the tables above have the new numbers:
  - a mail transport in store F, three findings. The grader had taken its `preference` for unused because the `for` attribute starts with a backslash, but Magento strips it ([Config.php#L254](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/ObjectManager/Config/Config.php#L254)), so every e-mail of the store goes through that class.
  - an import of currency rates in round 23, one finding: an integration flow, as the grading of that round defines `TP`.

No verdict of P-LOOP-13 changed, and no decision changes.

## Decision

- U-LIB-01 joins the default set at `error`.
- P-LOOP-13 and U-LOG-02 stay in the default set.
- U-LIB-02 and P-EXT-03 stay experimental, with an impact share below 50 %.
