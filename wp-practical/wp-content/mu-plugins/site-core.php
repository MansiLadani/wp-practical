<?php
/**
 * Plugin Name: Site Core (Portfolio + Featured Posts + Woo Fields)
 * Description: Portfolio CPT with meta, featured posts-only on blog home, and WooCommerce product custom fields.
 * Version: 1.0.0
 * Author: You
 */

if (!defined('ABSPATH')) exit;

add_action('init', function () {
    $labels = [
        'name'                  => 'Portfolios',
        'singular_name'         => 'Portfolio',
        'menu_name'             => 'Portfolio',
        'name_admin_bar'        => 'Portfolio',
        'add_new'               => 'Add New',
        'add_new_item'          => 'Add New Portfolio',
        'new_item'              => 'New Portfolio',
        'edit_item'             => 'Edit Portfolio',
        'view_item'             => 'View Portfolio',
        'all_items'             => 'All Portfolios',
        'search_items'          => 'Search Portfolios',
        'parent_item_colon'     => 'Parent Portfolios:',
        'not_found'             => 'No portfolios found.',
        'not_found_in_trash'    => 'No portfolios found in Trash.',
        'archives'              => 'Portfolio Archives'
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_rest'       => true,
        'query_var'          => true,
        'rewrite'            => ['slug' => 'portfolio'],
        'capability_type'    => 'post',
        'has_archive'        => true,           // /portfolio/
        'hierarchical'       => false,
        'menu_position'      => 6,
        'menu_icon'          => 'dashicons-portfolio',
        'supports'           => ['title','editor','thumbnail','excerpt','revisions'],
        // Optional GraphQL (plus point)
        'show_in_graphql'    => true,
        'graphql_single_name'=> 'Portfolio',
        'graphql_plural_name'=> 'Portfolios',
    ];
    register_post_type('portfolio', $args);
});

/**
 * 2) Portfolio Meta: Project URL, Client Name, Project Date
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'portfolio_details_box',
        'Project Details',
        function ($post) {
            wp_nonce_field('save_portfolio_details', 'portfolio_details_nonce');
            $project_url  = get_post_meta($post->ID, '_project_url', true);
            $client_name  = get_post_meta($post->ID, '_client_name', true);
            $project_date = get_post_meta($post->ID, '_project_date', true); ?>
            <p>
                <label for="project_url"><strong>Project URL</strong></label><br>
                <input type="url" id="project_url" name="project_url" value="<?php echo esc_attr($project_url); ?>" style="width:100%;" placeholder="https://example.com">
            </p>
            <p>
                <label for="client_name"><strong>Client Name</strong></label><br>
                <input type="text" id="client_name" name="client_name" value="<?php echo esc_attr($client_name); ?>" style="width:100%;">
            </p>
            <p>
                <label for="project_date"><strong>Project Date</strong></label><br>
                <input type="date" id="project_date" name="project_date" value="<?php echo esc_attr($project_date); ?>">
            </p>
        <?php },
        'portfolio',
        'normal',
        'high'
    );
});

add_action('save_post_portfolio', function ($post_id) {
    if (!isset($_POST['portfolio_details_nonce']) || !wp_verify_nonce($_POST['portfolio_details_nonce'], 'save_portfolio_details')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    update_post_meta($post_id, '_project_url',  isset($_POST['project_url'])  ? esc_url_raw($_POST['project_url']) : '');
    update_post_meta($post_id, '_client_name',  isset($_POST['client_name'])  ? sanitize_text_field($_POST['client_name']) : '');
    update_post_meta($post_id, '_project_date', isset($_POST['project_date']) ? sanitize_text_field($_POST['project_date']) : '');
});

/**
 * Helper: append Portfolio meta under content on single portfolio pages.
 */
add_filter('the_content', function ($content) {
    if (is_singular('portfolio') && in_the_loop() && is_main_query()) {
        $id     = get_the_ID();
        $url    = get_post_meta($id, '_project_url', true);
        $client = get_post_meta($id, '_client_name', true);
        $date   = get_post_meta($id, '_project_date', true);

        if ($url || $client || $date) {
            $out  = '<div class="portfolio-meta" style="margin-top:20px">';
            $out .= '<h3>Project Details</h3><ul>';
            if ($url)    $out .= '<li><strong>Project URL:</strong> <a href="'.esc_url($url).'" target="_blank" rel="noopener">'.esc_html($url).'</a></li>';
            if ($client) $out .= '<li><strong>Client Name:</strong> '.esc_html($client).'</li>';
            if ($date)   $out .= '<li><strong>Project Date:</strong> '.esc_html($date).'</li>';
            $out .= '</ul></div>';
            $content .= $out;
        }
    }
    return $content;
});

