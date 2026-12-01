<?php
/**
 * Privacy file.
 *
 * @package Inquira
 */

namespace Inquira;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy class.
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
	 * Register exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['inquira'] = array(
			'exporter_friendly_name' => __( 'Inquira submissions', 'inquira' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['inquira'] = array(
			'eraser_friendly_name' => __( 'Inquira submissions', 'inquira' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Add policy content.
	 *
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			'Inquira',
			wp_kses_post(
				'<p>' . __( 'When you send an order request through our WhatsApp or email order form, we store the details you provide (name, phone number, email address, address and note), the products you requested, the page you came from, your IP address and your browser user agent, so we can process and follow up on your request.', 'inquira' ) . '</p>'
			)
		);
	}

	/**
	 * Export personal data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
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
				'group_id'    => 'inquira-submissions',
				'group_label' => __( 'Inquira submissions', 'inquira' ),
				'item_id'     => 'inquira-submission-' . $item->id,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'inquira' ),
						'value' => inquira_format_datetime( $item->created_at ),
					),
					array(
						'name'  => __( 'Channel', 'inquira' ),
						'value' => inquira_get_channel_label( $item->channel ),
					),
					array(
						'name'  => __( 'Name', 'inquira' ),
						'value' => $item->name,
					),
					array(
						'name'  => __( 'Phone', 'inquira' ),
						'value' => $item->phone,
					),
					array(
						'name'  => __( 'Email', 'inquira' ),
						'value' => $item->email,
					),
					array(
						'name'  => __( 'Company', 'inquira' ),
						'value' => isset( $item->company ) ? (string) $item->company : '',
					),
					array(
						'name'  => __( 'Address', 'inquira' ),
						'value' => (string) $item->address,
					),
					array(
						'name'  => __( 'Note', 'inquira' ),
						'value' => (string) $item->note,
					),
					array(
						'name'  => __( 'Items', 'inquira' ),
						'value' => inquira_format_items_text( $item->items, $item->currency ),
					),
					array(
						'name'  => __( 'Total', 'inquira' ),
						'value' => inquira_format_price_text( $item->total, $item->currency ),
					),
					array(
						'name'  => __( 'IP address', 'inquira' ),
						'value' => $item->ip_address,
					),
					array(
						'name'  => __( 'User agent', 'inquira' ),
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
	 * Erase personal data.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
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
