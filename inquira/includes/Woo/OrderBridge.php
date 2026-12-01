<?php
/**
 * Order bridge.
 *
 * @package Inquira
 */

namespace Inquira\Woo;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Order bridge.
 */
class OrderBridge {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'inquira_submission_status_changed', array( $this, 'sync_converted' ), 10, 3 );
	}

	/**
	 * Create order.
	 *
	 * @param object $submission Submission.
	 * @param array  $lines      Lines.
	 * @return int|\WP_Error
	 */
	public function create_order( $submission, array $lines ) {
		try {
			$order = wc_create_order(
				array(
					'customer_id'   => $submission->user_id ? $submission->user_id : 0,
					'customer_note' => (string) $submission->note,
					'created_via'   => 'inquira',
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

			if ( ! empty( $submission->company ) ) {
				$order->set_billing_company( $submission->company );
			}

			if ( $submission->email ) {
				$order->set_billing_email( $submission->email );
			}

			$order->update_meta_data( '_inquira_submission_id', $submission->id );
			$order->update_meta_data( '_inquira_channel', $submission->channel );
			$order->calculate_totals();
			$order->set_status(
				$this->get_initial_status(),
				/* translators: %d: submission ID. */
				sprintf( __( 'Created from Inquira submission #%d.', 'inquira' ), $submission->id )
			);
			$order->save();
		} catch ( \Exception $e ) {
			return new \WP_Error( 'inquira_order_failed', $e->getMessage() );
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
		 * Order created action.
		 *
		 * @param int $order_id      Order ID.
		 * @param int $submission_id Submission ID.
		 */
		do_action( 'inquira_order_created', $order_id, $submission->id );

		return $order_id;
	}

	/**
	 * Sync converted.
	 *
	 * @param int    $submission_id Submission ID.
	 * @param string $old           Old.
	 * @param string $new_status    New status.
	 * @return void
	 */
	public function sync_converted( $submission_id, $old, $new_status ) {
		if ( 'converted' !== $new_status || ! inquira_is_enabled( 'sync_converted' ) ) {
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
			sprintf( __( 'Inquira submission #%d marked as converted.', 'inquira' ), $submission_id )
		);
	}

	/**
	 * Get initial status.
	 *
	 * @return string
	 */
	private function get_initial_status() {
		$status = (string) inquira_get_setting( 'order_status' );

		if ( ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'wc-' . OrderStatus::STATUS;
		}

		return substr( $status, 3 );
	}
}
