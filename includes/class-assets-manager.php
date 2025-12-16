<?php
namespace Askany;

class AssetsManager {
    private $plugin_url;
    private $version;

    public function __construct() {
        $this->plugin_url = ASKANY_PLUGIN_URL;
        $this->version = ASKANY_VERSION;
    }

    public function init() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
    }

    public function enqueue_frontend_assets() {
        // Enqueue CSS
        wp_enqueue_style(
            'askany-frontend',
            $this->plugin_url . 'dist/css/frontend.min.css',
            array(),
            $this->version
        );

        // Enqueue JavaScript
        wp_enqueue_script(
            'askany-frontend',
            $this->plugin_url . 'dist/js/frontend.min.js',
            array('jquery'),
            $this->version,
            true
        );

        // Localize script
        wp_localize_script(
            'askany-frontend',
            'askanyData',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('askany_chat_nonce'),
                'apiEndpoint' => rest_url('askany/v1/chat'),
                'i18n' => array(
                    'sending' => __('Sending...', 'askany'),
                    'error' => __('Error occurred. Please try again.', 'askany'),
                    'emptyMessage' => __('Please enter a message.', 'askany'),
                ),
            )
        );
    }

    
} 