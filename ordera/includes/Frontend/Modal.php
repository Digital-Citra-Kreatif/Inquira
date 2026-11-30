<?php
/**
 * Modal file.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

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

		if ( ! wp_script_is( 'ordera-frontend', 'registered' ) ) {
			return;
		}

		wp_enqueue_style( 'ordera-frontend' );
		wp_enqueue_script( 'ordera-frontend' );

		if ( self::is_turnstile_active() ) {
			wp_enqueue_script( 'ordera-turnstile' );
		}
	}

	/**
	 * Is turnstile active.
	 *
	 * @return bool
	 */
	public static function is_turnstile_active() {
		return ordera_is_enabled( 'turnstile_enabled' )
			&& '' !== (string) ordera_get_setting( 'turnstile_site_key' )
			&& '' !== (string) ordera_get_setting( 'turnstile_secret_key' );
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

		wp_register_style( 'ordera-frontend', ORDERA_URL . 'assets/css/ordera.css', array(), ORDERA_VERSION );
		wp_register_script( 'ordera-frontend', ORDERA_URL . 'assets/js/ordera.js', array(), ORDERA_VERSION, $script_args );
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External unversioned script.
		wp_register_script( 'ordera-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, $script_args );

		$config = array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'turnstileSiteKey' => self::is_turnstile_active() ? (string) ordera_get_setting( 'turnstile_site_key' ) : '',
			'i18n'             => array(
				'error'         => __( 'Something went wrong. Please try again.', 'ordera' ),
				'selectOptions' => __( 'Please select the product options first.', 'ordera' ),
				'required'      => __( 'Please fill in all required fields.', 'ordera' ),
				'sending'       => __( 'Sending…', 'ordera' ),
				'submit'        => array(
					'whatsapp' => __( 'Continue to WhatsApp', 'ordera' ),
					'email'    => __( 'Send order', 'ordera' ),
				),
				'redirecting'   => __( 'Opening WhatsApp…', 'ordera' ),
				'redirectLink'  => __( 'Tap here if WhatsApp does not open', 'ordera' ),
			),
		);

		wp_add_inline_script(
			'ordera-frontend',
			'window.Ordera = window.Ordera || {}; window.Ordera.config = ' . wp_json_encode( $config ) . ';',
			'before'
		);

		if ( self::$requested ) {
			self::request();
		}
	}

	/**
	 * Get fields config.
	 *
	 * @return array
	 */
	public static function get_fields_config() {
		$fields = array();

		foreach ( array_keys( ordera_get_enabled_channels() ) as $channel_id ) {
			foreach ( ordera_get_form_fields( $channel_id ) as $key => $field ) {
				if ( empty( $field['enabled'] ) ) {
					continue;
				}

				if ( ! isset( $fields[ $key ] ) ) {
					$fields[ $key ]             = $field;
					$fields[ $key ]['show']     = array();
					$fields[ $key ]['required'] = array();
				}

				$fields[ $key ]['show'][] = $channel_id;

				if ( ! empty( $field['required'] ) ) {
					$fields[ $key ]['required'][] = $channel_id;
				}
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
		if ( ! self::$requested || empty( ordera_get_enabled_channels() ) ) {
			return;
		}

		ordera_get_template(
			'modal-form.php',
			array(
				'fields'    => self::get_fields_config(),
				'values'    => self::get_prefill_values(),
				'turnstile' => self::is_turnstile_active(),
			)
		);
	}
}
