<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
function wbk_woocommerce_checkout_process() {
    $cart = WC()->cart;
    if ( !$cart->is_empty() ) {
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( isset( $cart_item['wbk_appointment_ids'] ) ) {
                $booking_ids = explode( ',', $cart_item['wbk_appointment_ids'] );
                foreach ( $booking_ids as $booking_id ) {
                    $booking = new WBK_Booking($booking_id);
                    if ( !$booking->is_loaded() ) {
                        wc_add_notice( __( 'Your booking has already been canceled due to non-payment within the required timeframe.', 'webba-booking-lite' ), 'error' );
                    }
                }
            }
        }
    }
}

function wbk_woocommerce_checkout_fields(  $fields  ) {
    if ( get_option( 'wbk_woo_prefil_fields', '' ) != 'true' ) {
        return $fields;
    }
    if ( !session_id() ) {
        session_start();
    }
    if ( isset( $_SESSION['wbk_name'] ) ) {
        $fields['billing']['billing_first_name']['default'] = $_SESSION['wbk_name'];
    }
    if ( isset( $_SESSION['wbk_last_name'] ) ) {
        $fields['billing']['billing_last_name']['default'] = $_SESSION['wbk_last_name'];
    }
    if ( isset( $_SESSION['wbk_email'] ) ) {
        $fields['billing']['billing_email']['default'] = $_SESSION['wbk_email'];
    }
    if ( isset( $_SESSION['wbk_email'] ) ) {
        $fields['billing']['billing_phone']['default'] = $_SESSION['wbk_phone'];
    }
    return $fields;
}

function wbK_woocommerce_coupon_is_valid(  $value, $coupon, $discounts  ) {
    foreach ( $discounts->get_items() as $item ) {
        if ( isset( $item->object['wbk_appointment_ids'] ) ) {
            $booking_ids = explode( ',', $item->object['wbk_appointment_ids'] );
            foreach ( $booking_ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                if ( !$booking->is_loaded() ) {
                    continue;
                }
                if ( !WBK_Validator::check_Coupon( $coupon->get_code(), [$booking->get_service()] ) ) {
                    $value = false;
                }
            }
        }
    }
    return $value;
}

/**
 * Booking state applied when a WooCommerce payment is cleared (refund, cancel or item removal).
 *
 * @param WBK_Booking $booking  Booking object.
 * @param string      $status   Default status to apply.
 * @param string      $context  deleted_item, or the WooCommerce order action name.
 * @param int         $order_id WooCommerce order ID (0 if unknown).
 * @return array{status:string,payment_method:string,payment_id:string}
 */
function wbk_get_refund_booking_state(
    $booking,
    $status,
    $context,
    $order_id = 0
) {
    $default_state = [
        'status'         => $status,
        'payment_method' => '',
        'payment_id'     => '',
    ];
    /**
     * Filters the booking state applied when a WooCommerce payment is cleared.
     *
     * @param array       $state    Keys: status, payment_method, payment_id.
     * @param WBK_Booking $booking  Booking object.
     * @param string      $context  deleted_item, or the WooCommerce order action name.
     * @param int         $order_id WooCommerce order ID (0 if unknown).
     */
    $state = apply_filters(
        'wbk_refund_booking_state',
        $default_state,
        $booking,
        $context,
        $order_id
    );
    if ( !is_array( $state ) ) {
        return $default_state;
    }
    return array_merge( $default_state, $state );
}

