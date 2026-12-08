## MODIFIED Requirements

### Requirement: X-EVT-03 observer on per-block render events
X-EVT-03 SHALL report, as `warning`, an observer on `core_layout_render_element`, `view_block_abstract_to_html_before` or `view_block_abstract_to_html_after`. Observers declared by module `Magento_PageCache` SHALL NOT be reported, since core needs them for FPC. The finding SHALL be `info` instead when the observer is not declared with `shared="false"`, its class is in the module that declares the observer, at `<module dir>/<class path below the module namespace>.php`, and the `execute()` of that class checks the element first. Before the check, only these assignments to a variable SHALL be allowed: `$observer->getEvent()`; a `get*` call with no argument or one string literal on the observer or its event (`$observer->getBlock()`, `$observer->getEvent()->getData('block')`); and a `getElementName()` or `getNameInLayout()` call on the observer, its event or a variable that holds the block. The check SHALL be the first statement after them: an `if` without `elseif` or `else` that either
- has as condition, or as the first operand of a chain of `&&`, an element check, and is followed only by `return;` or `return $this;`; or
- has `return;` or `return $this;` as its first statement and as condition, or as the first operand of a chain of `||`, the negation of an element check (`!`, `!==`, `!=`).

An element check SHALL be a comparison with a string literal, or an `in_array()` with a literal list of strings, of such a name call or of a variable assigned from one; or an `instanceof` of the block, read with `getBlock()` or `getData('block')` directly or into a variable, with a class, after `use` aliases are resolved, other than `Magento\Framework\View\Element\AbstractBlock`, `BlockInterface` or `Template`, `Magento\Backend\Block\AbstractBlock` or `Template`, or `Magento\Framework\DataObject`, which every block is. A class file that is missing or not parsed, a file without that class (by its namespaced name) or its `execute()`, and a first-class callable such as `$observer->getElementName(...)` SHALL keep the `warning`. The message SHALL be the same for both severities.

#### Scenario: Render observer
- **WHEN** a custom module observes `view_block_abstract_to_html_after`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Core page cache
- **WHEN** `Magento_PageCache` observes `core_layout_render_element`
- **THEN** X-EVT-03 reports nothing

#### Scenario: Observer that wraps its work in an element check
- **WHEN** the observer's `execute()` is one `if ($observer->getElementName() == 'sales.order.info' && $this->config->isEnabled())` block
- **THEN** X-EVT-03 reports an info finding

#### Scenario: Observer that returns early for other blocks
- **WHEN** the observer's `execute()` reads `$block = $observer->getEvent()->getBlock();` and then has `if (!$block instanceof Navigation) { return; }` followed by its work
- **THEN** X-EVT-03 reports an info finding

#### Scenario: Observer that checks configuration first
- **WHEN** the observer's `execute()` starts with `if ($this->config->getMode() !== 'full') { return; }`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Observer that works before its check
- **WHEN** the observer's `execute()` calls a service before its element check
- **THEN** X-EVT-03 reports a warning

#### Scenario: Element check with an else branch
- **WHEN** the observer's element check has an `else` branch
- **THEN** X-EVT-03 reports a warning

#### Scenario: Work returned after the check
- **WHEN** the observer's `execute()` wraps its work in an element check and then has `return $this->heavy->run();`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Instanceof a class every block extends
- **WHEN** the observer's `execute()` starts with `if (!$block instanceof AbstractBlock) { return; }`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Observer declared for an area
- **WHEN** `etc/frontend/events.xml` declares an observer whose `execute()` wraps its work in an element check
- **THEN** X-EVT-03 reports an info finding

#### Scenario: Observer that is not shared
- **WHEN** the observer whose `execute()` wraps its work in an element check is declared with `shared="false"`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Instanceof of another object of the event
- **WHEN** the observer's `execute()` starts with `$t = $observer->getEvent()->getTransport(); if (!$t instanceof Transport) { return; }`
- **THEN** X-EVT-03 reports a warning

#### Scenario: Observer class that is not parsed
- **WHEN** the observer class file has a syntax error
- **THEN** X-EVT-03 reports a warning

#### Scenario: Observer class in another module
- **WHEN** the observer class is not in the module that declares the observer
- **THEN** X-EVT-03 reports a warning
