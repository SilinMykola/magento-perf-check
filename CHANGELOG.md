# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

A rule added to or removed from the default set, or a changed default severity, is always listed: it can change the result of your CI.

## [Unreleased]

### Changed

- X-EVT-03 reports an observer on a per-block render event as `info` instead of `warning` when its class is in the module that declares it and its `execute()` checks first which element or block it got: an `if` that compares `getElementName()` or `getNameInLayout()` with a string, passes it to `in_array()` with a literal list, or checks the block with `instanceof` of a class that not every block is, and either wraps all the work or returns at once for the other elements. Every other element then costs one call and one comparison. Only statements that read the event, a getter of the observer or the block's name into variables may come before that check; an observer that reads configuration, calls a service or loads data first, one that returns the result of work, one with an `else` branch, one declared with `shared="false"` and one whose class is in another module stay `warning`. The message is unchanged, so baselines keep matching. On the calibration corpus and eight private stores this lowers 4 of 14 findings to `info`, 2 in the extended corpus (Dotdigital, Tweakwise) and 2 in one private store; no finding is added or removed. **This can change a CI result.** `nikic/php-parser` (`^4.18 || ^5.0`) is now a dependency: this check reads PHP outside PHPStan.

### Fixed

- X-DB-01 compares table names in any case, as MySQL on macOS and Windows does: a table that one module declares as `acme_log` without a primary key and another as `Acme_Log` with one is no longer reported. On the calibration corpus and eight private stores nothing changes.
- T-05 and the experimental T-06 no longer check templates under a `templates/email` folder of a module or a theme, such as `Magento_Sales::email/items.phtml` and its theme overrides: they render part of an email, where no script runs and layout shift does not apply. On the calibration corpus and eight private stores this removes 9 T-06 findings, 3 in the corpus and 6 in four private stores, among them a T-06 image in a theme's shipment email graded false; no T-05 finding changes. **This can change a CI result.**
- P-LOOP-12 (experimental) no longer counts a query in the fallback of `?:` or `??`, such as `return $attribute ?: $this->attributeFactory->create()->load($id);`, which runs only when the value before it is empty. A query on the left of `?:` or `??`, or in a branch of a full ternary, is still reported, and so is a fallback after a private property that the class declares and never fills, such as `$this->names[$id] ?? $this->repository->getById($id)`, which runs on every call. Such a property is read through `$this`, `self::`, `static::` or the class's own name, never as a static property of another class; `++` and `--` on it fill it, and a class that uses a trait counts as filling all its properties, since a method of the trait may. On the calibration corpus and eight private stores this removes 5 findings: 1 in the Magento core and 4 in one private Magento 2.1 store.
- X-LAY-01 (experimental) takes a page for a customer account page also when it declares the account navigation block, `customer_account_navigation`, itself or in a handle it includes that only pages include, as modules do that copy the account layout instead of including `customer_account`. A handle that declares the navigation and that a shop-wide handle includes, such as a header dropdown in `default.xml`, is no account page, and neither is a public page that includes it through another handle, so their `cacheable="false"` blocks are still reported. The `hyva_` copy of a page counts as that page, and a handle that is a page only by its name, the `hyva_` copy of a page, a handle that extends a page's name or one of a route whose controllers were not found, is not taken for an account page by the navigation when a shop-wide handle includes it. A page that includes an account page's handle through other handles is an account page too, as Magento merges includes recursively. Such pages are not meant for Full Page Cache, so their `cacheable="false"` blocks are no longer reported, and P-FPC-02 (experimental) no longer reports a block or view model that only such pages place. A shop-wide handle of X-LAY-03 (`default`, `catalog_*`, `cms_*`) still becomes an account page only by including `customer_account` itself, so X-LAY-03 keeps its findings, also when `default.xml` includes a header dropdown that declares the navigation. On the calibration corpus and eight private stores this removes 3 X-LAY-01 findings, all in one private Magento 2.2 store; no P-FPC-02 finding changes. Payment redirect and return pages, graded false too, are still reported: their layout looks like a public page's.
- P-COL-02 (experimental) no longer reports `getFirstItem()` on a collection filtered with equalities on every column of a primary or unique key of its main table, composite keys included: at most one row loads. The key comes from `db_schema.xml`, which the project index now reads for all `primary` and `unique` constraints, or from `addIndex()` with `INDEX_TYPE_UNIQUE` in the setup scripts of the resource model's module, as on Magento before 2.3. The main table is read from `_init()` of the collection and its resource model. A filter on part of a key, a filter value that may be a list (Magento turns a plain list into `IN (...)`; a value of unknown type counts as one value), a key filter in a branch that may not run before `getFirstItem()` (an arrow function body included), a collection reassigned after the filter, and a collection that joins another table (`join*()`, or `from()` or `union()` on its `getSelect()`) are still reported. A filter on `entity_id`, `sku`, `increment_id` or `username`, or `addIdFilter()`/`setIdFilter()`, no longer silences the rule when its value may be a list, such as `addIdFilter($ids)` with an `array $ids`, when its value variable is assigned again before `getFirstItem()` (also by reference, with an operator such as `+=`, by list destructuring or as a `foreach` key or value), when it is set in a branch that may not run or when it was set on another new collection from `create()`; a limit, load (also a `foreach` or `count()`), `getSize() === 1` check or use of the rows of such a new collection no longer silences the rule for another `create()` either, nor, for P-COL-01, `count()` of another `create()`; writing an element keyed by a filter value, as in `$this->hits[$sku] ??= 0`, keeps the filter, while writing the array or object the value is read from, as in `$m['id'] = 5` or `$o->ids = 5`, drops it; as for a key, a value of unknown type or inside `['eq' => ...]` counts as one value. A setup-script key does not count on a table that a `db_schema.xml` declares with a primary key, and still counts on one that a `db_schema.xml` only adds columns to; a constraint or table disabled with `disabled="true"` or `disabled="1"` has no key; a collection whose `_construct()` neither calls `_init()` nor calls or returns `parent::_construct()` has no known main table; and `dropIndex()` also removes the primary key that the same setup script built. On the calibration corpus and eight private stores this removes 14 findings, 2 in the corpus and 12 in three private stores, and adds 2 in the corpus: a second `getFirstItem()` on another new collection from the same factory, which was taken for one already loaded.
- P-COL-01 now reports `count()` on a new collection from a factory's `create()` also when the same function iterated, counted or loaded another collection from `create()` of that factory: before, that other collection's rows were taken for this one's. On the calibration corpus and eight private stores nothing changes. **This can change a CI result.**

