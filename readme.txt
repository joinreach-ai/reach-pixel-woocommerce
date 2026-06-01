=== Pixel for OpenAI Ads ===
Contributors: joinreach
Tags: woocommerce, openai, ads, pixel, conversion-tracking
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Install the corrected OpenAI Ads pixel and send server-side conversion events to OpenAI's Conversions API. Built for WooCommerce.

== Description ==

Pixel for OpenAI Ads gives WooCommerce merchants accurate conversion tracking for ad campaigns running on OpenAI Ads.

**Why this plugin exists:** OpenAI's default pixel snippet has a bug that fires the `registration_completed` event on every single page load, which inflates registration counts and breaks campaign optimization. This plugin installs a corrected snippet AND sends server-side events via OpenAI's Conversions API so attribution survives ad-blockers.

**What it does:**

* Installs the corrected OpenAI Ads pixel in your storefront `<head>` (no `registration_completed`-on-every-page-load bug)
* Listens for WooCommerce events and sends them server-side to OpenAI's Conversions API
* Forwards page views, product views, add-to-carts, checkout starts, and orders
* Same `event_id` on browser + server events so OpenAI deduplicates correctly
* Uses Action Scheduler (bundled with WooCommerce) for retry-on-failure event delivery
* "Test Connection" button in settings — validate your Pixel ID + CAPI key in one click
* "Recent Activity" panel — see the last 10 events delivered, queued, or failed
* HPOS (custom orders table) compatible — works with modern WooCommerce
* Lightweight: no external dependencies beyond what WooCommerce already loads

**Setup (~2 minutes):**

1. Install and activate the plugin
2. Go to WooCommerce → Pixel for OpenAI Ads
3. Paste your OpenAI Pixel ID and CAPI key (both from ads.openai.com → Data Sources → Pixels)
4. Done

== Installation ==

1. From your WordPress admin, go to **Plugins → Add New** and search for "Pixel for OpenAI Ads", or upload the `.zip` directly.
2. Activate the plugin.
3. Go to **WooCommerce → Pixel for OpenAI Ads**.
4. Paste your OpenAI Pixel ID and CAPI key (both from ads.openai.com → Data Sources → Pixels), then click **Save Changes**.
5. Click **Send Test Event** to verify your credentials connect successfully.

Events will fire automatically the next time a customer visits a product page, adds to cart, starts checkout, or completes an order.

= Storing the CAPI key in wp-config.php (optional) =

If you prefer to keep secrets out of the database, define `PIXEL_OPENAI_CAPI_KEY` in your `wp-config.php` before the `/* That's all, stop editing! */` line:

`define( 'PIXEL_OPENAI_CAPI_KEY', 'your-key-here' );`

When this constant is defined, the plugin reads the key from it and the CAPI Key field on the settings page becomes disabled.

== External Services ==

This plugin sends conversion event data to OpenAI's Conversions API at `https://bzr.openai.com/v1/events`.

**What is sent:**

* Your OpenAI Pixel ID (which you provide)
* Event type (page_view, contents_viewed, items_added, checkout_started, order_created)
* Event timestamp and source URL
* Aggregate order data (currency, order total in minor units, list of products by ID and name)

**What is NOT sent:**

* Customer names, emails, phones, or addresses
* Payment information
* Any personally identifiable information about your customers

This data is sent in order to provide the plugin's conversion tracking functionality. See OpenAI's terms at https://openai.com/policies/ for details on their handling.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

Yes. This plugin requires WooCommerce. Plain WordPress sites do not have the events (orders, carts, products) that map to OpenAI's conversion taxonomy.

= Where do I find my Pixel ID and CAPI key? =

In OpenAI Ads Manager (ads.openai.com), go to Data Sources → Pixels. The Pixel ID starts with `pxl_`. The CAPI key is generated separately under the same pixel.

= Can I store the CAPI key outside the database for security? =

Yes. Define `PIXEL_OPENAI_CAPI_KEY` as a constant in your `wp-config.php` file:

`define( 'PIXEL_OPENAI_CAPI_KEY', 'your-key-here' );`

When this constant is defined, the plugin reads the key from it instead of `wp_options`, and the settings form disables the CAPI key field.

= How do I know events are being delivered? =

Go to Tools → Scheduled Actions to see queued, running, and completed event deliveries. Failed events automatically retry via Action Scheduler.

= Does this work with caching plugins? =

Yes. Server-side events fire from PHP regardless of page-cache state. Client-side pixel events fire on every page render (the snippet sits in `<head>` and runs in the browser).

= Is this plugin GDPR-compliant? =

The plugin itself stores no customer PII. It sends aggregate order and event data to OpenAI per OpenAI's data handling terms. Merchants are responsible for disclosing OpenAI's conversion-tracking as part of their own privacy policy and cookie consent flows.

== Screenshots ==

1. The plugin settings page under WooCommerce → Pixel for OpenAI Ads. Configure your Pixel ID and CAPI key, test the connection, and review the last 10 events delivered.
2. The plugin appears in the Plugins list with a quick "Settings" shortcut.
3. The Test Connection button validates your CAPI credentials with a single click — no need to place a real order to verify the integration.

== Changelog ==

= 1.0.0 =
* Initial release. Corrected pixel snippet + WooCommerce CAPI event forwarding.
* HPOS (custom orders table) compatibility.
* Test Connection button for one-click CAPI credential validation.
* Recent Activity panel showing the last 10 events delivered, queued, or failed.
* `PIXEL_OPENAI_CAPI_KEY` constant in wp-config.php as an alternative to storing the key in wp_options.

== Upgrade Notice ==

= 1.0.0 =
First release.
