<?php
/**
 * Plugin Name:          Inquira
 * Description:          Order cepat via WhatsApp dan Form Email untuk WooCommerce, dengan dashboard submission.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      10.3
 * Text Domain:          inquira
 * Domain Path:          /languages
 * Author:               PT Digital Citra Kreatif
 * License:              GPL-2.0-or-later
 *
 * Copyright (C) 2026 PT Digital Citra Kreatif
 *
 * @package Inquira
 */

defined( 'ABSPATH' ) || exit;

define( 'INQUIRA_VERSION', '1.0.0' );
define( 'INQUIRA_DB_VERSION', '1.0.0' );
define( 'INQUIRA_MIN_WC_VERSION', '8.0' );
define( 'INQUIRA_FILE', __FILE__ );
define( 'INQUIRA_PATH', plugin_dir_path( __FILE__ ) );
define( 'INQUIRA_URL', plugin_dir_url( __FILE__ ) );
define( 'INQUIRA_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'Inquira\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = INQUIRA_PATH . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

require_once INQUIRA_PATH . 'includes/Helpers.php';

register_activation_hook( __FILE__, array( 'Inquira\\Installer', 'activate' ) );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		\Inquira\Plugin::instance()->boot();
	}
);
