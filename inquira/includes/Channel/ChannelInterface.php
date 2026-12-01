<?php
/**
 * Channel interface.
 *
 * @package Inquira
 */

namespace Inquira\Channel;

defined( 'ABSPATH' ) || exit;

/**
 * Channel interface.
 */
interface ChannelInterface {

	/**
	 * Get ID.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Get label.
	 *
	 * @return string
	 */
	public function get_label();

	/**
	 * Is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled();

	/**
	 * Prepare data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function prepare( array $data );

	/**
	 * Dispatch channel.
	 *
	 * @param object $submission Submission.
	 * @return array
	 */
	public function dispatch( $submission );
}
