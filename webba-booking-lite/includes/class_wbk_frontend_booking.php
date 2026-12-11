<?php
// check if accessed directly

use WebbaBooking\Utilities\WBK_Options_Utils;

if (!defined('ABSPATH')) {
    exit();
}

class WBK_Frontend_Booking
{
    private $scenario;
    public function __construct()
    {
        // add shortcode
        add_shortcode('webba_booking', [$this, 'wbk_shc_webba_booking']);
        add_shortcode('webbabooking', [$this, 'wbk_shc_webbabooking']);

        add_shortcode('webba_email_landing', [
            $this,
            'wbk_email_landing_shortcode',
        ]);
        add_shortcode('webba_multi_service_booking', [
            $this,
            'wbk_shc_multi_service_booking',
        ]);
        // init scripts
        add_action('wp_enqueue_scripts', [$this, 'wp_enqueue_scripts']);
        // param process
        add_action('wp_loaded', [$this, 'param_processing']);

        add_shortcode('webba_user_dashboard', [
            $this,
            'wbk_user_dashboard_shortcode',
        ]);
        add_shortcode('webba_booking_management', [
            $this,
            'wbk_booking_management_shortcode',
        ]);
        add_shortcode('webba_gc', [$this, 'wbk_gift_card_shortcode']);
        add_filter('body_class', [$this, 'wbk_booking_management_body_class']);
        add_shortcode('webba_packages', [$this, 'wbk_packages_shortcode']);
    }

    // deprecated shortcodes
    public function wbk_email_landing_shortcode()
    {
        return do_shortcode('[webbabooking]');
    }

    public function wbk_shc_multi_service_booking($attr)
    {
        extract(
            shortcode_atts(
                [
                    'category' => '0',
                    'skip_services' => '0',
                    'category_list' => '0',
                ],
                $attr
            )
        );
        return do_shortcode('[webbabooking multiservice=yes]');
    }

    public function wbk_shc_webba_booking($attr)
    {
        extract(shortcode_atts(['service' => '0'], $attr));
        extract(shortcode_atts(['category' => '0'], $attr));
        extract(shortcode_atts(['category_list' => '0'], $attr));
        if ($service != '0') {
            return do_shortcode('[webbabooking service=' . $service . ']');
        }
        if ($category != '0') {
            return do_shortcode('[webbabooking category=' . $category . ']');
        }
        if ($category_list != '0') {
            return do_shortcode('[webbabooking category_list=yes]');
        }

        return do_shortcode('[webbabooking]');
    }

    public function render($template, $data)
    {
        return;
    }
    // end of deprecated shortcodes

