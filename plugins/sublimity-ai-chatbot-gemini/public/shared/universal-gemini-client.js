/**
 * Universal Google Gemini AI Client
 * 
 * Platform-agnostic AI client that works across WordPress, Shopify, and other platforms.
 * Handles API communication, caching, and response processing.
 * 
 * @version 1.0.0
 * @license GPL-2.0-or-later
 */

class UniversalGeminiClient {
  /**
   * Initialize the Gemini client
   * 
   * @param {Object} config - Configuration object
   * @param {string} config.apiKey - Google Gemini API key
   * @param {string} config.platform - Platform identifier ('wordpress', 'shopify', etc.)
   * @param {string} config.model - Gemini model to use (default: 'gemini-1.5-flash')
   * @param {number} config.timeout - Request timeout in milliseconds (default: 30000)
   * @param {Function} config.logger - Custom logging function
   * @param {Function} config.cacheGet - Cache retrieval function
   * @param {Function} config.cacheSet - Cache storage function
   */
  constructor(config = {}) {
    this.apiKey = config.apiKey;
    this.platform = config.platform || 'universal';
    this.model = config.model || 'gemini-1.5-flash';
    this.timeout = config.timeout || 30000;
    this.baseURL = 'https://generativelanguage.googleapis.com/v1beta/models/';
    
    // Platform-specific functions
    this.logger = config.logger || this.defaultLogger;
    this.cacheGet = config.cacheGet || this.defaultCacheGet;
    this.cacheSet = config.cacheSet || this.defaultCacheSet;
    
    if (!this.apiKey) {
      this.logger('Gemini API key not provided', 'error');
    }
  }

  /**
   * Generate AI response for user message
   * 
   * @param {string} message - User message
   * @param {Object} options - Generation options
   * @param {Array} options.conversation - Previous conversation context
   * @param {string} options.systemPrompt - System prompt for AI behavior
   * @param {Array} options.contentContext - Platform content context
   * @param {boolean} options.useCache - Whether to use caching (default: true)
   * @returns {Promise<Object>} Response object
   */
  async generateResponse(message, options = {}) {
    try {
      // Input validation
      if (!message || typeof message !== 'string') {
        throw new Error('Message must be a non-empty string');
      }

      if (!this.apiKey) {
        throw new Error('API key not configured');
      }

      const {
        conversation = [],
        systemPrompt = '',
        contentContext = [],
        useCache = true
      } = options;

      // Check cache first
      if (useCache) {
        const cacheKey = this.generateCacheKey(message, conversation, systemPrompt, contentContext);
        const cachedResponse = await this.cacheGet(cacheKey);
        
        if (cachedResponse) {
          this.logger(`Returning cached response for message: ${message.substring(0, 50)}`, 'info');
          return {
            success: true,
            response: cachedResponse,
            cached: true
          };
        }
      }

      // Prepare request payload
      const payload = this.prepareRequestPayload(message, conversation, systemPrompt, contentContext);

      // Make API request
      const apiResponse = await this.makeAPIRequest(payload);

      if (!apiResponse.success) {
        throw new Error(apiResponse.error);
      }

      // Extract response text
      const responseText = this.extractResponseText(apiResponse.data);

      // Cache the response
      if (useCache) {
        const cacheKey = this.generateCacheKey(message, conversation, systemPrompt, contentContext);
        await this.cacheSet(cacheKey, responseText);
      }

      this.logger(`Generated AI response for message: ${message.substring(0, 50)}`, 'info');

      return {
        success: true,
        response: responseText,
        cached: false
      };

    } catch (error) {
      this.logger(`Gemini API error: ${error.message}`, 'error');
      
      return {
        success: false,
        error: error.message,
        fallbackResponse: this.getFallbackResponse()
      };
    }
  }

  /**
   * Prepare request payload for Gemini API
   * 
   * @param {string} message - User message
   * @param {Array} conversation - Previous conversation
   * @param {string} systemPrompt - System instructions
   * @param {Array} contentContext - Platform content context
   * @returns {Object} API request payload
   */
  prepareRequestPayload(message, conversation, systemPrompt, contentContext) {
    const contents = [];

    // Add system prompt if provided
    if (systemPrompt) {
      contents.push({
        role: 'user',
        parts: [{ text: `System: ${systemPrompt}` }]
      });
    }

    // Add content context
    if (contentContext && contentContext.length > 0) {
      const contextText = this.formatContentContext(contentContext);
      contents.push({
        role: 'user',
        parts: [{ text: `Context: ${contextText}` }]
      });
    }

    // Add conversation history
    conversation.forEach(turn => {
      contents.push({
        role: turn.role === 'user' ? 'user' : 'model',
        parts: [{ text: turn.content }]
      });
    });

    // Add current message
    contents.push({
      role: 'user',
      parts: [{ text: message }]
    });

    return {
      contents: contents,
      generationConfig: {
        temperature: 0.7,
        topK: 40,
        topP: 0.95,
        maxOutputTokens: 1024
      },
      safetySettings: [
        {
          category: 'HARM_CATEGORY_HARASSMENT',
          threshold: 'BLOCK_MEDIUM_AND_ABOVE'
        },
        {
          category: 'HARM_CATEGORY_HATE_SPEECH',
          threshold: 'BLOCK_MEDIUM_AND_ABOVE'
        }
      ]
    };
  }

  /**
   * Make HTTP request to Gemini API
   * 
   * @param {Object} payload - Request payload
   * @returns {Promise<Object>} API response
   */
  async makeAPIRequest(payload) {
    try {
      const url = `${this.baseURL}${this.model}:generateContent?key=${this.apiKey}`;
      
      // Create a timeout promise for compatibility
      const timeoutPromise = new Promise((_, reject) => {
        setTimeout(() => reject(new Error('Request timeout')), this.timeout);
      });

      const fetchPromise = fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
      });

