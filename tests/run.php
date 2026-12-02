<?php
/**
 * Inquira unit tests.
 */

require __DIR__ . '/bootstrap.php';

use Inquira\Admin\Export;
use Inquira\Admin\Stats;
use Inquira\Channel\WhatsApp;
use Inquira\Submission\Handler;
use Inquira\Submission\RateLimiter;
use Inquira\Submission\Repository;
use Inquira\Submission\Validator;
use Inquira\Woo\CheckoutMode;
use Inquira\Woo\OrderBridge;
use Inquira\Woo\OrderStatus;

$GLOBALS['inquira_results'] = array(
	'pass' => 0,
	'fail' => array(),
);

function test( $name, callable $fn ) {
	inquira_test_reset();

	try {
		$fn();
		++$GLOBALS['inquira_results']['pass'];
		echo "  ok    {$name}\n";
	} catch ( Throwable $e ) {
		$GLOBALS['inquira_results']['fail'][] = $name;
		echo "  FAIL  {$name}\n        " . get_class( $e ) . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ")\n";
	}
}

function same( $expected, $actual, $label = '' ) {
	if ( $expected !== $actual ) {
		throw new Exception( trim( $label . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) ) );
	}
}

function ok( $condition, $label ) {
	if ( ! $condition ) {
		throw new Exception( 'Assertion failed: ' . $label );
	}
}

function contains( $needle, $haystack, $label = '' ) {
	ok( false !== strpos( (string) $haystack, $needle ), trim( $label . ' should contain "' . $needle . '", got: ' . substr( (string) $haystack, 0, 300 ) ) );
}

function option( $key, $value ) {
	$GLOBALS['inquira_test_options'][ 'inquira_' . $key ] = $value;
}

function product( array $props ) {
	$product = new WC_Product( $props );

	$GLOBALS['inquira_test_products'][ $product->get_id() ] = $product;

	return $product;
}

function enable_whatsapp( $numbers = '0811-1111-111' ) {
	option( 'whatsapp_enabled', 'yes' );
	option( 'whatsapp_numbers', $numbers );
}

function submit( array $post ) {
	$_POST = array_merge(
		array(
			'nonce'        => 'nonce123',
			'channel'      => 'whatsapp',
			'inquira_name'  => 'Budi Santoso',
			'inquira_phone' => '0812 3456 7890',
		),
		$post
	);

	try {
		( new Handler() )->handle();
	} catch ( Inquira_Test_Response $response ) {
		return $response;
	}

	throw new Exception( 'Handler returned without sending a response.' );
}

function row_count( $table = 'submissions' ) {
	return (int) $GLOBALS['wpdb']->pdo->query( 'SELECT COUNT(*) FROM wp_inquira_' . $table )->fetchColumn();
}

function sample_data( array $overrides = array() ) {
	return array_merge(
		array(
			'channel'    => 'whatsapp',
			'user_id'    => 0,
			'name'       => 'Budi',
			'phone'      => '6281234567890',
			'email'      => 'budi@example.com',
			'address'    => 'Jl. Mawar 1',
			'note'       => '',
			'items'      => array(
				array(
					'product_id'   => 10,
					'variation_id' => 0,
					'name'         => 'Kopi',
					'sku'          => 'KP-1',
					'qty'          => 2,
					'price'        => 50000.0,
					'subtotal'     => 100000.0,
					'attributes'   => array(),
				),
			),
			'total'      => 100000,
			'currency'   => 'IDR',
			'wa_target'  => '628111111111',
			'source_url' => 'https://shop.test/product/kopi',
			'utm'        => array( 'utm_source' => 'ig' ),
			'ip_address' => '203.0.113.10',
			'user_agent' => 'UnitTest/1.0',
		),
		$overrides
	);
}

function action_names() {
	return array_map(
		function ( $entry ) {
			return $entry[0];
		},
		$GLOBALS['inquira_test_actions']
	);
}

echo "\nHelpers\n";

test(
	'phone numbers are normalized to 62xxx',
	function () {
		same( '6281234567890', inquira_normalize_phone( '0812-3456-7890' ) );
		same( '6281234567890', inquira_normalize_phone( '+62 812 3456 7890' ) );
		same( '6281234567890', inquira_normalize_phone( '6281234567890' ) );
		same( '6281234567890', inquira_normalize_phone( '81234567890' ) );
	}
);

test(
	'implausible phone numbers are rejected',
	function () {
		same( '', inquira_normalize_phone( '' ) );
		same( '', inquira_normalize_phone( 'abc' ) );
		same( '', inquira_normalize_phone( '0812' ) );
		same( '', inquira_normalize_phone( '08123456789012345678' ) );
	}
);

test(
	'country code can be changed with a filter',
	function () {
		add_filter(
			'inquira_phone_country_code',
			function () {
				return '60';
			}
		);
		same( '60123456789', inquira_normalize_phone( '0123456789' ) );
	}
);

test(
	'settings fall back to defaults and empty labels use the default text',
	function () {
		same( 'alternative', inquira_get_setting( 'checkout_mode' ) );
		same( false, inquira_is_enabled( 'whatsapp_enabled' ) );
		option( 'whatsapp_label', '' );
		same( 'Order via WhatsApp', inquira_get_setting( 'whatsapp_label' ) );
		option( 'whatsapp_label', 'Pesan via WA' );
		same( 'Pesan via WA', inquira_get_setting( 'whatsapp_label' ) );
	}
);

test(
	'whatsapp forces name and phone, email channel forces email',
	function () {
		option( 'field_name_enabled', 'no' );
		option( 'field_phone_required', 'no' );
		option( 'field_email_enabled', 'no' );

		$whatsapp = inquira_get_form_fields( 'whatsapp' );
		$email    = inquira_get_form_fields( 'email' );

		same( true, $whatsapp['name']['enabled'] );
		same( true, $whatsapp['name']['required'] );
		same( true, $whatsapp['phone']['required'] );
		same( false, $whatsapp['email']['enabled'] );
		same( true, $email['email']['required'] );
		same( false, $email['name']['enabled'] );
		same( false, $email['name']['required'], 'disabled field is never required' );
	}
);

test(
	'inquira_form_fields filter cannot inject unknown fields',
	function () {
		add_filter(
			'inquira_form_fields',
			function ( $fields ) {
				$fields['evil']          = array( 'enabled' => true );
				$fields['note']['label'] = 'Catatan';
				return $fields;
			}
		);

		$fields = inquira_get_form_fields();

		ok( ! isset( $fields['evil'] ), 'unknown field removed' );
		same( 'Catatan', $fields['note']['label'] );
	}
);

test(
	'placeholders are replaced with submission data',
	function () {
		$repository = new Repository();
		$submission = $repository->get( $repository->insert( sample_data( array( 'note' => '' ) ) ) );
		$text       = inquira_replace_placeholders( '{site_name}|{submission_id}|{order_id}|{name}|{phone}|{note}|{total}|{items}', $submission );

		contains( 'Toko & Co|1|-|Budi|6281234567890|-|', $text );
		contains( 'IDR', $text );
		contains( '- Kopi x 2 =', $text );
	}
);

