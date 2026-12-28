<?php
/**
 * Plugin Name: Property Listings
 * Description: Custom plugin for managing and displaying property listings.
 * Version: 1.0.0
 * Author: Izu Philip
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'pl_register_property_post_type');

function pl_register_property_post_type() {
    register_post_type('property', [
        'labels' => [
            'name' => 'Properties',
            'singular_name' => 'Property',
            'add_new_item' => 'Add New Property',
            'edit_item' => 'Edit Property',
        ],
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-building',
        'supports' => ['title', 'editor', 'thumbnail'],
        'rewrite' => ['slug' => 'properties'],
    ]);
}

add_action('add_meta_boxes', 'pl_add_property_meta_box');

function pl_add_property_meta_box() {
    add_meta_box(
        'pl_property_details',
        'Property Details',
        'pl_render_property_meta_box',
        'property',
        'normal',
        'high'
    );
}

function pl_render_property_meta_box($post) {
    wp_nonce_field('pl_save_property', 'pl_property_nonce');

    $price = get_post_meta($post->ID, '_pl_price', true);
    $location = get_post_meta($post->ID, '_pl_location', true);
    $bedrooms = get_post_meta($post->ID, '_pl_bedrooms', true);

    ?>
    <p>
        <label for="pl_price">Price</label><br>
        <input type="number" id="pl_price" name="pl_price" value="<?php echo esc_attr($price); ?>">
    </p>
    <p>
        <label for="pl_location">Location</label><br>
        <input type="text" id="pl_location" name="pl_location" value="<?php echo esc_attr($location); ?>">
    </p>
    <p>
        <label for="pl_bedrooms">Bedrooms</label><br>
        <input type="number" id="pl_bedrooms" name="pl_bedrooms" value="<?php echo esc_attr($bedrooms); ?>">
    </p>
    <?php
}

add_action('save_post_property', 'pl_save_property_details');

function pl_save_property_details($post_id) {
    if (!isset($_POST['pl_property_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pl_property_nonce'])), 'pl_save_property')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['pl_price'])) {
        update_post_meta($post_id, '_pl_price', absint($_POST['pl_price']));
    }

    if (isset($_POST['pl_location'])) {
        update_post_meta($post_id, '_pl_location', sanitize_text_field(wp_unslash($_POST['pl_location'])));
    }

    if (isset($_POST['pl_bedrooms'])) {
        update_post_meta($post_id, '_pl_bedrooms', absint($_POST['pl_bedrooms']));
    }
}

add_shortcode('property_listings', 'pl_property_listings_shortcode');

function pl_property_listings_shortcode($atts) {
    $atts = shortcode_atts(['posts_per_page' => 6], $atts);

    $query = new WP_Query([
        'post_type' => 'property',
        'posts_per_page' => absint($atts['posts_per_page']),
        'post_status' => 'publish',
    ]);

    if (!$query->have_posts()) {
        return '<p>No properties found.</p>';
    }

    ob_start();

    echo '<div class="property-listings">';

    while ($query->have_posts()) {
        $query->the_post();

        $price = get_post_meta(get_the_ID(), '_pl_price', true);
        $location = get_post_meta(get_the_ID(), '_pl_location', true);
        $bedrooms = get_post_meta(get_the_ID(), '_pl_bedrooms', true);

        echo '<article class="property-card">';
        echo '<h3><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h3>';
        echo '<p>Location: ' . esc_html($location) . '</p>';
        echo '<p>Bedrooms: ' . esc_html($bedrooms) . '</p>';
        echo '<p>Price: ' . esc_html(number_format_i18n($price)) . '</p>';
        echo '</article>';
    }

    echo '</div>';

    wp_reset_postdata();

    return ob_get_clean();
}


add_filter('the_content', 'pl_display_property_details');

function pl_display_property_details($content) {
    if (!is_singular('property') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $price = get_post_meta(get_the_ID(), '_pl_price', true);
    $location = get_post_meta(get_the_ID(), '_pl_location', true);
    $bedrooms = get_post_meta(get_the_ID(), '_pl_bedrooms', true);

    $details = '<div style="border:1px solid #ddd;border-radius:12px;padding:20px;margin:20px 0;background:#f9f9f9">';
    $details .= '<p style="font-size:28px;font-weight:bold;margin:0 0 10px">₦' . esc_html(number_format_i18n($price)) . '</p>';
    $details .= '<p style="margin:5px 0">📍 ' . esc_html($location) . '</p>';
    $details .= '<p style="margin:5px 0">🛏️ ' . esc_html($bedrooms) . ' Bedrooms</p>';
    $details .= '</div>';

    return $details . $content;
}
