<?php
/**
 * Settings file.
 *
 * @package Ordera
 */

namespace Ordera;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'ordera';
		$this->label = __( 'Ordera', 'ordera' );

		parent::__construct();

		add_action( 'woocommerce_admin_field_ordera_shortcodes', array( $this, 'render_shortcodes_field' ) );
		add_action( 'woocommerce_admin_field_ordera_test_email', array( $this, 'render_test_email_field' ) );
	}

	/**
	 * Render the test email button and the last test result.
	 *
	 * @return void
	 */
	public function render_test_email_field() {
		$url    = wp_nonce_url( admin_url( 'admin-post.php?action=ordera_test_email' ), 'ordera_test_email' );
		$key    = 'ordera_test_email_' . get_current_user_id();
		$result = get_transient( $key );

		delete_transient( $key );
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php esc_html_e( 'Test email', 'ordera' ); ?></th>
			<td class="forminp">
				<a href="<?php echo esc_url( $url ); ?>" class="button"><?php esc_html_e( 'Send test email', 'ordera' ); ?></a>
				<p class="description"><?php esc_html_e( 'Sends a sample admin notification to the saved admin recipients through the same path as a real submission. Save your changes first.', 'ordera' ); ?></p>
				<?php if ( is_array( $result ) ) : ?>
					<div class="notice inline <?php echo $result['sent'] ? 'notice-success' : 'notice-error'; ?>" style="margin:12px 0 0;">
						<p>
							<?php
							if ( $result['sent'] ) {
								/* translators: %s: recipients. */
								echo esc_html( sprintf( __( 'WordPress handed the test email for %s to the mailer without errors. If it does not arrive, check Spam, All Mail and your SMTP plugin log.', 'ordera' ), $result['to'] ) );
							} else {
								/* translators: 1: recipients, 2: error message. */
								echo esc_html( sprintf( __( 'The test email to %1$s could not be sent. Error: %2$s', 'ordera' ), $result['to'], '' !== $result['error'] ? $result['error'] : __( 'none reported by wp_mail', 'ordera' ) ) );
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
		\Ordera\Admin\Menu::render_shortcode_reference();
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
			''           => __( 'General', 'ordera' ),
			'whatsapp'   => __( 'WhatsApp', 'ordera' ),
			'email'      => __( 'Email', 'ordera' ),
			'form'       => __( 'Form', 'ordera' ),
			'antispam'   => __( 'Anti-spam', 'ordera' ),
			'shortcodes' => __( 'Shortcodes', 'ordera' ),
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$defaults = ordera_default_settings();

		return array(
			array(
				'title' => __( 'General', 'ordera' ),
				'type'  => 'title',
				'desc'  => __( 'Ordera shows one order button. A submission is saved, then sent to every enabled channel: the email is sent to the admin recipients and the customer is taken to WhatsApp. A channel that is not enabled receives nothing.', 'ordera' ),
				'id'    => 'ordera_general',
			),
			array(
				'title'    => __( 'Button label', 'ordera' ),
				'desc'     => __( 'Used when WhatsApp and Email are both enabled. With one channel, that channel\'s own button label is used.', 'ordera' ),
				'id'       => 'ordera_button_label',
				'type'     => 'text',
				'default'  => $defaults['button_label'],
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Checkout mode', 'ordera' ),
				'id'      => 'ordera_checkout_mode',
				'type'    => 'select',
				'default' => $defaults['checkout_mode'],
				'options' => array(
					'alternative' => __( 'Alternative: show Ordera buttons next to the regular checkout', 'ordera' ),
					'replace'     => __( 'Replace: hide the regular checkout and use Ordera only', 'ordera' ),
				),
			),
			array(
				'title'   => __( 'Button placement', 'ordera' ),
				'id'      => 'ordera_button_placements',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'default' => $defaults['button_placements'],
				'options' => array(
					'single_product' => __( 'Single product', 'ordera' ),
					'cart'           => __( 'Cart', 'ordera' ),
					'checkout'       => __( 'Checkout', 'ordera' ),
					'mini_cart'      => __( 'Mini cart', 'ordera' ),
				),
			),
			array(
				'title'   => __( 'Create WooCommerce order', 'ordera' ),
				'desc'    => __( 'Create an order for every submission', 'ordera' ),
				'id'      => 'ordera_create_order',
				'type'    => 'checkbox',
				'default' => $defaults['create_order'],
			),
			array(
				'title'   => __( 'Initial order status', 'ordera' ),
				'id'      => 'ordera_order_status',
				'type'    => 'select',
				'default' => $defaults['order_status'],
				'options' => wc_get_order_statuses(),
			),
			array(
				'title'   => __( 'Sync converted status', 'ordera' ),
				'desc'    => __( 'Move the linked order to Processing when a submission is marked as converted', 'ordera' ),
				'id'      => 'ordera_sync_converted',
				'type'    => 'checkbox',
				'default' => $defaults['sync_converted'],
			),
			array(
				'title'   => __( 'Empty cart after submit', 'ordera' ),
				'desc'    => __( 'Empty the cart after a successful cart submission', 'ordera' ),
				'id'      => 'ordera_clear_cart',
				'type'    => 'checkbox',
				'default' => $defaults['clear_cart'],
			),
			array(
				'title'    => __( 'Thank-you page', 'ordera' ),
				'desc'     => __( 'Shown when WhatsApp is not enabled. Leave empty to show the confirmation inside the form.', 'ordera' ),
				'id'       => 'ordera_thankyou_page_id',
				'type'     => 'single_select_page',
				'default'  => '',
				'class'    => 'wc-enhanced-select-nostd',
				'css'      => 'min-width:300px;',
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Delete data on uninstall', 'ordera' ),
				'desc'    => __( 'Remove all Ordera tables and settings when the plugin is deleted', 'ordera' ),
				'id'      => 'ordera_delete_data_on_uninstall',
				'type'    => 'checkbox',
				'default' => $defaults['delete_data_on_uninstall'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ordera_general',
			),
		);
	}

	/**
	 * WhatsApp settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_whatsapp_section() {
		$defaults = ordera_default_settings();

		return array(
			array(
				'title' => __( 'WhatsApp', 'ordera' ),
				'type'  => 'title',
				'id'    => 'ordera_whatsapp',
			),
			array(
				'title'   => __( 'Enable', 'ordera' ),
				'desc'    => __( 'Enable the WhatsApp channel', 'ordera' ),
				'id'      => 'ordera_whatsapp_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['whatsapp_enabled'],
			),
			array(
				'title'   => __( 'Button label', 'ordera' ),
				'id'      => 'ordera_whatsapp_label',
				'type'    => 'text',
				'default' => $defaults['whatsapp_label'],
			),
			array(
				'title'    => __( 'Destination numbers', 'ordera' ),
				'desc'     => __( 'One number per line, including the country code.', 'ordera' ),
				'id'       => 'ordera_whatsapp_numbers',
				'type'     => 'textarea',
				'css'      => 'min-width:300px;height:100px;',
				'default'  => $defaults['whatsapp_numbers'],
				'desc_tip' => true,
			),
			array(
				'title'   => __( 'Number selection', 'ordera' ),
				'id'      => 'ordera_whatsapp_mode',
				'type'    => 'select',
				'default' => $defaults['whatsapp_mode'],
				'options' => array(
					'single' => __( 'Single: always use the first number', 'ordera' ),
					'rotate' => __( 'Rotate: round-robin through the numbers', 'ordera' ),
					'random' => __( 'Random: pick a random number', 'ordera' ),
				),
			),
			array(
				'title'   => __( 'Message template', 'ordera' ),
				'desc'    => __( 'Placeholders: {site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total} {product_links} {submission_link}. Use {items_plain} for a product list without prices, {product_links} for a link to each product and {submission_link} for the submission page in WP Admin.', 'ordera' ),
				'id'      => 'ordera_whatsapp_template',
				'type'    => 'textarea',
				'css'     => 'min-width:400px;height:220px;',
				'default' => $defaults['whatsapp_template'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ordera_whatsapp',
			),
		);
	}

	/**
	 * Email settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_email_section() {
		$defaults = ordera_default_settings();

		return array(
			array(
				'title' => __( 'Email', 'ordera' ),
				'type'  => 'title',
				'desc'  => __( 'Subject placeholders: {site_name} {submission_id} {order_id} {name} {phone} {email} {company} {total}', 'ordera' ),
				'id'    => 'ordera_email',
			),
			array(
				'title'   => __( 'Enable', 'ordera' ),
				'desc'    => __( 'Enable the email form channel', 'ordera' ),
				'id'      => 'ordera_email_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['email_enabled'],
			),
			array(
				'title'   => __( 'Button label', 'ordera' ),
				'id'      => 'ordera_email_label',
				'type'    => 'text',
				'default' => $defaults['email_label'],
			),
			array(
				'title'    => __( 'Admin recipients', 'ordera' ),
				'desc'     => __( 'Separate multiple addresses with commas.', 'ordera' ),
				'id'       => 'ordera_email_recipients',
				'type'     => 'text',
				'css'      => 'min-width:400px;',
				'default'  => $defaults['email_recipients'],
				'desc_tip' => true,
			),
			array(
				'type'      => 'ordera_test_email',
				'id'        => 'ordera_test_email',
				'is_option' => false,
			),
			array(
				'title'   => __( 'Admin subject', 'ordera' ),
				'id'      => 'ordera_email_subject_admin',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => $defaults['email_subject_admin'],
			),
			array(
				'title'   => __( 'Customer subject', 'ordera' ),
				'id'      => 'ordera_email_subject_customer',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => $defaults['email_subject_customer'],
			),
			array(
				'title'   => __( 'Customer confirmation', 'ordera' ),
				'desc'    => __( 'Send a confirmation email to the customer', 'ordera' ),
				'id'      => 'ordera_email_customer_confirmation',
				'type'    => 'checkbox',
				'default' => $defaults['email_customer_confirmation'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ordera_email',
			),
		);
	}

	/**
	 * Form settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_form_section() {
		$defaults = ordera_default_settings();
		$names    = array(
			'name'    => __( 'Name', 'ordera' ),
			'phone'   => __( 'Phone', 'ordera' ),
			'email'   => __( 'Email', 'ordera' ),
			'company' => __( 'Company', 'ordera' ),
			'address' => __( 'Address', 'ordera' ),
			'note'    => __( 'Note', 'ordera' ),
		);

		$settings = array(
			array(
				'title' => __( 'Form fields', 'ordera' ),
				'type'  => 'title',
				'desc'  => __( 'Name and phone are always required while WhatsApp is enabled. Email is required only when Email is the sole enabled channel. See the Shortcodes section to show the form directly on a page.', 'ordera' ),
				'id'    => 'ordera_form',
			),
		);

		foreach ( $names as $key => $name ) {
			$settings[] = array(
				'title'         => $name,
				'desc'          => __( 'Show this field', 'ordera' ),
				'id'            => 'ordera_field_' . $key . '_enabled',
				'type'          => 'checkbox',
				'default'       => $defaults[ 'field_' . $key . '_enabled' ],
				'checkboxgroup' => 'start',
			);
			$settings[] = array(
				'desc'          => __( 'Required', 'ordera' ),
				'id'            => 'ordera_field_' . $key . '_required',
				'type'          => 'checkbox',
				'default'       => $defaults[ 'field_' . $key . '_required' ],
				'checkboxgroup' => 'end',
			);
			$settings[] = array(
				/* translators: %s: field name. */
				'title'   => sprintf( __( '%s label', 'ordera' ), $name ),
				'id'      => 'ordera_field_' . $key . '_label',
				'type'    => 'text',
				'default' => $defaults[ 'field_' . $key . '_label' ],
			);
			$settings[] = array(
				/* translators: %s: field name. */
				'title'   => sprintf( __( '%s placeholder', 'ordera' ), $name ),
				'id'      => 'ordera_field_' . $key . '_placeholder',
				'type'    => 'text',
				'default' => '',
			);
		}

		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'ordera_form',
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
				'title' => __( 'Shortcodes', 'ordera' ),
				'type'  => 'title',
				'desc'  => __( 'Paste a shortcode into any page, post or page builder text block.', 'ordera' ),
				'id'    => 'ordera_shortcodes',
			),
			array(
				'type'      => 'ordera_shortcodes',
				'id'        => 'ordera_shortcodes_list',
				'is_option' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ordera_shortcodes',
			),
		);
	}

	/**
	 * Antispam settings.
	 *
	 * @return array
	 */
	protected function get_settings_for_antispam_section() {
		$defaults = ordera_default_settings();

		return array(
			array(
				'title' => __( 'Anti-spam', 'ordera' ),
				'type'  => 'title',
				'desc'  => __( 'The honeypot field is always active.', 'ordera' ),
				'id'    => 'ordera_antispam',
			),
			array(
				'title'             => __( 'Rate limit: submissions', 'ordera' ),
				'desc'              => __( 'Maximum submissions per IP address within the time window.', 'ordera' ),
				'id'                => 'ordera_rate_limit_max',
				'type'              => 'number',
				'default'           => $defaults['rate_limit_max'],
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
				'desc_tip'          => true,
			),
			array(
				'title'             => __( 'Rate limit: window (minutes)', 'ordera' ),
				'id'                => 'ordera_rate_limit_window',
				'type'              => 'number',
				'default'           => $defaults['rate_limit_window'],
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
			),
			array(
				'title'   => __( 'Cloudflare Turnstile', 'ordera' ),
				'desc'    => __( 'Protect the form with Cloudflare Turnstile', 'ordera' ),
				'id'      => 'ordera_turnstile_enabled',
				'type'    => 'checkbox',
				'default' => $defaults['turnstile_enabled'],
			),
			array(
				'title'   => __( 'Turnstile site key', 'ordera' ),
				'id'      => 'ordera_turnstile_site_key',
				'type'    => 'text',
				'css'     => 'min-width:400px;',
				'default' => '',
			),
			array(
				'title'   => __( 'Turnstile secret key', 'ordera' ),
				'id'      => 'ordera_turnstile_secret_key',
				'type'    => 'password',
				'css'     => 'min-width:400px;',
				'default' => '',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'ordera_antispam',
			),
		);
	}
}
