# Changelog

All notable changes to FFL Funnels Addons are documented in this file.

## [Unreleased]

### Added
- **Tax holidays:** exclude individual products or variations from a holiday, including rules covering entire categories or all products. Excluding a parent covers all its variations.

### Fixed
- **Tax holidays:** a holiday ending at 23:59 now includes the final 59 seconds of the day. The editor shows status using the store's timezone rather than the browser's.

## [1.58.0] - 2026-11-11

### Fixed
- **Order Badges: past orders could change their badges.** Badges were worked out from each product's current tags every time an order was shown, so retagging a product re-labelled all of its past orders (an order placed as Online Only could later show In Store), and deleting a product removed its badges from old orders. Each product line now saves its product's tags (ID and name) when the line is created, on every path (checkout, admin, POS, REST and Store API), and badges are read from that saved copy: retagging or deleting a product no longer changes past orders. Which tags show as badges, which count as in-store and the colours still follow the current settings. Saving the tags can never block checkout.
- **Order Badges: existing orders.** Lines created before this version are filled in once in the background by Action Scheduler (`ffla_ob_backfill_batch`, 200 lines per batch, plain SQL on the order-item tables, so no order is loaded or re-saved), with the tags their products have when the store updates. Tags changed before the update cannot be recovered. Lines added while the module or plugin was off are filled in when it is switched back on and by a twice-daily check; a line not filled in yet is filled in the first time its order is shown. Lines whose product was deleted before its tags were saved still show no badge.

### Added
- **Order Badges:** a summary above **WooCommerce → Orders** (HPOS and legacy) with how many orders are **In Store**, **Online Only** or **Mixed**: for all orders and, when a status tab, search or filter is active, for the orders shown below. It appears once in-store tags are set. Counts come from one database query over the saved tags and are cached for 3 minutes (the cache resets when the in-store tags change).

### Changed
- One-time upgrade steps run behind a single autoloaded option (`ffla_migrations_version`), so normal requests no longer check them. Sites that ran a pre-release build with the Order Badges module under its old ID `order-source` keep it on and keep its settings.
- Uninstall also removes the Order Badges background options, cached counts and queued actions. The tags saved on order lines stay with the orders, like WooCommerce keeps product names and prices.
- `order-badges-smoke.php` covers the saved tags (36 checks).

## [1.57.0] - 2026-11-04

### Added
- **WooBooster AI assistant:** **OpenRouter** as a provider, default model GLM-4.7-Flash (a few cents per million tokens). Requests only go to hosts that neither store nor train on prompts and that support tool calling; **OpenRouter hosts** can pin them to specific (e.g. US-based) hosts. New **Daily AI messages per user** (default 30, 0 = no limit, filter `woobooster_ai_daily_limit`), and the chat history sent to the model is limited to user and assistant text (20 messages of 6,000 characters).
- **WooBooster:** client page **WooCommerce → Bundles & Recommendations**. White Label blocks every FFL Funnels page for client logins, so store owners had no way to manage bundles or recommendations. The page has four tabs: **Bundles** and **Recommendation rules** (the same lists and forms as FFL Funnels, Apply Coupon rules included), **Settings** (show recommendations, section title, hide out-of-stock products, and the Bought together, Trending and Recently viewed switches) and **Analytics**. Saving the client settings changes only those values; the AI provider and keys, Debug Mode, Delete Data on Uninstall and the Smart tuning are kept. The AI assistant, rule export/import/delete all, the index rebuild and purge, diagnostics and docs stay in FFL Funnels. The page prints its own AJAX nonce, which only the searches and the rule and bundle on/off switches accept, so a client cannot call the AI on the agency key or the bulk tools. It can be hidden from clients under **White Label → Restrictions**.

### Fixed
- **WooBooster bundles: a firearm could skip the FFL dealer step.** A bundle went into the cart as one line on whichever product the browser sent first, with the others only listed on it. The FFL dealer check, stock, tax class, shipping weight, coupon restrictions, pick lists and other plugins' add-to-cart checks saw only that product, so a gun that wasn't first could be sold without the dealer selection and the other items were never taken out of stock. **Each bundle product is now its own cart line** at its discounted price ("Bundle: {name}" under it, quantity set by the bundle, removing one removes the whole bundle and Undo brings it back). Every item's add-to-cart checks run, and if a required item fails nothing is added. Verified on WooCommerce 10.3: a rifle + scope + ammo bundle shows three lines, requires the FFL dealer and reduces stock for all three at checkout. Carts saved by older versions keep working until checkout; old orders are not changed.
- **WooBooster bundles: prices could be manipulated.** The add-to-cart request didn't check the bundle's Conditions (User Role bundles such as LE-only could be bought by anyone) and trusted the browser about the product being viewed, which could drop a required item while keeping the discount. Conditions and roles are now checked on the server; the widget signs the list of items it shows (valid 7 days, invalid as soon as the bundle is edited) and the cart adds exactly that list. The product being viewed stays in its own bundle when it is one of its products ("This item", required unless Optional): before, a "rifle + scope + ammo" bundle on the rifle's page sold the scope and ammo at the bundle price without the rifle. Review bundles that include the product they are shown on: they now include it and its discount.
- **WooBooster bundles:** variable products were priced at the cheapest variation but added as the default one (a 1,000-round case priced like a 50-round box); they are now priced, stock-checked and shown as the variation added. Percentage discounts above 100% are capped, a fixed amount can't take the total below 0, coupons that exclude sale items skip discounted bundle lines, and guests on pages cached longer than a day can still add bundles. Pinned bundles keep showing wherever they are placed; their User Role conditions apply.
- **WooBooster Apply Coupon rules could block checkout.** When WooCommerce refused the coupon (minimum spend, per-customer limit, restrictions, another individual-use coupon) it was re-applied on every cart update, adding an error each time, and "Place order" kept failing. Coupons are now checked silently first and skipped without an error; a refusal is remembered until the cart, the coupons or the billing email change; the shopper's own coupons are never removed; a coupon that stops qualifying (or whose billing email isn't allowed at checkout) is removed with a short notice; a coupon the shopper removes isn't re-applied. Minimum-spend coupons also never applied before, because the engine ran before WooCommerce worked out the subtotal.
- **WooBooster recommendations:** a rule whose only action applies a coupon (for example "Entire store → apply coupon") won product-page matching and left every page without recommendations; such rules are now skipped there. Exceptions (Exclude Categories, Exclude Products, Price Range) now apply to Bought Together, Trending, Recently Viewed and Similar, and products hidden from the catalog (transfer fees, LE-only items) are never recommended, fallbacks included. Specific Products also ignored Exclude Products.
- **WooBooster Smart builds:** Bought Together and Trending could use several hundred MB on stores with large order histories (the pattern behind the v1.56.3 crash). They now work in batches with the in-memory cache released, aggregate in SQL, take a lock so two builds can't run at once, and stop before writing at 85% of the PHP memory limit, keeping the previous index and saying why. On synthetic data 100,000 orders peak at about 131 MB (was 343 MB) with identical results.
- **WooBooster:** rules with **Include subcategories** missed subcategories created after the rule was saved; category changes now rebuild the lookup index in the background, plus daily.
- **WooBooster MCP abilities:** any administrator, and so every client login, could create and activate rules through an MCP client. With White Label restrictions on, only exempt (agency) staff can use them; changing a rule's status is flagged as destructive.
- **WooBooster:** saved AI and Tavily keys were printed into the settings page's HTML; the field now shows only the last 4 characters, an empty field keeps the key and **Remove saved key** clears it. Rule import could attach a different coupon on another site through its raw ID; coupons are matched by code and a rule whose coupon is missing is imported turned off and named. **Delete All** reset rule IDs, so new rules inherited old analytics and pinned loops; IDs are kept and cached results are cleared.
- **WooBooster:** **WB Analytics** loaded up to 5,000 orders per period as full WooCommerce orders and WordPress kept them all in memory, for the range and the previous period, the same pattern as the dashboard crash fixed in 1.56.3. Orders are now read 200 at a time with the in-memory object cache released between pages, and each period's figures are cached for 10 minutes. On a 3,000-order test store the scan went from about 100 MB of extra memory to none measurable.
- **WooBooster:** the analytics trend compared the range with a period one day shorter (a 7-day range with the 6 days before), which inflated every trend. Both periods now have the same length.
- **WooBooster:** WB Analytics counts **Ready for Pickup** orders, like the White Label dashboard.
- **WooBooster:** the help text of the rule and bundle **Schedule** fields overlapped the date inputs, and rule rows overflowed on phones (the quantity box was cut off).

### Changed
- **WooBooster:** the client page is designed for store owners, not developers. A header says whether recommendations are on and links to support (the White Label support link); tabs show icons and how many bundles and rules exist, and become a 2 × 2 grid on phones so the current tab never scrolls out of view. Each tab has a short **How … work** guide in plain language (three steps, an example and where shoppers see the result), open while the tab is still empty. Empty lists show only an explanation, an example and a first action instead of empty table headers. Row actions are always visible with text labels (icons on narrower screens). On Settings, **Bought together** and **Trending** say when they last updated or that the first update is pending.
- **WooBooster:** the rule and bundle forms explain themselves, on the client page and in FFL Funnels: a one-sentence intro with an example, sections named **When a shopper views…**, **…recommend these products** and **Show on these product pages**, and plain labels: **Include subcategories** (was + Children), **Exceptions** (was Condition/Action Exclusions), **+ Add condition (AND)**, **+ Narrow down (AND)**, **+ Add another group (OR)**, **Group 1** (was Condition/Action/Source Group 1), **Search…** (was Value…), sort orders such as **Best sellers first**, and the number of products followed by "products". The condition quantity box is labelled **Min. in cart** and only shown while the rule applies a coupon, the only case where it is used. The Active switches have a label screen readers announce, and the bundle name says shoppers see it.
- **WooBooster:** the rule list describes actions in words ("Trending · 6 products, best sellers first" instead of "(rand, 6)") and shows attribute names instead of `pa_` keys; the bundle list shows the store currency ("$25.00 off", "10% off"). **Activate**/**Deactivate** are now **Turn on**/**Turn off**.
- **WooBooster:** WB Analytics uses plain names with a one-line explanation under each figure (**Revenue from recommendations**, **Orders with recommendations**, **Bought after adding**…), says what each trend compares with, uses line icons instead of emoji, and shows two figures per row on phones.
- **All FFL Funnels lists:** row actions also appear on keyboard focus and stay visible on touch screens, and rows have one colour: the checkbox cell no longer showed a different grey from the rest of the row and the header.
- **WooBooster:** admin links and redirects come from `WooBooster_Admin::url()`, so they stay on the page they came from (FFL Funnels or the client page). The client page renders before the admin header, so its saves and deletes redirect even where PHP does not buffer output.
- New checks, in CI on PHP 7.4 and 8.3 and before the release ZIP: `woobooster-store-page-smoke.php` (69), `woobooster-bundle-cart-smoke.php` (89), `woobooster-coupon-engine-smoke.php` (46), `woobooster-matcher-filters-smoke.php` (27), `woobooster-smart-build-smoke.php` (602), `woobooster-ai-admin-smoke.php` (42).

## [1.56.3] - 2026-11-04

### Fixed
- **White Label:** on a store with many orders the client dashboard could end in "There has been a critical error on this website" (PHP out of memory). To show 30-day sales it loaded every paid order of the last 60 days as a full WooCommerce order, and WordPress kept each one in its in-memory object cache until the page finished, so paging did not limit memory. The database now adds up the totals per day, with HPOS (`wc_orders`) and with legacy order storage (`shop_order` posts and their `_order_total`), so no order is loaded and memory no longer grows with the number of orders. One query covers the 30 days and the previous 30. A failed query shows "Sales data is unavailable." and is not cached. Another order data store is still read through `wc_get_orders()`, 200 orders at a time, oldest first, with the per-request object cache released between pages. The HPOS query builds on #40.
- **White Label:** where a DST change skips midnight (for example Chile), every later day of the sales chart started at 01:00. Each day now starts at local midnight. US time zones were not affected.

### Changed
- **White Label:** dashboard sales, orders and average order value include **Ready for Pickup** orders. An order only reaches that status from Processing, so it is paid; before, its sale disappeared from the dashboard until the order was completed. New filter `ffla_wl_dashboard_order_statuses` for the statuses counted. Figures are otherwise unchanged: full order totals, by creation date, refunds not subtracted.
- `tests/smoke/white-label-smoke.php` runs the HPOS and legacy order SQL for real on SQLite and checks that both match `wc_get_orders()`, that refunds, subscriptions and unpaid orders are left out, the first and last second of each period, orders on both sides of a DST change, a failed query, and paging with the object cache released.

## [1.56.2] - 2026-11-02

### Fixed
- **Pickup & Shipping:** store pickup orders showed the customer's home as the ship-to address. On the classic checkout WooCommerce copies billing into shipping when *Ship to a different address* is unchecked, also for Local pickup, and nothing replaced it for orders without an FFL dealer, so the order screen and the **Ship to** column of the order list showed the customer's address. Firearm pickups looked right only because g-FFL Checkout writes the selected dealer, the store, as the shipping address. When every shipping package of an order is a store pickup chosen with the delivery cards, the order's shipping address is now the store: the customer's name and phone (shipping, else billing), **Store name** as the company, and the store address from **WooCommerce → Settings → General**. Billing is not changed, and checkout totals and taxes are unchanged (they are calculated before the order is created, and local pickup was already taxed at the store). Orders with an FFL dealer keep g-FFL Checkout's dealer address, orders with any shipping package keep the customer's address, and nothing is written while the store address, city or country is empty. Orders placed before this version are not changed.
- **Pickup & Shipping:** when WooCommerce resumes the same pending order after a failed payment and the customer now ships, the fields the checkout form does not send (a hidden Company or Address line 2, the phone) are taken back from billing, so no store detail stays on a shipped order.

### Changed
- **Pickup & Shipping:** for new store pickup orders, everything that reads the ship-to now sees the store: the payment gateway (as for firearm pickups), Sales Tax Reports' line and refund state (where pickup is taxed), and the *Shipped to* line of Customer Requests claims. Orders that got the store as ship-to carry order meta `_ffla_pickup_ship_to` = `store`.
- **Smart Coupons:** *Uses per person* matches those store pickup orders by their billing address (`FFLA_Coupon_Rules::order_address_key()`), so a returning customer is still recognized by their home address and other customers do not inherit every pickup use through the store's address.

### Added
- **Pickup & Shipping:** the settings screen shows the ship-to address store pickup orders will get, or explains that the WooCommerce store address is incomplete.
- **Pickup & Shipping:** filter `ffla_pickup_shipping_ship_to_address` (`$address`, `$order`; `$order` is null on the settings screen) to change that address or return an empty array to keep WooCommerce's. The shipping-line snapshot `_ffla_delivery` also records `reason` (`customer` or `ffl`). The address is written with the order's own setters, not the legacy `WC_Order::set_address()`.
- New checks `tests/smoke/pickup-shipping-ship-to-smoke.php` and `tests/smoke/smart-coupons-pickup-address-smoke.php`, in CI on PHP 7.4 and 8.3 and before the release ZIP.

## [1.56.1] - 2026-11-02

### Fixed
- **Sales Tax Reports:** previewing a long period (a year to check nexus thresholds, or year to date) could end in "There has been a critical error on this website". On ga-guns.com (about 3,000 orders year to date, legacy order storage, no persistent object cache) the Nexus tab and the filing report ran out of PHP memory (`Allowed memory size of 536870912 bytes exhausted`), peaking at about 850 MB: every order, item, meta row and term a report read stayed in WordPress's in-memory object cache until the end of the request, so paging did not bound memory. The order and refund scans now release that per-request cache after each page (`wp_cache_flush_runtime()`; a persistent object cache keeps its data); measured on the store, the same report peaks at about 390 MB with identical totals.
- **Sales Tax Reports:** long periods also no longer load every order twice: the paid-date pass, which only adds Split Payment receipts created before the period, asks for order IDs and loads only orders the creation-date pass did not see. Only orders that belong in the report count toward the order safety cap, so the failed, cancelled and pending orders scanned for Split Payment receipts (card-testing attacks leave thousands) no longer stop a year's report; a scan ceiling of ten times the cap still bounds the work. PHP's time limit is lifted while a report or the Nexus Monitor runs. Report figures are unchanged.

### Changed
- **Sales Tax Reports:** the Nexus Monitor follows the **States** filter like the other tabs. With states selected it lists only those states (a note above the results says so); leave the filter empty to monitor every state, as before. `Tax_Nexus_Monitor::normalize_filters()` now also returns `states`, and the monitor's stats count `orders_skipped_state_filter` and `refunds_skipped_state_filter`.
- **Sales Tax Reports:** `tests/smoke/tax-split-payment-smoke.php` checks that the object cache is released after every order and refund page, that the paid-date pass reuses what the first pass loaded, that failed ordinary orders do not trip the cap, that the time limit is lifted, and that the Nexus Monitor honours the States filter.

## [1.56.0] - 2026-10-29

Product Reviews: the features of Customer Reviews for WooCommerce (free and Pro) this store needs, built into the module, in English only; Smart Coupons: recurring coupon schedules. Coupons, Q&A, the second reminder, the checkout consent checkbox, the extra form fields and store emails about new reviews are off by default. On by default, and visible on update: HTML request emails, reviewer names as *Ann B.*, initials avatars, the list toolbar and *Show more*, the photo lightbox, open and click tracking, and product identifiers and review photos in the structured data.

### Added
- **Smart Coupons:** recurring schedules (Smart Coupons tab → **When it works → Schedule**): *One time* (Starts on to the expiry date, as before) or *Recurring*, every week on the ticked days, every month between two days of the month (25th to 5th runs over the turn of the month; the 31st means the last day of short months), or every year between two dates (day and month only; may run over the new year). *Starts on* and the expiry date still bound the series; whole days in the store's time zone. On another day the cart says when the coupon works ("This coupon only works on Saturdays and Sundays."). New check `tests/smoke/smart-coupons-schedule-smoke.php` in CI and before the release ZIP.
- **Product Reviews:** filters and paging on review lists: star chips (the summary bars filter too), a *With photos* chip, a sort menu (most recent, most helpful, highest, lowest rating), a search box and *Show more reviews*, without reloading the page. New settings under **Display**: *Reviews per page* (5), *Filters, sort and search above lists* (on), *“Show more reviews” button* (on). Filtering and paging use the new public `admin-ajax.php` action `ffla_load_reviews`, which only returns approved reviews of published products without a password. A list's minimum rating also holds for the star filter, and reviewer names are only searched when shown in full.
- **Product Reviews:** the Bricks **Reviews List** can show one product, some product categories (subcategories included) or the whole store, as a list, a grid (1–6 columns) or a slider, with a minimum rating, photos-only, the product on each card, and every toolbar part switchable per element. Store-wide lists never show reviews of draft or private products.
- **Product Reviews:** new Bricks element **Store Rating Badge** (store-wide average, review count, share of verified buyers; card or compact, light or dark, optional link) and dynamic tags `{ffla_store_review_average}`, `{ffla_store_review_count}`, `{ffla_store_review_verified}`.
- **Product Reviews:** review photos open in a lightbox (keyboard and buttons between a review's photos); *Open review photos in a lightbox* under **Display**.
- **Product Reviews:** reviewer avatars (initials on a colour by default, Gravatar, or none) and a custom *Verified buyer label*.
- **Product Reviews:** review request timing: **Start when the order is** (any order status, custom ones included; Completed by default), the delay in days or hours, a delay per country (`CA|14`), a sending hour and weekdays (store time zone), how long the review link works (90 days by default), and an optional second reminder for what is still not reviewed.
- **Product Reviews:** who and what requests ask about: guest orders on or off, customer roles, product categories (subcategories count), free products left out, at most N products per email (most expensive first), never-email addresses and `@domains`, one request per customer within N days, the account email instead of the billing email, and an optional unticked consent checkbox at checkout (classic checkout, and the Checkout block on WooCommerce 8.9+). Why an order got no request is stored on it, also when an email already queued is refused when it is due.
- **Product Reviews:** HTML request emails (the new default; plain text stays available): logo, a row per product with its photo and five clickable stars (a star opens the review page with that rating picked), a button, the store address and the unsubscribe link. Logo, colours and footer fall back to WooCommerce's email settings. The email text has an editor, placeholders `{order_number}`, `{store_name}` and `{review_link_days}` are new and work in the subject too, and request emails can have their own Reply-To and a BCC copy. Preview and *Send a test* on the Emails tab.
- **Product Reviews:** open and click tracking (on by default; a 1×1 image in HTML emails and the review page visit), and reviews through the link counted per order.
- **Product Reviews:** *Review request* box on the order screen (classic and HPOS): status, **Send review request now**, cancel, *Copy review link*, a QR code drawn locally (download or print) and a WhatsApp click-to-chat button with the link. **Send review request** bulk action on the orders list. New page **Product Reviews → Review requests** with 30-day totals and every order's request status, filterable (the state is kept in order meta `_ffla_review_request_state`, so it works on both HPOS and the legacy post storage). The QR code uses the MIT-licensed qrcode-generator 2.0.4 by Kazuhiko Arase, bundled unmodified.
- **Product Reviews:** coupons for reviews (new **Coupons** tab, off by default): a coupon by email when a verified buyer's review is published, whatever the rating, one per order. Up to three tiers by number of photos or videos; a new unique coupon (restricted to the reviewer's email, one use, with expiry, spend limits, categories, individual use, sale items and free shipping options) or an existing code. A disclosure badge marks rewarded reviews (on by default). Reviews written before coupons were switched on, and imported reviews, earn none. Smart Coupons' guardrails apply to these coupons. New check `tests/smoke/product-reviews-coupons-smoke.php` in CI and before the release ZIP.
- **Product Reviews:** product questions and answers (new **Q&A** tab, off by default): a *Questions & Answers* product tab and a Bricks **Product Q&A** element with search and *Show more questions*; questions held for approval by default; answers from the store only (default), buyers, signed-in customers or anyone, store answers labelled and first, customer answers held; helpful votes on answers; emails to the store about new questions and to the asker about store answers and moderator-approved ones; a **Product Reviews → Questions** page with inline answers, moderation, and Spam and Trash views. The public search only looks in question and answer text. Guests pass the honeypot, Turnstile and an hourly limit. Dynamic tag `{ffla_question_count}`. New check `tests/smoke/product-reviews-qna-smoke.php` in CI and before the release ZIP; the browser check covers Q&A too.
- **Product Reviews:** **Import / Export** page: CSV export of reviews (with replies, criteria, photo URLs, votes, verified and pinned flags) and of Q&A, with formula cells neutralised; background CSV import (standard CSV with comma, semicolon or tab separators; up to 100 rows or about 20 seconds per queue run, progress, cancel, and picking up where it was when the server ends a run) that understands Customer Reviews for WooCommerce exports, matches products by SKU when a file comes from another store, downloads photos (location data removed), puts replies and answers under their parent, skips rows already imported (and this store's own export), spam and trash rows, and sends no emails and earns no coupons, also when imported rows are approved later; and a one-click copy of that plugin's photos (also those kept on cusrev.com) and votes onto FFL reviews. New check `tests/smoke/product-reviews-tools-smoke.php` in CI and before the release ZIP.
- **Product Reviews:** review form extras: questions about the reviewer (text, one or several choices; required or optional; public on the review or private; product forms, the hub or both), required rating criteria (`slug|Label|required`, up to 12 criteria), configurable photo and video limits (up to 10 files of 50 MB), a terms and privacy checkbox (review and Q&A forms), *Log in* links (My Account by default, back to the product after logging in), and a CAPTCHA choice: the Simple Cloudflare Turnstile plugin (default, as before) or Cloudflare Turnstile, hCaptcha, reCAPTCHA v2 or v3 with your own keys, verified server-side. Requirements only apply on forms that showed the field.
- **Product Reviews:** an email to the store about each new review (or only 3, 2 or 1 stars), and a *Photos and videos* box on a review's edit screen to add or take off files, with the reviewer's answers. Deleting a review deletes only the files uploaded or imported for it. New check `tests/smoke/product-reviews-form-smoke.php` in CI and before the release ZIP.
- **Product Reviews:** product identifiers in the structured data (**Display → SEO**): `gtin8`–`gtin14`, `mpn` and `brand`, from WooCommerce's own GTIN field and Brands when present, else new MPN, Brand (and, before WooCommerce 9.2, GTIN) fields under the SKU and a default brand; only what the markup lacks is added (WooCommerce and Rank Math). Review photos are listed in each marked-up review (`associatedMedia`). New check `tests/smoke/product-reviews-seo-smoke.php` in CI and before the release ZIP.
- **Product Reviews:** new offline check `tests/smoke/product-reviews-requests-smoke.php` (timing, rules, consent, HTML email, tracking, sent by hand, order box, bulk action, test email, log), in CI and before the release ZIP.
- **Product Reviews:** new offline check `tests/smoke/product-reviews-list-smoke.php`, which runs the review SQL for real against SQLite, in CI on PHP 7.4 and 8.3 and before the release ZIP; and a browser check `tests/smoke/product-reviews-list-ui-smoke.js` (Playwright, no site needed) for the toolbar, paging, lightbox, slider and grid.

### Changed
- **Product Reviews:** reviewer names are shown as first name and last initial (*Ann B.*) on cards and in the structured data. **Display → Reviewer name** switches back to the name as entered, or to first name only, initials or *Customer*. The stored name is not changed.
- **Product Reviews:** *Most helpful* lists now come from the same query as the filters, and exclude reviews of unpublished products.
- **Product Reviews:** request emails are HTML by default. **Emails → Format → Plain text** keeps the previous emails exactly. The settings page is now under **Product Reviews → Settings**, next to the new **Review requests** log.
- **Product Reviews:** the settings page is split into tabs (Reviews, Display, Review form, Review requests, Emails, Coupons, Q&A). Each tab saves only its own settings, so saving one tab can no longer switch off a toggle that lives on another. Setting keys and defaults are unchanged. New action `ffla_product_reviews_settings_saved` (`$tab`, `$new`, `$old`). New offline check `tests/smoke/product-reviews-admin-smoke.php`, run in CI on PHP 7.4 and 8.3 and before the release ZIP is published.

- **Product Reviews:** per-product request emails are queued with the order and product IDs only, so changing an order's customer no longer stops them from being cancelled. Emails queued by earlier versions (with the customer's ID) still go out and are still cancelled.
- **Product Reviews:** core order statuses are compared in their order (Pending, On hold, Processing, Completed): with On hold as the trigger, an order already moved on to Processing is emailed.

### Fixed
- **Product Reviews:** backslashes typed into a review were removed: the form handler passed unslashed data to `wp_new_comment()`, which unslashes it again.
- **Product Reviews:** helpful votes were accepted on any product comment; they are now limited to reviews (and, with Q&A, answers).

## [1.55.11] - 2026-10-21

### Fixed
- **White Label:** the MonsterInsights tab always said "Connect Google Analytics in MonsterInsights…", even on connected sites with a valid Pro license. MonsterInsights keeps `auth` and `license` as protected properties loaded through `__get()` (no `__isset()`), so the module's `isset()` checks were always false. They now read the objects directly. Found on a live store running MonsterInsights Pro 11.1.3.
- **White Label:** on MonsterInsights before 11.2, a connected property with no visits for the range was reported as "MonsterInsights reports could not be loaded. Check its connection…". It now shows that MonsterInsights returned no Google Analytics data and suggests checking the connected GA4 property. Demo charts are still never shown.

### Changed
- **White Label:** the offline MonsterInsights regression check now models MonsterInsights' protected, lazy-loaded `auth`/`license` properties, so this class of bug fails the test.

## [1.55.10] - 2026-10-21

Product Reviews fixes found in a pre-launch audit; no store has the module switched on yet.

