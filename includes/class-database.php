<?php
namespace Askany;

class Database {
    private $content_index_table;
    private $pdf_index_table;
    private $chat_history_table;
    private $qa_pairs_table;

    public function __construct() {
        global $wpdb;
        $this->content_index_table = $wpdb->prefix . 'askany_content_index';
        $this->pdf_index_table = $wpdb->prefix . 'askany_pdf_index';
        $this->chat_history_table = $wpdb->prefix . 'askany_chat_history';
        $this->qa_pairs_table = $wpdb->prefix . 'askany_qa_pairs'; 
        
        // Ensure tables exist
        $this->create_tables();
    }

    public function activate() {
        $this->create_tables();
        wp_schedule_single_event(time() + 60, 'askany_index_all_content');
    }

    public function deactivate() {
        wp_clear_scheduled_hook('askany_index_all_content');
    }

    private function create_tables() {
        global $wpdb;
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        $charset_collate = $wpdb->get_charset_collate();

        // Content index table
        $sql = "CREATE TABLE IF NOT EXISTS {$this->content_index_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            object_id bigint(20) NOT NULL,
            object_type varchar(20) NOT NULL,
            content longtext NOT NULL,
            title varchar(255) NOT NULL,
            url varchar(255) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY object_id (object_id),
            KEY object_type (object_type)
        ) $charset_collate;";
        dbDelta($sql);

