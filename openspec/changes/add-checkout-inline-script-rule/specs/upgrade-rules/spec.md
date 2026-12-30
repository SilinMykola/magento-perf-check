## ADDED Requirements

### Requirement: U-CSP-01 inline script on the checkout page
U-CSP-01 SHALL report, from 2.4.7, a `<script>` element without `src` and with a JavaScript type in a storefront template that frontend layouts place on the checkout page: a template of `checkout_index_index` or of a handle it includes, and a template that `default` or a handle it includes puts into a container of Magento's `empty` and `checkout` page layouts or of Magento_Theme's `default.xml` that the checkout page keeps. The file of the module and every frontend theme's copy of it SHALL count. It SHALL NOT report a script with a `nonce` attribute or with attributes that PHP prints, a script with only PHP between its closing tag and a `registerInlineScript()` call, a script without PHP in its body whose sha256 hash a `csp_whitelist.xml` allows for `script-src`, a template whose block the checkout handles remove or hide, or anything in a project where a module's `config.xml` sets `csp/mode/storefront_checkout_index_index/report_only` to `1`. It SHALL be at `error` and experimental.

#### Scenario: Script of a payment module
- **WHEN** `checkout_index_index.xml` places `Acme_Pay::widget.phtml`, which has `<script>window.acmePay = {};</script>`
- **THEN** U-CSP-01 reports the script with `--target-version=2.4.7`

#### Scenario: Tracker from default.xml
- **WHEN** `default.xml` places a template with an inline script in `before.body.end`, and a theme has its own copy of the template
- **THEN** U-CSP-01 reports the script in both files

#### Scenario: Footer
- **WHEN** `default.xml` places a template with an inline script in `footer`
- **THEN** U-CSP-01 reports nothing, as the checkout page has no footer

#### Scenario: Data for a component
- **WHEN** the template has `<script type="text/x-magento-init">`
- **THEN** U-CSP-01 reports nothing

#### Scenario: Hyvä registration
- **WHEN** `<?php $hyvaCsp->registerInlineScript() ?>` follows the closing tag of the script
- **THEN** U-CSP-01 reports nothing

#### Scenario: Report-only checkout
- **WHEN** a module's `config.xml` sets `csp/mode/storefront_checkout_index_index/report_only` to `1`
- **THEN** U-CSP-01 reports nothing in the project
