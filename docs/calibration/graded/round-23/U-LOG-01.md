# U-LOG-01: calibration grades, round 23

30 of 221 findings in the snapshot of 2022-04-12, drawn with Python's `random.seed(20261229)` and `random.sample()` over the findings sorted by file, line and message. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Adyen/Payment/Model/Resolver/GetAdyenPaymentDetails.php:132` | TP | GraphQL payment details: a refused call becomes a fatal `Error` instead of a message |
| 2 | `app/code/Akeneo/Connector/Job/Attribute.php:200` | TP-low | import job, only with the advanced log switched on |
| 3 | `app/code/Akeneo/Connector/Job/Option.php:556` | TP-low | import job, only with the advanced log switched on |
| 4 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:181` | TP | normal path of the page the customer returns to after paying |
| 5 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:339` | TP | normal path of the page the customer returns to after paying |
| 6 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:342` | TP | normal path of the page the customer returns to after paying |
| 7 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:354` | TP | normal path of the page the customer returns to after paying |
| 8 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:367` | TP | normal path of the page the customer returns to after paying |
| 9 | `app/code/Buckaroo/Magento2/Controller/Redirect/Process.php:602` | TP | normal path of the page the customer returns to after paying |
| 10 | `app/code/Buckaroo/Magento2/Model/Push.php:338` | TP | normal path of the payment status or refund message from the provider |
| 11 | `app/code/Buckaroo/Magento2/Model/Push.php:388` | TP | normal path of the payment status or refund message from the provider |
| 12 | `app/code/Buckaroo/Magento2/Model/Push.php:422` | TP | normal path of the payment status or refund message from the provider |
| 13 | `app/code/Buckaroo/Magento2/Model/Push.php:1106` | TP | normal path of the payment status or refund message from the provider |
| 14 | `app/code/Buckaroo/Magento2/Model/Push.php:1154` | TP | normal path of the payment status or refund message from the provider |
| 15 | `app/code/Buckaroo/Magento2/Model/Push.php:1214` | TP | normal path of the payment status or refund message from the provider |
| 16 | `app/code/Buckaroo/Magento2/Model/Push.php:1372` | TP-low | only when saving the order comment fails |
| 17 | `app/code/Buckaroo/Magento2/Model/Push.php:1474` | TP | normal path of the payment status or refund message from the provider |
| 18 | `app/code/Buckaroo/Magento2/Model/Push.php:1491` | TP | normal path of the payment status or refund message from the provider |
| 19 | `app/code/Buckaroo/Magento2/Model/Push.php:1755` | TP | normal path of the payment status or refund message from the provider |
| 20 | `app/code/Buckaroo/Magento2/Model/Push.php:1850` | TP | normal path of the payment status or refund message from the provider |
| 21 | `app/code/Buckaroo/Magento2/Model/Refund/Push.php:181` | TP | normal path of the payment status or refund message from the provider |
| 22 | `app/code/Buckaroo/Magento2/Model/Refund/Push.php:199` | TP | normal path of the payment status or refund message from the provider |
| 23 | `app/code/Buckaroo/Magento2/Model/Refund/Push.php:213` | TP | normal path of the payment status or refund message from the provider |
| 24 | `app/code/Buckaroo/Magento2/Model/Refund/Push.php:375` | TP | normal path of the payment status or refund message from the provider |
| 25 | `app/code/Buckaroo/Magento2/Model/Refund/Push.php:380` | TP | normal path of the payment status or refund message from the provider |
| 26 | `app/code/Buckaroo/Magento2/Observer/SendInvoiceMail.php:87` | TP | normal path of sending the invoice after a payment |
| 27 | `app/code/Buckaroo/Magento2/Plugin/CommandInterface.php:132` | TP | order placement with this provider |
| 28 | `app/code/ClassyLlama/AvaTax/Framework/Interaction/Rest/Address/Cacheable.php:119` | TP | address validation answered from the cache, in checkout |
| 29 | `app/code/TIG/PostNL/Helper/Tracking/Track.php:193` | TP | normal path of adding tracking numbers to a shipment |
| 30 | `app/code/TIG/PostNL/Helper/Tracking/Track.php:220` | TP | normal path of adding tracking numbers to a shipment |
