=== Ordera ===
Contributors: cendysaputra
Tags: woocommerce, whatsapp, order form, quick order, leads
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Quick ordering via WhatsApp and an email form for WooCommerce, with its own submission dashboard.

== Description ==

Ordera adds one order button to WooCommerce. Every request is stored first, then sent to every enabled channel: the email goes to the admin recipients and the customer is taken to WhatsApp, so no lead is lost.

* WhatsApp and email channels, switched on or off separately. A disabled channel receives nothing.
* Buttons on single product, cart, checkout and mini cart, plus the `[ordera_button]` shortcode
* Optional WooCommerce order for each submission, with the custom status "Awaiting confirmation"
* Checkout mode: next to the regular checkout, or replacing it
* Submission dashboard under WooCommerce → Ordera: filters, search, notes, status history, bulk actions, CSV export
* WhatsApp number rotator (single, round-robin, random)
* Honeypot, per-IP rate limit and optional Cloudflare Turnstile
* HPOS compatible, templates overridable from the theme

== Installation ==

1. Make sure WooCommerce 8.0 or newer is active.
2. Upload the `ordera` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New.
3. Activate Ordera.
4. Go to WooCommerce → Settings → Ordera, enable a channel and fill in its settings.
5. The shortcode list is under WooCommerce → Settings → Ordera → Shortcodes, and on the WooCommerce → Ordera page.

== Shortcodes ==

`[ordera_button product_id="123"]`

* `product_id`: a product to order directly. Leave empty to submit the current cart.

`[ordera_form title="" description="" product_id="" buttons="yes"]`

Shows the form directly on a page instead of in a popup.

* Without `product_id` it submits the current cart and shows "Your cart is empty." while the cart is empty.
* With `product_id` it orders that product and works with an empty cart, for example on the front page.
* `buttons="no"` hides the submit button inside the form. Any `[ordera_button]` without a `product_id` on the same page then submits this form.

== Message placeholders ==

`{site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total} {product_links} {submission_link}`

* `{product_links}`: one line per product with its URL.
* `{submission_link}`: link to the submission in WP Admin.

`{items_plain}` lists the products without prices, `{item_count}` is the number of lines and `{total_qty}` the total quantity. Use them for quotation requests where prices are not shown.

== Template overrides ==

Copy a file from `ordera/templates/` to `yourtheme/ordera/` and edit it there:

* `button.php`
* `modal-form.php`
* `inline-form.php`
* `form-fields.php`
* `thank-you.php`
* `emails/admin-submission.php`
* `emails/customer-confirmation.php`

Colors and radius can be changed with CSS custom properties such as `--ordera-primary`, `--ordera-whatsapp`, `--ordera-radius`, `--ordera-button-radius`, `--ordera-input-radius`, `--ordera-input-bg` and `--ordera-input-border`.

== Hooks ==

Actions:

* `ordera_before_submission_save` ( $data )
* `ordera_submission_created` ( $submission_id, $data )
* `ordera_order_created` ( $order_id, $submission_id )
* `ordera_submission_status_changed` ( $submission_id, $old, $new )

Filters:

* `ordera_form_fields` ( $fields )
* `ordera_whatsapp_message` ( $message, $submission )
* `ordera_whatsapp_number` ( $number, $submission )
* `ordera_email_recipients` ( $recipients, $submission )
* `ordera_should_create_order` ( $bool, $submission )
* `ordera_button_html` ( $html, $channel, $context )
* `ordera_phone_country_code` ( $code ) — country code used to normalize local numbers, default `62`
* `ordera_client_ip` ( $ip )
* `ordera_locate_template` ( $path, $name )

== Changelog ==

= 1.2.0 =
* One order button: a submission is sent to every enabled channel (email and WhatsApp) at once.
* Added the general "Button label" setting, used when both channels are enabled.
* Email is required only when Email is the sole enabled channel.
* `[ordera_form]` accepts `product_id` and shows a notice for an empty cart.
* Removed the `channel` attribute from both shortcodes.
* Shortcode reference in WooCommerce → Settings → Ordera → Shortcodes and on the Ordera submissions page.
* Added the `{product_links}` and `{submission_link}` placeholders; product names in the admin email link to the product.
* Added a "Send test email" button under Settings → Ordera → Email, and the mail error is saved in the submission note when an email fails.

= 1.1.0 =
* Added the `[ordera_form]` shortcode for an inline form.
* Added an optional company field and a placeholder setting per field.
* Added the `{company}`, `{items_plain}`, `{item_count}` and `{total_qty}` placeholders.

= 1.0.0 =
* Initial release.
