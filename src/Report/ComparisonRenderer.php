<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Report;

/**
 * The comparison of two reports as text: a table of counts, then the resolved and the new findings.
 * Colors only the Change cells when $ansi is set.
 */
final class ComparisonRenderer
{
    /** Findings listed per list without --verbose. */
    public const LIST_LIMIT = 20;

    public function __construct(
        private readonly bool $ansi = false,
        private readonly bool $verbose = false,
    ) {
    }

    public function render(ReportFile $before, ReportFile $after, ReportComparison $comparison): string
    {
        $out = sprintf("Comparison of %s (before) and %s (after)\n", $before->file, $after->file);
        foreach (ReportFile::notes($before, $after) as $note) {
            $out .= 'Note: ' . $note . "\n";
        }
        $out .= "\n" . $this->table($comparison) . "\n";
        $out .= $this->list('Resolved', $comparison->resolved) . "\n" . $this->list('New', $comparison->new);

        return $out;
    }

    private function table(ReportComparison $comparison): string
    {
        $total = [0, 0];
        foreach ($comparison->severities as [$was, $now]) {
            $total[0] += $was;
            $total[1] += $now;
        }
        $nameWidth = max(array_map('strlen', ['Rule family', ...array_keys($comparison->families), ...array_keys($comparison->severities)]));
        $changeWidth = max([strlen('Change'), ...array_map(
            static fn (array $counts): int => strlen(self::signed($counts[1] - $counts[0])),
            array_values([...$comparison->families, ...$comparison->severities, $total]),
        )]);

        $row = function (string $name, int $was, int $now) use ($nameWidth, $changeWidth): string {
            $change = $now - $was;
            $text = self::signed($change);
            $color = $change === 0 ? '' : ($change < 0 ? '32' : '31');

            return sprintf(
                "%s  %6d  %5d  %s%s\n",
                str_pad($name, $nameWidth),
                $was,
                $now,
                str_repeat(' ', $changeWidth - strlen($text)),
                TableReporter::ansi($this->ansi, $text, $color),
            );
        };

        $out = sprintf("%s  Before  After  %s\n", str_pad('Rule family', $nameWidth), str_pad('Change', $changeWidth, ' ', STR_PAD_LEFT));
        foreach ($comparison->families as $name => [$was, $now]) {
            $out .= $row($name, $was, $now);
        }
        $out .= "\n";
        foreach ($comparison->severities as $name => [$was, $now]) {
            $out .= $row($name, $was, $now);
        }

        return $out . $row('Total', $total[0], $total[1]);
    }

    /**
     * @param list<Finding> $findings
     */
    private function list(string $title, array $findings): string
    {
        $out = sprintf("%s (%d):\n", $title, count($findings));
        $shown = $this->verbose ? $findings : array_slice($findings, 0, self::LIST_LIMIT);
        foreach ($shown as $finding) {
            $out .= sprintf("  %s  %s%s  %s\n", $finding->ruleId, $finding->file, $finding->line > 0 ? ':' . $finding->line : '', $finding->message);
        }
        if (count($shown) < count($findings)) {
            $out .= sprintf("  ... and %d more (use --verbose)\n", count($findings) - count($shown));
        }

        return $out;
    }

    private static function signed(int $change): string
    {
        return $change > 0 ? '+' . $change : (string) $change;
    }
}
