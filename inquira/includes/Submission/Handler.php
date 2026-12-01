<?php
/**
 * Handler file.
 *
 * @package Inquira
 */

namespace Inquira\Submission;

use Inquira\Woo\OrderBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Handler class.
 */
class Handler {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_inquira_submit', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_inquira_submit', array( $this, 'handle' ) );
		add_action( 'wp_ajax_inquira_nonce', array( $this, 'send_nonce' ) );
		add_action( 'wp_ajax_nopriv_inquira_nonce', array( $this, 'send_nonce' ) );
	}

	/**
	 * Send nonce.
	 *
	 * @return void
	 */
	public function send_nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'inquira_submit' ) ) );
	}

	/**
	 * Handle submission.
	 *
	 * @return void
	 */
	public function handle() {
		nocache_headers();

		if ( ! check_ajax_referer( 'inquira_submit', 'nonce', false ) ) {
			$this->fail( __( 'Your session has expired. Please try again.', 'inquira' ), 403, 'nonce' );
		}

		$raw = wp_unslash( $_POST );

		if ( ! empty( $raw['inquira_website'] ) ) {
			$this->fail( __( 'Your request could not be processed.', 'inquira' ), 400 );
		}

		$ip      = inquira_get_client_ip();
		$limiter = new RateLimiter();

		if ( $limiter->is_limited( $ip ) ) {
			$this->fail( __( 'Too many requests. Please try again in a few minutes.', 'inquira' ), 429 );
		}

		if ( ! $this->verify_turnstile( $raw, $ip ) ) {
			$this->fail( __( 'Verification failed. Please try again.', 'inquira' ), 400, 'turnstile' );
		}

		$channels = inquira_get_enabled_channels();

		if ( empty( $channels ) ) {
			$this->fail( __( 'This order method is not available.', 'inquira' ), 400 );
		}

		$channel_ids = array_keys( $channels );
		$validator   = new Validator();
		$fields      = $validator->validate_fields( $raw, $channel_ids );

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
				'channel'    => implode( ',', $channel_ids ),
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

		foreach ( $channels as $channel ) {
			$data = $channel->prepare( $data );
		}

		/**
		 * Before submission action.
		 *
		 * @param array $data Data.
		 */
		do_action( 'inquira_before_submission_save', $data );

		$repository    = new Repository();
		$submission_id = $repository->insert( $data );

		if ( ! $submission_id ) {
			$this->fail( __( 'We could not save your request. Please try again.', 'inquira' ), 500 );
		}

		$limiter->hit( $ip );

		/**
		 * Submission created action.
		 *
		 * @param int   $submission_id Submission ID.
		 * @param array $data          Data.
		 */
		do_action( 'inquira_submission_created', $submission_id, $data );

		$submission = $repository->get( $submission_id );

		/**
		 * Should create filter.
		 *
		 * @param bool   $create     Create.
		 * @param object $submission Submission.
		 */
		if ( apply_filters( 'inquira_should_create_order', inquira_is_enabled( 'create_order' ), $submission ) ) {
			$order_id = ( new OrderBridge() )->create_order( $submission, $lines );

			if ( is_wp_error( $order_id ) ) {
				$repository->add_note(
					$submission_id,
					/* translators: %s: error message. */
					sprintf( __( 'Order could not be created: %s', 'inquira' ), $order_id->get_error_message() ),
					'system'
				);
			} else {
				$submission = $repository->get( $submission_id );
			}
		}

		$response = $this->dispatch( $channels, $submission );

		if ( empty( $raw['product_id'] ) && inquira_is_enabled( 'clear_cart' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		wp_send_json_success( array_merge( array( 'submission_id' => $submission_id ), $response ) );
	}

	/**
	 * Run every enabled channel for one submission.
	 *
	 * Channels earlier in the list win on conflicting keys, so the WhatsApp
	 * redirect takes priority over the email thank-you response.
	 *
	 * @param \Inquira\Channel\ChannelInterface[] $channels   Enabled channels.
	 * @param object                              $submission Submission.
	 * @return array
	 */
	private function dispatch( array $channels, $submission ) {
		$response = array();

		foreach ( $channels as $channel ) {
			$response = array_merge( (array) $channel->dispatch( $submission ), $response );
		}

		return $response;
	}

	/**
	 * Verify turnstile.
	 *
	 * @param array  $raw Raw.
	 * @param string $ip  IP.
	 * @return bool
	 */
	private function verify_turnstile( array $raw, $ip ) {
		$secret = (string) inquira_get_setting( 'turnstile_secret_key' );

		if ( ! inquira_is_enabled( 'turnstile_enabled' ) || '' === $secret || '' === (string) inquira_get_setting( 'turnstile_site_key' ) ) {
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
	 * Sanitize UTM.
	 *
	 * @param mixed $utm UTM.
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
	 * Send error.
	 *
	 * @param string $message Message.
	 * @param int    $status  Status.
	 * @param string $code    Code.
	 * @param mixed  $data    Data.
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
