<?php
/**
 * Helper functions.
 *
 * @package Inquira
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings.
 *
 * @return array
 */
function inquira_default_settings() {
	return array(
		'checkout_mode'               => 'alternative',
		'inline_form_enabled'         => 'yes',
		'button_placements'           => array( 'single_product', 'cart' ),
		'create_order'                => 'yes',
		'order_status'                => 'wc-inquira-pending',
		'clear_cart'                  => 'yes',
		'thankyou_page_id'            => '',
		'button_label'                => __( 'Send Order', 'inquira' ),
		'sync_converted'              => 'no',
		'delete_data_on_uninstall'    => 'no',
		'whatsapp_enabled'            => 'no',
		'whatsapp_label'              => __( 'Order via WhatsApp', 'inquira' ),
		'whatsapp_numbers'            => '',
		'whatsapp_mode'               => 'single',
		'whatsapp_template'           => __( "Hello {site_name}, I would like to order:\n\n{items}\n\nTotal: {total}\n\nName: {name}\nPhone: {phone}\nAddress: {address}\nNote: {note}\n\nRef: #{submission_id}", 'inquira' ),
		'email_enabled'               => 'no',
		'email_label'                 => __( 'Order via Email', 'inquira' ),
		'email_recipients'            => get_option( 'admin_email' ),
		'email_subject_admin'         => __( '[{site_name}] New order request #{submission_id} from {name}', 'inquira' ),
		'email_subject_customer'      => __( '[{site_name}] We received your order request #{submission_id}', 'inquira' ),
		'email_customer_confirmation' => 'yes',
		'field_name_enabled'          => 'yes',
		'field_name_required'         => 'yes',
		'field_name_label'            => __( 'Full name', 'inquira' ),
		'field_phone_enabled'         => 'yes',
		'field_phone_required'        => 'yes',
		'field_phone_label'           => __( 'WhatsApp number', 'inquira' ),
		'field_email_enabled'         => 'yes',
		'field_email_required'        => 'no',
		'field_email_label'           => __( 'Email', 'inquira' ),
		'field_company_enabled'       => 'no',
		'field_company_required'      => 'no',
		'field_company_label'         => __( 'Company', 'inquira' ),
		'field_address_enabled'       => 'yes',
		'field_address_required'      => 'no',
		'field_address_label'         => __( 'Address', 'inquira' ),
		'field_note_enabled'          => 'yes',
		'field_note_required'         => 'no',
		'field_note_label'            => __( 'Note', 'inquira' ),
		'rate_limit_max'              => 5,
		'rate_limit_window'           => 10,
		'ip_source'                   => 'remote_addr',
		'turnstile_enabled'           => 'no',
		'turnstile_site_key'          => '',
		'turnstile_secret_key'        => '',
	);
}

/**
 * Get setting.
 *
 * @param string $key Key.
 * @return mixed
 */
function inquira_get_setting( $key ) {
	$defaults = inquira_default_settings();
	$fallback = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	$value    = get_option( 'inquira_' . $key, $fallback );

	if ( is_string( $fallback ) && '' !== $fallback && '' === $value && 'thankyou_page_id' !== $key ) {
		$text_keys = array( 'button_label', 'whatsapp_label', 'email_label', 'whatsapp_template', 'email_subject_admin', 'email_subject_customer' );

		if ( in_array( $key, $text_keys, true ) || 0 === strpos( $key, 'field_' ) ) {
			$value = $fallback;
		}
	}

	return $value;
}

/**
 * Is enabled.
 *
 * @param string $key Key.
 * @return bool
 */
function inquira_is_enabled( $key ) {
	return 'yes' === inquira_get_setting( $key );
}

/**
 * Get table name.
 *
 * @param string $name Name.
 * @return string
 */
function inquira_table( $name ) {
	global $wpdb;

	return $wpdb->prefix . 'inquira_' . $name;
}

/**
 * Get channels.
 *
 * @return \Inquira\Channel\ChannelInterface[]
 */
function inquira_get_channels() {
	static $channels = null;

	if ( null === $channels ) {
		$channels = array(
			'whatsapp' => new \Inquira\Channel\WhatsApp(),
			'email'    => new \Inquira\Channel\Email(),
		);
	}

	return $channels;
}

