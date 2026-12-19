# Proposal

## Why

A team that fixes findings, or upgrades modules, wants to see what changed between two runs: how many findings each rule family had before and after, which ones are gone and which are new. Today the only tool is `--baseline`, which hides old findings but does not show what was fixed. A comparison of two saved JSON reports answers that without a second analysis run, and the idea comes from other Magento report tools (easecloudio/mageperf `compare`).

## What Changes

- New option `--compare=<before.json>,<after.json>`: reads two reports written with `--format=json`, prints a table of finding counts before, after and the difference, per rule family and per severity, then the lists of resolved and new findings, and exits. No analysis runs.
- Findings are matched as the baseline matches them: rule ID, file and message, with a count; line numbers are ignored.
- The comparison states when the two reports cover a different project or different paths, or when either report is incomplete.
- No score or grade: counts only (SPEC section 2, every output rests on a source; a weighted score has none).

## Capabilities

### New Capabilities
- `report-compare`: comparing two saved JSON reports of the tool.

### Modified Capabilities

## Impact

- `src/Cli/Options.php` and `src/Cli/Application.php`: the new option and its own path that skips the analysis.
- A new comparison class under `src/Report/` that reuses the identity of `src/Baseline/Baseline.php`.
- README and `docs/configuration.md` (options), `docs/baseline.md` (pointer), CHANGELOG `Added`.
- No change to the JSON report format or to the exit codes of an analysis run, so the magento2-ddev wrapper (contract 1) is not affected.
