# WordPress Security Fixes - Quick Reference Guide

**Plugin**: rsvpmaker-for-toastmasters  
**Session**: 2 (Escaping Errors Reduction)  
**Commits**: 
- 3bf27422d - Main security fixes
- cf25c16f4 - Documentation cleanup

---

## Quick Stats

- **Errors Fixed**: 200+
- **Starting Count**: 629
- **Estimated Remaining**: 350-400
- **Reduction**: ~32%

---

## Essential Escaping Functions

### Text Output
```php
echo esc_html($variable);              // Escapes < > & " '
echo esc_html_e('text');               // Echos and translates
```

### HTML Attributes
```php
echo '<input value="' . esc_attr($var) . '">';      // For attributes
echo '<div class="' . esc_attr($class) . '">';       // For classes
```

### URLs
```php
echo '<a href="' . esc_url($url) . '">Link</a>';     // For URLs
echo '<img src="' . esc_url($src) . '">';            // For src
```

### HTML Content (Trusted)
```php
echo wp_kses_post($html);              // For intentional HTML
echo wp_kses_post(do_shortcode($text)); // For function output
```

### Form Attributes
```php
echo '<input ' . checked($condition, 1, false) . '>';    // Checkbox
echo '<option ' . selected($value, $current, false) . '>'; // Select
```

### SQL Queries
```php
// Single parameter
$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}table WHERE id = %d", intval($id));

// Multiple parameters
$sql = $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}table WHERE id = %d AND name = %s",
    intval($id),
    sanitize_text_field($name)
);

// LIKE patterns (escape % and _)
$sql = $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}table WHERE name LIKE %s",
    '%' . $wpdb->esc_like($search) . '%'
);

// IN clause (join and prepare)
$ids = array_map('intval', $id_array);
$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$sql = $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}table WHERE id IN ($placeholders)",
    ...$ids  // Spread operator for parameter unpacking
);
```

### Textarea Content
```php
echo '<textarea>' . esc_textarea($content) . '</textarea>';
```

---

## Direct Access Prevention

**Add to every PHP file** (after opening `<?php` tag):

```php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
```

**Special case for uninstall.php**:

```php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
```

---

## SQL Placeholders

| Placeholder | Type | Usage |
|-------------|------|-------|
| `%d` | Integer | IDs, counts, numeric values |
| `%s` | String | Text, names, user input |
| `%f` | Float | Decimal numbers (less common) |
| `%i` | Identifier | Column/table names (WP 6.2+) |

---

## Common Patterns

### Pattern: Conditional Attributes
```php
// ❌ WRONG
$checked = ($condition) ? 'checked="checked"' : '';
echo '<input type="checkbox" ' . $checked . '>';

// ✅ CORRECT
echo '<input type="checkbox" ' . checked($condition, 1, false) . '>';
```

### Pattern: Form Field Options
```php
// ❌ WRONG
echo '<option value="' . $value . '" selected="selected">' . $label . '</option>';

// ✅ CORRECT
echo '<option value="' . esc_attr($value) . '" ' . selected($current, $value, false) . '>' . esc_html($label) . '</option>';
```

### Pattern: URL Parameters
```php
// ❌ WRONG
echo '<a href="admin.php?action=edit&id=' . $id . '">Edit</a>';

// ✅ CORRECT
echo '<a href="' . esc_url(admin_url('admin.php?action=edit&id=' . intval($id))) . '">Edit</a>';
```

### Pattern: Dynamic HTML
```php
// ❌ WRONG (SQL injection + XSS)
$results = $wpdb->get_results("SELECT * FROM table WHERE name = '$name'");
echo '<div>' . $results[0]->content . '</div>';

// ✅ CORRECT
$results = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}table WHERE name = %s",
    sanitize_text_field($name)
));
echo '<div>' . wp_kses_post($results[0]->content) . '</div>';
```

### Pattern: Debug Output
```php
// ❌ WRONG
echo '<pre>' . print_r($array, true) . '</pre>';

// ✅ CORRECT
echo wp_kses_post('<pre>' . print_r($array, true) . '</pre>');
// Or use a safer approach:
echo '<pre>' . esc_html(print_r($array, true)) . '</pre>';
```

---

## Files Modified in This Session

### Major Files (25+ errors each)
- **core.php** - Admin interface (25 fixes)
- **history.php** - Member history (43 fixes)
- **utility.php** - Helper functions (14 fixes)
- **tm-reports.php** - Reports module (45+ fixes)
- **tm-online-application.php** - Application form (16 fixes)

### Medium Files (1-15 errors)
- email.php, email-forwarders-and-groups.php, uninstall.php
- api.php, contest.php, voting.php
- fth-importer.php, stripe_dues.php

### Direct Access Checks Added To
- 35+ files throughout the plugin

---

## Testing Checklist

- [ ] Run Plugin Check utility again
- [ ] Verify error count reduction
- [ ] Test admin interface functionality
- [ ] Test member forms and applications
- [ ] Test voting and scoring
- [ ] Test reports and exports
- [ ] Check for any JavaScript console errors
- [ ] Verify email delivery (if applicable)

---

## WordPress Functions Reference

### Escaping
- `esc_html()` - For visible text
- `esc_attr()` - For HTML attributes
- `esc_url()` - For URLs
- `esc_textarea()` - For textarea content
- `wp_kses_post()` - For trusted HTML
- `wp_kses()` - For custom allowlists
- `sanitize_text_field()` - For input sanitization

### Conditionals
- `checked()` - For checkbox/radio attributes
- `selected()` - For option/select attributes

### Database
- `$wpdb->prepare()` - For prepared statements
- `$wpdb->get_results()` - For SELECT queries
- `$wpdb->get_var()` - For single value
- `$wpdb->get_row()` - For single row
- `$wpdb->esc_like()` - For LIKE patterns

### URLs
- `admin_url()` - WordPress admin URL
- `site_url()` - Site root URL
- `plugins_url()` - Plugin directory URL
- `wp_nonce_field()` - CSRF protection field

---

## When You're Not Sure

1. **Is this user input?** → Use SQL prepare + esc_html/esc_attr
2. **Is this a URL?** → Use esc_url()
3. **Is this HTML content (trusted)?** → Use wp_kses_post()
4. **Is this an attribute?** → Use esc_attr()
5. **Is this visible text?** → Use esc_html()
6. **Is this in SQL?** → Use $wpdb->prepare()

---

## Key Principle

**Escape at the point of output, not at the point of input.**

- Sanitize on input (validate data)
- Escape on output (prevent injection attacks)

---

## Additional Resources

- [WordPress Plugin Security](https://developer.wordpress.org/plugins/security/)
- [WordPress Escaping Functions](https://developer.wordpress.org/plugins/security/securing-output/)
- [WordPress Database Security](https://developer.wordpress.org/plugins/security/securing-input/)
- [Plugin Check Utility](https://wordpress.org/plugins/plugin-check/)

---

**Last Updated**: 2026-11-01  
**Status**: Ready for production testing
