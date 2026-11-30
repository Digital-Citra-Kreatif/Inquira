<?php
/**
 * AJAX submission handler.
 *
 * @package Ordera
 */

namespace Ordera\Submission;

use Ordera\Woo\OrderBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Receives the form, stores the submission, then hands over to the channel.
 */
class Handler {

	/**
	 * Register AJAX endpoints.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_ordera_submit', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_ordera_submit', array( $this, 'handle' ) );
		add_action( 'wp_ajax_ordera_nonce', array( $this, 'send_nonce' ) );
		add_action( 'wp_ajax_nopriv_ordera_nonce', array( $this, 'send_nonce' ) );
	}

	/**
	 * Return a fresh nonce so cached pages never submit a stale one.
	 *
	 * @return void
	 */
	public function send_nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'ordera_submit' ) ) );
	}

	/**
	 * Handle a form submission.
	 *
	 * @return void
	 */
	public function handle() {
		nocache_headers();

		if ( ! check_ajax_referer( 'ordera_submit', 'nonce', false ) ) {
			$this->fail( __( 'Your session has expired. Please try again.', 'ordera' ), 403, 'nonce' );
		}

		$raw = wp_unslash( $_POST );

		if ( ! empty( $raw['ordera_website'] ) ) {
			$this->fail( __( 'Your request could not be processed.', 'ordera' ), 400 );
		}

		$ip      = ordera_get_client_ip();
		$limiter = new RateLimiter();

		if ( $limiter->is_limited( $ip ) ) {
			$this->fail( __( 'Too many requests. Please try again in a few minutes.', 'ordera' ), 429 );
		}

		if ( ! $this->verify_turnstile( $raw, $ip ) ) {
			$this->fail( __( 'Verification failed. Please try again.', 'ordera' ), 400, 'turnstile' );
		}

		$channel_id = isset( $raw['channel'] ) && is_string( $raw['channel'] ) ? sanitize_key( $raw['channel'] ) : '';
		$channels   = ordera_get_enabled_channels();

		if ( ! isset( $channels[ $channel_id ] ) ) {
			$this->fail( __( 'This order method is not available.', 'ordera' ), 400 );
		}

		$channel   = $channels[ $channel_id ];
		$validator = new Validator();
		$fields    = $validator->validate_fields( $raw, $channel_id );

		if ( is_wp_error( $fields ) ) {
			$this->fail( $fields->get_error_message(), 422, $fields->get_error_code(), $fields->get_error_data() );
		}

		$lines = $validator->resolve_lines( $raw );

		if ( is_wp_error( $lines ) ) {
			$this->fail( $lines->get_error_message(), 422, $lines->get_error_code() );
		}

		$items = wp_list_pluck( $lines, 'snapshot' );
		$data  = array_merge(
			$fields,
			array(
				'channel'    => $channel_id,
				'user_id'    => get_current_user_id(),
				'items'      => $items,
				'total'      => array_sum( wp_list_pluck( $items, 'subtotal' ) ),
				'currency'   => get_woocommerce_currency(),
				'wa_target'  => '',
				'source_url' => isset( $raw['source_url'] ) && is_string( $raw['source_url'] ) ? esc_url_raw( $raw['source_url'] ) : '',
				'utm'        => $this->sanitize_utm( isset( $raw['utm'] ) ? $raw['utm'] : array() ),
				'ip_address' => $ip,
				'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
			)
		);

		$data = $channel->prepare( $data );

		/**
		 * Fires right before a submission is stored.
		 *
		 * @param array $data Submission data.
		 */
		do_action( 'ordera_before_submission_save', $data );

		$repository    = new Repository();
		$submission_id = $repository->insert( $data );

		if ( ! $submission_id ) {
			$this->fail( __( 'We could not save your request. Please try again.', 'ordera' ), 500 );
		}

		$limiter->hit( $ip );

		/**
		 * Fires after a submission is stored.
		 *
		 * @param int   $submission_id Submission ID.
		 * @param array $data          Submission data.
		 */
		do_action( 'ordera_submission_created', $submission_id, $data );

		$submission = $repository->get( $submission_id );

		/**
		 * Filters whether a WooCommerce order is created for the submission.
		 *
		 * @param bool   $create     Whether to create the order.
		 * @param object $submission Submission row.
		 */
		if ( apply_filters( 'ordera_should_create_order', ordera_is_enabled( 'create_order' ), $submission ) ) {
			$order_id = ( new OrderBridge() )->create_order( $submission, $lines );

			if ( is_wp_error( $order_id ) ) {
				$repository->add_note(
					$submission_id,
					/* translators: %s: error message. */
					sprintf( __( 'Order could not be created: %s', 'ordera' ), $order_id->get_error_message() ),
					'system'
				);
			} else {
				$submission = $repository->get( $submission_id );
			}
		}

		$response = $channel->dispatch( $submission );

		if ( empty( $raw['product_id'] ) && ordera_is_enabled( 'clear_cart' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		wp_send_json_success( array_merge( array( 'submission_id' => $submission_id ), $response ) );
	}

	/**
	 * Verify the Cloudflare Turnstile token when Turnstile is enabled.
	 *
	 * @param array  $raw Unslashed request data.
	 * @param string $ip  Visitor IP address.
	 * @return bool
	 */
	private function verify_turnstile( array $raw, $ip ) {
		$secret = (string) ordera_get_setting( 'turnstile_secret_key' );

		if ( ! ordera_is_enabled( 'turnstile_enabled' ) || '' === $secret || '' === (string) ordera_get_setting( 'turnstile_site_key' ) ) {
			return true;
		}

		$token = isset( $raw['cf-turnstile-response'] ) && is_string( $raw['cf-turnstile-response'] ) ? sanitize_text_field( $raw['cf-turnstile-response'] ) : '';

		if ( '' === $token ) {
			return false;
		}

		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $secret,
					'response' => $token,
					'remoteip' => $ip,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $body ) && ! empty( $body['success'] );
	}

	/**
	 * Keep only known UTM keys.
	 *
	 * @param mixed $utm Raw UTM data.
	 * @return array
	 */
	private function sanitize_utm( $utm ) {
		$clean = array();

		if ( ! is_array( $utm ) ) {
			return $clean;
		}

		foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content' ) as $key ) {
			if ( isset( $utm[ $key ] ) && is_scalar( $utm[ $key ] ) && '' !== (string) $utm[ $key ] ) {
				$clean[ $key ] = mb_substr( sanitize_text_field( (string) $utm[ $key ] ), 0, 150 );
			}
		}

		return $clean;
	}

	/**
	 * Send a JSON error and stop.
	 *
	 * @param string $message Error message.
	 * @param int    $status  HTTP status code.
	 * @param string $code    Machine-readable error code.
	 * @param mixed  $data    Extra error data.
	 * @return void
	 */
	private function fail( $message, $status, $code = 'error', $data = null ) {
		wp_send_json_error(
			array(
				'message' => $message,
				'code'    => $code,
				'field'   => is_array( $data ) && isset( $data['field'] ) ? $data['field'] : '',
			),
			$status
		);
	}
}
