<?php
/**
 * Provide a public-facing view for the plugin
 *
 * This file is used to markup the public-facing chatbot widget.
 *
 * @link       https://yourwebsite.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/public/partials
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get settings
$primary_color = get_option( 'sublimitychat_primary_color', '#0073aa' );
$secondary_color = get_option( 'sublimitychat_secondary_color', '#005177' );
$text_color = get_option( 'sublimitychat_text_color', '#ffffff' );
$position = get_option( 'sublimitychat_chatbot_position', 'bottom-right' );
$title = get_option( 'sublimitychat_chatbot_title', __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ) );
$placeholder = get_option( 'sublimitychat_chatbot_placeholder', __( 'Type your message...', 'sublimity-ai-chatbot-gemini' ) );

// Generate unique nonce for this widget instance
$nonce = wp_create_nonce( 'sublimitychat_nonce' );
?>

<!-- AI Chatbot Widget -->
<div id="wp-ai-chatbot-widget" class="wp-ai-chatbot-widget <?php echo esc_attr( $position ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
	
	<!-- Floating Chat Button -->
	<div id="wp-ai-chatbot-button" class="wp-ai-chatbot-button" aria-label="<?php echo esc_attr( $title ); ?>">
		<span class="wp-ai-chatbot-icon">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M20 2H4C2.9 2 2 2.9 2 4V22L6 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2ZM20 16H5.17L4 17.17V4H20V16Z" fill="currentColor"/>
				<path d="M7 9H17V11H7V9ZM7 12H15V14H7V12Z" fill="currentColor"/>
			</svg>
		</span>
		<span class="wp-ai-chatbot-close-icon" style="display: none;">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="currentColor"/>
			</svg>
		</span>
	</div>

	<!-- Chat Window -->
	<div id="wp-ai-chatbot-window" class="wp-ai-chatbot-window" style="display: none;">
		
		<!-- Header -->
		<div class="wp-ai-chatbot-header">
			<h3 class="wp-ai-chatbot-title"><?php echo esc_html( $title ); ?></h3>
			<div class="wp-ai-chatbot-header-actions">
				<label class="wp-ai-chatbot-toggle-switch" aria-label="<?php esc_attr_e( 'Toggle web search', 'sublimity-ai-chatbot-gemini' ); ?>">
					<input type="checkbox" class="wp-ai-chatbot-web-toggle-checkbox" aria-pressed="false">
					<span class="wp-ai-chatbot-toggle-slider">
						<span class="wp-ai-chatbot-toggle-label-text">Web</span>
					</span>
				</label>
				<button id="wp-ai-chatbot-expand" class="wp-ai-chatbot-header-btn wp-ai-chatbot-expand-btn" aria-pressed="false" aria-label="<?php esc_attr_e( 'Expand chat window', 'sublimity-ai-chatbot-gemini' ); ?>">
					<span class="wp-ai-chatbot-expand-icon" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M5 5H10V7H7V10H5V5Z" fill="currentColor"/>
							<path d="M19 5V10H17V7H14V5H19Z" fill="currentColor"/>
							<path d="M19 19H14V17H17V14H19V19Z" fill="currentColor"/>
							<path d="M5 19V14H7V17H10V19H5Z" fill="currentColor"/>
						</svg>
					</span>
					<span class="wp-ai-chatbot-restore-icon" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M7 7H19V19H7V7ZM9 9V17H17V9H9Z" fill="currentColor"/>
							<path d="M5 5H15V7H7V15H5V5Z" fill="currentColor"/>
						</svg>
					</span>
				</button>
				<button id="wp-ai-chatbot-minimize" class="wp-ai-chatbot-header-btn wp-ai-chatbot-minimize-btn" aria-label="<?php esc_attr_e( 'Minimize chat', 'sublimity-ai-chatbot-gemini' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M19 13H5V11H19V13Z" fill="currentColor"/>
					</svg>
				</button>
			</div>
		</div>

		<!-- Messages Container -->
		<div id="wp-ai-chatbot-messages" class="wp-ai-chatbot-messages">
			<div class="wp-ai-chatbot-message wp-ai-chatbot-bot-message">
				<div class="wp-ai-chatbot-message-content">
					<?php esc_html_e( 'Hello! How can I help you today?', 'sublimity-ai-chatbot-gemini' ); ?>
				</div>
			</div>
		</div>

		<!-- Typing Indicator -->
		<div id="wp-ai-chatbot-typing" class="wp-ai-chatbot-typing" style="display: none;">
			<div class="wp-ai-chatbot-typing-content">
				<span class="wp-ai-chatbot-typing-dot"></span>
				<span class="wp-ai-chatbot-typing-dot"></span>
				<span class="wp-ai-chatbot-typing-dot"></span>
			</div>
		</div>

		<!-- Input Form -->
		<form id="wp-ai-chatbot-form" class="wp-ai-chatbot-form">
			<div class="wp-ai-chatbot-input-container">
				<textarea 
					id="wp-ai-chatbot-input" 
					class="wp-ai-chatbot-input" 
					placeholder="<?php echo esc_attr( $placeholder ); ?>"
					rows="1"
					maxlength="1000"
					required
				></textarea>
				<button type="submit" id="wp-ai-chatbot-send" class="wp-ai-chatbot-send-btn" aria-label="<?php esc_attr_e( 'Send message', 'sublimity-ai-chatbot-gemini' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M2.01 21L23 12 2.01 3 2 10L17 12 2 14L2.01 21Z" fill="currentColor"/>
					</svg>
				</button>
			</div>
		</form>

	</div>

</div>
