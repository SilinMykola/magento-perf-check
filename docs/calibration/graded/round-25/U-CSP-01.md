# U-CSP-01: calibration grades, round 25

Every finding in the corpus, the older GitHub modules and the three snapshots. A script that several of them have is counted once, in the earliest. Verdicts: TP, TP-low, FP, unclear. Graded on 2026-12-30 by one grader from the template and the layout that places it; see [round 25](../../round-25.md) for what `TP` and `TP-low` mean here.

| # | where | found in | verdict | reason |
|---|---|---|---|---|
| 1 | `app/code/ADM/QuickDevBar/view/base/templates/toolbar.phtml:31` | corpus | TP-low | developer toolbar |
| 2 | `app/code/Amazon/Pay/view/frontend/templates/config.phtml:23` | snapshot of 2022-04-12 | TP | sets the Amazon Pay configuration that the payment button and the checkout read |
| 3 | `app/code/Bolt/Boltpay/view/frontend/templates/js/boltglobaljs.phtml:28` | snapshot of 2023-03-14 | TP | global settings and callbacks of the payment module, read by its checkout scripts |
| 4 | `app/code/Bolt/Boltpay/view/frontend/templates/js/boltglobaljs.phtml:50` | snapshot of 2023-03-14 | TP | global settings and callbacks of the payment module, read by its checkout scripts |
| 5 | `app/code/Bolt/Boltpay/view/frontend/templates/js/boltjs.phtml:27` | snapshot of 2023-03-14 | TP | loads the payment provider's connect and tracking scripts |
| 6 | `app/code/Bolt/Boltpay/view/frontend/templates/js/custom_sso_buttons.phtml:37` | snapshot of 2023-03-14 | TP-low | single sign-on buttons of the account, not the payment |
| 7 | `app/code/Bolt/Boltpay/view/frontend/templates/popup.phtml:47` | snapshot of 2023-03-14 | TP-low | account popup, not the payment |
| 8 | `app/code/Bolt/Boltpay/view/frontend/templates/js/replacejs.phtml:44` | snapshot of 2023-03-14 | TP | replaces the checkout buttons with the provider's and starts its checkout |
| 9 | `app/code/Chessio/Matomo/view/frontend/templates/matomo.phtml:37` | older GitHub modules | TP | analytics tracker: the checkout step is missing from the funnel |
| 10 | `app/code/Chessio/Matomo/view/frontend/templates/matomo.phtml:60` | older GitHub modules | TP | analytics tracker: the checkout step is missing from the funnel |
| 11 | `app/code/Cinovic/Otplogin/view/frontend/templates/login.phtml:83` | older GitHub modules | TP-low | login popup opened from the header, which the checkout page does not have |
| 12 | `app/code/Cinovic/Otplogin/view/frontend/templates/login.phtml:148` | older GitHub modules | TP-low | login popup opened from the header, which the checkout page does not have |
| 13 | `app/code/Cinovic/Otplogin/view/frontend/templates/otp.phtml:41` | older GitHub modules | TP-low | login popup opened from the header, which the checkout page does not have |
| 14 | `app/code/Cinovic/Otplogin/view/frontend/templates/register.phtml:79` | older GitHub modules | TP-low | registration popup opened from the header, which the checkout page does not have |
| 15 | `app/code/ClassyLlama/AvaTax/view/frontend/templates/init_checkout_billing_validation_modal.phtml:16` | snapshot of 2022-04-12 | TP | starts the address validation of the tax module on the checkout page |
| 16 | `app/code/ClassyLlama/AvaTax/view/frontend/templates/init_checkout_billing_validation_modal.phtml:23` | snapshot of 2022-04-12 | TP | starts the address validation of the tax module on the checkout page |
| 17 | `app/code/Clerk/Clerk/view/frontend/templates/livesearch.phtml:22` | snapshot of 2022-04-12 | TP-low | live search; the checkout page has no search field |
| 18 | `app/code/Clerk/Clerk/view/frontend/templates/powerstep_script.phtml:5` | snapshot of 2022-04-12 | TP-low | add-to-cart popup; nothing is added to the cart on the checkout page |
| 19 | `app/code/Clerk/Clerk/view/frontend/templates/tracking.phtml:5` | snapshot of 2022-04-12 | TP | loader of the personalisation tracker: the checkout step is not tracked |
| 20 | `app/code/CtiDigital/GoogleAddressLookup/view/frontend/templates/js/GoogleApi.phtml:12` | older GitHub modules | TP | loads the address lookup that the checkout address form uses |
| 21 | `app/code/CtiDigital/GoogleAddressLookup/view/frontend/templates/js/GoogleApi.phtml:18` | older GitHub modules | TP | loads the address lookup that the checkout address form uses |
| 22 | `app/code/DannyDamsky/DevTools/view/base/templates/polyfill.phtml:41` | older GitHub modules | TP-low | developer tool |
| 23 | `app/code/Emartech/Emarsys/view/frontend/templates/emarsys/snippets.phtml:12` | snapshot of 2022-04-12 | TP | marketing tracker with the cart contents: the checkout step is not tracked |
| 24 | `app/code/Emartech/Emarsys/view/frontend/templates/emarsys/snippets.phtml:23` | snapshot of 2022-04-12 | TP | marketing tracker with the cart contents: the checkout step is not tracked |
| 25 | `app/code/Hidro/CoreWebVitals/view/frontend/templates/js/global_scripts.phtml:9` | corpus | TP-low | helper that delays other scripts until the first interaction; what depends on it on the checkout was not followed |
| 26 | `app/code/JustBetter/Sentry/view/frontend/templates/script/sentry.phtml:14` | snapshot of 2022-04-12 | TP-low | browser error reporting: errors on the checkout page are not reported |
| 27 | `app/code/JustBetter/Sentry/view/frontend/templates/script/sentry.phtml:52` | snapshot of 2022-04-12 | TP-low | browser error reporting: errors on the checkout page are not reported |
| 28 | `app/code/JustBetter/Sentry/view/frontend/templates/script/sentry.phtml:55` | snapshot of 2022-04-12 | TP-low | browser error reporting: errors on the checkout page are not reported |
| 29 | `app/code/Magefan/Blog/view/frontend/templates/lazyload-js.phtml:17` | snapshot of 2022-04-12 | TP-low | lazy loading of blog images, none on the checkout page |
| 30 | `app/code/Mageplaza/Smtp/view/frontend/templates/script.phtml:29` | snapshot of 2022-04-12 | TP | abandoned-cart tracking: sends the cart and the e-mail typed at checkout |
| 31 | `app/code/Mageplaza/Smtp/view/frontend/templates/script.phtml:50` | snapshot of 2022-04-12 | TP | abandoned-cart tracking: sends the cart and the e-mail typed at checkout |
| 32 | `app/code/Mageplaza/Smtp/view/frontend/templates/script.phtml:62` | snapshot of 2022-04-12 | TP | abandoned-cart tracking: sends the cart and the e-mail typed at checkout |
| 33 | `app/code/Mageplaza/Smtp/view/frontend/templates/script.phtml:78` | snapshot of 2022-04-12 | TP | abandoned-cart tracking: sends the cart and the e-mail typed at checkout |
| 34 | `app/code/Mageplaza/SocialLogin/view/frontend/templates/popup/form/create.phtml:62` | snapshot of 2023-03-14 | TP-low | registration popup opened from the header |
| 35 | `app/code/Mageplaza/SocialLogin/view/frontend/templates/popup/form/create.phtml:220` | snapshot of 2023-03-14 | TP-low | registration popup opened from the header |
| 36 | `app/code/Mageplaza/SocialLogin/view/frontend/templates/popup/form/authentication/social.phtml:43` | snapshot of 2023-03-14 | TP-low | social login popup opened from the header |
| 37 | `app/code/Mageplaza/SocialLogin/view/frontend/templates/popup/form/authentication/social.phtml:57` | snapshot of 2023-03-14 | TP-low | social login popup opened from the header |
| 38 | `app/code/Magestudy/Customjs/view/frontend/templates/subscribeCustomerSection.phtml:1` | snapshot of 2023-03-14 | TP-low | tutorial module |
| 39 | `app/code/MaxMage/InternationalTelephoneInput/view/frontend/templates/js-checkout.phtml:7` | older GitHub modules | TP | configures the telephone input of the checkout address form |
| 40 | `app/code/Nosto/Tagging/view/frontend/templates/addtocart.phtml:45` | snapshot of 2022-04-12 | TP-low | add-to-cart helper for recommendations, none on the checkout page |
| 41 | `app/code/Nosto/Tagging/view/frontend/templates/jsstub.phtml:55` | snapshot of 2022-04-12 | TP | loader of the personalisation tracker: the checkout step is not tracked |
| 42 | `app/code/Omikron/Factfinder/view/frontend/templates/ff/communication.phtml:12` | snapshot of 2025-04-08 | TP-low | search configuration; the checkout page has no search field |
| 43 | `app/code/Omikron/Factfinder/view/frontend/templates/ff/communication.phtml:87` | snapshot of 2025-04-08 | TP-low | search configuration; the checkout page has no search field |
| 44 | `app/code/Omikron/Factfinder/view/frontend/templates/ff/communication.phtml:95` | snapshot of 2025-04-08 | TP-low | search configuration; the checkout page has no search field |
| 45 | `app/code/Omikron/Factfinder/view/frontend/templates/ff/communication.phtml:126` | snapshot of 2025-04-08 | TP-low | search configuration; the checkout page has no search field |
| 46 | `app/code/Opengento/Snowflake/view/frontend/templates/snowflake.phtml:17` | older GitHub modules | TP-low | decoration |
| 47 | `app/code/Payone/Core/view/frontend/templates/ratepay_device_fingerprint.phtml:28` | snapshot of 2022-04-12 | TP | device fingerprint that the Ratepay payment methods send with the order |
| 48 | `app/code/Payone/Core/view/frontend/templates/redirect_return.phtml:27` | snapshot of 2022-04-12 | TP | handles the customer's return from a payment redirect to the checkout |
| 49 | `app/code/Rafaelcg/Quicklink/view/frontend/templates/quicklink.phtml:11` | older GitHub modules | TP-low | prefetch of links |
| 50 | `app/code/Rangerz/Quicklink/view/base/templates/quicklink.phtml:7` | corpus | TP-low | prefetch of links |
| 51 | `app/code/RicardoMartins/PagSeguro/view/frontend/templates/preparePagSeguro.phtml:14` | snapshot of 2023-03-14 | TP | loads and configures the payment provider's library on the checkout page |
| 52 | `app/code/RicardoMartins/PagSeguro/view/frontend/templates/preparePagSeguro.phtml:55` | snapshot of 2023-03-14 | TP | loads and configures the payment provider's library on the checkout page |
| 53 | `app/code/Staempfli/CookieConsent/view/frontend/templates/cookieconsent.phtml:8` | older GitHub modules | TP-low | cookie notice: a visitor rarely lands on the checkout page first |
| 54 | `app/code/Trustpilot/Reviews/view/frontend/templates/head/head.phtml:2` | corpus | TP-low | review widgets and invitation script, not used on the checkout page |
| 55 | `app/code/Trustpilot/Reviews/view/frontend/templates/head/head.phtml:9` | corpus | TP-low | review widgets and invitation script, not used on the checkout page |
| 56 | `app/code/Trustpilot/Reviews/view/frontend/templates/head/head.phtml:15` | corpus | TP-low | review widgets and invitation script, not used on the checkout page |
| 57 | `app/code/Trustpilot/Reviews/view/frontend/templates/trustbox.phtml:2` | corpus | TP-low | review widget, not on the checkout page |
| 58 | `app/code/Tweakwise/Magento2Tweakwise/view/frontend/templates/analytics/event-tag.phtml:14` | corpus | TP-low | search analytics; no search on the checkout page |
| 59 | `app/code/Yireo/GoogleTagManager2/view/frontend/templates/luma/script-begin-checkout.phtml:13` | corpus | TP | the begin_checkout event of the tag manager data layer |
| 60 | `app/code/Yireo/GoogleTagManager2/view/frontend/templates/script.phtml:28` | corpus | TP | loads Google Tag Manager; no tag fires on the checkout step |
