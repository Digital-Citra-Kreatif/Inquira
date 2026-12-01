<?php
/**
 * Thank you template.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_submission = $args['submission'];
?>
<div class="inquira-thanks">
	<h3 class="inquira-thanks-title"><?php esc_html_e( 'Thank you, your request has been received.', 'inquira' ); ?></h3>
	<p class="inquira-thanks-text">
		<?php
		printf(
			/* translators: %s: submission reference number. */
			esc_html__( 'Your reference number is %s. We will contact you shortly to confirm your order.', 'inquira' ),
			'<strong>#' . esc_html( $inquira_submission->id ) . '</strong>'
		);
		?>
	</p>
	<ul class="inquira-thanks-items">
		<?php foreach ( $inquira_submission->items as $inquira_item ) : ?>
			<li class="inquira-thanks-item">
				<span class="inquira-thanks-item-name">
					<?php echo esc_html( $inquira_item['name'] ); ?>
					<?php if ( ! empty( $inquira_item['attributes'] ) ) : ?>
						<small>(<?php echo esc_html( implode( ', ', $inquira_item['attributes'] ) ); ?>)</small>
					<?php endif; ?>
					&times; <?php echo esc_html( $inquira_item['qty'] ); ?>
				</span>
				<span class="inquira-thanks-item-total"><?php echo wp_kses_post( wc_price( $inquira_item['subtotal'], array( 'currency' => $inquira_submission->currency ) ) ); ?></span>
			</li>
		<?php endforeach; ?>
		<li class="inquira-thanks-item inquira-thanks-total">
			<span class="inquira-thanks-item-name"><?php esc_html_e( 'Total', 'inquira' ); ?></span>
			<span class="inquira-thanks-item-total"><?php echo wp_kses_post( wc_price( $inquira_submission->total, array( 'currency' => $inquira_submission->currency ) ) ); ?></span>
		</li>
	</ul>
</div>
