<?php
/**
 * Requirement gate check.
 */

error_reporting( E_ALL );

$mode  = isset( $argv[1] ) ? $argv[1] : 'none';
$hooks = array();

define( 'ABSPATH', __DIR__ . '/' );

function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url() { return 'https://shop.test/wp-content/plugins/inquira/'; }
function plugin_basename() { return 'inquira/inquira.php'; }
function register_activation_hook() {}
function add_action( $tag, $callback ) { $GLOBALS['hooks'][ $tag ][] = $callback; }
function add_filter( $tag, $callback ) { $GLOBALS['hooks'][ $tag ][] = $callback; }
function add_shortcode( $tag ) { $GLOBALS['hooks'][ 'shortcode:' . $tag ][] = true; }
function is_admin() { return true; }
function get_option( $key, $default = false ) { return 'inquira_db_version' === $key ? INQUIRA_DB_VERSION : $default; }

if ( 'none' !== $mode ) {
	class WooCommerce {}
	define( 'WC_VERSION', 'old' === $mode ? '7.9.0' : '11.3.1' );
}

require dirname( __DIR__ ) . '/inquira/inquira.php';

$before = array_keys( $hooks );
sort( $before );

if ( array( 'before_woocommerce_init', 'plugins_loaded' ) !== $before ) {
	echo "FAIL  loading inquira.php registered unexpected hooks: " . implode( ', ', $before ) . "\n";
	exit( 1 );
}

foreach ( $hooks['plugins_loaded'] as $callback ) {
	$callback();
}

$registered = array_diff( array_keys( $hooks ), array( 'before_woocommerce_init', 'plugins_loaded' ) );
sort( $registered );

if ( 'ok' === $mode ) {
	$expected = array( 'wp_ajax_inquira_submit', 'wp_ajax_nopriv_inquira_submit', 'admin_menu', 'woocommerce_get_settings_pages', 'shortcode:inquira_button', 'wc_order_statuses' );
	$missing  = array_diff( $expected, $registered );
	$pass     = empty( $missing ) && ! in_array( 'admin_notices', $registered, true );
	$detail   = $missing ? 'missing: ' . implode( ', ', $missing ) : count( $registered ) . ' hooks registered';
} else {
	$pass   = array( 'admin_notices', 'init' ) === $registered;
	$detail = 'hooks: ' . implode( ', ', $registered );
}

echo ( $pass ? '  ok    ' : '  FAIL  ' ) . "WooCommerce={$mode} ({$detail})\n";
exit( $pass ? 0 : 1 );
