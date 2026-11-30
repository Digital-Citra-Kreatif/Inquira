<?php
/**
 * Customer confirmation email body.
 *
 * Rendered inside the WooCommerce email header and footer.
 * Override by copying to yourtheme/ordera/emails/customer-confirmation.php.
 *
 * @package Ordera
 *
 * @var array $args {
 *     @type object $submission Submission row.
 * }
 */

defined( 'ABSPATH' ) || exit;

$ordera_submission = $args['submission'];
$ordera_price_args = array( 'currency' => $ordera_submission->currency );
?>
<p>
	<?php
	/* translators: %s: customer name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'ordera' ), $ordera_submission->name ) );
	?>
</p>
<p>
	<?php
	printf(
		/* translators: %s: submission reference number. */
		esc_html__( 'We have received your order request. Your reference number is %s. We will contact you shortly to confirm it.', 'ordera' ),
		'<strong>#' . esc_html( $ordera_submission->id ) . '</strong>'
	);
	?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<thead>
		<tr>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Product', 'ordera' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Quantity', 'ordera' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Subtotal', 'ordera' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $ordera_submission->items as $ordera_item ) : ?>
			<tr>
				<td class="td" style="text-align:left;">
					<?php echo esc_html( $ordera_item['name'] ); ?>
					<?php foreach ( (array) $ordera_item['attributes'] as $ordera_attribute => $ordera_attribute_value ) : ?>
						<br><small><?php echo esc_html( $ordera_attribute . ': ' . $ordera_attribute_value ); ?></small>
					<?php endforeach; ?>
				</td>
				<td class="td" style="text-align:left;"><?php echo esc_html( $ordera_item['qty'] ); ?></td>
				<td class="td" style="text-align:left;"><?php echo wp_kses_post( wc_price( $ordera_item['subtotal'], $ordera_price_args ) ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
	<tfoot>
		<tr>
			<th class="td" scope="row" colspan="2" style="text-align:left;"><?php esc_html_e( 'Total', 'ordera' ); ?></th>
			<td class="td" style="text-align:left;"><?php echo wp_kses_post( wc_price( $ordera_submission->total, $ordera_price_args ) ); ?></td>
		</tr>
	</tfoot>
</table>
