<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\Unit\Report;

use PHPUnit\Framework\TestCase;
use Silin\MagentoPerfCheck\Report\AnalysisResult;
use Silin\MagentoPerfCheck\Report\ComparisonRenderer;
use Silin\MagentoPerfCheck\Report\Finding;
use Silin\MagentoPerfCheck\Report\JsonReporter;
use Silin\MagentoPerfCheck\Report\ReportComparison;
use Silin\MagentoPerfCheck\Report\ReportFile;
use Silin\MagentoPerfCheck\Rule\RuleRegistry;
use Silin\MagentoPerfCheck\Rule\Severity;

final class ComparisonRendererTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    /**
     * @param list<Finding> $findings
     * @param list<string> $paths
     */
    private function report(array $findings, array $paths = ['app/code']): ReportFile
    {
        $json = (new JsonReporter(new RuleRegistry()))->render(new AnalysisResult($findings, [], '/shop', $paths, 0.1));
        $file = tempnam(sys_get_temp_dir(), 'mpr-render');
        self::assertIsString($file);
        file_put_contents($file, $json);
        $this->files[] = $file;

        return ReportFile::load($file);
    }

    /**
     * @param list<Finding> $before
     * @param list<Finding> $after
     * @param list<string> $afterPaths
     */
    private function render(array $before, array $after, bool $ansi = false, bool $verbose = false, array $afterPaths = ['app/code']): string
    {
        $beforeFile = $this->report($before);
        $afterFile = $this->report($after, $afterPaths);

        return (new ComparisonRenderer($ansi, $verbose))->render(
            $beforeFile,
            $afterFile,
            new ReportComparison($beforeFile->findings, $afterFile->findings),
        );
    }

    private function finding(string $ruleId = 'P-LOOP-01', Severity $severity = Severity::Error, string $file = 'a.php', int $line = 10, string $message = 'repo get in loop'): Finding
    {
        return new Finding($ruleId, $severity, $file, $line, $message);
    }

    /**
     * @return list<Finding>
     */
    private function many(int $count, string $ruleId = 'P-LOOP-01'): array
    {
        $findings = [];
        for ($i = 1; $i <= $count; ++$i) {
            $findings[] = $this->finding($ruleId, file: sprintf('f%02d.php', $i));
        }

        return $findings;
    }

    public function testFirstLineNamesBothFiles(): void
    {
        $out = $this->render([], []);

        $first = explode("\n", $out)[0];
        self::assertStringContainsString('mpr-render', $first);
        self::assertSame(2, substr_count($first, 'mpr-render'));
    }

    public function testRowsShowBeforeAfterAndSignedChange(): void
    {
        $out = $this->render(
            [$this->finding('P-LOOP-01'), $this->finding('P-LOOP-01', file: 'b.php'), $this->finding('P-LOOP-03', file: 'c.php'), $this->finding('X-LAY-01', Severity::Warning, 'd.xml'), $this->finding('U-CLI-01', Severity::Info, 'e.php')],
            [$this->finding('P-LOOP-01'), $this->finding('X-LAY-01', Severity::Warning, 'd.xml'), $this->finding('X-LAY-02', Severity::Warning, 'f.xml'), $this->finding('U-CLI-01', Severity::Info, 'e.php')],
        );

        self::assertMatchesRegularExpression('/^Rule family +Before +After +Change$/m', $out);
        self::assertMatchesRegularExpression('/^P-LOOP +3 +1 +-2$/m', $out);
        self::assertMatchesRegularExpression('/^X-LAY +1 +2 +\+1$/m', $out);
        self::assertMatchesRegularExpression('/^U-CLI +1 +1 +0$/m', $out);
        self::assertMatchesRegularExpression('/^error +3 +1 +-2$/m', $out);
        self::assertMatchesRegularExpression('/^warning +1 +2 +\+1$/m', $out);
        self::assertMatchesRegularExpression('/^info +1 +1 +0$/m', $out);
        self::assertMatchesRegularExpression('/^Total +5 +4 +-1$/m', $out);
    }

    public function testNumbersAreRightAligned(): void
    {
        $out = $this->render($this->many(12), [$this->finding()]);

        $lines = explode("\n", $out);
        $header = current(array_filter($lines, static fn (string $l): bool => str_starts_with($l, 'Rule family')));
        $row = current(array_filter($lines, static fn (string $l): bool => str_starts_with($l, 'P-LOOP ')));
        self::assertIsString($header);
        self::assertIsString($row);
        self::assertSame(strlen($header), strlen($row));
        self::assertStringEndsWith('   -11', $row);
    }

    public function testNotesAreEachOnTheirOwnLine(): void
    {
        $out = $this->render([], [], afterPaths: ['app/code', 'app/design']);

        self::assertMatchesRegularExpression('/^Note: The analyzed paths differ: before app\/code, after app\/code, app\/design\.$/m', $out);
    }

    public function testNoNoteLineWhenReportsAreComparable(): void
    {
        self::assertStringNotContainsString('Note: ', $this->render([], []));
    }

    public function testResolvedAndNewFindingsAreListed(): void
    {
        $out = $this->render(
            [$this->finding('P-LOOP-01', file: 'old.php', line: 7, message: 'gone')],
            [$this->finding('X-LAY-01', Severity::Warning, 'new.xml', 3, 'appeared')],
        );

        self::assertStringContainsString("Resolved (1):\n  P-LOOP-01  old.php:7  gone\n", $out);
        self::assertStringContainsString("New (1):\n  X-LAY-01  new.xml:3  appeared\n", $out);
    }

    public function testEmptyListsShowOnlyTheHeader(): void
    {
        $out = $this->render([$this->finding()], [$this->finding()]);

        self::assertStringContainsString("Resolved (0):\n", $out);
        self::assertStringContainsString("New (0):\n", $out);
        self::assertStringNotContainsString('P-LOOP-01  a.php', $out);
    }

    public function testListsAreCappedAtTwentyWithoutVerbose(): void
    {
        $out = $this->render($this->many(25), []);

        self::assertStringContainsString('Resolved (25):', $out);
        self::assertSame(20, preg_match_all('/^  P-LOOP-01  f\d\d\.php/m', $out));
        self::assertStringContainsString("  ... and 5 more (use --verbose)\n", $out);
    }

    public function testExactlyTwentyIsNotCapped(): void
    {
        $out = $this->render($this->many(20), []);

        self::assertSame(20, preg_match_all('/^  P-LOOP-01  f\d\d\.php/m', $out));
        self::assertStringNotContainsString('more (use --verbose)', $out);
    }

    public function testVerboseShowsEveryFinding(): void
    {
        $out = $this->render($this->many(25), [], verbose: true);

        self::assertSame(25, preg_match_all('/^  P-LOOP-01  f\d\d\.php/m', $out));
        self::assertStringNotContainsString('more (use --verbose)', $out);
    }

    public function testPlainOutputHasNoEscapeCodes(): void
    {
        self::assertStringNotContainsString("\e", $this->render($this->many(3), [$this->finding('X-LAY-01', Severity::Warning)]));
    }

    public function testAnsiColorsOnlyTheChangeCell(): void
    {
        $out = $this->render(
            [$this->finding('P-LOOP-01'), $this->finding('P-LOOP-01', file: 'b.php'), $this->finding('U-CLI-01', Severity::Info, 'e.php')],
            [$this->finding('P-LOOP-01'), $this->finding('X-LAY-01', Severity::Warning, 'f.xml'), $this->finding('U-CLI-01', Severity::Info, 'e.php')],
            ansi: true,
        );

        self::assertMatchesRegularExpression('/^P-LOOP +2 +1 +\e\[32m-1\e\[0m$/m', $out);
        self::assertMatchesRegularExpression('/^X-LAY +0 +1 +\e\[31m\+1\e\[0m$/m', $out);
        self::assertMatchesRegularExpression('/^U-CLI +1 +1 +0$/m', $out);
        self::assertSame(0, preg_match('/\e/', explode("\n", $out)[0]));
        // Findings lines stay plain.
        self::assertMatchesRegularExpression('/^  P-LOOP-01  b\.php:10  repo get in loop$/m', $out);
    }
}