function wbk_delete_order_item(  $item_id  ) {
    $order_item = new WC_Order_Item_Product($item_id);
    $item_meta = wc_get_order_item_meta( $item_id, 'IDs', true );
    if ( $item_meta == '' ) {
        return;
    }
    $booking_ids = explode( ',', $item_meta );
    foreach ( $booking_ids as $booking_id ) {
        $booking = new WBK_Booking($booking_ids);
        if ( $order_item->get_product_id() == $booking->get_woo_product() ) {
            if ( $booking->get_woo_product() == 0 ) {
                return;
            }
            if ( get_option( 'wbk_appointments_default_status', 'approved' ) == 'approved' ) {
                $status = 'approved';
            } else {
                $status = 'pending';
            }
            foreach ( $booking_ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                if ( !$booking->is_loaded() ) {
                    continue;
                }
                $state = wbk_get_refund_booking_state( $booking, $status, 'deleted_item' );
                $booking->set( 'status', $state['status'] );
                $booking->set( 'payment_method', $state['payment_method'] );
                $booking->set( 'payment_id', $state['payment_id'] );
                $booking->save();
            }
        }
    }
}

function wbk_order_cancelled_refunded(  $order_id  ) {
    $order = new WC_Order($order_id);
    $booking_ids = [];
    foreach ( $order->get_items() as $item_id => $item ) {
        if ( in_array( $item->get_product_id(), wbk_woocommerce_get_product_ids() ) ) {
            $booking_ids_this = explode( ',', wc_get_order_item_meta( $item_id, 'IDs', true ) );
            if ( is_array( $booking_ids_this ) ) {
                $booking_ids = array_merge( $booking_ids, $booking_ids_this );
            }
        }
    }
    if ( get_option( 'wbk_appointments_default_status', 'approved' ) == 'approved' ) {
        $status = 'approved';
    } else {
        $status = 'pending';
    }
    foreach ( $booking_ids as $booking_id ) {
        $booking = new WBK_Booking($booking_id);
        if ( !$booking->is_loaded() ) {
            continue;
        }
        $state = wbk_get_refund_booking_state(
            $booking,
            $status,
            ( current_action() ? current_action() : 'woocommerce_order_status_refunded' ),
            $order_id
        );
        $booking->set( 'status', $state['status'] );
        $booking->set( 'payment_method', $state['payment_method'] );
        $booking->set( 'payment_id', $state['payment_id'] );
        $booking->save();
    }
    /**
     * Fires after bookings of a refunded or cancelled WooCommerce order have been reset.
     *
     * @param int    $order_id    WooCommerce order ID.
     * @param array  $booking_ids Booking IDs affected.
     * @param string $status      Default status applied to bookings.
     * @param string $action      WooCommerce action that triggered the handler.
     */
    do_action(
        'wbk_woocommerce_order_refunded',
        $order_id,
        $booking_ids,
        $status,
        current_action()
    );
}

function wbk_display_booking_data_text_cart(  $item_data, $cart_item  ) {
    date_default_timezone_set( get_option( 'wbk_timezone', 'UTC' ) );
    if ( !empty( $cart_item['wbk_package_data'] ) && is_array( $cart_item['wbk_package_data'] ) ) {
        $package = $cart_item['wbk_package_data'];
        $item_data[] = [
            'key'     => __( 'Visit package', 'webba-booking-lite' ),
            'value'   => sanitize_text_field( $package['name'] ?? '' ),
            'display' => '',
        ];
        date_default_timezone_set( 'UTC' );
        return $item_data;
    }
    if ( !empty( $cart_item['wbk_gift_card_data'] ) && is_array( $cart_item['wbk_gift_card_data'] ) ) {
        $gc = $cart_item['wbk_gift_card_data'];
        $item_data[] = [
            'key'     => __( 'Gift card', 'webba-booking-lite' ),
            'value'   => sprintf( 
                /* translators: 1: recipient name, 2: amount */
                __( 'For %1$s', 'webba-booking-lite' ),
                sanitize_text_field( $gc['recipient_name'] ?? '' )
             ),
            'display' => '',
        ];
        date_default_timezone_set( 'UTC' );
        return $item_data;
    }
    if ( empty( $cart_item['wbk_appointment_ids'] ) ) {
        return $item_data;
    }
    $booking_ids = explode( ',', wc_clean( $cart_item['wbk_appointment_ids'] ) );
    if ( count( $booking_ids ) == 0 ) {
        return $item_data;
    }
    $first_booking = new WBK_Booking($booking_ids[0]);
    if ( $first_booking->is_loaded() && (int) $first_booking->get( 'unit_id' ) > 0 ) {
        $payment_details = WBK_Price_Processor::get_unit_payment_items_post_booked( $booking_ids );
    } else {
        $payment_details = WBK_Price_Processor::get_payment_items_post_booked( $booking_ids );
    }
    if ( !is_array( $payment_details ) ) {
        return $item_data;
    }
    if ( !is_array( $payment_details['item_names'] ) ) {
        return $item_data;
    }
    $booking_order_text = get_option( 'wbk_woo_cart_title', '' );
    if ( $booking_order_text != '' ) {
        $order_text = WBK_Placeholder_Processor::process_placeholders( $booking_order_text, $booking_ids );
    } else {
        $order_text = implode( ',', $payment_details['item_names'] );
    }
    $order_text = ( $payment_details['item_names'] ? implode( ',', $payment_details['item_names'] ) : '' );
    $meta_key = wbk_get_translation_string( 'wbk_product_meta_key', 'wbk_product_meta_key', 'Appointments' );
    $item_data[] = [
        'key'     => $meta_key,
        'value'   => $order_text,
        'display' => '',
    ];
    date_default_timezone_set( 'UTC' );
    return $item_data;
}

