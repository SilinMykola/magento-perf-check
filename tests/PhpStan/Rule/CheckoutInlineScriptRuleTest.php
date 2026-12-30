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
final class CheckoutInlineScriptRuleTest extends RuleTestCase
{
    private const MESSAGE = '[U-CSP-01] Inline <script> in a template of the checkout page. From Magento 2.4.7 the Content Security Policy of that page '
        . 'is enforced without \'unsafe-inline\', so the browser does not run this script. Render it with $secureRenderer->renderTag(), which adds the nonce.';

    private const SITE_WIDE = '[U-CSP-02] Inline <script> in a template that default.xml also puts on the checkout page. From Magento 2.4.7 the Content '
        . 'Security Policy of that page is enforced without \'unsafe-inline\', so the browser does not run this script there. '
        . 'Render it with $secureRenderer->renderTag(), which adds the nonce, or remove the block from the checkout page.';

    private const PROJECT = __DIR__ . '/../Fixtures/csp-checkout';
    private const TEMPLATES = self::PROJECT . '/app/code/Acme/Pay/view/frontend/templates/';

    protected function getRule(): Rule
    {
        return new CheckoutInlineScriptRule(self::getContainer()->getByType(ProjectIndexProvider::class));
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../Fixtures/index/csp-checkout-project.neon'];
    }

    public function testInlineScriptsOfACheckoutTemplate(): void
    {
        // Left out: x-magento-init and JSON-LD, which the browser does not run; a script with src; one with a nonce;
        // one whose attributes PHP prints; one in a comment or in <template>; the onclick handler, which core allows.
        $this->analyse([self::TEMPLATES . 'widget.phtml'], [
            [self::MESSAGE, 3],
            [self::MESSAGE, 6],
        ]);
    }

    public function testTemplateNamedWithoutAModuleBelongsToTheModuleOfTheBlockClass(): void
    {
        $this->analyse([self::TEMPLATES . 'fraud.phtml'], [[self::MESSAGE, 1]]);
    }

    public function testTemplateOfAnIncludedHandleGivenAsAnArgument(): void
    {
        $this->analyse([self::TEMPLATES . 'shared.phtml'], [[self::MESSAGE, 1]]);
    }

    public function testDefaultHandlePlacesATemplateInAContainerTheCheckoutKeeps(): void
    {
        $this->analyse([self::TEMPLATES . 'tracking.phtml'], [[self::SITE_WIDE, 1]]);
        // The theme's copy of the template is the one that renders.
        $this->analyse([self::PROJECT . '/app/design/frontend/Acme/shop/Acme_Pay/templates/tracking.phtml'], [[self::SITE_WIDE, 1]]);
    }

    public function testTemplatesThatAreNotOnTheCheckoutPage(): void
    {
        // In the footer, which the checkout layout does not have; removed by this project's checkout_index_index; in the
        // block that Magento_Checkout removes there, also when the installed Magento is not in the project or does not
        // remove it yet; on the product page only; in no layout.
        $this->analyse([
            self::TEMPLATES . 'footer.phtml',
            self::TEMPLATES . 'chat.phtml',
            self::TEMPLATES . 'popup.phtml',
            self::TEMPLATES . 'product.phtml',
            self::PROJECT . '/app/design/frontend/Acme/shop/Acme_Pay/templates/unplaced.phtml',
        ], []);
    }

    public function testSecureRendererIsLeftOut(): void
    {
        $this->analyse([self::TEMPLATES . 'safe.phtml'], []);
    }

    public function testScriptWhitelistedByHashIsLeftOut(): void
    {
        // The second script has PHP in its body, so no fixed hash can match it.
        $this->analyse([self::TEMPLATES . 'hashed.phtml'], [[self::MESSAGE, 2]]);
    }

    public function testScriptRegisteredWithHyvaCspIsLeftOut(): void
    {
        // The second script has no call before the next one; after the fourth, HTML stands before the call.
        $this->analyse([self::TEMPLATES . 'hyva.phtml'], [[self::MESSAGE, 8], [self::MESSAGE, 16]]);
    }
}
