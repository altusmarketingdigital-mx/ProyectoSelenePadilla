<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/public
 */

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/public
 * @author     Rakesh Sharma <support@sublimitysoft.com>
 */
class SublimityChat_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		// Only enqueue if chatbot is enabled
		if ( ! $this->is_chatbot_enabled() ) {
			return;
		}

		// Enqueue WordPress-specific CSS for overrides
		// Use high priority to load after theme styles
		wp_enqueue_style(
			$this->plugin_name,
			SUBLIMITYCHAT_PLUGIN_URL . 'public/css/wp-ai-chatbot-public.css',
			array(), // No dependencies to ensure it loads after theme
			$this->version,
			'all'
		);
		
		// Add inline critical CSS to ensure styles aren't overridden
		wp_add_inline_style(
			$this->plugin_name,
			'
			.wp-ai-chatbot-widget .wp-ai-chatbot-web-toggle-checkbox:checked + .wp-ai-chatbot-toggle-slider .wp-ai-chatbot-toggle-label-text,
			.wp-ai-chatbot-widget .wp-ai-chatbot-toggle-switch input[type="checkbox"]:checked + .wp-ai-chatbot-toggle-slider .wp-ai-chatbot-toggle-label-text {
				opacity: 0 !important;
				visibility: hidden !important;
				display: none !important;
				width: 0 !important;
				height: 0 !important;
				overflow: hidden !important;
				text-indent: -9999px !important;
				position: absolute !important;
				left: -9999px !important;
			}
			'
		);

		// Inline universal widget CSS to avoid additional HTTP requests
		$shared_css_path = SUBLIMITYCHAT_PLUGIN_DIR . 'public/shared/chat-widget.css';
		if ( file_exists( $shared_css_path ) ) {
			$shared_css = file_get_contents( $shared_css_path );
			if ( false !== $shared_css ) {
				wp_add_inline_style( $this->plugin_name, $shared_css );
			}
		}

		// Add inline styles for customization
		$this->add_inline_styles();

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		// Only enqueue if chatbot is enabled
		if ( ! $this->is_chatbot_enabled() ) {
			return;
		}

		// Enqueue WordPress-specific JavaScript (for fallback and additional features)
		wp_enqueue_script(
			$this->plugin_name,
			SUBLIMITYCHAT_PLUGIN_URL . 'public/js/wp-ai-chatbot-public.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		// Inline shared JS assets before the main script so dependencies are satisfied
		$shared_scripts = array(
			SUBLIMITYCHAT_PLUGIN_DIR . 'public/shared/universal-gemini-client.js',
			SUBLIMITYCHAT_PLUGIN_DIR . 'public/shared/wordpress-integration.js',
		);

		foreach ( $shared_scripts as $script_path ) {
			if ( file_exists( $script_path ) ) {
				$script_contents = file_get_contents( $script_path );
				if ( false !== $script_contents ) {
					wp_add_inline_script( $this->plugin_name, $script_contents, 'before' );
				}
			}
		}

		// Localize script for AJAX
		wp_localize_script( $this->plugin_name, 'wpAiChatbotAjax', array(
			'ajax_url'    => admin_url( 'admin-ajax.php' ),
			'rest_url'    => rest_url( 'sublimity-ai-chatbot-gemini/v1/' ),
			'nonce'       => wp_create_nonce( 'sublimitychat_nonce' ),
			'rest_nonce'  => wp_create_nonce( 'wp_rest' ),
			'settings'    => $this->get_frontend_settings(),
			'i18n'        => array(
				'toggleWebSearch' => __( 'Toggle web search', 'sublimity-ai-chatbot-gemini' ),
			),
		) );

	}

	/**
	 * Render the chatbot widget in footer.
	 *
	 * @since    1.0.0
	 */
	public function render_chatbot_widget() {

		// Check if chatbot should be displayed
		if ( ! $this->should_display_chatbot() ) {
			return;
		}

		// Get settings
		$position = get_option( 'sublimitychat_chatbot_position', 'bottom-right' );
		$title = get_option( 'sublimitychat_chatbot_title', __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ) );
		$placeholder = get_option( 'sublimitychat_chatbot_placeholder', __( 'Type your message...', 'sublimity-ai-chatbot-gemini' ) );

		// Render widget
		include SUBLIMITYCHAT_PLUGIN_DIR . 'public/partials/wp-ai-chatbot-widget.php';

	}

	/**
	 * Register shortcode for manual embedding.
	 *
	 * @since    1.0.0
	 */
	public function register_shortcode() {
		add_shortcode( 'sublimity_ai_chatbot', array( $this, 'shortcode_callback' ) );
	}

	/**
	 * Shortcode callback function.
	 *
	 * @since    1.0.0
	 * @param    array    $atts    Shortcode attributes.
	 * @return   string            Shortcode output.
	 */
	public function shortcode_callback( $atts ) {

		// Parse attributes
		$atts = shortcode_atts( array(
			'inline' => 'true',
			'height' => '400',
			'width'  => '100%',
		), $atts, 'ai_chatbot' );

		// Check if API key is configured
		if ( ! $this->is_chatbot_configured() ) {
			return '<div class="wp-ai-chatbot-error">' . esc_html__( 'AI Chatbot is not configured. Please check the plugin settings.', 'sublimity-ai-chatbot-gemini' ) . '</div>';
		}

		// Generate unique ID for this instance
		$widget_id = 'wp-ai-chatbot-' . uniqid();

		// Enqueue scripts and styles if not already enqueued
		$this->enqueue_styles();
		$this->enqueue_scripts();

		// Get shortcode template
		ob_start();
		include SUBLIMITYCHAT_PLUGIN_DIR . 'public/partials/wp-ai-chatbot-shortcode.php';
		return ob_get_clean();

	}

	/**
	 * Register REST API routes.
	 *
	 * @since    1.0.0
	 */
	public function register_rest_routes() {

		register_rest_route( 'sublimity-ai-chatbot-gemini/v1', '/chat', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'handle_chat_request' ),
			'permission_callback' => array( $this, 'rest_permission_check' ),
			'args'                => array(
				'message' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => array( $this, 'validate_message' ),
				),
				'session_id' => array(
					'required'          => false,
					'sanitize_callback' => 'sanitize_text_field',
				),
				'page_url' => array(
					'required'          => false,
					'sanitize_callback' => 'esc_url_raw',
				),
				'allow_web_search' => array(
					'required'          => false,
					'validate_callback' => function( $value ) {
						return is_null( $value ) || is_bool( $value ) || $value === 'true' || $value === 'false' || $value === 1 || $value === 0;
					},
				),
			),
		) );

		register_rest_route( 'sublimity-ai-chatbot-gemini/v1', '/session', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'create_session' ),
			'permission_callback' => array( $this, 'rest_permission_check' ),
		) );

		register_rest_route( 'sublimity-ai-chatbot-gemini/v1', '/debug', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'debug_info' ),
			'permission_callback' => array( $this, 'rest_permission_check' ),
		) );

	}

	/**
	 * Handle chat request via REST API.
	 *
	 * @since    1.0.0
	 * @param    WP_REST_Request    $request    REST request object.
	 * @return   WP_REST_Response              REST response.
	 */
	public function handle_chat_request( $request ) {

		try {
			$message = $request->get_param( 'message' );
			$session_id = $request->get_param( 'session_id' );
			$page_url = $request->get_param( 'page_url' );
			$allow_web_search = filter_var( $request->get_param( 'allow_web_search' ), FILTER_VALIDATE_BOOLEAN );

			// Validate inputs
			if ( empty( $message ) ) {
				throw new Exception( __( 'Message cannot be empty', 'sublimity-ai-chatbot-gemini' ) );
			}

			// Get or create session
			if ( empty( $session_id ) ) {
				$session_id = $this->create_new_session();
			}

			// Get conversation history
			$conversation = $this->get_conversation_history( $session_id );

			$system_prompt = get_option( 'sublimitychat_system_prompt', 
				__( 'You are a helpful assistant for this website. Use the provided content to answer questions accurately and helpfully.', 'sublimity-ai-chatbot-gemini' )
			);

			$backend_client = SublimityChat_Backend_Client::get_instance();
			$response_message = '';
			$ai_response_success = false;
			$was_cached = false;
		$client_session_id = $session_id;
		$response_source = 'context';

			if ( $backend_client->is_configured() ) {
			$backend_session_id = ! empty( $client_session_id ) ? sublimitychat_get_backend_session_id( $client_session_id ) : '';

				$backend_payload = array(
					'message' => $message,
				'sessionId' => ! empty( $backend_session_id ) ? $backend_session_id : null,
				'clientSessionId' => ! empty( $client_session_id ) ? $client_session_id : null,
					'systemPrompt' => $system_prompt,
					'externalUserId' => $this->get_external_user_id(),
					'conversation' => $this->format_conversation_for_backend( $conversation ),
					'allowWebSearch' => $allow_web_search,
				);

				$backend_response = $backend_client->chat( $backend_payload );

				if ( is_wp_error( $backend_response ) ) {
					$error_message = $backend_response->get_error_message();
					sublimitychat_log( 'Backend chat error: ' . $error_message, 'error' );
					// Log more details for debugging
					sublimitychat_log( 'Backend API URL: ' . $backend_client->get_api_url(), 'debug' );
					sublimitychat_log( 'Backend API Key configured: ' . ( ! empty( $backend_client->get_api_key() ) ? 'Yes' : 'No' ), 'debug' );
				} else {
					// Check if response is valid
					if ( ! empty( $backend_response ) && isset( $backend_response['response'] ) && ! empty( $backend_response['response'] ) ) {
						$response_message = $backend_response['response'];
						if ( isset( $backend_response['sessionId'] ) && ! empty( $client_session_id ) ) {
							sublimitychat_set_backend_session_id( $client_session_id, $backend_response['sessionId'] );
						}
						$ai_response_success = true;
						$response_source = isset( $backend_response['responseSource'] ) ? $backend_response['responseSource'] : 'context';
					} else {
						// Backend returned empty or invalid response
						sublimitychat_log( 'Backend returned empty or invalid response: ' . wp_json_encode( $backend_response ), 'error' );
					}
				}
			} else {
				sublimitychat_log( 'Backend client not configured. API URL: ' . $backend_client->get_api_url() . ', API Key: ' . ( ! empty( $backend_client->get_api_key() ) ? 'Set' : 'Not set' ), 'warning' );
			}

			if ( ! $ai_response_success ) {
				// Fallback to Gemini client
				$gemini_client = new SublimityChat_Gemini_Client();
				$content_indexer = SublimityChat_Content_Indexer::get_instance();
				$content_context = $content_indexer->get_content_context( $message, $page_url );
				sublimitychat_log( 'Falling back to Gemini for message: ' . substr( $message, 0, 50 ), 'warning' );
				$gemini_response = $gemini_client->generate_response( $message, $conversation, $system_prompt, $content_context );
				if ( $gemini_response['success'] ) {
					$response_message = $gemini_response['response'];
					$ai_response_success = true;
					$was_cached = isset( $gemini_response['cached'] ) ? $gemini_response['cached'] : false;
					$response_source = ( $allow_web_search && empty( $content_context ) ) ? 'web' : 'context';
				} else {
					$response_message = isset( $gemini_response['fallback_response'] )
						? $gemini_response['fallback_response']
						: __( "I'm sorry, I'm having trouble connecting right now. Please try again in a moment.", 'sublimity-ai-chatbot-gemini' );
					$response_source = 'context';
				}
			}

			// Save conversation turn
		$this->save_conversation_turn( $session_id, $message, $response_message );

			// Prepare response
			$response = array(
				'success' => true,
				'message' => $response_message,
			'session_id' => $session_id,
				'cached' => $was_cached,
				'ai_success' => $ai_response_success,
				'responseSource' => isset( $response_source ) ? $response_source : 'context',
			);

			return new WP_REST_Response( $response, 200 );

		} catch ( Exception $e ) {
			sublimitychat_log( 'Chat request error: ' . $e->getMessage(), 'error' );

			$response = array(
				'success' => false,
				'message' => __( "I'm sorry, I'm having trouble processing your request. Please try again.", 'sublimity-ai-chatbot-gemini' ),
				'error' => $e->getMessage(),
			);

			return new WP_REST_Response( $response, 500 );
		}

	}

	/**
	 * Create new chat session.
	 *
	 * @since    1.0.0
	 * @param    WP_REST_Request    $request    REST request object.
	 * @return   WP_REST_Response              REST response.
	 */
	public function create_session( $request ) {

		$session_id = $this->create_new_session();
		
		$response = array(
			'success'    => true,
			'session_id' => $session_id,
		);

		return new WP_REST_Response( $response, 200 );

	}

	/**
	 * Create a new session ID and store in database.
	 *
	 * @since    1.0.0
	 * @return   string    New session ID.
	 */
	private function create_new_session() {
		global $wpdb;

		$session_id = 'session_' . uniqid() . '_' . time();
		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';

		$session_duration = (int) get_option( 'sublimitychat_session_duration_hours', 2 );
		$expires_at = wp_date( 'Y-m-d H:i:s', time() + ( $session_duration * HOUR_IN_SECONDS ) );

		$wpdb->insert(
			$sessions_table,
			array(
				'session_id'      => $session_id,
				'user_ip'         => sublimitychat_get_user_ip(),
				'user_agent'      => sublimitychat_get_user_agent(),
				'conversation'    => wp_json_encode( array() ),
				'last_activity'   => sublimitychat_get_timestamp(),
				'created_at'      => sublimitychat_get_timestamp(),
				'expires_at'      => $expires_at,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $session_id;
	}

	/**
	 * Get conversation history for a session.
	 *
	 * @since    1.0.0
	 * @param    string    $session_id    Session ID.
	 * @return   array                   Conversation history.
	 */
	private function get_conversation_history( $session_id ) {
		global $wpdb;

		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';

		$conversation_json = $wpdb->get_var( $wpdb->prepare(
			"SELECT conversation FROM $sessions_table WHERE session_id = %s AND expires_at > %s",
			$session_id,
			sublimitychat_get_timestamp()
		) );

		if ( ! $conversation_json ) {
			return array();
		}

		$conversation = json_decode( $conversation_json, true );
		return is_array( $conversation ) ? $conversation : array();
	}

	/**
	 * Save conversation turn to session.
	 *
	 * @since    1.0.0
	 * @param    string    $session_id         Session ID.
	 * @param    string    $user_message       User message.
	 * @param    string    $assistant_message  Assistant response.
	 * @return   bool                          Success status.
	 */
	private function save_conversation_turn( $session_id, $user_message, $assistant_message ) {
		global $wpdb;

		// Get current conversation
		$conversation = $this->get_conversation_history( $session_id );

		// Add new turn
		$conversation[] = array(
			'role' => 'user',
			'message' => $user_message,
			'timestamp' => sublimitychat_get_timestamp(),
		);

		$conversation[] = array(
			'role' => 'assistant',
			'message' => $assistant_message,
			'timestamp' => sublimitychat_get_timestamp(),
		);

		// Limit conversation length
		$max_length = (int) get_option( 'sublimitychat_max_conversation_length', 10 );
		if ( count( $conversation ) > $max_length * 2 ) {
			$conversation = array_slice( $conversation, -( $max_length * 2 ) );
		}

		// Update session
		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';

		$result = $wpdb->update(
			$sessions_table,
			array(
				'conversation'   => wp_json_encode( $conversation ),
				'last_activity'  => sublimitychat_get_timestamp(),
			),
			array( 'session_id' => $session_id ),
			array( '%s', '%s' ),
			array( '%s' )
		);

		return $result !== false;
	}

	/**
	 * Get content context for AI based on current page.
	 *
	 * @since    1.0.0
	 * @param    string    $page_url    Current page URL.
	 * @return   array                  Content context array.
	 */
	private function get_content_context( $page_url = '' ) {
		
		// Check if content indexing is enabled
		if ( ! get_option( 'sublimitychat_content_indexing_enabled', true ) ) {
			return array();
		}

		$context = array();

		// Add comprehensive site information
		$context[] = array(
			'title' => get_bloginfo( 'name' ),
			'excerpt' => get_bloginfo( 'description' ),
			'type' => 'site_info',
		);

		// Get key pages (About, Services, Contact, FAQ)
		$key_pages = get_pages( array(
			'post_status' => 'publish',
			'meta_query' => array(
				'relation' => 'OR',
				array(
					'key' => '_wp_page_template',
					'compare' => 'EXISTS'
				),
			),
			'number' => 20
		) );

		// Also get pages by common slugs
		$important_slugs = array( 'about', 'about-us', 'services', 'contact', 'contact-us', 'faq' );
		foreach ( $important_slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page && $page->post_status === 'publish' ) {
				$key_pages[] = $page;
			}
		}

		// Add key pages to context
		foreach ( $key_pages as $page ) {
			$content = strip_tags( $page->post_content );
			$content = wp_trim_words( $content, 200 );
			
			if ( ! empty( $content ) ) {
				$context[] = array(
					'title' => $page->post_title,
					'excerpt' => $content,
					'type' => 'page',
					'url' => get_permalink( $page->ID ),
				);
			}
		}

		// Get recent blog posts for additional context
		$recent_posts = get_posts( array(
			'numberposts' => 5,
			'post_status' => 'publish',
			'meta_query' => array(
				array(
					'key' => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
			),
		) );

		// Also get posts without featured images
		if ( count( $recent_posts ) < 5 ) {
			$additional_posts = get_posts( array(
				'numberposts' => 5 - count( $recent_posts ),
				'post_status' => 'publish',
			) );
			$recent_posts = array_merge( $recent_posts, $additional_posts );
		}

		foreach ( $recent_posts as $post ) {
			$content = strip_tags( $post->post_content );
			$content = wp_trim_words( $content, 150 );
			
			if ( ! empty( $content ) ) {
				$context[] = array(
					'title' => $post->post_title,
					'excerpt' => $content,
					'type' => 'post',
					'url' => get_permalink( $post->ID ),
				);
			}
		}

		// If we have a page URL, prioritize current page context
		if ( ! empty( $page_url ) ) {
			$post_id = url_to_postid( $page_url );
			if ( $post_id ) {
				$post = get_post( $post_id );
				if ( $post ) {
					$content = strip_tags( $post->post_content );
					$content = wp_trim_words( $content, 300 );
					
					// Add current page as priority context
					array_unshift( $context, array(
						'title' => $post->post_title,
						'excerpt' => $content,
						'type' => 'current_page',
						'url' => get_permalink( $post->ID ),
					) );
				}
			}
		}

		// Limit total context to prevent token overflow
		return array_slice( $context, 0, 15 );
	}

	/**
	 * Debug information endpoint.
	 *
	 * @since    1.0.0
	 * @param    WP_REST_Request    $request    REST request object.
	 * @return   WP_REST_Response              REST response.
	 */
	public function debug_info( $request ) {
		
		// Initialize Gemini client
		$gemini_client = new SublimityChat_Gemini_Client();
		
		$debug_info = array(
			'plugin_active' => true,
			'chatbot_enabled' => $this->is_chatbot_enabled(),
			'chatbot_configured' => $this->is_chatbot_configured(),
			'api_key_option' => ! empty( get_option( 'sublimitychat_gemini_api_key', '' ) ),
			'gemini_debug' => $gemini_client->get_debug_info(),
			'wordpress_version' => get_bloginfo( 'version' ),
			'php_version' => PHP_VERSION,
			'plugin_version' => SUBLIMITYCHAT_VERSION,
		);

		return new WP_REST_Response( $debug_info, 200 );
	}

	/**
	 * REST API permission check.
	 *
	 * @since    1.0.0
	 * @param    WP_REST_Request    $request    REST request object.
	 * @return   bool                          Permission granted.
	 */
	public function rest_permission_check( $request ) {
		
		// Verify nonce
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return false;
		}

		// Check if chatbot is enabled and configured
		return $this->is_chatbot_configured();

	}

	/**
	 * Validate message parameter.
	 *
	 * @since    1.0.0
	 * @param    string    $value    Message value.
	 * @return   bool                Valid message.
	 */
	public function validate_message( $value ) {
		return ! empty( trim( $value ) ) && strlen( $value ) <= 1000;
	}

	/**
	 * Check if chatbot is enabled.
	 *
	 * @since    1.0.0
	 * @return   bool    Chatbot enabled.
	 */
	private function is_chatbot_enabled() {
		return (bool) get_option( 'sublimitychat_chatbot_enabled', false );
	}

	/**
	 * Check if chatbot is properly configured.
	 *
	 * @since    1.0.0
	 * @return   bool    Chatbot configured.
	 */
	private function is_chatbot_configured() {
		$backend_client = new SublimityChat_Backend_Client();
		if ( $backend_client->is_configured() ) {
			return $this->is_chatbot_enabled();
		}

		$api_key = get_option( 'sublimitychat_gemini_api_key', '' );
		return ! empty( $api_key ) && $this->is_chatbot_enabled();
	}
	private function format_conversation_for_backend( $conversation ) {
		$history = array();
		foreach ( $conversation as $turn ) {
			if ( ! isset( $turn['role'], $turn['message'] ) ) {
				continue;
			}
			$history[] = array(
				'role' => $turn['role'] === 'assistant' ? 'assistant' : 'user',
				'content' => $turn['message'],
			);
		}
		return $history;
	}

	private function get_external_user_id() {
		if ( is_user_logged_in() ) {
			return 'user_' . get_current_user_id();
		}
		return 'anon_' . md5( sublimitychat_get_user_ip() . sublimitychat_get_user_agent() );
	}

	/**
	 * Check if chatbot should be displayed on current page.
	 *
	 * @since    1.0.0
	 * @return   bool    Should display.
	 */
	private function should_display_chatbot() {
		
		// Must be enabled and configured
		if ( ! $this->is_chatbot_configured() ) {
			return false;
		}

		// Don't show on admin pages
		if ( is_admin() ) {
			return false;
		}

		// Don't show on login pages
		if ( $GLOBALS['pagenow'] === 'wp-login.php' ) {
			return false;
		}

		// Allow filtering
		return apply_filters( 'sublimitychat_should_display', true );

	}

	/**
	 * Get frontend settings for JavaScript.
	 *
	 * @since    1.0.0
	 * @return   array    Frontend settings.
	 */
	private function get_frontend_settings() {
		
		return array(
			'position'        => get_option( 'sublimitychat_chatbot_position', 'bottom-right' ),
			'primary_color'   => get_option( 'sublimitychat_chatbot_primary_color', '#007cba' ),
			'title'           => get_option( 'sublimitychat_chatbot_title', __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ) ),
			'placeholder'     => get_option( 'sublimitychat_chatbot_placeholder', __( 'Type your message...', 'sublimity-ai-chatbot-gemini' ) ),
			'web_search_default' => (bool) get_option( 'sublimitychat_web_search_default', false ),
			'streaming'       => true, // We'll implement streaming in Phase 3
			'max_length'      => 1000,
		);

	}

	/**
	 * Add inline styles for customization.
	 *
	 * @since    1.0.0
	 */
	private function add_inline_styles() {
		
		$primary_color = get_option( 'sublimitychat_primary_color', '#0073aa' );
		$secondary_color = get_option( 'sublimitychat_secondary_color', '#005177' );
		$text_color = get_option( 'sublimitychat_text_color', '#ffffff' );

		$custom_css = "
		/* Inline styles with dynamic colors */
		.wp-ai-chatbot-widget,
		.wp-ai-chatbot-shortcode {
			--primary-color: " . esc_attr( $primary_color ) . ";
			--secondary-color: " . esc_attr( $secondary_color ) . ";
			--text-color: " . esc_attr( $text_color ) . ";
		}

		.wp-ai-chatbot-shortcode {
			margin: 20px 0;
		}

		/* Position classes */
		.wp-ai-chatbot-widget.bottom-right {
			position: fixed;
			bottom: 20px;
			right: 20px;
			z-index: 999999;
		}

		.wp-ai-chatbot-widget.bottom-left {
			position: fixed;
			bottom: 20px;
			left: 20px;
			z-index: 999999;
		}

		.wp-ai-chatbot-widget.top-right {
			position: fixed;
			top: 20px;
			right: 20px;
			z-index: 999999;
		}

		.wp-ai-chatbot-widget.top-left {
			position: fixed;
			top: 20px;
			left: 20px;
			z-index: 999999;
		}

		/* Chat button */
		.wp-ai-chatbot-button {
			width: 60px;
			height: 60px;
			border-radius: 50%;
			background-color: var(--primary-color);
			color: var(--text-color);
			display: flex;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
			transition: all 0.3s ease;
			border: none;
		}

		.wp-ai-chatbot-button:hover {
			background-color: var(--secondary-color);
			transform: scale(1.05);
		}

		/* Chat window */
		.wp-ai-chatbot-window {
			position: absolute;
			bottom: 70px;
			right: 0;
			width: 380px;
			height: 600px;
			background: #ffffff;
			border-radius: 20px;
			box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(0, 0, 0, 0.05);
			display: flex;
			flex-direction: column;
			overflow: hidden;
			animation: chatWindowSlideUp 0.3s ease-out;
			backdrop-filter: blur(10px);
		}

		/* Position adjustments for chat window */
		.wp-ai-chatbot-widget.bottom-left .wp-ai-chatbot-window,
		.wp-ai-chatbot-widget.top-left .wp-ai-chatbot-window {
			right: auto;
			left: 0;
		}

		.wp-ai-chatbot-widget.top-right .wp-ai-chatbot-window,
		.wp-ai-chatbot-widget.top-left .wp-ai-chatbot-window {
			bottom: auto;
			top: 70px;
		}

		@keyframes chatWindowSlideUp {
			from {
				opacity: 0;
				transform: translateY(20px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* Header */
		.wp-ai-chatbot-header {
			background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
			color: #ffffff !important;
			padding: 12px 20px !important;
			display: flex !important;
			justify-content: space-between !important;
			align-items: center !important;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
			position: relative !important;
			z-index: 10 !important;
			border-radius: 20px 20px 0 0 !important;
			flex-shrink: 0 !important;
			overflow: visible !important;
			min-height: 48px !important;
		}

		.wp-ai-chatbot-title {
			margin: 0;
			font-size: 16px;
			font-weight: 600;
			letter-spacing: -0.2px;
			color: #ffffff;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
			flex: 1;
			min-width: 0;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
			margin-right: 12px;
		}

		.wp-ai-chatbot-header-actions {
			display: flex !important;
			align-items: center !important;
			gap: 8px !important;
			flex-shrink: 0 !important;
			overflow: visible !important;
		}

		.wp-ai-chatbot-header-btn {
			background: rgba(255, 255, 255, 0.2);
			border: none;
			color: #ffffff;
			cursor: pointer;
			padding: 6px;
			border-radius: 6px;
			transition: all 0.2s ease;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 28px;
			height: 28px;
			backdrop-filter: blur(10px);
		}

		.wp-ai-chatbot-header-btn:hover {
			background: rgba(255, 255, 255, 0.3);
			transform: translateY(-1px);
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
		}

		.wp-ai-chatbot-expand-btn .wp-ai-chatbot-expand-icon {
			display: block;
		}

		.wp-ai-chatbot-expand-btn .wp-ai-chatbot-restore-icon {
			display: none;
		}

		.wp-ai-chatbot-expand-btn.is-active .wp-ai-chatbot-expand-icon {
			display: none;
		}

		.wp-ai-chatbot-expand-btn.is-active .wp-ai-chatbot-restore-icon {
			display: block;
		}

		/* Modern Toggle Switch */
		.wp-ai-chatbot-toggle-switch {
			position: relative !important;
			display: inline-block !important;
			width: 48px !important;
			height: 24px !important;
			cursor: pointer !important;
			flex-shrink: 0 !important;
			overflow: visible !important;
			margin: 0 !important;
			padding: 0 !important;
		}

		.wp-ai-chatbot-web-toggle-checkbox {
			opacity: 0;
			width: 0;
			height: 0;
			position: absolute;
		}

		.wp-ai-chatbot-toggle-slider {
			position: absolute;
			cursor: pointer;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(255, 255, 255, 0.25);
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			border-radius: 24px;
			border: 1px solid rgba(255, 255, 255, 0.3);
			backdrop-filter: blur(10px);
		}

		.wp-ai-chatbot-toggle-slider:before {
			position: absolute;
			content: '';
			height: 18px;
			width: 18px;
			left: 3px;
			bottom: 3px;
			background-color: white;
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			border-radius: 50%;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
		}

		.wp-ai-chatbot-toggle-label-text {
			position: absolute;
			left: 6px;
			top: 50%;
			transform: translateY(-50%);
			font-size: 9px;
			font-weight: 700;
			color: rgba(255, 255, 255, 0.95);
			text-transform: uppercase;
			letter-spacing: 0.3px;
			transition: opacity 0.15s ease, visibility 0.15s ease;
			pointer-events: none;
			white-space: nowrap;
			z-index: 1;
			opacity: 1;
			visibility: visible;
		}

		.wp-ai-chatbot-web-toggle-checkbox:checked + .wp-ai-chatbot-toggle-slider {
			background-color: rgba(255, 255, 255, 0.4);
			border-color: rgba(255, 255, 255, 0.5);
		}

		.wp-ai-chatbot-web-toggle-checkbox:checked + .wp-ai-chatbot-toggle-slider:before {
			transform: translateX(24px);
			background-color: #ffffff;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
		}

		.wp-ai-chatbot-minimize-btn {
			background: rgba(255, 255, 255, 0.2);
			border: none;
			color: #ffffff;
			cursor: pointer;
			padding: 6px;
			border-radius: 6px;
			transition: all 0.2s ease;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 28px;
			height: 28px;
			backdrop-filter: blur(10px);
		}

		.wp-ai-chatbot-minimize-btn:hover {
			background: rgba(255, 255, 255, 0.3);
			transform: translateY(-1px);
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
		}

		/* Messages */
		.wp-ai-chatbot-messages {
			flex: 1;
			overflow-y: auto;
			padding: 24px;
			background: linear-gradient(to bottom, #fafbfc 0%, #f5f7fa 100%);
			scroll-behavior: smooth;
		}

		.wp-ai-chatbot-messages::-webkit-scrollbar {
			width: 6px;
		}

		.wp-ai-chatbot-messages::-webkit-scrollbar-track {
			background: transparent;
		}

		.wp-ai-chatbot-messages::-webkit-scrollbar-thumb {
			background: rgba(0, 0, 0, 0.1);
			border-radius: 3px;
		}

		.wp-ai-chatbot-messages::-webkit-scrollbar-thumb:hover {
			background: rgba(0, 0, 0, 0.2);
		}

		.wp-ai-chatbot-message {
			margin-bottom: 20px;
			display: flex;
			animation: messageSlideIn 0.3s ease-out;
		}

		@keyframes messageSlideIn {
			from {
				opacity: 0;
				transform: translateY(10px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		.wp-ai-chatbot-message-content {
			max-width: 85%;
			padding: 14px 18px;
			border-radius: 20px;
			word-wrap: break-word;
			line-height: 1.6;
			font-size: 15px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
			position: relative;
		}

		.wp-ai-chatbot-bot-message .wp-ai-chatbot-message-content {
			background: #ffffff;
			color: #2d3748;
			border: 1px solid rgba(0, 0, 0, 0.06);
			border-bottom-left-radius: 6px;
		}

		.wp-ai-chatbot-user-message {
			justify-content: flex-end;
		}

		.wp-ai-chatbot-user-message .wp-ai-chatbot-message-content {
			background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
			color: var(--text-color);
			border-bottom-right-radius: 6px;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
		}

		/* Message formatting */
		.wp-ai-chatbot-message-content strong {
			font-weight: 700;
			color: inherit;
		}

		.wp-ai-chatbot-message-content em {
			font-style: italic;
			color: inherit;
		}

		.wp-ai-chatbot-list {
			margin: 12px 0;
			padding: 0;
		}

		.wp-ai-chatbot-list-item {
			display: flex;
			align-items: flex-start;
			margin: 8px 0;
			line-height: 1.6;
		}

		.wp-ai-chatbot-list-number {
			font-weight: 600;
			margin-right: 8px;
			color: inherit;
			min-width: 24px;
		}

		.wp-ai-chatbot-list-bullet {
			font-weight: 600;
			margin-right: 10px;
			color: inherit;
			min-width: 16px;
		}

		.wp-ai-chatbot-list-text {
			flex: 1;
		}

		/* Expanded state */
		.wp-ai-chatbot-expanded .wp-ai-chatbot-window {
			width: 450px;
			height: calc(100vh - 32px);
			right: 0;
			bottom: 0;
			top: 32px;
			left: auto;
			position: fixed;
			border-radius: 0;
			z-index: 999998;
		}

		/* Account for WordPress admin bar */
		.admin-bar .wp-ai-chatbot-expanded .wp-ai-chatbot-window {
			top: 46px;
			height: calc(100vh - 46px);
		}

		@media screen and (max-width: 782px) {
			.admin-bar .wp-ai-chatbot-expanded .wp-ai-chatbot-window {
				top: 46px;
				height: calc(100vh - 46px);
			}
		}

		.wp-ai-chatbot-expanded .wp-ai-chatbot-header {
			border-radius: 0;
		}

		.wp-ai-chatbot-widget.bottom-left.wp-ai-chatbot-expanded .wp-ai-chatbot-window {
			right: auto;
			left: 0;
		}

		/* Typing indicator */
		.wp-ai-chatbot-typing {
			padding: 16px;
			background-color: #f8f9fa;
		}

		.wp-ai-chatbot-typing-content {
			display: flex;
			align-items: center;
			gap: 4px;
			padding: 12px 16px;
			background-color: #e9ecef;
			border-radius: 18px;
			max-width: fit-content;
		}

		.wp-ai-chatbot-typing-dot {
			width: 8px;
			height: 8px;
			background-color: #6c757d;
			border-radius: 50%;
			animation: typingAnimation 1.4s infinite ease-in-out;
		}

		.wp-ai-chatbot-typing-dot:nth-child(1) { animation-delay: -0.32s; }
		.wp-ai-chatbot-typing-dot:nth-child(2) { animation-delay: -0.16s; }

		@keyframes typingAnimation {
			0%, 80%, 100% { transform: scale(0); }
			40% { transform: scale(1); }
		}

		/* Input form */
		.wp-ai-chatbot-form {
			border-top: 1px solid rgba(0, 0, 0, 0.06);
			padding: 20px 24px;
			background: #ffffff;
			box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
		}

		.wp-ai-chatbot-input-container {
			display: flex;
			align-items: flex-end;
			gap: 12px;
		}

		.wp-ai-chatbot-input {
			flex: 1;
			border: 2px solid #e2e8f0;
			border-radius: 24px;
			padding: 14px 20px;
			resize: none;
			max-height: 120px;
			font-family: inherit;
			font-size: 15px;
			line-height: 1.5;
			outline: none;
			transition: all 0.2s ease;
			background: #f8f9fa;
			color: #2d3748;
		}

		.wp-ai-chatbot-input:focus {
			border-color: var(--primary-color);
			background: #ffffff;
			box-shadow: 0 0 0 4px rgba(var(--primary-color-rgb, 0, 123, 186), 0.1);
		}

		.wp-ai-chatbot-input::placeholder {
			color: #94a3b8;
		}

		.wp-ai-chatbot-send-btn {
			background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
			color: #ffffff;
			border: none;
			border-radius: 50%;
			width: 40px;
			height: 40px;
			display: flex;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
			flex-shrink: 0;
			position: relative;
			overflow: hidden;
		}

		.wp-ai-chatbot-send-btn::before {
			content: '';
			position: absolute;
			top: 50%;
			left: 50%;
			width: 0;
			height: 0;
			border-radius: 50%;
			background: rgba(255, 255, 255, 0.2);
			transform: translate(-50%, -50%);
			transition: width 0.3s, height 0.3s;
		}

		.wp-ai-chatbot-send-btn:hover {
			transform: scale(1.05);
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
		}

		.wp-ai-chatbot-send-btn:hover::before {
			width: 100%;
			height: 100%;
		}

		.wp-ai-chatbot-send-btn:active {
			transform: scale(0.95);
		}

		.wp-ai-chatbot-send-btn:disabled {
			background: #cbd5e0;
			color: #94a3b8;
			cursor: not-allowed;
			transform: none;
			box-shadow: none;
		}

		.wp-ai-chatbot-send-btn:disabled::before {
			display: none;
		}

		.wp-ai-chatbot-send-btn svg {
			position: relative;
			z-index: 1;
			filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.1));
		}

		/* Footer */
		.wp-ai-chatbot-footer {
			padding: 12px 24px;
			text-align: center;
			background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
			border-top: 1px solid rgba(0, 0, 0, 0.06);
		}

		.wp-ai-chatbot-footer small {
			color: #64748b;
			font-size: 12px;
			font-weight: 500;
			letter-spacing: 0.3px;
		}

		/* Shortcode specific styles */
		.wp-ai-chatbot-shortcode-container {
			width: 100%;
			height: 100%;
			background: #ffffff;
			border: 1px solid #e9ecef;
			border-radius: 8px;
			display: flex;
			flex-direction: column;
			overflow: hidden;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
		}

		.wp-ai-chatbot-shortcode-header {
			background-color: var(--primary-color);
			color: var(--text-color);
			padding: 12px 16px;
			border-bottom: 1px solid #e9ecef;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
		}

		.wp-ai-chatbot-shortcode-title {
			margin: 0;
			font-size: 16px;
			font-weight: 600;
		}

		.wp-ai-chatbot-shortcode-messages {
			flex: 1;
			overflow-y: auto;
			padding: 16px;
			background-color: #f8f9fa;
			min-height: 200px;
		}

		.wp-ai-chatbot-shortcode-messages .wp-ai-chatbot-message {
			margin-bottom: 16px;
			display: flex;
		}

		.wp-ai-chatbot-shortcode-messages .wp-ai-chatbot-message-content {
			max-width: 80%;
			padding: 12px 16px;
			border-radius: 18px;
			word-wrap: break-word;
			line-height: 1.4;
		}

		.wp-ai-chatbot-shortcode-messages .wp-ai-chatbot-bot-message .wp-ai-chatbot-message-content {
			background-color: #e9ecef;
			color: #495057;
		}

		.wp-ai-chatbot-shortcode-messages .wp-ai-chatbot-user-message {
			justify-content: flex-end;
		}

		.wp-ai-chatbot-shortcode-messages .wp-ai-chatbot-user-message .wp-ai-chatbot-message-content {
			background-color: var(--primary-color);
			color: var(--text-color);
		}

		.wp-ai-chatbot-shortcode-typing {
			padding: 16px;
			background-color: #f8f9fa;
		}

		.wp-ai-chatbot-shortcode-typing .wp-ai-chatbot-typing-content {
			display: flex;
			align-items: center;
			gap: 4px;
			padding: 12px 16px;
			background-color: #e9ecef;
			border-radius: 18px;
			max-width: fit-content;
		}

		.wp-ai-chatbot-shortcode-typing .wp-ai-chatbot-typing-dot {
			width: 8px;
			height: 8px;
			background-color: #6c757d;
			border-radius: 50%;
			animation: typingAnimation 1.4s infinite ease-in-out;
		}

		.wp-ai-chatbot-shortcode-typing .wp-ai-chatbot-typing-dot:nth-child(1) { animation-delay: -0.32s; }
		.wp-ai-chatbot-shortcode-typing .wp-ai-chatbot-typing-dot:nth-child(2) { animation-delay: -0.16s; }

		.wp-ai-chatbot-shortcode-form {
			border-top: 1px solid #e9ecef;
			padding: 16px;
			background-color: #ffffff;
		}

		.wp-ai-chatbot-shortcode-input-container {
			display: flex;
			align-items: flex-end;
			gap: 8px;
		}

		.wp-ai-chatbot-shortcode-input {
			flex: 1;
			border: 1px solid #ced4da;
			border-radius: 20px;
			padding: 12px 16px;
			resize: none;
			max-height: 120px;
			font-family: inherit;
			font-size: 14px;
			line-height: 1.4;
			outline: none;
			transition: border-color 0.2s ease;
		}

		.wp-ai-chatbot-shortcode-input:focus {
			border-color: var(--primary-color);
		}

		.wp-ai-chatbot-shortcode-send-btn {
			background-color: var(--primary-color);
			color: var(--text-color);
			border: none;
			border-radius: 50%;
			width: 40px;
			height: 40px;
			display: flex;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			transition: background-color 0.2s ease;
		}

		.wp-ai-chatbot-shortcode-send-btn:hover {
			background-color: var(--secondary-color);
		}

		.wp-ai-chatbot-shortcode-send-btn:disabled {
			background-color: #6c757d;
			cursor: not-allowed;
		}

		/* Mobile responsiveness */
		@media (max-width: 768px) {
			.wp-ai-chatbot-window {
				width: 300px;
				height: 400px;
			}
			.wp-ai-chatbot-shortcode {
				width: 100% !important;
			}
			.wp-ai-chatbot-shortcode-messages {
				min-height: 150px;
			}
		}

		@media (max-width: 480px) {
			.wp-ai-chatbot-window {
				width: calc(100vw - 40px);
				height: calc(100vh - 140px);
				max-width: 350px;
				max-height: 500px;
			}
		}
		";

		wp_add_inline_style( $this->plugin_name, $custom_css );

	}

} 