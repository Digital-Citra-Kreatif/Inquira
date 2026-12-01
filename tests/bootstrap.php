<?php
/**
 * Test bootstrap.
 */

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
date_default_timezone_set( 'UTC' );

define( 'ABSPATH', __DIR__ . '/' );
define( 'INQUIRA_VERSION', 'test' );
define( 'INQUIRA_DB_VERSION', '1.0.0' );
define( 'INQUIRA_MIN_WC_VERSION', '8.0' );
define( 'INQUIRA_PATH', dirname( __DIR__ ) . '/inquira/' );
define( 'INQUIRA_URL', 'https://shop.test/wp-content/plugins/inquira/' );
define( 'INQUIRA_BASENAME', 'inquira/inquira.php' );
define( 'INQUIRA_FILE', INQUIRA_PATH . 'inquira.php' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'WC_VERSION', '11.3.1' );
define( 'INQUIRA_TEST_TZ_OFFSET', 7 * 3600 );

class Inquira_Test_Response extends Exception {
	public $success;
	public $data;
	public $status;

	public function __construct( $success, $data, $status ) {
		parent::__construct( 'response' );
		$this->success = $success;
		$this->data    = $data;
		$this->status  = $status;
	}
}

class WP_Error {
	private $code;
	private $message;
	private $data;

	public function __construct( $code = '', $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}

	public function get_error_data() {
		return $this->data;
	}
}

class WooCommerce {}

class WC_Geolocation {
	public static $ip = '203.0.113.10';

	public static function get_ip_address() {
		return self::$ip;
	}
}

class WC_Product {
	public $props;

	public function __construct( array $props ) {
		$this->props = array_merge(
			array(
				'id'           => 1,
				'parent_id'    => 0,
				'type'         => 'simple',
				'status'       => 'publish',
				'name'         => 'Product',
				'sku'          => '',
				'price'        => 100.0,
				'purchasable'  => true,
				'in_stock'     => true,
				'stock'        => null,
				'individually' => false,
				'attributes'   => array(),
			),
			$props
		);
	}

	public function get_id() {
		return $this->props['id'];
	}

	public function get_parent_id() {
		return $this->props['parent_id'];
	}

	public function get_status() {
		return $this->props['status'];
	}

	public function get_name() {
		return $this->props['name'];
	}

	public function get_sku() {
		return $this->props['sku'];
	}

	public function get_price() {
		return $this->props['price'];
	}

	public function is_type( $type ) {
		return in_array( $this->props['type'], (array) $type, true );
	}

	public function get_variation_attributes() {
		return $this->props['attributes'];
	}

	public function is_sold_individually() {
		return $this->props['individually'];
	}

	public function is_purchasable() {
		return $this->props['purchasable'];
	}

	public function is_in_stock() {
		return $this->props['in_stock'];
	}

	public function has_enough_stock( $quantity ) {
		return null === $this->props['stock'] || $this->props['stock'] >= $quantity;
	}
}

class Inquira_Test_Cart {
	public $items   = array();
	public $emptied = false;

	public function is_empty() {
		return empty( $this->items );
	}

	public function calculate_totals() {}

	public function get_cart() {
		return $this->items;
	}

	public function empty_cart() {
		$this->items   = array();
		$this->emptied = true;
	}
}

class Inquira_Test_Mailer {
	public $sent = array();
	public $fail = false;

	public function wrap_message( $heading, $message ) {
		return '<h1>' . $heading . '</h1>' . $message;
	}

	public function send( $to, $subject, $message, $headers = '' ) {
		$this->sent[] = compact( 'to', 'subject', 'message', 'headers' );

		if ( $this->fail ) {
			do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', 'SMTP Error: Could not authenticate.' ) );
		}

		return ! $this->fail;
	}
}

class Inquira_Test_WC {
	public $cart;
	public $customer = null;
	public $mailer;

	public function __construct() {
		$this->cart   = new Inquira_Test_Cart();
		$this->mailer = new Inquira_Test_Mailer();
	}

	public function mailer() {
		return $this->mailer;
	}
}

class WC_Order {
	public static $next_id = 500;
	public static $created = array();
	public static $throw   = false;

	public $id = 0;
	public $args;
	public $lines  = array();
	public $meta   = array();
	public $props  = array();
	public $status = 'pending';
	public $total  = 0.0;
	public $notes  = array();

	public function __construct( array $args = array() ) {
		$this->args = $args;
	}

	public function add_product( $product, $quantity, $args = array() ) {
		if ( self::$throw ) {
			throw new Exception( 'Simulated order failure' );
		}

		$this->lines[] = array(
			'product'  => $product,
			'quantity' => $quantity,
			'args'     => $args,
			'total'    => isset( $args['total'] ) ? $args['total'] : $product->get_price() * $quantity,
		);
	}

