## ADDED Requirements

### Requirement: U-CSP-01 and U-CSP-02 inline script on the checkout page
From 2.4.7 the rules SHALL report a `<script>` element without `src` and with a JavaScript type in a storefront template on the checkout page: U-CSP-01 in a template of `checkout_index_index` or of a handle it includes, and U-CSP-02 in a template that only `default` or a handle it includes places, in a container that the checkout page keeps. The file of the module and every frontend theme's copy SHALL count. U-CSP-01 SHALL be at `error` and U-CSP-02 at `warning`, both experimental.

#### Scenario: Script of a payment module
- **WHEN** `checkout_index_index.xml` places `Acme_Pay::widget.phtml`, which has `<script>window.acmePay = {};</script>`
- **THEN** U-CSP-01 reports the script with `--target-version=2.4.7`

#### Scenario: Tracker from default.xml
- **WHEN** `default.xml` places a template with an inline script in `before.body.end`, and a theme has its own copy of the template
- **THEN** U-CSP-02 reports the script in both files

#### Scenario: Footer
- **WHEN** `default.xml` places a template with an inline script in `footer`
- **THEN** neither rule reports it, as the checkout page has no footer

#### Scenario: Data for a component
- **WHEN** the template has `<script type="text/x-magento-init">`
- **THEN** neither rule reports it

### Requirement: Scripts the checkout CSP rules leave out
U-CSP-01 and U-CSP-02 SHALL NOT report a script with a `nonce` attribute or with attributes that PHP prints, a script with only PHP between its closing tag and a `registerInlineScript()` call, a script without PHP in its body whose sha256 hash a `csp_whitelist.xml` allows for `script-src`, a template whose block the checkout handles remove or hide, the `authentication-popup` block, or anything in a project where a module's `config.xml` sets `csp/mode/storefront_checkout_index_index/report_only` to `1`.

#### Scenario: Hyvä registration
- **WHEN** `<?php $hyvaCsp->registerInlineScript() ?>` follows the closing tag of the script
- **THEN** neither rule reports it

#### Scenario: Report-only checkout
- **WHEN** a module's `config.xml` sets `csp/mode/storefront_checkout_index_index/report_only` to `1`
- **THEN** neither rule reports anything in the project