test(
	'product links and submission link placeholders',
	function () {
		$repository = new Repository();
		$submission = $repository->get( $repository->insert( sample_data() ) );
		$text       = inquira_replace_placeholders( "{product_links}\n{submission_link}", $submission );

		contains( '- Kopi: https://shop.test/?page_id=10', $text );
		contains( 'page=inquira-submissions', $text );
		contains( 'action=view', $text );
		contains( 'id=1', $text );
	}
);

test(
	'client IP ignores forged proxy headers unless a proxy is configured',
	function () {
		$_SERVER['HTTP_X_FORWARDED_FOR']  = '198.51.100.7';
		$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.8';

		same( '203.0.113.10', inquira_get_client_ip(), 'default uses REMOTE_ADDR' );

		option( 'ip_source', 'cloudflare' );
		same( '198.51.100.8', inquira_get_client_ip() );

		option( 'ip_source', 'x_forwarded_for' );
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 198.51.100.9';
		same( '198.51.100.9', inquira_get_client_ip(), 'last entry is the one the proxy added' );

		$_SERVER['HTTP_X_FORWARDED_FOR'] = 'garbage';
		same( '203.0.113.10', inquira_get_client_ip(), 'invalid header falls back to REMOTE_ADDR' );
	}
);

test(
	'long address and note are cut to their maximum length',
	function () {
		$fields = ( new Validator() )->validate_fields(
			array(
				'inquira_name'    => 'Budi',
				'inquira_phone'   => '08123456789',
				'inquira_address' => str_repeat( 'a', 5000 ),
				'inquira_note'    => str_repeat( 'b', 5000 ),
			),
			'whatsapp'
		);

		same( 1000, strlen( $fields['address'] ) );
		same( 2000, strlen( $fields['note'] ) );
		contains( 'maxlength="2000"', inquira_get_template_html( 'form-fields.php', array( 'fields' => \Inquira\Frontend\Modal::get_fields_config(), 'values' => array() ) ) );
	}
);

test(
	'template helper blocks path traversal',
	function () {
		same( '', inquira_locate_template( '../inquira.php' ) );
		ok( '' !== inquira_locate_template( 'button.php' ), 'real template found' );
	}
);

test(
	'quotation placeholders: company, item count, total qty, list without prices',
	function () {
		$repository = new Repository();
		$data       = sample_data( array( 'company' => 'SMA Negeri 1' ) );

		$data['items'][] = array_merge(
			$data['items'][0],
			array(
				'name'       => 'Binder',
				'qty'        => 3,
				'attributes' => array( 'Color' => 'Biru' ),
			)
		);

		$submission = $repository->get( $repository->insert( $data ) );
		$text       = inquira_replace_placeholders( "{company}|{item_count}|{total_qty}\n{items_plain}", $submission );

		same( "SMA Negeri 1|2|5\n- Kopi x 2\n- Binder (Color: Biru) x 3", $text );
		same( '-', inquira_replace_placeholders( '{company}', $repository->get( $repository->insert( sample_data() ) ) ) );
	}
);

test(
	'company field is off by default and configurable',
	function () {
		$fields = inquira_get_form_fields( 'whatsapp' );

		same( array( 'name', 'phone', 'email', 'company', 'address', 'note' ), array_keys( $fields ) );
		same( false, $fields['company']['enabled'] );

		option( 'field_company_enabled', 'yes' );
		option( 'field_company_label', 'Nama Perusahaan / Instansi' );
		option( 'field_company_placeholder', 'Contoh: SMA Negeri 1 Tangerang' );

		$fields = inquira_get_form_fields( 'whatsapp' );

		same( true, $fields['company']['enabled'] );
		same( false, $fields['company']['required'] );
		same( 'Nama Perusahaan / Instansi', $fields['company']['label'] );
		same( 'Contoh: SMA Negeri 1 Tangerang', $fields['company']['placeholder'] );
	}
);

echo "\nValidator\n";

test(
	'required fields are enforced',
	function () {
		$result = ( new Validator() )->validate_fields( array( 'inquira_name' => 'Budi' ), 'whatsapp' );

		ok( is_wp_error( $result ), 'missing phone is an error' );
		same( 'inquira_required', $result->get_error_code() );
		same( array( 'field' => 'phone' ), $result->get_error_data() );
	}
);

test(
	'invalid phone and email are rejected',
	function () {
		$validator = new Validator();
		$phone     = $validator->validate_fields(
			array(
				'inquira_name'  => 'Budi',
				'inquira_phone' => '123',
			),
			'whatsapp'
		);
		$email     = $validator->validate_fields(
			array(
				'inquira_name'  => 'Budi',
				'inquira_phone' => '08123456789',
				'inquira_email' => 'not-an-email',
			),
			'email'
		);

		same( 'inquira_invalid_phone', $phone->get_error_code() );
		same( 'inquira_invalid_email', $email->get_error_code() );
	}
);

test(
	'fields are sanitized and disabled fields are ignored',
	function () {
		option( 'field_note_enabled', 'no' );

		$clean = ( new Validator() )->validate_fields(
			array(
				'inquira_name'    => '<script>alert(1)</script>Budi',
				'inquira_phone'   => '0812 3456 7890',
				'inquira_address' => "Jl. Mawar\n<b>No 1</b>",
				'inquira_note'    => 'should be ignored',
				'inquira_email'   => array( 'not', 'scalar' ),
			),
			'whatsapp'
		);

		same( 'alert(1)Budi', $clean['name'] );
		same( '6281234567890', $clean['phone'] );
		same( "Jl. Mawar\nNo 1", $clean['address'] );
		same( '', $clean['note'] );
		same( '', $clean['email'] );
	}
);

test(
	'single product line is priced on the server',
	function () {
		product(
			array(
				'id'    => 10,
				'name'  => 'Kopi',
				'sku'   => 'KP-1',
				'price' => 150000.0,
			)
		);

		$lines = ( new Validator() )->resolve_lines(
			array(
				'product_id' => '10',
				'quantity'   => '2',
				'price'      => '1',
				'total'      => '1',
			)
		);

		same( 1, count( $lines ) );
		same( 300000.0, $lines[0]['snapshot']['subtotal'] );
		same( 150000.0, $lines[0]['snapshot']['price'] );
		same( 2.0, (float) $lines[0]['snapshot']['qty'] );
		same( 'KP-1', $lines[0]['snapshot']['sku'] );
	}
);

test(
	'invalid quantities fall back to 1 and sold-individually caps at 1',
	function () {
		product( array( 'id' => 10 ) );
		product(
			array(
				'id'           => 11,
				'individually' => true,
			)
		);

		$validator = new Validator();
		$negative  = $validator->resolve_lines(
			array(
				'product_id' => 10,
				'quantity'   => '-5',
			)
		);
		$array     = $validator->resolve_lines(
			array(
				'product_id' => 10,
				'quantity'   => array( 9 ),
			)
		);
		$single    = $validator->resolve_lines(
			array(
				'product_id' => 11,
				'quantity'   => 7,
			)
		);

		same( 1.0, (float) $negative[0]['quantity'] );
		same( 1.0, (float) $array[0]['quantity'] );
		same( 1.0, (float) $single[0]['quantity'] );
	}
);

