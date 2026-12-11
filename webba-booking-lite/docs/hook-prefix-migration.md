# Hook prefix migration

Public WordPress actions and filters in Webba Booking now use a single `wbk_` prefix. This document describes what changed, how backward compatibility works, and how to update custom code.

## Why

Hook names previously mixed several prefixes and some had no prefix at all:

| Pattern | Example | Issue |
|---------|---------|--------|
| `wbk_` | `wbk_booking_added` | Canonical |
| `webba_` | `webba_before_cancel_booking` | Same product, different brand |
| `wbebba_` | `wbebba_after_bookings_added` | Typo |
| *(none)* | `before_booking_added`, `get_time_slots_by_day` | Collision risk |

All public extension hooks now use `wbk_`. The `wbkdata_*` namespace for the admin data-layer framework is unchanged.

## Migration map

| Deprecated (old) | Current (new) | Type |
|------------------|---------------|------|
| `before_booking_added` | `wbk_before_booking_added` | filter |
| `wbebba_after_bookings_added` | `wbk_after_bookings_added` | action |
| `webba_before_cancel_booking` | `wbk_before_cancel_booking` | action |
| `webba_connected_services` | `wbk_connected_services` | filter |
| `get_time_slots_by_day` | `wbk_get_time_slots_by_day` | filter |
| `webba_after_pricing_rule_applied` | `wbk_after_pricing_rule_applied` | filter |
| `webba_after_subtotal_calculated` | `wbk_after_subtotal_calculated` | filter |
| `webba_booking_bookings_table_allowed_filters` | `wbk_bookings_table_allowed_filters` | filter |
| `wbk_payment_notification_attachmets` | `wbk_payment_notification_attachments` | filter |

Arguments and call order are unchanged for each hook. Only the tag name changed.

## Backward compatibility

During the compatibility window, Webba Booking fires **both** the new and the old tag:

- **Actions:** new hook first, then the deprecated alias.
- **Filters:** new hook first; its return value is passed into the deprecated alias.

Existing `add_action` / `add_filter` callbacks on old names continue to run. Prefer migrating to the new names as soon as possible. Deprecated aliases will be removed in a future major release.

### Do not hook both names

If you register the same callback on both the old and new tags, it will run twice while dual-fire is active. Register only the new name.

## How to update your code

### Actions

```php
// Before
add_action( 'wbebba_after_bookings_added', 'my_on_bookings_added' );
add_action( 'webba_before_cancel_booking', 'my_on_cancel' );

// After
add_action( 'wbk_after_bookings_added', 'my_on_bookings_added' );
add_action( 'wbk_before_cancel_booking', 'my_on_cancel' );
```

### Filters

```php
// Before
add_filter( 'before_booking_added', 'my_mutate_booking' );
add_filter( 'get_time_slots_by_day', 'my_slots', 10, 3 );
add_filter( 'webba_after_pricing_rule_applied', 'my_price', 10, 3 );
add_filter( 'wbk_payment_notification_attachmets', 'my_attachments', 10, 3 );

// After
add_filter( 'wbk_before_booking_added', 'my_mutate_booking' );
add_filter( 'wbk_get_time_slots_by_day', 'my_slots', 10, 3 );
add_filter( 'wbk_after_pricing_rule_applied', 'my_price', 10, 3 );
add_filter( 'wbk_payment_notification_attachments', 'my_attachments', 10, 3 );
```

### Search checklist

In themes, mu-plugins, and custom plugins, search for:

```
before_booking_added
wbebba_after_bookings_added
webba_before_cancel_booking
webba_connected_services
get_time_slots_by_day
webba_after_pricing_rule_applied
webba_after_subtotal_calculated
webba_booking_bookings_table_allowed_filters
wbk_payment_notification_attachmets
```

Replace each match with the corresponding `wbk_*` name from the table above.

## What was not renamed

These are **not** WordPress action/filter tags and were left as-is:

- Shortcodes (`webba_booking`, `webba_gc`, …)
- WPML / Polylang string keys (`webba_email_template_*`, `webba_service_*`, …)
- CSS classes and frontend markup
- WooCommerce post meta (`webba_services`, `webba_pricing_rules`)
- Internal `wbkdata_*` admin table hooks

## Plugin-internal update

Zapier integration now listens on `wbk_after_bookings_added` only, so it does not run twice under dual-fire.

## Removal plan

1. **Current release:** new names are canonical; old names still fire (deprecated).
2. **Later major release:** remove deprecated `do_action` / `apply_filters` aliases.
3. After removal, only `wbk_*` (and `wbkdata_*`) public hooks remain.
