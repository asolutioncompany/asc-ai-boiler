# Theme Toggle and Caching Guide

This document defines the shared cookie and caching standard for new and updated site layers based on the aS.c AI Boiler Framework (`asc-ai-example`). The example site implements this standard through its PHP document shell, synchronous JavaScript, theme toggle shortcode, and explicit light and dark CSS classes.

---

## 1. Overview & Mechanics

Every site layer with light and dark mode must choose a default theme and a first-visit policy. Use the same default in PHP, JavaScript, and the full-page cache key. The example selects and saves light on a fresh visit.

### First-Visit Policy

Both options serve the site's default HTML variant when a visitor arrives without a valid theme cookie. Both attempt to save a valid theme cookie during the first visit, including when the visitor never uses the theme toggle.

| Policy | First visit | Subsequent visits |
| --- | --- | --- |
| Site default (Boiler) | Serve the default theme and save it in the cookie regardless of the browser's preference. The first page renders in the selected theme without a theme switch. | The cookie selects the matching cached HTML. |
| Browser preference | Serve the default theme. Detect the browser's preference, save it in the cookie, and apply it. A visible flicker can occur if the detected theme differs from the default. | The cookie selects the matching cached HTML. |

Choose the site-default policy for a flicker-free first visit. A visitor can still change the theme with the toggle. That choice replaces the cookie and selects the matching cache variant on subsequent requests.

A valid saved choice takes priority under both policies. During a legacy-cookie migration, preserve the existing choice. When no valid stored preference remains, apply the first-visit policy again.

### When Cookies Are Disabled

Both policies continue to serve the site's default cached HTML when the browser blocks cookies. Local storage can preserve the selected theme when the browser permits it. The synchronous head script reads the saved local preference and applies it before page content appears. Nginx selects the cache variant using the request cookie, so a visible theme switch can recur when the local preference differs from the default.

Use this preference order in the browser:

1. Valid `asc_cookie` cookie.
2. Valid `asc_cookie` local storage entry.
3. Valid legacy cookie if the shared cookie is absent.
4. The selected first-visit policy.

Write the shared cookie and check whether the browser saved it. If the write fails, attempt to store the selected value in local storage under the same `asc_cookie` key. Apply this process to automatic and manual theme selections. If cookies become available again, restore the cookie from the fallback and remove the local storage entry.

Some browsers block local storage along with cookies. If both are unavailable, apply the selected first-visit policy on every page load. Manual theme changes still work for the current page. The page request remains eligible for the warmed default cache in every case.

### Example Implementation

The example implements the site-default policy with light as its default:

1. **Client-Side Toggle (JavaScript)**:
   - Sets a 1-year persistent cookie named `asc_cookie` with values `asc-dark` or `asc-light` (`SameSite=Lax`, `path=/`).
   - Toggles body classes `example-site-dark` and `example-site-light`.
   - Updates `aria-pressed` states on the theme toggle buttons for accessibility.
   - Saves light on the first visit regardless of the browser's color preference.
   - Uses the saved preference on subsequent visits. The theme toggle updates the cookie or local storage fallback through `exampleSaveThemePreference()`, which the synchronous head script defines.

2. **Server-Side Rendering (PHP)**:
   - `ThemeShell::get_color_scheme()` reads the exact `asc_cookie` name and value from the request Cookie header to match Nginx's cache mapping. This avoids PHP cookie name normalization and value decoding changing the theme used for a cache entry. `Front::filter_body_class()` uses the same resolved scheme as the document shell. The initial browser script reads a local storage fallback or migrates a valid legacy `asc-cookie` preference when the shared cookie is missing. After the shared cookie is saved, the script expires the legacy cookie.
   - Adds `example-site-light` or `example-site-dark`, defaulting to light when the theme cookie is absent or invalid.
   - The first request can load the warmed light cache variant. An inline script in the head resolves and saves the preference before `wp_head()`. An inline script at the beginning of the body applies the corresponding light or dark class before `wp_body_open()`. Both scripts carry `data-noptimize="1"` to keep them synchronous under Autoptimize.
   - `ThemeShell::render_document()` sets the `<html>` color scheme to the saved choice or light by default. The initial script updates the color scheme if a stored or migrated preference differs from the default.
   - PHP renders the saved theme on uncached requests, and the cache serves the corresponding HTML on cache hits. A fresh visit starts and stays in light mode. A stored or migrated dark preference without a valid cookie can cause a visible theme switch. Subsequent requests with a valid cookie render the saved theme directly.