test(
	'unavailable products are rejected',
	function () {
		product(
			array(
				'id'     => 20,
				'status' => 'draft',
			)
		);
		product(
			array(
				'id'   => 21,
				'type' => 'external',
			)
		);
		product(
			array(
				'id'          => 22,
				'purchasable' => false,
			)
		);
		product(
			array(
				'id'       => 23,
				'in_stock' => false,
			)
		);
		product(
			array(
				'id'    => 24,
				'stock' => 1,
			)
		);

		$validator = new Validator();

		same( 'inquira_invalid_product', $validator->resolve_lines( array( 'product_id' => 999 ) )->get_error_code() );
		same( 'inquira_invalid_product', $validator->resolve_lines( array( 'product_id' => 20 ) )->get_error_code() );
		same( 'inquira_invalid_product', $validator->resolve_lines( array( 'product_id' => 21 ) )->get_error_code() );
		same( 'inquira_not_purchasable', $validator->resolve_lines( array( 'product_id' => 22 ) )->get_error_code() );
		same( 'inquira_out_of_stock', $validator->resolve_lines( array( 'product_id' => 23 ) )->get_error_code() );
		same(
			'inquira_not_enough_stock',
			$validator->resolve_lines(
				array(
					'product_id' => 24,
					'quantity'   => 2,
				)
			)->get_error_code()
		);
	}
);

test(
	'variable products need a variation that belongs to them',
	function () {
		product(
			array(
				'id'   => 30,
				'type' => 'variable',
				'name' => 'Kaos',
			)
		);
		product(
			array(
				'id'         => 31,
				'parent_id'  => 30,
				'type'       => 'variation',
				'price'      => 90000.0,
				'attributes' => array(
					'attribute_pa_color' => 'merah',
					'attribute_size'     => '',
				),
			)
		);
		product(
			array(
				'id'        => 41,
				'parent_id' => 40,
				'type'      => 'variation',
			)
		);

		$validator = new Validator();

		same( 'inquira_missing_variation', $validator->resolve_lines( array( 'product_id' => 30 ) )->get_error_code() );
		same(
			'inquira_missing_variation',
			$validator->resolve_lines(
				array(
					'product_id'   => 30,
					'variation_id' => 41,
				)
			)->get_error_code(),
			'variation of another product'
		);
		same(
			'inquira_missing_variation',
			$validator->resolve_lines(
				array(
					'product_id'   => 30,
					'variation_id' => 31,
				)
			)->get_error_code(),
			'"any" attribute left empty'
		);

		$lines = $validator->resolve_lines(
			array(
				'product_id'   => 30,
				'variation_id' => 31,
				'quantity'     => 3,
				'attributes'   => array(
					'attribute_size'     => 'XL',
					'attribute_pa_color' => 'biru',
				),
			)
		);

		same( 270000.0, $lines[0]['snapshot']['subtotal'] );
		same( 30, $lines[0]['snapshot']['product_id'] );
		same( 31, $lines[0]['snapshot']['variation_id'] );
		same( 'Kaos', $lines[0]['snapshot']['name'] );
		same(
			array(
				'Color' => 'Merah',
				'Size'  => 'XL',
			),
			$lines[0]['snapshot']['attributes'],
			'fixed attribute cannot be overridden by the request'
		);
	}
);

test(
	'cart lines come from the cart, empty cart is an error',
	function () {
		$validator = new Validator();

		same( 'inquira_empty_cart', $validator->resolve_lines( array() )->get_error_code() );

		WC()->cart->items = array(
			array(
				'data'          => product(
					array(
						'id'   => 10,
						'name' => 'Kopi',
					)
				),
				'quantity'      => 2,
				'variation'     => array(),
				'line_subtotal' => 200.0,
				'line_total'    => 180.0,
				'line_tax'      => 18.0,
			),
		);

		$lines = $validator->resolve_lines( array() );

		same( 198.0, $lines[0]['snapshot']['subtotal'] );
		same( 180.0, $lines[0]['line_total'] );
		same( 99.0, $lines[0]['snapshot']['price'] );
	}
);

echo "\nRate limiter\n";

test(
	'rate limiter blocks after the configured number of hits',
	function () {
		option( 'rate_limit_max', 2 );

		$limiter = new RateLimiter();

		same( false, $limiter->is_limited( '1.1.1.1' ) );
		$limiter->hit( '1.1.1.1' );
		same( false, $limiter->is_limited( '1.1.1.1' ) );
		$limiter->hit( '1.1.1.1' );
		same( true, $limiter->is_limited( '1.1.1.1' ) );
		same( false, $limiter->is_limited( '2.2.2.2' ), 'other IP unaffected' );
	}
);

test(
	'rate limiter window expires',
	function () {
		option( 'rate_limit_max', 1 );

		$limiter = new RateLimiter();
		$limiter->hit( '1.1.1.1' );
		same( true, $limiter->is_limited( '1.1.1.1' ) );

		foreach ( $GLOBALS['inquira_test_transients'] as $key => $state ) {
			$GLOBALS['inquira_test_transients'][ $key ]['expires'] = time() - 1;
		}

		same( false, $limiter->is_limited( '1.1.1.1' ) );
		$limiter->hit( '1.1.1.1' );
		same( 1, reset( $GLOBALS['inquira_test_transients'] )['count'], 'counter restarted' );
	}
);

echo "\nWhatsApp channel\n";

test(
	'whatsapp is only enabled with a valid number',
	function () {
		$channel = new WhatsApp();

		option( 'whatsapp_enabled', 'yes' );
		same( false, $channel->is_enabled(), 'no numbers' );
		option( 'whatsapp_numbers', "abc\n12" );
		same( false, $channel->is_enabled(), 'only invalid numbers' );
		option( 'whatsapp_numbers', "0811-1111-111\r\n+62 822 2222 222\n0811-1111-111" );
		same( array( '628111111111', '628222222222' ), $channel->get_numbers() );
		same( true, $channel->is_enabled() );
	}
);

test(
	'number modes: single, rotate, random',
	function () {
		$channel = new WhatsApp();

		option( 'whatsapp_numbers', "08111111111\n08222222222\n08333333333" );

		same( '628111111111', $channel->pick_number() );
		same( '628111111111', $channel->pick_number(), 'single always first' );

		option( 'whatsapp_mode', 'rotate' );
		same(
			array( '628111111111', '628222222222', '628333333333', '628111111111' ),
			array( $channel->pick_number(), $channel->pick_number(), $channel->pick_number(), $channel->pick_number() )
		);

		option( 'whatsapp_mode', 'random' );
		ok( in_array( $channel->pick_number(), $channel->get_numbers(), true ), 'random picks a configured number' );
	}
);

test(
	'rotator survives a shrinking number list',
	function () {
		option( 'whatsapp_mode', 'rotate' );
		option( 'whatsapp_numbers', '08111111111' );
		update_option( 'inquira_whatsapp_rotator_index', 7 );

		same( '628111111111', ( new WhatsApp() )->pick_number() );
	}
);

test(
	'dispatch builds an encoded wa.me URL and honours the filters',
	function () {
		enable_whatsapp();
		option( 'whatsapp_template', "Halo {site_name}\n{name} & co #{submission_id}" );

		$repository = new Repository();
		$submission = $repository->get( $repository->insert( sample_data() ) );
		$response   = ( new WhatsApp() )->dispatch( $submission );

		same( 'https://wa.me/628111111111?text=' . rawurlencode( "Halo Toko & Co\nBudi & co #1" ), $response['redirect'] );

		add_filter(
			'inquira_whatsapp_number',
			function () {
				return '+62 899-0000-000';
			}
		);
		add_filter(
			'inquira_whatsapp_message',
			function ( $message, $sub ) {
				return 'custom ' . $sub->id;
			}
		);

		$response = ( new WhatsApp() )->dispatch( $submission );

		same( 'https://wa.me/628990000000?text=custom%201', $response['redirect'] );
		same( '628990000000', $repository->get( 1 )->wa_target, 'filtered number is stored' );
	}
);

