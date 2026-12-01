<?php
/**
 * Shortcode file.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode class.
 */
class Shortcode {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'ordera_button', array( $this, 'render' ) );
		add_shortcode( 'ordera_form', array( $this, 'render_form' ) );
	}

	/**
	 * Get the shortcode reference shown in WP Admin.
	 *
	 * @return array[] List of { shortcode, description }.
	 */
	public static function get_reference() {
		return array(
			array(
				'shortcode'   => '[ordera_form]',
				'description' => __( 'Order form placed directly on a page. Sends the cart contents to every enabled channel.', 'ordera' ),
			),
			array(
				'shortcode'   => '[ordera_form product_id="123"]',
				'description' => __( 'Order form for one product, e.g. on the front page. Works with an empty cart.', 'ordera' ),
			),
			array(
				'shortcode'   => '[ordera_form title="Your details" description="We will contact you shortly." buttons="yes"]',
				'description' => __( 'Optional title and description. buttons="no" hides the submit button so an [ordera_button] on the same page submits the form.', 'ordera' ),
			),
			array(
				'shortcode'   => '[ordera_button]',
				'description' => __( 'Order button that opens the form popup for the cart.', 'ordera' ),
			),
			array(
				'shortcode'   => '[ordera_button product_id="123"]',
				'description' => __( 'Order button for one product.', 'ordera' ),
			),
		);
	}

	/**
	 * Render the button shortcode.
	 *
	 * @param array|string $atts Atts.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id' => '',
			),
			$atts,
			'ordera_button'
		);

		return Buttons::render(
			'shortcode',
			array(
				'product_id' => absint( $atts['product_id'] ),
			)
		);
	}

	/**
	 * Render the inline form shortcode.
	 *
	 * @param array|string $atts Atts.
	 * @return string
	 */
	public function render_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id'  => '',
				'buttons'     => 'yes',
				'title'       => '',
				'description' => '',
			),
			$atts,
			'ordera_form'
		);

		$channel    = ordera_get_primary_channel();
		$product_id = absint( $atts['product_id'] );

		if ( '' === $channel ) {
			return '';
		}

		if ( $product_id ) {
			$product = wc_get_product( $product_id );

			if ( ! $product || 'publish' !== $product->get_status() ) {
				return '';
			}
		} elseif ( ! WC()->cart || WC()->cart->is_empty() ) {
			return '<p class="ordera-inline-empty">' . esc_html__( 'Your cart is empty.', 'ordera' ) . '</p>';
		}

		Modal::request();

		return ordera_get_template_html(
			'inline-form.php',
			array(
				'fields'       => Modal::get_fields_config(),
				'values'       => Modal::get_prefill_values(),
				'turnstile'    => Modal::is_turnstile_active(),
				'channel'      => $channel,
				'label'        => ordera_get_button_label(),
				'product_id'   => $product_id,
				'show_buttons' => ! in_array( strtolower( (string) $atts['buttons'] ), array( 'no', 'false', '0' ), true ),
				'title'        => sanitize_text_field( $atts['title'] ),
				'description'  => sanitize_text_field( $atts['description'] ),
			)
		);
	}
}
