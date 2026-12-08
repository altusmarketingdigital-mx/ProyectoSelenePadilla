<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/admin
 * @author     Rakesh Sharma <support@sublimitysoft.com>
 */
class SublimityChat_Admin {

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
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in SublimityChat_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The SublimityChat_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, SUBLIMITYCHAT_PLUGIN_URL . 'admin/css/wp-ai-chatbot-admin.css', array(), $this->version, 'all' );

		// Add inline styles for admin settings page
		$screen = get_current_screen();
		if ( $screen && 'settings_page_wp-ai-chatbot-settings' === $screen->id ) {
			$inline_css = '.wp-ai-chatbot-admin-container {
	display: flex;
	gap: 20px;
	margin-top: 20px;
}

.wp-ai-chatbot-main-content {
	flex: 2;
}

.wp-ai-chatbot-sidebar {
	flex: 1;
	max-width: 350px;
}

.wp-ai-chatbot-sidebar .postbox {
	margin-bottom: 15px;
}

.wp-ai-chatbot-sidebar .postbox h3 {
	padding: 10px 15px;
	margin: 0;
	font-size: 14px;
	background: #f1f1f1;
	border-bottom: 1px solid #ddd;
}

.wp-ai-chatbot-sidebar .postbox .inside {
	padding: 15px;
}

.wp-ai-chatbot-sidebar .postbox code {
	display: block;
	padding: 10px;
	background: #f8f8f8;
	border: 1px solid #ddd;
	border-radius: 4px;
	margin: 10px 0;
	font-family: monospace;
	font-size: 13px;
}

.wp-ai-chatbot-sidebar .postbox table {
	margin: 0;
}

.wp-ai-chatbot-sidebar .postbox table td {
	padding: 8px 10px;
	border-bottom: 1px solid #eee;
	font-size: 12px;
}

.wp-ai-chatbot-sidebar .postbox ol {
	margin: 0;
	padding-left: 20px;
}

.wp-ai-chatbot-sidebar .postbox li {
	margin-bottom: 8px;
	font-size: 13px;
}

@media (max-width: 782px) {
	.wp-ai-chatbot-admin-container {
		flex-direction: column;
	}
	
	.wp-ai-chatbot-sidebar {
		max-width: none;
	}
}';
			wp_add_inline_style( $this->plugin_name, $inline_css );
		}

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in SublimityChat_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The SublimityChat_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script( $this->plugin_name, SUBLIMITYCHAT_PLUGIN_URL . 'admin/js/wp-ai-chatbot-admin.js', array( 'jquery' ), $this->version, false );

		// Add inline scripts for admin settings page
		$screen = get_current_screen();
		if ( $screen && 'settings_page_wp-ai-chatbot-settings' === $screen->id ) {
			$nonce = wp_create_nonce( 'sublimitychat_admin' );
			$inline_js = 'function wpAiChatbotForceReindex() {
	const progressDiv = document.getElementById("wp-ai-chatbot-reindex-progress");
	progressDiv.style.display = "block";
	progressDiv.innerHTML = "<p><strong>Starting complete reindex...</strong></p>";
	
	fetch(ajaxurl, {
		method: "POST",
		headers: {
			"Content-Type": "application/x-www-form-urlencoded",
		},
		body: new URLSearchParams({
			action: "sublimitychat_force_reindex",
			nonce: "' . esc_js( $nonce ) . '"
		})
	})
	.then(response => response.json())
	.then(data => {
		if (data.success) {
			progressDiv.innerHTML = "<p style=\"color: green;\"><strong>✅ Reindex completed successfully!</strong></p><p>Total indexed: " + data.data.total_indexed + "</p>";
			setTimeout(() => location.reload(), 3000);
		} else {
			progressDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Error:</strong> " + data.data + "</p>";
		}
	})
	.catch(error => {
		progressDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Network Error:</strong> " + error.message + "</p>";
	});
}

function wpAiChatbotDebugIndex() {
	const debugDiv = document.getElementById("wp-ai-chatbot-index-debug");
	debugDiv.style.display = "block";
	debugDiv.innerHTML = "<p>Loading debug information...</p>";
	
	fetch(ajaxurl, {
		method: "POST",
		headers: {
			"Content-Type": "application/x-www-form-urlencoded",
		},
		body: new URLSearchParams({
			action: "sublimitychat_debug_index",
			nonce: "' . esc_js( $nonce ) . '"
		})
	})
	.then(response => response.json())
	.then(data => {
		if (data.success) {
			debugDiv.innerHTML = "<h4>Debug Information:</h4><pre>" + JSON.stringify(data.data, null, 2) + "</pre>";
		} else {
			debugDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Error:</strong> " + data.data + "</p>";
		}
	})
	.catch(error => {
		debugDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Network Error:</strong> " + error.message + "</p>";
	});
}

