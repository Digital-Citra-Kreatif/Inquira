<?php
/**
 * Order status.
 *
 * @package Inquira
 */

namespace Inquira\Woo;

defined( 'ABSPATH' ) || exit;

/**
 * Order status.
 */
class OrderStatus {

	const STATUS = 'inquira-pending';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_register_shop_order_post_statuses', array( $this, 'register_post_status' ) );
		add_filter( 'wc_order_statuses', array( $this, 'add_order_status' ) );
		add_filter( 'wc_order_is_editable', array( $this, 'make_editable' ), 10, 2 );
	}

	/**
	 * Register post status.
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public function register_post_status( $statuses ) {
		$statuses[ 'wc-' . self::STATUS ] = array(
			'label'                     => _x( 'Awaiting confirmation', 'Order status', 'inquira' ),
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of orders. */
			'label_count'               => _n_noop( 'Awaiting confirmation <span class="count">(%s)</span>', 'Awaiting confirmation <span class="count">(%s)</span>', 'inquira' ),
		);

		return $statuses;
	}

	/**
	 * Add order status.
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public function add_order_status( $statuses ) {
		$label  = _x( 'Awaiting confirmation', 'Order status', 'inquira' );
		$result = array();

		foreach ( $statuses as $key => $value ) {
			$result[ $key ] = $value;

			if ( 'wc-pending' === $key ) {
				$result[ 'wc-' . self::STATUS ] = $label;
			}
		}

		$result[ 'wc-' . self::STATUS ] = $label;

		return $result;
	}

	/**
	 * Make editable.
	 *
	 * @param bool      $editable Editable.
	 * @param \WC_Order $order    Order.
	 * @return bool
	 */
	public function make_editable( $editable, $order ) {
		return $order->has_status( self::STATUS ) ? true : $editable;
	}
}
