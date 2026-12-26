# LOG.md

Running log of architectural and design decisions. Newest entries at top.

### Version 1.6.0
- **[asc-ai-example] Social icons**: Added ten inline SVG icons, the `[example_social_icon]` and `[example_social_icons]` shortcodes, and the `example_social_networks` filter. The footer demonstrates GitHub using the repository URL in organization settings.
- **[asc-ai-plugin] Media Cleanup**: Added orphan WordPress media cleanup on confirmed Import (deleting boiler-managed attachments with `_asc_ai_boiler_media_path` whose files are missing from `content/media/`) and orphan disk media cleanup on Export finalization.
- **[asc-ai-plugin] Site Layer Export**: Added an authenticated **Download site layer plugin** button on the Sync page that streams the active companion site layer directory as a `.zip` archive while excluding `.git/`, `node_modules/`, `.cursor/`, and `.DS_Store`.
- **[asc-ai-plugin & asc-ai-example] Organization & Contact**: Added **Organization & Identity** and **Contact & Location** cards to the example settings page (styled to match the sync plugin), two-way `organization` sync in `content/content-manifest.json` via `Admin\OrganizationSync`, the `[example_org]` shortcode with empty-value hiding, and `Front\OrganizationSchema` extending Yoast SEO Free's `Organization`/`LocalBusiness` graph or outputting standalone JSON-LD when Yoast is inactive.
- **[repo] Release**: Updated the example plugin, sync plugin, and bare theme to 1.6.0.
- **[asc-ai-plugin] Import**: Skip primary category updates when the manifest value is empty and WordPress already has no primary category set (handling Yoast SEO's `-1` default). Only log the static front page message when the front page or reading setting actually changes.
- **[asc-ai-example] Theme caching**: Use two HTML cache variants, light and dark, keyed by the shared `asc_cookie` cookie. Serve the default light variant when the cookie is missing or invalid. PHP and Nginx match the exact cookie name and value.
- **[asc-ai-example] Theme preference**: Save the light theme on a fresh visit to avoid a visible theme switch. Preserve saved choices and migrate the legacy `asc-cookie` cookie. Use synchronous scripts to apply stored preferences. Configure the default theme and optional browser preference detection through two class constants in the document shell. Fall back to local storage when cookie writes fail and restore the cookie when available.
- **[repo] Documentation**: Document the site-default and optional browser-preference policies, shared cache keys, cache warming, and first-visit behavior. Update the site-layer creation prompt, architecture guide, brand kit, README, Home FAQ, and privacy policy.

### Version 1.5.0
- **[asc-ai-plugin] Import & Export Batching**: Batched media file processing and database writes into distinct AJAX phases during import and export. Processing media files in batches of 5 prevents PHP timeouts and memory limits caused by intensive image resizing and thumbnail generation.
- **[repo] Release**: Updated the example plugin, sync plugin, and bare theme to 1.5.0.
- **[asc-ai-plugin] Import**: Reused existing Home and Privacy Policy pages, including WordPress's draft Privacy Policy. Import now publishes both pages, sets Home as the static front page, and assigns the Privacy Policy page in WordPress settings. Home import uses the `home.html` filename even when its manifest row is missing, ignores a stale front page ID while WordPress shows latest posts, restores a previously trashed Home page, and creates new Home pages with the canonical `home` slug.
- **[asc-ai-example] Gallery**: Stored portable media filenames or attachment slugs for Portfolio galleries. Import and export preserve these values, while gallery display resolves them to attachment IDs. Existing ID-based galleries remain readable.

### Version 1.4.2
- **[repo] Release**: Bumped the example plugin, sync plugin, and bare theme to 1.4.2.
- **[asc-ai-example] Icons**: Added `Front\SvgIcons` for inline Font Awesome arrows, chevrons, and external-link icons. Replaced arrow characters in buttons. Kept the Fast WordPress Dashicon and existing light and dark theme icons.
- **[asc-ai-example] Theme**: Made the no-cookie theme follow the visitor's system preference, including changes made while the page is open. Explicit choices remain stored in a cookie. Updated cache guidance to separate automatic, light, and dark responses.
- **[asc-ai-example] Interface**: Made the FAQ an accordion with 18px questions and answers, a five-pixel state border, and a right chevron. Refined card images, borders, pills, button icons, footer width, and the wide-screen scroll-to-top control.
- **[asc-ai-example] Content**: Revised the theme FAQ answer to explain system preference and cookie-aware caching without server-specific instructions.

### Version 1.4.1
- **[repo] Content contract**: Added mandatory guidance to `AGENTS.md` and `ARCH.md` that requires every import-ready content change to update `content/content-manifest.json` with all applicable portable metadata in the same change.
- **[asc-ai-example] Performance**: Finished inlining the sun and moon theme-toggle icons, inlined the SVG favicon as a data URI, and suppressed duplicate WordPress Site Icon output. These changes remove the separate `sun.svg`, `moon.svg`, `performance.svg`, and cropped performance icon requests from public pages.
- **[asc-ai-example] Interface**: Merged each FAQ question and answer into one bordered surface and increased light-mode FAQ border contrast.

### Version 1.4.0
- **[asc-ai-plugin] Feature**: Added provider-aware SEO manifest synchronization for meta descriptions, social descriptions, X descriptions, social titles, X titles, focus keyphrases, and primary categories across import, export, and difference detection.
- **[asc-ai-plugin] Architecture**: Moved Yoast metadata names behind the `SeoSync` adapter and filters. Restore now persists SEO metadata before the post update used for Yoast indexable rebuilding.
- **[asc-ai-example] Content**: Completed the example manifest SEO data for pages, posts, and Portfolio entries, including social and X descriptions, social and X titles, focus keyphrases, and applicable primary categories.
- **[asc-ai-plugin] Taxonomies**: Added import, export, and difference detection for category and tag names and descriptions in the top-level content manifest taxonomy contract.
- **[asc-ai-example] Taxonomies**: Moved specific blog topics to categories, assigned Small Business as a secondary Portfolio category, and added short descriptions for every demonstrated category.
- **[asc-ai-example] Archives**: Added centered two-column category headers and the reusable `[example_taxonomy_description]` shortcode for synced term copy.
- **[asc-ai-example] Navigation**: Kept Blog and Portfolio as leading pills linked to their main listing pages, cleared their taxonomy assignments, and redirected their legacy tag archive URLs.
- **[asc-ai-example] Archives**: Added full-width, borderless category header surfaces with compact Blog Topic or Portfolio Category archive labels and a larger category title and description column.
- **[repo] Tests**: Added the first WordPress integration tests under the repository-level `tests/` directory so development files are not included in the deployable plugin directory.
- **[repo] Documentation**: Added reusable prompts for creating project-specific site layers and generating complete content manifests.
- **[repo] Compatibility**: Renamed `AGENT.md` to `AGENTS.md` for broader coding-agent discovery.
- **[asc-ai-example] Performance**: Removed jQuery, unused script localization, and the front-end Dashicons stylesheet. Added a shared inline SVG renderer, responsive hero image output, and accurate responsive size hints for archive card images.
- **[asc-ai-example] Assets**: Routed search, close, menu, information, performance, and arrow icons through the shared inline renderer. Kept the dedicated sun and moon SVG files for the theme selector.
- **[asc-ai-example] Accessibility**: Made card title heading levels context-aware, gave repeated Read More links unique accessible names, and increased dark-mode button, link, and badge contrast.
- **[asc-ai-example] Interface**: Docked the compact scroll-to-top control to the right viewport edge, raised it above the bottom edge, and increased the footer's horizontal padding.
- **[asc-ai-example] Interface**: Unified hover, focus, and active borders with a near-black light-mode color and near-white dark-mode color.
- **[asc-ai-example] Archives**: Centered one- and two-card archive result rows while preserving the standard card width.
- **[repo] Cleanup**: Removed superseded SEO helpers, duplicate manifest loading, redundant resize handling, and unrequested front-end transitions and shadows. Mixed archives now use post-type-aware fallback images and card classes.

### Version 1.3.0
- **[asc-ai-example] Feature**: Added light/dark theme toggle with cookie-based body classes (`example-site-dark` / `example-site-light`), defaulting to dark theme. The theme cookie (`asc_cookie`) is evaluated server-side in PHP during `body_class` and `ThemeShell::render_document()` rendering to eliminate flash-of-wrong-theme on page load.
- **[asc-ai-example] Feature**: Added `[example_theme_toggle]` shortcode rendering accessible inline theme controls for placement inside header, footer, or navigation drawer partials.
- **[asc-ai-example] Assets**: Added dark mode CSS custom property overrides and theme toggle styles in `front.css`, and client-side cookie toggle handler in `front.js`.
- **[asc-ai-example] Docs**: Updated `BRAND KIT.md` with dark mode palette specifications and created `THEME_TOGGLE.md` with full caching guidance and Nginx FastCGI configuration examples.
- **[asc-ai-example] Content**: Updated home page hero summary message to align with agency starter branding and added an FAQ entry highlighting the framework's built-in theme toggle, server-side caching mechanics, and AI-assisted removal prompt.
- **[asc-ai-plugin] Improvement**: Minor Formatting & Date Normalization sync suggestions in Detect Differences now dynamically align with major sync suggestions. If all major syncs suggest Import, minor sync suggests Import; if all suggest Export, it suggests Export; if both Import and Export are suggested, it suggests Export and merging with new plugin files.

---

### Version 1.2.1
- **[asc-ai-plugin] Fix**: Resolved an issue where newly created media attachments were not attached to posts during the same import batch due to stale in-memory media path cache. Cache is now populated immediately upon attachment creation, fallback search by `_wp_attached_file` is supported, and `apply_featured_binding()` uses `query_post_by_slug()` to reliably locate standard blog posts and custom post types.

---

### Version 1.2.0
- **[asc-ai-plugin] Feature**: Added custom post meta sync support to the content synchronization tool. Site layers can register custom post meta to sync via the `asc_ai_boiler_post_meta_sync_keys` filter hook, supporting raw values (`raw`) and portable comma-delimited media/post slug lists (`slug`).
- **[asc-ai-plugin] Improvement**: Normalization messages during import and export are now summarized (e.g., "Normalized 7 plugin files") instead of outputting an alert for every single file.
- **[asc-ai-plugin] Improvement**: Noise reduction in Detect Differences: file modification timestamp differences and whitespace/formatting normalizations are now summarized with a count breakdown by post type rather than generating individual difference alerts, keeping focus only on actual content changes.
- **[asc-ai-plugin] Improvement**: Updated media bindings difference detector to dynamically suggest "Import" when `content-manifest.json` on disk is newer than WordPress.
- **[asc-ai-plugin] Fix**: Resolved a false-positive calculation where on-disk HTML file normalizations were reported as WordPress post database updates.
- **[asc-ai-example] Feature**: Added Featured post settings toggle for Portfolio and Blog post types with mutually exclusive selection per post type.
- **[asc-ai-example] Content**: Updated content manifest with custom post meta entries for featured posts and portfolio project photo galleries.
- **[asc-ai-example] Content**: Added new blog post and FAQ on WordPress content and metadata portability with matching featured image (`blog-portability.jpg`).

---

### Version 1.1.2
- **Feature**: Added automatic support for featured images as social media (Open Graph & Twitter / X) images for pages, posts, and custom post types at the expected image size of 1200x627 or at matching aspect ratio (~1.91:1).

---

### Version 1.1.1
- **Fix**: Adjusted search bar CSS (`min-width: 0`, `appearance: none`) to prevent search buttons from overflowing the container and touching the screen edge on Android mobile browsers.

---

### Version 1.1.0
- **Feature**: Added content manifest support for exporting and synchronizing social sharing descriptions (`social-descriptions/`, `x-descriptions/`).
- **Assets**: Added SVG favicons, PNG performance icons, and default Open Graph preview images to assets and content manifest.
- **Content**: Refined Home, About Us, and Contact Us pages with expanded documentation and updated layouts.

---
