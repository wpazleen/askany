<?php
namespace Askany;

class Plugin {
    private static $instance = null;
    private $database;
    private $api_manager;
    private $content_indexer;
    private $pdf_handler;
    private $pdf_upload;
    private $admin_pages;
    private $ajax_handler;
    private $assets_manager;
    private $shortcode_handler;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_components();
    }

    private function init_components() {
        // Initialize components with their dependencies
        $this->database = new Database();
        $this->api_manager = new ApiManager();
        $this->content_indexer = new ContentIndexer($this->database);
        $this->pdf_handler = new PdfHandler($this->database);
        $this->pdf_upload = new PDFUploadHandler($this->database, $this->pdf_handler);
        $this->admin_pages = new AdminPages($this->api_manager, $this->database, $this->content_indexer, $this->pdf_handler);
        $this->ajax_handler = new AjaxHandler($this, $this->api_manager, $this->content_indexer, $this->pdf_handler, $this->database);
        $this->assets_manager = new AssetsManager();
        $this->shortcode_handler = new ShortcodeHandler($this->api_manager);

        // Initialize each component
        $this->api_manager->init();
        $this->content_indexer->init();
        $this->pdf_handler->init();
        $this->pdf_upload->init();
        $this->admin_pages->init();
        $this->ajax_handler->init();
        $this->assets_manager->init();
        $this->shortcode_handler->init();
    }

    public function init() {
        // Register activation/deactivation hooks
        register_activation_hook(ASKANY_PLUGIN_FILE, array($this->database, 'activate'));
        register_deactivation_hook(ASKANY_PLUGIN_FILE, array($this->database, 'deactivate'));

        // Initialize components
        $this->api_manager->init();
        $this->assets_manager->init();
        $this->shortcode_handler->init();
        $this->ajax_handler->init();
        $this->admin_pages->init();
        $this->content_indexer->init();
        $this->pdf_handler->init();
        $this->pdf_upload->init();

        // Add floating widget to footer if enabled
        add_action('wp_footer', array($this, 'maybe_add_floating_widget'));
    }

    /**
     * Add floating widget to footer if enabled in settings
     */
    public function maybe_add_floating_widget() {
        // Get settings
        $settings = $this->api_manager->get_settings();
        
        // Check if floating widget is enabled and API is enabled
        if (!$settings['floating_widget_enabled'] || !$settings['api_enabled']) {
            return;
        }

        // Get the position from settings
        $position = $settings['widget_position'];
        
        // Render the chat interface with floating widget settings
        echo $this->shortcode_handler->render_chat_interface(array(
            'position' => $position,
            'theme' => 'light'
        ));
    }
}