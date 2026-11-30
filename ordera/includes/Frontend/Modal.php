<?php
/**
 * Frontend modal and assets.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the frontend assets and prints the modal form when a button needs it.
 */
class Modal {

	/**
	 * Whether a button was rendered on this request.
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
	 * Ask for the modal and its assets on the current page.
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
	 * Whether Turnstile is enabled and configured.
	 *
	 * @return bool
	 */
	public static function is_turnstile_active() {
		return ordera_is_enabled( 'turnstile_enabled' )
			&& '' !== (string) ordera_get_setting( 'turnstile_site_key' )
			&& '' !== (string) ordera_get_setting( 'turnstile_secret_key' );
	}

	/**
	 * Register styles and scripts without enqueueing them.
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
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves a single unversioned script.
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
	 * Print the modal once in the footer.
	 *
	 * @return void
	 */
	public function render() {
		$channels = ordera_get_enabled_channels();

		if ( ! self::$requested || empty( $channels ) ) {
			return;
		}

		$fields = array();

		foreach ( array_keys( $channels ) as $channel_id ) {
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

		$customer = WC()->customer;
		$values   = array(
			'name'  => $customer ? trim( $customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name() ) : '',
			'phone' => $customer ? $customer->get_billing_phone() : '',
			'email' => $customer ? $customer->get_billing_email() : '',
		);

		if ( ! is_user_logged_in() ) {
			$values = array();
		}

		ordera_get_template(
			'modal-form.php',
			array(
				'fields'    => $fields,
				'values'    => $values,
				'turnstile' => self::is_turnstile_active(),
			)
		);
	}
}
