# U-LIB-01: calibration grades, round 24

All 66 findings. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the code; see [round 24](../../round-24.md). The stores are private, so their code is described, not listed; a row with a range is several findings in one class or template.

| # | where | what | verdict | reason |
|---|---|---|---|---|
| 1–2 | store C | an ERP integration that sends each order and each credit memo, `Zend_Json::prettyPrint()` for a log line | TP | the call runs on every send, and an `Error` passes the `catch (Exception)` |
| 3–6 | store F | theme templates of the minicart, the cart shipping estimate, the login popup and the checkout | TP | `Zend_Json::encode()` in the template: the page fails |
| 7–14 | store F | a custom block with the delivery date in the checkout configuration, `Zend_Date` | TP | the checkout page asks for it |
| 15–21 | store F | a custom storefront form, `Zend_Validate::is()` | TP | every submit fails |
| 22–25 | store F | a storefront quote form of a module, `Zend_Validate::is()` | TP | every submit fails |
| 26 | store F | a product page template of a loyalty module | TP | the product page fails |
| 27–28 | store F | a checkout module: password reset, and a plugin on add to cart | TP | storefront actions; the plugin when the module redirects to the checkout |
| 29–30 | store F | a custom transport builder that attaches a PDF to order e-mails, `Zend_Mime` constants | TP | order e-mails with an attachment |
| 31–32 | store F | a newsletter module that sends the confirmation e-mail of a subscription | TP | a storefront subscription with double opt-in |
| 33–39 | store F | a help desk module: the cron job that turns customer e-mails into tickets, `Zend_Mime` and `Zend_Mail_Storage` constants | TP | the job fails on the first message with such a header |
| 40–41 | store F | the same job, the fallback for a message without a content type | TP-low | rare message |
| 42 | store F | the help desk ticket, validation of copy recipients | TP-low | only a ticket with copy recipients |
| 43–45 | store F | a mail transport of the newsletter module | TP | the module sets it as the `preference` of Magento's mail transport, so every e-mail of the store goes through it; `TP-low` until the re-check of 2026-12-30, which found that Magento strips the leading backslash of the `for` attribute |
| 46 | store F | a checkout module template that the theme overrides | TP-low | not rendered in this store |
| 47–50 | store F | an admin action that sends a return label by e-mail | TP-low | admin only |
| 51–55 | store F | purchase and barcode classes of a stock management module | TP-low | admin only |
| 56–58 | store F | the settings page of the newsletter module | TP-low | admin only |
| 59–62 | store F | import and export of a theme set-up module | TP-low | admin only |
| 63 | store F | an admin template of a product feed module | TP-low | admin only |
| 64 | store G | the minicart template of a commercial theme | TP | every page with the minicart fails |
| 65 | store H | the same template | TP | every page with the minicart fails |
| 66 | store H | a test block of a custom module | TP-low | a page for developers |
