<?php

if (!defined("ABSPATH")) {
    exit();
}

class WBK_Model_Updater
{
    static function is_update_required($version)
    {
        if (isset($_GET[$version]) && current_user_can("manage_options")) {
            return true;
        }
        $update_status = get_option("wbk_update_status", "");
        if ($update_status == "") {
            return true;
        } else {
            if (!isset($update_status[$version])) {
                return true;
            }
        }
        return false;
    }
    static function set_update_as_complete($version)
    {
        $update_status = get_option("wbk_update_status", "");
        if ($update_status == "") {
            $update_status = [];
            $update_status[$version] = true;
        } else {
            $update_status[$version] = true;
        }
        update_option("wbk_update_status", $update_status);
    }
    public static function run_update()
    {
        WBK_Model_Utils::ensure_db_prefix();
        if (!WBK_Model_Utils::table_exists("wbk_services")) {
            return;
        }
        self::update_4_3_0_1();
        self::update_4_5_1();
        self::update_5_0_0_static();

        self::update_5_0_37();
        self::update_5_0_44();
        self::update_5_0_46();
        self::update_5_0_55();
        self::update_5_1_0();
        self::update_5_1_2();
        self::update_5_1_3();
        self::update_5_1_5();

        self::update_booking_status_v_5_1_15();
        self::update_existing_email_templates_v_5_1_15();
        self::generate_template_from_options_v_5_1_15();
        self::generate_default_templates_v_5_1_15();
        self::update_service_colors_v_5_1_18();
        self::merge_existing_service_to_en_v_5_1_18();
        self::update_default_templates_v_5_1_18();
        self::create_appearance_config_css_v6_0_3();
        self::update_services_6_0_9();
        self::update_appearance_6_1_0();
        self::update_settings_fields_6_3_0_clone_modified_options();
        self::update_settings_fields_6_3_0_update_url_fields();
        self::update_settings_fields_6_3_0_update_formats();
        self::update_settings_fields_6_3_0_update_conditional_options();
        self::update_settings_fields_6_3_0_update_service_categories();
        self::update_settings_fields_6_3_0_update_service_overrides();
        self::update_settings_fields_6_3_9_update_google_calendars();
        self::update_custom_fields_6_3_11();
        self::update_services_6_3_11();
        self::update_email_notifications_6_3_11();
        self::create_default_booking_form_6_4_20();
        self::flush_push_service_worker_rewrite_6_4_21();
        self::enable_email_templates_v_6_5_0();
        self::create_gift_card_email_templats_6_5_1();
        self::update_mollie_message_6_5_1();
        self::create_wait_list_email_template_6_5_5();
        self::create_package_email_templates_6_5_9();
        self::create_package_email_templates_6_5_9_1();
        self::create_package_email_templates_6_5_9_2();
        self::update_services_time_selection_default();
    }

    /**
     * Flush rewrite rules so the push service worker URL is registered.
     *
     * @return void
     */
    public static function flush_push_service_worker_rewrite_6_4_21(): void
    {
        if (!self::is_update_required("flush_push_service_worker_rewrite_6_4_21")) {
            return;
        }

        flush_rewrite_rules(false);
        self::set_update_as_complete("flush_push_service_worker_rewrite_6_4_21");
    }

