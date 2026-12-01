<?php
/**
 * Thank you.
 *
 * @package Inquira
 */

namespace Inquira\Frontend;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Thank you.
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
	 * Get URL.
	 *
	 * @param object $submission Submission.
	 * @return string
	 */
	public static function get_url( $submission ) {
		$page_id = absint( inquira_get_setting( 'thankyou_page_id' ) );

		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}

		return add_query_arg(
			array(
				'inquira_thanks' => $submission->id,
				'key'           => inquira_get_submission_key( $submission->id ),
			),
			get_permalink( $page_id )
		);
	}

	/**
	 * Prepend to content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function prepend_to_content( $content ) {
		$page_id = absint( inquira_get_setting( 'thankyou_page_id' ) );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Key protected view.
		if ( ! $page_id || ! is_page( $page_id ) || ! in_the_loop() || ! is_main_query() || empty( $_GET['inquira_thanks'] ) || empty( $_GET['key'] ) ) {
			return $content;
		}

		$submission_id = absint( wp_unslash( $_GET['inquira_thanks'] ) );
		$key           = sanitize_text_field( wp_unslash( $_GET['key'] ) );
		// phpcs:enable

		if ( ! hash_equals( inquira_get_submission_key( $submission_id ), $key ) ) {
			return $content;
		}

		$submission = ( new Repository() )->get( $submission_id );

		if ( ! $submission ) {
			return $content;
		}

		wp_enqueue_style( 'inquira-frontend' );

		return inquira_get_template_html( 'thank-you.php', array( 'submission' => $submission ) ) . $content;
	}
}
