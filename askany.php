<?php
/**
 * Plugin Name: Askany
 * Plugin URI: https://wordpress.org/plugins/askany
 * Description: Askany is AI-powered chat assistant using DeepSeek API and OpenAI to answer questions based on WordPress content and imported PDFs.
 * Version: 1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author: Michaelbar
 * Author URI: https://profiles.wordpress.org/michaelbar
 * Text Domain: askany
 * Domain Path:       /languages/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 *
 * @package Askany
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

// Define plugin constants
define('ASKANY_VERSION', '1.1.0');
define('ASKANY_PLUGIN_FILE', __FILE__);
define('ASKANY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ASKANY_PLUGIN_URL', plugin_dir_url(__FILE__));

// Function to safely load required files
function askany_load_file($file) {
    $file_path = ASKANY_PLUGIN_DIR . 'includes/' . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        wp_die(sprintf(
            __('Error: Required file %s not found. Please reinstall the plugin.', 'askany'),
            $file
        ));
    }
}


// Load required files in correct order
try {
    // Core classes
    askany_load_file('class-database.php');
    askany_load_file('class-api-manager.php');
    
    // Content handling classes
    askany_load_file('class-content-indexer.php');
    askany_load_file('class-pdf-handler.php');
    askany_load_file('class-pdf-upload-handler.php');
    
    // UI and interaction classes
    askany_load_file('class-assets-manager.php');
    askany_load_file('class-shortcode-handler.php');
    askany_load_file('class-ajax-handler.php');
    askany_load_file('class-admin-pages.php');
    
    // Main plugin class (load last as it depends on all others)
    askany_load_file('class-plugin.php');
} catch (Exception $e) {
    wp_die(sprintf(
        __('Error loading Askany plugin: %s', 'askany'),
        $e->getMessage()
    ));
}



function askany_display_api_test_results() {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (!is_admin() || !isset($_GET['page']) || $_GET['page'] !== 'askany-settings') return;

    try {
        $api_manager = new \Askany\ApiManager();
        $results = $api_manager->test_api_connections();
        
        echo '<div class="notice notice-info">';
        echo '<h3>Askany API Connection Status</h3>';
        
        // Display current configuration
        echo '<p><strong>Current Configuration:</strong>';
        echo '<br>API Provider: ' . esc_html($results['current_provider']);
        echo '<br>API Enabled: ' . ($results['api_enabled'] ? 'Yes' : 'No');
        echo '</p>';
        
        // Display test results
        echo '<h4>Connection Tests:</h4>';
        echo '<ul style="list-style-type: none; padding-left: 0;">';
        
        foreach (['openai', 'deepseek'] as $api) {
            $result = $results[$api];
            $icon = $result['status'] === 'success' ? '✅' : '❌';
            
            echo '<li style="margin-bottom: 10px;">';
            echo '<strong>' . $icon . ' ' . esc_html(ucfirst($api)) . ':</strong> ';
            echo esc_html($result['message']);
            
            if (!empty($result['details'])) {
                echo '<div style="margin-left: 20px; font-size: 0.9em; color: #666;">';
                echo esc_html($result['details']);
                echo '</div>';
            }
            
            echo '</li>';
        }
        
        echo '</ul>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="notice notice-error">';
        echo '<p><strong>Askany Test Error:</strong> ' . esc_html($e->getMessage()) . '</p>';
        echo '</div>';
    }
}
// add_action('admin_notices', 'askany_display_api_test_results');


// Initialize the plugin
function askany_init() {
    try {
        // Check if class exists
        if (!class_exists('Askany\\Plugin')) {
            throw new Exception('Plugin class not found');
        }

        // Get plugin instance using the singleton pattern
        $plugin = \Askany\Plugin::get_instance();
        
        // Check if instance was created successfully
        if (!$plugin instanceof \Askany\Plugin) {
            throw new Exception('Failed to initialize plugin');
        }

        // Initialize the plugin
        $plugin->init();
    } catch (Exception $e) {
        // Log error but don't crash the site
        error_log('Askany Plugin Error: ' . $e->getMessage());
        
        // Add admin notice for administrators
        if (is_admin() && current_user_can('manage_options')) {
            add_action('admin_notices', function() use ($e) {
                printf(
                    '<div class="notice notice-error"><p>%s</p></div>',
                    esc_html(sprintf(
                        __('Askany Plugin Error: %s', 'askany'),
                        $e->getMessage()
                    ))
                );
            });
        }
    }
}

// Hook into WordPress
add_action('plugins_loaded', 'askany_init');
