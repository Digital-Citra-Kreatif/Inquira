<?php
/**
 * Global helper functions.
 *
 * @package Ordera
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for every Ordera setting, keyed without the `ordera_` prefix.
 *
 * @return array
 */
function ordera_default_settings() {
	return array(
		'checkout_mode'               => 'alternative',
		'button_placements'           => array( 'single_product', 'cart' ),
		'create_order'                => 'yes',
		'order_status'                => 'wc-ordera-pending',
		'clear_cart'                  => 'yes',
		'thankyou_page_id'            => '',
		'sync_converted'              => 'no',
		'delete_data_on_uninstall'    => 'no',
		'whatsapp_enabled'            => 'no',
		'whatsapp_label'              => __( 'Order via WhatsApp', 'ordera' ),
		'whatsapp_numbers'            => '',
		'whatsapp_mode'               => 'single',
		'whatsapp_template'           => __( "Hello {site_name}, I would like to order:\n\n{items}\n\nTotal: {total}\n\nName: {name}\nPhone: {phone}\nAddress: {address}\nNote: {note}\n\nRef: #{submission_id}", 'ordera' ),
		'email_enabled'               => 'no',
		'email_label'                 => __( 'Order via Email', 'ordera' ),
		'email_recipients'            => get_option( 'admin_email' ),
		'email_subject_admin'         => __( '[{site_name}] New order request #{submission_id} from {name}', 'ordera' ),
		'email_subject_customer'      => __( '[{site_name}] We received your order request #{submission_id}', 'ordera' ),
		'email_customer_confirmation' => 'yes',
		'field_name_enabled'          => 'yes',
		'field_name_required'         => 'yes',
		'field_name_label'            => __( 'Full name', 'ordera' ),
		'field_phone_enabled'         => 'yes',
		'field_phone_required'        => 'yes',
		'field_phone_label'           => __( 'WhatsApp number', 'ordera' ),
		'field_email_enabled'         => 'yes',
		'field_email_required'        => 'no',
		'field_email_label'           => __( 'Email', 'ordera' ),
		'field_address_enabled'       => 'yes',
		'field_address_required'      => 'no',
		'field_address_label'         => __( 'Address', 'ordera' ),
		'field_note_enabled'          => 'yes',
		'field_note_required'         => 'no',
		'field_note_label'            => __( 'Note', 'ordera' ),
		'rate_limit_max'              => 5,
		'rate_limit_window'           => 10,
		'turnstile_enabled'           => 'no',
		'turnstile_site_key'          => '',
		'turnstile_secret_key'        => '',
	);
}

/**
 * Get a setting value, falling back to the plugin default.
 *
 * @param string $key Setting key without the `ordera_` prefix.
 * @return mixed
 */
function ordera_get_setting( $key ) {
	$defaults = ordera_default_settings();
	$fallback = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	$value    = get_option( 'ordera_' . $key, $fallback );

	if ( is_string( $fallback ) && '' !== $fallback && '' === $value && 'thankyou_page_id' !== $key ) {
		$text_keys = array( 'whatsapp_label', 'email_label', 'whatsapp_template', 'email_subject_admin', 'email_subject_customer' );

		if ( in_array( $key, $text_keys, true ) || 0 === strpos( $key, 'field_' ) ) {
			$value = $fallback;
		}
	}

	return $value;
}

/**
 * Whether a yes/no setting is switched on.
 *
 * @param string $key Setting key without the `ordera_` prefix.
 * @return bool
 */
function ordera_is_enabled( $key ) {
	return 'yes' === ordera_get_setting( $key );
}

/**
 * Full table name for an Ordera table.
 *
 * @param string $name Either `submissions` or `submission_notes`.
 * @return string
 */
function ordera_table( $name ) {
	global $wpdb;

	return $wpdb->prefix . 'ordera_' . $name;
}

/**
 * All registered channels keyed by ID.
 *
 * @return \Ordera\Channel\ChannelInterface[]
 */