function wbk_calculate_booking_product_price(  $cart_object  ) {
    if ( !WC()->session->__isset( 'reload_checkout' ) ) {
        foreach ( $cart_object->cart_contents as $key => $value ) {
            if ( !empty( $value['wbk_package_data'] ) && is_array( $value['wbk_package_data'] ) ) {
                $price = floatval( $value['wbk_package_data']['amount'] ?? 0 );
                /**
                 * Filters the WooCommerce cart line price set by Webba Booking.
                 *
                 * @param float  $price         Line price.
                 * @param array  $cart_item     Cart item.
                 * @param string $cart_item_key Cart item key.
                 * @param string $context       booking, gift_card or package.
                 */
                $price = floatval( apply_filters(
                    'wbk_woocommerce_cart_line_price',
                    $price,
                    $value,
                    $key,
                    'package'
                ) );
                if ( $price > 0 ) {
                    $value['data']->set_price( $price );
                }
                continue;
            }
            if ( !empty( $value['wbk_gift_card_data'] ) && is_array( $value['wbk_gift_card_data'] ) ) {
                $price = floatval( $value['wbk_gift_card_data']['amount'] ?? 0 );
                $price = floatval( apply_filters(
                    'wbk_woocommerce_cart_line_price',
                    $price,
                    $value,
                    $key,
                    'gift_card'
                ) );
                if ( $price > 0 ) {
                    $value['data']->set_price( $price );
                }
                continue;
            }
            if ( !isset( $value['wbk_appointment_ids'] ) ) {
                continue;
            }
            $prod_id = $value['data']->get_id();
            $default_lang = apply_filters( 'wpml_default_language', null );
            $prod_id = apply_filters(
                'wpml_object_id',
                $prod_id,
                'product',
                false,
                $default_lang
            );
            if ( $value['wbk_appointment_ids'] === null && in_array( $value['product_id'], wbk_woocommerce_get_product_ids() ) ) {
                $cart_object->remove_cart_item( $key );
            }
            $booking_ids = explode( ',', $value['wbk_appointment_ids'] );
            foreach ( $booking_ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                if ( !$booking->is_loaded() ) {
                    continue;
                }
                if ( $prod_id == $booking->get_woo_product() ) {
                    $booking_ids_list = explode( ',', $value['wbk_booking_ids_list'] );
                    $session_key = 'wbk_cart_payment_details_' . implode( '_', $booking_ids_list );
                    $stored_payment_details = ( WC()->session && WC()->session->__isset( $session_key ) ? WC()->session->get( $session_key ) : null );
                    if ( $stored_payment_details !== null && is_array( $stored_payment_details ) ) {
                        $price = floatval( $stored_payment_details['woo_total'] ) / count( $booking_ids_list );
                    } else {
                        $first_list_booking = new WBK_Booking($booking_ids_list[0]);
                        if ( $first_list_booking->is_loaded() && (int) $first_list_booking->get( 'unit_id' ) > 0 ) {
                            $all_payment_details = WBK_Price_Processor::get_unit_payment_items_post_booked( $booking_ids_list );
                        } else {
                            $all_payment_details = WBK_Price_Processor::get_payment_items_post_booked( $booking_ids_list );
                        }
                        $payment_items = $all_payment_details['items'] ?? [];
                        $have_one_deposit_item = false;
                        if ( count( $payment_items ) > 0 ) {
                            foreach ( $payment_items as $payment_item ) {
                                if ( $payment_item['have_deposit'] ) {
                                    $have_one_deposit_item = true;
                                    break;
                                }
                            }
                        }
                        $single_booking = new WBK_Booking($booking_id);
                        if ( $single_booking->is_loaded() && (int) $single_booking->get( 'unit_id' ) > 0 ) {
                            $payment_details = WBK_Price_Processor::get_unit_payment_items_post_booked( [$booking_id] );
                        } else {
                            $payment_details = WBK_Price_Processor::get_payment_items_post_booked( [$booking_id] );
                        }
                        $price = $all_payment_details['woo_total'] / count( $booking_ids_list );
                    }
                    // disabled because of no purpose in this case
                    // if (
                    //     $have_one_deposit_item &&
                    //     isset($payment_details['items'][0]['have_deposit']) &&
                    //     !$payment_details['items'][0]['have_deposit']
                    // ) {
                    // $price -= $payment_details['service_fees'];
                    // }
                    $price = floatval( apply_filters(
                        'wbk_woocommerce_cart_line_price',
                        $price,
                        $value,
                        $key,
                        'booking'
                    ) );
                    if ( $price == 0 ) {
                        $cart_object->remove_cart_item( $key );
                    }
                    $value['data']->set_price( $price );
                }
            }
        }
    }
}

