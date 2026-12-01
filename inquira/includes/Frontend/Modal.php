<?php
/**
 * Modal file.
 *
 * @package Inquira
 */

namespace Inquira\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Modal class.
 */
class Modal {

	/**
	 * Request flag.
	 *
	 * @var bool
	 */
	private static $requested = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_footer', array( $this, 'render' ), 5 );
	}

	/**
	 * Request assets.
	 *
	 * @return void
	 */
	public static function request() {
		self::$requested = true;

		if ( ! wp_script_is( 'inquira-frontend', 'registered' ) ) {
			return;
		}

		wp_enqueue_style( 'inquira-frontend' );
		wp_enqueue_script( 'inquira-frontend' );

		if ( self::is_turnstile_active() ) {
			wp_enqueue_script( 'inquira-turnstile' );
		}
	}

	/**
	 * Is turnstile active.
	 *
	 * @return bool
	 */
	public static function is_turnstile_active() {
		return inquira_is_enabled( 'turnstile_enabled' )
			&& '' !== (string) inquira_get_setting( 'turnstile_site_key' )
			&& '' !== (string) inquira_get_setting( 'turnstile_secret_key' );
	}

	/**
	 * Register assets.
	 *
	 * @return void
	 */
	public function register_assets() {
		$script_args = array(
			'strategy'  => 'defer',
			'in_footer' => true,
		);

		wp_register_style( 'inquira-frontend', INQUIRA_URL . 'assets/css/inquira.css', array(), INQUIRA_VERSION );
		wp_register_script( 'inquira-frontend', INQUIRA_URL . 'assets/js/inquira.js', array(), INQUIRA_VERSION, $script_args );
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External unversioned script.
		wp_register_script( 'inquira-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, $script_args );

		$config = array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'turnstileSiteKey' => self::is_turnstile_active() ? (string) inquira_get_setting( 'turnstile_site_key' ) : '',
			'i18n'             => array(
				'error'         => __( 'Something went wrong. Please try again.', 'inquira' ),
				'selectOptions' => __( 'Please select the product options first.', 'inquira' ),
				'required'      => __( 'Please fill in all required fields.', 'inquira' ),
				'sending'       => __( 'Sending…', 'inquira' ),
				'redirecting'   => __( 'Opening WhatsApp…', 'inquira' ),
				'redirectLink'  => __( 'Tap here if WhatsApp does not open', 'inquira' ),
			),
		);

		wp_add_inline_script(
			'inquira-frontend',
			'window.Inquira = window.Inquira || {}; window.Inquira.config = ' . wp_json_encode( $config ) . ';',
			'before'
		);

		if ( self::$requested ) {
			self::request();
		}
	}

	/**
	 * Get the enabled form fields for all enabled channels combined.
	 *
	 * @return array
	 */
	public static function get_fields_config() {
		$fields = array();

		foreach ( inquira_get_form_fields( array_keys( inquira_get_enabled_channels() ) ) as $key => $field ) {
			if ( ! empty( $field['enabled'] ) ) {
				$fields[ $key ] = $field;
			}
		}

		return $fields;
	}

	/**
	 * Get prefill values.
	 *
	 * @return array
	 */
	public static function get_prefill_values() {
		$customer = is_user_logged_in() ? WC()->customer : null;

		if ( ! $customer ) {
			return array();
		}

		return array(
			'name'    => trim( $customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name() ),
			'phone'   => $customer->get_billing_phone(),
			'email'   => $customer->get_billing_email(),
			'company' => $customer->get_billing_company(),
		);
	}

	/**
	 * Render output.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! self::$requested || empty( inquira_get_enabled_channels() ) ) {
			return;
		}

		inquira_get_template(
			'modal-form.php',
			array(
				'channel'   => inquira_get_primary_channel(),
				'fields'    => self::get_fields_config(),
				'values'    => self::get_prefill_values(),
				'turnstile' => self::is_turnstile_active(),
			)
		);
	}
}
