# v1.6.0 Plan

## Target Release

This plan targets **v1.6.0** and includes all updates made since the `v1.5.0` release:

- Existing `### Unreleased` work in `LOG.md` (theme caching, theme preference policy, documentation updates, and the `SeoSync` / `ContentImporter` import fixes).
- Orphan media cleanup on Import and Export.
- The **Download site layer plugin** button on the Sync page.
- Organization and contact settings with two-way manifest sync, manually placed shortcodes, and schema setup.
- Version bump to `1.6.0` across `asc-ai-plugin`, `asc-ai-example`, and `asc-ai-theme` (and moving `### Unreleased` entries into `### Version 1.6.0` in `LOG.md`).

---

## 1. Orphan Media Cleanup on Import and Export

### Current Behavior

- `ContentImporter::maybe_run_import_cleanup()` calls `delete_orphan_wordpress_posts_for_import()`, which deletes orphan posts, pages, partials, and CPTs when `SyncConfig::is_import_cleanup()` is enabled. It does not remove orphan media attachments.
- `ContentExporter` deletes orphan HTML and companion `.txt` files when `SyncConfig::is_export_cleanup()` is enabled. It does not remove orphan files in `content/media/`.

### Planned Changes

1. **Import media cleanup (`ContentMediaSync` + `ContentImporter`)**
   - Add `ContentMediaSync::delete_orphan_wordpress_media_for_import( array &$messages ): int`.
   - Run it inside `ContentImporter::maybe_run_import_cleanup()` when `$confirmed` is `true`, `SyncConfig::is_import_cleanup()` is `true`, and `SyncConfig::is_media_sync_enabled()` is `true`.
   - Query WordPress attachments that carry `ContentMediaSync::META_MEDIA_PATH` (`_asc_ai_boiler_media_path`).
   - Compare each attachment's relative path against the indexed files in `content/media/` on disk.
   - When the file is missing on disk, delete the attachment with `wp_delete_attachment( $attachment_id, true )` so WordPress removes the attachment post, post meta, and generated thumbnails.
   - Leave WordPress Media Library items that do not have `_asc_ai_boiler_media_path` untouched so unrelated manual uploads are not removed.
   - Append a clear message to `$messages` for each deleted attachment.

2. **Export media cleanup (`ContentMediaSync` + `ContentExporter`)**
   - Add `ContentMediaSync::delete_orphan_disk_media_for_export( array &$messages ): int`.
   - Run it during export finalization when `SyncConfig::is_export_cleanup()` is `true` and `SyncConfig::is_media_sync_enabled()` is `true`.
   - Compare files on disk in `content/media/` against the exported attachment paths.
   - Delete any file on disk that has no matching WordPress attachment, and log each deletion in `$messages`.

3. **Verification**
   - Run `php -l` on all modified files.
   - Verify with `SyncConfig::is_import_cleanup()` enabled: deleting a file from `content/media/` and running confirmed Import deletes the matching boiler-managed WordPress attachment and leaves Detect Differences clean.
   - Verify with `SyncConfig::is_export_cleanup()` enabled: adding an unreferenced file to `content/media/` and running Export removes that file from disk.

---

## 2. Download Site Layer Plugin Button

### Goal

Provide a one-click download of the active site layer plugin directory as a `.zip` archive from the WordPress admin Sync page. This lets an administrator pull down a backup or updated content export after editing content in the WordPress dashboard.

### Planned Changes

1. **Resolve the site layer plugin directory (`SyncConfig` / helper)**
   - Resolve the active site layer plugin root from the companion plugin slug (`SyncConfig::get_companion_slug()`) and `WP_PLUGIN_DIR` (matching how `SyncConfig::get_companion_paths()` locates the companion plugin).
   - Validate that the resolved directory exists, is readable, and is not `asc-ai-plugin` itself.

