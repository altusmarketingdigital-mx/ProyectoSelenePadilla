<?php
/**
 * Fired during plugin activation
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 * @author     Rakesh Sharma <support@sublimitysoft.com>
 */
class SublimityChat_Activator {

	/**
	 * Plugin activation tasks.
	 *
	 * Creates database tables, sets default options, and performs
	 * any other setup tasks required during plugin activation.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		
		// Migrate existing database tables if needed
		self::migrate_database_tables();
		
		// Create database tables
		self::create_database_tables();
		
		// Set default options
		self::set_default_options();
		
		// Initialize content indexing
		self::initialize_content_indexing();
		
		// Schedule cleanup tasks
		self::schedule_cleanup_tasks();

	}

	/**
	 * Migrate existing database tables to new structure.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function migrate_database_tables() {
		global $wpdb;

		// Drop old content index table if it exists with wrong structure
		$old_content_table = $wpdb->prefix . 'ai_chatbot_content_index';
		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $old_content_table ) );
		
		if ( $table_exists ) {
			// Check if it has the old structure (content_type vs post_type)
			$columns = $wpdb->get_results( "DESCRIBE $old_content_table" );
			$has_old_structure = false;
			
			foreach ( $columns as $column ) {
				if ( $column->Field === 'content_type' || $column->Field === 'content_id' ) {
					$has_old_structure = true;
					break;
				}
			}
			
			if ( $has_old_structure ) {
				$wpdb->query( "DROP TABLE $old_content_table" );
			}
		}

		// Fix sessions table if it has wrong structure
		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';
		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $sessions_table ) );
		
		if ( $table_exists ) {
			// Check if it has the wrong structure
			$columns = $wpdb->get_results( "DESCRIBE $sessions_table" );
			$needs_migration = true;
			
			foreach ( $columns as $column ) {
				if ( $column->Field === 'user_ip' ) {
					$needs_migration = false;
					break;
				}
			}
			
			if ( $needs_migration ) {
				$wpdb->query( "DROP TABLE $sessions_table" );
			}
		}
	}

	/**
	 * Create custom database tables for the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function create_database_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Cache table for storing AI responses
		$cache_table = $wpdb->prefix . 'ai_chatbot_cache';
		$cache_sql = "CREATE TABLE $cache_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			query_hash varchar(64) NOT NULL,
			query_text text NOT NULL,
			response_text longtext NOT NULL,
			context_hash varchar(64) NOT NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			expires_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY query_hash (query_hash),
			KEY expires_at (expires_at)
		) $charset_collate;";

		// Sessions table for conversation memory
		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';
		$sessions_sql = "CREATE TABLE $sessions_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			session_id varchar(64) NOT NULL,
			user_ip varchar(45) NOT NULL,
			user_agent text NOT NULL,
			conversation longtext NOT NULL,
			last_activity datetime DEFAULT CURRENT_TIMESTAMP,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			expires_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY session_id (session_id),
			KEY expires_at (expires_at),
			KEY last_activity (last_activity)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $cache_sql );
		dbDelta( $sessions_sql );

		// Create the content indexer table
		require_once plugin_dir_path( __FILE__ ) . 'class-sublimitychat-content-indexer.php';
		$indexer = SublimityChat_Content_Indexer::get_instance();
		$indexer->create_index_table();
	}

	/**
	 * Set default plugin options.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function set_default_options() {
		
		$default_options = array(
			'backend_api_url'         => SUBLIMITYCHAT_DEFAULT_BACKEND_URL,
			'backend_api_key'         => '',
			'gemini_api_key'           => '',
			'chatbot_enabled'          => false,
			'chatbot_position'         => 'bottom-right',
			'chatbot_primary_color'    => '#007cba',
			'chatbot_title'            => __( 'Ask me anything!', 'sublimity-ai-chatbot-gemini' ),
			'chatbot_placeholder'      => __( 'Type your message...', 'sublimity-ai-chatbot-gemini' ),
			'system_prompt'            => __( 'You are a helpful assistant for this website. Use the provided content to answer questions accurately and helpfully.', 'sublimity-ai-chatbot-gemini' ),
			'response_cache_enabled'   => true,
			'cache_duration_hours'     => 24,
			'session_duration_hours'   => 2,
			'max_conversation_length'  => 10,
			'content_indexing_enabled' => true,
			'index_post_types'         => array( 'post', 'page' ),
			'exclude_private_content'  => true,
		);

		foreach ( $default_options as $option_name => $option_value ) {
			$full_option_name = 'sublimitychat_' . $option_name;
			if ( false === get_option( $full_option_name ) ) {
				add_option( $full_option_name, $option_value );
			}
		}
	}

	/**
	 * Initialize content indexing.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function initialize_content_indexing() {
		
		// Schedule initial content indexing to run shortly after activation
		if ( ! wp_next_scheduled( 'sublimitychat_reindex_content' ) ) {
			wp_schedule_single_event( time() + 30, 'sublimitychat_reindex_content' );
		}

		// Set plugin activation flag
		update_option( 'sublimitychat_activated', current_time( 'mysql' ) );
		update_option( 'sublimitychat_needs_reindex', true );
	}

	/**
	 * Schedule cleanup tasks.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function schedule_cleanup_tasks() {
		
		// Schedule daily cleanup of expired cache and sessions
		if ( ! wp_next_scheduled( 'sublimitychat_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'sublimitychat_daily_cleanup' );
		}

		// Schedule weekly content reindexing
		if ( ! wp_next_scheduled( 'sublimitychat_weekly_reindex' ) ) {
			wp_schedule_event( time(), 'weekly', 'sublimitychat_weekly_reindex' );
		}
	}

} 