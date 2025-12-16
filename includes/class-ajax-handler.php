<?php
namespace Askany;

class AjaxHandler {
    private $api_manager;
    private $content_indexer;
    private $pdf_handler;
    private $plugin;
    private $database;

    public function __construct($plugin, $api_manager, $content_indexer, $pdf_handler, $database, ) {
        $this->plugin = $plugin;
        $this->api_manager = $api_manager;
        $this->content_indexer = $content_indexer;
        $this->pdf_handler = $pdf_handler;
        $this->database = $database;
    }

    public function init() {
        // Chat frontend AJAX handler
        add_action('wp_ajax_askany_chat_response', array($this, 'chat_response'));
        add_action('wp_ajax_nopriv_askany_chat_response', array($this, 'chat_response'));
        
        // Admin AJAX handlers
        add_action('wp_ajax_askany_save_settings', array($this, 'save_settings'));
        add_action('wp_ajax_askany_reindex_content', array($this, 'reindex_content'));
        add_action('wp_ajax_askany_process_pdf', array($this, 'process_pdf'));
        add_action('wp_ajax_askany_delete_pdf', array($this, 'delete_pdf'));
        add_action('wp_ajax_askany_clear_chat_history', array($this, 'clear_chat_history'));

         // Handler for provider settings
        add_action('wp_ajax_askany_get_provider_settings', array($this, 'get_provider_settings'));
        
        // Setup REST API endpoint for chat
        add_action('rest_api_init', array($this, 'register_rest_routes'));

        
        // Add this line inside the AjaxHandler init() method:
        add_action('wp_ajax_askany_test_api_connection', array($this, 'test_api_connection'));


        add_action('wp_ajax_askany_add_qa_pair', array($this, 'add_qa_pair'));
        add_action('wp_ajax_askany_update_qa_pair', array($this, 'update_qa_pair'));
        add_action('wp_ajax_askany_delete_qa_pair', array($this, 'delete_qa_pair'));
        add_action('wp_ajax_askany_get_qa_pair', array($this, 'get_qa_pair'));
        
    }
    
