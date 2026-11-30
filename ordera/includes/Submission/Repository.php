<?php
/**
 * Submission storage.
 *
 * @package Ordera
 */

namespace Ordera\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the submissions and notes tables.
 */
class Repository {

	/**
	 * Insert a submission.
	 *
	 * @param array $data Submission data.
	 * @return int Submission ID, or 0 on failure.
	 */
	public function insert( array $data ) {
		global $wpdb;

		$now = current_time( 'mysql', true );
		$row = array(
			'order_id'   => null,
			'user_id'    => ! empty( $data['user_id'] ) ? (int) $data['user_id'] : null,
			'channel'    => (string) $data['channel'],
			'status'     => 'new',
			'name'       => (string) $data['name'],
			'phone'      => (string) $data['phone'],
			'email'      => '' !== (string) $data['email'] ? (string) $data['email'] : null,
			'address'    => '' !== (string) $data['address'] ? (string) $data['address'] : null,
			'note'       => '' !== (string) $data['note'] ? (string) $data['note'] : null,
			'items'      => wp_json_encode( $data['items'] ),
			'total'      => wc_format_decimal( $data['total'], 4 ),
			'currency'   => (string) $data['currency'],
			'wa_target'  => ! empty( $data['wa_target'] ) ? (string) $data['wa_target'] : null,
			'source_url' => ! empty( $data['source_url'] ) ? (string) $data['source_url'] : null,
			'utm'        => ! empty( $data['utm'] ) ? wp_json_encode( $data['utm'] ) : null,
			'ip_address' => (string) $data['ip_address'],
			'user_agent' => (string) $data['user_agent'],
			'created_at' => $now,
			'updated_at' => $now,
		);

		$inserted = $wpdb->insert( ordera_table( 'submissions' ), $row );

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Get a submission.
	 *
	 * @param int $id Submission ID.
	 * @return object|null
	 */
	public function get( $id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', ordera_table( 'submissions' ), $id )
		);

		return $row ? $this->hydrate( $row ) : null;
	}

