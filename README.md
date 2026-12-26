# aS.c AI Boiler Framework

aS.c AI Boiler is a WordPress framework for building custom websites with an AI-assisted desktop workflow. It stores site content and configuration in source-controlled files while preserving WordPress as the content management system.

The framework separates reusable content synchronization from project-specific design. Each site layer owns its presentation, post types, templates, and content files. The synchronization plugin moves content and metadata between those files and the WordPress database without requiring direct database edits.

## Packages

| Package | Purpose |
|---|---|
| `asc-ai-plugin` | Imports, exports, backs up, and compares WordPress content, media, custom metadata, and SEO data. It can remain inactive on production sites when synchronization is not needed. |
| `asc-ai-example` | Provides a standalone reference site layer with its own theme shell, pages, blog, Portfolio post type, partials, content manifest, and front-end design. Use it as the starting point for a project-specific site layer. |
| `asc-ai-theme` | Provides the minimum WordPress theme files required to run the example site layer. Site layers can also run with other themes or page builders. |

The example site layer and content synchronization plugin work independently. A project can use the site layer without activating the synchronization plugin on every request.

See [`ARCH.md`](ARCH.md) for detailed architecture and [`STYLE.md`](STYLE.md) for project code style.

## How It Works

1. Create a project-specific site layer from `asc-ai-example`.
2. Build the design and content locally with your preferred AI development tools, then import the content files into WordPress.
3. Continue editing through either the project files or the WordPress dashboard. Use difference detection before importing or exporting changes in either direction.
4. Commit the portable site layer, content manifest, and content files to source control. Deploy the site layer without requiring the synchronization plugin to remain active.

## Live Preview

