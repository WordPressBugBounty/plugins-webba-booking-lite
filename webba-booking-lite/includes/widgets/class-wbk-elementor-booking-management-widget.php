<?php
if (!defined('ABSPATH')) {
    exit();
}

/**
 * Elementor widget for the booking management dashboard.
 */
class WBK_Elementor_Booking_Management_Widget extends WBK_Elementor_Booking_Form_Widget
{
    /**
     * Returns internal widget name.
     *
     * @return string
     */
    public function get_name()
    {
        return 'wbk_booking_management';
    }

    /**
     * Returns widget title.
     *
     * @return string
     */
    public function get_title()
    {
        return __('Webba Booking Management', 'webba-booking-lite');
    }

    /**
     * Returns widget icon.
     *
     * @return string
     */
    public function get_icon()
    {
        return 'eicon-table';
    }

    /**
     * Returns widget categories.
     *
     * @return array
     */
    public function get_categories()
    {
        return ['general'];
    }

    /**
     * Returns the wrapper class that receives appearance variables.
     *
     * @return string
     */
    protected function get_form_scope_class(): string
    {
        return 'wbk_elementor_booking_management_scope';
    }

    /**
     * Returns the element that receives the form shadow control.
     *
     * @return string
     */
    protected function get_shadow_target_class(): string
    {
        return 'wbk_booking_management';
    }

    /**
     * Registers appearance controls.
     *
     * @return void
     */
    protected function register_controls()
    {
        $this->register_appearance_style_controls([]);
    }

    /**
     * Renders the booking management dashboard.
     *
     * @return void
     */
    protected function render()
    {
        if (class_exists('WBK_Gutenberg_Booking_Management_Block')) {
            WBK_Gutenberg_Booking_Management_Block::enqueue_frontend_assets();
        }

        echo '<div class="' . esc_attr($this->get_form_scope_class()) . '">';

        if (class_exists('WBK_Renderer')) {
            echo WBK_Renderer::load_template('frontend_v6/booking_management', [], false);
        }

        echo '</div>';
    }
}
