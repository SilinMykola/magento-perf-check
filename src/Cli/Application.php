<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Cli;

use Silin\MagentoPerfCheck\Baseline\Baseline;
use Silin\MagentoPerfCheck\CodingStandard\CodingStandardRunner;
use Silin\MagentoPerfCheck\Config\ConfigLoader;
use Silin\MagentoPerfCheck\PhpStan\Rule\GetFirstItemWithoutLimitRule;
use Silin\MagentoPerfCheck\PhpStan\Runner\PhpStanRunner;
use Silin\MagentoPerfCheck\Project\MagentoOneCode;
use Silin\MagentoPerfCheck\Project\MergeJsFilesRule;
use Silin\MagentoPerfCheck\Project\ProjectIndexBuilder;
use Silin\MagentoPerfCheck\Report\AnalysisResult;
use Silin\MagentoPerfCheck\Report\CheckstyleReporter;
use Silin\MagentoPerfCheck\Report\ComparisonRenderer;
use Silin\MagentoPerfCheck\Report\Finding;
use Silin\MagentoPerfCheck\Report\GithubReporter;
use Silin\MagentoPerfCheck\Report\JsonReporter;
use Silin\MagentoPerfCheck\Report\Notice;
use Silin\MagentoPerfCheck\Report\ReportComparison;
use Silin\MagentoPerfCheck\Report\ReportFile;
use Silin\MagentoPerfCheck\Report\SarifReporter;
use Silin\MagentoPerfCheck\Report\TableReporter;
use Silin\MagentoPerfCheck\Rule\MagentoVersion;
use Silin\MagentoPerfCheck\Rule\RuleDefinition;
use Silin\MagentoPerfCheck\Rule\RuleRegistry;
use Silin\MagentoPerfCheck\Rule\UpgradeGate;
use Silin\MagentoPerfCheck\Version;
use Silin\MagentoPerfCheck\Xml\FileDiscovery;
use Silin\MagentoPerfCheck\Xml\LayoutHandles;
use Silin\MagentoPerfCheck\Xml\Rule\CacheIdFactorRule;
use Silin\MagentoPerfCheck\Xml\Rule\CacheIdentityRule;
use Silin\MagentoPerfCheck\Xml\Rule\EntityHandleTtlRule;
use Silin\MagentoPerfCheck\Xml\Rule\GlobalAreaRule;
use Silin\MagentoPerfCheck\Xml\Rule\GlobalStylesheetRule;
use Silin\MagentoPerfCheck\Xml\Rule\HeadScriptRule;
use Silin\MagentoPerfCheck\Xml\Rule\IndexerWithoutMviewRule;
use Silin\MagentoPerfCheck\Xml\Rule\JqueryUiBundleRule;
use Silin\MagentoPerfCheck\Xml\Rule\JqXhrMigrateMethodRule;
use Silin\MagentoPerfCheck\Xml\Rule\NonCacheableBlockRule;
use Silin\MagentoPerfCheck\Xml\Rule\ObserverEventRule;
use Silin\MagentoPerfCheck\Xml\Rule\PrefixIndexRule;
use Silin\MagentoPerfCheck\Xml\Rule\RedundantIndexRule;
use Silin\MagentoPerfCheck\Xml\Rule\RequireJsDepsRule;
use Silin\MagentoPerfCheck\Xml\Rule\SectionInvalidationRule;
use Silin\MagentoPerfCheck\Xml\Rule\SynchronousTopicRule;
use Silin\MagentoPerfCheck\Xml\Rule\TableWithoutPrimaryKeyRule;
use Silin\MagentoPerfCheck\Xml\ScriptRule;
use Silin\MagentoPerfCheck\Xml\XmlAnalyzer;
use Throwable;

final class Application
{
    public const EXIT_CLEAN = 0;
    public const EXIT_FINDINGS = 1;
    public const EXIT_ERROR = 2;

    /** @var resource */
    private $stdout;

    /** @var resource */
    private $stderr;

