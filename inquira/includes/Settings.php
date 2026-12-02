<?php
/**
 * Settings file.
 *
 * @package Inquira
 */

namespace Inquira;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'inquira';
		$this->label = __( 'Inquira', 'inquira' );

		parent::__construct();

		add_action( 'woocommerce_admin_field_inquira_shortcodes', array( $this, 'render_shortcodes_field' ) );
		add_action( 'woocommerce_admin_field_inquira_test_email', array( $this, 'render_test_email_field' ) );
	}

	/**
	 * Render the test email button and the last test result.
	 *
	 * @return void
	 */
	public function render_test_email_field() {
		$url    = wp_nonce_url( admin_url( 'admin-post.php?action=inquira_test_email' ), 'inquira_test_email' );
		$key    = 'inquira_test_email_' . get_current_user_id();
		$result = get_transient( $key );

		delete_transient( $key );
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e( 'Test email', 'inquira' ); ?></th>
			<td class="forminp">
				<a href="<?php echo esc_url( $url ); ?>" class="button"><?php esc_html_e( 'Send test email', 'inquira' ); ?></a>
				<p class="description"><?php esc_html_e( 'Sends a sample admin notification to the saved admin recipients through the same path as a real submission. Save your changes first.', 'inquira' ); ?></p>
				<?php if ( is_array( $result ) ) : ?>
					<div class="notice inline <?php echo $result['sent'] ? 'notice-success' : 'notice-error'; ?>" style="margin:12px 0 0;">
						<p>
							<?php
							if ( $result['sent'] ) {
								/* translators: %s: recipients. */
								echo esc_html( sprintf( __( 'WordPress handed the test email for %s to the mailer without errors. If it does not arrive, check Spam, All Mail and your SMTP plugin log.', 'inquira' ), $result['to'] ) );
							} else {
								/* translators: 1: recipients, 2: error message. */
								echo esc_html( sprintf( __( 'The test email to %1$s could not be sent. Error: %2$s', 'inquira' ), $result['to'], '' !== $result['error'] ? $result['error'] : __( 'none reported by wp_mail', 'inquira' ) ) );
							}
							?>
						</p>
					</div>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render the shortcode reference inside the settings table.
	 *
	 * @return void
	 */
	public function render_shortcodes_field() {
		echo '<tr valign="top"><td colspan="2" style="padding-left:0;">';
		\Inquira\Admin\Menu::render_shortcode_reference();
		echo '</td></tr>';
	}

	/**
	 * Output the settings, without a save button on the read-only shortcode section.
	 *
	 * @return void
	 */
	public function output() {
		global $current_section, $hide_save_button;

		if ( 'shortcodes' === $current_section ) {
			$hide_save_button = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce settings flag.
		}

		parent::output();
	}

	/**
	 * Get own sections.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''           => __( 'General', 'inquira' ),
			'whatsapp'   => __( 'WhatsApp', 'inquira' ),
			'email'      => __( 'Email', 'inquira' ),
			'form'       => __( 'Form', 'inquira' ),
			'antispam'   => __( 'Anti-spam', 'inquira' ),
			'shortcodes' => __( 'Shortcodes', 'inquira' ),
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$defaults = inquira_default_settings();

		return array(
			array(
				'title' => __( 'General', 'inquira' ),
				'type'  => 'title',
				'desc'  => __( 'Inquira shows one order button. A submission is saved, then sent to every enabled channel: the email is sent to the admin recipients and the customer is taken to WhatsApp. A channel that is not enabled receives nothing.', 'inquira' ),
				'id'    => 'inquira_general',
			),
			array(
				'title'   => __( 'Order form', 'inquira' ),
				'desc'    => __( 'Show the [inquira_form] order form. When unchecked, the shortcode outputs nothing.', 'inquira' ),
				'id'      => 'inquira_inline_form_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['inline_form_enabled'],
			),
			array(
				'title'    => __( 'Button label', 'inquira' ),
				'desc'     => __( 'Used when WhatsApp and Email are both enabled. With one channel, that channel\'s own button label is used.', 'inquira' ),
				'id'       => 'inquira_button_label',
				'type'     => 'text',
				'default'  => $defaults['button_label'],
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Checkout mode', 'inquira' ),
				'id'      => 'inquira_checkout_mode',
				'type'    => 'select',
				'default' => $defaults['checkout_mode'],
				'options' => array(
					'alternative' => __( 'Alternative: show Inquira buttons next to the regular checkout', 'inquira' ),
					'replace'     => __( 'Replace: hide the regular checkout and use Inquira only', 'inquira' ),
				),
			),
			array(
				'title'   => __( 'Button placement', 'inquira' ),
				'id'      => 'inquira_button_placements',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => $defaults['button_placements'],
				'options' => array(
					'single_product' => __( 'Single product', 'inquira' ),
					'cart'           => __( 'Cart', 'inquira' ),
					'checkout'       => __( 'Checkout', 'inquira' ),
					'mini_cart'      => __( 'Mini cart', 'inquira' ),
				),
			),
			array(
				'title'   => __( 'Create WooCommerce order', 'inquira' ),
				'desc'    => __( 'Create an order for every submission', 'inquira' ),
				'id'      => 'inquira_create_order',
				'type'    => 'checkbox',
				'default' => $defaults['create_order'],
			),
			array(
				'title'   => __( 'Initial order status', 'inquira' ),
				'id'      => 'inquira_order_status',
				'type'    => 'select',
				'default' => $defaults['order_status'],
				'options' => wc_get_order_statuses(),
			),
			array(
				'title'   => __( 'Sync converted status', 'inquira' ),
				'desc'    => __( 'Move the linked order to Processing when a submission is marked as converted', 'inquira' ),
				'id'      => 'inquira_sync_converted',
				'type'    => 'checkbox',
				'default' => $defaults['sync_converted'],
			),
			array(
				'title'   => __( 'Empty cart after submit', 'inquira' ),
				'desc'    => __( 'Empty the cart after a successful cart submission', 'inquira' ),
				'id'      => 'inquira_clear_cart',
				'type'    => 'checkbox',
				'default' => $defaults['clear_cart'],
			),
			array(
				'title'    => __( 'Thank-you page', 'inquira' ),
				'desc'     => __( 'Shown when WhatsApp is not enabled. Leave empty to show the confirmation inside the form.', 'inquira' ),
				'id'       => 'inquira_thankyou_page_id',
				'type'     => 'single_select_page',
				'default'  => '',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Delete data on uninstall', 'inquira' ),
				'desc'    => __( 'Remove all Inquira tables and settings when the plugin is deleted', 'inquira' ),
				'id'      => 'inquira_delete_data_on_uninstall',
				'type'    => 'checkbox',
				'default' => $defaults['delete_data_on_uninstall'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'inquira_general',
			),
		);
	}

	/**
	 * WhatsApp settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_whatsapp_section() {
		$defaults = inquira_default_settings();

		return array(
			array(
				'title' => __( 'WhatsApp', 'inquira' ),
				'type'  => 'title',
				'id'    => 'inquira_whatsapp',
			),
			array(
				'title'   => __( 'Enable', 'inquira' ),
				'desc'    => __( 'Enable the WhatsApp channel', 'inquira' ),
				'id'      => 'inquira_whatsapp_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['whatsapp_enabled'],
			),
			array(
				'title'   => __( 'Button label', 'inquira' ),
				'id'      => 'inquira_whatsapp_label',
				'type'    => 'text',
				'default' => $defaults['whatsapp_label'],
			),
			array(
				'title'    => __( 'Destination numbers', 'inquira' ),
				'desc'     => __( 'One number per line, including the country code.', 'inquira' ),
				'id'       => 'inquira_whatsapp_numbers',
				'type'     => 'textarea',
				'css'      => 'min-width:300px;height:100px;',
				'default'  => $defaults['whatsapp_numbers'],
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Number selection', 'inquira' ),
				'id'      => 'inquira_whatsapp_mode',
				'type'    => 'select',
				'default' => $defaults['whatsapp_mode'],
				'options' => array(
					'single' => __( 'Single: always use the first number', 'inquira' ),
					'rotate' => __( 'Rotate: round-robin through the numbers', 'inquira' ),
					'random' => __( 'Random: pick a random number', 'inquira' ),
				),
			),
			array(
				'title'   => __( 'Message template', 'inquira' ),
				'desc'    => __( 'Placeholders: {site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total} {product_links} {submission_link}. Use {items_plain} for a product list without prices, {product_links} for a link to each product and {submission_link} for the submission page in WP Admin.', 'inquira' ),
				'id'      => 'inquira_whatsapp_template',
				'type'    => 'textarea',
				'css'     => 'min-width:400px;height:220px;',
				'default' => $defaults['whatsapp_template'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'inquira_whatsapp',
			),
		);
	}

	/**
	 * Email settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_email_section() {
		$defaults = inquira_default_settings();

		return array(
			array(
				'title' => __( 'Email', 'inquira' ),
				'type'  => 'title',
				'desc'  => __( 'Subject placeholders: {site_name} {submission_id} {order_id} {name} {phone} {email} {company} {total}', 'inquira' ),
				'id'    => 'inquira_email',
			),
			array(
				'title'   => __( 'Enable', 'inquira' ),
				'desc'    => __( 'Enable the email form channel', 'inquira' ),
				'id'      => 'inquira_email_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['email_enabled'],
			),
			array(
				'title'   => __( 'Button label', 'inquira' ),
				'id'      => 'inquira_email_label',
				'type'    => 'text',
				'default' => $defaults['email_label'],
			),
			array(
				'title'    => __( 'Admin recipients', 'inquira' ),
				'desc'     => __( 'Separate multiple addresses with commas.', 'inquira' ),
				'id'       => 'inquira_email_recipients',
				'type'     => 'text',
				'css'      => 'min-width:400px;',
				'default'  => $defaults['email_recipients'],
				'desc_tip' => true,
			),
			array(
				'type'      => 'inquira_test_email',
				'id'        => 'inquira_test_email',
				'is_option' => false,
			),
			array(
				'title'   => __( 'Admin subject', 'inquira' ),
				'id'      => 'inquira_email_subject_admin',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => $defaults['email_subject_admin'],
			),
			array(
				'title'   => __( 'Customer subject', 'inquira' ),
				'id'      => 'inquira_email_subject_customer',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => $defaults['email_subject_customer'],
			),
			array(
				'title'   => __( 'Customer confirmation', 'inquira' ),
				'desc'    => __( 'Send a confirmation email to the customer', 'inquira' ),
				'id'      => 'inquira_email_customer_confirmation',
				'type'    => 'checkbox',
				'default' => $defaults['email_customer_confirmation'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'inquira_email',
			),
		);
	}

	/**
	 * Form settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_form_section() {
		$defaults = inquira_default_settings();
		$names    = array(
			'name'    => __( 'Name', 'inquira' ),
			'phone'   => __( 'Phone', 'inquira' ),
			'email'   => __( 'Email', 'inquira' ),
			'company' => __( 'Company', 'inquira' ),
			'address' => __( 'Address', 'inquira' ),
			'note'    => __( 'Note', 'inquira' ),
		);

		$settings = array(
			array(
				'title' => __( 'Form fields', 'inquira' ),
				'type'  => 'title',
				'desc'  => __( 'Name and phone are always required while WhatsApp is enabled. Email is required only when Email is the sole enabled channel. See the Shortcodes section to show the form directly on a page.', 'inquira' ),
				'id'    => 'inquira_form',
			),
		);

		foreach ( $names as $key => $name ) {
			$settings[] = array(
				'title'         => $name,
				'desc'          => __( 'Show this field', 'inquira' ),
				'id'            => 'inquira_field_' . $key . '_enabled',
				'type'          => 'checkbox',
				'default'       => $defaults[ 'field_' . $key . '_enabled' ],
				'checkboxgroup' => 'start',
			);
			$settings[] = array(
				'desc'          => __( 'Required', 'inquira' ),
				'id'            => 'inquira_field_' . $key . '_required',
				'type'          => 'checkbox',
				'default'       => $defaults[ 'field_' . $key . '_required' ],
				'checkboxgroup' => 'end',
			);
			$settings[] = array(
				/* translators: %s: field name. */
				'title'   => sprintf( __( '%s label', 'inquira' ), $name ),
				'id'      => 'inquira_field_' . $key . '_label',
				'type'    => 'text',
				'default' => $defaults[ 'field_' . $key . '_label' ],
			);
			$settings[] = array(
				/* translators: %s: field name. */
				'title'   => sprintf( __( '%s placeholder', 'inquira' ), $name ),
				'id'      => 'inquira_field_' . $key . '_placeholder',
				'type'    => 'text',
				'default' => '',
			);
		}

		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'inquira_form',
		);

		return $settings;
	}

	/**
	 * Shortcodes reference, read only.
	 *
	 * @return array
	 */
	protected function get_settings_for_shortcodes_section() {
		return array(
			array(
				'title' => __( 'Shortcodes', 'inquira' ),
				'type'  => 'title',
				'desc'  => __( 'Paste a shortcode into any page, post or page builder text block.', 'inquira' ),
				'id'    => 'inquira_shortcodes',
			),
			array(
				'type'      => 'inquira_shortcodes',
				'id'        => 'inquira_shortcodes_list',
				'is_option' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'inquira_shortcodes',
			),
		);
	}

	/**
	 * Antispam settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_antispam_section() {
		$defaults = inquira_default_settings();

		return array(
			array(
				'title' => __( 'Anti-spam', 'inquira' ),
				'type'  => 'title',
				'desc'  => __( 'The honeypot field is always active.', 'inquira' ),
				'id'    => 'inquira_antispam',
			),
			array(
				'title'             => __( 'Rate limit: submissions', 'inquira' ),
				'desc'              => __( 'Maximum submissions per IP address within the time window.', 'inquira' ),
				'id'                => 'inquira_rate_limit_max',
				'type'              => 'number',
				'default'           => $defaults['rate_limit_max'],
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
				'desc_tip'          => true,
			),
			array(
				'title'             => __( 'Rate limit: window (minutes)', 'inquira' ),
				'id'                => 'inquira_rate_limit_window',
				'type'              => 'number',
				'default'           => $defaults['rate_limit_window'],
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
			),
			array(
				'title'    => __( 'Visitor IP source', 'inquira' ),
				'desc'     => __( 'Used by the rate limit. Keep "Direct connection" unless the site is behind Cloudflare or another proxy; otherwise every visitor shares the proxy IP. Never pick a header your server does not set, because visitors can forge it.', 'inquira' ),
				'id'       => 'inquira_ip_source',
				'type'     => 'select',
				'default'  => $defaults['ip_source'],
				'options'  => array(
					'remote_addr'     => __( 'Direct connection (REMOTE_ADDR)', 'inquira' ),
					'cloudflare'      => __( 'Cloudflare (CF-Connecting-IP)', 'inquira' ),
					'x_real_ip'       => __( 'Proxy: X-Real-IP', 'inquira' ),
					'x_forwarded_for' => __( 'Proxy: X-Forwarded-For (last entry)', 'inquira' ),
				),
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Cloudflare Turnstile', 'inquira' ),
				'desc'    => __( 'Protect the form with Cloudflare Turnstile', 'inquira' ),
				'id'      => 'inquira_turnstile_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['turnstile_enabled'],
			),
			array(
				'title'   => __( 'Turnstile site key', 'inquira' ),
				'id'      => 'inquira_turnstile_site_key',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => '',
			),
			array(
				'title'   => __( 'Turnstile secret key', 'inquira' ),
				'id'      => 'inquira_turnstile_secret_key',
				'type'    => 'password',
				'css'     => 'min-width:400px;',
				'default' => '',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'inquira_antispam',
			),
		);
	}
}
