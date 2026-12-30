# P-EXT-03: calibration grades, round 23

Every finding in the runs of [round 23](../../round-23.md); a file that is in several runs counts once. `TP` means that a storefront, checkout, order or shipment request waits. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Adyen/Payment/Helper/CheckoutAnalytics.php:303` | TP-low | cron job |
| 2 | `app/code/Buckaroo/Magento2/Gateway/Request/AddressHandler/DHLParcelAddressHandler.php:78` | TP | order placement with a parcel shop address |
| 3 | `app/code/CheckoutCom/Magento2/Controller/ApplePay/Validation.php:104` | TP | Apple Pay session in checkout |
| 4 | `app/code/CheckoutCom/Magento2/Model/Methods/AlternativePaymentMethod.php:634` | TP | payment with a mandate |
| 5 | `app/code/CheckoutCom/Magento2/Model/Service/VersionHandlerService.php:159` | TP-low | version check |
| 6 | `app/code/Crealoz/EasyAudit/Model/Config/Source/Credits.php:42` | TP-low | admin tool |
| 7 | `app/code/Crealoz/EasyAudit/Service/PrManager.php:89` | TP-low | admin tool |
| 8 | `app/code/Crealoz/EasyAudit/Service/PrManager.php:143` | TP-low | admin tool |
| 9 | `app/code/Crypto/MetamaskEthPayment/Helper/EtherscanHelper.php:41` | TP-low | cron job |
| 10 | `app/code/Crypto/MetamaskEthPayment/Helper/EtherscanHelper.php:73` | TP-low | cron job |
| 11 | `app/code/Hryvinskyi/InvisibleCaptcha/Model/ReCaptcha/RequestMethod/CurlPost.php:42` | TP | captcha check of a storefront form |
| 12 | `app/code/IMI/FriendlyCaptcha/Model/Validator/ValidatorV1.php:33` | TP | captcha check of a storefront form |
| 13 | `app/code/IMI/FriendlyCaptcha/Model/Validator/ValidatorV2.php:34` | TP | captcha check of a storefront form |
| 14 | `app/code/MagePal/Core/Model/Module.php:414` | TP-low | version check |
| 15 | `app/code/Magefan/AdminUserGuide/Model/XmlReader.php:119` | TP-low | version check or cron job |
| 16 | `app/code/Magefan/Community/Model/GetModuleInfo.php:114` | TP-low | version check or cron job |
| 17 | `app/code/Magefan/Community/Model/Section/Info.php:76` | TP-low | version check or cron job |
| 18 | `app/code/Magefox/SSOIntegration/Model/Auth0/Api.php:77` | TP | customer login through the identity provider |
| 19 | `app/code/Magefox/SSOIntegration/Model/Auth0/Api.php:123` | TP | customer login through the identity provider |
| 20 | `app/code/Magefox/SSOIntegration/Model/Auth0/Api.php:147` | TP | customer login through the identity provider |
| 21 | `app/code/Magefox/SSOIntegration/Model/Auth0/Api.php:205` | TP | customer login through the identity provider |
| 22 | `app/code/Magefox/SSOIntegration/Model/Auth0/Api.php:231` | TP-low | console command |
| 23 | `app/code/Magento/Fedex/Model/Carrier.php:1089` | TP | shipping rates in cart and checkout |
| 24 | `app/code/Mollie/Payment/Service/Mollie/ApplePay/Certificate.php:55` | TP-low | a page that only Apple requests |
| 25 | `app/code/Paynl/Payment/Helper/PayHelper.php:339` | TP-low | payment status, called by nothing in the module |
| 26 | `app/code/Paynl/Payment/Helper/PayHelper.php:343` | TP-low | payment status, called by nothing in the module |
| 27 | `app/code/Paynl/Payment/Observer/ShipmentSaveAfter.php:109` | TP | every shipment save of an order paid with this provider |
| 28 | `app/code/Payone/Core/Controller/Payolution/DraftDownload.php:110` | TP | checkout download |
| 29 | `app/code/Payone/Core/Model/ApplePay/SessionHandler.php:129` | TP | Apple Pay session in checkout |
| 30 | `app/code/Sansec/Shield/Model/Rules.php:79` | TP-low | cron job |
| 31 | `app/code/Stape/Gtm/Model/Api/Client.php:77` | TP | observer after an order is saved |
| 32 | `lib/internal/Magento/Framework/Stomp/Jolokia/ArtemisClient.php:116` | TP-low | queue set-up |
