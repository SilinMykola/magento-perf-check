# U-LIB-01: calibration grades, round 23

30 of 98 findings in the snapshot of 2023-03-14, drawn as for U-LOG-01. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Bitbull/NewsletterPopup/view/frontend/templates/newsletter/popup.phtml:19` | TP | storefront template: the page with the newsletter popup fails |
| 2 | `app/code/Divante/PimcoreIntegration/Listeners/Validator/AttributeCodeValidator.php:60` | TP | import of products from the PIM: validating a new attribute code |
| 3 | `app/code/Doofinder/Feed/ApiClient/ManagementClient.php:80` | TP-low | set-up of the search engine or its status in the admin |
| 4 | `app/code/Doofinder/Feed/ApiClient/ManagementClient.php:127` | TP-low | set-up of the search engine or its status in the admin |
| 5 | `app/code/Doofinder/Feed/ApiClient/ManagementClient.php:229` | TP | removing products from the search index |
| 6 | `app/code/Doofinder/Feed/Helper/StoreConfig.php:863` | TP-low | set-up of the search engine or its status in the admin |
| 7 | `app/code/Doofinder/Feed/Helper/StoreConfig.php:874` | TP-low | set-up of the search engine or its status in the admin |
| 8 | `app/code/Eadesigndev/ComposerRepo/Controller/Adminhtml/Index/PostDataProcessor.php:38` | TP-low | admin save |
| 9 | `app/code/Faonni/Bitcoin/Model/Import/Bitcoincharts.php:57` | TP | the import of currency rates, an integration flow; `TP-low` until the re-check of 2026-12-30 |
| 10 | `app/code/Goomento/PageBuilder/Builder/Managers/Tags.php:377` | TP | parses dynamic tags while a page is rendered |
| 11 | `app/code/Goomento/PageBuilder/Model/BetterCaching.php:172` | TP | storefront rendering of a built page |
| 12 | `app/code/Goomento/PageBuilder/Model/BetterCaching.php:190` | TP | storefront rendering of a built page |
| 13 | `app/code/Goomento/PageBuilder/Model/ContentDataProcessor.php:120` | TP | storefront rendering of a built page |
| 14 | `app/code/Goomento/PageBuilder/Model/ItemProvider/ContentDataProvider.php:87` | TP-low | admin form |
| 15 | `app/code/Goomento/PageBuilder/view/frontend/templates/widgets/video.phtml:89` | TP | storefront template of a widget |
| 16 | `app/code/Magefan/Blog/Controller/Adminhtml/Post/Save.php:179` | TP-low | admin save |
| 17 | `app/code/Magefan/Blog/Controller/Adminhtml/Tag/Save.php:38` | TP-low | admin save |
| 18 | `app/code/Mageplaza/SocialLogin/view/frontend/templates/popup/form/authentication/social.phtml:58` | TP | storefront template of the login popup |
| 19 | `app/code/Nosto/Tagging/Controller/Adminhtml/Account/Create.php:142` | TP-low | admin only |
| 20 | `app/code/Nosto/Tagging/Helper/Url.php:195` | TP | storefront controller that restores a cart |
| 21 | `app/code/RicardoMartins/PagSeguro/Cron/UpdatePendingOrderStatus.php:187` | TP | cron job that updates pending orders |
| 22 | `app/code/RicardoMartins/PagSeguro/Cron/UpdatePendingOrderStatus.php:202` | TP | cron job that updates pending orders |
| 23 | `app/code/Shopigo/PriceFormat/Block/Adminhtml/Form/Field/SymbolPosition.php:30` | TP-low | admin configuration |
| 24 | `app/code/Shopigo/PriceFormat/Block/Adminhtml/Form/Field/SymbolPosition.php:31` | TP-low | admin configuration |
| 25 | `app/code/Snowdog/Menu/Model/ImportExport/File/Upload/Source.php:89` | TP-low | admin import, on a failed upload |
| 26 | `app/code/Swarming/SubscribePro/view/frontend/templates/customer/subscriptions.phtml:46` | TP | storefront template of the subscriptions page |
| 27 | `app/code/TIG/PostNL/Block/Adminhtml/Grid/DataProvider.php:265` | TP-low | admin grid |
| 28 | `app/code/Taxjar/SalesTax/Model/Client.php:124` | TP | synchronizes orders and refunds with the tax service |
| 29 | `app/code/Taxjar/SalesTax/Model/Tax/Nexus/Repository.php:186` | TP-low | saving tax regions in the admin |
| 30 | `app/code/Taxjar/SalesTax/Model/Tax/Nexus/Repository.php:191` | TP-low | saving tax regions in the admin |
