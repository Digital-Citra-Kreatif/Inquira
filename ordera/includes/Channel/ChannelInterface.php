<?php
/**
 * Channel contract.
 *
 * @package Ordera
 */

namespace Ordera\Channel;

defined( 'ABSPATH' ) || exit;

/**
 * A way for the customer to send an order request.
 */
interface ChannelInterface {

	/**
	 * Channel ID.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Button label.
	 *
	 * @return string
	 */
	public function get_label();

	/**
	 * Whether the channel is switched on and usable.
	 *
	 * @return bool
	 */
	public function is_enabled();

	/**
	 * Add channel-specific data before the submission is stored.
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	public function prepare( array $data );

	/**
	 * Run the channel action for a stored submission.
	 *
	 * @param object $submission Submission row.
	 * @return array Response data for the browser: `redirect` and/or `html`.
	 */
	public function dispatch( $submission );
}