/**
 * Get enabled channels.
 *
 * @return \Inquira\Channel\ChannelInterface[]
 */
function inquira_get_enabled_channels() {
	$enabled = array();

	foreach ( inquira_get_channels() as $id => $channel ) {
		if ( $channel->is_enabled() ) {
			$enabled[ $id ] = $channel;
		}
	}

	return $enabled;
}

/**
 * Get the channel used for the button style and icon.
 *
 * WhatsApp wins when enabled because the customer ends up there.
 *
 * @return string
 */
function inquira_get_primary_channel() {
	$channels = inquira_get_enabled_channels();

	return empty( $channels ) ? '' : (string) key( $channels );
}

/**
 * Get the label of the single order button.
 *
 * One enabled channel uses its own label, both channels share the general label.
 *
 * @return string
 */
function inquira_get_button_label() {
	$channels = inquira_get_enabled_channels();

	if ( 1 === count( $channels ) ) {
		return reset( $channels )->get_label();
	}

	return (string) inquira_get_setting( 'button_label' );
}

/**
 * Get statuses.
 *
 * @return array
 */
function inquira_get_statuses() {
	return array(
		'new'       => __( 'New', 'inquira' ),
		'contacted' => __( 'Contacted', 'inquira' ),
		'converted' => __( 'Converted', 'inquira' ),
		'cancelled' => __( 'Cancelled', 'inquira' ),
	);
}

/**
 * Get status label.
 *
 * @param string $status Status.
 * @return string
 */
function inquira_get_status_label( $status ) {
	$statuses = inquira_get_statuses();

	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

/**
 * Get channel label.
 *
 * @param string $channel Channel ID, or a comma separated list of IDs.
 * @return string
 */
function inquira_get_channel_label( $channel ) {
	$labels = array(
		'whatsapp' => __( 'WhatsApp', 'inquira' ),
		'email'    => __( 'Email', 'inquira' ),
	);
	$names  = array();

	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $channel ) ) ) as $id ) {
		$names[] = isset( $labels[ $id ] ) ? $labels[ $id ] : $id;
	}

	return implode( ' + ', $names );
}

/**
 * Get form fields.
 *
 * Name and phone are forced for WhatsApp. Email is forced only when the
 * email channel is the sole channel, because it is then the only contact.
 *
 * @param string|string[] $channels Channel ID or list of channel IDs.
 * @return array
 */
function inquira_get_form_fields( $channels = array() ) {
	$types = array(
		'name'    => array( 'text', 'name' ),
		'phone'   => array( 'tel', 'tel' ),
		'email'   => array( 'email', 'email' ),
		'company' => array( 'text', 'organization' ),
		'address' => array( 'textarea', 'street-address' ),
		'note'    => array( 'textarea', 'off' ),
	);

	$fields = array();

	foreach ( $types as $key => $type ) {
		$fields[ $key ] = array(
			'label'        => (string) inquira_get_setting( 'field_' . $key . '_label' ),
			'type'         => $type[0],
			'autocomplete' => $type[1],
			'placeholder'  => (string) get_option( 'inquira_field_' . $key . '_placeholder', '' ),
			'enabled'      => inquira_is_enabled( 'field_' . $key . '_enabled' ),
			'required'     => inquira_is_enabled( 'field_' . $key . '_required' ),
		);
	}

	/**
	 * Form fields filter.
	 *
	 * @param array $fields Fields.
	 */
	$fields = (array) apply_filters( 'inquira_form_fields', $fields );
	$fields = array_intersect_key( $fields, $types );

	$channels = array_values( array_filter( (array) $channels, 'is_string' ) );
	$forced   = array();

	if ( in_array( 'whatsapp', $channels, true ) ) {
		$forced = array( 'name', 'phone' );
	} elseif ( in_array( 'email', $channels, true ) ) {
		$forced = array( 'email' );
	}

	foreach ( $forced as $key ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ]['enabled']  = true;
			$fields[ $key ]['required'] = true;
		}
	}

	foreach ( $fields as $key => $field ) {
		if ( empty( $field['enabled'] ) ) {
			$fields[ $key ]['required'] = false;
		}
	}

	return $fields;
}