    /**
     * @param resource|null $stdout
     * @param resource|null $stderr
     */
    public function __construct(
        private readonly ?PhpStanRunner $phpStanRunner = null,
        $stdout = null,
        $stderr = null,
    ) {
        $this->stdout = $stdout ?? STDOUT;
        $this->stderr = $stderr ?? STDERR;
    }

    /**
     * @param list<string> $argv arguments without the script name
     */
    public function run(array $argv, string $cwd): int
    {
        try {
            $options = Options::fromArgv($argv, $cwd);
            if ($options->help) {
                fwrite($this->stdout, Options::usage());

                return self::EXIT_CLEAN;
            }
            if ($options->version) {
                fwrite($this->stdout, 'magento-perf-check ' . Version::VERSION . "\n");

                return self::EXIT_CLEAN;
            }
            if ($options->compareFiles !== null) {
                return $this->compare($options, $options->compareFiles);
            }
            // Fail on a broken baseline or an unwritable report file before spending minutes on analysis.
            if ($options->baselineFile !== null) {
                Baseline::load($options->baselineFile);
            }
            if ($options->outputFile !== null) {
                self::assertWritable($options->outputFile, 'report file');
            }
            if ($options->generateBaselineFile !== null) {
                self::assertWritable($options->generateBaselineFile, 'baseline file');
            }
            $result = $this->analyze($options);
            if ($options->generateBaselineFile !== null) {
                if ($result->analysisFailures() !== []) {
                    throw new UsageException("The analysis is incomplete, so no baseline was written.\n" . implode("\n", $result->analysisFailures()));
                }
                $baseline = Baseline::fromFindings($result->findings);
                $baseline->write($options->generateBaselineFile);
                fwrite($this->stdout, sprintf("Baseline with %d finding(s) written to %s.\n", $baseline->size(), $options->generateBaselineFile));

                return self::EXIT_CLEAN;
            }
        } catch (UsageException $e) {
            fwrite($this->stderr, 'magento-perf-check: ' . $e->getMessage() . "\n");

            return self::EXIT_ERROR;
        } catch (Throwable $e) {
            fwrite($this->stderr, sprintf("magento-perf-check: internal error: %s\n%s\n", $e->getMessage(), $e->getTraceAsString()));

            return self::EXIT_ERROR;
        }

        $registry = new RuleRegistry();
        $reporter = match ($options->format) {
            'json' => new JsonReporter($registry),
            'sarif' => new SarifReporter($registry),
            'checkstyle' => new CheckstyleReporter(),
            'github' => new GithubReporter(),
            default => new TableReporter($registry, $this->colors($options), $options->verbose),
        };
        $report = $reporter->render($result);
        if ($options->outputFile === null) {
            fwrite($this->stdout, $report);
        } elseif (@file_put_contents($options->outputFile, $report) === false) {
            fwrite($this->stderr, sprintf("magento-perf-check: Cannot write report file %s.\n", $options->outputFile));

            return self::EXIT_ERROR;
        } else {
            $counts = $result->countBySeverity();
            fwrite($this->stdout, sprintf(
                "%d finding(s): %d error, %d warning, %d info. Report written to %s.\n",
                count($result->findings),
                $counts['error'] ?? 0,
                $counts['warning'] ?? 0,
                $counts['info'] ?? 0,
                $options->outputFile,
            ));
        }

        // Table and JSON reports already carry this; a report going to a file or a CI tool does not show it to anyone.
        $summary = $result->noticeSummary();
        if ($summary !== null && ($options->outputFile !== null || !in_array($options->format, ['table', 'json'], true))) {
            fwrite($this->stderr, 'magento-perf-check: ' . $summary . "\n");
        }

        // PHPStan drops its findings when this happens, so PHP code may be unreported: this must not pass as a clean run.
        if ($result->analysisFailures() !== []) {
            fwrite($this->stderr, "magento-perf-check: the analysis is incomplete, so the result cannot be trusted.\n" . implode("\n", $result->analysisFailures()) . "\n");

            return self::EXIT_ERROR;
        }

        return $result->hasFindingsAtLeast($options->failOn) ? self::EXIT_FINDINGS : self::EXIT_CLEAN;
    }

