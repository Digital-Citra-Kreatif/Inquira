<?php
/**
 * Shortcode file.
 *
 * @package Inquira
 */

namespace Inquira\Frontend;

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
		add_shortcode( 'inquira_button', array( $this, 'render' ) );
		add_shortcode( 'inquira_form', array( $this, 'render_form' ) );
	}

	/**
	 * Get the shortcode reference shown in WP Admin.
	 *
	 * @return array[] List of { shortcode, description }.
	 */
	public static function get_reference() {
		return array(
			array(
				'shortcode'   => '[inquira_form]',
				'description' => __( 'Order form placed directly on a page. Sends the cart contents to every enabled channel.', 'inquira' ),
			),
			array(
				'shortcode'   => '[inquira_form product_id="123"]',
				'description' => __( 'Order form for one product, e.g. on the front page. Works with an empty cart.', 'inquira' ),
			),
			array(
				'shortcode'   => '[inquira_form title="Your details" description="We will contact you shortly." buttons="yes"]',
				'description' => __( 'Optional title and description. buttons="no" hides the submit button so an [inquira_button] on the same page submits the form.', 'inquira' ),
			),
			array(
				'shortcode'   => '[inquira_button]',
				'description' => __( 'Order button that opens the form popup for the cart.', 'inquira' ),
			),
			array(
				'shortcode'   => '[inquira_button product_id="123"]',
				'description' => __( 'Order button for one product.', 'inquira' ),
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
			'inquira_button'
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
			'inquira_form'
		);

		$channel    = inquira_get_primary_channel();
		$product_id = absint( $atts['product_id'] );

		if ( '' === $channel || ! inquira_is_enabled( 'inline_form_enabled' ) ) {
			return '';
		}

		if ( $product_id ) {
			$product = wc_get_product( $product_id );

			if ( ! $product || 'publish' !== $product->get_status() ) {
				return '';
			}
		} elseif ( ! WC()->cart || WC()->cart->is_empty() ) {
			return '<p class="inquira-inline-empty">' . esc_html__( 'Your cart is empty.', 'inquira' ) . '</p>';
		}

		Modal::request();

		return inquira_get_template_html(
			'inline-form.php',
			array(
				'fields'       => Modal::get_fields_config(),
				'values'       => Modal::get_prefill_values(),
				'turnstile'    => Modal::is_turnstile_active(),
				'channel'      => $channel,
				'label'        => inquira_get_button_label(),
				'product_id'   => $product_id,
				'show_buttons' => ! in_array( strtolower( (string) $atts['buttons'] ), array( 'no', 'false', '0' ), true ),
				'title'        => sanitize_text_field( $atts['title'] ),
				'description'  => sanitize_text_field( $atts['description'] ),
			)
		);
	}
}