/**
 * Get the maximum length of a form field.
 *
 * @param string $key Field key.
 * @return int
 */
function inquira_get_field_max_length( $key ) {
	$lengths = array(
		'name'    => 190,
		'phone'   => 30,
		'email'   => 190,
		'company' => 190,
		'address' => 1000,
		'note'    => 2000,
	);

	return isset( $lengths[ $key ] ) ? $lengths[ $key ] : 190;
}

/**
 * Normalize phone.
 *
 * @param string $phone Phone.
 * @return string
 */
function inquira_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );

	/**
	 * Phone country filter.
	 *
	 * @param string $code Code.
	 */
	$code = preg_replace( '/\D+/', '', (string) apply_filters( 'inquira_phone_country_code', '62' ) );

	if ( '' === $digits ) {
		return '';
	}

	if ( 0 === strpos( $digits, '0' ) ) {
		$digits = $code . ltrim( $digits, '0' );
	} elseif ( '62' === $code && 0 === strpos( $digits, '8' ) ) {
		$digits = $code . $digits;
	}

	$length = strlen( $digits );

	if ( $length < 9 || $length > 15 ) {
		return '';
	}

	return $digits;
}

/**
 * Get client IP.
 *
 * @return string
 */
function inquira_get_client_ip() {
	$headers = array(
		'cloudflare'      => 'HTTP_CF_CONNECTING_IP',
		'x_real_ip'       => 'HTTP_X_REAL_IP',
		'x_forwarded_for' => 'HTTP_X_FORWARDED_FOR',
	);
	$source  = (string) inquira_get_setting( 'ip_source' );
	$ip      = '';

	// Proxy headers can be forged by the client, so they are only read when the admin says a proxy sets them.
	if ( isset( $headers[ $source ], $_SERVER[ $headers[ $source ] ] ) ) {
		$parts = array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $headers[ $source ] ] ) ) ) );
		$ip    = (string) end( $parts );
	}

	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) && isset( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	/**
	 * Client IP filter.
	 *
	 * @param string $ip IP.
	 */
	$ip = (string) apply_filters( 'inquira_client_ip', $ip );

	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Locate template.
 *
 * @param string $name Name.
 * @return string
 */
function inquira_locate_template( $name ) {
	$name = ltrim( str_replace( '..', '', $name ), '/' );
	$path = locate_template( array( 'inquira/' . $name ) );

	if ( ! $path ) {
		$path = INQUIRA_PATH . 'templates/' . $name;
	}

	/**
	 * Locate template filter.
	 *
	 * @param string $path Path.
	 * @param string $name Name.
	 */
	$path = (string) apply_filters( 'inquira_locate_template', $path, $name );

	return is_readable( $path ) ? $path : '';
}

/**
 * Get template.
 *
 * @param string $name Name.
 * @param array  $args Args.
 * @return void
 */
function inquira_get_template( $name, $args = array() ) {
	$path = inquira_locate_template( $name );

	if ( '' === $path ) {
		return;
	}

	include $path;
}

/**
 * Get template HTML.
 *
 * @param string $name Name.
 * @param array  $args Args.
 * @return string
 */
function inquira_get_template_html( $name, $args = array() ) {
	ob_start();
	inquira_get_template( $name, $args );

	return (string) ob_get_clean();
}

/**
 * Format price text.
 *
 * @param float  $amount   Amount.
 * @param string $currency Currency.
 * @return string
 */
function inquira_format_price_text( $amount, $currency = '' ) {
	$args = $currency ? array( 'currency' => $currency ) : array();

	return trim( html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, $args ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Format items text.
 *
 * @param array  $items       Items.
 * @param string $currency    Currency.
 * @param bool   $with_prices With prices.
 * @return string
 */
function inquira_format_items_text( $items, $currency = '', $with_prices = true ) {
	$lines = array();

	foreach ( (array) $items as $item ) {
		$name = isset( $item['name'] ) ? $item['name'] : '';

		if ( ! empty( $item['attributes'] ) && is_array( $item['attributes'] ) ) {
			$parts = array();

			foreach ( $item['attributes'] as $label => $value ) {
				$parts[] = $label . ': ' . $value;
			}

			$name .= ' (' . implode( ', ', $parts ) . ')';
		}

		$line = sprintf( '- %1$s x %2$s', $name, isset( $item['qty'] ) ? $item['qty'] + 0 : 1 );

		if ( $with_prices ) {
			$line .= ' = ' . inquira_format_price_text( isset( $item['subtotal'] ) ? $item['subtotal'] : 0, $currency );
		}

		$lines[] = $line;
	}

	return implode( "\n", $lines );
}

/**
 * Get the public URL of an item's product.
 *
 * @param array $item Item snapshot.
 * @return string Empty when the product no longer exists.
 */
function inquira_get_item_url( $item ) {
	$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
	$url        = $product_id ? get_permalink( $product_id ) : '';

	return $url ? (string) $url : '';
}

/**
 * Format product links text, one product per line.
 *
 * @param array $items Items.
 * @return string
 */
function inquira_format_product_links( $items ) {
	$lines = array();

	foreach ( (array) $items as $item ) {
		$url = inquira_get_item_url( $item );

		if ( '' !== $url ) {
			$lines[] = sprintf( '- %1$s: %2$s', isset( $item['name'] ) ? $item['name'] : '', $url );
		}
	}

	return implode( "\n", $lines );
}

/**
 * Replace placeholders.
 *
 * @param string $text       Text.
 * @param object $submission Submission.
 * @return string
 */
function inquira_replace_placeholders( $text, $submission ) {
	$map = array(
		'{site_name}'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'{submission_id}'   => (string) $submission->id,
		'{order_id}'        => $submission->order_id ? (string) $submission->order_id : '-',
		'{name}'            => (string) $submission->name,
		'{phone}'           => (string) $submission->phone,
		'{email}'           => $submission->email ? (string) $submission->email : '-',
		'{company}'         => ! empty( $submission->company ) ? (string) $submission->company : '-',
		'{address}'         => $submission->address ? (string) $submission->address : '-',
		'{note}'            => $submission->note ? (string) $submission->note : '-',
		'{items}'           => inquira_format_items_text( $submission->items, $submission->currency ),
		'{items_plain}'     => inquira_format_items_text( $submission->items, $submission->currency, false ),
		'{item_count}'      => (string) count( (array) $submission->items ),
		'{total_qty}'       => (string) ( array_sum( wp_list_pluck( (array) $submission->items, 'qty' ) ) + 0 ),
		'{total}'           => inquira_format_price_text( $submission->total, $submission->currency ),
		'{product_links}'   => inquira_format_product_links( $submission->items ),
		'{submission_link}' => inquira_admin_url(
			array(
				'action' => 'view',
				'id'     => (int) $submission->id,
			)
		),
	);

	return strtr( (string) $text, $map );
}

/**
 * Format datetime.
 *
 * @param string $gmt_datetime GMT datetime.
 * @return string
 */
function inquira_format_datetime( $gmt_datetime ) {
	$timestamp = strtotime( $gmt_datetime . ' UTC' );

	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
}

/**
 * Get submission key.
 *
 * @param int $submission_id Submission ID.
 * @return string
 */
function inquira_get_submission_key( $submission_id ) {
	return substr( wp_hash( 'inquira_submission_' . (int) $submission_id ), 0, 20 );
}

/**
 * Admin URL.
 *
 * @param array $args Args.
 * @return string
 */
function inquira_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'inquira-submissions' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Get the unit price of a submission item.
 *
 * Uses the stored price, or the subtotal divided by the quantity for items
 * saved without one.
 *
 * @param array $item Item snapshot.
 * @return float
 */
function inquira_get_item_unit_price( array $item ) {
	if ( isset( $item['price'] ) && is_numeric( $item['price'] ) ) {
		return (float) $item['price'];
	}

	$qty = isset( $item['qty'] ) ? (int) $item['qty'] : 0;

	return $qty > 0 && isset( $item['subtotal'] ) ? (float) $item['subtotal'] / $qty : 0.0;
}
