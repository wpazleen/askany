<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Askany AI Assistant Settings', 'askany' ); ?></h1>
	
	<div class="askany-admin-header">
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

			<div class="askany-stat-box">
				<h3><?php esc_html_e('PDF Statistics', 'askany'); ?></h3>
				<p>
					<?php esc_html_e('Total PDFs:', 'askany'); ?> 
					<strong><?php echo esc_html($pdf_stats['total_pdfs']); ?></strong>
				</p>
				<p>
					<?php esc_html_e('Total Size:', 'askany'); ?> 
					<strong><?php echo esc_html(size_format($pdf_stats['total_size'])); ?></strong>
				</p>
				<p>
					<?php esc_html_e('Last Updated:', 'askany'); ?> 
					<strong><?php echo esc_html($pdf_stats['last_updated']); ?></strong>
				</p>
			</div>
		</div>

		<div class="askany-admin-actions">
			<button type="button" class="button" id="askany-reindex-content">
				<?php esc_html_e('Reindex Content', 'askany'); ?>
			</button>
		</div>
	</div>

	<form id="askany-settings-form">
		<?php wp_nonce_field('askany_admin_nonce', 'askany_nonce'); ?>

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="askany_api_provider">
						<?php esc_html_e('API Provider', 'askany'); ?>
					</label>
				</th>
				<td>
					<select name="askany_api_provider" id="askany_api_provider">
						<option value="deepseek" <?php selected($settings['api_provider'], 'deepseek'); ?>>
							<?php esc_html_e('DeepSeek', 'askany'); ?>
						</option>
						<option value="openai" <?php selected($settings['api_provider'], 'openai'); ?>>
							<?php esc_html_e('OpenAI', 'askany'); ?>
						</option>
					</select>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="askany_api_key">
						<?php esc_html_e('API Key', 'askany'); ?>
					</label>
				</th>
				<td>
					<input type="password" 
							name="askany_api_key" 
							id="askany_api_key" 
							value="<?php echo esc_attr($settings['api_key']); ?>" 
							class="regular-text">
					<button type="button" class="button" id="toggle-api-key"><?php esc_html_e('Show', 'askany'); ?></button>
				</td>
			</tr>

			<tr class="api-url-row">
				<th scope="row">
					<label for="askany_api_url">
						<?php esc_html_e('API URL (Optional)', 'askany'); ?>
					</label>
				</th>
				<td>
					<input type="url" 
							name="askany_api_url" 
							id="askany_api_url" 
							value="<?php echo esc_url($settings['api_url']); ?>" 
							class="regular-text">
					<p class="description">
						<?php esc_html_e('Leave empty to use default API endpoint.', 'askany'); ?>
					</p>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<?php esc_html_e('API Test', 'askany'); ?>
				</th>
				<td>
					<button type="button" class="button" id="askany-ai-connect-test">
						<?php esc_html_e('Test Connection', 'askany'); ?>
					</button>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e('API Status', 'askany'); ?>
				</th>
				<td>
					<label>
						<input type="checkbox" 
								name="askany_api_enabled" 
								id="askany_api_enabled"
								value="1" 
								<?php checked($settings['api_enabled']); ?>>
						<?php esc_html_e('Enable CHAT', 'askany'); ?>
					</label>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<?php esc_html_e('Fallback Mode', 'askany'); ?>
				</th>
				<td>
					<label>
						<input type="checkbox" 
								name="askany_fallback_enabled" 
								id="askany_fallback_enabled"
								value="1" 
								<?php checked($settings['fallback_enabled']); ?>>
						<?php esc_html_e('Enable fallback mode when API is unavailable', 'askany'); ?>
					</label>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<?php esc_html_e('Floating Widget', 'askany'); ?>
				</th>
				<td>
					<label>
						<input type="checkbox" 
								name="askany_floating_widget_enabled" 
								id="askany_floating_widget_enabled"
								value="1" 
								<?php checked($settings['floating_widget_enabled']); ?>>
						<?php esc_html_e('Enable floating chat widget', 'askany'); ?>
					</label>
				</td>
			</tr>

			<tr class="floating-widget-options" style="<?php echo !$settings['floating_widget_enabled'] ? 'display: none;' : ''; ?>">
				<th scope="row">
					<?php esc_html_e('Widget Position', 'askany'); ?>
				</th>
				<td>
					<select name="askany_widget_position" id="askany_widget_position" class="regular-text">
						<option value="bottom-right" <?php selected($settings['widget_position'], 'bottom-right'); ?>><?php esc_html_e('Bottom Right', 'askany'); ?></option>
						<option value="bottom-left" <?php selected($settings['widget_position'], 'bottom-left'); ?>><?php esc_html_e('Bottom Left', 'askany'); ?></option>
					</select>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php _e('Chat Header Text', 'askany'); ?></th>
				<td>
					<input type="text" name="askany_chat_header_text" id="askany_chat_header_text" class="regular-text" value="<?php echo esc_attr($settings['chat_header_text']); ?>" />
					<p class="description"><?php _e('Enter the text to display in the chat widget header.', 'askany'); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php _e('Assistant Avatar', 'askany'); ?></th>
				<td>
					<input type="text" name="askany_assistant_avatar" id="askany_assistant_avatar" class="regular-text" value="<?php echo esc_url($settings['assistant_avatar']); ?>" />
					<button type="button" class="button" id="upload-avatar-button"><?php _e('Upload Image', 'askany'); ?></button>
					<p class="description"><?php _e('Enter the URL of the assistant avatar image or upload a new one.', 'askany'); ?></p>
					<?php if (!empty($settings['assistant_avatar'])): ?>
						<div class="avatar-preview" style="margin-top: 10px;">
							<img src="<?php echo esc_url($settings['assistant_avatar']); ?>" alt="Assistant Avatar" style="max-width: 50px; max-height: 50px;" />
						</div>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary" id="save-settings">
				<?php esc_html_e('Save Settings', 'askany'); ?>
			</button>
		</p>
	</form>
	
	<div class="askany-admin-footer">
		<h3><?php esc_html_e('Shortcode Usage', 'askany'); ?></h3>
		<p><?php esc_html_e('Use the following shortcode to add the chat interface to any post or page:', 'askany'); ?></p>
		<p><?php esc_html_e('or use floating chat widget', 'askany'); ?></p>
		<code>[askany_chat]</code>
		<code>[askany_chat title="Customer Support" theme="dark" position="bottom-right"]</code>
		<p><?php esc_html_e('Optional attributes:', 'askany'); ?></p>
		<ul>
			<li><code>title</code> - <?php esc_html_e('Chat window title', 'askany'); ?></li>
			<li><code>placeholder</code> - <?php esc_html_e('Input placeholder text', 'askany'); ?></li>
			<li><code>button_text</code> - <?php esc_html_e('Send button text', 'askany'); ?></li>
			<li><code>theme</code> - <?php esc_html_e('Theme (light/dark)', 'askany'); ?></li>
			<li><code>position</code> - <?php esc_html_e('Position (inline/bottom-left/bottom-right)', 'askany'); ?></li>
			<li><code>width</code> - <?php esc_html_e('Width (e.g., 350px)', 'askany'); ?></li>
			<li><code>height</code> - <?php esc_html_e('Height (e.g., 500px)', 'askany'); ?></li>
		</ul>
	</div>
</div>
