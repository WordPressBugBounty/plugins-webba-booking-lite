<?php
namespace WebbaBooking\Utilities;

defined('ABSPATH') or exit;

/**
 * It contains utility functions to get the options from the database based on logical operations
 *
 * @package WebbaBooking
 */
class WBK_Options_Utils
{
    /**
     * Get the Stripe credentials
     *
     * @return array
     */
    public static function get_stripe_credentials(): array
    {
        $test_mode = get_option('wbk_stripe_test_mode', '');
        if ($test_mode === 'yes') {
            return [
                trim(get_option('wbk_stripe_sandbox_publishable_key')),
                trim(get_option('wbk_stripe_sandbox_secret_key')),
                true
            ];
        }

        return [
            trim(get_option('wbk_stripe_publishable_key')),
            trim(get_option('wbk_stripe_secret_key')),
            false
        ];
    }

    /**
     * Get the Stripe redirect URL
     *
     * @return string
     */
    public static function get_stripe_redirect_url(): string
    {
        $redirect_url = get_option('wbk_stripe_redirect_url_new', '');

        if ($redirect_url && is_numeric($redirect_url)) {
            $permalink = get_permalink((int) $redirect_url);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        return '';
    }

    /**
     * Get the PayPal redirect URL
     *
     * @return string
     */
    public static function get_paypal_redirect_url(): string
    {
        $redirect_url = get_option('wbk_paypal_redirect_url_new', '');
        if ($redirect_url && is_numeric($redirect_url)) {
            return get_permalink($redirect_url);
        }

        return '';
    }

    /**
     * Get the PayPal credentials
     *
     * @return array
     */
    public static function get_paypal_credentials(): array
    {
        $test_mode = get_option('wbk_paypal_test_mode', '');
        if ($test_mode === 'yes') {
            return [
                trim(get_option('wbk_paypal_sandbox_clientid')),
                trim(get_option('wbk_paypal_sandbox_secret')),
                true
            ];
        }

        return [
            trim(get_option('wbk_paypal_live_clientid')),
            trim(get_option('wbk_paypal_live_secret')),
            false
        ];
    }

    /**
    /**
     * Get Square credentials.
     *
     * @return array {0: application_id, 1: access_token, 2: location_id, 3: test_mode}
     */
    public static function get_square_credentials(): array
    {
        $test_mode = get_option('wbk_square_test_mode', '');
        if ($test_mode === 'yes') {
            return [
                trim((string) get_option('wbk_square_sandbox_application_id', '')),
                trim((string) get_option('wbk_square_sandbox_access_token', '')),
                trim((string) get_option('wbk_square_sandbox_location_id', '')),
                true,
            ];
        }

        return [
            trim((string) get_option('wbk_square_application_id', '')),
            trim((string) get_option('wbk_square_access_token', '')),
            trim((string) get_option('wbk_square_location_id', '')),
            false,
        ];
    }

    /**
    /**
     * Get the Square redirect URL.
     *
     * @return string
     */
    public static function get_square_redirect_url(): string
    {
        $redirect_url = get_option('wbk_square_redirect_url_new', '');

        if ($redirect_url && is_numeric($redirect_url)) {
            return get_permalink($redirect_url);
        }

        return '';
    }

    /**
     * Get the Mollie redirect URL after successful payment.
     *
     * @return string
     */
    public static function get_mollie_redirect_url(): string
    {
        $redirect_url = get_option('wbk_mollie_redirect_url_new', '');

        if ($redirect_url && is_numeric($redirect_url)) {
            return get_permalink($redirect_url);
        }

        return '';
    }

    /**
     * Mollie checkout notice shown on the payment method step.
     *
     * @return string
     */
    public static function get_mollie_message(): string
    {
        $default =
            'After you confirm your booking, you will be redirected to Mollie to complete payment.';
        $message = get_option('wbk_mollie_message', $default);
        $legacy =
            'You will be redirected to Mollie in the next screen.';

        if ($message === $legacy) {
            return $default;
        }

        return is_string($message) && $message !== '' ? $message : $default;
    }

    /**
     * Get the tax amount
     *
     * @return float
     */
    public static function get_tax(): float
    {
        $tax_enabled = get_option('wbk_add_tax_on_top', '');
        $tax         = 0;

        if ($tax_enabled == 'yes') {
            $tax = get_option('wbk_general_tax', '0');

            if (trim($tax) == '') {
                $tax = '0';
            }

            $tax = floatval($tax);

            if ($tax <= 0) {
                $tax = 0;
            }
        }

        return $tax;
    }

    /**
     * Get the global step for the service
     * If the step is 'duration', return the duration
     * If the step is a number, return the step
     * If the step is not set, return the duration
     *
     * @param integer $duration
     * @return integer
     */
    public static function get_service_global_step(int $duration): int
    {
        $step = get_option('wbk_global_timeslot_interval', 'duration');

        if ($step === 'duration') {
            return intval($duration);
        }

        return intval($step);
    }

    /**
     * Get the default business hours
     *
     * @return array
     */
    public static function get_default_business_hours(): array
    {
        return [
            [
                'start'       => 32400,
                'end'         => 46800,
                'day_of_week' => '1',
                'status'      => 'active'
            ],
            [
                'start'       => 50400,
                'end'         => 64800,
                'day_of_week' => '1',
                'status'      => 'active'
            ],
            [
                'start'       => 32400,
                'end'         => 46800,
                'day_of_week' => '2',
                'status'      => 'active'
            ],
            [
                'start'       => 50400,
                'end'         => 64800,
                'day_of_week' => '2',
                'status'      => 'active'
            ],
            [
                'start'       => 32400,
                'end'         => 46800,
                'day_of_week' => '3',
                'status'      => 'active'
            ],
            [
                'start'       => 50400,
                'end'         => 64800,
                'day_of_week' => '3',
                'status'      => 'active'
            ],
            [
                'start'       => 32400,
                'end'         => 46800,
                'day_of_week' => '4',
                'status'      => 'active'
            ],
            [
                'start'       => 50400,
                'end'         => 64800,
                'day_of_week' => '4',
                'status'      => 'active'
            ],
            [
                'start'       => 32400,
                'end'         => 46800,
                'day_of_week' => '5',
                'status'      => 'active'
            ],
            [
                'start'       => 50400,
                'end'         => 64800,
                'day_of_week' => '5',
                'status'      => 'active'
            ]
        ];
    }

    public static function get_service_global_business_hours(): string
    {
        $default_hours = json_encode(self::get_default_business_hours());
        $hours         = get_option('wbk_global_working_hours', $default_hours);

        if (is_array($hours)) {
            return json_encode($hours);
        }

        if (empty($hours)) {
            return '';
        }

        return $hours;
    }

    /**
     * Get the dashboard page link
     *
     * @return string
     */
    public static function get_dashboard_page_link(): string
    {
        $dashboard_page_link = get_option('wbk_user_dashboard_page_link_new', '');
        if ($dashboard_page_link && is_numeric($dashboard_page_link)) {
            return get_permalink($dashboard_page_link);
        }

        return '';
    }

    /**
     * Get the email landing page link
     *
     * @return string
     */
    public static function get_email_landing_page_link(): string
    {
        $email_landing_page_link = get_option('wbk_email_landing_new', '');
        if ($email_landing_page_link && is_numeric($email_landing_page_link)) {
            return get_permalink($email_landing_page_link);
        }

        return '';
    }

    /**
     * Get the gift card QR landing page URL.
     *
     * @return string
     */
    public static function get_gift_card_landing_page_link(): string
    {
        $landing_page = get_option('wbk_gift_card_landing_page', '');
        if ($landing_page && is_numeric($landing_page)) {
            $permalink = get_permalink((int) $landing_page);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        return '';
    }

    /**
     * Get Mollie credentials
     *
     * @return array
     */
    public static function get_mollie_credentials(): array
    {
        $test_mode = get_option('wbk_mollie_test_mode', '');
        if ($test_mode === 'yes') {
            return [
                trim((string) get_option('wbk_mollie_sandbox_api_key', '')),
                trim((string) get_option('wbk_mollie_sandbox_api_key', '')),
                true,
            ];
        }

        return [
            trim((string) get_option('wbk_mollie_api_key', '')),
            trim((string) get_option('wbk_mollie_api_key', '')),
            false,
        ];
    }
}