function ordera_get_channels() {
	static $channels = null;

	if ( null === $channels ) {
		$channels = array(
			'whatsapp' => new \Ordera\Channel\WhatsApp(),
			'email'    => new \Ordera\Channel\Email(),
		);
	}

	return $channels;
}

/**
 * Channels that are enabled and usable.
 *
 * @return \Ordera\Channel\ChannelInterface[]
 */
function ordera_get_enabled_channels() {
	$enabled = array();

	foreach ( ordera_get_channels() as $id => $channel ) {
		if ( $channel->is_enabled() ) {
			$enabled[ $id ] = $channel;
		}
	}

	return $enabled;
}

/**
 * Submission statuses and their labels.
 *
 * @return array
 */
function ordera_get_statuses() {
	return array(
		'new'       => __( 'New', 'ordera' ),
		'contacted' => __( 'Contacted', 'ordera' ),
		'converted' => __( 'Converted', 'ordera' ),
		'cancelled' => __( 'Cancelled', 'ordera' ),
	);
}

/**
 * Human label for a submission status.
 *
 * @param string $status Status key.
 * @return string
 */
function ordera_get_status_label( $status ) {
	$statuses = ordera_get_statuses();

	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

/**
 * Human label for a channel.
 *
 * @param string $channel Channel ID.
 * @return string
 */
function ordera_get_channel_label( $channel ) {
	$labels = array(
		'whatsapp' => __( 'WhatsApp', 'ordera' ),
		'email'    => __( 'Email', 'ordera' ),
	);

	return isset( $labels[ $channel ] ) ? $labels[ $channel ] : $channel;
}

/**
 * Form field configuration.
 *
 * When a channel is given, the fields that channel cannot work without are forced on.
 *
 * @param string $channel Optional channel ID.
 * @return array
 */
function ordera_get_form_fields( $channel = '' ) {
	$types = array(
		'name'    => array( 'text', 'name' ),
		'phone'   => array( 'tel', 'tel' ),
		'email'   => array( 'email', 'email' ),
		'address' => array( 'textarea', 'street-address' ),
		'note'    => array( 'textarea', 'off' ),
	);

	$fields = array();

	foreach ( $types as $key => $type ) {
		$fields[ $key ] = array(
			'label'        => (string) ordera_get_setting( 'field_' . $key . '_label' ),
			'type'         => $type[0],
			'autocomplete' => $type[1],
			'enabled'      => ordera_is_enabled( 'field_' . $key . '_enabled' ),
			'required'     => ordera_is_enabled( 'field_' . $key . '_required' ),
		);
	}

	/**
	 * Filters the form field configuration.
	 *
	 * @param array $fields Field configuration keyed by field name.
	 */
	$fields = (array) apply_filters( 'ordera_form_fields', $fields );
	$fields = array_intersect_key( $fields, $types );

	$forced = array(
		'whatsapp' => array( 'name', 'phone' ),
		'email'    => array( 'email' ),
	);

	if ( isset( $forced[ $channel ] ) ) {
		foreach ( $forced[ $channel ] as $key ) {
			if ( isset( $fields[ $key ] ) ) {
				$fields[ $key ]['enabled']  = true;
				$fields[ $key ]['required'] = true;
			}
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
 * Normalize a phone number to international digits (default country code 62).
 *
 * @param string $phone Raw phone number.
 * @return string Digits only, or an empty string when the number is not plausible.
 */
function ordera_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );

	/**
	 * Filters the country code used when normalizing local phone numbers.
	 *
	 * @param string $code Country calling code, digits only.
	 */
	$code = preg_replace( '/\D+/', '', (string) apply_filters( 'ordera_phone_country_code', '62' ) );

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
 * Current visitor IP address.
 *
 * @return string
 */
function ordera_get_client_ip() {
	$ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : '';

	if ( ! $ip && isset( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	/**
	 * Filters the detected visitor IP address.
	 *
	 * @param string $ip IP address.
	 */
	$ip = (string) apply_filters( 'ordera_client_ip', $ip );

	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Locate a template, preferring `yourtheme/ordera/`.
 *
 * @param string $name Template path relative to the templates directory.
 * @return string Absolute path, or an empty string when missing.
 */
function ordera_locate_template( $name ) {
	$name = ltrim( str_replace( '..', '', $name ), '/' );
	$path = locate_template( array( 'ordera/' . $name ) );

	if ( ! $path ) {
		$path = ORDERA_PATH . 'templates/' . $name;
	}

	/**
	 * Filters the resolved template path.
	 *
	 * @param string $path Absolute template path.
	 * @param string $name Requested template name.
	 */
	$path = (string) apply_filters( 'ordera_locate_template', $path, $name );

	return is_readable( $path ) ? $path : '';
}

/**
 * Render a template.
 *
 * @param string $name Template path relative to the templates directory.
 * @param array  $args Variables made available to the template as `$args`.
 * @return void
 */
function ordera_get_template( $name, $args = array() ) {
	$path = ordera_locate_template( $name );

	if ( '' === $path ) {
		return;
	}

	include $path;
}

/**
 * Render a template and return the markup.
 *
 * @param string $name Template path relative to the templates directory.
 * @param array  $args Variables made available to the template as `$args`.
 * @return string
 */
function ordera_get_template_html( $name, $args = array() ) {
	ob_start();
	ordera_get_template( $name, $args );

	return (string) ob_get_clean();
}

/**
 * Format an amount as plain text, for WhatsApp messages and CSV.
 *
 * @param float  $amount   Amount.
 * @param string $currency Currency code.
 * @return string
 */
function ordera_format_price_text( $amount, $currency = '' ) {
	$args = $currency ? array( 'currency' => $currency ) : array();

	return trim( html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount, $args ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Plain-text list of submission items.
 *
 * @param array  $items    Item snapshots.
 * @param string $currency Currency code.
 * @return string
 */
function ordera_format_items_text( $items, $currency = '' ) {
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

		$lines[] = sprintf(
			'- %1$s x %2$d = %3$s',
			$name,
			isset( $item['qty'] ) ? (int) $item['qty'] : 1,
			ordera_format_price_text( isset( $item['subtotal'] ) ? $item['subtotal'] : 0, $currency )
		);
	}

	return implode( "\n", $lines );
}

/**
 * Replace `{placeholder}` tokens with submission data.
 *
 * @param string $text       Text containing placeholders.
 * @param object $submission Submission row.
 * @return string
 */
function ordera_replace_placeholders( $text, $submission ) {
	$map = array(
		'{site_name}'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'{submission_id}' => (string) $submission->id,
		'{order_id}'      => $submission->order_id ? (string) $submission->order_id : '-',
		'{name}'          => (string) $submission->name,
		'{phone}'         => (string) $submission->phone,
		'{email}'         => $submission->email ? (string) $submission->email : '-',
		'{address}'       => $submission->address ? (string) $submission->address : '-',
		'{note}'          => $submission->note ? (string) $submission->note : '-',
		'{items}'         => ordera_format_items_text( $submission->items, $submission->currency ),
		'{total}'         => ordera_format_price_text( $submission->total, $submission->currency ),
	);

	return strtr( (string) $text, $map );
}

/**
 * Format a GMT MySQL datetime in the site timezone.
 *
 * @param string $gmt_datetime Datetime in GMT.
 * @return string
 */
function ordera_format_datetime( $gmt_datetime ) {
	$timestamp = strtotime( $gmt_datetime . ' UTC' );

	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
}

/**
 * Access key that lets a visitor view their own thank-you page.
 *
 * @param int $submission_id Submission ID.
 * @return string
 */
function ordera_get_submission_key( $submission_id ) {
	return substr( wp_hash( 'ordera_submission_' . (int) $submission_id ), 0, 20 );
}

/**
 * URL of the submissions admin screen.
 *
 * @param array $args Extra query arguments.
 * @return string
 */
function ordera_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'ordera-submissions' ), $args ), admin_url( 'admin.php' ) );
}