## [0.12.0] - 2026-11-23

### Changed

- U-CLI-01 joins the default set at `error` after [calibration round 21](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-21.md): with the findings of rounds 7 and 20 and of five private stores, 36 graded findings, all correct and all mattering. **This can change a CI result:** on a project on Magento 2.4.9 or later, or with `--target-version=2.4.9` or later, a console command whose `execute()` has no `int` return type is now reported without configuration.

### Fixed

- On a project installed with Composer 1, whose `vendor/composer/installed.json` is a plain list without `install-path`, the project index now reads every Composer package from `vendor/<name>`; before, it read none, so rules missed what core declares: a Proxy in core's `di.xml`, an mview view, a layout that makes a page uncacheable. On three private Magento 2.1 and 2.2 stores this removes 4 findings, all graded false (P-DI-01, X-IDX-01 and two P-FPC-02); none is added. On the calibration corpus, installed with Composer 2, nothing changes. **This can change a CI result.**
- J-DEP-01 no longer reports `jquery/ui` on a project whose `vendor/magento/magento2-base` is older than 2.3.3: there core maps it to the single jQuery UI file and has no `jquery-ui-modules` to depend on instead, which the rule page already listed as a false positive. With `--target-version` the installed version still decides; when it cannot be read, the rule runs. On three private Magento 2.1.7 and 2.2.3 stores this removes all 20 J-DEP-01 findings (17 distinct, all graded false). **This can change a CI result.**
- Magento 1 code left over in a Magento 2 project is no longer analyzed: the code pools `app/code/core`, `app/code/community` and `app/code/local`, and a folder `app/design/<area>/<package>/<theme>` with neither `theme.xml` nor `registration.php`. A `magento1-code` notice names each such folder in the analyzed paths. On one private Magento 2.1.7 store this removes 15 findings in `app/code/community` and `app/design/frontend/base/default`. **This can change a CI result.**
- When a PHPStan worker dies, as on an obfuscated file that exhausts the memory limit, the tool no longer loses the PHP findings of the whole project. It runs PHPStan once more in a single process with `--debug` to find the file it dies on, checks that the file alone also kills an analysis, leaves it out with a `phpstan-crash` notice and analyzes the rest again. The file is remembered while its content and the memory limit stay the same, so later runs leave it out from the start. On a private Magento 2.2.3 store one obfuscated 275 KB helper of a licensed module made the report incomplete, with no PHP finding at all; now it has all 895 findings with all rules on, 856 of them from PHPStan, and the search took 23 s once.

- When the project's phpcs fails, the notice now shows its error instead of the deprecation messages that an older `vendor/` prints first on a newer PHP: on one private store the first five lines were deprecations of other packages, and the real cause, a phpcs too old for PHP 8, was cut off.

- X-LAY-01 (experimental) leaves out four personal pages of known modules that [round 22](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-22.md) graded false: `bonlineco_checkout`, which Bonlineco Checkout's observer adds to the checkout page only, and Zwernemann Withdrawal's `withdrawal_guest_view`, `withdrawal_index_success` and `withdrawal_index_view`, which show one order of the visitor. On the calibration corpus this removes those 4 findings; none is added.

- T-06 (experimental) also reads the CSS and LESS files under `web/css` of the template's module, or of its theme, and leaves out an image whose box a rule there fixes, when the elements the rule names around the image are around it in the template. LESS nesting and Magento's `& when (@media-common = true)` guard are followed; a Hyvä template, whose theme does not compile a module's LESS, gets only the CSS files. On the calibration corpus this removes 5 findings in the extended part and 2 in the GitHub modules, 5 in the second GitHub part; of them, 5 were graded false in rounds 20 and 22, 3 TP-low in [round 9](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-9.md), which a re-check found sized by the module's LESS (two social icons at 25 by 25 px and a related post image at 200 px high), and 4 were never graded: two more of those icons and two blog images that the module's CSS sizes. None is added. Changing a module's or theme's stylesheet now also makes cached results out of date.

- X-GQL-02 (experimental) no longer reports `$cartRepository->get($cartItem->getQuoteId())` in a resolver, as core's `BundlePriceDetails` calls it for each cart item: the items share the cart, which `QuoteRepository` keeps. On the calibration corpus this removes that 1 finding in Magento 2.4.9 core, graded false in [round 22](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-22.md).

- The rules no longer read arguments from a first-class callable such as `strlen(...)` or `$this->method(...)`. With PHP assertions on, as in a test run, a controller that holds one stopped the analysis of its file.

- P-FPC-05 no longer reports a `Cache-Control` value built as `sprintf('public, max-age=%d', $ttl)` or `'max-age=' . $ttl`: a computed value now counts by its literal parts, and is reported when they say `no-cache`, `no-store` or `private`, or when a part other than a literal may be something else than a number. `setHeader()` on a block, which only sets the block's `header` data, is no longer reported either. Found by the [fourth held-out check](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/held-out-4.md), which graded all five P-FPC-05 findings on 100 GitHub modules as false.
- P-LOOP-01 no longer reports `get()` or `getById()` on the product, category, product attribute, customer, order, cart or EAV attribute repository when no enclosing loop changes any argument, as in `$this->productAttributeRepository->get($id)` inside a loop over stores: these repositories keep what they loaded, so only the first iteration queries. A loop that may change the argument in other ways, or that saves or deletes, is still reported. It still reports the call when an argument is passed by name, as `forceReload: true` loads again, or when it depends on the parameter of a callback that `array_map()` and the like call for each item, which changes like a loop variable. A call in such a callback whose arguments never change is left out like one in a loop.
- P-DI-06 accepts a lazy getter that keeps the object manager in a local variable first: `$objectManager = ObjectManager::getInstance(); $this->repository = $objectManager->get(...)`, when the method, closures included, uses that variable nowhere else.

  On the calibration corpus these three changes remove 1 finding in Magento 2.4.9 core (P-DI-06), 1 in the extended part (P-DI-06) and 6 in the new `github2` part, all graded false; none is added.

