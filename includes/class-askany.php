<?php

class AskAny {
    public function init() {
        // Initialize components
        $this->api_manager = new ApiManager();
        $this->database = new Database();
        $this->admin_pages = new AdminPages($this->api_manager);
        $this->shortcode_handler = new ShortcodeHandler($this->api_manager);
        $this->ajax_handler = new AjaxHandler($this->api_manager);
        $this->pdf_handler = new PdfHandler($this->database);
        $this->qa_handler = new QaHandler($this->database);

        // Initialize components
        $this->api_manager->init();
        $this->database->init();
        $this->admin_pages->init();
        $this->shortcode_handler->init();
        $this->ajax_handler->init();
        $this->pdf_handler->init();
        $this->qa_handler->init();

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