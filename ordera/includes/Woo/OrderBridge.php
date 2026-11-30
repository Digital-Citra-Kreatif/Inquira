<?php
/**
 * Bridge between submissions and WooCommerce orders.
 *
 * @package Ordera
 */

namespace Ordera\Woo;

use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Creates orders from submissions and keeps their status in sync.
 */
class OrderBridge {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'ordera_submission_status_changed', array( $this, 'sync_converted' ), 10, 3 );
	}

	/**
	 * Create a WooCommerce order for a submission.
	 *
	 * @param object $submission Submission row.
	 * @param array  $lines      Lines resolved by the validator.
	 * @return int|\WP_Error Order ID.
	 */
	public function create_order( $submission, array $lines ) {
		try {
			$order = wc_create_order(
				array(
					'customer_id'   => $submission->user_id ? $submission->user_id : 0,
					'customer_note' => (string) $submission->note,
					'created_via'   => 'ordera',
				)
			);

			if ( is_wp_error( $order ) ) {
				return $order;
			}

			foreach ( $lines as $line ) {
				$args = array( 'variation' => $line['variation'] );

				if ( null !== $line['line_total'] ) {
					$args['subtotal'] = $line['line_subtotal'];
					$args['total']    = $line['line_total'];
				}

				$order->add_product( $line['product'], $line['quantity'], $args );
			}

			$name_parts = explode( ' ', trim( (string) $submission->name ), 2 );

			$order->set_billing_first_name( $name_parts[0] );
			$order->set_billing_last_name( isset( $name_parts[1] ) ? $name_parts[1] : '' );
			$order->set_billing_phone( (string) $submission->phone );
			$order->set_billing_address_1( trim( preg_replace( '/\s*[\r\n]+\s*/', ', ', (string) $submission->address ) ) );

			if ( $submission->email ) {
				$order->set_billing_email( $submission->email );
			}

			$order->update_meta_data( '_ordera_submission_id', $submission->id );
			$order->update_meta_data( '_ordera_channel', $submission->channel );
			$order->calculate_totals();
			$order->set_status(
				$this->get_initial_status(),
				/* translators: %d: submission ID. */
				sprintf( __( 'Created from Ordera submission #%d.', 'ordera' ), $submission->id )
			);
			$order->save();
		} catch ( \Exception $e ) {
			return new \WP_Error( 'ordera_order_failed', $e->getMessage() );
		}

		$order_id = $order->get_id();

		( new Repository() )->update(
			$submission->id,
			array(
				'order_id' => $order_id,
				'total'    => wc_format_decimal( $order->get_total(), 4 ),
			)
		);

		/**
		 * Fires after an order is created for a submission.
		 *
		 * @param int $order_id      Order ID.
		 * @param int $submission_id Submission ID.
		 */
		do_action( 'ordera_order_created', $order_id, $submission->id );

		return $order_id;
	}

	/**
	 * Move the linked order to processing when a submission is converted.
	 *
	 * @param int    $submission_id Submission ID.
	 * @param string $old           Previous status.
	 * @param string $new_status    New status.
	 * @return void
	 */
	public function sync_converted( $submission_id, $old, $new_status ) {
		if ( 'converted' !== $new_status || ! ordera_is_enabled( 'sync_converted' ) ) {
			return;
		}

		$submission = ( new Repository() )->get( $submission_id );
		$order      = $submission && $submission->order_id ? wc_get_order( $submission->order_id ) : false;

		if ( ! $order || $order->has_status( array( 'processing', 'completed', 'refunded' ) ) ) {
			return;
		}

		$order->update_status(
			'processing',
			/* translators: %d: submission ID. */
			sprintf( __( 'Ordera submission #%d marked as converted.', 'ordera' ), $submission_id )
		);
	}

	/**
	 * Initial order status without the `wc-` prefix.
	 *
	 * @return string
	 */
	private function get_initial_status() {
		$status = (string) ordera_get_setting( 'order_status' );

		if ( ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'wc-' . OrderStatus::STATUS;
		}

		return substr( $status, 3 );
	}
}
