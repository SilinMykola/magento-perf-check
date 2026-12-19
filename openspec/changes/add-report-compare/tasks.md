# Tasks

## 1. Comparison

- [x] 1.1 Add the comparison of two decoded reports (family and severity counts; resolved and new lists through `Baseline::fromFindings()->filter()` in both directions); done when unit tests cover the scenarios "Family counts", "Severity counts", "Line moved" and "One of two occurrences fixed", each seen failing first.
- [x] 1.2 Add report loading with validation and the comparability notes; done when tests cover "Missing or invalid report", "Different paths" and "Incomplete report".

## 2. Command line

- [x] 2.1 Parse `--compare=<before>,<after>` in `src/Cli/Options.php`, rejecting a wrong number of files and analysis-only options; done when tests cover "Not two files" and "Combined with analysis options".
- [x] 2.2 Run the comparison in `src/Cli/Application.php` without analysis, with `--color` and `--output`; done when an application test covers "Two reports compared" and "Written to a file".
- [x] 2.3 Add `--compare` to `--help`; done when the help test lists it.

## 3. Documentation and checks

- [x] 3.1 Document the option in `docs/configuration.md`, link it from `docs/baseline.md` and the README Features list, and add a CHANGELOG `Added` entry; done when the links resolve.
- [x] 3.2 Run `composer test`, `bin/test-phpstan1`, `composer analyse` and `openspec validate --specs`; done when all pass.
- [x] 3.3 Compare two real JSON reports of the calibration project (before and after one rule is disabled in a config file) and check the output by hand; done when the counts match the reports.
