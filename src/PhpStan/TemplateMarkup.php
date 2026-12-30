<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

/**
 * The HTML of a storefront template, for rules that look at its tags. PHP parts become a run of
 * "\x01", the first character of one that prints a value "\x02"; HTML comments and the bodies of
 * <script> elements become spaces; newlines are kept, so offsets and line numbers stay those of the file.
 */
final class TemplateMarkup
{
    private const PHP = "\x01";

    /** Marks where a PHP part that prints a value starts (<?=, <?php echo, <?php print); the rest of it is self::PHP. */
    private const ECHO = "\x02";

    /** The JavaScript MIME types of the HTML standard: a script of one of them runs as a classic script. */
    private const JAVASCRIPT_TYPES = [
        'application/ecmascript', 'application/javascript', 'application/x-ecmascript', 'application/x-javascript',
        'text/ecmascript', 'text/javascript', 'text/javascript1.0', 'text/javascript1.1', 'text/javascript1.2',
        'text/javascript1.3', 'text/javascript1.4', 'text/javascript1.5', 'text/jscript', 'text/livescript',
        'text/x-ecmascript', 'text/x-javascript',
    ];

    private function __construct(private readonly string $html)
    {
    }

    /**
     * A template of the storefront: in a module's view/frontend or view/base, or in a frontend theme. One under
     * templates/email, as Magento_Sales::email/items.phtml, renders part of an email, not of a page.
     */
    public static function isStorefrontTemplate(string $file): bool
    {
        $file = str_replace('\\', '/', $file);

        return str_ends_with($file, '.phtml')
            && (str_contains($file, '/view/frontend/') || str_contains($file, '/view/base/') || str_contains($file, '/design/frontend/'))
            && !str_contains($file, '/templates/email/');
    }

    public static function fromFile(string $file): ?self
    {
        $html = self::withoutPhp($file);
        if ($html === null) {
            return null;
        }
        $html = (string) preg_replace_callback(
            '/(<script\b(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>)(.*?)(?=<\/script\s*>|$)/is',
            static fn (array $m): string => $m[1] . self::blank($m[2], ' '),
            $html,
        );
        // After the script bodies, so that "<!--" in JavaScript does not start a comment.
        $html = (string) preg_replace_callback('/<!--.*?(?:-->|$)/s', static fn (array $m): string => self::blank($m[0], ' '), $html);

        return new self($html);
    }

    /**
     * The JavaScript <script> elements of a template, outside HTML comments, with their bodies: a <?= tag in a
     * body reads as the value "0" followed by spaces, other PHP as spaces, so the lines stay those of the file.
     * A type attribute that PHP prints counts as JavaScript.
     *
     * @return list<array{attributes: array<string, string>, body: string, line: int}>|null null when unreadable
     */
    public static function scripts(string $file): ?array
    {
        $html = self::withoutPhp($file);
        if ($html === null) {
            return null;
        }
        $scripts = [];
        // A comment that opens first hides a script in it; a script that opens first keeps "<!--" in its body.
        preg_match_all(
            '/<!--.*?(?:-->|$)|<script\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>(.*?)(?:<\/script\s*>|$)/is',
            $html,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL,
        );
        foreach ($matches as $match) {
            if ($match[1][0] === null || $match[2][0] === null) {
                continue;
            }
            $attributes = self::attributes($match[1][0]);
            $type = $attributes['type'] ?? null;
            if ($type !== null && !self::isPrinted($type) && !self::isJavaScriptType($type)) {
                continue;
            }
            $scripts[] = [
                'attributes' => $attributes,
                'body' => strtr($match[2][0], [self::ECHO => '0', self::PHP => ' ']),
                'line' => 1 + substr_count($html, "\n", 0, $match[2][1]),
            ];
        }

        return $scripts;
    }

    /**
     * The template with every character of its PHP replaced by self::PHP, line breaks kept.
     */
    private static function withoutPhp(string $file): ?string
    {
        $source = @file_get_contents($file);
        if ($source === false) {
            return null;
        }
        $html = '';
        $tokens = token_get_all($source);
        foreach ($tokens as $index => $token) {
            if (is_array($token) && $token[0] === T_INLINE_HTML) {
                $html .= $token[1];
                continue;
            }
            $text = is_array($token) ? $token[1] : $token;
            $html .= is_array($token) && self::printsValue($tokens, $index)
                ? self::ECHO . self::blank(substr($text, 1), self::PHP)
                : self::blank($text, self::PHP);
        }

        return $html;
    }

    /**
     * Whether the token at $index opens PHP that prints a value: <?=, or <?php followed by echo or print.
     *
     * @param list<string|array{int, string, int}> $tokens
     */
    private static function printsValue(array $tokens, int $index): bool
    {
        $token = $tokens[$index];
        if (!is_array($token) || ($token[0] !== T_OPEN_TAG_WITH_ECHO && $token[0] !== T_OPEN_TAG)) {
            return false;
        }
        if ($token[0] === T_OPEN_TAG_WITH_ECHO) {
            return true;
        }
        for ($next = $index + 1; isset($tokens[$next]); ++$next) {
            if (!is_array($tokens[$next]) || $tokens[$next][0] !== T_WHITESPACE) {
                return is_array($tokens[$next]) && in_array($tokens[$next][0], [T_ECHO, T_PRINT], true);
            }
        }

        return false;
    }

