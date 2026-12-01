<?php
/**
 * Stats file.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Stats class.
 */
class Stats {

	/**
	 * Get summary.
	 *
	 * @return array
	 */
	public function get_summary() {
		global $wpdb;

		$table     = inquira_table( 'submissions' );
		$today     = get_gmt_from_date( wp_date( 'Y-m-d' ) . ' 00:00:00' );
		$now       = time();
		$week      = gmdate( 'Y-m-d H:i:s', $now - 7 * DAY_IN_SECONDS );
		$month     = gmdate( 'Y-m-d H:i:s', $now - 30 * DAY_IN_SECONDS );
		$totals    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total,
					COALESCE( SUM( created_at >= %s ), 0 ) AS today,
					COALESCE( SUM( created_at >= %s ), 0 ) AS week,
					COALESCE( SUM( created_at >= %s ), 0 ) AS month,
					COALESCE( SUM( status = 'converted' ), 0 ) AS converted
				FROM %i",
				$today,
				$week,
				$month,
				$table
			)
		);
		$by_channel = $wpdb->get_results(
			$wpdb->prepare( 'SELECT channel, COUNT(*) AS total FROM %i GROUP BY channel', $table )
		);

		$total    = $totals ? (int) $totals->total : 0;
		$channels = array();

		foreach ( array_keys( inquira_get_channels() ) as $channel ) {
			$channels[ $channel ] = 0;
		}

		foreach ( (array) $by_channel as $row ) {
			foreach ( array_filter( explode( ',', (string) $row->channel ) ) as $channel ) {
				$channels[ $channel ] = ( isset( $channels[ $channel ] ) ? $channels[ $channel ] : 0 ) + (int) $row->total;
			}
		}

		return array(
			'today'      => $totals ? (int) $totals->today : 0,
			'week'       => $totals ? (int) $totals->week : 0,
			'month'      => $totals ? (int) $totals->month : 0,
			'total'      => $total,
			'channels'   => $channels,
			'conversion' => $total > 0 ? round( ( (int) $totals->converted / $total ) * 100, 1 ) : 0,
		);
	}

	/**
	 * Render output.
	 *
	 * @return void
	 */
	public function render() {
		$summary = $this->get_summary();
		$cards   = array(
			__( 'Today', 'inquira' )        => number_format_i18n( $summary['today'] ),
			__( 'Last 7 days', 'inquira' )  => number_format_i18n( $summary['week'] ),
			__( 'Last 30 days', 'inquira' ) => number_format_i18n( $summary['month'] ),
		);

		foreach ( $summary['channels'] as $channel => $count ) {
			$cards[ inquira_get_channel_label( $channel ) ] = number_format_i18n( $count );
		}

		$cards[ __( 'Conversion rate', 'inquira' ) ] = number_format_i18n( $summary['conversion'], 1 ) . '%';
		?>
		<ul class="inquira-stats">
			<?php foreach ( $cards as $label => $value ) : ?>
				<li class="inquira-stat">
					<span class="inquira-stat-label"><?php echo esc_html( $label ); ?></span>
					<strong class="inquira-stat-value"><?php echo esc_html( $value ); ?></strong>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
