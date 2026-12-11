# Webba Booking hooks API — summary

This document summarizes the public WordPress actions and filters available after the **prefix unification** and the **extension-point expansion**.

Related docs:

- [`hook-prefix-migration.md`](./hook-prefix-migration.md) — old → new name map and BC dual-fire
- [`suggested-hooks.md`](./suggested-hooks.md) — original recommendations that drove this work

**Convention:** public hooks use `wbk_`. Admin data-layer hooks use `wbkdata_` (unchanged, not listed in full here).

**Count:** ~277 unique `wbk_*` tags are fired via `do_action` / `apply_filters` in plugin code (excluding Freemius/vendor/deprecated).

---

## What shipped

### 1. Prefix unification (already done)

Inconsistent public tags were normalized to `wbk_`. Deprecated aliases still fire for BC (see migration doc).

### 2. Extended existing hooks

| Hook | Extension |
|------|-----------|
| `wbk_after_bookings_added` | 2nd arg `$event` (`on_booking` \| `on_manual_booking`) |
| `wbk_options_saved` | AJAX path now also passes `($section, $options)` |
| `wbkdata_on_after_item_updated` | 4th arg `$valid_fields` |
| `wbk_get_time_slots_by_day` | Extra args: `$options`, `$staff_member_id`, `$current_booking` |
| `wbk_check_holiday` | Extra args: `$day`, `$service_id` |
| `wbk_gg_calendar_event_title` / `_description` | Also applied on connected-calendar prepare path |

### 3. Hardening

- Admin `appointments_status_change` for bookings now goes through `WBK_Model_Utils::set_booking_status()` so `wbk_booking_status_changed` (and arrived/noshow hooks) fire reliably.
- Zapier listens on `wbk_after_bookings_added` with 2 accepted args.

---

## Hook map by domain

### Booking lifecycle

| Hook | Type | Role |
|------|------|------|
| `wbk_can_create_booking` | filter | Gate create (`true` \| `WP_Error` \| false) |
| `wbk_booking_data_before_save` | filter | Mutate data before persist (all create paths) |
| `wbk_booking_created` | action | After insert in factory |
| `wbk_before_booking_added` | filter | REST mutate (legacy path; dual with deprecated unprefixed) |
| `wbk_booking_added` | action | After REST create row |
| `wbk_before_bookings_post_production` | action | Before emails/calendars/pricing side effects |
| `wbk_booking_amount_set` | action | After amount assigned in post-production |
| `wbk_after_bookings_added` | action | End of post-production (`$booking_ids`, `$event`) |
| `wbk_can_cancel_booking` | filter | Gate cancel/destroy |
| `wbk_before_cancel_booking` | action | Before cancel |
| `wbk_after_cancel_booking` | action | After soft cancel |
| `wbk_before_force_delete_booking` | action | Before hard delete |
| `wbk_booking_force_deleted` | action | After hard delete |
| `wbk_booking_cancelled` | action | Unified soft\|force end signal |
| `wbk_before_booking_approved` | filter | Skip individual approve in batch |
| `wbk_booking_approved` | action | After approve |
| `wbk_before_booking_status_changed` | filter | Mutate/block status before DB write |
| `wbk_booking_status_changed` | action | After status write |
| `wbk_booking_arrived` / `wbk_booking_noshow` | action | First-class status events |
| `wbk_before_booking_updated` | action | Start of factory `update()` |
| `wbk_booking_updated` | action | After admin update path |
| `wbk_before_booking_rescheduled` | filter | Gate reschedule |
| `wbk_booking_rescheduled` | action | After time change (`$actor`) |
| `wbk_before_set_as_paid` | action | Start of mark paid |
| `wbk_after_set_as_paid` | action | After mark paid |
| `wbk_payment_method_selected` | action | Arrival/bank chosen (unpaid edge) |
| `wbk_validate_slot_for_booking` | filter | Custom overbooking rules |
| `wbk_after_bookings_batch_cancelled` | action | Batch cancel complete |
| `wbk_after_bookings_batch_approved` | action | Batch approve complete |
| `wbk_after_multiple_bookings_created` | action | Admin multi-slot create |

