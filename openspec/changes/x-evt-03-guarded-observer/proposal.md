# Proposal

## Why

X-EVT-03 reports every observer on a per-block render event as a `warning`. Many such observers act on one element or one block class: `execute()` starts by comparing the element name or checking the block class and does nothing else for the other elements. For those, the cost per rendered element is one call through the event manager and one comparison, which is not what the warning describes. On the corpus and the private stores this is 4 of 14 findings (two in one store, `Dotdigitalgroup_Email` and `Tweakwise_Magento2Tweakwise` in the extended corpus).

## What Changes

- X-EVT-03 reads the observer class when it is in the module that declares the observer and is not declared with `shared="false"`. When `execute()` checks the element first, the finding is reported as `info` instead of `warning`. Checking the element first means: after statements that only read the event, a getter of the observer or the block's name into variables, the first statement is an `if` without `elseif` or `else` that either
  - wraps the whole remaining work, followed only by `return;` or `return $this;`, and its condition, or the first operand of a chain of `&&`, compares `getElementName()` or `getNameInLayout()` with a string, passes it to `in_array()` with a literal list, or checks the block with `instanceof` of a class that not every block is; or
  - has `return;` or `return $this;` as its first statement, and its condition, or the first operand of a chain of `||`, is the negation of such a check.
- Any other observer, an observer whose class is in another module, and a class file that is not found or not parsed keep the `warning`.
- `nikic/php-parser` (`^4.18 || ^5.0`) becomes a runtime dependency: the XML analyzer runs outside PHPStan, whose phar does not autoload the parser for other code.
- The message stays the same, so baselines keep matching.
