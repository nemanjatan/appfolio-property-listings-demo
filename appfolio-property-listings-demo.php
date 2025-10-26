<?php
/**
 * Plugin Name: AppFolio Property Listings API
 * Description: Displays property listings from AppFolio API for Farmers Athens
 * Version: 2.0.0
 * Author: Nemanja Tanaskovic
 * Plugin URI: https://farmersathens.com
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AppFolioPropertyListings {
    
    private $api_url;
    
    public function __construct() {
        // Initialize API URL from settings
        $this->api_url = get_option('appfolio_api_url', '');
        
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Frontend hooks
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_get_properties', array($this, 'ajax_get_properties'));
        add_action('wp_ajax_nopriv_get_properties', array($this, 'ajax_get_properties'));
        add_action('wp_ajax_appfolio_test_api', array($this, 'ajax_test_api'));
        add_action('wp_ajax_appfolio_clear_cache', array($this, 'ajax_clear_cache'));
        add_shortcode('appfolio_properties', array($this, 'properties_shortcode'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            'AppFolio API Settings',
            'AppFolio API',
            'manage_options',
            'appfolio-api-settings',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('appfolio_api_settings', 'appfolio_api_url', array(
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => ''
        ));
    }
    
    /**
     * Admin settings page
     */
    public function admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Update API URL if form was submitted
        if (isset($_POST['appfolio_api_url'])) {
            update_option('appfolio_api_url', esc_url_raw($_POST['appfolio_api_url']));
            $this->api_url = esc_url_raw($_POST['appfolio_api_url']);
            echo '<div class="notice notice-success"><p>Settings saved!</p></div>';
        }
        
        $api_url = get_option('appfolio_api_url', '');
        ?>
        <div class="wrap">
            <h1>AppFolio API Settings</h1>
            <form method="post" action="">
                <?php wp_nonce_field('appfolio_api_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="appfolio_api_url">API URL</label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="appfolio_api_url" 
                                   name="appfolio_api_url" 
                                   value="<?php echo esc_attr($api_url); ?>" 
                                   class="regular-text"
                                   placeholder="https://your-app.up.railway.app">
                            <p class="description">
                                Enter your Railway API URL. Make sure to include the full URL without trailing slash.<br>
                                Example: <code>https://your-app.up.railway.app</code>
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            
            <?php if ($api_url): ?>
                <hr>
                <h2>API Test</h2>
                <p>Test if your API is accessible:</p>
                <button type="button" class="button" id="test-api">Test API Connection</button>
                <div id="api-test-result" style="margin-top: 10px;"></div>
                
                <hr>
                <h2>Cache Management</h2>
                <p>Clear cached property data to force a fresh fetch from the API:</p>
                <button type="button" class="button" id="clear-cache">Clear Cache</button>
                <div id="cache-result" style="margin-top: 10px;"></div>
            <?php endif; ?>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#test-api').on('click', function() {
                var $result = $('#api-test-result');
                $result.html('<span class="spinner is-active"></span> Testing...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'appfolio_test_api',
                        nonce: '<?php echo wp_create_nonce('appfolio_test_api'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<div class="notice notice-success"><p>✓ API is accessible! Found ' + response.data.count + ' properties.</p></div>');
                        } else {
                            $result.html('<div class="notice notice-error"><p>✗ Error: ' + response.data + '</p></div>');
                        }
                    },
                    error: function() {
                        $result.html('<div class="notice notice-error"><p>✗ Failed to connect to API.</p></div>');
                    }
                });
            });
            
            $('#clear-cache').on('click', function() {
                var $result = $('#cache-result');
                $result.html('<span class="spinner is-active"></span> Clearing cache...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'appfolio_clear_cache',
                        nonce: '<?php echo wp_create_nonce('appfolio_clear_cache'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<div class="notice notice-success"><p>✓ Cache cleared successfully!</p></div>');
                        } else {
                            $result.html('<div class="notice notice-error"><p>✗ Error: ' + response.data + '</p></div>');
                        }
                    },
                    error: function() {
                        $result.html('<div class="notice notice-error"><p>✗ Failed to clear cache.</p></div>');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_style('appfolio-properties', plugin_dir_url(__FILE__) . 'assets/style.css', array(), '2.0.0');
        wp_enqueue_script('appfolio-properties', plugin_dir_url(__FILE__) . 'assets/script.js', array('jquery'), '2.0.0', true);
        
        wp_localize_script('appfolio-properties', 'appfolio_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appfolio_nonce')
        ));
    }
    
    /**
     * AJAX handler to get properties from API
     */
    public function ajax_get_properties() {
        check_ajax_referer('appfolio_nonce', 'nonce');
        
        $api_url = get_option('appfolio_api_url', '');
        
        if (empty($api_url)) {
            wp_send_json_error('API URL not configured. Please set it in Settings → AppFolio API.');
            return;
        }
        
        // Get filter parameters
        $filters = array();
        if (isset($_POST['min_price']) && !empty($_POST['min_price'])) {
            $filters['min_price'] = intval($_POST['min_price']);
        }
        if (isset($_POST['max_price']) && !empty($_POST['max_price'])) {
            $filters['max_price'] = intval($_POST['max_price']);
        }
        if (isset($_POST['bedrooms']) && !empty($_POST['bedrooms'])) {
            $filters['bedrooms'] = intval($_POST['bedrooms']);
        }
        if (isset($_POST['bathrooms']) && !empty($_POST['bathrooms'])) {
            $filters['bathrooms'] = floatval($_POST['bathrooms']);
        }
        if (isset($_POST['search']) && !empty($_POST['search'])) {
            $filters['search'] = sanitize_text_field($_POST['search']);
        }
        if (isset($_POST['limit']) && !empty($_POST['limit'])) {
            $filters['limit'] = intval($_POST['limit']);
        }
        
        // Create cache key based on filters
        $cache_key = 'appfolio_properties_' . md5(serialize($filters));
        
        // Try to get from cache first
        $cached_data = get_transient($cache_key);
        
        if ($cached_data !== false) {
            // Return cached data
            wp_send_json_success($cached_data);
            return;
        }
        
        // Build API URL
        $api_endpoint = trailingslashit($api_url) . 'api/properties';
        if (!empty($filters)) {
            $api_endpoint .= '?' . http_build_query($filters);
        }
        
        // Make API request
        $response = wp_remote_get($api_endpoint, array(
            'timeout' => 30,
            'headers' => array(
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error('Failed to connect to API: ' . $response->get_error_message());
            return;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            wp_send_json_error('API returned error code: ' . $status_code);
            return;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['success'])) {
            wp_send_json_error('Invalid API response format');
            return;
        }
        
        if (!$data['success']) {
            wp_send_json_error('API request failed');
            return;
        }
        
        // Cache the data for 15 minutes (900 seconds)
        // You can adjust this based on how often your Python scraper updates
        set_transient($cache_key, $data['data'], 15 * MINUTE_IN_SECONDS);
        
        // Return properties
        wp_send_json_success($data['data']);
    }
    
    /**
     * Test API connection
     */
    public function ajax_test_api() {
        check_ajax_referer('appfolio_test_api', 'nonce');
        
        $api_url = get_option('appfolio_api_url', '');
        
        if (empty($api_url)) {
            wp_send_json_error('API URL not configured');
            return;
        }
        
        $api_endpoint = trailingslashit($api_url) . 'api/properties';
        
        $response = wp_remote_get($api_endpoint, array(
            'timeout' => 10,
            'headers' => array(
                'Accept' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
            return;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['success'])) {
            wp_send_json_error('Invalid API response');
            return;
        }
        
        wp_send_json_success(array('count' => isset($data['count']) ? $data['count'] : 0));
    }
    
    /**
     * Clear cache
     */
    public function ajax_clear_cache() {
        check_ajax_referer('appfolio_clear_cache', 'nonce');
        
        // Delete all transient cache entries
        global $wpdb;
        $deleted = $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_appfolio_properties_%' OR option_name LIKE '_transient_timeout_appfolio_properties_%'"
        );
        
        if ($deleted !== false) {
            wp_send_json_success(array('message' => 'Cache cleared successfully', 'count' => $deleted));
        } else {
            wp_send_json_error('Failed to clear cache');
        }
    }
    
    /**
     * Properties shortcode
     */
    public function properties_shortcode($atts) {
        $atts = shortcode_atts(array(
            'show_filters' => 'true',
            'min_price' => '',
            'max_price' => '',
            'bedrooms' => '',
            'bathrooms' => '',
            'search' => '',
            'limit' => ''
        ), $atts);
        
        ob_start();
        ?>
        <div id="appfolio-properties-container" 
             data-min-price="<?php echo esc_attr($atts['min_price']); ?>"
             data-max-price="<?php echo esc_attr($atts['max_price']); ?>"
             data-bedrooms="<?php echo esc_attr($atts['bedrooms']); ?>"
             data-bathrooms="<?php echo esc_attr($atts['bathrooms']); ?>"
             data-search="<?php echo esc_attr($atts['search']); ?>"
             data-limit="<?php echo esc_attr($atts['limit']); ?>">
            
            <?php if ($atts['show_filters'] === 'true'): ?>
            <div class="property-filters">
                <div class="filter-group">
                    <label for="price-filter">Price Range:</label>
                    <select id="price-filter">
                        <option value="">All Prices</option>
                        <option value="0-1000">Under $1,000</option>
                        <option value="1000-1500">$1,000 - $1,500</option>
                        <option value="1500-2000">$1,500 - $2,000</option>
                        <option value="2000+">$2,000+</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="bedrooms-filter">Bedrooms:</label>
                    <select id="bedrooms-filter">
                        <option value="">Any</option>
                        <option value="1">1+</option>
                        <option value="2">2+</option>
                        <option value="3">3+</option>
                        <option value="4">4+</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="search-filter">Search:</label>
                    <input type="text" id="search-filter" placeholder="Search by address or description...">
                </div>
            </div>
            <?php endif; ?>
            
            <div id="properties-loading" class="loading-spinner">
                <div class="spinner"></div>
                <p>Loading properties...</p>
            </div>
            
            <div id="properties-grid" class="properties-grid">
                <!-- Properties will be loaded here via AJAX -->
            </div>
            
            <div id="no-properties" class="no-properties" style="display: none;">
                <p>No properties found matching your criteria.</p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new AppFolioPropertyListings();
