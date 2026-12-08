<?php
/**
 * Google Gemini API Client for WordPress AI Chatbot
 *
 * Handles communication with Google Gemini API including authentication,
 * streaming responses, error handling, and response caching.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

/**
 * Google Gemini API Client class.
 *
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 * @author     Rakesh Sharma <support@sublimitysoft.com>
 */
class SublimityChat_Gemini_Client {

	/**
	 * Google Gemini API base URL.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $api_base_url    The Gemini API base URL.
	 */
	private $api_base_url = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * API key for authentication.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $api_key    The Gemini API key.
	 */
	private $api_key;

	/**
	 * Request timeout in seconds.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      int    $timeout    Request timeout.
	 */
	private $timeout = 30;

	/**
	 * Default model to use.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $model    The Gemini model name.
	 */
	private $model = 'gemini-1.5-flash';

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string    $api_key    The Gemini API key.
	 */
	public function __construct( $api_key = null ) {
		$this->api_key = $api_key ?: get_option( 'sublimitychat_gemini_api_key', '' );
		
		if ( empty( $this->api_key ) ) {
			sublimitychat_log( 'Gemini API key not configured', 'error' );
		}
	}

	/**
	 * Generate AI response for user message.
	 *
	 * @since    1.0.0
	 * @param    string    $message           User message.
	 * @param    array     $conversation      Previous conversation context.
	 * @param    string    $system_prompt     System prompt for AI behavior.
	 * @param    array     $content_context   WordPress content context.
	 * @return   array                        Response array with success status and data.
	 */
	public function generate_response( $message, $conversation = array(), $system_prompt = '', $content_context = array() ) {
		
		try {
			// Validate inputs
			if ( empty( $message ) ) {
				throw new Exception( 'Message cannot be empty' );
			}

			if ( empty( $this->api_key ) ) {
				throw new Exception( 'API key not configured' );
			}

			// Check cache first
			$cache_key = $this->generate_cache_key( $message, $conversation, $system_prompt, $content_context );
			$cached_response = $this->get_cached_response( $cache_key );
			
			if ( $cached_response ) {
				sublimitychat_log( 'Returning cached response for message: ' . substr( $message, 0, 50 ), 'info' );
				return array(
					'success' => true,
					'response' => $cached_response,
					'cached' => true,
				);
			}

			// Prepare request payload
			$payload = $this->prepare_request_payload( $message, $conversation, $system_prompt, $content_context );

			// Make API request
			$api_response = $this->make_api_request( $payload );

			if ( ! $api_response['success'] ) {
				throw new Exception( $api_response['error'] );
			}

			// Extract response text
			$response_text = $this->extract_response_text( $api_response['data'] );

			// Cache the response
			$this->cache_response( $cache_key, $response_text );

			sublimitychat_log( 'Generated AI response for message: ' . substr( $message, 0, 50 ), 'info' );

			return array(
				'success' => true,
				'response' => $response_text,
				'cached' => false,
			);

		} catch ( Exception $e ) {
			sublimitychat_log( 'Gemini API error: ' . $e->getMessage(), 'error' );
			
			return array(
				'success' => false,
				'error' => $e->getMessage(),
				'fallback_response' => $this->get_fallback_response(),
			);
		}
	}