function wbk_add_booking_text_to_order_items(
    $item,
    $cart_item_key,
    $values,
    $order
) {
    if ( !empty( $values['wbk_package_data'] ) && is_array( $values['wbk_package_data'] ) ) {
        $package = $values['wbk_package_data'];
        $item->add_meta_data( __( 'Visit package', 'webba-booking-lite' ), sanitize_text_field( $package['name'] ?? '' ) );
        $item->add_meta_data( '_wbk_package_data', wp_json_encode( $package ) );
        return;
    }
    if ( !empty( $values['wbk_gift_card_data'] ) && is_array( $values['wbk_gift_card_data'] ) ) {
        $gc = $values['wbk_gift_card_data'];
        $item->add_meta_data( __( 'Gift card', 'webba-booking-lite' ), sprintf( __( 'For %s', 'webba-booking-lite' ), sanitize_text_field( $gc['recipient_name'] ?? '' ) ) );
        $item->add_meta_data( '_wbk_gift_card_data', wp_json_encode( $gc ) );
        return;
    }
    if ( empty( $values['wbk_appointment_ids'] ) ) {
        return;
    }
    if ( !isset( $values['wbk_appointment_ids'] ) ) {
        return;
    }
    date_default_timezone_set( get_option( 'wbk_timezone', 'UTC' ) );
    $booking_ids = explode( ',', wc_clean( $values['wbk_appointment_ids'] ) );
    $first_booking = ( count( $booking_ids ) > 0 ? new WBK_Booking($booking_ids[0]) : null );
    $is_unit_booking = $first_booking instanceof WBK_Booking && $first_booking->is_loaded() && (int) $first_booking->get( 'unit_id' ) > 0;
    if ( $is_unit_booking ) {
        $payment_details = WBK_Price_Processor::get_unit_payment_items_post_booked( $booking_ids );
    } else {
        $payment_details = WBK_Price_Processor::get_payment_items_post_booked( $booking_ids );
    }
    $booking_order_text = get_option( 'wbk_woo_cart_title', '' );
    if ( $booking_order_text != '' ) {
        $order_text = WBK_Placeholder_Processor::process_placeholders( $booking_order_text, $booking_ids );
    } else {
        $order_text = ( is_array( $payment_details ) && isset( $payment_details['item_names'] ) && is_array( $payment_details['item_names'] ) ? implode( ',', $payment_details['item_names'] ) : implode( ',', $booking_ids ) );
    }
    $meta_key = wbk_get_translation_string( 'wbk_product_meta_key', 'wbk_product_meta_key', 'Appointments' );
    $item->add_meta_data( $meta_key, $order_text );
    $item->add_meta_data( 'IDs', $values['wbk_appointment_ids'] );
    date_default_timezone_set( 'UTC' );
}

