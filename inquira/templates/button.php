<?php
/**
 * Button template.
 *
 * @package Inquira
 * @var array $args Template args.
 */

defined( 'ABSPATH' ) || exit;

$inquira_channel = $args['channel'];
?>
<button
	type="button"
	class="inquira-button inquira-button-<?php echo esc_attr( $inquira_channel ); ?>"
	data-inquira-open="<?php echo esc_attr( $inquira_channel ); ?>"
	data-inquira-context="<?php echo esc_attr( $args['context'] ); ?>"
	<?php if ( ! empty( $args['product_id'] ) ) : ?>
		data-inquira-product="<?php echo esc_attr( $args['product_id'] ); ?>"
	<?php endif; ?>
>
	<span class="inquira-button-icon" aria-hidden="true">
		<?php if ( 'whatsapp' === $inquira_channel ) : ?>
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.7-5.1A8.5 8.5 0 1 1 21 11.5z"/></svg>
		<?php else : ?>
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
		<?php endif; ?>
	</span>
	<span class="inquira-button-label"><?php echo esc_html( $args['label'] ); ?></span>
</button>