	public function __call( $name, $arguments ) {
		if ( 0 === strpos( $name, 'set_' ) ) {
			$this->props[ substr( $name, 4 ) ] = $arguments[0];
			return null;
		}

		if ( 0 === strpos( $name, 'get_' ) ) {
			$key = substr( $name, 4 );
			return isset( $this->props[ $key ] ) ? $this->props[ $key ] : '';
		}

		throw new BadMethodCallException( $name );
	}

	public function update_meta_data( $key, $value ) {
		$this->meta[ $key ] = $value;
	}

	public function get_meta( $key ) {
		return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
	}

	public function calculate_totals() {
		$this->total = array_sum( wp_list_pluck( $this->lines, 'total' ) );
	}

	public function set_status( $status, $note = '' ) {
		$this->status  = $status;
		$this->notes[] = $note;
	}

	public function update_status( $status, $note = '' ) {
		$this->set_status( $status, $note );
	}

	public function has_status( $status ) {
		return in_array( $this->status, (array) $status, true );
	}

	public function get_status() {
		return $this->status;
	}

	public function save() {
		if ( ! $this->id ) {
			$this->id = self::$next_id++;
		}

		self::$created[ $this->id ] = $this;

		return $this->id;
	}

	public function get_id() {
		return $this->id;
	}

	public function get_total() {
		return $this->total;
	}
}

class Inquira_Test_Wpdb {
	public $prefix      = 'wp_';
	public $options     = 'wp_options';
	public $insert_id   = 0;
	public $fail_insert = false;
	public $queries     = array();

	/** @var PDO */
	public $pdo;

	public function __construct() {
		$this->reset();
	}

	public function reset() {
		$this->pdo = new PDO( 'sqlite::memory:' );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->exec(
			'CREATE TABLE wp_inquira_submissions (
				id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NULL, user_id INTEGER NULL,
				channel TEXT, status TEXT, name TEXT, phone TEXT, email TEXT NULL, company TEXT NULL, address TEXT NULL, note TEXT NULL,
				items TEXT, total NUMERIC, currency TEXT, wa_target TEXT NULL, source_url TEXT NULL, utm TEXT NULL,
				ip_address TEXT, user_agent TEXT, created_at TEXT, updated_at TEXT
			)'
		);
		$this->pdo->exec(
			'CREATE TABLE wp_inquira_submission_notes (
				id INTEGER PRIMARY KEY AUTOINCREMENT, submission_id INTEGER, author_id INTEGER NULL,
				type TEXT, content TEXT, created_at TEXT
			)'
		);
		$this->fail_insert = false;
		$this->queries     = array();
	}

	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}

	public function prepare( $query, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}

		$expected = preg_match_all( '/%[isdf]/', $query );

		if ( count( $args ) !== $expected ) {
			throw new LogicException( "prepare(): {$expected} placeholders but " . count( $args ) . ' arguments in: ' . $query );
		}

		$index = 0;
		$pdo   = $this->pdo;

		return preg_replace_callback(
			'/%[isdf]/',
			function ( $match ) use ( &$index, $args, $pdo ) {
				$value = $args[ $index++ ];

				switch ( $match[0] ) {
					case '%i':
						return '`' . str_replace( '`', '``', $value ) . '`';
					case '%d':
						return (string) (int) $value;
					case '%f':
						return (string) (float) $value;
					default:
						return $pdo->quote( (string) $value );
				}
			},
			$query
		);
	}

	private function run( $sql ) {
		$this->queries[] = $sql;

		return $this->pdo->query( $sql );
	}

	public function get_row( $sql ) {
		$row = $this->run( $sql )->fetch( PDO::FETCH_OBJ );

		return $row ? $row : null;
	}

	public function get_var( $sql ) {
		$value = $this->run( $sql )->fetchColumn();

		return false === $value ? null : $value;
	}

	public function get_results( $sql ) {
		return $this->run( $sql )->fetchAll( PDO::FETCH_OBJ );
	}

	public function query( $sql ) {
		return $this->run( $sql )->rowCount();
	}

	public function insert( $table, $data ) {
		if ( $this->fail_insert ) {
			return false;
		}

		$columns = implode( ',', array_keys( $data ) );
		$marks   = implode( ',', array_fill( 0, count( $data ), '?' ) );
		$stmt    = $this->pdo->prepare( "INSERT INTO `{$table}` ({$columns}) VALUES ({$marks})" );

		$stmt->execute( array_values( $data ) );
		$this->insert_id = (int) $this->pdo->lastInsertId();

		return 1;
	}

	public function update( $table, $data, $where ) {
		$set  = implode( ',', array_map( function ( $c ) { return "{$c} = ?"; }, array_keys( $data ) ) );
		$cond = implode( ' AND ', array_map( function ( $c ) { return "{$c} = ?"; }, array_keys( $where ) ) );
		$stmt = $this->pdo->prepare( "UPDATE `{$table}` SET {$set} WHERE {$cond}" );

		$stmt->execute( array_merge( array_values( $data ), array_values( $where ) ) );

		return $stmt->rowCount();
	}

	public function delete( $table, $where ) {
		$cond = implode( ' AND ', array_map( function ( $c ) { return "{$c} = ?"; }, array_keys( $where ) ) );
		$stmt = $this->pdo->prepare( "DELETE FROM `{$table}` WHERE {$cond}" );

		$stmt->execute( array_values( $where ) );

		return $stmt->rowCount();
	}
}

