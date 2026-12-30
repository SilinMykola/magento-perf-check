<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\Rule\AdapterQueryInLoopRule;

/**
 * @extends RuleTestCase<AdapterQueryInLoopRule>
 */
final class AdapterQueryInLoopRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new AdapterQueryInLoopRule($this->createReflectionProvider());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }

    public function testFixture(): void
    {
        $message = '[P-LOOP-13] fetchOne() on the database adapter is called once per item of a loop: one query per iteration. '
            . 'Fetch the rows of all items before the loop with one IN (...) condition and look them up by key.';
        $this->analyse([__DIR__ . '/../Fixtures/adapter-in-loop.php'], [
            [$message, 23],
            [$message, 26],
            // The outer loop chooses the table, the inner one the rows.
            [$message, 127],
            // The select is the item of the outer loop, and runs again for each id.
            [$message, 177],
        ]);
    }

    public function testSetupCodeRunsOnce(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/app/Setup/AdapterPatch.php'], []);
    }
}
