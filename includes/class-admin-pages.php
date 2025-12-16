<?php
namespace Askany;

class AdminPages {
    private $api_manager;
    private $database;
    private $content_indexer;
    private $pdf_handler;

    public function __construct($api_manager, $database, $content_indexer, $pdf_handler) {
        $this->api_manager = $api_manager;
        $this->database = $database;
        $this->content_indexer = $content_indexer;
        $this->pdf_handler = $pdf_handler;
    }

    public function init() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    public function add_admin_menu() {
        // Add main menu item
        add_menu_page(
            __('Askany AI', 'askany'),
            __('Askany AI', 'askany'),
            'manage_options',
            'askany-settings',
            array($this, 'render_settings_page'),
            'dashicons-format-chat',
            30
        );

        // Add submenu items
        add_submenu_page(
            'askany-settings',
            __('Settings', 'askany'),
            __('Settings', 'askany'),
            'manage_options',
            'askany-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'askany-settings',
            __('Content Index', 'askany'),
            __('Content Index', 'askany'),
            'manage_options',
            'askany-content-index',
            array($this, 'render_content_index_page')
        );

        add_submenu_page(
            'askany-settings',
            __('PDF Files', 'askany'),
            __('PDF Files', 'askany'),
            'manage_options',
            'askany-pdf-files',
            array($this, 'render_pdf_files_page')
        );

        add_submenu_page(
            'askany-settings',
            __('Q&A Management', 'askany'),
            __('Q&A Management', 'askany'),
            'manage_options',
            'askany-qa-management',
            array($this, 'render_qa_page')
        );

        add_submenu_page(
            'askany-settings',
            __('Chat Logs', 'askany'),
            __('Chat Logs', 'askany'),
            'manage_options',
            'askany-chat-logs',
            array($this, 'render_chat_logs_page')
        );
    }

    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'askany') === false) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script('media-upload');
        wp_enqueue_script('thickbox');
        wp_enqueue_style('thickbox');

        wp_enqueue_style(
            'askany-admin',
            ASKANY_PLUGIN_URL . 'dist/css/admin.min.css',
            array(),
            ASKANY_VERSION
        );

        wp_enqueue_script(
            'askany-admin',
            ASKANY_PLUGIN_URL . 'dist/js/admin.min.js',
            array(),
            ASKANY_VERSION,
            true
        );

        wp_localize_script('askany-admin', 'askanyAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('askany-admin-nonce'),
            'mediaUploader' => array(
                    'title' => __('Select Assistant Avatar', 'askany'),
                    'button' => array(
                        'text' => __('Use this image', 'askany')
                    )
                ),
            'i18n' => array(
                'confirmReindex' => __('Are you sure you want to reindex all content? This may take some time.', 'askany'),
                'reindexSuccess' => __('Content reindexing started successfully.', 'askany'),
                'reindexError' => __('Error starting content reindexing.', 'askany'),
                'saveSuccess' => __('Settings saved successfully.', 'askany'),
                'saveError' => __('Error saving settings.', 'askany'),
                'loading' => __('Loading...', 'askany'),
                'testConnection' => __('Test Connection', 'askany'),
                'noApiKey' => __('Please enter an API key first', 'askany'),
                'uploadSuccess' => __('PDF uploaded successfully.', 'askany'),
                'uploadError' => __('Error uploading PDF.', 'askany'),
                'mediaError' => __('WordPress media uploader is not available. Please refresh the page and try again.', 'askany')
            )
        ));
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get data to pass to the template
        $data = array(
            'settings' => $this->api_manager->get_settings(),
            'content_stats' => $this->database->get_content_index_stats(),
            'pdf_stats' => $this->pdf_handler->get_pdf_stats()
        );

        // Include the template file
        $this->load_template('admin-settings.php', $data);
    }

    public function render_content_index_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get data to pass to the template
        $data = array(
            'content_stats' => $this->database->get_content_index_stats()
        );

        // Include the template file
        $this->load_template('admin-content-index.php', $data);
    }

    public function render_pdf_files_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get data to pass to the template
        $data = array(
            'pdf_stats' => $this->pdf_handler->get_pdf_stats()
        );

        // Include the template file
        $this->load_template('admin-pdf-import.php', $data);
    }

    public function render_chat_logs_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get data to pass to the template
        $data = array(
            'chat_history' => $this->database->get_chat_history(100)
        );

        // Include the template file
        $this->load_template('admin-chat-logs.php', $data);
    }

    public function render_qa_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get data to pass to the template
        $data = array(
            'qa_pairs' => $this->database->get_qa_pairs()
        );
        
        // Include the template file
        $this->load_template('admin-qa.php', $data);
    }

    
    /**
     * Load a template file with the given data
     *
     * @param string $template_file The template file name
     * @param array $data Data to pass to the template
     */
    private function load_template($template_file, $data = array()) {
        $template_path = ASKANY_PLUGIN_DIR . 'templates/' . $template_file;
        
        if (!file_exists($template_path)) {
            wp_die(sprintf(
                __('Error: Template file %s not found.', 'askany'),
                $template_file
            ));
        }
        
        // Extract data variables to be accessible in the template
        extract($data);
        
        // Include the template file
        include $template_path;
    }
} 