### Pricing & payments

| Hook | Type | Role |
|------|------|------|
| `wbk_after_pricing_rule_applied` | filter | Per-booking price after rules |
| `wbk_single_booking_price` | filter | Full `{price, details, to_pay}` result |
| `wbk_deposit_amount` | filter | Deposit override |
| `wbk_pricing_rule_should_apply` / `wbk_pricing_rule_amount` | filter | Rule gating / delta |
| `wbk_after_subtotal_calculated` | filter | Cart/order subtotal |
| `wbk_tax_rate` / `wbk_tax_amount` | filter | Tax |
| `wbk_service_fees` | filter | Fees tuple |
| `wbk_item_to_pay` | filter | Per-line to_pay |
| `wbk_payment_items` / `wbk_unit_payment_items` | filter | Full payment DTO |
| `wbk_extra_unit_price` / `wbk_ordered_extras_lines` / `wbk_after_ordered_extras_applied` | filter | Extras quote |
| `wbk_allowed_extra_ids` | filter | Allowed extras for service/unit |
| `wbk_check_coupon` | filter | Coupon SQL |
| `wbk_check_coupon_result` / `wbk_check_gift_card_result` / `wbk_check_coupon_or_gift_card` | filter | Validation outcomes |
| `wbk_before_coupon_used` / `wbk_after_coupon_used` | action | Coupon consume |
| `wbk_available_payment_methods` / `wbk_all_payment_methods` | filter | Method catalogs |
| `wbk_payment_methods_list` | filter | REST SPA method list |
| `wbk_after_process_payment_method` | filter | Shape init-payment response |
| `wbk_payment_failed` | action | Unified gateway fail |
| `wbk_payment_success_rest_response` / `wbk_payment_error_rest_response` | filter | Execute-payment REST bodies |
| `wbk_stripe_settings` / `wbk_stripe_payment_intent_params` / `wbk_after_stripe_charge` | filter/action | Stripe |
| `wbk_stripe_delayed_charge_at` / `wbk_before_stripe_delayed_charge` / `wbk_after_stripe_delayed_paid` / `wbk_stripe_delayed_charge_failed` | filter/action | Delayed Stripe |
| `wbk_paypal_settings` / `wbk_after_paypal_execute` | filter/action | PayPal |
| `wbk_square_settings` / `wbk_after_square_charge` | filter/action | Square |
| `wbk_mollie_settings` / `wbk_mollie_payment_payload` / `wbk_after_mollie_paid` | filter/action | Mollie |
| `wbk_woocommerce_cart_item_data` / `wbk_woocommerce_cart_line_price` / `wbk_woocommerce_order_refunded` / `wbk_refund_booking_state` | filter/action | Woo |

### Emails, SMS, push, placeholders

| Hook | Type | Role |
|------|------|------|
| `wbk_should_send_email` | filter | Skip booking emails |
| `wbk_email_templates` / `wbk_email_recipients` / `wbk_email_recipient_addresses` | filter | Who gets mail |
| `wbk_email_subject` / `wbk_email_message` | filter | Content (post-placeholders) |
| `wbk_email_attachments` | filter | All triggers (paid still has dedicated filter) |
| `wbk_payment_notification_attachments` | filter | Paid customer/group attachments |
| `wbk_email_from` / `wbk_email_headers` | filter | Envelope |
| `wbk_email_queue_item` / `wbk_email_queue` | filter | Queue mutate/drop |
| `wbk_before_wp_mail` / `wbk_after_email_sent` / `wbk_email_send_failed` | action | Send lifecycle |
| Gift/package email `wbk_should_send_*`, subject/message/recipients/attachments, after-sent | filter/action | Non-booking mail |
| `wbk_should_send_sms` / `wbk_sms_message` / `wbk_sms_to` / `wbk_sms_from` + before/after/failed | filter/action | SMS |
| `wbk_should_send_push` / title/body/payload/subscriptions + before/after | filter/action | Push |
| `wbk_process_placeholders` / `wbk_placeholder_value` / site/package/gift placeholders / agenda/order HTML | filter | Tokens |

