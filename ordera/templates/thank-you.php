<?php
/**
 * Ordera thank-you message.
 *
 * Shown inside the modal, or on the thank-you page selected in the settings.
 * Override by copying to yourtheme/ordera/thank-you.php.
 *
 * @package Ordera
 *
 * @var array $args {
 *     @type object $submission Submission row.
 * }
 */

defined( 'ABSPATH' ) || exit;

$ordera_submission = $args['submission'];
?>
<div class="ordera-thanks">
	<h3 class="ordera-thanks-title"><?php esc_html_e( 'Thank you, your request has been received.', 'ordera' ); ?></h3>
	<p class="ordera-thanks-text">
		<?php
		printf(
			/* translators: %s: submission reference number. */
			esc_html__( 'Your reference number is %s. We will contact you shortly to confirm your order.', 'ordera' ),
			'<strong>#' . esc_html( $ordera_submission->id ) . '</strong>'
		);
		?>
	</p>
	<ul class="ordera-thanks-items">
		<?php foreach ( $ordera_submission->items as $ordera_item ) : ?>
			<li class="ordera-thanks-item">
				<span class="ordera-thanks-item-name">
					<?php echo esc_html( $ordera_item['name'] ); ?>
					<?php if ( ! empty( $ordera_item['attributes'] ) ) : ?>
						<small>(<?php echo esc_html( implode( ', ', $ordera_item['attributes'] ) ); ?>)</small>
					<?php endif; ?>
					&times; <?php echo esc_html( $ordera_item['qty'] ); ?>
				</span>
				<span class="ordera-thanks-item-total"><?php echo wp_kses_post( wc_price( $ordera_item['subtotal'], array( 'currency' => $ordera_submission->currency ) ) ); ?></span>
			</li>
		<?php endforeach; ?>
		<li class="ordera-thanks-item ordera-thanks-total">
			<span class="ordera-thanks-item-name"><?php esc_html_e( 'Total', 'ordera' ); ?></span>
			<span class="ordera-thanks-item-total"><?php echo wp_kses_post( wc_price( $ordera_submission->total, array( 'currency' => $ordera_submission->currency ) ) ); ?></span>
		</li>
	</ul>
</div>
