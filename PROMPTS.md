# aS.c AI Boiler Prompts

Replace every bracketed value before using a prompt.

## Create a New Site Layer Plugin

Do not activate `asc-ai-example` on the target WordPress site when building a new site layer. Use `asc-ai-example` as a reference only, build your new plugin first, and then activate and import the new plugin into a clean WordPress database. If you already activated and synced `asc-ai-example`, use the cleanup prompt below after creating your new plugin.

```text
Create a new standalone WordPress site layer plugin using asc-ai-example as the reference implementation.

Project values:
- Site name: [SITE NAME]
- Plugin name: [PLUGIN NAME]
- Plugin directory slug: [PLUGIN-SLUG]
- PHP namespace: [VENDOR\\PROJECT]
- PHP symbol prefix: [project_prefix]
- WordPress option and metadata prefix: [_project_prefix]
- Text domain: [plugin-slug]
- Custom post types and rewrite slugs: [LIST EACH POST TYPE AND SLUG]
- Default theme for sites with light and dark mode: [LIGHT OR DARK]
- First-visit theme policy: [SITE DEFAULT OR BROWSER PREFERENCE]
- Fonts: [SYSTEM FONTS OR GOOGLE FONT NAMES AND WEIGHTS]

Copy the required site-layer architecture into a new plugin directory. Replace every example-specific identifier, including "Example", "example", "ASC_AI_EXAMPLE", "ASC\\AI_EXAMPLE", option names, metadata keys, CSS classes, JavaScript selectors, shortcode names, hook names, asset handles, site-specific cookies, post type names, rewrite slugs, and translation domains. Do not rename identifiers owned by WordPress or asc-ai-plugin. Keep the shared theme cookie `asc_cookie` and its values `asc-light` and `asc-dark` for compatibility with the asc-hosting cache warmer and shared Nginx configuration.

Keep the core structural foundation as a starting point: the `header.html`, `footer.html`, and `contact-call-to-action.html` partials, plus core pages the project needs (`home.html`, `about-us.html`, `contact-us.html`, `privacy-policy.html`, `page-not-found.html`, and `blog.html` if used). Remove all example blog posts, all example portfolio custom post type posts (and the portfolio CPT registration, templates, shortcodes, and content files unless the new site needs a portfolio), and all unused example partials (such as `agency-boiler.html` and `blog-boiler.html`). Remove their companion excerpt and SEO description files, unused example media files, unused taxonomy terms, media bindings, and post metadata from the content directory and content/content-manifest.json. Include only project-specific content in the manifest. Check the final manifest for orphaned files, metadata, taxonomy terms, media bindings, and example content before import.

If the site supports light and dark themes, follow THEME_TOGGLE.md. Set DEFAULT_THEME and DETECT_BROWSER_PREFERENCE at the top of ThemeShell.php to the selected values. Match the full-page cache mapping to DEFAULT_THEME. Without a valid saved or migrated preference, use the selected first-visit policy. Site default is the reference implementation and saves the chosen default regardless of browser preference to avoid a first-visit theme switch. Set DETECT_BROWSER_PREFERENCE to true when the project requests browser preference detection. Both policies attempt to save the shared asc_cookie cookie during the initial visit and respect its value on subsequent visits. If cookies are blocked, use local storage under the same key where available. Restore the cookie and remove the fallback when cookies become available. If both storage mechanisms are blocked, apply the first-visit policy on each page. Never bypass or change the default HTML cache variant due to blocked cookies. Keep manual switching, synchronous initial theme scripts, and two cache variants. Enable the asc-hosting cache warmer theme variants with their default cookie name and values.

Keep the new site layer fully functional when asc-ai-plugin is inactive. Register content-sync filters only as optional integration points. Update Composer autoloading, the plugin header, constants, namespaces, documentation, and content paths. Search the finished plugin for remaining example-specific identifiers and report any intentional matches. Run PHP syntax checks on every PHP file.

If custom Google Fonts are specified, download the required `.woff2` files directly into `assets/fonts/` inside the new site layer plugin (do not use an external font loader or runtime Google Fonts CDN links). Declare `@font-face` rules with `font-display: block;` and relative `url('../fonts/...')` paths in `assets/front/front.css` so WordPress, asset optimizers, and CDNs serve and cache them locally, then update the CSS font variables to use them. Preload the 1 or 2 primary above-the-fold `.woff2` font files in `<head>` with `<link rel="preload" href="..." as="font" type="font/woff2" crossorigin>` so the browser starts fetching them before parsing `front.css`.
```

