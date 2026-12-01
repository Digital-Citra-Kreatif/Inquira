<?php
/**
 * Plugin file.
 *
 * @package Inquira
 */

namespace Inquira;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin class.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Boot flag.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Get instance.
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
	 * Boot plugin.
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
		add_filter( 'plugin_action_links_' . INQUIRA_BASENAME, array( $this, 'add_action_links' ) );

		if ( is_admin() ) {
			( new Woo\OrderMetabox() )->register();
			( new Admin\Menu() )->register();
		}
	}

	/**
	 * Requirements met.
	 *
	 * @return bool
	 */
	public function requirements_met() {
		if ( ! class_exists( 'WooCommerce' ) || ! defined( 'WC_VERSION' ) ) {
			return false;
		}

		return version_compare( WC_VERSION, INQUIRA_MIN_WC_VERSION, '>=' );
	}

	/**
	 * Load textdomain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'inquira', false, dirname( INQUIRA_BASENAME ) . '/languages' );
	}

	/**
	 * Render requirement notice.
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
					__( 'Inquira requires WooCommerce %s or newer to be installed and active.', 'inquira' ),
					INQUIRA_MIN_WC_VERSION
				)
			)
		);
	}

	/**
	 * Register settings page.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public function register_settings_page( $pages ) {
		$pages[] = new Settings();

		return $pages;
	}

	/**
	 * Add action links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=inquira' ) ) . '">' . esc_html__( 'Settings', 'inquira' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=inquira-submissions' ) ) . '">' . esc_html__( 'Submissions', 'inquira' ) . '</a>',
		);

		return array_merge( $custom, $links );
	}
}
