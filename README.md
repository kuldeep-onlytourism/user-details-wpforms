# IMME User Details Plugin

A secure, lightweight WordPress plugin that displays user form details from WPForms with real-time updates.

## Features

- **Real-time Updates**: Automatically reflects changes as users fill or modify form fields
- **URL Parameters**: Extracts Nationality and Visa Type from URL query parameters
- **Configurable Fields**: Choose which form fields to display from the admin panel
- **Secure & Sanitized**: All input is properly sanitized and escaped
- **Memory Efficient**: Uses WordPress caching for optimal performance
- **Translation Ready**: Full i18n support with .pot file included
- **Responsive Design**: Mobile-friendly interface

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin from the WordPress admin panel
3. Go to Settings > User Details to configure

## Configuration

### Settings Page

1. **Select WPForm**: Choose which form ID to use
2. **Details Section Title**: Set the title for the details section
3. **Select Fields to Display**: Add fields you want to display (optional)

### URL Parameters

The plugin automatically extracts these URL parameters:
- `wpf{FORM_ID}_5` - Nationality
- `wpf{FORM_ID}_185` - Visa Type

Example URL:
```
https://example.com/application/?wpf115_5=Nepal&wpf115_185=30-Days+For+GCC+Residents
```

## Usage

### Basic Shortcode

Add this shortcode to any page where you want to display user details:

```
[imme_user_details]
```

The shortcode will display:
- Nationality and Visa Type from URL (if present)
- All form fields that users fill in the WPForm
- Real-time updates as users modify the form

## How It Works

1. **Initialization**: The plugin reads the form ID from settings
2. **URL Parameters**: Extracts Nationality and Visa Type from URL query strings
3. **Form Monitoring**: JavaScript listens for all form field changes (input, select, radio, checkbox)
4. **Real-time Display**: Updates the details section instantly when users modify values
5. **Removal Tracking**: When users remove values, the details are updated accordingly

## Security

- ✅ Nonce verification for AJAX requests
- ✅ Input sanitization with `sanitize_text_field()`
- ✅ Output escaping with `esc_html()` and `esc_attr()`
- ✅ User capability checks in admin panel
- ✅ No direct database queries exposed to frontend

## Performance Optimization

- **Caching**: Form list cached for 1 hour
- **Form Labels**: Field labels cached per form
- **Efficient Queries**: Single database query for form retrieval
- **Lazy Loading**: Form fields loaded on page display
- **No External Dependencies**: Uses WordPress core jQuery only

## Internationalization

The plugin is fully translation-ready using `imme-user-details` text domain.

Translation files:
- `languages/imme-user-details.pot` - Translation template file

To create translations:
1. Copy `imme-user-details.pot` to `imme-user-details-{LANG_CODE}.po`
2. Use a translation tool like Poedit to translate
3. Save as `.mo` file in the same directory

Example for Spanish:
- `imme-user-details-es_ES.po`
- `imme-user-details-es_ES.mo`

## File Structure

```
imme-user-details/
├── imme-user-details.php          # Main plugin file
├── admin/
│   ├── settings-page.php          # Admin settings page
│   └── settings-handler.php       # Settings cache management
├── includes/
│   ├── shortcode.php              # Shortcode registration
│   └── ajax-handler.php           # AJAX handlers
├── assets/
│   ├── css/
│   │   └── details-display.css    # Frontend styles
│   └── js/
│       └── details-display.js     # Frontend script
├── languages/
│   └── imme-user-details.pot      # Translation template
└── README.md                       # This file
```

## Hooks & Filters

Currently, the plugin uses standard WordPress hooks:
- `wp_enqueue_scripts` - Load frontend assets
- `admin_menu` - Register admin page
- `admin_init` - Register settings
- `init` - Load text domain
- `wp_ajax_imme_get_form_fields` - AJAX handler (authenticated)
- `wp_ajax_nopriv_imme_get_form_fields` - AJAX handler (non-authenticated)

## Troubleshooting

### Details Not Updating
1. Check that form ID is correctly set in settings
2. Verify the WPForm is on the same page as the shortcode
3. Check browser console for JavaScript errors
4. Ensure jQuery is loaded

### URL Parameters Not Showing
1. Verify URL format matches: `?wpf{FORM_ID}_5=value&wpf{FORM_ID}_185=value`
2. Check that form ID in URL matches the settings

### Performance Issues
1. Clear WordPress cache
2. Check that caching is enabled
3. Monitor database queries with Debug Bar

## Requirements

- WordPress 5.0+
- WPForms plugin (any version)
- PHP 7.2+

## Support

For issues and support, please contact the development team.

## Changelog

### Version 1.0.0
- Initial release
- Real-time form field display
- URL parameter extraction
- Admin settings panel
- Translation support
- Responsive design
- Security implementations
