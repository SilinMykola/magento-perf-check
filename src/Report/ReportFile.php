<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Report;

use JsonException;
use Silin\MagentoPerfCheck\Cli\UsageException;
use Silin\MagentoPerfCheck\Rule\Severity;

/**
 * A report saved with --format=json, read back for comparison.
 */
final class ReportFile
{
    /**
     * @param list<string> $paths
     * @param list<Finding> $findings
     */
    private function __construct(
        public readonly string $file,
        public readonly string $project,
        public readonly array $paths,
        public readonly bool $incomplete,
        public readonly array $findings,
        public readonly int $baselineHidden,
    ) {
    }

    public static function load(string $file): self
    {
        $content = @file_get_contents($file);
        if ($content === false) {
            throw new UsageException(sprintf('Report file %s does not exist or is not readable.', $file));
        }
        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new UsageException(sprintf('Report file %s is not valid JSON: %s', $file, $e->getMessage()));
        }
        $summary = is_array($data) ? ($data['summary'] ?? null) : null;
        if (!is_array($summary)
            || !is_string($summary['project'] ?? null)
            || !self::isStringList($summary['paths'] ?? null)
            || !is_bool($summary['incomplete'] ?? null)
            || !is_array($data['findings'] ?? null)
            || !array_is_list($data['findings'])
        ) {
            throw new UsageException(sprintf('Report file %s is not a report written by --format=json.', $file));
        }

        $baseline = $summary['baseline'] ?? null;
        $baselineHidden = is_array($baseline) && is_int($baseline['hidden'] ?? null) ? $baseline['hidden'] : 0;

        $findings = [];
        foreach ($data['findings'] as $entry) {
            $severity = is_array($entry) && is_string($entry['severity'] ?? null) ? Severity::tryFrom($entry['severity']) : null;
            if ($severity === null
                || !is_string($entry['ruleId'] ?? null)
                || !is_string($entry['file'] ?? null)
                || !is_string($entry['message'] ?? null)
                || !is_int($entry['line'] ?? null)
            ) {
                throw new UsageException(sprintf('Report file %s has a malformed finding.', $file));
            }
            $findings[] = new Finding($entry['ruleId'], $severity, $entry['file'], $entry['line'], $entry['message']);
        }

        return new self($file, $summary['project'], $summary['paths'], $summary['incomplete'], $findings, $baselineHidden);
    }

    /**
     * @return list<string> reasons why a difference between the reports may come from the runs, not from the code
     */
    public static function notes(self $before, self $after): array
    {
        $notes = [];
        if ($before->project !== $after->project) {
            $notes[] = sprintf('The reports are from different projects: %s and %s.', $before->project, $after->project);
        }
        if (array_diff($before->paths, $after->paths) !== [] || array_diff($after->paths, $before->paths) !== []) {
            $notes[] = sprintf(
                'The analyzed paths differ: before %s, after %s.',
                implode(', ', $before->paths),
                implode(', ', $after->paths),
            );
        }
        foreach (['before' => $before, 'after' => $after] as $name => $report) {
            if ($report->incomplete) {
                $notes[] = sprintf('The %s report (%s) is incomplete: some files could not be analyzed.', $name, $report->file);
            }
            if ($report->baselineHidden > 0) {
                $notes[] = sprintf(
                    'The %s report (%s) leaves out %d finding(s) hidden by a baseline, so they are not compared. Save both reports without --baseline to include them.',
                    $name,
                    $report->file,
                    $report->baselineHidden,
                );
            }
        }

        return $notes;
    }

    /**
     * @phpstan-assert-if-true list<string> $value
     */
    private static function isStringList(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (!is_string($item)) {
                return false;
            }
        }

        return true;
    }
}
