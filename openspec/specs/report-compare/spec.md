# report-compare Specification

## Purpose
Shows what changed between two runs of the tool by comparing two saved JSON reports: counts per rule family and severity, and the findings that were resolved or are new.

## Requirements

### Requirement: Compare two JSON reports
`--compare=<before.json>,<after.json>` SHALL read two reports written by `--format=json`, run no analysis, and print a comparison. File paths are relative to the current working directory. The command SHALL exit with code 0 when both files are valid reports.

#### Scenario: Two reports compared
- **WHEN** `before.json` has 3 findings of P-LOOP-01 and `after.json` has 1, and the command runs with `--compare=before.json,after.json`
- **THEN** it prints the comparison, does not analyze any project, and exits with code 0

#### Scenario: Missing or invalid report
- **WHEN** one of the two files does not exist, is not JSON, or has no `findings` list of objects with `ruleId`, `severity`, `file` and `message`
- **THEN** the command prints which file is wrong and exits with code 2

#### Scenario: Not two files
- **WHEN** `--compare` is given one file or more than two
- **THEN** the command prints a usage error and exits with code 2

#### Scenario: Combined with analysis options
- **WHEN** `--compare` is given together with an option that only an analysis uses, such as `--paths`, `--baseline` or `--format`
- **THEN** the command prints a usage error and exits with code 2

### Requirement: Counts per rule family and severity
The comparison SHALL show, for each rule family that has a finding in either report, and for each severity, the number of findings before, after and the difference, plus a total row. A rule family is the rule ID without its final number, such as `P-LOOP` for `P-LOOP-01` and `C` for `C-02`. Rows with no finding in either report SHALL be left out. There SHALL be no score or grade.

#### Scenario: Family counts
- **WHEN** `before.json` has P-LOOP-01 twice and P-LOOP-03 once, and `after.json` has P-LOOP-01 once
- **THEN** the row `P-LOOP` shows 3 before, 1 after and -2

#### Scenario: Severity counts
- **WHEN** `before.json` has 2 error and 1 warning findings and `after.json` has 1 error and 2 warning findings
- **THEN** the severity rows show error 2, 1, -1 and warning 1, 2, +1

### Requirement: Resolved and new findings
The comparison SHALL list resolved findings (in the before report and not in the after report) and new findings (in the after report and not in the before report). A finding is identified by rule ID, file and message, as in the baseline; the line number is not part of the identity, and the same identity occurring several times is counted. Each listed finding SHALL show its rule ID, file, line and message. Without `--verbose` each list SHALL show at most 20 findings and say how many more there are; with `--verbose` it SHALL show all.

#### Scenario: Line moved
- **WHEN** a finding is on line 10 in `before.json` and on line 14 in `after.json`, with the same rule ID, file and message
- **THEN** it is listed neither as resolved nor as new

#### Scenario: More than 20 findings
- **WHEN** 25 findings are resolved and the command runs without `--verbose`
- **THEN** the list shows 20 of them and says that 5 more exist

#### Scenario: One of two occurrences fixed
- **WHEN** `before.json` has two findings with the same identity and `after.json` has one
- **THEN** one of them is listed as resolved

### Requirement: Comparability notes
The comparison SHALL print a note when the two reports name a different project or different analyzed paths, when either report is marked incomplete, and when a baseline hid findings from either report, so that a difference caused by the run itself is not read as a fix.

#### Scenario: Different paths
- **WHEN** `before.json` analyzed `app/code` and `after.json` analyzed `app/code,app/design`
- **THEN** the comparison prints a note that the analyzed paths differ

#### Scenario: Incomplete report
- **WHEN** `after.json` has `summary.incomplete` set to true
- **THEN** the comparison prints a note that the after report is incomplete

#### Scenario: Same paths in another order
- **WHEN** `before.json` analyzed `app/code,app/design` and `after.json` analyzed `app/design,app/code`
- **THEN** the comparison prints no note about the paths

#### Scenario: Findings hidden by a baseline
- **WHEN** `before.json` was saved with `--baseline` and its `summary.baseline.hidden` is 3
- **THEN** the comparison prints a note that the before report leaves out 3 findings hidden by a baseline

### Requirement: Output of the comparison
The comparison SHALL be printed as text and SHALL follow `--color` and `--output` as the table report does.

#### Scenario: Output is one of the reports
- **WHEN** `--output` names one of the two report files, directly or through a symbolic link
- **THEN** the command prints an error, leaves the report unchanged and exits with code 2

#### Scenario: Written to a file
- **WHEN** the command runs with `--compare=before.json,after.json --output=diff.txt`
- **THEN** the comparison is written to `diff.txt` in the current working directory and a one-line summary is printed