    public function param_processing()
    {
        if (isset($_GET['error'])) {
            wp_redirect(get_permalink() . '?ggadd_cancelled=1');
            exit();
        }
        if (isset($_GET['ggeventadd'])) {
            $ggeventadd = $_GET['ggeventadd'];
            $ggeventadd = WBK_Validator::wbk_sanitize($ggeventadd);
            $appointment_ids = WBK_Model_Utils::get_booking_ids_by_group_token(
                $ggeventadd
            );
            if (count($appointment_ids) > 0) {
                if (!session_id()) {
                    session_start();
                }
                $_SESSION['wbk_ggeventaddtoken'] = $ggeventadd;
            }
        }
        if (isset($_GET['code'])) {
            if (!session_id()) {
                session_start();
            }
        }
        // process paypal payment result
        if (isset($_GET['pp_aprove'])) {
            if ($_GET['pp_aprove'] == 'true') {
                if (isset($_GET['paymentId']) && isset($_GET['PayerID'])) {
                    $paymentId = $_GET['paymentId'];
                    $PayerID = $_GET['PayerID'];
                    $paypal = new WBK_PayPal();
                    $booking_ids = WBK_Model_Utils::get_booking_ids_by_payment_id(
                        $paymentId
                    );
                    $init_result = $paypal->init(false, $booking_ids);
                    if ($init_result === false) {
                        wp_redirect(get_permalink() . '?paypal_status=2');
                        exit();
                    } else {
                        $execResult = $paypal->execute_payment(
                            $paymentId,
                            $PayerID
                        );
                        if ($execResult === false) {
                            wp_redirect(get_permalink() . '?paypal_status=3');
                            exit();
                        } else {
                            $pp_redirect_url = trim(
                                WBK_Options_Utils::get_paypal_redirect_url()
                            );
                            if ($pp_redirect_url != '') {
                                if (
                                    filter_var(
                                        $pp_redirect_url,
                                        FILTER_VALIDATE_URL
                                    ) !== false
                                ) {
                                }
                            }
                        }
                    }
                } else {
                    wp_redirect(get_permalink() . '?paypal_status=4');
                    exit();
                }
            } elseif ($_GET['pp_aprove'] == 'false') {
                if (isset($_GET['cancel_token'])) {
                    $cancel_token = $_GET['cancel_token'];
                    $cancel_token = str_replace('"', '', $cancel_token);
                    $cancel_token = str_replace('<', '', $cancel_token);
                    $cancel_token = str_replace('\'', '', $cancel_token);
                    $cancel_token = str_replace('>', '', $cancel_token);
                    $cancel_token = str_replace('/', '', $cancel_token);
                    $cancel_token = str_replace('\\', '', $cancel_token);
                    WBK_Model_Utils::clear_payment_id_by_token($cancel_token);
                    if (class_exists('WBK_Gift_Card')) {
                        WBK_Gift_Card::clear_pending_by_cancel_token(
                            $cancel_token
                        );
                    }
                    if (class_exists('WBK_Package_Processor')) {
                        WBK_Package_Processor::clear_pending_by_cancel_token(
                            $cancel_token
                        );
                    }
                }
                wp_redirect(get_permalink() . '?paypal_status=5');
                exit();
            }
        }

        if (isset($_GET['mollie_status']) && $_GET['mollie_status'] === 'return') {
            $payment_id = isset($_GET['paymentId'])
                ? sanitize_text_field(wp_unslash($_GET['paymentId']))
                : '';

            $landing_url = $this->get_request_url_without_params([
                'mollie_status',
                'paymentId',
            ]);

            if ($payment_id === '') {
                $this->set_mollie_payment_session('canceled');
                wp_redirect(add_query_arg('mollie_status', 'canceled', $landing_url));
                exit();
            }

            $mollie = new WBK_Mollie();
            $booking_ids = WBK_Model_Utils::get_booking_ids_by_payment_id($payment_id);
            $init_result = $mollie->init(false, $booking_ids);
            if ($init_result === false) {
                $this->set_mollie_payment_session('canceled');
                wp_redirect(add_query_arg('mollie_status', 'canceled', $landing_url));
                exit();
            }

            $status = $mollie->complete_if_paid($payment_id);
            if ($status === 'paid' || $status === 'pending') {
                $this->set_mollie_payment_session('paid', $payment_id);
                $is_gift_card_payment =
                    class_exists('WBK_Gift_Card') &&
                    WBK_Gift_Card::has_payment($payment_id);
                $is_package_payment =
                    class_exists('WBK_Customer_Package') &&
                    (WBK_Customer_Package::find_by_payment_ref($payment_id) ||
                        (class_exists('WBK_Package_Processor') &&
                            WBK_Package_Processor::get_pending_order($payment_id)));
                $custom_redirect = trim(WBK_Options_Utils::get_mollie_redirect_url());
                if (
                    !$is_gift_card_payment &&
                    !$is_package_payment &&
                    $status === 'paid' &&
                    $custom_redirect !== '' &&
                    filter_var($custom_redirect, FILTER_VALIDATE_URL) !== false
                ) {
                    wp_redirect($custom_redirect);
                    exit();
                }

                wp_redirect(
                    add_query_arg(
                        [
                            'mollie_status' => 'paid',
                            'paymentId' => $payment_id,
                        ],
                        $landing_url
                    )
                );
                exit();
            }

            $this->set_mollie_payment_session('canceled');
            wp_redirect(add_query_arg('mollie_status', 'canceled', $landing_url));
            exit();
        }

        // process stripe payment result
        if(isset($_GET['payment_intent']) && isset($_GET['redirect_status'])) {
            $payment_intent_id = $_GET['payment_intent'];
            $redirect_status = $_GET['redirect_status'];
            $failed_redirect_url = WBK_Options_Utils::get_stripe_redirect_url() . '?redirect_status=failed';

            if($redirect_status == 'succeeded') {
                $booking_ids = WBK_Model_Utils::get_booking_ids_by_payment_id($payment_intent_id);
                $payment_details = WBK_Price_Processor::get_payment_items_post_booked($booking_ids);

                if(empty($booking_ids)){
                    $package_pending = class_exists('WBK_Package_Processor')
                        ? WBK_Package_Processor::get_pending_order($payment_intent_id)
                        : null;
                    $existing_package = class_exists('WBK_Customer_Package')
                        ? WBK_Customer_Package::find_by_payment_ref($payment_intent_id)
                        : null;
                    if (!$package_pending && !$existing_package) {
                        wp_redirect($failed_redirect_url);
                        exit();
                    }

                    if (!$existing_package && is_array($package_pending)) {
                        $stripe = new WBK_Stripe();
                        if ($stripe->init(0)) {
                            $payment_intent = $stripe->get_payment_intent($payment_intent_id);
                            if (
                                is_object($payment_intent) &&
                                !empty($payment_intent->status) &&
                                $payment_intent->status === 'succeeded'
                            ) {
                                $created_package = WBK_Package_Processor::complete_purchase(
                                    absint($package_pending['product_id'] ?? 0),
                                    absint($package_pending['user_id'] ?? 0),
                                    sanitize_text_field(
                                        (string) ($package_pending['payment_method'] ?? 'stripe')
                                    ),
                                    $payment_intent_id
                                );
                                if (!is_wp_error($created_package)) {
                                    WBK_Package_Processor::delete_pending_order($payment_intent_id);
                                }
                            }
                        }
                    }
                    return;
                }

                $first_booking = new WBK_Booking($booking_ids[0]);
                $service_id = $first_booking->get_service();

                $stripe = new WBK_Stripe();
                $stripe->init($service_id);
                $payment_intent = $stripe->get_payment_intent($payment_intent_id);

                $paid_total = is_array($payment_details)
                    ? floatval($payment_details['to_pay_total'] ?? 0)
                    : 0;
                if (is_object($payment_intent) && isset($payment_intent->amount)) {
                    if (
                        WBK_Stripe::is_currency_zero_decimal(
                            get_option('wbk_stripe_currency', '')
                        )
                    ) {
                        $paid_total = floatval($payment_intent->amount);
                    } else {
                        $paid_total = floatval($payment_intent->amount) / 100;
                    }
                }

                if (
                    WBK_Stripe::is_currency_zero_decimal(
                        get_option('wbk_stripe_currency', '')
                    )
                ) {
                    $to_pay_total = $paid_total;
                } else {
                    $to_pay_total = round($paid_total * 100);
                }
                $is_to_pay_valid = !empty($payment_intent->amount) && intval($payment_intent->amount) === intval($to_pay_total);

                if ($is_to_pay_valid && count($booking_ids) > 0 && $payment_intent->status === 'succeeded') {
                    $payment_method = isset($_GET['paymentMethod']) ? $_GET['paymentMethod'] : 'stripe';
                    $booking_factory = new WBK_Booking_Factory();
                    $booking_factory->set_as_paid($booking_ids, $payment_method, $paid_total);
                }else{
                    wp_redirect($failed_redirect_url);
                    exit();
                }
            }else{
                $package_pending = class_exists('WBK_Package_Processor')
                    ? WBK_Package_Processor::get_pending_order($payment_intent_id)
                    : null;
                if ($package_pending) {
                    return;
                }
                wp_redirect($failed_redirect_url);
                exit();
            }
        }

    }