	/**
	 * Update raw columns of a submission.
	 *
	 * @param int   $id   Submission ID.
	 * @param array $data Column => value pairs.
	 * @return bool
	 */
	public function update( $id, array $data ) {
		global $wpdb;

		$allowed = array( 'order_id', 'total', 'wa_target', 'status' );
		$data    = array_intersect_key( $data, array_flip( $allowed ) );

		if ( empty( $data ) ) {
			return false;
		}

		$data['updated_at'] = current_time( 'mysql', true );

		return false !== $wpdb->update( ordera_table( 'submissions' ), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * Change the status of a submission and log it.
	 *
	 * @param int      $id        Submission ID.
	 * @param string   $status    New status.
	 * @param int|null $author_id User who made the change.
	 * @return bool
	 */
	public function update_status( $id, $status, $author_id = null ) {
		$submission = $this->get( $id );

		if ( ! $submission || ! array_key_exists( $status, ordera_get_statuses() ) || $submission->status === $status ) {
			return false;
		}

		if ( ! $this->update( $id, array( 'status' => $status ) ) ) {
			return false;
		}

		$this->add_note(
			$id,
			sprintf(
				/* translators: 1: old status, 2: new status. */
				__( 'Status changed from %1$s to %2$s.', 'ordera' ),
				ordera_get_status_label( $submission->status ),
				ordera_get_status_label( $status )
			),
			'status_change',
			$author_id
		);

		/**
		 * Fires after a submission status changes.
		 *
		 * @param int    $id     Submission ID.
		 * @param string $old    Previous status.
		 * @param string $status New status.
		 */
		do_action( 'ordera_submission_status_changed', (int) $id, $submission->status, $status );

		return true;
	}

	/**
	 * Delete a submission and its notes.
	 *
	 * @param int $id Submission ID.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		$wpdb->delete( ordera_table( 'submission_notes' ), array( 'submission_id' => (int) $id ), array( '%d' ) );

		return (bool) $wpdb->delete( ordera_table( 'submissions' ), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Query submissions.
	 *
	 * @param array $args Filters: channel, status, date_from, date_to, search, ids, email, orderby, order, per_page, page.
	 * @return array {
	 *     @type object[] $items Submissions.
	 *     @type int      $total Total matching rows.
	 * }
	 */
	public function query( array $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'orderby'  => 'id',
				'order'    => 'DESC',
				'per_page' => 20,
				'page'     => 1,
			)
		);

		list( $where, $params ) = $this->build_where( $args );

		$sortable = array( 'id', 'created_at', 'total', 'name', 'status', 'channel' );
		$orderby  = in_array( $args['orderby'], $sortable, true ) ? $args['orderby'] : 'id';
		$order    = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;
		$table    = ordera_table( 'submissions' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $where only holds placeholders, $orderby and $order are whitelisted.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where}", array_merge( array( $table ), $params ) )
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
				array_merge( array( $table ), $params, array( $per_page, $offset ) )
			)
		);
		// phpcs:enable

		return array(
			'items' => array_map( array( $this, 'hydrate' ), (array) $rows ),
			'total' => $total,
		);
	}

	/**
	 * Add a note to a submission.
	 *
	 * @param int      $submission_id Submission ID.
	 * @param string   $content       Note text.
	 * @param string   $type          One of note, status_change, system.
	 * @param int|null $author_id     Author user ID.
	 * @return int Note ID, or 0 on failure.
	 */
	public function add_note( $submission_id, $content, $type = 'note', $author_id = null ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			ordera_table( 'submission_notes' ),
			array(
				'submission_id' => (int) $submission_id,
				'author_id'     => $author_id ? (int) $author_id : null,
				'type'          => in_array( $type, array( 'note', 'status_change', 'system' ), true ) ? $type : 'note',
				'content'       => (string) $content,
				'created_at'    => current_time( 'mysql', true ),
			)
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Notes of a submission, newest first.
	 *
	 * @param int $submission_id Submission ID.
	 * @return object[]
	 */
	public function get_notes( $submission_id ) {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE submission_id = %d ORDER BY id DESC',
				ordera_table( 'submission_notes' ),
				$submission_id
			)
		);
	}

	/**
	 * Build the WHERE clause for a set of filters.
	 *
	 * @param array $args Filters.
	 * @return array Clause with placeholders, and its parameters.
	 */
	public function build_where( array $args ) {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['channel'] ) ) {
			$where[]  = 'channel = %s';
			$params[] = (string) $args['channel'];
		}

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = (string) $args['status'];
		}

		if ( ! empty( $args['email'] ) ) {
			$where[]  = 'email = %s';
			$params[] = (string) $args['email'];
		}

		if ( ! empty( $args['date_from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $args['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = get_gmt_from_date( $args['date_from'] . ' 00:00:00' );
		}

		if ( ! empty( $args['date_to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $args['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = get_gmt_from_date( $args['date_to'] . ' 23:59:59' );
		}

		if ( ! empty( $args['ids'] ) ) {
			$ids      = array_values( array_filter( array_map( 'absint', (array) $args['ids'] ) ) );
			$where[]  = $ids ? 'id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')' : '1=0';
			$params   = array_merge( $params, $ids );
		}

		if ( isset( $args['search'] ) && '' !== trim( (string) $args['search'] ) ) {
			$search = trim( (string) $args['search'] );
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$digits = preg_replace( '/\D+/', '', $search );
			$clause = array( 'name LIKE %s', 'email LIKE %s', 'phone LIKE %s' );
			$values = array( $like, $like, $like );

			if ( '' !== $digits ) {
				$normalized = ordera_normalize_phone( $digits );

				if ( '' !== $normalized && $normalized !== $digits ) {
					$clause[] = 'phone LIKE %s';
					$values[] = '%' . $wpdb->esc_like( $normalized ) . '%';
				}
			}

			if ( ctype_digit( ltrim( $search, '#' ) ) ) {
				$clause[] = 'id = %d';
				$values[] = (int) ltrim( $search, '#' );
			}

			$where[] = '(' . implode( ' OR ', $clause ) . ')';
			$params  = array_merge( $params, $values );
		}

		return array( implode( ' AND ', $where ), $params );
	}

	/**
	 * Decode JSON columns and cast numeric ones.
	 *
	 * @param object $row Raw database row.
	 * @return object
	 */
	public function hydrate( $row ) {
		$items = json_decode( (string) $row->items, true );
		$utm   = $row->utm ? json_decode( (string) $row->utm, true ) : array();

		$row->id       = (int) $row->id;
		$row->order_id = $row->order_id ? (int) $row->order_id : 0;
		$row->user_id  = $row->user_id ? (int) $row->user_id : 0;
		$row->total    = (float) $row->total;
		$row->items    = is_array( $items ) ? $items : array();
		$row->utm      = is_array( $utm ) ? $utm : array();

		return $row;
	}
}