    /**
     * @param array{string, string} $files
     */
    private function compare(Options $options, array $files): int
    {
        if ($options->outputFile !== null) {
            self::assertWritable($options->outputFile, 'report file');
        }
        $before = ReportFile::load($files[0]);
        $after = ReportFile::load($files[1]);
        $comparison = new ReportComparison($before->findings, $after->findings);
        $text = (new ComparisonRenderer($this->colors($options), $options->verbose))->render($before, $after, $comparison);

        if ($options->outputFile === null) {
            fwrite($this->stdout, $text);
        } elseif (@file_put_contents($options->outputFile, $text) === false) {
            throw new UsageException(sprintf('Cannot write report file %s.', $options->outputFile));
        } else {
            fwrite($this->stdout, sprintf(
                "Comparison written to %s: %d resolved, %d new.\n",
                $options->outputFile,
                count($comparison->resolved),
                count($comparison->new),
            ));
        }

        return self::EXIT_CLEAN;
    }

    private static function assertWritable(string $file, string $description): void
    {
        $writable = is_file($file) ? is_writable($file) : !is_dir($file) && is_dir(dirname($file)) && is_writable(dirname($file));
        if (!$writable) {
            throw new UsageException(sprintf('Cannot write %s %s.', $description, $file));
        }
    }

    /**
     * @param list<string> $paths
     * @param list<Notice> $notices
     */
    private static function nothingToAnalyze(array $paths, array $notices, bool $includeTests): string
    {
        $message = $paths === []
            ? 'Nothing to analyze: the project has neither app/code nor app/design. Choose what to analyze with --paths.'
            : sprintf('Nothing to analyze in %s: no PHP, template or Magento XML files were found.', implode(', ', $paths));
        if (!$includeTests) {
            $message .= ' Test code is skipped unless --include-tests is set.';
        }
        foreach ($notices as $notice) {
            if ($notice->source === 'phpstan-parse') {
                $message .= sprintf("\n%s:%d: %s", (string) $notice->file, (int) $notice->line, $notice->message);
            }
        }

        return $message;
    }

    /**
     * Why an upgrade rule that the configuration enables did not run: no Magento version is known, or
     * neither the installed version nor the target has the change it checks.
     *
     * @param list<RuleDefinition> $enabled upgrade rules that the configuration enables
     * @return list<Notice>
     */
    private static function upgradeNotices(UpgradeGate $gate, array $enabled): array
    {
        if ($enabled === []) {
            return [];
        }
        if (!$gate->knowsAVersion()) {
            return [new Notice(Notice::SOURCE_UPGRADE_VERSION, sprintf(
                '%s did not run: the Magento version could not be read from vendor/magento/magento2-base/composer.json, as on Mage-OS or in a core checkout. Give it with --target-version.',
                implode(', ', array_map(static fn (RuleDefinition $rule): string => $rule->id, $enabled)),
            ))];
        }
        $notices = [];
        foreach ($enabled as $rule) {
            if (!$gate->runs($rule)) {
                $notices[] = new Notice(Notice::SOURCE_UPGRADE_VERSION, sprintf(
                    '%s did not run: it checks a change of Magento %s, which %s does not have. Give a later --target-version to check for it.',
                    $rule->id,
                    implode(' or ', $rule->changedIn),
                    implode(' or ', array_map('strval', array_filter([$gate->installed, $gate->target]))),
                ));
            }
        }

        return $notices;
    }

    /**
     * One notice for each module disabled in app/etc/config.php that lies in, or holds, an analyzed path:
     * Magento does not run it, so it is not analyzed.
     *
     * @param list<string> $paths
     * @param array<string, string> $disabledRoots directory => module name
     * @return list<Notice>
     */
    private static function disabledModuleNotices(array $paths, array $disabledRoots, string $projectRoot): array
    {
        $notices = [];
        foreach ($disabledRoots as $root => $name) {
            $relative = self::analyzedDir($root, $paths, $projectRoot);
            if ($relative !== null) {
                $notices[$name] = new Notice(
                    Notice::SOURCE_DISABLED_MODULE,
                    sprintf('%s is disabled in app/etc/config.php and was not analyzed.', $name),
                    $relative,
                );
            }
        }

        return array_values($notices);
    }

