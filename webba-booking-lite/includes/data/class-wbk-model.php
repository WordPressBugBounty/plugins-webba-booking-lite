<?php

use WbkData\Model;

if (!defined("ABSPATH")) {
    exit();
}

class WBK_Model
{
    /**
     * Whether the init hook for model initialization has already been registered.
     *
     * @var bool
     */
    private static $model_hook_registered = false;

    public function __construct()
    {
        if (self::$model_hook_registered) {
            return;
        }
        self::$model_hook_registered = true;
        add_action("init", [$this, "initalize_model"], 20);
    }
    static function create_tables()
    {
        global $wpdb;
        $prefix = $wpdb->prefix;
        update_option("wbk_db_prefix", $prefix);
        // custom on/off days
        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS " .
                get_option("wbk_db_prefix", "") .
                "wbk_days_on_off (
	            id int unsigned NOT NULL auto_increment PRIMARY KEY,
	            service_id int unsigned NOT NULL,
	            day int unsigned NOT NULL,
	            status int unsigned NOT NULL,
	            UNIQUE KEY id (id)
	        )
	        DEFAULT CHARACTER SET = utf8
	        COLLATE = utf8_general_ci",
        );
        // custom locked timeslots
        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS " .
                get_option("wbk_db_prefix", "") .
                "wbk_locked_time_slots (
	            id int unsigned NOT NULL auto_increment PRIMARY KEY,
	            service_id int unsigned NOT NULL,
	            time int unsigned NOT NULL,
	            connected_id int unsigned NOT NULL default 0,
	            UNIQUE KEY id (id)
	        )
	        DEFAULT CHARACTER SET = utf8
	        COLLATE = utf8_general_ci",
        );

        if (!class_exists("WBK_Migration_Ai_Tasks")) {
            require_once WP_WEBBA_BOOKING__PLUGIN_DIR .
                "/includes/migrations/class-wbk-migration-ai-tasks.php";
        }
        WBK_Migration_Ai_Tasks::run();

        if (!class_exists("WBK_Migration_Push_Subscriptions")) {
            require_once WP_WEBBA_BOOKING__PLUGIN_DIR .
                "/includes/migrations/class-wbk-migration-push-subscriptions.php";
        }
        WBK_Migration_Push_Subscriptions::run();

        if (!class_exists("WBK_Migration_Zapier_Deliveries")) {
            require_once WP_WEBBA_BOOKING__PLUGIN_DIR .
                "/includes/migrations/class-wbk-migration-zapier-deliveries.php";
        }
        WBK_Migration_Zapier_Deliveries::run();

        if (!class_exists("WBK_Migration_Slot_Wait_List")) {
            require_once WP_WEBBA_BOOKING__PLUGIN_DIR .
                "/includes/migrations/class-wbk-migration-slot-wait-list.php";
        }
        WBK_Migration_Slot_Wait_List::run();
    }

    /**
     * Extras keyed by id (integer string or int per DB driver) => name.
     *
     * @return array<string|int, string>
     */
    public static function get_extras()
    {
        global $wpdb;
        $table = get_option("wbk_db_prefix", "") . "wbk_extras";
        $query = $wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table));
        if (!$wpdb->get_var($query) == $table) {
            return [];
        }
        $rows = $wpdb->get_results(
            "SELECT id, name FROM " . $table . " ORDER BY name ASC",
            ARRAY_A,
        );
        $result = [];
        foreach ($rows as $item) {
            $result[$item["id"]] = $item["name"];
        }
        return $result;
    }

    public function initalize_model()
    {
        global $wpdb;
        $db_prefix = $wpdb->prefix;
        update_option("wbk_db_prefix", $db_prefix);

        // create tables if not created
        self::create_tables();

        $date_format = WBK_Date_Time_Utils::get_date_format_backend();

        // // form table definition
        // $table = new WbkData\Model($db_prefix . "wbk_forms");
        // $table->set_single_item_name(__("Form", "webba-booking-lite"));
        // $table->set_multiple_item_name(__("Forms", "webba-booking-lite"));
        // $table->sections["general"] = __("General", "webba-booking-lite");
        // $table->add_field(
        //     "form_name",
        //     "name",
        //     __("Form name", "webba-booking-lite"),
        //     "text",
        //     "general",
        //     ["tooltip" => __("Enter form name.", "webba-booking-lite")],
        // );
        // $table->add_field(
        //     "form_fields",
        //     "fields",
        //     __("Fields", "webba-booking-lite"),
        //     "wbk_form_fields",
        //     "general",
        //     [
        //         "tooltip" => __(
        //             "Configure the custom fields that customers fill out during booking.",
        //             "webba-booking-lite",
        //         ),
        //     ],
        //     [],
        //     true,
        //     false,
        //     false,
        // );
        // $table->add_field(
        //     "is_default",
        //     "is_default",
        //     __("Default", "webba-booking-lite"),
        //     "checkbox",
        //     "general",
        //     ["yes" => __("Yes", "webba-booking-lite")],
        //     "",
        //     false,
        //     false,
        //     false,
        // );
        // $table->sync_structure();
        // WbkData()->models->add($table, $db_prefix . "wbk_forms");
        // // end form table definition

        $table = new WbkData\Model($db_prefix . "wbk_services");
        $table->set_single_item_name(__("Service", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Services", "webba-booking-lite"));

        // Sections mapped to CSV tabs
        $table->sections["details"] = __("Details", "webba-booking-lite");
        $table->sections["availability"] = __("Availability", "webba-booking-lite");
        $table->sections["pricing"] = __("Pricing", "webba-booking-lite");
        $table->sections["integrations"] = __("Integrations", "webba-booking-lite");
        $table->sections["recurring_booking"] = __("Recurring booking", "webba-booking-lite");
        $table->sections["settings"] = __("Settings", "webba-booking-lite");

        // ========== DETAILS TAB ==========
        // Service image (first in CSV order)
        $table->add_field(
            "service_image",
            "image",
            __("Service image", "webba-booking-lite"),
            "file",
            "details",
            [
                "tooltip" => __(
                    'Upload main service image which will show up in the booking form. Leave empty if you don\'t want to show any image.',
                    "webba-booking-lite",
                ),
                "required_plan" => "start", // TIER 1
            ],
            "",
            true,
            true,
            false,
        );
        // Service name
        $table->add_field(
            "service_name",
            "name",
            __("Service name", "webba-booking-lite"),
            "text",
            "details",
            ["tooltip" => __("Enter service name.", "webba-booking-lite")],
        );
        // Category (optional) - NEW FIELD
        $table->add_field(
            "service_categories",
            "categories",
            __("Categories (optional)", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __("Assign categories", "webba-booking-lite"),
                "options" => "service_categories",
                "multiple" => true,
            ],
            "0",
            true,
            false,
            false,
        );
        // Description
        $table->add_field(
            "service_description",
            "description",
            __("Description", "webba-booking-lite"),
            "editor",
            "details",
            [
                "tooltip" => __("Enter a description of the service.", "webba-booking-lite"),
            ],
            "",
            true,
            false,
            false,
        );
        // Override main notifications email(s) - NEW FIELD
        $table->add_field(
            "service_override_email",
            "override_email",
            __("Override main notifications email(s)", "webba-booking-lite"),
            "checkbox",
            "details",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Override if you want to use different notification email addresses for this service compared to global setting, set in Notifications Settings.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );
        // Email address(es) (if Override enabled) - NEW FIELD
        $table->add_field(
            "service_email",
            "email",
            __("Email address(es)", "webba-booking-lite"),
            "text",
            "details",
            [
                "tooltip" => __(
                    "Enter the email address, use comma to add multiple.",
                    "webba-booking-lite",
                ),
                "sub_type" => "email",
                "hide" => [["override_email", "=", "yes"]],
                "dependent_value" => [
                    "condition" => ["override_email", "!=", "yes"],
                    "value" => "",
                ],
            ],
            "",
            true,
            true,
            false,
        );
        // Booking form
        $table->add_field(
            "service_form_builder",
            "form_builder",
            __("Booking form", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __(
                    'Choose which form customers will see when booking this service. Keep the default Webba Form, or create one in \'Form Builder\' and select it here.',
                    "webba-booking-lite",
                ),
                "options" => "forms",
                "required_plan" => "standard", // TIER 2
                "null_value" => [
                    "0" => __("Default Form", "webba-booking-lite"),
                ],
            ],
            "0",
            true,
            false,
            false,
        );
        // ========== AVAILABILITY TAB - GENERAL Subsection ==========
        // Duration (hours and minutes) - stored as minutes in database, default: 0 hours, 30 mins
        $table->add_field(
            "service_duration",
            "duration",
            __("Duration", "webba-booking-lite"),
            "duration",
            "availability",
            [
                "tooltip" => __(
                    "Enter the duration of each booking. When Time selection is set to Start and end time, this is the minimum booking length.",
                    "webba-booking-lite",
                ),
                "sub_type" => "duration",
            ],
            "30",
        );
        // Buffer time (renamed from Gap) - stored as minutes in database, default: 0 hours, 0 minutes
        $table->add_field(
            "service_interval_between",
            "interval_between",
            __("Buffer time", "webba-booking-lite"),
            "duration",
            "availability",
            [
                "tooltip" => __(
                    'Time automatically added between bookings to avoid back-to-back sessions. Use it in case you need time for preparation, cleaning etc. Note: old setting name "Gap".',
                    "webba-booking-lite",
                ),
                "sub_type" => "duration",
            ],
            "0",
            true,
            false,
        );
        // Notice time before booking (renamed from Preparation time) - stored as minutes in database, default: 0 hours, 0 minutes
        $table->add_field(
            "service_prepare_time",
            "prepare_time",
            __("Notice time before booking", "webba-booking-lite"),
            "duration",
            "availability",
            [
                "tooltip" => __(
                    'Minimum time before the start of a slot that a customer must book (e.g., "must book at least 3 hours in advance"). Used to be called Preparation time.',
                    "webba-booking-lite",
                ),
                "sub_type" => "duration",
            ],
            "0",
            true,
            false,
        );
        // Number of people limitation for same slot
        $table->add_field(
            "service_min_quantity",
            "min_quantity",
            __("Group Size Limits", "webba-booking-lite"),
            "limitation",
            "availability",
            [
                "tooltip" => __(
                    'Set the minimum and maximum number of spots a single customer can reserve in one transaction. E.g. if you require minimum 4 spots for a slot to be booked, enter 4 in the "min" field.',
                    "webba-booking-lite",
                ),
                "min_field" => "min_quantity",
                "max_field" => "max_quantity",
            ],
            "1",
            true,
            false,
        );

        // Maximum Capacity Per Slot (hidden, handled by limitation field)
        $table->add_field(
            "service_max_quantity",
            "max_quantity",
            __("Maximum Capacity Per Slot", "webba-booking-lite"),
            "text",
            "availability",
            [
                "tooltip" => __(
                    "Set the maximum number of spots available for this service per time slot. Once this limit is reached, the slot will close for everyone.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
                "hidden" => true,
            ],
            "1",
            true,
            false,
        );

        // Total Slot Capacity (hidden, handled by limitation field)
        $table->add_field(
            "service_quantity",
            "quantity",
            __("Total Slot Capacity", "webba-booking-lite"),
            "text",
            "availability",
            [
                "tooltip" => __(
                    "Set the maximum number of spots available for this service per time slot. Once this limit is reached, the slot will close for everyone.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "1",
            true,
            false,
        );

        // ========== AVAILABILITY TAB - RULES & LIMITATIONS Subsection ==========
        // Override global availability
        $tooltip = __(
            "Select the days and time intervals when this service is available for booking.",
            "webba-booking-lite",
        );
        $business_hours_default = [
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "1",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "1",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "2",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "2",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "3",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "3",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "4",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "4",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "5",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "5",
                "status" => "active",
            ],
        ];
        $table->add_field(
            "service_override_availability",
            "override_availability",
            __("Override global availability", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Enable this only if the service needs its own working hours. Otherwise, it will use your global working hours set in Global Availability settings.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );
        // Set custom availability
        $table->add_field(
            "service_business_hours",
            "business_hours",
            __("Set custom availability", "webba-booking-lite"),
            "wbk_business_hours",
            "availability",
            [
                "tooltip" => $tooltip,
                "hide" => [["override_availability", "=", "yes"]],
            ],
            $business_hours_default,
            true,
            false,
            false,
        );
        // Override global availability for specific days only
        $table->add_field(
            "service_override_specific_days",
            "override_specific_days",
            __("Override global availability for specific days only", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Choose dates where this service should follow a different schedule than normal. Perfect for holidays, special events, or temporary changes.",
                    "webba-booking-lite",
                ),
                "required_plan" => "standard", // TIER 2
            ],
            "",
            true,
            false,
            false,
        );
        // Set availability exceptions
        // Note: CSV specifies "Date Picker + Time slot slider" - NEW COMPONENT FOR DATE + TIME RANGE
        // Using date_range for now, may need custom component implementation
        $table->add_field(
            "service_availability_exceptions",
            "availability_exceptions",
            __("Set availability exceptions", "webba-booking-lite"),
            "date_time_ranges",
            "availability",
            [
                "tooltip" => __(
                    'Choose dates where this service should follow a different schedule than normal. Perfect for holidays, special events, or temporary changes. Moved from Booking Rules, used to be "Special Hours".',
                    "webba-booking-lite",
                ),
                "hide" => [["override_specific_days", "=", "yes"]],
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
                "required_plan" => "standard", // TIER 2
            ],
            "",
            true,
            false,
            false,
        );
        // Limit availability to specific date range
        $tooltip = __(
            "Specify a date range if the service is only valid for a specific period of time.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_date_range",
            "date_range",
            __("Limit availability to specific date range", "webba-booking-lite"),
            "date_range",
            "availability",
            [
                "tooltip" => $tooltip,
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
                "required_plan" => "start", // TIER 1
                "available_in_old_free" => true,
            ],
            "",
            true,
            false,
            false,
        );
        // Override global timeslot intervals (step)
        $table->add_field(
            "service_override_step",
            "override_step",
            __("Override global timeslot intervals (step)", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Enable this to override the global time slot interval setting for this service.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );
        // Time slot interval (step)
        $tooltip = __(
            "Enter the default time interval for time slots, which helps organize business hours and appointment durations.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_step",
            "step",
            __("Time slot interval (step)", "webba-booking-lite"),
            "select_custom",
            "availability",
            [
                "tooltip" => $tooltip,
                "options" => WBK_Date_Time_Utils::get_supported_step_formats(),
                "hide" => [["override_step", "=", "yes"]],
            ],
            "duration",
            true,
            false,
            false,
        );

        // Time selection mode: fixed slots vs start & end pickers
        $table->add_field(
            "service_time_selection",
            "time_selection",
            __("Time selection", "webba-booking-lite"),
            "radio",
            "availability",
            [
                "tooltip" => __(
                    "Choose how customers pick a time. Fixed time slots uses the classic slot grid. Start and end lets customers choose a start and end time (one booking with custom duration).",
                    "webba-booking-lite",
                ),
                "options" => [
                    "timeslots" => __("Fixed time slots", "webba-booking-lite"),
                    "start_end" => __("Start and end time", "webba-booking-lite"),
                ],
            ],
            "timeslots",
            true,
            false,
            false,
        );

        // Require customers to book several time slots
        $table->add_field(
            "service_limited_timeslot",
            "limited_timeslot",
            __("Require customers to book several time slots", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "When enabled, customers will be required to book more than 1 time slot",
                    "webba-booking-lite",
                ),
                "required_plan" => "standard", // TIER 2
                "available_in_old_free" => true,
                "hide" => [["time_selection", "=", "timeslots"]],
            ],
            "",
            true,
            false,
            false,
        );
        // Minimum Slots Per Booking
        $table->add_field(
            "service_multi_mode_low_limit",
            "multi_mode_low_limit",
            __("Minimum Slots Per Booking", "webba-booking-lite"),
            "limitation",
            "availability",
            [
                "sub_type" => "none_negative_integer",
                "tooltip" => __(
                    "Minimum number of time slots required to make a booking.",
                    "webba-booking-lite",
                ),
                "hide" => [
                    ["limited_timeslot", "=", "yes"],
                    ["time_selection", "=", "timeslots"],
                ],
                "min_field" => "multi_mode_low_limit",
                "max_field" => "multi_mode_limit",
                "required_plan" => "standard", // TIER 2
            ],
            "",
            true,
            false,
            false,
        );
        // Maximum Slots Per Booking
        $table->add_field(
            "service_multi_mode_limit",
            "multi_mode_limit",
            __("Maximum Slots Per Booking", "webba-booking-lite"),
            "text",
            "availability",
            [
                "sub_type" => "none_negative_integer",
                "tooltip" => __(
                    "Maximum number of time slots allowed to make a booking.",
                    "webba-booking-lite",
                ),
                "hide" => [
                    ["limited_timeslot", "=", "yes"],
                    ["time_selection", "=", "timeslots"],
                ],
                "hidden" => true,
                "required_plan" => "standard", // TIER 2
            ],
            "",
            true,
            false,
            false,
        );
        // Require consecutive time slots
        $tooltip = __(
            "When this option is enabled, the system allows customers to select only consecutive time slots.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_consecutive_timeslots",
            "consecutive_timeslots",
            __("Require consecutive time slots", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Customers must book continuous back-to-back time slots for longer sessions.",
                    "webba-booking-lite",
                ),
                "hide" => [
                    ["limited_timeslot", "=", "yes"],
                    ["time_selection", "=", "timeslots"],
                ],
                "required_plan" => "standard", // TIER 2
            ],
            "",
            true,
            false,
            false,
        );

        // Override global wait list
        $table->add_field(
            "service_override_wait_list",
            "override_wait_list",
            __("Override global wait list", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Enable this to override the global wait list setting for this service.",
                    "webba-booking-lite",
                ),
                'required_plan' => 'premium',
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "service_wait_list_enabled",
            "wait_list_enabled",
            __("Enable wait list", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "When enabled, customers can join a wait list for full time slots of this service and get an email when the slot becomes available.",
                    "webba-booking-lite",
                ),
                "hide" => [["override_wait_list", "=", "yes"]],
                "dependent_value" => [
                    "condition" => ["override_wait_list", "!=", "yes"],
                    "value" => "",
                ],
                'required_plan' => 'premium',
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "service_wait_list_show_booked_slots_notice",
            "wait_list_show_booked_slots_notice",
            __("Show unavailable time slots required", "webba-booking-lite"),
            "notice",
            "availability",
            [
                "tooltip" => __(
                    "“Show unavailable time slots” is currently off. Turn it on in Webba Booking → Settings → Booking Form so customers can see full time slots and join the wait list.",
                    "webba-booking-lite",
                ),
                "sub_type" => "warning",
                "requires_show_booked_slots" => true,
                'required_plan' => 'premium',
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "service_wait_list_max_per_slot",
            "wait_list_max_per_slot",
            __("Maximum wait-list entries per time slot", "webba-booking-lite"),
            "text",
            "availability",
            [
                "sub_type" => "none_negative_integer",
                "hide" => [
                    ["wait_list_enabled", "=", "yes"],
                    ['override_wait_list', "=", "yes"]
                ],
                'required_plan' => 'premium',
            ],
            "50",
            true,
            false,
            false
        );

        $table->add_field(
            'service_wait_list_max_per_email',
            'wait_list_max_per_email',
            __("Maximum pending wait-list entries per email", "webba-booking-lite"),
            "text",
            "availability",
            [
                "sub_type" => "none_negative_integer",
                "hide" => [
                    ["wait_list_enabled", "=", "yes"],
                    ['override_wait_list', "=", "yes"]
                ],
                'required_plan' => 'premium',
            ],
            "10",
            true,
            false,
            false
        );

        // ========== PRICING TAB ==========
        // Notice for start/end time selection pricing
        $table->add_field(
            "service_time_range_pricing_notice",
            "time_range_pricing_notice",
            __("Time range pricing", "webba-booking-lite"),
            "notice",
            "pricing",
            [
                "tooltip" => __(
                    "Price is set per duration unit. Current duration: <strong>#duration</strong>. Longer bookings are charged proportionally (price × booked length ÷ duration).",
                    "webba-booking-lite",
                ),
                "interpolate_duration" => true,
                "hide" => [["time_selection", "=", "start_end"]],
            ],
            "",
            true,
            false,
            false,
        );
        // Price
        $tooltip = __(
            'Set the service price. Leaving it as 0, will show price as "Free" in the booking form.',
            "webba-booking-lite",
        );
        $table->add_field(
            "service_price",
            "price",
            __("Price", "webba-booking-lite"),
            "price",
            "pricing",
            ["tooltip" => $tooltip, "sub_type" => "none_negative_float"],
            "0",
            true,
            true,
            false,
        );
        // Do not show price - NEW FIELD
        $table->add_field(
            "service_hide_price",
            "hide_price",
            __("Do not show price", "webba-booking-lite"),
            "checkbox",
            "pricing",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    'If you don\'t want to show price, turn this on.',
                    "webba-booking-lite",
                ),
                "required_plan" => "start", // TIER 1
            ],
            "",
            true,
            false,
            false,
        );
        // Take deposit instead of full payment (renamed from Enable deposit)
        $table->add_field(
            "service_enable_deposit",
            "enable_deposit",
            __("Take deposit instead of full payment", "webba-booking-lite"),
            "checkbox",
            "pricing",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Let customers pay only part of the price now and the rest later.",
                    "webba-booking-lite",
                ),
                "required_plan" => "premium", // TIER 3
                "available_in_old_free" => false,
            ],
            "",
            true,
            false,
            false,
        );
        // Deposit amount
        $table->add_field(
            "service_deposit_amount",
            "deposit_amount",
            __("Deposit amount", "webba-booking-lite"),
            "text",
            "pricing",
            [
                "tooltip" => __(
                    'How much the customer pays now when booking. You\'ll collect the remaining amount manually.',
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_float",
                "hide" => [["enable_deposit", "=", "yes"]],
                "dependent_value" => [
                    "condition" => ["enable_deposit", "!=", "yes"],
                    "value" => "0",
                ],
                "required_plan" => "premium", // TIER 3
                "available_in_old_free" => false,
            ],
            "0",
            true,
            false,
        );

        $tooltip = __(
            "Select the locations where this service is available.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_locations",
            "locations",
            __("Locations", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => $tooltip,
                "options" => "locations",
                "multiple" => true,
                "required_plan" => "premium", // TIER 3
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __(
            "Select which extras customers can add when booking this service.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_extras",
            "extras",
            __("Extras", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => $tooltip,
                "options" => "extras",
                "multiple" => true,
                "required_plan" => "premium",
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __("Enter the duration of each booking in minutes.", "webba-booking-lite");
        $table->add_field(
            "service_duration",
            "duration",
            __("Duration", "webba-booking-lite"),
            "text",
            "hours",
            ["sub_type" => "positive_integer", "tooltip" => $tooltip],
            "30",
        );

        $tooltip = __(
            'Specify the buffer period for new reservations. E.g., if it\'s 9 AM and you want to offer time slots starting 24 hours later, enter 1440 (24 hours * 60 minutes).',
            "webba-booking-lite",
        );
        $table->add_field(
            "service_prepare_time",
            "prepare_time",
            __("Preparation time (minutes)", "webba-booking-lite"),
            "text",
            "general",
            ["sub_type" => "none_negative_integer", "tooltip" => $tooltip],
            "0",
            true,
            false,
        );

        $tooltip = __(
            "Enter the time needed between bookings. Default is zero for back-to-back scheduling.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_interval_between",
            "interval_between",
            __("Gap (minutes)", "webba-booking-lite"),
            "text",
            "hours",
            ["tooltip" => $tooltip, "sub_type" => "none_negative_integer"],
            "0",
            true,
            false,
        );

        $tooltip = __(
            "Enter the default time interval for time slots, which helps organize business hours and appointment durations.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_step",
            "step",
            __("Step (minutes)", "webba-booking-lite"),
            "text",
            "hours",
            ["tooltip" => $tooltip, "sub_type" => "positive_integer"],
            "30",
            true,
            false,
        );

        $tooltip = __(
            "Select a template for booking confirmation notifications.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_notification_template",
            "notification_template",
            __('\'On Booking\' notification template (customer)', "webba-booking-lite"),
            "select",
            "email",
            [
                "tooltip" => $tooltip,
                "options" => "email_templates",
                "null_value" => ["0" => __("Default", "webba-booking-lite")],
            ],
            "0",
            false,
            false,
            false,
        );

        $tooltip = __("Select a template for booking reminders.", "webba-booking-lite");
        $table->add_field(
            "service_reminder_template",
            "reminder_template",
            __("Reminder notification template", "webba-booking-lite"),
            "select",
            "email",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_email_templates(),
                "null_value" => ["0" => __("Default", "webba-booking-lite")],
                "options" => "email_templates",
            ],
            "0",
            false,
            false,
            false,
        );

        $tooltip = __("Select a template for invoices.", "webba-booking-lite");
        $table->add_field(
            "service_invoice_template",
            "invoice_template",
            __("Invoice notification template", "webba-booking-lite"),
            "select",
            "email",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_email_templates(),
                "null_value" => ["0" => __("Default", "webba-booking-lite")],
                "options" => "email_templates",
            ],
            "0",
            false,
            false,
            false,
        );

        $tooltip = __("Select a template for booking changes notifications.", "webba-booking-lite");
        $table->add_field(
            "service_booking_changed_template",
            "booking_changed_template",
            __("Booking changes template", "webba-booking-lite"),
            "select",
            "email",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_email_templates(),
                "null_value" => ["0" => __("Default", "webba-booking-lite")],
                "options" => "email_templates",
            ],
            "0",
            false,
            false,
            false,
        );

        $tooltip = __(
            'Select a template for status "Arrived" notification. ',
            "webba-booking-lite",
        );
        $table->add_field(
            "service_arrived_template",
            "arrived_template",
            __('Status "arrived" template', "webba-booking-lite"),
            "select",
            "email",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_email_templates(),
                "null_value" => ["0" => __("Default", "webba-booking-lite")],
                "options" => "email_templates",
            ],
            "0",
            false,
            false,
            false,
        );

        $tooltip = __(
            "Select the preferred payment method(s) for this service.",
            "webba-booking-lite",
        );
        $payment_methods = WBK_Model_Utils::get_all_payment_methods();
        $table->add_field(
            "service_payment_methods",
            "payment_methods",
            __("Payment methods", "webba-booking-lite"),
            "select",
            "pricing",
            [
                "tooltip" => $tooltip,
                "multiple" => true,
                "options" => "backend",
                "items" => $payment_methods,
                "description" => __(
                    "IMPORTANT! For Google Pay/Apple pay and Other Payment Methods to work you have to activate them in your Stripe account",
                    "webba-booking-lite",
                ),
            ],
            null,
            true,
            false,
            false,
        );
        // Show "from" label next to the price - NEW FIELD
        $table->add_field(
            "service_show_from_label",
            "show_from_label",
            __('Show "from" label next to the price', "webba-booking-lite"),
            "checkbox",
            "pricing",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    'Add label "from" if the final price depends on different pricing rules and choices in the later steps.',
                    "webba-booking-lite",
                ),
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // Enable service fee
        $tooltip = __(
            "Add an extra one-time fee on top of the booking (for example: booking fee or cleaning fee).",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_enable_service_fee",
            "enable_service_fee",
            __("Enable service fee", "webba-booking-lite"),
            "checkbox",
            "pricing",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // Service fee amount
        $table->add_field(
            "service_service_fee",
            "service_fee",
            __("Service fee amount", "webba-booking-lite"),
            "text",
            "pricing",
            [
                "tooltip" => __(
                    "The extra fee that will be added to every booking for this service.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_float",
                "hide" => [["enable_service_fee", "=", "yes"]],
                "dependent_value" => [
                    "condition" => ["enable_service_fee", "!=", "yes"],
                    "value" => "0",
                ],
                "required_plan" => "premium", // TIER 3
            ],
            "0",
            true,
            false,
            false,
        );

        // Apply pricing rules (advanced)
        $tooltip =
            'Select the <a rel="noopener" target="_blank" href="https://webba-booking.com/documentation/pricing-rules/">pricing rules</a> to be applied to this service.';
        $table->add_field(
            "service_pricing_rules",
            "pricing_rules",
            __("Apply pricing rules (advanced)", "webba-booking-lite"),
            "select",
            "pricing",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_pricing_rules(),
                "options" => "pricing_rules",
                "multiple" => true,
                "required_plan" => "premium", // TIER 3
                "available_in_old_free" => true,
            ],
            null,
            true,
            false,
            false,
        );
        // WooCommerce product ID
        $table->add_field(
            "service_woo_product",
            "woo_product",
            __("WooCommerce product ID", "webba-booking-lite"),
            "select",
            "pricing",
            [
                "tooltip" => __(
                    "Set ID of the product associated with this service. Set only if WooCommerce is used as payment method.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
                "pro_version" => true,
                "required_plan" => "standard", // TIER 2
                "options" => "backend",
            ],
            "0",
            true,
            false,
            false,
        );

        // ========== INTEGRATIONS TAB ==========
        // Connect Google calendar

        $tooltip = __(
            'Select the Google Calendar(s) that should sync with this service\'s bookings. (Available after connecting your Google account.)',
            "webba-booking-lite",
        );
        $table->add_field(
            "service_connected_calendars",
            "connected_calendars",
            __("Connect calendar", "webba-booking-lite"),
            "select",
            "integrations",
            [
                "tooltip" => $tooltip,
                "multiple" => true,
                "options" => "connected_calendars",
                // "required_plan" => "start", // TIER 1
            ],
            null,
            true,
            false,
            false,
        );
        // Connect Outlook calendar

        // External Calendar (ICS)
        $tooltip = __(
            'Add one or more iCal (.ics) URLs to block availability when you\'re busy in other calendars. It works one-way only - it doesn\'t import Webba Appointments to this calendar.',
            "webba-booking-lite",
        );
        $table->add_field(
            "service_extcalendar",
            "extcalendar",
            __("External Calendar (ICS)", "webba-booking-lite"),
            "textarea",
            "integrations",
            [
                "tooltip" => $tooltip,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // External calendar for group services
        $table->add_field(
            "service_extcalendar_group_mode",
            "extcalendar_group_mode",
            __("External calendar for group services", "webba-booking-lite"),
            "select",
            "integrations",
            [
                "tooltip" => __(
                    "Choose how external calendar events affect group service availability: reduce the number of available places or lock the entire time slot.",
                    "webba-booking-lite",
                ),
                "items" => [
                    "reduce" => __("Reduce availability", "webba-booking-lite"),
                    "lock" => __("Lock time slot", "webba-booking-lite"),
                ],
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
                "hide" => [["quantity", ">", "1"], ["extcalendar", "=", ""]],
            ],
            "",
            true,
            false,
            true,
        );
        // Create Zoom meetings
        $tooltip = __(
            "Automatically generate Zoom meeting links for bookings of this service. (Requires connecting your Zoom account.)",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_zoom",
            "zoom",
            __("Create Zoom meetings", "webba-booking-lite"),
            "checkbox",
            "integrations",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // Create Google Meet meetings
        $tooltip = __(
            "Automatically generate Google Meet links for bookings of this service. (Requires connecting your Google account.)",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_google_meet_enabled",
            "google_meet_enabled",
            __("Create Google Meet meetings", "webba-booking-lite"),
            "checkbox",
            "integrations",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // Send Zapier webhooks for this service
        $tooltip = __(
            "Send booking events for this service to your Zapier Catch Hook. (Requires enabling Zapier in Integrations settings.)",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_zapier",
            "zapier",
            __("Send to Zapier", "webba-booking-lite"),
            "checkbox",
            "integrations",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        // Select calendar for Google Meet events
        $tooltip = __(
            "Select which Google Calendar to add Google Meet events to. The calendar must be configured in Google Calendar settings.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_google_meet_calendar",
            "google_meet_calendar",
            __("Select calendar for Google Meet events", "webba-booking-lite"),
            "select",
            "integrations",
            [
                "tooltip" => $tooltip,
                "options" => "source:connected_calendars:connected_calendars",
                "source_filter" => [["provider", "=", "google"]],
                "hide" => [["google_meet_enabled", "=", "yes"]],
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );

        // ========== RECURRING BOOKING TAB ==========
        $table->add_field(
            "service_recurring_booking_enabled",
            "recurring_booking_enabled",
            __("Enable recurring booking", "webba-booking-lite"),
            "checkbox",
            "recurring_booking",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "When enabled, customers can book this service as a repeating series according to the options below.",
                    "webba-booking-lite",
                ),
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "service_recurring_intervals",
            "recurring_intervals",
            __("Allowed repeat intervals", "webba-booking-lite"),
            "multicheckbox",
            "recurring_booking",
            [
                "tooltip" => __(
                    "Select which intervals customers can choose for a recurring booking.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "day" => __("Days", "webba-booking-lite"),
                    "week" => __("Weeks", "webba-booking-lite"),
                    "month" => __("Months", "webba-booking-lite"),
                ],
                "hide" => [["recurring_booking_enabled", "=", "yes"]],
            ],
            wp_json_encode(["day", "week", "month"]),
            true,
            false,
            true,
        );
        $table->add_field(
            "service_recurring_min_appointments",
            "recurring_min_appointments",
            __("Minimum appointments", "webba-booking-lite"),
            "text",
            "recurring_booking",
            [
                "sub_type" => "positive_integer",
                "tooltip" => __(
                    "Minimum number of appointments in a recurring series.",
                    "webba-booking-lite",
                ),
                "hide" => [["recurring_booking_enabled", "=", "yes"]],
            ],
            "2",
            true,
            false,
            true,
        );
        $table->add_field(
            "service_recurring_max_appointments",
            "recurring_max_appointments",
            __("Maximum appointments", "webba-booking-lite"),
            "text",
            "recurring_booking",
            [
                "sub_type" => "positive_integer",
                "tooltip" => __(
                    "Maximum number of appointments in a recurring series.",
                    "webba-booking-lite",
                ),
                "hide" => [["recurring_booking_enabled", "=", "yes"]],
            ],
            "12",
            true,
            false,
            true,
        );
        /*
        $table->add_field(
            "service_recurring_payment_mode",
            "recurring_payment_mode",
            __("Payments", "webba-booking-lite"),
            "radio",
            "recurring_booking",
            [
                "tooltip" => __(
                    "Choose whether payment applies to every appointment or only the first one in the series.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "all" => __("Pay for all booking", "webba-booking-lite"),
                    "first" => __("Pay only for the first booking", "webba-booking-lite"),
                ],
                "hide" => [["recurring_booking_enabled", "=", "yes"]],
            ],
            "all",
            true,
            false,
            true,
        );
        */

        // ========== SETTINGS TAB ==========
        // Calendar color
        $table->add_field(
            "service_color",
            "color",
            __("Calendar color", "webba-booking-lite"),
            "color",
            "settings",
            [
                "tooltip" => __(
                    "Pick a color to represent this service on Webba Calendar.",
                    "webba-booking-lite",
                ),
                "generate_random" => true,
                "generate_key" => ["services", "color"],
            ],
            "",
            true,
            false,
            false,
        );
        // Service priority
        $table->add_field(
            "service_priority",
            "priority",
            __("Service priority", "webba-booking-lite"),
            "text",
            "settings",
            [
                "sub_type" => "none_negative_integer",
                "tooltip" => __(
                    "Control the order in which this service appears in your booking form. Lower numbers appear first.",
                    "webba-booking-lite",
                ),
            ],
            "0",
            true,
            false,
        );
        // Allow Staff to view and manage bookings (renamed from Users)
        $tooltip = __(
            "Select the staff members who see this service and manage its schedule.",
            "webba-booking-lite",
        );
        $table->add_field(
            "service_users",
            "users",
            __("Allow Staff to view and manage bookings", "webba-booking-lite"),
            "select",
            "settings",
            [
                "items" => [],
                "multiple" => true,
                "tooltip" => $tooltip,
                "options" => "backend",
                "required_plan" => "premium", // TIER 3
            ],
            0,
            true,
            false,
            false,
        );
        // Allow Staff to edit service settings
        $table->add_field(
            "service_users_allow_edit",
            "users_allow_edit",
            __("Allow Staff to edit service settings", "webba-booking-lite"),
            "checkbox",
            "settings",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    'When enabled, assigned users can edit this service\'s settings. If turned off, only admins can make changes.',
                    "webba-booking-lite",
                ),
                "hide" => [["users", ">", "0"]],
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );

        // Set dependencies for conditional fields
        if ($table->fields->get_element_at("service_extcalendar_group_mode") != false) {
            $table->fields
                ->get_element_at("service_extcalendar_group_mode")
                ->set_dependency([["quantity", ">", "1"], ["extcalendar", "!=", ""]]);
        }
        $recurring_dep = [["recurring_booking_enabled", "=", "yes"]];
        if ($table->fields->get_element_at("service_recurring_intervals") != false) {
            $table->fields
                ->get_element_at("service_recurring_intervals")
                ->set_dependency($recurring_dep);
            $table->fields
                ->get_element_at("service_recurring_min_appointments")
                ->set_dependency($recurring_dep);
            $table->fields
                ->get_element_at("service_recurring_max_appointments")
                ->set_dependency($recurring_dep);
            // $table->fields->get_element_at("service_recurring_payment_mode")->set_dependency($recurring_dep);
        }
        if ($table->fields->get_element_at("service_wait_list_enabled") != false) {
            $table->fields
                ->get_element_at("service_wait_list_enabled")
                ->set_dependency([["override_wait_list", "=", "yes"]]);
        }
        if (
            $table->fields->get_element_at(
                "service_wait_list_show_booked_slots_notice",
            ) != false
        ) {
            $table->fields
                ->get_element_at("service_wait_list_show_booked_slots_notice")
                ->set_dependency([["wait_list_enabled", "=", "yes"]]);
        }

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_services");

        // Service categories
        $table = new WbkData\Model($db_prefix . "wbk_service_categories");
        $table->set_single_item_name(__("Category", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Categories", "webba-booking-lite"));
        $table->sections["name"] = __("Category name", "webba-booking-lite");
        $table->sections["category_list"] = __("Services", "webba-booking-lite");
        $table->sections["category_units"] = __("Units", "webba-booking-lite");
        $tooltip = __("Enter category name.", "webba-booking-lite");
        $table->add_field(
            "category_name",
            "name",
            __("Category name", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
        );

        $tooltip = __("Select the services to be included in this category.", "webba-booking-lite");
        $table->add_field(
            "list",
            "list",
            __("Hourly services", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_services(),
                "options" => "services",
                "multiple" => true,
            ],
            null,
            true,
            true,
            false,
        );

        $tooltip = __("Select the units to be included in this category.", "webba-booking-lite");
        $table->add_field(
            "units",
            "units",
            __("Daily services", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_units(),
                "options" => "units",
                "multiple" => true,
                "required_plan" => "premium", // TIER 3
            ],
            null,
            true,
            true,
            false,
        );
        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_service_categories");

        // Email templates
        $table = new WbkData\Model($db_prefix . "wbk_email_templates");
        $table->set_single_item_name(__("Email notification", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Email notifications", "webba-booking-lite"));

        $tooltip = __("Enter a name to identify the email template.", "webba-booking-lite");
        $table->add_field(
            "name",
            "name",
            __("Name (internal use)", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => $tooltip,
                "disable_condition" => ["is_default" => "yes"],
            ],
        );
        $table->add_field(
            "enabled",
            "enabled",
            __("Enabled", "webba-booking-lite"),
            "checkbox",
            "",
            ["yes" => __("Yes", "webba-booking-lite"), "tooltip" => $tooltip],
            "yes",
            true,
            true,
            false,
        );

        $table->add_field(
            "is_default",
            "is_default",
            __("Default", "webba-booking-lite"),
            "checkbox",
            "",
            ["yes" => __("Yes", "webba-booking-lite"), "tooltip" => $tooltip],
            "",
            false,
            false,
            false,
        );

        $tooltip = __("Choose a trigger when email template is sent.", "webba-booking-lite");
        $table->add_field(
            "type",
            "type",
            __("Trigger", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "multiple" => false,
                "options" => "backend",
                "items" => WBK_Model_Utils::get_notification_types(),
                "disable_condition" => ["is_default" => "yes"],
            ],
            null,
            true,
            true,
            true,
        );
        $table->add_field(
            "recipients",
            "recipients",
            __("Recipients", "webba-booking-lite"),
            "multicheckbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __("Set who receive this email", "webba-booking-lite"),
                "options" => [
                    "admin" => __("Administrator(s)", "webba-booking-lite"),
                    "customer" => __("Customer", "webba-booking-lite"),
                    "group" => __("Group Users", "webba-booking-lite"),
                ],
            ],
            "",
            true,
            true,
            false,
        );
        $tooltip = __("Subject of the email", "webba-booking-lite");
        $table->add_field(
            "subject",
            "subject",
            __("Email subject line", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            false,
            true,
        );

        $tooltip = __(
            __("Use the text editor to prepare the email template.", "webba-booking-lite") .
                __("List of available placeholders", "webba-booking-lite") .
                "</a>",
            "webba-booking-lite",
        );
        $table->add_field(
            "template",
            "template",
            __("Email Body", "webba-booking-lite"),
            "editor",
            "",
            [
                "tooltip" => $tooltip,
                "placeholders" => true,
            ],
            "",
            true,
            false,
            true,
        );

        $tooltip = __(
            "A PDF attachment will be generated based on input text",
            "webba-booking-lite",
        );
        $table->add_field(
            "pdf_attachment",
            "pdf_attachment",
            __("PDF Attachment", "webba-booking-lite"),
            "editor",
            "",
            [
                "tooltip" => $tooltip,
                "placeholders" => true,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Generate and attach the iCal file for each booking", "webba-booking-lite");
        $table->add_field(
            "calendar_event",
            "calendar_event",
            __("Attach iCal file", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "pro_version" => true,
                "required_plan" => "premium", // TIER 3
            ],
            "yes",
            true,
            false,
            false,
        );
        $table->add_field(
            "attach_invoice",
            "attach_invoice",
            __("Attach PDF invoice", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Generate and attach the PDF invoice for bookings.",
                    "webba-booking-lite",
                ),
                "required_plan" => "premium",
            ],
            "",
            true,
            false,
            false,
        );
        $tooltip = __(
            "Select the services for which this notification is used.",
            "webba-booking-lite",
        );
        $table->add_field(
            "use_for_all_services",
            "use_for_all_services",
            __("Use this template for all services", "webba-booking-lite"),
            "checkbox",
            "",
            ["yes" => __("Yes", "webba-booking-lite"), "tooltip" => $tooltip],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "services",
            "services",
            __("Hourly services", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_services(),
                "options" => "services",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $table->add_field(
            "units",
            "units",
            __("Daily services", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_units(),
                "options" => "units",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $table->fields
            ->get_element_at("services")
            ->set_dependency([["use_for_all_services", "!=", "yes"]]);
        $table->fields
            ->get_element_at("units")
            ->set_dependency([["use_for_all_services", "!=", "yes"]]);

        $table->sync_structure();

        $table->fields
            ->get_element_at("is_default")
            ->set_filter_data("select", ["IN"], [], "", ["yes", "no"]);

        WbkData()->models->add($table, $db_prefix . "wbk_email_templates");

        // Bookings (ex Appointments)
        $time_format = WBK_Date_Time_Utils::get_time_format();

        $allowed_fields = apply_filters("wbk_bookings_table_allowed_filters", [
            "id",
            "name",
            "duration",
            "moment_price",
            "status",
            "service_id",
            "unit_id",
            "staff_member_id",
            "phone",
        ]);
        /**
         * @deprecated Use wbk_bookings_table_allowed_filters instead.
         */
        $allowed_fields = apply_filters(
            "webba_booking_bookings_table_allowed_filters",
            $allowed_fields,
        );

        $table = new WbkData\Model($db_prefix . "wbk_appointments");

        $table->set_single_item_name(__("Booking", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Bookings", "webba-booking-lite"));
        //  $table->set_duplicatable(false);
        $table->set_default_sort_column(0);
        $table->set_default_sort_direction("desc");

        $tooltip = __("Enter the name of the customer.", "webba-booking-lite");
        $table->add_field(
            "appointment_name",
            "name",
            __("Customer", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            in_array("name", $allowed_fields),
        );

        $tooltip = __(
            "Select the service for which the booking is being made.",
            "webba-booking-lite",
        );
        $table->add_field(
            "appointment_service_id",
            "service_id",
            __("Service", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_services(true),
                "options" => "services",
                "sub_type" => "positive_integer",
            ],
            null,
            true,
            in_array("service_id", $allowed_fields),
            false,
        );

        $tooltip = __("Select the unit for this booking.", "webba-booking-lite");
        $table->add_field(
            "appointment_unit_id",
            "unit_id",
            __("Unit", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_units(),
                "options" => "units",
                "sub_type" => "positive_integer",
            ],
            null,
            true,
            in_array("unit_id", $allowed_fields),
            false,
        );

        if ($table->fields->get_element_at("appointment_service_id") != false) {
            $table->fields
                ->get_element_at("appointment_service_id")
                ->set_dependency([["unit_id", "<=", "0"]]);
        }
        if ($table->fields->get_element_at("appointment_unit_id") != false) {
            $table->fields
                ->get_element_at("appointment_unit_id")
                ->set_dependency([["service_id", "<=", "0"]]);
        }

        $tooltip = __("Select the staff member for this booking.", "webba-booking-lite");
        $table->add_field(
            "appointment_staff_member_id",
            "staff_member_id",
            __("Staff member", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,

                "options" => "backend",
                "sub_type" => "positive_integer",
            ],
            null,
            true,
            in_array("staff_member_id", $allowed_fields),
            false,
        );
        if ($table->fields->get_element_at("appointment_staff_member_id") != false) {
            $table->fields
                ->get_element_at("appointment_staff_member_id")
                ->set_dependency([["unit_id", "<=", "0"]]);
        }

        $tooltip = __("Select the location for this booking.", "webba-booking-lite");
        $table->add_field(
            "appointment_location_id",
            "location_id",
            __("Location", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "options" => "backend",
                "sub_type" => "positive_integer",
            ],
            null,
            true,
            true,
            false,
        );

        $tooltip = __("Select the booking date.", "webba-booking-lite");
        $table->add_field(
            "appointment_day",
            "day",
            __("Date", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => $tooltip,
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            in_array("day", $allowed_fields),
        );

        $tooltip = __("Select the booking time.", "webba-booking-lite");
        $table->add_field(
            "appointment_time",
            "time",
            __("Time", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "time_format" => $time_format,
                "options" => "backend",
            ],
            "",
            true,
            in_array("time", $allowed_fields),
        );
        if ($table->fields->get_element_at("appointment_time") != false) {
            $table->fields
                ->get_element_at("appointment_time")
                ->set_dependency([["unit_id", "<=", "0"]]);
        }

        $table->add_field(
            "appointment_token",
            "token",
            "token",
            "text",
            "",
            [
                "tooltip" => __(
                    "Unique token for customer access to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_canceled_by",
            "canceled_by",
            "canceled_by",
            "text",
            "",
            [
                "tooltip" => __("Who cancelled the booking, if applicable.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );

        $tooltip = __(
            "Specify the number of places being booked for this appointment.",
            "webba-booking-lite",
        );
        $table->add_field(
            "appointment_quantity",
            "quantity",
            __("Places booked", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "sub_type" => "positive_integer",
                "items" => [],
                "options" => "backend",
            ],
            null,
            true,
            in_array("quantity", $allowed_fields),
            false,
        );
        if ($table->fields->get_element_at("appointment_quantity") != false) {
            $table->fields
                ->get_element_at("appointment_quantity")
                ->set_dependency([["unit_id", "<=", "0"]]);
        }

        $tooltip = __(
            "Breakdown by attendee types (e.g. adults, children, infants) when your booking flow collects per-type counts.",
            "webba-booking-lite",
        );
        $table->add_field(
            "appointment_number_of_people",
            "number_of_people",
            __("Breakdown by attendee types", "webba-booking-lite"),
            "number_of_people",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "appointment_duration",
            "duration",
            __("Duration", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Duration of the booking in minutes.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            true,
            false,
        );
        $table->add_field(
            "appointment_created_on",
            "created_on",
            __("Created on", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Date and time when the booking was created.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            in_array("created_on", $allowed_fields),
            false,
        );

        $tooltip = __('Enter the customer\'s email address.', "webba-booking-lite");
        $table->add_field(
            "appointment_email",
            "email",
            __("Email", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip, "sub_type" => "email"],
            "",
            true,
            in_array("email", $allowed_fields),
        );

        $tooltip = __('Enter the customer\'s phone number.', "webba-booking-lite");
        $table->add_field(
            "appointment_phone",
            "phone",
            __("Phone", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            false, //in_array('phone', $allowed_fields),
            false,
        );

        $tooltip = __("Add any additional comments related to the booking.", "webba-booking-lite");
        $table->add_field(
            "appointment_description",
            "description",
            __("Comment", "webba-booking-lite"),
            "textarea",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            in_array("description", $allowed_fields),
            false,
        );

        $tooltip = __("Extras for this booking", "webba-booking-lite");
        $table->add_field(
            "appointment_booking_extra",
            "booking_extra",
            __("Booking extra", "webba-booking-lite"),
            "extras_selector",
            "",
            ["tooltip" => $tooltip],
            "",
            true,
            in_array("booking_extra", $allowed_fields),
            false,
        );

        $table->add_field(
            "appointment_extra",
            "extra",
            __("Custom fields", "webba-booking-lite"),
            "wbk_app_custom_data",
            "",
            [
                "tooltip" => __(
                    "Custom field values submitted with this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            in_array("extra", $allowed_fields),
            false,
        );
        $table->add_field(
            "appointment_coupon",
            "coupon",
            __("Coupon", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Coupon applied to this booking, if any.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            in_array("coupon", $allowed_fields),
            false,
        );
        $table->add_field(
            "appointment_payment_method",
            "payment_method",
            __("Payment method", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Payment method used for this booking.", "webba-booking-lite"),
            ],
            "",
            false,
            in_array("payment_method", $allowed_fields),
            false,
        );

        $tooltip = __(
            "If the payment has already been made, enter the payment amount paid for 1 person.",
            "webba-booking-lite",
        );
        $table->add_field(
            "appointment_moment_price",
            "moment_price",
            __("Price", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip, "sub_type" => "none_negative_float"],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "appointment_amount_paid",
            "amount_paid",
            __("Amount paid", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the exact amount of money that was actually paid",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_float",
            ],
            "0",
            true,
            true,
            false,
        );

        $table->add_field(
            "appointment_user_ip",
            "user_ip",
            __("User IP", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "IP address of the customer when the booking was made.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            in_array("ip", $allowed_fields),
            true,
        );

        $tooltip = __(
            "Choose the appropriate booking status from the options available.",
            "webba-booking-lite",
        );
        $table->add_field(
            "appointment_status",
            "status",
            __("Status", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_booking_status_list(),
                "options" => WBK_Model_Utils::get_booking_status_list(),
            ],
            "pending",
            true,
            in_array("status", $allowed_fields),
            true,
        );
        $table->add_field(
            "appointment_creted_by",
            "created_by",
            __("Created by", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __(
                    "Whether the booking was created by the customer or an administrator.",
                    "webba-booking-lite",
                ),
                "items" => [
                    "na" => __("N/A", "webba-booking-lite"),
                    "customer" => __("Customer", "webba-booking-lite"),
                    "admin" => __("Administrator", "webba-booking-lite"),
                ],
            ],
            "na",
            false,
            false,
        );
        $table->add_field(
            "appointment_service_category",
            "service_category",
            __("Service category", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Service category at the time of booking.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_lang",
            "lang",
            "lang",
            "text",
            "",
            [
                "tooltip" => __("Language used when the booking was made.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_end",
            "end",
            "end",
            "text",
            "",
            [
                "tooltip" => __("End time of the booking (Unix timestamp).", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_attachment",
            "attachment",
            "attachment",
            "textarea",
            "",
            [
                "tooltip" => __(
                    "File attachments submitted with this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_payment_id",
            "payment_id",
            "payment_id",
            "text",
            "",
            [
                "tooltip" => __("Payment transaction identifier.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_stripe_charge_status",
            "stripe_charge_status",
            __("Stripe charge status", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Delayed Stripe charge state: card_saved, scheduled, processing, paid, or failed. Separate from booking status.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "appointment_stripe_delayed_meta",
            "stripe_delayed_meta",
            "stripe_delayed_meta",
            "text",
            "",
            [
                "tooltip" => __(
                    "Internal JSON snapshot for delayed Stripe charges (timing, amount, currency, customer/payment method refs).",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_token",
            "token",
            "token",
            "text",
            "",
            [
                "tooltip" => __(
                    "Unique token for customer access to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_admin_token",
            "admin_token",
            "admin_token",
            "text",
            "",
            [
                "tooltip" => __(
                    "Unique token for administrator access to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_payment_cancel_token",
            "payment_cancel_token",
            "payment_cancel_token",
            "text",
            "",
            [
                "tooltip" => __("Token used to cancel the payment.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_expiration_time",
            "expiration_time",
            "expiration_time",
            "text",
            "",
            [
                "tooltip" => __("Time when an unpaid booking expires.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_arrival_email_time",
            "arrival_email_time",
            "arrival_email_time",
            "text",
            "",
            [
                "tooltip" => __(
                    "Time when the arrival reminder email was sent.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_time_offset",
            "time_offset",
            "time_offset",
            "text",
            "",
            [
                "tooltip" => __("Time offset applied to this booking.", "webba-booking-lite"),
                "sub_type" => "integer",
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_gg_event_id",
            "gg_event_id",
            "gg_event_id",
            "text",
            "",
            [
                "tooltip" => __(
                    "Google Calendar event ID linked to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_outlook_event_id",
            "outlook_event_id",
            "outlook_event_id",
            "text",
            "",
            [
                "tooltip" => __(
                    "Outlook Calendar event ID linked to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_icloud_event_id",
            "icloud_event_id",
            "icloud_event_id",
            "text",
            "",
            [
                "tooltip" => __(
                    "iCloud Calendar event UID mapping linked to this booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_prev_status",
            "prev_status",
            "prev_status",
            "text",
            "",
            [
                "tooltip" => __(
                    "Previous booking status before the last change.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_amount_details",
            "amount_details",
            "amount_details",
            "textarea",
            "",
            [
                "tooltip" => __("Detailed breakdown of the booking amount.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_zoom_meeting_id",
            "zoom_meeting_id",
            "zoom_meeting_id",
            "text",
            "",
            [
                "tooltip" => __("Zoom meeting ID for this booking.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_zoom_meeting_url",
            "zoom_meeting_url",
            "zoom_meeting_url",
            "text",
            "",
            [
                "tooltip" => __("Zoom meeting URL for this booking.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_zoom_meeting_pwd",
            "zoom_meeting_pwd",
            "zoom_meeting_pwd",
            "text",
            "",
            [
                "tooltip" => __("Zoom meeting password for this booking.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );

        $table->add_field(
            "appointment_google_meet_link",
            "google_meet_link",
            "google_meet_link",
            "text",
            "",
            [
                "tooltip" => __("Google Meet link for this booking.", "webba-booking-lite"),
            ],
            "",
            false,
            false,
            false,
        );
        $table->add_field(
            "appointment_paid_with_coupon",
            "paid_with_coupon",
            "paid_with_coupon",
            "text",
            "",
            [
                "tooltip" => __(
                    "Whether this booking was paid using a coupon.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );

        $table->add_field(
            "booking_package_id",
            "package_id",
            __("Visit package", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Customer visit package used for this booking, if any.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "0",
            false,
            false,
            false,
        );

        $table->add_field(
            "booking_package_credits_used",
            "package_credits_used",
            __("Package visits used", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Number of package visits consumed by this booking.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "0",
            false,
            false,
            false,
        );

        $table->sync_structure();

        $table = WbkData()->models->add($table, $db_prefix . "wbk_appointments");

        $services = WBK_Model_Utils::get_services(true);
        $table->fields
            ->get_element_at("appointment_service_id")
            ->set_filter_data("select", ["IN"], [], "", $services);

        $statuses = WBK_Model_Utils::get_booking_status_list();
        $table->fields
            ->get_element_at("appointment_status")
            ->set_filter_data("select", ["IN"], [], "", $statuses);

        date_default_timezone_set(get_option("wbk_timezone", "UTC"));
        $start = strtotime("today midnight");
        $end = strtotime(
            "+ " . get_option("wbk_filter_default_days_number", "30") . " day",
            time(),
        );
        $default_range = [$start, $end];

        if (
            isset($_REQUEST["filters"]["appointment_day"]["ignore"]) &&
            $_REQUEST["filters"]["appointment_day"]["ignore"] == true
        ) {
            $default_range = [null, null];
        }

        $table->fields
            ->get_element_at("appointment_day")
            ->set_filter_data("wbk_date_range", [">=", "<="], $default_range, " AND ");
        $table->fields
            ->get_element_at("appointment_staff_member_id")
            ->set_filter_data("select", ["IN"], [], "", WBK_Model_Utils::get_staff_member_ids());
        $table->fields
            ->get_element_at("appointment_created_on")
            ->set_filter_data("wbk_date_range", [">=", "<="], [null, null], " AND ");
        date_default_timezone_set("UTC");

        date_default_timezone_set(get_option("wbk_timezone", "UTC"));
        date_default_timezone_set("UTC");

        $services = WBK_Model_Utils::get_services(true);

        // connected calendars
        $table = new WbkData\Model($db_prefix . "wbk_connected_calendars");
        $table->set_duplicatable(false);
        $table->set_single_item_name(__("Connected calendar", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Connected calendars", "webba-booking-lite"));
        $table->sections["general"] = __("General", "webba-booking-lite");
        $table->sections["advanced"] = __("Advanced", "webba-booking-lite");

        $table->add_field(
            "calendar_provider",
            "provider",
            __("Calendar provider", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Select the calendar provider to connect (Google Calendar, Microsoft Outlook, or iCloud Calendar).",
                    "webba-booking-lite",
                ),
                "options" => [
                    [
                        "value" => "google",
                        "title" => __("Google Calendar", "webba-booking-lite"),
                        "icon" => "icon-google.svg",
                    ],
                    [
                        "value" => "outlook",
                        "title" => __("Microsoft/Outlook", "webba-booking-lite"),
                        "icon" => "icon-microsoft.svg",
                        "required_plan" => "premium",
                    ],
                    [
                        "value" => "icloud",
                        "title" => __("iCloud Calendar", "webba-booking-lite"),
                        "icon" => "icon-brand-apple.svg",
                        "required_plan" => "premium",
                    ],
                ],
                "radio_type" => "icon",
            ],
            "google",
            true,
            true,
        );

        $tooltip = __("Enter a name to identify the calendar.", "webba-booking-lite");
        $table->add_field(
            "calendar_name",
            "name",
            __("Calendar name (internal use only)", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
        );

        $tooltip = "";
        $table->add_field(
            "calendar_easy_auth",
            "easy_auth",
            __("Automatic authorization (recommended)", "webba-booking-lite"),
            "checkbox",
            "advanced",
            [
                "yes" => __("Enabled", "webba-booking-lite"),
                "tooltip" => __(
                    "Enable easy authorization for this calendar (recommended)",
                    "webba-booking-lite",
                ),
                "hidden" => true,
            ],
            "yes",
            true,
            false,
            false,
        );

        $table->add_field(
            "calendar_user_id",
            "user_id",
            __("User", "webba-booking-lite"),
            "select",
            "advanced",
            [
                "tooltip" => $tooltip,
                "items" => [],
                "options" => "backend",
            ],
            0,
            true,
            false,
            false,
        );

        $tooltip = __("Select calendar from the auhtorized account.", "webba-booking-lite");
        $table->add_field(
            "calendar_in_provider_id",
            "in_provider_id",
            __("Calendar in Provider Account", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "enable" => [
                    "endpoint" => "get-calendar-auth-data",
                    "data" => [
                        "calendar_id" => "id",
                    ],
                    "conditions" => [
                        [
                            "operator" => "=",
                            "value" => true,
                            "field" => "isAuthenticated",
                        ],
                    ],
                ],
                "hide" => [["id", ">", "0"]],
                "options" => "backend",
            ],
            "",
            true,
            true,
            false,
        );

        $tooltip = __("Choose the calendar connection mode", "webba-booking-lite");
        $table->add_field(
            "calendar_mode",
            "mode",
            __("Mode", "webba-booking-lite"),
            "radio",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_connected_calendar_modes(),
                "options" => WBK_Model_Utils::get_connected_calendar_modes(),
                "default_value" => "Two-ways",
                "description" => __(
                    '<strong>One-way (import):</strong> This mode will import all unavailable times from your Connected Calendar to Webba Calendar. No meeting data is imported, only the time slots.<br><br>
                    <strong>One-way (export):</strong> This mode will automatically add Webba bookings to your Connected Calendar, but will not check availability of your Connected Calendar (risk of double-booking).<br><br>
                    <strong>Two-ways (recommended):</strong> This mode will both import unavailable times from Connected Calendar to Webba Calendar and add Webba bookings to your Connected Calendar.<br><br>',
                    "webba-booking-lite",
                ),
                "radio_type" => "dots",
            ],
            "Two-ways",
            true,
            true,
            true,
        );

        $table->add_field(
            "calendar_access_token",
            "access_token",
            __("Authorization", "webba-booking-lite"),
            "wbk_google_access_token",
            null,
            [
                "tooltip" => __(
                    "Authorization status for the connected calendar account.",
                    "webba-booking-lite",
                ),
                "hidden" => true,
            ],
            "general",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Enable this option to automatically add Google Meet video conferencing to calendar events.",
            "webba-booking-lite",
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_connected_calendars");

        // Coupons
        $table = new WbkData\Model($db_prefix . "wbk_coupons");
        $table->set_single_item_name(__("Coupon", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Coupons", "webba-booking-lite"));

        $tooltip = __("Enter a coupon code.", "webba-booking-lite");
        $table->add_field("coupon_name", "name", __("Coupon", "webba-booking-lite"), "text", "", [
            "tooltip" => $tooltip,
        ]);

        $tooltip = __(
            "Define the time period during which the coupon will be valid.",
            "webba-booking-lite",
        );
        $table->add_field(
            "coupon_date_range",
            "date_range",
            __("Available on", "webba-booking-lite"),
            "date_range",
            "",
            [
                "tooltip" => $tooltip,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            false,
        );

        $tooltip = __(
            "Choose the service(-s) for which the coupon will be applicable.",
            "webba-booking-lite",
        );
        $table->add_field(
            "coupon_services",
            "services",
            __("Services", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_services(),
                "multiple" => true,
                "options" => "services",
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __(
            "Specify the Usage limit for the coupon - the maximum number of times it can be applied. Leaving it blank means unlimited use.",
            "webba-booking-lite",
        );
        $table->add_field(
            "coupon_maximum",
            "maximum",
            __("Usage limit", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => $tooltip,
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "coupon_used",
            "used",
            __("Used", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Number of times this coupon has been used.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "",
            false,
            true,
            false,
        );

        $tooltip = __(
            "Speficy the fixed amount that will be applied as the discount.",
            "webba-booking-lite",
        );
        $table->add_field(
            "coupon_amount_fixed",
            "amount_fixed",
            __("Discount (fixed)", "webba-booking-lite"),
            "price",
            "",
            [
                "tooltip" => $tooltip,

                "sub_type" => "none_negative_float",
            ],
            "0",
            true,
            true,
            true,
        );

        $tooltip = __(
            "Speficy the percentage that will be applied as the discount.",
            "webba-booking-lite",
        );
        $table->add_field(
            "coupon_amount_percentage",
            "amount_percentage",
            __("Discount (percentage)", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => $tooltip,
                "sub_type" => "none_negative_float",
            ],
            "100",
            true,
            true,
            true,
        );
        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_coupons");

        // Gift cards
        $table = new WbkData\Model($db_prefix . "wbk_gift_cards");
        $table->set_single_item_name(__("Gift card", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Gift cards", "webba-booking-lite"));

        $table->add_field(
            "gift_card_code",
            "code",
            __("Gift card code", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Unique code for this gift card. A random unused code is generated by default.",
                    "webba-booking-lite",
                ),
                "sub_type" => "gift_card_code",
            ],
        );

        $table->add_field(
            "gift_card_card_token",
            "card_token",
            __("Card token", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Secret token used in the public gift card landing URL.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );

        $table->add_field(
            "gift_card_buyer_name",
            "buyer_name",
            __("Buyer name", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the name of the person ordering the gift card.",
                    "webba-booking-lite",
                ),
            ],
        );

        $table->add_field(
            "gift_card_buyer_email",
            "buyer_email",
            __("Buyer email", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the email of the person ordering the gift card.",
                    "webba-booking-lite",
                ),
                "sub_type" => "email",
            ],
        );

        $table->add_field(
            "gift_card_recipient_name",
            "recipient_name",
            __("Recipient name", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Enter the name of the gift card recipient.", "webba-booking-lite"),
            ],
        );

        $table->add_field(
            "gift_card_recipient_email",
            "recipient_email",
            __("Recipient email", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the email of the gift card recipient.",
                    "webba-booking-lite",
                ),
                "sub_type" => "email",
            ],
        );

        $table->add_field(
            "gift_card_message",
            "message",
            __("Message", "webba-booking-lite"),
            "textarea",
            "",
            [
                "tooltip" => __(
                    "Optional personal message included in the recipient email.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "gift_card_amount",
            "amount",
            __("Amount", "webba-booking-lite"),
            "price",
            "",
            [
                "tooltip" => __("Enter the gift card amount.", "webba-booking-lite"),
                "sub_type" => "positive_float",
            ],
            "",
            true,
            true,
            true,
        );

        $table->add_field(
            "gift_card_design",
            "design",
            __("Design", "webba-booking-lite"),
            "gift_card_design",
            "",
            [
                "tooltip" => __(
                    "Visual card design emailed to the recipient as a PDF.",
                    "webba-booking-lite",
                ),
                "options" => WBK_Gift_Card_Design::get_variant_choices(),
            ],
            WBK_Gift_Card_Design::VARIANT_BOTANICAL_GREEN,
            true,
            true,
            false,
        );

        $table->add_field(
            "gift_card_expiration_date",
            "expiration_date",
            __("Expiration date", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => __(
                    "Select the date when the gift card expires.",
                    "webba-booking-lite",
                ),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "gift_card_send_on",
            "send_on",
            __("Send card on", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => __(
                    "Select the date when the gift card should be sent. Must be earlier than the expiration date.",
                    "webba-booking-lite",
                ),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            true,
        );

        $table->add_field(
            "gift_card_applicable_for_all_services",
            "applicable_for_all_services",
            __("Applicable for all services", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Apply this gift card to all services. Uncheck to choose specific services.",
                    "webba-booking-lite",
                ),
            ],
            "yes",
            true,
            false,
            false,
        );

        $table->add_field(
            "gift_card_services",
            "services",
            __("Services", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __(
                    "Choose the service(-s) for which the gift card will be applicable.",
                    "webba-booking-lite",
                ),
                "items" => WBK_Model_Utils::get_services(),
                "multiple" => true,
                "options" => "services",
            ],
            null,
            true,
            false,
            false,
        );

        $table->fields
            ->get_element_at("gift_card_services")
            ->set_dependency([["applicable_for_all_services", "!=", "yes"]]);

        $table->add_field(
            "gift_card_sent",
            "sent",
            __("Recipient notified", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Set automatically when the gift card delivery email is sent to the recipient.",
                    "webba-booking-lite",
                ),
            ],
            "",
            false,
            false,
            false,
        );

        $table->add_field(
            "gift_card_history",
            "history",
            __("History", "webba-booking-lite"),
            "textarea",
            "",
            [
                "tooltip" => __(
                    "JSON list of redemptions. Each entry has time (Unix timestamp) and amount used.",
                    "webba-booking-lite",
                ),
            ],
            "[]",
            false,
            false,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_gift_cards");

        // Visit package products (sellable templates)
        $table = new WbkData\Model($db_prefix . "wbk_package_products");
        $table->set_single_item_name(__("Package product", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Package products", "webba-booking-lite"));
        $table->sections["details"] = __("Details", "webba-booking-lite");
        $table->sections["pricing"] = __("Pricing", "webba-booking-lite");
        $table->sections["rules"] = __("Rules", "webba-booking-lite");

        $table->add_field(
            "package_product_name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "details",
            [
                "tooltip" => __(
                    "Name of the visit package shown to customers.",
                    "webba-booking-lite",
                ),
            ],
        );

        $table->add_field(
            "package_product_description",
            "description",
            __("Description", "webba-booking-lite"),
            "textarea",
            "details",
            [
                "tooltip" => __("Short description of what this package includes.", "webba-booking-lite"),
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_status",
            "status",
            __("Status", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __(
                    "Draft packages are hidden. Archived packages cannot be purchased but existing instances remain usable.",
                    "webba-booking-lite",
                ),
                "items" => WBK_Package_Product::get_status_options(),
                "options" => WBK_Package_Product::get_status_options(),
            ],
            WBK_Package_Product::STATUS_DRAFT,
            true,
            true,
            true,
        );

        $table->add_field(
            "package_product_applicable_for_all_services",
            "applicable_for_all_services",
            __("Applicable for all services", "webba-booking-lite"),
            "checkbox",
            "details",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Allow this package for all services that support packages. Services using start and end time selection are excluded.",
                    "webba-booking-lite",
                ),
            ],
            "yes",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_services",
            "services",
            __("Services", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __(
                    "Services that can be booked with this package. Services using start and end time selection are not listed.",
                    "webba-booking-lite",
                ),
                "items" => WBK_Model_Utils::get_package_eligible_services(),
                "multiple" => true,
                "options" => "services",
            ],
            null,
            true,
            false,
            false,
        );

        $table->fields
            ->get_element_at("package_product_services")
            ->set_dependency([["applicable_for_all_services", "!=", "yes"]]);

        $table->add_field(
            "package_product_visit_count",
            "visit_count",
            __("Number of visits", "webba-booking-lite"),
            "text",
            "pricing",
            [
                "tooltip" => __("How many visits are included in this package.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "10",
            true,
            true,
            true,
        );

        $table->add_field(
            "package_product_price",
            "price",
            __("Price", "webba-booking-lite"),
            "price",
            "pricing",
            [
                "tooltip" => __("Purchase price for this package.", "webba-booking-lite"),
                "sub_type" => "none_negative_float",
            ],
            "0",
            true,
            true,
            true,
        );

        $tooltip = __(
            "Select the preferred payment method(s) for this package.",
            "webba-booking-lite",
        );
        $payment_methods = WBK_Model_Utils::get_all_payment_methods();
        $table->add_field(
            "package_product_payment_methods",
            "payment_methods",
            __("Payment methods", "webba-booking-lite"),
            "select",
            "pricing",
            [
                "tooltip" => $tooltip,
                "multiple" => true,
                "options" => "backend",
                "items" => $payment_methods,
                "description" => __(
                    "IMPORTANT! For Google Pay/Apple pay and Other Payment Methods to work you have to activate them in your Stripe account",
                    "webba-booking-lite",
                ),
            ],
            null,
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_woo_product",
            "woo_product",
            __("WooCommerce product", "webba-booking-lite"),
            "select",
            "pricing",
            [
                "tooltip" => __(
                    "Set WooCommerce product associated with this package. Set only if WooCommerce is used as payment method.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
                "pro_version" => true,
                "required_plan" => "standard", // TIER 2
                "options" => "backend",
            ],
            null,
            true,
            false,
            false,
        );

        $table->fields
            ->get_element_at("package_product_woo_product")
            ->set_dependency([["payment_methods", "contains", "woocommerce"]]);

        $table->add_field(
            "package_product_expiry_type",
            "expiry_type",
            __("Expiry type", "webba-booking-lite"),
            "select",
            "rules",
            [
                "tooltip" => __("How package validity is calculated.", "webba-booking-lite"),
                "items" => WBK_Package_Product::get_expiry_type_options(),
                "options" => WBK_Package_Product::get_expiry_type_options(),
            ],
            WBK_Package_Product::EXPIRY_NONE,
            true,
            false,
            true,
        );

        $table->add_field(
            "package_product_expiry_fixed_date",
            "expiry_fixed_date",
            __("Fixed expiry date", "webba-booking-lite"),
            "wbk_date",
            "rules",
            [
                "tooltip" => __("Package expires on this date.", "webba-booking-lite"),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            false,
            false,
        );

        $table->fields
            ->get_element_at("package_product_expiry_fixed_date")
            ->set_dependency([["expiry_type", "=", WBK_Package_Product::EXPIRY_FIXED]]);

        $table->add_field(
            "package_product_expiry_relative_days",
            "expiry_relative_days",
            __("Valid for (days)", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Number of days the package stays valid after it starts.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "90",
            true,
            false,
            true,
        );

        $table->fields
            ->get_element_at("package_product_expiry_relative_days")
            ->set_dependency([["expiry_type", "=", WBK_Package_Product::EXPIRY_RELATIVE]]);

        $table->add_field(
            "package_product_validity_starts",
            "validity_starts",
            __("Validity starts", "webba-booking-lite"),
            "select",
            "rules",
            [
                "tooltip" => __(
                    "When relative expiry countdown begins.",
                    "webba-booking-lite",
                ),
                "items" => WBK_Package_Product::get_validity_starts_options(),
                "options" => WBK_Package_Product::get_validity_starts_options(),
            ],
            WBK_Package_Product::START_ON_PURCHASE,
            true,
            false,
            true,
        );

        $table->fields
            ->get_element_at("package_product_validity_starts")
            ->set_dependency([["expiry_type", "=", WBK_Package_Product::EXPIRY_RELATIVE]]);

        $table->add_field(
            "package_product_min_interval_days",
            "min_interval_days",
            __("Minimum days between visits", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Minimum number of days between package-covered bookings. Leave empty for no minimum.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_max_visits_per_day",
            "max_visits_per_day",
            __("Max visits per day", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Maximum package visits allowed in a single day. Leave empty for unlimited.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_max_visits_per_week",
            "max_visits_per_week",
            __("Max visits per week", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Maximum package visits allowed per calendar week. Leave empty for unlimited.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_max_visits_per_month",
            "max_visits_per_month",
            __("Max visits per month", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Maximum package visits allowed per calendar month. Leave empty for unlimited.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_cancel_restore_credits",
            "cancel_restore_credits",
            __("Restore visits on customer cancel", "webba-booking-lite"),
            "checkbox",
            "rules",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "When enabled, visits are returned if the customer cancels the booking.",
                    "webba-booking-lite",
                ),
            ],
            "yes",
            true,
            false,
            false,
        );

        $table->add_field(
            "package_product_max_active_per_customer",
            "max_active_per_customer",
            __("Max active packages per customer", "webba-booking-lite"),
            "text",
            "rules",
            [
                "tooltip" => __(
                    "Limit how many active instances of this product a customer may hold. Leave empty for unlimited.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "",
            true,
            false,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_package_products");

        // Customer visit package instances
        $table = new WbkData\Model($db_prefix . "wbk_customer_packages");
        $table->set_single_item_name(__("Customer package", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Customer packages", "webba-booking-lite"));

        $table->add_field(
            "customer_package_name",
            "name",
            __("Package name", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Name copied from the package product at purchase.", "webba-booking-lite"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_product_id",
            "product_id",
            __("Package product", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __("Product this instance was created from.", "webba-booking-lite"),
                "items" => WBK_Model_Utils::get_package_product_options(),
                "options" => "package_products",
            ],
            null,
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_user_id",
            "user_id",
            __("Customer", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __("WordPress user who owns this package.", "webba-booking-lite"),
                "items" => WBK_User_Utils::get_wp_users(),
                "options" => "backend",
            ],
            null,
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_email",
            "email",
            __("Email", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Customer email snapshot.", "webba-booking-lite"),
                "sub_type" => "email",
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_first_name",
            "first_name",
            __("First name", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Customer first name snapshot.", "webba-booking-lite"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_last_name",
            "last_name",
            __("Last name", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Customer last name snapshot.", "webba-booking-lite"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_phone",
            "phone",
            __("Phone", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Customer phone snapshot.", "webba-booking-lite"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_total_credits",
            "total_credits",
            __("Total visits", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Original number of visits.", "webba-booking-lite"),
                "sub_type" => "positive_integer",
            ],
            "0",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_remaining_credits",
            "remaining_credits",
            __("Remaining visits", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Visits still available.", "webba-booking-lite"),
                "sub_type" => "none_negative_integer",
            ],
            "0",
            true,
            true,
            true,
        );

        $table->add_field(
            "customer_package_held_credits",
            "held_credits",
            __("Held visits", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Visits reserved for pending bookings.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
            ],
            "0",
            false,
            true,
            false,
        );

        $table->add_field(
            "customer_package_status",
            "status",
            __("Status", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __("Current package status.", "webba-booking-lite"),
                "items" => WBK_Customer_Package::get_status_options(),
                "options" => WBK_Customer_Package::get_status_options(),
            ],
            WBK_Customer_Package::STATUS_ACTIVE,
            true,
            true,
            true,
        );

        $table->add_field(
            "customer_package_purchased_at",
            "purchased_at",
            __("Purchased at", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => __("When the package was purchased or granted.", "webba-booking-lite"),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_activated_at",
            "activated_at",
            __("Activated at", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => __("When validity started.", "webba-booking-lite"),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_expires_at",
            "expires_at",
            __("Expires at", "webba-booking-lite"),
            "wbk_date",
            "",
            [
                "tooltip" => __("Package expiry date. Empty means no expiry.", "webba-booking-lite"),
                "date_format" => $date_format,
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            true,
            true,
        );

        $table->add_field(
            "customer_package_payment_method",
            "payment_method",
            __("Payment method", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => __("How this package was paid for.", "webba-booking-lite"),
                "options" => "backend",
                "items" => WBK_Model_Utils::get_all_payment_methods(),
            ],
            "",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_payment_ref",
            "payment_ref",
            __("Payment reference", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __("Gateway payment reference.", "webba-booking-lite"),
            ],
            "",
            false,
            true,
            false,
        );

        $table->add_field(
            "customer_package_amount_paid",
            "amount_paid",
            __("Amount paid", "webba-booking-lite"),
            "price",
            "",
            [
                "tooltip" => __("Amount paid for this package.", "webba-booking-lite"),
                "sub_type" => "none_negative_float",
            ],
            "0",
            true,
            true,
            false,
        );

        $table->add_field(
            "customer_package_rules_snapshot",
            "rules_snapshot",
            __("Rules snapshot", "webba-booking-lite"),
            "textarea",
            "",
            [
                "tooltip" => __(
                    "JSON snapshot of product rules at purchase time.",
                    "webba-booking-lite",
                ),
            ],
            "{}",
            false,
            false,
            false,
        );

        $table->add_field(
            "customer_package_ledger",
            "ledger",
            __("Ledger", "webba-booking-lite"),
            "textarea",
            "",
            [
                "tooltip" => __(
                    "Append-only JSON ledger of credit movements.",
                    "webba-booking-lite",
                ),
            ],
            "[]",
            false,
            false,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_customer_packages");

        // Pricing rules
        $table = new WbkData\Model($db_prefix . "wbk_pricing_rules");
        $table->set_single_item_name(__("Pricing rule", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Pricing rules", "webba-booking-lite"));
        $tooltip = __("Enter a name to identify the pricing rule.", "webba-booking-lite");
        $table->add_field(
            "pricing_rule_name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => $tooltip],
        );

        $tooltip = __(
            "Specify the order for applying pricing rules to a service. This matters when you apply multiple rules for the same service.",
            "webba-booking-lite",
        );
        $table->add_field(
            "pricing_rule_priority",
            "priority",
            __("Priority", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "options" => [
                    "1" => __("low", "webba-booking-lite"),
                    "10" => __("medium", "webba-booking-lite"),
                    "20" => __("high", "webba-booking-lite"),
                ],
            ],
            1,
            true,
            true,
            true,
        );

        $tooltip =
            'Select the <a rel="noopener" target="_blank" href="https://webba-booking.com/documentation/payment/pricing-rules/">type of pricing rule</a>.';

        $table->add_field(
            "pricing_rule_type",
            "type",
            __("Type", "webba-booking-lite"),
            "select",
            "",
            [
                "tooltip" => $tooltip,
                "options" => [
                    "date_range" => __("Price for date range", "webba-booking-lite"),
                    "early_booking" => __("Price for early booking", "webba-booking-lite"),
                    "custom_field" => __("Price based on custom field value", "webba-booking-lite"),
                    "day_of_week_and_time" => __(
                        "Price for day of week and time range",
                        "webba-booking-lite",
                    ),
                    "number_of_seats" => __(
                        "Price based on number of seats booked",
                        "webba-booking-lite",
                    ),
                    "number_of_timeslots" => __(
                        "Price based on number of timeslots booked",
                        "webba-booking-lite",
                    ),
                ],
            ],
            null,
            true,
            true,
            true,
        );

        $table->add_field(
            "pricing_rule_date_range",
            "date_range",
            __("Date range", "webba-booking-lite"),
            "date_range",
            "",
            [
                "tooltip" => __(
                    "Define the date range during which this pricing rule applies.",
                    "webba-booking-lite",
                ),
                "time_zone" => get_option("wbk_timezone", "UTC"),
            ],
            "",
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_days_number",
            "days_number",
            __("Minimum number of days before the booked date", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Minimum number of days before the booked date required for early booking discount.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
            ],
            "",
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_custom_field_id",
            "custom_field_id",
            __("Custom field ID", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the ID of the custom form field to match.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
        );

        $table->add_field(
            "pricing_rule_custom_field_operator",
            "custom_field_operator",
            __("Operator", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Choose how to compare the custom field value.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "equals" => __("equals", "webba-booking-lite"),
                    "more_than" => __("more than", "webba-booking-lite"),
                    "less_than" => __("less than", "webba-booking-lite"),
                ],
            ],
            "equals",
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_custom_field_value",
            "custom_field_value",
            __("Custom field value", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the value to compare against the custom field.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
        );

        $table->add_field(
            "pricing_rule_number_of_seats_operator",
            "number_of_seats_operator",
            __("Operator", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Choose how to compare the number of seats booked.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "equals" => __("equals", "webba-booking-lite"),
                    "more_than" => __("more than", "webba-booking-lite"),
                    "less_than" => __("less than", "webba-booking-lite"),
                ],
            ],
            "equals",
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_number_of_seats_value",
            "number_of_seats_value",
            __("Number of seats", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the number of seats to compare against.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
        );

        $table->add_field(
            "pricing_rule_number_of_timeslots_operator",
            "number_of_timeslots_operator",
            __("Operator", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Choose how to compare the number of timeslots booked.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "equals" => __("equals", "webba-booking-lite"),
                    "more_than" => __("more than", "webba-booking-lite"),
                    "less_than" => __("less than", "webba-booking-lite"),
                ],
            ],
            "equals",
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_number_of_timeslots_value",
            "number_of_timeslots_value",
            __("Number of timeslots", "webba-booking-lite"),
            "text",
            "",
            [
                "tooltip" => __(
                    "Enter the number of timeslots to compare against.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
        );

        $table->add_field(
            "pricing_rule_only_same_service",
            "only_same_service",
            __("Only timeslots in the same service", "webba-booking-lite"),
            "checkbox",
            "",
            ["yes" => __("Yes", "webba-booking-lite"), "tooltip" => $tooltip],
            "",
            true,
            false,
            false,
        );

        $day_time_default = [];

        $table->add_field(
            "pricing_rule_day_time",
            "day_time",
            __("Day of week and time range", "webba-booking-lite"),
            "wbk_business_hours",
            "",
            [
                "tooltip" => __(
                    "Select the days of the week and time range for this pricing rule.",
                    "webba-booking-lite",
                ),
            ],
            $day_time_default,
            true,
            false,
            false,
        );

        $table->add_field(
            "pricing_rule_action",
            "action",
            __("Action", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Choose whether to increase, reduce, or replace the service price.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "increase" => __("increase", "webba-booking-lite"),
                    "reduce" => __("reduce", "webba-booking-lite"),
                    "replace" => __("replace", "webba-booking-lite"),
                ],
            ],
            "increase",
        );

        $tooltip = __(
            "Set the value by which the price will be increased, decreased, or replaced.",
            "webba-booking-lite",
        );
        $table->add_field(
            "pricing_rule_amount",
            "amount",
            __("Amount", "webba-booking-lite"),
            "price",
            "",
            [
                "tooltip" => $tooltip,
                "sub_type" => "none_negative_float",
            ],
            "0",
            true,
            true,
            false,
        );
        $table->add_field(
            "pricing_rule_fixed_percent",
            "fixed_percent",
            __("Fixed / percent", "webba-booking-lite"),
            "radio",
            "",
            [
                "tooltip" => __(
                    "Choose whether the amount is a fixed value or a percentage.",
                    "webba-booking-lite",
                ),
                "options" => [
                    "fixed" => __("fixed", "webba-booking-lite"),
                    "percent" => __("percent", "webba-booking-lite"),
                ],
            ],
            "fixed",
        );
        $table->add_field(
            "pricing_rule_multiply_amount",
            "multiply_amount",
            __("Multiply amount by the field value", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Multiply the rule amount by the custom field value.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "pricing_rule_related_to_seats_number",
            "related_to_seats_number",
            __("The field is related to the number of seats booked", "webba-booking-lite"),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Enable if the custom field value represents the number of seats booked.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );

        $table->add_field(
            "pricing_rule_is_for_entire_order",
            "is_for_entire_order",
            __(
                "Apply the pricing rule to the entire order instead of individual time slots.",
                "webba-booking-lite",
            ),
            "checkbox",
            "",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => __(
                    "Apply the pricing rule to the entire order instead of individual time slots.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );

        $table = WbkData()->models->add($table, $db_prefix . "wbk_pricing_rules");

        $table->fields
            ->get_element_at("pricing_rule_date_range")
            ->set_dependency([["type", "=", "date_range"]]);
        $table->fields
            ->get_element_at("pricing_rule_days_number")
            ->set_dependency([["type", "=", "early_booking"]]);
        $table->fields
            ->get_element_at("pricing_rule_custom_field_id")
            ->set_dependency([["type", "=", "custom_field"]]);
        $table->fields
            ->get_element_at("pricing_rule_custom_field_operator")
            ->set_dependency([["type", "=", "custom_field"]]);
        $table->fields
            ->get_element_at("pricing_rule_custom_field_value")
            ->set_dependency([["type", "=", "custom_field"]]);
        $table->fields
            ->get_element_at("pricing_rule_number_of_seats_operator")
            ->set_dependency([["type", "=", "number_of_seats"]]);
        $table->fields
            ->get_element_at("pricing_rule_number_of_seats_value")
            ->set_dependency([["type", "=", "number_of_seats"]]);
        $table->fields
            ->get_element_at("pricing_rule_number_of_timeslots_operator")
            ->set_dependency([["type", "=", "number_of_timeslots"]]);
        $table->fields
            ->get_element_at("pricing_rule_number_of_timeslots_value")
            ->set_dependency([["type", "=", "number_of_timeslots"]]);
        $table->fields
            ->get_element_at("pricing_rule_only_same_service")
            ->set_dependency([["type", "=", "number_of_timeslots"]]);
        $table->fields
            ->get_element_at("pricing_rule_multiply_amount")
            ->set_dependency([["type", "=", "custom_field"]]);
        $table->fields
            ->get_element_at("pricing_rule_related_to_seats_number")
            ->set_dependency([["type", "=", "custom_field"]]);
        $table->fields
            ->get_element_at("pricing_rule_day_time")
            ->set_dependency([["type", "=", "day_of_week_and_time"]]);
        $table->fields
            ->get_element_at("pricing_rule_fixed_percent")
            ->set_dependency([["action", "!=", "replace"], ["action", "!=", "multiply"]]);

        $table->sync_structure();

        // Forms
        $table = new Model($db_prefix . "wbk_forms");
        $table->set_single_item_name(__("Form", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Forms", "webba-booking-lite"));
        $table->add_field(
            "name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "",
            ["tooltip" => __("Enter form name.", "webba-booking-lite")],
            "",
            true,
            true,
            false,
        );
        $table->add_field(
            "fields",
            "fields",
            __("Fields", "webba-booking-lite"),
            "wbk_form_fields",
            "",
            [
                "tooltip" => __(
                    "Configure the custom fields that customers fill out during booking.",
                    "webba-booking-lite",
                ),
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "is_default",
            "is_default",
            __("Default", "webba-booking-lite"),
            "checkbox",
            "",
            ["yes" => __("Yes", "webba-booking-lite")],
            "",
            false,
            false,
            false,
        );

        $table->sync_structure();
        $table = WbkData()->models->add($table, $db_prefix . "wbk_forms");

        // Locations
        $table = new WbkData\Model($db_prefix . "wbk_locations");
        $table->set_single_item_name(__("Location", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Locations", "webba-booking-lite"));
        $table->sections["general"] = __("General", "webba-booking-lite");

        $tooltip = __("Enter location name.", "webba-booking-lite");
        $table->add_field(
            "location_name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
        );

        $tooltip = __("Enter a description of the location.", "webba-booking-lite");
        $table->add_field(
            "location_description",
            "description",
            __("Description", "webba-booking-lite"),
            "editor",
            "general",
            [
                "tooltip" => $tooltip,
            ],
            "",
            true,
            false,
            false,
        );
        $tooltip = __("Enter address.", "webba-booking-lite");
        $table->add_field(
            "location_address",
            "address",
            __("Address", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
            "",
            true,
            true,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_locations");

        // Extras
        $table = new WbkData\Model($db_prefix . "wbk_extras");
        $table->set_single_item_name(__("Extra", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Extras", "webba-booking-lite"));
        $table->sections["details"] = __("Details", "webba-booking-lite");
        $table->sections["pricing"] = __("Pricing", "webba-booking-lite");

        $table->add_field(
            "extra_image",
            "image",
            __("Photo", "webba-booking-lite"),
            "file",
            "details",
            [
                "tooltip" => __(
                    'Upload main service image which will show up in the booking form. Leave empty if you don\'t want to show any image.',
                    "webba-booking-lite",
                ),
                "required_plan" => "premium",
            ],
            "",
            true,
            true,
            false,
        );
        $table->add_field(
            "extra_name",
            "name",
            __("Extra name", "webba-booking-lite"),
            "text",
            "details",
            [
                "tooltip" => __("Enter a name for this extra.", "webba-booking-lite"),
                "required_plan" => "premium",
            ],
        );
        $table->add_field(
            "extra_description",
            "description",
            __("Description", "webba-booking-lite"),
            "editor",
            "details",
            [
                "tooltip" => __("Enter a description of the extra.", "webba-booking-lite"),
                "required_plan" => "premium",
            ],
            "",
            true,
            false,
            false,
        );
        $table->add_field(
            "extra_min_quantity",
            "min_quantity",
            __("Min / max items per booking", "webba-booking-lite"),
            "limitation",
            "details",
            [
                "tooltip" => __(
                    "Set the minimum and maximum number of this extra a customer can add in one booking. For example, enter 2 in the minimum if they must take at least two, or set maximum to cap how many they may select.",
                    "webba-booking-lite",
                ),
                "min_field" => "min_quantity",
                "max_field" => "max_quantity",
                "required_plan" => "premium",
            ],
            "1",
            true,
            false,
        );
        $table->add_field(
            "extra_max_quantity",
            "max_quantity",
            __("Maximum quantity of this extra", "webba-booking-lite"),
            "text",
            "details",
            [
                "tooltip" => __(
                    "Upper limit on how many of this extra a customer can choose in a single booking.",
                    "webba-booking-lite",
                ),
                "sub_type" => "positive_integer",
                "hidden" => true,
                "required_plan" => "premium",
            ],
            "1",
            true,
            false,
        );

        $table->add_field(
            "extra_services",
            "services",
            __("Hourly Services / Rentals", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __(
                    "Select the services where this extra is available.",
                    "webba-booking-lite",
                ),
                "options" => "services",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $table->add_field(
            "extra_units",
            "units",
            __("Daily Services / Rentals", "webba-booking-lite"),
            "select",
            "details",
            [
                "tooltip" => __(
                    "Select the services where this extra is available.",
                    "webba-booking-lite",
                ),
                "options" => "units",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __(
            'Set the price per item. Leaving it as 0, will show price as "Free" in the booking form.',
            "webba-booking-lite",
        );
        $table->add_field(
            "extra_price",
            "price",
            __("Price per item", "webba-booking-lite"),
            "text",
            "pricing",
            [
                "tooltip" => $tooltip,
                "sub_type" => "none_negative_float",
                "required_plan" => "premium",
            ],
            "0",
            true,
            true,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_extras");

        // Units
        $table = new WbkData\Model($db_prefix . "wbk_units");
        $table->set_single_item_name(__("Unit", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Units", "webba-booking-lite"));
        $table->sections["general"] = __("General", "webba-booking-lite");
        $table->sections["availability"] = __("Availability", "webba-booking-lite");
        $table->sections["price"] = __("Price", "webba-booking-lite");
        $table->sections["integrations"] = __("Integrations", "webba-booking-lite");

        $tooltip = __("Enter the unit name.", "webba-booking-lite");
        $table->add_field(
            "unit_name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
        );

        $tooltip = __("Enter a description of the unit.", "webba-booking-lite");
        $table->add_field(
            "unit_description",
            "description",
            __("Description", "webba-booking-lite"),
            "editor",
            "general",
            ["tooltip" => $tooltip],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Upload an image for this unit. Leave empty if you do not want to show an image.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_image",
            "image",
            __("Image", "webba-booking-lite"),
            "file",
            "general",
            ["tooltip" => $tooltip],
            "",
            true,
            true,
            false,
        );

        $tooltip = __("Select the locations where this unit is available.", "webba-booking-lite");
        $table->add_field(
            "unit_locations",
            "locations",
            __("Locations", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "locations",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __(
            "Choose which form customers will see when booking this unit. Keep the default Webba Form, or create one in Form Builder and select it here.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_form_id",
            "form_id",
            __("Booking form", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "forms",
                "null_value" => [
                    "0" => __("Default Form", "webba-booking-lite"),
                ],
            ],
            "0",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Select which extras customers can add when booking this unit.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_extras",
            "extras",
            __("Extras", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "extras",
                "multiple" => true,
                "required_plan" => "premium",
            ],
            null,
            true,
            false,
            false,
        );
        /*
        $tooltip = __(
            "Select other units to suggest as similar alternatives.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_similar_units",
            "similar_units",
            __("Similar units", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "units",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );
        */

        $tooltip = __(
            "How many units of this type are available at the selected location(s).",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_quantity",
            "quantity",
            __("Quantity", "webba-booking-lite"),
            "text",
            "availability",
            [
                "tooltip" => $tooltip,
                "sub_type" => "positive_integer",
            ],
            "1",
        );

        $tooltip = __(
            "Maximum number of people allowed per unit. Leave empty if not applicable.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_capacity",
            "capacity",
            __("Capacity", "webba-booking-lite"),
            "text",
            "availability",
            [
                "tooltip" => $tooltip,
            ],
            "1",
            true,
            true,
            false,
        );

        $tooltip = __("Count adults separately for this unit.", "webba-booking-lite");
        $table->add_field(
            "unit_attendee_type_adult",
            "attendee_type_adult",
            __("Adult", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
                "at_least_one_checked_rule" => [
                    "threshold_field" => "capacity",
                    "threshold_operator" => ">",
                    "threshold_value" => "0",
                    "target_fields" => [
                        "attendee_type_adult",
                        "attendee_type_child",
                        "attendee_type_infant",
                    ],
                    "checked_value" => "yes",
                    "message" => __(
                        "Turn on at least one attendee type (Adult, Child, or Infant) when capacity is greater than 0.",
                        "webba-booking-lite",
                    ),
                ],
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Count children separately for this unit.", "webba-booking-lite");
        $table->add_field(
            "unit_attendee_type_child",
            "attendee_type_child",
            __("Child", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Count infants separately for this unit.", "webba-booking-lite");
        $table->add_field(
            "unit_attendee_type_infant",
            "attendee_type_infant",
            __("Infant", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Describe when this unit is bookable (e.g. date ranges). Leave empty for year-round availability (360 days).",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_availability_date_ranges",
            "availability_date_ranges",
            __("Availability date ranges", "webba-booking-lite"),
            "availability_ranges",
            "availability",
            ["tooltip" => $tooltip],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "When enabled, availability rules repeat each year on the same calendar dates.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_availability_recurring_annually",
            "availability_recurring_annually",
            __("Recurring annually", "webba-booking-lite"),
            "checkbox",
            "availability",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Minimum number of days required between the booking date and the start of the stay (or rental period).",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_buffer_before",
            "buffer_before",
            __("Buffer before (days)", "webba-booking-lite"),
            "text",
            "availability",
            ["tooltip" => $tooltip, "sub_type" => "none_negative_integer"],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Minimum number of days required after the end of the stay before the unit can be booked again.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_buffer_after",
            "buffer_after",
            __("Buffer after (days)", "webba-booking-lite"),
            "text",
            "availability",
            ["tooltip" => $tooltip, "sub_type" => "none_negative_integer"],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Minimum length of a booking in days.", "webba-booking-lite");
        $table->add_field(
            "unit_min_booking_days",
            "min_booking_days",
            __("Min booking days", "webba-booking-lite"),
            "text",
            "availability",
            ["tooltip" => $tooltip, "sub_type" => "positive_integer"],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Maximum length of a booking in days.", "webba-booking-lite");
        $table->add_field(
            "unit_max_booking_days",
            "max_booking_days",
            __("Max booking days", "webba-booking-lite"),
            "text",
            "availability",
            ["tooltip" => $tooltip, "sub_type" => "positive_integer"],
            "",
            true,
            false,
            false,
        );

        $tooltip = __("Enter the price for this unit.", "webba-booking-lite");
        $table->add_field(
            "unit_price",
            "price",
            __("Price", "webba-booking-lite"),
            "price_variant",
            "price",
            ["tooltip" => $tooltip],
            "0",
            true,
            true,
            true,
        );

        $tooltip = __(
            "Enable to charge this unit based on the number of people instead of charging one fixed unit price.",
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_charge_per_person",
            "charge_per_person",
            __("Charge per person", "webba-booking-lite"),
            "checkbox",
            "price",
            [
                "yes" => __("Yes", "webba-booking-lite"),
                "tooltip" => $tooltip,
            ],
            "",
            true,
            false,
            false,
        );

        $tooltip = __(
            "Select the preferred payment method(s) for this unit.",
            "webba-booking-lite",
        );
        $payment_methods = WBK_Model_Utils::get_all_payment_methods();
        $table->add_field(
            "unit_payment_methods",
            "payment_methods",
            __("Payment methods", "webba-booking-lite"),
            "select",
            "price",
            [
                "tooltip" => $tooltip,
                "multiple" => true,
                "options" => "backend",
                "items" => $payment_methods,
                "description" => __(
                    "IMPORTANT! For Google Pay/Apple pay and Other Payment Methods to work you have to activate them in your Stripe account",
                    "webba-booking-lite",
                ),
            ],
            null,
            true,
            false,
            false,
        );

        // WooCommerce product ID
        $table->add_field(
            "unit_woo_product",
            "woo_product",
            __("WooCommerce product ID for unit", "webba-booking-lite"),
            "select",
            "price",
            [
                "tooltip" => __(
                    "Set ID of the product associated with this unit. Set only if WooCommerce is used as payment method.",
                    "webba-booking-lite",
                ),
                "sub_type" => "none_negative_integer",
                "pro_version" => true,
                "required_plan" => "standard", // TIER 2
                "options" => "backend",
            ],
            "0",
            true,
            false,
            false,
        );

        $tooltip = __(
            'Select the connected calendar(s) that should sync with this unit\'s bookings. (Available after connecting your Google account.)',
            "webba-booking-lite",
        );
        $table->add_field(
            "unit_connected_calendars",
            "connected_calendars",
            __("Connected calendars", "webba-booking-lite"),
            "select",
            "integrations",
            [
                "tooltip" => $tooltip,
                "multiple" => true,
                "options" => "connected_calendars",
            ],
            null,
            true,
            false,
            false,
        );

        if ($table->fields->get_element_at("unit_attendee_type_adult") != false) {
            $table->fields
                ->get_element_at("unit_attendee_type_adult")
                ->set_dependency([["capacity", ">", "0"]]);
        }
        if ($table->fields->get_element_at("unit_attendee_type_child") != false) {
            $table->fields
                ->get_element_at("unit_attendee_type_child")
                ->set_dependency([["capacity", ">", "0"]]);
        }
        if ($table->fields->get_element_at("unit_attendee_type_infant") != false) {
            $table->fields
                ->get_element_at("unit_attendee_type_infant")
                ->set_dependency([["capacity", ">", "0"]]);
        }
        if ($table->fields->get_element_at("unit_charge_per_person") != false) {
            $table->fields
                ->get_element_at("unit_charge_per_person")
                ->set_dependency([["capacity", ">", "1"]]);
        }

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_units");

        // Staff members
        $table = new WbkData\Model($db_prefix . "wbk_staff_members");
        $table->set_single_item_name(__("Staff member", "webba-booking-lite"));
        $table->set_multiple_item_name(__("Staff members", "webba-booking-lite"));
        $table->sections["general"] = __("General", "webba-booking-lite");
        $table->sections["hours"] = __("Schedule", "webba-booking-lite");

        $tooltip = __("Enter staff member name.", "webba-booking-lite");
        $table->add_field(
            "staff_name",
            "name",
            __("Name", "webba-booking-lite"),
            "text",
            "general",
            ["tooltip" => $tooltip],
        );

        $tooltip = __("Enter staff member email address.", "webba-booking-lite");
        $table->add_field(
            "staff_email",
            "email",
            __("Email", "webba-booking-lite"),
            "text",
            "general",
            [
                "tooltip" => $tooltip,
                "sub_type" => "email",
            ],
            "",
            true,
            true,
            false,
        );

        $tooltip = __(
            "Select the WordPress user associated with this staff member.",
            "webba-booking-lite",
        );
        $table->add_field(
            "staff_wordpress_user",
            "wordpress_user",
            __("WordPress user", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "backend",
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __("Select a photo for this staff member.", "webba-booking-lite");
        $table->add_field(
            "staff_photo",
            "photo",
            __("Photo", "webba-booking-lite"),
            "file",
            "general",
            [
                "tooltip" => $tooltip,
            ],
            "",
            true,
            true,
            false,
        );

        $tooltip = __(
            "Select the services that this staff member can provide.",
            "webba-booking-lite",
        );
        $table->add_field(
            "staff_services",
            "services",
            __("Services", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "items" => WBK_Model_Utils::get_services(),
                "options" => "services",
                "multiple" => true,
            ],
            null,
            true,
            true,
            false,
        );

        $tooltip = __("Select the location where this staff member works.", "webba-booking-lite");
        $table->add_field(
            "staff_locations",
            "locations",
            __("Locations", "webba-booking-lite"),
            "select",
            "general",
            [
                "tooltip" => $tooltip,
                "options" => "locations",
                "multiple" => true,
            ],
            null,
            true,
            true,
            false,
        );

        $tooltip = __(
            "Select the connected calendar(s) available for this staff member.",
            "webba-booking-lite",
        );
        $table->add_field(
            "staff_connected_calendars",
            "connected_calendars",
            __("Connected calendars", "webba-booking-lite"),
            "select",
            "integrations",
            [
                "tooltip" => $tooltip,
                "options" => "connected_calendars",
                "multiple" => true,
            ],
            null,
            true,
            false,
            false,
        );

        $tooltip = __(
            "Select the days and time intervals when this staff member is available.",
            "webba-booking-lite",
        );
        $business_hours_default = [
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "1",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "1",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "2",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "2",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "3",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "3",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "4",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "4",
                "status" => "active",
            ],
            [
                "start" => 32400,
                "end" => 46800,
                "day_of_week" => "5",
                "status" => "active",
            ],
            [
                "start" => 50400,
                "end" => 64800,
                "day_of_week" => "5",
                "status" => "active",
            ],
        ];

        $table->add_field(
            "staff_business_hours",
            "business_hours",
            __("Business hours", "webba-booking-lite"),
            "wbk_business_hours",
            "hours",
            ["tooltip" => $tooltip],
            $business_hours_default,
            true,
            false,
            false,
        );

        $table->sync_structure();
        WbkData()->models->add($table, $db_prefix . "wbk_staff_members");
    }
}
?>
