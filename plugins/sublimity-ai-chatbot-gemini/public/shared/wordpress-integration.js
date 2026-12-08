/**
 * WordPress Integration for Universal AI Chat Components
 * 
 * This file bridges WordPress-specific functionality with universal shared components.
 * It adapts the universal AI client and UI components for WordPress environment.
 * 
 * @version 1.0.0
 * @license GPL-2.0-or-later
 */

class WordPressAIChatIntegration {
  
  constructor(config = {}) {
    this.config = {
      restUrl: wpAiChatbotAjax?.rest_url || '/wp-json/sublimity-ai-chatbot-gemini/v1/',
      restNonce: wpAiChatbotAjax?.rest_nonce || '',
      ...config
    };
    
    this.sessionId = null;
    this.messageHistory = [];
    this.universalClient = null;
    
    this.init();
  }

  /**
   * Initialize WordPress integration
   */
  init() {
    // Initialize universal components when DOM is ready
    jQuery(document).ready(() => {
      this.initializeUniversalClient();
      this.bindWordPressEvents();
      this.createSession();
    });
  }

  /**
   * Initialize the Universal Gemini Client with WordPress adapters
   */
  initializeUniversalClient() {
    if (typeof UniversalGeminiClient !== 'undefined') {
      this.universalClient = new UniversalGeminiClient({
        platform: 'wordpress',
        logger: this.wordpressLogger.bind(this),
        cacheGet: this.wordpressCacheGet.bind(this),
        cacheSet: this.wordpressCacheSet.bind(this)
      });
    }
  }

  /**
   * WordPress-specific logger
   */
  wordpressLogger(message, level = 'info') {
    if (window.console) {
      const timestamp = new Date().toISOString();
      console[level](`[WP AI ChatBot ${timestamp}] ${message}`);
    }
  }

  /**
   * WordPress-specific cache getter (uses sessionStorage)
   */
  async wordpressCacheGet(key) {
    try {
      const cached = sessionStorage.getItem(`sublimitychat_${key}`);
      if (cached) {
        const data = JSON.parse(cached);
        if (data.expires > Date.now()) {
          return data.value;
        }
        sessionStorage.removeItem(`sublimitychat_${key}`);
      }
    } catch (error) {
      this.wordpressLogger(`Cache get error: ${error.message}`, 'warn');
    }
    return null;
  }

  /**
   * WordPress-specific cache setter (uses sessionStorage)
   */
  async wordpressCacheSet(key, value, ttl = 300000) { // 5 minutes default
    try {
      const data = {
        value: value,
        expires: Date.now() + ttl
      };
      sessionStorage.setItem(`sublimitychat_${key}`, JSON.stringify(data));
    } catch (error) {
      this.wordpressLogger(`Cache set error: ${error.message}`, 'warn');
    }
  }

  /**
   * Send message using Universal AI Client
   */
  async sendMessageUniversal(message) {
    try {
      const contentContext = await this.getWordPressContentContext();
      const systemPrompt = this.getWordPressSystemPrompt();

      const response = await this.universalClient.generateResponse(message, {
        conversation: this.messageHistory,
        systemPrompt: systemPrompt,
        contentContext: contentContext,
        useCache: true
      });

      if (response.success) {
        // Update message history
        this.messageHistory.push(
          { role: 'user', content: message },
          { role: 'assistant', content: response.response }
        );

        return {
          success: true,
          data: {
            response: response.response,
            cached: response.cached
          }
        };
      } else {
        throw new Error(response.error || 'Unknown error from AI service');
      }
    } catch (error) {
      this.wordpressLogger(`Universal client error: ${error.message}`, 'error');
      throw error;
    }
  }

  /**
   * Get WordPress content context for AI
   */
  async getWordPressContentContext() {
    // Extract page-specific content
    const pageContent = [];
    
    // Page title
    if (document.title) {
      pageContent.push({
        type: 'title',
        content: document.title,
        relevance: 'high'
      });
    }

    // Meta description
    const metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc && metaDesc.content) {
      pageContent.push({
        type: 'description',
        content: metaDesc.content,
        relevance: 'high'
      });
    }

    // Main content
    const mainContent = document.querySelector('main, .entry-content, .post-content, .content');
    if (mainContent) {
      const textContent = mainContent.textContent.trim().substring(0, 2000);
      if (textContent) {
        pageContent.push({
          type: 'content',
          content: textContent,
          relevance: 'medium'
        });
      }
    }

    return pageContent;
  }

  /**
   * Get WordPress-specific system prompt
   */
  getWordPressSystemPrompt() {
    return `You are a helpful AI assistant for a WordPress website. You have access to the website's content and can help visitors find information, answer questions about the site, and provide assistance. Be conversational, helpful, and concise. If you reference specific content or pages, provide links when possible.`;
  }
}

// Export for use in WordPress
if (typeof module !== 'undefined' && module.exports) {
  module.exports = WordPressAIChatIntegration;
} else if (typeof window !== 'undefined') {
  window.WordPressAIChatIntegration = WordPressAIChatIntegration;
} 