echo "\nRepository\n";

test(
	'insert and get round-trip, JSON columns are decoded',
	function () {
		$repository = new Repository();
		$id         = $repository->insert( sample_data() );
		$row        = $repository->get( $id );

		same( 1, $id );
		same( 'new', $row->status );
		same( 100000.0, $row->total );
		same( 'Kopi', $row->items[0]['name'] );
		same( array( 'utm_source' => 'ig' ), $row->utm );
		same( 0, $row->order_id );
		same( null, $row->note, 'empty text stored as NULL' );
		same( null, $repository->get( 999 ) );
	}
);

test(
	'insert failure returns 0',
	function () {
		$GLOBALS['wpdb']->fail_insert = true;

		same( 0, ( new Repository() )->insert( sample_data() ) );
	}
);

test(
	'update only touches whitelisted columns',
	function () {
		$repository = new Repository();
		$id         = $repository->insert( sample_data() );

		same(
			false,
			$repository->update(
				$id,
				array(
					'name'  => 'Hacked',
					'email' => 'x@x.com',
				)
			)
		);
		$repository->update(
			$id,
			array(
				'order_id' => 55,
				'name'     => 'Hacked',
			)
		);

		$row = $repository->get( $id );

		same( 'Budi', $row->name );
		same( 55, $row->order_id );
	}
);

test(
	'status change is validated, logged and announced',
	function () {
		$repository = new Repository();
		$id         = $repository->insert( sample_data() );

		same( false, $repository->update_status( $id, 'bogus' ), 'unknown status' );
		same( false, $repository->update_status( $id, 'new' ), 'unchanged status' );
		same( false, $repository->update_status( 999, 'contacted' ), 'missing submission' );
		same( true, $repository->update_status( $id, 'contacted', 5 ) );

		$notes = $repository->get_notes( $id );

		same( 'contacted', $repository->get( $id )->status );
		same( 1, count( $notes ) );
		same( 'status_change', $notes[0]->type );
		same( '5', (string) $notes[0]->author_id );
		contains( 'New', $notes[0]->content );
		contains( 'Contacted', $notes[0]->content );
		same( array( 'inquira_submission_status_changed', array( 1, 'new', 'contacted' ) ), end( $GLOBALS['inquira_test_actions'] ) );
	}
);

test(
	'delete removes the submission and its notes',
	function () {
		$repository = new Repository();
		$first      = $repository->insert( sample_data() );
		$second     = $repository->insert( sample_data() );

		$repository->add_note( $first, 'a' );
		$repository->add_note( $second, 'b' );

		same( true, $repository->delete( $first ) );
		same( false, $repository->delete( $first ), 'already gone' );
		same( 1, row_count() );
		same( 1, row_count( 'submission_notes' ) );
	}
);

test(
	'query filters by channel, status, email and ids',
	function () {
		$repository = new Repository();

		$repository->insert( sample_data() );
		$repository->insert(
			sample_data(
				array(
					'channel' => 'email',
					'email'   => 'siti@example.com',
					'name'    => 'Siti',
				)
			)
		);
		$repository->insert( sample_data( array( 'name' => 'Agus' ) ) );
		$repository->update_status( 3, 'converted' );

		same( 3, $repository->query()['total'] );
		same( 1, $repository->query( array( 'channel' => 'email' ) )['total'] );
		same( 1, $repository->query( array( 'status' => 'converted' ) )['total'] );
		same( 1, $repository->query( array( 'email' => 'siti@example.com' ) )['total'] );
		same( 2, $repository->query( array( 'ids' => array( 1, 3, 'x' ) ) )['total'] );
		same(
			1,
			$repository->query(
				array(
					'channel' => 'whatsapp',
					'status'  => 'new',
				)
			)['total']
		);
	}
);

test(
	'search matches name, email, id and local phone format',
	function () {
		$repository = new Repository();

		$repository->insert( sample_data() );
		$repository->insert(
			sample_data(
				array(
					'name'  => 'Siti',
					'phone' => '6285700001111',
					'email' => 'siti@example.com',
				)
			)
		);

		same( 1, $repository->query( array( 'search' => 'sit' ) )['total'] );
		same( 1, $repository->query( array( 'search' => 'budi@example' ) )['total'] );
		same( 2, $repository->query( array( 'search' => 'example.com' ) )['total'] );
		same( 'Siti', $repository->query( array( 'search' => '0857 0000 1111' ) )['items'][0]->name );
		same( 'Siti', $repository->query( array( 'search' => '#2' ) )['items'][0]->name );
		same( 0, $repository->query( array( 'search' => 'nobody' ) )['total'] );
	}
);

test(
	'search and ordering cannot inject SQL',
	function () {
		$repository = new Repository();

		$repository->insert( sample_data() );

		same( 0, $repository->query( array( 'search' => "' OR 1=1 --" ) )['total'] );
		same( 0, $repository->query( array( 'status' => "new' OR '1'='1" ) )['total'] );
		same(
			1,
			$repository->query(
				array(
					'orderby' => 'id; DROP TABLE wp_inquira_submissions',
					'order'   => 'ASC; DELETE FROM wp_inquira_submissions',
				)
			)['total']
		);
		same( 0, $repository->query( array( 'ids' => array( '1 OR 1=1' ) ) )['total'] - 1, 'non-numeric id is cast to int' );
		same( 1, row_count() );
	}
);

test(
	'pagination and ordering',
	function () {
		$repository = new Repository();

		foreach ( array( 300, 100, 200 ) as $total ) {
			$repository->insert( sample_data( array( 'total' => $total ) ) );
		}

		$page_two = $repository->query(
			array(
				'per_page' => 2,
				'page'     => 2,
			)
		);
		$by_total = $repository->query(
			array(
				'orderby' => 'total',
				'order'   => 'asc',
			)
		);

		same( 3, $page_two['total'] );
		same( 1, count( $page_two['items'] ) );
		same( 1, $page_two['items'][0]->id );
		same( array( 100.0, 200.0, 300.0 ), wp_list_pluck( $by_total['items'], 'total' ) );
	}
);

test(
	'date filters use site-timezone days',
	function () {
		$repository = new Repository();
		$pdo        = $GLOBALS['wpdb']->pdo;

		foreach ( array( '2026-03-09 16:59:59', '2026-03-09 17:00:00', '2026-03-10 16:59:59', '2026-03-10 17:00:00' ) as $gmt ) {
			$id = $repository->insert( sample_data() );
			$pdo->exec( "UPDATE wp_inquira_submissions SET created_at = '{$gmt}' WHERE id = {$id}" );
		}

		$day = $repository->query(
			array(
				'date_from' => '2026-03-10',
				'date_to'   => '2026-03-10',
				'order'     => 'ASC',
			)
		);

		same( array( 2, 3 ), wp_list_pluck( $day['items'], 'id' ), 'UTC+7 day is 17:00 to 16:59 GMT' );
		same( 4, $repository->query( array( 'date_from' => 'not-a-date' ) )['total'], 'malformed date ignored' );
	}
);

