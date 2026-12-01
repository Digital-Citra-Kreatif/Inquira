<?php
/**
 * Buttons file.
 *
 * @package Inquira
 */

namespace Inquira\Frontend;

use Inquira\Woo\CheckoutMode;

defined( 'ABSPATH' ) || exit;

/**
 * Buttons class.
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
	 * Has placement.
	 *
	 * @param string $placement Placement.
	 * @return bool
	 */
	public static function has_placement( $placement ) {
		if ( empty( inquira_get_enabled_channels() ) ) {
			return false;
		}

		if ( 'cart' === $placement && CheckoutMode::is_replace() ) {
			return true;
		}

		return in_array( $placement, (array) inquira_get_setting( 'button_placements' ), true );
	}

	/**
	 * Render the single order button.
	 *
	 * One button sends the submission to every enabled channel.
	 *
	 * @param string $context Context.
	 * @param array  $args    Args.
	 * @return string
	 */
	public static function render( $context, array $args = array() ) {
		$channel_id = inquira_get_primary_channel();
		$product_id = isset( $args['product_id'] ) ? absint( $args['product_id'] ) : 0;

		if ( '' === $channel_id ) {
			return '';
		}

		Modal::request();

		$button = inquira_get_template_html(
			'button.php',
			array(
				'channel'    => $channel_id,
				'label'      => inquira_get_button_label(),
				'context'    => $context,
				'product_id' => $product_id,
			)
		);

		/**
		 * Button HTML filter.
		 *
		 * @param string $button     Button.
		 * @param string $channel_id Primary channel ID, used for the style and icon.
		 * @param string $context    Context.
		 */
		$html = apply_filters( 'inquira_button_html', $button, $channel_id, $context );

		return '<div class="inquira-buttons inquira-buttons-' . esc_attr( str_replace( '_', '-', $context ) ) . '">' . $html . '<p class="inquira-notice" role="alert" hidden></p></div>';
	}

	/**
	 * Maybe enqueue.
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
	 * Render single product.
	 *
	 * @return void
	 */
	public function render_single_product() {
		global $product;

		if ( ! self::has_placement( 'single_product' ) || ! $product instanceof \WC_Product || $product->is_type( array( 'grouped', 'external' ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in templates.
		echo self::render( 'single_product', array( 'product_id' => $product->get_id() ) );
	}

	/**
	 * Render cart.
	 *
	 * @return void
	 */
	public function render_cart() {
		if ( self::has_placement( 'cart' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in templates.
			echo self::render( 'cart' );
		}
	}

	/**
	 * Render checkout.
	 *
	 * @return void
	 */
	public function render_checkout() {
		if ( self::has_placement( 'checkout' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in templates.
			echo self::render( 'checkout' );
		}
	}

	/**
	 * Render mini cart.
	 *
	 * @return void
	 */
	public function render_mini_cart() {
		if ( self::has_placement( 'mini_cart' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in templates.
			echo self::render( 'mini_cart' );
		}
	}

	/**
	 * Append to cart.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function append_to_cart_block( $content ) {
		return $this->append_to_block( $content, 'cart' );
	}

	/**
	 * Append to checkout.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function append_to_checkout_block( $content ) {
		return $this->append_to_block( $content, 'checkout' );
	}

	/**
	 * Append to block.
	 *
	 * @param string $content   Content.
	 * @param string $placement Placement.
	 * @return string
	 */
	private function append_to_block( $content, $placement ) {
		if ( is_admin() || ! self::has_placement( $placement ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return $content;
		}

		return $content . self::render( $placement );
	}
}
