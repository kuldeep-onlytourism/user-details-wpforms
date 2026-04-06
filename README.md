# IMME User Details (WPForms)

Code-level analysis and usage guide for the `imme-user-details` WordPress plugin.

## Overview

This plugin renders a live "Details" summary for a selected WPForms form. It supports:

- Fixed summary items: `Nationality` (field `5`), `Visa Type` (field `185`), `Total` (field `107`)
- Admin-selected additional fields from the same form
- Real-time frontend updates as users type/select/change values
- Translation-ready strings via the `imme-user-details` text domain

Current plugin version in code: `1.2.3`.

## Architecture

### Core bootstrap

- `imme-user-details.php`
  - Defines constants and plugin metadata
  - Loads includes/admin files
  - Registers activation defaults
  - Enqueues frontend/admin assets
  - Loads translations

### Frontend rendering

- `includes/shortcode.php`
  - Registers:
    - `[imme_user_details]`
    - `[imme_user_details_nationality_visa]`
  - Reads plugin settings and URL params
  - Outputs summary markup with `data-*` attributes for JS syncing
  - Resolves selected field labels for display

### Admin configuration

- `admin/settings-page.php`
  - Adds `Settings > User Details`
  - Lists WPForms forms
  - Loads selectable fields by AJAX (`imme_get_form_fields`)
  - Saves selected form, title, and field list

- `admin/settings-handler.php`
  - Clears WPForms list cache when forms are saved/deleted

### WPForms data access

- `includes/form-data.php`
  - Loads form schema from:
    - `wpforms_form_data` post meta
    - `_wpforms_form_data` fallback
    - post content decode fallback

### AJAX endpoints

- `includes/ajax-handler.php`
  - `wp_ajax_imme_get_form_fields` (admin, capability + nonce protected)
  - `wp_ajax_imme_get_form_data` and `wp_ajax_nopriv_imme_get_form_data`
    - Available but not used by current frontend JS flow

### Frontend behavior and styles

- `assets/js/details-display.js`
  - Finds active WPForms form on page
  - Extracts values from text/select/radio/checkbox/textarea/payment-total
  - Refreshes summary on:
    - `change`, `input`
    - `wpformsFieldUpdate`, `wpformsPageChange`
    - mutation observer for payment total updates

- `assets/css/details-display.css`
  - Summary card styles + responsive rules
  - Includes some form-specific selectors targeting WPForms ID `115`

## Data Flow

1. Admin selects form + fields in plugin settings.
2. Shortcode renders summary container with configured field IDs.
3. Initial values come from URL query params and current form state.
4. JS listens to WPForms interactions and refreshes summary in place.

## Shortcodes

### Full summary (configured fields + fixed fields)

```text
[imme_user_details nationality="yes" visatype="yes" total="no"]
```

### Fixed summary only (nationality/visa/total)

```text
[imme_user_details_nationality_visa nationality="yes" visatype="yes" total="no"]
```

Accepted boolean-like attribute values: `1`, `true`, `yes`, `y`, `on`.

## URL Query Parameters

For selected form `{FORM_ID}`:

- `wpf{FORM_ID}_5` -> Nationality
- `wpf{FORM_ID}_185` -> Visa Type
- `wpf{FORM_ID}_107` -> Total

Example:

```text
https://example.com/apply/?wpf115_5=Nepal&wpf115_185=Tourist&wpf115_107=AED%20199
```

## Security Review

Implemented:

- Capability checks (`manage_options`) for admin endpoints/pages
- Nonce validation for AJAX actions
- Input sanitization (`sanitize_text_field`, `absint`, `wp_unslash`)
- Escaped output (`esc_html`, `esc_attr`)

Note:

- Several debug `error_log()` calls are present in AJAX handlers.

## Performance Notes

Caching used (1 hour object cache):

- WPForms list cache: `imme_wpforms_list`
- Per-form fields cache: `imme_form_{id}_fields`
- Per-form labels cache: `imme_form_{id}_all_labels`

## Known Technical Caveats

- Settings are registered under option name `imme_user_details`, but runtime reads `imme_user_details_settings`. Saving currently works because sanitize callback manually updates `imme_user_details_settings`.
- Frontend AJAX action `imme_get_form_data` exists but frontend JS currently reads values directly from DOM instead of calling it.
- CSS contains form-specific selectors for form `115`, which may not be portable across sites/forms.

## Requirements

- WordPress 5.0+
- WPForms active
- PHP 7.2+ (recommended 8.x)

## File Map

```text
imme-user-details/
  imme-user-details.php
  admin/
    settings-page.php
    settings-handler.php
  includes/
    form-data.php
    shortcode.php
    ajax-handler.php
  assets/
    js/details-display.js
    css/details-display.css
  languages/imme-user-details.pot
```
