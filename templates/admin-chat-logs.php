<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Chat Logs', 'askany' ); ?></h1>
	
	<?php if ( empty( $chat_history ) ) : ?>
		<p><?php esc_html_e( 'No chat logs found.', 'askany' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'askany' ); ?></th>
					<th><?php esc_html_e( 'Message', 'askany' ); ?></th>
					<th><?php esc_html_e( 'Response', 'askany' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $chat_history as $log ) : ?>
					<tr>
						<td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $log->created_at ) ) ); ?></td>
						<td><?php echo esc_html( substr($log->message, 0, 100) . (strlen($log->message) > 100 ? '...' : '') ); ?></td>
						<td><?php echo esc_html( substr($log->response, 0, 100) . (strlen($log->response) > 100 ? '...' : '') ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		
		<p>
			<button type="button" class="button" id="askany-clear-chat-history">
				<?php esc_html_e('Clear Chat History', 'askany'); ?>
			</button>
		</p>
	<?php endif; ?>
</div>
