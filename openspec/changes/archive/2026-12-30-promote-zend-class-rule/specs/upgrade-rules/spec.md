## MODIFIED Requirements

### Requirement: U-LIB-01 and U-LIB-02 classes of libraries that Magento dropped
U-LIB-01 SHALL report code that needs a Zend Framework 1 class that no `magento/zend-*` package has, from 2.4.6, and U-LIB-02 code that needs a class of laminas-crypt, laminas-db, laminas-file, laminas-mail, laminas-math, laminas-mime or laminas-oauth, from 2.4.8: `new`, a static call or property, a class constant other than `::class`, `extends` and `implements`. They SHALL NOT report a class that calls `class_exists`, `interface_exists`, `method_exists`, `version_compare` or a method with "version" in its name, nor a package that the project's `composer.json` requires, or an installed package that is neither Magento's or Laminas's own nor required by them, directly or through others, unless `composer.json` requires that one itself. Both SHALL be at `error`, U-LIB-01 in the default set and U-LIB-02 experimental.

#### Scenario: Template
- **WHEN** a template prints `\Zend_Json::encode($config)`
- **THEN** U-LIB-01 reports it with `--target-version=2.4.6`

#### Scenario: Module for several versions
- **WHEN** one method of a class returns early when `class_exists()` finds the Symfony class, and another builds a `Laminas\Mime\Part`
- **THEN** U-LIB-02 reports nothing

#### Scenario: Package kept by the project
- **WHEN** the project's `composer.json` requires `laminas/laminas-mime`
- **THEN** U-LIB-02 reports nothing for `Laminas\Mime` classes

#### Scenario: Package that only Magento's dependencies require
- **WHEN** `magento/product-community-edition` requires a session library, and that library requires `magento/zendframework1`
- **THEN** U-LIB-01 still reports `\Zend_Json::encode($config)`, unless the project's `composer.json` requires the session library itself
