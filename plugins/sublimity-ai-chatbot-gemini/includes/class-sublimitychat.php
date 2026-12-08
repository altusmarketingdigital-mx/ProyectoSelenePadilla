<?php
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * public-facing side of the site and the admin area.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 * @author     SublimitySoft <hello@sublimitysoft.com>
 */
class SublimityChat {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      SublimityChat_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'SUBLIMITYCHAT_VERSION' ) ) {
			$this->version = SUBLIMITYCHAT_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'wp-ai-chatbot';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - SublimityChat_Loader. Orchestrates the hooks of the plugin.
	 * - SublimityChat_i18n. Defines internationalization functionality.
	 * - SublimityChat_Admin. Defines all hooks for the admin area.
	 * - SublimityChat_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'admin/class-sublimitychat-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'public/class-sublimitychat-public.php';

		/**
		 * Helper functions for the plugin.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/functions.php';

		/**
		 * The class responsible for Google Gemini API integration.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-gemini-client.php';

		/**
		 * The class responsible for content indexing and searching.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-content-indexer.php';

		/**
		 * Backend API client.
		 */
		require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-backend-client.php';

		$this->loader = new SublimityChat_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the SublimityChat_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new SublimityChat_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new SublimityChat_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_admin_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'admin_init' );
		
		// Add AJAX handlers for admin
		$this->loader->add_action( 'wp_ajax_sublimitychat_reindex_content', $plugin_admin, 'handle_manual_reindex' );
		$this->loader->add_action( 'wp_ajax_sublimitychat_debug_index', $plugin_admin, 'handle_debug_index' );
		$this->loader->add_action( 'wp_ajax_sublimitychat_migrate_database', $plugin_admin, 'handle_migrate_database' );
		$this->loader->add_action( 'wp_ajax_sublimitychat_force_reindex', $this, 'ajax_force_reindex' );
		$this->loader->add_action( 'wp_ajax_sublimitychat_test_content_context', $this, 'ajax_test_content_context' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new SublimityChat_Public( $this->get_plugin_name(), $this->get_version() );

		// Load styles with high priority (99) to ensure they load after theme styles
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles', 99 );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
		$this->loader->add_action( 'wp_footer', $plugin_public, 'render_chatbot_widget' );
		$this->loader->add_action( 'init', $plugin_public, 'register_shortcode' );
		$this->loader->add_action( 'rest_api_init', $plugin_public, 'register_rest_routes' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    SublimityChat_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

	/**
	 * AJAX handler for forcing complete reindex.
	 *
	 * @since    1.0.0
	 */
	public function ajax_force_reindex() {
		
		// Verify nonce and capabilities
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'sublimitychat_admin' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Security check failed' );
		}

		try {
			require_once plugin_dir_path( __FILE__ ) . 'class-sublimitychat-content-indexer.php';
			$indexer = SublimityChat_Content_Indexer::get_instance();
			
			// Force complete reindex
			$indexer->reindex_all_content();
			
			// Get updated stats
			$stats = $indexer->get_index_stats();
			
			wp_send_json_success( array(
				'message' => 'Reindex completed successfully',
				'total_indexed' => $stats['total_items'],
				'stats' => $stats
			) );
			
		} catch ( Exception $e ) {
			wp_send_json_error( 'Reindex failed: ' . $e->getMessage() );
		}
	}

	/**
	 * AJAX handler for debugging index status.
	 *
	 * @since    1.0.0
	 */
	public function ajax_debug_index() {
		
		// Verify nonce and capabilities
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'sublimitychat_admin' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Security check failed' );
		}

		try {
			require_once plugin_dir_path( __FILE__ ) . 'class-sublimitychat-content-indexer.php';
			$indexer = SublimityChat_Content_Indexer::get_instance();
			
			$debug_info = $indexer->debug_index_status();
			
			wp_send_json_success( $debug_info );
			
		} catch ( Exception $e ) {
			wp_send_json_error( 'Debug failed: ' . $e->getMessage() );
		}
	}

	/**
	 * AJAX handler for testing content context.
	 *
	 * @since    1.0.0
	 */
	public function ajax_test_content_context() {
		
		// Verify nonce and capabilities
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'sublimitychat_admin' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Security check failed' );
		}

		try {
			require_once plugin_dir_path( __FILE__ ) . 'class-sublimitychat-content-indexer.php';
			$indexer = SublimityChat_Content_Indexer::get_instance();
			
			$test_query = sanitize_text_field( $_POST['test_query'] ?? 'what services do you offer' );
			$context = $indexer->get_content_context( $test_query );
			
			wp_send_json_success( array(
				'query' => $test_query,
				'context_count' => count( $context ),
				'context' => $context
			) );
			
		} catch ( Exception $e ) {
			wp_send_json_error( 'Content context test failed: ' . $e->getMessage() );
		}
	}
} 