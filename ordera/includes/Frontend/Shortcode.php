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
	 * Render output.
	 *
	 * @param array|string $atts Atts.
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

	/**
	 * Render form.
	 *
	 * @param array|string $atts Atts.
	 * @return string
	 */
	public function render_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'channel'     => '',
				'buttons'     => 'yes',
				'title'       => '',
				'description' => '',
			),
			$atts,
			'ordera_form'
		);

		$channels = ordera_get_enabled_channels();
		$only     = sanitize_key( $atts['channel'] );

		if ( '' !== $only ) {
			$channels = array_intersect_key( $channels, array( $only => true ) );
		}

		if ( empty( $channels ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return '';
		}

		Modal::request();

		$labels = array();

		foreach ( $channels as $channel_id => $channel ) {
			$labels[ $channel_id ] = $channel->get_label();
		}

		return ordera_get_template_html(
			'inline-form.php',
			array(
				'fields'       => Modal::get_fields_config(),
				'values'       => Modal::get_prefill_values(),
				'turnstile'    => Modal::is_turnstile_active(),
				'channels'     => $labels,
				'show_buttons' => ! in_array( strtolower( (string) $atts['buttons'] ), array( 'no', 'false', '0' ), true ),
				'title'        => sanitize_text_field( $atts['title'] ),
				'description'  => sanitize_text_field( $atts['description'] ),
			)
		);
	}
}
