<?php
/**
 * Modal form template.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_channel = isset( $args['channel'] ) ? (string) $args['channel'] : '';
?>
<div class="inquira-modal" id="inquira-modal" hidden>
	<div class="inquira-modal-overlay" data-inquira-close></div>
	<div class="inquira-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="inquira-modal-title" tabindex="-1">
		<div class="inquira-modal-header">
			<h2 class="inquira-modal-title" id="inquira-modal-title"><?php esc_html_e( 'Complete your order', 'inquira' ); ?></h2>
			<button type="button" class="inquira-modal-close" data-inquira-close aria-label="<?php esc_attr_e( 'Close', 'inquira' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<div class="inquira-modal-body" data-inquira-root="modal">
			<form class="inquira-form" novalidate>
				<?php inquira_get_template( 'form-fields.php', array_merge( $args, array( 'id_prefix' => 'inquira-modal-field' ) ) ); ?>

				<button type="submit" class="inquira-button inquira-button-<?php echo esc_attr( $inquira_channel ); ?> inquira-submit">
					<span class="inquira-button-label">
						<?php
						if ( 'whatsapp' === $inquira_channel ) {
							esc_html_e( 'Continue to WhatsApp', 'inquira' );
						} else {
							esc_html_e( 'Send order', 'inquira' );
						}
						?>
					</span>
				</button>
			</form>
			<div class="inquira-form-result" tabindex="-1" hidden></div>
		</div>
	</div>
</div>
