<?php
/**
 * Per-IP rate limiting.
 *
 * @package Ordera
 */

namespace Ordera\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Limits submissions per IP address using transients.
 */
class RateLimiter {

	/**
	 * Whether the IP has used up its allowance.
	 *
	 * @param string $ip IP address.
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
	 * Record one submission for the IP.
	 *
	 * @param string $ip IP address.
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
	 * Maximum submissions per window.
	 *
	 * @return int
	 */
	private function get_max() {
		return max( 1, absint( ordera_get_setting( 'rate_limit_max' ) ) );
	}

	/**
	 * Window length in seconds.
	 *
	 * @return int
	 */
	private function get_window() {
		return max( 1, absint( ordera_get_setting( 'rate_limit_window' ) ) ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Transient key for an IP.
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	private function get_key( $ip ) {
		return 'ordera_rl_' . md5( $ip );
	}
}