        // PDF index table
        $sql = "CREATE TABLE IF NOT EXISTS {$this->pdf_index_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            file_name varchar(255) NOT NULL,
            file_path varchar(255) NOT NULL,
            content longtext NOT NULL,
            file_size bigint(20) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_updated datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY file_name (file_name)
        ) $charset_collate;";
        dbDelta($sql);

        // Chat history table
        $sql = "CREATE TABLE IF NOT EXISTS {$this->chat_history_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            message text NOT NULL,
            response text NOT NULL,
            products text,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql);

        $sql = "CREATE TABLE IF NOT EXISTS {$this->qa_pairs_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            question text NOT NULL,
            answer text NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql);


        // Insert default QA pairs
        $this->insert_default_qa_pairs();
    }

    public function save_chat_history($session_id, $query, $response) {
        global $wpdb;
        $user_id = get_current_user_id();

        return $wpdb->insert(
            $this->chat_history_table,
            array(
                'session_id' => $session_id,
                'user_id' => $user_id ? $user_id : null,
                'query' => $query,
                'response' => is_array($response) ? json_encode($response) : $response,
                'created_at' => current_time('mysql'),
            ),
            array('%s', '%d', '%s', '%s', '%s')
        );
    }

    public function get_chat_history($limit = 100) {
        global $wpdb;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $this->chat_history_table ORDER BY created_at DESC LIMIT %d",
                $limit
            )
        );
    }

    public function get_content_index_stats() {
        global $wpdb;
        
        // Ensure tables exist before querying
        $this->create_tables();
        
        $stats = array(
            'posts' => (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(id) FROM {$this->content_index_table} WHERE object_type = %s",
                    'post'
                )
            ),
            'comments' => (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(id) FROM {$this->content_index_table} WHERE object_type = %s",
                    'comment'
                )
            ),
            'products' => (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(id) FROM {$this->content_index_table} WHERE object_type = %s",
                    'product'
                )
            )
        );
        return $stats;
    }

    public function get_pdf_stats() {
        global $wpdb;
        
        // Ensure tables exist before querying
        $this->create_tables();
        
        return array(
            'total_pdfs' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$this->pdf_index_table}"),
            'total_size' => (int) $wpdb->get_var("SELECT SUM(LENGTH(content)) FROM {$this->pdf_index_table}"),
            'last_updated' => $wpdb->get_var("SELECT MAX(last_updated) FROM {$this->pdf_index_table}")
        );
    }

    public function get_relevant_content($query) {
        global $wpdb;
        
        // Ensure tables exist before querying
        $this->create_tables();
        
        $search_terms = explode(' ', $query);
        $valid_terms = array_filter($search_terms, function($term) {
            return strlen($term) > 3;
        });

        if (empty($valid_terms)) {
            return '';
        }

        $placeholders = array();
        $sql_parts = array();

        foreach ($valid_terms as $term) {
            $sql_parts[] = 'content LIKE %s';
            $placeholders[] = '%' . $wpdb->esc_like($term) . '%';
        }

        $search_condition = '(' . implode(' OR ', $sql_parts) . ')';

        $content_query = $wpdb->prepare(
            "SELECT object_id, object_type, content, title, url 
             FROM {$this->content_index_table} 
             WHERE {$search_condition} 
             ORDER BY updated_at DESC 
             LIMIT 5",
            $placeholders
        );

        $pdf_query = $wpdb->prepare(
            "SELECT content, file_name 
             FROM {$this->pdf_index_table} 
             WHERE {$search_condition} 
             ORDER BY last_updated DESC 
             LIMIT 3",
            $placeholders
        );

        $content_results = $wpdb->get_results($content_query);
        $pdf_results = $wpdb->get_results($pdf_query);

        $relevant_content = '';

        foreach ($content_results as $result) {
            $excerpt = $this->extract_relevant_excerpt($result->content, $search_terms);
            $relevant_content .= sprintf(
                "From %s '%s' (%s):\n%s\n\n",
                ucfirst($result->object_type),
                $result->title,
                $result->url,
                $excerpt
            );
        }

        foreach ($pdf_results as $result) {
            $excerpt = $this->extract_relevant_excerpt($result->content, $search_terms);
            $relevant_content .= sprintf(
                "From PDF document '%s':\n%s\n\n",
                $result->file_name,
                $excerpt
            );
        }

        return $relevant_content;
    }

    private function extract_relevant_excerpt($content, $search_terms) {
        $content = wp_strip_all_tags($content);
        $max_excerpt_length = 300;

        $pos = -1;
        foreach ($search_terms as $term) {
            if (strlen($term) > 3) {
                $term_pos = stripos($content, $term);
                if ($term_pos !== false && ($pos === -1 || $term_pos < $pos)) {
                    $pos = $term_pos;
                }
            }
        }

        if ($pos === -1) {
            return substr($content, 0, $max_excerpt_length) . '...';
        }

        $start = max(0, $pos - 100);
        $excerpt = substr($content, $start, $max_excerpt_length);

        if ($start > 0) {
            $excerpt = '...' . $excerpt;
        }

        if (strlen($content) > $start + $max_excerpt_length) {
            $excerpt .= '...';
        }

        return $excerpt;
    }

    public function get_tables() {
        return array(
            'content_index' => $this->content_index_table,
            'pdf_index' => $this->pdf_index_table,
            'chat_history' => $this->chat_history_table
        );
    }

    public function index_content($object_id, $object_type, $content, $title = '', $url = '') {
        global $wpdb;
        
        // Ensure tables exist before inserting
        $this->create_tables();
        
        $data = array(
            'object_id' => $object_id,
            'object_type' => $object_type,
            'content' => $content,
            'title' => $title,
            'url' => $url,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        );

        $format = array('%d', '%s', '%s', '%s', '%s', '%s', '%s');

        // Check if content already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->content_index_table} 
             WHERE object_id = %d AND object_type = %s",
            $object_id,
            $object_type
        ));

        if ($existing) {
            // Update existing content
            return $wpdb->update(
                $this->content_index_table,
                $data,
                array('id' => $existing),
                $format,
                array('%d')
            );
        } else {
            // Insert new content
            return $wpdb->insert(
                $this->content_index_table,
                $data,
                $format
            );
        }
    }

    // UPDATE --------------

    // 4 
    public function index_pdf($file_name, $file_path, $content) {
        global $wpdb;
        
        // Ensure tables exist before inserting
        $this->create_tables();
        
        // Check if content is empty and log
        if (empty(trim($content))) {
            error_log("AskAny: Empty content for PDF file: " . $file_name);
        }
        
        // Better content handling - ensure there are no nulls or invalid characters
        $sanitized_content = $this->sanitize_content($content);
        
        $data = array(
            'file_name' => $file_name,
            'file_path' => $file_path,
            'content' => $sanitized_content,
            'file_size' => filesize($file_path),
            'created_at' => current_time('mysql'),
            'last_updated' => current_time('mysql')
        );

        $format = array('%s', '%s', '%s', '%d', '%s', '%s');

        // Check if PDF already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->pdf_index_table} WHERE file_name = %s",
            $file_name
        ));

        try {
            if ($existing) {
                // Update existing PDF
                $result = $wpdb->update(
                    $this->pdf_index_table,
                    $data,
                    array('id' => $existing),
                    $format,
                    array('%d')
                );
            } else {
                // Insert new PDF
                $result = $wpdb->insert(
                    $this->pdf_index_table,
                    $data,
                    $format
                );
            }
            
            if ($result === false) {
                error_log("AskAny Database Error: " . $wpdb->last_error);
                return false;
            }
            
            return $existing ? $existing : $wpdb->insert_id;
        } catch (\Exception $e) {
            error_log("AskAny Exception: " . $e->getMessage());
            return false;
        }
    }

    private function sanitize_content($content) {
        if (empty($content)) {
            return '';
        }
        
        // Remove invalid UTF-8 sequences
        $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');
        
        // Replace null bytes
        $content = str_replace("\0", '', $content);
        
        // Normalize line endings
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        
        // Handle special cases for Q&A and Title/Content formats
        if (preg_match('/question\s*:/i', $content) || preg_match('/title\s*:/i', $content)) {
            // Already in a structured format, no need to further structure it
            return $content;
        }
        
        // Try to detect unstructured Q&A patterns
        // This is for PDFs that don't have explicit "Question:" labels but follow a Q&A format
        if (preg_match('/(\?)\s+[A-Z]/', $content)) {
            $lines = explode("\n", $content);
            $formatted = '';
            $in_question = false;
            $current_q = '';
            $current_a = '';
            
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                
                // Check if this line looks like a question
                if (substr_count($line, '?') > 0) {
                    // If we were already in a question/answer, save it
                    if (!empty($current_q)) {
                        $formatted .= "Question: " . trim($current_q) . "\nAnswer: " . trim($current_a) . "\n\n";
                        $current_q = '';
                        $current_a = '';
                    }
                    $current_q = $line;
                    $in_question = false;
                } else {
                    // This is likely part of an answer
                    if (!empty($current_q)) {
                        $current_a .= ' ' . $line;
                        $in_question = true;
                    } else {
                        // If no current question, just add the line as is
                        $formatted .= $line . "\n";
                    }
                }
            }
            
            // Add the last Q&A pair if exists
            if (!empty($current_q)) {
                $formatted .= "Question: " . trim($current_q) . "\nAnswer: " . trim($current_a) . "\n\n";
            }
            
            if (!empty($formatted)) {
                return $formatted;
            }
        }
        
        return $content;
    }

    // END 


    public function delete_content($object_id, $object_type) {
        global $wpdb;
        return $wpdb->delete(
            $this->content_index_table,
            array(
                'object_id' => $object_id,
                'object_type' => $object_type
            ),
            array('%d', '%s')
        );
    }

    public function delete_pdf($file_name) {
        global $wpdb;
        return $wpdb->delete(
            $this->pdf_index_table,
            array('file_name' => $file_name),
            array('%s')
        );
    }

    // QA PAIRS ----------------
    public function add_qa_pair($question, $answer) {
        global $wpdb;
        
        return $wpdb->insert(
            $this->qa_pairs_table,
            array(
                'question' => $question,
                'answer' => $answer,
                'status' => 'active'
            ),
            array('%s', '%s', '%s')
        );
    }

    public function update_qa_pair($id, $question, $answer) {
        global $wpdb;
        
        return $wpdb->update(
            $this->qa_pairs_table,
            array(
                'question' => $question,
                'answer' => $answer,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }

    public function delete_qa_pair($id) {
        global $wpdb;
        
        return $wpdb->delete(
            $this->qa_pairs_table,
            array('id' => $id),
            array('%d')
        );
    }

    public function get_qa_pairs() {
        global $wpdb;
        
        return $wpdb->get_results(
            "SELECT * FROM {$this->qa_pairs_table} ORDER BY created_at DESC"
        );
    }

    public function get_qa_pair($id) {
        global $wpdb;
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->qa_pairs_table} WHERE id = %d",
                $id
            )
        );
    }

    public function find_qa_match($query) {
        global $wpdb;
        
        $search_terms = explode(' ', strtolower($query));
        $valid_terms = array_filter($search_terms, function($term) {
            return strlen($term) > 3;
        });
        
        if (empty($valid_terms)) {
            return null;
        }
        
        $placeholders = array();
        $sql_parts = array();
        
        foreach ($valid_terms as $term) {
            $sql_parts[] = 'LOWER(question) LIKE %s';
            $placeholders[] = '%' . $wpdb->esc_like($term) . '%';
        }
        
        $search_condition = '(' . implode(' OR ', $sql_parts) . ')';
        
        $qa_pair = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->qa_pairs_table} 
                WHERE {$search_condition} AND status = 'active'
                ORDER BY created_at DESC
                LIMIT 1",
                $placeholders
            )
        );
        
        return $qa_pair;
    }
    // END 

    private function insert_default_qa_pairs() {
        global $wpdb;
  
        if (get_option('askany_default_qa_added')) {
            return;
        }

        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$this->qa_pairs_table}'") === $this->qa_pairs_table;
        if (!$table_exists) {
            return; // Table doesn't exist yet, can't insert
        }
        
        
        // Default QA pairs
        $qa_pairs = array(

            // Basic greetings
            'hello' => "Hello! How can I help you today?",
            'hi' => "Hi there! How can I assist you?",
            'good morning' => "Good morning! How can I help you today?",
            'good afternoon' => "Good afternoon! What can I do for you?",
            'good evening' => "Good evening! How may I assist you?",
            'who are you' => "I'm your AI shopping assistant, here to help you find products and answer questions about our store.",
            'help' => "I'd be happy to help! Please let me know what you're looking for or what questions you have about our products.",

            // Store information
            'working hours' => "Our working hours are from 9 AM to 6 PM, Monday to Friday, and from 10 AM to 4 PM on weekends.",
            'business hours' => "Our business hours are from 9 AM to 6 PM on weekdays and 10 AM to 4 PM on weekends.",
            'open hours' => "We're open from 9 AM to 6 PM on weekdays and 10 AM to 4 PM on weekends.",
            'weekend' => "Yes, we're available on weekends from 10 AM to 4 PM.",
            'location' => "We're based in New York City, but we ship worldwide.",
            'contact' => "You can contact us via email at support@example.com or call us at (555) 123-4567.",
            
            // Ordering and shipping
            'delivery time' => "Our standard delivery time is 3 to 5 business days.",
            'shipping time' => "Standard shipping takes 3-5 business days for domestic orders and 7-14 days for international orders.",
            'track order' => "Yes, once your order is shipped, you'll receive a tracking link via email. You can also check your order status in your account dashboard.",
            'track my order' => "Yes, once your order is shipped, you'll receive a tracking link via email. You can also check your order status in your account dashboard.",
            'cancel order' => "You can cancel your order from your account dashboard or contact us within 24 hours of placing the order.",
            'return policy' => "We offer a 30-day return policy for most items. Please check our Returns page for detailed information.",
            'refund' => "Refunds are processed within 5-7 business days after we receive your returned item.",
            
            // Payment questions
            'payment methods' => "We accept credit cards (Visa, MasterCard, American Express), PayPal, and Apple Pay.",
            'secure payment' => "Yes, all payments on our website are encrypted and processed securely.",
            
            // Promotions and discounts
            'discounts' => "Yes, we often have seasonal discounts and special promotions. Subscribe to our newsletter to stay updated!",
            'promo codes' => "You can enter promo codes at checkout. Join our newsletter to receive exclusive promo codes regularly.",
            'coupon' => "You can enter coupon codes at checkout. For current promotions, check our homepage or subscribe to our newsletter.",

              // Website support
            'customer support' => "Our support team is available 24/7 via chat and email at support@example.com.",
            'technical help' => "For technical assistance, please contact our support team at techsupport@example.com.",
            'forgot password' => "You can reset your password by clicking the 'Forgot Password' link on the login page.",
        );
        
        foreach ($qa_pairs as $question => $answer) {
            $wpdb->insert(
                $this->qa_pairs_table,
                array(
                    'question' => $question,
                    'answer' => $answer,
                    'status' => 'active',
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%s', '%s')
            );
        }
        
        // Mark that we've added the default QA pairs
        update_option('askany_default_qa_added', true);
    }

    public function clear_content_index() {
        global $wpdb;
        return $wpdb->query("TRUNCATE TABLE {$this->content_index_table}");
    }

    public function clear_pdf_index() {
        global $wpdb;
        return $wpdb->query("TRUNCATE TABLE {$this->pdf_index_table}");
    }

    public function clear_chat_history() {
        global $wpdb;
        return $wpdb->query("TRUNCATE TABLE {$this->chat_history_table}");
    }
} 