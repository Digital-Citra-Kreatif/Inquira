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
$inquira_table      = 'width:100%;margin-bottom:24px;border-collapse:collapse;border:1px solid #e5e5e5;';
$inquira_th         = 'text-align:left;padding:10px 12px;border:1px solid #e5e5e5;background-color:#f6f7f7;font-weight:600;';
$inquira_td         = 'text-align:left;padding:10px 12px;border:1px solid #e5e5e5;vertical-align:top;';
$inquira_num        = 'text-align:right;padding:10px 12px;border:1px solid #e5e5e5;vertical-align:top;white-space:nowrap;';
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

<table class="td" cellspacing="0" cellpadding="6" border="1" style="<?php echo esc_attr( $inquira_table ); ?>">
	<thead>
		<tr>
			<th class="td" scope="col" style="<?php echo esc_attr( $inquira_th ); ?>"><?php esc_html_e( 'Product', 'inquira' ); ?></th>
			<th class="td" scope="col" style="<?php echo esc_attr( $inquira_th . 'text-align:right;' ); ?>"><?php esc_html_e( 'Price', 'inquira' ); ?></th>
			<th class="td" scope="col" style="<?php echo esc_attr( $inquira_th . 'text-align:center;' ); ?>"><?php esc_html_e( 'Quantity', 'inquira' ); ?></th>
			<th class="td" scope="col" style="<?php echo esc_attr( $inquira_th . 'text-align:right;' ); ?>"><?php esc_html_e( 'Subtotal', 'inquira' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $inquira_submission->items as $inquira_item ) : ?>
			<tr>
				<td class="td" style="<?php echo esc_attr( $inquira_td ); ?>">
					<?php echo esc_html( $inquira_item['name'] ); ?>
					<?php foreach ( (array) $inquira_item['attributes'] as $inquira_attribute => $inquira_attribute_value ) : ?>
						<br><small style="color:#646970;"><?php echo esc_html( $inquira_attribute . ': ' . $inquira_attribute_value ); ?></small>
					<?php endforeach; ?>
				</td>
				<td class="td" style="<?php echo esc_attr( $inquira_num ); ?>"><?php echo wp_kses_post( wc_price( inquira_get_item_unit_price( $inquira_item ), $inquira_price_args ) ); ?></td>
				<td class="td" style="<?php echo esc_attr( $inquira_td . 'text-align:center;' ); ?>"><?php echo esc_html( $inquira_item['qty'] ); ?></td>
				<td class="td" style="<?php echo esc_attr( $inquira_num ); ?>"><?php echo wp_kses_post( wc_price( $inquira_item['subtotal'], $inquira_price_args ) ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
	<tfoot>
		<tr>
			<th class="td" scope="row" colspan="3" style="<?php echo esc_attr( $inquira_th ); ?>"><?php esc_html_e( 'Total', 'inquira' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $inquira_num . 'background-color:#f6f7f7;font-weight:600;' ); ?>"><?php echo wp_kses_post( wc_price( $inquira_submission->total, $inquira_price_args ) ); ?></td>
		</tr>
	</tfoot>
</table>
