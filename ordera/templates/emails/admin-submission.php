<?php
/**
 * Admin submission email.
 *
 * @package Ordera
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$ordera_submission = $args['submission'];
$ordera_price_args = array( 'currency' => $ordera_submission->currency );
$ordera_rows       = array(
	__( 'Name', 'ordera' )    => $ordera_submission->name,
	__( 'Phone', 'ordera' )   => $ordera_submission->phone,
	__( 'Email', 'ordera' )   => $ordera_submission->email,
	__( 'Company', 'ordera' ) => isset( $ordera_submission->company ) ? $ordera_submission->company : '',
	__( 'Address', 'ordera' ) => $ordera_submission->address,
	__( 'Note', 'ordera' )    => $ordera_submission->note,
);
?>
<p>
	<?php
	printf(
		/* translators: 1: customer name, 2: channel name. */
		esc_html__( '%1$s sent a new order request via %2$s.', 'ordera' ),
		'<strong>' . esc_html( $ordera_submission->name ) . '</strong>',
		esc_html( ordera_get_channel_label( $ordera_submission->channel ) )
	);
	?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<tbody>
		<?php foreach ( $ordera_rows as $ordera_label => $ordera_value ) : ?>
			<?php if ( '' !== (string) $ordera_value ) : ?>
				<tr>
					<th class="td" scope="row" style="text-align:left;width:30%;"><?php echo esc_html( $ordera_label ); ?></th>
					<td class="td" style="text-align:left;"><?php echo nl2br( esc_html( $ordera_value ) ); ?></td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</tbody>
</table>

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
					<?php $ordera_item_url = ordera_get_item_url( $ordera_item ); ?>
					<?php if ( '' !== $ordera_item_url ) : ?>
						<a href="<?php echo esc_url( $ordera_item_url ); ?>"><?php echo esc_html( $ordera_item['name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $ordera_item['name'] ); ?>
					<?php endif; ?>
					<?php if ( ! empty( $ordera_item['sku'] ) ) : ?>
						<br><small><?php echo esc_html( $ordera_item['sku'] ); ?></small>
					<?php endif; ?>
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

<?php if ( ! empty( $ordera_submission->id ) ) : ?>
<p>
	<a href="<?php echo esc_url( ordera_admin_url( array( 'action' => 'view', 'id' => $ordera_submission->id ) ) ); ?>">
		<?php
		/* translators: %d: submission ID. */
		echo esc_html( sprintf( __( 'View submission #%d', 'ordera' ), $ordera_submission->id ) );
		?>
	</a>
</p>
<?php endif; ?>