$GLOBALS['wpdb'] = new Inquira_Test_Wpdb();

function inquira_test_reset() {
	$GLOBALS['inquira_test_options']    = array( 'admin_email' => 'admin@shop.test' );
	$GLOBALS['inquira_test_transients'] = array();
	$GLOBALS['inquira_test_hooks']      = array();
	$GLOBALS['inquira_test_actions']    = array();
	$GLOBALS['inquira_test_products']   = array();
	$GLOBALS['inquira_test_nonce_ok']   = true;
	$GLOBALS['inquira_test_user_id']    = 0;
	$GLOBALS['inquira_test_wc']         = new Inquira_Test_WC();
	$GLOBALS['inquira_test_http']       = array( 'success' => true );
	$GLOBALS['wpdb']->reset();
	WC_Order::$created     = array();
	WC_Order::$throw       = false;
	WC_Geolocation::$ip    = '203.0.113.10';
	$_POST                 = array();
	$_GET                  = array();
	$_SERVER['HTTP_USER_AGENT'] = 'UnitTest/1.0';
	$_SERVER['REMOTE_ADDR']     = '203.0.113.10';
	unset( $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_REAL_IP'], $_SERVER['HTTP_X_FORWARDED_FOR'] );
}

// Translation and escaping.
function __( $text ) { return $text; }
function _x( $text ) { return $text; }
function _n( $single, $plural, $number ) { return 1 === (int) $number ? $single : $plural; }
function _n_noop( $single, $plural ) { return array( $single, $plural ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $url ) { return preg_match( '#^https?://#i', (string) $url ) ? (string) $url : ''; }
function wp_kses_post( $html ) { return $html; }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function wp_specialchars_decode( $text ) { return htmlspecialchars_decode( (string) $text, ENT_QUOTES ); }

// Sanitizers.
function sanitize_text_field( $text ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) ); }
function sanitize_textarea_field( $text ) { return trim( strip_tags( (string) $text ) ); }
function sanitize_email( $email ) { return preg_replace( '/[^a-zA-Z0-9@._+\-]/', '', (string) $email ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function is_email( $email ) { return false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : false; }
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return $value; }
function wc_clean( $value ) { return is_array( $value ) ? array_map( 'wc_clean', $value ) : sanitize_text_field( $value ); }

// Hooks.
function add_filter( $tag, $callback, $priority = 10, $args = 1 ) { $GLOBALS['inquira_test_hooks'][ $tag ][] = $callback; return true; }
function add_action( $tag, $callback, $priority = 10, $args = 1 ) { return add_filter( $tag, $callback ); }
function remove_action( $tag, $callback, $priority = 10 ) {
	foreach ( isset( $GLOBALS['inquira_test_hooks'][ $tag ] ) ? $GLOBALS['inquira_test_hooks'][ $tag ] : array() as $index => $registered ) {
		if ( $registered == $callback ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Compare callables.
			unset( $GLOBALS['inquira_test_hooks'][ $tag ][ $index ] );
		}
	}
	return true;
}
function apply_filters( $tag, $value, ...$args ) {
	foreach ( isset( $GLOBALS['inquira_test_hooks'][ $tag ] ) ? $GLOBALS['inquira_test_hooks'][ $tag ] : array() as $callback ) {
		$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
	}
	return $value;
}
function do_action( $tag, ...$args ) {
	$GLOBALS['inquira_test_actions'][] = array( $tag, $args );
	foreach ( isset( $GLOBALS['inquira_test_hooks'][ $tag ] ) ? $GLOBALS['inquira_test_hooks'][ $tag ] : array() as $callback ) {
		call_user_func_array( $callback, $args );
	}
}

// Options and transients.
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['inquira_test_options'] ) ? $GLOBALS['inquira_test_options'][ $key ] : $default; }
function update_option( $key, $value ) { $GLOBALS['inquira_test_options'][ $key ] = $value; return true; }
function get_transient( $key ) { return isset( $GLOBALS['inquira_test_transients'][ $key ] ) ? $GLOBALS['inquira_test_transients'][ $key ] : false; }
function set_transient( $key, $value ) { $GLOBALS['inquira_test_transients'][ $key ] = $value; return true; }

