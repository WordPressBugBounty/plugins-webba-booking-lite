<?php
//WBK validator class
// check if accessed directly
if (!defined('ABSPATH')) {
    exit();
}

use voku\helper\AntiXSS;

class WBK_Validator
{
    // check string size
    public static function check_string_size($str, $min, $max)
    {
        if (strlen($str) > $max || strlen($str) < $min) {
            return false;
        } else {
            return true;
        }
    }
    // check integer
    public static function check_integer($int, $min, $max)
    {
        if (!is_numeric($int)) {
            return false;
        }
        if (intval($int) != $int) {
            return false;
        }
        if ($int > $max || $int < $min) {
            return false;
        }
        return true;
    }
    // check if email
    public static function check_email($eml)
    {
        if (
            !preg_match(
                '/^([a-z0-9_+\.-]+)@([a-z0-9_\.-]+)\.([a-z\.]{2,20})$/',
                $eml
            )
        ) {
            return false;
        } else {
            return true;
        }
    }
    // check if color
    public static function check_color($clr)
    {
        return preg_match('/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clr);
    }
    // check if day of week
    public static function check_day_of_week($str)
    {
        if (
            $str != 'monday' &&
            $str != 'tuesday' &&
            $str != 'wednesday' &&
            $str != 'thursday' &&
            $str != 'friday' &&
            $str != 'saturday' &&
            $str != 'sunday'
        ) {
            return false;
        } else {
            return true;
        }
    }
    // check business hours array
    public static function checkBusinessHours($value)
    {
        $bh = new WBK_Business_Hours();
        $arr = explode(';', $value);
        if ($bh->setFromArray($arr)) {
            return true;
        } else {
            return false;
        }
    }
    // check if current user has access to any of existing service
    public static function checkAccessToSchedule()
    {
        $user_id = get_current_user_id();
        if ($user_id == 0) {
            return false;
        }
        global $wpdb;
        $users = $wpdb->get_col(
            'SELECT users FROM ' .
                get_option('wbk_db_prefix', '') .
                'wbk_services'
        );
        foreach ($users as $user) {
            if (is_null($user)) {
                continue;
            }
            $user_arr = json_decode($user);
            if (is_array($user_arr) && in_array($user_id, $user_arr)) {
                return true;
            }
        }
        return false;
    }
    public static function checkAccessToGgCalendarPage()
    {
        global $current_user;
        global $wpdb;
        $user_id = get_current_user_id();
        if ($user_id == 0) {
            return false;
        }
        $user_count = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT count(*) as cnt FROM ' .
                    get_option('wbk_db_prefix', '') .
                    'wbk_connected_calendars where user_id = %d',
                $user_id
            )
        );
        if ($user_count > 0) {
            return true;
        }
        return false;
    }

    /**
     * Check if current user has access to bookings
     *
     * @return boolean true if has access
     */
    public static function checkStaffAccessToBookings(){
        global $wpdb;
        $user_id = get_current_user_id();

        if ($user_id == 0) {
            return false;
        }

        $staff_member_id = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT id FROM ' .
                get_option('wbk_db_prefix', '') .
                'wbk_staff_members where wordpress_user = %d',
                $user_id
            )
        );

        if ($staff_member_id == 0 || $staff_member_id == null) {
            return false;
        }

        $count = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT count(*) as cnt FROM ' .
                get_option('wbk_db_prefix', '') .
                'wbk_appointments where staff_member_id = %d',
                $staff_member_id
            )
        );
        
        if ($count > 0) {
            return true;
        }

        return false;
    }
    public static function checkAccessToGgCalendar($calendar_id)
    {
        global $current_user;
        global $wpdb;
        $user_id = get_current_user_id();
        if ($user_id == 0) {
            return false;
        }

        $user_count = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT count(*) as cnt FROM ' .
                    get_option('wbk_db_prefix', '') .
                    'wbk_gg_calendars where user_id = %d AND id = %d',
                $user_id,
                $calendar_id
            )
        );

        if ($user_count > 0) {
            return true;
        }
        return false;
    }

    /**
     * Check if current user have access to a particular calendar
     *
     * @param integer $calendar_id
     * @return boolean
     */
    public static function check_access_to_connected_calendar(int $calendar_id): bool
    {
        if (current_user_can('manage_options')) {
            return true;
        }
        $user_id = get_current_user_id();
        if ($user_id === 0) {
            return false;
        }
        global $wpdb;
        $table = get_option('wbk_db_prefix', '') . 'wbk_connected_calendars';
        $count = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM ' . $table . ' WHERE id = %d AND user_id = %d',
                (int) $calendar_id,
                $user_id
            )
        );
        return $count > 0;
    }

    // check if current user has access to specified service
    public static function check_access_to_service($service_id)
    {
        global $current_user;
        $user_id = get_current_user_id();
        if ($user_id == 0) {
            return false;
        }
        global $wpdb;
        $user = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT users FROM ' .
                    get_option('wbk_db_prefix', '') .
                    'wbk_services WHERE id = %d',
                $service_id
            )
        );
        if ($user == '' || is_null($user)) {
            return false;
        }
        $user_arr = json_decode($user);
        if (!is_array($user_arr)) {
            return false;
        }
        if (in_array($user_id, $user_arr)) {
            return true;
        }
        return false;
    }
    // check price (PayPal format)
    public static function checkPrice($value)
    {
        if (!is_numeric($value)) {
            return false;
        }
        if ($value < 0 || $value > '9999999') {
            return false;
        }
        return true;
    }
    // check email loop for multiple emails
    public static function check_email_loop($value)
    {
        if (
            substr_count($value, '[appointment_loop_start]') == 1 &&
            substr_count($value, '[appointment_loop_end]') == 1
        ) {
            if (
                strpos($value, '[appointment_loop_start]') <
                strpos($value, '[appointment_loop_end]')
            ) {
                return true;
            }
        }
        return false;
    }
    // check if coupon is applicable
    public static function check_coupon($coupon, $service_ids)
    {
        $result = self::check_coupon_raw($coupon, $service_ids);

        /**
         * Filters the result of a coupon check.
         *
         * @param array|false $result      [id, amount_fixed, amount_percentage] or false.
         * @param string      $coupon      Coupon code.
         * @param array       $service_ids Service IDs the coupon is checked for.
         */
        return apply_filters(
            'wbk_check_coupon_result',
            $result,
            $coupon,
            $service_ids
        );
    }

    /**
     * Check if coupon is applicable (unfiltered result).
     *
     * @param string $coupon      Coupon code.
     * @param array  $service_ids Service IDs.
     * @return array|false
     */
    private static function check_coupon_raw($coupon, $service_ids)
    {
        if (!WBK_Feature_Gate::have_required_plan('premium')) {
            return false;
        }
        global $wpdb;
        $data[0] =
            ' SELECT * FROM ' .
            get_option('wbk_db_prefix', '') .
            'wbk_coupons WHERE name = %s';
        $data[1] = [$coupon];

        $data = apply_filters('wbk_check_coupon', $data);
        $result = $wpdb->get_row($wpdb->prepare($data[0], $data[1]), ARRAY_A);

        if ($result == null) {
            return false;
        }
        // check service
        if ($result['services'] != '') {
            $services = json_decode($result['services']);
            foreach ($service_ids as $service_id) {
                if (
                    is_array($services) &&
                    count($services) > 0 &&
                    !in_array($service_id, $services)
                ) {
                    return false;
                }
            }
        }
        // check used
        if ($result['maximum'] != 0 && $result['maximum'] != '') {
            if (intval($result['used']) >= $result['maximum']) {
                return false;
            }
        }
        // check date range
        if ($result['date_range'] != '') {
            $range = explode(' - ', $result['date_range']);
            $start = strtotime(trim($range[0]));
            $end = strtotime(trim($range[1]));
            if (time() >= $start && time() <= $end) {
            } else {
                return false;
            }
        }
        return [
            $result['id'],
            $result['amount_fixed'],
            $result['amount_percentage'],
        ];
    }

    /**
     * Check if a gift card code is applicable.
     *
     * Returns the same shape as check_coupon so gift cards can be applied
     * as a fixed-amount discount: [id, amount_fixed, amount_percentage].
     *
     * @param string $code
     * @param array  $service_ids
     * @return array|false
     */
    public static function check_gift_card($code, $service_ids)
    {
        $result = self::check_gift_card_raw($code, $service_ids);

        /**
         * Filters the result of a gift card check.
         *
         * @param array|false $result      [id, amount, 0, 'gift_card'] or false.
         * @param string      $code        Gift card code.
         * @param array       $service_ids Service IDs the gift card is checked for.
         */
        return apply_filters(
            'wbk_check_gift_card_result',
            $result,
            $code,
            $service_ids
        );
    }

    /**
     * Check if a gift card code is applicable (unfiltered result).
     *
     * @param string $code        Gift card code.
     * @param array  $service_ids Service IDs.
     * @return array|false
     */
    private static function check_gift_card_raw($code, $service_ids)
    {
        if (!WBK_Feature_Gate::have_required_plan('premium')) {
            return false;
        }
        if (!class_exists('WBK_Gift_Card')) {
            return false;
        }

        $result = WBK_Gift_Card::find_by_code($code);
        if ($result === null) {
            return false;
        }

        $expiration = intval($result['expiration_date'] ?? 0);
        if ($expiration > 0 && time() > $expiration + DAY_IN_SECONDS - 1) {
            return false;
        }

        $applicable_for_all =
            isset($result['applicable_for_all_services']) &&
            $result['applicable_for_all_services'] === 'yes';
        if (!$applicable_for_all && !empty($result['services'])) {
            $services = json_decode($result['services']);
            /**
             * Filters the service IDs a gift card is applicable for.
             *
             * @param array|null $services    Applicable service IDs.
             * @param array      $result      Gift card row.
             * @param array      $service_ids Service IDs being checked.
             */
            $services = apply_filters(
                'wbk_gift_card_applicable_services',
                $services,
                $result,
                $service_ids
            );
            if (is_array($services) && count($services) > 0) {
                foreach ((array) $service_ids as $service_id) {
                    if (!in_array($service_id, $services)) {
                        return false;
                    }
                }
            }
        }

        $amount = WBK_Gift_Card::remaining_amount_from_row($result);
        if ($amount <= 0) {
            return false;
        }

        return [$result['id'], $amount, 0, 'gift_card'];
    }

    /**
     * Validate a code as a coupon first, then as a gift card.
     *
     * @param string $code
     * @param array  $service_ids
     * @return array|false
     */
    public static function check_coupon_or_gift_card($code, $service_ids)
    {
        $coupon_result = self::check_coupon($code, $service_ids);
        if (is_array($coupon_result)) {
            $result = $coupon_result;
        } else {
            $result = self::check_gift_card($code, $service_ids);
        }

        /**
         * Filters the combined coupon / gift card check result.
         *
         * @param array|false $result      Check result or false.
         * @param string      $code        Coupon or gift card code.
         * @param array       $service_ids Service IDs.
         */
        return apply_filters(
            'wbk_check_coupon_or_gift_card',
            $result,
            $code,
            $service_ids
        );
    }

    public function getCouponData($coupon_id)
    {
        global $wpdb;
        $result = $wpdb->get_row(
            $wpdb->prepare(
                ' SELECT * FROM ' .
                    get_option('wbk_db_prefix', '') .
                    'wbk_coupons WHERE id = %d',
                $coupon_id
            ),
            ARRAY_A
        );
        if ($result == null) {
            return false;
        }
        return [
            $result['id'],
            $result['amount_fixed'],
            $result['amount_percentage'],
        ];
    }
    public static function validateId($id, $table)
    {
        $result = true;
        if (!is_numeric($id)) {
            $result = false;
        } else {
            $result = apply_filters('wbk_validate_id', $result, [$id, $table]);
        }

        return $result;
    }
    /**
     * check if service exists
     * @param  int $service_id service id
     * @return boolean true if service exists
     */
    public static function is_service_exists($service_id)
    {
        if (!is_numeric($service_id)) {
            return false;
        }
        if (!in_array($service_id, WBK_Model_Utils::get_service_ids(), true)) {
            return false;
        }
        return true;
    }
    /**
     * check if given variable is date and is in in the is_date_in_future
     * @param  string $date date to be checked
     * @return boolean true if date and is in future
     */
    public static function is_date_in_future($date)
    {
        date_default_timezone_set(get_option('wbk_timezone', 'UTC'));
        $time = strtotime($date);
        if ($time == false) {
            return false;
        }
        if ($time < strtotime('today midnight')) {
            return false;
        }
        date_default_timezone_set('UTC');
        return true;
    }

    /**
     * check if given variable is date
     * @param  string $date date to be checked
     * @return boolean true if date
     */
    public static function is_date($date)
    {
        date_default_timezone_set(get_option('wbk_timezone', 'UTC'));
        $time = strtotime($date);
        if ($time == false) {
            return false;
        }
        date_default_timezone_set('UTC');
        return true;
    }
    public static function alfa_numeric($input)
    {
        if (class_exists('voku\helper\AntiXSS')) {
            $antiXss = new AntiXSS();
            $input = $antiXss->xss_clean($input);
        }
        $input = strip_tags($input);
        return $input;
    }
    public static function no_html($input)
    {
        $input = strip_tags($input);
    }
    public static function kses($input)
    {
        $style_attr = [
            'background',
            'background-color',
            'background-image',
            'background-position',
            'background-size',
            'background-attachment',
            'background-blend-mode',
            'border',
            'border-radius',
            'border-width',
            'border-color',
            'border-style',
            'border-right',
            'border-right-color',
            'border-right-style',
            'border-right-width',
            'border-bottom',
            'border-bottom-color',
            'border-bottom-left-radius',
            'border-bottom-right-radius',
            'border-bottom-style',
            'border-bottom-width',
            'border-bottom-right-radius',
            'border-bottom-left-radius',
            'border-left',
            'border-left-color',
            'border-left-style',
            'border-left-width',
            'border-top',
            'border-top-color',
            'border-top-left-radius',
            'border-top-right-radius',
            'border-top-style',
            'border-top-width',
            'border-top-left-radius',
            'border-top-right-radius',
            'border-spacing',
            'border-collapse',
            'caption-side',
            'columns',
            'column-count',
            'column-fill',
            'column-gap',
            'column-rule',
            'column-span',
            'column-width',
            'color',
            'display',
            'filter',
            'font',
            'font-family',
            'font-size',
            'font-style',
            'font-variant',
            'font-weight',
            'letter-spacing',
            'line-height',
            'text-align',
            'text-decoration',
            'text-indent',
            'text-transform',
            'height',
            'min-height',
            'max-height',
            'width',
            'min-width',
            'max-width',
            'margin',
            'margin-right',
            'margin-bottom',
            'margin-left',
            'margin-top',
            'margin-block-start',
            'margin-block-end',
            'margin-inline-start',
            'margin-inline-end',
            'padding',
            'padding-right',
            'padding-bottom',
            'padding-left',
            'padding-top',
            'padding-block-start',
            'padding-block-end',
            'padding-inline-start',
            'padding-inline-end',
            'flex',
            'flex-basis',
            'flex-direction',
            'flex-flow',
            'flex-grow',
            'flex-shrink',
            'flex-wrap',
            'gap',
            'column-gap',
            'row-gap',
            'grid-template-columns',
            'grid-auto-columns',
            'grid-column-start',
            'grid-column-end',
            'grid-column-gap',
            'grid-template-rows',
            'grid-auto-rows',
            'grid-row-start',
            'grid-row-end',
            'grid-row-gap',
            'grid-gap',
            'justify-content',
            'justify-items',
            'justify-self',
            'align-content',
            'align-items',
            'align-self',
            'clear',
            'cursor',
            'direction',
            'float',
            'list-style-type',
            'object-fit',
            'object-position',
            'overflow',
            'vertical-align',
            'position',
            'top',
            'right',
            'bottom',
            'left',
            'z-index',
            'aspect-ratio',
            'cellspacing',
            'cellpadding',
            'align',

            '--*',
        ];
        $default_attribs = [
            'id' => [],
            'class' => [],
            'title' => [],
            'style' => $style_attr,
            'data' => [],
            'data-mce-id' => [],
            'data-mce-style' => [],
            'data-mce-bogus' => [],
            'type' => [],
            'colspan' => [],
            'src' => [],
            'width' => [],
            'cellspacing' => [],
            'cellpadding' => [],
            'border' => [],
            'align' => [],
            'height' => [],
            'frameborder' => [],
            'allow' => [],
            'referrerpolicy' => [],
            'allowfullscreen' => [],
        ];
        $allowed_tags = [
            'h1' => $default_attribs,
            'h2' => $default_attribs,
            'h3' => $default_attribs,
            'h4' => $default_attribs,
            'h5' => $default_attribs,
            'h6' => $default_attribs,
            'div' => $default_attribs,
            'span' => $default_attribs,
            'p' => $default_attribs,
            'a' => array_merge($default_attribs, [
                'href' => [],
                'target' => ['_blank', '_top'],
            ]),
            'u' => $default_attribs,
            'i' => $default_attribs,
            'q' => $default_attribs,
            'b' => $default_attribs,
            'ul' => $default_attribs,
            'ol' => $default_attribs,
            'li' => $default_attribs,
            'br' => $default_attribs,
            'hr' => $default_attribs,
            'strong' => $default_attribs,
            'blockquote' => $default_attribs,
            'del' => $default_attribs,
            'strike' => $default_attribs,
            'em' => $default_attribs,
            'code' => $default_attribs,
            'table' => $default_attribs,
            'tbody' => $default_attribs,
            'tr' => $default_attribs,
            'td' => $default_attribs,
            'th' => $default_attribs,
            'style' => $default_attribs,
            'img' => $default_attribs,
            'iframe' => $default_attribs,
        ];
        $input = wp_kses($input, $allowed_tags);
        return $input;
    }

    public static function get_param_sanitize($value)
    {
        $value = str_replace('"', '', $value);
        $value = str_replace('<', '', $value);
        $value = str_replace('\'', '', $value);
        $value = str_replace('>', '', $value);
        $value = str_replace('/', '', $value);
        $value = str_replace('\\', '', $value);
        $value = str_replace('and', '', $value);
        $value = str_replace('union', '', $value);
        $value = str_replace('delete', '', $value);
        $value = str_replace('select', '', $value);
        $value = esc_html(sanitize_text_field($value));
        return $value;
    }

    public static function remove_emoji($text)
    {
        $clean_text = '';

        // Match Emoticons
        $regexEmoticons = '/[\x{1F600}-\x{1F64F}]/u';
        $clean_text = preg_replace($regexEmoticons, '', $text);

        // Match Miscellaneous Symbols and Pictographs
        $regexSymbols = '/[\x{1F300}-\x{1F5FF}]/u';
        $clean_text = preg_replace($regexSymbols, '', $clean_text);

        // Match Transport And Map Symbols
        $regexTransport = '/[\x{1F680}-\x{1F6FF}]/u';
        $clean_text = preg_replace($regexTransport, '', $clean_text);

        // Match Miscellaneous Symbols
        $regexMisc = '/[\x{2600}-\x{26FF}]/u';
        $clean_text = preg_replace($regexMisc, '', $clean_text);

        // Match Dingbats
        $regexDingbats = '/[\x{2700}-\x{27BF}]/u';
        $clean_text = preg_replace($regexDingbats, '', $clean_text);

        return $clean_text;
    }

    public static function is_booking_made_by_current_user($booking_id)
    {
        if (is_user_logged_in()) {
            $allowed = false;
            $booking = new WBK_Booking($booking_id);
            if ($booking->is_loaded()) {
                if (
                    $booking->get('email') == wp_get_current_user()->user_email
                ) {
                    $allowed = true;
                }
            }
            return $allowed;
        }
        return false;
    }

    public static function wbk_sanitize($value)
    {
        $value = str_replace('"', '', $value);
        $value = str_replace('<', '', $value);
        $value = str_replace('\'', '', $value);
        $value = str_replace('>', '', $value);
        $value = str_replace('/', '', $value);
        $value = str_replace('\\', '', $value);
        $value = str_replace('and', '', $value);
        $value = str_replace('union', '', $value);
        $value = str_replace('delete', '', $value);
        $value = str_replace('select', '', $value);
        return $value;
    }
    public static function wbk_kses($input)
    {
        $allowed_tags = [
            'a' => [
                'href' => [],
                'title' => [],
                'target' => [],
                'rel' => [],
                'class' => [],
                'style' => [],
            ],
            'abbr' => [
                'title' => [],
                'class' => [],
                'style' => [],
            ],
            'b' => [
                'class' => [],
                'style' => [],
            ],
            'blockquote' => [
                'cite' => [],
                'class' => [],
                'style' => [],
            ],
            'br' => [
                'class' => [],
                'style' => [],
            ],
            'code' => [
                'class' => [],
                'style' => [],
            ],
            'del' => [
                'datetime' => [],
                'class' => [],
                'style' => [],
            ],
            'div' => [
                'class' => [],
                'style' => [],
            ],
            'em' => [
                'class' => [],
                'style' => [],
            ],
            'h1' => [
                'class' => [],
                'style' => [],
            ],
            'h2' => [
                'class' => [],
                'style' => [],
            ],
            'h3' => [
                'class' => [],
                'style' => [],
            ],
            'h4' => [
                'class' => [],
                'style' => [],
            ],
            'h5' => [
                'class' => [],
                'style' => [],
            ],
            'h6' => [
                'class' => [],
                'style' => [],
            ],
            'hr' => [
                'class' => [],
                'style' => [],
            ],
            'i' => [
                'class' => [],
                'style' => [],
            ],
            'img' => [
                'src' => [],
                'alt' => [],
                'title' => [],
                'width' => [],
                'height' => [],
                'class' => [],
                'style' => [],
            ],
            'li' => [
                'class' => [],
                'style' => [],
            ],
            'ol' => [
                'class' => [],
                'style' => [],
            ],
            'p' => [
                'class' => [],
                'style' => [],
            ],
            'pre' => [
                'class' => [],
                'style' => [],
            ],
            'span' => [
                'class' => [],
                'style' => [],
            ],
            'strong' => [
                'class' => [],
                'style' => [],
            ],
            'table' => [
                'class' => [],
                'style' => [],
            ],
            'thead' => [
                'class' => [],
                'style' => [],
            ],
            'tbody' => [
                'class' => [],
                'style' => [],
            ],
            'tfoot' => [
                'class' => [],
                'style' => [],
            ],
            'tr' => [
                'class' => [],
                'style' => [],
            ],
            'td' => [
                'colspan' => [],
                'rowspan' => [],
                'class' => [],
                'style' => [],
            ],
            'th' => [
                'colspan' => [],
                'rowspan' => [],
                'scope' => [],
                'class' => [],
                'style' => [],
            ],
            'u' => [
                'class' => [],
                'style' => [],
            ],
            'ul' => [
                'class' => [],
                'style' => [],
            ],
        ];
        return wp_kses($input, $allowed_tags);
    }
}
?>
