<?php
/**
 * Plugin Name: AppFolio Property Listings Demo
 * Description: Displays property listings scraped from AppFolio for Farmers Athens
 * Version: 1.0.0
 * Author: Nemanja Tanaskovic
 * Plugin URI: https://farmersathens.com
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AppFolioPropertyListings {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_get_properties', array($this, 'ajax_get_properties'));
        add_action('wp_ajax_nopriv_get_properties', array($this, 'ajax_get_properties'));
        add_shortcode('appfolio_properties', array($this, 'properties_shortcode'));
    }
    
    public function init() {
        // Register custom post type for properties
        register_post_type('appfolio_property', array(
            'labels' => array(
                'name' => 'Properties',
                'singular_name' => 'Property',
                'add_new' => 'Add New Property',
                'add_new_item' => 'Add New Property',
                'edit_item' => 'Edit Property',
                'new_item' => 'New Property',
                'view_item' => 'View Property',
                'search_items' => 'Search Properties',
                'not_found' => 'No properties found',
                'not_found_in_trash' => 'No properties found in trash'
            ),
            'public' => true,
            'has_archive' => true,
            'supports' => array('title', 'editor', 'thumbnail', 'custom-fields'),
            'menu_icon' => 'dashicons-building',
            'show_in_rest' => true
        ));
        
        // Add custom fields
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'property_details',
            'Property Details',
            array($this, 'property_details_callback'),
            'appfolio_property',
            'normal',
            'high'
        );
    }
    
    public function property_details_callback($post) {
        wp_nonce_field('property_details_nonce', 'property_details_nonce');
        
        $price = get_post_meta($post->ID, '_property_price', true);
        $address = get_post_meta($post->ID, '_property_address', true);
        $bedrooms = get_post_meta($post->ID, '_property_bedrooms', true);
        $bathrooms = get_post_meta($post->ID, '_property_bathrooms', true);
        $square_feet = get_post_meta($post->ID, '_property_square_feet', true);
        $original_url = get_post_meta($post->ID, '_property_original_url', true);
        $images = get_post_meta($post->ID, '_property_images', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th><label for="property_price">Price</label></th>
                <td><input type="text" id="property_price" name="property_price" value="<?php echo esc_attr($price); ?>" /></td>
            </tr>
            <tr>
                <th><label for="property_address">Address</label></th>
                <td><input type="text" id="property_address" name="property_address" value="<?php echo esc_attr($address); ?>" /></td>
            </tr>
            <tr>
                <th><label for="property_bedrooms">Bedrooms</label></th>
                <td><input type="number" id="property_bedrooms" name="property_bedrooms" value="<?php echo esc_attr($bedrooms); ?>" /></td>
            </tr>
            <tr>
                <th><label for="property_bathrooms">Bathrooms</label></th>
                <td><input type="number" id="property_bathrooms" name="property_bathrooms" value="<?php echo esc_attr($bathrooms); ?>" step="0.5" /></td>
            </tr>
            <tr>
                <th><label for="property_square_feet">Square Feet</label></th>
                <td><input type="number" id="property_square_feet" name="property_square_feet" value="<?php echo esc_attr($square_feet); ?>" /></td>
            </tr>
            <tr>
                <th><label for="property_original_url">Original URL</label></th>
                <td><input type="url" id="property_original_url" name="property_original_url" value="<?php echo esc_attr($original_url); ?>" /></td>
            </tr>
            <tr>
                <th><label for="property_images">Images (one per line)</label></th>
                <td><textarea id="property_images" name="property_images" rows="5" cols="50"><?php echo esc_textarea($images); ?></textarea></td>
            </tr>
        </table>
        <?php
    }
    
    public function save_meta_boxes($post_id) {
        if (!isset($_POST['property_details_nonce']) || !wp_verify_nonce($_POST['property_details_nonce'], 'property_details_nonce')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $fields = array('property_price', 'property_address', 'property_bedrooms', 'property_bathrooms', 'property_square_feet', 'property_original_url', 'property_images');
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style('appfolio-properties', plugin_dir_url(__FILE__) . 'assets/style.css', array(), '1.0.0');
        wp_enqueue_script('appfolio-properties', plugin_dir_url(__FILE__) . 'assets/script.js', array('jquery'), '1.0.0', true);
        
        wp_localize_script('appfolio-properties', 'appfolio_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appfolio_nonce')
        ));
    }
    
    public function ajax_get_properties() {
        check_ajax_referer('appfolio_nonce', 'nonce');
        
        $args = array(
            'post_type' => 'appfolio_property',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => '_property_price',
                    'compare' => 'EXISTS'
                )
            )
        );
        
        $properties = get_posts($args);
        $formatted_properties = array();
        
        foreach ($properties as $property) {
            $images = get_post_meta($property->ID, '_property_images', true);
            $image_array = $images ? explode("\n", $images) : array();
            
            $formatted_properties[] = array(
                'id' => $property->ID,
                'title' => $property->post_title,
                'content' => $property->post_content,
                'price' => get_post_meta($property->ID, '_property_price', true),
                'address' => get_post_meta($property->ID, '_property_address', true),
                'bedrooms' => get_post_meta($property->ID, '_property_bedrooms', true),
                'bathrooms' => get_post_meta($property->ID, '_property_bathrooms', true),
                'square_feet' => get_post_meta($property->ID, '_property_square_feet', true),
                'original_url' => get_post_meta($property->ID, '_property_original_url', true),
                'images' => array_filter($image_array),
                'featured_image' => get_the_post_thumbnail_url($property->ID, 'large')
            );
        }
        
        wp_send_json_success($formatted_properties);
    }
    
    public function properties_shortcode($atts) {
        $atts = shortcode_atts(array(
            'limit' => 12,
            'show_filters' => 'true'
        ), $atts);
        
        ob_start();
        ?>
        <div id="appfolio-properties-container">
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

// Activation hook
register_activation_hook(__FILE__, function() {
    // Flush rewrite rules
    flush_rewrite_rules();
});

// Deactivation hook
register_deactivation_hook(__FILE__, function() {
    // Flush rewrite rules
    flush_rewrite_rules();
});
