<?php
/**
 * Customer confirmation email.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_submission = $args['submission'];
$inquira_price_args = array( 'currency' => $inquira_submission->currency );
?>
<p>
	<?php
	/* translators: %s: customer name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'inquira' ), $inquira_submission->name ) );
	?>
</p>
<p>
	<?php
	printf(
		/* translators: %s: submission reference number. */
		esc_html__( 'We have received your order request. Your reference number is %s. We will contact you shortly to confirm it.', 'inquira' ),
		'<strong>#' . esc_html( $inquira_submission->id ) . '</strong>'
	);
	?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<thead>
		<tr>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Product', 'inquira' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Quantity', 'inquira' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Subtotal', 'inquira' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $inquira_submission->items as $inquira_item ) : ?>
			<tr>
				<td class="td" style="text-align:left;">
					<?php echo esc_html( $inquira_item['name'] ); ?>
					<?php foreach ( (array) $inquira_item['attributes'] as $inquira_attribute => $inquira_attribute_value ) : ?>
						<br><small><?php echo esc_html( $inquira_attribute . ': ' . $inquira_attribute_value ); ?></small>
					<?php endforeach; ?>
				</td>
				<td class="td" style="text-align:left;"><?php echo esc_html( $inquira_item['qty'] ); ?></td>
				<td class="td" style="text-align:left;"><?php echo wp_kses_post( wc_price( $inquira_item['subtotal'], $inquira_price_args ) ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
	<tfoot>
		<tr>
			<th class="td" scope="row" colspan="2" style="text-align:left;"><?php esc_html_e( 'Total', 'inquira' ); ?></th>
			<td class="td" style="text-align:left;"><?php echo wp_kses_post( wc_price( $inquira_submission->total, $inquira_price_args ) ); ?></td>
		</tr>
	</tfoot>
</table>
