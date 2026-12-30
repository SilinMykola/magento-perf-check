# X-DB-03: calibration grades, round 23

Every finding in the core and the corpus. `TP` means a table that grows with orders, products or messages and is written often; nothing was timed. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Adyen/Payment/etc/db_schema.xml:55` | TP | notifications and analytics events, a row per message |
| 2 | `app/code/Adyen/Payment/etc/db_schema.xml:152` | TP | notifications and analytics events, a row per message |
| 3 | `app/code/Magefan/Community/etc/db_schema.xml:21` | TP-low | a small table, or one written from the admin or a report job |
| 4 | `app/code/Magefan/ProductLabel/etc/db_schema.xml:38` | TP-low | a small table, or one written from the admin or a report job |
| 5 | `app/code/Magento/Catalog/etc/db_schema.xml:135` | TP | product attribute values or images |
| 6 | `app/code/Magento/Catalog/etc/db_schema.xml:251` | TP-low | a small table, or one written from the admin or a report job |
| 7 | `app/code/Magento/Catalog/etc/db_schema.xml:323` | TP-low | a small table, or one written from the admin or a report job |
| 8 | `app/code/Magento/Catalog/etc/db_schema.xml:362` | TP-low | a small table, or one written from the admin or a report job |
| 9 | `app/code/Magento/Catalog/etc/db_schema.xml:401` | TP-low | a small table, or one written from the admin or a report job |
| 10 | `app/code/Magento/Catalog/etc/db_schema.xml:407` | TP-low | a small table, or one written from the admin or a report job |
| 11 | `app/code/Magento/Catalog/etc/db_schema.xml:444` | TP-low | a small table, or one written from the admin or a report job |
| 12 | `app/code/Magento/Catalog/etc/db_schema.xml:482` | TP-low | a small table, or one written from the admin or a report job |
| 13 | `app/code/Magento/Catalog/etc/db_schema.xml:881` | TP | product attribute values or images |
| 14 | `app/code/Magento/CatalogInventory/etc/db_schema.xml:87` | TP | stock items |
| 15 | `app/code/Magento/Eav/etc/db_schema.xml:473` | TP-low | a small table, or one written from the admin or a report job |
| 16 | `app/code/Magento/MediaGallery/etc/db_schema.xml:51` | TP-low | a small table, or one written from the admin or a report job |
| 17 | `app/code/Magento/Sales/etc/db_schema.xml:273` | TP | orders |
| 18 | `app/code/Magento/Sales/etc/db_schema.xml:1920` | TP-low | a small table, or one written from the admin or a report job |
| 19 | `app/code/Magento/SalesRule/etc/db_schema.xml:91` | TP | coupons, which a rule can generate by the thousand |
| 20 | `app/code/Mageplaza/Blog/etc/db_schema.xml:104` | TP-low | a small table, or one written from the admin or a report job |
| 21 | `app/code/Mageplaza/Blog/etc/db_schema.xml:107` | TP-low | a small table, or one written from the admin or a report job |
| 22 | `app/code/Mageplaza/Blog/etc/db_schema.xml:125` | TP-low | a small table, or one written from the admin or a report job |
| 23 | `app/code/Mageplaza/Blog/etc/db_schema.xml:128` | TP-low | a small table, or one written from the admin or a report job |
| 24 | `app/code/Mageplaza/Blog/etc/db_schema.xml:146` | TP-low | a small table, or one written from the admin or a report job |
| 25 | `app/code/Mageplaza/Blog/etc/db_schema.xml:165` | TP-low | a small table, or one written from the admin or a report job |
| 26 | `app/code/Mageplaza/Blog/etc/db_schema.xml:250` | TP-low | a small table, or one written from the admin or a report job |
| 27 | `app/code/Snowdog/Menu/etc/db_schema.xml:60` | TP-low | a small table, or one written from the admin or a report job |