### Security
- **Product Reviews:** anyone could get the *Verified buyer* label by typing a past buyer's email into a guest form, pass WooCommerce's *verified owners only* rule the same way, and post unlimited reviews. *Verified buyer* now comes only from a signed review link for an order that still contains the product, or from a signed-in account that bought it. WooCommerce's own *verified owner* flag on the review is set to the same answer (WooCommerce worked it out from the typed address too).
- **Product Reviews:** with *verified owners only* on, guests without a signed link are asked to log in (the form shows why instead of fields they cannot use), and WooCommerce's own form and direct posts to `wp-comments-post.php` follow the rule too.
- **Product Reviews:** one review per customer per product on every path: per account, per signed order link, and per typed address for guests. A review someone typed a customer's address into no longer stops that customer's request emails or blocks their own review, and the guest form does not reveal whether an address has a verified review.
- **Product Reviews:** files posted to `wp-comments-post.php` with any product comment were stored as public media, with no nonce, honeypot or Turnstile check, even when the comment was spam. Files are now only taken from the FFL form after its checks pass, and never for a review filed as spam or trash.
- **Product Reviews:** review photos kept their EXIF data, including the GPS position they were taken at. JPEG, PNG and WebP uploads are cleaned before they are stored (location, camera, XMP, IPTC and comments removed; colour profile and orientation kept). A photo that cannot be cleaned is skipped.
- **Product Reviews:** while *Replace WooCommerce reviews tab* is on, a new top-level review posted to `wp-comments-post.php` must pass Cloudflare Turnstile when the Simple Cloudflare Turnstile plugin is active (unless that plugin already protects the comment form).
- **Product Reviews:** the "someone replied to your review" email relayed any approved reply. It is now only sent for replies from the store.
- **Product Reviews:** the hub forms no longer carry the order's billing name and email in hidden fields. Pages opened from a signed link are kept out of page caches (`nocache_headers()`, `DONOTCACHEPAGE`) and do not send the link in the Referer.
- **Product Reviews:** signed review links stop working when the order is refunded, cancelled or failed.

### Fixed
- **Product Reviews:** review request emails were scheduled and sent while no hub page was selected, so their link led nowhere. Nothing is scheduled or sent until a published hub page is selected, and an admin notice says so while requests are on.
- **Product Reviews:** switching *Enable review requests* off did not stop emails already queued. The setting and the hub page are checked again when each email is due, and switching the module off clears its queue.
- **Product Reviews:** a failed `wp_mail()` was still recorded as sent. Request emails are only marked as sent when `wp_mail()` succeeds; a failure is logged (source `ffla-product-reviews`) and retried an hour later, three attempts in all. Request, approval and reply emails now use WooCommerce's sender name and address, and its reply-to address when set.
- **Product Reviews:** the "your review is published" and store reply notices were marked as sent before `wp_mail()` ran, so a failed send was lost for good. They are now marked only when `wp_mail()` succeeds; a failure is logged, and the notice goes out the next time the review or reply is approved.
- **Product Reviews:** an order moved back to Processing before its email was due never got the email after it was completed again. It is now released and scheduled again. Orders the store moves to a custom status after completing them still get their email.
- **Product Reviews:** imported orders, old orders completed in bulk and emails left in a stalled queue went out. Orders placed more than the request delay plus 30 days before the email would go out are skipped (filter `ffla_product_reviews_request_max_order_age_days`).
- **Product Reviews:** emails and hub forms included products refunded in full and products closed to reviews. Both are now left out.
- **Product Reviews:** the hub refused the second product reviewed within 15 seconds as flooding, and showed "Could not submit your review" for every WordPress refusal. Signed-link submissions skip WordPress's flood check, and the real reason is shown.
- **Product Reviews:** guests on cached product pages got "Security check failed" (and silent vote failures) once the cached nonce expired. Nonces are only checked for signed-in users; guests are covered by the honeypot, Turnstile, an hourly limit of five reviews per IP address (filter `ffla_product_reviews_guest_hourly_limit`) and the vote limits. Signed links replace the nonce on the hub.
- **Product Reviews:** a review filed as spam or trash (by Akismet, for example) crashed the request with a `TypeError` in the review-meta handler.
- **Product Reviews:** videos attached to reviews never played. The player markup went through `wp_kses_post()`, whose allowlist has no `<source>` element, so the player was printed without its file. Review photos also lost `srcset` and `sizes`. Both are WordPress's own output and are now printed as WordPress builds them.
- **Product Reviews:** reviews written before the module was switched on never showed *Verified buyer*. Reviews without the module's own flag now use WooCommerce's `verified` flag. Reviews saved while the module is on keep the module's verdict, since WooCommerce's flag for guests comes from the email they typed.
- **Product Reviews:** the Reviews Rating Badge in shop and archive loops showed bare, unstyled stars: the CSS only loaded on product pages. The Bricks elements and the list, form and hub now load the CSS/JS wherever they render (the badge loads only the CSS), instead of on every product page, so product pages without FFL review output no longer load about 19 KB of CSS and 9 KB of JavaScript.
- **Product Reviews:** the product's structured data marked up WooCommerce's five newest rated comments of any type, which were not the reviews the FFL list shows (pinned first, *Most helpful* order, product reviews only, its own length). Google only accepts markup for visible reviews. When an FFL list shows the reviews, the `review` list in WooCommerce's JSON-LD, and in Rank Math's Product schema when present, is now the rated reviews of that list in the same order.
- **Product Reviews:** the rating summary, badge and dynamic tags counted only rated reviews of type `review`, while the WooCommerce Reviews tab title, shop loop stars and structured data use WooCommerce's stored counts. All of them now read WooCommerce's star counts, average and review count. This also drops the module's per-product rating cache, which cost two or more database queries per product in loops without an object cache.
- **Product Reviews:** pinning or unpinning a review did not purge page caches. It now refreshes the product's comment count, which cleans the post cache and fires the hooks caching plugins and hosts purge on.
- **Product Reviews:** a signed-in shopper whose helpful-vote token had expired on a cached page got no answer at all. The server now answers with a fresh token and the script retries once. Any failed vote shows its reason under the buttons, and a successful one a short confirmation.
- **Product Reviews:** a review's daily vote cap never started over while votes kept coming, because every vote pushed the counter's expiry back another day. The counter is now per calendar day.
- **Product Reviews:** behind Cloudflare every shopper on the same edge shared one address, so one vote locked the review for all of them for 12 hours. The shopper's own address (`CF-Connecting-IP`) is now used when the request comes from one of Cloudflare's published addresses, and ignored otherwise.

### Changed
- **Product Reviews:** *One email per order* is the default request email mode.
- **Product Reviews:** new offline regression check `tests/smoke/product-reviews-smoke.php` (verified-flag sources, one review per customer, the `wp-comments-post.php` upload guard, EXIF removal, scheduling with and without a hub page, the switched-off setting at send time, send failures, status detours, refunds, reply gating, token invalidation, hub caching, flood and Turnstile rules), run in CI and before the release ZIP is published.
- **Product Reviews:** new offline regression check `tests/smoke/product-reviews-display-smoke.php` (review media markup, verified fallback, count consistency, asset loading, structured-data review list, pin cache purge, helpful-vote nonce, daily cap and Cloudflare address), run on PHP 7.4 and 8.3 in CI and before the release ZIP is published. New filters `ffla_product_reviews_structured_data_list_settings`, `ffla_product_reviews_client_ip` and `ffla_product_reviews_cloudflare_ranges`.
- **Google Merchant Policy:** Google for WooCommerce 3.10.0 removed its API Pull code (the WPCOM proxy, `gla_syncable=1` requests). The contract check now runs the proxy checks only when `WPCOMProxy.php` ships, and otherwise fails if any Google for WooCommerce source file handles `gla_syncable`. The module's pull filters are unchanged: they still protect older versions and stay idle on 3.10+. Upload jobs and sync-ready lists, which carry the feed protection, pass the contract on 3.10.0.

## [1.55.8] - 2026-10-19

### Fixed
- **MonsterInsights Compatibility:** `add_to_cart` was counted twice in GA4. The MonsterInsights eCommerce Addon already sends `add_to_cart` from the server (Measurement Protocol) for every add to cart, AJAX included; that event never reaches the browser's `dataLayer`, so the module's duplicate check could not see it and always sent a second copy. The browser `add_to_cart` fallback is removed; the module now fills in only a missing `view_item` on single product pages. Found on a live store: one add to cart produced one server-side and one browser `add_to_cart` for the same visitor.
- **MonsterInsights Compatibility:** product names, categories, variants and brands were sent to GA4 with HTML entities (`H&amp;R … 22&#8243;`). They are now decoded, in the module's `view_item` and in MonsterInsights' own server-side events.
- **MonsterInsights Compatibility:** MonsterInsights computes the `add_to_cart` and `remove_from_cart` value from whole-dollar prices (174.99 was sent as 174.00), and sends `begin_checkout` with no value or currency. The module now corrects these through the `monsterinsights_mp_v4_api_call` filter. Purchase totals, refunds and identifiers are not changed.

### Changed
- **MonsterInsights Compatibility:** the product-page script no longer depends on jQuery or listens for WooCommerce cart events. The existing dataLayer duplicate check for `view_item` is unchanged. New offline regression check `tests/smoke/monsterinsights-payload-smoke.php`.

## [1.55.7] - 2026-10-13

### Fixed
- **Google Merchant Policy:** products restored from the trash are re-evaluated at `untrashed_post` priority 80, before Google for WooCommerce's priority-90 upload/removal handler. Old Allow decisions and channel visibility can no longer survive a restore after category rules or the detector change. Regression coverage verifies the stale decision is replaced before Google reads the product.

## [1.55.6] - 2026-10-13

### Fixed
- **Google Merchant Policy:** catch OTF/out-the-front, automatic and assisted-opening knife descriptions even when imports put them in fishing or hunting categories; also catch slide completion kits, slide assemblies, firing pins and fire-control kits outside the Gun Parts category. Regression fixtures cover misclassified live catalog products.

## [1.55.5] - 2026-10-13

### Fixed
- **Google Merchant Policy:** the restricted-content scan now recognizes common product and category names for gun sights, red dots, thermal sights, scope rings/bases/mounts, sight magnifiers, bipods, firearm tripods, grips, stocks, and conversion kits. It also catches expandable batons, tactical pens, pepper spray, and prohibited knife designs. These items no longer pass merely because a category is set to Allow. Generic binoculars, spotting scopes, camera tripods, rangefinders, covers, and safety accessories remain outside the new patterns. Existing manual overrides retain their documented behavior; run a catalog scan after reviewing category rules to withdraw previously submitted products.

## [1.55.4] - 2026-10-08

### Fixed
- **WooBooster attribution:** recommendation analytics no longer change cart-item identity, so identical ordinary and recommended additions consolidate. Merged lines retain quantities per recommendation rule; purchase analytics credit only those quantities and their proportional subtotal/tax, while historic `_wb_source_rule` orders retain their whole-line attribution. Quantity reductions preserve attribution proportions; manual increases remain organic. Existing split carts and orders are not rewritten.
- **WB Analytics:** fractional attributed units (from proportional quantity reductions) are kept to four decimals and shown with one decimal instead of being rounded to whole numbers.

## [1.55.3] - 2026-10-02

