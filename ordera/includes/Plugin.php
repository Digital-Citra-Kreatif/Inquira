<?php
/**
 * Main plugin bootstrap.
 *
 * @package Ordera
 */

namespace Ordera;

defined( 'ABSPATH' ) || exit;

/**
 * Checks requirements and wires every module.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether the plugin has booted.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Boot the plugin on plugins_loaded.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'init', array( $this, 'load_textdomain' ) );

		if ( ! $this->requirements_met() ) {
			add_action( 'admin_notices', array( $this, 'render_requirement_notice' ) );
			return;
		}

		Installer::maybe_upgrade();

		( new Woo\OrderStatus() )->register();
		( new Woo\OrderBridge() )->register();
		( new Woo\CheckoutMode() )->register();
		( new Submission\Handler() )->register();
		( new Frontend\Modal() )->register();
		( new Frontend\Buttons() )->register();
		( new Frontend\Shortcode() )->register();
		( new Frontend\ThankYou() )->register();
		( new Privacy() )->register();

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );
		add_filter( 'plugin_action_links_' . ORDERA_BASENAME, array( $this, 'add_action_links' ) );

		if ( is_admin() ) {
			( new Woo\OrderMetabox() )->register();
			( new Admin\Menu() )->register();
		}
	}

	/**
	 * Whether WooCommerce is active and recent enough.
	 *
	 * @return bool
	 */
	public function requirements_met() {
		if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) ) {
			return false;
		}

		return version_compare( WC_VERSION, ORDERA_MIN_WC_VERSION, '>=' );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'ordera', false, dirname( ORDERA_BASENAME ) . '/languages' );
	}

	/**
	 * Admin notice shown when WooCommerce is missing or outdated.
	 *
	 * @return void
	 */
	public function render_requirement_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: minimum WooCommerce version. */
					__( 'Ordera requires WooCommerce %s or newer to be installed and active.', 'ordera' ),
					ORDERA_MIN_WC_VERSION
				)
			)
		);
	}

	/**
	 * Register the WooCommerce settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function register_settings_page( $pages ) {
		$pages[] = new Settings();

		return $pages;
	}

	/**
	 * Add quick links on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=ordera' ) ) . '">' . esc_html__( 'Settings', 'ordera' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=ordera-submissions' ) ) . '">' . esc_html__( 'Submissions', 'ordera' ) . '</a>',
		);

		return array_merge( $custom, $links );
	}
}