2. **Authenticated `admin_post` download handler (`SettingsPage` or `SyncAjaxHandler`)**
   - Register an `admin_post_asc_ai_boiler_download_site_plugin` action (never `admin_post_nopriv_*`).
   - Check `is_admin()`, `current_user_can( 'manage_options' )`, `SyncConfig::is_sync_page_enabled()`, and `check_admin_referer()` before reading files.
   - Verify `class_exists( 'ZipArchive' )`; return a clear `wp_die()` error if the PHP Zip extension is missing.
   - Create a temporary `.zip` file in `wp_tempnam()` and recursively add files from the site layer plugin directory under a top-level `<plugin-slug>/` folder.
   - Exclude `.git/`, `node_modules/`, `.cursor/`, and `.DS_Store`.
   - Clear any active output buffers, send `Content-Type: application/zip`, `Content-Disposition: attachment; filename="<plugin-slug>-YYYYMMDD-HHMMSS.zip"`, and `Content-Length`, stream the file, delete the temporary `.zip`, and `exit`.

3. **Admin UI (`SettingsPage.php`)**
   - Add a **Download site layer plugin** form or link button in the **Database Export** card on the Sync page, using `wp_nonce_url()` or a hidden nonce field targeting `admin-post.php`.
   - Disable or hide the button with a clear notice if no companion site layer plugin is detected.

4. **Verification**
   - Run `php -l` on all modified files.
   - Verify unauthenticated and non-administrator requests are rejected with `403`.
   - Download the `.zip` from the admin Sync page on dev, extract it, and confirm it contains the full `<plugin-slug>/` tree with updated `content/` files and excludes `.git/` and `node_modules/`.

---

## 3. Organization and Contact Settings

### Goal

Add an **Organization and Contact** panel to the site layer settings. Give administrators one place to update public business details. Use the saved values for structured data. Let site authors choose where to display each field.

- Include the public organization name, phone number, email, postal address, business hours, and social profile URLs. Reuse existing site and Yoast values where available.
- Keep optional fields blank on the demo. Hide empty links, icons, labels, separators, and schema properties.
- Provide a shortcode that reads a named field at render time. Support clickable phone and email links. Return empty output for missing values.
- Restrict changes to administrators with `manage_options`. Verify the nonce, validate each field, and escape output for its destination.

### Content Sync and Shortcode Placement

Add a top-level `organization` object alongside `types` in `content/content-manifest.json`. Use stable field names. Document the fields and shortcode syntax for AI-assisted site setup.

- During setup, have AI populate the manifest with approved business details. Import those values into the dashboard panel. Preserve existing settings when a manifest omits a field. Treat an explicit empty value as a request to clear that field.
- Export current dashboard values to the same manifest fields. Include cleared values so the next import preserves those edits.
- Have AI or a site editor place each shortcode in the footer, header, or contact page markup. Saving a field updates existing shortcode output. Only an edit to the markup adds a new placement.

### Schema and New Site Setup

Add a **Business details for schema** checklist to the panel and the new site setup guide. Show which fields Yoast SEO Free supplies, which fields the site layer adds, and which details still need review. Let administrators mark fields as inapplicable.

Inspect the rendered Yoast graph. Extend the existing Organization entry with missing business details. Preserve its identifier and existing values. Use LocalBusiness only when it fits the business. Define and verify schema output for sites without Yoast.

### Verification

1. Import a phone number from the manifest. Confirm the panel and schema show it. Verify that a footer without a phone shortcode stays unchanged.
2. Add the phone shortcode to the footer and contact page. Check the displayed number and dialing links. Leave the header without a phone shortcode and verify it shows no number.
3. Edit the number in the dashboard. Verify both links and the schema update. Export and reimport the content. Confirm the edited number survives the round trip.
4. Import an older manifest without organization settings. Verify the site retains its values.
5. Clear the number, export, and reimport. Check the demo for empty links, stray labels, and blank schema values.
6. Check the rendered schema with Yoast SEO Free active and inactive. Confirm the graph contains one entry for the business and the checklist matches the output.
