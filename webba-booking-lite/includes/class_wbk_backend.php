<?php
// check if accessed directly
if (!defined("ABSPATH")) {
    exit();
}
include "backend/class_wbk_backend_options.php";
include "backend/class_wbk_backend_schedule.php";

// define main backend class
class WBK_Backend
{
    // 	available components of backend (based on files in classes folder)
    private $components;
    public function __construct()
    {
        add_action("admin_menu", [$this, "createAdminMenu"], 9);
        add_action("admin_menu", [$this, "reorderAdminSubmenu"], 1000000000);
        //set components of backend
        add_action("admin_notices", [$this, "admin_notices"]);
        add_action("admin_init", [$this, "handle_admin_redirects"]);
        add_action(
            "in_plugin_update_message-webba-booking/webba-booking-lite.php",
            [$this, "prefix_plugin_update_message"],
            10,
            2,
        );
        add_action(
            "in_plugin_update_message-webba-booking-lite/webba-booking-lite.php",
            [$this, "prefix_plugin_update_message"],
            10,
            2,
        );

        add_filter("admin_body_class", [$this, "push_css_top_level_class"]);
        $backend_schedule = new WBK_Backend_Schedule();
        $backend_options = new WBK_Backend_Options();
    }

    public function push_css_top_level_class($classes)
    {
        global $pagenow;

        $pages = [
            "wbk-schedule",
            "wbk-options",
            "wbk-gg-calendars",
            "wbk-connected-calendars",
            "wbk-form-builder",
            "wbk-appearance",
            "wbk-services",
            "wbk-staff-members",
            "wbk-pricing-rules",
            "wbk-appointments",
            "wbk-calendar",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-service-categories",
            "wbk-email-templates",
            "wbk-dashboard",
            ...wbk_is_assistance_lab_available() ? ["wbk-assistance-lab"] : [],
            "wbk-spa",
            "wbk-locations",
        ];
        $current_page = isset($_GET["page"]) ? $_GET["page"] : "";

        if (in_array($current_page, $pages)) {
            $classes .= " webba-booking-wp-root";
        }

        return $classes;
    }

    public function register_and_enqueue_react_admin()
    {
        wp_enqueue_style("editor-buttons");
    }

