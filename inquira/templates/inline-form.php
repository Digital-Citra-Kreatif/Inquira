<?php
/**
 * Inline form template.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;
?>
<div
	class="inquira-inline"
	data-inquira-root="inline"
	<?php if ( ! empty( $args['product_id'] ) ) : ?>
		data-inquira-product="<?php echo esc_attr( $args['product_id'] ); ?>"
	<?php endif; ?>
>
	<form class="inquira-form" novalidate>
		<?php if ( '' !== $args['title'] ) : ?>
			<h3 class="inquira-inline-title"><?php echo esc_html( $args['title'] ); ?></h3>
		<?php endif; ?>
		<?php if ( '' !== $args['description'] ) : ?>
			<p class="inquira-inline-description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>

		<?php inquira_get_template( 'form-fields.php', array_merge( $args, array( 'id_prefix' => 'inquira-inline-field' ) ) ); ?>

		<?php if ( ! empty( $args['show_buttons'] ) ) : ?>
			<div class="inquira-form-actions">
				<button type="submit" class="inquira-button inquira-button-<?php echo esc_attr( $args['channel'] ); ?> inquira-submit">
					<span class="inquira-button-label"><?php echo esc_html( $args['label'] ); ?></span>
				</button>
			</div>
		<?php endif; ?>
	</form>
	<div class="inquira-form-result" tabindex="-1" hidden></div>
</div>