### Added
- **Customer requests — photos and videos:**
  - **No limit on photos.** Attach as many photos as needed to one message (was 3); staff have no limit per request (was 20; customers: 200, against abuse). Phone photos are shrunk in the browser to 2000 px before sending, so 15+ photos go in one message even on hosts with a small upload size; the server's own files-per-upload cap is checked first with a clear message.
  - **Photo picker:** thumbnails before sending, remove one, choosing again adds instead of replacing, drag & drop, paste a screenshot (Ctrl+V / ⌘V); a submit made while photos are being prepared waits for them.
  - **iPhone HEIC photos** are converted to JPEG (in Safari, or on servers with HEIC-capable Imagick), otherwise flagged with how to send them as JPEG.
  - **Short videos** (MP4, MOV, up to 100 MB or the server's limit), kept in a private uploads folder, streamed with seeking, deleted with the request. Switch **Videos**.
  - **Full-size viewer** with arrows, keyboard and swipe, for staff and customers.
- **Customer requests — Photos & files box:** **Download all (ZIP)** and a one-click **Claim packet** for carrier damage / loss and manufacturer warranty claims: printable summary (store, shipment, tracking, value, items, what happened, conversation) plus every photo, video and document; details prefilled from shipment tracking and remembered.
- **Customer requests — alerts** to Slack, ClickUp (Automation webhook), Discord, Google Chat or any JSON webhook for new requests, customer replies and 1–2 star ratings, with a test button.
- **Customer requests — reply by email:** customers answer request emails and the reply (attachments included, quoted text removed) lands on the request, through Postmark, Mailgun or SendGrid inbound; signed reply addresses, replies from other senders kept as internal notes.

### Changed
- Request photos are turned upright from the camera's rotation before their metadata is removed.

## [1.55.2] - 2026-10-02

### Changed
- **Smart Coupons → Which products** is now one AND / OR rule: **Categories** (Any / All) **AND / OR** **Tags** (Any / All), then **Never for** categories or tags, which always wins. A live summary on the coupon shows the whole rule, including WooCommerce's Usage restriction and the firearm guardrail. Categories are listed as *Parent › Child*. Customer messages follow the rule ("only for products in Rifles, or tagged Sale"). Coupons saved with **In all of these categories** open as Categories + All and behave as before.

## [1.55.1] - 2026-10-01

### Added
- **White Label → Products: product editor tools** (for everyone who can edit products; each can be switched off):
  - **Category, brand & tag search** on the Edit Product screen and in Quick Edit / Bulk Edit: case- and accent-insensitive, every word must match, parents of each match stay visible, highlighted matches with a count, **Selected only** with a live count, a resizable list; tags get a searchable checklist kept in sync with WordPress's tag field (server search above 2,000 tags).
  - **Collapsible category tree** with Expand all / Collapse all; lists of 15+ terms start folded with the branches that hold ticked terms open.
  - **Ticked brands stay in place** in their tree (WooCommerce already does this for categories).
  - **Tick parent categories automatically** (off by default).
  - **Products list**: a **Filter by tag** dropdown, and searchable category, brand and tag filters.
- Product Reviews: **Allow photo and video uploads** setting, **Review form title** field and **Re-subscribe an address** for the review-request opt-out list.
- Pickup & Shipping: **Heading and card title letters** (UPPERCASE or as typed).
- Loadout: **Delete loadout data on uninstall** under FFL Funnels → Loadout → Data.
- Woo Sheets Sync: REST `tab_name`, `product_id`, `status`, `type` and `variation_id`; array `attributes`; boolean `manage_stock`.

### Security
- Loadout: a normal add-to-cart can no longer attach bundle prices or discounts (`loadout_context` from the request is ignored); `loadout_add_item` checks the product, tier and loadout against the saved configuration; tier-bundle price snapshots are signed by the server.
- White Label: clients are blocked by URL from every FFL Funnels page, and hiding a content list also blocks adding and editing that content.

### Fixed
- **Media Cleaner** (data safety): a new scan no longer wipes the Trash and Ignored lists or reuses trash folder numbers; items lost that way by older versions are recovered into the Trash tab; **Empty trash** can no longer delete an attachment restored through another result, nor a newer file uploaded under the old name; with the uploads-folder scan on, unused media is reported again; duplicates are only flagged when nothing uses them; the uploads-folder scan skips other plugins' folders and ties image-edit backups to their attachment; downloadable product files, ACF fields from PHP/JSON and on terms and users, Bricks page settings and custom CSS, and user meta now count as in use; one scan at a time (`--force` to override); `wp ffla-media empty-trash` works (`empty_trash` still does); **Skip the trash** wording and a CLI confirmation; shop managers see a notice instead of controls that failed; new sites get an unguessable trash folder, plus IIS rules; uninstall puts everything in the trash back.
- **Product Reviews**: the FFL form follows WooCommerce's review settings, the product's own reviews box and "verified owners only"; Turnstile is checked once; Media and Helpful columns show under Products → Reviews; Bricks form and badge options can be switched off; the badge uses the same numbers as the summary; **Most helpful** sorts every review; the hub element applies Bricks styling; one-email-per-order uses its own wording with the default template; caches refresh when a review is edited.
- **Google Merchant Policy**: category edits restart the scan only when the rule or parent changes; one product with bad Google data is skipped and listed instead of stopping the scan; the watchdog stops when a scan ends; idle page loads no longer query Action Scheduler; switching the module off pauses a running scan; only changed category rules are posted (`max_input_vars`); clearer product box text and errors; Products list shows variations that are not Allowed.
- **Pickup & Shipping**: a variation's own firearm flag counts; the package-scope filter reaches compliance-only carts; an unconfigured module leaves checkout packages untouched; cleared titles return to their defaults; pickup details show without an address; "g-FFL Checkout" labels.
- **Loadout**: free gift really free (one unit, removed when the threshold is lost); per-product tier items get their discount; tier-bundle stock reduced once, restored on cancel and on refunds with restock; sale prices respected; progress bar, cart summary, tier slugs, perks, admin repeaters, list actions and inactive loadouts fixed; assets load only where needed.
- **Wishlist**: the 200-item limit applies everywhere and a failed save is reported; rate limits per visitor; cached pages correct their hearts and counters; the script only touches wishlist buttons; "Hide badge when zero" off is respected; settings save for shop managers; custom CSS wins; guest lists are cleaned up daily.
- **WooBooster**: fixed amount / fixed price bundles count quantities; required bundle items are enforced; disabled or ended bundles leave the cart; missing tables are created; export/import keep every field and every rule; Apply Coupon with Entire store, custom cart message, schedules in store time, bulk actions, Rule Tester, Clear All Data, Same Attribute and AI bundle validation work.
- **Sales Tax Resolver / Reports**: sheet syncs keep USGeocoder routing, unchanged imports stay fresh, only changed states lose their cache, shop-base-address quotes work, zero-tax states quote 0%, orders store their own quote, rates no longer shared between customers through the object cache, exemptions cover every tax class; reconciliation can show Reconciled, template mapping and combined CSV fixes, pickup orders in the nexus monitor.
- **Woo Sheets Sync**: stock kept per tab (no undone sales across tabs); leading-zero SKUs kept; removing a tab group asks before deleting the Google tab; sheet-created products join their group; retries really retry; REST `stock_qty` no longer fatal on PHP 8; real-time push updates every tab holding the item.
- **FFL Checkout**: vendor pre-selection matches numeric IDs; vendor hooks only while the selector is on; the dealer finder renders once and no longer clashes with g-FFL's script; the shortcode no longer leaves an output buffer open.
- **White Label**: Editors keep the standard dashboard; sales window in the site time zone; live preview works before the first save; old exports keep their colours; import errors are styled.
- **MonsterInsights Compatibility**: add-to-cart is no longer reported for the page product when another product's button is used; repeated adds each send an event; `item_variant` is filled.
- **Order Badges**: tag names show exactly as written.
- Admin notices of type `error` are styled.

### Changed
- Uninstall now removes the settings and caches of White Label, Google Merchant Policy, Pickup & Shipping, Sales Tax Reports, Woo Sheets Sync (log table, product meta, queued jobs, OAuth connection) and Wishlist's cron, even when the module was switched off first; WooBooster and Loadout honour their delete-data opt-in in that case too. It no longer deletes `_ffl_vendor_*` order meta, which FFL Checkout never wrote.
- Loadout: per-product **Add cart** includes the product being viewed; Loadout elements moved to the **FFL Funnels** Bricks category.
- Wishlist: the guest cookie is set on the first save only.
- WooBooster: the unused Rendering Method, Similar Products and per-rule Exclude Out of Stock settings were removed from the screen (saved values are kept).
- CI and the release gate run every module's regression tests.

## [1.55.0] - 2026-10-01

### Changed
- Admin redesign for every module (shared shell and components): a compact header with the plugin mark and version, a sidebar with module icons where single-page modules are direct links and multi-page modules open a list of their pages, flat cards with divided setting rows, new inputs, toggles and buttons, sentence-case labels instead of all caps, and a save bar that floats at the bottom of the page, turns dark with **Unsaved changes**, offers **Discard** and warns before leaving with unsaved edits. The dashboard groups modules into **Active** and **Available**, with an **Open settings** link on each active module. On narrow screens the sidebar scrolls to the current page.
- Customer & Order Management settings: redesigned. A section list shows each section's status (On, Off or "3 of 5 on") and opens one section at a time; each section starts with its main switch, settings that need another switch are dimmed with the switch they need, switches are real toggles, and a sticky save bar shows unsaved changes and returns to the same section after saving. Email preview and the request form setup moved under Tools.

## [1.54.0] - 2026-10-01

### Added
- Customer requests: **return rules** per product category (including subcategories) or tag — not returnable, own return window, restocking fee — managed in Requests → Rules & replies, with a default restocking fee setting. Customers see non-returnable lines with the reason, the fee per line and a live estimate of fee and refund; the fee is waived for damaged, defective, wrong or not-as-described items and saved on each request line.
- Customer requests: **required photo** for "Arrived damaged", "Wrong item received" and "Defective".
- Customer requests: **FFL dealer on firearm returns** — the dealer from the order (g-FFL Checkout) or another dealer with license number; shown and editable for staff, included in emails and export.
- Customer requests: **return shipping** — prepaid return label (PDF or image) and tracking on approval; customers enter carrier and tracking themselves, staff get an email, the inbox marks "Shipped back", carrier tracking links on both sides.
- Customer requests: **refund from the request** — WooCommerce refund for the requested items with restocking fee, extra amount, gateway or manual refund, restock and optional close as Refunded / Partially refunded; confirmation required, protected against double submits and over-refunds.
- Customer requests: **saved replies** with placeholders, inserted into replies and resolution notes.
- Customer requests: **automation** (new Request Automation settings, off by default) — one reminder after N days waiting for the customer, auto-close with "Closed — no reply from customer", and a daily staff digest of overdue and waiting requests.
- Customer requests: **ratings** after closing (1–5 stars and a comment), low ratings emailed to staff.
- Customer requests: **report** (Requests → Report) with volume, median first reply and time to close, refunds, ratings, top reasons, outcomes and product return rates, plus CSV export.
- **Smart Coupons** module (off until switched on) — see `modules/smart-coupons/README.md`:
  - **Guardrails:** firearms (`_firearm_product`) and any extra categories or tags are left out of every coupon, fixed-cart coupons included, unless the coupon or its category allows them (on by default); no coupon takes a product below its new **Minimum price (MAP)** field (products and variations); a maximum discount per coupon.
  - **Which products:** a coupon can require a product to be in **all** of several categories (e.g. Rifles + Used Guns = used rifles only; subcategories count), filter by product **tags** (any or all) and leave out tags; works with every discount type, and the customer is told what the coupon is for when nothing in the cart matches.
  - **Conditions** on a new Smart Coupons coupon tab: start date, first order only, customer roles (guests included), uses per person (by email with Gmail dots and +tags ignored, phone and shipping address), minimum quantity from categories, pickup or shipping only, states, payment methods (checked when the order is placed).
  - **Discount types:** spend tiers (`500=25`, `2000=10%`, with a "spend $X more" message) and buy X get Y (cheapest units, optional repeat); a free gift product with any coupon.
  - **Combining:** per-coupon "no other coupon" / "only these coupons", checked only against coupons applied earlier, and an optional **Best discount wins** that keeps the bigger discount instead of an error.
  - **Coupon categories** (Marketing → Coupon categories): nine seeded categories, colour badges, list filter, quick and bulk edit, and per-category rules — one per order, cannot be combined with other categories (both ways), maximum discount, firearms allowed, customer roles, default expiry and a **monthly discount budget**.
  - **Store credit** with a running balance tied to the customer's email: issued from Smart Coupons → Store Credit or when closing a customer request as Store credit, deducted per order and given back on cancelled, failed or refunded orders, never limited by guardrails; balance on the My Account dashboard and an **Apply it** reminder in the cart and checkout (classic and blocks).
  - **Bulk codes** (up to 500 single-use codes from a template, optional category, CSV with usage), **coupon links** (`?coupon=CODE`, applied when the first product is added) and **guessing protection** (too many unknown codes locks coupon entry for 10 minutes).
  - **Coupon report:** orders, discount, revenue, average order with and without a coupon and new customers, by category (with budget use) and by coupon, for 30 / 90 / 365 days.
- Customer requests: closing a request as **Store credit** can issue the credit (amount field) when Smart Coupons is on; the code is added to the resolution note and the customer's email.

### Changed
- Customer requests: database schema version 2 (upgrades automatically).

### Fixed
- Customer requests: text with a plain `%s` or `%%` placeholder rendered literally in the storefront form.
- Customer requests: order lookup by a custom order number (sequential-number plugins) on stores using the posts order storage; it also no longer logs a `meta_query` notice there.

## [1.53.0] - 2026-10-01

### Added
- Customer requests: a **Returns & Issues** tab in the customer's My Account (after Orders, `/my-account/returns-issues/`). Signed-in customers see all their requests with status and pick any of their recent orders to report a problem or request a return; the menu shows a count when a request is waiting for their reply. **Get help** in the Orders list now opens this tab with the order selected. New settings: **My Account tab** (on by default once requests are on) and **My Account tab name**; the slug can be changed with the `ffla_requests_account_endpoint` filter. Permalinks refresh automatically when the tab is switched on or off.

### Changed
- Customer requests: signed-in customers no longer see the "enter your order number and email" introduction, and a `?ffla_order=` link opens that order directly for its owner.

## [1.52.0] - 2026-10-01

### Added
- Customer & Order Management: **customer requests — issue reports and return requests with real tracking and a closing resolution.**
  - **Storefront:** place `[ffla_order_requests]` on any page, such as the home page (`type="issue"` / `type="return"` to show one type, `title="…"` for a heading). Customers find their order with the order number and checkout email — guests included — or pick it from their orders when signed in. They choose a reason, the items and quantities to return (units already refunded or in an open return are excluded), a preferred outcome, a description and up to 3 photos or PDFs. Firearms are flagged and the customer is told they return through an FFL.
  - **Tracking:** every request has its own number (`{order}-{n}`), a step tracker (Received → Under review → Approved → Item received → Resolved for returns), the status history, a reply thread with files, return instructions once approved, and the outcome and note when closed. Customers can reply (a reply within 14 days reopens a closed request) or cancel an open request. A private link in their emails opens the request without signing in.
  - **My Account:** the same app appears on View order, and the Orders list gets a **Get help** action. It replaces the simpler Request help form while requests are on.
  - **Staff:** **WooCommerce → Requests** inbox with Open / Needs reply / New / Assigned to me / Overdue / Closed views, type and status filters, search and bulk assign. Each request screen shows the full timeline with internal notes and email log, replies (optionally emailed, optionally setting "Waiting for customer"), internal notes and files, status, assignee / priority / due date, **Approve return** (sends the return instructions) and **Mark item received**, **Close with resolution** (refunded, partial refund, replacement, re-shipped, exchanged, repaired, store credit, resolved, declined, duplicate) with a note for the customer, reopen, copy / email a new customer link, and delete for spam. Orders get a **Customer requests** box with **New request** (for phone or email requests) and a Requests column on the orders list. A refund on the order is noted on its open requests.
  - **Emails:** the customer receives a confirmation with their link, staff replies, status updates staff choose to send, return approval with instructions and the closing outcome; staff get new requests, customer replies and assignments (assignee, else the configured addresses, else the admin email). Uses WooCommerce's email template; every attempt is logged on the request.
  - **Settings** (new Customer Requests section, off by default): issue and return types, guest access, uploads, customer emails, issue window (90 days) and return window (30 days), requests page for links, staff emails, form introduction, return instructions, firearm notice and delete-on-uninstall. The settings page shows whether the form was found on the page and can create an **Order Help** page with it.
  - **Security and privacy:** the shortcode output is cache-safe and all data loads through admin-ajax; order lookups fail with one generic message, are rate limited per visitor and per order, and use a honeypot and minimum fill time; access uses signed, expiring order tickets, per-request keys (HMAC with the site salt; replaceable from the admin) or the signed-in owner. Uploads must be real JPEG/PNG/PDF; photos are resized to 2000 px and stripped of location data; files live in private database tables and stream with `nosniff`. WordPress privacy export includes requests; erasure anonymizes closed ones and keeps open ones. Data is kept on uninstall unless the store opts in.
  - **MCP:** on WordPress 6.9+ `ffla-requests/list`, `ffla-requests/get` and `ffla-requests/add-note` (internal notes only) abilities for staff AI clients.

### Changed
- Customer & Order Management: number settings use per-field ranges, and the settings page supports page selectors.

## [1.51.0] - 2026-10-01

### Added
- WooBooster: **use WooBooster from your own AI over MCP**. On WordPress 6.9+ WooBooster registers seven abilities — `woobooster/search-catalog`, `list-rules`, `validate-rule`, `create-rule`, `update-rule`, `set-rule-status` and `diagnose-product` — exposed to MCP clients (Claude, ChatGPT, Cursor…) through the official MCP Adapter plugin or a plugin that includes it, such as Novamira. Only WooBooster operations are exposed, every ability requires `manage_woocommerce`, writes are validated and new rules are created inactive. WB Settings → AI Assistant shows whether MCP is available on the site. Older WordPress versions simply don't register them.
- WooBooster: the AI API key and Tavily key can be set in `wp-config.php` (`FFLA_WOOBOOSTER_AI_KEY`, `FFLA_WOOBOOSTER_TAVILY_KEY`), so they are not stored in the database; the settings field shows when a constant is in use.
- WooBooster: **Similar: key attributes** setting (Smart Recommendations) — the attributes that make two products the same kind, such as `pa_caliber` or `pa_platform`. Blank auto-detects common firearms attributes present on the store.
- `tests/smoke/woobooster-smart-smoke.php` (12 checks).

### Changed
- WooBooster AI Assistant: the default OpenAI model is now **GPT-5.6 Luna** (`gpt-5.6-luna`) with low reasoning effort; a model override still wins. The assistant validates every rule against the catalog (`validate_rule`) before proposing it and can no longer write rules on its own: rules are saved only from the **Create** button, which validates again, and a proposal that carries a `rule_id` updates that rule. Store search now matches SKUs and returns price and stock; web search defaults to Tavily `basic` (1 credit instead of 2) and returns its sources with the summary; repeated searches within 15 minutes are reused; a request stops after 5 model calls instead of 8.
- WooBooster **Bought Together** ranks pairs by how much more often they sell together than chance (lift), not by raw counts, so items that are in most orders anyway (ammo, fees) no longer top every list. Large orders count less (1/(items−1) per pair), orders with more than 40 products are skipped, virtual products (transfer fees, gift cards, protection plans) are left out, and on stores with 200+ multi-item orders a pair needs at least 2 shared orders.
- WooBooster **Trending** now ranks recent momentum: each order counts once regardless of quantity and its weight halves every 14 days. Parent categories include their subcategories' sales, virtual products are left out, and lists are kept for two days so a late cron run never empties them.
- WooBooster `rand` sorting now picks at random from the best sellers instead of running `ORDER BY RAND()` over every matching product.
- WooBooster recommendations are cached as transients on sites without Redis/Memcached (the object cache only lasted one request there), including "no rule matches" results; Similar Products results are kept for 6 hours.
- WooBooster's nightly co-purchase build reads order lines in batches with one query (keyset pagination, falling back to item meta for orders WooCommerce's lookup table hasn't synced), writes only lists that changed and skips the run when the order window is unchanged. The **Rebuild** button always rebuilds.

### Fixed
- WooBooster: switching a rule on from the rules list now indexes it. Rules created inactive (as AI-created rules are) never matched any product until they were edited and saved again.
- WooBooster: actions in the same AND group now return products that match all of them. Each action used to be cut to the display limit in random order before intersecting, so groups usually came back empty. Smart sources in an AND group no longer pad the result with best-seller fallbacks.
- WooBooster: co-purchase lists of products that no longer have any pairs are removed on rebuild instead of staying forever.
- WooBooster: **Similar Products** ignores WooCommerce's internal terms (`simple`, `featured`, `outofstock`, shipping class) when finding candidates — they pulled unrelated products into the pool and made the query scan most of the catalog — and finds caliber on stores that use `pa_caliber`.
- WooBooster: **Recently Viewed** results are never cached; with a persistent object cache, one visitor's list could be shown to others.
- WooBooster: the matched rule is restored on a cache hit, so analytics attribution no longer drops for cached recommendations.
- WooBooster: switching a rule on or off, or saving settings, clears cached recommendations right away; the Rule Tester shows the combined result shoppers see, including Smart sources.
- WooBooster AI Assistant: `attribute_value` actions are saved in the `pa_attribute:term-slug` format the engine expects; a bare term slug used to produce an empty rule.

## [1.50.0] - 2026-10-01

### Added
- **Order Badges module** (#21). Colour-coded product-tag badges on WooCommerce orders, in a **Product Type** column on the Orders list (HPOS and legacy) and on the Edit Order screen, both for the whole order and on each product line. Under **FFL Funnels → Order Badges**, choose which product tags appear as badges (each with its own colour) and which tags mean a product is in store; a product with none of the in-store tags shows **Online Only**. Badges follow each product's current tags, so retagging a product also re-labels its past orders; lines whose product was deleted get no badge. Ships inactive.
- White Label (#17): FFL Funnels agency branding for every user while the module is active: the FFL Funnels logo and wordmark at the top of the admin sidebar (links to fflfunnels.com), a "Thank you for growing with FFL Funnels." admin footer credit (filter `ffla_wl_admin_footer_text`), and no WordPress logo menu in the admin bar.
- White Label: custom sidebar dividers you can add anywhere on the Menu tab and drag with the menu items.
- White Label: a base corner radius for dashboard cards (Styles → Dashboard, 0–40 px), separate sidebar and admin-bar border colours, and a live preview of colour edits on the settings page.
- `tests/smoke/order-badges-smoke.php` (31 checks).

### Changed
- White Label: the menu order and dividers apply to clients only. Staff matched by the exempt emails keep WordPress's native menu, and the Menu tab now says so. WordPress and plugin menu separators are hidden for clients.
- White Label: plugin SVG menu icons are recoloured through WordPress's own svg-painter with the sidebar icon colours, and re-tint instantly on the light/dark toggle. Refreshed light and dark default palettes; the content area uses the light dashboard background in both modes so third-party plugin pages keep their contrast.
- White Label: colour fields no longer have a Clear button; empty the field instead (its placeholder shows the default it falls back to). The SnapFind funnel and top search terms are stacked on the dashboard.

### Fixed
- White Label: plugin menu icons delivered as `<img>` (for example Merchant, YITH) no longer wash out; they render as a silhouette matching the light or dark theme.
- White Label: admin-bar nodes added at very late priority (for example WP Rocket) now appear under Restrictions and can be removed for clients.
- White Label: sorting a dashboard report table no longer fails on rows with fewer cells; a 3-digit hex colour no longer turns the swatch black; the Export **Copy** button no longer gets stuck on "Copied!" after a quick second click.

### Security
- White Label: the dashboard analytics AJAX endpoint requires `edit_theme_options` (it previously accepted any logged-in user, including customers).
- White Label: saving or importing settings can no longer lock out the person doing it. If the exempt emails would not cover them, their email is added; the `FFLA_WL_SUPERUSERS` constant only counts when it matches them.

## [1.49.0] - 2026-09-29

### Added
- Customer & Order Management: a WooCommerce **Ready for pickup** customer email (WooCommerce → Settings → Emails, enabled by default). It is sent when an order is marked Ready for Pickup and shows the pickup location, hours and instructions saved with that ready cycle, followed by the standard order details. Staff can send it again from a ready order: the **Send order email** box added by PDF Invoices & Packing Slips for WooCommerce (WP Overnight, through its `wpo_wcpdf_resend_order_emails_available` filter; listed while the email is enabled), the classic **Order actions** box (even while automatic sending is disabled), or WooCommerce's REST order-email API (9.8+ `woocommerce_rest_order_actions_email_*` hooks, where it is also preselected). HTML and plain-text templates can be overridden in `yourtheme/woocommerce/emails/customer-ready-for-pickup.php`. Registered only while Ready for Pickup is enabled.

### Changed
- Customer & Order Management: the Order Management panel now follows the preparation order: serial numbers and item details, then the preparation checklist, then **Save Order Management**, then the Pickup section with **Mark Ready for Pickup** / collection. The follow-up case moved below Pickup and keeps its own copy of the same save button.
- While the WooCommerce Ready for pickup email is enabled, the module's plain-text automatic ready notice is skipped so the customer never receives both, and the Communication log's **Send / resend ready email** sends the WooCommerce email (same logging and deduplication). Pickup reminders are unchanged. With the WooCommerce email disabled, the previous plain-text behavior applies. Automatic and Order-actions sends are recorded in private order notes.

### Fixed
- Rebuilt in place before wider rollout: the email is now listed in WP Overnight's **Send order email** box (verified against WP Overnight 5.16.3), and when a resend box sends it, that plugin's “manually sent” order note is the only note (the “sent automatically” note is kept for real automatic sends). Changes under `modules/customer-notes/` now rebuild the release ZIP.

## [1.48.0] - 2026-09-29

### Changed
- Google Merchant Policy: in Enforce mode the addon now decides what reaches Google in both directions. Allowed products get Google for WooCommerce channel visibility `sync-and-show` and are uploaded; Blocked and Pending products get `dont-sync-and-show` and are removed. Uploads use Google for WooCommerce's own product update flow (`SyncerHooks::update_by_object`), so a product save, a category rule change, a per-product decision or a catalog scan syncs automatically. Previously exclusions were one-way and allowed products had to be restored by hand in Google for WooCommerce.
- Exclusions this addon did not write (made in the Google for WooCommerce Channel visibility box or by another tool) are kept as a per-product "Always exclude" the first time Enforce evaluates the product, so nothing hidden on purpose is uploaded. Exclusions this addon wrote earlier are lifted once the product is Allowed. After updating, run Save policies & start catalog scan once to apply this to the whole catalog; the dashboard shows a reminder until then.
- In Enforce mode the Google for WooCommerce Channel visibility box on the product page is replaced by this addon's Google Merchant Policy box, and bulk visibility edits on its Product Feed page (`POST /wc/gla/mc/product-visibility`) are refused with a message pointing here instead of being silently reverted. Audit mode leaves both alone.

### Added
- Google Merchant Policy per-product decisions: Follow policy rules, Always include (skips category rules and text checks; explicit firearm/ammunition flags still block) and Always exclude. Set them from the product page box, which also shows the decision, its reason and the Google for WooCommerce sync and Merchant Center status, or from the new Products list bulk actions. The Products list also gets a Google column and a Google decision filter; the dashboard links to Blocked, Pending, Always excluded and Always included products.
- The dashboard and scan counters report Google upload requests next to removal requests.
- `tests/smoke/google-merchant-gla-contract.php` (54 checks) reads a real Google for WooCommerce copy and fails if any hook, class, job name, meta key, meta box, REST route or priority this module relies on changes. CI downloads the latest wordpress.org release on every push, pull request and weekly, and runs the module's smoke suite (now 92 checks) against WordPress's real `WP_Hook`. The release gate runs the offline suite.

### Fixed
- Google Merchant Policy: Google for WooCommerce's expiring-product resubmission and full-sync jobs load products by ID without its sync-ready pre-filter, so a variation blocked on its own under an allowed parent could be resubmitted. Those jobs now go through the same policy check as queued updates.
- Google Merchant Policy: a failed Google removal request inside Google for WooCommerce's queued update job no longer aborts the batch. Allowed products in the same batch still sync, the excluded product stays out of the upload, and the problem is logged under the `ffla-google-merchant-policy` WooCommerce log source.
- Google Merchant Policy: in Enforce mode, a variation blocked on its own (for example by a safety signal in its name) under an allowed parent is hidden from Google's pull API (WPCOM proxy, `gla_syncable=1`). List requests exclude it, and single requests receive the proxy's own 403 "Item not syncable". Google for WooCommerce applies channel visibility per parent product and does not filter proxy variations itself. Ordinary REST clients and Audit mode are unaffected.

### Verified
- Every integration point with Google for WooCommerce 3.9.4 (wordpress.org release) was checked against its source: the sync-ready pre-filter, the queued update, full-sync and expiring-resubmission jobs, `SyncerHooks` uploads and removals, the Channel visibility meta box and bulk visibility endpoint, the `_wc_gla_visibility`, `_wc_gla_google_ids`, `_wc_gla_synced_at` and status meta, the save priorities and the WPCOM proxy.

## [1.47.9] - 2026-09-24

### Fixed
- Sales Tax Reports: the FPPC initial (layaway) fee is reported as shipping on orders whose plan uses "Initial fee includes shipping" (FPPC's internal $0 shipping line marked `upfront_fee`). Plans that charge regular WooCommerce shipping plus the fee, no-shipping-charge plans and local pickup keep it under fees. The decision is per order, with no store-wide setting; `ffla_tax_report_layaway_fee_is_shipping` (bool, order) can override it. Refunds of that fee follow the same classification.
- Sales Tax Reports: FPPC's fixed layaway shipping, collected as a "Final shipping" fee item (`_fppc_final_shipping_fee = yes`) on the final renewal or early-payoff order, is now reported as shipping. Order rows move it from `fees` to `shipping`. State, jurisdiction, filing-master and filing-total taxable shipping include it when it was taxed. Itemized and unallocated refunds of the fee are classified the same way.
- A resolver tax line (rate 990000 / `US-XX-FFLA-TOTAL`) saved at 0%, which WooCommerce does whenever it recalculates an order (for example the Store API checkout draft), no longer forces the jurisdiction to Needs review. The report uses the order's stored quote rate and discloses it as allocation method `stored_quote_rate_for_unrated_resolver_line`. Zero-percent native WooCommerce lines still need review.

### Added
- Order-line column `reporting_category` (`product`, `shipping`, `fee`, `coupon`) next to `item_type`, which keeps the WooCommerce type for audit. Refund line details carry the same category.
- Filter `ffla_tax_report_shipping_fee_meta_keys` (default `['_fppc_final_shipping_fee']`). FPPC's layaway fee (`_fppc_layaway_fee`) can be opted in where it represents shipping.
- `tests/smoke/tax-report-shipping-fee-smoke.php` (66 checks) gates CI and release publication.

### Existing orders and snapshots
- Order total, net collected, tax collected/refunded and taxable sales are unchanged for existing orders; only the shipping/fees split and taxable-shipping component move.
- Report schema 2.8.0. Fiscal snapshot hashes change, so an order gets one new snapshot revision the next time it is captured (checkout, payment, status change, order update or refund). No bulk re-snapshot or migration runs.

## [1.47.8] - 2026-09-24

### Fixed
- Sales tax on payment-plan renewals and other stored-order recalculations. Renewals built by cron/Action Scheduler, admin "Recalculate", and FPPC final-shipping and early-payoff sizing now resolve tax from the order itself: its taxable address (honoring `woocommerce_tax_based_on`), its customer and its shipping lines. They previously read the WooCommerce session, found none, and fell through to WooCommerce's native tax table, so stores without one collected $0 on installments and on the FPPC final shipping fee.
- An order carrying a successful stored `_ffla_tax_quote` for the same normalized address reuses it with no live API call, so every payment of a plan uses the checkout rate (990000, "Sales Tax", `US-{STATE}-FFLA-TOTAL`). A changed address, or a payment-plan order without a quote, is quoted once and the new quote is stored the same way checkout stores it.
- Checkout guards apply unchanged: US only, standard tax class only, coverage checks, the full-order role exemption (now evaluated for the order's customer through `Tax_Role_Gate::should_charge_for_order()`, with exemption evidence kept in step on the order), and local pickup (`local_pickup`, `pickup_location`, `legacy_local_pickup`) taxed at the store base address.
- Recalculated synthetic tax lines keep their label, code, compound flag and rate percent. WooCommerce has no rate-percent filter, and older versions pass no rate key to the label/code filters. An administrator's own session metadata can no longer mislabel an order.
- Lookups served from the `WC_Tax::find_rates()` object cache are covered through `woocommerce_find_rates`, and cache entries written during an order recalculation are dropped afterwards.

### Unchanged
- Classic and Store API checkout, including the Store API draft-order recalculation, behave exactly as before. Orders that neither carry a stored quote nor belong to a payment plan keep the previous behavior. Existing orders are not recalculated; the fix applies the next time WooCommerce calculates an order's taxes.

### Added
- Filters `ffla_tax_order_context_enabled` (bool, order) and `ffla_tax_exemption_order_customer_user_id` (user ID, order).
- Unattended fallbacks to WooCommerce's own rates are written to the `ffla-tax` WooCommerce log.
- `tests/smoke/tax-order-context-smoke.php` (58 checks) gates CI and release publication.

## [1.47.7] - 2026-09-22

### Fixed
- Pickup & Shipping retains an explicitly authorized, offered zero-cost internal payment-plan rate in both rate calculation and cached-package synchronization. FPPC 1.2.3 supplies its ownership/permission checks through the new `ffla_pickup_shipping_keep_internal_rate` filter (five arguments).
- Final validation re-evaluates the current submitted FFL and checks the actual offered rate. Internal rates cannot bypass missing dealers, pickup/ship-only restrictions, invalid mixed packages, or zero-cost/object identity checks.
- Delivery decisions expose an explicit `policy_permitted` flag. Shipping-item metadata preserves pickup/ship semantics even when the internal rate ID is shared.

### Verification and deployment
- Added 287 internal-rate compatibility checks and kept native pickup-conflict, transition and browser regression coverage. New compatibility tests gate release publication.
- Install with FPPC 1.2.3 when using excluded payment-plan shipping; retire the old GGA whitelist patch only after staging verification. No tax/nexus aggregation or payment-processing behavior is changed.
- Release archives exclude codebase graphs in addition to existing development tooling.

## [1.47.6] - 2026-09-21

### Added
- Customer & Order Management inside the existing Customer Notes module, with six documented settings sections and twenty new switches disabled by default. Existing private customer notes and their storage remain unchanged.
- Validated Ready for Pickup status and bulk action, optional preparation checklist, partial collection, and staff-confirmed completion. Payment, Split Payment and native fulfillment safeguards remain in place.
- Per-firearm serial numbers and optional item detail snapshots, with independent invoice and packing-slip integration switches for PDF Invoices & Packing Slips for WooCommerce by WP Overnight.
- Private customer-service follow-up cases with reason, priority, assignment, deadlines, resolution/reopening, order-list filters and optional access-controlled evidence files.
- Optional signed-in owner progress, explicit public updates, help requests, existing tracking/document links, configurable email templates and bounded pickup/staff reminders.
- Permission, nonce, concurrency, input-validation and notification-deduplication safeguards; 151 local domain, endpoint and browser-fixture checks. Domain and endpoint checks now gate release publication.

### Deployment notes
- Install the ZIP, then enable only the features the store needs under Customer & Order Management. Updating alone does not enable the new features.
- Full setup, limitations and verification steps are documented in `modules/customer-notes/README.md`. Live end-to-end validation with each site's PDF template, SMTP, cron, WooCommerce storage mode and fulfillment plugins remains required before production activation.
- Tax Reports, Nexus, checkout shipping rules and payment processing are not changed by this release.

## [1.47.5] - 2026-09-21

### Added
- Sales Tax Reports / Nexus: read-only Split Payment (FPPC) receipt-to-original-sale integration. Count one checkout at its captured-deposit date, retain each installment/additional/early-payoff collection and refund in its own period, and avoid repeating physical product quantities or COGS.
- Grouped Split Payment sales table and CSV/XLSX dataset with original sale ID, receipt references, payment count, collected/refunded amounts and review status. Existing detail/audit tables remain available.
- Review safeguards for missing relationships/dates, mismatched currencies/destinations, duplicate capture references and conflicting payment statuses. Authorizations are not treated as captures. Analytics reconciliation explicitly flags the different date/count basis.
- Isolated regression fixtures for tax reporting, export datasets and nexus, plus CI execution. No payment-engine or checkout behavior changes.

## [1.47.4] - 2026-09-11

### Changed
- Pickup & Shipping: adapt the Camarillo session/cache/method synchronization flow for any store using its native FFL Checkout pickup license and configured WooCommerce method instances. Capture selections at review priority 5, invalidate only current/previous package caches on state changes, and synchronize the chosen shipping method before WooCommerce computes totals. Rates, charges, destinations, appearance settings and provider validation remain owned by their existing systems.
- Pickup & Shipping: expose the server-selected method and dealer identity in checkout fragments. Repair stale radio, dropdown and single hidden shipping controls, notify checkout once per choice, and retry a stale-dealer response without allowing a refresh loop. Native dealer events work with or without the provider requesting its own checkout review.

### Tests
- Add automated store → external dealer → store, cache reuse/invalidation, final addon validation, multiple package/instance, unavailable pickup, late theme redraw, stale response and hidden/select checkout regression scenarios. No live orders or payments are created by these tests.

## [1.47.3] - 2026-09-11

### Fixed
- Pickup & Shipping: reconcile FFL Checkout's local-pickup conflict when a current submitted license identifies the configured store but differs in formatting or renewal details. Only that specific conflict is removed, after all package methods have passed server validation and native license fields agree. External dealers, missing/conflicting identities, unavailable pickup rates, and other native validation errors remain blocked. No provider settings or selected license values are rewritten.

## [1.47.2] - 2026-09-11

### Added
- Sales Tax Reports: add a complete filing table at the beginning of Overview and as the first CSV/XLSX/HTML export dataset. It places each state total before all of its jurisdiction rows and retains gross sales, taxable sales including taxed shipping, exempt/review sales, collected/refunded/net tax, calculated tax, over/under collection, filing codes, rates and status. Existing filing, state, jurisdiction and audit tables remain unchanged.

## [1.47.1] - 2026-09-11

### Added
- Sales Tax Reports: add the official Georgia filing-code registry from the October 1, 2026 rate chart, including code 000, all 159 counties, and the eight Atlanta/Fulton/Clayton special jurisdictions. Unknown Georgia labels are flagged for review instead of becoming invented jurisdictions.

### Changed
- Sales Tax Reports: consolidate every jurisdiction into one row per official code and currency, regardless of stored rate, API/sheet source, allocation method, or WooCommerce component order. State and jurisdiction summaries now expose gross sales including shipping, taxable sales including taxed shipping, collected tax, expected tax, and over/under collection.

### Fixed
- Pickup & Shipping: recover the native selected FFL after WooCommerce fragments redraw `shipping_fflno` and its backup fields empty. The addon now restores the license only from one selected FFL Checkout result card and performs one authoritative checkout review, so the in-store FFL exposes the configured pickup method instead of an empty shipping section.
- Pickup & Shipping: recognize a renewed native Local Pickup FFL as the same store by the ATF abbreviated identity (first three plus last five digits). A changed expiration segment no longer misclassifies the store as an external dealer and switches pickup to shipping.
- Pickup & Shipping: reconcile WooCommerce's newly rendered shipping control after each checkout review using the server-authorized package policy. Native in-store FFL selections now remain on Local Pickup after the asynchronous checkout refresh, including multi-step checkout flows.
- Pickup & Shipping: read the native FFL selector's posted backup license fields when its primary field is absent or disabled, including native versions where the in-store button completes the store selection. Changing dealers no longer retains a stale shipping/pickup decision. Explicitly cleared primary fields and conflicting backups fail closed; review requests and final validation use the same parser, native checkout refreshes are coalesced, and native FFL validation remains authoritative.

## [1.47.0] - 2026-09-09

### Fixed
- Merchant policy settings: prevent the content-safety checkbox from stretching to full width, align its label and description, and give the sticky category-table header a white background. Refresh the stylesheet cache key.
- Hide the duplicate delivery heading and dealer notices for FFL-only checkout. FFL Checkout retains the selector; pickup/shipping rate filtering and final validation stay active. An invisible fragment anchor supports AJAX changes; separate regular-item packages retain their delivery choice.
- Restyled delivery choices as full-card solid-fill selections with inherited typography and accessible keyboard focus. Split container, unselected-card, selected-card and border colors; apply configured colors explicitly to card text and refresh asset cache versions.

### Added
- Independent container/card radius and card-gap settings accepting site CSS variables or safe length values. Shared server/preview styling, invalid-input feedback and tests for generic theme conflicts, CSS-variable changes, radii and spacing.

- Pickup & Shipping colors accept site CSS variables, optional HEX/nested-variable fallbacks and HEX values, with matching safe validation in settings, checkout and live preview.
- Independent opt-in **Pickup & Shipping** module: General, FFL Integration, and Appearance & Text settings with searchable zone/method lists, native FFL Checkout pickup detection, customizable delivery cards and responsive previews.
- Classic checkout/shortcode integration, package-aware shipping-rate filtering, policy-aware cache keys, final checkout validation, session cleanup and order/email pickup information. No rates, charges, tax overrides or additional external API calls are introduced.
- Safe handling of missing methods and unsplit mixed packages; admin warnings for incomplete configuration, Checkout Blocks and the legacy Camarillo snippet. Existing checkout and provider validation are preserved outside the supported configuration.
- Offline PHP policy/checkout regression tests and browser tests exercising the actual new admin and checkout assets with synthetic data.

### Changed
- Google Merchant Policy dashboard: add an English step-by-step usage guide, expandable rule/action/counter/troubleshooting explanations, precise inline field help and an unsaved-changes notice. Clarify that Pending is excluded in Enforce, saving restarts the scan, pausing does not disable filtering, saved category badges are not product approval, and prior exclusions are not automatically restored. No policy or synchronization behavior changed. Refresh the existing v1.47.0 ZIP and include Merchant changes in its rebuild trigger.
- Refreshed v1.47.0 in place: Pickup & Shipping reads the native FFL Checkout Local Pickup FFL directly. Removed duplicate own-location controls and the native-option override. Provider configuration changes invalidate the delivery policy cache automatically; legacy mappings no longer authorize pickup. WooCommerce still controls delivery methods and prices.
- White Label dashboard analytics now use the existing MonsterInsights connection instead of Rank Math. Added all-channel traffic, top pages/sources and optional licensed eCommerce reporting through MonsterInsights 11.2's API client; older versions retain the registered overview-report fallback.
- Dashboard access respects MonsterInsights report permissions, disabled reporting, authentication and licensing before cache lookup. Credentials and provider exception details never enter the dashboard response. User/property-scoped caching, bounded requests, missing-data states and rejection of demo data protect the integration.
- Preserved WooCommerce business totals, SnapFind, saved tab preferences and White Label branding. Added keyboard-sortable scrollable report tables, complete-day date labels, previous-period comparisons and explicit Analytics/store-currency separation. No new tracking events or Google authorization are introduced.

## [1.46.2] - 2026-09-08

### Fixed
- **Merchant scans no longer stop after their own running action.** Successor detection checks only pending actions. Stable ID cursors, per-item checkpoints, atomic worker locks, pause/resume, WP-Cron fallback and a watchdog keep scans bounded and recoverable. Legacy running scans restart once without removing existing exclusions.
- **Policy exclusions no longer create empty Google update retry loops.** A narrow adapter handles all-excluded and mixed queued updates while preserving Google's handling of unrelated failures.
- **Existing Google listings receive withdrawal requests.** Reconciliation delegates excluded, previously synced products to Google for WooCommerce's removal lifecycle. Missing connections or inconsistent Google IDs are surfaced; local completion never claims confirmed remote deletion or approval.
- **Product policies run after WooCommerce saves final visibility and terms.** Variation flags, long descriptions and stun-gun spellings are checked; an included case no longer overrides a firearm signal.

### Added
- Merchant scan progress timestamp, delegated-withdrawal count and explicit Merchant Center verification guidance.
- Standalone Merchant regression harness, with optional real WordPress hook-dispatch checks.

## [1.46.1] - 2026-09-05

### Fixed
- **Mapbox address selection now closes reliably.** Selecting an autocomplete result immediately dismisses the suggestions popup, suppresses searches caused by programmatic WooCommerce field updates, and prevents stale Mapbox responses from reopening the list. Manual edits can still open new suggestions normally.

## [1.46.0] - 2026-09-03

### Changed
- **GA4 Bridge is now MonsterInsights-native.** The module uses the existing MonsterInsights Pro GA4 tracker and eCommerce Addon instead of depending on Google Analytics for WooCommerce. It never loads a second Google tag.
- **Bricks and Merchant compatibility.** A narrow, deduplicated browser fallback covers missing product views and Merchant/AJAX `add_to_cart` events only when MonsterInsights has not already emitted them.
- **Revenue remains single-source.** `purchase` and refund tracking stay exclusively under MonsterInsights' order-status lifecycle, preventing duplicate transactions and revenue.
- **Opt-in compatibility only.** MonsterInsights and its eCommerce Addon work without this module on standard WooCommerce templates. The module is never activated automatically and does not emit `begin_checkout`, `purchase`, or refund events. Legacy Google Analytics for WooCommerce support remains available for stores not yet migrated.

## [1.45.0] - 2026-09-03

### Added
- **Merchant-defined Tax Holidays.** Sales Tax Resolver can schedule any number of date/time windows without hard-coded state calendars. Each rule supports every state or selected destination states, all products or selected products/categories/tags, recursive parent categories, variation inheritance, an optional unit-price ceiling, and taxable/full/proportional shipping behavior.
- **Immutable holiday evidence in orders and reports.** Matching order lines store the holiday rule ID, name, type, dates, destination, price limit, shipping mode, and JSON snapshot. Orders store holiday-exempt product and shipping totals; report exports expose the same fields while retaining legacy exemption evidence.
- **Google Merchant Policy module.** Adds a separate, optional module for Google for WooCommerce with inherited Allow/Block/Pending category policies, variation-to-parent evaluation, hard firearm/ammunition/restricted-part safety checks, audit reasons, background reconciliation, and the official pre-sync product filter.

### Changed
- **Safe activation defaults.** Tax Holidays remain disabled until configured. Google Merchant Policy starts in audit-only mode and never changes feed visibility until Enforce is selected.
- **One-way feed safety.** Enforce mode can add Google’s `dont-sync-and-show` exclusion to blocked or pending products, but it never automatically removes an existing exclusion or overwrites a merchant’s decision to keep a product out of the feed.
- **Mixed carts stay precise.** Holiday-eligible product lines are exempt while unrelated items continue through the normal Sales Tax Resolver API → Google Sheet fallback. Shipping follows the explicit rule selected for the active holiday.

## [1.44.0] - 2026-09-01

### Changed
- **Sales Tax Reports is now an independent module.** The module dashboard displays separate **Sales Tax Resolver** and **Sales Tax Reports** cards. Reports, exports, reconciliation, nexus monitoring, fiscal snapshots, and monthly email delivery can remain active when the resolver is disabled.
- **Existing installations retain report access.** Sites that already had Sales Tax Resolver active automatically receive the new Sales Tax Reports module once during migration. Report settings, history, schedules, order metadata, and URLs are preserved.
- **Independent lifecycle.** Disabling the resolver no longer clears report email schedules, and disabling reports does not affect rate resolution, datasets, exemptions, or resolver maintenance jobs.

## [1.43.2] - 2026-08-28

### Added
- **Conditional tax exemptions by customer and catalog scope.** Administrators can create active rules for selected users and/or roles, limited to selected product categories and/or tags. Selecting a parent product category automatically covers all current and future descendants.
- **Line-level exemption evidence.** Exempt order items store the matching rule IDs, names, and an audit snapshot. Tax reports expose conditional-exempt item counts, sales totals, rules, and line-level evidence.

### Changed
- **Mixed carts remain correctly taxed.** Only matching products become non-taxable; unrelated products keep their normal tax treatment. Shipping remains taxable for conditional rules.
- **Legacy full-order exemptions remain compatible.** Existing global user/role exemptions continue to exempt the complete order, including shipping, exactly as before.
- **Rule editor UI.** Adds searchable customer, role, category, and tag selectors, recursive-category guidance, completeness validation, and responsive full-width controls.

## [1.43.0] - 2026-08-12

### Added
- **White Label module.** Adds per-mode light/dark wp-admin branding, a user-facing theme toggle, drag-and-drop menu ordering, admin-menu/admin-bar restrictions, staff exemptions by email pattern, and sanitized JSON import/export. The module ships inactive and preserves its settings when disabled.
- **Branded client dashboard.** Replaces the standard WordPress dashboard when enabled, with configurable support, knowledge-base, Cockpit, and Command Center links plus cached WooCommerce sales, paid-order, average-order-value, and trend metrics.
- **Google Analytics and SnapFind tabs.** The dashboard now lazy-loads the selected provider over a nonce-protected AJAX endpoint. Google reuses Rank Math PRO's existing Google connection and locally synced Analytics/Search Console data; SnapFind shows on-site searches, clicks, CTR, conversion, funnel, and top terms. Both providers share 7/30/90-day ranges, remember the last source/range per user, and degrade cleanly when a dependency is unavailable.
- **Google organic-performance detail.** Includes search-traffic and click trends, top organic landing pages, and winning/losing pages without introducing another Google OAuth flow.

### Fixed
- **Dashboard order queries are bounded.** Paid orders are processed in pages of 200 instead of loading every matching `WC_Order` object into memory, preventing dashboard timeouts and memory exhaustion on high-volume stores.
- **White Label imports now replace settings.** Partial or empty imports start from clean defaults, so settings omitted from the imported file no longer survive from the destination site.

## [1.42.0] - 2026-08-02

### Added
- **Tax Reports.** Adds report workpapers, monthly email delivery, and shipping-address support to the Tax Resolver module.
- **Automated release packaging.** Publishing a version now creates a clean updater ZIP, verifies that developer tooling is excluded, uploads the asset to GitHub Releases, records its SHA-256 checksum, and exposes a release commit status.

## [1.41.5] - 2026-07-22

### Fixed
- **Tax Resolver — Local Pickup now taxes at the store's address, not the customer's.** When a customer chose a Local Pickup shipping method, the resolver still built its geocoding address from the customer's billing/shipping **street**: it derived the street from the persisted `woocommerce_tax_based_on` option, which WooCommerce's *runtime* local-pickup override never changes. Combined with a store ZIP (when WooCommerce forced base) that produced a mismatched "Frankenstein" address — customer street + store ZIP — which on the USGeocoder path could fail to resolve (no tax quoted, negative-cached for an hour) or resolve to the wrong sub-jurisdiction; and when WooCommerce did *not* force base (custom/Blocks checkout timing, unrecognized pickup method) the whole address stayed the customer's. The module now **detects the chosen Local Pickup method itself** — mirroring WooCommerce core's own test, including the Blocks `pickup_location` method and the `woocommerce_apply_base_tax_for_local_pickup` opt-out — and pins the **entire** address (country / state / ZIP / city / street) to the store's base address, **before** the coverage checks evaluate the state. The street is taken from the store address (WooCommerce → Settings → General) so the geocoder resolves the store's exact rooftop.
- Behaviour is filterable via `ffla_tax_local_pickup_use_store_base` (default `true`). Multi-location Blocks stores that want WooCommerce's per-pickup-location address instead can return `false`.

### Notes
- Detection is session-based, covering the normal cart/checkout flow. Manually recalculating tax on an existing pickup order in wp-admin is not covered by this change (WooCommerce resolves that from the order's line items).

## [1.41.4] - 2026-07-18

### Fixed
- **Wishlist — the custom icon now applies to every front-end surface.** The SnapFind search-results buttons, the `[alg_wishlist_button_aws]` shortcode, and the `[alg_wishlist_count]` shortcode each had their own hard-coded heart, so a configured Custom Icon had no effect there. They now all resolve through the same icon cascade (per-element Bricks icon → Media Library selection → pasted SVG → default heart).
- **Wishlist / SnapFind — icon markup is now safely escaped into JavaScript.** The SnapFind button script embedded the icon in a single-quoted JS string escaped only for quotes. Any icon containing a newline — which a Media Library SVG virtually always does — would have produced a syntax error and disabled the SnapFind wishlist buttons entirely. It is now emitted with `wp_json_encode()`.
- **Wishlist / SnapFind — icons are sized by CSS rather than relying on the icon's own attributes.** The previous heart only fitted its 34px button because of inline `width="18"`; an arbitrary icon could render oversized. The button now sizes any `svg`/`img` child to 18px.

### Notes
- The default heart is still the zero-config default everywhere; sites that set no custom icon are unaffected.
- `[alg_wishlist_count]`'s `icon_color` attribute still works — when used, the icon is wrapped in a span carrying the colour (both `color` and `stroke` inherit into the SVG). Markup is unchanged when the attribute is not used.

## [1.41.3] - 2026-07-18

### Added
- **Wishlist — pick the custom icon from the Media Library.** The Wishlist settings now have a **Custom Icon** field with a Select/Remove button and a preview, instead of requiring raw SVG to be pasted. A selected **SVG is inlined**, so the Primary / Hover / Active colour settings still apply to it; other image types are rendered as an `<img>` and cannot be recoloured. Inlined SVGs are sanitised on read and cached, and the cache is cleared when the selection changes.
- New reusable `FFLA_Admin::render_media_field()` helper for module settings screens.

### Changed
- **Wishlist — icon cascade is now:** per-element Bricks icon → Media Library selection → pasted raw SVG → default heart. The raw-SVG textarea is kept as an "advanced" fallback so existing values stay editable, and its description now notes that a `viewBox` is required.
- The default heart is unchanged and still applies with no configuration — nothing needs to be selected.

## [1.41.2] - 2026-07-17

Wishlist custom-icon fixes. The default heart is unchanged — these only affect custom icons, which are entirely optional.

### Fixed
- **Wishlist — Bricks "Custom icon" control did nothing.** The Wishlist Button and Wishlist Count elements captured the icon via `ob_start()`, but Bricks' `render_icon()` *returns* the markup rather than echoing it, so any chosen icon (font glyph or media-library SVG) rendered as empty. It now reads the returned markup (with a buffer fallback), so selecting an SVG from the media library works. This is the "select media" path — it was already built into Bricks' icon control and just wasn't rendering.
- **Wishlist — Settings → "Custom Icon SVG" was a dead setting.** The pasted SVG was saved but never read anywhere on the front end. It now applies as the global default icon across the wishlist button, count, and shortcode (a per-element Bricks icon still overrides it). Cascade: per-element icon → global Settings SVG → default heart.
- **Wishlist — SVG sanitiser stripped `viewBox`.** The allowlist keyed `viewBox` in camelCase, but `wp_kses` lowercases attribute names before matching, so `viewBox` was removed and custom SVGs lost their scaling. Fixed and centralised so the save and render paths share one allowlist.

### Notes
- No change for sites using the default heart — it remains the zero-config default; nothing needs to be selected.
- Migration edge: on a site where someone previously pasted SVG into the (formerly inert) Settings field, that SVG will now start rendering.

## [1.41.1] - 2026-07-16

### Added
- **GA4 Bridge module** — restores two GA4 ecommerce events for stores running "Google Analytics for WooCommerce" (v2.3.x) with the Bricks theme and the Merchant AJAX side-cart. Ported from the verified WPCodeBox snippet running on timberlakefirearms.com.
  - **view_item:** Bricks replaces the single-product template and fires neither `woocommerce_before_single_product` (which sets the product data) nor `woocommerce_after_single_product` (which queues the event) — so the event either never queued or queued with an empty payload. Both hooks are now re-fired, `did_action()`-guarded against double-firing, from `woocommerce_after_add_to_cart_form` — the one standard hook Bricks emits inside product content, which runs with the correct global `$product` and before the tracker prints at `wp_footer:10`.
  - **add_to_cart:** the GA plugin captures the AJAX payload but only persists it when the store redirects after add (`woocommerce_cart_redirect_after_add = yes`); with a side-cart it dies with the request. The payload — built with the plugin's own `get_formatted_product()`, so item data stays consistent — is now persisted into the WC session, and the plugin's own restore path emits it on the next pageview.
  - Deliberately does **not** touch `purchase`, `begin_checkout`, or `view_item_list` (already working; re-emitting would double-count revenue). No-ops safely when the GA plugin is inactive. Known limits documented in the module header: out-of-stock products don't fire `view_item` (no add-to-cart form), `add_to_cart` lands on the next pageview, `view_cart` is unsupported upstream, and Site Kit's Analytics module must stay disconnected (one GA4 tag per site).

## [1.41.0] - 2026-07-10

### Added
- **Customer Notes module** (contributed by @adeelwebify, PR #5): per-customer internal notes that appear on the Edit Order screen and the user profile. Supports HPOS and legacy order storage, guest customers (notes keyed to the billing email), and visual note types (General, VIP, Fraud/Warning, High Returns, Requires Support) that colour the order-page widget. Gated behind `manage_woocommerce`; ships inactive like all modules.

### Changed
- Customer Notes follow-up hardening: guest emails are normalised (lowercased/trimmed) before hashing so the same guest never gets two different notes; uninstall now cleans the module's user meta and guest-note options; added the directory guard file; plugin header description updated to list all current modules.

## [1.40.1] - 2026-07-10

Media Cleaner fixes and a Trash-all action.

### Fixed
- **Media Cleaner:** the scan summary cards (Issues found / Reclaimable / In trash / Ignored) rendered dark-on-dark when the operating system was in dark mode. The WordPress admin stays light regardless of the OS, so the values were unreadable. Removed the OS-dark override; the cards now match the light admin.
- **Media Cleaner — WS Form:** a document (such as a PDF) linked only from a WS Form "Redirect" action was reported as unused. Added a WS Form parser that reads its form-configuration tables and treats any uploads URL found there as in use. Re-run a scan after updating for it to take effect.

### Added
- **Media Cleaner — Trash all:** a "Trash all" button on the Issues tab moves every matching result to the trash, not just the selected page. It runs in bounded background batches with a live "N left" counter, so large result sets do not time out. Reversible, with a confirmation that reminds you to verify the storefront before emptying the trash.

## [1.40.0] - 2026-07-10

New **Media Cleaner** module.

### Added
- **Media Cleaner** — find and safely remove unused, broken, orphaned, and duplicate media, modelled on the proven Media-Cleaner scan engine (a reference cache plus a batched, AJAX-paged scan) but written from scratch and tailored to this stack.
  - **Full Bricks awareness.** Reads page content, headers, footers, `bricks_template` posts, and global settings/theme styles — not just the main content meta a generic scan would check — so an image used only in a Bricks design is never flagged as unused.
  - **Self-aware.** Understands this plugin's own image references, which no third-party cleaner can see: customer review photos (comment meta), Loadout hero/brand/tier-item and cross-sell images and WooBooster bundle images (custom-table columns). These are keyed on table existence, not module activation, so a deactivated module's data still protects its images.
  - **Also parses** WooCommerce (product galleries, variation images, category/tag/brand and placeholder thumbnails), ACF (image/gallery/file fields including repeaters, flexible content, and options pages), Elementor, Beaver Builder, Oxygen, and the common WordPress surface (classic galleries, `wp-image-N`, featured images, text/media widgets, theme logo/header/background, site icon).
  - **Scan modes:** unused library media, broken (missing-file) media, orphan files on disk that are not in the library, and byte-for-byte duplicate detection.
  - **Reversible trash.** Removals move to `uploads/ffla-media-trash/` — attachments are hidden behind a sentinel post type rather than destroyed — with one-click restore, an ignore list, an optional auto-empty schedule, and a Skip-trash option for immediate deletion. The trash directory is protected from public access.
  - **WP-CLI:** `wp ffla-media scan | status | list | trash | empty-trash`.
  - Gated behind the `manage_options` capability; every AJAX action is nonce-checked. Two custom tables (`ffla_mclean_scan`, `ffla_mclean_refs`). Uninstall drops the tables but deliberately leaves the trash folder on disk, since it holds recoverable files.
  - **Offload/CDN note:** URL matching anchors on the site's `/wp-content/uploads` path. If you serve media from a CDN that rewrites that path away (e.g. `cdn.example.com/2024/03/…`), register your CDN prefix via the `ffla_mclean_url_anchors` filter so those references are still detected — otherwise a scan could flag CDN-only-referenced images as unused.

## [1.39.0] - 2026-07-10

Product Reviews gains the JetReviews features worth having, plus a repair of the review-request emails.

### Added — Reviews
- **Configurable rating criteria.** The hard-coded "Quality" and "Value for money" star groups are now an editable list (`slug|Label`, up to 6). Scores for the two original criteria keep their existing meta keys, so nothing written before this release is lost. Removing a criterion hides it without deleting data; add it back and the historical scores reappear.
- **Pinned reviews.** A "Pin review" row action under Comments floats a review to the top of every list, sorted in SQL via the otherwise-unused `comment_karma` column.
- **Store replies, shown as replies.** Replies left from the WordPress comments screen now render nested beneath the review and are badged as a store response. Authorship is stamped at reply time, so a staff member later losing their role does not silently reclassify old replies.
- **Rating summary.** Average score plus a star-by-star histogram above the review list, cached per product for 12 hours and invalidated on every comment write. Toggleable per Bricks element and site-wide.
- **"Not helpful" votes.** Off by default. Each visitor still gets one vote per review, in one direction only, and "most helpful" now sorts on net score rather than upvotes alone.
- **Forbidden-word screening.** A term list that either holds a matching review for moderation or refuses it with a message asking the customer to revise. Matching is case-insensitive and substring-based, the same semantics as WordPress's own disallowed comment keys. Users who can moderate comments are exempt.
- **Bricks dynamic tags:** `{ffla_review_count}`, `{ffla_review_average}`, `{ffla_review_recommend_percent}`.
- **Reviewer notifications.** "Your review was published" when a held review is approved, and "someone replied to your review" — neither of which WordPress sends on its own, since `wp_notify_postauthor()` notifies the author of the *post*, never the author of the parent comment.

### Fixed — Review request emails
- **Customers were asked to review products they had already reviewed.** Neither the per-product nor the bundle email checked, even though `customer_has_review_for_product()` already existed. Now checked at schedule time *and* again at send time, since the delay is days long.
- **Duplicate emails on re-completion.** The only guard was `as_next_scheduled_action()`, which sees pending actions but not completed ones — so an order going completed → refunded → completed sent the request twice. Now guarded by order meta.
- **Refunded and cancelled orders still sent review requests.** Pending actions are now unscheduled, and the send re-checks that the order is still completed.
- **No unsubscribe.** Every review request now carries an opt-out link, honoured by both send paths and re-checked after the delay. Place `{unsubscribe_url}` yourself or it is appended. The link renders a confirmation form rather than opting out on GET, so a corporate mail scanner prefetching links cannot unsubscribe people who never opened the email. The opt-out list survives uninstall on purpose.

### Fixed — Moderation
- **Media-bearing reviews were never actually held.** `wp_new_comment()` runs `wp_allow_comment()` *after* `preprocess_comment` and overwrites `comment_approved` wholesale, so the hold set there was discarded on the main submit path. Every approval rule now runs in `pre_comment_approved`, the last filter to touch the verdict. Reviews with attached photos or video will now correctly wait for approval, as the setting always claimed.

## [1.38.1] - 2026-07-10

Optimization and cleanup pass. No feature changes.

### Cost / Checkout
- **Tax address cache is no longer invalidated by every plugin update.** The cache stamp folded in the plugin version, so each auto-update discarded 100% of cached addresses at once — and the next checkout for each address had to re-resolve it, which for USGeocoder states is a *billed* API call on the checkout path. The cache is now keyed to the stored payload shape. Expect one cold start on this upgrade, then stable.
- **Mapbox token borrowing no longer stalls checkout during a vendor outage.** Only successful responses were cached, so every checkout render re-issued the request and blocked for the full timeout. Added a 60-second failure back-off (cleared on recovery) and reduced the render-blocking timeout from 15s to 5s.
- **Coupon engine no longer queries on every totals recalculation.** WooCommerce recalculates several times per request; the rule lookup now runs once per request, and stores with no coupon rules skip the match pass entirely.

### Performance
- Recommendation and shortcode renderers now warm the post/meta caches in bulk instead of hydrating each product one at a time.
- The WooBooster analytics dashboard class is no longer loaded on front-end requests; it is only used in wp-admin.

### Fixed
- **Uninstall:** added the Loadout cleanup branch, which did not exist — four tables and a version option were orphaned permanently. Loadout data is **preserved** unless you explicitly opt in to deletion, since those tables hold merchant-authored configuration. Also cleans `woobooster_atc_counter`, `woobooster_cache_version`, `wss_row_map`, and the co-purchase/trending cron events.
- Removed `restUrl`/`restNonce` from the tax admin script data; neither was ever read. The REST routes are unchanged.

### Packaging
- The update ZIP no longer ships developer tooling (`tests/`, phpstan/phpunit/phpcs configs, `composer.json`, `package-lock.json`, `.editorconfig`, `.eslintrc.json`, stale audit notes) or `CHANGELOG.md`. **205 KB lighter**, with a CI check that fails the build if any of it leaks back in.
- Fixed the release workflow's manual-dispatch path, which produced a zip named `ffl-funnels-addons-.zip`.
- `.gitignore` now scopes the Composer rule to `/vendor/`; a bare `vendor/` also matched `modules/*/assets/vendor/` and silently excluded legitimately vendored runtime assets.

### Docs
- README documents the Loadout module, which shipped undocumented.

## [1.38.0] - 2026-07-09

Correctness, cost and hardening release. `main` is also reconciled to the shipped
code — it had been left at v1.33.0 while v1.34–v1.37.1 were tagged on a side branch.

### Tax Resolver
- **Checkout now uses the correct taxable address.** The street was read from the posted checkout form, preferring `shipping_address_1` whenever it was non-empty. WooCommerce keeps those shipping fields in the form even when "Ship to a different address" is unchecked, so a stale shipping street could beat the billing address the customer intended — and because the state/ZIP come from WooCommerce's taxable address, one address's street could be geocoded against another's ZIP. The street now comes from `WC()->customer`, following `woocommerce_tax_based_on` exactly as WooCommerce does.
- **Stop paying for the same address twice.** USGeocoder bills per call. Definitive answers about an address (`VALIDATION_ERROR` / "NoMatch", `RATE_NOT_DETERMINABLE`) are now cached on a short TTL; previously only successes were cached, so an unmatched address re-billed the API on *every* checkout recalculation. Transient failures (`SOURCE_UNAVAILABLE`, `INTERNAL_ERROR`) are deliberately never cached.
- "Test key" reuses a successful validation of the same key for an hour instead of firing a fresh billed lookup on each click. Failures stay retryable.
- Added a **Clear cache now** button and an **Auto-clear cache** schedule (never / daily / weekly / monthly, defaulting to never — every cleared address costs a billed re-lookup). Added a 30-day cache TTL option.
- The USGeocoder auth key is masked; removed the literal example key from the field description.
- Audit rows are no longer written for cache hits, and dataset imports run in a single transaction.

### Fixed
- **Module toggle:** activating a module from the dashboard defined its legacy constants *after* activation and marked it active *before* activation succeeded — fataling on PHP 8 and leaving a half-created schema marked active. Constants are now defined first, and the module is only recorded as active once activation completes.
- **Bundles:** the schedule was enforced only for widget visibility. An expired (or not-yet-started) bundle could still be redeemed via a replayed add-to-cart request, and items already in a cart kept their bundle price after the window closed. Both paths now check against GMT.
- **Wishlist:** a wishlist row was created on read paths — including the asset enqueue that runs on every front-end request — so cookieless crawlers seeded an empty row per request. Creation is now lazy (only on add).
- **Wishlist:** guest→user merge produced duplicate items. Duplicates are removed on merge, and a `UNIQUE(wishlist_id, product_id, variation_id)` index now prevents them (existing duplicates are cleaned up first by a migration).
- **Wishlist:** the count badge included deleted/unpublished products and disagreed with the rendered page.
- **FFL Checkout:** vendor-option lookups had no negative cache, so an API outage retried on every checkout render with a 30s timeout. Added a negative cache and a 10s timeout.
- **FFL Checkout:** removed two unused unauthenticated AJAX endpoints, and made vendor-option comparison type-safe.
- **Updater:** now registers even when WooCommerce is inactive (previously it could not update itself in exactly that state), and guards partial GitHub API responses.
- **Uninstall:** drops the bundle tables and version options it previously missed. **Wishlist data is now preserved unless you opt in** via a new "Delete wishlist data on uninstall" setting — uninstalling in order to reinstall no longer destroys every customer's wishlist.

### Performance / Security
- **Analytics:** Chart.js is served from the plugin instead of a third-party CDN (the old URL pinned only a floating `@4` tag, with no integrity hash).
- **Analytics:** the order scan is capped, and the dashboard says so when a range exceeds the cap rather than quietly showing partial figures.
- **Wishlist:** the front-end no longer walks the entire document once per wishlist item.

## [1.37.1] - 2026-06-10

### Woo Sheets Sync — Google connection UI + documentation

- **Restored the Google OAuth "Connect with Google" option.** The OAuth flow was
  fully wired in the backend but had no button on the Settings page — only the
  Service Account card was shown. Added a "Authentication — Google OAuth
  (Alternative)" card with Connect / connected-email + Disconnect states.
- **Gated OAuth on the proxy actually being configured.** The Connect card and
  the OAuth docs now appear only when `WSS_PROXY_SECRET` is defined (or an OAuth
  connection already exists, so it can still be disconnected). Previously the
  button could render even when the proxy was disabled, leading to a dead end.
  Added `WSS_Google_OAuth::proxy_enabled()`.
- **Rewrote the "Connect Your Google Account" documentation.** The Docs page now
  leads with a full **Service Account** step-by-step (create project, enable the
  Google Sheets API, create the service account, download the JSON key, paste it,
  and share the Sheet as Editor), with OAuth kept as a clearly-labeled
  alternative. Updated the related troubleshooting entry to cover both methods.
- **Fixed the Save Settings button padding.** Added a proper `.wb-card__footer`
  style (right/bottom padding + top divider) so the buttons no longer sit flush
  against the card edges.

## [1.37.0] - 2026-06-10

### FFL Checkout — Mapbox token "Auto + override"

The FFL Checkout module can now power Mapbox address autocomplete without a
dedicated token: leave the **Mapbox Public Token** field blank and it borrows a
token from the g-FFL Checkout plugin, which is normally active alongside it.

- New `FFL_Checkout_Mapbox::resolve_token()` resolution order:
  1. The admin's **own token** (Settings → Mapbox Public Token) always wins.
  2. Otherwise **borrow from g-FFL Checkout** — posts `{action:get_mapbox_token}`
     to the vendor using the `ffl_api_key_option` key that g-FFL already stores.
     Borrowed tokens are cached in a transient (50 min) so checkout pages don't
     re-fetch on every load.
  3. Otherwise empty — autocomplete simply doesn't load.
- The asset loader and the `ffl_get_mapbox_token` AJAX handler both go through
  the resolver, so borrowing is consistent across paths.
- The settings page marks the token field as optional and shows a live status
  line naming the **active source** (your token / borrowed / none available).
- The g-FFL vendor key is never stored or exposed — only the resolved public
  token reaches the frontend.

### Security — critical & high-severity hardening

A focused security pass across the suite. No schema or settings changes.

- **Loadout — cart price manipulation (CRITICAL).** Per-item discount, bundle
  total, and "bonus" (free) status were read from client-supplied POST data,
  letting a visitor zero-price or deeply discount any product. All pricing is
  now re-derived server-side from stored Loadout config; the bonus line is only
  free when the product matches the tier's configured bonus **and** the
  threshold is met.
- **Updater — package install hardening (HIGH).** Update package URLs are now
  restricted to an allowlist of GitHub hosts (https only), and an optional
  SHA-256 published in the release notes is verified before install. Closes a
  remote-code-execution path if a release or its assets were tampered with.
- **Woo Sheets Sync — credential encryption (HIGH).** Service-account JSON,
  OAuth tokens, and the OAuth proxy payload now use AES-256-CBC **with an
  HMAC-SHA256** (encrypt-then-MAC, constant-time verify). Tampered or
  garbage ciphertext is rejected instead of being returned as "plaintext".
- **Tax Resolver — special-district undercharge (HIGH).** Special-district
  rates (e.g. CO RTD/SCFD) were dropped whenever a positive city rate existed,
  undercharging tax in affected jurisdictions. Special districts are now always
  extracted, independent of city/county base rates.
- **Product Reviews — comment outage (HIGH).** The FFLA review nonce was being
  enforced on *every* comment, breaking native product comments, admin replies,
  and REST submissions. The nonce/honeypot/Turnstile checks now apply only to
  the FFLA review form; `moderate_comments` users are exempt.
- **WooBooster — bundle subset repricing (HIGH).** Adding a subset of a bundle
  could under- or over-charge because pricing was computed on the submitted
  items only. Prices are now computed over the full configured set, required
  items are enforced, and the selected items draw from that result.
- **Loadout — tier-bundle stock (HIGH).** Tier-bundles only reduced stock for
  the representative product, oversold components, and skewed inventory reports.
  Component stock is now decremented on order, restored on cancel, and restocked
  on refund.
- **WooBooster — AI tool fatal (HIGH).** The AI assistant's "get rules" tool
  called a non-existent method (HTTP 500). It now uses `WooBooster_Rule::get_all()`
  and reads conditions/actions from their tables.
- **FFL Checkout — compliance bypass (HIGH).** The FFL dealer selector could be
  suppressed with a client-set cookie. The C&R override now requires
  server-verified license state, not a raw cookie.

## [1.36.0] - 2026-06-07

### Woo Sheets Sync — Fix nightly sync reverting every sale + real-time stock push

**The bug:** The nightly sync ran Sheet→Woo first and the Sheet won on *any*
difference. With no real-time push, an order that reduced Woo stock left the
Sheet showing the old quantity, so the next nightly run saw `Sheet(old) ≠
Woo(reduced)` and pushed Woo back **up** — silently undoing the sale. The engine
could not tell "a human edited the Sheet" from "an order changed Woo".

**Fixed — snapshot-based change detection (scope: stock qty + status only):**
- Added per-variation snapshots `_wss_snap_woo` / `_wss_snap_sheet` recording the
  quantity both sides agreed on at the last sync.
- The nightly sync now resolves direction per snapshots instead of "Sheet always
  wins":
  - Sheet moved & Woo didn't → apply Sheet→Woo.
  - Woo moved & Sheet didn't → push Woo→Sheet (the sale is preserved).
  - Both moved → conflict: **Woo wins** for quantity, logged via `WSS_Logger`.
  - Neither → skip.
  After acting, both snapshots are written to the agreed final value.
- **Migration:** rows with missing snapshots seed both snapshots to current
  values and apply the legacy "Sheet→Woo on diff" behavior for that one row, so
  deploying never drops a pending Sheet edit.
- **Price/sale price/manage_stock stay Sheet-authoritative** exactly as before;
  only stock quantity + status use the new directional logic.

**Added — real-time Woo→Sheet stock push (`WSS_Realtime_Push`):**
- Hooks `woocommerce_reduce_order_stock`, `woocommerce_restore_order_stock`, and
  `woocommerce_restock_refunded_item` so orders, cancels, and refunds mirror the
  new Woo quantity to the Sheet immediately instead of waiting for 02:00.
- Resolves each variation's Sheet row via a persisted `wss_row_map`
  (variation_id → {tab, row}), refreshed by the nightly sync. Verifies the row's
  `variation_id` (column B) before writing; on drift it skips and lets the
  nightly sync reconcile.
- Writes stock qty + status for all of an order's items in **one batched call**,
  deferred to `shutdown` so a slow Sheets API never delays checkout. Updates the
  snapshots after a successful write.
- **Checkout safety:** every entry point is wrapped in try/catch and never
  throws; failures are logged and recovered by the nightly sync.
- **Feedback-loop guard:** `WSS_Sync_Engine::$applying` (exposed via
  `is_applying()`) is set around the engine's Sheet→Woo apply+save; the push
  bails while it is true.
- New **"Real-time stock push"** setting (`realtime_push`, default on) with a
  checkbox on the WSS Settings page; the push is gated on it and on a configured
  Sheet ID.

**Tests:** `tests/unit/StockDirectionTest.php` covers the reconciliation matrix
(T1–T6: realtime reduce, manual Sheet control, refund restore, conflict
resolution, price regression, and no-op/no-loop).

## [1.35.0] - 2026-05-28

### Loadout — Bricks-only; removed the storefront WooCommerce tab + enable toggle

The Loadout surfaces are driven entirely by the Bricks elements now, so the
legacy storefront WooCommerce "Loadout" tab and its **"Enable Loadout Tab"**
checkbox were causing confusion: when the checkbox was unchecked, the Bricks
widget showed no content even though tiers were configured.

**Changed:**
- **Loadout config now resolves whenever a product has a linked global Loadout or per-product custom tiers** — the "Enable Loadout Tab" toggle is no longer consulted. Configure tiers and the Bricks elements render them immediately. This fixes the Bricks Loadout elements rendering empty on configured products.
- **Removed the "Enable Loadout Tab" checkbox** from the product editor's Loadout panel. Help text updated to explain the config is rendered by the Bricks elements.
- **Products list "With/Without loadout" filter** now keys off the actual config (linked Loadout or custom tiers) instead of the removed enable flag.

**Removed:**
- **Storefront WooCommerce Loadout product tab** (`woocommerce_product_tabs` integration) and its renderer class `Loadout_Product_Tab`. Deleted `modules/loadout/includes/class-loadout-product-tab.php`.

**Technical details:**
- `Loadout_Product_Admin::get_product_config()` no longer gates on `META_ENABLE_TAB`; the constant is kept (deprecated) so stored meta references stay resolvable.
- `class-loadout-module.php` no longer requires or initializes `Loadout_Product_Tab`.
- `save_product_meta()` stops reading/writing the `loadout_enable_tab` field.

## [1.34.1] - 2026-05-28

### FFL Dealer Finder — Highlight the selected dealer

**Added:**
- **Selected FFL dealer button is now visually highlighted.** The g-FFL Checkout widget toggles a `selectedFFLDivButton` class on the chosen dealer but ships no distinct styling for it. The Dealer Finder bridge now emits a small style block that highlights the selected dealer using the theme's `--success` token (green border, translucent green background, white text).

**Technical details:**
- `modules/ffl-checkout/includes/class-ffl-checkout-dealer-bridge.php` — new `render_styles()` method outputs the `<style id="ffla-dealer-finder-styles">` block as part of the widget render. Guarded with a static flag so it prints at most once per request even when both the `[ffl_dealer_finder]` shortcode and the Bricks element appear on the same page.

## [1.34.0] - 2026-05-28

### Loadout — Bricks dynamic tag for conditional rendering

**Added:**
- **`{ffla_product_has_loadout}` Bricks dynamic tag** — returns `1` when the current product resolves to a Loadout that would actually render content (linked global Loadout or per-product custom tiers with the loadout tab enabled), empty string otherwise. The tag mirrors the same resolver used by the Loadout elements, so the condition value always matches what the elements would actually render.
- Tag appears in Bricks' dynamic data picker under the **"FFL Funnels"** group, so it's discoverable from any element's Conditions tab, attribute values, or text content.

**Usage in Bricks Conditions tab:**
- Source: `Dynamic data`
- Dynamic data: `{ffla_product_has_loadout}`
- Compare: `==` (or `is not empty`)
- Value: `1`

This lets builders show/hide a Loadout element automatically based on whether the current product actually has loadout content, without chaining multiple post meta checks.

**Technical details:**
- New file: `modules/loadout/frontend/class-loadout-bricks-tags.php` — registers the tag via three Bricks filters: `bricks/dynamic_tags_list` (picker), `bricks/dynamic_data/render_tag` (single tag resolution used by Conditions), and `bricks/dynamic_data/render_content` (inline text substitution).
- `class-loadout-module.php` — boots `Loadout_Bricks_Tags::init()` alongside the existing Bricks element registration.

## [1.33.9] - 2026-05-28

### Loadout — Critical fix: "Added!" button now visible after add-to-cart

**Fixed:**
- **The "Added!" button text was invisible due to WooCommerce replacing the button element** — when we triggered the `added_to_cart` event with the button reference, WooCommerce/Bricks would immediately replace the entire button DOM node with a "View cart" link, destroying the button before the "Added!" text could render. The button classes and styling were applied to a ghost element that no longer existed in the DOM.
- **Solution:** Set the button's `is-added` class, disabled state, and "Added!" text **before** triggering WooCommerce events, and omit the button reference from the `added_to_cart` event to prevent DOM replacement. Button now persists in DOM with all styling and text visible.

**Technical details:**
- `modules/loadout/frontend/js/loadout.js` — restructured the AJAX success handler to apply button state before firing WC events. The button remains in the DOM under full styling control and never gets replaced.

## [1.33.8] - 2026-05-28

### Loadout — Fix invisible "Added!" button label

**Fixed:**
- **"Added!" text was invisible on the green confirmation button** — after a successful add-to-cart from the Loadout widget, the button correctly turned green via the `.is-added` state, but the white label text did not render visibly due to competing CSS rules cascading through theme/builder stylesheets.

**Technical details:**
- `modules/loadout/frontend/css/loadout.css` — strengthened the `.ffla-loadout__add-btn.is-added` rule with `!important` flags on `color: #ffffff`, `opacity: 1`, and `background: var(--ffla-loadout-success)`, plus explicit `visibility: visible` and `text-shadow: none` to defeat any overriding rules.

## [1.33.7] - 2026-05-28

### Loadout — Layout polish, persistent "Added!" state, bundle savings fix

**Added:**
- **Main product card now anchors the Loadout widget on product pages** — when a Loadout element renders inside a per-product context (no explicit global loadout), the first column displays the current product's image, name, and price.

**Changed:**
- **"Added!" button now persists** instead of reverting after 1.5 seconds, so customers can clearly see what they have added until they remove it from the WooCommerce cart.
- **Progress bar removed** from the Loadout widget — it was duplicative with the cart summary and not requested in the final design.

**Fixed:**
- **Cart savings displayed $0 even when discounts had been applied** — the AJAX cart-summary endpoint was reading prices before WooCommerce ran its pricing filters. Now calls `WC()->cart->calculate_totals()` before comparing prices.
- **Tier-bundle line savings were unreadable** — bundle lines store per-item savings inside the `_ffla_tier_bundle_items` cart-item metadata, not on the product object. The summary now reads bundle metadata for accurate aggregated savings.
- **Savings color is now green** (`var(--ffla-loadout-success)`) instead of gold, matching the discount design language.

## [1.33.4] - 2026-05-27

### Loadout — Critical fix for product-page fatal errors

**Fixed:**
- **Loadout element fatal errors on product pages** — Bricks templates saved before v1.33.0 reference the legacy monolithic "loadout" element that was removed in v1.33.0. When Bricks tries to render those templates, the unregistered element name "loadout" (kebab-case) is converted to StudlyCaps ("Loadout") and Bricks attempts to instantiate the same-named PHP class as an Element. Since a `Loadout` data model class exists, Bricks calls element methods (`init()`, `load()`) on the data class instead of an Element class, causing `Call to undefined method Loadout::init()` and related fatals.
- **Solution:** Re-registered a proper `Loadout_Element` class (extends `\Bricks\Element`) with `$name = 'loadout'`. This provides a real Element implementation so saved templates get the correct class, not the data model. The element auto-detects the current product's Loadout configuration and renders the complete widget, or renders nothing if not on a product page. Full backward compatibility with v1.33.0+ templates is maintained.

**Technical details:**
- New file: `modules/loadout/frontend/class-loadout-element.php` — complete Loadout widget element. Rendering is driven through `Loadout_Element_Helpers` (the same shared resolver/renderer used by the composable Tier Tabs element), so it shows the identical tier/products UI: branding header, progress bar, tier navigation, anchor product, recommended products, cart panel, cross-sells, and checkout footer. Auto-detects the current product's linked global Loadout or per-product tiers.
- `class-loadout-module.php` — Bricks element registration now registers `Loadout_Element` first (with a comment explaining the rationale).
- All composable elements (`Loadout_Tier_Tabs_Element`, `Loadout_Progress_Element`, `Loadout_Cart_Mirror_Element`) remain in the global namespace (no namespace declaration) so their unprefixed calls to `Loadout::` and `Loadout_Element_Helpers::` resolve correctly.

## [1.33.3] - 2026-05-27

### Hotfix release — consolidated deployment

Repackaged v1.33.2 fixes (Loadout element + tax resolver) as v1.33.3 to ensure clean production deployment. Includes all fixes from v1.33.2 and v1.33.1.

## [1.33.2] - 2026-05-27

### Loadout — Hotfix for element initialization

**Fixed:**
- **Loadout element fatal error on product pages** — `Loadout::load()` static method was defined with a required `$id` parameter, but Bricks calls it with no arguments during element initialization, causing `ArgumentCountError`. Made the `$id` parameter optional with `null` default.

## [1.33.1] - 2026-05-27

### Tax Resolver — Critical fix for wildly inflated tax rates

**Fixed:**
- **Sub-1% jurisdiction rates were being returned as 50–1000× inflated.** The `to_decimal_rate()` method had a guard condition (`if ($rate > 1)`) that only divided by 100 when rates exceeded 1. This left sub-1% jurisdictions (e.g., 0.5% county, 0.1% SCFD) unscaled, arriving as 50% and 10% respectively. Example: Colorado quote on a $273.65 product returned $640.25 tax (220% rate) instead of $21.89 (8% rate) because Jefferson County (0.5%) was treated as 50% and district rates stacked on top.
- **County and city base rates were double-counted alongside their own itemized districts.** USGeocoder returns `county_tax` as a rolled-up total, then repeats it as the first element in `county_district1_tax`, `county_district2_tax`, etc. The resolver was adding both: base rate + all districts. Fixed by skipping itemization loops when a positive base rate exists.

**Technical details:**
- `to_decimal_rate()` now **always divides by 100** — USGeocoder universally returns percentages (2.9 for 2.9%).
- County and city district loops are now guarded: `if ($is_details && !($rate !== null && $rate > 0))` to skip itemizations when base rate already covers them.

**Verification:** Wheat Ridge, Colorado (Jefferson County, ZIP 80033) now correctly resolves to 8.0% (2.9% state + 0.5% county + 3.5% city + 1.0% RTD + 0.1% SCFD) instead of 220%.

## [1.33.0] - 2026-05-26

### Loadout — focused on single-product use; Tier Tabs now renders products

The Loadout Bricks surface was trimmed to match real-world use (the configurator runs almost entirely on single product pages). **"Loadout: Tier Tabs"** is now the one element you drop into a product template: it auto-detects the current product's loadout and renders the tabs **plus** the per-tier product panels and add buttons in a single element.

**Changed:**
- **"Loadout: Tier Tabs"** now renders the product panels directly below the tabs by default (new "Show products under tabs" control to turn this off). It outputs a `.ffla-loadout` wrapper carrying `data-loadout-id` so add-to-cart resolves the loadout context correctly.
- Shared panel-rendering logic was extracted into `Loadout_Element_Helpers` (`resolve_full_tiers_for_current_context()` + `render_recommended_section()`) so the Tier Tabs element and the native product tab stay in sync; markup is unchanged so existing CSS/JS (tier switching, add-to-cart) still works.

**New:**
- **Loadout filter on the admin Products list** — a "With loadout / Without loadout" dropdown on `edit.php?post_type=product`, filtering by the `_ffla_product_loadout_enable_tab` meta.

**Removed (unused for the single-product flow):**
- The monolithic **"Loadout"** Bricks element, the **"Loadout: Add Item Button"** and **"Loadout: Add Tier Button"** elements, and the Bricks **query-loop / dynamic-data** integration (`Loadout_Bricks`). These existed for hand-built custom layouts and standalone landing pages.
- Kept: **"Loadout: Tier Tabs"**, **"Loadout: Progress Bar"**, **"Loadout: Cart Mirror"**, the automatic native WooCommerce **product "Loadout" tab**, and the `[loadout]` shortcode (for the occasional standalone landing page).

### Tax Resolver — single checkout tax line + rate-source selector

**Changed:**
- **Checkout now shows a single "Sales Tax" line.** The resolver still computes the full state/county/city/special-district breakdown (and stores it on the order via `_ffla_tax_quote` for auditing), but the jurisdictions are summed into one combined WooCommerce rate instead of one line per jurisdiction.

**New:**
- **"Tax rate source" setting** — choose where rates come from: **Automatic** (per-state best source, current behavior), **Google Sheet ZIP dataset** (fully local), or **USGeocoder API** (live address-level). `Tax_Resolver_Router::set_forced_source()` honors the choice and falls back to automatic routing when the selected source doesn't cover a state. Changing the source flushes the address cache.

### Woo Sheets Sync — Settings simplified to the service-account path

Following the v1.32.0 service-account release, the WSS Settings page now leads with the service account as the single connection method for client sites.

**Changed:**
- Removed the "Connect with Google" OAuth button/card from the Settings page. The OAuth code path remains intact as an internal fallback, but clients no longer see two competing connection options.
- The service-account card now shows a clear step-by-step guide for sharing the Google Sheet with the service-account email (open sheet → Share → paste the email → set Editor → uncheck "Notify people" → Share), with the email displayed prominently for copy/paste.

## [1.32.0] - 2026-05-22

### Woo Sheets Sync — Service Account authentication (no more monthly re-auth)

Added a **Google service account** auth path alongside the existing proxy-based OAuth flow. Service accounts use the server-to-server JWT bearer grant, so there is **no OAuth consent screen, no refresh-token expiry, and no proxy dependency** — the #1 cause of syncs silently breaking on a recurring basis (Google expires refresh tokens every 7 days while an OAuth app is in "Testing" status). Connect once, share the sheet with the service-account email, and it keeps working.

**New:**
- `includes/interface-wss-token-provider.php` — `WSS_Token_Provider` contract (`get_access_token()`, `is_connected()`, `get_user_email()`). `WSS_Google_OAuth` now implements it.
- `includes/class-wss-google-service-account.php` — `WSS_Google_Service_Account`: mints access tokens via the RS256 JWT bearer flow, caches them in a transient until just before expiry, and validates pasted keys. Reads credentials from (in order) the `WSS_SERVICE_ACCOUNT_JSON` constant, the `WSS_SERVICE_ACCOUNT_FILE` path, or the encrypted `wss_settings['service_account_json']` option.
- `includes/class-wss-auth.php` — `WSS_Auth::get_provider()` returns the service account when one is configured (or forced via constant) and falls back to OAuth otherwise.
- `includes/class-wss-crypto.php` — `WSS_Crypto` AES-256-CBC helper (AUTH_KEY-derived key, compatible with the OAuth class) for at-rest key storage.

**Changed:**
- `WSS_Google_Sheets` now type-hints `WSS_Token_Provider` instead of the concrete OAuth class — sync logic is unchanged.
- `WSS_Cron`, `WSS_Sync_Job`, and the dashboard tab-delete path resolve their provider through `WSS_Auth::get_provider()`, so a configured service account drives scheduled, background, and manual syncs.
- **Settings page:** new "Authentication — Service Account (Recommended)" card to paste the JSON key (stored encrypted, never echoed back), see the service-account email to share the sheet with, or remove it to revert to OAuth.
- `uninstall.php` clears the `wss_sa_access_token` transient.

**Upgrade safety:** existing OAuth connections are untouched and remain the default until a service account is saved.

## [1.31.0] - 2026-05-18

### Removed — Doofinder Sync addon and all Doofinder integration

The **Doofinder Sync** addon has been fully removed from the plugin, along with the Wishlist module's Doofinder search-layer integration. The plugin no longer ships, registers, or references any Doofinder functionality.

**Deleted:**
- `modules/doofinder-sync/` — the entire Doofinder Sync module (entry class, includes, admin, assets)
- `modules/wishlist/integrations/class-wishlist-doofinder.php` — the Wishlist→Doofinder search-layer compatibility class

**Core plugin (`ffl-funnels-addons.php`):**
- Removed the `Doofinder_Module` include and registration
- Removed the `DSYNC_PREFIX` / `DSYNC_PLUGIN_BASENAME` / `DSYNC_PLUGIN_SLUG` compat-constant block

**Wishlist module:**
- Removed Doofinder integration loading from `load_integrations()` (Bricks + SnapFind remain)
- Removed the "Doofinder Integration" admin card (the Layer-Template HTML snippet + copy button)
- Removed the `df:layer:render` event listener and the now-orphaned `updateShadowRoots()` from the frontend JS (generic shadow-DOM button syncing for SnapFind is retained)
- Removed the `.wbw-doofinder-btn` CSS rules
- Updated the module description to drop "Doofinder"

**Supporting files:**
- `includes/class-ffla-conflict-checker.php` — dropped the `doofinder-sync/doofinder-sync.php` conflict entry
- `includes/class-ffla-updater.php` — refreshed the plugin-info description
- `includes/class-ffla-module.php` — updated doc-comment examples
- `README.md` — removed the Doofinder Sync section and the Wishlist Doofinder bullet; renumbered subsequent module sections
- `uninstall.php` — converted the conditional Doofinder cleanup into an **unconditional legacy purge** of `dsync_settings` / `dsync_layer_hash`, so installs that previously ran the addon don't leave orphaned options behind on uninstall

**Upgrade safety:** Sites that had `doofinder-sync` in their saved active-modules list are unaffected — `FFLA_Module_Registry::get_active()` ignores module IDs that are no longer registered, so the stale entry is silently dropped with no errors.

## [1.30.2] - 2026-05-18

### Tax Rates — USGeocoder parser now uses the documented field schema

Audited our resolver against the official USGeocoder API Integration Guide (v17.0825) and replaced fuzzy keyword matching with explicit field mappings. The parser previously walked the response tree looking for any node with a `*rate*` / `*tax*` key, which was the root cause of the v1.30.1 double-count bug (summary AND details rows both got collected).

**Now using the documented schema:**

The response wraps everything under `usgeocoder.*`. The sales-tax payload lives in two sibling modules:

- `totalcollection_tax_summary` + `totalcollection_tax_details` (`t_tax_*` field prefix) — what your current plan returns
- `mandatorycollection_tax_summary` + `mandatorycollection_tax_details` (`m_tax_*` field prefix) — available on full plans

The resolver now:

1. **Honors `usgeocoder.request_status.request_status_code.value`** — if USGeocoder returned `Denied` / `Invalid` / `Error` / `NoMatch` with HTTP 200, the resolver returns a clean error result instead of trying to scrape rates from an empty payload. Status string is captured in `trace.requestStatus`.
2. **Prefers `totalcollection_tax_details` over `_summary`** (when both exist) since details includes district breakdowns. Falls back to `_summary` if details isn't included. Falls back again to `mandatorycollection_*` if neither Total Collection variant is present.
3. **Explicit field extraction** instead of fuzzy walks:
    - State: `t_tax_state_tax` + `t_tax_state_jurisction_name` (note vendor typo in field name)
    - County: `t_tax_county_tax` + `t_tax_county_jurisdiction_name`
    - City: `t_tax_city_tax` + `t_tax_city_jurisdiction_name`
    - County districts 1..N: `t_tax_county_district{N}_tax` + `t_tax_county_district{N}_name`
    - City districts 1..N: `t_tax_city_district{N}_tax` + `t_tax_city_district{N}_name`
    - Special districts 1..N: `t_tax_special_district{N}_tax` + `t_tax_special_district{N}_name`
4. **Skips non-numeric rate values** like `"Collections Not Required"` (mandatory-collection sentinel for jurisdictions with no obligation) by requiring at least one digit in the raw field.
5. **Captures `t_tax_code` and `t_tax_incorporated_city` to the audit trace** so the order admin / audit log shows the vendor's state-specific tax code and incorporated-city designation.
6. **Bumps confidence from `MEDIUM` to `HIGH`** when the explicit parser finds known fields — we're no longer guessing at the response shape.
7. **`extract_total_rate()` now reads `t_tax_total_tax` / `m_tax_total_tax` directly** instead of pattern-matching for total-like keys.

The old fuzzy parser is kept as a fallback for response shapes that don't match the documented schema (e.g. if USGeocoder ever returns a payload without the `usgeocoder.*` wrapper).

**Result for Santa Cruz, CA example from the docs:** state CA 7.250%, county Santa Cruz 1.250%, city Santa Cruz 0.750%, plus 3 county districts (0.250% + 0.500% + 0.500%) and 2 city districts (0.500% + 0.250%) — total 9.250% with proper jurisdiction names and types. Previously this showed as 2 rows of "USGeocoder Detail / SPECIAL" summing to ~18.5%.

## [1.30.1] - 2026-05-18

### Tax Rates — Fix double-counting in USGeocoder breakdown parser

The Lookup tab was showing the total tax rate **doubled** — for an address that should have returned ~10%, the engine displayed 20.00% as two breakdown rows of 10.0000% each, both labeled "USGeocoder Detail".

**Root cause:** `USGeocoder_API_Resolver::collect_arrays_with_rate()` walked the response tree and added every node that had a rate-like key (`*rate*` / `*tax*`) to the candidate list — **including parent nodes whose children also matched**. USGeocoder returns both a summary (`total_sales_tax_rate`) and itemized details nested below it, so the parser collected both depths and summed them.

**Fix:**

1. **Depth-first preference.** `collect_arrays_with_rate()` now recurses into descendants first. If any descendant returns a row, those are used (they're the more specific detail rows) and the current node is skipped. The current node is only included when no descendant qualifies — eliminating summary+detail double-counting at the source.

2. **Defensive dedupe in `extract_breakdown_items()`.** Rows are now de-duplicated by `(jurisdiction lowercased | rate to 6dp)`. If the JSON shape ever changes and a row gets collected at two depths anyway, only one copy makes it into the breakdown.

The "USGeocoder Detail" generic fallback label also tells us the rate is being pulled from a node that has no jurisdiction name field — which means we're still parsing the wrong level for naming. The proper fix is to write explicit field mappings against the real response shape; share one successful JSON response from the dashboard and that landing will be a one-commit follow-up.

## [1.30.0] - 2026-05-15

### Loadout — Composable elements auto-detect the current product's loadout + full color tokenization

**Auto-detection in composable Bricks elements.** Loadout: Tier Tabs, Loadout: Progress Bar, and Loadout: Cart Mirror now resolve which loadout to bind to automatically — no more manually picking from the dropdown each time you drop them on a product page. The dropdown still works for explicit overrides, but the first option is now **"— Auto-detect from current product —"** and that's what gets used when left blank.

Resolution priority (shared across all three elements via new `Loadout_Element_Helpers::resolve_tiers_for_current_context()`):

1. Explicit loadout picked from the dropdown
2. Current Bricks Query Loop's Loadout/Tier object (so you can nest them inside Loadout loops)
3. Current product page → linked global Loadout (set via the product editor's Loadout tab)
4. Current product page → per-product custom tiers (also from the product editor's Loadout tab)

Result: drop a **Loadout: Tier Tabs** element on a single-product template, configure the product's Loadout settings normally, and the tabs render automatically with the correct tier names/slugs/IDs — including for per-product custom tiers where there's no global Loadout to reference. Same for Progress Bar (gets `data-loadout-id` / `data-product-loadout-id` for cart-summary AJAX) and Cart Mirror (auto-filters to the current product's loadout).

The `data-product-loadout-id` attribute on the root of these elements lets the frontend JS pass the right context when calling the cart-summary endpoint, so progress-bar fills correctly for per-product setups too.

**Full color tokenization for plugin scalability.** Every hardcoded brand color in the Loadout frontend now reads from site CSS custom properties with safe fallbacks — so a single design-system update at `:root` retheme the entire loadout UI:

- `--primary` (accent / "Main" tag / active tier underline) — fallback `#d4a017` gold
- `--success` (savings / total savings) — fallback `#2e7d32` green
- `--danger` (discount badge in product tab / OOS) — fallback `#e91e63`
- `--warning` / `--warning-bg` (set-discount callout in product tab) — fallback `#f9a825` / `#fff8e1`
- `--bg`, `--fg`, `--muted`, `--card`, `--border` (widget background, text, dim text, panel bg, dividers)

Translucent accent backgrounds (perks panel, bonus panel) now use `color-mix(in srgb, var(--primary) 10%, transparent)` so the tint automatically derives from whatever primary color the site has set. Hex fallbacks are provided immediately before each `color-mix` declaration for older browsers.

No schema, behavior, or data changes. Pure UX/scalability improvements.

## [1.29.3] - 2026-05-15

### Loadout — Cart actually updates after add (no more page-refresh needed)

The AJAX add flows (`loadout_add_item` and `loadout_add_tier`) were not returning WooCommerce cart fragments, so the mini-cart widget and any cart-related UI never knew to refresh. On the cart page itself, fragments don't help either — that page requires a reload to show new items in the cart table.

**Server side:**

- New `Loadout_Cart::build_cart_response()` helper that calls `WC()->cart->calculate_totals()`, ensures cart cookies are set, renders the standard mini-cart template, runs the `woocommerce_add_to_cart_fragments` filter, and returns the standard payload (`fragments`, `cart_hash`, `cart_count`, `cart_total`, `cart_url`).
- All three AJAX endpoints (`ajax_add_item`, `ajax_add_tier`, `ajax_get_cart_summary`) now return this payload — same shape WC's own AJAX add-to-cart returns. Result: mini-cart widgets, cart counters, and any `wc_cart_fragments_params`-aware theme/plugin auto-update.

**Client side:**

- New `addToCart()` flow detects whether we're on the cart/checkout page (by `body.woocommerce-cart` / `body.woocommerce-checkout` classes, the cart-form selector, or by comparing the path against `loadoutFrontend.cartUrl`). If yes, it reloads the page — fragments can't update the cart table itself, so a reload is the only reliable way to show the new line.
- If we're NOT on cart/checkout, the JS:
  - Writes the new fragments to `sessionStorage` (the WC Cart Fragments cache used to persist cart UI across page navigations)
  - Manually `.replaceWith()` each fragment selector returned by the server — so mini-cart updates even if the theme isn't using `wc-cart-fragments.js`
  - Fires `wc_fragments_refreshed`, `added_to_cart`, and `wc_fragment_refresh` events for any other plugins/themes hooked in

Result: after clicking ADD (single item or entire tier), the cart visibly updates without a manual refresh.

## [1.29.2] - 2026-05-15

### Loadout — Use site CSS variables for the "Main" tag and savings colors

The bundle "Includes:" rendering hardcoded brand colors (`#d4a017` gold for the Main tag, `#2e7d32` green for savings). Swapped to site-defined CSS custom properties so the colors automatically match each site's design system:

- **Main tag background:** `var(--primary, #d4a017)` — uses the site's primary color, fallback to gold
- **Per-line "Save $X.XX" text:** `var(--success, #2e7d32)` — uses the site's success/positive color, fallback to green
- **"Total Loadout Savings" footer text:** `var(--success, #2e7d32)`

Sites that define `--primary` and `--success` at the `:root` (or any ancestor of the cart) get a perfectly themed bundle line. Sites that don't define them fall back to the previous defaults — no breakage.

The "Main" tag also now uses white text (`#fff`) instead of the gold-on-tinted-gold combo, since the background now varies per site.

## [1.29.1] - 2026-05-15

### Loadout — Richer "Includes:" rendering in cart (links, prices, per-line savings, total savings)

The bundle line's `Includes:` sub-list in the cart was previously plain product names. It now shows, for each contained product:

- **Product name as a clickable link** to the product page
- **Quantity** badge when > 1 (`× 2`)
- **"Main" tag** on the anchor product so the customer can see at a glance which is the hero item vs. the accessories
- **Original price** with strikethrough when discounted
- **Final price** (after all loadout discounts applied) in bold
- **Per-line "Save $X.XX"** badge in green showing how much the loadout saved them on that specific line

Plus a **"Total Loadout Savings: $X.XX"** footer below the list summing all per-line savings — so the customer immediately sees the dollar value of the loadout discount on this bundle line.

Layout is a flexbox row per item so it stays readable on dark/light themes. Colors use opacity-based dimming for strikethrough and an accessible green (`#2e7d32`) for savings — no hardcoded background that would clash with the theme.

Plain-text fallback (used by emails and order line item meta) still uses the comma-separated `Name × Qty — $price` format so it renders cleanly when HTML is stripped.

## [1.29.0] - 2026-05-15

### Loadout — "Add Entire Tier" now adds as a single inseparable bundle line (+ includes the anchor)

The **ADD ENTIRE TIER / ADD CART** button now behaves like a WooBooster Bundle:

- Adds **one synthetic cart line** representing the whole tier — instead of N separate cart lines
- **The anchor / main product is automatically included** in that line (the rifle on a product page tab, or the loadout's configured anchor product in the standalone widget)
- All discounts (per-item, accessory, set) are pre-applied; the line price is the final total
- Removing the line removes the entire tier-bundle in one click — customers can't accidentally break the set apart
- Cart shows "Includes: Daniel Defense V7, EOTech HWS, Magpul Sling × 1..." sub-list under the line
- Same "Includes:" appears in the order line item meta (admin order view + customer emails)

**Why:** the user requested that ADD ENTIRE TIER mirrors Bundle behavior so the discount can be applied as one atomic operation with no ambiguity about which items the discount belongs to, no orphaned items, and no risk of partial-set state.

**Individual ADD buttons are unchanged** — they still add per-item cart lines so customers can mix and match. Only the master ADD ENTIRE TIER action uses the new bundle behavior.

**Implementation:**

- New cart-item meta: `_ffla_tier_bundle` (flag), `_ffla_tier_bundle_items` (composition), `_ffla_tier_bundle_total` (price), `_ffla_tier_bundle_hash` (unique key so two bundles never merge)
- `Loadout_Cart::ajax_add_tier()` rewritten to:
  - Resolve anchor (widget = `Loadout::get_anchor_product_id()`, product_tab = the current product)
  - Build the bundle items list (anchor first as representative, then tier items at configured qty, skipping anchor duplication)
  - Pre-compute the total with per-item + accessory + set discount baked in (capped at 100% per line; anchor itself is not discounted by accessory/set)
  - Add one cart line with bundle meta + unique hash
- `apply_loadout_pricing()` overrides the line price to the pre-computed total when `META_TIER_BUNDLE` is set
- `display_cart_item_meta()` renders a styled "Includes:" list (HTML for cart display, plain comma list for emails)
- Order line item save captures the full bundle composition + a human-readable "Includes" meta

Works for both global Loadout tiers and per-product custom tiers. No schema migration needed — bundle meta is cart/order-side only.

## [1.28.2] - 2026-05-15

### Loadout — Self-service admin: collapsible "How Loadouts work" intro + per-field descriptions

Both the global Loadout edit form and the per-product Loadout metabox now include enough inline help that a non-technical client can configure tiers without external documentation.

**New collapsible "How Loadouts work" overview** at the top of both forms covers, in plain language:

- What a tier is and what each one shows
- What **Accessory Discount %** does vs. **Set Discount %**
- How **Perk Threshold + Perks + Bonus** gamification works (and what happens if you set the threshold to 0)
- What the **Anchor Product** is
- What **Cross-Sells** are for
- The "leave fields blank to skip the feature" rule

**Per-field descriptions on every input** (global form `<p class="description">`, per-product metabox `<span class="loadout-help">` for compact grids):

- Name, Status, Headline, Subheadline
- Hero Image, Brand Logo, Anchor Product
- Tier Name, Accessory Discount %, Set Discount %, Perk Threshold (clarifies "0 = always unlocked, gamification disabled")
- Perks (clarifies they're display-only)
- Bonus Product, Bonus Label, Bonus Display Value (clarifies the customer is still charged $0; display value is cosmetic)
- "Enable Loadout Tab" and "Link to Global Loadout" toggles in the product editor

Pure content/UX additions — no schema, behavior, or data changes.

## [1.28.1] - 2026-05-15

### Loadout — Show stock status in admin item rows

Per the previous request, "quantity" actually meant **stock**. The admin product picker now surfaces stock alongside price.

- **Search dropdown results** show each product's current stock with a colored chip: green "X in stock" (managed-stock products), yellow "X in stock" when ≤5, "In stock" (untracked), red "Out of stock", or blue "On backorder".
- **Selected-product chip** (the one that appears next to the chosen product in the admin row) now shows the same stock chip beside the price chip.
- Pre-existing items render with both price and stock chips on form load — so reopening a saved loadout immediately shows you whether each item is still in stock.

Applies to:
- Global Loadout edit form: tier items, bonus product
- Per-product Loadout metabox in the WooCommerce product editor: tier items, bonus product
- AJAX search response: new `stock_status`, `stock_quantity`, `manages_stock`, `stock_html` fields

Shared helper `Loadout_Ajax::format_stock_html($product)` keeps the chip markup consistent across the AJAX response and PHP renderers.

## [1.28.0] - 2026-05-15

### Loadout — Per-product config feature parity with global + price/qty visibility

**Per-product Loadout config now exposes every field the global Loadout admin form has.** Previously it only had Tier Name, Set Discount, Product, Qty, and Discount %. The product editor metabox now also includes:

- **Accessory Discount %** — applied per-item on top of the per-item discount
- **Perk Threshold** — number of items needed to unlock perks/bonus
- **Perks** — multi-line textarea, one perk per line
- **Bonus Product** — picker (uses the same OOS-filtered product search)
- **Bonus Label** — display text, e.g. "FREE Kinetic Armory"
- **Bonus Display Value** — cosmetic "valued at $X" amount
- **Pre-checked** — toggle on each item to flag it as required/selected by default

All persist to `_ffla_product_loadout_tiers` post meta (existing key, expanded JSON schema with new fields). Existing per-product configs continue to load — missing fields default cleanly.

**Product/qty/price visibility in admin item rows.**

- When you select a product from the search dropdown, its **price** is now shown in the dropdown result and again as a chip next to the chosen product (so you can immediately verify which product is configured).
- The price chip appears in both the **global Loadout edit form** and the **per-product Loadout metabox**.
- Pre-existing items now re-render with the price chip on form load.
- Product-display markup uses two spans (`.loadout-product-name` and `.loadout-product-price`) so each can be styled independently.

**Product tab frontend updated** to render the new fields:

- Combined per-item + accessory discount is now displayed (e.g., a 5% item discount in a tier with 10% accessory discount shows "15% OFF" and the matching final price).
- Item quantity shows next to product name (`Item Name ×2`).
- Perks list and bonus item block now render below the tier items in the product tab (same UI affordance as the standalone widget).
- Threshold attribute is now exposed on the panel for future progress-bar integration.

**Known follow-up** (not in this release): cart-side application of the per-product custom-tier accessory discount and threshold-based bonus auto-add. Currently only the global tier path applies these in the cart; product-tab custom tiers display perks/bonus but the bonus product isn't auto-added at threshold yet. Will be addressed in a v1.28.x patch.

## [1.27.4] - 2026-05-15

### Loadout — Fix "Class Loadout_Product_Admin not found" frontend fatal

Patches a critical fatal triggered on **every WooCommerce product page render** since v1.26.0:

```
PHP Fatal error: Uncaught Error: Class "Loadout_Product_Admin" not found
in .../modules/loadout/includes/class-loadout-product-tab.php:21
```

**Root cause:** `Loadout_Product_Tab::add_loadout_tab()` (hooked to `woocommerce_product_tabs`, runs on every frontend product page) calls `Loadout_Product_Admin::get_product_config()` to decide whether to render the Loadout tab. But the `class-loadout-product-admin.php` file was only required inside an `is_admin()` guard in `Loadout_Module::boot()` — so the class doesn't exist on the frontend, and calling its static method fatals.

**Fix:** Moved the `require_once 'admin/class-loadout-product-admin.php'` outside the `is_admin()` block. The class is now always available (its definition has no side effects), but instantiation still only happens in admin. The static `get_product_config()` helper is now reachable from frontend code.

Pure load-order fix. No behavior, schema, or data changes.

## [1.27.3] - 2026-05-15

### Loadout — Product editor save flow fixes

Three related bugs were preventing the per-product Loadout configuration from saving correctly when clicking **Update product**.

**1. Wrong tier index on dynamically-added tier "+ Add Item" buttons.** When a user clicked "+ Add Tier", the JS only replaced the form-name placeholder `product_tiers[0]` but left `data-tier-index="0"` and `data-index="0"` baked in from the template. Items added to the new tier were therefore submitted under tier 0's name array (`product_tiers[0][items][N]`), overwriting tier 0's items and silently dropping the new tier's items.

   - JS now replaces `product_tiers[0]`, `data-tier-index="0"`, AND `data-index="0"` when cloning the tier template

**2. Tiers with empty names were silently discarded.** The save loop did `if (empty($name)) continue;` and skipped entire tiers, including their items, even if items were valid. So a tier with products but no typed name vanished on save.

   - Save logic now keeps a tier as long as it has a name OR items
   - Tiers with items but no name auto-fall back to "Tier N" so the data persists and the user can rename later
   - Truly blank rows (no name AND no items) are still skipped

**3. Save handler could nuke data on programmatic product saves.** `woocommerce_process_product_meta` also fires from REST API calls, `wc_update_product()`, etc., where `$_POST` is empty. The previous handler ran anyway and called `delete_post_meta` on the custom-tiers key, wiping configured loadouts.

   - Handler now early-returns when none of `loadout_enable_tab`, `loadout_link`, or `product_tiers` are present in `$_POST`

**Bonus:** added a `_ffla_loadout_last_save` post meta breadcrumb (timestamp) plus a `WP_DEBUG`-gated `error_log` line so future "did the save fire?" questions can be answered by checking the post meta or the PHP error log.

## [1.27.2] - 2026-05-15

### Loadout — Fix fatal error from Bricks integration filter signatures

Critical patch fixing a `TypeError: trim(): Argument #1 ($string) must be of type string, array given` fatal in `class-loadout-bricks.php:232` that brought down the entire site whenever a Bricks page rendered.

**Root cause:** Two filter callbacks had wrong signatures.

1. **`bricks/dynamic_data/render_tag`** — Bricks calls this with `($value, $tag, $post_id, $context)`. Our callback only declared 3 args and treated the first arg as `$tag`, but it's actually `$value` (which can be a string, an array, or other types depending on what other plugins return). Calling `trim()` on an array threw the fatal.

   - Fixed signature to `($value, $tag, $post_id, $context)` with 4-arg filter registration
   - Added strict type check: only process when `$tag` is a string starting with `{loadout_`
   - Returns the original `$value` (preserves any other plugin's value) when the tag isn't ours

2. **`bricks/query/loop_object`, `bricks/query/loop_object_id`, `bricks/query/after_loop`** — `$query_obj` is sometimes passed as a string (e.g. from older Bricks versions or certain code paths). Accessing `->object_type` on a string produced a PHP warning.

   - Added `is_object($query_obj) && isset($query_obj->object_type)` guards in `run_query()`, `set_loop_object()`, `set_loop_object_id()`, and `after_loop()`
   - All four handlers now silently pass through when `$query_obj` isn't the expected object shape

3. **`bricks/dynamic_data/render_content`** — added defensive type check and explicit `(string)` cast on resolved tag values to prevent similar issues with non-string content.

No behavior, schema, or data changes — purely defensive patches against Bricks API variance.

## [1.27.1] - 2026-05-15

### Loadout — Fix product editor metabox layout

The per-product Loadout configuration metabox in the WooCommerce product editor was being broken by WooCommerce's `.woocommerce_options_panel` admin CSS — labels were being floated to a fixed 150px width, hiding the Tier Name input entirely and causing "Discount %" text to overlap the input field.

- Restructured tier and item rows from inline `<p><label>` markup to explicit `<div class="loadout-field">` blocks with a deterministic CSS Grid layout.
- Added scoped CSS overrides under `#loadout_product_data` that neutralize WC's float/width rules on labels, inputs, and `<p>` tags inside our metabox.
- Tier row now shows a 2-column grid (Tier Name + Set Discount %).
- Item row uses a 4-column grid (Product search + Qty + Discount % + Remove), collapsing to 2 columns on mobile.
- Product search results dropdown is now absolutely positioned with proper z-index so it doesn't push other content around.

Pure styling/markup fix — no behavior, schema, or data changes.

## [1.27.0] - 2026-05-15

### Loadout — Bricks Query Loop + Composable Elements

The Loadout module now exposes its data through Bricks Builder's native Query Loop system and Dynamic Data tags, so you can lay out the entire UI yourself using Containers, Nestable Tabs, Loops, etc. — no need to use the monolithic widget if you want fine-grained control.

**New Bricks Query Types** (available in the Query Loop dropdown):
- **Loadouts** — iterates over all active loadouts
- **Loadout Tiers** — iterates over tiers of a chosen (or inherited) loadout
- **Loadout Tier Items** — iterates over items of a chosen (or inherited) tier
- **Loadout Cross-Sells** — iterates over cross-sell tiles

Nested loops automatically inherit context: drop a `Loadout Tier Items` loop inside a `Loadout Tiers` loop and it will iterate the current tier's items.

**New Dynamic Data Tags** (use inside text, headings, image, button URL, custom HTML, etc.):
- Loadout: `{loadout_name}`, `{loadout_headline}`, `{loadout_subheadline}`, `{loadout_hero_image}`, `{loadout_brand_logo}`, `{loadout_anchor_name}`, `{loadout_anchor_price}`
- Tier: `{loadout_tier_name}`, `{loadout_tier_slug}`, `{loadout_tier_accessory_discount}`, `{loadout_tier_set_discount}`, `{loadout_tier_threshold}`, `{loadout_tier_bonus_label}`, `{loadout_tier_bonus_value}`, `{loadout_tier_perks}`
- Item: `{loadout_item_product_name}`, `{loadout_item_product_image}`, `{loadout_item_product_thumb}`, `{loadout_item_quantity}`, `{loadout_item_discount}`, `{loadout_item_regular_price}`, `{loadout_item_final_price}`, `{loadout_item_savings}`, `{loadout_item_in_stock}`
- Cross-sell: `{loadout_cross_sell_label}`, `{loadout_cross_sell_image}`, `{loadout_cross_sell_link}`

**New Composable Bricks Elements:**
- **Loadout: Add Item Button** — auto-binds to the current item in a Tier Items loop; carries product/tier/loadout data attributes so the existing AJAX endpoints handle the rest
- **Loadout: Add Tier Button** — auto-binds to the current tier in a Tiers loop; the "ADD CART" master button
- **Loadout: Tier Tabs** — standalone tier navigation that controls all panels (matched by `data-tier-slug`) globally on the page
- **Loadout: Progress Bar** — standalone progress bar that fills based on active tier's items in cart
- **Loadout: Cart Mirror** — live cart summary, optionally filtered by loadout

**JS rewrite:**
The frontend JS is now decoupled from a single root container. Tier tab clicks switch panels globally by `data-tier-slug`, cart summaries refresh across all instances on the page, and add buttons read data attributes directly so they work in any context (inside Bricks Nestable Tabs, Query Loops, or anywhere else).

The original monolithic **Loadout** element from v1.26.0 still works unchanged — this release is purely additive.

## [1.26.0] - 2026-05-15

### New Module — Loadout: Tier-Based Product Configurator

A new **Loadout** addon module that complements the existing Bundles feature with a fundamentally different cart model: per-item add-to-cart with gamified perks, tier-based discounts, and bonus items.

**Two complementary surfaces:**

1. **Standalone Widget** (Bricks Builder element + shortcode)
   - "Build Your Loadout" configurator with hero product + tier tabs (e.g., Essential / Performance / Elite)
   - Per-tier recommended items list with individual ADD buttons and master ADD CART button
   - Live cart mirror panel showing items, savings, totals
   - Bundle & Save progress bar that fills as items are added
   - Perks unlock at tier threshold (e.g., "Add 3 items to unlock 10% off accessories")
   - Bonus product auto-adds as $0 line when threshold met; auto-removes when dropped
   - "Complete Your Loadout" cross-sell tiles section
   - Gold-on-dark aesthetic matching the mockup
   - Customizable accent color and panel visibility via Bricks controls

2. **Product-level Loadout Tab** (WooCommerce product editor)
   - New "Loadout" tab in the product data panel
   - Two configuration modes:
     - **Link to Global Loadout**: dropdown reuses an existing Loadout config
     - **Per-Product Config**: inline tier/item repeater stored as post meta (no global Loadout needed)
   - Frontend renders a tab on the product page with tier switcher and per-item ADD buttons
   - **Set discount** applies when the customer adds the entire tier together; reverts if any item is removed

**Schema** (4 new tables, migration version `FFLA_LOADOUT_DB_VERSION = 1.0.0`):
- `wp_ffla_loadouts` — main loadout configs (name, headlines, branding, anchor product)
- `wp_ffla_loadout_tiers` — tiers per loadout (discount %, set discount %, perks JSON, bonus, threshold)
- `wp_ffla_loadout_tier_items` — products per tier (qty, per-item discount, required flag)
- `wp_ffla_loadout_cross_sells` — cross-sell tiles (label, image, link type/value)

**Cart Integration:**
- Each loadout item is its own WC cart line (unlike Bundles' synthetic single line); customers can remove individual items
- Cart-item meta preserves loadout/tier/source context across session and into order line items
- Per-item discount + tier accessory discount combine additively (capped at 100%)
- For product tab: set discount applies when ALL tier items are present in cart
- Bonus product (free gift) auto-managed based on widget item count vs. threshold
- AJAX endpoints: `loadout_add_item`, `loadout_add_tier`, `loadout_get_cart_summary`

**Admin:**
- New "Loadouts" menu page at `/wp-admin/admin.php?page=ffla-loadouts`
- List table with bulk actions (delete, activate, deactivate)
- Edit form with collapsible sections (basic info, branding, anchor, tiers repeater, cross-sells repeater)
- Reuses image picker pattern from v1.25.0 bundle work
- Reuses OOS-filtered product search pattern from v1.25.1
- Each tier has nested repeater for items, perks chip input, bonus product picker

**Architecture:**
- New standalone module `modules/loadout/` extending `FFLA_Module` (independent activation)
- Models with transaction-safe CRUD (`Loadout`, `Loadout_Tier`, `Loadout_Tier_Item`, `Loadout_Cross_Sell`)
- Bricks element class `Loadout_Element` extending `\Bricks\Element`
- Plain `[loadout id="X"]` shortcode for non-Bricks embedding

## [1.25.1] - 2026-05-15

### WooBooster — Out-of-stock products hidden from bundle picker

- The product search on the bundle admin form now filters out products with stock status `outofstock`. You can't sell a bundle that contains something not in the warehouse.
- Rule targeting (conditions / actions) is unaffected and still sees the full catalog — rules may legitimately match OOS items.
- Implemented via a new `context` parameter on the shared `woobooster_search_products` AJAX endpoint (`context=bundle` ⇒ adds `_stock_status != outofstock` meta query).

## [1.25.0] - 2026-05-15

### WooBooster — Bundle image & better "Includes" layout in cart

**Bundle Image**
- Each bundle now supports an optional **image** (managed via the WordPress media library) that replaces the representative product's thumbnail in the cart and checkout. Helpful for showing a custom hero / lifestyle shot for the bundle instead of whatever happened to be the first product.
- Admin: new "Bundle Image" field on the bundle form with the standard WP media picker (select + remove). Empty = use the first product's thumbnail (existing behavior).
- Schema: `image_id bigint(20) NULL` added to `wp_woobooster_bundles`. Safe migration in `WOOBOOSTER_DB_VERSION` 1.10.0 with INFORMATION_SCHEMA check.
- Cart: new `woocommerce_cart_item_thumbnail` filter swaps the line image when `image_id` is set; falls back gracefully when not.

**"Includes" list now visually separated**
- Replaced the `<br>`-joined inline list under bundle cart items with a styled `<ul>`: each contained product sits on its own row with 4px padding and a faint bottom border, so a bundle of 3-4 products is no longer a wall of text.
- The plain-text `value` (used by emails / order details that strip HTML) remains comma-separated for readability there.

## [1.24.0] - 2026-05-15

### Full plugin audit & critical fixes

A comprehensive multi-module audit was performed across all 7 addons. Most modules were found stable. Critical and high-severity issues were fixed in `product-reviews` and `ffl-checkout`. The unreleased v1.23.0 work (bundle pricing, Bricks customization, homepage support, single cart item model) is included here.

**Product Reviews — Critical Fixes**
- **Fixed TOCTOU race in helpful-votes counter** (`class-product-reviews-ajax.php`). The previous read-modify-write pattern (`get_comment_meta` → `++` in PHP → `update_comment_meta`) lost votes under concurrent traffic: two requests would both read the same value and both write `current+1`, dropping one increment. Replaced with an atomic SQL `UPDATE wp_commentmeta SET meta_value = CAST(meta_value AS UNSIGNED) + 1` after ensuring the meta row exists. Comment meta cache is busted post-update.
- **Tightened nonce validation** (`class-product-reviews-core.php`). Nonce check now runs FIRST in the review submission pre-process hook, before honeypot and Cloudflare Turnstile checks. Additionally, a missing nonce field now rejects the submission outright — previously, `isset($_POST['ffla_review_form_nonce'])` returning false would silently skip the entire nonce check.

**FFL Checkout — Stability**
- **Per-session lock on vendor cart updates** (`class-ffl-checkout-ajax.php`). Double-click and multi-tab race conditions on `update_cart_vendor` could let two concurrent requests both pass validation and have the second's session write overwrite the first. Added a short-lived (5s) per-session+cart-item transient lock; concurrent updates now return "Another vendor update is in progress. Please retry." with the lock released on every error and success path.

**WooBooster — Code Quality**
- Removed redundant `WOOBOOSTER_VERSION` and `WOOBOOSTER_DB_VERSION` class constants in `WooBooster_Activator`. They duplicated and would have gone stale relative to the globally-defined compat constants in the main plugin file (which auto-sync with `FFLA_VERSION`). All references now use the globals.

### WooBooster — Fixed bundle pricing & Bricks display customization

**Fixed Bundle Price Mode**
- Bundles now support two pricing modes: *Discount on items* (existing) or *Fixed bundle price* (new)
- Fixed price is distributed pro-rata across items based on original price ratio
- Cart discount logic and server-side snapshots remain unchanged — pricing is resolved centrally in `calculate_item_prices()`
- Schema: added `bundle_price_type` (varchar) and `bundle_price` (decimal) columns to `wp_woobooster_bundles`
- Safe migration in `WOOBOOSTER_DB_VERSION` 1.9.0 with INFORMATION_SCHEMA checks

**Display Options**
- New toggles in Bricks bundle element: original (strikethrough) price, per-item discount badge, total section, savings
- **Savings Format** selector: amount only, percentage only, or both
- Configurable item **Separator Text** (e.g., "+"), **Grid Columns** (1–6), and custom **Total Label**
- Frontend JS `recalculate()` respects all display toggles and savings format

**Bricks Style Controls**
- New control groups: **Heading Style** (typography, margin, alignment), **Separator Style** (color, typography), **Savings Style** (color, background, typography, padding, radius)
- Item card border-radius and total section original/final price color controls

**Homepage & Standalone Pages**
- Bundle element now works on any page (homepage, custom pages) without requiring product context
- New **Product Source** option: "None (display bundle as-is)" to show bundles standalone
- Select a specific bundle in settings to display it directly without auto-detection

**Bundle as a Single Cart Item**
- A bundle is now added to the cart as **one synthetic line item** instead of separate per-product lines. The bundle is bought as a unit — removing the line removes the whole bundle, so it can never be broken apart into loose products.
- The line is priced at the full bundle total (discount baked in), shows the bundle name, and lists its contents under an "Includes" row in the cart and checkout.
- Bundle contents are persisted onto the order line item (`_woobooster_bundle_id` + a readable "Bundle contents" meta).
- Trade-off: WooCommerce tracks stock, tax class, and shipping for the representative product only (the first item in the bundle); the other products are recorded as meta. The previous per-item negative-fee discount logic is removed.
- Fixed bundle items being silently deleted when updating a bundle. On file-based plugin updates (git/FTP/WP updater) the activation hook never fires, so schema migrations were skipped — the `bundle_items` table was missing its `quantity` column and the multi-row `INSERT` failed silently while the preceding `DELETE` committed. Migrations now also run on `admin_init`, and `save_items()` rolls back the transaction if the `INSERT` fails instead of committing a partial wipe.
- Newly added bundle items now show their price and quantity input immediately in the admin form. Previously the JS row template had an empty price span and no quantity field — both only appeared after saving and reloading. The product-search AJAX endpoint now returns the price HTML and the JS template renders the price plus a quantity input.

## [1.22.0] - 2026-05-13

### WooBooster — Bundles complete overhaul (5-phase pass)

**Phase 1: Correctness (P0)**
- Bundle cart discount now bound to per-add cryptographic hash (`_woobooster_bundle_hash`) and original set size (`_woobooster_bundle_size`)
- Cart fee applied only when **all original items are still present** — partial removal cancels discount
- Adding same bundle twice produces independent discount groups with unique hashes
- Per-item price snapshots recorded server-side via `WooBooster_Bundle::calculate_item_prices()` — customer charged exactly what they preview
- AJAX endpoint accepts explicit `source_product_id` instead of guessing from checkboxes
- Variable products added via default variation; products without usable default surface actionable error
- `WooBooster_Bundle::toggle_status()` rebuilds index and invalidates cache

**Phase 2: Performance**
- `Bundle_Matcher::find_matching_bundles()` batches all candidate conditions in single query (eliminates N+1)
- `save_items()`, `save_conditions()`, `rebuild_index_for_bundle()` wrapped in InnoDB transactions with multi-row `INSERT`
- Include-children expansion uses single `get_terms()` call instead of per-child `get_term()`
- Matcher cache stores match decision only; items resolved per-request so user-session-dependent sources don't leak across users
- Role-aware cache keys prevent cross-session data exposure

**Phase 3: Accessibility & UX**
- Replaced `alert()` with polite `role="alert" aria-live="polite"` inline error region
- Localized "Save ..." string in JS through `cfg.i18n.saveFormat`
- Plural strings use `_n()` for proper i18n
- Per-checkbox `aria-label` with product names and visible focus rings for keyboard users
- Bundle list table renders schedule dates via `wp_date()` instead of `date_i18n()`

**Phase 4: Testability & Refactoring**
- Extracted pure discount math into `WooBooster_Bundle::apply_discount_to_prices()`
- Added PHPUnit suite under `tests/unit/` (`BundleDiscountMathTest`) with 8 cases covering percentage, fixed, pro-rata splits, rounding, edge cases
- Removed unused `woobooster_delete_bundle` AJAX endpoint (list page uses GET + nonce flow)
- Shared price calculator `calculate_item_prices()` used by both admin and frontend

**Phase 5: Schema & Features**
- `WOOBOOSTER_DB_VERSION` bumped to `1.8.0`
- Added `quantity` column to `wp_woobooster_bundle_items` (default 1, plumbed through model/form/cart)
- Shrank `bundle_index.condition_key` from `varchar(355)` to `varchar(191)` with composite `(bundle_id, condition_key)` index
- New **User Role** condition type — target bundles to specific roles (or `guest`)
- Role signature included in cache key so role-specific results not cross-served

### WooBooster — Bundle pricing modes & Bricks display options

- **Fixed bundle price (Phase feature 1):** Each bundle now has a **Pricing Mode** — *Discount on items* (the existing percentage/fixed discount) or *Fixed bundle price* (one total for the whole set, split pro-rata across items by original price). `WOOBOOSTER_DB_VERSION` bumped to `1.9.0` — adds `bundle_price_type` and `bundle_price` columns to `wp_woobooster_bundles` with a safe migration. A fixed price at or above the items' combined price applies no discount; the cart's hash-bound discount logic and server-side price snapshots work unchanged because `calculate_item_prices()` resolves the per-item split centrally.
- **Display options (Phase feature 2):** The Bricks bundle element gains toggles for original (strikethrough) price, per-item discount badge, the total section, and savings — plus a **Savings Format** (amount / percentage / both), a configurable item **Separator Text**, **Grid Columns**, and a custom **Total Label**. The frontend JS recalculation respects the original-price and savings toggles and the savings format.
- **Bricks customization (Phase feature 3):** New style control groups — **Heading Style** (typography, margin, alignment), **Separator Style** (color, typography), **Savings Style** (color, background, typography, padding, radius) — plus item-card border radius and original/final total color controls.

## [1.21.0] - 2026-05-08

### Product Reviews

- **Cloudflare Turnstile — switched to plugin integration:** Removed the in-module Turnstile component (admin keys, widget rendering, server-side `siteverify` call, `api.js` enqueue). The FFL review form now integrates directly with the [Simple Cloudflare Turnstile](https://wordpress.org/plugins/simple-cloudflare-turnstile/) plugin via its public helpers (`cfturnstile_field_show()` for rendering and `cfturnstile_check()` for validation). When the plugin is active, the widget and server check are added automatically; when it is not active, the form submits without a challenge.
- **Settings:** `enable_turnstile`, `turnstile_site_key`, and `turnstile_secret_key` are no longer read or written. The "Cloudflare Turnstile" admin card now shows a status notice and a link to install/configure the Simple Cloudflare Turnstile plugin (legacy values stay in the DB but are ignored).
- **Bypass preserved:** Signed order-review links still bypass the Turnstile challenge, since the token already authenticates the customer.
- **New file:** `modules/product-reviews/integrations/class-product-reviews-turnstile.php` (`Product_Reviews_Turnstile::is_available()`, `render_field()`, `passes()`).

## [1.20.2] - 2026-05-01

### Wishlist

- **SnapFind:** Inline CSS uses `.alg-add-to-wishlist.snaf-wishlist-btn` with `max-width` / `max-height` (and `box-sizing`) so the wishlist control stays within hit-card layout.

## [1.20.1] - 2026-05-02

### Product Reviews

- **Order review hub:** Styles aligned with the single-product review form — shared UI variables; each order line gets a **card** block (border, radius, padding, product title treatment like “Write a review”).

## [1.20.0] - 2026-05-02

### Product Reviews

- **UI / layout:** Clearer spacing between the reviews list and the write-review block on the WooCommerce tab; shared UI tokens for text/muted/border; stronger label/hint/textarea hierarchy; review cards with improved line-height and date styling.
- **File uploads:** Custom “Choose files” control with a removable file list before submit (merges multiple picker rounds; max 3 × 5 MB); `<details>` summary styling for optional media; localized strings for remove / limits.
- **PHP:** Safer `normalize_uploads_array()` for single-file `$_FILES` shapes; docblock on `render_media_upload_widget()` documenting `multipart/form-data`, `multiple`, and `ffla_review_media[]`.
- **Bootstrap:** Load `Product_Reviews_Frontend_Render` before the order hub so the shared upload widget is available everywhere.
- **Typography:** Base `1.6rem` + nested `em` so copy stays readable when `html` uses **1rem = 10px** (common Bricks/FFL setup); larger interactive stars; remove-file control centered with flex (fixes misaligned × on hover).

## [1.19.0] - 2026-05-01

### Product Reviews

- **Replace WooCommerce reviews tab:** New setting **Replace WooCommerce reviews tab with FFL form** (FFL Funnels → Product Reviews). When enabled, the standard product **Reviews** tab renders the FFL reviews list and advanced review form (stars, optional criteria, media, Turnstile when configured, helpful votes) instead of the core comments template. Filters: `ffla_product_reviews_wc_tab_list_settings`, `ffla_product_reviews_wc_tab_form_settings`. **Hide default Woo reviews tab** is ignored while replace is on.
- **Shared front-end output:** `Product_Reviews_Frontend_Render` centralizes list and form HTML; Bricks **Review form** and **Reviews list** elements use the same markup.

### Wishlist

- **SnapFind boost opt-in:** Wishlist-based ranking boost on Typesense results is **off** by default; enable **Boost wishlisted products in search** under FFL Funnels → Wishlist (when SnapFind is present). Filter: `alg_wishlist_snapfind_boost_enabled`.

## [1.18.0] - 2026-04-24

### WooBooster — AI assistant

- **Multi-provider LLM:** Settings card **AI Assistant** — choose **OpenAI**, **DeepSeek**, or **NVIDIA NIM**; one API key field; optional **model override**; **Thinking mode** (chain-of-thought) for DeepSeek and NVIDIA; legacy `openai_key` still works as fallback.
- **Chat UX:** Provider badge in the AI modal; collapsible **Chain of Thought** when the model returns `reasoning_content`; assistant bubbles use the correct `wb-ai-message__bubble` class; message history no longer sends `reasoning` to the server.
- **Tool calls:** `create_rule` and `update_rule` are now executed in the AI loop (previously only defined in the schema).

### Wishlist — SnapFind (Typesense)

- **Integration** (when the SnapFind plugin is active): heart buttons on SnapFind product hits; **ranking boost** for products in the visitor’s default wishlist via Typesense `_eval` sort; optional indexed field **`wishlist_count`** (add in SnapFind Schema Builder as `int32`, then reindex).
- **Documentation:** FFL Funnels → Wishlist → **Documentation** explains setup, the optional `wishlist_count` field, and when wishlist assets must load on the page.

## [1.17.0] - 2026-04-21

### WooBooster — Smart Recommendations rewrite

Full rework of the four Smart strategies (`similar`, `copurchase`, `trending`, `recently_viewed`) so they produce better-ranked results and never return an empty slot when the store has eligible products.

**Shared helpers in `WooBooster_Matcher`:**
- `validate_candidates($ranked, $limit, $exclude_outofstock, $exclude_ids)` — filters a ranked id list to published (and optionally in-stock) products while preserving order.
- `fallback_fill($product_id, $existing, $limit, $exclude_outofstock, $terms)` — progressive fallback cascade: same-category bestsellers → global trending → most recent products. Every Smart strategy now runs through it if the primary source returns fewer than `limit` products.

**`similar`** — weighted multi-signal scoring instead of the old `BETWEEN price ±25% AND category AND orderby total_sales`:
- Candidate pool built from a single `SELECT ... GROUP BY object_id` over `wp_term_relationships`, capped at 500.
- Each candidate scored with: **brand** (`product_brand` / `pa_brand` / `pa_manufacturer`, +5), **key attributes** (`pa_caliber-gauge` / `pa_manufacturer` / `pa_platform`, +3 × up to 2), **shared categories** (+2 × up to 3), **shared tags** (+1 × up to 3), **price proximity** (Gaussian, σ = 25% of source price, 0–2), **recent popularity** via `wc_order_product_lookup` over the configured Smart window (0–1), **publish-date recency** (exp-decay, half-life 365 d, 0–0.5), **same shipping class** (+1), **OOS penalty** (−1 when OOS is not excluded).
- Everything filterable: `woobooster_similar_weights`, `woobooster_similar_brand_taxonomies`, `woobooster_similar_key_attributes`.
- All candidate data (terms, price, stock, shipping class, publish date, popularity) is loaded in ~4 batched queries — no N+1 even on 500-candidate pools.
- Cache key now includes `$exclude_outofstock` and bumps with `woobooster_cache_version`.

**`copurchase`** — reads the same `_woobooster_copurchased` meta, but after `validate_candidates()` drops unpublished / OOS entries it calls `fallback_fill()` if fewer than `limit` remain (previously could silently return `<limit` or empty).

**`trending`** — rank-weighted merge across categories:
- Uses `wp_get_object_terms()` (request-cached) instead of `wp_get_post_terms()`.
- Aggregates `wb_trending_cat_<id>` transients with a per-category `(size − index) / size` score so products ranking high in more than one category bubble up.
- Falls back to `wb_trending_global`, then to `fallback_fill()` when the merged result is smaller than `limit`.

**`recently_viewed`** — cookie-derived list now also goes through `validate_candidates()` + `fallback_fill()`; bots and first-time visitors get a sensible recommendation instead of an empty slot.

## [1.16.1] - 2026-04-21

Follow-up pass fixing the remaining LOW / MEDIUM items from the 1.16.0 audit.

### WooBooster
- **Order status whitelist:** `woobooster_copurchase_order_statuses` / `woobooster_trending_order_statuses` filters are now validated against `wc_get_order_statuses()`. Arbitrary keys are dropped instead of silently flowing into SQL `IN(...)` clauses.
- **Bundle list bulk actions:** `process_bulk_action()` checks `current_user_can('manage_woocommerce')` before deleting or duplicating a bundle.
- **Bundles list view:** status badges ("Starts…", "Expired") now compare against `current_time('mysql', true)` so they match the matcher's UTC behaviour.
- **Analytics date range:** inverted `wb_from` / `wb_to` query params are swapped instead of producing empty charts.
- **Recently viewed cookie:** `HttpOnly` flag enabled to block JS read access.
- **`rebuild_full_bundle_index()`:** paginates bundles in chunks of 500 instead of capping at 10 000.
- **Activator schema queries:** every `INFORMATION_SCHEMA.COLUMNS` lookup is scoped to `table_schema = DATABASE()`.

### Tax Rates
- **Normalizer:** `validate()` now requires street + ZIP **and** a canonical US state code; `get_errors()` reports unknown state codes explicitly.
- **Cache TTL:** reducing `cache_ttl` in settings triggers an address cache flush so old entries do not survive their new (shorter) TTL.
- **Coverage reconcile:** `reconcile_from_settings()` guarded by a 30-second transient lock to avoid two concurrent admins interleaving `coverage_rules` writes.

### Product Reviews
- **Helpful votes:** per-comment daily cap (`ffla_helpful_daily_cap`, default 200) on top of the existing per-IP throttle, so distributed voters can't infinitely inflate counts.
- **Reviews list element:** review body is rendered through a restricted `wp_kses` allowlist (`p`, `br`, `strong`, `em`) after `wp_strip_all_tags`; Bricks-level stored XSS through approved reviews is closed even if comment moderation is relaxed.

### Woo Sheets Sync
- **REST `/batch/upsert`:** raw body capped at 2 MB on top of the 200-item limit, returning 413 when exceeded.
- **OAuth state:** transient is keyed by `user_id` (`wss_oauth_state_{id}`) so concurrent admins don't overwrite each other's CSRF state.
- **Admin logger:** redacts `state`, `code`, `payload`, `token`, `wss_proxy_payload` values before writing to log.
- **Sync engine:** `batch_update()` calls go through a retry wrapper with exponential backoff for Sheets 429 / 5xx responses.

### Wishlist
- **AJAX:** per-IP + per-user rate limit (60/min) and max 200 items per list (`alg_wishlist_rate_limit`, `alg_wishlist_max_items` filters).

### Updater
- **403 handling:** distinguish "rate limit" (`X-RateLimit-Remaining: 0`) from "forbidden" (bad token / no access) and surface a different admin notice for each.

### Uninstall
- Per-user OAuth state transients (`_transient_wss_oauth_state_*`) cleaned up.

## [1.16.0] - 2026-04-21

### Security
- **WooBooster Bundles — Add to Cart (CRITICAL):** `ajax_add_bundle_to_cart` now validates that each submitted `product_id` belongs to the bundle's resolved items; arbitrary products can no longer ride the bundle discount via a valid nonce.
- **WooBooster Tracker — attribution (HIGH):** rule attribution for `add_to_cart` is no longer read from `$_POST['wb_rule_id']`. The matcher stores the `(product_id → rule_id)` mapping in the WC session at render time and the cart filter reads from there, so users can't falsify analytics or order line-item meta.
- **Tax Rates REST (HIGH):** `get_client_ip()` trusts `REMOTE_ADDR` by default and only honors `CF-Connecting-IP` / `X-Real-IP` / `X-Forwarded-For` when `ffla_tax_trust_proxy_headers` is filtered to `true`; every value is validated with `FILTER_VALIDATE_IP`. Closes a rate-limit bypass via spoofed headers.
- **Tax Rates REST — batch:** `/quote/batch` now rate-limited (30/min/IP) and capped at 25 addresses per call.
- **Tax Rates — errors:** resolver exceptions return a generic translated message to clients; the raw `$e->getMessage()` is only logged when `WP_DEBUG` is on.
- **FFL Checkout — vendor selection (HIGH):** `ajax_update_vendor` now also matches `shipping_class` against the API option before applying, preventing forced `resolve_shipping_class_id()` on attacker-controlled class names.
- **Doofinder Sync:** `wp_json_encode_options` filter now merges `JSON_UNESCAPED_SLASHES` into the existing flags instead of overwriting them.
- **Woo Sheets Sync — OAuth proxy:** removed the hardcoded fallback secret. When `WSS_PROXY_SECRET` is not defined the proxy flow is disabled and a debug warning is logged.

### Bug fixes
- **WooBooster Bundles — fixed discount:** `discount_type = fixed` is now applied once per bundle (`min(discount_value, bundle_subtotal)`) instead of per-line, per-quantity. The Bricks Bundle element prorates the same total across items.
- **WooBooster Bundle Matcher:** replaced reflection-based access to `WooBooster_Matcher::execute_query` with a stable public call; single batched `IN(...)` query instead of N+1 `SELECT * FROM bundles WHERE id = ?`.
- **WooBooster — schedule timezone:** bundle `start_date` / `end_date` now stored via `get_gmt_from_date()` so they compare consistently with the matcher's `current_time('mysql', true)` and with the bundles list view.
- **WooBooster — rule import:** `condition_operator` preserved from export (`equals` or `not_equals`); advanced action fields (`action_products`, exclusion lists, price bands) round-trip through import instead of being dropped.
- **WooBooster — Trending index:** fast path now joins `wc_order_product_lookup` with `wp_wc_orders` / `wp_posts` and filters by the same order statuses as the rest of the module; previously, trending counts could include cancelled/refunded lines that WC leaves in the lookup table.
- **WooBooster — auto-coupon notices:** `show_coupon_notice` no longer nukes every WC success notice; it only removes the default "coupon applied" one.
- **WooBooster — shortcode `[woobooster]`:** third argument of `shortcode_atts` corrected to `'woobooster'`, so `shortcode_atts_woobooster` filters apply.
- **WooBooster — object cache invalidation:** rule and bundle mutations bump a `woobooster_cache_version` option that is folded into every recommendation / bundle cache key, so stale reads can't outlive a save by up to an hour with a persistent object cache.
- **Tax Rates DB install:** removed a leftover `DROP TABLE IF EXISTS manual_overrides` that ran on every install without a matching `CREATE`, which left the schema inconsistent if anything referenced the table.
- **Uninstall:** tax-rates cleanup now also fires when the module was already deactivated but data/tables remain, and removes `ffla_tax_usgeocoder_usage` and the `ffla_tax_key_validation` transient.

## [1.15.2] - 2026-04-20

### WooBooster — HPOS detection
- **Fix:** Co-purchase diagnostics and builds now use WooCommerce `OrderUtil::custom_orders_table_usage_is_enabled()` to decide whether orders live in `wp_wc_orders`. Checking only that the table exists was wrong while orders still authoritative in `wp_posts` (common during HPOS rollout), which produced zero counts despite healthy sales. Trending could still show data because the fast path uses `wc_order_product_lookup`, which does not rely on that branch.

## [1.15.1] - 2026-04-20

### WooBooster — HPOS order statuses
- **Fix:** With High-Performance Order Storage (`wp_wc_orders`), WooCommerce persists order statuses **without** the `wc-` prefix (`completed`, `processing`, …). Co-purchase / trending SQL and Index Diagnostics previously filtered on `wc-*` forms only, so counts and rebuilds could show zero while the admin listed hundreds of orders. The HPOS branches now expand configured statuses to include both prefixed and unprefixed forms. Legacy `wp_posts` storage is unchanged.
- **Admin:** Index Diagnostics surfaces **storage** (`hpos` vs `posts`) and **statuses queried** when available.

## [1.15.0] - 2026-04-20

### WooBooster
- **Bricks — `WooBooster Smart Recommendations` query type:** single Smart strategy (similar, co-purchase, trending, recently viewed) with product source, limit, out-of-stock filter, and fallbacks; no rule matching. Impressions roll up to one **Smart (all)** row in analytics.
- **Smart index — admin diagnostics:** live counts (orders in window, multi-line vs single-line orders) plus filters `woobooster_copurchase_order_statuses` and `woobooster_trending_order_statuses`. Rebuild AJAX returns a reason when the co-purchase or trending build returns zero products.
- **AI (WooBooster):** system prompt includes the current date; Tavily `search_web` supports `time_range`, `topic`, and `search_depth` for fresher “best of the year” style answers.
- **Tracker / analytics:** negative pseudo rule id `-1` for Smart loops; `absint` replaced with `intval` for attribution; **Top Rules** shows `Smart (all)` for that bucket.

## [1.14.1] - 2026-04-14

### Tax Rates — Role gate semantics flipped (exemption list)
- **Why:** Store owners reason about this feature as "everyone pays, except these roles." The v1.14.0 allow-list required them to re-check the list every time they added a new role to the site, and the "gate on + empty list" edge case silently set every customer's tax to `$0` — a footgun. The new model mirrors how exemptions actually work in real stores.
- **Card renamed:** "Tax charges by user role" → **"Tax exemptions by user role"**. Toggle label changed to "Exempt certain user roles from tax". Mode badge now reads `Exemptions ON` / `Exemptions OFF`.
- **Semantics inverted:** Checked roles are now **exempt** from tax (they see `$0`). Unchecked roles — and guests, unless the `Guest (not logged in)` pseudo-role is checked — are taxed normally. Users with multiple roles are exempt as long as *any* of their roles is checked. When the toggle is off, nothing in the tax pipeline changes at all.
- **Setting key renamed:** `ffla_tax_resolver_settings[taxed_roles]` → `ffla_tax_resolver_settings[tax_exempt_roles]`. `Tax_Role_Gate::get_allowed_roles()` was renamed to `Tax_Role_Gate::get_exempt_roles()`; `should_charge_for_current_customer()` now returns `false` only when at least one of the customer's roles is in the exempt list. Activation defaults updated to `tax_exempt_roles = []`.
- **Safer empty-state:** The previous red warning ("gate on but nothing selected → everyone sees `$0` tax") is gone. Under the new model an empty exempt list is a harmless no-op — every customer is taxed normally. The card shows a neutral hint instead.
- **No migration:** v1.14.0 shipped for less than a day before being flipped, so the legacy `taxed_roles` key is intentionally **not** migrated (its meaning is the opposite of the new key and converting it automatically would silently invert who gets taxed). Admins with v1.14.0 data simply re-pick their exempt roles in the new card.

## [1.14.0] - 2026-04-14

### Tax Rates — Role-based tax charging
- **New opt-in setting:** Tax Resolver → Settings now exposes a "Tax charges by user role" card with a toggle plus a checklist of every WordPress role on the site, including a special "Guest (not logged in)" row. When the toggle is off (default) every customer is taxed exactly like before — nothing changes for existing installs.
- **When the gate is on:** only the roles that are checked get charged tax at checkout; unchecked roles (and guests, unless Guest is checked) see `$0` tax. Users that have multiple roles pay tax as long as any of their roles is in the checked list.
- **Safe fallback:** if the gate is turned on but nothing is selected, the UI surfaces a red warning and every customer sees `$0` tax — the admin explicitly opted into restriction, so we honor it instead of silently charging everyone.
- **Implementation:** new `Tax_Role_Gate` helper (`includes/class-tax-role-gate.php`) with `is_active()`, `get_allowed_roles()`, `get_role_choices()`, and `should_charge_for_current_customer()`. `Tax_WooCommerce_Integration::filter_matched_tax_rates()` now short-circuits to an empty matched-rate array when the gate is active and the current customer isn't in the allowed list, and clears the synthetic `ffla_runtime_tax_rates` session entry at the same time so stale rates from a previous request can't leak through. Settings key: `tax_role_restrict` (`'0'`/`'1'`) + `taxed_roles` (string[] of role slugs, with `guest` as a pseudo-role for non-logged-in visitors).
- **Default values:** activation seeds `tax_role_restrict = '0'` and `taxed_roles = []` for brand-new installs; existing installs keep their current settings untouched.

## [1.13.0] - 2026-04-14

### Tax Rates — Bring Your Own USGeocoder Key
- **BYOK flow:** With the key empty, Tax Resolver keeps using the shared monthly-refreshed Google Sheet dataset (free, ZIP-level precision). Paste a `usgeocoder_auth_key` to upgrade affected states to live address-level precision via the USGeocoder JSON API. The key is entered once in Tax Resolver → Settings; nothing else to configure.
- **Runtime fallback (critical):** `Tax_Quote_Engine::quote()` now retries failed USGeocoder attempts against the Sheet ZIP dataset when the outcome is `SOURCE_UNAVAILABLE`, `RATE_NOT_DETERMINABLE`, or `INTERNAL_ERROR`. Both attempts land in `trace.fallbackChain` and the fallback result is tagged `sourceVersion = "sheet_fallback"` with an explicit limitations string so the admin audit makes the fallback visible.
- **Coverage reconcile moved out of boot():** The per-request loop that used to rewrite every state's coverage row on every page load is gone. `Tax_Coverage::reconcile_from_settings()` is now invoked on activation, on `Tax_Resolver_DB::install()`, and via `update_option_ffla_tax_resolver_settings` — writes are diffed so only rows whose resolver/status/notes actually changed are touched.
- **restrict_states respected:** With `restrict_states = 1`, only states in `enabled_states` route to `usgeocoder_api`; the rest fall back to `sheet_zip_dataset`. The USGeocoder resolver itself also refuses to hit the paid endpoint for disabled states.

### Tax Rates — Admin UX
- **Mode badge:** New `Sheet Mode (free)` / `USGeocoder Mode (live API)` / `USGeocoder Mode (key invalid)` badge at the top of the USGeocoder card.
- **Reworded help text + external link:** The card now explains both modes, links to usgeocoder.com and calls out the automatic runtime fallback so the admin knows failures won't break checkout.
- **"Test key" button:** New `wp_ajax_ffla_tax_test_usgeocoder` action validates the pending key against the USGeocoder sample address from the official docs and reports `ok` / `network_error` / `http_error` / `empty_payload` / `no_rate` with a specific message. Result is cached in a `ffla_tax_key_validation` transient for 1 hour so the page can show a persistent status without re-hitting the paid API on every reload.
- **Cache invalidation notice:** When `usgeocoder_auth_key`, `restrict_states`, or `enabled_states` change, `Tax_Resolver_DB::flush_address_cache()` truncates the address cache and the settings page surfaces an info notice listing the reasons so the admin understands why cached quotes were dropped. The `ffla_tax_key_validation` transient is cleared whenever the key changes.

### Tax Rates — Usage counter
- **`Tax_USGeocoder_Usage`:** New class tracking monthly API usage (in `ffla_tax_usgeocoder_usage`, capped at 24 trailing months, split into `total`/`success`/`failed`) plus a live rolling 30-day count from `wp_ffla_tax_quotes_audit` filtered on `source_code = 'usgeocoder_api'` + `cache_hit = 0`. Every real HTTP call increments; cache hits never reach the resolver so they can't inflate the counter.
- **API Usage card:** Settings page renders a rolling-30d badge and the last 6 months (total + failed count per month) with a clear note that cached quotes are not counted.

### Tax Rates — Resolver cleanup
- **Coverage status from DB:** Removed hardcoded `SUPPORTED_WITH_REMOTE_LOOKUP` in `USGeocoder_API_Resolver` — per-state rules now drive the response shape.
- **Shared HTTP helper:** Extracted `USGeocoder_API_Resolver::fetch_api()` reused by both `resolve()` and the Test-key AJAX action, returning a normalized `ok/http_code/payload/error/wp_error/body` envelope.
- **`Tax_Resolver_DB::flush_address_cache()`:** New helper returning the number of rows cleared.

## [1.12.0] - 2026-04-14

### Internationalization (i18n)
- **Woo Sheets Sync docs page:** Every literal string in `WSS_Admin::render_docs_page()` is now wrapped with `esc_html_e()` or `wp_kses()` + `sprintf()`, preserving the existing `<strong>`, `<em>` and `<code>` markup while making the whole onboarding/troubleshooting guide translatable.
- **JS helpers:** Added a `t(key, fallback)` helper to `woo-sheets-sync-module.js`, `tax-rates-admin.js` and `woobooster-ai.js`. Every previously hardcoded confirm/alert/status/button label now resolves through `wssDashboard.i18n`, `FflaTaxResolver.i18n` and `wooboosterAdmin.i18n`, which are expanded via `wp_localize_script`.
- **WooBooster AI entity label:** The "Create This Rule/Bundle" button now uses an `fmt()` helper against a translatable `%s` format so the entity label flows from a single localized source for both Rules and Bundles.

### REST API
- **README:** New "REST API" section documenting both the `wss/v1` namespace (products/variations/attributes/batch upsert) and the `ffl-tax/v1` namespace (quote, quote/batch, coverage, health, datasets, admin/sync, admin/audit), their capability requirements (`manage_woocommerce` + `X-WP-Nonce`), and the 60 req/min/IP rate limit on `ffl-tax/v1/quote`.

### Performance
- **Woo Sheets Sync — paginated reads:** `WSS_Google_Sheets::read_range_paginated()` walks the target tab in 2000-row chunks (configurable via the `wss_sheet_read_chunk_size` filter) and stops on the first short chunk. `WSS_Sync_Engine::run()` uses it so very large sheets no longer risk hitting the Sheets API's ~10MB single-range response cap.

### Async
- **Woo Sheets Sync — background Sync Now:** New `WSS_Sync_Job` helper. When Action Scheduler is available (bundled with WooCommerce) the admin "Sync Now" button enqueues a single async `wss_run_sync_job` action and returns a `job_id`; the admin JS polls `wp_ajax_wss_sync_status` every ~1.5s (up to ~6 minutes) with a queued/running progress indicator. Environments without Action Scheduler fall back automatically to the previous synchronous flow.

### Options
- **Legacy key fallback:** New `FFLA_Options` helper (`includes/class-ffla-options.php`) with `get()` / `update()` / `delete()` methods that prefer a canonical `ffla_*` key but transparently read from the legacy key (`wss_*`, `alg_wishlist_*`, …) when the canonical one isn't set. Writes mirror both keys so rollbacks and gradual per-module migrations are painless without a forced data migration.

### Tooling
- **PHP:** Added `composer.json` with dev dependencies on wp-coding-standards/wpcs, phpcompatibility/phpcompatibility-wp, dealerdirect/phpcodesniffer-composer-installer, phpstan/phpstan and szepeviktor/phpstan-wordpress. New `.phpcs.xml.dist` (pragmatic WordPress-Core subset + WordPress.Security / DB / I18n + PHPCompatibilityWP) and `phpstan.neon.dist` (level 5, phpstan-wordpress extension) with a lightweight `tests/phpstan/bootstrap.php` that defines plugin constants for static analysis.
- **JS:** Added `package.json` with ESLint ^8.57 and `.eslintrc.json` tuned for browser + jQuery with `wp`, `jQuery`, `ajaxurl`, `wssDashboard`, `wooboosterAdmin`, `FflaTaxResolver`, `AlgWishlistSettings`, `fflaAdmin` and `WooBoosterTracking` as known globals.
- **CI:** New opt-in `.github/workflows/lint.yml` running PHPCS (PHP 7.4), PHPStan (PHP 8.1) and ESLint (Node 20) on push/PR. Each step is guarded with `|| true` so existing non-compliant code won't block merges while the codebase is incrementally tightened.

## [1.11.0] - 2026-04-14

### Security
- **WooBooster AI (admin):** Assistant responses are HTML-escaped before the limited markdown renderer re-introduces only `<strong>` / `<br>`, so any HTML that slipped past server-side `wp_kses_post` can no longer execute inside the admin modal.
- **Wishlist (frontend):** The "empty wishlist" message is now written via `textContent` on a dedicated DOM node instead of being injected into `innerHTML`, eliminating a theoretical XSS path via hostile translations.

### Changed
- **Updater capabilities:** `maybe_show_token_notice()` and the `ffla_dismiss_api_notice` handler both require `manage_woocommerce` now, matching every other FFLA admin surface (previously `manage_options`).

### Performance
- **WooBooster options:** `woobooster_get_option()` memoizes `woobooster_settings` per request and refreshes its cache on `update_option_woobooster_settings` / `add_option_woobooster_settings`, collapsing repeated reads into a single DB fetch per request.
- **WooBooster Matcher:** New per-request caches for rule rows, conditions and term-slug lookups, plus a bulk `prefetch_rules()` that loads every candidate rule with one `IN(...)` query — removes the N+1 `SELECT`s that previously ran per candidate and per category-exclusion slug.
- **Tax Rates — Dataset Pipeline:** The Google Sheets CSV is now streamed to `wp_tempnam()` via `wp_remote_get([ 'stream' => true, 'filename' => $tmp ])` and parsed line-by-line with `fgetcsv`, grouping rows by state incrementally. Each state's slice is freed immediately after import; large national datasets no longer load into memory.
- **Woo Sheets Sync — Engine:** Replaced `get_posts([ 'posts_per_page' => -1 ])` with a direct `wpdb->get_col()` over `posts`+`postmeta` to list sync-enabled products; both sync directions now call `_prime_post_caches()` once over the full ID set so subsequent `wc_get_product()` calls resolve from the object cache instead of issuing per-product `SELECT`s.
- **Woo Sheets Sync — Orchestrator:** `run_all()` now tracks processed tab names and skips any later group that targets a tab already synced in the same run, recording an explicit `skipped` entry. Avoids duplicate full-sheet reads from misconfigured groups.

### Internationalization
- **PHP module metadata:** All module `get_name()` / `get_description()` strings (Woo Sheets Sync, Tax Rates, Product Reviews, WooBooster, Wishlist, FFL Checkout, Doofinder Sync) and the USGeocoder / Sheet ZIP dataset resolver labels are wrapped in `__(..., 'ffl-funnels-addons')` and translatable.
- **WooBooster admin JS:** New `t(key, fallback)` helper in `woobooster-module.js`; previously hardcoded confirmation dialogs, status messages and button labels (`Deleting…`, `Delete All`, `Importing…`, `Rebuild Now`, `Clear All Data`, `Network error.`, `Please fix the following:`, `At least one action is required in a group.`, `Are you sure you want to delete this bundle?`, etc.) now resolve through `wooboosterAdmin.i18n` populated via `wp_localize_script`.
- **Wishlist frontend JS:** Empty-state text and fallback strings read from `AlgWishlistSettings.i18n` instead of being hardcoded in English.

## [1.9.5] - 2026-04-10

### Added
- **WooBooster — Conditions:** **Entire store (all products)** condition (`__store_all`) so rules and bundles can match every product without choosing a category, tag, or search value. Product matchers always carry the corresponding index key for correct candidate lookup.

### Changed
- **WooBooster — Admin:** Condition type selector defaults to **Entire store** for new rules and new condition rows; removed the inert “Type…” placeholder. Operator and value autocomplete stay hidden for that mode; list view shows a readable “Entire store” label.

## [1.9.4] - 2026-04-12

### Added
- **Product Reviews (Bricks Reviews Rating Badge):** Optional **Hide when no reviews** — no output on the front end when the product has zero approved reviews; Bricks builder still shows a small placeholder while editing.

### Changed
- **Product Reviews:** Minor cleanup in `Product_Reviews_Core` (duplicate docblock / comment).

## [1.9.3] - 2026-04-11

### Added
- **Product Reviews — Order review hub:** Shortcode `[ffla_order_reviews]` and Bricks element **Order reviews hub** for one page with a form per line item (parent products), signed links from email (`?ffla_ro=` or optional pretty `/slug/{token}/`), duplicate detection, billing name/email on submit, Turnstile bypass when the order token and product match.
- **Product Reviews — Email:** Optional **one email per order** (bundle) with `{review_order_url}` and `{product_names_list}`; per-product mode now uses the same signed hub link. New scheduled action `ffla_send_order_review_bundle` (WP-Cron + Action Scheduler group `ffla-product-reviews`).
- **Product Reviews — Admin:** Hold all reviews for moderation, hub page selector, pretty URL slug, optional extra criteria on hub forms, email mode (per product vs bundle), link to moderated comments queue.

### Changed
- **Product Reviews:** Core handles token validation, rewrites, `pre_comment_approved` for global moderation, and stricter `admin-post` flow for token-based submissions.
- **Product Reviews:** Frontend assets also load on the configured hub page and when the hub shortcode is present.
- **Uninstall:** Clears bundle review email hooks alongside existing Product Reviews cleanup.

## [1.9.2] - 2026-04-11

### Fixed
- **Wishlist:** Header / global Bricks counter showed `0` off product and wishlist pages because wishlist JS/CSS were not enqueued there, so `AlgWishlist.init()` never ran. Assets now load on the full WooCommerce storefront (public front). Opt out with `add_filter( 'ffla_wishlist_enqueue_assets', '__return_false' );` if needed.
- **Wishlist:** Bricks **Wishlist Counter** and `[alg_wishlist_count]` now output the server-side item count on first paint (still synced via AJAX after toggles).
- **Product Reviews (Bricks Review Form):** Star rating UI updated all groups to the last row only (JS closure over loop variable); fixed by scoping listeners per star block.
- **Product Reviews (Bricks Review Form):** “Show quality & value” respected Bricks checkbox off-state (`array_key_exists` + `FILTER_VALIDATE_BOOLEAN`); same for collapse-media and login hint.

### Added
- **Product Reviews (Bricks Review Form):** Style tab — container, stars (colors/size/legends), fields (labels, inputs, media box), submit button, and notices (success/error/info).

## [1.9.1] - 2026-04-10

### Security
- **Product Reviews:** Require review form nonce on the dedicated `admin-post` submission path; validate redirect target with `wp_validate_redirect`.
- **Tax REST:** `GET /ffl-tax/v1/coverage` and `GET /ffl-tax/v1/health` now require `manage_woocommerce` instead of being public.

### Fixed
- **Updater:** Register `wp_ajax_ffla_dismiss_api_notice` so dismissing the GitHub API notice actually clears the error transient; enforce `manage_options` on dismiss.
- **Uninstall:** Remove Tax Resolver data using `Tax_Resolver_DB::uninstall()` and correct option keys; clear tax cron hooks; remove Product Reviews options and scheduled hooks (including Action Scheduler group); delete FFL Checkout vendor meta from `wc_orders_meta` when HPOS is enabled.

### Changed
- **Product Reviews:** Honeypot and Turnstile failures on the custom form use redirects with user-visible messages.
- **Product Reviews / Wishlist:** Load frontend assets only where needed (single product, Woo pages, wishlist page, shortcodes, Bricks builder); filters `ffla_product_reviews_enqueue_assets` and `ffla_wishlist_force_enqueue_assets` for edge cases.
- **Wishlist:** Consolidate translations under text domain `ffl-funnels-addons` for listed UI strings.
- **WooBooster:** Write AI request errors to `error_log` only when `WP_DEBUG` is true.

### Added
- **CI:** `.github/workflows/php-syntax.yml` runs `php -l` on all plugin PHP files.

### Maintenance
- **Bricks:** Unified element category label `FFL Funnels` for Wishlist, WooBooster bundle, FFL Dealer Finder, and Product Reviews elements.
- README badge and changelog sections updated for `1.9.1`.

## [1.9.0] - 2026-04-09

### Features
- **New Module: Product Reviews**
  - Added a new modular WooCommerce Product Reviews addon inside FFL Funnels Addons.
  - Added native Bricks elements: Reviews Rating Badge, Reviews List, and Review Form.
  - Added post-purchase review request scheduling after order completion.
  - Added configurable review email subject, heading, and template placeholders.
- **Review UX & Data Enhancements**
  - Added multi-criteria review fields (`Quality` and `Value`).
  - Added verified buyer tagging through WooCommerce purchase checks.
  - Added helpful-vote interactions with nonce validation and anti-abuse rate limiting.
  - Added optional media uploads on reviews (images/videos) with file type and size limits.
- **Security Hardening**
  - Added honeypot and nonce validation on review submissions.
  - Added moderation default for media reviews.
  - Added cleanup flow to delete uploaded media attachments when a review is deleted.
- **Cloudflare Integration**
  - Added optional Cloudflare Turnstile support for review forms.
  - Added server-side Turnstile token verification against Cloudflare siteverify API.
  - Added Product Reviews admin settings for Turnstile toggle + site/secret keys.
- **Admin Improvements**
  - Added review media and helpful columns to the WordPress comments admin list for faster moderation.

### Maintenance
- Bumped plugin version to `1.9.0`.
- Updated README feature set and release notes for Product Reviews module.

## [1.7.3] - 2026-03-28

### Features
- **Woo Sheets Sync:** Nuevo módulo para sincronización bidireccional entre WooCommerce y Google Sheets.
- Conexión OAuth 2.0 via proxy stateless (HMAC-signed).
- **Sheet→Woo:** Edita precios, stock, SKU directamente desde Google Sheets.
- **Woo→Sheet:** Escribe datos actuales de WooCommerce al sheet para mantenerlo actualizado.
- Crear productos simples desde el sheet (product_id=0, variation_id=0).
- Crear variaciones con combinación de atributos desde la columna D (ej. Color: Red | Size: L).
- Protección contra SKU duplicados al crear productos.
- Layout de 12 columnas optimizado con columna de atributos legible.
- Cron diario automático + botón "Sync Now" manual en el panel de administración.
- Dashboard admin con sync log, selector de productos, y link por taxonomía o categoría.
- Página de documentación in-app en inglés para clientes.
- Metabox por producto para activar/desactivar la sincronización individualmente.

### Bug Fixes
- **Woo Sheets Sync:** Se solucionó el error al asignar atributos a nuevas variaciones mediante `update_post_meta`.
- **Woo Sheets Sync:** Registro dinámico automático de términos de taxonomía y opciones de atributos locales en el producto padre al crear la variación.

## [1.6.6] - 2026-03-11

### Bug Fixes
- Fixed address autocomplete suggestion dropdown showing white text on white background — added explicit text/background colors to prevent theme inheritance

## [1.6.5] - 2026-03-11

### Features
- **WooBooster:** Added "Specific Rule" selector to Bricks query loop — pin each loop to a specific rule for Bronze/Silver/Gold-style bundles
- **FFL Dealer Finder:** Added 10 style control groups (~40 controls) on Content tab for full Bricks styling

### Bug Fixes
- **FFL Dealer Finder:** Fixed "No FFLs found" false alert when g-ffl-checkout plugin is also active (scoped all JS DOM queries to Bricks container)
- **FFL Dealer Finder:** Fixed JS not loading on Bricks native checkout (removed hard Mapbox CDN dependency, added fallback asset enqueuing via Bricks template detection)

### Refactoring
- Refactored FFL Dealer Finder CSS from ID-based to class-based selectors, removed `!important` overrides
- Replaced inline styles with CSS classes in FFL Dealer Finder render method

## [1.6.4] - 2026-03-11

### Features
- Added 10 new control groups for FFL Dealer Finder Bricks element
- Added CSS variables (`--ffl-notice-bg`, `--ffl-notice-color`) for checkout notice styling

### Fixes & Refactoring
- Refactored FFL Dealer Finder CSS to use class-based rules (`.ffl-required-notice`, etc.) and removed `!important` flags
- Updated responsive media queries to use new class names
- Updated FFL Dealer Finder element render method to use classes instead of inline styles
- Added `ffl-dealer-card` class to dynamically created dealer buttons

## [1.6.3] - 2026-03-10

### Features
- Replaced Radar.com with Mapbox address autocomplete in FFL Checkout
- Added new FFL Dealer Finder Bricks element

### Fixes & Refactoring
- Removed Mapbox web component in favor of REST API to prevent bindTo errors
- Guarded `bricks_is_builder()` and Database calls to prevent fatal errors in standard WooCommerce checkout
- Refactored wishlist controls by moving them to the Content tab and using native Bricks icon controls

## [1.6.2] - 2026-03-10

### Bug Fixes

- Various bug fixes and improvements

---

## [1.6.1] - 2026-03-08

### Bug Fixes

- Replaced wishlist shortcodes with Native Bricks Elements
- Resolved plugin activation error

---

## [1.6.0] - 2026-02-26

### 🔒 Security — Full Plugin Audit (v1 + v2)

Two comprehensive security audits were performed across all modules. This release addresses every finding.

#### HIGH

- **N+1 `get_term_by()` in matcher.php** — Added static per-request term slug cache to avoid 1000+ queries on sites with many rules
- **Import rules without size limit (DoS)** — Capped rule import at 500 rules per batch
- **XSS in build status dates (admin)** — Escaped all interpolated values inside `sprintf()` with `esc_html()` / `absint()`
- **Info disclosure in wishlist AJAX** — Response now returns only `status` + `count`, not the full product ID array
- **SVG/CSS over-sanitized in wishlist admin** — Field-specific sanitization: `wp_kses()` for SVG, `wp_strip_all_tags()` for CSS, `sanitize_text_field()` for colors
- **URL redirect without origin check (AI JS)** — `window.location.href` now validates `startsWith(window.location.origin)` before redirect
- **API keys displayed in plain text** — Changed API key fields from `type="text"` to `type="password"` with new `render_password_field()` helper

#### MEDIUM

- **Inline `<script>` in Doofinder violates CSP** — Moved price-structure-fix JS to external file enqueued via `wp_enqueue_script()`
- **Race condition in module activation** — `activate_module()` now re-reads `ffla_active_modules` from DB before write
- **N+1 in wishlist page render** — Pre-warm WP object cache with `WP_Query` before product loop
- **`json_decode` without error check (AI chat)** — Added `is_array()` fallback for malformed chat history
- **`$_GET['ffla_checked']` unsanitized** — Now passes through `sanitize_text_field(wp_unslash())`
- **Wishlist query without LIMIT** — Added `LIMIT 500` to prevent memory exhaustion on large wishlists
- **N+1 `wp_get_post_terms()` in coupon matcher** — Added static per-request product term cache
- **N+1 `wp_get_post_terms()` in trending builder** — Replaced loop with single SQL JOIN query
- **Analytics unbounded order query** — Replaced `limit: -1` with paginated 500-order batches

#### LOW

- **OpenAI API errors exposed to frontend** — Now logged server-side with generic user-facing message
- **CSS injection via custom CSS in wishlist** — Strips `@import`, `expression()`, `javascript:`, `url(data:)` patterns
- **Nonce/capability failures silent in rule form** — Changed `return` to `wp_die()` with error message
- **`headers_sent()` guard on wishlist cookies** — Prevents PHP warnings when output already started
- **UTC consistency** — Changed `current_time('mysql')` to `current_time('mysql', true)` in matcher and coupon for consistent timezone handling
- **`$product->get_price_html()` unescaped in wishlist** — Wrapped with `wp_kses_post()`

### 🧹 Cleanup

- Removed unused `FFLA_DB_VERSION` and `FFLA_PLUGIN_DIR` constants
- Bumped `Requires at least` to WordPress 6.2
- Added `Requires Plugins: woocommerce` header

---

## [1.5.2] - 2026-02-24

### Bug Fixes

- Fix coupon auto-apply + UI improvements for rule form
- Fix fatal error on rule save — pass `clean_action_groups` not `clean_actions`
- Restore page access — hide submenu flyout via CSS instead of `remove_submenu_page()`
- Fix Check for Updates button + API notice scope
- Fix `[RULE]` block format + menu via `remove_submenu_page()`

---

## [1.5.1] - 2026-02-22

### 🎯 Features - Interactive AI Chat & One-Click Rule Creation

- **Interactive AI workflow**: Removed auto-rule creation, now fully conversational
  - AI asks clarifying questions when multiple options found ("Which Glock model?")
  - User controls every step, no automatic actions
  - Chat waits for user confirmation before creating rules

- **Smart product filtering**: AI suggestions based on store inventory
  - Web search results filtered to products you actually have
  - Only recommends products confirmed in store
  - Never suggests unavailable items

- **One-click rule creation**: New "Create Rule" button in chat
  - AI generates rule JSON with complete metadata
  - Button appears when AI suggests a rule
  - Click to create rule as inactive draft
  - User reviews in editor before activation

### 🔧 Technical - Backend & Frontend Improvements

- **New AJAX endpoint**: `woobooster_ai_create_rule()`
  - Accepts rule data from frontend
  - Creates rules via existing logic
  - Returns rule ID and editor URL

- **Enhanced message parsing**: Frontend now detects rule suggestions
  - Finds `[RULE]...[/RULE]` blocks in AI messages
  - Extracts JSON rule data automatically
  - Renders "Create This Rule" button with data

- **Improved CSS styling**
  - New button styles matching design system
  - Info message type for feedback
  - Proper spacing and typography

### 🐛 Bugs Fixed

- **WordPress sidebar menu now always visible**
  - Fixed CSS selector to ensure "FFL Funnels" menu never hidden
  - Module dropdowns work correctly

### 📋 Known Improvements Over v1.5.0

- ✅ No more auto-rule creation
- ✅ User controls each step
- ✅ Only suggests products in inventory
- ✅ One-click rule creation from chat
- ✅ Safe draft-based workflow

## [1.5.0] - 2026-02-22

### 🎯 Features - AI Chat Assistant Complete Rewrite

- **Multi-turn tool orchestration**: Proper while-loop supports 8+ sequential tool calls with parallel execution
  - Previous: Only first tool call executed per turn (blocking search_store → search_web chains)
  - Now: Full sequential and parallel tool support with up to 8 turns

- **FFL-specific domain knowledge**: Enhanced system prompt
  - Includes firearms terminology, caliber compatibility, holster types, optics mounting standards
  - Caliber/caliber mappings, product type categories
  - Better reasoning about cross-sell/upsell opportunities for FFL stores

- **Smart tool workflow**: AI orchestration improvements
  - Search store for products → Search web for compatibility → Create rule with real products
  - Tool step feedback: Shows "Searching store for holsters...", "Searching web for compatibility...", etc.

- **Draft rule creation**: Security & review-focused
  - AI-generated rules now created as **inactive (status=0)** by default
  - Store owners must manually activate after review
  - Reduces risk of incorrect recommendations going live immediately

- **Direct editor redirect**: Improved UX
  - Rules redirect to edit form instead of full page reload
  - Faster iteration and adjustment workflow

- **Better UX feedback**: Tool step indicators
  - Visual icons for each tool (search store, search web, get rules, create rule)
  - Shows intermediate progress during long operations
  - Reduces user confusion during multi-step AI requests

### 🔧 Technical - Backend Refactoring

- **Proper conditions/actions saving** (Bug fix)
  - **Previous bug**: `conditions[]` and `actions[]` arrays were silently ignored during create/update
  - Rules only saved main table but not child tables (`wp_woobooster_rule_conditions`, `wp_woobooster_rule_actions`)
  - Now: Calls `WooBooster_Rule::save_conditions()` and `WooBooster_Rule::save_actions()` correctly

- **Refactored `ajax_ai_generate()`**: ~400 → ~900 lines with proper abstraction
  - Extracted tool execution into separate methods: `ai_tool_search_store()`, `ai_tool_search_web()`, `ai_tool_get_rules()`, `ai_tool_create_rule()`, `ai_tool_update_rule()`
  - Separated system prompt building: `build_ai_system_prompt()`
  - Separated tool schema definition: `get_ai_tools()`
  - Cleaner error handling with defensive checks

- **Improved error handling**
  - Defensive `is_object()` checks on transient data
  - Better error messages for OpenAI/Tavily API failures
  - Proper handling of rate limits and connection errors

### 🔒 Security

- **XSS vulnerability fixed**
  - User messages now use `textContent` (no HTML injection possible)
  - Assistant messages use `innerHTML` but pre-escaped by server with `wp_kses_post()`
  - No more direct string concatenation in DOM

### 🎨 UI/UX

- **Improved suggestion prompts**: FFL-context examples
  - "Recommend holsters for the Glock 19"
  - "Cross-sell safety gear with 9mm ammo"
  - "Suggest optics for AR-15 rifles"
  - "Cleaning kits & cases for shotguns"
  - (Previous: Very specific firearm models only)

- **Sparkle AI icon**: Better visual identity
  - Replaced generic dollar sign ($) icon
  - New icon better represents "AI" / "magic" / "automation"

- **Clear Chat button**: Added to modal header
  - One-click conversation reset
  - Maintains focus on current task

- **System message styling**
  - Success messages: Green background with checkmark-like styling
  - Error messages: Red background for visibility
  - Better visual distinction from chat messages

### 📦 Code Quality

- **Removed inline styles in JS**: All moved to CSS
  - Eliminated `style.opacity`, `style.cursor`, `style.height` manipulations
  - Cleaner JavaScript, maintainability improved

- **New CSS utilities**: Added to `woobooster-module.css`
  - `.wb-ai-steps` and `.wb-ai-step`: Tool step container and items
  - `.wb-ai-system-msg`: System message styling
  - `.wb-ai-modal__clear`: Clear button styling
  - `.wb-ai-modal__header-actions`: Header action container

### 🚀 Performance

- **No performance regression**
  - AI operations are user-initiated (admin-only)
  - Tool loop max 8 turns prevents infinite loops
  - Web search optional (Tavily API) can be disabled to reduce latency

### 📋 Known Limitations

- Rules created from AI are simplified:
  - Single condition (can be extended manually)
  - Single action (can be extended manually)
  - Multi-condition/AND-OR logic requires manual UI

- Web search (Tavily API):
  - Optional but recommended for compatibility queries
  - Requires Tavily API key in settings
  - Rate limits apply (5 requests/month on free tier)

- Chat history:
  - Stored only in browser localStorage (ephemeral)
  - Limited to last 20 messages to prevent bloat

## [1.3.1] - Earlier Release

(See GitHub releases for earlier changelog entries)

---

## Versioning

This project follows [Semantic Versioning](https://semver.org/):
- **MAJOR** version for breaking changes
- **MINOR** version for new features
- **PATCH** version for bug fixes
