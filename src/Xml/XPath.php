<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Xml;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class XPath
{
    /** disabled="true" or "1", for the files where Magento reads the attribute with BooleanUtils: db_schema.xml and di.xml. */
    public static function isDisabled(DOMElement $element): bool
    {
        return in_array(strtolower(trim($element->getAttribute('disabled'))), ['true', '1'], true);
    }

    /**
     * @return list<DOMElement>
     */
    public static function elements(DOMDocument $document, string $query, ?DOMElement $context = null): array
    {
        $nodes = (new DOMXPath($document))->query($query, $context);
        $elements = [];
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }
}
