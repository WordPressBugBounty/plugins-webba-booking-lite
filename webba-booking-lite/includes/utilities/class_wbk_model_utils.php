<?php

// check if accessed directly
if ( !defined( "ABSPATH" ) ) {
    exit;
}
class WBK_Model_Utils {
    /**
     * Get the database table prefix used by Webba Booking.
     *
     * Returns the stored wbk_db_prefix option, or $wpdb->prefix if the option is missing or empty.
     *
     * @return string
     */
    public static function get_db_prefix() {
        global $wpdb;
        $prefix = get_option( "wbk_db_prefix", "" );
        if ( $prefix === "" || $prefix === false ) {
            $prefix = $wpdb->prefix;
        }
        return $prefix;
    }

    /**
     * Persist wbk_db_prefix when it is missing or empty.
     *
     * @return string The prefix that was stored or already present.
     */
    public static function ensure_db_prefix() {
        $prefix = get_option( "wbk_db_prefix", "" );
        if ( $prefix === "" || $prefix === false ) {
            global $wpdb;
            $prefix = $wpdb->prefix;
            update_option( "wbk_db_prefix", $prefix );
        }
        return $prefix;
    }

    /**
     * Check whether a Webba Booking table exists.
     *
     * @param string $table_suffix Table name without prefix, e.g. "wbk_services".
     * @return bool
     */
    public static function table_exists( $table_suffix ) {
        global $wpdb;
        $table = self::get_db_prefix() . $table_suffix;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) );
        return $wpdb->get_var( $query ) === $table;
    }

    /**
     * get ids of all services
     * @return array ids of services
     */
    public static function get_service_ids( $restricted = false, $restricted_update = false ) {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_services" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_services" ) {
            return [];
        }
        $sql = "SELECT id,users,users_allow_edit FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_services ";
        $sql = apply_filters( "wbk_get_service_ids", $sql );
        $order_type = get_option( "wbk_order_service_by", "a-z" );
        if ( $order_type == "a-z" ) {
            $sql .= " order by name asc ";
        }
        if ( $order_type == "priority" ) {
            $sql .= " order by priority desc";
        }
        if ( $order_type == "priority_a" ) {
            $sql .= " order by priority asc";
        }
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        $result = [];
        foreach ( $rows as $item ) {
            if ( $restricted ) {
                $user = wp_get_current_user();
                if ( in_array( "administrator", $user->roles, true ) || is_multisite() && !is_super_admin() ) {
                    $result[] = $item["id"];
                } else {
                    $users = json_decode( $item["users"] );
                    if ( is_array( $users ) ) {
                        if ( in_array( get_current_user_id(), $users ) ) {
                            if ( $restricted_update ) {
                                if ( isset( $item["users_allow_edit"] ) && $item["users_allow_edit"] == "yes" ) {
                                    $result[] = $item["id"];
                                }
                            } else {
                                $result[] = $item["id"];
                            }
                        }
                    }
                }
            } else {
                $result[] = $item["id"];
            }
        }
        return $result;
    }

    /**
     * get ids of all staff members
     * @return array ids of staff members
     */
    public static function get_staff_member_ids() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_staff_members" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_staff_members" ) {
            return [];
        }
        $staff_member_ids = $wpdb->get_col( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_staff_members" );
        return $staff_member_ids;
    }

    /**
     * get ids of all locations
     * @return array ids of locations
     */
    public static function get_location_ids() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_locations" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_locations" ) {
            return [];
        }
        $location_ids = $wpdb->get_col( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_locations" );
        return $location_ids;
    }

    /**
     * Get ids of all units.
     *
     * @return array
     */
    public static function get_unit_ids() {
        global $wpdb;
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_units";
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) );
        if ( !$wpdb->get_var( $query ) == $table ) {
            return [];
        }
        $unit_ids = $wpdb->get_col( "SELECT id FROM " . $table );
        return $unit_ids;
    }

    /**
     * get service IDs by location ID
     * @param int $location_id location ID
     * @return array array of service IDs that can be provided in the given location
     */
    public static function get_service_ids_by_location( $location_id ) {
        $service_ids = self::get_service_ids();
        $result = [];
        $location_id_normalized = (int) $location_id;
        foreach ( $service_ids as $service_id ) {
            $service = new WBK_Service($service_id);
            if ( !$service->is_loaded() ) {
                continue;
            }
            $locations = $service->get( "locations" );
            if ( empty( $locations ) ) {
                continue;
            }
            $locations = json_decode( $locations );
            if ( is_array( $locations ) ) {
                foreach ( $locations as $loc ) {
                    if ( (int) $loc === $location_id_normalized ) {
                        $result[] = $service_id;
                        break;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * get staff member IDs by service ID
     * @param int $service_id service ID
     * @return array array of staff member IDs that can provide the given service
     */
    public static function get_staff_member_ids_by_service( $service_id ) {
        $service = new WBK_Service($service_id);
        if ( !$service->is_loaded() ) {
            return [];
        }
        $staff_member_ids = self::get_staff_member_ids();
        $result = [];
        $service_id_normalized = (int) $service_id;
        foreach ( $staff_member_ids as $staff_member_id ) {
            $staff_member = new WBK_Staff_Member($staff_member_id);
            if ( !$staff_member->is_loaded() ) {
                continue;
            }
            $services = $staff_member->get_services();
            if ( is_array( $services ) && in_array( $service_id_normalized, $services ) ) {
                $result[] = $staff_member_id;
            }
        }
        return apply_filters( "wbk_staff_member_ids_by_service", $result, $service_id );
    }

    /**
     * Get staff member IDs who can provide the given service in the given location.
     * @param int $service_id Service ID
     * @param int|null $location_id Location ID, or null to skip location filtering
     * @return array Array of staff member IDs
     */
    public static function get_staff_member_ids_by_service_and_location( $service_id, $location_id = null ) {
        $staff_member_ids = self::get_staff_member_ids_by_service( $service_id );
        if ( $location_id === null || $location_id === "" ) {
            return $staff_member_ids;
        }
        $location_id_normalized = (int) $location_id;
        if ( $location_id_normalized <= 0 ) {
            return $staff_member_ids;
        }
        $result = [];
        foreach ( $staff_member_ids as $staff_member_id ) {
            $staff_member = new WBK_Staff_Member($staff_member_id);
            if ( !$staff_member->is_loaded() ) {
                continue;
            }
            $staff_locations = $staff_member->get_locations();
            if ( in_array( $location_id_normalized, $staff_locations, true ) ) {
                $result[] = $staff_member_id;
            }
        }
        return $result;
    }

    /**
     * check if there is at least one service that has location assigned
     * @return bool true if at least one service has location assigned, false otherwise
     */
    public static function has_services_with_locations() {
        $service_ids = self::get_service_ids();
        foreach ( $service_ids as $service_id ) {
            $service = new WBK_Service($service_id);
            if ( !$service->is_loaded() ) {
                continue;
            }
            $locations = $service->get( "locations" );
            if ( !empty( $locations ) ) {
                $locations = json_decode( $locations );
                if ( is_array( $locations ) && count( $locations ) > 0 ) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * get pairs of service id - names
     * @return array array of id-name pair
     */
    public static function get_services( $restricted = false ) {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_services" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_services" ) {
            return [];
        }
        $sql = "SELECT id,name,users FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_services ";
        $sql = apply_filters( "wbk_get_services", $sql );
        $order_type = get_option( "wbk_order_service_by", "a-z" );
        if ( $order_type == "a-z" ) {
            $sql .= " order by name asc ";
        }
        if ( $order_type == "priority" ) {
            $sql .= " order by priority desc";
        }
        if ( $order_type == "priority_a" ) {
            $sql .= " order by priority asc";
        }
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        $result = [];
        foreach ( $rows as $item ) {
            if ( $restricted ) {
                $user = wp_get_current_user();
                if ( in_array( "administrator", $user->roles, true ) || is_multisite() && !is_super_admin() ) {
                    $result[$item["id"]] = $item["name"];
                } else {
                    if ( isset( $item["users"] ) ) {
                        $users = json_decode( $item["users"] );
                    } else {
                        $users = [];
                    }
                    if ( is_array( $users ) ) {
                        if ( in_array( get_current_user_id(), $users ) ) {
                            $result[$item["id"]] = $item["name"];
                        }
                    }
                }
            } else {
                $result[$item["id"]] = $item["name"];
            }
        }
        return $result;
    }

    /**
     * Services that can be assigned to / redeemed with visit packages.
     * Excludes services using start and end time selection.
     *
     * @param bool $restricted
     * @return array
     */
    public static function get_package_eligible_services( $restricted = false ) {
        $services = self::get_services( $restricted );
        if ( !is_array( $services ) || empty( $services ) ) {
            return [];
        }
        foreach ( array_keys( $services ) as $service_id ) {
            if ( class_exists( "WBK_Package_Processor" ) && !WBK_Package_Processor::service_supports_packages( (int) $service_id ) ) {
                unset($services[$service_id]);
            }
        }
        return $services;
    }

    /**
     * Get pairs of unit id and names.
     *
     * @return array array of id-name pair
     */
    public static function get_units() {
        global $wpdb;
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_units";
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) );
        if ( !$wpdb->get_var( $query ) == $table ) {
            return [];
        }
        $rows = $wpdb->get_results( "SELECT id, name FROM " . $table . " ORDER BY name ASC", ARRAY_A );
        $result = [];
        foreach ( $rows as $item ) {
            $result[$item["id"]] = $item["name"];
        }
        return $result;
    }

    public static function get_forms() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_forms" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_forms" ) {
            return [];
        }
        $sql = "SELECT id, name FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_forms";
        $forms = $wpdb->get_results( $sql, ARRAY_A );
        $result = [];
        foreach ( $forms as $form ) {
            $result[$form["id"]] = $form["name"];
        }
        return $result;
    }

    public static function get_all_email_templates() {
        global $wpdb;
        if ( !self::table_exists( "wbk_email_templates" ) ) {
            return [];
        }
        $sql = "SELECT id, name FROM " . self::get_db_prefix() . "wbk_email_templates";
        $templates = $wpdb->get_results( $sql, ARRAY_A );
        $result = [];
        foreach ( $templates as $template ) {
            $result[$template["id"]] = $template["name"];
        }
        return $result;
    }

    public static function get_email_templates(
        $only_active = false,
        $trigger = null,
        $service = null,
        $unit = null
    ) {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_email_templates" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_email_templates" ) {
            return [];
        }
        $condition = "";
        if ( $only_active ) {
            $condition = " WHERE enabled='yes' ";
        }
        if ( $trigger != null ) {
            if ( $condition == "" ) {
                $condition = $wpdb->prepare( " WHERE type=%s", [$trigger] );
            } else {
                $condition .= $wpdb->prepare( " AND type=%s", [$trigger] );
            }
        }
        $sql = "SELECT * FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_email_templates" . $condition;
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        $result_converted = [];
        foreach ( $rows as $item ) {
            if ( isset( $item["use_for_all_services"] ) && $item["use_for_all_services"] == "yes" ) {
                $result_converted[$item["id"]] = $item["name"];
                continue;
            }
            if ( $service !== null ) {
                $services = json_decode( ( isset( $item["services"] ) ? $item["services"] : "[]" ) );
                if ( is_array( $services ) && in_array( $service, $services ) ) {
                    $result_converted[$item["id"]] = $item["name"];
                }
                continue;
            }
            if ( $unit !== null ) {
                $units = json_decode( ( isset( $item["units"] ) ? $item["units"] : "[]" ) );
                if ( is_array( $units ) && in_array( $unit, $units ) ) {
                    $result_converted[$item["id"]] = $item["name"];
                }
                continue;
            }
        }
        return $result_converted;
    }

    /**
     * Email templates that apply to a gift card for the given trigger.
     *
     * @param string         $trigger
     * @param WBK_Gift_Card $gift_card
     * @return array<int,string>
     */
    public static function get_gift_card_email_templates( $trigger, $gift_card ) {
        global $wpdb;
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_email_templates";
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE enabled=%s AND type=%s", "yes", $trigger ), ARRAY_A );
        if ( !is_array( $rows ) ) {
            return [];
        }
        $gift_card_all = $gift_card->get( "applicable_for_all_services" ) === "yes";
        $gift_card_services = json_decode( (string) $gift_card->get( "services" ), true );
        if ( !is_array( $gift_card_services ) ) {
            $gift_card_services = [];
        }
        $gift_card_services = array_map( "intval", $gift_card_services );
        $result = [];
        foreach ( $rows as $item ) {
            if ( isset( $item["use_for_all_services"] ) && $item["use_for_all_services"] == "yes" ) {
                $result[$item["id"]] = $item["name"];
                continue;
            }
            if ( $gift_card_all ) {
                $result[$item["id"]] = $item["name"];
                continue;
            }
            $template_services = json_decode( ( isset( $item["services"] ) ? $item["services"] : "[]" ), true );
            if ( !is_array( $template_services ) ) {
                continue;
            }
            $template_services = array_map( "intval", $template_services );
            if ( count( array_intersect( $gift_card_services, $template_services ) ) > 0 ) {
                $result[$item["id"]] = $item["name"];
            }
        }
        return $result;
    }

    /**
     * get pairs of google calendars id - name
     * @return array  of id-name pair
     */
    public static function get_google_calendars() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_gg_calendars" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_gg_calendars" ) {
            return [];
        }
        $sql = "SELECT id,name FROM  " . get_option( "wbk_db_prefix", "" ) . "wbk_gg_calendars ";
        $result = $wpdb->get_results( $sql, ARRAY_A );
        $result_converted = [];
        foreach ( $result as $item ) {
            $result_converted[$item["id"]] = $item["name"];
        }
        return $result_converted;
    }

    /**
     * list of available modes of google calendars
     * @return array key -title pair array
     */
    public static function get_connected_calendar_modes() {
        $result = [
            "Two-ways"       => [
                "title"       => __( "Two-ways", "webba-booking-lite" ),
                "description" => __( "Sync events in both directions - import external events and export bookings", "webba-booking-lite" ),
            ],
            "One-way-import" => [
                "title"       => __( "One-way (import)", "webba-booking-lite" ),
                "description" => __( "Only import events from external calendar to block availability", "webba-booking-lite" ),
            ],
            "One-way"        => [
                "title"       => __( "One-way (export)", "webba-booking-lite" ),
                "description" => __( "Only export bookings to external calendar", "webba-booking-lite" ),
            ],
        ];
        return $result;
    }

    /**
     * extract custom fields value from extr-data json_decode
     * @param  string $data extra-data
     * @param  int $id custom fiekd id
     * @return string value of the custom field or null if not set
     */
    public static function extract_custom_field_value( $data, $id ) {
        if ( $data == "" ) {
            return null;
        }
        $data = json_decode( $data );
        if ( $data === null ) {
            return null;
        }
        foreach ( $data as $item ) {
            if ( !is_array( $item ) ) {
                continue;
            }
            if ( count( $item ) != 3 ) {
                continue;
            }
            if ( trim( $item[0] ) == trim( $id ) ) {
                return $item[2];
            }
        }
        return null;
    }

    /**
     * get array of available columns on the
     * Appoointments page
     * @param boolean $keys_only return only keys
     * @return array
     */
    public static function get_appointment_columns( $keys_only = false ) {
        if ( $keys_only ) {
            return [
                "service_id",
                "day",
                "time",
                "quantity",
                "name",
                "email",
                "description",
                "extra",
                "status",
                "payment_method",
                "moment_price",
                "coupon"
            ];
        }
        return [
            "service_id"     => __( "Service", "webba-booking-lite" ),
            "created_on"     => __( "Created on", "webba-booking-lite" ),
            "day"            => __( "Date", "webba-booking-lite" ),
            "time"           => __( "Time", "webba-booking-lite" ),
            "quantity"       => __( "Places booked", "webba-booking-lite" ),
            "name"           => __( "Customer name", "webba-booking-lite" ),
            "email"          => __( "Customer email", "webba-booking-lite" ),
            "phone"          => __( "Phone", "webba-booking-lite" ),
            "description"    => __( "Customer comment", "webba-booking-lite" ),
            "extra"          => __( "Custom fields", "webba-booking-lite" ),
            "status"         => __( "Status", "webba-booking-lite" ),
            "payment_method" => __( "Payment method", "webba-booking-lite" ),
            "moment_price"   => __( "Price", "webba-booking-lite" ),
            "coupon"         => __( "Coupon", "webba-booking-lite" ),
            "ip"             => __( "User IP", "webba-booking-lite" ),
        ];
    }

    /**
     * get available appointment statuses
     * @return array array
     */
    static function get_booking_status_list() {
        $result = [
            "pending"   => __( "Pending", "webba-booking-lite" ),
            "approved"  => __( "Approved", "webba-booking-lite" ),
            "rejected"  => __( "Rejected", "webba-booking-lite" ),
            "cancelled" => __( "Cancelled", "webba-booking-lite" ),
            "arrived"   => __( "Arrived", "webba-booking-lite" ),
            "noshow"    => __( "No-Show", "webba-booking-lite" ),
        ];
        return $result;
    }

    /**
     * get services in category
     * @param  int $category_id id of the category
     * @return array ids of the services
     */
    static function get_services_in_category( $category_id, $pair = false ) {
        global $wpdb;
        $list = $wpdb->get_var( $wpdb->prepare( "SELECT list FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_service_categories WHERE id = %d", $category_id ) );
        if ( $list == "" ) {
            return false;
        }
        if ( !$pair ) {
            $service_ids_temp = json_decode( $list );
            $service_ids = [];
            foreach ( $service_ids_temp as $id ) {
                $service = new WBK_Service($id);
                if ( !$service->is_loaded() ) {
                    continue;
                }
                $service_ids[] = $id;
            }
            $order_type = get_option( "wbk_order_service_by", "a-z" );
            if ( $order_type == "priority_a" || $order_type == "priority" ) {
                if ( $order_type == "priority_a" ) {
                    usort( $service_ids, function ( $k1, $k2 ) {
                        $service1 = new WBK_Service($k1);
                        $service2 = new WBK_Service($k2);
                        $priority1 = $service1->get( "priority" );
                        $priority2 = $service2->get( "priority" );
                        if ( $priority1 === $priority2 ) {
                            return 0;
                        }
                        return ( $priority1 < $priority2 ? -1 : 1 );
                    } );
                } else {
                    usort( $service_ids, function ( $k1, $k2 ) {
                        $service1 = new WBK_Service($k1);
                        $service2 = new WBK_Service($k2);
                        $priority1 = $service1->get( "priority" );
                        $priority2 = $service2->get( "priority" );
                        if ( $priority1 === $priority2 ) {
                            return 0;
                        }
                        return ( $priority1 > $priority2 ? -1 : 1 );
                    } );
                }
            }
            return $service_ids;
        } else {
            $ids = json_decode( $list );
            $result = [];
            $priorities = [];
            foreach ( $ids as $id ) {
                $service = new WBK_Service($id);
                if ( !$service->is_loaded() ) {
                    continue;
                }
                $result[$id] = $service->get_name();
            }
            return $result;
        }
    }

    /**
     * get services with the same category
     * as given service
     * @param  int $service_id service id
     * @return array ids of services
     */
    public static function get_services_with_same_category( $service_id ) {
        global $wpdb;
        $result = [];
        $categories = self::get_service_categories();
        foreach ( $categories as $key => $value ) {
            $services = self::get_services_in_category( $key );
            if ( is_array( $services ) && in_array( $service_id, $services ) ) {
                foreach ( $services as $current_service ) {
                    if ( $current_service != $service_id ) {
                        $result[] = $current_service;
                    }
                }
            }
        }
        $result = array_unique( $result );
        return $result;
    }

    /**
     * get list of service categories
     * @return array ids of categories
     */
    public static function get_service_categories() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_service_categories" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_service_categories" ) {
            return [];
        }
        $sql = "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_service_categories";
        $sql = apply_filters( "wbk_get_categories", $sql );
        $categories = $wpdb->get_col( $sql );
        $result = [];
        foreach ( $categories as $category_id ) {
            $name = $wpdb->get_var( $wpdb->prepare( " SELECT name FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_service_categories WHERE id = %d", $category_id ) );
            $result[$category_id] = $name;
        }
        return $result;
    }

    /**
     * get IDds of service catgegories
     * @return array array of the service categories
     */
    public static function get_service_category_ids() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_service_categories" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_service_categories" ) {
            return [];
        }
        $sql = "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_service_categories ";
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        $result = [];
        foreach ( $rows as $item ) {
            $result[] = $item["id"];
        }
        return $result;
    }

    /**
     * Get units in category.
     *
     * @param int $category_id Category ID.
     * @return array|false Unit IDs or false when empty.
     */
    static function get_units_in_category( $category_id ) {
        global $wpdb;
        $units_json = $wpdb->get_var( $wpdb->prepare( "SELECT units FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_service_categories WHERE id = %d", $category_id ) );
        if ( $units_json == "" ) {
            return false;
        }
        $unit_ids_temp = json_decode( $units_json );
        if ( !is_array( $unit_ids_temp ) ) {
            return false;
        }
        $unit_ids = [];
        foreach ( $unit_ids_temp as $id ) {
            $unit = new WBK_Unit($id);
            if ( !$unit->is_loaded() ) {
                continue;
            }
            $unit_ids[] = (int) $id;
        }
        return $unit_ids;
    }

    /**
     * Get service category IDs that include the given unit.
     *
     * @param int $unit_id Unit ID.
     * @return int[] Category IDs.
     */
    public static function get_service_category_ids_for_unit( $unit_id ) {
        global $wpdb;
        $unit_id = (int) $unit_id;
        if ( $unit_id <= 0 ) {
            return [];
        }
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_service_categories";
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) );
        if ( !$wpdb->get_var( $query ) == $table ) {
            return [];
        }
        $rows = $wpdb->get_results( "SELECT id, units FROM " . $table, ARRAY_A );
        if ( !$rows ) {
            return [];
        }
        $result = [];
        foreach ( $rows as $row ) {
            if ( empty( $row["units"] ) ) {
                continue;
            }
            $unit_ids = json_decode( $row["units"], true );
            if ( !is_array( $unit_ids ) ) {
                $unit_ids = json_decode( $row["units"] );
            }
            if ( !is_array( $unit_ids ) ) {
                continue;
            }
            $unit_ids = array_map( "intval", $unit_ids );
            if ( in_array( $unit_id, $unit_ids, true ) ) {
                $result[] = (int) $row["id"];
            }
        }
        return $result;
    }

    /**
     * get booking ids by day and array of services
     * @param  int $day timestamp of the day
     * @param  array $service_ids array of service ids
     * @return array id of the bookings
     */
    public static function get_booking_ids_by_day_service( $day, $service_id ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where day=%d and service_id=%d and " . self::get_not_canclled_sql(), $day, $service_id ) );
        return $result;
    }

    public static function get_booking_ids_by_day( $day ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where day=%d and " . self::get_not_canclled_sql(), $day ) );
        return $result;
    }

    public static function get_booking_ids_by_day_service_email( $day, $service_id, $email ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare(
            "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where day=%d and service_id=%d and email=%s and " . self::get_not_canclled_sql() . " order by time ASC",
            $day,
            $service_id,
            $email
        ) );
        return $result;
    }

    public static function get_booking_ids_by_time_service_email( $time, $service_id, $email ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare(
            "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where time=%d and service_id=%d and email=%s and " . self::get_not_canclled_sql() . " order by time ASC",
            $time,
            $service_id,
            $email
        ) );
        return $result;
    }

    public static function get_booking_ids_by_service_email( $service_id, $email ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where service_id=%d and email=%s " . self::get_not_canclled_sql() . "  order by time ASC", $service_id, $email ) );
        return $result;
    }

    public static function get_all_quantity_intersecting_range( $start, $end ) {
        $service_ids = self::get_service_ids();
        $day = strtotime( date( "Y-m-d", $start ) . " 00:00:00" );
        $total_quantity = 0;
        foreach ( $service_ids as $service_id ) {
            $booking_ids = self::get_booking_ids_by_day_service( $day, $service_id );
            foreach ( $booking_ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                if ( WBK_Time_Math_Utils::check_range_intersect(
                    $start,
                    $end,
                    $booking->get_start(),
                    $booking->get_end()
                ) ) {
                    $total_quantity += $booking->get_quantity();
                }
            }
        }
        return $total_quantity;
    }

    public static function get_booking_ids_by_range_service( $start, $end, $service_id ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare(
            "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where time >= %d AND time < %d AND service_id=%d and " . self::get_not_canclled_sql(),
            $start,
            $end,
            $service_id
        ) );
        return $result;
    }

    /**
     * Get the IDs of bookings created at a specific date range
     * @param int $start An unix timestamp integer indica5tng the earliest second (inclusive)
     * @param int $end   An unix timestamp integer indica5tng the latest second (not inclusive)
     * 
     * @return array The booking IDs reletaed to the specific bookings, sorted by creation time from
     *               from earliest to latest. empty if no matching results.
     */
    public static function get_booking_by_date_range( $start, $end ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where created_on >= %d AND created_on < %d ORDER BY created_on AND " . self::get_not_canclled_sql(), $start, $end ) );
        return $result;
    }

    public static function get_booking_ids_by_email( $email ) {
        global $wpdb;
        $result = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where email = %s AND " . self::get_not_canclled_sql() . " order by time desc", $email ) );
        return $result;
    }

    public static function get_booking_ids_for_today_by_service( $service_id ) {
        global $wpdb;
        date_default_timezone_set( get_option( "wbk_timezone", "UTC" ) );
        $today = strtotime( "today midnight" );
        $result = $wpdb->get_col( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE service_id=%d AND day=%d AND " . self::get_not_canclled_sql() . " ORDER BY time ", $service_id, $today ) );
        date_default_timezone_set( "UTC" );
        return $result;
    }

    public static function get_booking_ids_for_today_not_arrived() {
        global $wpdb;
        date_default_timezone_set( get_option( "wbk_timezone", "UTC" ) );
        $today = strtotime( "today midnight" );
        $result = $wpdb->get_col( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE status <> 'arrived' AND day=%d AND " . self::get_not_canclled_sql() . "  ORDER BY time ", $today ) );
        date_default_timezone_set( "UTC" );
        return $result;
    }

    public static function get_booking_ids_for_last_week_not_arrived() {
        global $wpdb;
        date_default_timezone_set( get_option( "wbk_timezone", "UTC" ) );
        $time_in_past = time() - 86400 * 7;
        $result = $wpdb->get_col( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE status <> 'arrived' AND time > %d AND " . self::get_not_canclled_sql() . " ORDER BY time ", $time_in_past ) );
        date_default_timezone_set( "UTC" );
        return $result;
    }

    public static function auto_set_arrived_satus() {
        if ( !is_numeric( get_option( "wbk_set_arrived_after", "" ) ) || !WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
            return;
        }
        $ids = self::get_booking_ids_for_last_week_not_arrived();
        foreach ( $ids as $id ) {
            $booking = new WBK_Booking($id);
            if ( !$booking->is_loaded() ) {
                continue;
            }
            if ( WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
                $update_interval = get_option( "wbk_set_arrived_after", "" ) * 60;
            } else {
                $update_interval = 0;
            }
            if ( time() > $booking->get_end() + $update_interval ) {
                self::set_booking_status( $booking->get_id(), "arrived" );
                $ids = self::get_booking_ids_by_day_service_email( $booking->get_day(), $booking->get_service(), $booking->get( "email" ) );
                if ( count( $ids ) > 0 && $booking->get_id() == end( $ids ) ) {
                    WBK_Email_Processor::arrival_email_send_or_schedule( $booking->get_id() );
                }
            }
        }
    }

    public static function get_coupons() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_coupons" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_coupons" ) {
            return [];
        }
        $sql = "SELECT id,name FROM  " . get_option( "wbk_db_prefix", "" ) . "wbk_coupons ";
        $result = $wpdb->get_results( $sql, ARRAY_A );
        $result_converted = [];
        foreach ( $result as $item ) {
            $result_converted[$item["id"]] = $item["name"];
        }
        return $result_converted;
    }

    public static function get_pricing_rules() {
        global $wpdb;
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( get_option( "wbk_db_prefix", "" ) . "wbk_pricing_rules" ) );
        if ( !$wpdb->get_var( $query ) == get_option( "wbk_db_prefix", "" ) . "wbk_pricing_rules" ) {
            return [];
        }
        $sql = "SELECT id,name FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_pricing_rules";
        $result = $wpdb->get_results( $sql, ARRAY_A );
        $result_converted = [];
        foreach ( $result as $item ) {
            $result_converted[$item["id"]] = $item["name"];
        }
        return $result_converted;
    }

    public static function set_amount_for_booking( $booking_id, $amount, $details = "" ) {
        global $wpdb;
        $result = $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "moment_price"   => $amount,
                "amount_details" => $details,
            ],
            [
                "id" => $booking_id,
            ],
            ["%s", "%s"],
            ["%d"]
        );
    }

    public static function set_booking_canceled_by( $booking_id, $value ) {
        global $wpdb;
        $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "canceled_by" => $value,
            ],
            [
                "id" => $booking_id,
            ],
            ["%s"],
            ["%d"]
        );
    }

    public static function set_booking_status( $booking_id, $status ) {
        global $wpdb;
        $booking = new WBK_Booking($booking_id);
        $prev_status = $booking->get( "status" );
        /**
         * Filters the new booking status before it is saved.
         * Return an empty value or false to skip the status change.
         *
         * @param string $status      New status.
         * @param int    $booking_id  Booking ID.
         * @param string $prev_status Previous status.
         */
        $status = apply_filters(
            "wbk_before_booking_status_changed",
            $status,
            $booking_id,
            $prev_status
        );
        if ( $status === false || $status === null || $status === "" ) {
            return;
        }
        $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "status" => $status,
            ],
            [
                "id" => $booking_id,
            ],
            ["%s"],
            ["%d"]
        );
        $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "prev_status" => $prev_status,
            ],
            [
                "id" => $booking_id,
            ],
            ["%s"],
            ["%d"]
        );
        do_action(
            "wbk_booking_status_changed",
            $booking_id,
            $prev_status,
            $status
        );
        if ( $status === "arrived" ) {
            do_action(
                "wbk_booking_arrived",
                $booking_id,
                $prev_status,
                "manual"
            );
        }
        if ( $status === "noshow" ) {
            do_action( "wbk_booking_noshow", $booking_id, $prev_status );
        }
    }

    public static function set_booking_end( $booking_id ) {
        global $wpdb;
        $booking = new WBK_Booking($booking_id);
        if ( $booking->get_name() == "" ) {
            return;
        }
        $result = $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "end" => $booking->get_end(),
            ],
            [
                "id" => $booking_id,
            ],
            ["%d"],
            ["%d"]
        );
    }

    static function get_booking_ids_by_service_and_time( $service_id, $time ) {
        global $wpdb;
        $booking_ids = $wpdb->get_col( $wpdb->prepare( "\n\t\t\tSELECT      id\n\t\t\tFROM        " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments\n \t\t\tWHERE       service_id = %d\n\t\t\tAND \t\ttime  = %d AND " . self::get_not_canclled_sql() . "            \n\t\t\t", $service_id, $time ) );
        return $booking_ids;
    }

    static function get_bookings_page_columns( $keys_only = false ) {
        if ( $keys_only ) {
            return [
                "service_id",
                "day",
                "time",
                "quantity",
                "name",
                "email",
                "description",
                "extra",
                "status",
                "payment_method",
                "moment_price",
                "coupon"
            ];
        }
        return [
            "service_id"     => __( "Service", "webba-booking-lite" ),
            "created_on"     => __( "Created on", "webba-booking-lite" ),
            "day"            => __( "Date", "webba-booking-lite" ),
            "time"           => __( "Time", "webba-booking-lite" ),
            "quantity"       => __( "Places booked", "webba-booking-lite" ),
            "name"           => __( "Customer name", "webba-booking-lite" ),
            "email"          => __( "Customer email", "webba-booking-lite" ),
            "phone"          => __( "Phone", "webba-booking-lite" ),
            "description"    => __( "Customer comment", "webba-booking-lite" ),
            "extra"          => __( "Custom fields", "webba-booking-lite" ),
            "status"         => __( "Status", "webba-booking-lite" ),
            "payment_method" => __( "Payment method", "webba-booking-lite" ),
            "moment_price"   => __( "Price", "webba-booking-lite" ),
            "coupon"         => __( "Coupon", "webba-booking-lite" ),
            "ip"             => __( "User IP", "webba-booking-lite" ),
        ];
    }

    static function get_custom_fields_list() {
        $option = get_option( "wbk_custom_fields_columns", "" );
        $slugs = [];
        if ( is_array( $option ) ) {
            $slugs = $option;
        } elseif ( is_string( $option ) && $option !== "" ) {
            $parts = explode( ",", $option );
            foreach ( $parts as $part ) {
                $part = trim( $part );
                if ( $part === "" ) {
                    continue;
                }
                $bracket = strpos( $part, "[" );
                $slug = ( $bracket !== false ? trim( substr( $part, 0, $bracket ) ) : $part );
                if ( $slug !== "" ) {
                    $slugs[] = $slug;
                }
            }
        }
        $merged = WBK_Form_Builder_Utils::get_all_fields_merged();
        $slug_to_title = [];
        foreach ( $merged as $field ) {
            $slug = ( isset( $field["slug"] ) ? $field["slug"] : "" );
            if ( $slug === "" ) {
                continue;
            }
            $title = ( isset( $field["placeholder"] ) ? $field["placeholder"] : (( isset( $field["checkboxText"] ) ? $field["checkboxText"] : $slug )) );
            $slug_to_title[$slug] = $title;
        }
        $result = [];
        foreach ( $slugs as $slug ) {
            $result[$slug] = ( isset( $slug_to_title[$slug] ) ? stripslashes( $slug_to_title[$slug] ) : $slug );
        }
        return $result;
    }

    /**
     * Number of days to scan when looking for the first available date.
     *
     * Uses the service date range and the global days-in-advance limit when set.
     *
     * @param WBK_Service $service Service model.
     * @return int
     */
    static function get_availability_search_day_count( $service ) {
        $max_days = 730;
        $start = strtotime( "today midnight" );
        $end = $start + $max_days * 86400;
        if ( !is_null( $service->get_availability_range() ) && is_array( $service->get_availability_range() ) && count( $service->get_availability_range() ) == 2 ) {
            $availability_range = $service->get_availability_range();
            $limit_end = strtotime( trim( $availability_range[1] ) );
            if ( $limit_end !== false ) {
                $end = min( $end, $limit_end );
            }
        }
        if ( WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
            $days_in_advance = get_option( "wbk_allow_book_days_in_advance", "0" );
        } else {
            $days_in_advance = "0";
        }
        if ( trim( (string) $days_in_advance ) !== "" && $days_in_advance !== "0" ) {
            $advance_end = time() + intval( $days_in_advance ) * 24 * 60 * 60;
            $end = min( $end, $advance_end );
        }
        return max( 1, (int) ceil( ($end - $start) / 86400 ) + 1 );
    }

    /**
     * Return the earliest date string from availability date values.
     *
     * @param array $dates Dates in Y,zero-based-month,day format.
     * @return string|null
     */
    static function get_earliest_availability_date( $dates ) {
        if ( !is_array( $dates ) || count( $dates ) === 0 ) {
            return null;
        }
        usort( $dates, function ( $left, $right ) {
            $left_parts = array_map( "intval", explode( ",", (string) $left ) );
            $right_parts = array_map( "intval", explode( ",", (string) $right ) );
            return $left_parts <=> $right_parts;
        } );
        return $dates[0];
    }

    /**
     * Get available dates for a service in a range.
     *
     * Days with no remaining bookable time slots are omitted, including
     * days fully blocked by connected calendars (Google, Outlook, Apple)
     * or an external ICS calendar. Fully booked days stay available when
     * wait list is enabled for the service and booked slots are shown.
     *
     * @param int         $service_id       Service ID.
     * @param string      $start_date       Start date (Y-m-d).
     * @param int         $number_of_days   Number of days to scan.
     * @param int|null    $staff_member_id  Optional staff member ID.
     * @param bool        $stop_after_first Stop after the first available date.
     * @param bool        $stop_after_month Stop after the month that contains the first available date.
     * @return array
     */
    static function get_service_availability_in_range(
        $service_id,
        $start_date,
        $number_of_days,
        $staff_member_id = null,
        $stop_after_first = false,
        $stop_after_month = false
    ) {
        $service = new WBK_Service($service_id);
        if ( !$service->is_loaded() ) {
            return [];
        }
        // init service schedulle
        $sp = new WBK_Schedule_Processor();
        $sp->load_data();
        $prepare_time = round( $service->get_prepare_time() / 1440 );
        $arr_disabled = [];
        $day_to_render = strtotime( $start_date );
        $first_available_month_end = null;
        $is_staff_member_flow = !is_null( $staff_member_id ) && is_numeric( $staff_member_id );
        $range_start = $day_to_render;
        $range_end = $day_to_render + $number_of_days * 86400;
        if ( get_option( "wbk_allow_cross_midnight", "" ) == "true" && WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
            $duration_seconds = (int) $service->get_duration() * 60;
            $range_start = $range_start - $duration_seconds;
            $range_end = $range_end + $duration_seconds;
        }
        $calendar_ids = [];
        if ( $is_staff_member_flow ) {
            $staff_member = new WBK_Staff_Member((int) $staff_member_id);
            if ( $staff_member->is_loaded() ) {
                $calendar_ids = $staff_member->get_connected_calendars_for_import();
            }
        } else {
            $calendar_ids = $service->get_connected_calendars_for_import();
        }
        $connected_events = $sp->load_connected_events_in_range_by_calendar_ids(
            $range_start,
            $range_end,
            $calendar_ids,
            $service
        );
        $sp->set_connected_breakers( $connected_events );
        $ext_breakers = [];
        if ( !$is_staff_member_flow ) {
            $ext_breakers = $sp->load_ext_calendar_breakers( $service );
        }
        $sp->set_ext_breakers( $ext_breakers );
        $keep_fully_booked_days_for_wait_list = WBK_Wait_List_Processor::is_enabled_for_service( (int) $service_id ) && get_option( "wbk_show_booked_slots", "" ) === "yes";
        if ( !is_null( $service->get_availability_range() ) && is_array( $service->get_availability_range() ) && count( $service->get_availability_range() ) == 2 ) {
            $availability_range = $service->get_availability_range();
            $limit_start = strtotime( trim( $availability_range[0] ) );
            $limit_end = strtotime( trim( $availability_range[1] ) );
        }
        for ($i = 1; $i <= $number_of_days; $i++) {
            if ( $stop_after_month && $first_available_month_end !== null && $day_to_render > $first_available_month_end ) {
                break;
            }
            // check if current day is inside the limit
            if ( $day_to_render < strtotime( "today midnight" ) ) {
                $day_to_render = strtotime( "tomorrow", $day_to_render );
                continue;
            }
            if ( !is_null( $service->get_availability_range() ) && is_array( $service->get_availability_range() ) && count( $service->get_availability_range() ) == 2 ) {
                if ( $day_to_render < $limit_start || $day_to_render > $limit_end ) {
                    $day_to_render = strtotime( "tomorrow", $day_to_render );
                    continue;
                }
            }
            if ( WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
                $wbk_allow_book_days_in_advance = get_option( "wbk_allow_book_days_in_advance", "0" );
            } else {
                $wbk_allow_book_days_in_advance = "0";
            }
            if ( trim( $wbk_allow_book_days_in_advance ) == "" ) {
                $wbk_allow_book_days_in_advance = "0";
            }
            $wbk_allow_book_days_in_advance = apply_filters(
                "wbk_max_advance_booking",
                $wbk_allow_book_days_in_advance,
                $service_id,
                $staff_member_id
            );
            if ( $wbk_allow_book_days_in_advance != "0" ) {
                $limit2 = time() + $wbk_allow_book_days_in_advance * 24 * 60 * 60;
                if ( $day_to_render > $limit2 ) {
                    $day_to_render = strtotime( "tomorrow", $day_to_render );
                    continue;
                }
            }
            if ( $i <= $prepare_time ) {
                $day_to_render = strtotime( "tomorrow", $day_to_render );
                continue;
            }
            $day_status = $sp->get_day_status( $day_to_render, $service_id, $staff_member_id );
            if ( $day_status == 0 || $day_status == 2 ) {
                $day_to_render = strtotime( "tomorrow", $day_to_render );
                continue;
            }
            $sp->get_time_slots_by_day(
                $day_to_render,
                $service_id,
                [
                    "calculate_availability"   => true,
                    "calculate_night_hours"    => false,
                    "skip_gg_calendar"         => true,
                    "reuse_connected_breakers" => true,
                ],
                null,
                false,
                $staff_member_id
            );
            if ( !$sp->has_free_time_slots() ) {
                if ( !$keep_fully_booked_days_for_wait_list || !$sp->has_time_slots() ) {
                    $day_to_render = strtotime( "tomorrow", $day_to_render );
                    continue;
                }
            }
            $valid = apply_filters(
                "wbk_check_date_availability",
                true,
                $day_to_render,
                $service_id
            );
            if ( !$valid ) {
                $day_to_render = strtotime( "tomorrow", $day_to_render );
                continue;
            }
            $arr_disabled[] = date( "Y", $day_to_render ) . "," . intval( date( "n", $day_to_render ) - 1 ) . "," . date( "j", $day_to_render );
            if ( $stop_after_first ) {
                break;
            }
            if ( $stop_after_month && $first_available_month_end === null ) {
                $first_available_month_end = strtotime( date( "Y-m-t", $day_to_render ) );
            }
            $day_to_render = strtotime( "tomorrow", $day_to_render );
        }
        return apply_filters(
            "wbk_service_availability_dates",
            $arr_disabled,
            $service_id,
            $start_date,
            $number_of_days,
            $staff_member_id
        );
    }

    static function get_quantity_by_range_sevices( $start, $end, $services ) {
        global $wpdb;
        $quantity = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(quantity) FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments" . " WHERE " . self::get_not_canclled_sql() . " AND " . "service_id IN (" . implode( ",", $services ) . ") AND " . "( ( time = %d ) OR " . "( time > %d AND time < %d ) OR " . "( time > %d AND time <= %d ) OR " . "( time >= %d AND time <= %d ) ) ", [
            $start,
            $start,
            $end,
            $start,
            $end,
            $start,
            $end
        ] ) );
        return $quantity;
    }

    static function get_service_limits( $service_id ) {
        $service = new WBK_Service($service_id);
        $result = "";
        $range = $service->get_availability_range();
        if ( !is_array( $range ) ) {
            $limit_value = "";
        } else {
            if ( count( $range ) == 1 ) {
                $limit_value = "";
            } else {
                if ( $range[0] == $range[1] ) {
                    $limit_value = date( "Y,n,j", strtotime( trim( $range[0] ) ) ) . "-" . date( "Y,n,j", strtotime( trim( $range[1] ) ) );
                } else {
                    $limit_value = date( "Y,n,j", strtotime( trim( $range[0] ) ) ) . "-" . date( "Y,n,j", strtotime( trim( $range[1] ) ) );
                }
            }
        }
        $result .= $limit_value;
        return $result;
    }

    public static function get_service_weekly_availability( $service_id ) {
        $sp = new WBK_Schedule_Processor();
        $sp->load_unlocked_days();
        $result = [];
        for ($i = 1; $i <= 7; $i++) {
            if ( !$sp->is_working_day( $i, $service_id ) && !$sp->is_unlockced_has_dow( $i, $service_id ) ) {
                if ( WBK_Date_Time_Utils::getStartOfWeek() == "monday" ) {
                    $result[] = $i;
                } else {
                    $term = $i + 1;
                    if ( $term == 8 ) {
                        $term = 1;
                    }
                    $result[] = $term;
                }
            }
        }
        return $result;
    }

    static function get_category_names_by_service( $service_id ) {
        $categories = self::get_service_categories();
        $result = [];
        foreach ( $categories as $key => $value ) {
            $category = new WBK_Service_Category($key);
            $services = json_decode( $category->get( "list" ) );
            if ( is_array( $services ) && in_array( $service_id, $services ) ) {
                $result[] = $value;
            }
        }
        if ( count( $result ) > 0 ) {
            return implode( ", ", $result );
        }
        return "";
    }

    /*
    static function copy_booking_to_cancelled($booking_id, $cancelled_by)
    {
        global $wpdb;
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $cancelled_by .= ' (' . $_SERVER['REMOTE_ADDR'] . ')';
        }
        $booking_data = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' .
                    get_option('wbk_db_prefix', '') .
                    'wbk_appointments  WHERE id = %d',
                $booking_id
            ),
            ARRAY_A
        );
        $wpdb->insert(
            get_option('wbk_db_prefix', '') . 'wbk_cancelled_appointments',
            [
                'id_cancelled' => $booking_id,
                'cancelled_by' => $cancelled_by,
                'name' => $booking_data['name'],
                'email' => $booking_data['email'],
                'phone' => $booking_data['phone'],
                'description' => $booking_data['description'],
                'extra' => $booking_data['extra'],
                'attachment' => $booking_data['attachment'],
                'service_id' => $booking_data['service_id'],
                'time' => $booking_data['time'],
                'day' => $booking_data['day'],
                'duration' => $booking_data['duration'],
                'created_on' => $booking_data['created_on'],
                'quantity' => $booking_data['quantity'],
                'status' => $booking_data['status'],
                'payment_id' => $booking_data['payment_id'],
                'token' => 'not_used', //$appointment_data['token'],
                'payment_cancel_token' => 'not_used', //$appointment_data['payment_cancel_token'],
                'admin_token' => 'not_used', //$appointment_data['admin_token'],
                'expiration_time' => '0', // $appointment_data['expiration_time'],
                'time_offset' => '0', // $appointment_data['time_offset'],
                'gg_event_id' => $booking_data['gg_event_id'],
                'coupon' => '0', //$appointment_data['coupon'],
                'payment_method' => $booking_data['payment_method'],
                'lang' => $booking_data['lang'],
                'moment_price' => $booking_data['moment_price'],
            ],
            [
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
                '%d',
                '%d',
                '%d',
                '%d',
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
                '%d',
                '%s',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
            ]
        );
        do_action('wbk_table_after_add', [
            $wpdb->insert_id,
            get_option('wbk_db_prefix', '') . 'wbk_cancelled_appointments',
        ]);
    }
    */
    static function get_booking_ids_by_group_token( $token ) {
        global $wpdb;
        $arr_tokens = explode( "-", $token );
        $result = [];
        if ( count( $arr_tokens ) > 60 ) {
            return $result;
        }
        foreach ( $arr_tokens as $token ) {
            $booking_id = $wpdb->get_var( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE token = %s AND " . self::get_not_canclled_sql(), $token ) );
            if ( $booking_id == null ) {
                continue;
            } else {
                $result[] = $booking_id;
            }
        }
        return $result;
    }

    static function get_booking_ids_by_group_admin_token( $token ) {
        global $wpdb;
        $arr_tokens = explode( "-", $token );
        $result = [];
        if ( count( $arr_tokens ) > 60 ) {
            return $result;
        }
        foreach ( $arr_tokens as $token ) {
            $booking_id = $wpdb->get_var( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE admin_token = %s AND " . self::get_not_canclled_sql(), $token ) );
            if ( $booking_id == null ) {
                continue;
            } else {
                $result[] = $booking_id;
            }
        }
        return $result;
    }

    public static function get_available_payment_methods() {
        $payment_methods = [
            "arrival" => get_option( "wbk_pay_on_arrival_button_text", __( "On arrival", "webba-booking-lite" ) ),
            "bank"    => get_option( "wbk_bank_transfer_button_text", __( "Bank transfer", "webba-booking-lite" ) ),
        ];
        if ( class_exists( "WBK_Package_Processor" ) && WBK_Package_Processor::is_enabled() ) {
            $payment_methods["package"] = __( "Use visit package", "webba-booking-lite" );
        }
        if ( WBK_Feature_Gate::have_required_plan( "standard" ) ) {
            $payment_methods["paypal"] = __( get_option( "wbk_payment_pay_with_paypal_btn_text", "PayPal" ), "webba-booking-lite" );
            $payment_methods["mollie"] = __( get_option( "wbk_mollie_button_text", "Mollie" ), "webba-booking-lite" );
            $payment_methods["stripe"] = __( get_option( "wbk_stripe_button_text", "Credit card" ), "webba-booking-lite" );
            $square_button_text = get_option( "wbk_square_button_text", "Credit card" );
            if ( $square_button_text === "Square" ) {
                $square_button_text = "Credit card";
            }
            $payment_methods["square"] = __( $square_button_text, "webba-booking-lite" );
            if ( class_exists( "WooCommerce" ) ) {
                $payment_methods["woocommerce"] = __( get_option( "wbk_woo_button_text", "WooCommerce" ), "webba-booking-lite" );
            }
            $payment_methods["google_pay"] = __( get_option( "wbk_google_pay_button_text", "Google Pay" ) );
            $payment_methods["apple_pay"] = __( get_option( "wbk_apple_pay_button_text", "Apple Pay" ) );
            $payment_methods["stripe_others"] = __( get_option( "wbk_stripe_other_button_text", "Other Payments" ) );
        }
        return apply_filters( "wbk_available_payment_methods", $payment_methods );
    }

    public static function get_all_payment_methods() {
        $payment_methods_all = [
            "arrival" => get_option( "wbk_pay_on_arrival_button_text", __( "On arrival", "webba-booking-lite" ) ),
            "bank"    => get_option( "wbk_bank_transfer_button_text", __( "Bank transfer", "webba-booking-lite" ) ),
        ];
        $pro_version_suffix = "";
        if ( !WBK_Feature_Gate::have_required_plan( "standard", "only_old_users" ) ) {
            $pro_version_suffix = " (" . WBK_Feature_Gate::get_plan_limit_message( "Standard" ) . ")";
        }
        $payment_methods_all["paypal"] = __( get_option( "wbk_payment_pay_with_paypal_btn_text", "PayPal" ) . $pro_version_suffix );
        $payment_methods_all["mollie"] = __( get_option( "wbk_mollie_button_text", "Mollie" ) . $pro_version_suffix );
        $payment_methods_all["stripe"] = __( get_option( "wbk_stripe_button_text", "Credit card" ) . $pro_version_suffix );
        $payment_methods_all["square"] = __( "Credit Card (Square)", "webba-booking-lite" ) . $pro_version_suffix;
        if ( class_exists( "WooCommerce" ) ) {
            $payment_methods_all["woocommerce"] = __( get_option( "wbk_woo_button_text", "WooCommerce" ) . $pro_version_suffix );
        }
        $payment_methods_all["google_pay"] = __( get_option( "wbk_google_pay_button_text", "Google Pay" ) . $pro_version_suffix );
        $payment_methods_all["apple_pay"] = __( get_option( "wbk_apple_pay_button_text", "Apple Pay" ) . $pro_version_suffix );
        $payment_methods_all["stripe_others"] = __( get_option( "wbk_stripe_other_button_text", "Other Payments" ) . $pro_version_suffix );
        return apply_filters( "wbk_all_payment_methods", $payment_methods_all );
    }

    /**
     * Payment methods that can be offered for gift card purchases.
     * Pay on arrival and bank transfer are excluded.
     *
     * @param bool $available_only When true, only methods available for the current plan.
     * @return array
     */
    public static function get_gift_card_payment_methods( $available_only = false ) {
        $payment_methods = ( $available_only ? self::get_available_payment_methods() : self::get_all_payment_methods() );
        unset($payment_methods["arrival"], $payment_methods["bank"]);
        return $payment_methods;
    }

    /**
     * Gift card payment methods selected in settings, intersected with currently available methods.
     * Falls back to all allowed gift card methods when nothing is configured.
     *
     * @return array
     */
    public static function get_configured_gift_card_payment_methods() {
        $available = self::get_gift_card_payment_methods( true );
        $configured = get_option( "wbk_gift_card_payment_methods", [] );
        if ( is_string( $configured ) && $configured !== "" ) {
            $decoded = json_decode( $configured, true );
            $configured = ( is_array( $decoded ) ? $decoded : array_filter( array_map( "trim", explode( ",", $configured ) ) ) );
        }
        if ( !is_array( $configured ) || empty( $configured ) ) {
            return $available;
        }
        $result = [];
        foreach ( $configured as $method ) {
            if ( isset( $available[$method] ) ) {
                $result[$method] = $available[$method];
            }
        }
        return $result;
    }

    static function get_payment_methods_for_bookings_intersected( $booking_ids ) {
        $services_ids = [];
        foreach ( $booking_ids as $booking_id ) {
            $booking = new WBK_Booking($booking_id);
            if ( !$booking->is_loaded() ) {
                continue;
            }
            $services_ids[] = $booking->get_service();
        }
        $db_prefix = get_option( "wbk_db_prefix", "" );
        $payment_methods_result = [];
        foreach ( $services_ids as $service_id ) {
            $service = new WBK_Service($service_id);
            $payment_methods_service = json_decode( $service->get( "payment_methods" ) );
            if ( !is_null( $payment_methods_service ) && is_array( $payment_methods_service ) ) {
                if ( count( $payment_methods_result ) == 0 ) {
                    $payment_methods_result = $payment_methods_service;
                } else {
                    $payment_methods_result = array_intersect( $payment_methods_result, $payment_methods_service );
                }
            }
        }
        return $payment_methods_result;
    }

    static function get_payment_methods_for_bookings( $booking_ids ) {
        $services_ids = [];
        foreach ( $booking_ids as $booking_id ) {
            $booking = new WBK_Booking($booking_id);
            if ( !$booking->is_loaded() ) {
                continue;
            }
            $services_ids[] = $booking->get_service();
        }
        $db_prefix = get_option( "wbk_db_prefix", "" );
        $payment_methods_all = WbkData()->tables->get_element_at( $db_prefix . "wbk_services" )->fields->get_element_at( "service_payment_methods" )->get_extra_data()["items"];
        $payment_methods_allowed = [];
        foreach ( $payment_methods_all as $payment_method => $payment_method_name ) {
            $allowed = true;
            foreach ( $services_ids as $service_id ) {
                $service = new WBK_Service($service_id);
                $payment_method_service = json_decode( $service->get( "payment_methods" ) );
                if ( !is_null( $payment_method_service ) && is_array( $payment_method_service ) ) {
                    if ( in_array( $payment_method, $payment_method_service ) ) {
                        continue;
                    }
                }
                $allowed = false;
            }
            if ( $allowed ) {
                $payment_methods_allowed[] = $payment_method;
            }
        }
        return $payment_methods_allowed;
    }

    static function get_booking_ids_by_payment_id( $payment_id ) {
        global $wpdb;
        $ids = $wpdb->get_col( $wpdb->prepare( "select id from " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where payment_id = %s AND " . self::get_not_canclled_sql(), $payment_id ) );
        return $ids;
    }

    public static function get_payment_fields() {
        return [
            "name"        => __( "Cardholder name", "webba-booking-lite" ),
            "city"        => __( "City", "webba-booking-lite" ),
            "country"     => __( "Country", "webba-booking-lite" ),
            "line1"       => __( "Address line 1", "webba-booking-lite" ),
            "line2"       => __( "Address line 1", "webba-booking-lite" ),
            "postal_code" => __( "Postal code", "webba-booking-lite" ),
            "state"       => __( "State", "webba-booking-lite" ),
        ];
    }

    public static function delete_booking( $booking_id ) {
        global $wpdb;
        $db_prefix = get_option( "wbk_db_prefix", "" );
        $wpdb->delete( $db_prefix . "wbk_appointments", [
            "id" => $booking_id,
        ], ["%d"] );
    }

    public static function get_bookings_by_customer_email( $email, $future = true ) {
        global $wpdb;
        if ( $future ) {
            $time_sql = " AND time >" . time();
        } else {
            $time_sql = " AND time <" . time();
        }
        $booking_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE email = %s AND " . self::get_not_canclled_sql() . $time_sql, $email ) );
        return $booking_ids;
    }

    public static function get_bookings_by_service_and_time( $service_id, $time ) {
        global $wpdb;
        $booking_ids = $wpdb->get_col( $wpdb->prepare( "\n\t\t\tSELECT      id\n\t\t\tFROM        " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments\n \t\t\tWHERE       service_id = %d\n\t\t\tAND \t\ttime  = %d\n            AND " . self::get_not_canclled_sql() . "\n\t\t\t", $service_id, $time ) );
        return $booking_ids;
    }

    static function get_total_count_of_bookings_by_day( $day ) {
        global $wpdb;
        $count = $wpdb->get_var( $wpdb->prepare( " SELECT COUNT(*) FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE  day = %d AND " . self::get_not_canclled_sql(), $day ) );
        return $count;
    }

    public static function get_booking_by_date_revenue( $start, $end, $type = "" ) {
        global $wpdb;
        $type_condition = "1 = 1";
        if ( $type ) {
            $types = explode( ",", $type );
            $type_conditions = [];
            foreach ( $types as $type ) {
                $type_conditions[] = "status='" . esc_sql( trim( $type ) ) . "'";
            }
            $type_condition = " ( " . implode( " OR ", $type_conditions ) . " ) ";
        }
        $sql = $wpdb->prepare( "SELECT GROUP_CONCAT(id SEPARATOR ',') as ids, {{date}} FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where time >= %d AND time < %d AND {$type_condition} AND " . self::get_not_canclled_sql() . "  GROUP BY created_date ", $start, $end );
        $result = $wpdb->get_results( str_replace( "{{date}}", "from_unixtime(time, '%Y-%m-%d') as created_date", $sql ) );
        if ( !empty( $result ) ) {
            $sorted = [];
            foreach ( $result as $res ) {
                $sorted[$res->created_date] = (int) $res->ids;
            }
            return $sorted;
        }
        return [];
    }

    public static function get_booking_by_date_range_type(
        $start,
        $end,
        $type = "",
        $return = "fields"
    ) {
        global $wpdb;
        $type_condition = "1 = 1";
        if ( $type ) {
            $types = explode( ",", $type );
            $type_conditions = [];
            foreach ( $types as $type ) {
                $type_conditions[] = "status='" . esc_sql( trim( $type ) ) . "'";
            }
            $type_condition = " ( " . implode( " OR ", $type_conditions ) . " ) ";
        }
        if ( $return == "fields" ) {
            $sql = $wpdb->prepare( "SELECT COUNT(id) as count, {{date}} FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where time >= %d AND time < %d AND {$type_condition} AND " . self::get_not_canclled_sql() . " GROUP BY created_date ", $start, $end );
            $result = $wpdb->get_results( str_replace( "{{date}}", "from_unixtime(time, '%Y-%m-%d') as created_date", $sql ) );
            if ( !empty( $result ) ) {
                $sorted = [];
                foreach ( $result as $res ) {
                    $sorted[$res->created_date] = (int) $res->count;
                }
                return $sorted;
            }
        } else {
            $sql = $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where time >= %d AND time < %d AND {$type_condition} AND " . self::get_not_canclled_sql(), $start, $end );
            return $wpdb->get_col( $sql );
        }
        return [];
    }

    public static function get_bookings_to_send_arrival_email() {
        global $wpdb;
        $booking_ids = $wpdb->get_col( $wpdb->prepare( "\n\t\t\tSELECT id\n\t\t\tFROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE arrival_email_time < %d", time() ) );
        return $booking_ids;
    }

    public static function get_appearance_data() {
        $appearance_data = get_option( "wbk_apperance_data" );
        if ( isset( $appearance_data["wbk_appearance_field_1"] ) ) {
            $field_value_1 = esc_html( $appearance_data["wbk_appearance_field_1"] );
        } else {
            $field_value_1 = "#213f5b";
        }
        if ( isset( $appearance_data["wbk_appearance_field_2"] ) ) {
            $field_value_2 = esc_html( $appearance_data["wbk_appearance_field_2"] );
        } else {
            $field_value_2 = "#1f6763";
        }
        return [$field_value_1, $field_value_2];
    }

    public static function switch_locale_by_booking_id( $booking_id ) {
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            return;
        }
        if ( $booking->get( "lang" ) != false && $booking->get( "lang" ) != "" ) {
            $locale = str_replace( "-", "_", $booking->get( "lang" ) );
            switch_to_locale( trim( $locale ) );
        }
    }

    public static function get_booking_data( $booking_id ) {
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            return false;
        }
        $service = new WBK_Service($booking->get_service());
        if ( !$service->is_loaded() ) {
            return false;
        }
        if ( $booking->get_price() > 0 ) {
            $price = WBK_Format_Utils::format_price( $booking->get_price() );
        }
        $booking_data = [
            "id"              => $booking_id,
            "service_id"      => $service->get_id(),
            "service_name"    => $service->get_name(),
            "quantity"        => $booking->get_quantity(),
            "date"            => WBK_Format_Utils::format_booking_time( $booking, "date" ),
            "time_formated"   => WBK_Format_Utils::format_booking_time( $booking ),
            "time"            => $booking->get_start(),
            "timezone_offset" => $booking->get( "time_offset" ),
            "duration"        => $service->get_duration(),
            "price"           => $price,
            "status"          => $booking->get_status(),
            "amount_paid"     => $booking->get( "amount_paid" ),
        ];
        /**
         * Filters the booking data used by the customer dashboard / REST responses.
         *
         * @param array       $booking_data Booking data.
         * @param WBK_Booking $booking      Booking object.
         * @param WBK_Service $service      Service object.
         */
        return apply_filters(
            "wbk_booking_dashboard_data",
            $booking_data,
            $booking,
            $service
        );
    }

    static function get_total_count_of_bookings() {
        global $wpdb;
        $count_bookings = $wpdb->get_var( $wpdb->prepare( " SELECT COUNT(*) FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE " . self::get_not_canclled_sql() ) );
        $count_bookings += $wpdb->get_var( $wpdb->prepare( " SELECT COUNT(*) FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_cancelled_appointments " ) );
        return $count_bookings;
    }

    public static function get_cf7_forms() : array {
        $args = [
            "post_type"      => "wpcf7_contact_form",
            "posts_per_page" => -1,
        ];
        $forms = [];
        if ( $cf7_forms = get_posts( $args ) ) {
            foreach ( $cf7_forms as $cf7_form ) {
                $form = new stdClass();
                $form->name = $cf7_form->post_title;
                $form->id = $cf7_form->ID;
                $forms[$cf7_form->ID] = $cf7_form->post_title;
            }
        }
        return $forms;
    }

    static function extract_bh_availability_from_v4( $json_string ) {
        $data = json_decode( $json_string, true );
        if ( isset( $data["dow_availability"] ) ) {
            return json_encode( $data["dow_availability"] );
        }
        return $json_string;
    }

    static function get_email_template_type_usage( $template_field ) {
        $service_ids = [];
        $email_template_ids = [];
        foreach ( self::get_service_ids() as $service_id ) {
            $service = new WBK_Service($service_id);
            if ( !$service->is_loaded() ) {
                continue;
            }
            if ( $service->get( $template_field ) != false && is_numeric( $service->get( $template_field ) ) && $service->get( $template_field ) != 0 ) {
                $service_ids[] = $service_id;
                $email_template_ids[] = $service->get( $template_field );
            }
        }
        return [
            "service_ids"        => array_unique( $service_ids ),
            "email_template_ids" => array_unique( $email_template_ids ),
        ];
    }

    public static function cleanup_attachements() {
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

    static function get_lang_by_booking_id( $id ) {
        global $wpdb;
        $lang = $wpdb->get_var( $wpdb->prepare( "select lang from " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where id = %d", $id ) );
        return $lang;
    }

    static function switch_language_by_booking_id( $id ) {
        if ( !defined( "ICL_LANGUAGE_CODE" ) ) {
            return;
        }
        $lang = self::get_lang_by_booking_id( $id );
        if ( $lang == "" || $lang === false ) {
            return;
        }
        global $sitepress;
        if ( !is_null( $sitepress ) && method_exists( $sitepress, "switch_lang" ) ) {
            $sitepress->switch_lang( $lang, true );
        }
    }

    static function get_future_bookings_for_service( $service_id, $days ) {
        global $wpdb;
        date_default_timezone_set( get_option( "wbk_timezone", "UTC" ) );
        $tomorrow = strtotime( "today + " . $days . " days" );
        $result = $wpdb->get_col( $wpdb->prepare( " SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE service_id=%d AND day=%d AND " . self::get_not_canclled_sql() . " ORDER BY time ", $service_id, $tomorrow ) );
        date_default_timezone_set( "UTC" );
        return $result;
    }

    static function get_not_canclled_sql() {
        return "status NOT IN ('cancelled', 'rejected')";
    }

    static function get_service_id_by_booking_id( $booking_id ) {
        global $wpdb;
        $service_id = $wpdb->get_var( $wpdb->prepare( " SELECT service_id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE id = %d ", $booking_id ) );
        if ( $service_id == null ) {
            return false;
        } else {
            return $service_id;
        }
    }

    static function is_event_added_to_google( $booking_id ) {
        global $wpdb;
        $event_id_json = $wpdb->get_var( $wpdb->prepare( "SELECT gg_event_id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE id = %d", $booking_id ) );
        if ( $event_id_json == "" ) {
            return false;
        }
        return true;
    }

    public static function get_booking_status( $booking_id ) {
        global $wpdb;
        $sql = $wpdb->prepare( "SELECT status FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE id = %d", $booking_id );
        $status = $wpdb->get_var( $sql );
        return $status;
    }

    static function delete_booking_data_at_gg_calendar( $booking_id, $by_time = true ) {
    }

    static function set_gg_event_data( $booking_id, $event_data ) {
        global $wpdb;
        $result = $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "gg_event_id" => $event_data,
            ],
            [
                "id" => $booking_id,
            ],
            ["%s"],
            ["%d"]
        );
        if ( $result == false || $result == 0 ) {
            return false;
        } else {
            return true;
        }
    }

    static function add_booking_data_to_gg_calendar( $booking_id ) {
    }

    static function update_booking_data_at_gg_calendar( $booking_id ) {
        global $wpdb;
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            return false;
        }
        $service_id = $booking->get_service();
        $service = new WBK_Service($service_id);
        if ( !$service->is_loaded() ) {
            return false;
        }
        $event_id_json = $wpdb->get_var( $wpdb->prepare( "SELECT gg_event_id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments WHERE id = %d", $booking_id ) );
        if ( $event_id_json == "" ) {
            return;
        }
        if ( $service->get_quantity() > 1 && get_option( "wbk_gg_group_service_export", "event_foreach_appointment" ) == "one_event" ) {
            return;
        }
        $event_id_arr = json_decode( $event_id_json );
        $title = get_option( "wbk_gg_calendar_event_title", "#customer_name" );
        $title = apply_filters( "wbk_gg_calendar_event_title", $title, $service_id );
        $description = get_option( "wbk_gg_calendar_event_description", "#customer_name #customer_phone" );
        $description = apply_filters( "wbk_gg_calendar_event_description", $description, $service_id );
        $description = str_replace( "{n}", "\n", $description );
        $title = WBK_Placeholder_Processor::process( $title, [$booking_id] );
        $description = WBK_Placeholder_Processor::process( $description, [$booking_id] );
        $time_zone = get_option( "wbk_timezone", "UTC" );
        $start = date( "Y-m-d", $booking->get_start() ) . "T" . date( "H:i:00", $booking->get_start() );
        $end = date( "Y-m-d", $booking->get_start() + $service->get_duration() * 60 + $service->get_interval_between() * 60 ) . "T" . date( "H:i:00", $booking->get_start() + $service->get_duration() * 60 + $service->get_interval_between() * 60 );
        foreach ( $event_id_arr as $event ) {
            $google = new WBK_Google();
            $google->init( $event[0] );
            $connect_status = $google->connect();
            if ( $connect_status[0] == 1 ) {
                $google->update_event(
                    $event[1],
                    $title,
                    $description,
                    $start,
                    $end,
                    $time_zone
                );
            } else {
                $noifications = new WBK_Email_Notifications($service_id, null);
                $noifications->send_gg_calendar_issue_alert_to_admin();
            }
        }
    }

    static function get_gg_calendars_by_user( $user_id ) {
        global $wpdb;
        $result = $wpdb->get_results( $wpdb->prepare( "SELECT id, name from " . get_option( "wbk_db_prefix", "" ) . "wbk_gg_calendars WHERE user_id = %d ", $user_id ) );
        return $result;
    }

    static function clear_payment_id_by_token( $token ) {
        global $wpdb;
        $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "payment_id" => "",
            ],
            [
                "payment_cancel_token" => $token,
            ],
            ["%s"],
            ["%s"]
        );
    }

    static function set_booking_expiration( $booking_id ) {
        global $wpdb;
        $expiration_time = get_option( "wbk_appointments_expiration_time", "60" );
        if ( !is_numeric( $expiration_time ) ) {
            return;
        }
        if ( intval( $expiration_time ) < 1 ) {
            return;
        }
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            return;
        }
        $expiration_value = time() + $expiration_time * 60;
        $service = new WBK_Service($booking->get_service());
        if ( $service != false ) {
            if ( $service->get_price() == 0 || $booking->get_price() == 0 ) {
                $expiration_value = 0;
            }
        }
        return $wpdb->update(
            get_option( "wbk_db_prefix", "" ) . "wbk_appointments",
            [
                "expiration_time" => $expiration_value,
            ],
            [
                "id" => $booking_id,
            ],
            ["%d"],
            ["%d"]
        );
    }

    static function auto_cancel_bookings() {
        global $wpdb;
        $time = time();
        if ( get_option( "wbk_appointments_delete_not_paid_mode", "disabled" ) != "disabled" ) {
            $delete_rule = get_option( "wbk_appointments_delete_payment_started", "skip" );
            $sql = $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where (status <> 'cancelled') and (amount_paid=0 OR amount_paid IS NULL) and ( created_on > 1745840192) and ( ( payment_method <> 'Pay on arrival' and payment_method <> 'Bank transfer' ) or payment_method IS NULL ) and expiration_time <> 0 and expiration_time < %d and (paid_with_coupon <> 'yes' OR paid_with_coupon IS NULL)", $time );
            $ids = $wpdb->get_col( $sql );
            foreach ( $ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                $booking->set( "status", "cancelled" );
                $booking->set( "canceled_by", "auto" );
                $booking->save();
                $bf = new WBK_Booking_Factory();
                $bf->destroy( $booking_id, "auto", false );
            }
        }
        if ( WBK_Feature_Gate::have_required_plan( "premium", "only_old_users" ) ) {
            $pending_expiration = get_option( "wbk_appointments_expiration_time_pending", 0 );
        } else {
            $pending_expiration = 0;
        }
        if ( WBK_Validator::check_integer( $pending_expiration, 1, 500000 ) ) {
            $old_point = time() - $pending_expiration * 60;
            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_appointments where ( status='pending' ) and created_on  < %d", $old_point ) );
            foreach ( $ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                $booking->set( "status", "cancelled" );
                $booking->set( "canceled_by", "auto" );
                $booking->save();
                $bf = new WBK_Booking_Factory();
                $bf->destroy( $booking_id, "auto", false );
            }
        }
        if ( get_option( "wbk_gdrp", "disabled" ) == "enabled" && WBK_Feature_Gate::have_required_plan( "standard", "only_old_users" ) ) {
            $domain = parse_url( home_url(), PHP_URL_HOST );
            $table_name = get_option( "wbk_db_prefix", "" ) . "wbk_appointments";
            // Prepare the SQL
            $sql = "UPDATE {$table_name}\n                    SET name = %s,\n                        email = %s,\n                        phone = %s\n                    WHERE end < %d";
            // Prepare the values
            $name = "n/a";
            $email = "gdpr-compliant@" . $domain;
            $phone = "000-000-000";
            // Execute the query safely
            global $wpdb;
            $wpdb->query( $wpdb->prepare(
                $sql,
                $name,
                $email,
                $phone,
                time()
            ) );
            $sql = "DELETE FROM " . get_option( "wbk_db_prefix", "" ) . "wbk_cancelled_appointments WHERE time < %d";
            $wpdb->query( $wpdb->prepare( $sql, $time ) );
        }
    }

    static function backend_customer_name_processing( $booking_id, $customer_name ) {
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            return $customer_name;
        }
        $service = new WBK_Service($booking->get_service());
        if ( !$service->is_loaded() ) {
            return $customer_name;
        }
        $template = get_option( "wbk_customer_name_output", "#name" );
        $result = str_replace( "#name", $customer_name, $template );
        $result = WBK_Placeholder_Processor::process( $result, [$booking_id] );
        $field_parts = explode( "#field_", $result );
        foreach ( $field_parts as $part ) {
            $to_replace = "#field_" . $part;
            $result = str_replace( $to_replace, "", $result );
        }
        return $result;
    }

    static function convert_date_format_for_picker() {
        $format = WBK_Format_Utils::get_date_format();
        $format = str_replace( "d", "dd", $format );
        $format = str_replace( "j", "d", $format );
        $format = str_replace( "l", "dddd", $format );
        $format = str_replace( "D", "ddd", $format );
        $format = str_replace( "m", "mm", $format );
        $format = str_replace( "n", "m", $format );
        $format = str_replace( "F", "mmmm", $format );
        $format = str_replace( "M", "mmm", $format );
        $format = str_replace( "y", "yy", $format );
        $format = str_replace( "Y", "yyyy", $format );
        $format = str_replace( "S", "", $format );
        $format = str_replace( "s", "", $format );
        return $format;
    }

    public static function group_bookings_by_email( $booking_ids ) {
        $result = [];
        foreach ( $booking_ids as $booking_id ) {
            $booking = new WBK_Booking($booking_id);
            if ( !$booking->is_loaded() ) {
                return;
            }
            $result[$booking->get( "email" )][] = $booking_id;
        }
        return $result;
    }

    public static function get_notification_types() {
        $pro_version_suffix = "";
        if ( !WBK_Feature_Gate::have_required_plan( "start", "only_old_users" ) ) {
            $pro_version_suffix = " (" . WBK_Feature_Gate::get_plan_limit_message( "Start" ) . ")";
        }
        $notification_types = [
            "booking_created_by_admin"      => __( "Booking is made by admin", "webba-booking-lite" ),
            "booking_created_by_customer"   => __( "Booking is made by customer", "webba-booking-lite" ),
            "booking_approved"              => __( 'Booking status changed to "Approved"', "webba-booking-lite" ),
            "booking_cancelled_by_admin"    => __( "Booking cancelled by admin", "webba-booking-lite" ),
            "booking_cancelled_by_customer" => __( "Booking cancelled by customer", "webba-booking-lite" ),
            "booking_cancelled_auto"        => __( "Booking cancelled automatically", "webba-booking-lite" ),
            "booking_updated_by_admin"      => __( "Booking updated by admin", "webba-booking-lite" ),
            "booking_updated_by_customer"   => __( "Booking updated by customer", "webba-booking-lite" ),
            "booking_paid"                  => __( "Booking is paid", "webba-booking-lite" ),
            "admin_reminder"                => __( "Booking reminder to admin" . $pro_version_suffix, "webba-booking-lite" ),
            "customer_reminder"             => __( "Booking reminder to customer" . $pro_version_suffix, "webba-booking-lite" ),
            "user_registered"               => __( "New user is created", "webba-booking-lite" ),
            "booking_finished"              => __( "Booking is finished", "webba-booking-lite" ),
            "gift_card_purchased"           => __( "Gift card is purchased", "webba-booking-lite" ),
            "gift_card_sent"                => __( "Gift card is sent", "webba-booking-lite" ),
            "package_purchased"             => __( "Package is purchased", "webba-booking-lite" ),
            "package_granted"               => __( "Package is granted", "webba-booking-lite" ),
            "package_low_balance"           => __( "Package low balance", "webba-booking-lite" ),
            "package_expiring"              => __( "Package expiring soon", "webba-booking-lite" ),
            "package_expired"               => __( "Package expired", "webba-booking-lite" ),
            "package_credits_restored"      => __( "Package credits restored", "webba-booking-lite" ),
            "slot_wait_list_available"      => __( "Wait list: time slot became available", "webba-booking-lite" ),
        ];
        return $notification_types;
    }

    /**
     * Package products for admin select fields.
     *
     * @return array<int,string>
     */
    public static function get_package_product_options() {
        global $wpdb;
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_package_products";
        $query = $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $table ) );
        if ( $wpdb->get_var( $query ) !== $table ) {
            return [];
        }
        $rows = $wpdb->get_results( "SELECT id, name FROM {$table} ORDER BY name ASC", ARRAY_A );
        $result = [];
        if ( !is_array( $rows ) ) {
            return $result;
        }
        foreach ( $rows as $row ) {
            $result[absint( $row["id"] )] = (string) $row["name"];
        }
        return $result;
    }

    /**
     * Get all WooCommerce products
     *
     * @return array
     */
    public static function get_woocommerce_products() : array {
        $products = [];
        $products_query = new WP_Query([
            "post_type"      => "product",
            "posts_per_page" => -1,
        ]);
        foreach ( $products_query->posts as $product ) {
            $products[$product->ID] = $product->post_title;
        }
        return $products;
    }

    /**
     * @param int|string $date
     * @param int        $unit_id
     * @param int        $buffer_before_days Days the unit stays unavailable before each booking start.
     * @param int        $buffer_after_days  Days the unit stays unavailable after each booking end.
     * @param int|null   $location_id        When set, only appointments at this location (per-unit location pools).
     */
    public static function get_bookings_by_date_unit(
        $date,
        $unit_id,
        $buffer_before_days = 0,
        $buffer_after_days = 0,
        $location_id = null
    ) {
        global $wpdb;
        $day = $date;
        if ( !is_int( $day ) ) {
            $day = strtotime( (string) $day );
        }
        if ( $day === false ) {
            return [];
        }
        $day_start = $day;
        $day_end = $day_start + DAY_IN_SECONDS;
        $table = get_option( "wbk_db_prefix", "" ) . "wbk_appointments";
        $buffer_before_sec = max( 0, (int) $buffer_before_days ) * DAY_IN_SECONDS;
        $buffer_after_sec = max( 0, (int) $buffer_after_days ) * DAY_IN_SECONDS;
        // `day` on appointments is the start date only; long unit stays use duration/`end` for
        // the full span. Count any active booking whose interval overlaps this calendar day.
        // Buffers extend the blocked range (e.g. day before/after the stay counts as occupied).
        $location_part = "";
        if ( $location_id !== null && $location_id !== "" && (int) $location_id > 0 ) {
            $location_part = " AND location_id = %d";
        }
        $sql = "SELECT id FROM " . $table . " WHERE unit_id = %d AND " . self::get_not_canclled_sql() . " AND time - %d < %d AND COALESCE(`end`, time + duration * 60) + %d > %d" . $location_part;
        $args = [
            (int) $unit_id,
            $buffer_before_sec,
            $day_end,
            $buffer_after_sec,
            $day_start
        ];
        if ( $location_part !== "" ) {
            $args[] = (int) $location_id;
        }
        return $wpdb->get_results( $wpdb->prepare( $sql, ...$args ), ARRAY_A );
    }

}