    /**
     * One notice for each folder of Magento 1 code that lies in, or holds, an analyzed path.
     *
     * @param list<string> $paths
     * @param list<string> $dirs absolute directories
     * @return list<Notice>
     */
    private static function magentoOneNotices(array $paths, array $dirs, string $projectRoot): array
    {
        $notices = [];
        foreach ($dirs as $dir) {
            $relative = self::analyzedDir($dir, $paths, $projectRoot);
            if ($relative !== null) {
                $notices[] = new Notice(Notice::SOURCE_MAGENTO_ONE, sprintf('%s is Magento 1 code and was not analyzed.', $relative), $relative);
            }
        }

        return $notices;
    }

    /**
     * The directory relative to the project when it lies in, or holds, an analyzed path; null otherwise.
     *
     * @param list<string> $paths
     */
    private static function analyzedDir(string $dir, array $paths, string $projectRoot): ?string
    {
        if (!str_starts_with($dir, $projectRoot . '/')) {
            return null;
        }
        $relative = substr($dir, strlen($projectRoot) + 1);
        foreach ($paths as $path) {
            $path = trim($path, '/');
            if ($path === '.' || str_starts_with($relative . '/', $path . '/') || str_starts_with($path . '/', $relative . '/')) {
                return $relative;
            }
        }

        return null;
    }

    private function colors(Options $options): bool
    {
        $windows = DIRECTORY_SEPARATOR === '\\';

        return ColorChoice::decide(
            $options->color,
            $options->outputFile !== null,
            getenv('NO_COLOR'),
            getenv('TERM'),
            stream_isatty($this->stdout),
            !$windows || (function_exists('sapi_windows_vt100_support') && @sapi_windows_vt100_support($this->stdout, true)),
        );
    }