- P-FPC-02 (experimental) no longer reports a call on a backend session (`Magento\Backend\Model\Session`, `Session\Quote`, `Auth\Session` or a subtype), such as an admin payment form outside `Block\Adminhtml` makes: Magento core sets their customer and quote only while an order is created in the admin. On the calibration corpus this removes 9 findings in the Packagist modules, all graded false before.
- X-LAY-01 (experimental) and P-FPC-02 (experimental) tell pages from handles that layouts include. A page is the handle of a storefront controller action, read from the `Controller` classes of the route's modules; before, every handle that starts with a route id counted as one. So X-LAY-01 now reports a `cacheable="false"` block in a handle such as `checkout_cart_sidebar_item_renderers` that `default.xml` includes, although its name matches the allowlist, and P-FPC-02 no longer reports a block placed only in a handle such as `customer_account` that only account pages include. The X-LAY-01 allowlist gets the review, success and return pages of PayPal Payment Services and PayPal Braintree (`paymentservicespaypal_smartbuttons_`, `braintree_paypal_review`, `braintree_googlepay_review`, `braintree_lpm_fallback`), which include core's checkout renderers. A prefix in `layout.allowlistHandles` likewise names pages now: a handle that layouts include is reported when a page outside the allowlist includes it. On the calibration corpus no finding changes, and on the five private stores of [round 15](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-15.md) X-LAY-01 keeps the 5 findings of [round 16](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-16.md).
- P-FPC-02 (experimental) no longer reports a block or view model that the project's frontend layouts place only on pages that are never cached: pages whose layout holds a `cacheable="false"` block, as Magento's cart, checkout, customer account, order and wishlist pages do, account pages that include `customer_account`, and handles only those include. A `cacheable="false"` block with an `ifconfig` or a removed parent, one a layout removes, and one on the shop-wide `default`, `catalog_*` or `cms_*` handles that X-LAY-03 reports does not count. A class that no layout names, one also placed on a page that may be cached, and one whose subclass is placed there are still reported. On the calibration corpus this removes 16 findings in Magento 2.4.9 core, 6 in the Packagist modules, 7 in the extended part and 11 of the 12 in the GitHub modules; the 28 of them that earlier rounds had graded were all false.
- T-06 (experimental) no longer reports an image whose box its `style` attribute or a `<style>` rule of the same template fixes, such as `.faq img.group-image { width: 6.25rem; height: 6.25rem; }`: a height in a length unit with a width or an `aspect-ratio`, or a width with an `aspect-ratio`. A `width` or `height` attribute counts with the CSS. Rules in at-rules such as `@media`, in a `<style>` for another medium and with pseudo-classes do not count, and a later rule that resets the size wins. On the calibration corpus this removes 1 finding, in the GitHub modules.
- T-06 (experimental): a `<template>` element, which Hyvä templates use for `x-if`, no longer hides the elements around the images of the whole template, so stylesheet rules that name them, such as `.card img.avatar`, count there too; a `<style>` rule of the template with a pseudo-class, an id or an attribute before the image, as in `a:hover img`, no longer counts; and the stylesheets of a module or theme are parsed once per directory instead of once per template.

  On the calibration corpus and five private stores, with all rules on, these T-06 and P-LOOP-01 changes add or remove no finding.

## [0.11.0] - 2026-11-14

### Added

- `--verbose` (`-v`) lists every file and the message of each finding in the table report.
- `--color=auto|always|never`: in a terminal the table report colors the severities and makes rule IDs links to their pages (OSC 8). `auto` is the default and stays off when stdout is not a terminal, `NO_COLOR` is not empty or `TERM` is `dumb`; a report written with `--output` has no colors.

### Changed

- The table report, the default, is made for reading: one block per rule and severity, errors first, with the rule's title, the number of findings, the documentation link and one line per file such as `Model/Two.php:37, 40`. Without `--verbose` the messages of single findings are left out, and an info rule lists 5 files. The text of the summary line is unchanged, but a hint line now follows it and the table is no longer meant for parsing: scripts should read `--format=json`, which does not change, nor do SARIF, Checkstyle and GitHub output.

## [0.10.0] - 2026-11-14

### Changed

- P-DI-06 takes the constructor fallback, `$param ?: ObjectManager::getInstance()->get(...)` and `??`, as allowed in the constructor only; closures declared there do not count. Outside the constructor the lazy getter may be written in one expression that keeps the object in the property it tests, `$this->x = $this->x ?? ...`, `?:` or `$this->x ??= ...`, and may keep it in a static property of `self` or `static`; anything else is reported, such as `return $this->_resource ?: ObjectManager::getInstance()->get(...)`. The fallback written as `$param ??= ...` in a constructor is no longer reported, by P-DI-06 or by the experimental P-DI-02. Measured on Magento 2.4.9 core and on the packagist, extended and github parts of the calibration corpus: 7 findings more in core and 1 in the Packagist modules, each a call outside a constructor (6 do not keep the object, one sits in `_construct()`, which Magento calls without arguments), and 2 `??=` fallbacks less in core. **This can change a CI result:** P-DI-06 is a `warning` of the default set.

### Fixed

- The command no longer stops with "Invalid configuration: Unexpected item 'parameters › extdn'" in a project with `bitexpert/phpstan-magento` 0.30.0 or older. Those versions do not declare all the parameters the command sets to switch their own rules off, so PHPStan rejected the configuration. The command now includes `bitexpert/phpstan-magento` only when it declares all of them, and otherwise runs without it and gives a `generated-code` notice: update it to 0.32.0 or later with PHPStan 1.12, or 0.40.0 or later with PHPStan 2.
- P-DI-02 (experimental) no longer reports the constructor fallback written as a full ternary, `$config !== null ? $config : ObjectManager::getInstance()->get(...)`, which P-DI-06 already allows. The fallback it allows is now exactly one `get()` or `create()` call on the object manager with plain arguments; a further call on the result, such as `->get(Map::class)->getData()`, or a call in an argument counts as work. On the calibration corpus this removes 6 findings in Magento 2.4.9 core and 1 in the GitHub modules, and adds 1 in core.
- X-LAY-01 (experimental) leaves out `hyvareactcheckout_reactcheckout_` handles, the checkout page of Hyvä React Checkout, with the other personal pages of known modules.
- Both came from [round 20](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-20.md), which graded the experimental rules on the 50 GitHub modules; no rule changed status.
- The loop rules (P-LOOP-01, P-LOOP-03, P-LOOP-11 and the others) follow a `try` inside a loop. A call in a `catch` after which the loop is left, such as a delete before `throw $e`, runs at most once and is no longer reported. A call in the `try` itself is left out only when every `catch` leaves the loop too: a repository throws `NoSuchEntityException` after its query, so an empty `catch` still lets each missing id cost one. A call in a `finally` is left out only when what follows the `try` leaves the loop and neither the `try` nor a `catch` holds `continue`, `break` or `goto`.
- P-DI-06 no longer reports the constructor fallback written as a full ternary in the constructor, `$config !== null ? $config : ObjectManager::getInstance()->get(...)` and the reversed and `isset()` or `!empty()` forms, nor a lazy getter that assigns the object to a local variable before it stores it in the tested property.
- Both came from the [third held-out check](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/held-out-3.md), on 50 modules from GitHub, a new part of the calibration corpus: 62 graded findings of the default set, 58 correct. On the whole corpus the fixes remove 6 P-DI-06 and 1 P-LOOP-11 findings in Magento 2.4.9 core and 3 in the new modules, and add none.

