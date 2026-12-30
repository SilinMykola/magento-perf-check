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

/**
 * U-CSP-01: an inline <script> without a nonce in a template that layouts place on the storefront checkout page.
 * From Magento 2.4.7 the Content Security Policy of that page is enforced and has no 'unsafe-inline' for scripts,
 * so the browser does not run the script.
 *
 * @implements Rule<FileNode>
 */
final class CheckoutInlineScriptRule implements Rule
{
    public const ID = 'U-CSP-01';
    public const IDENTIFIER = 'magentoPerf.checkoutInlineScript';

    public function __construct(private readonly ProjectIndexProvider $projectIndex)
    {
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        if (!TemplateMarkup::isStorefrontTemplate($file)) {
            return [];
        }
        $index = $this->projectIndex->get();
        if ($index->isCheckoutCspReportOnly() || !$index->isCheckoutTemplate($file)) {
            return [];
        }
        $source = (string) @file_get_contents($file);
        $errors = [];
        foreach (TemplateMarkup::fromFile($file)?->tags('script') ?? [] as ['attributes' => $attributes, 'line' => $line, 'end' => $end]) {
            $type = $attributes['type'] ?? null;
            if (isset($attributes['src'])
                || TemplateMarkup::hasAttribute($attributes, 'src')
                || TemplateMarkup::hasAttribute($attributes, 'nonce')
                // A printed type may be text/x-magento-init, which the browser does not run; printed attributes may hold the nonce.
                || ($type !== null && TemplateMarkup::isPrinted($type))
                || !TemplateMarkup::isJavaScriptType($type)
                || TemplateMarkup::printsAttributes($attributes)
                || $this->isWhitelisted($source, $end, $index->isWhitelistedScript(...))
                || self::isRegisteredWithHyva($source, $end)
            ) {
                continue;
            }
            $errors[] = RuleErrorBuilder::message(sprintf(
                '[%s] Inline <script> in a template of the checkout page. From Magento 2.4.7 the Content Security Policy of that page '
                . 'is enforced without \'unsafe-inline\', so the browser does not run this script. Render it with $secureRenderer->renderTag(), '
                . 'which adds the nonce.',
                self::ID,
            ))->identifier(self::IDENTIFIER)->line($line)->build();
        }

        return $errors;
    }

    /**
     * Whether the template calls registerInlineScript() after the script and before the next one, as Hyvä templates
     * do with $hyvaCsp: the call adds the hash of the script to the policy, or a nonce when the page is not cached.
     */
    private static function isRegisteredWithHyva(string $source, int $start): bool
    {
        $close = stripos($source, '</script', $start);
        if ($close === false) {
            return false;
        }
        $next = stripos($source, '<script', $close + 8);

        return str_contains($next === false ? substr($source, $close) : substr($source, $close, $next - $close), 'registerInlineScript(');
    }

    /**
     * Whether the body of the script whose opening tag ends at $start has no PHP and csp_whitelist.xml allows its hash.
     *
     * @param callable(string): bool $allowed
     */
    private function isWhitelisted(string $source, int $start, callable $allowed): bool
    {
        $end = stripos($source, '</script', $start);
        if ($end === false) {
            return false;
        }
        $body = substr($source, $start, $end - $start);

        return !str_contains($body, '<?') && $allowed($body);
    }
}
