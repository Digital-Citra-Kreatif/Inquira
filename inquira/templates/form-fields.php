<?php
/**
 * Form fields template.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_prefix = isset( $args['id_prefix'] ) ? $args['id_prefix'] : 'inquira-field';
?>
<div class="inquira-form-fields">
	<?php foreach ( $args['fields'] as $inquira_key => $inquira_field ) : ?>
		<?php
		$inquira_id       = $inquira_prefix . '-' . $inquira_key;
		$inquira_value    = isset( $args['values'][ $inquira_key ] ) ? $args['values'][ $inquira_key ] : '';
		$inquira_required = ! empty( $inquira_field['required'] );
		?>
		<div class="inquira-field inquira-field-<?php echo esc_attr( $inquira_key ); ?>">
			<label class="inquira-label" for="<?php echo esc_attr( $inquira_id ); ?>">
				<?php echo esc_html( $inquira_field['label'] ); ?>
				<?php if ( $inquira_required ) : ?>
					<span class="inquira-required" aria-hidden="true">*</span>
				<?php else : ?>
					<span class="inquira-optional"><?php esc_html_e( '(optional)', 'inquira' ); ?></span>
				<?php endif; ?>
			</label>
			<?php if ( 'textarea' === $inquira_field['type'] ) : ?>
				<textarea
					class="inquira-input"
					id="<?php echo esc_attr( $inquira_id ); ?>"
					name="inquira_<?php echo esc_attr( $inquira_key ); ?>"
					rows="3"
					maxlength="<?php echo esc_attr( inquira_get_field_max_length( $inquira_key ) ); ?>"
					placeholder="<?php echo esc_attr( $inquira_field['placeholder'] ); ?>"
					autocomplete="<?php echo esc_attr( $inquira_field['autocomplete'] ); ?>"
					<?php echo $inquira_required ? 'required aria-required="true"' : ''; ?>
				><?php echo esc_textarea( $inquira_value ); ?></textarea>
			<?php else : ?>
				<input
					class="inquira-input"
					id="<?php echo esc_attr( $inquira_id ); ?>"
					type="<?php echo esc_attr( $inquira_field['type'] ); ?>"
					name="inquira_<?php echo esc_attr( $inquira_key ); ?>"
					value="<?php echo esc_attr( $inquira_value ); ?>"
					maxlength="<?php echo esc_attr( inquira_get_field_max_length( $inquira_key ) ); ?>"
					placeholder="<?php echo esc_attr( $inquira_field['placeholder'] ); ?>"
					autocomplete="<?php echo esc_attr( $inquira_field['autocomplete'] ); ?>"
					<?php echo 'tel' === $inquira_field['type'] ? 'inputmode="tel"' : ''; ?>
					<?php echo $inquira_required ? 'required aria-required="true"' : ''; ?>
				>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>

<div class="inquira-field-trap" aria-hidden="true">
	<label for="<?php echo esc_attr( $inquira_prefix ); ?>-website"><?php esc_html_e( 'Website', 'inquira' ); ?></label>
	<input type="text" id="<?php echo esc_attr( $inquira_prefix ); ?>-website" name="inquira_website" value="" tabindex="-1" autocomplete="off">
</div>

<?php if ( ! empty( $args['turnstile'] ) ) : ?>
	<div class="inquira-turnstile"></div>
<?php endif; ?>

<p class="inquira-form-message" role="alert" hidden></p>
