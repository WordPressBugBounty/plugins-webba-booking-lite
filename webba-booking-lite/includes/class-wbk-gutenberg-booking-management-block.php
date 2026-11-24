<?php
if (!defined('ABSPATH')) {
    exit();
}

/**
 * Server render for the Webba booking management Gutenberg block.
 */
class WBK_Gutenberg_Booking_Management_Block
{
    /**
     * Renders the booking management dashboard.
     *
     * @param array    $attributes Block attributes.
     * @param string   $content    Inner blocks content.
     * @param WP_Block $block      Block instance.
     *
     * @return string
     */
    public static function render($attributes, $content, $block)
    {
        self::enqueue_frontend_assets();

        $appearance_attributes = is_array($attributes) ? $attributes : [];
        $inline_style = class_exists('WBK_Gutenberg_Booking_Form_Block')
            ? WBK_Gutenberg_Booking_Form_Block::build_appearance_inline_style($appearance_attributes)
            : '';
        $style_attr = $inline_style === '' ? '' : ' style="' . esc_attr($inline_style) . '"';

        $html = '<div class="wbk_booking_management_scope"' . $style_attr . '>';
        if (class_exists('WBK_Renderer')) {
            $html .= WBK_Renderer::load_template('frontend_v6/booking_management', [], false);
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Registers and enqueues the booking management frontend bundle.
     *
     * @return void
     */
    public static function enqueue_frontend_assets()
    {
        if (!function_exists('wbk_get_react_booking_management_asset_version')) {
            return;
        }

        $version = wbk_get_react_booking_management_asset_version();

        if (!wp_script_is('wbk-booking-management-script', 'registered')) {
            wp_register_script(
                'wbk-booking-management-script',
                WP_WEBBA_BOOKING__PLUGIN_URL . '/build/booking-management/index.js',
                ['wp-element', 'wp-api-fetch', 'wp-data', 'wp-i18n', 'editor', 'wp-tinymce'],
                $version,
                true
            );
        }

        if (!wp_style_is('wbk-booking-management-style', 'registered')) {
            wp_register_style(
                'wbk-booking-management-style',
                WP_WEBBA_BOOKING__PLUGIN_URL . '/build/booking-management/index.css',
                [],
                $version
            );
        }

        wp_enqueue_style('editor-buttons');
        wp_enqueue_media();
        wp_enqueue_style('wbk-booking-management-style');
        wp_enqueue_script('wbk-booking-management-script');
    }

    /**
     * Whether the current page content includes the management shortcode or a builder widget.
     *
     * @return bool
     */
    public static function page_uses_booking_management()
    {
        $post_id = get_the_ID();
        if (!$post_id) {
            return false;
        }

        $post = get_post($post_id);
        if (!$post) {
            return false;
        }

        $content = (string) $post->post_content;
        if (
            stripos($content, '[webba_booking_management') !== false ||
            strpos($content, 'webba-booking/booking-management') !== false ||
            strpos($content, 'webba/booking-management') !== false
        ) {
            return true;
        }

        $elementor_data = get_post_meta($post_id, '_elementor_data', true);
        if (
            is_string($elementor_data) &&
            strpos($elementor_data, 'wbk_booking_management') !== false
        ) {
            return true;
        }

        return false;
    }
}