echo "\nSubmission handler\n";

test(
	'whatsapp submit stores the lead, creates the order, returns wa.me',
	function () {
		enable_whatsapp();
		product(
			array(
				'id'    => 10,
				'name'  => 'Kopi',
				'price' => 150000.0,
			)
		);
		$GLOBALS['inquira_test_user_id'] = 9;

		$response = submit(
			array(
				'product_id' => 10,
				'quantity'   => 2,
				'price'      => 1,
				'total'      => 1,
				'source_url' => 'https://shop.test/product/kopi?utm_source=ig',
				'utm'        => array(
					'utm_source' => 'ig',
					'evil'       => '<script>',
				),
			)
		);

		$row   = ( new Repository() )->get( 1 );
		$order = wc_get_order( $row->order_id );

		same( true, $response->success );
		same( 1, $response->data['submission_id'] );
		contains( 'https://wa.me/628111111111?text=', $response->data['redirect'] );
		same( 'Budi Santoso', $row->name );
		same( '6281234567890', $row->phone );
		same( 300000.0, $row->total, 'client price ignored' );
		same( 9, $row->user_id );
		same( '628111111111', $row->wa_target );
		same( array( 'utm_source' => 'ig' ), $row->utm );
		same( '203.0.113.10', $row->ip_address );
		ok( $order instanceof WC_Order, 'order created' );
		same( 'inquira-pending', $order->status );
		same( 1, $order->meta['_inquira_submission_id'] );
		same( 'whatsapp', $order->meta['_inquira_channel'] );
		same( 'inquira', $order->args['created_via'] );
		same( 9, $order->args['customer_id'] );
		same( 'Budi', $order->props['billing_first_name'] );
		same( 'Santoso', $order->props['billing_last_name'] );
		same( false, WC()->cart->emptied, 'single-product order leaves the cart alone' );
	}
);

test(
	'the submission is saved before the order and the channel run',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );

		submit( array( 'product_id' => 10 ) );

		$names = action_names();

		ok( array_search( 'inquira_before_submission_save', $names, true ) < array_search( 'inquira_submission_created', $names, true ), 'before_save first' );
		ok( array_search( 'inquira_submission_created', $names, true ) < array_search( 'inquira_order_created', $names, true ), 'created before order' );
	}
);

test(
	'when saving fails nothing else happens',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		$GLOBALS['wpdb']->fail_insert = true;

		$response = submit( array( 'product_id' => 10 ) );

		same( false, $response->success );
		same( 500, $response->status );
		ok( ! isset( $response->data['redirect'] ), 'no WhatsApp URL leaked' );
		same( array(), WC_Order::$created, 'no order' );
		ok( ! in_array( 'inquira_submission_created', action_names(), true ), 'no created action' );
		same( array(), $GLOBALS['inquira_test_transients'], 'rate limit not consumed' );
	}
);

test(
	'bad nonce, honeypot and no enabled channel are rejected without saving',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );

		$GLOBALS['inquira_test_nonce_ok'] = false;
		$nonce                           = submit( array( 'product_id' => 10 ) );
		$GLOBALS['inquira_test_nonce_ok'] = true;

		$honeypot = submit(
			array(
				'product_id'     => 10,
				'inquira_website' => 'http://spam',
			)
		);
		option( 'whatsapp_enabled', 'no' );
		$disabled = submit( array( 'product_id' => 10 ) );

		same( array( 403, 'nonce' ), array( $nonce->status, $nonce->data['code'] ) );
		same( 400, $honeypot->status );
		same( 400, $disabled->status );
		same( 0, row_count() );
	}
);

test(
	'one submit goes to WhatsApp and email when both are enabled',
	function () {
		enable_whatsapp();
		option( 'email_enabled', 'yes' );
		option( 'email_recipients', 'sales@shop.test' );
		option( 'thankyou_page_id', 77 );
		product( array( 'id' => 10 ) );

		$response = submit(
			array(
				'product_id' => 10,
				'channel'    => 'email',
			)
		);
		$row      = ( new Repository() )->get( 1 );
		$sent     = WC()->mailer()->sent;
		$order    = wc_get_order( $row->order_id );

		same( true, $response->success, 'email is optional while WhatsApp is enabled' );
		same( 1, row_count(), 'one submission for both channels' );
		same( 'whatsapp,email', $row->channel, 'client channel ignored' );
		same( '628111111111', $row->wa_target );
		same( 1, count( $sent ), 'admin email sent, no customer email without an address' );
		same( 'sales@shop.test', $sent[0]['to'] );
		contains( 'via WhatsApp + Email', $sent[0]['message'] );
		contains( 'https://wa.me/628111111111?text=', $response->data['redirect'], 'WhatsApp redirect wins over the thank-you page' );
		same( 'whatsapp,email', $order->meta['_inquira_channel'] );
	}
);

test(
	'a channel that is not enabled receives nothing',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );

		$whatsapp = submit(
			array(
				'product_id'   => 10,
				'inquira_email' => 'budi@example.com',
			)
		);

		same( 0, count( WC()->mailer()->sent ), 'email disabled: no email' );
		same( 'whatsapp', ( new Repository() )->get( 1 )->channel );
		contains( 'https://wa.me/', $whatsapp->data['redirect'] );

		option( 'whatsapp_enabled', 'no' );
		option( 'email_enabled', 'yes' );

		$email = submit(
			array(
				'product_id'   => 10,
				'inquira_email' => 'budi@example.com',
			)
		);

		same( 'email', ( new Repository() )->get( 2 )->channel );
		same( null, ( new Repository() )->get( 2 )->wa_target, 'WhatsApp disabled: no number picked' );
		ok( ! isset( $email->data['redirect'] ), 'WhatsApp disabled: no wa.me redirect' );
		contains( 'inquira-thanks', $email->data['html'] );
	}
);

test(
	'rate limit blocks the extra submission',
	function () {
		enable_whatsapp();
		option( 'rate_limit_max', 2 );
		product( array( 'id' => 10 ) );

		same( true, submit( array( 'product_id' => 10 ) )->success );
		same( true, submit( array( 'product_id' => 10 ) )->success );

		$blocked = submit( array( 'product_id' => 10 ) );

		same( 429, $blocked->status );
		same( 2, row_count() );
	}
);

test(
	'validation errors report the field and do not save',
	function () {
		enable_whatsapp();
		product(
			array(
				'id'    => 10,
				'stock' => 1,
			)
		);

		$phone = submit(
			array(
				'product_id'   => 10,
				'inquira_phone' => '12',
			)
		);
		$stock = submit(
			array(
				'product_id' => 10,
				'quantity'   => 5,
			)
		);
		$cart  = submit( array() );

		same( array( 422, 'phone' ), array( $phone->status, $phone->data['field'] ) );
		same( array( 422, 'inquira_not_enough_stock' ), array( $stock->status, $stock->data['code'] ) );
		same( array( 422, 'inquira_empty_cart' ), array( $cart->status, $cart->data['code'] ) );
		same( 0, row_count() );
	}
);

