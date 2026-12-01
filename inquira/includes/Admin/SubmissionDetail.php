<?php
/**
 * Submission detail.
 *
 * @package Inquira
 */

namespace Inquira\Admin;

use Inquira\Submission\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Submission detail.
 */
class SubmissionDetail {

	/**
	 * Handle actions.
	 *
	 * @return void
	 */
	public function handle_actions() {
		if ( ! current_user_can( Menu::CAPABILITY ) || empty( $_POST['inquira_detail_action'] ) ) {
			return;
		}

		$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

		check_admin_referer( 'inquira_detail_' . $id );

		$repository = new Repository();
		$action     = sanitize_key( wp_unslash( $_POST['inquira_detail_action'] ) );
		$message    = '';

		if ( 'update_status' === $action && isset( $_POST['inquira_status'] ) ) {
			$status = sanitize_key( wp_unslash( $_POST['inquira_status'] ) );

			if ( $repository->update_status( $id, $status, get_current_user_id() ) ) {
				$message = 'status';
			}
		}

		if ( 'add_note' === $action && isset( $_POST['inquira_note'] ) ) {
			$note = sanitize_textarea_field( wp_unslash( $_POST['inquira_note'] ) );

			if ( '' !== $note && $repository->get( $id ) && $repository->add_note( $id, $note, 'note', get_current_user_id() ) ) {
				$message = 'note';
			}
		}

		wp_safe_redirect(
			inquira_admin_url(
				array_filter(
					array(
						'action'         => 'view',
						'id'             => $id,
						'inquira_message' => $message,
					)
				)
			)
		);
		exit;
	}

