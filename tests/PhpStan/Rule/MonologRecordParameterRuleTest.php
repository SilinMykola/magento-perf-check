<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\Rule\MonologRecordParameterRule;

/**
 * @extends RuleTestCase<MonologRecordParameterRule>
 */
final class MonologRecordParameterRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new MonologRecordParameterRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }

    public function testFixture(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/monolog-record-parameter.php'], [
            [self::message('isHandling', 'Handler'), 13],
            [self::message('write', 'Handler'), 18],
            [self::message('format', 'Formatter'), 30],
            [self::message('__invoke', 'Processor'), 38],
            [self::message('write', 'HandlerWithTrait'), 82],
        ]);
    }

    private static function message(string $method, string $class): string
    {
        return sprintf(
            '[U-LOG-02] %s() of MonologRecordFixture\\%s takes the log record as an array. Magento 2.4.8 requires Monolog 3, which passes a '
            . 'Monolog\LogRecord and declares it in the parent, so PHP cannot load this class. Declare the parameter as Monolog\LogRecord.',
            $method,
            $class,
        );
    }
}
