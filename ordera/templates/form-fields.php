<?php
/**
 * Form fields template.
 *
 * @package Ordera
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$ordera_prefix = isset( $args['id_prefix'] ) ? $args['id_prefix'] : 'ordera-field';
?>
<div class="ordera-form-fields">
	<?php foreach ( $args['fields'] as $ordera_key => $ordera_field ) : ?>
		<?php
		$ordera_id    = $ordera_prefix . '-' . $ordera_key;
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
				<span class="ordera-optional" hidden><?php esc_html_e( '(optional)', 'ordera' ); ?></span>
			</label>
			<?php if ( 'textarea' === $ordera_field['type'] ) : ?>
				<textarea
					class="ordera-input"
					id="<?php echo esc_attr( $ordera_id ); ?>"
					name="ordera_<?php echo esc_attr( $ordera_key ); ?>"
					rows="3"
					placeholder="<?php echo esc_attr( $ordera_field['placeholder'] ); ?>"
					autocomplete="<?php echo esc_attr( $ordera_field['autocomplete'] ); ?>"
				><?php echo esc_textarea( $ordera_value ); ?></textarea>
			<?php else : ?>
				<input
					class="ordera-input"
					id="<?php echo esc_attr( $ordera_id ); ?>"
					type="<?php echo esc_attr( $ordera_field['type'] ); ?>"
					name="ordera_<?php echo esc_attr( $ordera_key ); ?>"
					value="<?php echo esc_attr( $ordera_value ); ?>"
					placeholder="<?php echo esc_attr( $ordera_field['placeholder'] ); ?>"
					autocomplete="<?php echo esc_attr( $ordera_field['autocomplete'] ); ?>"
					<?php echo 'tel' === $ordera_field['type'] ? 'inputmode="tel"' : ''; ?>
				>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>

<div class="ordera-field-trap" aria-hidden="true">
	<label for="<?php echo esc_attr( $ordera_prefix ); ?>-website"><?php esc_html_e( 'Website', 'ordera' ); ?></label>
	<input type="text" id="<?php echo esc_attr( $ordera_prefix ); ?>-website" name="ordera_website" value="" tabindex="-1" autocomplete="off">
</div>

<?php if ( ! empty( $args['turnstile'] ) ) : ?>
	<div class="ordera-turnstile"></div>
<?php endif; ?>

<p class="ordera-form-message" role="alert" hidden></p>