	/**
	 * Generate streaming AI response.
	 *
	 * @since    1.0.0
	 * @param    string    $message           User message.
	 * @param    array     $conversation      Previous conversation context.
	 * @param    string    $system_prompt     System prompt for AI behavior.
	 * @param    array     $content_context   WordPress content context.
	 * @return   array                        Response array with success status and stream data.
	 */
	public function generate_streaming_response( $message, $conversation = array(), $system_prompt = '', $content_context = array() ) {
		
		try {
			// Validate inputs
			if ( empty( $message ) ) {
				throw new Exception( 'Message cannot be empty' );
			}

			if ( empty( $this->api_key ) ) {
				throw new Exception( 'API key not configured' );
			}

			// Check cache first (streaming responses can still be cached)
			$cache_key = $this->generate_cache_key( $message, $conversation, $system_prompt, $content_context );
			$cached_response = $this->get_cached_response( $cache_key );
			
			if ( $cached_response ) {
				return array(
					'success' => true,
					'response' => $cached_response,
					'cached' => true,
					'stream' => false,
				);
			}

			// Prepare streaming request payload
			$payload = $this->prepare_request_payload( $message, $conversation, $system_prompt, $content_context, true );

			sublimitychat_log( 'Starting streaming response for message: ' . substr( $message, 0, 50 ), 'info' );

			return array(
				'success' => true,
				'stream' => true,
				'payload' => $payload,
				'cache_key' => $cache_key,
			);

		} catch ( Exception $e ) {
			sublimitychat_log( 'Gemini streaming API error: ' . $e->getMessage(), 'error' );
			
			return array(
				'success' => false,
				'error' => $e->getMessage(),
				'fallback_response' => $this->get_fallback_response(),
			);
		}
	}

	/**
	 * Prepare request payload for Gemini API.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    string     $message           User message.
	 * @param    array      $conversation      Previous conversation context.
	 * @param    string     $system_prompt     System prompt for AI behavior.
	 * @param    array      $content_context   WordPress content context.
	 * @param    bool       $stream            Whether to enable streaming.
	 * @return   array                         Request payload.
	 */
	private function prepare_request_payload( $message, $conversation, $system_prompt, $content_context, $stream = false ) {
		
		// Build conversation history
		$contents = array();

		// Add system prompt if provided
		if ( ! empty( $system_prompt ) ) {
			$contents[] = array(
				'role' => 'user',
				'parts' => array(
					array( 'text' => 'System: ' . $system_prompt )
				)
			);
		}

		// Add content context if available
		if ( ! empty( $content_context ) ) {
			$context_text = $this->format_content_context( $content_context );
			$contents[] = array(
				'role' => 'user',
				'parts' => array(
					array( 'text' => 'Website Content Context: ' . $context_text )
				)
			);
		}

		// Add conversation history
		foreach ( $conversation as $turn ) {
			if ( isset( $turn['role'] ) && isset( $turn['message'] ) ) {
				$contents[] = array(
					'role' => $turn['role'] === 'user' ? 'user' : 'model',
					'parts' => array(
						array( 'text' => $turn['message'] )
					)
				);
			}
		}

		// Add current user message
		$contents[] = array(
			'role' => 'user',
			'parts' => array(
				array( 'text' => $message )
			)
		);

		$payload = array(
			'contents' => $contents,
			'generationConfig' => array(
				'temperature' => 0.7,
				'topK' => 40,
				'topP' => 0.95,
				'maxOutputTokens' => 1024,
			),
			'safetySettings' => array(
				array(
					'category' => 'HARM_CATEGORY_HARASSMENT',
					'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
				),
				array(
					'category' => 'HARM_CATEGORY_HATE_SPEECH',
					'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
				),
				array(
					'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
					'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
				),
				array(
					'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
					'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
				),
			),
		);

		return $payload;
	}

	/**
	 * Make API request to Gemini.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    array    $payload    Request payload.
	 * @return   array                Response array with success status and data.
	 */
	private function make_api_request( $payload ) {
		
		$endpoint = $this->api_base_url . $this->model . ':generateContent?key=' . $this->api_key;

		$args = array(
			'method'      => 'POST',
			'timeout'     => $this->timeout,
			'headers'     => array(
				'Content-Type' => 'application/json',
			),
			'body'        => wp_json_encode( $payload ),
		);

		$response = wp_remote_request( $endpoint, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => 'Network error: ' . $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $status_code !== 200 ) {
			$error_data = json_decode( $body, true );
			$error_message = isset( $error_data['error']['message'] ) 
				? $error_data['error']['message'] 
				: 'API request failed with status ' . $status_code;

			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		$data = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return array(
				'success' => false,
				'error'   => 'Invalid JSON response from API',
			);
		}

		return array(
			'success' => true,
			'data'    => $data,
		);
	}