// Misc WordPress.
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, (array) $args ); }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_list_pluck( $list, $field ) { return array_map( function ( $row ) use ( $field ) { return is_object( $row ) ? $row->$field : $row[ $field ]; }, $list ); }
function wp_rand( $min, $max ) { return mt_rand( $min, $max ); }
function wp_hash( $data ) { return hash_hmac( 'md5', $data, 'test-salt' ); }
function current_time( $type, $gmt = false ) { return gmdate( 'Y-m-d H:i:s', time() + ( $gmt ? 0 : INQUIRA_TEST_TZ_OFFSET ) ); }
function get_gmt_from_date( $date, $format = 'Y-m-d H:i:s' ) { return gmdate( $format, strtotime( $date . ' UTC' ) - INQUIRA_TEST_TZ_OFFSET ); }
function get_date_from_gmt( $date, $format = 'Y-m-d H:i:s' ) { return gmdate( $format, strtotime( $date . ' UTC' ) + INQUIRA_TEST_TZ_OFFSET ); }
function wp_date( $format, $timestamp = null ) { return gmdate( $format, ( null === $timestamp ? time() : $timestamp ) + INQUIRA_TEST_TZ_OFFSET ); }
function get_bloginfo() { return 'Toko &amp; Co'; }
function locate_template() { return ''; }
function admin_url( $path = '' ) { return 'https://shop.test/wp-admin/' . $path; }
function add_query_arg( $args, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args ); }
function get_permalink( $id ) { return 'https://shop.test/?page_id=' . (int) $id; }
function get_post_status( $id ) { return 77 === (int) $id ? 'publish' : false; }
function get_current_user_id() { return $GLOBALS['inquira_test_user_id']; }
function is_user_logged_in() { return $GLOBALS['inquira_test_user_id'] > 0; }
function nocache_headers() {}
function check_ajax_referer() { return $GLOBALS['inquira_test_nonce_ok']; }
function wp_create_nonce() { return 'nonce123'; }
function wp_send_json_success( $data = null ) { throw new Inquira_Test_Response( true, $data, 200 ); }
function wp_send_json_error( $data = null, $status = 200 ) { throw new Inquira_Test_Response( false, $data, $status ); }
function wp_remote_post() { return array( 'body' => json_encode( $GLOBALS['inquira_test_http'] ) ); }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function number_format_i18n( $number, $decimals = 0 ) { return number_format( (float) $number, $decimals, ',', '.' ); }
function taxonomy_exists( $taxonomy ) { return 'pa_color' === $taxonomy; }
function get_term_by( $field, $value ) { return (object) array( 'name' => ucfirst( $value ) ); }
function selected() {}
function wp_script_is() { return false; }
function shortcode_atts( $defaults, $atts ) { return array_merge( $defaults, array_intersect_key( (array) $atts, $defaults ) ); }
function wp_enqueue_style() {}
function wp_enqueue_script() {}

// WooCommerce.
function WC() { return $GLOBALS['inquira_test_wc']; }
function wc_get_product( $id ) { return isset( $GLOBALS['inquira_test_products'][ $id ] ) ? $GLOBALS['inquira_test_products'][ $id ] : false; }
function wc_get_order( $id ) { return isset( WC_Order::$created[ $id ] ) ? WC_Order::$created[ $id ] : false; }
function wc_create_order( $args = array() ) { $order = new WC_Order( $args ); $order->save(); return $order; }
function wc_get_order_statuses() { return apply_filters( 'wc_order_statuses', array( 'wc-pending' => 'Pending payment', 'wc-processing' => 'Processing', 'wc-completed' => 'Completed' ) ); }
function wc_get_price_including_tax( $product, $args = array() ) { return $product->get_price() * ( isset( $args['qty'] ) ? $args['qty'] : 1 ); }
function wc_get_price_decimals() { return 2; }
function wc_format_decimal( $number, $dp = false ) { return false === $dp ? (string) (float) $number : number_format( (float) $number, (int) $dp, '.', '' ); }
function wc_stock_amount( $amount ) { return (int) $amount; }
function wc_attribute_label( $name ) { return ucfirst( str_replace( 'pa_', '', $name ) ); }
function wc_price( $amount, $args = array() ) { return '<span class="amount">' . ( isset( $args['currency'] ) ? $args['currency'] : 'IDR' ) . '&nbsp;' . number_format( (float) $amount, 0, ',', '.' ) . '</span>'; }
function get_woocommerce_currency() { return 'IDR'; }

spl_autoload_register(
	function ( $class_name ) {
		if ( 0 === strpos( $class_name, 'Inquira\\' ) ) {
			$file = INQUIRA_PATH . 'includes/' . str_replace( '\\', '/', substr( $class_name, 7 ) ) . '.php';

			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	}
);

require_once INQUIRA_PATH . 'includes/Helpers.php';

inquira_test_reset();
