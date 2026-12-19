# Tasks

## 0. Gate

- [ ] 0.1 Find a store whose `app/etc/config.php` locks `system/full_page_cache/caching_application` to the value the rule reports; done when its anonymous count is recorded. Do not start group 1 before.

## 1. Rule

- [ ] 1.1 Add C-06 with positive and negative fixtures for every scenario of the delta spec, each test seen failing first; done when `composer test` passes.
- [ ] 1.2 Write `docs/rules/C-06.md` with the Basis section, add the row to SPEC 4.8 and `docs/rules.md`, and a CHANGELOG `Added` entry; done when the rule-documentation tests pass.

## 2. Calibration and checks

- [ ] 2.1 Grade the findings on the stores from 0.1 as a calibration round; done when `docs/calibration/round-N.md` records them.
- [ ] 2.2 Run `composer test`, `bin/test-phpstan1`, `composer analyse` and `openspec validate --specs`; done when all pass.
