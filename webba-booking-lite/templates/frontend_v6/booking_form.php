<?php
if (!defined('ABSPATH')) {
    exit();
}

$service = $data[0];
$category_list = $data[1];
$category = $data[2];
$location = isset($data[3]) ? $data[3] : '0';
$staff = isset($data[4]) ? $data[4] : '0';
$units = isset($data[5]) ? $data[5] : 'no';
$hide_category = isset($data[6]) ? $data[6] : 'no';
$form_type = isset($data[7]) ? $data[7] : '';
if (!in_array($form_type, ['classic', 'waterfall', 'webba5'], true)) {
    $form_type = '';
}

$allowed_params = [
    'admin_approve',
    'admin_cancel',
    'cancelation',
    'order_payment',
    'wait_list_leave',
    'PayerID',
    'paymentId',
    'paypal_status',
    'mollie_status',
    'payment_intent',
    'redirect_status',
];

$extra_data_attrs = '';
foreach ($allowed_params as $param) {
    if (isset($_GET[$param])) {
        $value = sanitize_text_field(wp_unslash($_GET[$param]));
        $value = str_replace(['[', ']'], '', $value);
        $attr_name = 'data-' . $param;
        $extra_data_attrs .= ' ' . $attr_name . '="' . esc_attr($value) . '"';
    }
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
if (!empty($_SESSION['wbk_mollie_status'])) {
    if (!isset($_GET['mollie_status'])) {
        $extra_data_attrs .=
            ' data-mollie_status="' .
            esc_attr(sanitize_text_field($_SESSION['wbk_mollie_status'])) .
            '"';
    }
    if (
        !isset($_GET['paymentId']) &&
        !empty($_SESSION['wbk_mollie_payment_id'])
    ) {
        $extra_data_attrs .=
            ' data-paymentId="' .
            esc_attr(sanitize_text_field($_SESSION['wbk_mollie_payment_id'])) .
            '"';
    }
    unset($_SESSION['wbk_mollie_status'], $_SESSION['wbk_mollie_payment_id']);
}


?>
<div class="webba_booking_form_v6" data-service="<?php echo esc_attr($service); ?>"
    data-category-list="<?php echo esc_attr(
        $category_list
    ); ?>" data-category="<?php echo esc_attr($category); ?>"
    data-location="<?php echo esc_attr($location); ?>" data-staff="<?php echo esc_attr($staff); ?>"
    data-units="<?php echo esc_attr($units); ?>" data-hide_category="<?php echo esc_attr($hide_category); ?>"<?php
    if ($form_type !== '') {
        echo ' data-form_type="' . esc_attr($form_type) . '"';
    }
    ?> <?php echo $extra_data_attrs; ?>></div>
    