/**
 * 3) Featured Posts: checkbox on Posts and show-only-featured on blog Home
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'feature_post_box',
        'Home Feature',
        function ($post) {
            wp_nonce_field('save_feature_post', 'feature_post_nonce');
            $val = get_post_meta($post->ID, '_is_featured', true); ?>
            <label><input type="checkbox" name="is_featured" value="1" <?php checked($val, '1'); ?>> Mark as featured (show on Home)</label>
        <?php },
        'post',
        'side',
        'high'
    );
});

add_action('save_post_post', function ($post_id) {
    if (!isset($_POST['feature_post_nonce']) || !wp_verify_nonce($_POST['feature_post_nonce'], 'save_feature_post')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $is_featured = isset($_POST['is_featured']) ? '1' : '';
    if ($is_featured) update_post_meta($post_id, '_is_featured', '1');
    else delete_post_meta($post_id, '_is_featured');
});

// Filter the main blog index (is_home) to only show featured posts
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query()) return;
    if ($q->is_home()) {
        $q->set('meta_query', [[ 'key' => '_is_featured', 'value' => '1' ]]);
    }
});

/**
 * 4) WooCommerce custom fields: Installation Required + Warranty Period
 */
add_action('woocommerce_product_options_general_product_data', function () {
    echo '<div class="options_group">';

    woocommerce_wp_checkbox([
        'id'          => '_installation_required',
        'label'       => 'Installation Required',
        'description' => 'Check if installation service is required',
    ]);

    woocommerce_wp_select([
        'id'          => '_warranty_period',
        'label'       => 'Warranty Period',
        'options'     => [
            ''         => 'Select warranty',
            '6 months' => '6 months',
            '1 year'   => '1 year',
            '2 years'  => '2 years',
        ],
        'desc_tip'    => true,
        'description' => 'Choose the warranty period',
    ]);

    echo '</div>';
});

add_action('woocommerce_process_product_meta', function ($post_id) {
    update_post_meta($post_id, '_installation_required', isset($_POST['_installation_required']) ? 'yes' : 'no');
    update_post_meta($post_id, '_warranty_period', isset($_POST['_warranty_period']) ? sanitize_text_field(wp_unslash($_POST['_warranty_period'])) : '');
});

// Show on single product page
add_action('woocommerce_single_product_summary', function () {
    global $product; if (!$product instanceof WC_Product) return;
    $install  = get_post_meta($product->get_id(), '_installation_required', true);
    $warranty = get_post_meta($product->get_id(), '_warranty_period', true);
    if ($install !== 'yes' && empty($warranty)) return;

    echo '<div class="product-additional-info" style="margin-top:15px;">';
    echo '<h4>Product Details</h4><ul>';
    if ($install === 'yes') echo '<li>Installation Required: Yes</li>';
    if ($warranty) echo '<li>Warranty Period: ' . esc_html($warranty) . '</li>';
    echo '</ul></div>';
}, 25);


// Display Portfolio meta under the content on single portfolio pages
add_filter('the_content', function($content){
    if (is_singular('portfolio') && in_the_loop() && is_main_query()) {
        $id    = get_the_ID();
        $url   = get_post_meta($id, '_project_url', true);
        $client= get_post_meta($id, '_client_name', true);
        $date  = get_post_meta($id, '_project_date', true);

        $out = '';
        if ($url || $client || $date) {
            $out .= '<div class="portfolio-meta" style="margin-top:20px">';
            $out .= '<h3>Project Details</h3><ul>';
            if ($url)    $out .= '<li><strong>Project URL:</strong> <a href="'.esc_url($url).'" target="_blank" rel="noopener">'.esc_html($url).'</a></li>';
            if ($client) $out .= '<li><strong>Client Name:</strong> '.esc_html($client).'</li>';
            if ($date)   $out .= '<li><strong>Project Date:</strong> '.esc_html($date).'</li>';
            $out .= '</ul></div>';
        }
        return $content . $out;
    }
    return $content;
});