    public function prefix_plugin_update_message($data, $response)
    {
        if (isset($data["upgrade_notice"])) {
            $message = str_replace(["<p>", "</p>"], ["<div>", "</div>"], $data["upgrade_notice"]);
            echo '<style type="text/css">
			#webba-booking-lite-update .update-message p:not(:first-child){
				display: none;
			}
            </style>';
        }
    }

    public function settings_updated()
    {
        if (isset($_GET["settings-updated"]) && $_GET["settings-updated"]) {
            date_default_timezone_set(get_option("wbk_timezone", "UTC"));
            $time_corr = intval(get_option("wbk_email_admin_daily_time", "68400"));
            $midnight = strtotime("today midnight");
            $timestamp = strtotime("today midnight") + $time_corr;
            if ($timestamp < time()) {
                $timestamp += 86400;
            }
            wp_clear_scheduled_hook("wbk_daily_event");
            wp_schedule_event($timestamp, "daily", "wbk_daily_event");
            date_default_timezone_set("UTC");
        }
    }

    public function inline_upload_enquene()
    {
        wp_enqueue_script("wp-tinymce");
        // add common css
        if (
            isset($_GET["page"]) &&
            ($_GET["page"] == "wbk-options" ||
                $_GET["page"] == "wbk-schedule" ||
                $_GET["page"] == "wbk-gg-calendars" ||
                $_GET["page"] == "wbk-connected-calendars" ||
                $_GET["page"] == "wbk-forms")
        ) {
        }
    }
    public function createAdminMenu()
    {
        global $current_user;
        $is_admin = current_user_can("manage_options");
        if (
            $is_admin ||
            WBK_Validator::checkAccessToSchedule() ||
            WBK_Validator::checkAccessToGgCalendarPage() ||
            WBK_Validator::checkStaffAccessToBookings()
        ) {
            $root_name = __("Webba Booking", "webba-booking-lite");
            $root_name = apply_filters("wbk_root_menu_title", $root_name);
            add_menu_page(
                $root_name,
                $root_name,
                "read",
                "wbk-main",
                ["WBK_Renderer", "render_backend_page"],
                WP_WEBBA_BOOKING__PLUGIN_URL . "/public/images/webba.svg",
            );
            add_submenu_page(
                "wbk-main",
                __("Dashboard", "webba-booking-lite"),
                __("Dashboard", "webba-booking-lite"),
                "manage_options",
                "wbk-dashboard",
                ["WBK_Renderer", "render_backend_page"],
            );
            add_submenu_page(
                "wbk-main",
                __("Services", "webba-booking-lite"),
                __("Services", "webba-booking-lite"),
                "read",
                "wbk-services",
                ["WBK_Renderer", "render_backend_page"],
            );

            if ($is_admin) {
                add_submenu_page(
                    "wbk-main",
                    __("Staff members", "webba-booking-lite"),
                    __("Staff members", "webba-booking-lite"),
                    "read",
                    "wbk-staff-members",
                    ["WBK_Renderer", "render_backend_page"],
                );
                add_submenu_page(
                    "wbk-main",
                    __("Locations", "webba-booking-lite"),
                    __("Locations", "webba-booking-lite"),
                    "read",
                    "wbk-locations",
                    ["WBK_Renderer", "render_backend_page"],
                );
            }
            add_submenu_page(
                "wbk-main",
                __("Bookings", "webba-booking-lite"),
                __("Bookings", "webba-booking-lite"),
                "read",
                "wbk-appointments",
                ["WBK_Renderer", "render_backend_page"],
            );
            add_submenu_page(
                "wbk-main",
                __("Schedule", "webba-booking-lite"),
                __("Schedule", "webba-booking-lite"),
                "read",
                "wbk-calendar",
                ["WBK_Renderer", "render_backend_page"],
            );

            add_submenu_page(
                "wbk-main",
                __("Form Builder", "webba-booking-lite"),
                __("Form Builder", "webba-booking-lite"),
                "manage_options",
                "wbk-form-builder",
                ["WBK_Renderer", "render_backend_page"],
            );

            add_submenu_page(
                "wbk-main",
                __("Form Styler", "webba-booking-lite"),
                __("Form Styler", "webba-booking-lite"),
                "manage_options",
                "wbk-appearance",
                ["WBK_Renderer", "render_backend_page"],
            );
            add_submenu_page(
                "wbk-main",
                __("Email Notifications", "webba-booking-lite"),
                __("Email Notifications", "webba-booking-lite"),
                "manage_options",
                "wbk-email-templates",
                ["WBK_Renderer", "render_backend_page"],
            );
            add_submenu_page(
                "wbk-main",
                __("Pricing Rules", "webba-booking-lite"),
                __("Pricing Rules", "webba-booking-lite"),
                "manage_options",
                "wbk-pricing-rules",
                ["WBK_Renderer", "render_backend_page"],
            );

            add_submenu_page(
                "wbk-main",
                __("Coupons", "webba-booking-lite"),
                __("Coupons", "webba-booking-lite"),
                "manage_options",
                "wbk-coupons",
                ["WBK_Renderer", "render_backend_page"],
            );

            add_submenu_page(
                'wbk-main',
                __('Gift Cards', 'webba-booking-lite'),
                __('Gift Cards', 'webba-booking-lite'),
                'manage_options',
                'wbk-gift-cards',
                ['WBK_Renderer', 'render_backend_page'],
            );

            add_submenu_page(
                "wbk-main",
                __("Connected calendars", "webba-booking-lite"),
                __("Connected calendars", "webba-booking-lite"),
                "read",
                "wbk-connected-calendars",
                ["WBK_Renderer", "render_backend_page"],
            );

            if (wbk_is_assistance_lab_available()) {
                add_submenu_page(
                    "wbk-main",
                    __("Assistance Lab", "webba-booking-lite"),
                    __("Assistance Lab", "webba-booking-lite"),
                    "manage_options",
                    "wbk-assistance-lab",
                    ["WBK_Renderer", "render_backend_page"],
                );
            }

            /**
             * Filters additional submenu pages registered under the Webba Booking menu.
             * Each page: ['page_title', 'menu_title', 'capability', 'menu_slug', 'callback' (optional)].
             *
             * @param array $pages    Extra submenu pages (empty by default).
             * @param bool  $is_admin Whether the current user can manage options.
             */
            $extra_submenu_pages = apply_filters("wbk_admin_submenu_pages", [], $is_admin);
            if (is_array($extra_submenu_pages)) {
                foreach ($extra_submenu_pages as $extra_page) {
                    if (
                        !is_array($extra_page) ||
                        empty($extra_page["menu_slug"]) ||
                        empty($extra_page["menu_title"])
                    ) {
                        continue;
                    }
                    add_submenu_page(
                        "wbk-main",
                        isset($extra_page["page_title"])
                            ? $extra_page["page_title"]
                            : $extra_page["menu_title"],
                        $extra_page["menu_title"],
                        isset($extra_page["capability"]) ? $extra_page["capability"] : "manage_options",
                        $extra_page["menu_slug"],
                        isset($extra_page["callback"])
                            ? $extra_page["callback"]
                            : ["WBK_Renderer", "render_backend_page"],
                    );
                }
            }

            $hook = add_submenu_page(
                "wbk-main",
                __("Settings", "webba-booking-lite"),
                __("Settings", "webba-booking-lite"),
                "manage_options",
                "wbk-options",
                ["WBK_Renderer", "render_backend_page"],
            );

            add_action("load-" . $hook, [$this, "settings_updated"]);

            global $submenu;
            unset($submenu["wbk-main"][0]);
        }
    }

    /**
     * Reorder the admin submenu items
     */
    public function reorderAdminSubmenu(): void
    {
        global $submenu;
        if (!isset($submenu["wbk-main"]) || !is_array($submenu["wbk-main"])) {
            return;
        }
        $order = [
            "wbk-dashboard",
            "wbk-services",
            "wbk-appointments",
            "wbk-calendar",
            "wbk-form-builder",
            "wbk-appearance",
            "wbk-email-templates",
            "wbk-pricing-rules",
            "wbk-coupons",
            'wbk-gift-cards',
            "wbk-gg-calendars",
            ...wbk_is_assistance_lab_available() ? ["wbk-assistance-lab"] : [],
        ];
        $ordered = [];
        foreach ($order as $slug) {
            foreach ($submenu["wbk-main"] as $item) {
                if (isset($item[2]) && $item[2] === $slug) {
                    $ordered[] = $item;
                    break;
                }
            }
        }
        foreach ($submenu["wbk-main"] as $item) {
            $slug = isset($item[2]) ? $item[2] : "";
            if ($slug !== "wbk-options" && !in_array($slug, $order, true)) {
                $ordered[] = $item;
            }
        }
        foreach ($submenu["wbk-main"] as $item) {
            if (isset($item[2]) && $item[2] === "wbk-options") {
                $ordered[] = $item;
                break;
            }
        }
        $my_account = __("My Account", "webba-booking-lite");
        $support = __("Support", "webba-booking-lite");
        foreach ($ordered as $key => $item) {
            $slug = isset($item[2]) ? $item[2] : "";
            $title = isset($item[0]) ? $item[0] : "";
            if (
                $slug === "wbk-main-account" ||
                $slug === "account" ||
                strip_tags($title) === "Account"
            ) {
                $ordered[$key][0] = $my_account;
            }
            if (
                $slug === "wbk-main-contact" ||
                $slug === "contact" ||
                strip_tags($title) === "Contact Us"
            ) {
                $ordered[$key][0] = $support;
            }
        }
        $submenu["wbk-main"] = array_values($ordered);
    }

    protected function is_edit_page($new_edit = null)
    {
        global $pagenow;
        //make sure we are on the backend
        if (!is_admin()) {
            return false;
        }
        if ($new_edit == "edit") {
            return in_array($pagenow, ["post.php"]);
        } elseif ($new_edit == "new") {
            return in_array($pagenow, ["post-new.php"]);
        } else {
            return in_array($pagenow, ["post.php", "post-new.php"]);
        }
    }
    public function admin_notices()
    {
        echo WBK_Admin_Notices::setup_required();
        echo WBK_Admin_Notices::sms_compability();
        echo WBK_Admin_Notices::stripe_conflict();
    }

    public function handle_admin_redirects()
    {
        // Handle Gmail OAuth callback / revoke return
        if (isset($_GET["gmail_auth"])) {
            if (!current_user_can("manage_options")) {
                wp_die("You are not authorized to manage Gmail authorization.");
            }

            $gmail_auth = sanitize_text_field(wp_unslash($_GET["gmail_auth"]));

            if ($gmail_auth === "success") {
                update_option("wbk_from_email", "");
                if (class_exists("WBK_Mailer")) {
                    WBK_Mailer::clear_gmail_token_cache();
                }
            } elseif ($gmail_auth === "revoked") {
                update_option("wbk_gmail_email", "");
                if (class_exists("WBK_Mailer")) {
                    WBK_Mailer::clear_gmail_token_cache();
                }
            }

            update_option("wbk_mailer", "gmail");

            wp_redirect(
                admin_url(
                    "admin.php?page=wbk-options&open_section=wbk_notifications_settings_section&open_tab=email&wbk_mailer=gmail&wbk_from_email=",
                ),
            );
            exit();
        }

        // Handle Google Calendar revocation redirect
        if (isset($_GET["revoke-gg-calendar"]) && is_numeric($_GET["revoke-gg-calendar"])) {
            if (!current_user_can("manage_options")) {
                wp_die("You are not authorized to revoke Google Calendar tokens.");
            }
            $calendar_id = intval($_GET["revoke-gg-calendar"]);
            $google = new WBK_Google_Calendar_Processor($calendar_id);
            $google->clear_access_token();

            wp_redirect(admin_url("admin.php?page=wbk-connected-calendars"));
            exit();
        }

        // Handle Outlook Calendar revocation redirect
        if (
            isset($_GET["revoke-outlook-calendar"]) &&
            is_numeric($_GET["revoke-outlook-calendar"])
        ) {
            if (!current_user_can("manage_options")) {
                wp_die("You are not authorized to revoke Outlook Calendar tokens.");
            }
            $calendar_id = intval($_GET["revoke-outlook-calendar"]);
            $outlook = new WBK_Outlook_Calendar_Processor($calendar_id);
            $outlook->clear_access_token();

            wp_redirect(admin_url("admin.php?page=wbk-connected-calendars"));
            exit();
        }

        if (!current_user_can("manage_options") || !class_exists("WBK_Webba_Connect")) {
            return;
        }

        $webba_connect = new WBK_Webba_Connect();
        $options_url = admin_url("admin.php?page=wbk-options");

        if (isset($_GET["facebook_auth"]) && $_GET["facebook_auth"] === "success") {
            $payload = isset($_GET["fb_payload"])
                ? wp_unslash((string) $_GET["fb_payload"])
                : "";

            // Legacy encrypted payload callback (kept for older Connect builds).
            if ($payload !== "") {
                $webba_connect->store_facebook_token_from_callback($payload);
            }

            // Google-style restore: tokens live on Connect; mirror a short-lived cache locally.
            $token_data = $webba_connect->fetch_facebook_access_token_from_webba_connect(
                "whatsapp",
            );
            if (is_array($token_data) && !empty($token_data["access_token"])) {
                if (class_exists("WBK_WhatsApp")) {
                    WBK_WhatsApp::validate_access_token(
                        (string) $token_data["access_token"],
                    );
                }
            } else {
                $webba_connect->inspect_facebook_access_token();
            }

            wp_redirect($options_url);
            exit();
        }

        if (isset($_GET["facebook_auth"]) && $_GET["facebook_auth"] === "revoked") {
            $webba_connect->clear_local_facebook_access_token();
            wp_redirect($options_url);
            exit();
        }

        if (isset($_GET["revoke-whatsapp"])) {
            $webba_connect->clear_local_facebook_access_token();
            wp_redirect($options_url);
            exit();
        }
    }
}

?>
