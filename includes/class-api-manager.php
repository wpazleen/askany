<?php
namespace Askany;

class ApiManager {
    private $database;
    private $api_provider;
    private $api_key_deepseek;
    private $api_key_openai;
    private $api_url_deepseek;
    private $api_url_openai;
    private $api_enabled;
    private $fallback_enabled;
    private $floating_widget_enabled;
    private $widget_position;
    private $chat_header_text;
    private $assistant_avatar;

    public function __construct() {
        $this->database = new Database();
        $this->load_settings();
    }

    public function init() {
        // No initialization needed as settings are loaded in constructor
        return;
    }

    private function load_settings() {
        $this->api_provider = get_option('askany_api_provider', 'deepseek');
        $this->api_key_deepseek = get_option('askany_api_key_deepseek', '');
        $this->api_key_openai = get_option('askany_api_key_openai', '');
        $this->api_url_deepseek = get_option('askany_api_url_deepseek', 'https://api.deepseek.com/v1/chat/completions');
        $this->api_url_openai = get_option('askany_api_url_openai', 'https://api.openai.com/v1/chat/completions');
        $this->api_enabled = get_option('askany_api_enabled', false);
        $this->fallback_enabled = get_option('askany_fallback_enabled', true);
        $this->floating_widget_enabled = get_option('askany_floating_widget_enabled', false);
        $this->widget_position = get_option('askany_widget_position', 'bottom-right');
        $this->chat_header_text = get_option('askany_chat_header_text', 'Ask Me Anything');
        $this->assistant_avatar = get_option('askany_assistant_avatar', '');
    }

    public function get_response($query) {
        if (!$this->api_enabled) {
            return $this->get_fallback_response($query);
        }

        $response = $this->get_ai_response($query);
        if ($response) {
            return array(
                'message' => $response['text'],
                'related_products' => $response['related_products']
            );
        }

        if ($this->fallback_enabled) {
            $fallback = $this->get_fallback_response($query);
            return array(
                'message' => $fallback['text'],
                'related_products' => $fallback['related_products']
            );
        }

        return false;
    }

    private function get_ai_response($query, $session_id = '') {
        // First check for custom Q&A pairs
        $qa_pair = $this->database->find_qa_match($query);
        
        // If we have a direct match, return it immediately
        if ($qa_pair) {
            return array(
                'text' => $qa_pair->answer,
                'related_products' => $this->extract_product_information($query),
                'session_id' => $session_id,
                'source' => 'qa_pair'
            );
        }
        
        // Else continue with the normal flow - get relevant content and query AI
        $relevant_content = $this->database->get_relevant_content($query);

        $system_message = 'You are a helpful assistant for a WordPress website. ';
        $system_message .= "Use the following content from the website to answer the user's question. ";
        $system_message .= "If the information is not in the content, answer based on general knowledge but mention that it's not from the website content.\n\n";
        $system_message .= "WEBSITE CONTENT:\n" . $relevant_content . "\n\n";
        $system_message .= 'When referencing products, include their detailed information such as price, image URL, and add to cart link if available.';

        switch ($this->api_provider) {
            case 'openai':
                return $this->get_openai_response($query, $system_message, $session_id);
            case 'deepseek':
            default:
                return $this->get_deepseek_response($query, $system_message, $session_id);
        }
    }

