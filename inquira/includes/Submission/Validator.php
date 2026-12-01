<?php
/**
 * Validator file.
 *
 * @package Inquira
 */

namespace Inquira\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Validator class.
 */
class Validator {

	/**
	 * Validate fields.
	 *
	 * @param array           $raw      Raw.
	 * @param string|string[] $channels Channel ID or list of channel IDs.
	 * @return array|\WP_Error
	 */
	public function validate_fields( array $raw, $channels ) {
		$fields = inquira_get_form_fields( $channels );
		$clean  = array(
			'name'    => '',
			'phone'   => '',
			'email'   => '',
			'company' => '',
			'address' => '',
			'note'    => '',
		);

		foreach ( $fields as $key => $field ) {
			if ( empty( $field['enabled'] ) ) {
				continue;
			}

			$value = isset( $raw[ 'inquira_' . $key ] ) && is_scalar( $raw[ 'inquira_' . $key ] ) ? (string) $raw[ 'inquira_' . $key ] : '';

			if ( 'textarea' === $field['type'] ) {
				$value = sanitize_textarea_field( $value );
			} elseif ( 'email' === $key ) {
				$value = sanitize_email( $value );
			} else {
				$value = sanitize_text_field( $value );
			}

			if ( '' === $value && ! empty( $field['required'] ) ) {
				return new \WP_Error(
					'inquira_required',
					/* translators: %s: field label. */
					sprintf( __( '%s is required.', 'inquira' ), $field['label'] ),
					array( 'field' => $key )
				);
			}

			if ( 'phone' === $key && '' !== $value ) {
				$value = inquira_normalize_phone( $value );

				if ( '' === $value ) {
					return new \WP_Error( 'inquira_invalid_phone', __( 'Please enter a valid phone number.', 'inquira' ), array( 'field' => $key ) );
				}
			}

			if ( 'email' === $key && '' !== $value && ! is_email( $value ) ) {
				return new \WP_Error( 'inquira_invalid_email', __( 'Please enter a valid email address.', 'inquira' ), array( 'field' => $key ) );
			}

			$clean[ $key ] = $value;
		}

		foreach ( array( 'name', 'email', 'company', 'address', 'note' ) as $key ) {
			$clean[ $key ] = mb_substr( $clean[ $key ], 0, inquira_get_field_max_length( $key ) );
		}

		return $clean;
	}

	/**
	 * Resolve lines.
	 *
	 * @param array $raw Raw.
	 * @return array|\WP_Error
	 */
	public function resolve_lines( array $raw ) {
		$product_id = isset( $raw['product_id'] ) ? absint( $raw['product_id'] ) : 0;

		if ( $product_id ) {
			return $this->resolve_product_line( $product_id, $raw );
		}

		return $this->resolve_cart_lines();
	}

	/**
	 * Resolve product line.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $raw        Raw.
	 * @return array|\WP_Error
	 */
	private function resolve_product_line( $product_id, array $raw ) {
		$product = wc_get_product( $product_id );

		if ( ! $product || 'publish' !== $product->get_status() || $product->is_type( array( 'grouped', 'external' ) ) ) {
			return new \WP_Error( 'inquira_invalid_product', __( 'This product is not available.', 'inquira' ) );
		}

		$target    = $product;
		$variation = array();

		if ( $product->is_type( 'variable' ) ) {
			$variation_id = isset( $raw['variation_id'] ) ? absint( $raw['variation_id'] ) : 0;
			$target       = $variation_id ? wc_get_product( $variation_id ) : null;

			if ( ! $target || ! $target->is_type( 'variation' ) || $target->get_parent_id() !== $product->get_id() ) {
				return new \WP_Error( 'inquira_missing_variation', __( 'Please select the product options first.', 'inquira' ) );
			}

			$posted = isset( $raw['attributes'] ) && is_array( $raw['attributes'] ) ? $raw['attributes'] : array();

			foreach ( $target->get_variation_attributes() as $key => $value ) {
				if ( '' === $value && isset( $posted[ $key ] ) && is_scalar( $posted[ $key ] ) ) {
					$value = sanitize_text_field( (string) $posted[ $key ] );
				}

				if ( '' === $value ) {
					return new \WP_Error( 'inquira_missing_variation', __( 'Please select the product options first.', 'inquira' ) );
				}

				$variation[ $key ] = $value;
			}
		}

		$quantity = isset( $raw['quantity'] ) && is_scalar( $raw['quantity'] ) ? (float) wc_stock_amount( $raw['quantity'] ) : 1;
		$quantity = $quantity > 0 ? $quantity : 1;

		if ( $target->is_sold_individually() ) {
			$quantity = 1;
		}

		$error = $this->check_availability( $target, $quantity );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		$subtotal = (float) wc_get_price_including_tax( $target, array( 'qty' => $quantity ) );

		return array(
			array(
				'product'       => $target,
				'quantity'      => $quantity,
				'variation'     => $variation,
				'line_subtotal' => null,
				'line_total'    => null,
				'snapshot'      => $this->build_snapshot( $target, $quantity, $variation, $subtotal ),
			),
		);
	}