    public function wbk_shc_webbabooking($attr)
    {
        $default_atts = [
            'service' => '0',
            'units' => 'no',
            'category' => '0',
            'category_list' => 'no',
            'location' => '0',
            'staff' => '0',
            'compatibility' => 'no',
            'hide_category' => 'no',
        ];
        $atts = apply_filters(
            'wbk_shortcode_atts',
            shortcode_atts($default_atts, $attr),
            'webbabooking',
            $attr
        );
        if (!is_array($atts)) {
            $atts = shortcode_atts($default_atts, $attr);
        }
        extract(array_merge($default_atts, array_intersect_key($atts, $default_atts)));

        $tracking_service = $service;
        if ($category > 0) {
            $service_ids = WBK_Model_Utils::get_services_in_category($category);
        } else {
            $service_ids = WBK_Model_Utils::get_service_ids();
        }
        $category_ids = WBK_Model_Utils::get_service_categories();

        if (isset($_GET['service']) && is_numeric($_GET['service'])) {
            $service = $_GET['service'];
        }
        $cnt = WBK_Renderer::load_template(
            'frontend_v6/booking_form',
            [$service, $category_list, $category, $location, $staff, $units, $hide_category],
            false
        );

        return $cnt;
    }

    public function wp_enqueue_scripts()
    {
        $select_date_extended_label = get_option('wbk_date_extended_label', '');
        $select_date_basic_label = get_option('wbk_date_basic_label', '');
        $select_slots_label = get_option('wbk_slots_label', '');
        $thanks_message = get_option('wbk_book_thanks_message', '');
        $select_date_placeholder = WBK_Validator::alfa_numeric(
            get_option('wbk_date_input_placeholder', '')
        );

        // Localize the script with new data
        $checkout_label = get_option('wbk_checkout_button_text', '');

        $checkout_label = str_replace(
            '#selected_count',
            '<span class="wbk_multi_selected_count"></span>',
            $checkout_label
        );
        $checkout_label = str_replace(
            '#total_count',
            '<span class="wbk_multi_total_count"></span>',
            $checkout_label
        );
        $checkout_label = str_replace(
            '#low_limit',
            '<span class="wbk_multi_low_limit"></span>',
            $checkout_label
        );
        $continuous_appointments = get_option('wbk_appointments_continuous');
        if (is_array($continuous_appointments)) {
            $continuous_appointments = implode(',', $continuous_appointments);
        } else {
            $continuous_appointments = '';
        }
    }

