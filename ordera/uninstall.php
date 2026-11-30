<?php
/**
 * Uninstall routine.
 *
 * Data is only removed when "Delete data on uninstall" is switched on.
 *
 * @package Ordera
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'ordera_delete_data_on_uninstall', 'no' ) ) {
	return;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'ordera_submission_notes' ) );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'ordera_submissions' ) );

$wpdb->query(
	$wpdb->prepare(
		'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
		$wpdb->options,
		$wpdb->esc_like( 'ordera_' ) . '%',
		$wpdb->esc_like( '_transient_ordera_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_ordera_' ) . '%'
	)
);
// phpcs:enable

wp_cache_flush();