### Organization and Contact Setup

When setting up a new site layer, populate the top-level `organization` object in `content/content-manifest.json` with approved business details and place `[example_org]` shortcodes (using your project prefix) only in the footer, header, or contact page markup where each field should appear.

- **Manifest `organization` fields**:
  - `name` (string): Public organization name (reuses Yoast organization name or WordPress site title when blank)
  - `business_type` (string): `Organization` (default), `LocalBusiness`, `HomeAndConstructionBusiness` (plumber, handyman, trades, landscaping), `LegalService`, `Physician`, `Dentist`, `MedicalClinic`, or `Church` (use `example_organization_schema_types` filter for niche subtypes like `Plumber`)
  - `url` (string): Optional organization URL override (leave blank to use the WordPress Site URL; set only when the site is a subdomain or demo for a parent organization)
  - `logo` (string): Relative filename under `content/media/` (for example, `logo.png`), resolved to its attachment ID at runtime when Yoast does not supply a logo; minimum 112x112px, recommended 512x512px PNG, JPG, or WebP
  - `phone` (string): Public phone number
  - `phone_24h` (string): 24-hour phone number (emits a `ContactPoint` in schema on both `Organization` and `LocalBusiness`)
  - `fax` (string): Fax number (emits `faxNumber` in schema)
  - `email` (string): Public email address
  - `address` (string): Postal address (leave blank or city/state only for home-based service-area businesses)
  - `hours` (string): Business hours (not used for plain `Organization` schema; use Schema.org format such as `Mo-Fr 09:00-17:00`, one range per line)
  - `area_served` (array of strings): Cities, counties, or regions served (`areaServed`, ideal for home-based field services)
  - `price_range` (string): Optional price range (`priceRange`, for example `$$`, on `LocalBusiness` types)
  - `map_url` (string): Google Maps or location URL (`hasMap`)
  - `latitude` / `longitude` (strings): Geo coordinates (`GeoCoordinates`) for brick-and-mortar locations
  - `specialties` (array of strings): Services or specialties (`medicalSpecialty` for medical types, `knowsAbout` for other types)
  - `social_urls` (array of strings): Social profile URLs
- **Shortcode syntax**: `[example_org field="phone"]`, `[example_org field="phone_24h"]`, `[example_org field="fax"]`, `[example_org field="email"]`, `[example_org field="address"]`, `[example_org field="hours"]`, `[example_org field="area_served"]`, `[example_org field="price_range"]`, `[example_org field="map_url"]`, `[example_org field="latitude"]`, `[example_org field="longitude"]`, `[example_org field="specialties"]`, `[example_org field="logo"]`, `[example_org field="name"]`, `[example_org field="social_urls"]`. Shortcodes output plain text by default so you can embed them directly inside existing markup, `tel:`/`mailto:` links, and site styling. Optional attributes: `link="true|false"` (defaults to `false`; pass `link="true"` to emit `<a>` or `<ul>` markup), `label="Phone: "` (hidden when value is empty), `class="..."`. Missing or empty values return empty output.
- **Inherited defaults**: When left blank, `name` inherits from Yoast SEO or the WordPress Site Title, `url` inherits from the WordPress Site URL, `logo` inherits from Yoast SEO or the WordPress Site Icon, and `social_urls` inherits from Yoast SEO social profiles. Blank optional fields are omitted from schema and shortcodes automatically.

### Social profile icons

Replace the example GitHub repository URL in `organization.social_urls` with the client’s approved profile URLs. Use an empty array if none are available. Remove the demo GitHub icon from the footer unless the client uses GitHub. Keep the framework credit separate from the client’s social profiles.

Use the new site prefix for the shortcodes and filter below. Keep the network keys unchanged. Save one full HTTPS URL per line in **Organization & Identity → Social Profile URLs**. An empty list falls back to Yoast social profiles.

