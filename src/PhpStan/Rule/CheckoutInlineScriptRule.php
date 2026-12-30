<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Silin\MagentoPerfCheck\PhpStan\ProjectIndexProvider;
use Silin\MagentoPerfCheck\PhpStan\TemplateMarkup;
use Silin\MagentoPerfCheck\Project\ProjectIndex;

/**
 * U-CSP-01 and U-CSP-02: an inline <script> without a nonce in a template that layouts place on the storefront
 * checkout page. From Magento 2.4.7 the Content Security Policy of that page is enforced and has no 'unsafe-inline'
 * for scripts, so the browser does not run the script. U-CSP-01 is a template that checkout_index_index places,
 * U-CSP-02 one that default.xml puts on every page.
 *
 * @implements Rule<FileNode>
 */
final class CheckoutInlineScriptRule implements Rule
{
    public const ID = 'U-CSP-01';
    public const IDENTIFIER = 'magentoPerf.checkoutInlineScript';
    public const SITE_WIDE_ID = 'U-CSP-02';
    public const SITE_WIDE_IDENTIFIER = 'magentoPerf.siteWideInlineScriptOnCheckout';

    public function __construct(private readonly ProjectIndexProvider $projectIndex)
    {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $index = $this->projectIndex->get();
        $siteWide = $index->checkoutPlacement($scope->getFile()) === 'site';
        $errors = [];
        foreach (self::blockedScriptLines($scope->getFile(), $index) as $line) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                $siteWide
                    ? '[%s] Inline <script> in a template that default.xml also puts on the checkout page. From Magento 2.4.7 the Content '
                        . 'Security Policy of that page is enforced without \'unsafe-inline\', so the browser does not run this script there. '
                        . 'Render it with $secureRenderer->renderTag(), which adds the nonce, or remove the block from the checkout page.'
                    : '[%s] Inline <script> in a template of the checkout page. From Magento 2.4.7 the Content Security Policy of that page '
                        . 'is enforced without \'unsafe-inline\', so the browser does not run this script. Render it with '
                        . '$secureRenderer->renderTag(), which adds the nonce.',
                $siteWide ? self::SITE_WIDE_ID : self::ID,
            ))->identifier($siteWide ? self::SITE_WIDE_IDENTIFIER : self::IDENTIFIER)->line($line)->build();
        }

        return $errors;
    }

    /**
     * The lines of the inline scripts in the template that the checkout page of the project does not run.
     *
     * @return list<int>
     */
    public static function blockedScriptLines(string $file, ProjectIndex $index): array
    {
        if (!TemplateMarkup::isStorefrontTemplate($file) || $index->isCheckoutCspReportOnly() || !$index->isCheckoutTemplate($file)) {
            return [];
        }
        $source = (string) @file_get_contents($file);
        $lines = [];
        foreach (TemplateMarkup::fromFile($file)?->tags('script') ?? [] as ['attributes' => $attributes, 'line' => $line, 'end' => $end]) {
            $type = $attributes['type'] ?? null;
            if (TemplateMarkup::hasAttribute($attributes, 'src')
                || TemplateMarkup::hasAttribute($attributes, 'nonce')
                // A printed type may be text/x-magento-init, which the browser does not run; printed attributes may hold the nonce.
                || ($type !== null && TemplateMarkup::isPrinted($type))
                || !TemplateMarkup::isJavaScriptType($type)
                || TemplateMarkup::printsAttributes($attributes)
                || self::isWhitelisted($source, $end, $index->isWhitelistedScript(...))
                || self::isRegisteredWithHyva($source, $end)
            ) {
                continue;
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * Whether the template calls registerInlineScript() right after the script, as Hyvä templates do with $hyvaCsp:
     * the call adds a nonce, or on a cached page the hash of the script. Only PHP may stand between the two.
     */
    private static function isRegisteredWithHyva(string $source, int $start): bool
    {
        $close = stripos($source, '</script', $start);
        $after = $close === false ? false : strpos($source, '>', $close);
        $call = $after === false ? false : strpos($source, 'registerInlineScript(', $after);

        return $after !== false && $call !== false && preg_match('/<(?!\?)/', substr($source, $after + 1, $call - $after - 1)) !== 1;
    }

    /**
     * Whether the body of the script whose opening tag ends at $start has no PHP and csp_whitelist.xml allows its hash.
     *
     * @param callable(string): bool $allowed
     */
    private static function isWhitelisted(string $source, int $start, callable $allowed): bool
    {
        $end = stripos($source, '</script', $start);
        if ($end === false) {
            return false;
        }
        $body = substr($source, $start, $end - $start);

        return !str_contains($body, '<?') && $allowed($body);
    }
}
