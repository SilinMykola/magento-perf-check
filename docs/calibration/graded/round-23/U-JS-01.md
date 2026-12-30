# U-JS-01: calibration grades, round 23

Every finding in the snapshot of 2023-03-14. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Buckaroo/Magento2/view/frontend/web/js/view/payment/method-renderer/voucher.js:117` | TP | checkout: the script throws after the voucher or payment request |
| 2 | `app/code/Buckaroo/Magento2/view/frontend/web/js/view/payment/save-payment.js:134` | TP | checkout: the script throws after the voucher or payment request |
| 3 | `app/code/ClassyLlama/AvaTax/view/frontend/web/js/model/multishipping-save-address.js:19` | TP | checkout with several addresses: the save throws and the loader stays |
| 4 | `app/code/Magefan/Blog/view/frontend/web/js/lazyload.js:52` | TP | storefront blog list: the next page is requested and never shown |
| 5 | `app/code/Mageplaza/Blog/view/adminhtml/web/category/form.js:62` | TP-low | admin only: refresh of the category path; the same finding as in round 18 |
| 6 | `app/code/MagestyApps/FixRules/view/frontend/web/js/action/select-payment-method-mixin.js:42` | TP | checkout: totals are not reloaded after a payment method is chosen, and the loader stays; the same finding as in round 22 |
| 7 | `app/code/Swarming/SubscribePro/view/frontend/web/js/action/payment/load-list.js:19` | TP | customer account and checkout: the lists of subscriptions and saved cards |
| 8 | `app/code/Swarming/SubscribePro/view/frontend/web/js/action/subscription/load-list.js:19` | TP | customer account and checkout: the lists of subscriptions and saved cards |
| 9 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:37` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 10 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:108` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 11 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:151` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 12 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:219` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 13 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:265` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 14 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:318` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 15 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:357` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 16 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:420` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 17 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:500` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 18 | `app/code/UOL/PagSeguro/view/adminhtml/web/js/public.js:565` | TP-low | admin only: a button of the reconciliation pages does nothing after the request |
| 19 | `app/code/UOL/PagSeguro/view/frontend/web/js/public.js:43` | TP | payment page: the redirect or the installments after the request never come |
| 20 | `app/code/UOL/PagSeguro/view/frontend/web/js/public.js:63` | TP | payment page: the redirect or the installments after the request never come |
| 21 | `app/code/UOL/PagSeguro/view/frontend/web/js/public.js:82` | TP | payment page: the redirect or the installments after the request never come |
| 22 | `app/code/UOL/PagSeguro/view/frontend/web/js/public.js:157` | TP | payment page: the redirect or the installments after the request never come |
