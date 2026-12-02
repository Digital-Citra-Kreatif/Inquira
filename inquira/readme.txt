=== Inquira ===
Contributors: cendysaputra
Tags: woocommerce, whatsapp, order form, quick order, leads
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Quick ordering via WhatsApp and an email form for WooCommerce, with its own submission dashboard.

== Description ==

Inquira adds one order button to WooCommerce. Every request is stored first, then sent to every enabled channel: the email goes to the admin recipients and the customer is taken to WhatsApp, so no lead is lost.

* WhatsApp and email channels, switched on or off separately. A disabled channel receives nothing.
* Buttons on single product, cart, checkout and mini cart, plus the `[inquira_button]` shortcode
* Optional WooCommerce order for each submission, with the custom status "Awaiting confirmation"
* Checkout mode: next to the regular checkout, or replacing it
* Submission dashboard under WooCommerce → Inquira: filters, search, notes, status history, bulk actions, CSV export
* WhatsApp number rotator (single, round-robin, random)
* Honeypot, per-IP rate limit (with a configurable visitor IP source for Cloudflare or proxies), input length limits and optional Cloudflare Turnstile
* HPOS compatible, templates overridable from the theme

== Installation ==

1. Make sure WooCommerce 8.0 or newer is active.
2. Upload the `inquira` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New.
3. Activate Inquira.
4. Go to WooCommerce → Settings → Inquira, enable a channel and fill in its settings.
5. The shortcode list is under WooCommerce → Settings → Inquira → Shortcodes, and on the WooCommerce → Inquira page.

== Shortcodes ==

`[inquira_button product_id="123"]`

* `product_id`: a product to order directly. Leave empty to submit the current cart.

`[inquira_form title="" description="" product_id="" buttons="yes"]`

Shows the form directly on a page instead of in a popup.

* Without `product_id` it submits the current cart and shows "Your cart is empty." while the cart is empty.
* With `product_id` it orders that product and works with an empty cart, for example on the front page.
* `buttons="no"` hides the submit button inside the form. Any `[inquira_button]` without a `product_id` on the same page then submits this form.

== Message placeholders ==

`{site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total} {product_links} {submission_link}`

* `{product_links}`: one line per product with its URL.
* `{submission_link}`: link to the submission in WP Admin.

`{items_plain}` lists the products without prices, `{item_count}` is the number of lines and `{total_qty}` the total quantity. Use them for quotation requests where prices are not shown.

== Template overrides ==

Copy a file from `inquira/templates/` to `yourtheme/inquira/` and edit it there:

* `button.php`
* `modal-form.php`
* `inline-form.php`
* `form-fields.php`
* `thank-you.php`
* `emails/admin-submission.php`
* `emails/customer-confirmation.php`

Colors and radius can be changed with CSS custom properties such as `--inquira-primary`, `--inquira-whatsapp`, `--inquira-radius`, `--inquira-button-radius`, `--inquira-input-radius`, `--inquira-input-bg` and `--inquira-input-border`.

== Hooks ==

Actions:

* `inquira_before_submission_save` ( $data )
* `inquira_submission_created` ( $submission_id, $data )
* `inquira_order_created` ( $order_id, $submission_id )
* `inquira_submission_status_changed` ( $submission_id, $old, $new )

Filters:

* `inquira_form_fields` ( $fields )
* `inquira_whatsapp_message` ( $message, $submission )
* `inquira_whatsapp_number` ( $number, $submission )
* `inquira_email_recipients` ( $recipients, $submission )
* `inquira_should_create_order` ( $bool, $submission )
* `inquira_button_html` ( $html, $channel, $context )
* `inquira_phone_country_code` ( $code ) — country code used to normalize local numbers, default `62`
* `inquira_client_ip` ( $ip )
* `inquira_locate_template` ( $path, $name )

== Changelog ==

= 1.1.0 =
* Add: "Order form" setting to show or hide the [inquira_form] shortcode.
* Add: Price (per unit) column in the admin and customer email product table.
* Tweak: Email tables now have borders and inline styles for consistent rendering in mail clients.

= 1.0.0 =
* Initial release.
