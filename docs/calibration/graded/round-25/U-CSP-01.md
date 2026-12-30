# U-CSP-01: calibration grades, round 25

Every finding in the corpus, the older GitHub modules and the three snapshots. A script that several of them have is counted once, in the earliest. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the template and the layout that places it; see [round 25](../../round-25.md) for what `TP` and `TP-low` mean here. The findings in the private stores are counted in the round's page and not listed.

| # | where | found in | verdict | reason |
|---|---|---|---|---|
| 1 | `app/code/ClassyLlama/AvaTax/view/frontend/templates/init_checkout_billing_validation_modal.phtml:16` | snapshot of 2022-04-12 | TP | starts the address validation of the tax module on the checkout page |
| 2 | `app/code/ClassyLlama/AvaTax/view/frontend/templates/init_checkout_billing_validation_modal.phtml:23` | snapshot of 2022-04-12 | TP | starts the address validation of the tax module on the checkout page |
| 3 | `app/code/CtiDigital/GoogleAddressLookup/view/frontend/templates/js/GoogleApi.phtml:12` | older GitHub modules | TP | loads the address lookup that the checkout address form uses |
| 4 | `app/code/CtiDigital/GoogleAddressLookup/view/frontend/templates/js/GoogleApi.phtml:18` | older GitHub modules | TP | loads the address lookup that the checkout address form uses |
| 5 | `app/code/MaxMage/InternationalTelephoneInput/view/frontend/templates/js-checkout.phtml:7` | older GitHub modules | TP | configures the telephone input of the checkout address form |
| 6 | `app/code/Payone/Core/view/frontend/templates/ratepay_device_fingerprint.phtml:28` | snapshot of 2022-04-12 | TP | device fingerprint that the Ratepay payment methods send with the order |
| 7 | `app/code/Payone/Core/view/frontend/templates/redirect_return.phtml:27` | snapshot of 2022-04-12 | TP | handles the customer's return from a payment redirect to the checkout |
| 8 | `app/code/RicardoMartins/PagSeguro/view/frontend/templates/preparePagSeguro.phtml:14` | snapshot of 2023-03-14 | TP | loads and configures the payment provider's library on the checkout page |
| 9 | `app/code/RicardoMartins/PagSeguro/view/frontend/templates/preparePagSeguro.phtml:55` | snapshot of 2023-03-14 | TP | loads and configures the payment provider's library on the checkout page |
| 10 | `app/code/Yireo/GoogleTagManager2/view/frontend/templates/luma/script-begin-checkout.phtml:13` | corpus | TP | the begin_checkout event of the tag manager data layer |
