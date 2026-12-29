# U-LOG-02: calibration grades, round 23

Every finding in the snapshot of 2025-04-08, without the four of `Avalara_BaseProvider`, which is a copy of the same files inside the AvaTax module. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-29 by one grader from the code; see [round 23](../../round-23.md).

| # | where | verdict | reason |
|---|---|---|---|
| 1 | `app/code/Adyen/Payment/Logger/Handler/AdyenBase.php:46` | TP | base class of the handlers of the payment module's logger: no payment class that logs can be built |
| 2 | `app/code/ClassyLlama/AvaTax/BaseProvider/Logger/Handler/Application/DbHandler.php:55` | TP | handler of the logger of the tax module's queue and REST client |
| 3 | `app/code/ClassyLlama/AvaTax/BaseProvider/Logger/Handler/Application/FileHandler.php:108` | TP | handler of the logger of the tax module's queue and REST client |
| 4 | `app/code/ClassyLlama/AvaTax/BaseProvider/Logger/Handler/Application/FileHandler.php:119` | TP | handler of the logger of the tax module's queue and REST client |
| 5 | `app/code/ClassyLlama/AvaTax/BaseProvider/Logger/Handler/BaseAbstractHandler.php:56` | TP | handler of the logger of the tax module's queue and REST client |
| 6 | `app/code/ClassyLlama/AvaTax/Model/Logger/DbHandler.php:112` | TP | handler or formatter of the logger that the tax calculation uses in cart and checkout |
| 7 | `app/code/ClassyLlama/AvaTax/Model/Logger/DbHandler.php:120` | TP | handler or formatter of the logger that the tax calculation uses in cart and checkout |
| 8 | `app/code/ClassyLlama/AvaTax/Model/Logger/FileFormatter.php:43` | TP | handler or formatter of the logger that the tax calculation uses in cart and checkout |
| 9 | `app/code/ClassyLlama/AvaTax/Model/Logger/FileHandler.php:122` | TP | handler or formatter of the logger that the tax calculation uses in cart and checkout |
| 10 | `app/code/ClassyLlama/AvaTax/Model/Logger/FileHandler.php:135` | TP | handler or formatter of the logger that the tax calculation uses in cart and checkout |
| 11 | `app/code/Divante/PimcoreIntegration/Logger/Greylog/Handler.php:26` | TP-low | `write()` is an empty stub in a handler for an optional Graylog server of a product import |
| 12 | `app/code/Hryvinskyi/InvisibleCaptcha/Model/Debug.php:51` | TP | handler in the `di.xml` of the captcha module, whose logger the form validation gets |
| 13 | `app/code/Macopedia/Allegro/Logger/ApiHandler.php:19` | TP | handler in the `di.xml` of a marketplace integration that imports orders |
| 14 | `app/code/Macopedia/Allegro/Logger/ExceptionHandler.php:19` | TP | handler in the `di.xml` of a marketplace integration that imports orders |
| 15 | `app/code/Macopedia/Allegro/Logger/HttpRequestHandler.php:22` | TP | handler in the `di.xml` of a marketplace integration that imports orders |
| 16 | `app/code/Wagento/SMSNotifications/Logger/Handler/FileHandler.php:59` | TP | handler in the `di.xml` of an SMS module whose observers run on orders and shipments |
| 17 | `app/code/ZPay/Standard/Model/Logger/Handler.php:58` | TP | handler in the `di.xml` of a payment module |
