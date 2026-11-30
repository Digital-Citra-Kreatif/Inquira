<?php
/**
 * Ordera modal form.
 *
 * Override by copying to yourtheme/ordera/modal-form.php.
 * Keep the `data-*` attributes and field names: the script relies on them.
 *
 * @package Ordera
 *
 * @var array $args {
 *     @type array $fields    Fields keyed by name: label, type, autocomplete, show (channels), required (channels).
 *     @type array $values    Prefilled values keyed by field name.
 *     @type bool  $turnstile Whether Cloudflare Turnstile is active.
 * }
 */

defined( 'ABSPATH' ) || exit;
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
		<div class="ordera-modal-body">
			<form class="ordera-form" novalidate>
				<?php foreach ( $args['fields'] as $ordera_key => $ordera_field ) : ?>
					<?php
					$ordera_id    = 'ordera-field-' . $ordera_key;
					$ordera_value = isset( $args['values'][ $ordera_key ] ) ? $args['values'][ $ordera_key ] : '';
					?>
					<div
						class="ordera-field ordera-field-<?php echo esc_attr( $ordera_key ); ?>"
						data-ordera-show="<?php echo esc_attr( implode( ' ', $ordera_field['show'] ) ); ?>"
						data-ordera-required="<?php echo esc_attr( implode( ' ', $ordera_field['required'] ) ); ?>"
					>
						<label class="ordera-label" for="<?php echo esc_attr( $ordera_id ); ?>">
							<?php echo esc_html( $ordera_field['label'] ); ?>
							<span class="ordera-required" aria-hidden="true" hidden>*</span>
						</label>
						<?php if ( 'textarea' === $ordera_field['type'] ) : ?>
							<textarea
								class="ordera-input"
								id="<?php echo esc_attr( $ordera_id ); ?>"
								name="ordera_<?php echo esc_attr( $ordera_key ); ?>"
								rows="3"
								autocomplete="<?php echo esc_attr( $ordera_field['autocomplete'] ); ?>"
							><?php echo esc_textarea( $ordera_value ); ?></textarea>
						<?php else : ?>
							<input
								class="ordera-input"
								id="<?php echo esc_attr( $ordera_id ); ?>"
								type="<?php echo esc_attr( $ordera_field['type'] ); ?>"
								name="ordera_<?php echo esc_attr( $ordera_key ); ?>"
								value="<?php echo esc_attr( $ordera_value ); ?>"
								autocomplete="<?php echo esc_attr( $ordera_field['autocomplete'] ); ?>"
								<?php echo 'tel' === $ordera_field['type'] ? 'inputmode="tel"' : ''; ?>
							>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<div class="ordera-field-trap" aria-hidden="true">
					<label for="ordera-field-website"><?php esc_html_e( 'Website', 'ordera' ); ?></label>
					<input type="text" id="ordera-field-website" name="ordera_website" value="" tabindex="-1" autocomplete="off">
				</div>

				<?php if ( ! empty( $args['turnstile'] ) ) : ?>
					<div class="ordera-turnstile"></div>
				<?php endif; ?>

				<p class="ordera-form-message" role="alert" hidden></p>

				<button type="submit" class="ordera-button ordera-submit">
					<span class="ordera-submit-label"><?php esc_html_e( 'Send order', 'ordera' ); ?></span>
				</button>
			</form>
			<div class="ordera-modal-result" tabindex="-1" hidden></div>
		</div>
	</div>
</div>
