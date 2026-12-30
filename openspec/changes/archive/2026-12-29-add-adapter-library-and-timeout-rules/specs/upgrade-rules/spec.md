## ADDED Requirements

### Requirement: U-LOG-02 Monolog record as an array
U-LOG-02 SHALL report a class with `Monolog\Handler\HandlerInterface`, `Monolog\Handler\AbstractProcessingHandler`, `Monolog\Formatter\FormatterInterface` or `Monolog\Processor\ProcessorInterface` as an ancestor that declares `handle`, `isHandling`, `write`, `format` or `__invoke` with `array` as the type of the first parameter. It SHALL NOT report a named class in an `if` branch or a Composer plugin. It SHALL have the version 2.4.8 and be in the default set, at `error`.

#### Scenario: Handler of a module
- **WHEN** a class that extends `Magento\Framework\Logger\Handler\Base` declares `write(array $record): void`
- **THEN** U-LOG-02 reports it with `--target-version=2.4.8`, and does not run on 2.4.7 without it

#### Scenario: Parameter without a type
- **WHEN** the class declares `write($record): void`
- **THEN** U-LOG-02 reports nothing

### Requirement: U-LIB-01 and U-LIB-02 classes of libraries that Magento dropped
U-LIB-01 SHALL report code that needs a Zend Framework 1 class that no `magento/zend-*` package has, from 2.4.6, and U-LIB-02 code that needs a class of laminas-crypt, laminas-db, laminas-file, laminas-mail, laminas-math, laminas-mime or laminas-oauth, from 2.4.8: `new`, a static call or property, a class constant other than `::class`, `extends` and `implements`. They SHALL NOT report a class that calls `class_exists`, `interface_exists`, `method_exists`, `version_compare` or a method with "version" in its name, nor a package that the project's `composer.json` or an installed package other than Magento's and Laminas's own requires. They SHALL be experimental, at `error`.

#### Scenario: Template
- **WHEN** a template prints `\Zend_Json::encode($config)`
- **THEN** U-LIB-01 reports it with `--target-version=2.4.6`

#### Scenario: Module for several versions
- **WHEN** one method of a class returns early when `class_exists()` finds the Symfony class, and another builds a `Laminas\Mime\Part`
- **THEN** U-LIB-02 reports nothing

#### Scenario: Package kept by the project
- **WHEN** the project's `composer.json` requires `laminas/laminas-mime`
- **THEN** U-LIB-02 reports nothing for `Laminas\Mime` classes

## MODIFIED Requirements

### Requirement: U-JS-01 jqXHR methods that jquery-migrate added
U-JS-01 SHALL report a call of `success`, `error` or `complete` in a call chain that starts with `$.ajax`, `$.get`, `$.post`, `$.getJSON` or `$.getScript`, also written with `jQuery`, or with `get`, `post`, `put` or `delete` on an object named `storage` that is not itself a property, and goes on only through `done`, `fail`, `always` or `progress`, which return the same jqXHR. It SHALL read storefront and admin scripts. Its version SHALL be 2.4.6, and it SHALL be in the default set, at `error`, after calibration rounds 18, 22 and 23.

#### Scenario: Old copy of a core script
- **WHEN** a theme's `Magento_Review/web/js/process-reviews.js` has `$.ajax({...}).done(...).complete(...)`
- **THEN** U-JS-01 reports the `complete` call

#### Scenario: mage/storage
- **WHEN** a script has `storage.post(url, payload).success(...)`
- **THEN** U-JS-01 reports it

#### Scenario: Admin script
- **WHEN** a module's `view/adminhtml/web/js/form.js` has `$.post(url, data).success(...)`
- **THEN** U-JS-01 reports it

#### Scenario: Call inside the arguments of another
- **WHEN** a script has `$.ajax({success: function () { $.get(url).complete(fn); }})`
- **THEN** U-JS-01 reports the `complete` call

#### Scenario: Not a jqXHR
- **WHEN** a script has `this.city().clear().error(false)`, `this.storage.get(key).success(...)`, `$('.form').on(...).error(...)`, `window.jQuery.ajax(url).success(...)`, `$j.ajax(url).success(...)`, `$.ajax(url)?.success(...)`, or the same code in a comment or a string
- **THEN** U-JS-01 reports nothing

#### Scenario: jQuery 3 methods
- **WHEN** a chain on `$.get(url)` uses only `done`, `fail`, `always` or `then`, or calls `success` after `then`
- **THEN** U-JS-01 reports nothing

### Requirement: U-LOG-01 version and status
U-LOG-01 SHALL have the version 2.4.4, and SHALL be in the default set, at `error`, after calibration rounds 19 and 23.

#### Scenario: Version gate
- **WHEN** the project runs Magento 2.4.3-p3 without `--target-version`, with U-LOG-01 enabled
- **THEN** U-LOG-01 does not run, and with `--target-version=2.4.4` it runs

#### Scenario: Off by default
- **WHEN** the configuration does not enable U-LOG-01
- **THEN** U-LOG-01 does not run, whatever the version
