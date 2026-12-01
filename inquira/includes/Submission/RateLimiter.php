<?php
/**
 * Rate limiter.
 *
 * @package Inquira
 */

namespace Inquira\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Rate limiter.
 */
class RateLimiter {

	/**
	 * Is limited.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public function is_limited( $ip ) {
		if ( '' === $ip ) {
			return false;
		}

		$state = get_transient( $this->get_key( $ip ) );

		return is_array( $state ) && $state['count'] >= $this->get_max() && $state['expires'] > time();
	}

	/**
	 * Record hit.
	 *
	 * @param string $ip IP.
	 * @return void
	 */
	public function hit( $ip ) {
		if ( '' === $ip ) {
			return;
		}

		$key   = $this->get_key( $ip );
		$state = get_transient( $key );

		if ( ! is_array( $state ) || $state['expires'] <= time() ) {
			$state = array(
				'count'   => 0,
				'expires' => time() + $this->get_window(),
			);
		}

		++$state['count'];

		set_transient( $key, $state, max( 1, $state['expires'] - time() ) );
	}

	/**
	 * Get max.
	 *
	 * @return int
	 */
	private function get_max() {
		return max( 1, absint( inquira_get_setting( 'rate_limit_max' ) ) );
	}

	/**
	 * Get window.
	 *
	 * @return int
	 */
	private function get_window() {
		return max( 1, absint( inquira_get_setting( 'rate_limit_window' ) ) ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Get key.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	private function get_key( $ip ) {
		return 'inquira_rl_' . md5( $ip );
	}
}
