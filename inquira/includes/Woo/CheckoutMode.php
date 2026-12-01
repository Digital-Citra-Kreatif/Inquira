<?php
/**
 * Checkout mode.
 *
 * @package Inquira
 */

namespace Inquira\Woo;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout mode.
 */
class CheckoutMode {

	/**
	 * Is replace.
	 *
	 * @return bool
	 */
	public static function is_replace() {
		return 'replace' === inquira_get_setting( 'checkout_mode' ) && ! empty( inquira_get_enabled_channels() );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'remove_checkout_buttons' ), 20 );
		add_filter( 'body_class', array( $this, 'add_body_class' ) );
		add_action( 'template_redirect', array( $this, 'redirect_checkout' ) );
	}

	/**
	 * Remove checkout buttons.
	 *
	 * @return void
	 */
	public function remove_checkout_buttons() {
		if ( ! self::is_replace() ) {
			return;
		}

		remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		remove_action( 'woocommerce_proceed_to_checkout', 'wc_get_pay_buttons', 10 );
		remove_action( 'woocommerce_widget_shopping_cart_buttons', 'woocommerce_widget_shopping_cart_proceed_to_checkout', 20 );
	}

	/**
	 * Add body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function add_body_class( $classes ) {
		if ( self::is_replace() ) {
			$classes[] = 'inquira-replace-checkout';
		}

		return $classes;
	}

	/**
	 * Redirect checkout.
	 *
	 * @return void
	 */
	public function redirect_checkout() {
		if ( ! self::is_replace() || ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}

		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
}
