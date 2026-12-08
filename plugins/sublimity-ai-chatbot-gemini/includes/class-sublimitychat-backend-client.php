<?php
/**
 * Backend API client for WP AI ChatBot.
 *
 * Provides a thin wrapper around the SaaS backend that stores
 * embeddings/content chunks and generates chat responses.
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class SublimityChat_Backend_Client {

	/**
	 * Singleton instance.
	 *
	 * @var SublimityChat_Backend_Client|null
	 */
	private static $instance = null;

	/**
	 * Retrieve the singleton instance of the backend client.
	 *
	 * @since 1.1.0
	 * @return SublimityChat_Backend_Client
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Last error message captured from the backend.
	 *
	 * @var string|null
	 */
	private $last_error = null;

	/**
	 * Return the backend API base URL with trailing slash removed.
	 *
	 * @return string
	 */
	public function get_api_url() {
		$option = trim( get_option( 'sublimitychat_backend_api_url', '' ) );

		if ( empty( $option ) ) {
			$option = trim( getenv( 'SUBLIMITYCHAT_BACKEND_API_URL' ) ?: '' );
		}

		if ( empty( $option ) ) {
			$option = SUBLIMITYCHAT_DEFAULT_BACKEND_URL;
		}

		if ( empty( $option ) ) {
			return '';
		}

		return untrailingslashit( esc_url_raw( $option ) );
	}

	/**
	 * Return the backend API key.
	 *
	 * @return string
	 */
	public function get_api_key() {
		$key = trim( get_option( 'sublimitychat_backend_api_key', '' ) );

		if ( empty( $key ) ) {
			$key = trim( getenv( 'SUBLIMITYCHAT_BACKEND_API_KEY' ) ?: '' );
		}

		return $key;
	}

	/**
	 * Whether backend integration appears to be configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return ! empty( $this->get_api_url() ) && ! empty( $this->get_api_key() );
	}

	/**
	 * Retrieve the last error string, if any.
	 *
	 * @return string|null
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Send content chunks to the backend for indexing.
	 *
	 * @param array $chunks Content chunks payload.
	 *
	 * @return array|WP_Error
	 */
	public function sync_content( $chunks ) {
		return $this->request( 'POST', 'api/content', array( 'chunks' => $chunks ) );
	}

	/**
	 * Delete a content source from the backend index.
	 *
	 * @param string $source_id Source identifier.
	 *
	 * @return array|WP_Error
	 */
	public function delete_content( $source_id ) {
		return $this->request( 'DELETE', 'api/content', array( 'sourceId' => $source_id ) );
	}

	/**
	 * Send a chat request to the backend.
	 *
	 * @param array $payload Chat payload.
	 *
	 * @return array|WP_Error
	 */
	public function chat( $payload ) {
		return $this->request( 'POST', 'api/chat', $payload );
	}

	/**
	 * Perform an HTTP request to the backend.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   API path relative to the configured base URL.
	 * @param array|null $body   Optional JSON payload.
	 *
	 * @return array|WP_Error
	 */
	private function request( $method, $path, $body = null ) {
		$this->last_error = null;

		if ( ! $this->is_configured() ) {
			$this->last_error = __( 'Backend API is not configured.', 'sublimity-ai-chatbot-gemini' );
			return new WP_Error( 'sublimitychat_backend_not_configured', $this->last_error );
		}

		$base = trailingslashit( $this->get_api_url() );
		// Remove any duplicate /api/ prefix if base URL already includes it
		$base_has_api = ( substr( $base, -5 ) === '/api/' );
		if ( $base_has_api && strpos( $path, 'api/' ) === 0 ) {
			$path = substr( $path, 4 ); // Remove 'api/' prefix
		}
		// Ensure we're using the /api/ prefix for backend routes if base doesn't have it
		if ( ! $base_has_api && strpos( $path, 'api/' ) !== 0 ) {
			$path = 'api/' . ltrim( $path, '/' );
		}
		$url  = $base . ltrim( $path, '/' );

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 30, // Increased timeout for AI requests
			'headers' => array(
				'Content-Type' => 'application/json',
				'x-api-key'    => $this->get_api_key(), // Use lowercase header name to match backend
			),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$this->last_error = $response->get_error_message();
			sublimitychat_log( 'Backend request failed: ' . $this->last_error, 'error' );
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body_raw = wp_remote_retrieve_body( $response );

		$data = array();
		if ( ! empty( $body_raw ) ) {
			$data = json_decode( $body_raw, true );
		}

		if ( $code >= 400 ) {
			$message = isset( $data['error'] ) ? $data['error'] : $body_raw;
			$this->last_error = sprintf( 'Backend returned HTTP %d: %s', $code, $message );
			sublimitychat_log( 'Backend error: ' . $this->last_error, 'error' );
			return new WP_Error( 'sublimitychat_backend_http_error', $this->last_error, $data );
		}

		if ( ! empty( $body_raw ) && null === $data && JSON_ERROR_NONE !== json_last_error() ) {
			$this->last_error = __( 'Failed to decode backend response.', 'sublimity-ai-chatbot-gemini' );
			return new WP_Error( 'sublimitychat_backend_parse_error', $this->last_error );
		}

		return is_array( $data ) ? $data : array();
	}
}