### Availability & schedule

| Hook | Type | Role |
|------|------|------|
| `wbk_get_time_slots_by_day` | filter | Generated slots (+ options/staff/current booking) |
| `wbk_frontend_time_slots` / `wbk_backend_time_slots` | filter | REST slot payloads |
| `wbk_available_at_time` | filter | Free places at slot |
| `wbk_include_time_slot` | filter | Drop slot mid-generation |
| `wbk_is_working_day` / `wbk_day_status` | filter | Day open/status |
| `wbk_business_hours_intervals` | filter | Final BH windows |
| `wbk_slot_generation_options` / `wbk_night_hours` / `wbk_allow_ongoing_time_slot` | filter | Generation knobs |
| `wbk_locked_days` / `wbk_unlocked_days` / `wbk_locked_time_slots` | filter | Lock overlays |
| `wbk_appointments_for_schedule` | filter | Occupancy input |
| `wbk_connected_calendar_breakers` / `wbk_ext_calendar_breakers` | filter | External blockers |
| `wbk_connected_services` / `wbk_connected_quantity` | filter | Connected capacity |
| `wbk_service_duration` / `_step` / `_interval_between` / `_prepare_time` / `_min_quantity` / `_quantity` / `_max_quantity` / `_business_hours` / `_availability_range` | filter | Service timing/capacity |
| `wbk_max_advance_booking` | filter | Days-in-advance |
| `wbk_check_date_availability` / `wbk_service_availability_dates` / `wbk_frontend_available_dates` | filter | Date calendars |
| `wbk_staff_member_ids_by_service` | filter | Staff assignment |
| `wbk_check_holiday` | filter | Holidays (`$day`, `$service_id`) |

### Calendars & ICS

| Hook | Type | Role |
|------|------|------|
| `wbk_calendar_event_data` | filter | Shared event DTO (all providers via prepare) |
| `wbk_calendar_event_location` / `wbk_calendar_event_attendees` | filter | Location / attendees |
| `wbk_before_calendar_event_create` / `_update` / `_delete` | filter | Mutate/abort CRUD |
| `wbk_after_calendar_event_created` / `_updated` / `_deleted` | action | After CRUD |
| `wbk_gg_credentials` / title / description | filter | Google OAuth + templates |
| `wbk_ical_event_title` / `_description` / `wbk_ical_event` / `wbk_ical_content` / `wbk_ical_organizer` | filter | ICS |

### Gift cards & packages & waitlist

| Hook | Type | Role |
|------|------|------|
| Gift: balance, before_redeem, redeemed, applicable_services, validate/purchase payload, before_create, public_status, code_generated, created_from_payment | filter/action | Full GC lifecycle |
| Package: is_purchasable, can_purchase, validate_redemption, is_service_eligible, credits_for_quantity, held/hold_released/consumed/restored, cancel_should_restore, applied_to_bookings, public_data, products/user payloads, created | filter/action | Package lifecycle |
| Waitlist: enabled, before_subscribe/subscribed, before_unsubscribe/unsubscribed, before_notify/notified/notify_email, free_places, max_per_slot/email | filter/action | Waitlist |

### Frontend / REST / dashboard

