<?php
/**
 * Frontend buttons.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

use Ordera\Woo\CheckoutMode;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Ordera buttons on the configured WooCommerce locations.
 */
class Buttons {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_single_product' ), 20 );
		add_action( 'woocommerce_proceed_to_checkout', array( $this, 'render_cart' ), 25 );
		add_action( 'woocommerce_review_order_after_submit', array( $this, 'render_checkout' ), 20 );
		add_action( 'woocommerce_widget_shopping_cart_after_buttons', array( $this, 'render_mini_cart' ), 20 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'append_to_cart_block' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'append_to_checkout_block' ) );
	}

	/**
	 * Whether buttons should show on a location.
	 *
	 * @param string $placement One of single_product, cart, checkout, mini_cart.
	 * @return bool
	 */
	public static function has_placement( $placement ) {
		if ( empty( ordera_get_enabled_channels() ) ) {
			return false;
		}

		if ( 'cart' === $placement && CheckoutMode::is_replace() ) {
			return true;
		}

		return in_array( $placement, (array) ordera_get_setting( 'button_placements' ), true );
	}

	/**
	 * Build the buttons markup.
	 *
	 * @param string $context Where the buttons are shown.
	 * @param array  $args    Optional `channel` and `product_id`.
	 * @return string
	 */
	public static function render( $context, array $args = array() ) {
		$channels   = ordera_get_enabled_channels();
		$only       = isset( $args['channel'] ) ? (string) $args['channel'] : '';
		$product_id = isset( $args['product_id'] ) ? absint( $args['product_id'] ) : 0;

		if ( '' !== $only ) {
			$channels = array_intersect_key( $channels, array( $only => true ) );
		}

		if ( empty( $channels ) ) {
			return '';
		}

		Modal::request();

		$html = '';

		foreach ( $channels as $channel_id => $channel ) {
			$button = ordera_get_template_html(
				'button.php',
				array(
					'channel'    => $channel_id,
					'label'      => $channel->get_label(),
					'context'    => $context,
					'product_id' => $product_id,
				)
			);

			/**
			 * Filters the markup of a single button.
			 *
			 * @param string $button     Button HTML.
			 * @param string $channel_id Channel ID.
			 * @param string $context    Where the button is shown.
			 */
			$html .= apply_filters( 'ordera_button_html', $button, $channel_id, $context );
		}

		return '<div class="ordera-buttons ordera-buttons-' . esc_attr( str_replace( '_', '-', $context ) ) . '">' . $html . '<p class="ordera-notice" role="alert" hidden></p></div>';
	}

	/**
	 * Enqueue assets early on pages that are known to show buttons.
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		$needed = self::has_placement( 'mini_cart' )
			|| ( is_product() && self::has_placement( 'single_product' ) )
			|| ( is_cart() && self::has_placement( 'cart' ) )
			|| ( is_checkout() && self::has_placement( 'checkout' ) );

		if ( $needed ) {
			Modal::request();
		}
	}

	/**
	 * Single product: after the add to cart button.
	 *
	 * @return void
	 */
	public function render_single_product() {
		global $product;

		if ( ! self::has_placement( 'single_product' ) || ! $product instanceof \WC_Product || $product->is_type( array( 'grouped', 'external' ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup comes from escaped templates.
		echo self::render( 'single_product', array( 'product_id' => $product->get_id() ) );
	}

	/**
	 * Classic cart: below the proceed to checkout button.
	 *
	 * @return void
	 */
	public function render_cart() {
		if ( self::has_placement( 'cart' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup comes from escaped templates.
			echo self::render( 'cart' );
		}
	}

	/**
	 * Classic checkout: below the place order button.
	 *
	 * @return void
	 */
	public function render_checkout() {
		if ( self::has_placement( 'checkout' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup comes from escaped templates.
			echo self::render( 'checkout' );
		}
	}

	/**
	 * Mini cart widget: below its buttons.
	 *
	 * @return void
	 */
	public function render_mini_cart() {
		if ( self::has_placement( 'mini_cart' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup comes from escaped templates.
			echo self::render( 'mini_cart' );
		}
	}

	/**
	 * Cart block: the block is rendered by React, so the buttons go right below it.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	public function append_to_cart_block( $content ) {
		return $this->append_to_block( $content, 'cart' );
	}

	/**
	 * Checkout block: the buttons go right below it.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	public function append_to_checkout_block( $content ) {
		return $this->append_to_block( $content, 'checkout' );
	}

	/**
	 * Append buttons to a cart or checkout block.
	 *
	 * @param string $content   Block markup.
	 * @param string $placement Placement key.
	 * @return string
	 */
	private function append_to_block( $content, $placement ) {
		if ( is_admin() || ! self::has_placement( $placement ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return $content;
		}

		return $content . self::render( $placement );
	}
}