test(
	'email channel sends both emails and returns the thank-you markup',
	function () {
		option( 'email_enabled', 'yes' );
		option( 'email_recipients', 'sales@shop.test, bad-address, owner@shop.test' );
		product(
			array(
				'id'   => 10,
				'name' => 'Kopi <b>Susu</b>',
			)
		);

		$missing  = submit(
			array(
				'channel'    => 'email',
				'product_id' => 10,
			)
		);
		$response = submit(
			array(
				'channel'      => 'email',
				'product_id'   => 10,
				'inquira_email' => 'budi@example.com',
			)
		);
		$sent     = WC()->mailer()->sent;

		same( array( 422, 'email' ), array( $missing->status, $missing->data['field'] ) );
		same( true, $response->success );
		same( 2, count( $sent ) );
		same( 'sales@shop.test,owner@shop.test', $sent[0]['to'] );
		contains( 'Reply-To: budi@example.com', $sent[0]['headers'] );
		contains( '[Toko & Co] New order request #1 from Budi Santoso', $sent[0]['subject'] );
		contains( 'Kopi &lt;b&gt;Susu&lt;/b&gt;', $sent[0]['message'], 'product name escaped in email' );
		same( 'budi@example.com', $sent[1]['to'] );
		contains( 'inquira-thanks', $response->data['html'] );
		contains( '#1', $response->data['html'] );
		ok( ! isset( $response->data['redirect'] ), 'no redirect without a thank-you page' );
		same( null, ( new Repository() )->get( 1 )->wa_target );
	}
);

test(
	'email channel redirects to the thank-you page with a valid key',
	function () {
		option( 'email_enabled', 'yes' );
		option( 'thankyou_page_id', 77 );
		option( 'email_customer_confirmation', 'no' );
		product( array( 'id' => 10 ) );

		$response = submit(
			array(
				'channel'      => 'email',
				'product_id'   => 10,
				'inquira_email' => 'budi@example.com',
			)
		);

		contains( 'inquira_thanks=1', $response->data['redirect'] );
		contains( 'key=' . inquira_get_submission_key( 1 ), $response->data['redirect'] );
		same( 1, count( WC()->mailer()->sent ), 'customer confirmation switched off' );
		ok( inquira_get_submission_key( 1 ) !== inquira_get_submission_key( 2 ), 'key differs per submission' );
	}
);

test(
	'admin email links each product',
	function () {
		option( 'email_enabled', 'yes' );
		product( array( 'id' => 10 ) );

		submit( array( 'product_id' => 10, 'inquira_email' => 'budi@example.com' ) );

		contains( '<a href="https://shop.test/?page_id=10">', WC()->mailer()->sent[0]['message'] );
	}
);

test(
	'test email reports success and the mail error',
	function () {
		option( 'email_recipients', 'sales@shop.test' );

		$ok = ( new \Inquira\Channel\Email() )->send_test();

		same( true, $ok['sent'] );
		same( 'sales@shop.test', $ok['to'] );
		contains( 'Inquira test email', WC()->mailer()->sent[0]['subject'] );
		ok( false === strpos( WC()->mailer()->sent[0]['message'], 'View submission' ), 'no submission link in the test email' );

		WC()->mailer()->fail = true;
		$failed = ( new \Inquira\Channel\Email() )->send_test();

		same( false, $failed['sent'] );
		same( 'SMTP Error: Could not authenticate.', $failed['error'] );

		option( 'email_recipients', 'not-an-email' );
		same( 'No valid admin recipient.', ( new \Inquira\Channel\Email() )->send_test()['error'] );
	}
);

test(
	'mail failure still records the lead and adds a system note',
	function () {
		option( 'email_enabled', 'yes' );
		product( array( 'id' => 10 ) );
		WC()->mailer()->fail = true;

		$response = submit(
			array(
				'channel'      => 'email',
				'product_id'   => 10,
				'inquira_email' => 'budi@example.com',
			)
		);
		$notes    = ( new Repository() )->get_notes( 1 );

		same( true, $response->success );
		same( 1, row_count() );
		same( 2, count( $notes ) );
		same( 'system', $notes[0]->type );
		contains( 'Error: SMTP Error: Could not authenticate.', $notes[0]->content, 'mail error is recorded' );
		same( array(), array_values( $GLOBALS['inquira_test_hooks']['wp_mail_failed'] ), 'error listener removed' );
	}
);

test(
	'order failure still records the lead and adds a system note',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		WC_Order::$throw = true;

		$response = submit( array( 'product_id' => 10 ) );
		$row      = ( new Repository() )->get( 1 );
		$notes    = ( new Repository() )->get_notes( 1 );

		same( true, $response->success );
		same( 0, $row->order_id );
		contains( 'Simulated order failure', $notes[0]->content );
	}
);

test(
	'order creation can be switched off by setting or filter',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		option( 'create_order', 'no' );

		submit( array( 'product_id' => 10 ) );
		same( array(), WC_Order::$created );

		option( 'create_order', 'yes' );
		add_filter( 'inquira_should_create_order', '__return_false_test' );

		submit( array( 'product_id' => 10 ) );
		same( array(), WC_Order::$created );
		same( 2, row_count(), 'leads are still stored' );
	}
);

function __return_false_test() {
	return false;
}

test(
	'cart submit uses cart totals and empties the cart only when enabled',
	function () {
		enable_whatsapp();

		$item = array(
			'data'          => product(
				array(
					'id'   => 10,
					'name' => 'Kopi',
				)
			),
			'quantity'      => 2,
			'variation'     => array(),
			'line_subtotal' => 200.0,
			'line_total'    => 180.0,
			'line_tax'      => 0.0,
		);

		option( 'clear_cart', 'no' );
		WC()->cart->items = array( $item );
		submit( array() );
		same( false, WC()->cart->emptied );

		option( 'clear_cart', 'yes' );
		submit( array() );

		$order = wc_get_order( ( new Repository() )->get( 2 )->order_id );

		same( true, WC()->cart->emptied );
		same( 180.0, $order->lines[0]['args']['total'], 'discounted cart line total is kept' );
		same( 180.0, ( new Repository() )->get( 2 )->total );
	}
);

test(
	'turnstile is enforced when enabled',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		option( 'turnstile_enabled', 'yes' );
		option( 'turnstile_site_key', 'site' );
		option( 'turnstile_secret_key', 'secret' );

		$missing = submit( array( 'product_id' => 10 ) );

		$GLOBALS['inquira_test_http'] = array( 'success' => false );
		$rejected                    = submit(
			array(
				'product_id'            => 10,
				'cf-turnstile-response' => 'token',
			)
		);

		$GLOBALS['inquira_test_http'] = array( 'success' => true );
		$accepted                    = submit(
			array(
				'product_id'            => 10,
				'cf-turnstile-response' => 'token',
			)
		);

		same( array( 400, 'turnstile' ), array( $missing->status, $missing->data['code'] ) );
		same( 400, $rejected->status );
		same( true, $accepted->success );
		same( 1, row_count() );
	}
);

