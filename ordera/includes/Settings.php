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
	}

	/**
	 * Get own sections.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''         => __( 'General', 'ordera' ),
			'whatsapp' => __( 'WhatsApp', 'ordera' ),
			'email'    => __( 'Email', 'ordera' ),
			'form'     => __( 'Form', 'ordera' ),
			'antispam' => __( 'Anti-spam', 'ordera' ),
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
				'id'    => 'ordera_general',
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
				'desc'     => __( 'Used by the email channel. Leave empty to show the confirmation inside the form popup.', 'ordera' ),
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
				'desc'    => __( 'Placeholders: {site_name} {submission_id} {order_id} {name} {phone} {email} {company} {address} {note} {items} {items_plain} {item_count} {total_qty} {total}. Use {items_plain} for a product list without prices.', 'ordera' ),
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
				'desc'  => __( 'Name and phone are always required for WhatsApp. Email is always required for the email channel. Use the [ordera_form] shortcode to show the form directly on a page.', 'ordera' ),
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
