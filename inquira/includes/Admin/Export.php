<?php
/**
 * Export file.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Export class.
 */
class Export {

	/**
	 * Stream CSV.
	 *
	 * @param array $filters Filters.
	 * @return void
	 */
	public function stream( array $filters ) {
		if ( ! current_user_can( Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export submissions.', 'inquira' ) );
		}

		$args = array(
			'channel'   => isset( $filters['channel'] ) ? $filters['channel'] : '',
			'status'    => isset( $filters['status'] ) ? $filters['status'] : '',
			'date_from' => isset( $filters['date_from'] ) ? $filters['date_from'] : '',
			'date_to'   => isset( $filters['date_to'] ) ? $filters['date_to'] : '',
			'search'    => isset( $filters['s'] ) ? $filters['s'] : '',
			'ids'       => isset( $filters['ids'] ) ? $filters['ids'] : array(),
			'orderby'   => 'id',
			'order'     => 'DESC',
			'per_page'  => 500,
			'page'      => 1,
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="inquira-submissions-' . wp_date( 'Y-m-d-His' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );

		fwrite( $output, "\xEF\xBB\xBF" );
		$this->write(
			$output,
			array(
				__( 'ID', 'inquira' ),
				__( 'Date', 'inquira' ),
				__( 'Status', 'inquira' ),
				__( 'Channel', 'inquira' ),
				__( 'Name', 'inquira' ),
				__( 'Phone', 'inquira' ),
				__( 'Email', 'inquira' ),
				__( 'Company', 'inquira' ),
				__( 'Address', 'inquira' ),
				__( 'Note', 'inquira' ),
				__( 'Items', 'inquira' ),
				__( 'Total', 'inquira' ),
				__( 'Currency', 'inquira' ),
				__( 'Order ID', 'inquira' ),
				__( 'WhatsApp target', 'inquira' ),
				__( 'Source URL', 'inquira' ),
				'UTM Source',
				'UTM Medium',
				'UTM Campaign',
				__( 'IP address', 'inquira' ),
			)
		);

		$repository = new Repository();

		do {
			$result = $repository->query( $args );

			foreach ( $result['items'] as $item ) {
				$this->write( $output, $this->build_row( $item ) );
			}

			++$args['page'];
		} while ( count( $result['items'] ) === $args['per_page'] );

		fclose( $output );
		exit;
	}

	/**
	 * Build row.
	 *
	 * @param object $item Item.
	 * @return array
	 */
	private function build_row( $item ) {
		$items = array();

		foreach ( $item->items as $line ) {
			$name = isset( $line['name'] ) ? $line['name'] : '';

			if ( ! empty( $line['attributes'] ) ) {
				$name .= ' (' . implode( ', ', (array) $line['attributes'] ) . ')';
			}

			$items[] = $name . ' x ' . ( isset( $line['qty'] ) ? $line['qty'] : 1 );
		}

		return array(
			$item->id,
			get_date_from_gmt( $item->created_at, 'Y-m-d H:i:s' ),
			inquira_get_status_label( $item->status ),
			inquira_get_channel_label( $item->channel ),
			$this->escape( $item->name ),
			'' !== (string) $item->phone ? "\t" . $item->phone : '',
			$this->escape( (string) $item->email ),
			$this->escape( isset( $item->company ) ? (string) $item->company : '' ),
			$this->escape( (string) $item->address ),
			$this->escape( (string) $item->note ),
			$this->escape( implode( '; ', $items ) ),
			wc_format_decimal( $item->total, wc_get_price_decimals() ),
			$item->currency,
			$item->order_id ? $item->order_id : '',
			'' !== (string) $item->wa_target ? "\t" . $item->wa_target : '',
			$this->escape( (string) $item->source_url ),
			$this->escape( isset( $item->utm['utm_source'] ) ? $item->utm['utm_source'] : '' ),
			$this->escape( isset( $item->utm['utm_medium'] ) ? $item->utm['utm_medium'] : '' ),
			$this->escape( isset( $item->utm['utm_campaign'] ) ? $item->utm['utm_campaign'] : '' ),
			$item->ip_address,
		);
	}

	/**
	 * Escape cell.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function escape( $value ) {
		$value = (string) $value;

		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Write row.
	 *
	 * @param resource $output Output.
	 * @param array    $row    Row.
	 * @return void
	 */
	private function write( $output, array $row ) {
		fputcsv( $output, $row, ',', '"', '\\' );
	}
}
