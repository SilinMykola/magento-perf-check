# P-LOOP-13: calibration grades, round 23

Every finding in the runs of [round 23](../../round-23.md); a file that is in several runs counts once. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Akeneo/Connector/Job/Attribute.php:669` | TP | product data import: a query per attribute and attribute set, or per store label of each attribute |
| 2 | `app/code/Akeneo/Connector/Job/Attribute.php:737` | TP | product data import: a query per attribute and attribute set, or per store label of each attribute |
| 3 | `app/code/Akeneo/Connector/Job/Category.php:857` | TP | import: two lookups in `url_rewrite` per category and store |
| 4 | `app/code/Akeneo/Connector/Job/Category.php:879` | TP | import: two lookups in `url_rewrite` per category and store |
| 5 | `app/code/Akeneo/Connector/Job/Option.php:330` | TP-low | one row per mapped attribute, of which a store has a few |
| 6 | `app/code/Akeneo/Connector/Job/Product.php:2487` | TP | import: one lookup by SKU per variant of each configurable product |
| 7 | `app/code/Akeneo/Connector/Job/Product.php:3064` | TP-low | three link types |
| 8 | `app/code/Akeneo/Connector/Job/Product.php:3608` | TP | import: a lookup in `url_rewrite` per product and URL path |
| 9 | `app/code/Akeneo/Connector/Job/Product.php:3669` | TP | import: a lookup in `url_rewrite` per product and URL path |
| 10 | `app/code/Akeneo/Connector/Job/Product.php:3886` | TP | import: lookups in the media gallery per image, and per image and store |
| 11 | `app/code/Akeneo/Connector/Job/Product.php:3892` | TP | import: lookups in the media gallery per image, and per image and store |
| 12 | `app/code/Akeneo/Connector/Job/Product.php:3944` | TP | import: lookups in the media gallery per image, and per image and store |
| 13 | `app/code/Magefan/Blog/Model/ResourceModel/Comment/Collection.php:140` | TP-low | a filter given as URL keys, usually one |
| 14 | `app/code/Magefan/Blog/Model/ResourceModel/Post/Collection.php:285` | TP-low | a filter given as URL keys, usually one |
| 15 | `app/code/Magefan/Blog/Model/ResourceModel/Post/Collection.php:476` | TP-low | a filter given as URL keys, usually one |
| 16 | `app/code/Magefan/Crowdin/Model/UpdateTranslationEntity.php:499` | TP-low | translation import, a query per option of one attribute |
| 17 | `app/code/Magenest/Core/Helper/Data.php:301` | TP-low | vendor notifications, a few per run |
| 18 | `app/code/Magento/Catalog/Model/Indexer/Category/Flat/Action/Full.php:62` | TP-low | one query per root category in a full reindex |
| 19 | `app/code/Magento/CatalogImportExport/Model/Import/Product.php:1467` | TP | product import: a `MIN(position)` query per category |
| 20 | `app/code/Magento/CatalogImportExport/Model/Import/Product/LinkProcessor.php:112` | TP-low | three link types |
| 21 | `app/code/Magento/ConfigurableImportExport/Model/Import/Product/Type/Configurable.php:532` | TP | product import: a lookup per variant of each configurable product |
| 22 | `app/code/Smile/ElasticsuiteCatalog/Model/ResourceModel/Product/Indexer/Fulltext/Datasource/AttributeData.php:112` | FP | the called method builds each select from another relation table, one per composite product type |
