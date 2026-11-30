<?php
/**
 * Database installer.
 *
 * @package Ordera
 */

namespace Ordera;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the custom tables.
 */
class Installer {

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();
		update_option( 'ordera_db_version', ORDERA_DB_VERSION );
	}

	/**
	 * Run the schema upgrade when the stored version is outdated.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'ordera_db_version' ) === ORDERA_DB_VERSION ) {
			return;
		}

		self::create_tables();
		update_option( 'ordera_db_version', ORDERA_DB_VERSION );
	}

	/**
	 * Create or update the tables through dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate     = $wpdb->get_charset_collate();
		$submissions = $wpdb->prefix . 'ordera_submissions';
		$notes       = $wpdb->prefix . 'ordera_submission_notes';

		$sql = "CREATE TABLE {$submissions} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  channel VARCHAR(20) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  name VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(190) NULL,
  address TEXT NULL,
  note TEXT NULL,
  items LONGTEXT NOT NULL,
  total DECIMAL(19,4) NOT NULL DEFAULT 0,
  currency VARCHAR(10) NOT NULL DEFAULT '',
  wa_target VARCHAR(30) NULL,
  source_url TEXT NULL,
  utm TEXT NULL,
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
  updated_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY order_id (order_id),
  KEY user_id (user_id),
  KEY channel (channel),
  KEY status (status),
  KEY phone (phone),
  KEY email (email),
  KEY created_at (created_at)
) {$collate};
CREATE TABLE {$notes} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  submission_id BIGINT UNSIGNED NOT NULL,
  author_id BIGINT UNSIGNED NULL,
  type VARCHAR(20) NOT NULL DEFAULT 'note',
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY submission_id (submission_id)
) {$collate};";

		dbDelta( $sql );
	}
}