      const response = await Promise.race([fetchPromise, timeoutPromise]);

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        throw new Error(`API request failed: ${response.status} ${response.statusText} - ${errorData.error?.message || 'Unknown error'}`);
      }

      const data = await response.json();
      
      return {
        success: true,
        data: data
      };

    } catch (error) {
      return {
        success: false,
        error: error.message
      };
    }
  }

  /**
   * Extract response text from API response
   * 
   * @param {Object} data - API response data
   * @returns {string} Extracted response text
   */
  extractResponseText(data) {
    if (!data || !data.candidates || !data.candidates[0]) {
      throw new Error('Invalid API response format');
    }

    const candidate = data.candidates[0];
    
    if (!candidate.content || !candidate.content.parts || !candidate.content.parts[0]) {
      throw new Error('No content in API response');
    }

    return candidate.content.parts[0].text || 'Sorry, I could not generate a response.';
  }

  /**
   * Format content context for AI prompt
   * 
   * @param {Array} contentContext - Platform content context
   * @returns {string} Formatted context string
   */
  formatContentContext(contentContext) {
    if (!Array.isArray(contentContext) || contentContext.length === 0) {
      return '';
    }

    return contentContext.map(item => {
      const type = item.type || 'content';
      const title = item.title || 'Untitled';
      const content = item.content || item.excerpt || '';
      const url = item.url || '';

      return `${type.toUpperCase()}: ${title}\n${content}${url ? `\nURL: ${url}` : ''}`;
    }).join('\n\n');
  }

  /**
   * Generate cache key for request
   * 
   * @param {string} message - User message
   * @param {Array} conversation - Conversation history
   * @param {string} systemPrompt - System prompt
   * @param {Array} contentContext - Content context
   * @returns {string} Cache key
   */
  generateCacheKey(message, conversation, systemPrompt, contentContext) {
    const data = {
      message,
      conversation: conversation.slice(-4), // Only last 4 turns for cache key
      systemPrompt,
      contextHash: this.hashContentContext(contentContext)
    };
    
    return this.hashString(JSON.stringify(data));
  }

  /**
   * Hash content context for cache key
   * 
   * @param {Array} contentContext - Content context
   * @returns {string} Hash of content context
   */
  hashContentContext(contentContext) {
    if (!Array.isArray(contentContext) || contentContext.length === 0) {
      return '';
    }
    
    const contextString = contentContext.map(item => 
      `${item.type || ''}:${item.title || ''}:${(item.content || '').substring(0, 100)}`
    ).join('|');
    
    return this.hashString(contextString);
  }

  /**
   * Simple string hashing function
   * 
   * @param {string} str - String to hash
   * @returns {string} Hash string
   */
  hashString(str) {
    let hash = 0;
    if (str.length === 0) return hash.toString();
    
    for (let i = 0; i < str.length; i++) {
      const char = str.charCodeAt(i);
      hash = ((hash << 5) - hash) + char;
      hash = hash & hash; // Convert to 32-bit integer
    }
    
    return Math.abs(hash).toString(36);
  }

  /**
   * Get fallback response when API fails
   * 
   * @returns {string} Fallback response
   */
  getFallbackResponse() {
    const fallbacks = [
      "I'm sorry, I'm having trouble connecting right now. Please try again in a moment.",
      "I'm experiencing technical difficulties. How else can I help you?",
      "There seems to be a connection issue. Is there another way I can assist you?",
      "I'm temporarily unavailable. Please try your question again shortly."
    ];
    
    return fallbacks[Math.floor(Math.random() * fallbacks.length)];
  }

  /**
   * Validate API key format
   * 
   * @param {string} apiKey - API key to validate
   * @returns {boolean} Whether API key format is valid
   */
  validateAPIKey(apiKey) {
    return typeof apiKey === 'string' && apiKey.length > 20 && apiKey.startsWith('AIza');
  }

  /**
   * Test API connection
   * 
   * @returns {Promise<Object>} Test result
   */
  async testConnection() {
    try {
      const testResponse = await this.generateResponse('Hello', {
        systemPrompt: 'Respond with just "Connection successful"',
        useCache: false
      });
      
      return {
        success: testResponse.success,
        message: testResponse.success ? 'API connection successful' : testResponse.error
      };
    } catch (error) {
      return {
        success: false,
        message: `Connection test failed: ${error.message}`
      };
    }
  }

  // Default implementations (can be overridden by platform adapters)

  /**
   * Default logger function
   * 
   * @param {string} message - Log message
   * @param {string} level - Log level
   */
  defaultLogger(message, level = 'info') {
    if (typeof console !== 'undefined') {
      console[level] ? console[level](`[Gemini AI] ${message}`) : console.log(`[Gemini AI] ${message}`);
    }
  }

  /**
   * Default cache get function (no-op)
   * 
   * @param {string} key - Cache key
   * @returns {Promise<null>} Always returns null (no cache)
   */
  async defaultCacheGet(key) {
    return null;
  }

  /**
   * Default cache set function (no-op)
   * 
   * @param {string} key - Cache key
   * @param {string} value - Cache value
   * @returns {Promise<void>} No-op
   */
  async defaultCacheSet(key, value) {
    // No-op - platform should implement caching
  }
}

// Export for different module systems
if (typeof module !== 'undefined' && module.exports) {
  module.exports = UniversalGeminiClient;
}

if (typeof window !== 'undefined') {
  window.UniversalGeminiClient = UniversalGeminiClient;
}

// ES6 module export
export default UniversalGeminiClient; 