## [0.9.1] - 2026-11-13

### Changed

- U-LOG-01 leaves the default set and is experimental, still at `error`. A re-check of [round 19](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-19.md) after 0.9.0 found five findings graded as storefront breaks that run on an admin action, or in `catch` blocks that a remote failure does not reach; the sample now gives an impact share of 40 %, below the 50 % a rule needs to enter the default set. Precision stays 100 %. **This can change a CI result:** U-LOG-01 findings no longer appear unless you enable the rule with `enabled: true` in `magento-perf-check.neon`.

## [0.9.0] - 2026-11-13

### Added

- U-LOG-01 in the default set, at `error`: `addError()`, `addInfo()` and the other `add*` methods, or `warn()`, `err()`, `crit()` and `emerg()`, on a Monolog logger, an upgrade rule for Magento 2.4.4, which moved to Monolog 2; from 2.4.4 such a call throws "Call to undefined method". It runs when the installed version or `--target-version` is 2.4.4 or newer. [Round 19](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-19.md): 38 findings on private stores, all correct. **This can change a CI result:** on such a project each call gives an `error` finding. With PHPStan directly it is only in `extension-experimental.neon`, as for U-CLI-02.
- U-JS-01, experimental, off by default, at `error`: `success()`, `error()` or `complete()` on the jqXHR of `$.ajax`, `$.get`, `$.post`, `$.getJSON`, `$.getScript` or mage/storage, an upgrade rule for Magento 2.4.6, which removed jquery-migrate; from 2.4.6 such a call throws. It reads storefront and admin scripts; the script scanner now gives the code of a script without its comments and strings, and each script rule names the areas it reads ([ADR 12](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0012-script-code-and-admin-scripts.md)). [Round 18](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-18.md): 5 findings on the corpus and private stores, all correct.

## [0.8.0] - 2026-11-13

### Added

