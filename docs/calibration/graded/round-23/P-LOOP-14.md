# P-LOOP-14: calibration grades, round 23

Every finding in the core and the corpus. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Algolia/AlgoliaSearch/Model/Queue.php:253` | TP-low | only jobs held back after a failure |
| 2 | `app/code/Crealoz/EasyAudit/Processor/Results/ResultsSaver.php:228` | TP-low | report of an audit run |
| 3 | `app/code/Hackathon/EAVCleaner/Console/Command/RemoveUnusedAttributesCommand.php:121` | TP-low | clean-up command |
| 4 | `app/code/Hackathon/EAVCleaner/Console/Command/RemoveUnusedAttributesCommand.php:142` | TP-low | clean-up command |
| 5 | `app/code/Hyva/Theme/Console/Command/SampleData/DeployCommand.php:669` | TP-low | restores a few rows after a failed command |
| 6 | `app/code/MagePsycho/AsyncOperationsUi/Model/BulkRetry.php:122` | TP-low | restores rows after a failed retry in the admin |
| 7 | `app/code/Magefan/Community/Cron/Sections.php:106` | TP-low | a few rows per rule or module |
| 8 | `app/code/Magefan/ProductLabel/Model/ProductLabelAction.php:218` | TP-low | a few rows per rule or module |
| 9 | `app/code/Magenest/Core/Helper/Data.php:304` | TP-low | vendor notifications, a few per run |
| 10 | `app/code/Magento/Catalog/Model/ResourceModel/Product/Compare/Item/Collection.php:323` | TP-low | the few products a customer compares |
| 11 | `app/code/Magento/Catalog/Model/ResourceModel/Product/Website/Link.php:101` | TP-low | one delete per website |
| 12 | `app/code/Magento/Catalog/Model/System/Config/Backend/Catalog/Url/Rewrite/Suffix.php:206` | TP | changing the URL suffix updates every rewrite one by one |
| 13 | `app/code/Magento/CatalogImportExport/Model/Import/Product/MediaGalleryProcessor.php:317` | TP | product import: an update per image and store |
| 14 | `app/code/Magento/Config/Model/Data/ReEncryptorList/CoreConfigDataReEncryptor/Handler.php:105` | TP-low | run once, when the encryption key changes |
| 15 | `app/code/Magento/Eav/Model/ResourceModel/AttributePersistor.php:130` | TP-low | one statement per store scope of one attribute |
| 16 | `app/code/Magento/Eav/Model/ResourceModel/AttributePersistor.php:228` | TP-low | one statement per store scope of one attribute |
| 17 | `app/code/Magento/EncryptionKey/Model/Data/ReEncryptorList/ReEncryptor/SimpleHandler.php:139` | TP-low | run once, when the encryption key changes |
| 18 | `app/code/Mageplaza/Blog/Model/Import/AheadWorksM1.php:380` | TP-low | blog import from another system, run once from the admin |
| 19 | `app/code/Mageplaza/Blog/Model/Import/AheadWorksM1.php:616` | TP-low | blog import from another system, run once from the admin |
| 20 | `app/code/Mageplaza/Blog/Model/Import/AheadWorksM1.php:702` | TP-low | blog import from another system, run once from the admin |
| 21 | `app/code/Mageplaza/Blog/Model/Import/MageFanM2.php:746` | TP-low | blog import from another system, run once from the admin |
| 22 | `app/code/Mageplaza/Blog/Model/Import/MageFanM2.php:901` | TP-low | blog import from another system, run once from the admin |
| 23 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:275` | TP-low | blog import from another system, run once from the admin |
| 24 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:670` | TP-low | blog import from another system, run once from the admin |
| 25 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:770` | TP-low | blog import from another system, run once from the admin |
| 26 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:845` | TP-low | blog import from another system, run once from the admin |
| 27 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:851` | TP-low | blog import from another system, run once from the admin |
| 28 | `app/code/Mageplaza/Blog/Model/Import/WordPress.php:901` | TP-low | blog import from another system, run once from the admin |
| 29 | `app/code/TIG/PostNL/Plugin/Order/AsyncPlugin.php:98` | TP | asynchronous grid update: an update per order or shipment of each run |
| 30 | `app/code/TIG/PostNL/Plugin/Shipment/AsyncPlugin.php:98` | TP | asynchronous grid update: an update per order or shipment of each run |
| 31 | `app/code/Zwernemann/Withdrawal/Model/WithdrawalRepository.php:178` | TP-low | the items of one request |
| 32 | `lib/internal/Magento/Framework/DB/FieldDataConverter.php:217` | TP-low | setup:upgrade |