    /**
     * Opening tags with this name outside <template> elements, whose content the browser does not render.
     *
     * @return list<array{attributes: array<string, string>, line: int, offset: int, end: int}> end: the offset after the tag
     */
    public function tags(string $name): array
    {
        $inert = $this->templateRanges();
        $tags = [];
        // "<img-zoom>" is another element.
        if (preg_match_all('/<' . preg_quote($name, '/') . '(?![\w-])((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i', $this->html, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) > 0) {
            foreach ($matches as [[$tag, $at], [$attributes]]) {
                foreach ($inert as [$from, $to]) {
                    if ($at > $from && $at < $to) {
                        continue 2;
                    }
                }
                $tags[] = ['attributes' => self::attributes($attributes), 'line' => substr_count($this->html, "\n", 0, $at) + 1, 'offset' => $at, 'end' => $at + strlen($tag)];
            }
        }

        return $tags;
    }

    /**
     * The elements around each <img>, by the offset of its tag as tags('img') gives it: tag name and classes,
     * outermost first, as far as this template opens them. A wrapper that a parent template or a layout container
     * adds is not known. Null when the template does not open and close each element as often, as when PHP
     * branches open one of two wrappers that a single tag closes: the elements around an image are not known then.
     *
     * @return ?array<int, list<array{tag: string, classes: list<string>}>>
     */
    public function imageAncestors(): ?array
    {
        $inert = $this->templateRanges();
        $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
        $stack = [];
        $images = [];
        $balance = [];
        preg_match_all('/<(\/?)([a-zA-Z][\w-]*)(?![\w-])((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/', $this->html, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($matches as [[$text, $at], [$closing], [$tag], [$attributes]]) {
            // The <template> tag itself is skipped too: its closing tag is inside the range.
            foreach ($inert as [$from, $to]) {
                if ($at >= $from && $at < $to) {
                    continue 2;
                }
            }
            $tag = strtolower($tag);
            if (!in_array($tag, $void, true) && ($closing === '/' || !str_ends_with(rtrim($text, "> \t\n"), '/'))) {
                $balance[$tag] = ($balance[$tag] ?? 0) + ($closing === '/' ? -1 : 1);
            }
            if ($closing === '/') {
                for ($i = count($stack) - 1; $i >= 0; --$i) {
                    if ($stack[$i]['tag'] === $tag) {
                        array_splice($stack, $i);
                        break;
                    }
                }
                continue;
            }
            if ($tag === 'img') {
                $images[$at] = $stack;
            }
            if (!in_array($tag, $void, true) && !str_ends_with(rtrim($text, "> \t\n"), '/')) {
                $class = self::attributes($attributes)['class'] ?? '';
                $stack[] = ['tag' => $tag, 'classes' => preg_split('/\s+/', trim($class), -1, PREG_SPLIT_NO_EMPTY) ?: []];
            }
        }

        return array_filter($balance) === [] ? $images : null;
    }

    /**
     * The CSS of the template's <style> elements for all media, outside HTML comments, joined. A <style> in a
     * <template> counts: it applies once the template is put into the page.
     */
    public function styleSheet(): string
    {
        preg_match_all('/<style\b((?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>(.*?)<\/style\s*>/is', $this->html, $matches, PREG_SET_ORDER);
        $css = [];
        foreach ($matches as [, $attributes, $body]) {
            // A sheet for print or for some screens only does not fix the box everywhere.
            $media = strtolower(trim(self::attributes($attributes)['media'] ?? 'all'));
            if (in_array($media, ['all', 'screen', ''], true)) {
                $css[] = $body;
            }
        }

        return implode("\n", $css);
    }

    /**
     * Whether PHP prints part of the tag outside its quoted attribute values, so that it may add
     * attributes the rule cannot see.
     *
     * @param array<string, string> $attributes
     */
    public static function printsAttributes(array $attributes): bool
    {
        foreach (array_keys($attributes) as $attribute) {
            if (str_contains($attribute, self::PHP)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the attribute is written, or bound with Alpine.js (`:name` or `x-bind:name`).
     *
     * @param array<string, string> $attributes
     */
    public static function hasAttribute(array $attributes, string $name): bool
    {
        return isset($attributes[$name]) || self::isBound($attributes, $name);
    }

    /**
     * @param array<string, string> $attributes
     */
    public static function isBound(array $attributes, string $name): bool
    {
        return isset($attributes[':' . $name]) || isset($attributes['x-bind:' . $name]);
    }

    /**
     * Whether a written type attribute names JavaScript; a missing or empty one does too.
     */
    public static function isJavaScriptType(?string $type): bool
    {
        $essence = strtolower(trim(explode(';', (string) $type)[0]));

        return $essence === '' || in_array($essence, self::JAVASCRIPT_TYPES, true);
    }

    /**
     * Whether PHP prints part of an attribute value.
     */
    public static function isPrinted(string $value): bool
    {
        return str_contains($value, self::PHP) || str_contains($value, self::ECHO);
    }

    /**
     * @return array<string, string> attribute names in lower case, with their values
     */
    private static function attributes(string $text): array
    {
        $attributes = [];
        preg_match_all('/([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+)))?/', $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $attributes[strtolower($match[1])] ??= ($match[2] ?? '') . ($match[3] ?? '') . ($match[4] ?? '');
        }

        return $attributes;
    }

    /**
     * @return list<array{int, int}> start and end offsets of the outermost <template> elements
     */
    private function templateRanges(): array
    {
        $ranges = [];
        $depth = 0;
        $start = 0;
        preg_match_all('/<(\/?)template\b[^>]*>/i', $this->html, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($matches as [[$tag, $at], [$closing]]) {
            if ($closing === '') {
                if ($depth++ === 0) {
                    $start = $at;
                }
            } elseif ($depth > 0 && --$depth === 0) {
                $ranges[] = [$start, $at + strlen($tag)];
            }
        }
        if ($depth > 0) {
            $ranges[] = [$start, strlen($this->html)];
        }

        return $ranges;
    }

    private static function blank(string $text, string $with): string
    {
        return (string) preg_replace('/[^\n]/', $with, $text);
    }
}