	/**
	 * Extract response text from API response.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    array    $data    API response data.
	 * @return   string            Extracted response text.
	 */
	private function extract_response_text( $data ) {
		
		if ( ! isset( $data['candidates'] ) || empty( $data['candidates'] ) ) {
			throw new Exception( 'No response candidates found in API response' );
		}

		$candidate = $data['candidates'][0];

		if ( ! isset( $candidate['content']['parts'] ) || empty( $candidate['content']['parts'] ) ) {
			throw new Exception( 'No content parts found in API response' );
		}

		$parts = $candidate['content']['parts'];
		$response_text = '';

		foreach ( $parts as $part ) {
			if ( isset( $part['text'] ) ) {
				$response_text .= $part['text'];
			}
		}

		if ( empty( $response_text ) ) {
			throw new Exception( 'Empty response text from API' );
		}

		return trim( $response_text );
	}

	/**
	 * Format content context for AI consumption.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    array    $content_context    Content context array.
	 * @return   string                       Formatted context text.
	 */
	private function format_content_context( $content_context ) {
		
		if ( empty( $content_context ) ) {
			return '';
		}

		$formatted = array();
		$links_available = false;

		foreach ( $content_context as $content ) {
			if ( isset( $content['title'] ) && isset( $content['excerpt'] ) ) {
				$content_text = sprintf(
					"Title: %s\nContent: %s\nType: %s",
					$content['title'],
					$content['excerpt'],
					ucfirst( $content['type'] ?? 'content' )
				);

				// Add URL if available
				if ( isset( $content['url'] ) && ! empty( $content['url'] ) ) {
					$content_text .= "\nURL: " . $content['url'];
					$links_available = true;
				}

				// Add additional product information if it's a product
				if ( isset( $content['type'] ) && $content['type'] === 'product' ) {
					if ( isset( $content['price'] ) ) {
						$content_text .= "\nPrice Information: Available";
					}
					if ( isset( $content['stock_status'] ) ) {
						$content_text .= "\nStock Status: " . $content['stock_status'];
					}
				}

				$formatted[] = $content_text;
			}
		}

		$context_text = implode( "\n\n", $formatted );

		// Add instructions for the AI on how to use this content
		$instructions = "\n\nInstructions for responding:\n";
		$instructions .= "- Use the above content to provide accurate, helpful answers\n";
		$instructions .= "- When relevant information exists in the content, reference it directly\n";
		
		if ( $links_available ) {
			$instructions .= "- When mentioning specific pages, products, or content, include the relevant URL link\n";
			$instructions .= "- Format links as: [Page/Product Name](URL)\n";
			$instructions .= "- For product searches, provide direct links to relevant products\n";
		}
		
		$instructions .= "- If asked about services, pricing, contact info, or company details, use the specific information provided\n";
		$instructions .= "- Be conversational and helpful while staying accurate to the content\n";

		return $context_text . $instructions;
	}

	/**
	 * Generate cache key for response.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    string    $message           User message.
	 * @param    array     $conversation      Conversation context.
	 * @param    string    $system_prompt     System prompt.
	 * @param    array     $content_context   Content context.
	 * @return   string                       Cache key.
	 */
	private function generate_cache_key( $message, $conversation, $system_prompt, $content_context ) {
		
		$data = array(
			'message' => $message,
			'conversation' => $conversation,
			'system_prompt' => $system_prompt,
			'content_context' => $content_context,
			'model' => $this->model,
		);

		return sublimitychat_generate_hash( wp_json_encode( $data ) );
	}

	/**
	 * Get cached response.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    string    $cache_key    Cache key.
	 * @return   string|false            Cached response or false.
	 */
	private function get_cached_response( $cache_key ) {
		
		if ( ! get_option( 'sublimitychat_response_cache_enabled', true ) ) {
			return false;
		}

		global $wpdb;
		$cache_table = $wpdb->prefix . 'ai_chatbot_cache';

		$cached = $wpdb->get_var( $wpdb->prepare(
			"SELECT response_text FROM $cache_table WHERE query_hash = %s AND expires_at > %s",
			$cache_key,
			sublimitychat_get_timestamp()
		) );

		return $cached ?: false;
	}

