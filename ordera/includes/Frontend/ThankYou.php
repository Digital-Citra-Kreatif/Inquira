<?php
/**
 * Thank-you page.
 *
 * @package Ordera
 */

namespace Ordera\Frontend;

use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the thank-you template on the page selected in the settings.
 */
class ThankYou {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'the_content', array( $this, 'prepend_to_content' ) );
	}

	/**
	 * URL of the thank-you page for a submission.
	 *
	 * @param object $submission Submission row.
	 * @return string Empty when no page is configured.
	 */
	public static function get_url( $submission ) {
		$page_id = absint( ordera_get_setting( 'thankyou_page_id' ) );

		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}

		return add_query_arg(
			array(
				'ordera_thanks' => $submission->id,
				'key'           => ordera_get_submission_key( $submission->id ),
			),
			get_permalink( $page_id )
		);
	}

	/**
	 * Prepend the thank-you template to the configured page.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function prepend_to_content( $content ) {
		$page_id = absint( ordera_get_setting( 'thankyou_page_id' ) );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view protected by a per-submission key.
		if ( ! $page_id || ! is_page( $page_id ) || ! in_the_loop() || ! is_main_query() || empty( $_GET['ordera_thanks'] ) || empty( $_GET['key'] ) ) {
			return $content;
		}

		$submission_id = absint( wp_unslash( $_GET['ordera_thanks'] ) );
		$key           = sanitize_text_field( wp_unslash( $_GET['key'] ) );
		// phpcs:enable

		if ( ! hash_equals( ordera_get_submission_key( $submission_id ), $key ) ) {
			return $content;
		}

		$submission = ( new Repository() )->get( $submission_id );

		if ( ! $submission ) {
			return $content;
		}

		wp_enqueue_style( 'ordera-frontend' );

		return ordera_get_template_html( 'thank-you.php', array( 'submission' => $submission ) ) . $content;
	}
}