	/**
	 * Resolve cart lines.
	 *
	 * @return array|\WP_Error
	 */
	private function resolve_cart_lines() {
		$cart = WC()->cart;

		if ( ! $cart || $cart->is_empty() ) {
			return new \WP_Error( 'inquira_empty_cart', __( 'Your cart is empty.', 'inquira' ) );
		}

		$cart->calculate_totals();

		$lines = array();

		foreach ( $cart->get_cart() as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$quantity = (float) $item['quantity'];
			$error    = $this->check_availability( $product, $quantity );

			if ( is_wp_error( $error ) ) {
				return $error;
			}

			$variation = isset( $item['variation'] ) && is_array( $item['variation'] ) ? array_map( 'wc_clean', $item['variation'] ) : array();
			$subtotal  = (float) $item['line_total'] + (float) $item['line_tax'];

			$lines[] = array(
				'product'       => $product,
				'quantity'      => $quantity,
				'variation'     => $variation,
				'line_subtotal' => (float) $item['line_subtotal'],
				'line_total'    => (float) $item['line_total'],
				'snapshot'      => $this->build_snapshot( $product, $quantity, $variation, $subtotal ),
			);
		}

		if ( empty( $lines ) ) {
			return new \WP_Error( 'inquira_empty_cart', __( 'Your cart is empty.', 'inquira' ) );
		}

		return $lines;
	}

	/**
	 * Check availability.
	 *
	 * @param \WC_Product $product  Product.
	 * @param float       $quantity Quantity.
	 * @return true|\WP_Error
	 */
	private function check_availability( $product, $quantity ) {
		if ( ! $product->is_purchasable() ) {
			/* translators: %s: product name. */
			return new \WP_Error( 'inquira_not_purchasable', sprintf( __( '"%s" cannot be purchased.', 'inquira' ), $product->get_name() ) );
		}

		if ( ! $product->is_in_stock() ) {
			/* translators: %s: product name. */
			return new \WP_Error( 'inquira_out_of_stock', sprintf( __( '"%s" is out of stock.', 'inquira' ), $product->get_name() ) );
		}

		if ( ! $product->has_enough_stock( $quantity ) ) {
			/* translators: %s: product name. */
			return new \WP_Error( 'inquira_not_enough_stock', sprintf( __( 'There is not enough stock for "%s".', 'inquira' ), $product->get_name() ) );
		}

		return true;
	}

	/**
	 * Build snapshot.
	 *
	 * @param \WC_Product $product   Product.
	 * @param float       $quantity  Quantity.
	 * @param array       $variation Variation.
	 * @param float       $subtotal  Subtotal.
	 * @return array
	 */
	private function build_snapshot( $product, $quantity, array $variation, $subtotal ) {
		$is_variation = $product->is_type( 'variation' );
		$parent_id    = $is_variation ? $product->get_parent_id() : $product->get_id();
		$parent       = $is_variation ? wc_get_product( $parent_id ) : $product;
		$attributes   = array();

		foreach ( $variation as $key => $value ) {
			$taxonomy = str_replace( 'attribute_', '', $key );
			$label    = wc_attribute_label( $taxonomy, $parent ? $parent : null );

			if ( taxonomy_exists( $taxonomy ) ) {
				$term  = get_term_by( 'slug', $value, $taxonomy );
				$value = $term && ! is_wp_error( $term ) ? $term->name : $value;
			}

			$attributes[ $label ] = $value;
		}

		return array(
			'product_id'   => (int) $parent_id,
			'variation_id' => $is_variation ? (int) $product->get_id() : 0,
			'name'         => $parent ? $parent->get_name() : $product->get_name(),
			'sku'          => (string) $product->get_sku(),
			'qty'          => $quantity,
			'price'        => $quantity > 0 ? (float) wc_format_decimal( $subtotal / $quantity, wc_get_price_decimals() ) : 0.0,
			'subtotal'     => (float) wc_format_decimal( $subtotal, wc_get_price_decimals() ),
			'attributes'   => $attributes,
		);
	}
}