	/**
	 * Render output.
	 *
	 * @param int $id ID.
	 * @return void
	 */
	public function render( $id ) {
		$repository = new Repository();
		$submission = $id ? $repository->get( $id ) : null;
		?>
		<div class="wrap inquira-admin">
			<?php if ( ! $submission ) : ?>
				<h1><?php esc_html_e( 'Submission not found', 'inquira' ); ?></h1>
				<p><a href="<?php echo esc_url( inquira_admin_url() ); ?>"><?php esc_html_e( 'Back to submissions', 'inquira' ); ?></a></p>
			<?php else : ?>
				<?php $this->render_submission( $submission, $repository->get_notes( $submission->id ) ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render submission.
	 *
	 * @param object   $submission Submission.
	 * @param object[] $notes      Notes.
	 * @return void
	 */
	private function render_submission( $submission, array $notes ) {
		$price_args = array( 'currency' => $submission->currency );
		$order      = $submission->order_id ? wc_get_order( $submission->order_id ) : false;
		$user       = $submission->user_id ? get_userdata( $submission->user_id ) : false;
		$delete_url = wp_nonce_url(
			inquira_admin_url(
				array(
					'action' => 'delete',
					'id'     => $submission->id,
				)
			),
			'inquira_delete_' . $submission->id
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$message = isset( $_GET['inquira_message'] ) ? sanitize_key( wp_unslash( $_GET['inquira_message'] ) ) : '';
		?>
		<h1 class="wp-heading-inline">
			<?php
			/* translators: %d: submission ID. */
			echo esc_html( sprintf( __( 'Submission #%d', 'inquira' ), $submission->id ) );
			?>
		</h1>
		<a href="<?php echo esc_url( inquira_admin_url() ); ?>" class="page-title-action"><?php esc_html_e( 'Back to submissions', 'inquira' ); ?></a>
		<hr class="wp-header-end">

		<?php if ( 'status' === $message ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Status updated.', 'inquira' ); ?></p></div>
		<?php elseif ( 'note' === $message ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Note added.', 'inquira' ); ?></p></div>
		<?php endif; ?>

		<div class="inquira-detail">
			<div class="inquira-detail-main">
				<div class="inquira-card">
					<h2 class="inquira-card-title"><?php esc_html_e( 'Customer', 'inquira' ); ?></h2>
					<table class="inquira-data">
						<tbody>
							<tr>
								<th scope="row"><?php esc_html_e( 'Name', 'inquira' ); ?></th>
								<td>
									<?php echo esc_html( $submission->name ); ?>
									<?php if ( $user ) : ?>
										(<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->user_login ); ?></a>)
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'WhatsApp', 'inquira' ); ?></th>
								<td>
									<?php if ( '' !== (string) $submission->phone ) : ?>
										<a href="<?php echo esc_url( 'https://wa.me/' . $submission->phone ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $submission->phone ); ?></a>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Email', 'inquira' ); ?></th>
								<td>
									<?php if ( $submission->email ) : ?>
										<a href="<?php echo esc_url( 'mailto:' . $submission->email ); ?>"><?php echo esc_html( $submission->email ); ?></a>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
							<?php if ( ! empty( $submission->company ) ) : ?>
								<tr>
									<th scope="row"><?php esc_html_e( 'Company', 'inquira' ); ?></th>
									<td><?php echo esc_html( $submission->company ); ?></td>
								</tr>
							<?php endif; ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Address', 'inquira' ); ?></th>
								<td><?php echo $submission->address ? nl2br( esc_html( $submission->address ) ) : '&mdash;'; ?></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Note', 'inquira' ); ?></th>
								<td><?php echo $submission->note ? nl2br( esc_html( $submission->note ) ) : '&mdash;'; ?></td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="inquira-card">
					<h2 class="inquira-card-title"><?php esc_html_e( 'Items', 'inquira' ); ?></h2>
					<table class="widefat striped inquira-items">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Product', 'inquira' ); ?></th>
								<th scope="col"><?php esc_html_e( 'SKU', 'inquira' ); ?></th>
								<th scope="col" class="inquira-number"><?php esc_html_e( 'Price', 'inquira' ); ?></th>
								<th scope="col" class="inquira-number"><?php esc_html_e( 'Quantity', 'inquira' ); ?></th>
								<th scope="col" class="inquira-number"><?php esc_html_e( 'Subtotal', 'inquira' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $submission->items as $item ) : ?>
								<?php $edit_link = ! empty( $item['product_id'] ) ? get_edit_post_link( (int) $item['product_id'] ) : ''; ?>
								<tr>
									<td>
										<?php if ( $edit_link ) : ?>
											<a href="<?php echo esc_url( $edit_link ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $item['name'] ); ?>
										<?php endif; ?>
										<?php if ( ! empty( $item['attributes'] ) ) : ?>
											<?php foreach ( (array) $item['attributes'] as $label => $value ) : ?>
												<br><small><?php echo esc_html( $label . ': ' . $value ); ?></small>
											<?php endforeach; ?>
										<?php endif; ?>
									</td>
									<td><?php echo ! empty( $item['sku'] ) ? esc_html( $item['sku'] ) : '&mdash;'; ?></td>
									<td class="inquira-number"><?php echo wp_kses_post( wc_price( $item['price'], $price_args ) ); ?></td>
									<td class="inquira-number"><?php echo esc_html( $item['qty'] ); ?></td>
									<td class="inquira-number"><?php echo wp_kses_post( wc_price( $item['subtotal'], $price_args ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
						<tfoot>
							<tr>
								<th scope="row" colspan="4" class="inquira-number"><?php esc_html_e( 'Total', 'inquira' ); ?></th>
								<td class="inquira-number"><strong><?php echo wp_kses_post( wc_price( $submission->total, $price_args ) ); ?></strong></td>
							</tr>
						</tfoot>
					</table>
				</div>

				<div class="inquira-card">
					<h2 class="inquira-card-title"><?php esc_html_e( 'Source', 'inquira' ); ?></h2>
					<table class="inquira-data">
						<tbody>
							<tr>
								<th scope="row"><?php esc_html_e( 'Page', 'inquira' ); ?></th>
								<td>
									<?php if ( $submission->source_url ) : ?>
										<a href="<?php echo esc_url( $submission->source_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $submission->source_url ); ?></a>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
							<?php foreach ( $submission->utm as $utm_key => $utm_value ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $utm_key ); ?></th>
									<td><?php echo esc_html( $utm_value ); ?></td>
								</tr>
							<?php endforeach; ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'IP address', 'inquira' ); ?></th>
								<td><?php echo esc_html( $submission->ip_address ); ?></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'User agent', 'inquira' ); ?></th>
								<td><?php echo esc_html( $submission->user_agent ); ?></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<div class="inquira-detail-side">
				<div class="inquira-card">
					<h2 class="inquira-card-title"><?php esc_html_e( 'Summary', 'inquira' ); ?></h2>
					<table class="inquira-data">
						<tbody>
							<tr>
								<th scope="row"><?php esc_html_e( 'Date', 'inquira' ); ?></th>
								<td><?php echo esc_html( inquira_format_datetime( $submission->created_at ) ); ?></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Channel', 'inquira' ); ?></th>
								<td><span class="inquira-badge inquira-badge-<?php echo esc_attr( $submission->channel ); ?>"><?php echo esc_html( inquira_get_channel_label( $submission->channel ) ); ?></span></td>
							</tr>
							<?php if ( $submission->wa_target ) : ?>
								<tr>
									<th scope="row"><?php esc_html_e( 'Sent to', 'inquira' ); ?></th>
									<td><?php echo esc_html( $submission->wa_target ); ?></td>
								</tr>
							<?php endif; ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Order', 'inquira' ); ?></th>
								<td>
									<?php if ( $order ) : ?>
										<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
										(<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>)
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
						</tbody>
					</table>

					<form method="post" class="inquira-status-form">
						<?php wp_nonce_field( 'inquira_detail_' . $submission->id ); ?>
						<input type="hidden" name="inquira_detail_action" value="update_status">
						<label for="inquira-status"><?php esc_html_e( 'Status', 'inquira' ); ?></label>
						<select name="inquira_status" id="inquira-status">
							<?php foreach ( inquira_get_statuses() as $status => $label ) : ?>
								<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $submission->status, $status ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php submit_button( __( 'Update', 'inquira' ), 'primary', 'submit', false ); ?>
					</form>

					<p class="inquira-delete">
						<a href="<?php echo esc_url( $delete_url ); ?>" class="inquira-delete-link"><?php esc_html_e( 'Delete submission', 'inquira' ); ?></a>
					</p>
				</div>

				<div class="inquira-card">
					<h2 class="inquira-card-title"><?php esc_html_e( 'Notes and history', 'inquira' ); ?></h2>

					<form method="post" class="inquira-note-form">
						<?php wp_nonce_field( 'inquira_detail_' . $submission->id ); ?>
						<input type="hidden" name="inquira_detail_action" value="add_note">
						<label class="screen-reader-text" for="inquira-note"><?php esc_html_e( 'Internal note', 'inquira' ); ?></label>
						<textarea name="inquira_note" id="inquira-note" rows="3" required></textarea>
						<?php submit_button( __( 'Add note', 'inquira' ), 'secondary', 'submit', false ); ?>
					</form>

					<?php if ( empty( $notes ) ) : ?>
						<p class="inquira-empty"><?php esc_html_e( 'No notes yet.', 'inquira' ); ?></p>
					<?php else : ?>
						<ul class="inquira-notes">
							<?php foreach ( $notes as $note ) : ?>
								<?php $author = $note->author_id ? get_userdata( (int) $note->author_id ) : false; ?>
								<li class="inquira-note inquira-note-<?php echo esc_attr( str_replace( '_', '-', $note->type ) ); ?>">
									<div class="inquira-note-content"><?php echo nl2br( esc_html( $note->content ) ); ?></div>
									<div class="inquira-note-meta">
										<?php echo esc_html( inquira_format_datetime( $note->created_at ) ); ?>
										&middot;
										<?php echo esc_html( $author ? $author->display_name : __( 'System', 'inquira' ) ); ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