| Hook | Type | Role |
|------|------|------|
| `wbk_rest_preset` / `wbk_frontend_preset` | filter | SPA bootstrap |
| `wbk_frontend_services` / `_service_data` / `_categories` / `_locations` / `_staff_members` / `_units` / `_extras` | filter | Catalog DTOs |
| `wbk_frontend_form_fields` / `wbk_form_default_fields` | filter | Form schema |
| `wbk_shortcode_atts` | filter | Shortcode attributes |
| `wbk_calculate_amounts` | filter | Quote REST |
| `wbk_extra_price` | filter | Extra price getter |
| `wbk_user_bookings_payload` / `wbk_booking_dashboard_data` | filter | Dashboard list/DTO |
| `wbk_dashboard_can_cancel` / `wbk_dashboard_can_reschedule` | filter | Customer gates |
| `wbk_options_rest_data` / `wbk_options_values_before_save` | filter | Settings SPA |
| `wbk_template_file` | filter | PHP template path |

### Admin / Zapier / assistance / gates / reset

| Hook | Type | Role |
|------|------|------|
| `wbk_admin_submenu_pages` | filter | Register extra admin pages |
| `wbk_root_menu_title` / `wbk_settings_fields` / `wbk_options_after` / `wbk_options_text_field` | filter/action | Admin UI |
| `wbk_have_required_plan` / `wbk_plan_map` | filter | Feature gate |
| `wbk_zapier_payload` / `_should_enqueue` / `_event_types` / `_delivered` | filter/action | Zapier |
| `wbk_assistance_payload` / `_before_apply` / `_actions` / `_after_apply` / entity snapshot filters | filter/action | Assistance |
| `wbk_connect_request_args` / `wbk_assistance_connect_api_url` | filter | Connect HTTP |
| `wbk_reset_all_data_before` / `_after` / `_allowed` / `_table_cleared` | action/filter | Reset |

---

## Intentionally skipped / partial

| Item | Reason |
|------|--------|
| `wbk_rest_permission` | No shared permission helper (~35 inline `manage_options` checks). Add later via a helper refactor. |
| `wbk_calendar_event_color` | No color field on service/booking payloads today. |
| iCloud create/update/delete hooks | iCloud export path does not use the Google/Outlook API CRUD methods; it still gets `wbk_calendar_event_data` / location via prepare. |
| Some Stripe/PayPal gift-card/package error REST filters | Booking success paths hooked; not every gift/package error branch. |
| Tier 3 niche (partial-booked lock, mailer transport, ICS filename, dashboard menu items, etc.) | Optional; add when an add-on needs them. |
| Dead `wbk_payment_method_init` | Still registered by gateways historically; new list/process hooks replace it. Prefer `wbk_payment_methods_list` + `wbk_after_process_payment_method`. |

---

## Quick usage examples

```php
// Abort booking create
add_filter( 'wbk_can_create_booking', function( $allowed, $data ) {
    if ( empty( $data['phone'] ) ) {
        return new WP_Error( 'phone_required', 'Phone is required' );
    }
    return $allowed;
}, 10, 2 );

// Adjust final payment DTO
add_filter( 'wbk_payment_items', function( $data, $booking_ids ) {
    $data['to_pay'] = round( (float) $data['to_pay'] * 0.9, 2 );
    return $data;
}, 10, 2 );

// Suppress emails for a trigger
add_filter( 'wbk_should_send_email', function( $send, $bookings, $trigger ) {
    return $trigger === 'booking_created' ? false : $send;
}, 10, 3 );

// After bookings fully created (know frontend vs admin)
add_action( 'wbk_after_bookings_added', function( $booking_ids, $event ) {
    // $event: on_booking | on_manual_booking
}, 10, 2 );
```

---

## Deprecations still dual-fired

See [`hook-prefix-migration.md`](./hook-prefix-migration.md). Old tags remain until a future major release. Do **not** hook both old and new names or callbacks will run twice.

---

## Maintenance notes

1. Prefer factory-level hooks (`wbk_booking_created`, `wbk_booking_data_before_save`) over REST-only ones for integrations that must cover admin/batch.
2. When adding new irreversible flows, pair `before` + `after` and keep `wbk_` prefix.
3. When extending arity, append new args (never reorder) so existing listeners stay BC.
4. `wbkdata_*` remains the extension surface for admin CRUD tables.
