<?php
/**
 * Menu file.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

use Inquira\Frontend\Shortcode;
use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Menu class.
 */
class Menu {

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Page hook.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * List table.
	 *
	 * @var SubmissionsTable|null
	 */
	private $table = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'set_screen_option_inquira_submissions_per_page', array( $this, 'save_screen_option' ), 10, 3 );
		add_action( 'admin_post_inquira_test_email', array( $this, 'send_test_email' ) );
	}

	/**
	 * Send a test email and return to the email settings.
	 *
	 * @return void
	 */
	public function send_test_email() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'inquira' ) );
		}

		check_admin_referer( 'inquira_test_email' );

		set_transient( 'inquira_test_email_' . get_current_user_id(), ( new \Inquira\Channel\Email() )->send_test(), MINUTE_IN_SECONDS );

		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=inquira&section=email' ) );
		exit;
	}

	/**
	 * Add menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook = (string) add_submenu_page(
			'woocommerce',
			__( 'Inquira Submissions', 'inquira' ),
			__( 'Inquira', 'inquira' ),
			self::CAPABILITY,
			'inquira-submissions',
			array( $this, 'render' )
		);

		if ( '' !== $this->hook ) {
			add_action( 'load-' . $this->hook, array( $this, 'on_load' ) );
		}
	}

	/**
	 * Enqueue assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only request.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'woocommerce_page_wc-settings' === $hook && 'inquira' === $tab ) {
			wp_enqueue_style( 'inquira-admin', INQUIRA_URL . 'assets/css/inquira-admin.css', array(), INQUIRA_VERSION );
			return;
		}

		if ( '' === $this->hook || $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style( 'inquira-admin', INQUIRA_URL . 'assets/css/inquira-admin.css', array(), INQUIRA_VERSION );
		wp_enqueue_script(
			'inquira-admin',
			INQUIRA_URL . 'assets/js/inquira-admin.js',
			array(),
			INQUIRA_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script(
			'inquira-admin',
			'window.InquiraAdmin = ' . wp_json_encode(
				array(
					'confirmDelete' => __( 'Delete the selected submission(s)? This cannot be undone.', 'inquira' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Save screen option.
	 *
	 * @param mixed  $status Status.
	 * @param string $option Option.
	 * @param mixed  $value  Value.
	 * @return int
	 */
	public function save_screen_option( $status, $option, $value ) {
		return max( 1, min( 200, absint( $value ) ) );
	}

	/**
	 * On load.
	 *
	 * @return void
	 */
	public function on_load() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'inquira' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Routing only.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'view' === $action ) {
			( new SubmissionDetail() )->handle_actions();
			return;
		}

		add_screen_option(
			'per_page',
			array(
				'default' => 20,
				'option'  => 'inquira_submissions_per_page',
			)
		);

		$this->table = new SubmissionsTable();
		$this->handle_list_actions();
	}

	/**
	 * Render output.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only request.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'view' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only request.
			( new SubmissionDetail() )->render( isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0 );
			return;
		}

		if ( ! $this->table ) {
			$this->table = new SubmissionsTable();
		}

		$this->table->prepare_items();
		$filters = SubmissionsTable::get_filters();
		?>
		<div class="wrap inquira-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Inquira Submissions', 'inquira' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=inquira' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Settings', 'inquira' ); ?></a>
			<hr class="wp-header-end">

			<?php $this->render_notice(); ?>
			<?php ( new Stats() )->render(); ?>

			<details class="inquira-shortcodes">
				<summary><?php esc_html_e( 'Shortcodes', 'inquira' ); ?></summary>
				<?php self::render_shortcode_reference(); ?>
			</details>

			<form method="get" class="inquira-list-form">
				<input type="hidden" name="page" value="inquira-submissions">
				<?php if ( '' !== $filters['orderby'] ) : ?>
					<input type="hidden" name="orderby" value="<?php echo esc_attr( $filters['orderby'] ); ?>">
					<input type="hidden" name="order" value="<?php echo esc_attr( $filters['order'] ); ?>">
				<?php endif; ?>
				<?php
				$this->table->search_box( __( 'Search submissions', 'inquira' ), 'inquira-search' );
				$this->table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle list actions.
	 *
	 * @return void
	 */
	private function handle_list_actions() {
		$repository = new Repository();

		if ( isset( $_GET['inquira_export'] ) ) {
			check_admin_referer( 'inquira_export', 'inquira_export_nonce' );
			( new Export() )->stream( SubmissionsTable::get_filters() );
		}

		$action = $this->table->current_action();

		if ( 'delete' === $action && isset( $_GET['id'] ) ) {
			$id = absint( wp_unslash( $_GET['id'] ) );

			check_admin_referer( 'inquira_delete_' . $id );
			$this->redirect( 'deleted', $repository->delete( $id ) ? 1 : 0 );
		}

		if ( $action ) {
			check_admin_referer( 'bulk-submissions' );

			$ids = isset( $_GET['submission'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_GET['submission'] ) ) ) : array();

			if ( empty( $ids ) ) {
				$this->redirect( '', 0 );
			}

			if ( 'export' === $action ) {
				( new Export() )->stream( array( 'ids' => $ids ) );
			}

			$count = 0;

			if ( 'delete' === $action ) {
				foreach ( $ids as $id ) {
					$count += $repository->delete( $id ) ? 1 : 0;
				}

				$this->redirect( 'deleted', $count );
			}

			if ( 0 === strpos( $action, 'mark_' ) ) {
				$status = substr( $action, 5 );

				foreach ( $ids as $id ) {
					$count += $repository->update_status( $id, $status, get_current_user_id() ) ? 1 : 0;
				}

				$this->redirect( 'updated', $count );
			}

			$this->redirect( '', 0 );
		}

		if ( isset( $_GET['_wp_http_referer'] ) || isset( $_GET['_wpnonce'] ) ) {
			$this->redirect( '', 0 );
		}
	}

	/**
	 * Redirect to list.
	 *
	 * @param string $message Message.
	 * @param int    $count   Count.
	 * @return void
	 */
	private function redirect( $message, $count ) {
		$args = array_filter(
			SubmissionsTable::get_filters(),
			function ( $value ) {
				return '' !== $value;
			}
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination value only.
		$paged = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 0;

		if ( $paged > 1 ) {
			$args['paged'] = $paged;
		}

		if ( '' !== $message ) {
			$args['inquira_message'] = $message;
			$args['inquira_count']   = (int) $count;
		}

		wp_safe_redirect( inquira_admin_url( $args ) );
		exit;
	}

	/**
	 * Render notice.
	 *
	 * @return void
	 */
	private function render_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$message = isset( $_GET['inquira_message'] ) ? sanitize_key( wp_unslash( $_GET['inquira_message'] ) ) : '';
		$count   = isset( $_GET['inquira_count'] ) ? absint( wp_unslash( $_GET['inquira_count'] ) ) : 0;
		// phpcs:enable

		if ( 'deleted' === $message ) {
			/* translators: %d: number of submissions. */
			$text = sprintf( _n( '%d submission deleted.', '%d submissions deleted.', $count, 'inquira' ), $count );
		} elseif ( 'updated' === $message ) {
			/* translators: %d: number of submissions. */
			$text = sprintf( _n( '%d submission updated.', '%d submissions updated.', $count, 'inquira' ), $count );
		} else {
			return;
		}

		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $text ) );
	}

	/**
	 * Render the shortcode reference table.
	 *
	 * @return void
	 */
	public static function render_shortcode_reference() {
		?>
		<table class="widefat striped inquira-shortcode-table">
			<colgroup>
				<col class="inquira-shortcode-col-code">
				<col>
			</colgroup>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Shortcode', 'inquira' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Description', 'inquira' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( Shortcode::get_reference() as $row ) : ?>
					<tr>
						<td><code class="inquira-shortcode-code"><?php echo esc_html( $row['shortcode'] ); ?></code></td>
						<td><?php echo esc_html( $row['description'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
