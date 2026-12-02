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
$inquira_table      = 'width:100%;margin-bottom:24px;border-collapse:collapse;border:1px solid #e5e5e5;';
$inquira_th         = 'text-align:left;padding:10px 12px;border:1px solid #e5e5e5;background-color:#f6f7f7;font-weight:600;';
$inquira_td         = 'text-align:left;padding:10px 12px;border:1px solid #e5e5e5;vertical-align:top;';
$inquira_num        = 'text-align:right;padding:10px 12px;border:1px solid #e5e5e5;vertical-align:top;white-space:nowrap;';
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

<table class="td" cellspacing="0" cellpadding="6" border="1" style="<?php echo esc_attr( $inquira_table ); ?>">
	<tbody>
		<?php foreach ( $inquira_rows as $inquira_label => $inquira_value ) : ?>
			<?php if ( '' !== (string) $inquira_value ) : ?>
				<tr>
					<th class="td" scope="row" style="<?php echo esc_attr( $inquira_th . 'width:30%;' ); ?>"><?php echo esc_html( $inquira_label ); ?></th>
					<td class="td" style="<?php echo esc_attr( $inquira_td ); ?>"><?php echo nl2br( esc_html( $inquira_value ) ); ?></td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</tbody>
</table>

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
					<?php $inquira_item_url = inquira_get_item_url( $inquira_item ); ?>
					<?php if ( '' !== $inquira_item_url ) : ?>
						<a href="<?php echo esc_url( $inquira_item_url ); ?>"><?php echo esc_html( $inquira_item['name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $inquira_item['name'] ); ?>
					<?php endif; ?>
					<?php if ( ! empty( $inquira_item['sku'] ) ) : ?>
						<br><small style="color:#646970;"><?php echo esc_html( $inquira_item['sku'] ); ?></small>
					<?php endif; ?>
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
