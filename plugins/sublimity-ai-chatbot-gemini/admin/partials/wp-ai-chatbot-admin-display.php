<?php
/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/admin/partials
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}
?>

<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
	
	<div class="wp-ai-chatbot-admin-container">
		<div class="wp-ai-chatbot-main-content">
			<?php
			$api_key = get_option( 'sublimitychat_gemini_api_key', '' );
			$backend_client = new SublimityChat_Backend_Client();
			$backend_url = get_option( 'sublimitychat_backend_api_url', SUBLIMITYCHAT_DEFAULT_BACKEND_URL );
			$backend_key = get_option( 'sublimitychat_backend_api_key', '' );
			$backend_configured = $backend_client->is_configured();

			if ( ! $backend_configured ) {
				?>
				<div class="notice notice-warning">
					<p>
						<strong><?php esc_html_e( 'Backend Connection Required', 'sublimity-ai-chatbot-gemini' ); ?></strong>
						<?php esc_html_e( 'Enter your backend API URL and tenant API key to enable content sync and chat.', 'sublimity-ai-chatbot-gemini' ); ?>
					</p>
				</div>
				<?php
			} elseif ( empty( $api_key ) ) {
				?>
				<div class="notice notice-info">
					<p>
						<strong><?php esc_html_e( 'Optional: Gemini Fallback', 'sublimity-ai-chatbot-gemini' ); ?></strong>
						<?php esc_html_e( 'You can provide a Gemini API key for fallback responses if the backend is unreachable.', 'sublimity-ai-chatbot-gemini' ); ?>
					</p>
				</div>
				<?php
			}

			// Show settings saved notice
			if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved successfully!', 'sublimity-ai-chatbot-gemini' ); ?></p>
				</div>
				<?php
			}
			?>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'wp-ai-chatbot-settings' );
				do_settings_sections( 'wp-ai-chatbot-settings' );
				submit_button();
				?>
			</form>
		</div>

		<div class="wp-ai-chatbot-sidebar">
			<div class="postbox">
				<h3 class="hndle"><?php esc_html_e( 'Quick Start Guide', 'sublimity-ai-chatbot-gemini' ); ?></h3>
				<div class="inside">
					<ol>
						<li><?php esc_html_e( 'Deploy the backend service and create a tenant API key.', 'sublimity-ai-chatbot-gemini' ); ?></li>
						<li>
							<?php
							printf(
								wp_kses(
									__( 'Enter the Backend API URL and API key below (managed OmniBot SaaS default: <code>%s</code>).', 'sublimity-ai-chatbot-gemini' ),
									array( 'code' => array() )
								),
								esc_html( SUBLIMITYCHAT_DEFAULT_BACKEND_URL )
							);
							?>
						</li>
						<li><?php esc_html_e( 'Optionally add a Gemini API key for fallback responses.', 'sublimity-ai-chatbot-gemini' ); ?></li>
						<li><?php esc_html_e( 'Enable the chatbot in appearance settings.', 'sublimity-ai-chatbot-gemini' ); ?></li>
						<li><?php esc_html_e( 'Save settings and test on your frontend.', 'sublimity-ai-chatbot-gemini' ); ?></li>
					</ol>
				</div>
			</div>

			<div class="postbox">
				<h3 class="hndle"><?php esc_html_e( 'Shortcode Usage', 'sublimity-ai-chatbot-gemini' ); ?></h3>
				<div class="inside">
					<p><?php esc_html_e( 'Use this shortcode to embed the chatbot in any post or page:', 'sublimity-ai-chatbot-gemini' ); ?></p>
					<code>[ai_chatbot]</code>
					<p class="description">
						<?php esc_html_e( 'The shortcode will display the chatbot widget inline instead of as a floating bubble.', 'sublimity-ai-chatbot-gemini' ); ?>
					</p>
				</div>
			</div>

			<div class="postbox">
				<h3 class="hndle"><?php esc_html_e( 'System Status', 'sublimity-ai-chatbot-gemini' ); ?></h3>
				<div class="inside">
					<table class="widefat">
						<tbody>
							<tr>
								<td><strong><?php esc_html_e( 'Plugin Version', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td><?php echo esc_html( SUBLIMITYCHAT_VERSION ); ?></td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'WordPress Version', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'PHP Version', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td><?php echo esc_html( PHP_VERSION ); ?></td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'Backend URL', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td>
									<?php if ( $backend_url ) : ?>
										<span style="color: green;">✓ <?php esc_html_e( 'Configured', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php else : ?>
										<span style="color: red;">✗ <?php esc_html_e( 'Missing', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'Backend API Key', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td>
									<?php if ( $backend_key ) : ?>
										<span style="color: green;">✓ <?php esc_html_e( 'Configured', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php else : ?>
										<span style="color: red;">✗ <?php esc_html_e( 'Missing', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'Gemini Fallback Key', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td>
									<?php if ( ! empty( $api_key ) ) : ?>
										<span style="color: green;">✓ <?php esc_html_e( 'Configured', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php else : ?>
										<span style="color: orange;">○ <?php esc_html_e( 'Optional', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<td><strong><?php esc_html_e( 'Chatbot Status', 'sublimity-ai-chatbot-gemini' ); ?></strong></td>
								<td>
									<?php 
									$enabled = get_option( 'sublimitychat_chatbot_enabled', false );
									if ( $enabled ) : ?>
										<span style="color: green;">✓ <?php esc_html_e( 'Enabled', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php else : ?>
										<span style="color: orange;">○ <?php esc_html_e( 'Disabled', 'sublimity-ai-chatbot-gemini' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<div class="postbox">
				<h3 class="hndle"><?php esc_html_e( 'Need Help?', 'sublimity-ai-chatbot-gemini' ); ?></h3>
				<div class="inside">
					<p><?php esc_html_e( 'For support and documentation:', 'sublimity-ai-chatbot-gemini' ); ?></p>
					<ul>
						<li><a href="#" target="_blank"><?php esc_html_e( 'Documentation', 'sublimity-ai-chatbot-gemini' ); ?></a></li>
						<li><a href="#" target="_blank"><?php esc_html_e( 'Support Forum', 'sublimity-ai-chatbot-gemini' ); ?></a></li>
						<li><a href="https://ai.google.dev/" target="_blank"><?php esc_html_e( 'Google AI Studio', 'sublimity-ai-chatbot-gemini' ); ?></a></li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div> 