<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Report;

use Silin\MagentoPerfCheck\Baseline\Baseline;
use Silin\MagentoPerfCheck\Rule\Severity;

/**
 * What changed between two runs: counts per rule family and severity, and the findings that were
 * resolved or are new. Resolved and new use the identity of the baseline (rule ID, file, message).
 */
final class ReportComparison
{
    /** @var array<string, array{int, int}> rule family => [before, after] */
    public readonly array $families;

    /** @var array<string, array{int, int}> severity => [before, after], errors first */
    public readonly array $severities;

    /** @var list<Finding> findings of the before report that the after report no longer has */
    public readonly array $resolved;

    /** @var list<Finding> findings of the after report that the before report did not have */
    public readonly array $new;

    /**
     * @param list<Finding> $before
     * @param list<Finding> $after
     */
    public function __construct(array $before, array $after)
    {
        $families = [];
        $severities = [];
        foreach ([$before, $after] as $side => $findings) {
            foreach ($findings as $finding) {
                $family = preg_replace('/-\d+$/', '', $finding->ruleId) ?? $finding->ruleId;
                $families[$family] ??= [0, 0];
                ++$families[$family][$side];
                $severities[$finding->severity->value] ??= [0, 0];
                ++$severities[$finding->severity->value][$side];
            }
        }
        ksort($families);

        $this->families = $families;
        $this->severities = array_filter(
            array_replace(array_fill_keys(array_column(Severity::cases(), 'value'), null), $severities),
        );
        $this->resolved = Baseline::fromFindings($after)->filter($before)->findings;
        $this->new = Baseline::fromFindings($before)->filter($after)->findings;
    }
}
