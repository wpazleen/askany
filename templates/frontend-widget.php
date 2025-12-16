<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="askany-chat-widget <?php echo esc_attr( $atts['position'] ); ?> <?php echo esc_attr( 'theme-' . $theme ); ?>" data-position="<?php echo esc_attr( $atts['position'] ); ?>" data-api-provider="<?php echo esc_attr($settings['api_provider']); ?>" data-fallback-enabled="<?php echo esc_attr($settings['fallback_enabled'] ? 'true' : 'false'); ?>">
	<?php if ( 'inline' !== $atts['position'] ) : ?>
		<div class="askany-chat-toggle">
			<div class="toggle-icon-container">
				<span class="askany-chat-icon">
					<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
					</svg>
				</span>
				<span class="notification-badge"><?php esc_html_e( '1', 'askany' ); ?></span>
			</div>
		</div>
	<?php endif; ?>
	
	<div class="askany-chat-container" 
	<?php
	if ( 'inline' !== $atts['position'] ) {
		echo 'style="display: none;"'; }
	?>
	>
		<div class="askany-chat-header">
			<div class="header-left">
				<div class="assistant-avatar">
					<?php if (!empty($settings['assistant_avatar'])) : ?>
						<img src="<?php echo esc_url($settings['assistant_avatar']); ?>" alt="<?php esc_attr_e('Assistant Avatar', 'askany'); ?>" />
					<?php else : ?>
						<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"></circle>
							<path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
							<line x1="9" y1="9" x2="9.01" y2="9"></line>
							<line x1="15" y1="9" x2="15.01" y2="9"></line>
						</svg>
					<?php endif; ?>
				</div>
				<div class="header-info">
					<h3><?php echo esc_html( $header_text ); ?></h3>
					<span class="status-indicator"><?php esc_html_e( 'Online', 'askany' ); ?></span>
				</div>
			</div>
			<div class="header-actions">
				
				<?php if ( 'inline' !== $atts['position'] ) : ?>
					<button class="action-btn minimize-btn" title="<?php esc_attr_e('Minimize', 'askany'); ?>">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<line x1="5" y1="12" x2="19" y2="12"></line>
						</svg>
					</button>
					<button class="action-btn expand-btn" title="<?php esc_attr_e('Expand', 'askany'); ?>">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M15 3h6v6"></path>
							<path d="M9 21H3v-6"></path>
							<path d="M21 3l-7 7"></path>
							<path d="M3 21l7-7"></path>
						</svg>
					</button>
					<button class="action-btn askany-chat-close" title="<?php esc_attr_e('Close', 'askany'); ?>">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<line x1="18" y1="6" x2="6" y2="18"></line>
							<line x1="6" y1="6" x2="18" y2="18"></line>
						</svg>
					</button>
				<?php endif; ?>
			</div>
		</div>
		
		<div class="askany-chat-messages"></div>
		
		<div class="suggested-prompts">
			<div class="prompt-header">
				<div class="prompt-label"><?php esc_html_e( 'Suggested Questions:', 'askany' ); ?></div>
				<button class="close-prompts-btn" title="<?php esc_attr_e('Close suggestions', 'askany'); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<line x1="18" y1="6" x2="6" y2="18"></line>
						<line x1="6" y1="6" x2="18" y2="18"></line>
					</svg>
				</button>
			</div>
			<div class="prompt-items">
				<button class="prompt-item"><?php esc_html_e( 'How can I track my order?', 'askany' ); ?></button>
				<button class="prompt-item"><?php esc_html_e( 'What\'s your return policy?', 'askany' ); ?></button>
				<button class="prompt-item"><?php esc_html_e( 'Do you have any discount codes?', 'askany' ); ?></button>
			</div>
		</div>
		
		<div class="askany-chat-products"></div>
		
		<div class="askany-chat-input">
			<form id="askany-chat-form">
				<div class="input-container">
					<button type="button" class="attachment-btn">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
						</svg>
					</button>
					<input type="text" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" required />
					<button type="button" class="emoji-btn">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"></circle>
							<path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
							<line x1="9" y1="9" x2="9.01" y2="9"></line>
							<line x1="15" y1="9" x2="15.01" y2="9"></line>
						</svg>
					</button>
				</div>
				<button type="submit" class="send-btn">
					<?php echo esc_html( $atts['button_text'] ); ?>
				</button>
			</form>
		</div>
		
		<div class="emoji-picker">
			<div class="emoji-group">
				<span class="emoji" data-emoji="😊">😊</span>
				<span class="emoji" data-emoji="👍">👍</span>
				<span class="emoji" data-emoji="❤️">❤️</span>
				<span class="emoji" data-emoji="🙏">🙏</span>
				<span class="emoji" data-emoji="😂">😂</span>
				<span class="emoji" data-emoji="🔥">🔥</span>
				<span class="emoji" data-emoji="✨">✨</span>
				<span class="emoji" data-emoji="🎉">🎉</span>
			</div>
		</div>
		
		<div class="chat-footer">
			<span class="powered-by"><?php esc_html_e( 'Powered by Ask Any', 'askany' ); ?></span>
		</div>
	</div>
</div>
