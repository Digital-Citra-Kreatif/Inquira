<?php
/**
 * Order metabox.
 *
 * @package Ordera
 */

namespace Ordera\Woo;

defined( 'ABSPATH' ) || exit;

/**
 * Order metabox.
 */
class OrderMetabox {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ), 40, 2 );
	}

	/**
	 * Add meta box.
	 *
	 * @param string             $screen_id     Screen ID.
	 * @param \WP_Post|\WC_Order $post_or_order Post or order.
	 * @return void
	 */
	public function add_meta_box( $screen_id, $post_or_order ) {
		$order = $this->get_order( $post_or_order );

		if ( ! $order || ! $order->get_meta( '_ordera_submission_id' ) ) {
			return;
		}

		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		add_meta_box( 'ordera-order', __( 'Ordera', 'ordera' ), array( $this, 'render' ), $screen, 'side', 'default' );
	}

	/**
	 * Render output.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or order.
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $this->get_order( $post_or_order );

		if ( ! $order ) {
			return;
		}

		$submission_id = absint( $order->get_meta( '_ordera_submission_id' ) );
		$channel       = (string) $order->get_meta( '_ordera_channel' );
		$url           = ordera_admin_url(
			array(
				'action' => 'view',
				'id'     => $submission_id,
			)
		);

		printf(
			'<p><strong>%1$s</strong> %2$s</p><p><a href="%3$s">%4$s</a></p>',
			esc_html__( 'Channel:', 'ordera' ),
			esc_html( ordera_get_channel_label( $channel ) ),
			esc_url( $url ),
			/* translators: %d: submission ID. */
			esc_html( sprintf( __( 'View submission #%d', 'ordera' ), $submission_id ) )
		);
	}

	/**
	 * Get order.
	 *
	 * @param mixed $post_or_order Post or order.
	 * @return \WC_Order|null
	 */
	private function get_order( $post_or_order ) {
		if ( $post_or_order instanceof \WC_Order ) {
			return $post_or_order;
		}

		if ( $post_or_order instanceof \WP_Post && 'shop_order' === $post_or_order->post_type ) {
			$order = wc_get_order( $post_or_order->ID );

			return $order instanceof \WC_Order ? $order : null;
		}

		return null;
	}
}
