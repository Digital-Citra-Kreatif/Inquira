<?php
/**
 * Email channel.
 *
 * @package Ordera
 */

namespace Ordera\Channel;

use Ordera\Frontend\ThankYou;
use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Emails the request to the store and confirms it to the customer.
 */
class Email implements ChannelInterface {

	/**
	 * Channel ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'email';
	}

	/**
	 * Button label.
	 *
	 * @return string
	 */
	public function get_label() {
		return (string) ordera_get_setting( 'email_label' );
	}

	/**
	 * Whether the channel is switched on.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ordera_is_enabled( 'email_enabled' );
	}

	/**
	 * Nothing to add before saving.
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	public function prepare( array $data ) {
		return $data;
	}

	/**
	 * Send the emails and return the thank-you response.
	 *
	 * @param object $submission Submission row.
	 * @return array
	 */
	public function dispatch( $submission ) {
		$repository = new Repository();
		$recipients = $this->get_recipients( $submission );

		if ( empty( $recipients ) || ! $this->send_admin_email( $submission, $recipients ) ) {
			$repository->add_note( $submission->id, __( 'Admin notification email could not be sent.', 'ordera' ), 'system' );
		}

		if ( ordera_is_enabled( 'email_customer_confirmation' ) && $submission->email && ! $this->send_customer_email( $submission ) ) {
			$repository->add_note( $submission->id, __( 'Customer confirmation email could not be sent.', 'ordera' ), 'system' );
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
	 * Admin recipients.
	 *
	 * @param object $submission Submission row.
	 * @return string[]
	 */
	private function get_recipients( $submission ) {
		$recipients = array_map( 'trim', explode( ',', (string) ordera_get_setting( 'email_recipients' ) ) );

		/**
		 * Filters the admin notification recipients.
		 *
		 * @param string[] $recipients Email addresses.
		 * @param object   $submission Submission row.
		 */
		$recipients = (array) apply_filters( 'ordera_email_recipients', $recipients, $submission );

		return array_values( array_filter( array_map( 'sanitize_email', $recipients ), 'is_email' ) );
	}

	/**
	 * Send the admin notification.
	 *
	 * @param object   $submission Submission row.
	 * @param string[] $recipients Email addresses.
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
	 * Send the customer confirmation.
	 *
	 * @param object $submission Submission row.
	 * @return bool
	 */
	private function send_customer_email( $submission ) {
		$subject = ordera_replace_placeholders( ordera_get_setting( 'email_subject_customer' ), $submission );

		return $this->send( $submission->email, $subject, __( 'Thank you for your order request', 'ordera' ), 'emails/customer-confirmation.php', $submission, "Content-Type: text/html\r\n" );
	}

	/**
	 * Render a template inside the WooCommerce email layout and send it.
	 *
	 * @param string $to         Recipient(s).
	 * @param string $subject    Subject.
	 * @param string $heading    Email heading.
	 * @param string $template   Template name.
	 * @param object $submission Submission row.
	 * @param string $headers    Mail headers.
	 * @return bool
	 */
	private function send( $to, $subject, $heading, $template, $submission, $headers ) {
		$mailer  = WC()->mailer();
		$body    = ordera_get_template_html( $template, array( 'submission' => $submission ) );
		$message = $mailer->wrap_message( $heading, $body );

		return (bool) $mailer->send( $to, $subject, $message, $headers );
	}
}