test(
	'company is stored, searchable and copied to the order',
	function () {
		enable_whatsapp();
		option( 'field_company_enabled', 'yes' );
		product( array( 'id' => 10 ) );

		submit(
			array(
				'product_id'     => 10,
				'inquira_company' => '<b>SMA Negeri 1</b> Tangerang',
			)
		);

		$repository = new Repository();
		$row        = $repository->get( 1 );

		same( 'SMA Negeri 1 Tangerang', $row->company );
		same( 'SMA Negeri 1 Tangerang', wc_get_order( $row->order_id )->props['billing_company'] );
		same( 1, $repository->query( array( 'search' => 'negeri' ) )['total'] );

		option( 'field_company_enabled', 'no' );
		submit(
			array(
				'product_id'     => 10,
				'inquira_company' => 'Ignored Corp',
			)
		);
		same( null, $repository->get( 2 )->company, 'disabled field is not stored' );
	}
);

echo "\nWooCommerce integration\n";

test(
	'converted submissions move the order to processing only when the setting is on',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		( new OrderBridge() )->register();

		submit( array( 'product_id' => 10 ) );

		$repository = new Repository();
		$order      = wc_get_order( $repository->get( 1 )->order_id );

		$repository->update_status( 1, 'converted' );
		same( 'inquira-pending', $order->status, 'sync off by default' );

		option( 'sync_converted', 'yes' );
		$repository->update_status( 1, 'contacted' );
		same( 'inquira-pending', $order->status, 'only converted triggers the sync' );
		$repository->update_status( 1, 'converted' );
		same( 'processing', $order->status );
	}
);

test(
	'an unknown initial order status falls back to inquira-pending',
	function () {
		enable_whatsapp();
		product( array( 'id' => 10 ) );
		( new OrderStatus() )->register();

		option( 'order_status', 'wc-does-not-exist' );
		submit( array( 'product_id' => 10 ) );
		same( 'inquira-pending', wc_get_order( ( new Repository() )->get( 1 )->order_id )->status );

		option( 'order_status', 'wc-processing' );
		submit( array( 'product_id' => 10 ) );
		same( 'processing', wc_get_order( ( new Repository() )->get( 2 )->order_id )->status );
	}
);

test(
	'custom status is listed right after pending',
	function () {
		$statuses = ( new OrderStatus() )->add_order_status(
			array(
				'wc-pending'    => 'Pending payment',
				'wc-processing' => 'Processing',
			)
		);

		same( array( 'wc-pending', 'wc-inquira-pending', 'wc-processing' ), array_keys( $statuses ) );
		same( array( 'wc-inquira-pending' ), array_keys( ( new OrderStatus() )->add_order_status( array() ) ), 'appended when pending is missing' );
	}
);

test(
	'replace mode never activates without an enabled channel',
	function () {
		option( 'checkout_mode', 'replace' );
		same( false, CheckoutMode::is_replace() );

		enable_whatsapp();
		same( true, CheckoutMode::is_replace() );

		option( 'checkout_mode', 'alternative' );
		same( false, CheckoutMode::is_replace() );
	}
);

echo "\nAdmin\n";

test(
	'stats count today, 7 days, 30 days, channels and conversion',
	function () {
		$repository = new Repository();
		$pdo        = $GLOBALS['wpdb']->pdo;
		$today      = strtotime( get_gmt_from_date( wp_date( 'Y-m-d' ) . ' 00:00:00' ) . ' UTC' );
		$times      = array(
			gmdate( 'Y-m-d H:i:s', min( time(), $today + 1 ) ),
			gmdate( 'Y-m-d H:i:s', $today - 60 ),
			gmdate( 'Y-m-d H:i:s', time() - 10 * DAY_IN_SECONDS ),
			gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ),
		);

		foreach ( $times as $index => $gmt ) {
			$id = $repository->insert( sample_data( array( 'channel' => $index < 3 ? 'whatsapp' : 'email' ) ) );
			$pdo->exec( "UPDATE wp_inquira_submissions SET created_at = '{$gmt}' WHERE id = {$id}" );
		}

		$repository->update_status( 1, 'converted' );

		$summary = ( new Stats() )->get_summary();

		same( 1, $summary['today'] );
		same( 2, $summary['week'] );
		same( 3, $summary['month'] );
		same( 4, $summary['total'] );
		same(
			array(
				'whatsapp' => 3,
				'email'    => 1,
			),
			$summary['channels']
		);
		same( 25.0, $summary['conversion'] );
	}
);

test(
	'combined submissions count for each channel in filters and stats',
	function () {
		$repository = new Repository();

		$repository->insert( sample_data( array( 'channel' => 'whatsapp,email' ) ) );
		$repository->insert( sample_data( array( 'channel' => 'email' ) ) );
		$repository->insert( sample_data( array( 'channel' => 'whatsapp' ) ) );

		same( 2, $repository->query( array( 'channel' => 'email' ) )['total'] );
		same( 2, $repository->query( array( 'channel' => 'whatsapp' ) )['total'] );
		same(
			array(
				'whatsapp' => 2,
				'email'    => 2,
			),
			( new Stats() )->get_summary()['channels']
		);
		same( 'WhatsApp + Email', inquira_get_channel_label( 'whatsapp,email' ) );
	}
);

test(
	'stats on an empty table do not divide by zero',
	function () {
		$summary = ( new Stats() )->get_summary();

		same( 0, $summary['total'] );
		same( 0, $summary['conversion'] );
	}
);

test(
	'CSV rows neutralize formulas and keep phone numbers as text',
	function () {
		$repository = new Repository();
		$item       = $repository->get(
			$repository->insert(
				sample_data(
					array(
						'name'    => '=HYPERLINK("http://evil")',
						'address' => '+62 formula',
						'company' => '-PT Evil',
						'note'    => '@cmd',
					)
				)
			)
		);

		$export = new Export();
		$build  = new ReflectionMethod( $export, 'build_row' );
		$build->setAccessible( true );

		$row = $build->invoke( $export, $item );

		same( "'=HYPERLINK(\"http://evil\")", $row[4] );
		same( "\t6281234567890", $row[5] );
		same( "'-PT Evil", $row[7] );
		same( "'+62 formula", $row[8] );
		same( "'@cmd", $row[9] );
		same( 'Kopi x 2', $row[10] );
		same( '100000.00', $row[11] );
		same( 20, count( $row ), 'matches the 20 header columns' );
	}
);

echo "\nTemplates\n";

test(
	'button template escapes its data',
	function () {
		$html = inquira_get_template_html(
			'button.php',
			array(
				'channel'    => 'whatsapp',
				'label'      => '<img src=x onerror=alert(1)>',
				'context'    => 'cart"><script>',
				'product_id' => 12,
			)
		);

		contains( 'data-inquira-open="whatsapp"', $html );
		contains( 'data-inquira-product="12"', $html );
		contains( '&lt;img src=x onerror=alert(1)&gt;', $html );
		ok( false === strpos( $html, '<script>' ), 'context attribute escaped' );
		ok( false !== strpos( $html, 'type="button"' ), 'never submits the add-to-cart form' );
	}
);