    public function register_rest_routes() {
        register_rest_route('askany/v1', '/chat', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_chat_response'),
            'permission_callback' => '__return_true',
        ));
    }
    
    public function rest_chat_response($request) {
        $params = $request->get_json_params();
        
        $message = isset($params['query']) ? sanitize_text_field($params['query']) : '';
        $session_id = isset($params['session_id']) ? sanitize_text_field($params['session_id']) : '';
        $api_provider = isset($params['api_provider']) ? sanitize_text_field($params['api_provider']) : '';
        
        if (empty($message)) {
            return new \WP_Error('empty_message', __('Please enter a message.', 'askany'), array('status' => 400));
        }
        
        // Get settings
        $settings = $this->api_manager->get_settings();
        
        // Override API provider if specified in request
        if (!empty($api_provider)) {
            $settings['api_provider'] = $api_provider;
        }
        
        // Check if API is enabled
        if (!$settings['api_enabled']) {
            return new \WP_Error('api_disabled', __('Chat API is currently disabled.', 'askany'), array('status' => 403));
        }
        
        // Get response from API
        $response = $this->api_manager->get_response($message, $session_id);
        
        // If API fails and fallback is enabled, use fallback response
        if (!$response && $settings['fallback_enabled']) {
            $response = array(
                'message' => __('I apologize, but I am currently unable to process your request. Please try again later.', 'askany'),
                'related_products' => array(),
                'session_id' => $session_id
            );
        } elseif (!$response) {
            return new \WP_Error('api_error', __('Sorry, I could not process your request.', 'askany'), array('status' => 500));
        }
        
        // Store chat history in database
        $this->log_chat_history($message, $response['message']);
        
        return $response;
    }
    
    public function chat_response() {
        check_ajax_referer('askany_chat_nonce', 'nonce');
        
        $message = isset($_POST['message']) ? sanitize_text_field($_POST['message']) : '';
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';
        $api_provider = isset($_POST['api_provider']) ? sanitize_text_field($_POST['api_provider']) : '';
        
        if (empty($message)) {
            wp_send_json_error(array(
                'message' => __('Please enter a message.', 'askany')
            ));
        }
        
        // Get settings
        $settings = $this->api_manager->get_settings();
        
        // Override API provider if specified in request
        if (!empty($api_provider)) {
            $settings['api_provider'] = $api_provider;
        }
        
        // Check if API is enabled
        if (!$settings['api_enabled']) {
            wp_send_json_error(array(
                'message' => __('Chat API is currently disabled. Please contact the administrator.', 'askany')
            ));
        }
        
        // Get response from API
        $response = $this->api_manager->get_response($message, $session_id);
        
        // If API fails and fallback is enabled, use fallback response
        if (!$response && $settings['fallback_enabled']) {
            $response = array(
                'message' => __('I apologize, but I am currently unable to process your request. Please try again later.', 'askany'),
                'related_products' => array(),
                'session_id' => $session_id
            );
        } elseif (!$response) {
            wp_send_json_error(array(
                'message' => __('Sorry, I could not process your request at this time.', 'askany')
            ));
        }
        
        // Store chat history in database
        $this->log_chat_history($message, $response['message']);
        
        wp_send_json_success($response);
    }
    
    private function log_chat_history($message, $response) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'askany_chat_history';
        
        $wpdb->insert(
            $table_name,
            array(
                'message' => $message,
                'response' => $response,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s')
        );
    }

    public function save_settings() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }

        $settings_json = isset($_POST['settings']) ? $_POST['settings'] : '';
        
        $settings_json = stripslashes($settings_json);
        $settings = json_decode($settings_json, true);

        if (!is_array($settings)) {
            wp_send_json_error(array('message' => __('Invalid settings format.', 'askany')));
            return;
        }

        $api_key = isset($settings['api_key']) ? sanitize_text_field($settings['api_key']) : '';
        $api_provider = isset($settings['api_provider']) ? sanitize_text_field($settings['api_provider']) : 'deepseek';
        $api_url = isset($settings['api_url']) ? esc_url_raw($settings['api_url']) : '';
        $api_enabled = isset($settings['api_enabled']) ? (bool) $settings['api_enabled'] : false;
        $fallback_enabled = isset($settings['fallback_enabled']) ? (bool) $settings['fallback_enabled'] : false;
        $floating_widget_enabled = isset($settings['floating_widget_enabled']) ? (bool) $settings['floating_widget_enabled'] : false;
        $widget_position = isset($settings['widget_position']) ? sanitize_text_field($settings['widget_position']) : 'bottom-right';
        $chat_header_text = isset($settings['chat_header_text']) ? sanitize_text_field($settings['chat_header_text']) : 'Ask Me Anything';
        $assistant_avatar = isset($settings['assistant_avatar']) ? esc_url_raw($settings['assistant_avatar']) : '';
        
        $settings_to_update = array(
            'api_key' => $api_key,
            'api_provider' => $api_provider,
            'api_url' => $api_url,
            'api_enabled' => $api_enabled,
            'fallback_enabled' => $fallback_enabled,
            'floating_widget_enabled' => $floating_widget_enabled,
            'widget_position' => $widget_position,
            'chat_header_text' => $chat_header_text,
            'assistant_avatar' => $assistant_avatar
        );
        
        $updated = $this->api_manager->update_settings($settings_to_update);
        
        if ($updated) {
            wp_send_json_success(array('message' => __('Settings saved successfully.', 'askany')));
        } else {
            wp_send_json_error(array('message' => __('Failed to save settings.', 'askany')));
        }
    }

    
    public function reindex_content() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        $result = $this->content_indexer->index_content();
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Content reindexed successfully.', 'askany'),
                'stats' => $this->content_indexer->get_content_stats()
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to reindex content.', 'askany')));
        }
    }


    // QA pair management
    // QA Pairs handlers
    public function add_qa_pair() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'askany')
            ));
        }
        
        $question = isset($_POST['question']) ? sanitize_text_field($_POST['question']) : '';
        $answer = isset($_POST['answer']) ? wp_kses_post($_POST['answer']) : '';
        
        if (empty($question) || empty($answer)) {
            wp_send_json_error(array(
                'message' => __('Question and answer are required.', 'askany')
            ));
        }
        
        $result = $this->database->add_qa_pair($question, $answer);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Q&A pair added successfully.', 'askany')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to add Q&A pair.', 'askany')
            ));
        }
    }

    public function update_qa_pair() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'askany')
            ));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $question = isset($_POST['question']) ? sanitize_text_field($_POST['question']) : '';
        $answer = isset($_POST['answer']) ? wp_kses_post($_POST['answer']) : '';
        
        if (empty($id) || empty($question) || empty($answer)) {
            wp_send_json_error(array(
                'message' => __('ID, question and answer are required.', 'askany')
            ));
        }
        
        $result = $this->database->update_qa_pair($id, $question, $answer);
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => __('Q&A pair updated successfully.', 'askany')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to update Q&A pair.', 'askany')
            ));
        }
    }

    public function delete_qa_pair() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'askany')
            ));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (empty($id)) {
            wp_send_json_error(array(
                'message' => __('Q&A pair ID is required.', 'askany')
            ));
        }
        
        $result = $this->database->delete_qa_pair($id);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Q&A pair deleted successfully.', 'askany')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to delete Q&A pair.', 'askany')
            ));
        }
    }

    public function get_qa_pair() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to perform this action.', 'askany')
            ));
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if (empty($id)) {
            wp_send_json_error(array(
                'message' => __('Q&A pair ID is required.', 'askany')
            ));
        }
        
        $qa_pair = $this->database->get_qa_pair($id);
        
        if ($qa_pair) {
            wp_send_json_success(array(
                'qa_pair' => $qa_pair
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Q&A pair not found.', 'askany')
            ));
        }
    }
    // end
    
    public function process_pdf() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        if (!isset($_FILES['pdf_file'])) {
            wp_send_json_error(array('message' => __('No PDF file uploaded.', 'askany')));
        }
        
        $file = $_FILES['pdf_file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array('message' => __('Error uploading file.', 'askany')));
        }
        
        // Check file type
        $file_type = wp_check_filetype(basename($file['name']), array('pdf' => 'application/pdf'));
        if ($file_type['type'] !== 'application/pdf') {
            wp_send_json_error(array('message' => __('Invalid file type. Please upload a PDF file.', 'askany')));
        }
        
        // Process PDF file
        $result = $this->pdf_handler->process_pdf($file);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('PDF processed successfully.', 'askany'),
                'pdf_info' => $result,
                'stats' => $this->pdf_handler->get_pdf_stats()
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to process PDF file.', 'askany')));
        }
    }
    
    public function delete_pdf() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        $pdf_id = isset($_POST['pdf_id']) ? intval($_POST['pdf_id']) : 0;
        
        if (!$pdf_id) {
            wp_send_json_error(array('message' => __('Invalid PDF ID.', 'askany')));
        }
        
        $result = $this->pdf_handler->delete_pdf($pdf_id);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('PDF deleted successfully.', 'askany'),
                'stats' => $this->pdf_handler->get_pdf_stats()
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete PDF.', 'askany')));
        }
    }
    
    public function clear_chat_history() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'askany_chat_history';
        
        $result = $wpdb->query("TRUNCATE TABLE {$table_name}");
        
        if ($result !== false) {
            wp_send_json_success(array('message' => __('Chat history cleared.', 'askany')));
        } else {
            wp_send_json_error(array('message' => __('Failed to clear chat history.', 'askany')));
        }
    }

    public function get_provider_settings() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        $provider = isset($_POST['provider']) ? sanitize_text_field($_POST['provider']) : 'deepseek';
        
        // Get the appropriate API key and URL based on provider
        $api_key = '';
        $api_url = '';
        
        if ($provider === 'openai') {
            $api_key = get_option('askany_api_key_openai', '');
            $api_url = get_option('askany_api_url_openai', 'https://api.openai.com/v1/chat/completions');
        } else {
            $api_key = get_option('askany_api_key_deepseek', '');
            $api_url = get_option('askany_api_url_deepseek', 'https://api.deepseek.com/v1/chat/completions');
        }
        
        wp_send_json_success(array(
            'api_key' => $api_key,
            'api_url' => $api_url
        ));
    }

    public function test_api_connection() {
        check_ajax_referer('askany-admin-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'askany')));
        }
        
        $provider = isset($_POST['provider']) ? sanitize_text_field($_POST['provider']) : 'deepseek';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field($_POST['api_key']) : '';
        $api_url = isset($_POST['api_url']) ? esc_url_raw($_POST['api_url']) : '';
        
        // If API URL is provided, temporarily set it
        $original_url = '';
        if (!empty($api_url)) {
            if ($provider === 'openai') {
                $original_url = get_option('askany_api_url_openai', '');
                update_option('askany_api_url_openai', $api_url);
            } else {
                $original_url = get_option('askany_api_url_deepseek', '');
                update_option('askany_api_url_deepseek', $api_url);
            }
        }
        
        // If API key is provided, temporarily set it
        $original_key = '';
        if (!empty($api_key)) {
            if ($provider === 'openai') {
                $original_key = get_option('askany_api_key_openai', '');
                update_option('askany_api_key_openai', $api_key);
            } else {
                $original_key = get_option('askany_api_key_deepseek', '');
                update_option('askany_api_key_deepseek', $api_key);
            }
        }
        
        // Test the connection based on provider
        $result = array();
        switch ($provider) {
            case 'openai':
                $result = $this->api_manager->test_openai_connection();
                break;
            case 'deepseek':
            default:
                $result = $this->api_manager->test_deepseek_connection();
                break;
        }
        
        // Restore original values
        if (!empty($original_url)) {
            if ($provider === 'openai') {
                update_option('askany_api_url_openai', $original_url);
            } else {
                update_option('askany_api_url_deepseek', $original_url);
            }
        }
        
        if (!empty($original_key)) {
            if ($provider === 'openai') {
                update_option('askany_api_key_openai', $original_key);
            } else {
                update_option('askany_api_key_deepseek', $original_key);
            }
        }
        
        wp_send_json_success($result);
    }
} 