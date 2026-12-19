<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\Unit\Report;

use PHPUnit\Framework\TestCase;
use Silin\MagentoPerfCheck\Report\Finding;
use Silin\MagentoPerfCheck\Report\ReportComparison;
use Silin\MagentoPerfCheck\Rule\Severity;

final class ReportComparisonTest extends TestCase
{
    private function finding(
        string $ruleId = 'P-LOOP-01',
        Severity $severity = Severity::Error,
        string $file = 'a.php',
        int $line = 10,
        string $message = 'repo get in loop',
    ): Finding {
        return new Finding($ruleId, $severity, $file, $line, $message);
    }

    public function testFamilyCounts(): void
    {
        $comparison = new ReportComparison(
            [$this->finding('P-LOOP-01'), $this->finding('P-LOOP-01', file: 'b.php'), $this->finding('P-LOOP-03')],
            [$this->finding('P-LOOP-01')],
        );

        self::assertSame(['P-LOOP' => [3, 1]], $comparison->families);
    }

    public function testFamilyIsRuleIdWithoutFinalNumberAndSortedByFamily(): void
    {
        $comparison = new ReportComparison(
            [$this->finding('U-CLI-02'), $this->finding('C-02')],
            [$this->finding('P-LOOP-01')],
        );

        self::assertSame(['C' => [1, 0], 'P-LOOP' => [0, 1], 'U-CLI' => [1, 0]], $comparison->families);
    }

    public function testSeverityCounts(): void
    {
        $comparison = new ReportComparison(
            [
                $this->finding(severity: Severity::Error),
                $this->finding(severity: Severity::Error, file: 'b.php'),
                $this->finding(severity: Severity::Warning),
            ],
            [
                $this->finding(severity: Severity::Error),
                $this->finding(severity: Severity::Warning),
                $this->finding(severity: Severity::Warning, file: 'b.php'),
            ],
        );

        self::assertSame(['error' => [2, 1], 'warning' => [1, 2]], $comparison->severities);
    }

    public function testSeveritiesAreOrderedErrorWarningInfo(): void
    {
        $comparison = new ReportComparison(
            [$this->finding(severity: Severity::Info)],
            [$this->finding(severity: Severity::Warning), $this->finding(severity: Severity::Error)],
        );

        self::assertSame(['error', 'warning', 'info'], array_keys($comparison->severities));
    }

    public function testMovedLineIsNeitherResolvedNorNew(): void
    {
        $comparison = new ReportComparison([$this->finding(line: 10)], [$this->finding(line: 14)]);

        self::assertSame([], $comparison->resolved);
        self::assertSame([], $comparison->new);
    }

    public function testOneOfTwoOccurrencesFixedIsOneResolved(): void
    {
        $comparison = new ReportComparison(
            [$this->finding(line: 10), $this->finding(line: 20)],
            [$this->finding(line: 20)],
        );

        self::assertCount(1, $comparison->resolved);
        self::assertSame([], $comparison->new);
    }

    public function testResolvedAreOnlyInBeforeAndNewAreOnlyInAfter(): void
    {
        $fixed = $this->finding(file: 'fixed.php');
        $added = $this->finding(file: 'added.php');
        $kept = $this->finding(file: 'kept.php');

        $comparison = new ReportComparison([$fixed, $kept], [$added, $kept]);

        self::assertSame([$fixed], $comparison->resolved);
        self::assertSame([$added], $comparison->new);
    }
}
