<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\Rule\AdapterWriteInLoopRule;

/**
 * @extends RuleTestCase<AdapterWriteInLoopRule>
 */
final class AdapterWriteInLoopRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new AdapterWriteInLoopRule($this->createReflectionProvider());
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }

    public function testFixture(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/adapter-in-loop.php'], [
            [self::message('insert', 'insertMultiple()'), 24],
            [self::message('update', 'insertOnDuplicate(), or one update() with an IN (...) condition when every row gets the same value'), 28],
            // The parent's insert needs its new id; its children can go in one statement.
            [self::message('insert', 'insertMultiple()'), 100],
        ]);
    }

    public function testSetupCodeRunsOnce(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/app/Setup/AdapterPatch.php'], []);
    }

    private static function message(string $method, string $batch): string
    {
        return sprintf(
            '[P-LOOP-14] %s() on the database adapter is called once per item of a loop: one write per iteration. '
            . 'Collect the rows and write them in batches with %s.',
            $method,
            $batch,
        );
    }
}
