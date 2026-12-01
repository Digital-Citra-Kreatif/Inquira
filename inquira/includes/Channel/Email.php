<?php
/**
 * Email file.
 *
 * @package Inquira
 */

namespace Inquira\Channel;

use Inquira\Frontend\ThankYou;
use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Email class.
 */
class Email implements ChannelInterface {

	/**
	 * Last mail error reported by wp_mail.
	 *
	 * @var string
	 */
	private $last_error = '';

	/**
	 * Get ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'email';
	}

	/**
	 * Get label.
	 *
	 * @return string
	 */
	public function get_label() {
		return (string) inquira_get_setting( 'email_label' );
	}

	/**
	 * Is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return inquira_is_enabled( 'email_enabled' );
	}

	/**
	 * Prepare data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function prepare( array $data ) {
		return $data;
	}

	/**
	 * Dispatch channel.
	 *
	 * @param object $submission Submission.
	 * @return array
	 */
	public function dispatch( $submission ) {
		$repository = new Repository();
		$recipients = $this->get_recipients( $submission );

		if ( empty( $recipients ) ) {
			$repository->add_note( $submission->id, __( 'Admin notification email could not be sent: no valid admin recipient.', 'inquira' ), 'system' );
		} elseif ( ! $this->send_admin_email( $submission, $recipients ) ) {
			$repository->add_note( $submission->id, $this->failure_note( __( 'Admin notification email could not be sent.', 'inquira' ) ), 'system' );
		}

		if ( inquira_is_enabled( 'email_customer_confirmation' ) && $submission->email && ! $this->send_customer_email( $submission ) ) {
			$repository->add_note( $submission->id, $this->failure_note( __( 'Customer confirmation email could not be sent.', 'inquira' ) ), 'system' );
		}

		$url = ThankYou::get_url( $submission );

		if ( '' !== $url ) {
			return array( 'redirect' => $url );
		}

		return array(
			'html' => inquira_get_template_html( 'thank-you.php', array( 'submission' => $submission ) ),
		);
	}

	/**
	 * Send a sample admin notification to the admin recipients.
	 *
	 * @return array { sent: bool, to: string, error: string }
	 */
	public function send_test() {
		$submission = (object) array(
			'id'       => 0,
			'order_id' => 0,
			'channel'  => implode( ',', array_keys( inquira_get_enabled_channels() ) ),
			'name'     => __( 'Test customer', 'inquira' ),
			'phone'    => '6281234567890',
			'email'    => '',
			'company'  => '',
			'address'  => '',
			'note'     => __( 'This is a test email sent from the Inquira settings.', 'inquira' ),
			'items'    => array(
				array(
					'product_id'   => 0,
					'variation_id' => 0,
					'name'         => __( 'Sample product', 'inquira' ),
					'sku'          => '',
					'qty'          => 1,
					'price'        => 100000.0,
					'subtotal'     => 100000.0,
					'attributes'   => array(),
				),
			),
			'total'    => 100000.0,
			'currency' => get_woocommerce_currency(),
		);

		$recipients = $this->get_recipients( $submission );

		if ( empty( $recipients ) ) {
			return array(
				'sent'  => false,
				'to'    => (string) inquira_get_setting( 'email_recipients' ),
				'error' => __( 'No valid admin recipient.', 'inquira' ),
			);
		}

		$sent = $this->send(
			implode( ',', $recipients ),
			/* translators: %s: site name. */
			sprintf( __( '[%s] Inquira test email', 'inquira' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			__( 'Inquira test email', 'inquira' ),
			'emails/admin-submission.php',
			$submission,
			"Content-Type: text/html\r\n"
		);

		return array(
			'sent'  => $sent,
			'to'    => implode( ', ', $recipients ),
			'error' => $this->last_error,
		);
	}

	/**
	 * Get recipients.
	 *
	 * @param object $submission Submission.
	 * @return string[]
	 */
	private function get_recipients( $submission ) {
		$recipients = array_map( 'trim', explode( ',', (string) inquira_get_setting( 'email_recipients' ) ) );

		/**
		 * Email recipients filter.
		 *
		 * @param string[] $recipients Recipients.
		 * @param object   $submission Submission.
		 */
		$recipients = (array) apply_filters( 'inquira_email_recipients', $recipients, $submission );

		return array_values( array_filter( array_map( 'sanitize_email', $recipients ), 'is_email' ) );
	}

	/**
	 * Send admin email.
	 *
	 * @param object   $submission Submission.
	 * @param string[] $recipients Recipients.
	 * @return bool
	 */
	private function send_admin_email( $submission, array $recipients ) {
		$subject = inquira_replace_placeholders( inquira_get_setting( 'email_subject_admin' ), $submission );
		$headers = "Content-Type: text/html\r\n";

		if ( $submission->email ) {
			$headers .= 'Reply-To: ' . sanitize_email( $submission->email ) . "\r\n";
		}

		/* translators: %d: submission ID. */
		$heading = sprintf( __( 'New order request #%d', 'inquira' ), $submission->id );

		return $this->send( implode( ',', $recipients ), $subject, $heading, 'emails/admin-submission.php', $submission, $headers );
	}

	/**
	 * Send customer email.
	 *
	 * @param object $submission Submission.
	 * @return bool
	 */
	private function send_customer_email( $submission ) {
		$subject = inquira_replace_placeholders( inquira_get_setting( 'email_subject_customer' ), $submission );

		return $this->send( $submission->email, $subject, __( 'Thank you for your order request', 'inquira' ), 'emails/customer-confirmation.php', $submission, "Content-Type: text/html\r\n" );
	}

	/**
	 * Send email.
	 *
	 * @param string $to         To.
	 * @param string $subject    Subject.
	 * @param string $heading    Heading.
	 * @param string $template   Template.
	 * @param object $submission Submission.
	 * @param string $headers    Headers.
	 * @return bool
	 */
	private function send( $to, $subject, $heading, $template, $submission, $headers ) {
		$mailer  = WC()->mailer();
		$body    = inquira_get_template_html( $template, array( 'submission' => $submission ) );
		$message = $mailer->wrap_message( $heading, $body );

		$this->last_error = '';
		add_action( 'wp_mail_failed', array( $this, 'capture_error' ) );

		$sent = (bool) $mailer->send( $to, $subject, $message, $headers );

		remove_action( 'wp_mail_failed', array( $this, 'capture_error' ) );

		return $sent;
	}

	/**
	 * Capture the wp_mail error message.
	 *
	 * @param \WP_Error $error Error.
	 * @return void
	 */
	public function capture_error( $error ) {
		if ( is_wp_error( $error ) ) {
			$this->last_error = $error->get_error_message();
		}
	}

	/**
	 * Build a failure note with the mail error when available.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private function failure_note( $message ) {
		if ( '' === $this->last_error ) {
			return $message;
		}

		/* translators: 1: failure message, 2: mail error. */
		return sprintf( __( '%1$s Error: %2$s', 'inquira' ), $message, $this->last_error );
	}
}
