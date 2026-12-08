<?php
/**
 * Helper functions for the plugin.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Get plugin option with fallback.
 *
 * @since    1.0.0
 * @param    string    $option_name    Option name without prefix.
 * @param    mixed     $default        Default value.
 * @return   mixed                     Option value.
 */
function sublimitychat_get_option( $option_name, $default = false ) {
	return get_option( 'sublimitychat_' . $option_name, $default );
}

/**
 * Update plugin option.
 *
 * @since    1.0.0
 * @param    string    $option_name    Option name without prefix.
 * @param    mixed     $value          Option value.
 * @return   bool                      Success status.
 */
function sublimitychat_update_option( $option_name, $value ) {
	return update_option( 'sublimitychat_' . $option_name, $value );
}

/**
 * Delete plugin option.
 *
 * @since    1.0.0
 * @param    string    $option_name    Option name without prefix.
 * @return   bool                      Success status.
 */
function sublimitychat_delete_option( $option_name ) {
	return delete_option( 'sublimitychat_' . $option_name );
}

/**
 * Log plugin events for debugging.
 *
 * @since    1.0.0
 * @param    string    $message    Log message.
 * @param    string    $level      Log level (info, warning, error).
 */
function sublimitychat_log( $message, $level = 'info' ) {
	
	// Only log if WP_DEBUG is enabled
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}

	$log_message = sprintf(
		'[%s] WP AI ChatBot [%s]: %s',
		current_time( 'mysql' ),
		strtoupper( $level ),
		$message
	);

	error_log( $log_message );
}

/**
 * Sanitize and validate API key.
 *
 * @since    1.0.0
 * @param    string    $api_key    API key to validate.
 * @return   string|false          Sanitized API key or false if invalid.
 */
function sublimitychat_validate_api_key( $api_key ) {
	
	$api_key = trim( $api_key );

	if ( empty( $api_key ) ) {
		return false;
	}

	return sanitize_text_field( $api_key );
}

/**
 * Get backend API URL option.
 *
 * @since 1.1.0
 * @return string
 */
function sublimitychat_get_backend_api_url() {
	return esc_url_raw( get_option( 'sublimitychat_backend_api_url', SUBLIMITYCHAT_DEFAULT_BACKEND_URL ) );
}

/**
 * Get backend API key option.
 *
 * @since 1.1.0
 * @return string
 */
function sublimitychat_get_backend_api_key() {
	return get_option( 'sublimitychat_backend_api_key', '' );
}

/**
 * Whether backend integration is configured.
 *
 * @since 1.1.0
 * @return bool
 */
function sublimitychat_backend_is_configured() {
	if ( ! class_exists( 'SublimityChat_Backend_Client' ) ) {
		return false;
	}

	$client = SublimityChat_Backend_Client::get_instance();
	return $client->is_configured();
}

/**
 * Build cache key for backend session mapping.
 *
 * @since 1.1.0
 * @param string $session_id Local session identifier.
 * @return string
 */
function sublimitychat_get_backend_session_option_key( $session_id ) {
	return 'sublimitychat_backend_session_' . md5( $session_id );
}

/**
 * Retrieve the backend session ID for a local session.
 *
 * @since 1.1.0
 * @param string $session_id Local session identifier.
 * @return string Backend session UUID or empty string.
 */
function sublimitychat_get_backend_session_id( $session_id ) {
	if ( empty( $session_id ) ) {
		return '';
	}

	$key = sublimitychat_get_backend_session_option_key( $session_id );

	$stored = get_transient( $key );
	if ( false === $stored ) {
		$stored = get_option( $key, '' );
		if ( ! empty( $stored ) ) {
			set_transient( $key, $stored, DAY_IN_SECONDS );
		}
	}

	return is_string( $stored ) ? $stored : '';
}

/**
 * Persist mapping between local session ID and backend session UUID.
 *
 * @since 1.1.0
 * @param string $session_id Local session identifier.
 * @param string $backend_session_id Backend session UUID.
 */
function sublimitychat_set_backend_session_id( $session_id, $backend_session_id ) {
	if ( empty( $session_id ) || empty( $backend_session_id ) ) {
		return;
	}

	$key = sublimitychat_get_backend_session_option_key( $session_id );
	set_transient( $key, $backend_session_id, DAY_IN_SECONDS * 2 );
	update_option( $key, $backend_session_id, false );
}

/**
 * Remove backend session mapping for a local session.
 *
 * @since 1.1.0
 * @param string $session_id Local session identifier.
 */
function sublimitychat_delete_backend_session_id( $session_id ) {
	if ( empty( $session_id ) ) {
		return;
	}

	$key = sublimitychat_get_backend_session_option_key( $session_id );
	delete_transient( $key );
	delete_option( $key );
}

/**
 * Generate secure hash for caching.
 *
 * @since    1.0.0
 * @param    string    $input    Input string to hash.
 * @return   string              Secure hash.
 */
function sublimitychat_generate_hash( $input ) {
	return hash( 'sha256', $input . wp_salt() );
}

/**
 * Check if current user can manage chatbot settings.
 *
 * @since    1.0.0
 * @return   bool    User has permission.
 */
function sublimitychat_user_can_manage() {
	return current_user_can( 'manage_options' );
}

/**
 * Get formatted timestamp.
 *
 * @since    1.0.0
 * @param    string    $format    PHP date format.
 * @return   string              Formatted timestamp.
 */
function sublimitychat_get_timestamp( $format = 'Y-m-d H:i:s' ) {
	return current_time( $format );
}

/**
 * Clean expired cache entries.
 *
 * @since    1.0.0
 * @return   int    Number of deleted entries.
 */
