<?php
/**
 * Admin submission email.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_submission = $args['submission'];
$inquira_price_args = array( 'currency' => $inquira_submission->currency );
$inquira_rows       = array(
	__( 'Name', 'inquira' )    => $inquira_submission->name,
	__( 'Phone', 'inquira' )   => $inquira_submission->phone,
	__( 'Email', 'inquira' )   => $inquira_submission->email,
	__( 'Company', 'inquira' ) => isset( $inquira_submission->company ) ? $inquira_submission->company : '',
	__( 'Address', 'inquira' ) => $inquira_submission->address,
	__( 'Note', 'inquira' )    => $inquira_submission->note,
);
?>
<p>
	<?php
	printf(
		/* translators: 1: customer name, 2: channel name. */
		esc_html__( '%1$s sent a new order request via %2$s.', 'inquira' ),
		'<strong>' . esc_html( $inquira_submission->name ) . '</strong>',
		esc_html( inquira_get_channel_label( $inquira_submission->channel ) )
	);
	?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<tbody>
		<?php foreach ( $inquira_rows as $inquira_label => $inquira_value ) : ?>
			<?php if ( '' !== (string) $inquira_value ) : ?>
				<tr>
					<th class="td" scope="row" style="text-align:left;width:30%;"><?php echo esc_html( $inquira_label ); ?></th>
					<td class="td" style="text-align:left;"><?php echo nl2br( esc_html( $inquira_value ) ); ?></td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</tbody>
</table>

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
					<?php $inquira_item_url = inquira_get_item_url( $inquira_item ); ?>
					<?php if ( '' !== $inquira_item_url ) : ?>
						<a href="<?php echo esc_url( $inquira_item_url ); ?>"><?php echo esc_html( $inquira_item['name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $inquira_item['name'] ); ?>
					<?php endif; ?>
					<?php if ( ! empty( $inquira_item['sku'] ) ) : ?>
						<br><small><?php echo esc_html( $inquira_item['sku'] ); ?></small>
					<?php endif; ?>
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

<?php if ( ! empty( $inquira_submission->id ) ) : ?>
<p>
	<a href="<?php echo esc_url( inquira_admin_url( array( 'action' => 'view', 'id' => $inquira_submission->id ) ) ); ?>">
		<?php
		/* translators: %d: submission ID. */
		echo esc_html( sprintf( __( 'View submission #%d', 'inquira' ), $inquira_submission->id ) );
		?>
	</a>
</p>
<?php endif; ?>