function wpAiChatbotTestContentContext() {
	const testDiv = document.getElementById("wp-ai-chatbot-content-test");
	testDiv.style.display = "block";
	testDiv.innerHTML = "<p>Testing content context...</p>";
	
	fetch(ajaxurl, {
		method: "POST",
		headers: {
			"Content-Type": "application/x-www-form-urlencoded",
		},
		body: new URLSearchParams({
			action: "sublimitychat_test_content_context",
			nonce: "' . esc_js( $nonce ) . '",
			test_query: "what services do you offer"
		})
	})
	.then(response => response.json())
	.then(data => {
		if (data.success) {
			testDiv.innerHTML = "<h4>Content Context Test (Query: \"what services do you offer\"):</h4><pre>" + JSON.stringify(data.data, null, 2) + "</pre>";
		} else {
			testDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Error:</strong> " + data.data + "</p>";
		}
	})
	.catch(error => {
		testDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Network Error:</strong> " + error.message + "</p>";
	});
}

function wpAiChatbotFixDatabase() {
	const progressDiv = document.getElementById("wp-ai-chatbot-reindex-progress");
	progressDiv.style.display = "block";
	progressDiv.innerHTML = "<p><strong>Fixing database structure...</strong></p>";
	
	fetch(ajaxurl, {
		method: "POST",
		headers: {
			"Content-Type": "application/x-www-form-urlencoded",
		},
		body: new URLSearchParams({
			action: "sublimitychat_fix_database",
			nonce: "' . esc_js( $nonce ) . '"
		})
	})
	.then(response => response.json())
	.then(data => {
		if (data.success) {
			progressDiv.innerHTML = "<p style=\"color: green;\"><strong>✅ Database structure fixed!</strong></p>";
			setTimeout(() => location.reload(), 2000);
		} else {
			progressDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Error:</strong> " + data.data + "</p>";
		}
	})
	.catch(error => {
		progressDiv.innerHTML = "<p style=\"color: red;\"><strong>❌ Network Error:</strong> " + error.message + "</p>";
	});
}';
			wp_add_inline_script( $this->plugin_name, $inline_js );
		}

	}

	/**
	 * Add admin menu for the plugin.
	 *
	 * @since    1.0.0
	 */
	public function add_admin_menu() {
		
		add_options_page(
			__( 'AI ChatBot Settings', 'sublimity-ai-chatbot-gemini' ),
			__( 'AI ChatBot', 'sublimity-ai-chatbot-gemini' ),
			'manage_options',
			'sublimitychat-settings',
			array( $this, 'display_settings_page' )
		);

	}

	/**
	 * Initialize admin settings.
	 *
	 * @since    1.0.0
	 */
	public function admin_init() {
		
		// Register settings sections
		add_settings_section(
			'sublimitychat_api_section',
			__( 'API Configuration', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'api_section_callback' ),
			'sublimitychat-settings'
		);

		add_settings_section(
			'sublimitychat_appearance_section',
			__( 'Appearance Settings', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'appearance_section_callback' ),
			'sublimitychat-settings'
		);

		add_settings_section(
			'sublimitychat_behavior_section',
			__( 'Behavior Settings', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'behavior_section_callback' ),
			'sublimitychat-settings'
		);

		add_settings_section(
			'sublimitychat_content_section',
			__( 'Content Settings', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'content_section_callback' ),
			'sublimitychat-settings'
		);

		// Register individual settings
		$this->register_api_settings();
		$this->register_appearance_settings();
		$this->register_behavior_settings();
		$this->register_content_settings();

	}

	/**
	 * Register API configuration settings.
	 *
	 * @since    1.0.0
	 */
	private function register_api_settings() {
		
		register_setting( 'sublimitychat-settings', 'sublimitychat_backend_api_url', array(
			'sanitize_callback' => array( $this, 'sanitize_backend_url' )
		) );

		add_settings_field(
			'sublimitychat_backend_api_url',
			__( 'Backend API URL', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'backend_url_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_api_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_backend_api_key', array(
			'sanitize_callback' => 'sanitize_text_field'
		) );

		add_settings_field(
			'sublimitychat_backend_api_key',
			__( 'Backend API Key', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'backend_api_key_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_api_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_gemini_api_key', array(
			'sanitize_callback' => 'sanitize_text_field'
		) );

		add_settings_field(
			'sublimitychat_gemini_api_key',
			__( 'Google Gemini API Key (Fallback)', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'api_key_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_api_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_system_prompt', array(
			'sanitize_callback' => 'wp_kses_post'
		) );

		add_settings_field(
			'sublimitychat_system_prompt',
			__( 'System Prompt', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'system_prompt_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_api_section'
		);

	}

	/**
	 * Register appearance settings.
	 *
	 * @since    1.0.0
	 */
	private function register_appearance_settings() {
		
		register_setting( 'sublimitychat-settings', 'sublimitychat_chatbot_enabled', array(
			'sanitize_callback' => array( $this, 'sanitize_checkbox' )
		) );

		add_settings_field(
			'sublimitychat_chatbot_enabled',
			__( 'Enable Chatbot', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'chatbot_enabled_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_appearance_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_chatbot_position', array(
			'sanitize_callback' => 'sanitize_text_field'
		) );

		add_settings_field(
			'sublimitychat_chatbot_position',
			__( 'Widget Position', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'chatbot_position_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_appearance_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_chatbot_primary_color', array(
			'sanitize_callback' => 'sanitize_hex_color'
		) );

		add_settings_field(
			'sublimitychat_chatbot_primary_color',
			__( 'Primary Color', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'chatbot_color_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_appearance_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_chatbot_title', array(
			'sanitize_callback' => 'sanitize_text_field'
		) );

		add_settings_field(
			'sublimitychat_chatbot_title',
			__( 'Chatbot Title', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'chatbot_title_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_appearance_section'
		);

	}

	/**
	 * Register behavior settings.
	 *
	 * @since    1.0.0
	 */
	private function register_behavior_settings() {
		
		register_setting( 'sublimitychat-settings', 'sublimitychat_response_cache_enabled', array(
			'sanitize_callback' => array( $this, 'sanitize_checkbox' )
		) );

		add_settings_field(
			'sublimitychat_response_cache_enabled',
			__( 'Enable Response Caching', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'cache_enabled_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_behavior_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_cache_duration_hours', array(
			'sanitize_callback' => 'absint'
		) );

		add_settings_field(
			'sublimitychat_cache_duration_hours',
			__( 'Cache Duration (Hours)', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'cache_duration_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_behavior_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_max_conversation_length', array(
			'sanitize_callback' => 'absint'
		) );

		add_settings_field(
			'sublimitychat_max_conversation_length',
			__( 'Max Conversation Length', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'max_conversation_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_behavior_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_web_search_default', array(
			'sanitize_callback' => array( $this, 'sanitize_checkbox' )
		) );

		add_settings_field(
			'sublimitychat_web_search_default',
			__( 'Allow Web Search by Default', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'web_search_default_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_behavior_section'
		);

	}

	/**
	 * Register content settings.
	 *
	 * @since    1.0.0
	 */
	private function register_content_settings() {
		
		register_setting( 'sublimitychat-settings', 'sublimitychat_content_indexing_enabled', array(
			'sanitize_callback' => array( $this, 'sanitize_checkbox' )
		) );

		add_settings_field(
			'sublimitychat_content_indexing_enabled',
			__( 'Enable Content Indexing', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'content_indexing_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_content_section'
		);

		register_setting( 'sublimitychat-settings', 'sublimitychat_index_post_types', array(
			'sanitize_callback' => array( $this, 'sanitize_post_types' )
		) );

		add_settings_field(
			'sublimitychat_index_post_types',
			__( 'Index Post Types', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'index_post_types_field_callback' ),
			'sublimitychat-settings',
			'sublimitychat_content_section'
		);

		// Add content index management section
		add_settings_field(
			'sublimitychat_content_index_status',
			__( 'Content Index Status', 'sublimity-ai-chatbot-gemini' ),
			array( $this, 'content_index_status_callback' ),
			'sublimitychat-settings',
			'sublimitychat_content_section'
		);

	}

	/**
	 * Display the settings page.
	 *
	 * @since    1.0.0
	 */
	public function display_settings_page() {
		include_once SUBLIMITYCHAT_PLUGIN_DIR . 'admin/partials/wp-ai-chatbot-admin-display.php';
	}

	/**
	 * Section callbacks.
	 */
	public function api_section_callback() {
		echo '<p>' . esc_html__( 'Connect your chatbot to the managed backend service and optionally configure a fallback Gemini key.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function appearance_section_callback() {
		echo '<p>' . esc_html__( 'Customize the appearance of your chatbot widget.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function behavior_section_callback() {
		echo '<p>' . esc_html__( 'Configure chatbot behavior and performance settings.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function content_section_callback() {
		echo '<p>' . esc_html__( 'Control which content the chatbot can access and reference.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	/**
	 * Field callbacks.
	 */
	public function backend_url_field_callback() {
		$value = get_option( 'sublimitychat_backend_api_url', SUBLIMITYCHAT_DEFAULT_BACKEND_URL );
		echo '<input type="url" id="sublimitychat_backend_api_url" name="sublimitychat_backend_api_url" value="' . esc_attr( $value ) . '" class="regular-text" placeholder="' . esc_attr( SUBLIMITYCHAT_DEFAULT_BACKEND_URL ) . '" />';
		echo '<p class="description">' . esc_html__( 'Enter the base URL of the managed chatbot backend. Leave unchanged to use the hosted OmniBot service.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function backend_api_key_field_callback() {
		$value = get_option( 'sublimitychat_backend_api_key', '' );
		echo '<input type="password" id="sublimitychat_backend_api_key" name="sublimitychat_backend_api_key" value="' . esc_attr( $value ) . '" class="regular-text" />';
		echo '<p class="description">' . esc_html__( 'Tenant API key issued by the backend. Required for content sync and chat.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function api_key_field_callback() {
		$value = get_option( 'sublimitychat_gemini_api_key', '' );
		echo '<input type="password" id="sublimitychat_gemini_api_key" name="sublimitychat_gemini_api_key" value="' . esc_attr( $value ) . '" class="regular-text" />';
		echo '<p class="description">' . esc_html__( 'Optional fallback key used only if backend is unreachable.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function system_prompt_field_callback() {
		$value = get_option( 'sublimitychat_system_prompt', __( 'You are a helpful assistant for this website. Use the provided content to answer questions accurately and helpfully.', 'sublimity-ai-chatbot-gemini' ) );
		echo '<textarea id="sublimitychat_system_prompt" name="sublimitychat_system_prompt" rows="4" class="large-text">' . esc_textarea( $value ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'This prompt will be sent to the AI to define its behavior and personality.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function chatbot_enabled_field_callback() {
		$value = get_option( 'sublimitychat_chatbot_enabled', false );
		echo '<input type="checkbox" id="sublimitychat_chatbot_enabled" name="sublimitychat_chatbot_enabled" value="1" ' . checked( 1, $value, false ) . ' />';
		echo '<label for="sublimitychat_chatbot_enabled">' . esc_html__( 'Show chatbot widget on frontend', 'sublimity-ai-chatbot-gemini' ) . '</label>';
	}

	public function chatbot_position_field_callback() {
		$value = get_option( 'sublimitychat_chatbot_position', 'bottom-right' );
		$positions = array(
			'bottom-right' => __( 'Bottom Right', 'sublimity-ai-chatbot-gemini' ),
			'bottom-left'  => __( 'Bottom Left', 'sublimity-ai-chatbot-gemini' ),
		);
		echo '<select id="sublimitychat_chatbot_position" name="sublimitychat_chatbot_position">';
		foreach ( $positions as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( $key, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public function chatbot_color_field_callback() {
		$value = get_option( 'sublimitychat_chatbot_primary_color', '#007cba' );
		echo '<input type="color" id="sublimitychat_chatbot_primary_color" name="sublimitychat_chatbot_primary_color" value="' . esc_attr( $value ) . '" />';
	}

	public function chatbot_title_field_callback() {
		$value = get_option( 'sublimitychat_chatbot_title', __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ) );
		echo '<input type="text" id="sublimitychat_chatbot_title" name="sublimitychat_chatbot_title" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	public function cache_enabled_field_callback() {
		$value = get_option( 'sublimitychat_response_cache_enabled', true );
		echo '<input type="checkbox" id="sublimitychat_response_cache_enabled" name="sublimitychat_response_cache_enabled" value="1" ' . checked( 1, $value, false ) . ' />';
		echo '<label for="sublimitychat_response_cache_enabled">' . esc_html__( 'Cache responses to reduce API costs', 'sublimity-ai-chatbot-gemini' ) . '</label>';
	}

	public function cache_duration_field_callback() {
		$value = get_option( 'sublimitychat_cache_duration_hours', 24 );
		echo '<input type="number" id="sublimitychat_cache_duration_hours" name="sublimitychat_cache_duration_hours" value="' . esc_attr( $value ) . '" min="1" max="168" />';
		echo '<p class="description">' . esc_html__( 'How long to cache responses (1-168 hours).', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function max_conversation_field_callback() {
		$value = get_option( 'sublimitychat_max_conversation_length', 10 );
		echo '<input type="number" id="sublimitychat_max_conversation_length" name="sublimitychat_max_conversation_length" value="' . esc_attr( $value ) . '" min="3" max="50" />';
		echo '<p class="description">' . esc_html__( 'Maximum number of messages to keep in conversation memory.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function web_search_default_field_callback() {
		$value = get_option( 'sublimitychat_web_search_default', false );
		echo '<input type="checkbox" id="sublimitychat_web_search_default" name="sublimitychat_web_search_default" value="1" ' . checked( 1, $value, false ) . ' />';
		echo '<label for="sublimitychat_web_search_default">' . esc_html__( 'Allow external web search when no site content matches.', 'sublimity-ai-chatbot-gemini' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Visitors can still toggle web search off inside the chat widget. This setting only controls the default state.', 'sublimity-ai-chatbot-gemini' ) . '</p>';
	}

	public function content_indexing_field_callback() {
		$value = get_option( 'sublimitychat_content_indexing_enabled', true );
		echo '<input type="checkbox" id="sublimitychat_content_indexing_enabled" name="sublimitychat_content_indexing_enabled" value="1" ' . checked( 1, $value, false ) . ' />';
		echo '<label for="sublimitychat_content_indexing_enabled">' . esc_html__( 'Index website content for better responses', 'sublimity-ai-chatbot-gemini' ) . '</label>';
	}

	public function index_post_types_field_callback() {
		$selected = get_option( 'sublimitychat_index_post_types', array( 'post', 'page' ) );
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		
		foreach ( $post_types as $post_type ) {
			$checked = in_array( $post_type->name, $selected ) ? 'checked="checked"' : '';
			echo '<label><input type="checkbox" name="sublimitychat_index_post_types[]" value="' . esc_attr( $post_type->name ) . '" ' . $checked . ' /> ' . esc_html( $post_type->label ) . '</label><br>';
		}
	}

	/**
	 * Content index status callback.
	 *
	 * @since    1.0.0
	 */
	public function content_index_status_callback() {
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-sublimitychat-content-indexer.php';
		$indexer = SublimityChat_Content_Indexer::get_instance();
		$stats = $indexer->get_index_stats();
		
		echo '<div class="wp-ai-chatbot-index-status">';
		
		if ( isset( $stats['error'] ) ) {
			echo '<p style="color: red;"><strong>Error:</strong> ' . esc_html( $stats['error'] ) . '</p>';
			echo '<button type="button" class="button" onclick="wpAiChatbotFixDatabase()">' . esc_html__( 'Fix Database Structure', 'sublimity-ai-chatbot-gemini' ) . '</button>';
		} else {
			echo '<p><strong>' . esc_html__( 'Total indexed items:', 'sublimity-ai-chatbot-gemini' ) . '</strong> ' . esc_html( $stats['total_items'] ) . '</p>';
			
			if ( ! empty( $stats['by_post_type'] ) ) {
				echo '<p><strong>' . esc_html__( 'By content type:', 'sublimity-ai-chatbot-gemini' ) . '</strong></p>';
				echo '<ul>';
				foreach ( $stats['by_post_type'] as $type => $count ) {
					echo '<li>' . esc_html( ucfirst( $type ) ) . ': ' . esc_html( $count ) . '</li>';
				}
				echo '</ul>';
			}
			
			echo '<p><strong>' . esc_html__( 'Last reindex:', 'sublimity-ai-chatbot-gemini' ) . '</strong> ' . esc_html( $stats['last_reindex'] ) . '</p>';
			echo '<p><strong>' . esc_html__( 'Database size:', 'sublimity-ai-chatbot-gemini' ) . '</strong> ' . esc_html( $stats['table_size_mb'] ) . ' MB</p>';
		}
		
		echo '<div style="margin-top: 15px;">';
		echo '<button type="button" class="button button-primary" onclick="wpAiChatbotForceReindex()">' . esc_html__( 'Force Complete Reindex', 'sublimity-ai-chatbot-gemini' ) . '</button> ';
		echo '<button type="button" class="button" onclick="wpAiChatbotDebugIndex()">' . esc_html__( 'Debug Index Status', 'sublimity-ai-chatbot-gemini' ) . '</button> ';
		echo '<button type="button" class="button" onclick="wpAiChatbotTestContentContext()">' . esc_html__( 'Test Content Context', 'sublimity-ai-chatbot-gemini' ) . '</button>';
		echo '</div>';
		
		echo '<div id="wp-ai-chatbot-index-debug" style="margin-top: 15px; display: none;"></div>';
		echo '<div id="wp-ai-chatbot-reindex-progress" style="margin-top: 15px; display: none;"></div>';
		echo '<div id="wp-ai-chatbot-content-test" style="margin-top: 15px; display: none;"></div>';
		echo '</div>';
	}

	/**
	 * Sanitization callbacks.
	 */
	public function sanitize_checkbox( $value ) {
		return isset( $value ) ? 1 : 0;
	}

	public function sanitize_backend_url( $value ) {
		$value = trim( $value );
		if ( empty( $value ) ) {
			return '';
		}

		if ( ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
			add_settings_error( 'sublimitychat_backend_api_url', 'invalid-url', __( 'Please enter a valid backend URL.', 'sublimity-ai-chatbot-gemini' ) );
			return get_option( 'sublimitychat_backend_api_url', '' );
		}

		return untrailingslashit( esc_url_raw( $value ) );
	}

	public function sanitize_post_types( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_map( 'sanitize_text_field', $value );
	}

	/**
	 * Handle manual reindex AJAX request.
	 *
	 * @since    1.0.0
	 */
	public function handle_manual_reindex() {
		
		// Verify nonce and permissions
		if ( ! check_ajax_referer( 'sublimitychat_reindex', 'nonce', false ) || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sublimity-ai-chatbot-gemini' ) ) );
		}

		try {
			// Get the content indexer and trigger reindexing
			$indexer = SublimityChat_Content_Indexer::get_instance();
			$indexer->reindex_all_content();

			// Get updated stats
			$stats = $indexer->get_index_stats();

			wp_send_json_success( array( 
				'message' => sprintf( 
					__( 'Content reindexed successfully! Indexed %d items.', 'sublimity-ai-chatbot-gemini' ), 
					$stats['total_items'] 
				),
				'stats' => $stats
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 
				'message' => sprintf( 
					__( 'Reindexing failed: %s', 'sublimity-ai-chatbot-gemini' ), 
					$e->getMessage() 
				) 
			) );
		}
	}

	/**
	 * Handle debug index AJAX request.
	 *
	 * @since    1.0.0
	 */
	public function handle_debug_index() {
		
		// Verify nonce and permissions
		if ( ! check_ajax_referer( 'sublimitychat_debug', 'nonce', false ) || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sublimity-ai-chatbot-gemini' ) ) );
		}

		try {
			// Get the content indexer and debug info
			$indexer = SublimityChat_Content_Indexer::get_instance();
			$debug_info = $indexer->debug_index_status();

			wp_send_json_success( $debug_info );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 
				'message' => sprintf( 
					__( 'Debug failed: %s', 'sublimity-ai-chatbot-gemini' ), 
					$e->getMessage() 
				) 
			) );
		}
	}

	/**
	 * Handle database migration AJAX request.
	 *
	 * @since    1.0.0
	 */
	public function handle_migrate_database() {
		
		// Verify nonce and permissions
		if ( ! check_ajax_referer( 'sublimitychat_migrate', 'nonce', false ) || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'sublimity-ai-chatbot-gemini' ) ) );
		}

		try {
			// Load activator and run migration
			require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-activator.php';
			
			// Use reflection to call private migration method
			$activator = new ReflectionClass( 'SublimityChat_Activator' );
			$migrate_method = $activator->getMethod( 'migrate_database_tables' );
			$migrate_method->setAccessible( true );
			$migrate_method->invoke( null );
			
			// Recreate tables
			$create_method = $activator->getMethod( 'create_database_tables' );
			$create_method->setAccessible( true );
			$create_method->invoke( null );

			wp_send_json_success( array( 
				'message' => __( 'Database migration completed successfully!', 'sublimity-ai-chatbot-gemini' )
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 
				'message' => sprintf( 
					__( 'Migration failed: %s', 'sublimity-ai-chatbot-gemini' ), 
					$e->getMessage() 
				) 
			) );
		}
	}

} 