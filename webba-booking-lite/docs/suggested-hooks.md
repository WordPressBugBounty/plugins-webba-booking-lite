# Suggested actions & filters

Recommendations from a full-codebase review of Webba Booking extension points. Existing hooks (including the recent `wbk_` prefix unification) are **not** repeated here.

**Status:** Tier 1 + Tier 2 (and most extend-list items) are **implemented**. See [`hooks-api-summary.md`](./hooks-api-summary.md) for the live API map. Tier 3 and a few noted skips remain optional.

**Convention:** all new public hooks use `wbk_`. Prefer extending an existing hook’s arity over inventing a parallel name.

**How to use this list:** implement **Tier 1** first. Tier 2 fills domain gaps for common add-ons. Tier 3 is optional / gateway-specific.

---

## Principles

1. Factory-level hooks beat REST-only hooks (admin schedule, batch create, WbkData must see them).
2. Pair `before` / `after` for irreversible operations (cancel, pay, redeem, calendar CRUD).
3. Prefer one rich payload filter (`wbk_payment_items`, `wbk_rest_preset`) over many tiny ones when the SPA consumes a DTO.
4. Do not add hooks that only wrap a single `get_option()` unless per-service override is a real need.
5. Fix status paths that bypass `set_booking_status` so `wbk_booking_status_changed` is reliable before adding more status hooks.

---

## Extend existing hooks (prefer this)

| Hook | Change | Why |
|------|--------|-----|
| `wbk_after_bookings_added` | Add `$event` (`on_booking` \| `on_manual_booking`) | Distinguish frontend vs admin creates |
| `wbk_options_saved` | Always pass `($section, $options)` | AJAX path currently fires with 0 args; REST already passes 2 |
| `wbkdata_on_after_item_updated` | Add `$valid_fields` (mirror before-update) | Listeners cannot see what changed |
| `wbk_get_time_slots_by_day` | Add `$options`, `$staff_member_id`, `$current_booking` | Staff / ignore-prep / backend modes need context |
| `wbk_check_holiday` | Add `$day`, `$service_id` | Bare bool cannot key off date |
| `wbk_frontend_time_slots` | Document that frontend often sets `filter_availability => false`, so `wbk_available_at_time` may not run | Avoid false expectations |
| `wbk_gg_calendar_event_title` / `_description` | Also apply in connected/Outlook/iCloud `prepare_event_data_from_booking()` | Same filters currently Google-only |

---

## Tier 1 — implement first (highest ROI)

Cross-cutting gaps that unblock most integrations (Zapier-class, CRM, memberships, custom gateways).

### Booking lifecycle

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_can_create_booking` | filter | `WBK_Booking_Factory::build_from_array` start | `$allowed` (bool\|WP_Error), `$data` | Abort create with reason (REST-only mutate filter is not enough) |
| `wbk_booking_data_before_save` | filter | before `$booking->save()` in factory | `$data` | Single mutation point for REST, admin, batch, WbkData |
| `wbk_booking_created` | action | after successful insert in factory | `$booking_id`, `$data`, `$context` | Admin/batch paths skip `wbk_booking_added` |
| `wbk_after_cancel_booking` | action | soft-cancel branch of `destroy()` | `$booking_id`, `$by`, `$resulting_status` | Only before-cancel exists today |
| `wbk_can_cancel_booking` | filter | `destroy()` / customer cancel REST | `$allowed`, `$booking_id`, `$by`, `$force` | Custom eligibility beyond buffer/paid |
| `wbk_booking_approved` | action | `set_as_approved()` after status flip | `$booking_ids` | Approval bypasses `set_booking_status` → status hook often misses |
| `wbk_before_booking_status_changed` | filter | `set_booking_status()` before DB write | `$status`, `$booking_id`, `$prev_status` | Block/redirect transitions |
| `wbk_booking_rescheduled` | action | customer/admin time change after save | `$booking_id`, `$old_time`, `$new_time`, `$actor` | `wbk_booking_updated` has no previous schedule |
| `wbk_before_booking_rescheduled` | filter | before reschedule save | `$allowed`, `$booking_id`, `$old_time`, `$new_time` | Gate reschedule |
| `wbk_before_set_as_paid` | action | start of `set_as_paid()` | `$booking_ids`, `$method`, `$amount` | Mirror of existing after-paid |
| `wbk_payment_method_selected` | action | arrival/bank in `process_payment_method` | `$booking_ids`, `$method` | Those paths never call `set_as_paid` |

### Pricing & payments

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_payment_items` | filter | end of `get_payment_items()` | `$data`, `$booking_ids`, … | Last place to alter totals / deposit / lines for all gateways |
| `wbk_single_booking_price` | filter | end of `calculate_single_booking_price` | `$result`, `$booking`, `$bookings` | Mutate price + details + to_pay together |
| `wbk_tax_amount` | filter | `get_tax_amount` | `$tax`, `$subtotal`, `$rate` | Inclusive tax / exemptions |
| `wbk_service_fees` | filter | `get_service_fees` | `$fees_tuple`, `$booking_ids` | Dynamic fees |
| `wbk_extra_unit_price` | filter | extras quote parse | `$price`, `$extra_id`, `$qty` | Dynamic extras |
| `wbk_check_coupon_result` | filter | end of `check_coupon` | `$result`, `$code`, `$service_ids` | `wbk_check_coupon` only alters SQL |
| `wbk_check_gift_card_result` | filter | end of `check_gift_card` | `$result`, `$code`, `$service_ids` | Same for gift cards |
| `wbk_available_payment_methods` | filter | `get_available_payment_methods` | `$methods` | Register/hide gateways |
| `wbk_payment_methods_list` | filter | REST `get_payment_methods` | `$formatted`, `$context` | SPA method list |
| `wbk_after_process_payment_method` | filter | end of `process_payment_method` | `$response`, `$booking_ids`, `$method` | Shape init-payment responses |
| `wbk_payment_failed` | action | gateway charge failure branches | `$booking_ids`, `$gateway`, `$error` | Unified fail observability |

