<?php
/**
 * Inline form template.
 *
 * @package Ordera
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ordera-inline" data-ordera-root="inline" data-ordera-channel="<?php echo esc_attr( (string) key( $args['channels'] ) ); ?>">
	<form class="ordera-form" novalidate>
		<?php if ( '' !== $args['title'] ) : ?>
			<h3 class="ordera-inline-title"><?php echo esc_html( $args['title'] ); ?></h3>
		<?php endif; ?>
		<?php if ( '' !== $args['description'] ) : ?>
			<p class="ordera-inline-description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>

		<?php ordera_get_template( 'form-fields.php', array_merge( $args, array( 'id_prefix' => 'ordera-inline-field' ) ) ); ?>

		<?php if ( ! empty( $args['show_buttons'] ) ) : ?>
			<div class="ordera-form-actions">
				<?php foreach ( $args['channels'] as $ordera_channel => $ordera_label ) : ?>
					<button type="submit" class="ordera-button ordera-button-<?php echo esc_attr( $ordera_channel ); ?> ordera-submit" data-ordera-channel="<?php echo esc_attr( $ordera_channel ); ?>">
						<span class="ordera-button-label"><?php echo esc_html( $ordera_label ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</form>
	<div class="ordera-form-result" tabindex="-1" hidden></div>
</div>