3. **Shortcode and Partial Integration**:
   - Shortcode: `[example_theme_toggle]`
   - Renders an accessible toggle control with inline sun and moon SVGs inside an `aria-label="Theme"` group. The public site does not enqueue the Dashicons stylesheet or font.
   - Can be placed inside header, footer, or mobile navigation partials stored in the Partials CPT (`asc_boiler_partial`).

### Configure the Default Theme and First-Visit Policy

Edit the two constants at the top of `includes/Core/ThemeShell.php`. The Boiler example uses these settings:

```php
public const DEFAULT_THEME = 'light';
public const DETECT_BROWSER_PREFERENCE = false;
```

| Setting | Supported values | Effect |
| --- | --- | --- |
| `DEFAULT_THEME` | `'light'`, `'dark'` | Sets the PHP fallback and the browser's initial fallback theme. |
| `DETECT_BROWSER_PREFERENCE` | `false`, `true` | Selects the site-default policy or the browser-preference policy, respectively. |

PHP passes both settings into the synchronous head script. With detection disabled, a fresh visit starts and stays in the configured default theme. With detection enabled, the script checks the browser preference only when no valid cookie, local storage entry, or migrated preference exists. If detection is unavailable, it saves the configured default.

Select the corresponding Nginx cache map for the configured default in Section 3. When changing either setting on an existing site, clear and warm the two page-cache variants so the cached HTML includes the updated settings. The preference cookie, local storage fallback, and manual theme toggle work with all four combinations.

With detection enabled, the first eligible request still uses the default cached HTML. A visible switch can occur if the browser preference differs from the default. If neither cookie nor local storage can persist the choice, detection runs on every navigation.

---

## 2. Shortcode & Markup Reference

### Shortcode

Place this shortcode anywhere in your content, templates, or partials:

```text
[example_theme_toggle]
```

### Generated Markup Structure

```html
<span class="example-theme-toggle" role="group" aria-label="Theme">
    <button type="button" class="example-theme-toggle-btn example-theme-toggle-btn--light" aria-pressed="false" aria-label="Light theme">
        <svg class="example-theme-toggle-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M12 3V4M12 20V21M4 12H3M6.31412 6.31412L5.5 5.5M17.6859 6.31412L18.5 5.5M6.31412 17.69L5.5 18.5001M17.6859 17.69L18.5 18.5001M21 12H20M16 12C16 14.2091 14.2091 16 12 16C9.79086 16 8 14.2091 8 12C8 9.79086 9.79086 8 12 8C14.2091 8 16 9.79086 16 12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    </button>
    <button type="button" class="example-theme-toggle-btn example-theme-toggle-btn--dark" aria-pressed="false" aria-label="Dark theme">
        <svg class="example-theme-toggle-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path fill-rule="evenodd" clip-rule="evenodd" d="M8.23129 2.24048C9.24338 1.78695 10.1202 2.81145 9.80357 3.70098C8.72924 6.71928 9.38932 10.1474 11.6193 12.3765C13.8606 14.617 17.3114 15.2755 20.3395 14.1819C21.2206 13.8637 22.2173 14.7319 21.7817 15.7199C21.7688 15.7491 21.7558 15.7782 21.7427 15.8074C20.9674 17.5266 19.7272 19.1434 18.1227 20.2274C16.4125 21.3828 14.3957 22.0001 12.3316 22.0001H12.3306C9.93035 21.9975 7.6057 21.1603 5.75517 19.6321C3.90463 18.1039 2.64345 15.9797 2.18793 13.6237C1.73241 11.2677 2.11094 8.82672 3.2586 6.71917C4.34658 4.72121 6.17608 3.16858 8.20153 2.25386L8.23129 2.24048Z" fill="currentColor"></path></svg>
    </button>
</span>
```

The theme control includes inline sun and moon SVGs. `Front::icon_svg()` owns the inline Dashicons paths for search, close, menu, information, performance, and arrow controls.

---

## 3. Web Server and FastCGI Caching Configuration

> [!IMPORTANT]
> Full-page HTML caches must store exactly two variants per eligible URL, light and dark. Requests without a valid theme cookie use the site's configured default cache variant. Boiler uses light. Sites with an intentional dark default, such as aSolution, keep their dark-default cache and rendering configuration. Save the resolved first-visit theme in the browser so the default cached response stays reusable. Subsequent requests use the cache variant selected by the cookie.

### Nginx FastCGI Setup

#### Step 1: Global HTTP Maps (`nginx.conf`)

Add these maps inside the `http` block. Use the shared cookie name and values across all site layers. Old site-specific preferences migrate in the browser when the shared cookie is absent.