### Emails / SMS / push / placeholders

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_should_send_email` | filter | `WBK_Email_Processor::send` | `$send`, `$bookings`, `$trigger` | Suppress notifications |
| `wbk_email_subject` / `wbk_email_message` | filter | after placeholders | `$value`, `$bookings`, `$trigger`, `$template_id`, `$recipient` | Beyond WPML |
| `wbk_email_recipient_addresses` | filter | after address resolve | `$emails`, `$recipient`, `$bookings`, `$trigger` | CC / remap |
| `wbk_email_attachments` | filter | before queue (all triggers) | `$attachments`, `$bookings`, `$trigger`, … | Paid-only attachment filter today |
| `wbk_after_email_sent` | action | after each `wp_mail` | `$notification`, `$bookings`, `$trigger`, `$sent` | Audit / CRM |
| `wbk_process_placeholders` | filter | end of placeholder `process()` | `$message`, `$bookings` | Custom `#tags` |
| `wbk_should_send_sms` / `wbk_sms_message` / `wbk_sms_to` | filter | `WBK_Sms::send` | … | SMS has zero hooks |
| `wbk_should_send_push` / `wbk_push_payload` | filter | push processor | … | Push has zero hooks |

### Calendars

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_calendar_event_data` | filter | shared prepare (all providers) | `$event_data`, `$booking_id`, `$provider` | One mutation point for GG/Outlook/iCloud |
| `wbk_calendar_event_attendees` | filter | before create/update | `$emails`, `$booking_ids`, `$provider` | Staff/CC attendees |
| `wbk_before_calendar_event_create` | filter | before API create | `$payload`, `$booking_id`, `$provider` | Mutate/abort |
| `wbk_after_calendar_event_created` | action | after ID stored | `$event_id`, `$booking_id`, `$provider` | Sync |
| `wbk_before_calendar_event_delete` | filter | before delete | `$allow`, `$event_id`, `$booking_id`, `$provider` | Soft-delete elsewhere |
| `wbk_ical_content` | filter | after ICS built | `$ics`, `$booking_ids`, `$type` | Raw ICS mutation |

### Availability (core)

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_is_working_day` | filter | end of `is_working_day` | `$is_working`, `$day`, `$service_id`, `$staff_id` | Closures / staff overrides |
| `wbk_day_status` | filter | end of `get_day_status` | `$status`, `$day`, `$service_id`, `$staff_id` | Calendar day availability |
| `wbk_business_hours_intervals` | filter | after BH merge in slot gen | `$intervals`, `$day`, `$service_id`, `$staff_id` | Final windows for slots |
| `wbk_service_duration` / `wbk_service_step` / `wbk_service_interval_between` / `wbk_service_prepare_time` | filter | service getters | `$value`, `$service_id` (+ `$time` where relevant) | Timing is currently closed |
| `wbk_include_time_slot` | filter | mid slot loop | `$include`, `$time`, `$end`, `$service_id`, `$day` | Cheaper than post-only filter |
| `wbk_staff_member_ids_by_service` | filter | staff lookup util | `$ids`, `$service_id` | Staff assignment for aggregation |
| `wbk_service_availability_dates` | filter | end of range availability | `$dates`, `$service_id`, … | Whole calendar set |