function wbk_woocommerce_payment_complete(  $order_id  ) {
    $default_value = ['complete_status', 'thankyou_message', 'complete_payment'];
    $complete_action = get_option( 'wbk_woo_complete_action', $default_value );
    if ( empty( $complete_action ) || !is_array( $complete_action ) ) {
        $complete_action = $default_value;
    }
    if ( !in_array( 'complete_payment', $complete_action ) ) {
        return;
    }
    wbk_complete_payment( $order_id );
}

function wbk_woocommerce_status_complete(  $order_id  ) {
    $default_value = ['complete_status', 'thankyou_message', 'complete_payment'];
    $complete_action = get_option( 'wbk_woo_complete_action', $default_value );
    if ( empty( $complete_action ) || !is_array( $complete_action ) ) {
        $complete_action = $default_value;
    }
    if ( !empty( $complete_action ) && is_array( $complete_action ) && !in_array( 'complete_status', $complete_action ) ) {
        return;
    }
    wbk_complete_payment( $order_id );
}

function wbk_woocommerce_thankyou(  $order_id  ) {
    $default_value = ['complete_status', 'thankyou_message', 'complete_payment'];
    $complete_action = get_option( 'wbk_woo_complete_action', $default_value );
    if ( empty( $complete_action ) || !is_array( $complete_action ) ) {
        $complete_action = $default_value;
    }
    if ( !is_array( $complete_action ) || !in_array( 'thankyou_message', $complete_action ) ) {
        return;
    }
    wbk_complete_payment( $order_id );
}

add_filter(
    'woocommerce_add_cart_item_data',
    function ( $cart_item_data, $product_id, $variation_id ) {
        // Force uniqueness every add — if this doesn't create a new line, something else is blocking it
        $cart_item_data['__force_unique'] = wp_generate_uuid4();
        return $cart_item_data;
    },
    100,
    3
);
add_action( 'init', 'wbk_init_woocommerce_cart_session', 1 );
function wbk_init_woocommerce_cart_session() {
    if ( function_exists( 'wc_load_cart' ) && null === WC()->cart ) {
        wc_load_cart();
    }
    if ( function_exists( 'WC' ) && WC()->session && !WC()->session->has_session() ) {
        // Create customer session cookie if missing (first interaction)
        WC()->session->set_customer_session_cookie( true );
    }
}

class WBK_WooCommerce {
    static function add_to_cart( $booking_ids, $payment_details = null ) {
        return json_encode( [
            'status'  => 0,
            'details' => __( 'Payment method not supported', 'webba-booking-lite' ),
        ] );
    }

    /**
     * Add a gift card purchase to the WooCommerce cart.
     * Gift card is created only after WooCommerce payment completes.
     *
     * @param array $gift_card_data Sanitized gift card payload.
     * @return string JSON { status, details }
     */
    static function add_gift_card_to_cart( $gift_card_data ) {
        return json_encode( [
            'status'  => 0,
            'details' => __( 'Payment method not supported', 'webba-booking-lite' ),
        ] );
    }