    private function analyze(Options $options): AnalysisResult
    {
        $started = microtime(true);
        $registry = new RuleRegistry();
        $config = (new ConfigLoader($registry))->load($options->configFile);

        // Command-line options win over the configuration file.
        $paths = $options->pathsGiven || $config->paths === null
            ? $options->paths
            : Options::resolvePaths($options->projectRoot, $config->paths, 'magentoPerf.paths in ' . $options->configFile);
        $includeTests = $options->includeTests || ($config->includeTests ?? false);

        // Built once here; PHPStan workers then read the cached index.
        $indexBuilder = new ProjectIndexBuilder();
        $index = $indexBuilder->build($options->projectRoot);

        // The index of layout handles is built only for the rules that use it.
        $layoutHandles = $config->isEnabled(NonCacheableBlockRule::ID, $registry) || $config->isEnabled(NonCacheableBlockRule::SHOP_WIDE_ID, $registry)
            ? LayoutHandles::fromProject($options->projectRoot, $indexBuilder->moduleRoots($options->projectRoot))
            : null;
        $xmlRules = [
            new NonCacheableBlockRule($config->allowlistHandles, $config->replaceAllowlist, $layoutHandles),
            new EntityHandleTtlRule(),
            ObserverEventRule::loadAfter(),
            ObserverEventRule::genericModelEvents(),
            ObserverEventRule::renderEvents(),
            new SectionInvalidationRule(),
            new SynchronousTopicRule(),
            new IndexerWithoutMviewRule($index),
            new TableWithoutPrimaryKeyRule($index),
            new CacheIdentityRule(),
            new RedundantIndexRule(),
            new PrefixIndexRule(),
            new GlobalAreaRule(),
            new CacheIdFactorRule(),
            new HeadScriptRule(),
            new GlobalStylesheetRule(),
            new JqueryUiBundleRule(),
            new RequireJsDepsRule(),
            new JqXhrMigrateMethodRule(),
        ];
        // Reading every storefront script costs time, so the script rules run only when enabled.
        $enabledXmlRules = [];
        foreach ($xmlRules as $rule) {
            if (!$rule instanceof ScriptRule || $config->isEnabled($rule->ruleId(), $registry)) {
                $enabledXmlRules[] = $rule;
            }
        }
        // A module disabled in app/etc/config.php does not run: neither its PHP nor its XML is analyzed.
        $disabledRoots = $indexBuilder->disabledModuleRoots($options->projectRoot);
        // Nor does Magento 1 code left over in the project.
        $magentoOneDirs = MagentoOneCode::dirs($options->projectRoot);
        $disabledNotices = [
            ...self::disabledModuleNotices($paths, $disabledRoots, $options->projectRoot),
            ...self::magentoOneNotices($paths, $magentoOneDirs, $options->projectRoot),
        ];
        $excludedDirs = [...array_keys($disabledRoots), ...$magentoOneDirs];
        $xml = (new XmlAnalyzer(new FileDiscovery($options->projectRoot, $includeTests, $excludedDirs), $enabledXmlRules))->analyze($paths);
        $php = ($this->phpStanRunner ?? new PhpStanRunner($registry))
            ->run($options->projectRoot, $paths, $options->memoryLimit, $includeTests, $excludedDirs);
        [$codingStandardFindings, $codingStandardNotices] = (new CodingStandardRunner($registry))->run(
            $options->projectRoot,
            array_values(array_filter(array_keys(CodingStandardRunner::SNIFFS), static fn (string $id): bool => $config->isEnabled($id, $registry))),
            $paths,
            $includeTests,
            $excludedDirs,
        );

        if ($xml->filesFound === 0 && !$php->filesAnalyzed && $disabledNotices === []) {
            throw new UsageException(self::nothingToAnalyze($paths, $php->notices, $includeTests));
        }

        // Configuration first, then the upgrade versions, then the baseline; --fail-on looks at what is left.
        // Settings in app/etc/config.php apply to the whole store, so they are read whatever the paths are.
        $settingsFindings = $config->isEnabled(MergeJsFilesRule::ID, $registry) ? (new MergeJsFilesRule())->check($options->projectRoot) : [];
        $findings = $config->apply([...$xml->findings, ...$php->findings, ...$codingStandardFindings, ...$settingsFindings], $registry);
        $gate = new UpgradeGate(MagentoVersion::installedIn($options->projectRoot), $options->targetVersion);
        $findings = array_values(array_filter($findings, static fn (Finding $finding): bool => $gate->runs($registry->find($finding->ruleId))));
        $upgradeNotices = self::upgradeNotices($gate, array_values(array_filter(
            $registry->all(),
            // A default-set upgrade rule that does not run is skipped quietly: only one the configuration enables is named.
            static fn (RuleDefinition $rule): bool => $rule->isUpgradeRule() && ($config->rules[$rule->id]->enabled ?? false) === true,
        )));
        $hidden = null;
        $unmatched = null;
        if ($options->baselineFile !== null) {
            $filtered = Baseline::load($options->baselineFile)->filter($findings);
            [$findings, $hidden, $unmatched] = [$filtered->findings, $filtered->hidden, $filtered->unmatched];
        }

        // These notices tell how much P-COL-02 could not check, which means nothing while it is off.
        $phpNotices = $config->isEnabled(GetFirstItemWithoutLimitRule::ID, $registry)
            ? $php->notices
            : array_values(array_filter($php->notices, static fn (Notice $notice): bool => $notice->source !== Notice::SOURCE_UNTYPED_RECEIVER));

        return new AnalysisResult(
            $findings,
            [...$xml->notices, ...$phpNotices, ...$codingStandardNotices, ...$disabledNotices, ...$upgradeNotices],
            $options->projectRoot,
            $paths,
            microtime(true) - $started,
            $hidden,
            $unmatched,
        );
    }
}
