<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\Rule\HttpClientTimeoutRule;

/**
 * @extends RuleTestCase<HttpClientTimeoutRule>
 */
final class HttpClientTimeoutRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new HttpClientTimeoutRule();
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../../../extension-experimental.neon'];
    }

    public function testFixture(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/http-client-timeout.php'], [
            [self::message('Magento\Framework\HTTP\Client\Curl', 'get'), 21],
            [self::message('Magento\Framework\HTTP\ClientInterface', 'post'), 22],
            [self::message('Magento\Framework\HTTP\Client\Curl', 'get'), 24],
            [self::message('Magento\Framework\HTTP\Client\Curl', 'get'), 116],
        ]);
    }

    private static function message(string $class, string $method): string
    {
        return sprintf(
            '[P-EXT-03] %s::%s() in a class that sets no timeout: the client waits up to 300 seconds, its default, for a remote service that '
            . 'does not answer, and holds the PHP process that long. Call setTimeout() with a few seconds before the request.',
            $class,
            $method,
        );
    }
}
