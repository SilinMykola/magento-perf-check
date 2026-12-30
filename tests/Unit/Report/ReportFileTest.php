<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\Unit\Report;

use PHPUnit\Framework\TestCase;
use Silin\MagentoPerfCheck\Cli\UsageException;
use Silin\MagentoPerfCheck\Report\AnalysisResult;
use Silin\MagentoPerfCheck\Report\Finding;
use Silin\MagentoPerfCheck\Report\JsonReporter;
use Silin\MagentoPerfCheck\Report\ReportFile;
use Silin\MagentoPerfCheck\Rule\RuleRegistry;
use Silin\MagentoPerfCheck\Rule\Severity;

final class ReportFileTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    private function write(string $content): string
    {
        $file = tempnam(sys_get_temp_dir(), 'mpr-report');
        self::assertIsString($file);
        file_put_contents($file, $content);
        $this->files[] = $file;

        return $file;
    }

    /**
     * @param list<string> $paths
     * @param list<Finding> $findings
     */
    private function report(array $paths = ['app/code'], array $findings = [], string $project = '/shop'): ReportFile
    {
        $json = (new JsonReporter(new RuleRegistry()))->render(new AnalysisResult($findings, [], $project, $paths, 0.1));

        return ReportFile::load($this->write($json));
    }

    private function baselineReport(int $hidden): ReportFile
    {
        $result = new AnalysisResult([], [], '/shop', ['app/code'], 0.1, baselineHidden: $hidden, baselineUnmatched: 0);

        return ReportFile::load($this->write((new JsonReporter(new RuleRegistry()))->render($result)));
    }

    private function incompleteReport(): ReportFile
    {
        $json = json_encode([
            'summary' => ['incomplete' => true, 'project' => '/shop', 'paths' => ['app/code']],
            'findings' => [],
        ], JSON_THROW_ON_ERROR);

        return ReportFile::load($this->write($json));
    }

    public function testLoadsAReportWrittenByTheJsonReporter(): void
    {
        $report = $this->report(['app/code', 'app/design'], [
            new Finding('P-LOOP-01', Severity::Warning, 'a.php', 12, 'repo get in loop'),
        ], '/my/shop');

        self::assertSame('/my/shop', $report->project);
        self::assertSame(['app/code', 'app/design'], $report->paths);
        self::assertFalse($report->incomplete);
        self::assertCount(1, $report->findings);
        self::assertSame('P-LOOP-01', $report->findings[0]->ruleId);
        self::assertSame(Severity::Warning, $report->findings[0]->severity);
        self::assertSame('a.php', $report->findings[0]->file);
        self::assertSame(12, $report->findings[0]->line);
        self::assertSame('repo get in loop', $report->findings[0]->message);
    }

    public function testKeepsTheFileAsGiven(): void
    {
        $file = $this->write('{"summary":{"incomplete":false,"project":"p","paths":[]},"findings":[]}');

        self::assertSame($file, ReportFile::load($file)->file);
    }

    public function testMissingFileThrowsAndNamesIt(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('/no/such/before.json');

        ReportFile::load('/no/such/before.json');
    }

    public function testInvalidJsonThrowsAndNamesTheFile(): void
    {
        $file = $this->write('not json');

        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($file);

        ReportFile::load($file);
    }

    public function testMissingFindingsListThrowsAndNamesTheFile(): void
    {
        $file = $this->write('{"summary":{"incomplete":false,"project":"p","paths":[]}}');

        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($file);

        ReportFile::load($file);
    }

    public function testMissingSummaryThrowsAndNamesTheFile(): void
    {
        $file = $this->write('{"findings":[]}');

        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($file);

        ReportFile::load($file);
    }

    public function testFindingWithUnknownSeverityThrowsAndNamesTheFile(): void
    {
        $file = $this->write(json_encode([
            'summary' => ['incomplete' => false, 'project' => 'p', 'paths' => []],
            'findings' => [['ruleId' => 'P-LOOP-01', 'severity' => 'fatal', 'file' => 'a.php', 'line' => 1, 'message' => 'm']],
        ], JSON_THROW_ON_ERROR));

        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($file);

        ReportFile::load($file);
    }

    public function testFindingWithoutALineThrowsAndNamesTheFile(): void
    {
        $file = $this->write(json_encode([
            'summary' => ['incomplete' => false, 'project' => 'p', 'paths' => []],
            'findings' => [['ruleId' => 'P-LOOP-01', 'severity' => 'error', 'file' => 'a.php', 'message' => 'm']],
        ], JSON_THROW_ON_ERROR));

        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($file);

        ReportFile::load($file);
    }

    public function testNoNotesForComparableReports(): void
    {
        self::assertSame([], ReportFile::notes($this->report(), $this->report()));
    }

    public function testDifferentPathsGiveANote(): void
    {
        $notes = ReportFile::notes($this->report(['app/code']), $this->report(['app/code', 'app/design']));

        self::assertCount(1, $notes);
        self::assertStringContainsString('paths', $notes[0]);
    }

    public function testSamePathsInAnotherOrderGiveNoNote(): void
    {
        self::assertSame([], ReportFile::notes(
            $this->report(['app/code', 'app/design']),
            $this->report(['app/design', 'app/code']),
        ));
    }

    public function testFindingsHiddenByABaselineGiveANoteNamingTheReport(): void
    {
        $before = $this->baselineReport(3);

        $notes = ReportFile::notes($before, $this->report());

        self::assertCount(1, $notes);
        self::assertStringContainsString('before', $notes[0]);
        self::assertStringContainsString($before->file, $notes[0]);
        self::assertStringContainsString('3 finding(s)', $notes[0]);
        self::assertStringContainsString('baseline', $notes[0]);
    }

    public function testABaselineThatHidNothingGivesNoNote(): void
    {
        self::assertSame([], ReportFile::notes($this->baselineReport(0), $this->report()));
    }

    public function testDifferentProjectsGiveANote(): void
    {
        $notes = ReportFile::notes($this->report(project: '/shop-a'), $this->report(project: '/shop-b'));

        self::assertCount(1, $notes);
        self::assertStringContainsString('project', $notes[0]);
    }

    public function testIncompleteAfterReportIsNamed(): void
    {
        $after = $this->incompleteReport();

        $notes = ReportFile::notes($this->report(), $after);

        self::assertCount(1, $notes);
        self::assertStringContainsString('after', $notes[0]);
        self::assertStringContainsString($after->file, $notes[0]);
    }

    public function testIncompleteBeforeReportIsNamed(): void
    {
        $before = $this->incompleteReport();

        $notes = ReportFile::notes($before, $this->report());

        self::assertCount(1, $notes);
        self::assertStringContainsString('before', $notes[0]);
        self::assertStringContainsString($before->file, $notes[0]);
    }
}