- `resources/calibration-summary.php` turns a JSON report into the file to send for calibration: counts per rule, notices per source and a verdict table of up to 30 findings per rule, without paths, module names or messages; a second file with the paths stays with the contributor. The [calibration guide](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration-reports.md) now uses it, and asks for code only for `FP` and `unclear` findings, privately. Several reports, one per project, give one combined file that does not say which project a finding came from.
- U-CLI-02 in the default set, at `error`: a console command whose `execute()` can return something other than an int, an upgrade rule for Magento 2.4.4-p12, 2.4.5-p11 and 2.4.6, where Symfony Console 5.4 throws a `TypeError` whenever the command takes such a path. It runs when the installed version or `--target-version` has that change. [Round 17](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-17.md): 21 findings on the corpus and five private stores, all correct. **This can change a CI result:** on such a project an affected command gives an `error` finding. With PHPStan directly it is only in `extension-experimental.neon`, as the version gate is part of the command ([upgrade rules](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/configuration.md#upgrade-rules)). Upgrade rules that the default set enables are skipped without an `upgrade-version` notice when they do not run; one enabled in the configuration is still named.

## [0.7.1] - 2026-11-13

### Added

- [Help calibrate the rules](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration-reports.md): how to run the tool on your project with every rule on, grade its findings and send a calibration report, privately or as a public issue; calibration rounds publish only counts and neutral descriptions from it. `resources/all-rules.neon` enables every experimental rule for such a run, and a GitHub issue template collects the report.

## [0.7.0] - 2026-11-13

### Changed

- X-LAY-01 (experimental) follows how the project's layout handles include each other with `<update handle="..."/>`, reading the storefront layouts and routes of every enabled module and theme, Composer packages included. It no longer reports a handle that only personal pages include, such as one that only the customer's order pages use; a route's own handle and the shop-wide handles of X-LAY-03 are still reported. X-LAY-03 (default set) and X-LAY-01 no longer report a handle that another of its layout files makes a customer account page. On the calibration corpus and the Magento 2.4.9 core nothing changes; on five private stores X-LAY-01 goes from 10 findings to 5. Building the index of handles adds about 0.3 s to a default run on the Magento 2.4.9 core. **This can change a CI result:** an X-LAY-03 `error` in a theme file of a customer account page is no longer reported. An `<update handle="customer_account"/>` now counts only as a direct child of the layout's root, where core merges it from, so a block in a layout that has it only inside `<body>` is now reported.
- J-DEP-01 (storefront JavaScript that depends on `jquery/ui`, the whole jQuery UI library) joins the default set at `warning`, so storefront scripts are now read by default; switch J-DEP-01 off to skip them. [Round 15](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-15.md) graded it on five private stores, three of which have such scripts, with the corpus findings of round 12: 35 graded findings, 97 % correct, 71 % of those with a real cost now. **This can change a CI result:** a project with such scripts gets `warning` findings, which fail a run with `--fail-on=warning`. Reading the scripts added about 0.5 s to a run on the Magento 2.4.9 core with a warm PHPStan cache.

## [0.6.0] - 2026-11-12

### Added

- C-02, experimental, off by default, at `warning`: Merge JavaScript Files (`dev/js/merge_files`) switched on in the `system` section of `app/etc/config.php`, for the default scope, a website or a store view; Adobe does not recommend it. It is the first rule on store settings: the file is read from its tokens, never run, whatever `--paths` says, and only while the rule is enabled ([ADR 11](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0011-settings-read-from-config-php.md)). The calibration corpus has no such settings; [round 14](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-14.md) measured it on five private stores: 2 findings, both correct, too few for a decision.
- J-DEP-02, experimental, off by default, at `info`: a module in the top-level `deps` of a storefront `requirejs-config.js`, which RequireJS loads on every page; `deps` under `shim` is left out. The script scanner now gives each string its property path ([ADR 10](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0010-property-paths-in-the-script-scanner.md)). On the calibration corpus it gives 8 findings, all correct, 1 of them for a module that most pages do not use ([round 13](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-13.md)).
- J-DEP-01, experimental, off by default, at `warning`: storefront JavaScript that depends on `jquery/ui`, which on the storefront loads every jQuery UI widget, instead of the `jquery-ui-modules/*` widgets it uses. It is the first rule on storefront JavaScript: the XML analyzer now reads `.js` files and the `<script>` elements of storefront templates ([ADR 9](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0009-storefront-javascript-scanned-by-the-xml-analyzer.md)), and a `// perf-ignore J-DEP-01: reason` comment suppresses a finding. The storefront scripts are read only when such a rule is enabled. On the calibration corpus it gives 5 findings, 4 of them correct ([round 12](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-12.md)).
- X-LAY-05 in the default set, at `warning`: a module stylesheet added in `<head>` of `default.xml` or `default_head_blocks.xml` (also their `hyva_` copies), which every storefront page waits for. Theme layouts, `media="print"` and a non-empty `ie_condition` are left out. On the calibration corpus it gives 18 findings, all correct ([round 11](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-11.md)). **This can change a CI result** that uses `--fail-on=warning`.
- X-LAY-04, experimental, off by default, at `info`: a script added to the page head by layout XML (`<script src>`, or a `<link src>` that core renders as a script) without `async` or `defer`, which blocks rendering, as [T-05](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/rules/T-05.md) does in templates. The scripts core never defers and scripts behind `ie_condition` are left out. On the calibration corpus it gives 14 findings, all correct, 1 of them on pages that matter ([round 10](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-10.md)).

### Changed

- `composer.json` now requires `ext-tokenizer`, which reading templates, the project index and `app/etc/config.php` already used. PHP enables it by default.
- S-PERF-01, S-TPL-01 and S-DI-01 (experimental, off by default) now report at `info`, a recommendation, instead of `warning`: in calibration rounds 4 and 6 almost none of their correct findings mattered. S-TPL-02 and S-FN-01 keep `warning`. **This can change a CI result** only for a project that enabled them and runs with `--fail-on=warning`: it no longer fails on their findings. With the default `--fail-on=error` nothing changes. Set `severity: warning` to keep the old behavior.

## [0.5.0] - 2026-11-11

### Added

- Experimental rules, off by default, that run sniffs of the project's magento/magento-coding-standard through its phpcs ([ADR 7](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/adr/0007-run-magento-coding-standard-performance-sniffs.md)), all at `warning`: S-PERF-01 (`array_merge()` in a loop), S-TPL-01 (`$this` or a helper in a template), S-TPL-02 (object manager in a template), S-DI-01 (a Proxy or Interceptor named in a constructor) and S-FN-01 (`sleep()`, `time_nanosleep()` or `session_*()`). phpcs runs only when one of them is enabled; findings share the report, configuration and baseline with the other rules. On the calibration corpus, with coding standard version 40, they give 33, 28, 0, 8 and 2 findings.
- P-API-01, experimental, off by default, at `warning`: a constructor parameter of a class that a REST or SOAP request builds, when since APSB25-88 the request cannot fill it and the requested type has a getter but no setter for the field. A request with that field then fails with `"%fieldName" is not supported`. Input types come from `webapi.xml` and the classes built from `di.xml` preferences, which the project index now reads. In the Magento 2.4.9 core it gives 1 finding, `sort` of the in-store pickup search request, confirmed on a running store; the 25 Packagist modules of the calibration corpus give none.

- P-LOOP-12, experimental, off by default, at `warning`: a method called inside a loop that runs a query on every call, such as a helper that calls `getById()`. The query is one that P-LOOP-01, P-LOOP-09 or P-LOOP-10 would report in the loop itself. The called method may be in another class, a trait or another module. A query whose result the method keeps for later calls, as a lazy getter or a cache per key does, is left out unless the loop calls a new object each time, such as the foreach value. Measured on 2026-11-10, it gives 172 findings on Magento 2.4.9 core, 41 on the 25 modules of the calibration corpus and 52 on its extended part. P-LOOP-01, P-LOOP-09 and P-LOOP-10 report exactly what they did before.
- A second part of the calibration corpus: the next 100 Packagist modules and Hyvä Theme 1.5.3, rebuilt with `bin/calibration/build-corpus extended` and listed in `docs/calibration/corpus.json`. The analysis loads the project's autoloader, so a module whose `registration.php` holds more than the standard register call is left out, and a module's `cli_commands.php` is removed from the copy. [Round 6](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-6.md) grades the experimental rules on it.

- Upgrade rules and `--target-version=<version>`: rules with the `U-` prefix find code that breaks with a change in a Magento release, and run when the installed version (read from `vendor/magento/magento2-base`) or the target version has that change. A rule can name a first version per release line, for changes that also shipped in patch releases. Without a known version, as on Mage-OS, they do not run and an `upgrade-version` notice says so.
- U-CLI-01, experimental, off by default, at `error`, the first upgrade rule (2.4.9): a console command whose `execute()` has no `int` return type. Magento 2.4.9 requires Symfony Console 7.4, so PHP cannot load such a class, and one registered as a command in `di.xml` makes every `bin/magento` call fail. On the calibration corpus it gives 9 findings, all correct: 1 in the 25 modules, 8 in the extended part, none in the core.
- T-05 in the default set, at `warning`: a `<script src>` without `async`, `defer` or `type="module"` in a storefront template, which blocks rendering until the script is downloaded and run. Admin templates, scripts inside `<template>` and tags whose attributes PHP prints are left out. On the calibration corpus it gives 18 findings, all correct ([round 9](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-9.md)). **This can change a CI result** that uses `--fail-on=warning`.
- T-06, experimental, off by default, at `info`: an `<img>` without both `width` and `height` in a storefront template, which shifts the page when the image arrives. On the calibration corpus it gives 103 findings; most correct ones are small icons, so it stays experimental.

### Changed

- X-LAY-03 now reports a `cacheable="false"` block in `hyva_default.xml`, `hyva_catalog_*` and `hyva_cms_*` layouts too: on a Hyvä theme every handle of a page gets a `hyva_` copy, so such a block takes the same pages out of Full Page Cache. Before, these layouts fell to X-LAY-01, which is off by default. X-LAY-01 and X-LAY-03 likewise match the allowlist against `<handle>`, so the `hyva_` copies of every allowlisted page are no longer reported: `hyva_customer_*`, `hyva_sales_*`, `hyva_wishlist_*`, `hyva_vault_*` and the rest of the default list, and of each prefix added in `layout.allowlistHandles`. The calibration corpus has no such layout, so its results do not change. **This can change a CI result.**
- X-LAY-01 (experimental) no longer reports the personal pages of known modules: the endpoints that Dotdigital's servers fetch (`connector_`), Pay.nl, Payone and Buckaroo payment return and checkout pages, the post author's own pages of Mageplaza Blog, Clerk's add-to-cart popup, Mageplaza Share Cart's cart PDF, Mailchimp's restored cart and Magefan Blog's preview. It also leaves out the checkout page of one-step checkout modules (`onestepcheckout_`). On the extended part of the calibration corpus its findings go from 47 to 3. X-LAY-03 shares the allowlist and does not change.

### Fixed

- P-DI-02 (experimental) no longer reports a constructor that calls `return parent::__construct(...)`, which is the parent call its spec allows, written with a return. On the extended part of the calibration corpus this removes 15 of 367 findings.
- With `bitexpert/phpstan-magento` installed next to the tool, its own rules, such as "Use service contracts to persist entities", no longer run in the analysis; only its types are used. On the calibration corpus they gave 198 `phpstan` notices, now none, and the 221 findings do not change.
- In a project with `phpstan/extension-installer`, the `magento-perf-check` command now runs only its own rules. In 0.4.0 and before, the installer also added every other PHPStan extension the project has, and their errors showed as `phpstan` notices: on one module of the calibration corpus with `phpstan/phpstan-strict-rules` and `phpstan/phpstan-deprecation-rules` installed, 634 notices next to 27 findings, now none. On that module the findings do not change. A `bitexpert/phpstan-magento` that only the project's installer lists, with the tool installed elsewhere, is no longer loaded: without `generated/code`, calls on generated proxies and extension attributes are then skipped and a notice says so. **This can change a CI result.**

## [0.4.0] - 2026-11-10

### Added

- Experimental rules, off by default: T-03 at `warning`, on a named JavaScript function declared in a `<script>` that a template renders once per item, inside a template loop or in Hyvä's product list `item.phtml`; T-04 at `warning`, on the result of Hyvä's `$viewModels->require()`, or of a call on it or on a variable holding it, kept in a variable the template never reads. On a Magento 2.4.5 project with a Hyvä child theme they give 2 and 8 findings, all correct; the other projects have none.
- P-LOOP-11, in the default set at `error`: `get()` or `create()` on the object manager inside a loop, through `ObjectManager::getInstance()` or an injected `ObjectManagerInterface`. Factories and proxies are left out. It also finds a `create(Model::class)->load($id)` per id, which P-LOOP-01 cannot see because the created model is untyped. In the calibration corpus it gives 10 findings, in the Magento core 79, mostly `get()` of classes named in configured pools. **This can change a CI result.**

### Changed

- P-DI-06 is raised from `info` to `warning` by the maintainer's decision ([calibration round 3](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/round-3.md)): a direct object manager call hides the dependency from DI configuration, whatever its cost. **This can change a CI result.**
- P-DI-06 also leaves out the lazy getter that keeps the object in its data: `$viewModel = $this->getData('key'); if (!$viewModel) { $viewModel = ObjectManager::getInstance()->get(...); $this->setData('key', $viewModel); }`, or the same without the variable. The object manager is asked once per object. In the calibration corpus this removes 2 findings of a blog module, graded as false positives; the Magento core does not change.
- A module set to `0` in the `modules` list of `app/etc/config.php` is not analyzed: Magento does not run it. One `disabled-module` notice names it when it lies in the analyzed paths, and its configuration no longer counts for others, such as a Proxy in its `di.xml`. A module missing from the list counts as enabled. In the Magento core of the calibration project, where `Magento_TwoFactorAuth` is disabled, this removes 16 of 895 findings; on a Magento 2.3.3 project with four disabled modules, 43 of 169. **This can change a CI result.**

### Fixed

- The `magento-perf-check` command runs in a project with `phpstan/extension-installer` ([#6](https://github.com/SilinMykola/magento-perf-check/issues/6)). Before, it stopped with exit code 2: the installer already includes this package's `extension.neon` and that of `bitexpert/phpstan-magento`, and the command included them again. Now it reads the installer's list, from the project's autoloader first as PHPStan does, and leaves those files to it.
- P-FPC-06 no longer reports a GET action whose `execute()` returns no value and renders no layout: it sends its own response, which keeps the no-cache headers that `FrontController` sets before every action. A layout or render call, a call on a page, layout or view object, or a call of the action's own methods other than `_redirect()` still counts as a possible page. An action that sets public headers itself, with `setPublicHeaders()` or `setHeader('Cache-Control', ...)`, is now reported whatever it returns, JSON and raw results included: the page cache stores it. On four projects this removes 1 finding, graded as a false positive; the calibration corpus and the Magento core do not change. **This can change a CI result.**
- A magic `set*()` or `uns*()` of a `DataObject` subclass, such as a model, keeps the model's type, so a chain like `$model->setStatus(1)->save()` in a loop is reported. Before, PHPStan typed the magic call as `mixed` and the loop rules missed the call after it. In the calibration corpus this adds 1 P-LOOP-03 finding, in the Magento core 3; all are saves in a loop. **This can change a CI result.**
- The project index is rebuilt when a module is added, enabled or disabled. Before, a new module with no `di.xml`, `events.xml` or other indexed file kept an outdated index from the cache.
- Code in a trait gives each finding once, however many classes use the trait; a rule whose message names the class, such as P-DI-03 or P-IDX-01, still reports each class. Before, PHPStan analysed the trait once for each such class and every finding was repeated: in the calibration corpus one line of a blog module's trait gave 8 extra P-DI-06 findings. P-DI-06 now names the trait in its message, so a baseline that holds such a finding lists it again until the baseline is generated anew.

## [0.3.1] - 2026-11-09

### Fixed

- The loop rules leave out a call after which the loop is left also when the loop is inside a `try`, such as a method body wrapped in `try { ... } catch (\Throwable $e) { ... }` ([#4](https://github.com/SilinMykola/magento-perf-check/issues/4)). An exception reaches that `catch` only after leaving the loop. A `try` inside the loop still counts: its `catch` can go on with the next iteration. In the Magento core this removes 1 of 111 P-LOOP-01 findings, at `error`, and 1 of 155 P-LOOP-03 findings; the calibration corpus has none. **This can change a CI result.**

## [0.3.0] - 2026-11-09

### Changed

- P-DI-01, in the default set, no longer reports a session in the constructor of a controller action: every action starts a session anyway, on the frontend through the customer `ContextPlugin` and in the admin through the request validation. On 78 modules this removes 42 of 182 findings; the 6 of them graded in calibration were all low impact. The cookie manager is still reported there. **This can change a CI result.**
- P-DI-06, in the default set at `info`, no longer reports the constructor fallback written as an `if` on a missing parameter (`if (!isset($param))`, `empty()`, `=== null`, `== null`, `!$param`, `is_null()`), nor `$objectManager = ObjectManager::getInstance()` in a constructor when only `?:` and `??` fallbacks use the variable. Calibration graded both as false positives. On 78 modules this removes 7 of 81 findings, in the Magento core 22 of 343.
- P-LOOP-03, in the default set at `info`, no longer reports a `save()` or `delete()` after which the loop is left in the same iteration by `break`, `return` or `throw`: it runs at most once. In the calibration corpus this removes 1 of 57 findings, in the Magento core 5 of 160.
- The other loop rules leave out such a call too: a `load()`, `getById()` or other call after which the loop is left in the same iteration is not loop context. In the Magento core this removes 2 of 113 P-LOOP-01 findings, at `error`, and 6 of 11 P-LOOP-10 findings; the calibration corpus has none. **This can change a CI result.**
- P-DI-06, in the default set at `info`, no longer reports the lazy getter that fills a missing property once: `if ($this->dependency === null) { $this->dependency = ObjectManager::getInstance()->get(...); }`. The object manager is asked once per object, unless the property is reset, so calibration graded these correct but of low impact; they were most of the rule's findings. A getter that returns the object without keeping it is still reported. The missing-value test may now also be `!is_object()` or `!$x instanceof Type`, here and in the constructor fallback, and a comment left alone at the end of the block, such as `// phpcs:enable`, no longer makes either one reported. In the calibration corpus this removes 13 of 52 findings, in the Magento core 247 of 321.

## [0.2.0] - 2026-11-07

### Added

- Experimental rules, off by default: P-DI-04 at `info`, on a console command that every `bin/magento` run creates with its dependencies; P-COL-04 at `warning`, on a collection walked without a page size in a cron job or console command.
- Experimental rules, off by default: P-LOOP-04, P-LOOP-06 at `warning`, on a product URL or an attribute option text inside a loop; P-COL-03, X-PLG-02 at `info`, on `addAttributeToSelect('*')` and on a plugin that runs for every rendered block.
- Experimental rules, off by default: X-GQL-02 at `warning`, on a database query in a resolver of a field on a type returned inside a list; P-FPC-03 at `error`, on a value specific to a visitor or a moment in the HTTP context.
- New rules in the default set, which can change a CI result: X-LAY-03 at `error`, on `cacheable="false"` in the `default`, `catalog_*` and `cms_*` handles; P-LOOP-05, P-LOOP-09, P-LOOP-10, P-IDX-01 and, back from experimental, P-PLG-01 at `warning`; X-DB-02, X-AREA-01 and X-GQL-03 at `info`. **X-LAY-03 can fail a CI run that passed before.**

### Fixed

- P-FPC-05, in the default set, no longer reports `setHeader('Pragma', 'no-cache')`, which can change a CI result: neither the built-in page cache nor the Varnish configuration reads `Pragma` from a response.
- A PHPStan worker crash or memory limit no longer ends in exit code 0: the command exits with 2, marks the JSON report `"incomplete": true`, says why on stderr and writes no baseline. **This can change a CI result.**
- With the `magento-perf-check` command, PHP rules that read XML (P-DI-01, P-FPC-10, P-PLG-01) no longer report stale results from PHPStan's cache after `di.xml` or another indexed file changes. Before this, adding a Proxy changed nothing, and removing one could go unreported.
- Two runs on one project at the same time no longer return each other's results.
- A stub of a core class in a module's `Test` directory no longer replaces the real class for all other code. In the calibration corpus, one module's stubs of `Magento\Customer\Model\Session` and `Customer` hid 24 findings in other modules. **This can change a CI result.**
- `create()` of a factory that is not generated yet is typed from its name, so findings no longer depend on whether `setup:di:compile` has run. On 56 modules without `generated/code`, this adds 54 findings of P-LOOP-01, P-LOOP-02, P-LOOP-03, P-LOOP-07 and P-LOOP-10 and removes none; with generated factories the same findings were there already. **This can change a CI result.**
- Untyped private properties take their type from the constructor. **This can change a CI result.**
- P-LOOP-03, P-LOOP-10, P-FPC-06 and X-SETUP-01 also recognize EAV resource models, such as those of products and customers. **This can change a CI result.**
- A `schema.graphqls` with `//` or `/* */` comments or `extends type`, which Magento reads, is analyzed. Before, it was skipped with a notice, so X-GQL-01 did not see it. **This can change a CI result.**
- The project index finds a Composer module whose `etc/module.xml` is in `src/`.
- A single `.phtml` file in `--paths` is analyzed.
- XML of a module symlinked into the analyzed path is analyzed.
- A test directory given in `--paths` next to its parent directory is analyzed. Before, the parent excluded it.
- `--paths` entries with `./` or a repeated entry no longer report the same finding twice, and `--output` cannot overwrite the `--baseline` file through a relative path.
- A `--generate-baseline` file that cannot be written fails before the analysis.

### Changed

- The experimental P-LOOP-04 and P-LOOP-06 recognize a product typed `ProductInterface`, as a repository returns it. On 56 modules this adds 2 P-LOOP-04 findings.
- P-LOOP-02 does not report a collection that is created and limited in a `while`, `do` or `for` loop: that is paging. A `foreach`, a `for` over `count()` and a limit of one row are still reported.
- P-LOOP-09 also counts a `for` with `count()` or `sizeof()` in its condition as a loop over items. **This can change a CI result.**
- Nothing to analyze is an error, exit code 2, instead of a clean run: a project without `app/code` and `app/design`, or paths with no PHP, template or XML file. **This can change a CI result.**
- `--paths` entries with `..` are rejected. **This can change a CI result.**
- P-LOOP-01 no longer reports `Magento\Directory\Model\Currency::load()` or `get()`/`getById()` on the `Magento\Store\Api` store, website and group repositories: no query runs.
- P-COL-01 no longer reports `count($this)` in a collection's `_afterLoad()`, or a collection on the object itself (`count($this->rows)`, `count($this->getRows())`), which is usually memoized and read elsewhere.
- X-LAY-01 is split: the `default`, `catalog_*` and `cms_*` handles are now X-LAY-03, which is on by default. X-LAY-01 stays experimental and covers other handles, at `warning`. If you opted in to X-LAY-01, change `perf-ignore X-LAY-01` comments, baseline entries and severity settings for those handles to X-LAY-03.
- X-LAY-01 and X-LAY-03 no longer report `hyva_checkout_`, `shipping_tracking_`, `productalert_unsubscribe_` and `sendfriend_` handles, or a layout that includes the `customer_account` handle.
- P-FPC-01 no longer reports `$_isScopePrivate = false`, which is the default and marks nothing private.
- P-FPC-06 no longer reports actions that return only JSON or raw results: they are sent with no-cache headers.
- P-LOOP-02 reports one finding per collection, on its first loading call.
- Loop rules no longer treat the body of a `foreach` over `array_chunk()` as a loop: one query per batch is the fix.
- X-SETUP-01 reports only writes and reindexing on a matching receiver type, and leaves out calls inside an `if`. It reports every such call instead of the first one per method.
- P-COL-02 (experimental) accepts a comparison of `getSize()` or `getTotalCount()` with 1, `setPage()` and `setIdFilter()`, and stays silent when the same function uses the rows anyway.
- P-COL-01 and P-COL-02 count `getColumnValues()` as using the rows.
- P-FPC-05 no longer reports a controller's own method named `setNoCacheHeaders()` or similar; what it sets inside is still reported.
- P-PLG-01 no longer reports an around plugin with a local variable assigned before `$proceed` and read after it.
- P-COL-02 notices about receivers of unknown type appear only when that rule is enabled. It is experimental and off by default, so without this every default run printed a notice about a rule that did not run.
- Analysis notices reach stderr with `--format=sarif`, `checkstyle` and `github`, and with `--output`.
- A missing or empty `generated/code` is an analysis notice, because some findings are missed without it.
- A file PHPStan cannot reflect is skipped with a notice, like a file it cannot parse, because it made PHPStan drop every finding of the run.
- Workers get 30 minutes instead of PHPStan's default 10.
- The temp directory is now `magento-perf-check-<uid>`, readable only by your user (with PHP's posix extension). The old `magento-perf-check` directory in the system temp directory can be deleted.

### Documentation

- Analysis runs the project's autoloader, and with it module code: do not analyze untrusted code outside a sandbox.
- The README lists the default-set rules that look weak on a small sample, and says each finding had one grader.
- Two checks on modules the rules were not tuned on: [15 modules](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/held-out.md) and [22 more](https://github.com/SilinMykola/magento-perf-check/blob/main/docs/calibration/held-out-2.md). Most findings are correct and few matter in practice.

## [0.1.1] - 2026-11-06

### Changed

- Documentation only: the install from Packagist comes first again, and the docs say which Magento versions can install the package. No rule or behavior changed.

## [0.1.0] - 2026-11-06

First release.

### Added

- `magento-perf-check` command: analyzes a Magento 2 or Mage-OS project by path (`--project`) without writing into it, merging XML and PHPStan findings in one report.
- Output formats: `table`, `json`, `sarif` (SARIF 2.1.0), `checkstyle` and `github` (GitHub Actions annotations).
- `--fail-on`, `--paths`, `--include-tests`, `--memory-limit`, `--config`, `--output` (write the report to a file, for example from a Git hook) and `--version` options; exit codes 0 (clean), 1 (findings), 2 (tool error).
- `magento-perf-check.neon` configuration file: paths, test code, per-rule `enabled` and `severity`, X-LAY-01 handle allowlist.
- Baseline: `--generate-baseline` and `--baseline`, matching findings by rule, file and message.
- PHPStan extension (`extension.neon`, `extension-experimental.neon`) for use inside an existing PHPStan setup; PHPStan 1.12 and 2.x are supported.
- Examples for GitHub Actions and GrumPHP.
- Rules in the default set, calibrated on Magento 2.4.9 core and 25 popular modules:
  - `error`: P-DI-03, P-FPC-06, P-FPC-09, P-FPC-10, P-LOOP-01, P-LOOP-02, X-DB-01, X-GQL-01, X-LAY-02, X-SEC-01;
  - `warning`: P-COL-01, P-DI-01, P-FPC-05, P-LOOP-07, X-EVT-01, X-EVT-02, X-EVT-03, X-IDX-01, X-MQ-01, X-SETUP-01;
  - `info`: P-DI-06, P-FPC-01, P-LOOP-03, T-01.
- Experimental rules, off by default: P-COL-02, P-DI-02, P-FPC-02, P-PLG-01, X-LAY-01.

[Unreleased]: https://github.com/SilinMykola/magento-perf-check/compare/v0.12.0...HEAD
[0.12.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.11.0...v0.12.0
[0.11.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.10.0...v0.11.0
[0.10.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.9.1...v0.10.0
[0.9.1]: https://github.com/SilinMykola/magento-perf-check/compare/v0.9.0...v0.9.1
[0.9.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.7.1...v0.8.0
[0.7.1]: https://github.com/SilinMykola/magento-perf-check/compare/v0.7.0...v0.7.1
[0.7.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/SilinMykola/magento-perf-check/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/SilinMykola/magento-perf-check/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/SilinMykola/magento-perf-check/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/SilinMykola/magento-perf-check/releases/tag/v0.1.0
