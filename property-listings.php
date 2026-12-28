<?php
/*
Plugin Name: Property Listings Plugin
Description: Property listings, member directory and awards nominations with MySQL storage.
Version: 2.0.0
Author: Izuchukwu Philip
*/
if (!defined('ABSPATH')) exit;

register_activation_hook(__FILE__, function () {
    global $wpdb;
    $table = $wpdb->prefix . 'awards_nominations';
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nominee_name VARCHAR(190) NOT NULL,
        category VARCHAR(190) NOT NULL,
        email VARCHAR(190) NOT NULL,
        reason TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) $charset;";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
});

add_action('init', function () {
    register_post_type('property', [
        'label' => 'Properties',
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-building',
        'supports' => ['title','editor','thumbnail','excerpt'],
        'rewrite' => ['slug' => 'properties'],
    ]);
    register_post_type('member', [
        'label' => 'Members',
        'public' => true,
        'has_archive' => true,
        'menu_icon' => 'dashicons-groups',
        'supports' => ['title','editor','thumbnail'],
        'rewrite' => ['slug' => 'members'],
    ]);
    register_taxonomy('property_type', 'property', [
        'label' => 'Property Types',
        'public' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'property-type'],
    ]);
});

add_shortcode('property_listings', function () {
    $type = isset($_GET['property_type']) ? sanitize_text_field(wp_unslash($_GET['property_type'])) : '';
    $args = ['post_type'=>'property','posts_per_page'=>12];
    if ($type) $args['tax_query'] = [['taxonomy'=>'property_type','field'=>'slug','terms'=>$type]];
    $q = new WP_Query($args);
    ob_start();
    echo '<form method="get"><select name="property_type"><option value="">All Types</option>';
    foreach (get_terms(['taxonomy'=>'property_type','hide_empty'=>false]) as $t) {
        echo '<option value="'.esc_attr($t->slug).'" '.selected($type,$t->slug,false).'>'.esc_html($t->name).'</option>';
    }
    echo '</select><button type="submit">Filter</button></form><div class="property-grid">';
    if ($q->have_posts()) while ($q->have_posts()) { $q->the_post();
        echo '<article class="property-card">';
        if (has_post_thumbnail()) the_post_thumbnail('medium');
        echo '<h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3>';
        echo '<p>'.esc_html(get_the_excerpt()).'</p></article>';
    } else echo '<p>No properties found.</p>';
    echo '</div>';
    wp_reset_postdata();
    return ob_get_clean();
});

add_shortcode('member_directory', function () {
    $q = new WP_Query(['post_type'=>'member','posts_per_page'=>24]);
    ob_start(); echo '<div class="member-grid">';
    if ($q->have_posts()) while ($q->have_posts()) { $q->the_post();
        echo '<article class="member-card">';
        if (has_post_thumbnail()) the_post_thumbnail('thumbnail');
        echo '<h3>'.esc_html(get_the_title()).'</h3><div>'.wp_kses_post(get_the_content()).'</div></article>';
    } else echo '<p>No members found.</p>';
    echo '</div>'; wp_reset_postdata();
    return ob_get_clean();
});

add_shortcode('awards_nomination_form', function () {
    $msg = '';
    if (isset($_POST['submit_nomination'])) {
        if (!isset($_POST['nomination_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nomination_nonce'])), 'submit_nomination')) {
            $msg = '<p>Security check failed.</p>';
        } else {
            global $wpdb;
            $wpdb->insert($wpdb->prefix.'awards_nominations', [
                'nominee_name'=>sanitize_text_field(wp_unslash($_POST['nominee_name'] ?? '')),
                'category'=>sanitize_text_field(wp_unslash($_POST['category'] ?? '')),
                'email'=>sanitize_email(wp_unslash($_POST['email'] ?? '')),
                'reason'=>sanitize_textarea_field(wp_unslash($_POST['reason'] ?? '')),
            ]);
            $msg = '<p>Nomination submitted successfully.</p>';
        }
    }
    ob_start(); echo $msg; ?>
    <form method="post">
        <?php wp_nonce_field('submit_nomination','nomination_nonce'); ?>
        <p><input name="nominee_name" placeholder="Nominee name" required></p>
        <p><input name="category" placeholder="Category" required></p>
        <p><input type="email" name="email" placeholder="Your email" required></p>
        <p><textarea name="reason" placeholder="Reason" required></textarea></p>
        <button name="submit_nomination" type="submit">Submit Nomination</button>
    </form>
    <?php return ob_get_clean();
});

add_action('admin_menu', function () {
    add_menu_page('Nominations','Nominations','manage_options','awards-nominations','plp_nominations_page','dashicons-awards');
});
function plp_nominations_page() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}awards_nominations ORDER BY created_at DESC");
    echo '<div class="wrap"><h1>Awards Nominations</h1><table class="widefat"><tr><th>Name</th><th>Category</th><th>Email</th><th>Reason</th><th>Date</th></tr>';
    foreach ($rows as $r) echo '<tr><td>'.esc_html($r->nominee_name).'</td><td>'.esc_html($r->category).'</td><td>'.esc_html($r->email).'</td><td>'.esc_html($r->reason).'</td><td>'.esc_html($r->created_at).'</td></tr>';
    echo '</table></div>';
}

add_action('wp_enqueue_scripts', function () {
    wp_register_style('plp-style', false);
    wp_enqueue_style('plp-style');
    wp_add_inline_style('plp-style', '.property-grid,.member-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px}.property-card,.member-card{border:1px solid #ddd;padding:16px;border-radius:10px}.property-card img{width:100%;height:auto}');
});
