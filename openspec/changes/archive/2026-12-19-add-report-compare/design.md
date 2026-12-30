# Design

## Context

The JSON report (`src/Report/JsonReporter.php`) already holds `summary.project`, `summary.paths`, `summary.incomplete` and `findings[]` with `ruleId`, `severity`, `file`, `line`, `message`. The baseline (`src/Baseline/Baseline.php`) identifies a finding by rule ID, file and message with a count. See proposal.md for the motivation.

## Goals / Non-Goals

**Goals:**
- Compare two saved reports offline, with the same identity the baseline uses.

**Non-Goals:**
- A score or grade (no source for weights; m2-performance-review documents that its score saturates at 0 on large stores).
- JSON or SARIF output of the comparison; a CI gate on new findings (`--baseline` with `--fail-on` already does that).
- Storing reports in a home directory or numbering them, as mageperf does: the user keeps the files.

## Decisions

- **One option with two files, `--compare=<before>,<after>`**, over a subcommand: the CLI has no subcommands, and the comma form matches `--paths`. Alternative `--compare-to=<report>` after a new analysis was rejected: it mixes a run with a diff and makes the "before" side implicit.
- **Reuse the baseline itself.** New findings are `Baseline::fromFindings(before)->filter(after)`, resolved findings are `Baseline::fromFindings(after)->filter(before)`; the kept findings of each call are the lists. "New" then means exactly "not in a baseline of the before run", with counts, and no identity code is copied or moved.
- **Rule family = ID without the final `-NN`.** Matches the catalog sections (P-LOOP, X-LAY, U-CLI) and needs no table to maintain; a renamed rule shows as resolved plus new, which is the truth from the report's point of view.
- **Analysis options are rejected with `--compare`**, not ignored, so that `--compare=a,b --format=json` does not silently print a table.
- **Validation of the input files** follows `Baseline::load`: a wrong file is exit 2 with the file name.

## Risks / Trade-offs

- [Reports from different tool versions: a rule changed its message, so a finding shows as resolved and new] → the listed pair makes it visible; the note on the tool version is left out because the JSON report has no version field, and adding one is a format change for contract 1.
- [Large reports print long lists] → the lists follow `--verbose` like the table report: without it, the first 20 of each list and a count of the rest.
