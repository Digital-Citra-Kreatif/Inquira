<?php
/**
 * WhatsApp channel.
 *
 * @package Inquira
 */

namespace Inquira\Channel;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * WhatsApp channel.
 */
class WhatsApp implements ChannelInterface {

	/**
	 * Get ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'whatsapp';
	}

	/**
	 * Get label.
	 *
	 * @return string
	 */
	public function get_label() {
		return (string) inquira_get_setting( 'whatsapp_label' );
	}

	/**
	 * Is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return inquira_is_enabled( 'whatsapp_enabled' ) && ! empty( $this->get_numbers() );
	}

	/**
	 * Prepare data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public function prepare( array $data ) {
		$data['wa_target'] = $this->pick_number();

		return $data;
	}

	/**
	 * Dispatch channel.
	 *
	 * @param object $submission Submission.
	 * @return array
	 */
	public function dispatch( $submission ) {
		/**
		 * WhatsApp number filter.
		 *
		 * @param string $number     Number.
		 * @param object $submission Submission.
		 */
		$number = preg_replace( '/\D+/', '', (string) apply_filters( 'inquira_whatsapp_number', (string) $submission->wa_target, $submission ) );

		if ( $number !== (string) $submission->wa_target ) {
			( new Repository() )->update( $submission->id, array( 'wa_target' => $number ) );
		}

		/**
		 * WhatsApp message filter.
		 *
		 * @param string $message    Message.
		 * @param object $submission Submission.
		 */
		$message = (string) apply_filters(
			'inquira_whatsapp_message',
			inquira_replace_placeholders( inquira_get_setting( 'whatsapp_template' ), $submission ),
			$submission
		);

		return array(
			'redirect' => 'https://wa.me/' . $number . '?text=' . rawurlencode( $message ),
		);
	}

	/**
	 * Get numbers.
	 *
	 * @return string[]
	 */
	public function get_numbers() {
		$lines   = preg_split( '/[\r\n,]+/', (string) inquira_get_setting( 'whatsapp_numbers' ) );
		$numbers = array();

		foreach ( (array) $lines as $line ) {
			$number = inquira_normalize_phone( $line );

			if ( '' !== $number ) {
				$numbers[] = $number;
			}
		}

		return array_values( array_unique( $numbers ) );
	}

	/**
	 * Pick number.
	 *
	 * @return string
	 */
	public function pick_number() {
		$numbers = $this->get_numbers();
		$count   = count( $numbers );

		if ( 0 === $count ) {
			return '';
		}

		$mode = inquira_get_setting( 'whatsapp_mode' );

		if ( 'random' === $mode ) {
			return $numbers[ wp_rand( 0, $count - 1 ) ];
		}

		if ( 'rotate' === $mode ) {
			$index = absint( get_option( 'inquira_whatsapp_rotator_index', 0 ) ) % $count;

			update_option( 'inquira_whatsapp_rotator_index', ( $index + 1 ) % $count, false );

			return $numbers[ $index ];
		}

		return $numbers[0];
	}
}