You can preview the framework in action by visiting the example site at [boiler.asolution.company](https://boiler.asolution.company).

## Benefits

- **AI-Assisted Desktop Development**: Develop the design and content of your website locally utilizing AI tools on your desktop.
- **Source Control**: Put your entire website design and content under version control.
- **Portability**: Makes the website design and content fully portable, allowing it to be easily migrated to a live staging or production environment.
- **Metadata Management**: Define essential metadata alongside your content to drastically reduce setup time. The content synchronization tool supports:
  - Title & Slug
  - Categories & Tags
  - Primary Category (Yoast)
  - Excerpt
  - Publication Date
  - Custom Post Meta (raw values and portable slug/media lists)
  - SEO Meta Description (Yoast)
  - Social Description (OpenGraph) (Yoast)
  - X Description (Twitter) (Yoast)
  - Social Title (OpenGraph) (Yoast)
  - X Title (Twitter) (Yoast)
  - SEO Focus Keyphrase (Yoast)
  - Category and tag names and descriptions
  - Media alt, title, caption, and description
  - Featured images (with automatic support for social media Open Graph & X images at 1200x627 or matching aspect ratio)
- **CMS Flexibility**: The synchronization tool allows WordPress to still be used normally as a CMS to add and edit posts, pages, and media directly in the dashboard.

## Categories, Tags, and Archive Pages

Use categories for broad content sections. A post or custom post type can have several categories, but its `primary_category` identifies the main category for SEO providers such as Yoast. Use tags for narrower topics that connect related content across categories.

The example site renders Blog and Portfolio as navigation pills that link to their main listing pages. They are not WordPress taxonomy terms and do not create tag archives. Category pills appear after the listing-page pill, with the primary category first. Category archives include both blog posts and Portfolio entries.

The top-level `taxonomies` object in `content-manifest.json` stores source-controlled category and tag names and descriptions. Import creates missing declared terms and updates declared values. A missing taxonomy row or field preserves the existing WordPress value. An empty declared description clears it. Export writes terms assigned to synchronized content, and Detect Differences compares declared values with WordPress.

```json
{
    "taxonomies": {
        "category": [
            {
                "slug": "small-business",
                "name": "Small Business",
                "description": "Websites and local search guidance for small businesses."
            }
        ]
    }
}
```

The example category archive header uses a full-width, borderless surface like the About Us page. Its centered flex layout is limited to 800px. A compact left column identifies the archive as a Blog Topic or Portfolio Category. The larger right column shows the category name as the page heading followed by the synced WordPress description. Use `[example_taxonomy_description]` without attributes on a category archive, or provide a term on a custom layout, such as `[example_taxonomy_description taxonomy="category" slug="small-business"]`.

## Content Synchronization Mechanics

Understanding how static content files interact with WordPress is key to a smooth development workflow:

1. **File Modification Timestamps & Suggestions**: When detecting differences, the sync tool compares the file modification time on disk with the WordPress post modification timestamp (`post_modified_gmt`). If the file on disk is newer, the tool suggests **Import**; if WordPress is newer, it suggests **Export**; if timestamps match, it prompts a manual review.
2. **File Normalization**: Canonical export form standardizes line endings (CRLF to LF), strips UTF-8 BOM markers, and trims outer whitespace. Detecting minor byte differences between raw disk files and canonical format triggers automatic normalization.
3. **Noise Reduction in Difference Alerts**: Detect Differences isolates actual content and metadata divergence for individual item alerts, while grouping files that only need timestamp or whitespace normalization into an aggregated summary by post type.
4. **Dynamic Manifest Auto-Population**: When you add new posts, pages, custom post types, or media in the WordPress dashboard and run an Export, the synchronization tool automatically writes them into `content-manifest.json`. Similarly, dropping new HTML files on disk without manifest entries allows Import fallback creation, after which the manifest is automatically regenerated.
5. **AI Desktop Workflow**: You can have AI generate `content-manifest.json` entries directly (titles, slugs, publication dates, taxonomies, media bindings, custom post meta) so that running Import on a fresh WordPress install instantly sets up the entire site without manual dashboard clicking. Subsequent exports ensure canonical slug sanitization and synchronized GMT timestamps.

Every import-ready content change must update `content/content-manifest.json` in the same change. Add every applicable stable field, including companion files, SEO metadata, taxonomies, media records, media bindings, and supported post metadata. Use portable slugs and filenames instead of WordPress-assigned IDs. This requirement lets a fresh WordPress installation import a complete content record without a preparatory export.

### Home and Privacy Policy Pages

The sync plugin identifies the Home page by the exact filename `content/pages/home.html`. Import creates or updates that page, publishes it, sets `show_on_front` to `page`, and sets `page_on_front` to the page's WordPress ID. This works even when the manifest has no Home row. Export writes the selected static front page to `home.html`.

The manifest row for `home.html` stores its title, slug, date, and other content metadata. It does not contain a front page flag. Keep the row in `content/content-manifest.json` for a complete import-ready site, but use the `home.html` filename to select the front page. The same filename rule applies to `content/pages/privacy-policy.html`: import publishes the page and assigns its ID to WordPress's privacy policy setting.

## Additional Notes

- **Theme and Builder Compatibility**: While AI can be used to directly modify a theme, this framework is designed for greater portability. It decouples the design and content, allowing you to use any theme or site builder alongside the framework without locking your AI-generated assets into a specific theme structure.
- **Non-Portable Identifiers**: Some third-party plugins use database-generated numeric IDs that differ across environments (for example, Fluent Forms form IDs). Because `content-manifest.json` avoids storing WordPress database IDs for portability, site layers should be designed to resolve these references dynamically (e.g., looking up forms or items by title/slug) rather than hardcoding numeric IDs.
- **Risk Mitigation vs Direct Database Edits**: AI could technically be prompted to directly modify a database, but that exposes significant security risks, requires manual database exports and imports, and loses the crucial ability to put your website content under source control. This boilerplate solves that by storing content in flat files.
- **Source Control is Crucial**: The synchronization tool makes its best recommendations for importing and exporting, but it may not always make the correct guess. Disabling the import/export of an item could cause data loss if data is simultaneously exported and imported. Putting your content under source control protects against these edge cases; if a WordPress administrator makes a mistake or overwrites content, they can simply revert the files via version control and re-import from the plugin files.
- **Performance Optimization**: The synchronization tool itself can be deactivated in production environments to make the website lean and eliminate unnecessary backend overhead.
- **Custom Design Advantages**: Building a custom design with this framework significantly reduces the overhead of loading bloated features that might never be used, allowing for full customizations and improved page load speeds.
- **Theme Toggle & Server Caching**: Full-page caches store a light and dark HTML variant. The example serves and saves light on a fresh visit regardless of browser preference, avoiding an initial theme switch. The `asc_cookie` cookie stores the selected theme for one year so subsequent requests load the matching cached HTML directly. If cookies are disabled, local storage preserves the theme preference where available while the server serves the default variant. Set the default theme and optional browser preference detection in `ThemeShell.php`. Detection can produce a visible theme switch on the first visit. See [`THEME_TOGGLE.md`](THEME_TOGGLE.md) for configuration details and a copy-ready prompt that removes light/dark theme switching and its cache variation for a fixed-theme site.

## Limitations

- **Conceptual Product**: This is a new conceptual framework. While it has been successfully developed utilizing the example site and two other production sites, it is still evolving. Updates to the core framework may require significant redevelopment of your existing sites.
- **Technical Expertise Recommended**: In theory, this framework can be used by non-technical WordPress users, but it is highly recommended to have technical skills. You should be comfortable looking at code, copying error log messages, and actively guiding the AI on architecture decisions.
- **Explicit Reviews Required**: AI output should not be trusted blindly. It is recommended to do explicit reviews for maintainability, performance, security, accessibility, and other architectural standards.
- **Time Investment**: Using AI to develop a custom site is still a time-consuming process that requires constant testing, iteration, and guidance.

## Requirements

- WordPress 5.0+ (Tested up to 7.0.2)
- PHP 8.1+ (Tested up to 8.3)
- Composer (for autoloader)

Yoast SEO is the recommended SEO plugin. The content synchronization tool includes a Yoast provider for importing, exporting, and comparing the provider-neutral SEO fields declared in `content-manifest.json`.

## Setup

Run composer install in plugin directories:

```bash
cd asc-ai-plugin && composer install
cd ../asc-ai-example && composer install
```

`asc-ai-example` (`aS.c AI Boiler Example`) can be activated in WordPress and will function fully on its own. When `asc-ai-plugin` (`aS.c AI Boiler Plugin`) is active, use the Content Sync settings in WP Admin to synchronize static content files with the database.

## Starting a New Project

When starting a new website project, it is highly recommended to:

1. Create a dedicated repository for your new project.
2. Add the path to the `asc-ai-boiler` framework repository into your project directory so the AI can reference the framework's architecture and code.
3. If you soft-link the framework repository in your project, add it your project's `.gitignore` to prevent committing the framework into your site's repository.
4. Have your AI agent create your site layer plugin with your own slug name and website name, using `asc-ai-example` as a reference.

Copy-ready prompts for site-layer setup and content manifest generation are available in `PROMPTS.md`.

## Verification

```bash
find . -name "*.php" -exec php -l {} +   # syntax check
```

The first automated integration tests live in `tests/asc-ai-plugin/`, outside the deployable `asc-ai-plugin/` directory. They require PHPUnit and the WordPress test library. Set `WP_TESTS_DIR` to the WordPress test library path, then run `phpunit -c phpunit.xml.dist`. Continue manual WordPress and Yoast testing for full admin and indexable behavior.

## Security Hardening

### Restricting Access to Raw Content Files

The `content/` subdirectory in site layer plugins contains raw `.html`, `.json`, and `.txt` files used by the sync system. If you sync drafts or private posts, these files could potentially be fetched directly by browsers bypassing WordPress permissions.

To prevent direct download of these files, it is recommended to configure your web server to block access to these extensions inside the content folder.

#### Apache (.htaccess)

You can place a `.htaccess` file inside `asc-ai-example/content/` with the following contents:

```apache
<FilesMatch "\.(html|json|txt)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order deny,allow
        Deny from all
    </IfModule>
</FilesMatch>
```

#### Nginx Configuration

Add the following rule to your server configuration block:

```nginx
location ~* /wp-content/plugins/asc-ai-example/content/.*\.(html|json|txt)$ {
    deny all;
    access_log off;
    log_not_found off;
}
```

## Release Notes

### What's New in v1.6.0

- **Business settings**. Manage contact details, location, hours, and social profiles in the example settings page. Import and export these values through the manifest’s `organization` section. The site shares business details with search engines through Yoast SEO or standalone JSON-LD.
- **Social icons**. Use `[example_social_icon network="github"]` for one network or `[example_social_icons]` for all recognized profiles in Settings order. The example supports ten networks. See [Social profile icons](PROMPTS.md#social-profile-icons) for setup and extensions.
- **Media cleanup**. A confirmed import deletes managed attachments whose source files are missing. Export removes orphaned media files from the site layer.
- **Site layer download**. Use **Download site layer plugin** on the Sync page to save the active site layer as a ZIP file.

### What's New in v1.5.0

- **Home and Privacy Policy Import**: Import replaces existing page content, publishes both pages, sets Home as the static front page, and assigns the Privacy Policy page in WordPress settings. It recognizes `home.html` even when its manifest row is missing, ignores a stale front page ID when WordPress shows latest posts, and restores a trashed Home page before creating a new one.
- **Portable Portfolio Galleries**: Gallery metadata now stores media filenames or attachment slugs. Existing galleries stored with attachment IDs remain readable.
- **Aligned Package Versions**: Updated `asc-ai-example`, `asc-ai-plugin`, and `asc-ai-theme` to 1.5.0.

### What's New in v1.4.2

- **Inline SVG Icons**: Added `SvgIcons` to render Font Awesome arrows, chevrons, and external-link icons without an icon font. Kept the Fast WordPress and theme toggle icons.
- **System Theme Preference**: Introduced automatic system preference detection for visitors without a saved choice. The example now saves its configured light default on a fresh visit.
- **Design Updates**: Refined the FAQ accordion, card image corners, border and pill colors, button icons, footer width, and scroll-to-top control. Updated the theme FAQ answer.
- **Aligned Package Versions**: Bumped `asc-ai-example`, `asc-ai-plugin`, and `asc-ai-theme` to 1.4.2.

### What's New in v1.4.1

- **Complete Content Manifests**: Added mandatory agent and architecture guidance that requires import-ready content changes to include all applicable `content/content-manifest.json` metadata in the same change. Manifest relationships must use portable slugs and filenames instead of WordPress-assigned IDs.
- **Inline Front-End Icons**: Finished inlining the sun and moon theme-toggle icons and inlined the SVG favicon as a data URI. Removed duplicate WordPress Site Icon output to prevent separate icon and cropped favicon downloads on public pages.
- **Unified FAQ Surfaces**: Combined each FAQ question and answer under one shared border and surface. Increased the light-mode border contrast.

### What's New in v1.4.0

- **Provider-Neutral SEO Sync**: Made the content manifest SEO contract independent of any SEO plugin and added Yoast SEO as the first provider.
- **Complete Yoast Metadata Import**: Fixed import, export, and difference detection for all declared Yoast metadata. Added portable primary-category synchronization by category slug.
- **Complete Example Metadata**: Extended the example site to demonstrate every current content-manifest metadata feature, including SEO descriptions, social and X metadata, focus keyphrases, taxonomy descriptions, categories, tags, primary categories, custom post metadata, and media relationships.
- **Reusable Project Prompts**: Added prompts for creating a project-specific site layer, generating complete content manifest metadata, and removing light/dark mode switching for a fixed-theme site.
- **Category Archives**: Added manifest-backed category descriptions, linked category pills, combined post and Portfolio archive grids, and two-column archive headers with reusable description output. Blog and Portfolio navigation pills link to their main listing pages.
- **Front-End Performance and Accessibility**: Removed front-end jQuery and Dashicons font dependencies, rendered required Dashicons paths as inline SVG, added responsive hero image output, corrected contextual card heading levels, improved link names, and increased dark-mode contrast.

### What's New in v1.3.0

- **Theme Toggle and Dark Mode Support**: Added a cookie-persisted light/dark theme toggle to `asc-ai-example`. PHP evaluates explicit theme cookies (`asc_cookie`) on the server to prevent a flash of the wrong theme. The reusable `[example_theme_toggle]` shortcode provides accessible inline theme controls.
- **Cache Compatibility and Guidance**: Added documentation and Nginx FastCGI configuration guidelines (`THEME_TOGGLE.md`) for ensuring page caches partition cached HTML responses by theme.

### What's New in v1.2.1

- **Reliable Media Binding and Featured Images**: Resolved an issue where newly imported media attachments were not bound to posts during import due to in-memory media cache timing. Improved post lookups across standard posts and custom post types.

### What's New in v1.2.0

- **Custom Post Meta Synchronization**: Added support for synchronizing custom post meta fields through `content-manifest.json` and the `asc_ai_boiler_post_meta_sync_keys` filter. The sync supports raw values and portable comma-delimited media or post slug lists.
- **Featured Post Settings**: Added a Featured post setting for Portfolio and Blog post types in `asc-ai-example`, with one featured item per post type.
- **Normalization Summaries and Accurate Counters**: Summarized normalization messages and separated file formatting changes from WordPress post update counters.
- **Noise Reduction in Difference Alerts**: Limited individual difference alerts to content changes and grouped timestamp or whitespace normalization notices.
