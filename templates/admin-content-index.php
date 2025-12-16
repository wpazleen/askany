<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Content Index Management', 'askany' ); ?></h1>
	
	<div class="askany-admin-stats">
		<div class="askany-stat-box">
			<h3><?php esc_html_e('Content Statistics', 'askany'); ?></h3>
			<p>
				<?php esc_html_e('Posts:', 'askany'); ?> 
				<strong><?php echo esc_html($content_stats['posts']); ?></strong>
			</p>
			<p>
				<?php esc_html_e('Comments:', 'askany'); ?> 
				<strong><?php echo esc_html($content_stats['comments']); ?></strong>
			</p>
			<p>
				<?php esc_html_e('Products:', 'askany'); ?> 
				<strong><?php echo esc_html($content_stats['products']); ?></strong>
			</p>
		</div>
	</div>
	
	<div class="card">
		<h2><?php esc_html_e( 'Index Management', 'askany' ); ?></h2>
		<p><?php esc_html_e( 'Rebuild the content index to ensure the chat assistant has access to the latest content.', 'askany' ); ?></p>
		
		<div class="askany-admin-actions">
			<button type="button" class="button button-primary" id="askany-reindex-content">
				<?php esc_html_e('Reindex Content', 'askany'); ?>
			</button>
		</div>
		
		<p class="description">
			<?php esc_html_e( 'Note: Rebuilding the index may take some time depending on the amount of content on your site.', 'askany' ); ?>
		</p>
	</div>
</div>
