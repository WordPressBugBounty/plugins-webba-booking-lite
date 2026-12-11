<?php

/**
 * Plugin Name: Webba Booking
 * Plugin URI: https://webba-booking.com
 * Description: Webba Booking is a powerful and easy-to-use WordPress booking plugin made to create, manage and accept online bookings with ease, through a modern and user-friendly booking interface.
 * Version: 6.5.11
 * Author: WebbaPlugins
 * Author URI: https://webba-booking.com
 *   */
// check if accessed directly
if ( !defined( "ABSPATH" ) ) {
    exit;
}
// Added for the capabilities  with the old versions of WordPress
if ( !function_exists( "wp_date" ) ) {
    function wp_date(  $format, $timestamp, $timezone  ) {
        return date_i18n( $format, $timestamp );
    }

}
if ( !class_exists( "WBK_Model_Utils" ) ) {
    include "includes/utilities/class_wbk_model_utils.php";
}
if ( !function_exists( "wbk_fs" ) ) {
    // Create a helper function for easy SDK access.
    function wbk_fs() {
        global $wbk_fs;
        if ( !isset( $wbk_fs ) ) {
            $first_page = "admin.php?page=wbk-options&wbk-activation=true";
            if ( get_option( "wbk_timezone" ) === false ) {
                $first_page .= "&wbk-activation=true";
            }
            WBK_Model_Utils::ensure_db_prefix();
            if ( WBK_Model_Utils::table_exists( "wbk_services" ) ) {
                global $wpdb;
                $services_exists = $wpdb->get_var( "SELECT COUNT(*) FROM " . WBK_Model_Utils::get_db_prefix() . "wbk_services" );
                if ( $services_exists > 0 ) {
                    $first_page = "admin.php?page=wbk-services";
                }
            }
            // Include Freemius SDK.
            require_once dirname( __FILE__ ) . "/freemius/start.php";
            $wbk_fs = fs_dynamic_init( [
                "id"               => "4728",
                "slug"             => "webba-booking-lite",
                "premium_slug"     => "webba-booking",
                "type"             => "plugin",
                "public_key"       => "pk_89934c199e211bbc3aa24e2396ef9",
                "is_premium"       => false,
                "has_addons"       => false,
                "has_paid_plans"   => true,
                "has_affiliation"  => "selected",
                "menu"             => [
                    "slug"        => "wbk-main",
                    "first-path"  => $first_page,
                    "support"     => false,
                    "affiliation" => false,
                ],
                'is_live'          => true,
                'is_org_compliant' => true,
            ] );
        }
        return $wbk_fs;
    }

    // Init Freemius.
    wbk_fs();
    // Signal that SDK was initiated.
    do_action( "wbk_fs_loaded" );
}
if ( !defined( "WP_WEBBA_BOOKING__PLUGIN_DIR" ) ) {
    define( "WP_WEBBA_BOOKING__PLUGIN_DIR", dirname( __FILE__ ) );
    define( "WP_WEBBA_BOOKING__PLUGIN_URL", plugins_url( plugin_basename( WP_WEBBA_BOOKING__PLUGIN_DIR ) ) );
}
if ( !defined( "WP_WEBBA_BOOKING__VERSION" ) ) {
    define( "WP_WEBBA_BOOKING__VERSION", "6.5.11" );
}
if ( !function_exists( "wbk_is_assistance_lab_available" ) ) {
    /**
     * Whether the Assistance Lab developer package is present.
     * Remove assistantlab/ from production builds to hide the feature.
     */
    function wbk_is_assistance_lab_available() : bool {
        static $available = null;
        if ( $available === null ) {
            $available = is_dir( WP_WEBBA_BOOKING__PLUGIN_DIR . "/assistantlab" );
        }
        return $available;
    }

}
if ( !function_exists( "wbk_is_assistance_available" ) ) {
    /**
     * Whether the user-facing Assistance chat is enabled.
     */
    function wbk_is_assistance_available() : bool {
        return (bool) apply_filters( "wbk_assistance_available", true );
    }

}
if ( !function_exists( "wbk_get_react_admin_asset_version" ) ) {
    /**
     * Cache-bust the React admin bundle during local webpack rebuilds.
     */
    function wbk_get_react_admin_asset_version() : string {
        $build_dir = WP_WEBBA_BOOKING__PLUGIN_DIR . "/build/admin";
        $js_path = $build_dir . "/index.js";
        $css_path = $build_dir . "/index.css";
        return WP_WEBBA_BOOKING__VERSION . "." . max( ( file_exists( $js_path ) ? (int) filemtime( $js_path ) : 0 ), ( file_exists( $css_path ) ? (int) filemtime( $css_path ) : 0 ) );
    }

}
if ( !function_exists( "wbk_get_react_frontend_asset_version" ) ) {
    /**
     * Cache-bust the React frontend bundle during local webpack rebuilds.
     */
    function wbk_get_react_frontend_asset_version() : string {
        $build_dir = WP_WEBBA_BOOKING__PLUGIN_DIR . "/build/frontend";
        $js_path = $build_dir . "/index.js";
        $css_path = $build_dir . "/index.css";
        return WP_WEBBA_BOOKING__VERSION . "." . max( ( file_exists( $js_path ) ? (int) filemtime( $js_path ) : 0 ), ( file_exists( $css_path ) ? (int) filemtime( $css_path ) : 0 ) );
    }

}
if ( !function_exists( "wbk_get_react_booking_management_asset_version" ) ) {
    /**
     * Cache-bust the booking management frontend bundle during local webpack rebuilds.
     */
    function wbk_get_react_booking_management_asset_version() : string {
        $build_dir = WP_WEBBA_BOOKING__PLUGIN_DIR . "/build/booking-management";
        $js_path = $build_dir . "/index.js";
        $css_path = $build_dir . "/index.css";
        return WP_WEBBA_BOOKING__VERSION . "." . max( ( file_exists( $js_path ) ? (int) filemtime( $js_path ) : 0 ), ( file_exists( $css_path ) ? (int) filemtime( $css_path ) : 0 ) );
    }

}
if ( !function_exists( "wbk_plugins_loaded" ) && !function_exists( "wbk_load_textdomain" ) ) {
    include "vendor/autoload.php";
    include "includes/wbkdata/autoload.php";
    include "includes/wbkdata_extensions/wbkdata_hooks.php";
    include "deprecated/class_wbk_entity.php";
    include "includes/class_wbk_backend.php";
    include "includes/class-wbk-rest-cache-prevention.php";
    include "deprecated/class_wbk_appointment_deprecated.php";
    include "deprecated/class_wbk_service_deprecated.php";
    include "deprecated/class_wbk_db_utils.php";
    include "deprecated/class_wbk_email_notifications.php";
    include "includes/backend/class_wbk_admin_notices.php";
    include "includes/backend/class-wbk-admin-notices.php";
    require "deprecated/wbk_wording.php";
    require "deprecated/class_wbk_date_time_utils.php";
    include "includes/class_wbk_webba_connect.php";
    include "includes/class-wbk-feature-gate.php";
    include "includes/class-wbk-remote-config.php";
    if ( get_option( "wbk_stripe_publishable_key", "" ) != "" || get_option( "wbk_stripe_sandbox_publishable_key", "" ) != null ) {
        require "includes/third-parties/class_wbk_stripe.php";
    } else {
        require "includes/third-parties/class_wbk_stripe_blank.php";
    }
    require "includes/third-parties/class_wbk_stripe_delayed_payment.php";
    if ( class_exists( "WBK_Stripe_Delayed_Payment" ) ) {
        new WBK_Stripe_Delayed_Payment();
    }
    if ( get_option( "wbk_square_application_id", "" ) != "" || get_option( "wbk_square_sandbox_application_id", "" ) != "" ) {
        require "includes/third-parties/class_wbk_square.php";
    } else {
        require "includes/third-parties/class_wbk_square_blank.php";
    }
    require "includes/third-parties/class_wbk_woocommerce.php";
    require "includes/third-parties/class_wbk_gg_blank.php";
    require "includes/third-parties/class_wbk_mollie_blank.php";
    if ( version_compare( PHP_VERSION, "7.4.0" ) >= 0 ) {
        if ( WBK_Feature_Gate::have_required_plan( "premium" ) ) {
            include "includes/third-parties/class_wbk_zoom.php";
        } else {
            include "includes/third-parties/class_wbk_zoom_blank.php";
        }
    } else {
        include "includes/third-parties/class_wbk_zoom_blank.php";
    }
    // Zapier outbound webhooks
    if ( WBK_Feature_Gate::have_required_plan( "premium" ) ) {
        include "includes/third-parties/class_wbk_zapier.php";
    } else {
        include "includes/third-parties/class_wbk_zapier_blank.php";
    }
    if ( class_exists( "WBK_Zapier" ) ) {
        new WBK_Zapier();
    }
    include "includes/third-parties/class_wbk_whatsapp_blank.php";
    add_action( "template_redirect", "wbk_template_redirect" );
    function wbk_template_redirect() {
        if ( isset( $_GET["wbk_zoom_auth"] ) && isset( $_GET["code"] ) ) {
            if ( class_exists( "WBK_Zoom" ) ) {
                $wbk_zoom = new WBK_Zoom();
                $wbk_zoom->generate_access_token( $_GET["code"] );
                wp_redirect( get_admin_url( null, "admin.php?page=wbk-options&tab=wbk_zoom_settings_section" ) );
            }
        }
    }

    // Utilities
    include "includes/utilities/class_wbk_time_math_utils.php";
    include "includes/utilities/class_wbk_user_utils.php";
    include "includes/utilities/class-wbk-model-updater.php";
    include "includes/utilities/class-wbk-format-utils.php";
    include "includes/utilities/class_wbk_validator.php";
    include "includes/utilities/class-wbk-form-builder-utils.php";
    include "includes/utilities/class-wbk-appearance-utils.php";
    include "includes/utilities/class_wbk_options_utils.php";
    include "includes/utilities/class-wbk-availability-exceptions-utils.php";
    // Data
    include "includes/data/class-wbk-model-object.php";
    include "includes/data/class-wbk-service.php";
    include "includes/data/class-wbk-location.php";
    include "includes/data/class-wbk-staff-member.php";
    include "includes/data/class-wbk-form.php";
    include "includes/data/class-wbk-service-category.php";
    include "includes/data/class-wbk-extra.php";
    include "includes/data/class-wbk-coupon.php";
    include "includes/data/class-wbk-gift-card.php";
    include "includes/data/class-wbk-gift-card-design.php";
    include "includes/data/class-wbk-package-product.php";
    include "includes/data/class-wbk-customer-package.php";
    include "includes/data/class-wbk-email-template.php";
    include "includes/data/class-wbk-pricing-rule.php";
    include "includes/data/class-wbk-booking.php";
    include "includes/data/class-wbk-unit.php";
    include "includes/data/class-wbk-model.php";
    include "includes/data/class-wbk_time_slot.php";
    include "includes/data/class-wbk-connected-calendar.php";
    include "includes/wbkdata_extensions/class-wbk-model-relation-handler.php";
    // factories
    include "includes/utilities/class-wbk-booking-factory.php";
    // Processors
    include "includes/processors/class-wbk-schedule-processor.php";
    require_once "includes/processors/class-wbk-connected-calendar-processor.php";
    include "includes/processors/class-wbk-outlook-calendar-processor.php";
    include "includes/processors/class-wbk-google-calendar-processor.php";
    include "includes/utilities/class-wbk-credential-crypto.php";
    include "includes/caldav/class-wbk-caldav-url-validator.php";
    include "includes/caldav/class-wbk-caldav-client.php";
    include "includes/caldav/class-wbk-caldav-discovery.php";
    include "includes/caldav/class-wbk-caldav-event.php";
    include "includes/processors/class-wbk-icloud-sync-orchestrator.php";
    include "includes/processors/class-wbk-icloud-calendar-processor.php";
    WBK_Icloud_Sync_Orchestrator::init();
    include "includes/processors/class-wbk-price-processor.php";
    include "includes/processors/class-wbk-placeholder-processor.php";
    include "includes/processors/class-wbk-options-processor.php";
    include "includes/processors/class-wbk-email-processor.php";
    include "includes/processors/class-wbk-push-processor.php";
    include "includes/processors/class-wbk-wait-list-processor.php";
    include "includes/processors/class-wbk-package-processor.php";
    include "includes/utilities/class-wbk-mailer.php";
    include "includes/processors/class-wbk-pdf-processor.php";
    include "includes/processors/class-wbk-qr-code-processor.php";
    include "includes/processors/class-wbk-translation-processor.php";
    include "includes/processors/class-wbk-unit-availability-processor.php";
    include "includes/class-wbk-assistance.php";
    include "includes/class-wbk-assistance-connect.php";
    include "includes/class-wbk-ai-tasks.php";
    if ( wbk_is_assistance_lab_available() ) {
        include WP_WEBBA_BOOKING__PLUGIN_DIR . "/assistantlab/load.php";
    }
    // Request manager
    include "includes/class-wbk-reset-all-data.php";
    include "includes/class-wbk-backup.php";
    WBK_Backup::init();
    include "includes/class-wbk-request-manager.php";
    // user controller
    include "includes/class-wbk-booking-user.php";
    // Assets manager
    include "includes/class-wbk-assets-manager.php";
    // Renderer
    include "includes/class-wbk-renderer.php";
    include "includes/class-wbk-gutenberg-booking-form-block.php";
    include "includes/class-wbk-gutenberg-package-form-block.php";
    include "includes/class-wbk-gutenberg-booking-management-block.php";
    include "includes/backend/class-wbk-nav-menu.php";
    // Frontend
    include "includes/class_wbk_frontend_booking.php";
    // Widgets
    $elementor_integration_file = WP_WEBBA_BOOKING__PLUGIN_DIR . "/includes/widgets/class-wbk-elementor-integration.php";
    if ( file_exists( $elementor_integration_file ) ) {
        include_once $elementor_integration_file;
    }
    $divi_integration_file = WP_WEBBA_BOOKING__PLUGIN_DIR . "/includes/widgets/class-wbk-divi-integration.php";
    if ( file_exists( $divi_integration_file ) ) {
        include_once $divi_integration_file;
    }
    // Mixpanel
    include "includes/class_wbk_mixpanel.php";
    add_action( "init", "wbk_init", 30 );
    add_action( "wbk_daily_event", "wbk_daily" );
    add_action(
        "wbk_gift_card_created_from_payment",
        ["WBK_Email_Processor", "on_gift_card_purchased"],
        10,
        1
    );
    add_action(
        "wbk_customer_package_created",
        ["WBK_Email_Processor", "on_customer_package_created"],
        10,
        2
    );
    add_action(
        "wbk_package_credits_restored",
        ["WBK_Email_Processor", "on_package_credits_restored"],
        10,
        3
    );
    WBK_Remote_Config::init();
    WBK_Mailer::init();
    WBK_Push_Processor::init();
    add_action( "plugins_loaded", "wbk_plugins_loaded", 10 );
    add_action( "init", "wbk_regular_routine", 40 );
    add_filter(
        "wbkdata_strings",
        "wbk_wbkdata_strings",
        10,
        1
    );
    add_action( "init", "wbk_admin_permission", 9 );
    // Wizard + Onboarding + Visual tour
    include "includes/class_wbk_wizard.php";
    include "includes/class-wbk-setup-checklist.php";
    include "includes/class-wbk-feature-tour.php";
    $wbk_request_manager = new WBK_Request_Manager();
    $wbk_rest_cache_prevention = new WBK_REST_Cache_Prevention();
    $wbk_model = new WBK_Model();
    $wbk_model_relation_destroyer = new WBK_Model_Relation_Destroyer();
    $wbk_admin_notices = new WBK_Admin_Notices2();
    if ( class_exists( "WBK_Elementor_Integration" ) ) {
        $wbk_elementor_integration = new WBK_Elementor_Integration();
    }
    if ( class_exists( "WBK_Divi_Integration" ) ) {
        $wbk_divi_integration = new WBK_Divi_Integration();
    }
    // init frontend / backend
    if ( is_admin() ) {
        $backend = new WBK_Backend();
    } else {
        $frontend = new WBK_Frontend_Booking();
    }
    $wizard = new WBK_Wizard();
    $setup_checklist = new WBK_Setup_Checklist();
    $feature_tour = new WBK_Feature_Tour();
    $wbk_nav_menu = new WBK_Nav_Menu();
    $js_array = [[
        "backend",
        [
            "wbk-services",
            "wbk-email-templates",
            "wbk-service-categories",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-pricing-rules"
        ],
        "wbk-tinymce",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-tinymce.js",
        ["wp-tinymce"],
        WP_WEBBA_BOOKING__VERSION
    ], [
        "backend",
        [
            "wbk-services",
            "wbk-email-templates",
            "wbk-service-categories",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-pricing-rules"
        ],
        "jquery-repeater",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/vendor/jquery.repeater/jquery.repeater.min.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ], [
        "backend",
        [
            "wbk-services",
            "wbk-email-templates",
            "wbk-service-categories",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-pricing-rules"
        ],
        "jquery-repeater",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/vendor/jquery.repeater/jquery.repeater.min.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ]];
    $js_array[] = [
        "frontend",
        null,
        "wbk-common-script",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-form.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "frontend",
        null,
        "wbk-validator",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-validator.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "frontend5",
        null,
        "wbk-validator",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-validator.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    if ( get_option( "wbk_phone_mask", "enabled" ) == "enabled" ) {
        $js_array[] = [
            "frontend",
            null,
            "jquery-maskedinput",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.maskedinput.min.js",
            ["jquery", "jquery-ui-core", "jquery-effects-core"],
            WP_WEBBA_BOOKING__VERSION
        ];
        $js_array[] = [
            "backend",
            ["wbk-schedule", "wbk-options", "wbk-calendar"],
            "jquery-maskedinput",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.maskedinput.min.js",
            ["jquery", "jquery-ui-core", "jquery-effects-core"],
            WP_WEBBA_BOOKING__VERSION
        ];
    } elseif ( get_option( "wbk_phone_mask", "enabled" ) == "enabled_mask_plugin" ) {
        $js_array[] = [
            "frontend",
            null,
            "jquery-maskedinput",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.mask.js",
            ["jquery", "jquery-ui-core", "jquery-effects-core"],
            WP_WEBBA_BOOKING__VERSION
        ];
        $js_array[] = [
            "backend",
            null,
            "jquery-maskedinput",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.mask.js",
            ["jquery", "jquery-ui-core", "jquery-effects-core"],
            WP_WEBBA_BOOKING__VERSION
        ];
    }
    $js_array[] = [
        "frontend",
        null,
        "wbk-frontend",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-frontend.js",
        ["jquery", "jquery-ui-core", "jquery-effects-core"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "frontend5",
        null,
        "wbk-vendor",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/vendor.js",
        ["jquery", "jquery-ui-core", "jquery-effects-core"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "frontend5",
        null,
        "wbk-frontend",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk5-frontend.js",
        [
            "jquery",
            "jquery-ui-core",
            "jquery-effects-core",
            "wbk-vendor"
        ],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "frontend6",
        null,
        "wbk-frontend-v6-script",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/frontend/index.js",
        ["wp-element", "wp-api-fetch", "wp-data"],
        wbk_get_react_frontend_asset_version()
    ];
    $js_array[] = [
        "booking-management",
        null,
        "wbk-booking-management-script",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/booking-management/index.js",
        [
            "wp-element",
            "wp-api-fetch",
            "wp-data",
            "wp-i18n",
            "editor",
            "wp-tinymce"
        ],
        wbk_get_react_booking_management_asset_version()
    ];
    $css_array = [];
    $css_array[] = [
        "frontend5",
        null,
        "wbk-frontend-style-custom",
        content_url() . "/webba_booking_style/wbk5-frontend-custom-style.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend6",
        null,
        "wbk-frontend-style-config",
        content_url() . "/webba_booking_style/wbk6-frontend-config.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "backend",
        ["wbk-appearance"],
        "wbk-frontend-style-config",
        content_url() . "/webba_booking_style/wbk6-frontend-config.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend",
        null,
        "wbk-frontend-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk-frontend-default-style.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend",
        null,
        "picker-classic",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/classic.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend",
        null,
        "picker-classic-date",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/classic.date.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend5",
        null,
        "picker-classic",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/classic.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "frontend5",
        null,
        "picker-classic-date",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/classic.date.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "backend",
        [
            "wbk-schedule",
            "wbk-options",
            "wbk-gg-calendars",
            "wbk-connected-calendars",
            "wbk-form-builder",
            "wbk-appearance",
            "wbk-services",
            "wbk-pricing-rules",
            "wbk-appointments",
            "wbk-calendar",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-service-categories",
            "wbk-email-templates",
            "wbk-dashboard",
            "wbk-assistance-lab",
            "wbk-spa",
            "wbk-locations",
            "wbk-staff-members"
        ],
        "wbk-backend-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk5-backend.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "backend",
        ["__wbk-schedule", "wbk-options", "wbk-gg-calendars"],
        "chosen-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/chosen.min.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $css_array[] = [
        "backend",
        [
            "wbk-schedule",
            "wbk-options",
            "wbk-gg-calendars",
            "wbk-calendar"
        ],
        "multidate-picker-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/jquery.datepick.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    if ( isset( $_GET["wbk-activation"] ) ) {
        $css_array[] = [
            "backend",
            ["wbk-options", "wbk-calendar"],
            "wbk-wizard-style",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/build/wizard_page/index.css",
            [],
            WP_WEBBA_BOOKING__VERSION
        ];
    }
    if ( isset( $_GET["tools"] ) ) {
        $css_array[] = [
            "backend",
            ["wbk-options", "wbk-calendar"],
            "wbk-backend-style-old",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk-backend.css",
            [],
            WP_WEBBA_BOOKING__VERSION
        ];
    }
    $css_array[] = [
        "backend",
        [
            "wbk-dashboard",
            "wbk-services",
            "wbk-service-categories",
            "wbk-email-templates",
            "wbk-appointments",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-gg-calendars",
            "wbk-connected-calendars",
            "wbk-pricing-rules",
            "wbk-form-builder",
            "wbk-appearance",
            "wbk-calendar",
            "wbk-options",
            "wbk-locations",
            "wbk-staff-members"
        ],
        "wbk-admin-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/admin/index.css",
        [],
        wbk_get_react_admin_asset_version()
    ];
    $js_array[] = [
        "backend",
        [
            "wbk-gg-calendars",
            "wbk-connected-calendars",
            "wbk-services",
            "wbk-pricing-rules",
            "wbk-appointments",
            "wbk-coupons",
            "wbk-gift-cards",
            "wbk-email-templates",
            "wbk-dashboard",
            "wbk-form-builder",
            "wbk-appearance",
            "wbk-calendar",
            "wbk-options",
            "wbk-locations",
            "wbk-staff-members"
        ],
        "wbk-react-admin",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/admin/index.js",
        [
            "wp-element",
            "wp-api-fetch",
            "wp-data",
            "editor",
            "wp-tinymce"
        ],
        wbk_get_react_admin_asset_version()
    ];
    if ( wbk_is_assistance_lab_available() && class_exists( "WBK_Assistance_Lab" ) ) {
        $assistance_lab_asset_version = WBK_Assistance_Lab::get_asset_version();
        $css_array[] = [
            "backend",
            ["wbk-assistance-lab"],
            "wbk-assistance-lab-style",
            WBK_Assistance_Lab::get_build_css_url(),
            [],
            $assistance_lab_asset_version
        ];
        $js_array[] = [
            "backend",
            ["wbk-assistance-lab"],
            "wbk-react-assistance-lab",
            WBK_Assistance_Lab::get_build_js_url(),
            ["wp-element", "wp-api-fetch"],
            $assistance_lab_asset_version
        ];
    }
    $js_array[] = [
        "backend",
        ["wbk-schedule", "wbk-options", "wbk-calendar"],
        "jquery-plugin-wbk",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.plugin.js",
        ["jquery", "jquery-ui-core", "jquery-effects-core"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-schedule", "wbk-options", "wbk-calendar"],
        "wbk-schedule",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-schedule.js",
        ["jquery", "jquery-ui-core", "jquery-ui-dialog"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-schedule", "wbk-options", "wbk-calendar"],
        "wbk-validator",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-validator.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        [
            "wbk-schedule",
            "wbk-options",
            "wbk-appearance",
            "wbk-calendar"
        ],
        "wbk5-backend-plugins",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk5-backend-plugins.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-options", "wbk-calendar"],
        "wbk-options",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk-options.js",
        ["jquery", "wbk5-backend-plugins"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-appearance", "wbk-dashboard"],
        "wbk5-backend-script",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk5-backend.js",
        [
            "jquery",
            "jquery-ui-core",
            "jquery-effects-core",
            "jquery-effects-slide"
        ],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-schedule", "wbk-options"],
        "wbk-chosen",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/chosen.jquery.min.js",
        ["jquery", "jquery-ui-core", "jquery-ui-tabs"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        ["wbk-schedule", "wbk-options"],
        "multidate-picker",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/jquery.datepick.min.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    if ( get_option( "wbk_form_layout", "default" ) == "default" ) {
        $css_array[] = [
            "frontend5",
            null,
            "wbk-frontend5-style",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk5-frontend-760-style.css",
            [],
            WP_WEBBA_BOOKING__VERSION
        ];
    } else {
        $css_array[] = [
            "frontend5",
            null,
            "wbk-frontend5-style",
            WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk5-frontend-600-style.css",
            [],
            WP_WEBBA_BOOKING__VERSION
        ];
    }
    $css_array[] = [
        "frontend6",
        null,
        "wbk-frontend6",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/frontend/index.css",
        [],
        wbk_get_react_frontend_asset_version()
    ];
    $css_array[] = [
        "booking-management",
        null,
        "wbk-booking-management-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/build/booking-management/index.css",
        [],
        wbk_get_react_booking_management_asset_version()
    ];
    $css_array[] = [
        "backend",
        ["wbk-appearance"],
        "wbk-frontend5-style",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/css/wbk5-frontend-760-style.css",
        [],
        WP_WEBBA_BOOKING__VERSION
    ];
    $js_array[] = [
        "backend",
        "all",
        "wbk-admin-notices",
        WP_WEBBA_BOOKING__PLUGIN_URL . "/public/js/wbk_admin_notices.js",
        ["jquery"],
        WP_WEBBA_BOOKING__VERSION
    ];
    $wbk_assets_manager = new WBK_Assets_Manager($css_array, $js_array);
}
// activation/deactivation hooks
register_activation_hook( __FILE__, "wbk_activate" );
register_deactivation_hook( __FILE__, "wbk_deactivate" );
register_uninstall_hook( __FILE__, "wbk_uninstall" );
// localization and attachements cleanup
if ( !function_exists( "wbk_plugins_loaded" ) ) {
    function wbk_plugins_loaded() {
        $translation_processor = new WBK_Translation_Processor();
        WBK_Model_Utils::cleanup_attachements();
        load_plugin_textdomain( "webba-booking-lite", false, dirname( plugin_basename( __FILE__ ) ) . "/languages/" );
    }

}
if ( !function_exists( "wbk_get_translation_string" ) ) {
    function wbk_get_translation_string(  $option, $key, $default_value  ) {
        $string = get_option( $option, __( $default_value, "webba-booking-lite" ) );
        if ( $string == "" ) {
            global $wbk_wording;
            $string = sanitize_text_field( $wbk_wording[$key] );
        }
        return $string;
    }

}
if ( !function_exists( "wbk_activate" ) ) {
    function wbk_activate() {
        WBK_Model_Utils::ensure_db_prefix();
        WBK_Model::create_tables();
        $model = new WBK_Model();
        $model->initalize_model();
        WBK_Model_Updater::run_update();
    }

}
if ( !function_exists( "wbk_daily" ) ) {
    function wbk_daily() {
        $noifications = new WBK_Email_Notifications(0, 0);
        $noifications->send( "daily" );
        // email remidners
        $days_before = intval( get_option( "wbk_email_reminder_days", "1" ) );
        $service_ids = WBK_Model_Utils::get_service_ids();
        if ( is_array( $service_ids ) && count( $service_ids ) > 0 ) {
            foreach ( $service_ids as $service_id ) {
                $booking_ids = WBK_Model_Utils::get_future_bookings_for_service( $service_id, 1 );
                WBK_Email_Processor::send( $booking_ids, "admin_reminder" );
                WBK_Push_Processor::send( $booking_ids, "admin_reminder" );
                if ( $days_before == 1 ) {
                    $booking_groups = WBK_Model_Utils::group_bookings_by_email( $booking_ids );
                    foreach ( $booking_groups as $booking_group ) {
                        WBK_Email_Processor::send( $booking_group, "customer_reminder" );
                    }
                }
            }
        }
        if ( $days_before > 1 ) {
            $service_ids = WBK_Model_Utils::get_service_ids();
            foreach ( $service_ids as $service_id ) {
                $booking_ids = WBK_Model_Utils::get_future_bookings_for_service( $service_id, $days_before );
                $booking_groups = WBK_Model_Utils::group_bookings_by_email( $booking_ids );
                foreach ( $booking_groups as $booking_group ) {
                    WBK_Email_Processor::send( $booking_group, "customer_reminder" );
                }
            }
        }
        WBK_Email_Processor::send_scheduled_gift_cards();
        WBK_Email_Processor::send_scheduled_package_notices();
    }

}
if ( !function_exists( "wbk_init" ) ) {
    if ( is_plugin_active( "webba-booking-lite/webba-booking-lite.php" ) && is_plugin_active( "webba-booking/webba-booking-lite.php" ) ) {
        add_action( "admin_notices", "wbk_deactivation_alert" );
    }
    function wbk_init() {
        WBK_Model_Updater::create_ht_file();
        WBK_Model_Updater::run_update();
        add_filter(
            "register_block_type_args",
            ["WBK_Gutenberg_Booking_Form_Block", "filter_block_type_args"],
            10,
            2
        );
        register_block_type( __DIR__ . DIRECTORY_SEPARATOR . "build" . DIRECTORY_SEPARATOR . "block", [
            "render_callback" => ["WBK_Gutenberg_Booking_Form_Block", "render"],
        ] );
        register_block_type( __DIR__ . DIRECTORY_SEPARATOR . "build" . DIRECTORY_SEPARATOR . "packages-block", [
            "render_callback" => ["WBK_Gutenberg_Package_Form_Block", "render"],
        ] );
        register_block_type( __DIR__ . DIRECTORY_SEPARATOR . "build" . DIRECTORY_SEPARATOR . "booking-management-block", [
            "render_callback" => ["WBK_Gutenberg_Booking_Management_Block", "render"],
        ] );
        WBK_Email_Processor::send_late_notifications( "arrival" );
    }

}
if ( !function_exists( "wbk_deactivate" ) ) {
    function wbk_deactivate() {
        wp_clear_scheduled_hook( "wbk_daily_event" );
        if ( class_exists( "WBK_Icloud_Sync_Orchestrator" ) ) {
            WBK_Icloud_Sync_Orchestrator::clear_legacy_schedule();
        }
    }

}
if ( !function_exists( "wbk_uninstall" ) ) {
    function wbk_uninstall() {
        return;
    }

}
if ( !function_exists( "wbk_deactivation_alert" ) ) {
    function wbk_deactivation_alert() {
        echo '<div class="notice notice-error is-dismissible"><p>Webba Booking: Please deactivate the free version of Webba Booking in order to gain access to premium features. All data and settings are already saved.
        </p><button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>';
    }

}
if ( !function_exists( "wbk_cleanup_attachements" ) ) {
    function wbk_cleanup_attachements() {
        global $wpdb;
        $prefix = $wpdb->prefix;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $prefix . $wpdb->esc_like( "wbk_appointments" ) );
        if ( $wpdb->get_var( $query ) != $prefix . "wbk_appointments" ) {
            return;
        }
        $result = $wpdb->get_results( "Select * from " . $prefix . "wbk_appointments where attachment  <> '' LIMIT 10 ", ARRAY_A );
        foreach ( $result as $item ) {
            $file = json_decode( $item["attachment"] );
            if ( is_array( $file ) ) {
                $file = $file[0];
                try {
                    if ( file_exists( $file ) ) {
                        unlink( $file );
                    }
                } catch ( \Exception $e ) {
                }
                $wpdb->update(
                    get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
                    [
                        "attachment" => "",
                    ],
                    [
                        "id" => $item["id"],
                    ],
                    ["%s"],
                    ["%d"]
                );
            }
        }
    }

}
if ( !function_exists( "wbk_wbkdata_strings" ) ) {
    function wbk_wbkdata_strings(  $input  ) {
        $input["%s is required"] = __( "%s is required", "webba-booking-lite" );
        $input["%s must be a maximum of 256 characters"] = __( "%s must be a maximum of 256 characters", "webba-booking-lite" );
        $input["Value of %s is not acceptable"] = __( "Value of %s is not acceptable", "webba-booking-lite" );
        $input["%s must be a maximum of 65535 characters"] = __( "%s must be a maximum of 65535 characters", "webba-booking-lite" );
        $input["Validation of %s failed"] = __( "Validation of %s failed", "webba-booking-lite" );
        $input["Field %s is empty"] = __( "Field %s is empty", "webba-booking-lite" );
        $input["The following fields are wrong:"] = "The following fields are wrong:";
        $input["Loading..."] = __( "Loading...", "webba-booking-lite" );
        $input["Element not found"] = __( "Element not found", "webba-booking-lite" );
        $input["Bad request"] = __( "Bad request", "webba-booking-lite" );
        $input["Failed"] = __( "Failed", "webba-booking-lite" );
        $input["Forbidden"] = __( "Forbidden", "webba-booking-lite" );
        $input["Please, set at least one filter"] = __( "Please, set at least one filter", "webba-booking-lite" );
        $input["No data available"] = __( "No data available", "webba-booking-lite" );
        $input["Here _START_ to _END_ of _TOTAL_ entries"] = __( "Here _START_ to _END_ of _TOTAL_ entries", "webba-booking-lite" );
        $input["Showing 0 to 0 of 0 entries"] = __( "Showing 0 to 0 of 0 entries", "webba-booking-lite" );
        $input["(filtered from _MAX_ total entries)"] = __( "(filtered from _MAX_ total entries)", "webba-booking-lite" );
        $input["Show _MENU_ entries"] = __( "Show _MENU_ entries", "webba-booking-lite" );
        $input["Processing..."] = __( "Processing...", "webba-booking-lite" );
        $input["Search"] = __( "Search", "webba-booking-lite" );
        $input["No matching records found"] = __( "No matching records found", "webba-booking-lite" );
        $input["First"] = __( "First", "webba-booking-lite" );
        $input["Last"] = __( "Last", "webba-booking-lite" );
        $input["Next"] = __( "Next", "webba-booking-lite" );
        $input["Previous"] = __( "Previous", "webba-booking-lite" );
        $input[": activate to sort column ascending"] = __( ": activate to sort column ascending", "webba-booking-lite" );
        $input[": activate to sort column descending"] = __( ": activate to sort column descending", "webba-booking-lite" );
        $input["Filters for"] = __( "Filters for", "webba-booking-lite" );
        $input["Apply"] = __( "Apply", "webba-booking-lite" );
        $input["Apply and close"] = __( "Apply and close", "webba-booking-lite" );
        $input["Date"] = __( "Date", "webba-booking-lite" );
        $input["Time"] = __( "Time", "webba-booking-lite" );
        $input["Filters"] = __( "Filters", "webba-booking-lite" );
        $input["Save and close"] = __( "Save and close", "webba-booking-lite" );
        $input["New"] = __( "New", "webba-booking-lite" );
        $input["Are you sure?"] = __( "Are you sure?", "webba-booking-lite" );
        $input["Yes, delete it."] = __( "Yes, delete it.", "webba-booking-lite" );
        $input["select option"] = __( "select option", "webba-booking-lite" );
        return $input;
    }

}
if ( !function_exists( "wbk_is5" ) ) {
    function wbk_is5() {
        if ( get_option( "wbk_mode" ) == "webba5" ) {
            return true;
        } else {
            return false;
        }
    }

}
if ( !function_exists( "wbk_is_multi_booking" ) ) {
    function wbk_is_multi_booking() {
        return true;
    }

}
if ( !function_exists( "wbk_regular_routine" ) ) {
    function wbk_regular_routine() {
        WBK_Model_Utils::auto_cancel_bookings();
        WBK_Model_Utils::auto_set_arrived_satus();
    }

}
if ( !function_exists( "wbk_admin_permission" ) ) {
    function wbk_admin_permission() {
        if ( is_admin() && !empty( $_REQUEST["page"] ) && $_REQUEST["page"] == "wbk-dashboard" ) {
            if ( !current_user_can( "manage_options" ) ) {
                http_response_code( 403 );
                die( "Forbidden" );
            }
        }
    }

}
add_action( "current_screen", "wbk_admin_init" );
if ( !function_exists( "wbk_admin_init" ) ) {
    function wbk_admin_init() {
        if ( is_admin() && isset( $_GET["page"] ) && $_GET["page"] == "wbk-main-pricing" ) {
            WBK_Mixpanel::track_event( "pricing page opened", [] );
        }
    }

}
if ( !function_exists( "add_wbk_custom_permission" ) ) {
    function add_wbk_custom_permission(  $permissions  ) {
        $permissions["helpscout"] = [
            "icon-class" => "dashicons dashicons-admin-generic",
            "label"      => wbk_fs()->get_text_inline( "Anonymous Usage Data", "webba-config" ),
            "desc"       => wbk_fs()->get_text_inline( "Anonymous data collected to enhance product functionality and experience", "webba-config" ),
            "priority"   => 16,
        ];
        return $permissions;
    }

    wbk_fs()->add_filter( "permission_list", "add_wbk_custom_permission" );
}
if ( !function_exists( "wbk_get_installed_at" ) ) {
    /**
     * Get the plugin installation timestamp
     *
     * @return int|false Unix timestamp of installation or false if not available
     */
    function wbk_get_installed_at() {
        if ( !function_exists( "wbk_fs" ) ) {
            return false;
        }
        $fs = wbk_fs();
        if ( !is_object( $fs ) ) {
            return false;
        }
        // Get storage from Freemius SDK
        if ( !method_exists( $fs, "get_storage" ) ) {
            return false;
        }
        $storage = $fs->get_storage();
        if ( !is_object( $storage ) ) {
            return false;
        }
        if ( isset( $storage->install_timestamp ) ) {
            return $storage->install_timestamp;
        }
        return false;
    }

}
// build push 4