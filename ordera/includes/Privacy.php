<?php
/**
 * Privacy tools integration.
 *
 * @package Ordera
 */

namespace Ordera;

use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the personal data exporter and eraser for submissions.
 */
class Privacy {

	const PER_PAGE = 50;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['ordera'] = array(
			'exporter_friendly_name' => __( 'Ordera submissions', 'ordera' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['ordera'] = array(
			'eraser_friendly_name' => __( 'Ordera submissions', 'ordera' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Suggest privacy policy text.
	 *
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			'Ordera',
			wp_kses_post(
				'<p>' . __( 'When you send an order request through our WhatsApp or email order form, we store the details you provide (name, phone number, email address, address and note), the products you requested, the page you came from, your IP address and your browser user agent, so we can process and follow up on your request.', 'ordera' ) . '</p>'
			)
		);
	}

	/**
	 * Export submissions for an email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page number.
	 * @return array
	 */
	public function export( $email, $page = 1 ) {
		$result = ( new Repository() )->query(
			array(
				'email'    => $email,
				'orderby'  => 'id',
				'order'    => 'ASC',
				'per_page' => self::PER_PAGE,
				'page'     => max( 1, (int) $page ),
			)
		);
		$data   = array();

		foreach ( $result['items'] as $item ) {
			$data[] = array(
				'group_id'    => 'ordera-submissions',
				'group_label' => __( 'Ordera submissions', 'ordera' ),
				'item_id'     => 'ordera-submission-' . $item->id,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'ordera' ),
						'value' => ordera_format_datetime( $item->created_at ),
					),
					array(
						'name'  => __( 'Channel', 'ordera' ),
						'value' => ordera_get_channel_label( $item->channel ),
					),
					array(
						'name'  => __( 'Name', 'ordera' ),
						'value' => $item->name,
					),
					array(
						'name'  => __( 'Phone', 'ordera' ),
						'value' => $item->phone,
					),
					array(
						'name'  => __( 'Email', 'ordera' ),
						'value' => $item->email,
					),
					array(
						'name'  => __( 'Address', 'ordera' ),
						'value' => (string) $item->address,
					),
					array(
						'name'  => __( 'Note', 'ordera' ),
						'value' => (string) $item->note,
					),
					array(
						'name'  => __( 'Items', 'ordera' ),
						'value' => ordera_format_items_text( $item->items, $item->currency ),
					),
					array(
						'name'  => __( 'Total', 'ordera' ),
						'value' => ordera_format_price_text( $item->total, $item->currency ),
					),
					array(
						'name'  => __( 'IP address', 'ordera' ),
						'value' => $item->ip_address,
					),
					array(
						'name'  => __( 'User agent', 'ordera' ),
						'value' => $item->user_agent,
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $result['items'] ) < self::PER_PAGE,
		);
	}

	/**
	 * Erase submissions for an email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page number, unused because every pass deletes the first page.
	 * @return array
	 */
	public function erase( $email, $page = 1 ) {
		$repository = new Repository();
		$result     = $repository->query(
			array(
				'email'    => $email,
				'orderby'  => 'id',
				'order'    => 'ASC',
				'per_page' => self::PER_PAGE,
				'page'     => 1,
			)
		);
		$removed    = 0;

		foreach ( $result['items'] as $item ) {
			$removed += $repository->delete( $item->id ) ? 1 : 0;
		}

		return array(
			'items_removed'  => $removed > 0,
			'items_retained' => $removed < count( $result['items'] ),
			'messages'       => array(),
			'done'           => count( $result['items'] ) < self::PER_PAGE || 0 === $removed,
		);
	}
}
