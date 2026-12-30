<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\ProjectIndexProvider;
use Silin\MagentoPerfCheck\PhpStan\Rule\CheckoutInlineScriptRule;

/**
 * @extends RuleTestCase<CheckoutInlineScriptRule>
 */
final class CheckoutInlineScriptReportOnlyTest extends RuleTestCase
{
    private const PROJECT = __DIR__ . '/../Fixtures/csp-report-only';
    private const TEMPLATES = self::PROJECT . '/app/code/Acme/Pay/view/frontend/templates/';

    protected function getRule(): Rule
    {
        return new CheckoutInlineScriptRule(self::getContainer()->getByType(ProjectIndexProvider::class));
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../Fixtures/index/csp-report-only-project.neon'];
    }

    public function testProjectThatSwitchesTheCheckoutToReportOnlyIsLeftOut(): void
    {
        $this->analyse([self::TEMPLATES . 'widget.phtml', self::TEMPLATES . 'fraud.phtml'], []);
    }
}
