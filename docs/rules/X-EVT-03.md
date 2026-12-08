# X-EVT-03: observer on per-block render events

| | |
|---|---|
| Severity | `warning`; `info` for an observer that checks the element first |
| Status | default set |
| Analyzer | XML (`events.xml`) |

## What it catches

An `<observer>` (not `disabled="true"`) on `core_layout_render_element`, `view_block_abstract_to_html_before` or `view_block_abstract_to_html_after`. Observers declared by `Magento_PageCache` are not reported, since core needs them for the page cache.

The finding is `info` instead of `warning` when the observer class is in the module that declares the observer and its `execute()` checks first which element or block it got, so that every other element costs one call and one comparison. Before the check, only statements that read into a variable the event, a getter of the observer (no argument, or one string), or the name of the element or block may come, such as `$block = $observer->getEvent()->getBlock();` and `$name = $block->getNameInLayout();`. The check must be the first statement after them: an `if` without `elseif` or `else` that either:

- wraps all the work, with nothing but `return;` or `return $this;` after it, and whose condition, or the first operand of a chain of `&&`, compares `getElementName()` or `getNameInLayout()` (or a variable read from one) with a string, passes it to `in_array()` with a literal list of strings, or checks the block (from `getBlock()` or `getData('block')`) with `instanceof` of a class that not every block is, so not `AbstractBlock`, `BlockInterface`, `Template` or `DataObject`: `if ($observer->getElementName() == 'sales.order.info' && $this->config->isEnabled()) { ... }`;
- or starts with `return;` or `return $this;`, and whose condition, or the first operand of a chain of `||`, is the negation of such a check: `if (!$block instanceof Navigation) { return; }`.

An observer that reads configuration, calls a service or loads data before that check, or returns the result of work, stays a `warning`, and so does one declared with `shared="false"`, which Magento creates for every element, one whose class is in another module, or under a module whose classes are not in the folder above `etc`, or whose file is not found or not parsed. The message is the same for both severities.

## Why it hurts performance

These events fire once for every layout element or block rendered, which is hundreds of times on a typical page. Any work in the observer is multiplied by that count, on every uncached request.

## Example

Bad: wrapping every block's HTML to add a debugging attribute in production:

```xml
<event name="view_block_abstract_to_html_after">
    <observer name="acme_wrap" instance="Acme\Debug\Observer\Wrap"/>
</event>
```

Good: a plugin on the one block class that needs the change, or a layout or template change.

## How to suppress

`<!-- perf-ignore X-EVT-03: reason -->` directly before the `<observer>`.

## Known false positives

- Developer tools that are only enabled in development mode.

## Basis

| Source | Level | What it confirms |
|---|---|---|
| [Layout.php#L555-L571](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/View/Layout.php#L555-L571) | B | `core_layout_render_element` is dispatched for every rendered element. |
| [AbstractBlock.php#L666-L692](https://github.com/magento/magento2/blob/a385d02f60ee6dfa052f12cdc7d82e956581fba5/lib/internal/Magento/Framework/View/Element/AbstractBlock.php#L666-L692) | B | `view_block_abstract_to_html_before`/`after` are dispatched for every block. |
| [Adobe: observers best practices](https://developer.adobe.com/commerce/php/best-practices/extensions/observers) | A | Observers run every time their event fires and must be kept lightweight. |

Verified 2026-10-21 (see [source audit](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/source-audit.md)).