    /**
     * Add a visit package to the WooCommerce cart.
     * The customer package is created after WooCommerce payment completes.
     *
     * @param WBK_Package_Product $product Package being purchased.
     * @param int                 $user_id Buyer who will receive the package.
     * @return string JSON { status, details }
     */
    static function add_package_to_cart( $product, $user_id ) {
        return json_encode( [
            'status'  => 0,
            'details' => __( 'Payment method not supported', 'webba-booking-lite' ),
        ] );
    }

    public static function render_initial_form(
        $input,
        $payment_method,
        $booking_ids,
        $button_class
    ) {
        if ( $payment_method == 'woocommerce' ) {
            return $input .= WBK_Renderer::load_template( 'frontend/woocommerce_init', [$booking_ids, $button_class], false );
        }
        return $input;
    }

}

function wbk_woocommerce_coupon_options_usage_restriction(  $coupon_id, $coupon  ) {
    if ( !$coupon->is_type( ['percent'] ) ) {
        return;
    }
    $options = WBK_Model_Utils::get_services( true );
    wbk_woocommerce_wp_multi_select( [
        'id'      => 'webba_services',
        'name'    => 'webba_services[]',
        'label'   => __( 'Webba Booking services', 'webba-booking-lite' ),
        'options' => $options,
    ] );
    $options = WBK_Model_Utils::get_pricing_rules( true );
    wbk_woocommerce_wp_multi_select( [
        'id'      => 'webba_pricing_rules',
        'name'    => 'webba_pricing_rules[]',
        'label'   => __( 'Webba Booking pricing rules', 'webba-booking-lite' ),
        'options' => $options,
    ] );
}

function wbk_woocommerce_coupon_options_save(  $post_id  ) {
    $coupon = new WC_Coupon($post_id);
    if ( !$coupon->is_type( ['percent'] ) ) {
        return;
    }
    $ids = $_POST['webba_services'];
    $options = WBK_Model_Utils::get_services( true );
    $validated = [];
    foreach ( $ids as $id ) {
        if ( array_key_exists( $id, $options ) ) {
            $validated[] = $id;
        }
    }
    update_post_meta( $post_id, 'webba_services', $validated );
    $ids = $_POST['webba_pricing_rules'];
    $options = WBK_Model_Utils::get_pricing_rules( true );
    $validated = [];
    foreach ( $ids as $id ) {
        if ( array_key_exists( $id, $options ) ) {
            $validated[] = $id;
        }
    }
    update_post_meta( $post_id, 'webba_pricing_rules', $validated );
}

