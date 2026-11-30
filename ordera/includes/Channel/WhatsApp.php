<?php
/**
 * WhatsApp channel.
 *
 * @package Ordera
 */

namespace Ordera\Channel;

use Ordera\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Sends the customer to a pre-filled WhatsApp chat.
 */
class WhatsApp implements ChannelInterface {

	/**
	 * Channel ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'whatsapp';
	}

	/**
	 * Button label.
	 *
	 * @return string
	 */
	public function get_label() {
		return (string) ordera_get_setting( 'whatsapp_label' );
	}

	/**
	 * Whether the channel is switched on and has at least one number.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return ordera_is_enabled( 'whatsapp_enabled' ) && ! empty( $this->get_numbers() );
	}

	/**
	 * Pick the destination number before the submission is stored.
	 *
	 * @param array $data Submission data.
	 * @return array
	 */
	public function prepare( array $data ) {
		$data['wa_target'] = $this->pick_number();

		return $data;
	}

	/**
	 * Build the wa.me URL for a stored submission.
	 *
	 * @param object $submission Submission row.
	 * @return array
	 */
	public function dispatch( $submission ) {
		/**
		 * Filters the destination WhatsApp number.
		 *
		 * @param string $number     Destination number, digits only.
		 * @param object $submission Submission row.
		 */
		$number = preg_replace( '/\D+/', '', (string) apply_filters( 'ordera_whatsapp_number', (string) $submission->wa_target, $submission ) );

		if ( $number !== (string) $submission->wa_target ) {
			( new Repository() )->update( $submission->id, array( 'wa_target' => $number ) );
		}

		/**
		 * Filters the WhatsApp message.
		 *
		 * @param string $message    Message text.
		 * @param object $submission Submission row.
		 */
		$message = (string) apply_filters(
			'ordera_whatsapp_message',
			ordera_replace_placeholders( ordera_get_setting( 'whatsapp_template' ), $submission ),
			$submission
		);

		return array(
			'redirect' => 'https://wa.me/' . $number . '?text=' . rawurlencode( $message ),
		);
	}

	/**
	 * Configured destination numbers, normalized.
	 *
	 * @return string[]
	 */
	public function get_numbers() {
		$lines   = preg_split( '/[\r\n,]+/', (string) ordera_get_setting( 'whatsapp_numbers' ) );
		$numbers = array();

		foreach ( (array) $lines as $line ) {
			$number = ordera_normalize_phone( $line );

			if ( '' !== $number ) {
				$numbers[] = $number;
			}
		}

		return array_values( array_unique( $numbers ) );
	}

	/**
	 * Pick a number according to the configured mode.
	 *
	 * @return string
	 */
	public function pick_number() {
		$numbers = $this->get_numbers();
		$count   = count( $numbers );

		if ( 0 === $count ) {
			return '';
		}

		$mode = ordera_get_setting( 'whatsapp_mode' );

		if ( 'random' === $mode ) {
			return $numbers[ wp_rand( 0, $count - 1 ) ];
		}

		if ( 'rotate' === $mode ) {
			$index = absint( get_option( 'ordera_whatsapp_rotator_index', 0 ) ) % $count;

			update_option( 'ordera_whatsapp_rotator_index', ( $index + 1 ) % $count, false );

			return $numbers[ $index ];
		}

		return $numbers[0];
	}
}