function sublimitychat_clean_expired_cache() {
	global $wpdb;

	$cache_table = $wpdb->prefix . 'ai_chatbot_cache';
	$current_time = sublimitychat_get_timestamp();

	$deleted = $wpdb->query( $wpdb->prepare(
		"DELETE FROM $cache_table WHERE expires_at < %s",
		$current_time
	) );

	if ( $deleted ) {
		sublimitychat_log( "Cleaned {$deleted} expired cache entries", 'info' );
	}

	return (int) $deleted;
}

/**
 * Clean expired sessions.
 *
 * @since    1.0.0
 * @return   int    Number of deleted sessions.
 */
function sublimitychat_clean_expired_sessions() {
	global $wpdb;

	$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';
	$current_time = sublimitychat_get_timestamp();

	$deleted = $wpdb->query( $wpdb->prepare(
		"DELETE FROM $sessions_table WHERE expires_at < %s",
		$current_time
	) );

	if ( $deleted ) {
		sublimitychat_log( "Cleaned {$deleted} expired sessions", 'info' );
	}

	return (int) $deleted;
}

/**
 * Get user IP address safely.
 *
 * @since    1.0.0
 * @return   string    User IP address.
 */
function sublimitychat_get_user_ip() {
	
	// Check for shared internet/proxy
	if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
		$ip = $_SERVER['HTTP_CLIENT_IP'];
	} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
	} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = $_SERVER['REMOTE_ADDR'];
	} else {
		$ip = '0.0.0.0';
	}

	// Sanitize IP
	$ip = filter_var( $ip, FILTER_VALIDATE_IP );
	
	return $ip ? $ip : '0.0.0.0';
}

/**
 * Get user agent safely.
 *
 * @since    1.0.0
 * @return   string    User agent string.
 */
function sublimitychat_get_user_agent() {
	
	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? $_SERVER['HTTP_USER_AGENT'] : '';
	
	// Sanitize and limit length
	$user_agent = sanitize_text_field( $user_agent );
	$user_agent = substr( $user_agent, 0, 255 );
	
	return $user_agent;
}

/**
 * Get cache statistics.
 *
 * @since    1.0.0
 * @return   array    Cache statistics.
 */
function sublimitychat_get_cache_stats() {
	global $wpdb;

	$cache_table = $wpdb->prefix . 'ai_chatbot_cache';
	$current_time = sublimitychat_get_timestamp();

	$total = $wpdb->get_var( "SELECT COUNT(*) FROM $cache_table" );
	$active = $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM $cache_table WHERE expires_at > %s",
		$current_time
	) );
	$expired = $total - $active;

	return array(
		'total'   => (int) $total,
		'active'  => (int) $active,
		'expired' => (int) $expired,
	);
}

/**
 * Get session statistics.
 *
 * @since    1.0.0
 * @return   array    Session statistics.
 */
function sublimitychat_get_session_stats() {
	global $wpdb;

	$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';
	$current_time = sublimitychat_get_timestamp();

	$total = $wpdb->get_var( "SELECT COUNT(*) FROM $sessions_table" );
	$active = $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM $sessions_table WHERE expires_at > %s",
		$current_time
	) );
	$expired = $total - $active;

	return array(
		'total'   => (int) $total,
		'active'  => (int) $active,
		'expired' => (int) $expired,
	);
}

/**
 * Schedule or reschedule cleanup tasks.
 *
 * @since    1.0.0
 */
function sublimitychat_schedule_cleanup() {
	
	// Clear existing schedules
	wp_clear_scheduled_hook( 'sublimitychat_daily_cleanup' );
	wp_clear_scheduled_hook( 'sublimitychat_weekly_reindex' );

	// Schedule new tasks
	if ( ! wp_next_scheduled( 'sublimitychat_daily_cleanup' ) ) {
		wp_schedule_event( time(), 'daily', 'sublimitychat_daily_cleanup' );
	}

	if ( ! wp_next_scheduled( 'sublimitychat_weekly_reindex' ) ) {
		wp_schedule_event( time(), 'weekly', 'sublimitychat_weekly_reindex' );
	}
}

/**
 * Daily cleanup task callback.
 *
 * @since    1.0.0
 */
function sublimitychat_daily_cleanup_task() {
	sublimitychat_clean_expired_cache();
	sublimitychat_clean_expired_sessions();
	sublimitychat_log( 'Daily cleanup task completed', 'info' );
}

/**
 * Weekly reindex task callback.
 *
 * @since    1.0.0
 */
function sublimitychat_weekly_reindex_task() {
	// This will be implemented in Phase 4 when we add content indexing
	sublimitychat_log( 'Weekly reindex task triggered (not implemented yet)', 'info' );
}

// Hook cleanup tasks
add_action( 'sublimitychat_daily_cleanup', 'sublimitychat_daily_cleanup_task' );
add_action( 'sublimitychat_weekly_reindex', 'sublimitychat_weekly_reindex_task' );

/**
 * Get WordPress content for chatbot context.
 * This is a placeholder that will be expanded in Phase 4.
 *
 * @since    1.0.0
 * @param    string    $query    Search query.
 * @param    int       $limit    Result limit.
 * @return   array               Content results.
 */
function sublimitychat_get_relevant_content( $query = '', $limit = 5 ) {
	
	// Placeholder implementation
	// In Phase 4, this will perform intelligent content search
	
	$results = array();
	
	// Get recent posts as fallback
	$posts = get_posts( array(
		'numberposts' => $limit,
		'post_status' => 'publish',
		'post_type'   => array( 'post', 'page' ),
	) );

	foreach ( $posts as $post ) {
		$results[] = array(
			'type'    => $post->post_type,
			'title'   => $post->post_title,
			'content' => wp_trim_words( $post->post_content, 50 ),
			'url'     => get_permalink( $post->ID ),
		);
	}

	return $results;
} 