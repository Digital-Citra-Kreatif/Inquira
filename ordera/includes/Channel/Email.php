<?php
/**
 * Email file.
 *
 * @package Ordera
 */

namespace Ordera\Channel;

use Ordera\Frontend\ThankYou;
use Ordera\Submission\Repository;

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
		return (string) ordera_get_setting( 'email_label' );
	}

	/**
	 * Is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ordera_is_enabled( 'email_enabled' );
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
			$repository->add_note( $submission->id, __( 'Admin notification email could not be sent: no valid admin recipient.', 'ordera' ), 'system' );
		} elseif ( ! $this->send_admin_email( $submission, $recipients ) ) {
			$repository->add_note( $submission->id, $this->failure_note( __( 'Admin notification email could not be sent.', 'ordera' ) ), 'system' );
		}

		if ( ordera_is_enabled( 'email_customer_confirmation' ) && $submission->email && ! $this->send_customer_email( $submission ) ) {
			$repository->add_note( $submission->id, $this->failure_note( __( 'Customer confirmation email could not be sent.', 'ordera' ) ), 'system' );
		}

		$url = ThankYou::get_url( $submission );

		if ( '' !== $url ) {
			return array( 'redirect' => $url );
		}

		return array(
			'html' => ordera_get_template_html( 'thank-you.php', array( 'submission' => $submission ) ),
		);
	}

	/**
	 * Get recipients.
	 *
	 * @param object $submission Submission.
	 * @return string[]
	 */
	private function get_recipients( $submission ) {
		$recipients = array_map( 'trim', explode( ',', (string) ordera_get_setting( 'email_recipients' ) ) );

		/**
		 * Email recipients filter.
		 *
		 * @param string[] $recipients Recipients.
		 * @param object   $submission Submission.
		 */
		$recipients = (array) apply_filters( 'ordera_email_recipients', $recipients, $submission );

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
		$subject = ordera_replace_placeholders( ordera_get_setting( 'email_subject_admin' ), $submission );
		$headers = "Content-Type: text/html\r\n";

		if ( $submission->email ) {
			$headers .= 'Reply-To: ' . sanitize_email( $submission->email ) . "\r\n";
		}

		/* translators: %d: submission ID. */
		$heading = sprintf( __( 'New order request #%d', 'ordera' ), $submission->id );

		return $this->send( implode( ',', $recipients ), $subject, $heading, 'emails/admin-submission.php', $submission, $headers );
	}

	/**
	 * Send customer email.
	 *
	 * @param object $submission Submission.
	 * @return bool
	 */
	private function send_customer_email( $submission ) {
		$subject = ordera_replace_placeholders( ordera_get_setting( 'email_subject_customer' ), $submission );

		return $this->send( $submission->email, $subject, __( 'Thank you for your order request', 'ordera' ), 'emails/customer-confirmation.php', $submission, "Content-Type: text/html\r\n" );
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
		$body    = ordera_get_template_html( $template, array( 'submission' => $submission ) );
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
		return sprintf( __( '%1$s Error: %2$s', 'ordera' ), $message, $this->last_error );
	}
}
