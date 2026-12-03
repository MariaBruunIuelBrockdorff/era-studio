<?php
/**
 * Fallbacks for the old Flatsome page-builder shortcodes, so existing pages
 * (Om, Levering, Pleje, Kontakt …) render as clean content in the new design.
 */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    if (shortcode_exists('section') && defined('UX_BUILDER_VERSION')) return; // Flatsome active

    $wrap = function ($class) {
        return function ($atts, $content = '') use ($class) {
            return '<div class="' . $class . '">' . do_shortcode(shortcode_unautop(trim($content))) . '</div>';
        };
    };
    add_shortcode('section', $wrap('ux-section'));
    add_shortcode('section_inner', $wrap('ux-section'));
    add_shortcode('row', $wrap('ux-row'));
    add_shortcode('row_inner', $wrap('ux-row'));
    add_shortcode('col', $wrap('ux-col'));
    add_shortcode('col_inner', $wrap('ux-col'));
    add_shortcode('ux_text', $wrap('ux-text'));
    add_shortcode('message_box', $wrap('ux-box'));
    add_shortcode('ux_slider', $wrap('ux-row'));
    add_shortcode('gap', fn() => '<div class="ux-gap"></div>');
    add_shortcode('divider', fn() => '<hr class="ux-divider">');
    add_shortcode('page_header', fn() => '');

    add_shortcode('ux_image', function ($a) {
        $a = shortcode_atts(['id' => 0, 'link' => '', 'image_size' => 'large'], $a);
        if (!$a['id']) return '';
        $img = wp_get_attachment_image((int) $a['id'], 'large', false, ['loading' => 'lazy']);
        return '<figure class="ux-image">' . ($a['link'] ? '<a href="' . esc_url($a['link']) . '">' . $img . '</a>' : $img) . '</figure>';
    });
    add_shortcode('ux_gallery', function ($a) {
        $ids = array_filter(array_map('intval', explode(',', $a['ids'] ?? '')));
        $out = '';
        foreach ($ids as $id) $out .= wp_get_attachment_image($id, 'large', false, ['loading' => 'lazy']);
        return $out ? '<div class="ux-gallery">' . $out . '</div>' : '';
    });
    add_shortcode('button', function ($a) {
        $a = shortcode_atts(['text' => '', 'link' => ''], $a);
        if (!$a['text']) return '';
        return '<p><a class="btn" href="' . esc_url($a['link'] ?: '#') . '">' . esc_html($a['text']) . '</a></p>';
    });
    add_shortcode('ux_products', function ($a) {
        $cat = $a['cat'] ?? '';
        return do_shortcode('[products limit="8" columns="4"' . ($cat ? ' category="' . esc_attr($cat) . '"' : '') . ']');
    });
    add_shortcode('ux_product_categories', fn() => '');
    add_shortcode('blog_posts', function () {
        $q = new WP_Query(['posts_per_page' => 3, 'ignore_sticky_posts' => true]);
        $out = '<div class="posts">';
        while ($q->have_posts()) {
            $q->the_post();
            $out .= '<a class="post" href="' . esc_url(get_permalink()) . '"><h3>' . esc_html(get_the_title()) . '</h3><span class="more">Læs mere</span></a>';
        }
        wp_reset_postdata();
        return $out . '</div>';
    });
}, 20);