    private function get_openai_response($query, $system_message) {
        if (empty($this->api_key_openai)) {
            error_log('OpenAI API Error: No API key configured');
            return false;
        }

        $api_url = $this->api_url_openai ?: 'https://api.openai.com/v1/chat/completions';

        $request_data = array(
            'model' => 'gpt-3.5-turbo',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $system_message,
                ),
                array(
                    'role' => 'user',
                    'content' => $query,
                ),
            ),
            'temperature' => 0.7,
            'max_tokens' => 1000,
        );

        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key_openai,
            ),
            'body' => json_encode($request_data),
        );

        $response = wp_remote_post($api_url, $args);

        if (is_wp_error($response)) {
            $error_message = 'OpenAI API Error: ' . $response->get_error_message();
            error_log($error_message);
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        // Handle specific HTTP status codes
        switch ($response_code) {
            case 200:
                break; // Success - continue processing
            case 401:
                error_log('OpenAI API Error: Invalid API key (HTTP 401)');
                return false;
            case 429:
                error_log('OpenAI API Error: Rate limit exceeded (HTTP 429)');
                return false;
            case 402:
                error_log('OpenAI API Error: Payment required (HTTP 402)');
                return false;
            default:
                error_log("OpenAI API Error: HTTP $response_code - " . $response_body);
                return false;
        }

        if (empty($data) || !isset($data['choices'][0]['message']['content'])) {
            error_log('OpenAI API Error: Invalid response format - ' . $response_body);
            return false;
        }

        $response_text = $data['choices'][0]['message']['content'];
        $related_products = $this->extract_product_information($query);

        return array(
            'text' => $response_text,
            'related_products' => $related_products,
        );
    }

    private function get_deepseek_response($query, $system_message) {
        if (empty($this->api_key_deepseek)) {
            error_log('DeepSeek API Error: No API key configured');
            return false;
        }

        $api_url = $this->api_url_deepseek ?: 'https://api.deepseek.com/v1/chat/completions';

        $request_data = array(
            'model' => 'deepseek-chat',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $system_message,
                ),
                array(
                    'role' => 'user',
                    'content' => $query,
                ),
            ),
            'temperature' => 0.7,
            'max_tokens' => 1000,
        );

        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key_deepseek,
            ),
            'body' => json_encode($request_data),
        );

        $response = wp_remote_post($api_url, $args);

        if (is_wp_error($response)) {
            $error_message = 'DeepSeek API Error: ' . $response->get_error_message();
            error_log($error_message);
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        // Handle specific HTTP status codes
        switch ($response_code) {
            case 200:
                break; // Success - continue processing
            case 401:
                error_log('DeepSeek API Error: Invalid API key (HTTP 401) - ' . $response_body);
                return false;
            case 402:
                error_log('DeepSeek API Error: Payment required (HTTP 402) - ' . $response_body);
                return false;
            case 403:
                error_log('DeepSeek API Error: Forbidden (HTTP 403) - ' . $response_body);
                return false;
            case 429:
                error_log('DeepSeek API Error: Rate limit exceeded (HTTP 429) - ' . $response_body);
                return false;
            case 500:
                error_log('DeepSeek API Error: Internal server error (HTTP 500) - ' . $response_body);
                return false;
            case 503:
                error_log('DeepSeek API Error: Service unavailable (HTTP 503) - ' . $response_body);
                return false;
            default:
                error_log("DeepSeek API Error: HTTP $response_code - " . $response_body);
                return false;
        }

        if (empty($data) || !isset($data['choices'][0]['message']['content'])) {
            error_log('DeepSeek API Error: Invalid response format - ' . $response_body);
            return false;
        }

        $response_text = $data['choices'][0]['message']['content'];
        $related_products = $this->extract_product_information($query);

        return array(
            'text' => $response_text,
            'related_products' => $related_products,
        );
    }

    private function get_fallback_response($query) {
        // First check for common responses
        $common_response = $this->get_common_response($query);
        if ($common_response !== false) {
            return array(
                'text' => $common_response,
                'related_products' => array()
            );
        }

        // If no common response found, continue with content-based responses
        $relevant_content = $this->database->get_relevant_content($query);
        $related_products = $this->extract_product_information($query);
        $response_parts = array();

        if (strpos(strtolower($query), 'product') !== false ||
            strpos(strtolower($query), 'buy') !== false ||
            strpos(strtolower($query), 'price') !== false ||
            strpos(strtolower($query), 'purchase') !== false) {

            if (!empty($related_products)) {
                $response_parts[] = 'I found some products that might interest you:';
                foreach ($related_products as $product) {
                    $response_parts[] = '- ' . $product['title'] . ' (' . $product['price'] . ')';
                    if (!empty($product['short_description'])) {
                        $response_parts[] = '  ' . $product['short_description'];
                    }
                }
            } else {
                $response_parts[] = "I couldn't find any specific products matching your query. Would you like me to suggest our popular items instead?";
            }
        } else {
            if (!empty($relevant_content)) {
                $sentences = preg_split('/(?<=[.!?])\s+/', $relevant_content, -1, PREG_SPLIT_NO_EMPTY);
                $matched_sentences = array();
                $keywords = explode(' ', strtolower($query));

                foreach ($sentences as $sentence) {
                    $sentence_lower = strtolower($sentence);
                    $match_score = 0;

                    foreach ($keywords as $keyword) {
                        if (strlen($keyword) > 3 && strpos($sentence_lower, $keyword) !== false) {
                            $match_score++;
                        }
                    }

                    if ($match_score > 0) {
                        $matched_sentences[$sentence] = $match_score;
                    }
                }

                arsort($matched_sentences);
                $top_sentences = array_slice(array_keys($matched_sentences), 0, 3);

                if (!empty($top_sentences)) {
                    $response_parts[] = "Based on your question, here's what I found:";
                    $response_parts[] = implode(' ', $top_sentences);
                    
                    // If products are related to the query, suggest them
                    if (!empty($related_products)) {
                        $response_parts[] = "I also found these related products you might be interested in:";
                        foreach ($related_products as $product) {
                            $response_parts[] = '- ' . $product['title'] . ' (' . $product['price'] . ')';
                        }
                    }
                } else {
                    $response_parts[] = "I don't have specific information about that on our website. Is there something else I can help you with?";
                }
            } else {
                $response_parts[] = "I don't have enough information to answer that question precisely. Would you like to browse our featured products instead?";
            }
        }

        // Add conversational ending when appropriate
        if (count($response_parts) > 0 && !str_ends_with(end($response_parts), '?')) {
            $endings = array(
                "Is there anything else you'd like to know?",
                "Can I help you with anything else?",
                "Do you have any other questions?",
                "Is there something specific you're looking for today?"
            );
            $response_parts[] = $endings[array_rand($endings)];
        }

        return array(
            'text' => implode("\n\n", $response_parts),
            'related_products' => $related_products,
        );
    }

    private function get_common_response($query) {
        $query = strtolower(trim($query));

        $current_time = date("g A"); // e.g., 4 PM
        $formatted_time = "It's now {$current_time}, how can I help you today!";

        $current_date = date("F j, Y"); // e.g., August 15, 2025
        $formatted_date = "Today is {$current_date}. Time flies, doesn't it?";
        
        $current_day = date("l"); // e.g., Thursday
        $formatted_day = "It's {$current_day} today. Hope it's treating you well!";
        
        
        $common_responses = array(
            // Greetings and small talk
            'hello sam' => "Hello there! {$formatted_time}",
            
            // Time-related queries
            'time' =>  $formatted_time,
            'date' => $formatted_date,
            'day'  => $formatted_day,
          
        );
        
        // Exact match check
        if (isset($common_responses[$query])) {
            return $common_responses[$query];
        }
        
        // Partial match check
        foreach ($common_responses as $key => $response) {
            if (strpos($query, $key) !== false) {
                return $response;
            }
        }
        
        return false;
    }
    
    private function extract_product_information($query) {
        // Product extraction logic remains unchanged
        if (!class_exists('WooCommerce')) {
            return array();
        }

        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $search_terms = explode(' ', $query);
        $valid_terms = array_filter($search_terms, function($term) {
            return strlen($term) > 3;
        });

        if (empty($valid_terms)) {
            return array();
        }

        $placeholders = array();
        $sql_parts = array();

        foreach ($valid_terms as $term) {
            $sql_parts[] = 'content LIKE %s';
            $placeholders[] = '%' . $wpdb->esc_like($term) . '%';
        }

        $search_condition = '(' . implode(' OR ', $sql_parts) . ')';
        array_unshift($placeholders, 'product');

        $product_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT object_id FROM $content_index_table 
                 WHERE object_type = %s AND $search_condition 
                 LIMIT 3",
                $placeholders
            )
        );

        if (empty($product_ids)) {
            return array();
        }

        $products = array();

        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);

            if (!$product) {
                continue;
            }

            $product_data = array(
                'id' => $product_id,
                'title' => $product->get_name(),
                'price' => $product->get_price_html(),
                'url' => get_permalink($product_id),
                'add_to_cart_url' => $product->add_to_cart_url(),
                'image' => wp_get_attachment_image_url($product->get_image_id(), 'thumbnail'),
                'short_description' => $product->get_short_description(),
            );

            $products[] = $product_data;
        }

        return $products;
    }

    public function update_settings($settings) {
        if (!is_array($settings)) {
            return false;
        }

        // Get current provider to determine which key/url to update
        $current_provider = isset($settings['api_provider']) ? $settings['api_provider'] : $this->api_provider;

        // Update provider first if it's being changed
        if (isset($settings['api_provider'])) {
            update_option('askany_api_provider', $settings['api_provider']);
        }

        // Update API key based on provider
        if (isset($settings['api_key'])) {
            if ($current_provider === 'openai') {
                update_option('askany_api_key_openai', $settings['api_key']);
            } else {
                update_option('askany_api_key_deepseek', $settings['api_key']);
            }
        }

        // Update API URL based on provider
        if (isset($settings['api_url'])) {
            if ($current_provider === 'openai') {
                update_option('askany_api_url_openai', $settings['api_url']);
            } else {
                update_option('askany_api_url_deepseek', $settings['api_url']);
            }
        }

        // Update other settings
        if (isset($settings['api_enabled'])) {
            update_option('askany_api_enabled', (bool)$settings['api_enabled']);
        }
        
        if (isset($settings['fallback_enabled'])) {
            update_option('askany_fallback_enabled', (bool)$settings['fallback_enabled']);
        }

        // Handle floating widget settings
        if (isset($settings['floating_widget_enabled'])) {
            update_option('askany_floating_widget_enabled', (bool)$settings['floating_widget_enabled']);
        } else {
            // If not set, it means the checkbox was unchecked
            update_option('askany_floating_widget_enabled', false);
        }
        
        if (isset($settings['widget_position'])) {
            update_option('askany_widget_position', sanitize_text_field($settings['widget_position']));
        }

        // Update chat header text and avatar
        if (isset($settings['chat_header_text'])) {
            update_option('askany_chat_header_text', sanitize_text_field($settings['chat_header_text']));
        }

        if (isset($settings['assistant_avatar'])) {
            update_option('askany_assistant_avatar', esc_url_raw($settings['assistant_avatar']));
        }

        $this->load_settings();
        return true;
    }

    public function get_settings() {
        return array(
            'api_key' => get_option('askany_api_key', ''),
            'api_provider' => get_option('askany_api_provider', 'deepseek'),
            'api_url' => get_option('askany_api_url', ''),
            'api_enabled' => get_option('askany_api_enabled', false),
            'fallback_enabled' => get_option('askany_fallback_enabled', false),
            'floating_widget_enabled' => get_option('askany_floating_widget_enabled', false),
            'widget_position' => get_option('askany_widget_position', 'bottom-right'),
            'chat_header_text' => get_option('askany_chat_header_text', 'Ask Me Anything'),
            'assistant_avatar' => get_option('askany_assistant_avatar', '')
        );
    }

    public function test_openai_connection() {
        if (empty($this->api_key_openai)) {
            return [
                'status' => 'error',
                'message' => 'OpenAI API key is not configured',
                'details' => 'Please set your OpenAI API key in the plugin settings',
                'error_code' => 'missing_key'
            ];
        }

        try {
            // Use a more unique test message
            $test_message = 'Please respond with just the word "Connected" to verify API functionality. Current date: ' . date('Y-m-d');
            
            $response = $this->get_openai_response($test_message, 'Respond only with the exact word "Connected".');

            if (!$response) {
                return [
                    'status' => 'error',
                    'message' => 'OpenAI connection failed',
                    'details' => 'No response received from API',
                    'error_code' => 'no_response'
                ];
            }

            if (empty($response['text'])) {
                return [
                    'status' => 'error',
                    'message' => 'OpenAI connection failed',
                    'details' => 'Empty response text',
                    'error_code' => 'empty_response'
                ];
            }

            return [
                'status' => 'success',
                'message' => 'OpenAI connection successful',
                'details' => esc_html($response['text']),
                'error_code' => null
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'OpenAI connection error',
                'details' => $e->getMessage(),
                'error_code' => 'exception'
            ];
        }
    }

    public function test_deepseek_connection() {
        if (empty($this->api_key_deepseek)) {
            return [
                'status' => 'error',
                'message' => 'DeepSeek API key is not configured',
                'details' => 'Please set your DeepSeek API key in the plugin settings'
            ];
        }

        try {
            $response = $this->get_deepseek_response('Say hello from AI!', 'You are a helpful assistant.');

            if (!$response || empty($response['text'])) {
                return [
                    'status' => 'error',
                    'message' => 'DeepSeek connection failed',
                    'details' => 'API returned no text response'
                ];
            }

            return [
                'status' => 'success',
                'message' => 'DeepSeek connection successful',
                'details' => esc_html($response['text'])
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'DeepSeek connection error',
                'details' => $e->getMessage()
            ];
        }
    }

    public function test_api_connections() {
        return [
            'openai' => $this->test_openai_connection(),
            'deepseek' => $this->test_deepseek_connection(),
            'current_provider' => $this->api_provider,
            'api_enabled' => $this->api_enabled
        ];
    }
}