    /**
     * Create the default booking form in the database when missing.
     *
     * @return void
     */
    public static function create_default_booking_form_6_4_20(): void
    {
        if (!self::is_update_required("create_default_booking_form_6_4_20")) {
            return;
        }

        global $wpdb;

        $table = get_option("wbk_db_prefix", "") . "wbk_forms";
        $table_exists =
            $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table))) ===
            $table;

        if (!$table_exists) {
            self::set_update_as_complete("create_default_booking_form_6_4_20");
            return;
        }

        $column = $wpdb->get_results(
            $wpdb->prepare("SHOW COLUMNS FROM `{$table}` LIKE %s", "is_default"),
        );

        if (empty($column)) {
            $wpdb->query(
                "ALTER TABLE `{$table}` ADD `is_default` varchar(128) NOT NULL DEFAULT ''",
            );
        }

        $existing_default_id = $wpdb->get_var(
            "SELECT id FROM `{$table}` WHERE is_default = 'yes' ORDER BY id ASC LIMIT 1",
        );

        if ($existing_default_id) {
            self::set_update_as_complete("create_default_booking_form_6_4_20");
            return;
        }

        $form = new WBK_Form(null);
        $form->set_name(__("Default form", "webba-booking-lite"));
        $form->set_fields(WBK_Form_Builder_Utils::get_seed_default_fields());
        $form->set("is_default", "yes");
        $form->save();

        self::set_update_as_complete("create_default_booking_form_6_4_20");
    }

    static function update_4_3_0_1()
    {
        global $wpdb;
        if (self::is_update_required("update_4_3_0_1")) {
            if (WBK_Model_Utils::table_exists("wbk_services")) {
                $wpdb->query(
                    "ALTER TABLE " .
                        get_option("wbk_db_prefix", "") .
                        "wbk_services" .
                        " ROW_FORMAT=DYNAMIC",
                );
            }
            if (WBK_Model_Utils::table_exists("wbk_appointments")) {
                $wpdb->query(
                    "ALTER TABLE " .
                        get_option("wbk_db_prefix", "") .
                        "wbk_appointments" .
                        " ROW_FORMAT=DYNAMIC",
                );
            }

            self::set_update_as_complete("update_4_3_0_1");
        }
    }
    static function update_4_5_1() {}

    static function update_5_0_0_static()
    {
        update_option("wbk_mode", "webba5");
        update_option("wbk_appointments_auto_lock_allow_unlock", "disallow");
        update_option("wbk_allow_manage_by_link", "yes");
        update_option("wbk_email_customer_book_multiple_mode", "one");
        update_option("wbk_email_admin_book_multiple_mode", "one");
        update_option("wbk_email_admin_cancel_multiple_mode", "one");
        update_option("wbk_email_customer_cancel_multiple_mode", "one");
        update_option("wbk_email_admin_cancel_multiple_mode", "one");
        update_option("wbk_email_admin_cancel_multiple_mode", "one");

        if (self::is_update_required("update_5_0_0_static")) {
            update_option("wbk_date_format", get_option("date_format"));
            update_option("wbk_time_format", get_option("time_format"));
            update_option("wbk_start_of_week", get_option("start_of_week"));

            self::set_update_as_complete("update_5_0_0_static");
        }
    }
    static function update_5_0_37()
    {
        global $wpdb;
        if (self::is_update_required("update_5_0_37")) {
            $previous_proudct_id = get_option("wbk_woo_product_id", "");
            if (is_numeric($previous_proudct_id)) {
                $services_ids = WBK_Model_Utils::get_service_ids();
                foreach ($services_ids as $service_id) {
                    $service = new WBK_Service($service_id);
                    if (!$service->is_loaded()) {
                        continue;
                    }
                    if ($service->get_payment_methods() == "") {
                        continue;
                    }
                    $payment_methods = json_decode($service->get_payment_methods(), true);
                    if (is_array($payment_methods) && in_array("woocommerce", $payment_methods)) {
                        $service->set("woo_product", $previous_proudct_id);
                        $service->save();
                    }
                }
            }
            self::set_update_as_complete("update_5_0_37");
        }
    }
    static function update_5_0_44()
    {
        global $wpdb;
        if (self::is_update_required("update_5_0_44_1")) {
            if (!WBK_Model_Utils::table_exists("wbk_services")) {
                return;
            }
            $wpdb->query(
                "ALTER TABLE " .
                    get_option("wbk_db_prefix", "") .
                    "wbk_services CHANGE `multi_mode_limit` `multi_mode_limit` INT UNSIGNED NULL DEFAULT NULL",
            );
            $wpdb->query(
                "ALTER TABLE " .
                    get_option("wbk_db_prefix", "") .
                    "wbk_services CHANGE `multi_mode_low_limit` `multi_mode_low_limit` INT UNSIGNED NULL DEFAULT NULL",
            );

            self::set_update_as_complete("update_5_0_44_1");
        }
    }

    static function update_5_0_46()
    {
        global $wpdb;
        if (self::is_update_required("update_5_0_46")) {
            $default_value = ["complete_status", "thankyou_message", "complete_payment"];
            $value = get_option("wbk_woo_complete_action", $default_value);
            if (is_array($value) && !in_array("complete_payment", $value)) {
                $value[] = "complete_payment";
                update_option("wbk_woo_complete_action", $value);
            }
            self::set_update_as_complete("update_5_0_46");
        }
    }

    /**
     * Initialize automatic user creation and create booking customer role
     *
     * @return void
     */
    static function update_5_0_55(): void
    {
        if (!self::is_update_required("update_5_0_55")) {
            return;
        }

        if (!wbk_fs()->is__premium_only() || !wbk_fs()->can_use_premium_code()) {
            return;
        }

        $services = WBK_Model_Utils::get_services();

        if (count($services) > 0) {
            return;
        }

        update_option("wbk_create_user_on_booking", true);

        self::set_update_as_complete("update_5_0_55");
    }
    static function update_5_1_0()
    {
        global $wpdb;
        if (self::is_update_required("update_5_1_0")) {
            if (!WBK_Model_Utils::table_exists("wbk_services")) {
                return;
            }
            // update business hours format
            $table_name = get_option("wbk_db_prefix", "") . "wbk_services";
            $new_column = "business_hours";
            $source_column = "business_hours_v4";

            $source_column_exists = $wpdb->get_results(
                $wpdb->prepare("SHOW COLUMNS FROM `$table_name` LIKE %s", $source_column),
            );
            if (!empty($source_column_exists)) {
                $wpdb->query(
                    "UPDATE `$table_name` SET `$new_column` = `$source_column` WHERE `$new_column` IS NULL OR `$new_column` = ''",
                );
            }
            $wpdb->query(
                " ALTER TABLE `$table_name` CHANGE `business_hours` `business_hours` MEDIUMTEXT",
            );

            foreach (WBK_Model_Utils::get_service_ids() as $service_id) {
                $service = new WBK_Service($service_id);
                if (!$service->is_loaded()) {
                    continue;
                }
                $service->set(
                    "business_hours",
                    WBK_Model_Utils::extract_bh_availability_from_v4(
                        $service->get("business_hours"),
                    ),
                );
                $service->save();
            }

            $prefix = get_option("wbk_db_prefix", "");

            // Process Google calendars table
            $cal_table = $prefix . "wbk_gg_calendars";
            $cal_old = "calendar_id";
            $cal_new = "ggid";

            if ($wpdb->get_var("SHOW TABLES LIKE '$cal_table'") == $cal_table) {
                $new_exists = $wpdb->get_results("SHOW COLUMNS FROM $cal_table LIKE '$cal_new'");
                if (empty($new_exists)) {
                    $wpdb->query("ALTER TABLE $cal_table ADD COLUMN `$cal_new` VARCHAR(256)");
                }
                $old_exists = $wpdb->get_results("SHOW COLUMNS FROM $cal_table LIKE '$cal_old'");
                if (!empty($old_exists)) {
                    $wpdb->query(
                        "UPDATE $cal_table SET `$cal_new` = `$cal_old` WHERE `$cal_old` IS NOT NULL",
                    );
                }
            }

            // Process service categories table
            $cat_table = $prefix . "wbk_service_categories";
            $cat_old = "category_list";
            $cat_new = "list";

            if ($wpdb->get_var("SHOW TABLES LIKE '$cat_table'") == $cat_table) {
                $new_exists = $wpdb->get_results("SHOW COLUMNS FROM $cat_table LIKE '$cat_new'");
                if (empty($new_exists)) {
                    $wpdb->query(
                        "ALTER TABLE $cat_table ADD COLUMN `$cat_new` VARCHAR(1024) NULL DEFAULT NULL",
                    );
                }
                $old_exists = $wpdb->get_results("SHOW COLUMNS FROM $cat_table LIKE '$cat_old'");
                if (!empty($old_exists)) {
                    $wpdb->query(
                        "UPDATE $cat_table SET `$cat_new` = `$cat_old` WHERE `$cat_old` IS NOT NULL",
                    );
                }
            }
            self::set_update_as_complete("update_5_1_0");
        }
    }
    static function update_5_1_2()
    {
        global $wpdb;
        if (self::is_update_required("update_5_1_2")) {
            if (!WBK_Model_Utils::table_exists("wbk_services")) {
                return;
            }
            $table_name = get_option("wbk_db_prefix", "") . "wbk_services";
            $wpdb->query(
                " ALTER TABLE `$table_name` CHANGE `business_hours` `business_hours` MEDIUMTEXT",
            );
            foreach (WBK_Model_Utils::get_service_ids() as $service_id) {
                $service = new WBK_Service($service_id);
                if (!$service->is_loaded()) {
                    continue;
                }
                if (strpos($service->get("business_hours"), "dow_availability") !== false) {
                    $v4_res = WBK_Model_Utils::extract_bh_availability_from_v4(
                        $service->get("business_hours_v4"),
                    );
                    if (!$v4_res) {
                        $v4_res = "[]";
                    }
                    $service->set("business_hours", $v4_res);
                    $service->save();
                }
            }
        }
        self::set_update_as_complete("update_5_1_2");
    }
    static function update_5_1_3()
    {
        global $wpdb;
        if (self::is_update_required("update_5_1_3")) {
            foreach (WBK_Model_Utils::get_service_ids() as $service_id) {
                $service = new WBK_Service($service_id);
                if (!$service->is_loaded()) {
                    continue;
                }
                $bh = json_decode($service->get("business_hours"));
                if ($bh == false || is_null($bh)) {
                    $v4_res = WBK_Model_Utils::extract_bh_availability_from_v4(
                        $service->get("business_hours_v4"),
                    );
                    if (!$v4_res) {
                        $v4_res = "[]";
                    }
                    $service->set("business_hours", $v4_res);
                    $service->save();
                }
            }
        }
        self::set_update_as_complete("update_5_1_3");
    }

    static function update_5_1_5()
    {
        global $wpdb;
        if (self::is_update_required("update_5_1_5")) {
            foreach (WBK_Model_Utils::get_pricing_rules() as $id => $name) {
                $pricing_rule = new WBK_Pricing_Rule($id);
                if (
                    !$pricing_rule->is_loaded() ||
                    $pricing_rule->get_type() != "day_of_week_and_time"
                ) {
                    continue;
                }
                if (strpos($pricing_rule->get("day_time"), "dow_availability") !== false) {
                    $v4_res = WBK_Model_Utils::extract_bh_availability_from_v4(
                        $pricing_rule->get("day_time"),
                    );
                    if (!$v4_res) {
                        $v4_res = "[]";
                    }
                    $pricing_rule->set("day_time", $v4_res);
                    $pricing_rule->save();
                }
            }
        }
        self::set_update_as_complete("update_5_1_5");
    }

    static function update_existing_email_templates_v_5_1_15()
    {
        global $wpdb;
        if (self::is_update_required("update_existing_email_templates_v_5_1_15")) {
            $template_data = WBK_Model_Utils::get_email_template_type_usage(
                "notification_template",
            );
            foreach ($template_data["email_template_ids"] as $email_template_id) {
                self::supplement_template_from_options(
                    $email_template_id,
                    get_option("wbk_email_customer_book_subject", ""),
                    ["customer"],
                    "booking_created_by_customer",
                    $template_data["service_ids"],
                );
            }

            $template_data = WBK_Model_Utils::get_email_template_type_usage("arrived_template");
            foreach ($template_data["email_template_ids"] as $email_template_id) {
                self::supplement_template_from_options(
                    $email_template_id,
                    get_option("wbk_email_customer_arrived_subject", ""),
                    ["customer"],
                    "booking_finished",
                    $template_data["service_ids"],
                );
            }

            $template_data = WBK_Model_Utils::get_email_template_type_usage("reminder_template");
            foreach ($template_data["email_template_ids"] as $email_template_id) {
                self::supplement_template_from_options(
                    $email_template_id,
                    get_option("wbk_email_customer_daily_subject", ""),
                    ["customer"],
                    "customer_reminder",
                    $template_data["service_ids"],
                );
            }

            $template_data = WBK_Model_Utils::get_email_template_type_usage("invoice_template");
            foreach ($template_data["email_template_ids"] as $email_template_id) {
                self::supplement_template_from_options(
                    $email_template_id,
                    get_option("wbk_email_customer_invoice_subject", ""),
                    ["customer"],
                    "booking_paid",
                    $template_data["service_ids"],
                );
            }

            $template_data = WBK_Model_Utils::get_email_template_type_usage(
                "booking_changed_template",
            );
            foreach ($template_data["email_template_ids"] as $email_template_id) {
                self::supplement_template_from_options(
                    $email_template_id,
                    get_option("wbk_email_on_update_booking_subject", ""),
                    ["customer"],
                    "booking_updated_by_admin",
                    $template_data["service_ids"],
                );
            }
        }
        self::set_update_as_complete("update_existing_email_templates_v_5_1_15");
    }
    static function supplement_template_from_options(
        $template_id,
        $subject,
        $recipients = [],
        $trigger = "",
        $services = []
    ) {
        $template = new WBK_Email_Template($template_id);
        if (!$template->is_loaded()) {
            return false;
        }
        $template->set("subject", $subject);

        if (!empty($recipients)) {
            $template->set("recipients", json_encode($recipients));
        }

        if (!empty($trigger)) {
            $template->set("type", $trigger);
        }

        if (!empty($services)) {
            $template->set("services", json_encode($services));
        }

        $template->set("enabled", "yes");

        return $template->save();
    }

    static function get_option_template(): array
    {
        return [
            [
                "name" => "Send booking confirmation email (to customer)",
                "key_subject" => "wbk_email_customer_book_subject",
                "key_template" => "wbk_email_customer_book_message",
                "key_enabled" => "wbk_email_customer_book_status",
                "trigger" => "booking_created_by_customer",
                "recipients" => ["customer"],
            ],
            [
                "name" => "Send booking confirmation email (to customer)",
                "key_subject" => "wbk_email_customer_manual_book_subject",
                "key_template" => "wbk_email_customer_manual_book_message",
                "key_enabled" => "wbk_email_customer_book_status",
                "trigger" => "booking_created_by_admin",
                "recipients" => ["customer"],
            ],
            [
                "name" => "Send booking confirmation email (to admin)",
                "key_subject" => "wbk_email_admin_book_subject",
                "key_template" => "wbk_email_admin_book_message",
                "key_enabled" => "wbk_email_admin_book_status",
                "recipients" => ["admin"],
                "trigger" => "booking_created_by_admin,booking_created_by_customer",
            ],
            [
                "name" =>
                    "Send booking confirmation email (to other customers in the group booking)",
                "key_subject" => "wbk_email_secondary_book_subject",
                "key_template" => "wbk_email_secondary_book_message",
                "key_enabled" => "wbk_email_secondary_book_status",
                "recipients" => ["group"],
                "trigger" => "booking_created_by_admin,booking_created_by_customer",
            ],
            [
                "name" => "Welcome email body",
                "key_subject" => "wbk_user_welcome_email_subject",
                "key_template" => "wbk_user_welcome_email_body",
                "key_enabled" => "wbk_user_welcome_email_body",
                "recipients" => ["customer"],
                "trigger" => "user_registered",
            ],
            [
                "name" => "Send booking approval email (to customer)",
                "key_subject" => "wbk_email_customer_approve_subject",
                "key_template" => "wbk_email_customer_approve_message",
                "key_enabled" => "wbk_email_customer_approve_status",
                "recipients" => ["customer"],
                "trigger" => "booking_approved",
            ],
            [
                "name" => "Send booking cancelation email (to admin)",
                "key_subject" => "wbk_email_adimn_appointment_cancel_subject",
                "key_template" => "wbk_email_adimn_appointment_cancel_message",
                "key_enabled" => "wbk_email_adimn_appointment_cancel_status",
                "recipients" => ["admin"],
                "trigger" => "booking_cancelled_by_customer,booking_cancelled_auto",
            ],
            [
                "name" => "Send booking cancelation email (to customer)",
                "key_subject" => "wbk_email_customer_appointment_cancel_subject",
                "key_template" => "wbk_email_customer_appointment_cancel_message",
                "key_enabled" => "wbk_email_customer_appointment_cancel_status",
                "recipients" => ["customer"],
                "trigger" =>
                    "booking_cancelled_by_admin,booking_cancelled_by_customer,booking_cancelled_auto",
            ],
            [
                "name" => "Notification subject (when booking changes)",
                "key_subject" => "wbk_email_on_update_booking_subject",
                "key_template" => "",
                "key_enabled" => "wbk_email_on_update_booking_subject",
                "recipients" => ["customer", "admin"],
                "trigger" => "booking_updated_by_admin,booking_updated_by_customer",
            ],
            [
                "name" => "Send payment received email (to admin)",
                "key_subject" => "wbk_email_admin_paymentrcvd_subject",
                "key_template" => "wbk_email_admin_paymentrcvd_message",
                "key_enabled" => "wbk_email_admin_paymentrcvd_status",
                "recipients" => ["admin"],
                "trigger" => "booking_paid",
            ],
            [
                "name" => "Send payment received email (to customer)",
                "key_subject" => "wbk_email_customer_paymentrcvd_subject",
                "key_template" => "wbk_email_customer_paymentrcvd_message",
                "key_enabled" => "wbk_email_customer_paymentrcvd_status",
                "recipients" => ["customer"],
                "trigger" => "booking_paid",
            ],
            [
                "name" => 'Send status "Arrived" email (to customer)',
                "key_subject" => "wbk_email_customer_arrived_subject",
                "key_template" => "wbk_email_customer_arrived_message",
                "key_enabled" => "wbk_email_customer_arrived_status",
                "recipients" => ["customer"],
                "trigger" => "booking_finished",
            ],
            [
                "name" => "Send reminder email (to admin)",
                "key_subject" => "wbk_email_admin_daily_subject",
                "key_template" => "wbk_email_admin_daily_message",
                "key_enabled" => "wbk_email_admin_daily_status",
                "recipients" => ["admin"],
                "trigger" => "admin_reminder",
            ],
        ];
    }

    static function generate_template_from_options_v_5_1_15()
    {
        if (!self::is_update_required("generate_template_from_options_v_5_1_15")) {
            return;
        }

        $templates = self::get_option_template();
        $templates = self::filter_service_related_email_templates($templates);

        self::generate_email_templates($templates);

        self::set_update_as_complete("generate_template_from_options_v_5_1_15");
    }
    static function generate_default_templates_v_5_1_15(): void
    {
        if (!self::is_update_required("generate_default_templates_v_5_1_15")) {
            return;
        }

        $templates = [
            [
                "name" => __("After Booking is made by admin (to ADMIN)", "webba-booking-lite"),
                "trigger" => "booking_created_by_admin",
                "recipients" => ["admin"],
                "enabled" => false,
                "subject" => __("New Booking created for #service_name", "webba-booking-lite"),
                "template" => __(
                    'Hello Admin,<br><br>A new booking has been created for #service_name in Webba:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br><br>Current status: #status<br>To change status to "approved", go here: #admin_approve_link<br><br>Thank you!',
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("After Booking is made by admin (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "booking_created_by_admin",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __("New Booking created for #service_name", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name<br><br>A new booking has been created for #service_name in Webba:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br><br>Your booking may need to be first approved by the administrator.<br>Current status: #status<br><br>Thank you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking is made by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_created_by_customer",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __(
                    "Booking Confirmation for #service_name on #appointment_day",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello #customer_name,<br><br>Thank you for booking #service_name! Here are your booking details:<br><br>#booking_order<br>Duration: #duration<br>Total payment amount: #total_amount<br><br>Your booking may need to be first approved by the administrator.<br>Current status: #status<br><br>To manage, reschedule or cancel your booking, go to your dashboard: #dashboard_page<br><br>If you have any questions, please contact us.<br><br>Thank you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    'After Booking status is "Approved" (to CUSTOMER)',
                    "webba-booking-lite",
                ),
                "trigger" => "booking_approved",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __("APPROVED: Your Booking for #service_name", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name,<br><br>Great news! Your booking has been approved:<br>#booking_order<br>Current status: #status<br><br>To manage, reschedule or cancel your booking, go to your dashboard: #dashboard_page<br><br>If you have any questions, please contact us.<br><br>We look forward to serving you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking cancelled by admin (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_admin",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __(
                    "CANCELLED: Booking for #service_name on #appointment_day",
                    "webba-booking-lite",
                ),
                "template" => __(
                    'Hello #customer_name,<br><br>Admin has cancelled this booking:<br><strong>Booking:</strong> #booking_order<br><br>If you believe it\'s a mistake, please contact us.',
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking cancelled by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_customer",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __("CANCELLED: Your Booking for #service_name", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name,<br><br>You have cancelled the following booking:<br>#booking_order<br>Current status: #status<br><br>If you did it by mistake, please contact us.",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking cancelled by customer (to ADMIN)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_customer",
                "recipients" => ["admin"],
                "enabled" => true,
                "subject" => __(
                    "CANCELLED: #customer_name booking for #service_name on #appointment_day",
                    "webba-booking-lite",
                ),
                "template" => __(
                    'Hello Admin,<br><br>#customer_name has cancelled their booking:<br>#booking_order<br><br>If you believe it\'s a mistake, log into the Webba\'s dashboard and change booking status.',
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking cancelled automatically (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_auto",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __("Booking Cancelled for #service_name", "webba-booking-lite"),
                "template" => __(
                    'Hello #customer_name,<br><br>The following booking has been cancelled automatically:<br>#booking_order<br>Current status: #status<br><br>If you believe it\'s a mistake, please contact us.',
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking is updated by admin (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_admin",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __("UPDATED: Your Booking for #service_name", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name,<br><br>Your booking has been updated:<br>#booking_order<br>Current status: #status<br><br>To manage, reschedule or cancel your booking, go to your dashboard: #dashboard_page<br><br>If you have any questions, please contact us.<br><br>We look forward to serving you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking is updated by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_customer",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __("UPDATED: Your Booking for #service_name", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name,<br><br>Your booking has been updated:<br>#booking_order<br>Current status: #status<br><br>To manage, reschedule or cancel your booking, go to your dashboard: #dashboard_page<br><br>If you have any questions, please contact us.<br><br>We look forward to serving you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After Booking is updated by customer (to ADMIN)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_customer",
                "recipients" => ["admin"],
                "enabled" => true,
                "subject" => __(
                    "UPDATED: #customer_name updated booking for #service_name",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello,<br><br>#customer_name has updated their booking:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br>Current status: #status<br><br>Please check the updated details.",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("After Booking is paid email (to ADMIN)", "webba-booking-lite"),
                "trigger" => "booking_paid",
                "recipients" => ["admin"],
                "enabled" => true,
                "subject" => __(
                    "PAID: #customer_name paid for #service_name",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello,<br><br>The payment of #total_amount for the booking below has been received:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br>Current status: #status<br><br>Thank you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("After Booking is paid email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "booking_paid",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __(
                    "PAID: Your payment for #service_name is successful",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello #customer_name,<br><br>Your payment of #total_amount for the booking below has been received:<br>#booking_order<br><br>Thank you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Booking reminder email (to ADMIN)", "webba-booking-lite"),
                "trigger" => "admin_reminder",
                "recipients" => ["admin"],
                "enabled" => true,
                "subject" => __(
                    "REMINDER: Upcoming Booking for #service_name",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello,<br><br>This is an automatic reminder about the upcoming booking:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br>Current status: #status<br><br>Please prepare accordingly.",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Booking reminder email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "customer_reminder",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __(
                    "REMINDER: Your Upcoming Booking for #service_name",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello #customer_name,<br><br>This is a reminder of your upcoming booking:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br>Current status: #status<br><br>We look forward to serving you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Your Account details email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "user_registered",
                "recipients" => ["customer"],
                "enabled" => true,
                "subject" => __(
                    "Welcome, #customer_name! Here is how to manage your booking.",
                    "webba-booking-lite",
                ),
                "template" => __(
                    "Hello #customer_name,<br><br>You can now manage your bookings and profile anytime by going here: #dashboard_page<br><br>#user_login / #user_pass<br><br>If you have any questions, please contact us.<br><br>Thank you!",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __(
                    "After booking is finished: Thank you email (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_finished",
                "recipients" => ["customer"],
                "enabled" => false,
                "subject" => __("THANK YOU #customer_name!", "webba-booking-lite"),
                "template" => __(
                    "Hello #customer_name,<br><br>Thank you for using our service #service_name!<br><br>We hope you enjoyed it and look forward to seeing you again.",
                    "webba-booking-lite",
                ),
            ],
        ];

        $templates = array_map(function ($item) {
            $item["default"] = true;
            return $item;
        }, $templates);

        global $wpdb;

        $existing_templates = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT name FROM {$wpdb->prefix}wbk_email_templates WHERE is_default='yes'",
            ),
            ARRAY_N,
        );

        $existing_templates = array_map(function ($template) {
            return $template[0];
        }, $existing_templates);

        $templates = array_filter($templates, function ($template) use ($existing_templates) {
            return !in_array($template["name"], $existing_templates);
        });

        self::generate_email_templates($templates);

        self::set_update_as_complete("generate_default_templates_v_5_1_15");
    }

    static function filter_service_related_email_templates(array $templates): array
    {
        // new trigger name => old trigger name
        $old_triggers = [
            "booking_created_by_admin" => "notification_template",
            "booking_created_by_customer" => "notification_template",
            "customer_reminder" => "reminder_template",
            "booking_updated_by_admin" => "booking_changed_template",
            "booking_finished" => "arrived_template",
        ];

        // get all services
        $services = array_map(function ($id) {
            return new WBK_Service($id);
        }, WBK_Model_Utils::get_service_ids());

        // filter templates
        return array_map(function ($template) use ($services, $old_triggers) {
            $template["services"] = [];

            // filter services
            $allowed_services = array_filter($services, function ($service) use (
                $template,
                $old_triggers
            ) {
                $triggers = explode(",", $template["trigger"]);

                foreach ($triggers as $trigger) {
                    if (!isset($old_triggers[$trigger])) {
                        return true;
                    }

                    $service_trigger = $service->get($old_triggers[$trigger]);
                    if (
                        empty($service_trigger) ||
                        $service_trigger === null ||
                        $service_trigger == false ||
                        $service_trigger == 0
                    ) {
                        return true;
                    }
                }

                return false;
            });

            foreach ($allowed_services as $service) {
                $template["services"][] = $service->get_id();
            }

            return $template;
        }, $templates);
    }

    static function generate_email_templates(array $templates): void
    {
        $model_name = WBK_Model_Utils::get_db_prefix() . "wbk_email_templates";
        if (!WbkData()->models->get_element_at($model_name)) {
            return;
        }
        foreach ($templates as $template) {
            $triggers = explode(",", $template["trigger"]);

            foreach ($triggers as $trigger) {
                $enabled = isset($template["key_enabled"])
                    ? get_option($template["key_enabled"], null)
                    : null;

                if (empty($enabled) || $enabled === null || $enabled == false) {
                    if (isset($template["key_enabled"])) {
                        continue;
                    }
                }

                $email = new WBK_Email_Template(null);
                $email->set("name", $template["name"]);

                if (isset($template["key_subject"])) {
                    $email->set("subject", get_option($template["key_subject"], ""));
                } elseif (isset($template["subject"])) {
                    $email->set("subject", $template["subject"]);
                }

                if (isset($template["key_template"])) {
                    $email->set("template", get_option($template["key_template"], ""));
                } elseif (isset($template["template"])) {
                    $email->set("template", $template["template"]);
                }

                if (isset($template["default"]) && $template["default"] === true) {
                    $email->set("is_default", "yes");
                }

                if (isset($template["enabled"])) {
                    $email->set("enabled", $template["enabled"] === true ? "yes" : "");
                }

                if (isset($template["services"])) {
                    $email->set("services", json_encode($template["services"]));
                }

                if ($enabled) {
                    $email->set("enabled", "yes");
                }

                if (isset($template["recipients"])) {
                    $email->set("recipients", json_encode($template["recipients"]));
                }

                if (isset($template["use_for_all_services"])) {
                    $email->set(
                        "use_for_all_services",
                        $template["use_for_all_services"] === true ||
                        $template["use_for_all_services"] === "yes"
                            ? "yes"
                            : "",
                    );
                }

                if (isset($template["pdf_attachment"])) {
                    $email->set("pdf_attachment", $template["pdf_attachment"]);
                }

                if (isset($template["calendar_event"])) {
                    $email->set(
                        "calendar_event",
                        $template["calendar_event"] === true ||
                        $template["calendar_event"] === "yes"
                            ? "yes"
                            : "",
                    );
                }

                $email->set("type", $trigger);
                $email->save();
            }
        }
    }
    static function create_ht_file()
    {
        $path =
            WP_WEBBA_BOOKING__PLUGIN_DIR .
            DIRECTORY_SEPARATOR .
            "export" .
            DIRECTORY_SEPARATOR .
            ".htaccess";
        $content = "RewriteEngine On" . "\r\n";
        $content .=
            "RewriteCond %{HTTP_REFERER} !^" .
            get_admin_url() .
            "admin.php\?page\=wbk-appointments" .
            ".* [NC]" .
            "\r\n";
        $content .= "RewriteRule .* - [F]";
        if (!file_exists($path)) {
            file_put_contents($path, $content);
        }
    }
    static function update_booking_status_v_5_1_15()
    {
        if (!self::is_update_required("update_booking_status_v_5_1_15")) {
            return;
        }
        if (!WBK_Model_Utils::table_exists("wbk_appointments")) {
            return;
        }
        global $wpdb;
        $table_name = get_option("wbk_db_prefix", "") . "wbk_appointments";
        $wpdb->query("
            UPDATE `$table_name`
            SET `status` = 'approved'
            WHERE `status` IN (
                'paid',
                'paid_approved',
                'woocommerce',
                'added_by_admin_not_paid',
                'added_by_admin_paid'
            )
        ");
        $wpdb->query("UPDATE " . $table_name . " SET amount_paid = moment_price");
        self::set_update_as_complete("update_booking_status_v_5_1_15");
    }

    /**
     * Update color for services which have empty values before `color` column exist
     *
     * @return void
     */
    public static function update_service_colors_v_5_1_18(): void
    {
        if (!self::is_update_required("update_service_colors_v_5_1_18")) {
            return;
        }
        if (!WBK_Model_Utils::table_exists("wbk_services")) {
            return;
        }

        global $wpdb;
        $colors = [];
        $services = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id FROM " .
                    get_option("wbk_db_prefix", "") .
                    "wbk_services WHERE color IS NULL OR color=''",
            ),
            ARRAY_N,
        );

        if (empty($services)) {
            self::set_update_as_complete("update_service_colors_v_5_1_18");
            return;
        }

        foreach ($services as $service) {
            $color = WBK_Format_Utils::generate_random_color($colors);

            $wpdb->update(
                get_option("wbk_db_prefix", "") . "wbk_services",
                ["color" => $color],
                ["id" => $service[0]],
            );
        }

        self::set_update_as_complete("update_service_colors_v_5_1_18");
    }

    /**
     * Assign services for the template created from options, which have missed the service assignment in v5.1.16
     *
     * @return void
     */
    public static function merge_existing_service_to_en_v_5_1_18(): void
    {
        if (!self::is_update_required("merge_existing_service_to_en_v_5_1_18")) {
            return;
        }
        if (!WBK_Model_Utils::table_exists("wbk_email_templates")) {
            return;
        }

        global $wpdb;
        $templates = self::get_option_template();
        $templates = self::filter_service_related_email_templates($templates);

        $templates_obj = $wpdb->get_results(
            "SELECT * FROM " .
                get_option("wbk_db_prefix", "") .
                "wbk_email_templates
            WHERE (`name`, `type`, `recipients`) IN (
                " .
                implode(
                    ",",
                    array_map(function ($template) {
                        return "('" .
                            esc_sql($template["name"]) .
                            "', '" .
                            esc_sql($template["trigger"]) .
                            "', '" .
                            esc_sql(json_encode($template["recipients"])) .
                            "')";
                    }, $templates),
                ) .
                "
            )",
            ARRAY_A,
        );

        foreach ($templates_obj as $template_obj) {
            $existing_services = !empty($template_obj["services"])
                ? json_decode($template_obj["services"])
                : [];
            $template = array_filter($templates, function ($template) use ($template_obj) {
                return $template["name"] == $template_obj["name"] &&
                    $template["trigger"] == $template_obj["type"] &&
                    json_encode($template["recipients"]) == $template_obj["recipients"];
            });

            if (!empty($template)) {
                $template = array_values($template)[0];
                $template["services"] = array_unique(
                    array_merge($template["services"], $existing_services),
                );

                $wpdb->update(
                    get_option("wbk_db_prefix", "") . "wbk_email_templates",
                    [
                        "services" => json_encode($template["services"]),
                    ],
                    [
                        "id" => $template_obj["id"],
                    ],
                );
            }
        }

        self::set_update_as_complete("merge_existing_service_to_en_v_5_1_18");
    }
    /**
     * Improved internal names for default templates
     * Added new default template for admin
     *
     * @return void
     */
    public static function update_default_templates_v_5_1_18(): void
    {
        if (!self::is_update_required("update_default_templates_v_5_1_18")) {
            return;
        }
        if (!WBK_Model_Utils::table_exists("wbk_email_templates")) {
            return;
        }

        // added new template
        $templates = [
            [
                "name" => "Booking confirmation to admin (booking made by customer)",
                "trigger" => "booking_created_by_customer",
                "recipients" => ["admin"],
                "enabled" => true,
                "subject" => "New Booking for #service_name on #appointment_day",
                "template" => __(
                    'Hello Admin,<br><br>A new booking has been created for <strong>#service_name</strong> in Webba:<br>#booking_order<br><br><strong>Details:</strong><br>Name: #customer_name<br>Phone: #customer_phone<br>Email: #customer_email<br>Comment: #customer_comment<br>Custom details: #customer_custom<br>No. of timeslots booked: #items_count<br>No. of items/places booked: #selected_count:<br>Total payment amount: #total_amount<br><br>Current status: #status<br>To change status to "<strong>approved</strong>", go here: #admin_approve_link<br><br>Thank you!',
                    "webba-booking-lite",
                ),
                "default" => true,
            ],
        ];

        global $wpdb;
        $template_exists = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}wbk_email_templates WHERE name = %s",
                $templates[0]["name"],
            ),
        );

        if (empty($template_exists)) {
            self::generate_email_templates($templates);
        }

        // name update for existing default templates
        $templates = [
            [
                "name" => __(
                    "Booking confirmation to admin (booking made by admin)",
                    "webba-booking-lite",
                ),
                "old_name" => __("After Booking is made by admin (to ADMIN)", "webba-booking-lite"),
                "trigger" => "booking_created_by_admin",
            ],
            [
                "name" => __(
                    "Booking confirmation to customer (booking made by admin)",
                    "webba-booking-lite",
                ),
                "old_name" => __(
                    "After Booking is made by admin (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_created_by_admin",
            ],
            [
                "name" => __(
                    "Booking confirmation to customer (booking made by customer)",
                    "webba-booking-lite",
                ),
                "old_name" => __(
                    "After Booking is made by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_created_by_customer",
            ],
            [
                "name" => __('"Booking is approved" (to customer)', "webba-booking-lite"),
                "old_name" => __(
                    'After Booking status is "Approved" (to CUSTOMER)',
                    "webba-booking-lite",
                ),
                "trigger" => "booking_approved",
            ],
            [
                "name" => __('"Booking is cancelled" (by admin to customer)', "webba-booking-lite"),
                "old_name" => __(
                    "After Booking cancelled by admin (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_admin",
            ],
            [
                "name" => __(
                    '"Booking is cancelled" (by customer to customer)',
                    "webba-booking-lite",
                ),
                "old_name" => __(
                    "After Booking cancelled by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_customer",
            ],
            [
                "name" => __('"Booking is cancelled" (by customer to admin)', "webba-booking-lite"),
                "old_name" => __(
                    "After Booking cancelled by customer (to ADMIN)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_by_customer",
            ],
            [
                "name" => __(
                    '"Booking is cancelled" automatically (to customer)',
                    "webba-booking-lite",
                ),
                "old_name" => __(
                    "After Booking cancelled automatically (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_cancelled_auto",
            ],
            [
                "name" => __("Booking updated by admin (to customer)", "webba-booking-lite"),
                "old_name" => __(
                    "After Booking is updated by admin (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_admin",
            ],
            [
                "name" => __("Booking updated by customer (to customer)", "webba-booking-lite"),
                "old_name" => __(
                    "After Booking is updated by customer (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_customer",
            ],
            [
                "name" => __("Booking updated by customer (to admin)", "webba-booking-lite"),
                "old_name" => __(
                    "After Booking is updated by customer (to ADMIN)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_updated_by_customer",
            ],
            [
                "name" => __("Booking has been paid (to admin)", "webba-booking-lite"),
                "old_name" => __("After Booking is paid email (to ADMIN)", "webba-booking-lite"),
                "trigger" => "booking_paid",
            ],
            [
                "name" => __("Booking has been paid (to customer)", "webba-booking-lite"),
                "old_name" => __("After Booking is paid email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "booking_paid",
            ],
            [
                "name" => __("Booking reminder email (to admin)", "webba-booking-lite"),
                "old_name" => __("Booking reminder email (to ADMIN)", "webba-booking-lite"),
                "trigger" => "admin_reminder",
            ],
            [
                "name" => __("Booking reminder email (to customer)", "webba-booking-lite"),
                "old_name" => __("Booking reminder email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "customer_reminder",
            ],
            [
                "name" => __(
                    "Account details for managing booking (customer)",
                    "webba-booking-lite",
                ),
                "old_name" => __("Your Account details email (to CUSTOMER)", "webba-booking-lite"),
                "trigger" => "user_registered",
            ],
            [
                "name" => __("Thank you email after booking is finished", "webba-booking-lite"),
                "old_name" => __(
                    "After booking is finished: Thank you email (to CUSTOMER)",
                    "webba-booking-lite",
                ),
                "trigger" => "booking_finished",
            ],
        ];

        foreach ($templates as $template) {
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$wpdb->prefix}wbk_email_templates SET name = %s WHERE name = %s AND type = %s AND is_default='yes'",
                    $template["name"],
                    $template["old_name"],
                    $template["trigger"],
                ),
            );
        }

        self::set_update_as_complete("update_default_templates_v_5_1_18");
    }

    public static function update_appearance_configs(): void
    {
        $dir = WP_CONTENT_DIR . DIRECTORY_SEPARATOR . "webba_booking_style";
        if (!is_dir($dir)) {
            mkdir($dir);
        }

        $data = get_option("wbk_apperance_data", []);

        $colors_shades_css = WBK_Appearance_Utils::generateCssVariables([
            "primary" => WBK_Appearance_Utils::generateColorShades(
                $data["wbk_appearance_field_1"] ?? "#14B8A9",
            ),
            "secondary" => WBK_Appearance_Utils::generateColorShades(
                $data["wbk_appearance_field_2"] ?? "#F9FAFB",
            ),
        ]);

        file_put_contents(
            $dir . DIRECTORY_SEPARATOR . "wbk6-frontend-config.css",
            $colors_shades_css,
        );
    }

    public static function create_appearance_config_css_v6_0_3(): void
    {
        if (!self::is_update_required("create_appearance_config_css_v6_0_3")) {
            return;
        }

        self::update_appearance_configs();

        self::set_update_as_complete("create_appearance_config_css_v6_0_3");
    }
    static function update_6_0_6()
    {
        global $wpdb;
        if (self::is_update_required("update_6_0_6")) {
            update_option("wbk_mode", "webba6");
        }
        self::set_update_as_complete("update_6_0_6");
    }

    static function update_services_6_0_9(): void
    {
        if (!self::is_update_required("update_services_6_0_9")) {
            return;
        }

        $services = WBK_Model_Utils::get_services();

        foreach ($services as $id => $title) {
            $service = new WBK_Service($id);

            if (!$service->is_loaded()) {
                continue;
            }

            if ($service->get("min_quantity") > 1 || $service->get("quantity") > 1) {
                $service->set("group_booking", "yes");
            }

            if (
                $service->get("multi_mode_low_limit") > 1 ||
                $service->get("multi_mode_limit") > 0
            ) {
                $service->set("limited_timeslot", "yes");
            }

            if (!$service->get("form_builder") || empty($service->get("form_builder"))) {
                $service->set("form_builder", "0");
            }

            $service->save();
        }

        self::set_update_as_complete("update_services_6_0_9");
    }

    static function update_appearance_6_1_0(): void
    {
        if (!self::is_update_required("update_appearance_6_1_0")) {
            return;
        }
        $options = [];

        $data = get_option("wbk_apperance_data", []);
        $primary = WBK_Appearance_Utils::generateColorShades(
            $data["wbk_appearance_field_1"] ?? "#14B8A9",
        );
        $secondary = WBK_Appearance_Utils::generateColorShades(
            $data["wbk_appearance_field_2"] ?? "#F9FAFB",
        );
        $secondary_texts = WBK_Appearance_Utils::generateTextColors(
            $data["wbk_appearance_field_2"] ?? "#F9FAFB",
        );

        $options["bg_accent"] = $primary[500];
        $options["font"] = '"Ubuntu", sans-serif';
        $options["border_radius"] = "8px";
        $options["shadow"] = "0px 0px 16px 0px #3f3f4629";

        $options["button_border_radius"] = "8px";
        // primary button
        $options["bg_button_primary"] = $primary[500];
        $options["bg_button_primary_hover"] = $primary[600];
        $options["color_button_primary"] = "#ffffff";
        $options["color_button_primary_hover"] = $primary[50];
        // secondary button
        $options["bg_button_secondary"] = "#edeff2";
        $options["bg_button_secondary_hover"] = $primary[500];
        $options["color_button_secondary"] = "#ffffff";
        $options["color_button_secondary_hover"] = $primary[50];
        // inactive button
        $options["bg_button_inactive"] = "#edeff3";
        $options["color_button_inactive"] = "#ffffff";
        // selected button
        $options["bg_button_selected"] = $primary[500];
        $options["bg_button_selected_hover"] = $primary[600];
        $options["color_button_selected"] = "#ffffff";
        $options["color_button_selected_hover"] = $primary[50];
        $options["bg_button_selected_selected"] = "#ffffff";
        $options["color_button_selected_selected"] = "#22292f";

        $options["bg_sidebar"] = $secondary[500];
        $options["color_sidebar"] = $secondary_texts[800];

        $options["color_border_selected"] = $primary[500];

        update_option("wbk_appearance_options", $options);

        $css_config_string = WBK_Appearance_Utils::generate_css_config($options);
        $dir = WP_CONTENT_DIR . DIRECTORY_SEPARATOR . "webba_booking_style";
        file_put_contents(
            $dir . DIRECTORY_SEPARATOR . "wbk6-frontend-config.css",
            $css_config_string,
        );

        self::set_update_as_complete("update_appearance_6_1_0");
    }

    static function update_settings_fields_6_3_0_clone_modified_options(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_clone_modified_options")) {
            return;
        }

        // duplicate options so it have rollback compatibility
        $fields_map = [
            "wbk_email_landing" => "wbk_email_landing_new",
            "wbk_user_dashboard_page_link" => "wbk_user_dashboard_page_link_new",
            "wbk_stripe_redirect_url" => "wbk_stripe_redirect_url_new",
            "wbk_paypal_redirect_url" => "wbk_paypal_redirect_url_new",
            "wbk_payment_price_format" => "wbk_payment_price_format_new",
            "wbk_date_format" => "wbk_date_format_new",
            "wbk_time_format" => "wbk_time_format_new",
            "wbk_start_of_week" => "wbk_start_of_week_new",
            "wbk_appointments_allow_cancel_paid" => "wbk_appointments_allow_cancel_paid_new",
        ];

        foreach ($fields_map as $old_field => $new_field) {
            $current_value = get_option($old_field, "");
            if (!empty($current_value)) {
                update_option($new_field, $current_value);
            }
        }

        self::set_update_as_complete("update_settings_fields_6_3_0_clone_modified_options");
    }

    public static function update_settings_fields_6_3_0_update_url_fields(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_update_url_fields")) {
            return;
        }

        /* URL FIELDS */
        $url_fields = [
            "wbk_email_landing_new",
            "wbk_user_dashboard_page_link_new",
            "wbk_stripe_redirect_url_new",
            "wbk_paypal_redirect_url_new",
        ];

        foreach ($url_fields as $field) {
            $current_value = get_option($field, "");
            // Check if the field is not empty and is a URL
            if (!empty($current_value) && filter_var($current_value, FILTER_VALIDATE_URL)) {
                // Try to get page by url
                $url = $current_value;
                $page_id = url_to_postid($url);
                if ($page_id) {
                    update_option($field, $page_id);
                }
            }
        }

        self::set_update_as_complete("update_settings_fields_6_3_0_update_url_fields");
    }

    public static function update_settings_fields_6_3_0_update_formats(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_update_formats")) {
            return;
        }

        /* PRICE FORMAT */
        $current_format = get_option("wbk_payment_price_format_new", '$');
        update_option("wbk_payment_price_format_new", str_replace("#price", "", $current_format));

        /* DATE & TIME FORMAT FIELDS */
        update_option("wbk_date_format_new", "inherit");
        update_option("wbk_time_format_new", "inherit");
        update_option("wbk_start_of_week_new", "inherit");

        self::set_update_as_complete("update_settings_fields_6_3_0_update_formats");
    }

    public static function update_settings_fields_6_3_0_update_conditional_options(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_update_conditional_options")) {
            return;
        }

        // BOOKING RULES
        $allow_paid_bookings_cancellation = get_option(
            "wbk_appointments_allow_cancel_paid_new",
            "",
        );

        if ($allow_paid_bookings_cancellation == "allow") {
            update_option("wbk_appointments_allow_cancel_paid_new", "yes");
        } else {
            update_option("wbk_appointments_allow_cancel_paid_new", "");
        }

        // TAX MIGRATION
        $current_tax = get_option("wbk_general_tax", "0");
        $is_service_fee_taxed = get_option("wbk_do_not_tax_deposit", "");

        if (floatval($current_tax) > 0 || $is_service_fee_taxed == "yes") {
            update_option("wbk_add_tax_on_top", "yes");
        }

        self::set_update_as_complete("update_settings_fields_6_3_0_update_conditional_options");
    }

    public static function update_settings_fields_6_3_0_update_service_categories(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_update_service_categories")) {
            return;
        }

        // SERVICE & SERVICE CATEGORY RELATIONS
        global $wpdb;
        $service_categories = $wpdb->get_results(
            "SELECT id, list FROM " . get_option("wbk_db_prefix", "") . "wbk_service_categories",
            ARRAY_A,
        );
        foreach ($service_categories as $service_category) {
            $services = $service_category["list"] ?? [];

            if (empty($services)) {
                continue;
            }

            if (!is_array($services)) {
                $services = json_decode($services, true);
            }

            foreach ($services as $service_id) {
                $service = $wpdb->get_row(
                    "SELECT id, categories FROM " .
                        get_option("wbk_db_prefix", "") .
                        "wbk_services WHERE id = " .
                        $service_id,
                    ARRAY_A,
                );

                $existing_categories = $service["categories"] ?? [];

                if (empty($existing_categories)) {
                    $existing_categories = [$service_category["id"]];
                }

                if (!is_array($existing_categories)) {
                    $existing_categories = json_decode($existing_categories, true);
                }

                if (empty($existing_categories)) {
                    $existing_categories = [];
                }

                $service_category_id_str = strval($service_category["id"]);
                $existing_categories_str = array_map("strval", $existing_categories);
                $categories_merged = array_unique(
                    array_merge($existing_categories_str, [$service_category_id_str]),
                );

                $existing_categories_str = array_map("strval", $existing_categories);
                $categories_merged = array_unique(
                    array_merge($existing_categories_str, [$service_category_id_str]),
                );

                $wpdb->update(
                    get_option("wbk_db_prefix", "") . "wbk_services",
                    [
                        "categories" => json_encode($categories_merged),
                    ],
                    [
                        "id" => $service_id,
                    ],
                );
            }
        }

        self::set_update_as_complete("update_settings_fields_6_3_0_update_service_categories");
    }

    public static function update_settings_fields_6_3_0_update_service_overrides(): void
    {
        if (!self::is_update_required("update_settings_fields_6_3_0_update_service_overrides")) {
            return;
        }

        global $wpdb;
        $services = $wpdb->get_results(
            "SELECT id, service_fee FROM " . get_option("wbk_db_prefix", "") . "wbk_services",
            ARRAY_A,
        );

        // SERVICE OVERRIDES
        foreach ($services as $service) {
            $params = [
                "override_email" => "yes",
                "override_availability" => "yes",
                "override_step" => "yes",
            ];

            if (floatval($service["service_fee"] ?? 0) > 0) {
                $params["enable_service_fee"] = "yes";
            }

            $wpdb->update(get_option("wbk_db_prefix", "") . "wbk_services", $params, [
                "id" => $service["id"],
            ]);
        }

        self::set_update_as_complete("update_settings_fields_6_3_0_update_service_overrides");
    }

    // Migrate google calendars from wbk_gg_calendars to wbk_connected_calendars
    // service fields service_gg_calendars replaced with service_connected_calendars
    // wbk_connected_calendars_when_add from wbk_gg_when_add
    public static function update_settings_fields_6_3_9_update_google_calendars()
    {
        if (!self::is_update_required("update_settings_fields_6_3_10_update_google_calendars")) {
            return;
        }

        global $wpdb;
        $prefix = get_option("wbk_db_prefix", "");
        $gg_table = $prefix . "wbk_gg_calendars";
        $connected_table = $prefix . "wbk_connected_calendars";

        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $gg_table)) !== $gg_table) {
            return;
        }

        if (
            $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $connected_table)) !==
            $connected_table
        ) {
            return;
        }

        $services_table = $prefix . "wbk_services";
        $connected_calendars_exists = $wpdb->get_results(
            $wpdb->prepare("SHOW COLUMNS FROM `$services_table` LIKE %s", "connected_calendars"),
        );
        if (empty($connected_calendars_exists)) {
            $wpdb->query(
                "ALTER TABLE `$services_table` ADD COLUMN `connected_calendars` VARCHAR(512) NULL DEFAULT NULL",
            );
        }

        $gg_calendars_exists = $wpdb->get_results(
            $wpdb->prepare("SHOW COLUMNS FROM `$services_table` LIKE %s", "gg_calendars"),
        );
        if (!empty($gg_calendars_exists)) {
            $wpdb->query(
                "UPDATE `$services_table` SET `connected_calendars` = `gg_calendars` WHERE `gg_calendars` IS NOT NULL AND `gg_calendars` != ''",
            );
        }

        $gg_calendars = $wpdb->get_results("SELECT * FROM $gg_table", ARRAY_A);

        foreach ($gg_calendars as $gg_row) {
            $id = (int) $gg_row["id"];
            $existing = $wpdb->get_var(
                $wpdb->prepare("SELECT id FROM $connected_table WHERE id = %d", $id),
            );
            if ($existing !== null) {
                continue;
            }

            $connected_calendar = new WBK_Connected_Calendar();
            $connected_calendar->set("id", $id);
            $connected_calendar->set_provider("google");
            $connected_calendar->set_in_provider_id($gg_row["ggid"] ?? "");
            $connected_calendar->set_name($gg_row["name"] ?? "");
            $connected_calendar->set_user_id((int) ($gg_row["user_id"] ?? 0));
            $connected_calendar->set_mode($gg_row["mode"] ?? "One-way");
            $connected_calendar->set_access_token($gg_row["access_token"] ?? "");
            $connected_calendar->set_easy_auth(!empty($gg_row["easy_auth"]) ? "yes" : "");

            $connected_calendar->save();
        }

        update_option(
            "wbk_connected_calendars_when_add",
            get_option("wbk_gg_when_add", "onbooking"),
        );
        self::set_update_as_complete("update_settings_fields_6_3_10_update_google_calendars");
    }

    static function update_custom_fields_6_3_11(): void
    {
        if (!self::is_update_required("update_custom_fields_6_3_11")) {
            return;
        }

        $raw = get_option("wbk_custom_fields_columns", "");
        if ($raw === "" || is_array($raw)) {
            self::set_update_as_complete("update_custom_fields_6_3_11");
            return;
        }

        $slugs = [];
        $parts = explode(",", $raw);
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === "") {
                continue;
            }
            $bracket = strpos($part, "[");
            $slug = $bracket !== false ? trim(substr($part, 0, $bracket)) : $part;
            if ($slug !== "") {
                $slugs[] = $slug;
            }
        }

        update_option("wbk_custom_fields_columns", array_values($slugs));
        self::set_update_as_complete("update_custom_fields_6_3_11");
    }

    public static function update_services_6_3_11(): void
    {
        if (!self::is_update_required("update_services_6_3_11")) {
            return;
        }

        global $wpdb;
        $services = $wpdb->get_results(
            "SELECT id, quantity FROM " . get_option("wbk_db_prefix", "") . "wbk_services",
            ARRAY_A,
        );
        foreach ($services as $service) {
            $wpdb->update(
                get_option("wbk_db_prefix", "") . "wbk_services",
                [
                    "max_quantity" => $service["quantity"],
                ],
                [
                    "id" => $service["id"],
                ],
            );
        }

        self::set_update_as_complete("update_services_6_3_11");
    }

    public static function update_email_notifications_6_3_11(): void
    {
        if (!self::is_update_required("update_email_notifications_6_3_11")) {
            return;
        }
        global $wpdb;

        $templates_map = [
            "Booking confirmation to customer (booking made by customer)" => "Booking Confirmation",
            "Booking confirmation to admin (booking made by customer)" => "New Booking Alert",
            "Booking confirmation to customer (booking made by admin)" =>
                "Booking Confirmation (Admin Created)",
            "Booking confirmation to admin (booking made by admin)" =>
                "New Booking Alert (Admin Created)",
            "Account details for managing booking (customer)" => "User Account Details",
            '"Booking is approved" (to customer)' => "Booking Approved Notice",
            "Booking has been paid (to customer)" => "Payment Receipt",
            "Booking has been paid (to admin)" => "Payment Received Alert",
            "Booking updated by customer (to customer)" => "Reschedule Confirmation",
            "Booking updated by customer (to admin)" => "Reschedule Alert",
            "Booking updated by admin (to customer)" => "Booking Update Notice",
            '"Booking is cancelled" (by customer to customer)' => "Cancellation Confirmation",
            '"Booking is cancelled" (by customer to admin)' => "Cancellation Alert",
            '"Booking is cancelled" (by admin to customer)' => "Cancellation Notice",
            '"Booking is cancelled" automatically (to customer)' => "Auto-Cancellation Notice",
            "Booking reminder email (to customer)" => "Upcoming Appointment Reminder",
            "Booking reminder email (to admin)" => "Upcoming Appointment Alert",
            "Thank you email after booking is finished" => "Post-Appointment Thank You",
        ];

        foreach ($templates_map as $old_name => $new_name) {
            $wpdb->update(
                get_option("wbk_db_prefix", "") . "wbk_email_templates",
                [
                    "name" => $new_name,
                ],
                [
                    "name" => $old_name,
                    "is_default" => "yes",
                ],
            );
        }

        self::set_update_as_complete("update_email_notifications_6_3_11");
    }

    public static function enable_email_templates_v_6_5_0(): void
    {
        if (!self::is_update_required("enable_email_templates_v_6_5_0")) {
            return;
        }

        global $wpdb;
        $table_name = get_option("wbk_db_prefix", "") . "wbk_email_templates";

        $total_templates_count = $wpdb->get_var("SELECT COUNT(id) FROM {$table_name}");
        $additional_templates_count = $wpdb->get_var(
            "SELECT COUNT(id) FROM {$table_name} WHERE is_default != 'yes'",
        );
        $default_templates_count = $wpdb->get_var(
            "SELECT COUNT(id) FROM {$table_name} WHERE is_default = 'yes'",
        );
        $services_count = $wpdb->get_var(
            "SELECT COUNT(id) FROM " . get_option("wbk_db_prefix", "") . "wbk_services",
        );

        // set update as complete and return if this is not the first time installation
        $is_new_install =
            function_exists("wbk_fs") &&
            is_object(wbk_fs()) &&
            method_exists(wbk_fs(), "is_plugin_new_install") &&
            wbk_fs()->is_plugin_new_install();
        if (!$is_new_install) {
            self::set_update_as_complete("enable_email_templates_v_6_5_0");
            return;
        }

        if (
            $total_templates_count == $default_templates_count &&
            $additional_templates_count == 0 &&
            $services_count == 0
        ) {
            $wpdb->update(
                $table_name,
                [
                    "use_for_all_services" => "yes",
                ],
                [
                    "is_default" => "yes",
                ],
                ["%s"],
                ["%s"],
            );
        }

        self::set_update_as_complete("enable_email_templates_v_6_5_0");
    }

    /**
     * Plain-text HTML body for the recipient gift card email.
     *
     * @return string
     */
    private static function get_gift_card_recipient_email_html(): string
    {
        return "<p>" .
            __("Hello #gift_card_recipient_name,", "webba-booking-lite") .
            "</p><p>" .
            __(
                "#gift_card_buyer_name has sent you a gift card for #gift_card_amount.",
                "webba-booking-lite",
            ) .
            "</p>#gift_card_message<p>" .
            __(
                'Your gift card is attached to this email as a PDF. Use code <strong>#gift_card_code</strong> when you book to redeem your gift at <a href="#site_url" target="_blank">#site_name</a>.',
                "webba-booking-lite",
            ) .
            "</p><p>" .
            __("Valid until #gift_card_expiration_date.", "webba-booking-lite") .
            "</p>#gift_card_policy";
    }

    /**
     * Create default gift card email templates for the buyer receipt and recipient card.
     *
     * @return void
     */
    public static function create_gift_card_email_templats_6_5_1(): void
    {
        if (!self::is_update_required("create_gift_card_email_templats_6_5_1")) {
            return;
        }

        $accent_color = get_option(
            "wbk_appearance_options",
            WBK_Appearance_Utils::get_default_appearance_values(),
        );
        $accent_color = $accent_color["bg_accent"];

        $templates = [
            [
                "name" => __("Gift Card Purchase Receipt", "webba-booking-lite"),
                "subject" => __(
                    "Receipt: Gift card purchase of #gift_card_amount",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "gift_card_purchased",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    '<p>Hello #gift_card_buyer_name,</p><p>Thank you for purchasing a gift card. Please find your receipt below.</p><table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;border:1px solid #e5e7eb;border-collapse:collapse;"><tr><td colspan="2" style="background-color: ' .
                        $accent_color .
                        ';color:#ffffff;padding:16px 20px;font-size:18px;font-weight:bold;">Gift Card Receipt</td></tr><tr><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Gift card code</td><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:bold;">#gift_card_code</td></tr><tr><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Amount paid</td><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:bold;">#gift_card_amount</td></tr><tr><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Billed to</td><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;text-align:right;">#gift_card_buyer_name<br>#gift_card_buyer_email</td></tr><tr><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;color:#6b7280;">Recipient</td><td style="padding:12px 20px;border-bottom:1px solid #e5e7eb;text-align:right;">#gift_card_recipient_name<br>#gift_card_recipient_email</td></tr><tr><td style="padding:12px 20px;color:#6b7280;">Expiration date</td><td style="padding:12px 20px;text-align:right;">#gift_card_expiration_date</td></tr></table><p>This gift card will be sent to #gift_card_recipient_name at #gift_card_recipient_email.</p><p>If you have any questions, please contact us.</p><p>Thank you!</p>',
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Gift Card Delivery", "webba-booking-lite"),
                "subject" => __(
                    "You have received a gift card from #gift_card_buyer_name",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "gift_card_sent",
                "use_for_all_services" => "yes",
                "calendar_event" => "",
                "default" => true,
                "template" => self::get_gift_card_recipient_email_html(),
                "pdf_attachment" => WBK_Gift_Card_Design::get_default_payload(),
            ],
        ];

        global $wpdb;

        $email_templates_table = WBK_Model_Utils::get_db_prefix() . "wbk_email_templates";
        $existing_templates = $wpdb->get_col(
            "SELECT name FROM {$email_templates_table} WHERE is_default='yes'",
        );

        $templates = array_filter($templates, function ($template) use ($existing_templates) {
            return !in_array($template["name"], $existing_templates);
        });

        self::generate_email_templates($templates);
        self::set_update_as_complete("create_gift_card_email_templats_6_5_1");
    }

    public static function update_mollie_message_6_5_1(): void
    {
        if (!self::is_update_required("update_mollie_message_6_5_1")) {
            return;
        }

        $old_message = "You will be redirected to Mollie in the next screen.";
        $new_message =
            "After you confirm your booking, you will be redirected to Mollie to complete payment.";

        if (get_option("wbk_mollie_message", "") === $old_message) {
            update_option("wbk_mollie_message", $new_message);
        }

        self::set_update_as_complete("update_mollie_message_6_5_1");
    }

    /**
     * Create the default wait-list availability email template.
     *
     * @return void
     */
    public static function create_wait_list_email_template_6_5_5(): void
    {
        if (!self::is_update_required("create_wait_list_email_template_6_5_5")) {
            return;
        }

        if (!WBK_Model_Utils::table_exists("wbk_email_templates")) {
            return;
        }

        $templates = [
            [
                "name" => __("Wait list: time slot available (to CUSTOMER)", "webba-booking-lite"),
                "subject" => __(
                    "#service_name is available on #appointment_day at #appointment_time",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "slot_wait_list_available",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello #customer_name,<br><br>A time slot you joined the wait list for is now available:<br><br><strong>#service_name</strong><br>#appointment_day at #appointment_time<br><br>Book soon - availability is not reserved.<br><br><a href=\"#unsubscribe_link\">Leave wait list</a><br><br>Thank you!<br>#site_name",
                    "webba-booking-lite",
                ),
            ],
        ];

        global $wpdb;

        $email_templates_table = WBK_Model_Utils::get_db_prefix() . "wbk_email_templates";
        $existing_templates = $wpdb->get_col(
            "SELECT name FROM {$email_templates_table} WHERE is_default='yes'",
        );

        $templates = array_filter($templates, function ($template) use ($existing_templates) {
            return !in_array($template["name"], $existing_templates, true);
        });

        self::generate_email_templates($templates);
        self::set_update_as_complete("create_wait_list_email_template_6_5_5");
    }

    /**
     * Create default visit-package email templates.
     *
     * @return void
     */
    public static function create_package_email_templates_6_5_9(): void
    {
        // Superseded by create_package_email_templates_6_5_9_1.
        if (self::is_update_required("create_package_email_templates_6_5_9")) {
            self::set_update_as_complete("create_package_email_templates_6_5_9");
        }
    }

    /**
     * Create default visit-package email templates (includes admin purchase notice).
     *
     * @return void
     */
    public static function create_package_email_templates_6_5_9_1(): void
    {
        // Superseded by create_package_email_templates_6_5_9_2.
        if (self::is_update_required("create_package_email_templates_6_5_9_1")) {
            self::set_update_as_complete("create_package_email_templates_6_5_9_1");
        }
    }

    /**
     * Create default visit-package email templates (copy without "admin" / "thank you").
     *
     * @return void
     */
    public static function create_package_email_templates_6_5_9_2(): void
    {
        if (!self::is_update_required("create_package_email_templates_6_5_9_2")) {
            return;
        }

        if (!WBK_Model_Utils::table_exists("wbk_email_templates")) {
            return;
        }

        $model_name = WBK_Model_Utils::get_db_prefix() . "wbk_email_templates";
        if (!WbkData()->models->get_element_at($model_name)) {
            return;
        }

        global $wpdb;
        $email_templates_table = WBK_Model_Utils::get_db_prefix() . "wbk_email_templates";
        $legacy_names = [
            "Package purchased (to CUSTOMER)",
            "Package purchased (to ADMIN)",
            "Package granted (to CUSTOMER)",
            "Package low balance (to CUSTOMER)",
            "Package expiring soon (to CUSTOMER)",
            "Package expired (to CUSTOMER)",
            "Package credits restored (to CUSTOMER)",
        ];
        foreach ($legacy_names as $legacy_name) {
            $wpdb->delete(
                $email_templates_table,
                [
                    "name" => $legacy_name,
                    "is_default" => "yes",
                ],
                ["%s", "%s"],
            );
        }

        $templates = [
            [
                "name" => __("Package purchased", "webba-booking-lite"),
                "subject" => __(
                    "Your package #package_name is ready",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_purchased",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>Your purchase of <strong>#package_name</strong> is confirmed.<br><br>Credits remaining: <strong>#package_remaining</strong> of #package_total<br>Valid until: #package_expiry<br><br>You can manage your package here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package purchased notification", "webba-booking-lite"),
                "subject" => __(
                    "New package purchased: #package_name",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["admin"],
                "trigger" => "package_purchased",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>A customer has purchased the package <strong>#package_name</strong>.<br><br>Credits: <strong>#package_total</strong><br>Valid until: #package_expiry<br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package granted", "webba-booking-lite"),
                "subject" => __(
                    "You have been granted #package_name",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_granted",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>You have been granted the package <strong>#package_name</strong>.<br><br>Credits remaining: <strong>#package_remaining</strong> of #package_total<br>Valid until: #package_expiry<br><br>You can manage your package here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package low balance", "webba-booking-lite"),
                "subject" => __(
                    "Low balance on #package_name",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_low_balance",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>Your package <strong>#package_name</strong> is running low on credits.<br><br>Credits remaining: <strong>#package_remaining</strong> of #package_total<br>Valid until: #package_expiry<br><br>You can manage your package here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package expiring soon", "webba-booking-lite"),
                "subject" => __(
                    "#package_name expires soon",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_expiring",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>Your package <strong>#package_name</strong> is expiring soon.<br><br>Credits remaining: <strong>#package_remaining</strong> of #package_total<br>Expires on: #package_expiry<br><br>You can manage your package here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package expired", "webba-booking-lite"),
                "subject" => __(
                    "#package_name has expired",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_expired",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>Your package <strong>#package_name</strong> has expired.<br><br>Credits remaining at expiry: <strong>#package_remaining</strong> of #package_total<br>Expired on: #package_expiry<br><br>You can view your packages here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
            [
                "name" => __("Package credits restored", "webba-booking-lite"),
                "subject" => __(
                    "Credits restored on #package_name",
                    "webba-booking-lite",
                ),
                "enabled" => true,
                "recipients" => ["customer"],
                "trigger" => "package_credits_restored",
                "use_for_all_services" => "yes",
                "default" => true,
                "template" => __(
                    "Hello,<br><br>Credits have been restored to your package <strong>#package_name</strong>.<br><br>Credits remaining: <strong>#package_remaining</strong> of #package_total<br>Valid until: #package_expiry<br><br>You can manage your package here: <a href=\"#package_dashboard_url\">#site_name</a><br><br>#site_name",
                    "webba-booking-lite",
                ),
            ],
        ];

        $existing_templates = $wpdb->get_col(
            "SELECT name FROM {$email_templates_table} WHERE is_default='yes'",
        );
        if (!is_array($existing_templates)) {
            $existing_templates = [];
        }

        $templates = array_values(
            array_filter($templates, function ($template) use ($existing_templates) {
                return !in_array($template["name"], $existing_templates, true);
            }),
        );

        self::generate_email_templates($templates);
        self::set_update_as_complete("create_package_email_templates_6_5_9_2");
    }

    /**
     * Backfill time_selection for existing services so admin UI and hide
     * conditions treat them as fixed timeslots (the previous default).
     *
     * @return void
     */
    public static function update_services_time_selection_default(): void
    {
        if (!self::is_update_required("update_services_time_selection_default")) {
            return;
        }

        if (!WBK_Model_Utils::table_exists("wbk_services")) {
            return;
        }

        global $wpdb;
        $table = WBK_Model_Utils::get_db_prefix() . "wbk_services";

        $column_exists = $wpdb->get_results(
            $wpdb->prepare("SHOW COLUMNS FROM `{$table}` LIKE %s", "time_selection"),
        );
        if (empty($column_exists)) {
            return;
        }

        $wpdb->query(
            "UPDATE `{$table}`
             SET `time_selection` = 'timeslots'
             WHERE `time_selection` IS NULL
                OR `time_selection` = ''
                OR `time_selection` NOT IN ('timeslots', 'start_end')",
        );

        self::set_update_as_complete("update_services_time_selection_default");
    }
}
