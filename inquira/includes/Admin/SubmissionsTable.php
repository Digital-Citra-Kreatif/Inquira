<?php
/**
 * Submissions table.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Submissions table.
 */
class SubmissionsTable extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'submission',
				'plural'   => 'submissions',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Get filters.
	 *
	 * @return array
	 */
	public static function get_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read only request.
		$get = function ( $key ) {
			return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) : '';
		};
		// phpcs:enable

		$channel = $get( 'channel' );
		$status  = $get( 'status' );
		$orderby = $get( 'orderby' );
		$date    = '/^\d{4}-\d{2}-\d{2}$/';

		return array(
			'channel'   => array_key_exists( $channel, inquira_get_channels() ) ? $channel : '',
			'status'    => array_key_exists( $status, inquira_get_statuses() ) ? $status : '',
			'date_from' => preg_match( $date, $get( 'date_from' ) ) ? $get( 'date_from' ) : '',
			'date_to'   => preg_match( $date, $get( 'date_to' ) ) ? $get( 'date_to' ) : '',
			's'         => $get( 's' ),
			'orderby'   => in_array( $orderby, array( 'id', 'created_at', 'total' ), true ) ? $orderby : '',
			'order'     => 'asc' === strtolower( $get( 'order' ) ) ? 'asc' : 'desc',
		);
	}

	/**
	 * Get columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox">',
			'id'         => __( 'ID', 'inquira' ),
			'created_at' => __( 'Date', 'inquira' ),
			'name'       => __( 'Name', 'inquira' ),
			'phone'      => __( 'WhatsApp', 'inquira' ),
			'email'      => __( 'Email', 'inquira' ),
			'channel'    => __( 'Channel', 'inquira' ),
			'total'      => __( 'Total', 'inquira' ),
			'status'     => __( 'Status', 'inquira' ),
			'order'      => __( 'Order', 'inquira' ),
		);
	}

	/**
	 * Get sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'id'         => array( 'id', true ),
			'created_at' => array( 'created_at', true ),
			'total'      => array( 'total', true ),
		);
	}

	/**
	 * Get default primary.
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'id';
	}

	/**
	 * Get bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		$actions = array();

		foreach ( inquira_get_statuses() as $status => $label ) {
			/* translators: %s: status label. */
			$actions[ 'mark_' . $status ] = sprintf( __( 'Change status to %s', 'inquira' ), $label );
		}

		$actions['export'] = __( 'Export to CSV', 'inquira' );
		$actions['delete'] = __( 'Delete', 'inquira' );

		return $actions;
	}

	/**
	 * Prepare items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$filters  = self::get_filters();
		$per_page = $this->get_items_per_page( 'inquira_submissions_per_page', 20 );
		$result   = ( new Repository() )->query(
			array(
				'channel'   => $filters['channel'],
				'status'    => $filters['status'],
				'date_from' => $filters['date_from'],
				'date_to'   => $filters['date_to'],
				'search'    => $filters['s'],
				'orderby'   => '' !== $filters['orderby'] ? $filters['orderby'] : 'id',
				'order'     => $filters['order'],
				'per_page'  => $per_page,
				'page'      => $this->get_pagenum(),
			)
		);

		$this->items = $result['items'];

		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * No items.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No submissions found.', 'inquira' );
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<label class="screen-reader-text" for="inquira-cb-%1$d">%2$s</label><input type="checkbox" id="inquira-cb-%1$d" name="submission[]" value="%1$d">',
			$item->id,
			/* translators: %d: submission ID. */
			esc_html( sprintf( __( 'Select submission #%d', 'inquira' ), $item->id ) )
		);
	}

	/**
	 * ID column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_id( $item ) {
		$view_url   = inquira_admin_url(
			array(
				'action' => 'view',
				'id'     => $item->id,
			)
		);
		$delete_url = wp_nonce_url(
			inquira_admin_url(
				array(
					'action' => 'delete',
					'id'     => $item->id,
				)
			),
			'inquira_delete_' . $item->id
		);

		$actions = array(
			'view'   => '<a href="' . esc_url( $view_url ) . '">' . esc_html__( 'View', 'inquira' ) . '</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" class="inquira-delete-link">' . esc_html__( 'Delete', 'inquira' ) . '</a>',
		);

		return '<a class="row-title" href="' . esc_url( $view_url ) . '">#' . (int) $item->id . '</a>' . $this->row_actions( $actions );
	}

	/**
	 * Created at column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_created_at( $item ) {
		return esc_html( inquira_format_datetime( $item->created_at ) );
	}

	/**
	 * Phone column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_phone( $item ) {
		if ( '' === (string) $item->phone ) {
			return '&mdash;';
		}

		return '<a href="' . esc_url( 'https://wa.me/' . $item->phone ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $item->phone ) . '</a>';
	}

	/**
	 * Email column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_email( $item ) {
		if ( ! $item->email ) {
			return '&mdash;';
		}

		return '<a href="' . esc_url( 'mailto:' . $item->email ) . '">' . esc_html( $item->email ) . '</a>';
	}

	/**
	 * Channel column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_channel( $item ) {
		return '<span class="inquira-badge inquira-badge-' . esc_attr( $item->channel ) . '">' . esc_html( inquira_get_channel_label( $item->channel ) ) . '</span>';
	}

	/**
	 * Total column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_total( $item ) {
		return wp_kses_post( wc_price( $item->total, array( 'currency' => $item->currency ) ) );
	}

	/**
	 * Status column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_status( $item ) {
		return '<span class="inquira-status inquira-status-' . esc_attr( $item->status ) . '">' . esc_html( inquira_get_status_label( $item->status ) ) . '</span>';
	}

	/**
	 * Order column.
	 *
	 * @param object $item Item.
	 * @return string
	 */
	protected function column_order( $item ) {
		$order = $item->order_id ? wc_get_order( $item->order_id ) : false;

		if ( ! $order ) {
			return '&mdash;';
		}

		return '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>';
	}

	/**
	 * Default column.
	 *
	 * @param object $item        Item.
	 * @param string $column_name Column name.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( (string) $item->$column_name ) : '';
	}

	/**
	 * Extra tablenav.
	 *
	 * @param string $which Which.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$filters    = self::get_filters();
		$export_url = wp_nonce_url(
			inquira_admin_url(
				array_merge(
					array_filter(
						array(
							'channel'   => $filters['channel'],
							'status'    => $filters['status'],
							'date_from' => $filters['date_from'],
							'date_to'   => $filters['date_to'],
							's'         => $filters['s'],
						)
					),
					array( 'inquira_export' => 1 )
				)
			),
			'inquira_export',
			'inquira_export_nonce'
		);
		?>
		<div class="alignleft actions inquira-filters">
			<label class="screen-reader-text" for="inquira-filter-channel"><?php esc_html_e( 'Filter by channel', 'inquira' ); ?></label>
			<select name="channel" id="inquira-filter-channel">
				<option value=""><?php esc_html_e( 'All channels', 'inquira' ); ?></option>
				<?php foreach ( array_keys( inquira_get_channels() ) as $channel ) : ?>
					<option value="<?php echo esc_attr( $channel ); ?>" <?php selected( $filters['channel'], $channel ); ?>><?php echo esc_html( inquira_get_channel_label( $channel ) ); ?></option>
				<?php endforeach; ?>
			</select>

			<label class="screen-reader-text" for="inquira-filter-status"><?php esc_html_e( 'Filter by status', 'inquira' ); ?></label>
			<select name="status" id="inquira-filter-status">
				<option value=""><?php esc_html_e( 'All statuses', 'inquira' ); ?></option>
				<?php foreach ( inquira_get_statuses() as $status => $label ) : ?>
					<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $filters['status'], $status ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>

			<label class="screen-reader-text" for="inquira-filter-from"><?php esc_html_e( 'From date', 'inquira' ); ?></label>
			<input type="date" name="date_from" id="inquira-filter-from" value="<?php echo esc_attr( $filters['date_from'] ); ?>">

			<label class="screen-reader-text" for="inquira-filter-to"><?php esc_html_e( 'To date', 'inquira' ); ?></label>
			<input type="date" name="date_to" id="inquira-filter-to" value="<?php echo esc_attr( $filters['date_to'] ); ?>">

			<?php submit_button( __( 'Filter', 'inquira' ), '', 'filter_action', false ); ?>
			<a href="<?php echo esc_url( $export_url ); ?>" class="button"><?php esc_html_e( 'Export CSV', 'inquira' ); ?></a>
		</div>
		<?php
	}
}
