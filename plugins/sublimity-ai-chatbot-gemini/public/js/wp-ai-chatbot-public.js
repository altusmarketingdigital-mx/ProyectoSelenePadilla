/**
 * Public-facing JavaScript for WP AI ChatBot
 *
 * This file handles all frontend chatbot functionality including:
 * - Widget open/close interactions
 * - Chat message handling
 * - REST API communication
 * - Session management
 *
 * @link       https://yourwebsite.com
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/public/js
 */

(function( $ ) {
	'use strict';

	/**
	 * Main ChatBot class
	 */
	class WpAiChatBot {
		
		constructor() {
			this.isOpen = false;
			this.isExpanded = false;
			this.sessionId = null;
			this.messageHistory = [];
			this.isTyping = false;
			this.defaultWebSearchEnabled = Boolean(
				window.wpAiChatbotAjax &&
				wpAiChatbotAjax.settings &&
				wpAiChatbotAjax.settings.web_search_default
			);
			this.isWebSearchEnabled = this.loadWebSearchPreference();
			
			// Initialize when DOM is ready
			this.init();
		}

		/**
		 * Initialize the chatbot
		 */
		init() {
			// Wait for DOM to be ready
			$(document).ready(() => {
				this.bindEvents();
				this.createSession();
				this.updateWebSearchToggleUI();
			});
		}

		/**
		 * Bind all event listeners
		 */
		bindEvents() {
			// Floating widget events
			$(document).on('click', '#wp-ai-chatbot-button', (e) => {
				e.preventDefault();
				this.toggleWidget();
			});

			$(document).on('click', '#wp-ai-chatbot-minimize', (e) => {
				e.preventDefault();
				this.closeWidget();
			});

			$(document).on('click', '#wp-ai-chatbot-expand', (e) => {
				e.preventDefault();
				this.toggleExpand();
			});

			$(document).on('change', '.wp-ai-chatbot-web-toggle-checkbox', (e) => {
				this.setWebSearchEnabled($(e.target).is(':checked'));
			});

			// Chat form events (both widget and shortcode)
			$(document).on('submit', '#wp-ai-chatbot-form, .wp-ai-chatbot-shortcode-form', (e) => {
				e.preventDefault();
				this.handleMessageSubmit(e);
			});

			// Input events for auto-resize
			$(document).on('input', '.wp-ai-chatbot-input, .wp-ai-chatbot-shortcode-input', (e) => {
				this.autoResizeTextarea(e.target);
			});

			// Enter key handling
			$(document).on('keypress', '.wp-ai-chatbot-input, .wp-ai-chatbot-shortcode-input', (e) => {
				if (e.which === 13 && !e.shiftKey) {
					e.preventDefault();
					$(e.target).closest('form').submit();
				}
			});

			// Escape key to close widget
			$(document).on('keydown', (e) => {
				if (e.key === 'Escape' && this.isOpen) {
					this.closeWidget();
				}
			});
		}

		/**
		 * Toggle widget open/close
		 */
		toggleWidget() {
			if (this.isOpen) {
				this.closeWidget();
			} else {
				this.openWidget();
			}
		}

		/**
		 * Open the widget
		 */
		openWidget() {
			const $widget = $('#wp-ai-chatbot-widget');
			const $window = $('#wp-ai-chatbot-window');
			const $button = $('#wp-ai-chatbot-button');
			
			if ($widget.length && $window.length) {
				$window.fadeIn(300);
				$button.find('.wp-ai-chatbot-icon').hide();
				$button.find('.wp-ai-chatbot-close-icon').show();
				this.isOpen = true;
				
				// Focus on input
				setTimeout(() => {
					$('#wp-ai-chatbot-input').focus();
				}, 350);
			}
		}

		/**
		 * Close the widget
		 */
		closeWidget() {
			const $window = $('#wp-ai-chatbot-window');
			const $button = $('#wp-ai-chatbot-button');
			
			if ($window.length) {
				$window.fadeOut(300);
				$button.find('.wp-ai-chatbot-close-icon').hide();
				$button.find('.wp-ai-chatbot-icon').show();
				this.isOpen = false;
				this.isExpanded = false;
				$('#wp-ai-chatbot-widget').removeClass('wp-ai-chatbot-expanded');
				$('#wp-ai-chatbot-expand').removeClass('is-active');
			}
		}

		/**
		 * Toggle expand/restore chat window
		 */
		toggleExpand() {
			const $widget = $('#wp-ai-chatbot-widget');
			const $expandBtn = $('#wp-ai-chatbot-expand');
			
			if ($widget.length) {
				this.isExpanded = !this.isExpanded;
				
				if (this.isExpanded) {
					$widget.addClass('wp-ai-chatbot-expanded');
					$expandBtn.addClass('is-active');
					$expandBtn.attr('aria-pressed', 'true');
				} else {
					$widget.removeClass('wp-ai-chatbot-expanded');
					$expandBtn.removeClass('is-active');
					$expandBtn.attr('aria-pressed', 'false');
				}
			}
		}

		/**
		 * Handle message form submission
		 */
		handleMessageSubmit(event) {
			const $form = $(event.target);
			const $input = $form.find('textarea');
			const message = $input.val().trim();

			if (!message) {
				return;
			}

			// Add user message to chat
			this.addMessage(message, 'user', $form);

			// Clear input and disable form
			$input.val('');
			this.setFormState($form, false);

			// Show typing indicator
			this.showTyping($form);

			// Send message to API
			this.sendMessage(message, $form);
		}

		/**
		 * Add message to chat interface
		 */
		addMessage(message, type, $form, options = {}) {
			const $messagesContainer = $form.closest('.wp-ai-chatbot-widget, .wp-ai-chatbot-shortcode')
				.find('.wp-ai-chatbot-messages, .wp-ai-chatbot-shortcode-messages');
			
			if ($messagesContainer.length) {
				const messageClass = type === 'user' ? 'wp-ai-chatbot-user-message' : 'wp-ai-chatbot-bot-message';
				const originClass = options.origin === 'web' && type === 'bot' ? 'wp-ai-chatbot-message--web' : '';
				const badgeHtml = options.origin === 'web' && type === 'bot'
					? '<span class="wp-ai-chatbot-message-badge">Web Search</span>'
					: '';
				
				// Format message with markdown support for bot messages
				const formattedMessage = type === 'bot' 
					? this.formatMessage(message)
					: this.escapeHtml(message);
				
				const messageHtml = `
					<div class="wp-ai-chatbot-message ${messageClass} ${originClass}">
						<div class="wp-ai-chatbot-message-content">
							${badgeHtml}${formattedMessage}
						</div>
					</div>
				`;
				
				$messagesContainer.append(messageHtml);
				this.scrollToBottom($messagesContainer);
			}
		}

		/**
		 * Format message with markdown-like formatting
		 */
		formatMessage(text) {
			if (!text) return '';
			
			// Escape HTML first
			let formatted = this.escapeHtml(text);
			
			// Split into lines for processing
			const lines = formatted.split('\n');
			const processedLines = [];
			let inList = false;
			
			for (let i = 0; i < lines.length; i++) {
				const line = lines[i].trim();
				const isNumberedList = /^\d+\.\s+/.test(line);
				const isBulletList = /^[-•]\s+/.test(line);
				
				if (isNumberedList || isBulletList) {
					if (!inList) {
						processedLines.push('<div class="wp-ai-chatbot-list">');
						inList = true;
					}
					
					if (isNumberedList) {
						const match = line.match(/^(\d+)\.\s+(.+)$/);
						if (match) {
							processedLines.push(`<div class="wp-ai-chatbot-list-item"><span class="wp-ai-chatbot-list-number">${match[1]}.</span> <span class="wp-ai-chatbot-list-text">${match[2]}</span></div>`);
						}
					} else {
						const match = line.match(/^[-•]\s+(.+)$/);
						if (match) {
							processedLines.push(`<div class="wp-ai-chatbot-list-item"><span class="wp-ai-chatbot-list-bullet">•</span> <span class="wp-ai-chatbot-list-text">${match[1]}</span></div>`);
						}
					}
				} else {
					if (inList) {
						processedLines.push('</div>');
						inList = false;
					}
					if (line) {
						processedLines.push(line);
					} else {
						processedLines.push('<br>');
					}
				}
			}
			
			if (inList) {
				processedLines.push('</div>');
			}
			
			formatted = processedLines.join('\n');
			
			// Bold: **text** or __text__
			formatted = formatted.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
			formatted = formatted.replace(/__(.+?)__/g, '<strong>$1</strong>');
			
			// Italic: *text* (but not **text**)
			formatted = formatted.replace(/(?<!\*)\*([^*]+?)\*(?!\*)/g, '<em>$1</em>');
			
			// Convert remaining line breaks
			formatted = formatted.replace(/\n/g, '<br>');
			
			return formatted;
		}

		/**
		 * Send message to REST API
		 */
		sendMessage(message, $form) {
			const data = {
				message: message,
				session_id: this.sessionId,
				page_url: window.location.href,
				allow_web_search: this.isWebSearchEnabled
			};

			$.ajax({
				url: wpAiChatbotAjax.rest_url + 'chat',
				type: 'POST',
				data: JSON.stringify(data),
				contentType: 'application/json',
				beforeSend: (xhr) => {
					xhr.setRequestHeader('X-WP-Nonce', wpAiChatbotAjax.rest_nonce);
				},
				success: (response) => {
					this.handleApiResponse(response, $form);
				},
				error: (xhr, status, error) => {
					console.error('Chat API Error:', error);
					this.handleApiError(xhr, $form);
				}
			});
		}

		/**
		 * Handle successful API response
		 */
		handleApiResponse(response, $form) {
			this.hideTyping($form);
			
			if (response.success && response.message) {
				this.addMessage(response.message, 'bot', $form, {
					origin: response.responseSource || null
				});
				
				// Update session ID if provided
				if (response.session_id) {
					this.sessionId = response.session_id;
				}
			} else {
				this.handleApiError(null, $form);
			}
			
			this.setFormState($form, true);
		}

		/**
		 * Handle API error
		 */
		handleApiError(xhr, $form) {
			this.hideTyping($form);
			
			let errorMessage = 'Sorry, I encountered an error. Please try again.';
			
			if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
				errorMessage = xhr.responseJSON.message;
			}
			
			this.addMessage(errorMessage, 'bot', $form);
			this.setFormState($form, true);
		}

		/**
		 * Show typing indicator
		 */
		showTyping($form) {
			const $typingIndicator = $form.closest('.wp-ai-chatbot-widget, .wp-ai-chatbot-shortcode')
				.find('.wp-ai-chatbot-typing, .wp-ai-chatbot-shortcode-typing');
			
			if ($typingIndicator.length) {
				$typingIndicator.show();
				
				const $messagesContainer = $form.closest('.wp-ai-chatbot-widget, .wp-ai-chatbot-shortcode')
					.find('.wp-ai-chatbot-messages, .wp-ai-chatbot-shortcode-messages');
				this.scrollToBottom($messagesContainer);
			}
			
			this.isTyping = true;
		}

		/**
		 * Hide typing indicator
		 */
		hideTyping($form) {
			const $typingIndicator = $form.closest('.wp-ai-chatbot-widget, .wp-ai-chatbot-shortcode')
				.find('.wp-ai-chatbot-typing, .wp-ai-chatbot-shortcode-typing');
			
			if ($typingIndicator.length) {
				$typingIndicator.hide();
			}
			
			this.isTyping = false;
		}

		/**
		 * Set form enabled/disabled state
		 */
		setFormState($form, enabled) {
			const $input = $form.find('textarea');
			const $button = $form.find('button[type="submit"]');
			
			if (enabled) {
				$input.prop('disabled', false);
				$button.prop('disabled', false);
				$input.focus();
			} else {
				$input.prop('disabled', true);
				$button.prop('disabled', true);
			}
		}

		/**
		 * Auto-resize textarea
		 */
		autoResizeTextarea(textarea) {
			const $textarea = $(textarea);
			
			// Reset height to auto to get the correct scrollHeight
			$textarea.css('height', 'auto');
			
			// Set new height based on scrollHeight, with min and max
			const newHeight = Math.min(Math.max(textarea.scrollHeight, 40), 120);
			$textarea.css('height', newHeight + 'px');
		}

		/**
		 * Scroll messages container to bottom
		 */
		scrollToBottom($container) {
			if ($container.length) {
				$container.animate({
					scrollTop: $container[0].scrollHeight
				}, 300);
			}
		}

		/**
		 * Create new chat session
		 */
		createSession() {
			$.ajax({
				url: wpAiChatbotAjax.rest_url + 'session',
				type: 'POST',
				beforeSend: (xhr) => {
					xhr.setRequestHeader('X-WP-Nonce', wpAiChatbotAjax.rest_nonce);
				},
				success: (response) => {
					if (response.success && response.session_id) {
						this.sessionId = response.session_id;
					}
				},
				error: (xhr, status, error) => {
					console.warn('Session creation failed:', error);
					// Continue without session - the API will create temp sessions
				}
			});
		}

		/**
		 * Escape HTML to prevent XSS
		 */
		escapeHtml(text) {
			const div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		}

		loadWebSearchPreference() {
			try {
				const stored = window.localStorage.getItem('wp-ai-chatbot-web-search');
				if (stored === null) {
					return this.defaultWebSearchEnabled;
				}
				return stored === 'true';
			} catch (error) {
				console.debug('Unable to read web search preference', error);
				return this.defaultWebSearchEnabled;
			}
		}

		saveWebSearchPreference() {
			try {
				window.localStorage.setItem('wp-ai-chatbot-web-search', this.isWebSearchEnabled ? 'true' : 'false');
			} catch (error) {
				console.debug('Unable to persist web search preference', error);
			}
		}

		setWebSearchEnabled(value) {
			this.isWebSearchEnabled = Boolean(value);
			this.saveWebSearchPreference();
			this.updateWebSearchToggleUI();
		}

		updateWebSearchToggleUI() {
			const $checkboxes = $('.wp-ai-chatbot-web-toggle-checkbox');
			const isEnabled = this.isWebSearchEnabled;

			$checkboxes.each((_, checkbox) => {
				const $checkbox = $(checkbox);
				$checkbox.prop('checked', isEnabled);
				$checkbox.attr('aria-pressed', isEnabled ? 'true' : 'false');
				const $label = $checkbox.closest('.wp-ai-chatbot-toggle-switch');
				$label.attr('aria-label', `${wpAiChatbotAjax?.i18n?.toggleWebSearch || 'Toggle web search'}: ${isEnabled ? 'On' : 'Off'}`);
			});
		}
	}

	// Initialize the chatbot when script loads
	window.wpAiChatBot = new WpAiChatBot();

})( jQuery ); 