```nginx
map $http_cookie $asc_theme_cookie {
    "~(?:^|;[[:space:]]*)asc_cookie=(?<asc_theme_cookie_value>[^;]*)" $asc_theme_cookie_value;
    default "";
}

map $asc_theme_cookie $asc_theme_light_default {
    ~^asc-dark$ dark;
    default light;
}

map $asc_theme_cookie $asc_theme_dark_default {
    ~^asc-light$ light;
    default dark;
}
```

#### Step 2: Server Block Cache Key

Keep the site's existing cache bypass directives and select the map that matches `ThemeShell::DEFAULT_THEME`. Boiler uses the light-default cache key:

```nginx
fastcgi_cache_key "$scheme$request_method$host$request_uri|$asc_theme_light_default";
```

For a site layer configured with `DEFAULT_THEME = 'dark'`, use:

```nginx
fastcgi_cache_key "$scheme$request_method$host$request_uri|$asc_theme_dark_default";
```

The value of `DETECT_BROWSER_PREFERENCE` does not affect the Nginx map. Existing aSolution sites retain their established dark-default mapping until their own review.

Configure the asc-hosting cache warmer with theme variants enabled, cookie name `asc_cookie`, light value `asc-light`, and dark value `asc-dark`. Keep these same default identifiers when creating another site layer. Clear the existing full-page cache and warm both variants after deployment. Exclude the synchronous initial-theme scripts from JavaScript deferral or aggregation so they run before page content appears.

#### Step 3: Test and Reload Nginx

```bash
sudo nginx -t
sudo systemctl reload nginx
```

#### Step 4: Clear, Warm, and Verify

Deploy the site layer and the matching cache key together. Clear outdated FastCGI HTML and Autoptimize caches, then run the asc-hosting cache warmer with both theme variants enabled.

- Request the same eligible URL with `asc_cookie=asc-light`, `asc_cookie=asc-dark`, and no theme cookie. After warming, all three requests should return a cache hit. The cookieless response should contain the configured default body class and HTML color scheme.
- Test a fresh browser session with each system preference. With the browser-preference policy, both sessions should save and apply their detected preference. With the site-default policy, both should save and display the site's default. Test for a visible first-visit theme switch.
- Confirm the next navigation serves the matching warmed HTML without a theme switch. Test with Autoptimize enabled where applicable.
- Disable cookies while leaving local storage available. Confirm both policies persist the initial or manual choice in local storage and apply it on every navigation. The server should continue serving the warmed default HTML. Check for a recurring flicker when the saved preference differs from the default.
- Re-enable cookies. Confirm the next page saves the local preference as a cookie and removes the fallback. Subsequent requests should use the matching warmed variant.
- Block cookies and local storage together. Check that both policies apply on each new page, manual switches still work for the current page, and storage access errors do not interrupt rendering or the toggle.
- Test a saved light choice on a dark-preferring browser and a saved dark choice on a light-preferring browser. The saved choice should win. Check manual switching, legacy cookie migration, and invalid cookie fallback.
- Keep the dark-default mapping on sites that deliberately default to dark, including aSolution.

---

## 4. Other Caching Platforms

### Varnish Cache

For eligible requests, include the resolved light or dark preference in `vcl_hash`. Use the site's default variant for requests without a valid cookie. Apply the same cookie precedence as the application, using the shared cookie name. Requests with only an old cookie use the default variant and migrate the preference in the browser.

### Cloudflare / CDN Custom Cache Keys

If your CDN plan supports Custom Cache Keys (e.g. Cloudflare Enterprise Cache Rules / Custom Cache Keys):
- Use the resolved light or dark preference in the cache key. Map missing or invalid cookies to the site's default. Store two HTML variants.

#### Fallback: Origin Cache-Control Header

If custom cookie-based cache keys are **not** supported or configured at your CDN edge, you should bypass HTML caching at the CDN edge while allowing static assets (CSS, JS, images, fonts) to remain cached. You can instruct CDNs not to store HTML pages by sending `Cache-Control` headers from your origin PHP handler:

```nginx
location ~ \.php$ {
    ...
    # Prevent edge CDNs without cookie-aware caching from caching HTML responses
    add_header Cache-Control "no-cache, no-store, must-revalidate" always;
    add_header Pragma "no-cache" always;
}
```

With this configuration, static assets are delivered via CDN with long expiry, while HTML is served from origin Nginx FastCGI cache (which correctly partitions cache keys by `$asc_theme_light_default`).

---

## 5. WordPress Caching Plugins

If you use WordPress-level page caching plugins instead of (or in addition to) server-level FastCGI cache, configure them to use the site's default cache variant without a valid theme cookie and separate cache files for the two `asc_cookie` values:

- **WP Rocket**: Use the `rocket_cache_dynamic_cookies` filter hook (or helper plugin) to add `asc_cookie` to the list of dynamic cookies that trigger separate cache files per cookie value.
- **LiteSpeed Cache**: Under *Cache → Cache Settings*, specify `asc_cookie` in the *Vary Cookies* / *Cookie Groups* settings to maintain distinct cache files for each theme state.
- **W3 Total Cache**: Under *Page Cache → Advanced*, configure *Cookie Groups* or add `asc_cookie` to generate separate cache instances based on the cookie value.
- **WP Super Cache / Cache Enabler**: Ensure cookie-based caching / cookie-vary rules include `asc_cookie` so light and dark page renders are not mixed.

---

## 6. How to Remove Light and Dark Mode Switching

Use this process when a site needs one fixed theme. Choose light or dark before making the changes. Remove the switcher, cookie and local storage handling, unused theme variables, and cache variation together.

### Step-by-Step Manual Removal Checklist

1. **Remove Shortcode from Templates & Partials**:
   - In `content/partials/header.html`, remove the `[example_theme_toggle]` shortcode from the desktop navigation list (`<li>[example_theme_toggle]</li>`) and remove the `<div class="example-header-drawer-footer">` container from the mobile navigation drawer.

2. **Remove PHP Shortcode Handler & Registration**:
   - In `includes/Front/SiteFront.php`, remove the `render_theme_toggle_shortcode()` method.
   - In `includes/Front/RegisterShortcodes.php`, remove `add_shortcode( 'example_theme_toggle', array( $site_front, 'render_theme_toggle_shortcode' ) );`.
   - Keep `Front::icon_svg()` and `[example_icon]`. Search, close, menu, and other controls still use them.

3. **Simplify Server-Side Body Class & HTML Attributes**:
   - In `includes/Front/Front.php`, simplify `filter_body_class()` to return your fixed theme class (e.g., `example-site-light` or `example-site-dark`) without calling `ThemeShell::get_color_scheme()`.
   - In `includes/Core/ThemeShell.php`, remove the theme configuration constants, `get_color_scheme()`, and the two initial-theme scripts and hardcode the `color-scheme` attribute (e.g., `style="color-scheme: dark"` or `style="color-scheme: light"`) on `<html>`.

4. **Remove Client-Side JavaScript**:
   - In `assets/front/front.js`, delete the `initThemeToggle()` function and remove the `initThemeToggle();` call from `init()`.

5. **Clean Up CSS**:
   - In `assets/front/front.css`, delete the `.example-theme-toggle`, `.example-theme-toggle-btn`, and `.example-header-drawer-footer` rule blocks.
   - If consolidating to a single theme, you can merge the desired variables directly into `body` and remove the `body.example-site-dark` override block.

6. **Simplify Server Caching**:
   - In your Nginx site configuration, remove the theme map suffix from `fastcgi_cache_key`.
   - Keep shared theme maps while any enabled site config references them.

7. **Verify the Fixed Theme**:
   - Search for `example_theme_toggle`, `initThemeToggle`, `asc_cookie`, `example-site-light`, and `example-site-dark`.
   - Keep only the fixed theme class and the CSS variables required by that theme.
   - Test uncached and cached pages at mobile and desktop widths.

---

### Copy-Paste AI Prompt for Automated Removal

Replace `[light|dark]` with the fixed theme before using this prompt:

```text
Please remove the theme toggle functionality completely from this site layer plugin and set the site to a fixed [light|dark] theme:

1. Partials: Remove [example_theme_toggle] from content/partials/header.html (both desktop nav and mobile drawer).
2. Shortcodes: Remove render_theme_toggle_shortcode() from includes/Front/SiteFront.php and unregister [example_theme_toggle] in includes/Front/RegisterShortcodes.php.
3. PHP Classes: In includes/Front/Front.php (filter_body_class) and includes/Core/ThemeShell.php, remove the theme configuration constants, get_color_scheme(), its callers, and both initial-theme scripts, and set the body class and html color-scheme to fixed [light|dark].
4. JavaScript: In assets/front/front.js, remove initThemeToggle() and its call from init().
5. CSS: In assets/front/front.css, remove the .example-theme-toggle, .example-theme-toggle-btn, and .example-header-drawer-footer CSS rules.
6. Icons: Keep Front::icon_svg() and [example_icon]. Other interface controls use the shared inline Dashicons renderer. The theme selector's inline SVGs are removed with its shortcode.
7. Caching: Remove the theme cookie from page-cache variation and cache keys after the application no longer reads it.
8. Verification: Search for remaining theme-toggle and cookie references. Run php -l on all modified PHP files and check assets/front/front.js syntax.
```
