<?php
/**
 * Modal form template.
 *
 * @package Ordera
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$ordera_channel = isset( $args['channel'] ) ? (string) $args['channel'] : '';
?>
<div class="ordera-modal" id="ordera-modal" hidden>
	<div class="ordera-modal-overlay" data-ordera-close></div>
	<div class="ordera-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="ordera-modal-title" tabindex="-1">
		<div class="ordera-modal-header">
			<h2 class="ordera-modal-title" id="ordera-modal-title"><?php esc_html_e( 'Complete your order', 'ordera' ); ?></h2>
			<button type="button" class="ordera-modal-close" data-ordera-close aria-label="<?php esc_attr_e( 'Close', 'ordera' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<div class="ordera-modal-body" data-ordera-root="modal">
			<form class="ordera-form" novalidate>
				<?php ordera_get_template( 'form-fields.php', array_merge( $args, array( 'id_prefix' => 'ordera-modal-field' ) ) ); ?>

				<button type="submit" class="ordera-button ordera-button-<?php echo esc_attr( $ordera_channel ); ?> ordera-submit">
					<span class="ordera-button-label">
						<?php
						if ( 'whatsapp' === $ordera_channel ) {
							esc_html_e( 'Continue to WhatsApp', 'ordera' );
						} else {
							esc_html_e( 'Send order', 'ordera' );
						}
						?>
					</span>
				</button>
			</form>
			<div class="ordera-form-result" tabindex="-1" hidden></div>
		</div>
	</div>
</div>