    private function has_shortcode_strong($shortcode)
    {
        $post_to_check = get_post(get_the_ID());
        if (!$post_to_check) {
            return false;
        }
        $found = false;
        if (!$shortcode) {
            return $found;
        }
        if (stripos($post_to_check->post_content, '[' . $shortcode) !== false) {
            $found = true;
        }
        return $found;
    }

    // check if post has shortcode using option wbk_check_short_code
    // if wbk_check_short_code is disable - always return true
    private function has_shortcode($shortcode = '')
    {
        if (get_option('wbk_check_short_code', 'disabled') == 'disabled') {
            return true;
        }
        $post_to_check = get_post(get_the_ID());
        if (!$post_to_check) {
            return false;
        }
        $found = false;
        if (!$shortcode) {
            return $found;
        }
        if (stripos($post_to_check->post_content, '[' . $shortcode) !== false) {
            $found = true;
        }
        return $found;
    }

    public function wbk_user_dashboard_shortcode($attr = [])
    {
        $atts = apply_filters(
            'wbk_shortcode_atts',
            shortcode_atts([], $attr),
            'webba_user_dashboard',
            $attr
        );
        $atts = is_array($atts) ? $atts : [];
        if (
            get_option('wbk_initial_dashboard_shortcode_tracked', '') !=
            'true'
        ) {
            WBK_Mixpanel::track_event(
                '1st dashboard shortcode rendering',
                []
            );
            update_option(
                'wbk_initial_dashboard_shortcode_tracked',
                'true'
            );
        }
        return WBK_Renderer::load_template(
            'frontend_v6/user_dashboard',
            $atts,
            false
        );
    }

    public function wbk_booking_management_shortcode()
    {
        return WBK_Renderer::load_template(
            'frontend_v6/booking_management',
            [],
            false
        );
    }

    public function wbk_booking_management_body_class($classes)
    {
        if (
            $this->has_shortcode('webba_booking_management') ||
            (class_exists('WBK_Gutenberg_Booking_Management_Block') &&
                WBK_Gutenberg_Booking_Management_Block::page_uses_booking_management())
        ) {
            $classes[] = 'webba-booking-wp-root';
        }

        return $classes;
    }

    protected function start_frontend_session()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    protected function set_mollie_payment_session($status, $payment_id = '')
    {
        $this->start_frontend_session();
        $_SESSION['wbk_mollie_status'] = $status;
        if ($payment_id !== '') {
            $_SESSION['wbk_mollie_payment_id'] = $payment_id;
        } else {
            unset($_SESSION['wbk_mollie_payment_id']);
        }
    }

    protected function get_request_url_without_params($keys)
    {
        $scheme = is_ssl() ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST'])
            ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST']))
            : wp_parse_url(home_url(), PHP_URL_HOST);
        $request_uri = isset($_SERVER['REQUEST_URI'])
            ? wp_unslash($_SERVER['REQUEST_URI'])
            : '/';
        $path = strtok($request_uri, '?');
        if ($path === false || $path === '') {
            $path = '/';
        }

        $query = $_GET;
        foreach ((array) $keys as $key) {
            unset($query[$key]);
        }

        $url = $scheme . '://' . $host . $path;
        if (!empty($query)) {
            $url = add_query_arg($query, $url);
        }

        return $url;
    }

    public function wbk_gift_card_shortcode($attr = [])
    {
        $atts = apply_filters(
            'wbk_shortcode_atts',
            shortcode_atts([], $attr),
            'webba_gc',
            $attr
        );
        return WBK_Renderer::load_template(
            'frontend_v6/gift_card',
            is_array($atts) ? $atts : [],
            false
        );
    }

    public function wbk_packages_shortcode($attr = [])
    {
        $atts = apply_filters(
            'wbk_shortcode_atts',
            shortcode_atts([], $attr),
            'webba_packages',
            $attr
        );
        return WBK_Renderer::load_template(
            'frontend_v6/packages',
            is_array($atts) ? $atts : [],
            false
        );
    }
}