### Frontend / packages / gift cards / waitlist

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_rest_preset` / `wbk_frontend_preset` | filter | `get_preset()` before response | `$data`, `$request` | Highest-leverage SPA bootstrap |
| `wbk_frontend_services` / `wbk_frontend_service_data` | filter | preset service loop | `$arr` / `$service_data` | Catalog shaping |
| `wbk_frontend_form_fields` | filter | `get_form_fields` | `$fields`, `$service_ids` | Form schema |
| `wbk_frontend_extras` / `wbk_allowed_extra_ids` | filter | preset / allowed extras | … | Extras catalog |
| `wbk_dashboard_can_cancel` / `wbk_dashboard_can_reschedule` | filter | cancel/reschedule gates | `$allowed`, `$booking_id`, … | UI + API gates |
| `wbk_user_bookings_payload` | filter | `get_user_bookings` | `$bookings`, `$user` | Dashboard list |
| `wbk_gift_card_before_redeem` / `wbk_gift_card_redeemed` | filter/action | `record_usage` | … | Redeem lifecycle missing |
| `wbk_package_can_purchase` / `wbk_package_validate_redemption` | filter | purchase / redeem | … | Eligibility missing |
| `wbk_wait_list_subscribed` / `wbk_wait_list_before_notify` / `wbk_wait_list_notified` | action/filter | waitlist processor | … | Waitlist has zero hooks |

### Admin / REST / gates

| Hook | Type | Fire at | Args | Why |
|------|------|---------|------|-----|
| `wbk_options_values_before_save` | filter | options save (AJAX + REST) | `$options`, `$section`, `$source` | Sanitize/block |
| `wbk_options_rest_data` | filter | `get_options` | `$data` | SPA settings payload |
| `wbk_rest_permission` | filter | shared admin permission helper | `$allowed`, `$route`, `$request` | Staff-role plugins |
| `wbk_have_required_plan` | filter | `WBK_Feature_Gate::have_required_plan` | `$allowed`, `$plan`, … | Partner/agency overrides |
| `wbk_zapier_payload` | filter | `build_payload` | `$payload`, `$event`, `$booking_id` | Custom fields / PII |
| `wbk_reset_all_data_before` / `_after` | action | `reset_all` | `$user_id` / `$result` | Backup / completion |
| `wbk_admin_submenu_pages` | filter | `createAdminMenu` | `$pages` | Addon admin pages |

---

## Tier 2 — important domain gaps

Implement after Tier 1 when that domain is being extended.

### Booking

- `wbk_validate_slot_for_booking` — custom overbooking rules at create/update
- `wbk_before_bookings_post_production` — side effects before emails/calendars
- `wbk_booking_amount_set` — after price assigned in post-production
- `wbk_before_force_delete_booking` — hard-delete only has after today
- `wbk_booking_cancelled` — unified soft|force cancel signal
- `wbk_before_booking_approved` — gate batch approve
- `wbk_booking_arrived` / `wbk_booking_noshow` — first-class status events
- `wbk_after_bookings_batch_cancelled` / `_approved` — batch email-token flows
- `wbk_after_multiple_bookings_created` — admin multi-slot create

**Hardening note:** route `appointments_status_change` through `set_booking_status` so `wbk_booking_status_changed` always fires (may remove need for a separate admin-only status hook).

### Availability

- `wbk_locked_days` / `wbk_unlocked_days` / `wbk_locked_time_slots`
- `wbk_night_hours`, `wbk_slot_generation_options`, `wbk_allow_ongoing_time_slot`
- `wbk_max_advance_booking`, `wbk_service_availability_range`
- `wbk_connected_calendar_breakers` / `wbk_ext_calendar_breakers`
- `wbk_appointments_for_schedule` — inject external occupancy
- `wbk_backend_time_slots` — mirror frontend slots filter for admin
- `wbk_frontend_available_dates` — last-mile calendar API
- `wbk_service_min_quantity` — stop overloading `wbk_service_quantity`
- `wbk_wait_list_free_places`

### Pricing / gateways / Woo

- `wbk_deposit_amount`, `wbk_tax_rate`, `wbk_item_to_pay`
- `wbk_pricing_rule_should_apply` / `wbk_pricing_rule_amount`
- `wbk_before_gift_card_redeem` / `wbk_after_gift_card_redeem` (if not using gift-card-named Tier 1)
- `wbk_before_coupon_used` / `wbk_after_coupon_used`
- `wbk_stripe_settings`, `wbk_stripe_payment_intent_params`, `wbk_after_stripe_charge`
- `wbk_stripe_delayed_charge_at`, `wbk_before_stripe_delayed_charge`, `wbk_after_stripe_delayed_paid`, `wbk_stripe_delayed_charge_failed`
- `wbk_square_settings`, `wbk_mollie_settings`, `wbk_mollie_payment_payload`, `wbk_after_mollie_paid`
- `wbk_after_paypal_execute`
- `wbk_woocommerce_cart_item_data`, `wbk_woocommerce_cart_line_price`, `wbk_woocommerce_order_refunded`
- `wbk_before_refund` / `wbk_after_refund` / `wbk_refund_booking_state`
- `wbk_payment_success_rest_response` / `wbk_payment_error_rest_response`
- Revive or replace dead `wbk_payment_method_init` with list + process hooks above

### Emails / calendars / ICS

- `wbk_email_templates`, `wbk_email_headers`, `wbk_email_from`, `wbk_email_queue`
- Gift/package email subject/message/recipient filters
- `wbk_placeholder_value`, `wbk_registered_placeholders`
- `wbk_calendar_event_location` / `_color`
- `wbk_after_calendar_event_updated` / `_deleted`
- `wbk_ical_event`, `wbk_ical_event_title` / `_description`

### Packages / gift cards / waitlist / frontend

- Package: `wbk_package_credits_for_quantity`, `wbk_package_is_service_eligible`, `wbk_package_cancel_should_restore`, hold/release actions, product/user payload filters
- Gift card: `wbk_gift_card_balance`, `wbk_gift_card_applicable_services`, purchase validate/payload, public status
- Waitlist: `wbk_wait_list_enabled_for_service`, `wbk_wait_list_before_subscribe`, unsubscribe hooks, notify email filter, max-per-slot/email
- Frontend: `wbk_shortcode_atts`, `wbk_calculate_amounts`, `wbk_field_before_book_rest` (REST equivalent of admin field filter), categories/locations/staff/units payload filters
- Dashboard: `wbk_booking_dashboard_data` (add `can_cancel` / `can_reschedule`), `wbk_dashboard_settings`

### Assistance / Zapier / Connect

- `wbk_assistance_payload`, `wbk_assistance_before_apply`, `wbk_assistance_actions`, `wbk_assistance_after_apply`
- `wbk_zapier_should_enqueue`, `wbk_zapier_event_types`, `wbk_zapier_delivered`
- `wbk_connect_request_args`

---

## Tier 3 — optional / niche

Only add when a concrete add-on needs them.

- Partial-booked lock, adjacent-slot lock, autolock limit, cross-midnight, multi-mode slot limits
- Mailer transport / Gmail-SendGrid payload hooks
- ICS filename/path, organizer
- Dashboard menu items, gift-card code alphabet
- Per-gateway “before charge” actions that duplicate `wbk_before_set_as_paid`
- `wbk_admin_booking_added` if factory `wbk_booking_created` already covers admin

---

## Known asymmetries to fix while adding hooks

1. **Status changes:** admin `appointments_status_change` uses raw `$wpdb->update` → misses `wbk_booking_status_changed`. Route through `set_booking_status`.
2. **Approval:** `set_as_approved()` may skip the status action — fire `wbk_booking_approved` and/or call `set_booking_status`.
3. **Create paths:** REST fires `wbk_before_booking_added` + `wbk_booking_added`; admin schedule and batch create do not. Factory-level hooks fix this.
4. **Payment method init:** `wbk_payment_method_init` is registered by gateways but never applied — remove or rewire.
5. **Calendar title/desc filters:** apply on connected calendar path, not only Google.

---

## Suggested implementation order

1. Extend existing hooks (arity / coverage) — low risk, high consistency  
2. Factory booking lifecycle (create / cancel / paid / status)  
3. `wbk_payment_items` + coupon/gift-card **result** filters + payment method list  
4. Email send pipeline (should_send / subject / body / recipients / attachments / after_sent)  
5. `wbk_rest_preset` + frontend services/form/extras  
6. Availability day/BH/duration/step + staff IDs  
7. Calendar shared `wbk_calendar_event_data` + CRUD  
8. Packages / gift-card redeem / waitlist  
9. Gateway-specific and Woo refund hooks  

---

## Out of scope (do not rename into hooks)

Shortcodes, WPML string keys, CSS classes, Woo post meta keys, Freemius internals, dense `wbkdata_*` table-cell hooks (already sufficient for admin table UI).
