<?php
/**
 * Content Indexer for WP AI ChatBot
 *
 * Handles indexing and searching all WordPress content including posts, pages,
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce products, and custom post types for AI context.
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

/**
 * The content indexer functionality of the plugin.
 *
 * Indexes all website content into a custom database table for efficient AI chatbot responses.
 *
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */
class SublimityChat_Content_Indexer {

	/**
	 * The single instance of the class.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      SublimityChat_Content_Indexer    $instance    The single instance.
	 */
	private static $instance = null;
	private $backend_client;

	/**
	 * The database table name for content index.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $table_name    The table name.
	 */
	private $table_name;

	/**
	 * Get the single instance of the class.
	 *
	 * @since    1.0.0
	 * @return   SublimityChat_Content_Indexer    Single instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the content indexer.
	 *
	 * @since    1.0.0
	 */
	private function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'ai_chatbot_content_index';
		$this->backend_client = new SublimityChat_Backend_Client();
		
		// Hook into content updates
		add_action( 'save_post', array( $this, 'update_post_index' ), 10, 2 );
		add_action( 'delete_post', array( $this, 'delete_post_index' ) );
		add_action( 'sublimitychat_reindex_content', array( $this, 'reindex_all_content' ) );
	}

	/**
	 * Create the content index table.
	 *
	 * @since    1.0.0
	 */
	public function create_index_table() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$this->table_name} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			post_id bigint(20) NOT NULL,
			post_type varchar(20) NOT NULL,
			title text NOT NULL,
			content longtext NOT NULL,
			excerpt text,
			url varchar(512) NOT NULL,
			keywords text,
			content_hash varchar(32) NOT NULL,
			indexed_date datetime DEFAULT CURRENT_TIMESTAMP,
			last_modified datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY post_id (post_id),
			KEY post_type (post_type),
			KEY content_hash (content_hash),
			FULLTEXT KEY content_search (title, content, excerpt, keywords)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}

	/**
	 * Drop the content index table.
	 *
	 * @since    1.0.0
	 */
	public function drop_index_table() {
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$this->table_name}" );
	}

	/**
	 * Get content context for AI chatbot.
	 *
	 * @since    1.0.0
	 * @param    string    $user_query    User query.
	 * @param    string    $page_url      Current page URL (optional).
	 * @return   array                    Content context array.
	 */
	public function get_content_context( $user_query = '', $page_url = '' ) {
		
		$context = array();

		// 1. Always start with general site context (company info, key pages)
		$general_context = $this->get_comprehensive_site_context();
		$context = array_merge( $context, $general_context );

		// 2. If we have a specific query, search for relevant content
		if ( ! empty( $user_query ) ) {
			$search_results = $this->search_indexed_content( $user_query );
			
			// Merge search results, avoiding duplicates
			foreach ( $search_results as $result ) {
				$duplicate = false;
				foreach ( $context as $existing ) {
					if ( isset( $existing['url'] ) && isset( $result['url'] ) && $existing['url'] === $result['url'] ) {
						$duplicate = true;
						break;
					}
				}
				if ( ! $duplicate ) {
					$context[] = $result;
				}
			}
		}

		// 3. Add recent content for additional context
		$recent_content = $this->get_recent_content( 3 );
		foreach ( $recent_content as $result ) {
			$duplicate = false;
			foreach ( $context as $existing ) {
				if ( isset( $existing['url'] ) && isset( $result['url'] ) && $existing['url'] === $result['url'] ) {
					$duplicate = true;
					break;
				}
			}
			if ( ! $duplicate && count( $context ) < 20 ) {
				$context[] = $result;
			}
		}

		// Sort by relevance and limit results to reasonable size for AI context
		$context = $this->sort_by_relevance( $context );
		$context = array_slice( $context, 0, 15 ); // Increased from 10 to 15

		return $context;
	}

	/**
	 * Search indexed content using full-text search.
	 *
	 * @since    1.0.0
	 * @param    string    $query    Search query.
	 * @return   array               Search results.
	 */
	private function search_indexed_content( $query ) {
		global $wpdb;

		// Clean and prepare search terms
		$search_terms = $this->extract_search_terms( $query );
		$search_query = implode( ' ', $search_terms );
		
		if ( empty( $search_query ) ) {
			return array();
		}

		$content = array();

		// 1. First try exact phrase match
		$exact_results = $this->search_exact_phrase( $query );
		$content = array_merge( $content, $exact_results );

		// 2. Then try full-text search with individual terms
		$sql = "SELECT *, 
				MATCH(title, content, excerpt, keywords) AGAINST(%s IN NATURAL LANGUAGE MODE) as relevance_score
				FROM {$this->table_name} 
				WHERE MATCH(title, content, excerpt, keywords) AGAINST(%s IN NATURAL LANGUAGE MODE)
				AND relevance_score > 0
				ORDER BY relevance_score DESC 
				LIMIT 12";

		$results = $wpdb->get_results( 
			$wpdb->prepare( $sql, $search_query, $search_query ),
			ARRAY_A 
		);

		foreach ( $results as $row ) {
			// Avoid duplicates from exact phrase search
			$duplicate = false;
			foreach ( $content as $existing ) {
				if ( $existing['url'] === $row['url'] ) {
					$duplicate = true;
					break;
				}
			}
			
			if ( ! $duplicate ) {
				$content[] = array(
					'title' => $row['title'],
					'excerpt' => $this->get_enhanced_excerpt( $row['content'], $row['excerpt'] ),
					'type' => $row['post_type'],
					'url' => $row['url'],
					'relevance_score' => floatval( $row['relevance_score'] ),
				);
			}
		}

		// 3. If we don't have enough results, try broader search
		if ( count( $content ) < 5 ) {
			$broader_results = $this->search_broader_terms( $search_terms );
			foreach ( $broader_results as $result ) {
				$duplicate = false;
				foreach ( $content as $existing ) {
					if ( $existing['url'] === $result['url'] ) {
						$duplicate = true;
						break;
					}
				}
				if ( ! $duplicate && count( $content ) < 10 ) {
					$content[] = $result;
				}
			}
		}

		return $content;
	}

	/**
	 * Search for exact phrase matches.
	 *
	 * @since    1.0.0
	 * @param    string    $query    Search query.
	 * @return   array               Search results.
	 */
	private function search_exact_phrase( $query ) {
		global $wpdb;

		$content = array();
		$clean_query = trim( strtolower( $query ) );
		
		if ( strlen( $clean_query ) < 3 ) {
			return $content;
		}

		// Search for exact phrase in title and content
		$sql = "SELECT * FROM {$this->table_name} 
				WHERE (
					LOWER(title) LIKE %s OR 
					LOWER(content) LIKE %s OR 
					LOWER(excerpt) LIKE %s
				)
				ORDER BY 
					CASE WHEN LOWER(title) LIKE %s THEN 1 ELSE 2 END,
					CHAR_LENGTH(content) DESC
				LIMIT 5";

		$like_query = '%' . $wpdb->esc_like( $clean_query ) . '%';
		$title_priority = '%' . $wpdb->esc_like( $clean_query ) . '%';

		$results = $wpdb->get_results( 
			$wpdb->prepare( $sql, $like_query, $like_query, $like_query, $title_priority ),
			ARRAY_A 
		);

		foreach ( $results as $row ) {
			$content[] = array(
				'title' => $row['title'],
				'excerpt' => $this->get_enhanced_excerpt( $row['content'], $row['excerpt'] ),
				'type' => $row['post_type'],
				'url' => $row['url'],
				'relevance_score' => 10, // High relevance for exact matches
			);
		}

		return $content;
	}

	/**
	 * Search with broader terms when initial search yields few results.
	 *
	 * @since    1.0.0
	 * @param    array    $search_terms    Array of search terms.
	 * @return   array                     Search results.
	 */
	private function search_broader_terms( $search_terms ) {
		global $wpdb;

		$content = array();
		
		if ( empty( $search_terms ) ) {
			return $content;
		}

		// Search for individual terms
		foreach ( $search_terms as $term ) {
			if ( strlen( $term ) < 3 ) continue;

			$sql = "SELECT * FROM {$this->table_name} 
					WHERE (
						title LIKE %s OR 
						content LIKE %s OR 
						keywords LIKE %s
					)
					ORDER BY CHAR_LENGTH(content) DESC
					LIMIT 3";

			$like_term = '%' . $wpdb->esc_like( $term ) . '%';
			
			$results = $wpdb->get_results( 
				$wpdb->prepare( $sql, $like_term, $like_term, $like_term ),
				ARRAY_A 
			);

			foreach ( $results as $row ) {
				$content[] = array(
					'title' => $row['title'],
					'excerpt' => $this->get_enhanced_excerpt( $row['content'], $row['excerpt'] ),
					'type' => $row['post_type'],
					'url' => $row['url'],
					'relevance_score' => 4,
				);
			}
		}

		return $content;
	}

	/**
	 * Get comprehensive site context (about, contact, key pages, services).
	 *
	 * @since    1.0.0
	 * @return   array    Comprehensive site context.
	 */
	private function get_comprehensive_site_context() {
		global $wpdb;

		$context = array();

		// Add site info
		$context[] = array(
			'title' => get_bloginfo( 'name' ),
			'excerpt' => get_bloginfo( 'description' ),
			'type' => 'site_info',
			'url' => home_url(),
			'relevance_score' => 10,
		);

		// Get ALL important pages, not just some
		$sql = "SELECT * FROM {$this->table_name} 
				WHERE post_type = 'page'
				ORDER BY CHAR_LENGTH(content) DESC, title ASC";

		$all_pages = $wpdb->get_results( $sql, ARRAY_A );

		// Prioritize key pages by title/slug patterns
		$priority_patterns = array(
			'about' => array( 'about', 'about-us', 'about us', 'company', 'who we are', 'our story' ),
			'services' => array( 'services', 'what we do', 'offerings', 'solutions', 'products' ),
			'contact' => array( 'contact', 'contact-us', 'contact us', 'get in touch', 'reach us' ),
			'home' => array( 'home', 'homepage', 'welcome', 'main' ),
		);

		$found_priority_pages = array();

		foreach ( $all_pages as $page ) {
			$title_lower = strtolower( $page['title'] );
			$url_lower = strtolower( $page['url'] );
			
			foreach ( $priority_patterns as $category => $patterns ) {
				foreach ( $patterns as $pattern ) {
					if ( strpos( $title_lower, $pattern ) !== false || strpos( $url_lower, $pattern ) !== false ) {
						$found_priority_pages[$category] = array(
							'title' => $page['title'],
							'excerpt' => $this->get_enhanced_excerpt( $page['content'], $page['excerpt'] ),
							'type' => 'page',
							'url' => $page['url'],
							'relevance_score' => 8,
						);
						break 2; // Found a match, move to next page
					}
				}
			}
		}

		// Add all found priority pages
		$context = array_merge( $context, array_values( $found_priority_pages ) );

		// Add any remaining important pages (with substantial content)
		$added_pages = 0;
		foreach ( $all_pages as $page ) {
			// Skip if already added as priority page
			$already_added = false;
			foreach ( $found_priority_pages as $priority_page ) {
				if ( $priority_page['url'] === $page['url'] ) {
					$already_added = true;
					break;
				}
			}
			
			if ( ! $already_added && strlen( $page['content'] ) > 100 && $added_pages < 5 ) {
				$context[] = array(
					'title' => $page['title'],
					'excerpt' => $this->get_enhanced_excerpt( $page['content'], $page['excerpt'] ),
					'type' => 'page',
					'url' => $page['url'],
					'relevance_score' => 5,
				);
				$added_pages++;
			}
		}

		return $context;
	}

	/**
	 * Get recent content for additional context.
	 *
	 * @since    1.0.0
	 * @param    int    $limit    Number of recent items to get.
	 * @return   array           Recent content.
	 */
	private function get_recent_content( $limit = 3 ) {
		global $wpdb;

		$sql = "SELECT * FROM {$this->table_name} 
				WHERE post_type IN ('post', 'product')
				ORDER BY indexed_date DESC
				LIMIT %d";

		$results = $wpdb->get_results( 
			$wpdb->prepare( $sql, $limit ),
			ARRAY_A 
		);

		$content = array();
		foreach ( $results as $row ) {
			$content[] = array(
				'title' => $row['title'],
				'excerpt' => $this->get_enhanced_excerpt( $row['content'], $row['excerpt'] ),
				'type' => $row['post_type'],
				'url' => $row['url'],
				'relevance_score' => 3,
			);
		}

		return $content;
	}

	/**
	 * Get enhanced excerpt from content.
	 *
	 * @since    1.0.0
	 * @param    string    $content    Full content.
	 * @param    string    $excerpt    Existing excerpt.
	 * @return   string                Enhanced excerpt.
	 */
	private function get_enhanced_excerpt( $content, $excerpt ) {
		if ( ! empty( $excerpt ) && strlen( $excerpt ) > 50 ) {
			return $excerpt;
		}

		// Create a better excerpt from content
		$enhanced = wp_trim_words( $content, 60 ); // Increased from 40 to 60 words
		
		// If still too short, get more content
		if ( strlen( $enhanced ) < 100 && strlen( $content ) > strlen( $enhanced ) ) {
			$enhanced = wp_trim_words( $content, 100 );
		}

		return $enhanced;
	}

	/**
	 * Index all content from the website.
	 *
	 * @since    1.0.0
	 */
	public function reindex_all_content() {
		global $wpdb;

		// Debug: Log the start of reindexing
		error_log( 'WP AI ChatBot: Starting content reindex' );

		// Clear existing index
		$wpdb->query( "TRUNCATE TABLE {$this->table_name}" );

		// Get all publishable post types
		$post_types = $this->get_indexable_post_types();
		error_log( 'WP AI ChatBot: Post types to index: ' . implode( ', ', $post_types ) );

		// Index in batches to avoid memory issues
		$batch_size = 50;
		$offset = 0;
		$total_indexed = 0;

		do {
			$posts = get_posts( array(
				'post_type' => $post_types,
				'post_status' => 'publish',
				'posts_per_page' => $batch_size,
				'offset' => $offset,
				'orderby' => 'ID',
				'order' => 'ASC',
			) );

			error_log( 'WP AI ChatBot: Found ' . count( $posts ) . ' posts in batch starting at offset ' . $offset );

			foreach ( $posts as $post ) {
				// Skip excluded posts during reindex
				if ( $this->should_exclude_post( $post ) ) {
					// Delete from index if it exists
					$this->delete_post_index( $post->ID );
					continue;
				}
				
				$indexed = $this->index_single_post( $post );
				if ( $indexed ) {
					$total_indexed++;
				}
			}

			$offset += $batch_size;

		} while ( count( $posts ) === $batch_size );

		error_log( 'WP AI ChatBot: Reindex completed. Total indexed: ' . $total_indexed );

		// Update option to track last reindex
		update_option( 'sublimitychat_last_reindex', current_time( 'mysql' ) );
	}

	/**
	 * Check if a post should be excluded from indexing.
	 *
	 * @since    1.0.0
	 * @param    WP_Post    $post    Post object.
	 * @return   bool                True if should be excluded.
	 */
	private function should_exclude_post( $post ) {
		$title = strtolower( $post->post_title );
		$slug = strtolower( $post->post_name );
		
		// Exclude template/configuration pages
		$exclude_patterns = array(
			// Template/configuration patterns
			'tour full with frame',
			'tour side thumbnail',
			'tour thumbnail style',
			'tour classic',
			'sidebar',
			'template',
			'configuration',
			'config',
			'setting',
			'layout',
			'style',
			'page template',
			'page builder',
			// Common WordPress template patterns
			'archive',
			'search results',
			'404',
			'homepage template',
		);
		
		foreach ( $exclude_patterns as $pattern ) {
			if ( strpos( $title, $pattern ) !== false || strpos( $slug, $pattern ) !== false ) {
				error_log( "WP AI ChatBot: Excluding post {$post->ID} - matches pattern: {$pattern}" );
				return true;
			}
		}
		
		// Exclude pages with very short content that are likely templates
		$content_length = strlen( wp_strip_all_tags( $post->post_content ) );
		if ( $content_length < 50 && $post->post_type === 'page' ) {
			// Check if it's a template page by looking for template-related meta
			$page_template = get_post_meta( $post->ID, '_wp_page_template', true );
			if ( ! empty( $page_template ) && $page_template !== 'default' ) {
				error_log( "WP AI ChatBot: Excluding post {$post->ID} - appears to be a template page" );
				return true;
			}
		}
		
		return false;
	}

	/**
	 * Index a single post.
	 *
	 * @since    1.0.0
	 * @param    WP_Post    $post    Post object.
	 */
	private function index_single_post( $post ) {
		global $wpdb;

		// Debug: Log post being processed
		error_log( "WP AI ChatBot: Processing post ID {$post->ID} - '{$post->post_title}' ({$post->post_type})" );

		// Check if post should be excluded
		if ( $this->should_exclude_post( $post ) ) {
			error_log( "WP AI ChatBot: Skipping post {$post->ID} - excluded by filter" );
			// Delete from index if it exists
			$this->delete_post_index( $post->ID );
			return false;
		}

		// Enhanced content processing
		$content = $this->process_post_content( $post );

		// Debug: Log content length
		error_log( "WP AI ChatBot: Post {$post->ID} content length: " . strlen( $content ) );

		// More lenient content threshold - even short pages might have important info
		if ( strlen( $content ) < 10 ) {
			error_log( "WP AI ChatBot: Skipping post {$post->ID} - content too short" );
			return false;
		}

		// Enhanced excerpt creation
		$excerpt = $this->create_comprehensive_excerpt( $post, $content );

		// Enhanced keyword generation
		$keywords = $this->generate_enhanced_keywords( $post->post_title, $content, $post );

		// Create content hash for change detection
		$content_hash = md5( $post->post_title . $content . $post->post_excerpt . $post->post_modified );

		// Check if content has changed
		$existing = $wpdb->get_var( 
			$wpdb->prepare( 
				"SELECT content_hash FROM {$this->table_name} WHERE post_id = %d", 
				$post->ID 
			) 
		);

		if ( $existing === $content_hash ) {
			error_log( "WP AI ChatBot: Skipping post {$post->ID} - no changes detected" );
			return false; // No changes, skip
		}

		// Insert or update locally
		$data = array(
			'post_id' => $post->ID,
			'post_type' => $post->post_type,
			'title' => $post->post_title,
			'content' => $content,
			'excerpt' => $excerpt,
			'url' => get_permalink( $post->ID ),
			'keywords' => $keywords,
			'content_hash' => $content_hash,
		);

		if ( $existing ) {
			$result = $wpdb->update( 
				$this->table_name, 
				$data, 
				array( 'post_id' => $post->ID ),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			error_log( "WP AI ChatBot: Updated post {$post->ID} - Result: " . ($result !== false ? 'Success' : 'Failed') );
		} else {
			$result = $wpdb->insert( 
				$this->table_name, 
				$data,
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			error_log( "WP AI ChatBot: Inserted post {$post->ID} - Result: " . ($result !== false ? 'Success' : 'Failed') );
		}

		if ( $this->backend_client->is_configured() ) {
			$base_metadata = $this->build_base_metadata( $post, $excerpt, $keywords );
			$chunks        = $this->build_backend_chunks( $post, $content, $base_metadata );

			if ( empty( $chunks ) ) {
				error_log( 'WP AI ChatBot: No chunks generated for post ' . $post->ID );
				return $result !== false;
			}

			$source_id     = 'post-' . $post->ID;
			$delete_result = $this->backend_client->delete_content( $source_id );
			if ( is_wp_error( $delete_result ) ) {
				error_log( 'WP AI ChatBot: Could not clear existing chunks for ' . $source_id . ' - ' . $delete_result->get_error_message() );
			}

			foreach ( array_chunk( $chunks, 10 ) as $batch ) {
				$response = $this->backend_client->sync_content( $batch );
				if ( is_wp_error( $response ) ) {
					error_log( 'WP AI ChatBot: Backend sync failed for post ' . $post->ID . ' - ' . $response->get_error_message() );
					return false;
				}
			}

			error_log( sprintf( 'WP AI ChatBot: Synced %d chunks for post %d', count( $chunks ), $post->ID ) );
		}

		return $result !== false;
	}

	/**
	 * Build content chunks for backend indexing.
	 *
	 * @param WP_Post $post
	 * @param string  $content
	 * @param string  $excerpt
	 * @param string  $keywords
	 *
	 * @return array
	 */
	private function build_base_metadata( $post, $excerpt, $keywords ) {
		$metadata = array(
			'excerpt'        => $excerpt,
			'keywords'       => $keywords,
			'postType'       => $post->post_type,
			'permalink'      => get_permalink( $post->ID ),
			'featuredImage'  => get_the_post_thumbnail_url( $post->ID, 'large' ),
			'taxonomies'     => $this->collect_taxonomy_terms( $post ),
			'customFields'   => $this->collect_relevant_meta( $post->ID ),
		);

		return array_filter( $metadata );
	}

	private function collect_taxonomy_terms( $post ) {
		$result = array();
		$taxonomies = get_object_taxonomies( $post->post_type, 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_the_terms( $post->ID, $taxonomy->name );
			if ( empty( $terms ) || is_wp_error( $terms ) ) {
				continue;
			}

			$result[ $taxonomy->name ] = array_values(
				array_unique(
					array_map(
						static function ( $term ) {
							return $term->name;
						},
						$terms
					)
				)
			);
		}

		return $result;
	}

	private function collect_relevant_meta( $post_id ) {
		$meta = get_post_meta( $post_id );
		$result = array();
		$count = 0;

		foreach ( $meta as $key => $values ) {
			if ( strpos( $key, '_' ) === 0 ) {
				continue;
			}

			if ( ! $this->is_relevant_meta_key( $key ) ) {
				continue;
			}

			$value = $this->normalize_meta_value( $values );
			if ( empty( $value ) ) {
				continue;
			}

			$result[ $key ] = $value;
			$count++;

			if ( $count >= 12 ) {
				break;
			}
		}

		return $result;
	}

	private function normalize_meta_value( $value ) {
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_filter( array_map( array( $this, 'normalize_meta_value' ), $value ) ) );
		}

		if ( is_scalar( $value ) ) {
			$value = trim( wp_strip_all_tags( (string) $value ) );
			$value = mb_substr( $value, 0, 180 );
		}

		return $value;
	}

	private function is_relevant_meta_key( $key ) {
		$needles = array( 'price', 'cost', 'duration', 'day', 'night', 'location', 'city', 'country', 'destination', 'airport', 'hotel', 'accommodation', 'start', 'end' );
		$lower   = strtolower( $key );

		foreach ( $needles as $needle ) {
			if ( false !== strpos( $lower, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	private function build_backend_chunks( $post, $content, $base_metadata = array() ) {
		$chunks = array();
		$sections = $this->chunk_content( $content );
		$total = count( $sections );

		if ( empty( $sections ) ) {
			return $chunks;
		}

		foreach ( $sections as $index => $section ) {
			$chunk_metadata = array_merge(
				is_array( $base_metadata ) ? $base_metadata : array(),
				array(
					'chunkNumber' => $index + 1,
					'totalChunks' => $total,
					'wordCount'   => str_word_count( $section ),
					'charLength'  => mb_strlen( $section ),
				)
			);

			$chunks[] = array(
				'sourceId'   => 'post-' . $post->ID,
				'sourceType' => $post->post_type,
				'title'      => $post->post_title,
				'url'        => get_permalink( $post->ID ),
				'chunkIndex' => $index,
				'content'    => $section,
				'metadata'   => $chunk_metadata,
			);
		}

		return $chunks;
	}

	/**
	 * Split large content bodies into conversational chunks.
	 *
	 * @param string $content
	 * @param int    $max_chars
	 * @param int    $min_chars
	 *
	 * @return array
	 */
	private function chunk_content( $content, $max_chars = 900, $min_chars = 350 ) {
		$content = preg_replace( '/\s+/u', ' ', trim( $content ) );

		if ( empty( $content ) ) {
			return array();
		}

		$sentences = preg_split( '/(?<=[\\.\\!\\?])\\s+/u', $content );
		$chunks = array();
		$current = '';

		foreach ( $sentences as $sentence ) {
			if ( empty( $sentence ) ) {
				continue;
			}

			$candidate = empty( $current ) ? $sentence : $current . ' ' . $sentence;

			if ( mb_strlen( $candidate ) > $max_chars && mb_strlen( $current ) >= $min_chars ) {
				$chunks[] = trim( $current );
				$current = $sentence;
			} else {
				$current = $candidate;
			}
		}

		if ( ! empty( $current ) ) {
			$chunks[] = trim( $current );
		}

		if ( empty( $chunks ) && ! empty( $content ) ) {
			$chunks[] = mb_substr( $content, 0, $max_chars );
		}

		return array_filter( $chunks );
	}

	/**
	 * Process post content more comprehensively.
	 *
	 * @since    1.0.0
	 * @param    WP_Post    $post    Post object.
	 * @return   string             Processed content.
	 */
	private function process_post_content( $post ) {
		// Start with main content
		$content = $post->post_content;

		// Apply WordPress content filters
		$content = apply_filters( 'the_content', $content );
		
		// Remove HTML tags but preserve structure
		$content = wp_strip_all_tags( $content );
		
		// Add custom fields that might contain important info (skip protected/meta keys)
		$meta = get_post_meta( $post->ID );
		foreach ( $meta as $key => $values ) {
			if ( strpos( $key, '_' ) === 0 || strlen( $key ) < 3 ) {
				continue;
			}

			if ( ! is_array( $values ) ) {
				$values = array( $values );
			}

			foreach ( $values as $value ) {
				if ( is_string( $value ) ) {
					$clean_value = wp_strip_all_tags( $value );
					if ( strlen( $clean_value ) > 3 ) {
						$content .= ' ' . $clean_value;
					}
				} elseif ( is_array( $value ) ) {
					$flattened = $this->flatten_meta_array( $value );
					if ( ! empty( $flattened ) ) {
						$content .= ' ' . wp_strip_all_tags( $flattened );
					}
				}
			}
		}

		// Include taxonomy term names (categories, tags, custom taxonomies)
		$taxonomies = get_object_taxonomies( $post->post_type, 'objects' );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_the_terms( $post->ID, $taxonomy->name );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$content .= ' ' . $term->name;
					if ( ! empty( $term->description ) ) {
						$content .= ' ' . $term->description;
					}
				}
			}
		}

		// For WooCommerce products, add product-specific info
		if ( $post->post_type === 'product' && class_exists( 'WooCommerce' ) ) {
			$product = wc_get_product( $post->ID );
			if ( $product ) {
				$content .= ' ' . $product->get_short_description();
				$content .= ' ' . $product->get_description();
				
				// Add product attributes
				$attributes = $product->get_attributes();
				foreach ( $attributes as $attribute ) {
					if ( $attribute->get_visible() ) {
						$content .= ' ' . implode( ' ', $attribute->get_options() );
					}
				}
			}
		}

		// Clean up whitespace
		$content = preg_replace( '/\s+/', ' ', $content );
		$content = trim( $content );

		return $content;
	}

	/**
	 * Flatten nested meta arrays into a space-separated string.
	 *
	 * @since    1.0.0
	 * @param    mixed $value Meta value.
	 * @return   string
	 */
	private function flatten_meta_array( $value ) {
		$output = '';

		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				$output .= ' ' . $this->flatten_meta_array( $item );
			}
		} elseif ( is_string( $value ) ) {
			$output .= ' ' . $value;
		}

		return trim( $output );
	}

	/**
	 * Create comprehensive excerpt.
	 *
	 * @since    1.0.0
	 * @param    WP_Post    $post       Post object.
	 * @param    string     $content    Processed content.
	 * @return   string                 Comprehensive excerpt.
	 */
	private function create_comprehensive_excerpt( $post, $content ) {
		// Use manual excerpt if available and substantial
		if ( ! empty( $post->post_excerpt ) && strlen( $post->post_excerpt ) > 30 ) {
			return wp_strip_all_tags( $post->post_excerpt );
		}

		// Create excerpt from content - be more generous with length
		$excerpt = wp_trim_words( $content, 80 ); // Increased from 40 to 80

		// If content is short, include more of it
		if ( strlen( $content ) < 500 ) {
			$excerpt = wp_trim_words( $content, 120 );
		}

		return $excerpt;
	}

	/**
	 * Generate enhanced keywords from title, content, and metadata.
	 *
	 * @since    1.0.0
	 * @param    string     $title      Post title.
	 * @param    string     $content    Post content.
	 * @param    WP_Post    $post       Post object.
	 * @return   string                 Keywords string.
	 */
	private function generate_enhanced_keywords( $title, $content, $post ) {
		$text = $title . ' ' . $content;
		
		// Add taxonomy term names as keywords
		$taxonomies = get_object_taxonomies( $post->post_type, 'objects' );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_the_terms( $post->ID, $taxonomy->name );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$text .= ' ' . $term->name;
					if ( ! empty( $term->description ) ) {
						$text .= ' ' . $term->description;
					}
				}
			}
		}

		// Include selected meta values for keyword extraction
		$meta = get_post_meta( $post->ID );
		foreach ( $meta as $key => $values ) {
			if ( strpos( $key, '_' ) === 0 || strlen( $key ) < 3 ) {
				continue;
			}

			if ( ! is_array( $values ) ) {
				$values = array( $values );
			}

			foreach ( $values as $value ) {
				if ( is_string( $value ) && strlen( $value ) > 3 ) {
					$text .= ' ' . wp_strip_all_tags( $value );
				}
			}
		}

		$text = strtolower( $text );
		
		// Enhanced stop words list
		$stop_words = array(
			'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by',
			'from', 'up', 'about', 'into', 'through', 'during', 'before', 'after', 'above',
			'below', 'between', 'among', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
			'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should',
			'can', 'may', 'might', 'must', 'shall', 'this', 'that', 'these', 'those',
			'a', 'an', 'as', 'if', 'then', 'than', 'when', 'where', 'why', 'how'
		);

		// Extract words (minimum 2 characters to catch important short terms)
		preg_match_all( '/\b[a-z]{2,}\b/', $text, $matches );
		$words = $matches[0];

		// Remove stop words
		$keywords = array_diff( $words, $stop_words );

		// Count frequency and take top keywords
		$word_counts = array_count_values( $keywords );
		arsort( $word_counts );
		$top_keywords = array_slice( array_keys( $word_counts ), 0, 30 ); // Increased from 20 to 30

		return implode( ' ', $top_keywords );
	}

	/**
	 * Update post index when content changes.
	 *
	 * @since    1.0.0
	 * @param    int       $post_id    Post ID.
	 * @param    WP_Post   $post       Post object.
	 */
	public function update_post_index( $post_id, $post ) {
		
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( $post->post_status !== 'publish' ) {
			$this->delete_post_index( $post_id );
			return;
		}

		$indexable_types = $this->get_indexable_post_types();
		if ( ! in_array( $post->post_type, $indexable_types, true ) ) {
			return;
		}

		$this->index_single_post( $post );
	}

	/**
	 * Delete post from index.
	 *
	 * @since    1.0.0
	 * @param    int    $post_id    Post ID.
	 */
	public function delete_post_index( $post_id ) {
		global $wpdb;

		$wpdb->delete( 
			$this->table_name, 
			array( 'post_id' => $post_id ),
			array( '%d' )
		);

		if ( $this->backend_client->is_configured() ) {
			$response = $this->backend_client->delete_content( 'post-' . $post_id );
			if ( is_wp_error( $response ) ) {
				error_log( 'WP AI ChatBot: Backend delete failed for post ' . $post_id . ' - ' . $response->get_error_message() );
			}
		}
	}

	/**
	 * Get indexable post types.
	 *
	 * @since    1.0.0
	 * @return   array    Post types to index.
	 */
	private function get_indexable_post_types() {
		
		$post_types = array( 'post', 'page' );

		// Add WooCommerce products if available
		if ( class_exists( 'WooCommerce' ) ) {
			$post_types[] = 'product';
		}

		// Add other public post types
		$public_post_types = get_post_types( array( 'public' => true, '_builtin' => false ), 'names' );
		$post_types = array_merge( $post_types, $public_post_types );

		return apply_filters( 'sublimitychat_indexable_post_types', $post_types );
	}

	/**
	 * Extract search terms from user query.
	 *
	 * @since    1.0.0
	 * @param    string    $query    User query.
	 * @return   array               Search terms.
	 */
	private function extract_search_terms( $query ) {
		
		$query = strtolower( trim( $query ) );
		
		// Remove question words and common phrases
		$remove_patterns = array(
			'/^(who|what|when|where|why|how|can you|tell me|what is|who is|who are)\s+/i',
			'/\b(about|the|and|or|but|in|on|at|to|for|of|with|by)\b/i',
		);

		foreach ( $remove_patterns as $pattern ) {
			$query = preg_replace( $pattern, ' ', $query );
		}

		// Extract meaningful words
		preg_match_all( '/\b[a-z]{2,}\b/', $query, $matches );
		$terms = $matches[0];

		// Remove very common words
		$stop_words = array( 'can', 'you', 'me', 'us', 'our', 'your', 'their', 'this', 'that' );
		$terms = array_diff( $terms, $stop_words );

		return array_unique( $terms );
	}

	/**
	 * Sort content by relevance.
	 *
	 * @since    1.0.0
	 * @param    array    $content    Content array.
	 * @return   array                Sorted content.
	 */
	private function sort_by_relevance( $content ) {
		
		usort( $content, function( $a, $b ) {
			$score_a = isset( $a['relevance_score'] ) ? $a['relevance_score'] : 0;
			$score_b = isset( $b['relevance_score'] ) ? $b['relevance_score'] : 0;
			return $score_b <=> $score_a;
		});

		return $content;
	}

	/**
	 * Get index statistics.
	 *
	 * @since    1.0.0
	 * @return   array    Index statistics.
	 */
	public function get_index_stats() {
		global $wpdb;

		$stats = array();

		// Check if table exists first
		$table_exists = $wpdb->get_var( 
			$wpdb->prepare( 
				"SHOW TABLES LIKE %s", 
				$this->table_name 
			) 
		);

		if ( ! $table_exists ) {
			$stats['error'] = 'Index table does not exist';
			return $stats;
		}

		// Total indexed items
		$stats['total_items'] = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );

		// Items by post type (with error handling)
		$post_type_counts = $wpdb->get_results( 
			"SELECT post_type, COUNT(*) as count FROM {$this->table_name} GROUP BY post_type",
			ARRAY_A
		);

		// Check for database errors
		if ( $wpdb->last_error ) {
			// Table might have old structure, try to get basic stats instead
			$stats['by_post_type'] = array();
			$stats['note'] = 'Table structure needs migration - some stats unavailable';
		} else {
			$stats['by_post_type'] = array();
			foreach ( $post_type_counts as $row ) {
				$stats['by_post_type'][ $row['post_type'] ] = intval( $row['count'] );
			}
		}

		// Last reindex time
		$stats['last_reindex'] = get_option( 'sublimitychat_last_reindex', 'Never' );

		// Table size
		$table_size = $wpdb->get_var( 
			$wpdb->prepare( 
				"SELECT ROUND(((data_length + index_length) / 1024 / 1024), 2) 
				FROM information_schema.TABLES 
				WHERE table_schema = %s AND table_name = %s",
				DB_NAME,
				$this->table_name
			)
		);
		$stats['table_size_mb'] = $table_size ?: 0;

		return $stats;
	}

	/**
	 * Debug method to check table status and content.
	 *
	 * @since    1.0.0
	 * @return   array    Debug information.
	 */
	public function debug_index_status() {
		global $wpdb;

		$debug = array();

		// Check if table exists
		$table_exists = $wpdb->get_var( 
			$wpdb->prepare( 
				"SHOW TABLES LIKE %s", 
				$this->table_name 
			) 
		);
		$debug['table_exists'] = ! empty( $table_exists );
		$debug['table_name'] = $this->table_name;

		if ( $debug['table_exists'] ) {
			// Get table structure
			$debug['table_structure'] = $wpdb->get_results( "DESCRIBE {$this->table_name}", ARRAY_A );

			// Get sample data
			$debug['sample_data'] = $wpdb->get_results( "SELECT * FROM {$this->table_name} LIMIT 5", ARRAY_A );

			// Count total records
			$debug['total_records'] = $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );
		}

		// Check available posts
		$post_types = $this->get_indexable_post_types();
		$debug['indexable_post_types'] = $post_types;

		$total_posts = get_posts( array(
			'post_type' => $post_types,
			'post_status' => 'publish',
			'posts_per_page' => -1,
			'fields' => 'ids',
		) );
		$debug['total_available_posts'] = count( $total_posts );

		// Get sample posts
		$sample_posts = get_posts( array(
			'post_type' => $post_types,
			'post_status' => 'publish',
			'posts_per_page' => 5,
		) );
		$debug['sample_posts'] = array();
		foreach ( $sample_posts as $post ) {
			$debug['sample_posts'][] = array(
				'ID' => $post->ID,
				'title' => $post->post_title,
				'type' => $post->post_type,
				'content_length' => strlen( wp_strip_all_tags( apply_filters( 'the_content', $post->post_content ) ) ),
			);
		}

		return $debug;
	}
} 