- Use `[example_social_icon network="facebook"]` and `[example_social_icon network="instagram"]` in a shared partial to choose the icons and their order. Each uses the first matching URL. Reuse the partial in the footer and on the contact page so the owner can change both destinations from Settings.
- Use `[example_social_icons]` where the client wants all recognized URLs in Settings order. Omit unknown networks and missing links. Keep `[example_org field="social_urls"]` for plain text.
- Preserve the bundled Facebook, Instagram, LinkedIn, YouTube, TikTok, X, Threads, Bluesky, Pinterest, and GitHub icons. Their keys are `facebook`, `instagram`, `linkedin`, `youtube`, `tiktok`, `x`, `threads`, `bluesky`, `pinterest`, and `github`. Match domains and subdomains, including twitter.com for X, threads.com and threads.net for Threads, and bsky.app for Bluesky.
- Register additional networks through the site’s equivalent of `example_social_networks`. Add a unique lowercase key with a `label` for screen readers, a `domains` array of hostnames, and a `path` string containing SVG path data for a 24 × 24 viewBox. Return the full array. Use the key in the individual shortcode to place the new icon.
- Keep the partial filenames, keys, and organization URLs in the content manifest current. Import the updated partials and organization settings. Test each icon in both locations after changing a URL. Check that the icons wrap on narrow screens.

## Clean Up an Already-Synced Example Database

Use this prompt when `asc-ai-example` was already activated and synced into WordPress before creating the new site layer plugin.

```text
Clean up leftover asc-ai-example content from this WordPress database after switching to [PLUGIN-SLUG].

1. Verify that [PLUGIN-SLUG] is active, its companion slug is set in aS.c AI Boiler > Settings, and Import Cleanup is enabled.
2. Run a confirmed Import in aS.c AI Boiler > Import / Export so WordPress trashes any synced posts, pages, and partials whose .html files were removed from [PLUGIN-SLUG]/content/, and deletes any boiler-managed media attachments whose files were removed from [PLUGIN-SLUG]/content/media/.
3. Remove any remaining example content that Import Cleanup cannot see because its post type was unregistered or its files were never in [PLUGIN-SLUG]:
   - Permanently delete any leftover `example_portfolio` posts and their postmeta/term relationships (`wp post delete $(wp post list --post_type=example_portfolio --post_status=any --format=ids) --force`).
   - Permanently delete any leftover example `post` entries, unused `page` entries, or unused `asc_boiler_partial` entries (such as `agency-boiler` and `blog-boiler`) that are not in `[PLUGIN-SLUG]/content/content-manifest.json`, including items in Trash.
   - Delete any unused example taxonomy terms left in `category` or `post_tag` that are not declared in `[PLUGIN-SLUG]/content/content-manifest.json`.
4. Run Detect Differences in aS.c AI Boiler > Import / Export and confirm zero remaining differences.
```

## Generate Complete Content Manifest Metadata

```text
Review the site layer's registered content types and every file under its content directory. Generate or update content/content-manifest.json without removing unrelated valid data.

For each page, post, and registered custom post type, include the correct post_type, title, slug, filename, and date_gmt. Include excerpt, categories, tags, featured media bindings, registered custom post metadata, and all applicable provider-neutral SEO fields: meta_description, social_description, x_description, social_title, x_title, focus_keyphrase, and primary_category. Add top-level category and tag taxonomy rows with a slug, name, and concise archive description for every used term.

Store description text in the matching companion directories and reference each .txt filename from the manifest. Use category and tag slugs with names. Store primary_category as the slug of a category assigned to that post. Use portable slugs or filenames instead of WordPress database IDs.

Preserve the sync contract. Omit a field when import must leave its current WordPress value unchanged. Use an empty inline value or an empty referenced companion file when import must clear an existing value. Validate JSON, confirm every referenced file exists, and report missing source information instead of inventing facts.
```

## Remove Light and Dark Mode Switching

The maintained removal prompt and cache cleanup checklist live in [THEME_TOGGLE.md](THEME_TOGGLE.md#6-how-to-remove-light-and-dark-mode-switching). The prompt preserves the shared inline icon renderer because search, close, menu, and other controls also use it.
