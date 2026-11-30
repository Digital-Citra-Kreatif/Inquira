<?php
/**
 * Button shortcode.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Provides `[ordera_button channel="whatsapp|email" product_id=""]`.
 */
class Shortcode {

	/**
	 * Register the shortcode.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'ordera_button', array( $this, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * Without a product ID the button submits the current cart.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'channel'    => '',
				'product_id' => '',
			),
			$atts,
			'ordera_button'
		);

		return Buttons::render(
			'shortcode',
			array(
				'channel'    => sanitize_key( $atts['channel'] ),
				'product_id' => absint( $atts['product_id'] ),
			)
		);
	}
}