function wbk_woocommerce_wp_multi_select(  $field, $variation_id = 0  ) {
    global $thepostid, $post;
    if ( $variation_id == 0 ) {
        $the_id = ( empty( $thepostid ) ? $post->ID : $thepostid );
    } else {
        $the_id = $variation_id;
    }
    $field['class'] = ( isset( $field['class'] ) ? $field['class'] : 'select short' );
    $field['wrapper_class'] = ( isset( $field['wrapper_class'] ) ? $field['wrapper_class'] : '' );
    $field['name'] = ( isset( $field['name'] ) ? $field['name'] : $field['id'] );
    $meta_data = maybe_unserialize( get_post_meta( $the_id, $field['id'], true ) );
    $meta_data = ( $meta_data ? $meta_data : [] );
    $field['value'] = ( isset( $field['value'] ) ? $field['value'] : $meta_data );
    echo '<p class="form-field ' . esc_attr( $field['id'] ) . '_field ' . esc_attr( $field['wrapper_class'] ) . '"><label for="' . esc_attr( $field['id'] ) . '">' . wp_kses_post( $field['label'] ) . '</label><select id="' . esc_attr( $field['id'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="' . esc_attr( $field['class'] ) . '" multiple="multiple">';
    foreach ( $field['options'] as $key => $value ) {
        echo '<option value="' . esc_attr( $key ) . '" ' . (( in_array( $key, $field['value'] ) ? 'selected="selected"' : '' )) . '>' . esc_html( $value ) . '</option>';
    }
    echo '</select> ';
    if ( !empty( $field['description'] ) ) {
        if ( isset( $field['desc_tip'] ) && false !== $field['desc_tip'] ) {
            echo '<img class="help_tip" data-tip="' . esc_attr( $field['description'] ) . '" src="' . esc_url( WC()->plugin_url() ) . '/assets/images/help.png" height="16" width="16" />';
        } else {
            echo '<span class="description">' . wp_kses_post( $field['description'] ) . '</span>';
        }
    }
}

function wbk_woocommerce_get_product_ids() {
    $result = [];
    foreach ( WBK_Model_Utils::get_service_ids() as $service_id ) {
        $service = new WBK_Service($service_id);
        if ( $service->get_woo_product() != 0 ) {
            $result[] = $service->get_woo_product();
        }
    }
    foreach ( WBK_Model_Utils::get_unit_ids() as $unit_id ) {
        $unit = new WBK_Unit($unit_id);
        if ( $unit->get( 'woo_product' ) != 0 ) {
            $result[] = $unit->get( 'woo_product' );
        }
    }
    return $result;
}

function wbk_woocommerce_coupon_get_discount_amount(
    $discount_amount,
    $discounting_amount,
    $cart_item,
    $single,
    $coupon
) {
    if ( empty( $cart_item['wbk_appointment_ids'] ) ) {
        return $discount_amount;
    }
    $allowed_services = [];
    $allowed_pricing_rules = [];
    if ( is_array( $coupon->get_meta( 'webba_services' ) ) ) {
        $allowed_services = $coupon->get_meta( 'webba_services' );
    }
    if ( is_array( $coupon->get_meta( 'webba_pricing_rules' ) ) ) {
        $allowed_pricing_rules = $coupon->get_meta( 'webba_pricing_rules' );
    }
    if ( count( $allowed_services ) == 0 && count( $allowed_pricing_rules ) == 0 ) {
        return $discount_amount;
    }
    $coupon_amount = $coupon->get_amount();
    $booking_ids = explode( ',', wc_clean( $cart_item['wbk_appointment_ids'] ) );
    $overriden_discount_amount = 0;
    foreach ( $booking_ids as $booking_id ) {
        $booking = new WBK_Booking($booking_id);
        if ( $booking->get_amount_details() != '' ) {
            $amount_details = json_decode( $booking->get_amount_details(), true );
            if ( $amount_details == null || !is_array( $amount_details ) ) {
                continue;
            }
            foreach ( $amount_details as $item ) {
                switch ( $item['type'] ) {
                    case 'service_price':
                        if ( in_array( $booking->get_service(), $allowed_services ) ) {
                            $amount = $item['amount'] * $booking->get_quantity();
                            $overriden_discount_amount += $amount * ($coupon_amount / 100);
                        }
                        break;
                    case 'pricing_rule':
                        if ( in_array( $item['rule_id'], $allowed_pricing_rules ) ) {
                            if ( $item['amount'] < 0 ) {
                                break;
                            }
                            $amount = $item['amount'] * $booking->get_quantity();
                            $overriden_discount_amount += $amount * ($coupon_amount / 100);
                        }
                        break;
                }
            }
        }
    }
    return $overriden_discount_amount;
}

function wbk_complete_payment(  $order_id  ) {
    $order = wc_get_order( $order_id );
    if ( !$order ) {
        return;
    }
    // Create gift cards from paid WooCommerce order line items.
    foreach ( $order->get_items() as $item_id => $item ) {
        if ( !is_object( $item ) ) {
            continue;
        }
        $gc_raw = wc_get_order_item_meta( $item_id, '_wbk_gift_card_data', true );
        if ( empty( $gc_raw ) ) {
            continue;
        }
        $gc_data = ( is_string( $gc_raw ) ? json_decode( $gc_raw, true ) : $gc_raw );
        if ( !is_array( $gc_data ) || empty( $gc_data['amount'] ) ) {
            continue;
        }
        $payment_ref = 'woo_' . $order_id . '_' . $item_id;
        $created = WBK_Gift_Card::find_by_payment_id( $payment_ref );
        if ( $created ) {
            continue;
        }
        WBK_Gift_Card::create_from_paid_order( $gc_data, 'woocommerce', $payment_ref );
    }
    if ( class_exists( 'WBK_Package_Processor' ) && class_exists( 'WBK_Customer_Package' ) ) {
        foreach ( $order->get_items() as $item_id => $item ) {
            if ( !is_object( $item ) ) {
                continue;
            }
            $package_raw = wc_get_order_item_meta( $item_id, '_wbk_package_data', true );
            if ( empty( $package_raw ) ) {
                continue;
            }
            $package_data = ( is_string( $package_raw ) ? json_decode( $package_raw, true ) : $package_raw );
            if ( !is_array( $package_data ) || empty( $package_data['product_id'] ) || empty( $package_data['user_id'] ) ) {
                continue;
            }
            $payment_ref = 'woo_' . $order_id . '_' . $item_id;
            if ( WBK_Customer_Package::find_by_payment_ref( $payment_ref ) ) {
                continue;
            }
            WBK_Package_Processor::complete_purchase(
                absint( $package_data['product_id'] ),
                absint( $package_data['user_id'] ),
                'woocommerce',
                $payment_ref
            );
        }
    }
    $booking_ids = [];
    foreach ( $order->get_items() as $item_id => $item ) {
        if ( !is_object( $item ) ) {
            continue;
        }
        $item_ids_meta = wc_get_order_item_meta( $item_id, 'IDs', true );
        if ( is_string( $item_ids_meta ) && trim( $item_ids_meta ) !== '' ) {
            $booking_ids_this = explode( ',', $item_ids_meta );
            if ( is_array( $booking_ids_this ) ) {
                $booking_ids = array_merge( $booking_ids, $booking_ids_this );
            }
            continue;
        }
        // Fallback to legacy matching by known Webba products.
        if ( in_array( $item->get_product_id(), wbk_woocommerce_get_product_ids() ) ) {
            $booking_ids_this = explode( ',', wc_get_order_item_meta( $item_id, 'IDs', true ) );
            if ( is_array( $booking_ids_this ) ) {
                $booking_ids = array_merge( $booking_ids, $booking_ids_this );
            }
        }
    }
    $booking_ids = array_values( array_filter( array_unique( array_map( 'trim', $booking_ids ) ), function ( $id ) {
        return $id !== '' && is_numeric( $id );
    } ) );
    $update_status = get_option( 'wbk_woo_update_status', 'approved' );
    if ( count( $booking_ids ) > 0 ) {
        if ( $update_status != 'disabled' ) {
            foreach ( $booking_ids as $booking_id ) {
                $booking = new WBK_Booking($booking_id);
                if ( !$booking->is_loaded() ) {
                    continue;
                }
                $booking->set( 'status', $update_status );
                $booking->save();
            }
        }
        $first_booking = new WBK_Booking($booking_ids[0]);
        if ( $first_booking->is_loaded() && $first_booking->get( 'unit_id' ) > 0 ) {
            $payment_details = WBK_Price_Processor::get_unit_payment_items_post_booked( $booking_ids );
        } else {
            $payment_details = WBK_Price_Processor::get_payment_items_post_booked( $booking_ids );
        }
        $bf = new WBK_Booking_Factory();
        $bf->set_as_paid( $booking_ids, 'woocommerce', $payment_details['to_pay_total'] );
        do_action( 'wbk_woocommerce_order_placed', $booking_ids, $order_id );
    }
}