	/**
	 * Cache response.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    string    $cache_key      Cache key.
	 * @param    string    $response_text  Response text to cache.
	 * @return   bool                      Success status.
	 */
	private function cache_response( $cache_key, $response_text ) {
		
		if ( ! get_option( 'sublimitychat_response_cache_enabled', true ) ) {
			return false;
		}

		global $wpdb;
		$cache_table = $wpdb->prefix . 'ai_chatbot_cache';

		$cache_duration = (int) get_option( 'sublimitychat_cache_duration_hours', 24 );
		$expires_at = wp_date( 'Y-m-d H:i:s', time() + ( $cache_duration * HOUR_IN_SECONDS ) );

		$result = $wpdb->insert(
			$cache_table,
			array(
				'query_hash'    => $cache_key,
				'query_text'    => '', // We don't store the full query for privacy
				'response_text' => $response_text,
				'context_hash'  => '', // Can be used for context-specific caching
				'created_at'    => sublimitychat_get_timestamp(),
				'expires_at'    => $expires_at,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $result !== false;
	}

	/**
	 * Get fallback response when API fails.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   string    Fallback response message.
	 */
	private function get_fallback_response() {
		$fallback_messages = array(
			__( "I'm sorry, I'm having trouble connecting right now. Please try again in a moment.", 'sublimity-ai-chatbot-gemini' ),
			__( "I'm experiencing some technical difficulties. Could you please rephrase your question?", 'sublimity-ai-chatbot-gemini' ),
			__( "I apologize for the inconvenience. Please try asking your question again.", 'sublimity-ai-chatbot-gemini' ),
		);

		return $fallback_messages[ array_rand( $fallback_messages ) ];
	}

	/**
	 * Validate API key format.
	 *
	 * @since    1.0.0
	 * @param    string    $api_key    API key to validate.
	 * @return   bool                  Valid API key format.
	 */
	public function validate_api_key( $api_key ) {
		// Gemini API keys typically start with "AIza" and are 39 characters long
		return preg_match( '/^AIza[A-Za-z0-9_-]{35}$/', $api_key );
	}

	/**
	 * Test API connection.
	 *
	 * @since    1.0.0
	 * @return   array    Test result with success status and message.
	 */
	public function test_connection() {
		
		if ( empty( $this->api_key ) ) {
			sublimitychat_log( 'API key is empty during connection test', 'error' );
			return array(
				'success' => false,
				'message' => __( 'API key not configured', 'sublimity-ai-chatbot-gemini' ),
			);
		}

		sublimitychat_log( 'Testing API connection with key: ' . substr( $this->api_key, 0, 10 ) . '...', 'info' );

		$test_response = $this->generate_response( 
			'Hello, this is a test message. Please respond with "Connection successful".',
			array(),
			'You are testing the API connection. Respond exactly with "Connection successful".'
		);

		sublimitychat_log( 'API test response: ' . wp_json_encode( $test_response ), 'info' );

		if ( $test_response['success'] ) {
			return array(
				'success' => true,
				'message' => __( 'API connection successful', 'sublimity-ai-chatbot-gemini' ),
			);
		} else {
			return array(
				'success' => false,
				'message' => sprintf( 
					__( 'API connection failed: %s', 'sublimity-ai-chatbot-gemini' ),
					$test_response['error']
				),
			);
		}
	}

	/**
	 * Get debug information for troubleshooting.
	 *
	 * @since    1.0.0
	 * @return   array    Debug information.
	 */
	public function get_debug_info() {
		return array(
			'api_key_configured' => ! empty( $this->api_key ),
			'api_key_format' => ! empty( $this->api_key ) ? $this->validate_api_key( $this->api_key ) : false,
			'api_key_length' => strlen( $this->api_key ),
			'api_key_prefix' => substr( $this->api_key, 0, 4 ),
			'model' => $this->model,
			'timeout' => $this->timeout,
			'api_base_url' => $this->api_base_url,
		);
	}
} 