test(
	'modal template renders combined fields, one submit and a honeypot',
	function () {
		option( 'whatsapp_enabled', 'yes' );
		option( 'whatsapp_numbers', '08111111111' );
		option( 'email_enabled', 'yes' );
		option( 'field_name_placeholder', 'Masukkan "nama" lengkap' );

		$html = inquira_get_template_html(
			'modal-form.php',
			array(
				'channel'   => inquira_get_primary_channel(),
				'fields'    => \Inquira\Frontend\Modal::get_fields_config(),
				'values'    => array( 'name' => '"><script>x</script>' ),
				'turnstile' => true,
			)
		);

		contains( 'role="dialog"', $html );
		contains( 'aria-modal="true"', $html );
		contains( 'data-inquira-root="modal"', $html );
		contains( 'name="inquira_website"', $html );
		contains( 'class="inquira-turnstile"', $html );
		contains( 'name="inquira_email"', $html );
		contains( 'placeholder="Masukkan &quot;nama&quot; lengkap"', $html );
		ok( 1 === preg_match( '/id="inquira-modal-field-phone"[^>]*required aria-required="true"/', $html ), 'phone required while WhatsApp is enabled' );
		ok( 0 === preg_match( '/id="inquira-modal-field-email"[^>]*required/', $html ), 'email optional while WhatsApp is enabled' );
		same( 1, substr_count( $html, 'type="submit"' ), 'one submit button' );
		contains( 'inquira-button-whatsapp inquira-submit', $html );
		contains( 'Continue to WhatsApp', $html );
		ok( false === strpos( $html, 'name="inquira_company"' ), 'company hidden while disabled' );
		ok( false === strpos( $html, '<script>x</script>' ), 'prefilled value escaped' );
		ok( 0 === preg_match( '/class="[^"]*(--|__|[A-Z])[^"]*"/', $html ), 'class names are kebab-case' );
	}
);

test(
	'inline form shortcode renders one submit button for the cart or a product',
	function () {
		$shortcode = new \Inquira\Frontend\Shortcode();

		enable_whatsapp();
		option( 'email_enabled', 'yes' );
		option( 'field_company_enabled', 'yes' );
		option( 'button_label', 'Kirim Pesanan' );

		contains( 'Your cart is empty.', $shortcode->render_form( array() ), 'empty cart shows a notice' );

		WC()->cart->items = array( array( 'data' => product( array( 'id' => 10 ) ) ) );

		$html = $shortcode->render_form(
			array(
				'title'       => 'Informasi <b>Pelanggan</b>',
				'description' => 'Data ini dilampirkan pada pesan WhatsApp.',
			)
		);

		contains( 'data-inquira-root="inline"', $html );
		contains( 'Informasi Pelanggan', $html );
		contains( 'name="inquira_company"', $html );
		contains( 'Kirim Pesanan', $html, 'both channels use the general label' );
		same( 1, substr_count( $html, 'type="submit"' ), 'one submit button' );
		ok( false === strpos( $html, 'data-inquira-product' ), 'cart form has no product' );
		ok( false === strpos( $html, 'inquira-inline-field-name' ) || false === strpos( $html, 'id="inquira-modal-field-name"' ), 'inline IDs do not clash with the modal' );
		ok( 0 === preg_match( '/class="[^"]*(--|__|[A-Z])[^"]*"/', $html ), 'class names are kebab-case' );

		same( 0, substr_count( $shortcode->render_form( array( 'buttons' => 'no' ) ), 'type="submit"' ), 'buttons can be hidden' );

		WC()->cart->items = array();
		product( array( 'id' => 20 ) );

		$product = $shortcode->render_form( array( 'product_id' => 20 ) );

		contains( 'data-inquira-product="20"', $product, 'product form works with an empty cart' );
		same( '', $shortcode->render_form( array( 'product_id' => 999 ) ), 'unknown product renders nothing' );

		option( 'email_enabled', 'no' );
		option( 'whatsapp_label', 'Pesan via WhatsApp' );
		contains( 'Pesan via WhatsApp', $shortcode->render_form( array( 'product_id' => 20 ) ), 'one channel uses its own label' );

		option( 'whatsapp_enabled', 'no' );
		same( '', $shortcode->render_form( array( 'product_id' => 20 ) ), 'no channel renders nothing' );
	}
);

test(
	'order button renders once for all enabled channels',
	function () {
		enable_whatsapp();
		option( 'email_enabled', 'yes' );

		$html = \Inquira\Frontend\Buttons::render( 'cart' );

		same( 1, substr_count( $html, '<button' ), 'single button' );
		contains( 'data-inquira-open="whatsapp"', $html );
		contains( 'Send Order', $html );

		option( 'whatsapp_enabled', 'no' );
		contains( 'inquira-button-email', \Inquira\Frontend\Buttons::render( 'cart' ) );
	}
);

test(
	'order form setting hides the inline form',
	function () {
		$shortcode = new \Inquira\Frontend\Shortcode();

		enable_whatsapp();
		product( array( 'id' => 20 ) );

		contains( 'data-inquira-root="inline"', $shortcode->render_form( array( 'product_id' => 20 ) ) );

		option( 'inline_form_enabled', 'no' );
		same( '', $shortcode->render_form( array( 'product_id' => 20 ) ) );
	}
);

test(
	'emails show a bordered product table with a unit price column',
	function () {
		option( 'email_enabled', 'yes' );
		product( array( 'id' => 10 ) );

		submit(
			array(
				'product_id'    => 10,
				'quantity'      => 3,
				'inquira_email' => 'budi@example.com',
			)
		);

		foreach ( WC()->mailer()->sent as $mail ) {
			$message = $mail['message'];

			contains( 'border-collapse:collapse', $message );
			contains( 'border:1px solid #e5e5e5', $message );
			ok( strpos( $message, '>Price<' ) < strpos( $message, '>Quantity<' ), 'Price comes before Quantity' );
			contains( 'colspan="3"', $message, 'total spans the new column' );
		}

		same( 2, count( WC()->mailer()->sent ) );
		same( 50000.0, inquira_get_item_unit_price( array( 'qty' => 2, 'subtotal' => 100000 ) ), 'unit price fallback' );
	}
);

test(
	'shortcode reference lists the form and button shortcodes',
	function () {
		ob_start();
		\Inquira\Admin\Menu::render_shortcode_reference();
		$html = ob_get_clean();

		contains( '<code class="inquira-shortcode-code">[inquira_form]</code>', $html );
		contains( '[inquira_form product_id=&quot;123&quot;]', $html );
		contains( '<code class="inquira-shortcode-code">[inquira_button]</code>', $html );
	}
);

test(
	'every class name in templates, CSS and JS is kebab-case',
	function () {
		$bad = array();

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( INQUIRA_PATH, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$extension = strtolower( $file->getExtension() );
			$content   = file_get_contents( $file->getPathname() );
			$classes   = array();

			if ( 'css' === $extension ) {
				preg_match_all( '/\.(inquira[\w-]*)/', preg_replace( '#/\*.*?\*/#s', '', $content ), $matches );
				$classes = $matches[1];
			} elseif ( in_array( $extension, array( 'php', 'js' ), true ) ) {
				preg_match_all( '/inquira-[A-Za-z0-9_-]*/', $content, $matches );
				$classes = $matches[0];
			}

			foreach ( $classes as $class ) {
				if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*-?$/', $class ) ) {
					$bad[] = basename( $file->getPathname() ) . ': ' . $class;
				}
			}
		}

		same( array(), array_values( array_unique( $bad ) ) );
	}
);

$results = $GLOBALS['inquira_results'];

echo "\n" . $results['pass'] . ' passed, ' . count( $results['fail'] ) . " failed\n";

if ( $results['fail'] ) {
	echo "Failed:\n  - " . implode( "\n  - ", $results['fail'] ) . "\n";
	exit( 1 );
}
