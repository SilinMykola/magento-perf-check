<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\Unit\Cli;

use Silin\MagentoPerfCheck\Cli\Options;
use Silin\MagentoPerfCheck\Cli\UsageException;
use Silin\MagentoPerfCheck\Rule\Severity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    private const PROJECT = __DIR__ . '/../../Fixtures/Project/magento';

    private function project(): string
    {
        $project = realpath(self::PROJECT);
        self::assertIsString($project);

        return $project;
    }

    public function testDefaults(): void
    {
        $options = Options::fromArgv([], $this->project());

        self::assertSame($this->project(), $options->projectRoot);
        // The fixture has no app/design: missing default paths are skipped.
        self::assertSame(['app/code'], $options->paths);
        self::assertSame('table', $options->format);
        self::assertSame(Severity::Error, $options->failOn);
        self::assertFalse($options->verbose);
        self::assertSame('auto', $options->color);
    }

    public function testVerboseAndColor(): void
    {
        self::assertTrue(Options::fromArgv(['--project=' . $this->project(), '-v'], __DIR__)->verbose);
        $options = Options::fromArgv(['--project=' . $this->project(), '--verbose', '--color=never'], __DIR__);
        self::assertTrue($options->verbose);
        self::assertSame('never', $options->color);
    }

    public function testInvalidColor(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--color must be one of: auto, always, never.');

        Options::fromArgv(['--project=' . $this->project(), '--color=yes'], __DIR__);
    }

    public function testNotAMagentoProject(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessageMatches('/is not a Magento project: missing app\/etc and vendor\/autoload\.php/');

        Options::fromArgv(['--project=' . __DIR__], __DIR__);
    }

    public function testMissingPath(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessageMatches('/Path "app\/nowhere" \(--paths\) does not exist/');

        Options::fromArgv(['--project=' . $this->project(), '--paths=app/code,app/nowhere'], __DIR__);
    }

    public function testUnknownFormatListsSupportedOnes(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('Unknown format "xml". Supported formats: table, json, sarif, checkstyle, github.');

        Options::fromArgv(['--project=' . $this->project(), '--format=xml'], __DIR__);
    }

    public function testInvalidFailOn(): void
    {
        $this->expectException(UsageException::class);

        Options::fromArgv(['--project=' . $this->project(), '--fail-on=fatal'], __DIR__);
    }

    public function testTargetVersion(): void
    {
        self::assertSame('2.4.9', (string) Options::fromArgv(['--project=' . $this->project(), '--target-version=2.4.9'], __DIR__)->targetVersion);
        self::assertNull(Options::fromArgv(['--project=' . $this->project()], __DIR__)->targetVersion);
    }

    public function testInvalidTargetVersion(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--target-version must be a Magento version such as 2.4.9 or 2.4.8-p3, not "latest".');

        Options::fromArgv(['--project=' . $this->project(), '--target-version=latest'], __DIR__);
    }

    public function testUnknownArgument(): void
    {
        $this->expectException(UsageException::class);

        Options::fromArgv(['--projekt=/tmp'], __DIR__);
    }

    public function testExplicitPathsUnderVendorAreKept(): void
    {
        $options = Options::fromArgv(['--project=' . $this->project(), '--paths=vendor,app/code/'], __DIR__);

        self::assertSame(['vendor', 'app/code'], $options->paths);
    }

    public function testBaselineFileIsRelativeToWorkingDirectory(): void
    {
        $options = Options::fromArgv(['--project=' . $this->project(), '--generate-baseline=perf-baseline.json'], '/work/dir');

        self::assertSame('/work/dir/perf-baseline.json', $options->generateBaselineFile);
    }

    public function testVersionDoesNotCheckTheProject(): void
    {
        $options = Options::fromArgv(['--version'], __DIR__);

        self::assertTrue($options->version);
    }

    public function testOutputFileIsRelativeToWorkingDirectory(): void
    {
        $options = Options::fromArgv(['--project=' . $this->project(), '--output=reports/perf.txt'], '/work/dir');

        self::assertSame('/work/dir/reports/perf.txt', $options->outputFile);
    }

    public function testOutputCannotBeCombinedWithBaselineGeneration(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--output and --generate-baseline cannot be used together.');

        Options::fromArgv(['--project=' . $this->project(), '--output=a.txt', '--generate-baseline=b.json'], __DIR__);
    }

    public function testOutputCannotOverwriteTheBaseline(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--output must not be the --baseline file.');

        Options::fromArgv(['--project=' . $this->project(), '--output=b.json', '--baseline=' . __DIR__ . '/b.json'], __DIR__);
    }

    public function testPathsCannotLeaveTheProject(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage("inside the project");

        Options::fromArgv(["--project=" . $this->project(), "--paths=app/../../outside"], "/tmp");
    }

    public function testPathsAreNormalizedAndDeduplicated(): void
    {
        $options = Options::fromArgv(["--project=" . $this->project(), "--paths=app/etc,./app/etc,app//etc/"], "/tmp");

        self::assertSame(["app/etc"], $options->paths);
    }

    public function testOutputCannotOverwriteTheBaselineThroughARelativePath(): void
    {
        $this->expectException(UsageException::class);

        Options::fromArgv(["--project=" . $this->project(), "--baseline=b.json", "--output=./b.json"], sys_get_temp_dir());
    }

    public function testCompareFilesAreRelativeToWorkingDirectory(): void
    {
        $options = Options::fromArgv(['--compare=before.json,/abs/after.json'], '/work/dir');

        self::assertSame(['/work/dir/before.json', '/abs/after.json'], $options->compareFiles);
    }

    public function testCompareIsNullByDefault(): void
    {
        self::assertNull(Options::fromArgv([], $this->project())->compareFiles);
    }

    public function testCompareDoesNotCheckTheProject(): void
    {
        // __DIR__ has no app/etc: an analysis run from here would fail.
        $options = Options::fromArgv(['--compare=a.json,b.json'], __DIR__);

        self::assertSame(__DIR__, $options->projectRoot);
        self::assertSame('table', $options->format);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function wrongNumberOfCompareFiles(): array
    {
        return [
            'one file' => ['--compare=a.json'],
            'three files' => ['--compare=a.json,b.json,c.json'],
            'empty value' => ['--compare='],
            'empty first name' => ['--compare=,b.json'],
            'empty second name' => ['--compare=a.json,'],
        ];
    }

    #[DataProvider('wrongNumberOfCompareFiles')]
    public function testCompareNeedsTwoFiles(string $argument): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--compare needs two report files: --compare=<before.json>,<after.json>.');

        Options::fromArgv([$argument], __DIR__);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function analysisOptions(): array
    {
        return [
            'project' => ['--project=/x', '--project'],
            'paths' => ['--paths=app/code', '--paths'],
            'format' => ['--format=json', '--format'],
            'fail-on' => ['--fail-on=warning', '--fail-on'],
            'memory-limit' => ['--memory-limit=1G', '--memory-limit'],
            'config' => ['--config=c.neon', '--config'],
            'baseline' => ['--baseline=b.json', '--baseline'],
            'generate-baseline' => ['--generate-baseline=b.json', '--generate-baseline'],
            'target-version' => ['--target-version=2.4.9', '--target-version'],
            'include-tests' => ['--include-tests', '--include-tests'],
        ];
    }

    #[DataProvider('analysisOptions')]
    public function testCompareRejectsAnalysisOptions(string $argument, string $name): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage($name . ' cannot be used with --compare.');

        Options::fromArgv(['--compare=a.json,b.json', $argument], __DIR__);
    }

    public function testCompareAllowsOutputColorAndVerbose(): void
    {
        $options = Options::fromArgv(['--compare=a.json,b.json', '--output=diff.txt', '--color=never', '-v'], '/work/dir');

        self::assertSame('/work/dir/diff.txt', $options->outputFile);
        self::assertSame('never', $options->color);
        self::assertTrue($options->verbose);
        self::assertSame(['/work/dir/a.json', '/work/dir/b.json'], $options->compareFiles);

        $options = Options::fromArgv(['--compare=a.json,b.json', '--color', '--verbose'], '/work/dir');

        self::assertSame('always', $options->color);
        self::assertTrue($options->verbose);
    }

    public function testCompareValidatesColor(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--color must be one of: auto, always, never.');

        Options::fromArgv(['--compare=a.json,b.json', '--color=yes'], __DIR__);
    }

    public function testCompareRejectsEmptyOutput(): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--output needs a file name.');

        Options::fromArgv(['--compare=a.json,b.json', '--output='], __DIR__);
    }

    public function testCompareRejectsAnOutputThatLinksToAReport(): void
    {
        $dir = sys_get_temp_dir() . '/' . uniqid('mpc-link', true);
        mkdir($dir);
        file_put_contents($dir . '/a.json', '{}');
        symlink($dir . '/a.json', $dir . '/link.json');

        try {
            $this->expectException(UsageException::class);
            $this->expectExceptionMessage('--output must not be a --compare file.');

            Options::fromArgv(['--compare=a.json,b.json', '--output=link.json'], $dir);
        } finally {
            unlink($dir . '/link.json');
            unlink($dir . '/a.json');
            rmdir($dir);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reportFileNames(): array
    {
        return ['before' => ['a.json'], 'after' => ['./b.json']];
    }

    #[DataProvider('reportFileNames')]
    public function testCompareOutputCannotOverwriteAReport(string $output): void
    {
        $this->expectException(UsageException::class);
        $this->expectExceptionMessage('--output must not be a --compare file.');

        Options::fromArgv(['--compare=a.json,b.json', '--output=' . $output], sys_get_temp_dir());
    }

    public function testHelpWinsOverCompare(): void
    {
        self::assertTrue(Options::fromArgv(['--compare=a', '--paths=x', '--help'], __DIR__)->help);
    }

    public function testHelpShowsCompare(): void
    {
        self::assertStringContainsString('--compare=<before>,<after>', Options::usage());
    }
}
