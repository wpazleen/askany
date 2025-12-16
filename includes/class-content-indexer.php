<?php
namespace Askany;

class ContentIndexer {
    private $database;
    private $batch_size = 50;

    public function __construct($database) {
        $this->database = $database;
    }

    public function init() {
        add_action('askany_reindex_content', array($this, 'reindex_all_content'));
        add_action('save_post', array($this, 'index_post'), 10, 3);
        add_action('delete_post', array($this, 'delete_post_index'));
        add_action('wp_insert_comment', array($this, 'index_comment'), 10, 2);
        add_action('delete_comment', array($this, 'delete_comment_index'));
        add_action('woocommerce_new_product', array($this, 'index_product'));
        add_action('woocommerce_update_product', array($this, 'index_product'));
        add_action('woocommerce_delete_product', array($this, 'delete_product_index'));
    }

    // Add this method to fix the error
    public function index_content() {
        return $this->reindex_all_content();
    }

    public function reindex_all_content() {
        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        // Clear existing index
        $wpdb->query("TRUNCATE TABLE $content_index_table");

        // Index posts
        $this->index_posts();

        // Index comments
        $this->index_comments();

        // Index products if WooCommerce is active
        if (class_exists('WooCommerce')) {
            $this->index_products();
        }
        
        return true;
    }

    // Add this method to get content statistics
    public function get_content_stats() {
        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];
        
        $stats = array(
            'posts' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $content_index_table WHERE object_type = %s", 'post')),
            'comments' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $content_index_table WHERE object_type = %s", 'comment')),
            'products' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $content_index_table WHERE object_type = %s", 'product')),
        );
        
        return $stats;
    }

    private function index_posts() {
        $post_types = get_post_types(array('public' => true));
        unset($post_types['attachment']);

        $args = array(
            'post_type' => $post_types,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        );

        $post_ids = get_posts($args);
        $total_posts = count($post_ids);

        for ($i = 0; $i < $total_posts; $i += $this->batch_size) {
            $batch = array_slice($post_ids, $i, $this->batch_size);
            foreach ($batch as $post_id) {
                $this->index_post($post_id);
            }
        }
    }

    private function index_comments() {
        $args = array(
            'status' => 'approve',
            'number' => -1,
            'fields' => 'ids',
        );

        $comment_ids = get_comments($args);
        $total_comments = count($comment_ids);

        for ($i = 0; $i < $total_comments; $i += $this->batch_size) {
            $batch = array_slice($comment_ids, $i, $this->batch_size);
            foreach ($batch as $comment_id) {
                $this->index_comment($comment_id);
            }
        }
    }

    private function index_products() {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        );

        $product_ids = get_posts($args);
        $total_products = count($product_ids);

        for ($i = 0; $i < $total_products; $i += $this->batch_size) {
            $batch = array_slice($product_ids, $i, $this->batch_size);
            foreach ($batch as $product_id) {
                $this->index_product($product_id);
            }
        }
    }

    public function index_post($post_id, $post = null, $update = null) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!$post) {
            $post = get_post($post_id);
        }

        if (!$post || $post->post_status !== 'publish') {
            return;
        }

        $content = $this->prepare_content($post->post_title . "\n" . $post->post_content);
        if (empty($content)) {
            return;
        }

        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->replace(
            $content_index_table,
            array(
                'object_type' => 'post',
                'object_id' => $post_id,
                'content' => $content,
                'url' => get_permalink($post_id),
                'updated_at' => current_time('mysql'),
            ),
            array('%s', '%d', '%s', '%s', '%s')
        );
    }

    public function index_comment($comment_id, $comment = null) {
        if (!$comment) {
            $comment = get_comment($comment_id);
        }

        if (!$comment || $comment->comment_approved !== '1') {
            return;
        }

        $content = $this->prepare_content($comment->comment_content);
        if (empty($content)) {
            return;
        }

        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->replace(
            $content_index_table,
            array(
                'object_type' => 'comment',
                'object_id' => $comment_id,
                'content' => $content,
                'url' => get_comment_link($comment_id),
                'updated_at' => current_time('mysql'),
            ),
            array('%s', '%d', '%s', '%s', '%s')
        );
    }

    public function index_product($product_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            return;
        }

        $content = array(
            $product->get_name(),
            $product->get_short_description(),
            $product->get_description(),
            $product->get_price_html(),
        );

        // Add product attributes
        $attributes = $product->get_attributes();
        foreach ($attributes as $attribute) {
            if ($attribute->is_taxonomy()) {
                $terms = wp_get_post_terms($product_id, $attribute->get_name());
                foreach ($terms as $term) {
                    $content[] = $term->name;
                }
            } else {
                $content[] = $attribute->get_options();
            }
        }

        $content = $this->prepare_content(implode("\n", $content));
        if (empty($content)) {
            return;
        }

        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->replace(
            $content_index_table,
            array(
                'object_type' => 'product',
                'object_id' => $product_id,
                'content' => $content,
                'url' => get_permalink($product_id),
                'updated_at' => current_time('mysql'),
            ),
            array('%s', '%d', '%s', '%s', '%s')
        );
    }

    public function delete_post_index($post_id) {
        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->delete(
            $content_index_table,
            array(
                'object_type' => 'post',
                'object_id' => $post_id,
            ),
            array('%s', '%d')
        );
    }

    public function delete_comment_index($comment_id) {
        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->delete(
            $content_index_table,
            array(
                'object_type' => 'comment',
                'object_id' => $comment_id,
            ),
            array('%s', '%d')
        );
    }

    public function delete_product_index($product_id) {
        global $wpdb;
        $tables = $this->database->get_tables();
        $content_index_table = $tables['content_index'];

        $wpdb->delete(
            $content_index_table,
            array(
                'object_type' => 'product',
                'object_id' => $product_id,
            ),
            array('%s', '%d')
        );
    }

    private function prepare_content($content) {
        // Remove HTML tags
        $content = wp_strip_all_tags($content);

        // Remove shortcodes
        $content = strip_shortcodes($content);

        // Remove extra whitespace
        $content = preg_replace('/\s+/', ' ', $content);

        // Trim content
        $content = trim($content);

        return $content;
    }
}