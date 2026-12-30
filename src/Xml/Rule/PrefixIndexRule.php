<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Xml\Rule;

use DOMDocument;
use DOMElement;
use Silin\MagentoPerfCheck\Report\Finding;
use Silin\MagentoPerfCheck\Rule\Severity;
use Silin\MagentoPerfCheck\Xml\XmlFile;
use Silin\MagentoPerfCheck\Xml\XmlRule;
use Silin\MagentoPerfCheck\Xml\XPath;

/**
 * X-DB-03: a db_schema.xml index whose columns are the first columns of a longer btree key of the same table in
 * the same file. MySQL uses the leftmost columns of a key like a key of their own. X-DB-02 reports
 * a key with exactly the same columns.
 */
final class PrefixIndexRule implements XmlRule
{
    public const ID = 'X-DB-03';

    private const XSI = 'http://www.w3.org/2001/XMLSchema-instance';

    public function ruleId(): string
    {
        return self::ID;
    }

    public function appliesTo(XmlFile $file): bool
    {
        return $file->kind === XmlFile::KIND_CONFIG && basename($file->relativePath) === 'db_schema.xml';
    }

    public function check(XmlFile $file, DOMDocument $document): array
    {
        $findings = [];
        foreach (XPath::elements($document, '/schema/table') as $table) {
            if (self::isDisabled($table)) {
                continue;
            }
            $keys = [];
            foreach ($table->childNodes as $node) {
                if ($node instanceof DOMElement && !self::isDisabled($node) && self::isBtree($node)) {
                    $keys[] = [$node, self::columns($node)];
                }
            }
            foreach ($keys as $i => [$index, $columns]) {
                if ($index->localName !== 'index' || $columns === [] || self::hasTwinToKeep($keys, $i)) {
                    continue;
                }
                foreach ($keys as [$longer, $all]) {
                    if (count($all) > count($columns) && array_slice($all, 0, count($columns)) === $columns) {
                        $findings[] = new Finding(self::ID, Severity::Info, $file->relativePath, $index->getLineNo(), sprintf(
                            '[%s] Index "%s" on table "%s" (%s) is the start of "%s" (%s), which serves the same lookups. Remove it: every index adds work to writes.',
                            self::ID,
                            $index->getAttribute('referenceId'),
                            $table->getAttribute('name'),
                            implode(', ', $columns),
                            $longer->getAttribute('referenceId'),
                            implode(', ', $all),
                        ), $index);
                        break;
                    }
                }
            }
        }

        return $findings;
    }

    /**
     * Whether X-DB-02 reports the index: a constraint, or an index before it, has exactly the same columns.
     *
     * @param list<array{DOMElement, list<string>}> $keys
     */
    private static function hasTwinToKeep(array $keys, int $index): bool
    {
        foreach ($keys as $i => [$key, $columns]) {
            if ($i !== $index && $columns === $keys[$index][1] && ($i < $index || $key->localName === 'constraint')) {
                return true;
            }
        }

        return false;
    }

    private static function isDisabled(DOMElement $element): bool
    {
        return in_array($element->getAttribute('disabled'), ['true', '1'], true);
    }

    private static function isBtree(DOMElement $key): bool
    {
        return match ($key->localName) {
            'index' => in_array($key->getAttribute('indexType'), ['', 'btree'], true),
            'constraint' => in_array($key->getAttributeNS(self::XSI, 'type'), ['primary', 'unique'], true),
            default => false,
        };
    }

    /**
     * @return list<string>
     */
    private static function columns(DOMElement $key): array
    {
        $names = [];
        foreach ($key->childNodes as $column) {
            if ($column instanceof DOMElement && $column->localName === 'column') {
                $names[] = $column->getAttribute('name');
            }
        }

        return $names;
    }
}
