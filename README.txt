=== Tpay Quick Payments ===
Contributors: tpay
Tags: tpay, payments, upi, wordpress, quick, simple
Requires at least: 3.0.1
Tested up to: 6.x
Stable tag: 1.0.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Allows you to easily sell items using Tpay Checkout (`https://api.21t.cc/form/checkout.js`) on any WordPress post or page.

== Description ==

This is the official **Tpay Quick Payments** plugin for WordPress merchants. You can place a `[TPAY]` shortcode on any post or page and configure the item details via custom fields:

1. Create or edit a post/page and add custom fields (`name`, `description`, `amount`).
2. Insert `[TPAY]` where you want the Pay button to appear.
3. Clicking Pay creates a Tpay Order via `https://api.21t.cc/api/v1/`, opens Tpay Checkout, and verifies the payment signature on completion.

== Dependencies ==

1. WordPress v3.0.1 or later
2. PHP v5.6 or later with `php-curl` and `php-json` extensions enabled

== Installation ==

1. Upload the `tpay-wordpress` folder to your `/wp-content/plugins/` directory.
2. Activate **Tpay Quick Payments** from the **Plugins** menu in WordPress Admin.

== Get Your API Credentials ==

Obtain your **Key ID** and **Key Secret** from:
https://21t.cc/payment-gateway/apis/apikey

== Configuration ==

1. Go to **Tpay** in the WordPress Admin left sidebar (`admin.php?page=tpay`).
2. Check **Enable Tpay Payment Module**.
3. Enter your **Title**, **Description**, **Key ID**, and **Key Secret** from https://21t.cc/payment-gateway/apis/apikey.
4. Select **Payment Action** (`Authorize and Capture` or `Authorize`) and click **Save Changes**.

== Customization (Shortcode & Page Metadata) ==

On any post or page containing `[TPAY]`, add the following Custom Fields (enable Custom Fields in Screen Options / Preferences if hidden):

1. `name` — Product or item name.
2. `description` — Product description.
3. `amount` — Amount in INR (minimum `1`).

== Support ==

Visit https://support.21t.cc or http://support.21t.cc/new-ticket for support requests.
