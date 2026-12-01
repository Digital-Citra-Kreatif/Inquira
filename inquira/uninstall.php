<?php
/**
 * Uninstall routine.
 *
 * @package Inquira
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'inquira_delete_data_on_uninstall', 'no' ) ) {
	return;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'inquira_submission_notes' ) );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'inquira_submissions' ) );

$wpdb->query(
	$wpdb->prepare(
		'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
		$wpdb->options,
		$wpdb->esc_like( 'inquira_' ) . '%',
		$wpdb->esc_like( '_transient_inquira_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_inquira_' ) . '%'
	)
);
// phpcs:enable

wp_cache_flush();
