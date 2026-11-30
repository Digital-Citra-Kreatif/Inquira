<?php
/**
 * CSV export.
 *
 * @package Ordera
 */

namespace Ordera\Admin;

use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Streams submissions as a UTF-8 CSV that opens cleanly in Excel.
 */
class Export {

	/**
	 * Send the CSV and stop.
	 *
	 * @param array $filters List filters, or `ids` for a selection.
	 * @return void
	 */
	public function stream( array $filters ) {
		if ( ! current_user_can( Menu::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export submissions.', 'ordera' ) );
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
		header( 'Content-Disposition: attachment; filename="ordera-submissions-' . wp_date( 'Y-m-d-His' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );

		fwrite( $output, "\xEF\xBB\xBF" );
		$this->write(
			$output,
			array(
				__( 'ID', 'ordera' ),
				__( 'Date', 'ordera' ),
				__( 'Status', 'ordera' ),
				__( 'Channel', 'ordera' ),
				__( 'Name', 'ordera' ),
				__( 'Phone', 'ordera' ),
				__( 'Email', 'ordera' ),
				__( 'Address', 'ordera' ),
				__( 'Note', 'ordera' ),
				__( 'Items', 'ordera' ),
				__( 'Total', 'ordera' ),
				__( 'Currency', 'ordera' ),
				__( 'Order ID', 'ordera' ),
				__( 'WhatsApp target', 'ordera' ),
				__( 'Source URL', 'ordera' ),
				'UTM Source',
				'UTM Medium',
				'UTM Campaign',
				__( 'IP address', 'ordera' ),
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
	 * Build one CSV row.
	 *
	 * Phone numbers get a leading tab so Excel keeps them as text instead of scientific notation.
	 *
	 * @param object $item Submission.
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
			ordera_get_status_label( $item->status ),
			ordera_get_channel_label( $item->channel ),
			$this->escape( $item->name ),
			'' !== (string) $item->phone ? "\t" . $item->phone : '',
			$this->escape( (string) $item->email ),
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
	 * Neutralize values a spreadsheet would run as a formula.
	 *
	 * @param string $value Cell value.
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
	 * Write a CSV line.
	 *
	 * @param resource $output Stream.
	 * @param array    $row    Cells.
	 * @return void
	 */
	private function write( $output, array $row ) {
		fputcsv( $output, $row, ',', '"', '\\' );
	}
}
