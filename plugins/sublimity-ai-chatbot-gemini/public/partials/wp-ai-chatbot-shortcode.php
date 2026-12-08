<?php
/**
 * Provide a shortcode view for the plugin
 *
 * This file is used to markup the public-facing chatbot shortcode.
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
$title = get_option( 'sublimitychat_chatbot_title', __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ) );
$placeholder = get_option( 'sublimitychat_chatbot_placeholder', __( 'Type your message...', 'sublimity-ai-chatbot-gemini' ) );

// Get shortcode attributes
$height = isset( $atts['height'] ) ? intval( $atts['height'] ) : 400;
$width = isset( $atts['width'] ) ? esc_attr( $atts['width'] ) : '100%';
$inline = isset( $atts['inline'] ) && $atts['inline'] === 'true';

// Generate unique nonce for this shortcode instance
$nonce = wp_create_nonce( 'sublimitychat_nonce' );
?>

<!-- AI Chatbot Shortcode -->
<div id="<?php echo esc_attr( $widget_id ); ?>" class="wp-ai-chatbot-shortcode" data-nonce="<?php echo esc_attr( $nonce ); ?>" style="width: <?php echo esc_attr( $width ); ?>; height: <?php echo esc_attr( $height ); ?>px;">
	
	<!-- Chat Container -->
	<div class="wp-ai-chatbot-shortcode-container">
		
		<!-- Header -->
		<div class="wp-ai-chatbot-shortcode-header">
			<h3 class="wp-ai-chatbot-shortcode-title"><?php echo esc_html( $title ); ?></h3>
			<div class="wp-ai-chatbot-header-actions">
				<button type="button" class="wp-ai-chatbot-header-btn wp-ai-chatbot-web-toggle" aria-pressed="false" aria-label="<?php esc_attr_e( 'Toggle web search', 'sublimity-ai-chatbot-gemini' ); ?>">
					<span class="wp-ai-chatbot-web-toggle-icon" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M12 2C6.48 2 2 6.5 2 12.02C2 17.54 6.48 22.02 12 22.02C17.52 22.02 22 17.54 22 12.02C22 6.5 17.52 2 12 2ZM12 20.02C7.58 20.02 4 16.44 4 12.02C4 7.6 7.58 4.02 12 4.02C16.42 4.02 20 7.6 20 12.02C20 16.44 16.42 20.02 12 20.02Z" fill="currentColor"/>
							<path d="M12 6.02C9.24 6.02 6.92 8.01 6.3 10.59H8.39C8.96 9.14 10.35 7.98 12 7.98C13.29 7.98 14.43 8.59 15.16 9.52L13 11.69H18V6.69L16.22 8.47C15.15 7.15 13.66 6.02 12 6.02Z" fill="currentColor"/>
						</svg>
					</span>
					<span class="wp-ai-chatbot-web-toggle-label"><?php esc_html_e( 'Web Search', 'sublimity-ai-chatbot-gemini' ); ?></span>
					<span class="wp-ai-chatbot-web-toggle-status">Off</span>
				</button>
			</div>
		</div>

		<!-- Messages Container -->
		<div class="wp-ai-chatbot-shortcode-messages">
			<div class="wp-ai-chatbot-message wp-ai-chatbot-bot-message">
				<div class="wp-ai-chatbot-message-content">
					<?php esc_html_e( 'Hello! How can I help you today?', 'sublimity-ai-chatbot-gemini' ); ?>
				</div>
			</div>
		</div>

		<!-- Typing Indicator -->
		<div class="wp-ai-chatbot-shortcode-typing" style="display: none;">
			<div class="wp-ai-chatbot-typing-content">
				<span class="wp-ai-chatbot-typing-dot"></span>
				<span class="wp-ai-chatbot-typing-dot"></span>
				<span class="wp-ai-chatbot-typing-dot"></span>
			</div>
		</div>

		<!-- Input Form -->
		<form class="wp-ai-chatbot-shortcode-form">
			<div class="wp-ai-chatbot-shortcode-input-container">
				<textarea 
					class="wp-ai-chatbot-shortcode-input" 
					placeholder="<?php echo esc_attr( $placeholder ); ?>"
					rows="1"
					maxlength="1000"
					required
				></textarea>
				<button type="submit" class="wp-ai-chatbot-shortcode-send-btn" aria-label="<?php esc_attr_e( 'Send message', 'sublimity-ai-chatbot-gemini' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M2.01 21L23 12 2.01 3 2 10L17 12 2 14L2.01 21Z" fill="currentColor"/>
					</svg>
				</button>
			</div>
		</form>

	</div>

</div> 