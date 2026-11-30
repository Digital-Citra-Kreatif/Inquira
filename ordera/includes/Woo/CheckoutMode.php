<?php
/**
 * Checkout mode.
 *
 * @package Ordera
 */

namespace Ordera\Woo;

defined( 'ABSPATH' ) || exit;

/**
 * Hides the regular checkout when the mode is `replace`.
 */
class CheckoutMode {

	/**
	 * Whether Ordera replaces the regular checkout.
	 *
	 * Never true without an enabled channel, so the store always keeps a way to order.
	 *
	 * @return bool
	 */
	public static function is_replace() {
		return 'replace' === ordera_get_setting( 'checkout_mode' ) && ! empty( ordera_get_enabled_channels() );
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
	 * Remove the classic "Proceed to checkout" buttons.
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
	 * Flag the page so the stylesheet can hide block-based checkout buttons.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function add_body_class( $classes ) {
		if ( self::is_replace() ) {
			$classes[] = 'ordera-replace-checkout';
		}

		return $classes;
	}

	/**
	 * Send visitors from the checkout page back to the cart.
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
