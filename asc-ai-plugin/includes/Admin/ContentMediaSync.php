<?php
/**
 * Plugin-managed media under content/media/ synced with the WordPress media library.
 *
 * Files on disk are canonical for deploy; import loads them as attachments and applies
 * manifest bindings (settings keys, featured images). Export writes bound attachments back
 * to content/media/ and refreshes manifest media rows.
 *
 * @package asc-ai-boiler
 */

declare( strict_types = 1 );

namespace ASC\AI_BOILER\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ASC\AI_BOILER\Core\Core;
use ASC\AI_BOILER\Core\Media;

/**
 * @since 1.0
 * Sync between content/media/ and WordPress attachments.
 */
final class ContentMediaSync {

	/**
	 * Relative directory under the plugin root (trailing slash).
	 */
	public const MEDIA_RELATIVE_DIR = 'content/media/';

	/**
	 * Relative directory for static assets served directly (SVGs, fonts, icons) — never imported into the WP media library.
	 */
	public const MEDIA_OTHER_RELATIVE_DIR = 'content/other-media/';

	/**
	 * Filter: override the absolute path to content/other-media/ (trailing slash).
	 *
	 * @var string
	 */
	public const FILTER_OTHER_MEDIA_DIR = 'asc_ai_boiler_other_media_dir';

	/**
	 * @var array<string, int>|null
	 */
	private static $media_path_cache = null;

	/**
	 * Filter: override the public base URL of content/other-media/ (trailing slash).
	 *
	 * @var string
	 */
	public const FILTER_OTHER_MEDIA_URL = 'asc_ai_boiler_other_media_url';

	/**
	 * Attachment meta: plugin-relative path under {@see MEDIA_RELATIVE_DIR} (e.g. stock/blog-default.jpg).
	 */
	public const META_MEDIA_PATH = '_asc_ai_boiler_media_path';

	/**
	 * Filter: manifest media binding rows used on import and export.
	 *
	 * Each row: array{
	 *   media_filename: string,
	 *   target: 'setting'|'featured',
	 *   option?: string,
	 *   key?: string,
	 *   post_type?: string,
	 *   slug?: string
	 * }
	 *
	 * @var string
	 */
	public const FILTER_MEDIA_BINDINGS = 'asc_ai_boiler_media_bindings';

	/**
	 * Filter: plugin media path for a settings image key when no attachment is configured yet.
	 *
	 * @var string
	 */
	public const FILTER_SETTING_MEDIA_PATH = 'asc_ai_boiler_setting_media_path';

	/**
	 * Filter: plugin media path for a post (post type + slug) when no featured image is set.
	 *
	 * @var string
	 */
	public const FILTER_POST_MEDIA_PATH = 'asc_ai_boiler_post_media_path';

	/**
	 * Filter: override the absolute path to content/media/ (trailing slash).
	 *
	 * @var string
	 */
	public const FILTER_MEDIA_DIR = 'asc_ai_boiler_media_dir';

	/**
	 * Filter: override the public base URL of content/media/ (trailing slash).
	 *
	 * @var string
	 */
	public const FILTER_MEDIA_URL = 'asc_ai_boiler_media_url';

	/**
	 * @return string Absolute path to content/media/ (trailing slash). Filtered by {@see FILTER_MEDIA_DIR}.
	 */
	public static function get_media_directory(): string {
		$paths = SyncConfig::get_companion_paths();
		$default = Core::get_instance()->get_plugin_path() . self::MEDIA_RELATIVE_DIR;
		if ( $paths && isset( $paths['media_dir'] ) ) {
			$default = $paths['media_dir'];
		}
		return trailingslashit( (string) apply_filters( self::FILTER_MEDIA_DIR, $default ) );
	}

	/**
	 * Resolve a relative media path to a public URL, preferring the WordPress media library.
	 *
	 * Looks up the attachment stored with META_MEDIA_PATH matching $relative_path. If found,
	 * returns the attachment URL (enabling WebP and CDN delivery). Falls back to the direct
	 * plugin file URL so pages render even before an import has been run.
	 *
	 * @param string $relative_path Path under content/media/ (e.g. hero.jpg).
	 *
	 * @return string Public URL.
	 */
	public static function get_attachment_url_for_path( string $relative_path ): string {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( '' === $relative_path ) {
			return '';
		}

		$attachment_id = self::find_attachment_id_by_media_path( $relative_path );
		if ( $attachment_id > 0 ) {
			$url = wp_get_attachment_url( $attachment_id );
			if ( is_string( $url ) && '' !== $url ) {
				return esc_url( $url );
			}
		}

		return self::get_media_url( $relative_path );
	}

	/**
	 * @param string $relative_path Path under content/media/ (e.g. hero.jpg or blog-default.jpg).
	 *
	 * @return string Public URL (direct plugin file, no media library lookup).
	 */
	public static function get_media_url( string $relative_path ): string {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( '' === $relative_path ) {
			return '';
		}

		$paths = SyncConfig::get_companion_paths();
		$default = Core::get_instance()->get_plugin_url() . self::MEDIA_RELATIVE_DIR;
		if ( $paths && isset( $paths['media_url'] ) ) {
			$default = $paths['media_url'];
		}
		$base = trailingslashit( (string) apply_filters( self::FILTER_MEDIA_URL, $default ) );

		return esc_url( $base . $relative_path );
	}

	/**
	 * @return void
	 */
	public static function ensure_media_directory_exists(): void {
		$root = self::get_media_directory();
		if ( ! is_dir( $root ) ) {
			wp_mkdir_p( $root );
		}
		self::ensure_other_media_directory_exists();
	}

	/**
	 * Absolute path to content/other-media/ (trailing slash). Filtered by {@see FILTER_OTHER_MEDIA_DIR}.
	 *
	 * @return string
	 */
	public static function get_other_media_directory(): string {
		$paths = SyncConfig::get_companion_paths();
		$default = Core::get_instance()->get_plugin_path() . self::MEDIA_OTHER_RELATIVE_DIR;
		if ( $paths && isset( $paths['other_media_dir'] ) ) {
			$default = $paths['other_media_dir'];
		}
		return trailingslashit( (string) apply_filters( self::FILTER_OTHER_MEDIA_DIR, $default ) );
	}

	/**
	 * Public URL for a file under content/other-media/. Files are served directly — not imported into WordPress.
	 *
	 * @param string $relative_path Path relative to content/other-media/ (e.g. `og-image.svg`).
	 *
	 * @return string Escaped public URL.
	 */
	public static function get_other_media_url( string $relative_path ): string {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( '' === $relative_path ) {
			return '';
		}
		$paths = SyncConfig::get_companion_paths();
		$default = Core::get_instance()->get_plugin_url() . self::MEDIA_OTHER_RELATIVE_DIR;
		if ( $paths && isset( $paths['other_media_url'] ) ) {
			$default = $paths['other_media_url'];
		}
		$base = trailingslashit( (string) apply_filters( self::FILTER_OTHER_MEDIA_URL, $default ) );
		return esc_url( $base . $relative_path );
	}

	/**
	 * @return void
	 */
	public static function ensure_other_media_directory_exists(): void {
		$root = self::get_other_media_directory();
		if ( ! is_dir( $root ) ) {
			wp_mkdir_p( $root );
		}
	}

	/**
	 * @param string $relative_path Path under content/media/.
	 *
	 * @return string Absolute file path.
	 */
	public static function resolve_media_file_path( string $relative_path ): string {
		$relative_path = self::normalize_relative_path( $relative_path );
		$root = wp_normalize_path( self::get_media_directory() );
		$target = wp_normalize_path( $root . $relative_path );
		if ( 0 !== strpos( $target, $root ) ) {
			return '';
		}

		return $target;
	}

	/**
	 * @param string $relative_path Path under content/media/.
	 *
	 * @return bool
	 */
	public static function is_valid_media_relative_path( string $relative_path ): bool {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( '' === $relative_path ) {
			return false;
		}

		if ( str_contains( $relative_path, '..' ) ) {
			return false;
		}

		return 1 === preg_match(
			'#^[a-zA-Z0-9][a-zA-Z0-9_\-./]*\\.(jpg|jpeg|png|webp|gif|svg)$#',
			$relative_path
		);
	}

	/**
	 * List media files under content/media/ (relative paths, sorted).
	 *
	 * @return list<string>
	 */
	public static function list_media_files(): array {
		$root = self::get_media_directory();
		if ( ! is_dir( $root ) ) {
			return array();
		}

		$out = array();
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS )
		);

		$root_norm = wp_normalize_path( $root );
		foreach ( $iterator as $file_info ) {
			if ( ! $file_info instanceof \SplFileInfo || ! $file_info->isFile() ) {
				continue;
			}

			$absolute = wp_normalize_path( $file_info->getPathname() );
			if ( 0 !== strpos( $absolute, $root_norm ) ) {
				continue;
			}

			$relative = ltrim( substr( $absolute, strlen( $root_norm ) ), '/' );
			if ( self::is_valid_media_relative_path( $relative ) ) {
				$out[] = $relative;
			}
		}

		sort( $out, SORT_STRING );

		return $out;
	}

	/**
	 * Media rows from content-manifest.json (`media` top-level key).
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function load_manifest_media_rows(): array {
		$data = ContentManifest::load_content_manifest();

		$raw_rows = array();
		if ( isset( $data['types']['media'] ) && is_array( $data['types']['media'] ) ) {
			$raw_rows = $data['types']['media'];
		} elseif ( isset( $data['media'] ) && is_array( $data['media'] ) ) {
			$raw_rows = $data['media'];
		} else {
			return array();
		}

		$rows = array();
		foreach ( $raw_rows as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public static function load_manifest_media_bindings(): array {
		$data = ContentManifest::load_content_manifest();
		if ( array() === $data ) {
			return self::filtered_media_bindings();
		}

		$raw_bindings = array();
		if ( isset( $data['types']['media_bindings'] ) && is_array( $data['types']['media_bindings'] ) ) {
			$raw_bindings = $data['types']['media_bindings'];
		} elseif ( isset( $data['media_bindings'] ) && is_array( $data['media_bindings'] ) ) {
			$raw_bindings = $data['media_bindings'];
		} else {
			return self::filtered_media_bindings();
		}

		$rows = array();
		foreach ( $raw_bindings as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}

		if ( array() === $rows ) {
			return self::filtered_media_bindings();
		}

		return $rows;
	}

	/**
	 * Import plugin media files into the WordPress media library and apply bindings.
	 *
	 * @param list<string> $messages Log lines.
	 *
	 * @return array{updated:int, processed:int}
	 */
	/**
	 * Import a batch of content/media/ files into the WordPress media library.
	 *
	 * @param int $offset Starting index into the file list.
	 * @param int $limit Number of files to process.
	 * @param list<string> $messages Log lines.
	 *
	 * @return array{processed:int, updated:int, next_offset:int, total:int, done:bool}
	 */
	public static function import_media_batch( int $offset, int $limit, array &$messages ): array {
		self::ensure_media_directory_exists();

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$all_files = self::list_media_files();
		$total = count( $all_files );
		$offset = max( 0, $offset );
		$limit = max( 1, $limit );

		if ( $offset >= $total ) {
			return array(
				'processed' => 0,
				'updated' => 0,
				'next_offset' => $total,
				'total' => $total,
				'done' => true,
			);
		}

		$manifest_rows = self::index_manifest_media_rows( self::load_manifest_media_rows() );
		$batch_files = array_slice( $all_files, $offset, $limit );
		$updated = 0;
		$processed = 0;

		foreach ( $batch_files as $relative_path ) {
			$processed++;
			$row = $manifest_rows[ $relative_path ] ?? array();
			if ( self::import_media_file( $relative_path, $row, $messages ) ) {
				$updated++;
			}
		}

		$next_offset = $offset + $processed;
		$done = false;
		if ( $next_offset >= $total ) {
			$done = true;
		}

		return array(
			'processed' => $processed,
			'updated' => $updated,
			'next_offset' => $next_offset,
			'total' => $total,
			'done' => $done,
		);
	}

	/**
	 * Import content/media/ into the WordPress media library and apply manifest bindings.
	 *
	 * @param list<string> $messages Log lines.
	 *
	 * @return array{updated:int, processed:int}
	 */
	public static function import_from_plugin_files( array &$messages ): array {
		$offset = 0;
		$limit = SyncConfig::get_media_sync_batch_size();
		$total_updated = 0;
		$total_processed = 0;
		$done = false;

		while ( ! $done ) {
			$batch = self::import_media_batch( $offset, $limit, $messages );
			$total_updated += $batch['updated'];
			$total_processed += $batch['processed'];
			$offset = $batch['next_offset'];
			$done = $batch['done'];
		}

		$bindings_updated = self::apply_media_bindings( $messages );
		$total_updated += $bindings_updated;

		return array(
			'updated' => $total_updated,
			'processed' => $total_processed,
		);
	}

	/**
	 * Export a batch of bound attachments to content/media/.
	 *
	 * @param int $offset Starting index into attachment IDs.
	 * @param int $limit Number of attachments to process.
	 * @param list<string> $messages Log lines.
	 *
	 * @return array{processed:int, updated:int, next_offset:int, total:int, done:bool}
	 */
	public static function export_media_batch( int $offset, int $limit, array &$messages ): array {
		self::ensure_media_directory_exists();

		$attachment_ids = self::collect_attachment_ids_for_export();
		$total = count( $attachment_ids );
		$offset = max( 0, $offset );
		$limit = max( 1, $limit );

		if ( $offset >= $total ) {
			return array(
				'processed' => 0,
				'updated' => 0,
				'next_offset' => $total,
				'total' => $total,
				'done' => true,
			);
		}

		$batch_ids = array_slice( $attachment_ids, $offset, $limit );
		$updated = 0;
		$processed = 0;

		foreach ( $batch_ids as $attachment_id ) {
			$processed++;
			$relative_path = trim( (string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true ) );
			if ( '' === $relative_path ) {
				continue;
			}

			if ( self::export_attachment_to_media_path( $attachment_id, $relative_path, $messages ) ) {
				$updated++;
			}
		}

		$next_offset = $offset + $processed;
		$done = false;
		if ( $next_offset >= $total ) {
			$done = true;
		}

		return array(
			'processed' => $processed,
			'updated' => $updated,
			'next_offset' => $next_offset,
			'total' => $total,
			'done' => $done,
		);
	}

	/**
	 * Export bound attachments to content/media/ and build manifest media rows.
	 *
	 * @param list<string> $messages Log lines.
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function export_to_plugin_files( array &$messages ): array {
		$offset = 0;
		$limit = SyncConfig::get_media_sync_batch_size();
		$done = false;

		while ( ! $done ) {
			$batch = self::export_media_batch( $offset, $limit, $messages );
			$offset = $batch['next_offset'];
			$done = $batch['done'];
		}

		$rows_by_path = array();
		foreach ( self::collect_attachment_ids_for_export() as $attachment_id ) {
			$relative_path = trim( (string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true ) );
			if ( '' === $relative_path ) {
				continue;
			}
			$rows_by_path[ $relative_path ] = self::build_manifest_media_row_from_attachment( $attachment_id, $relative_path );
		}
		ksort( $rows_by_path, SORT_STRING );

		return array_values( $rows_by_path );
	}

	/**
	 * Build manifest `media` rows from on-disk files (after export).
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function build_manifest_media_rows_for_manifest(): array {
		$existing = self::index_manifest_media_rows( self::load_manifest_media_rows() );
		$rows = array();

		foreach ( self::list_media_files() as $relative_path ) {
			$attachment_id = self::find_attachment_id_by_media_path( $relative_path );
			if ( $attachment_id > 0 ) {
				$rows[] = self::build_manifest_media_row_from_attachment( $attachment_id, $relative_path );
			} else {
				$row = $existing[ $relative_path ] ?? array();
				if ( ! isset( $row['filename'] ) ) {
					$row['filename'] = $relative_path;
				}

				$absolute = self::resolve_media_file_path( $relative_path );
				if ( '' === $absolute || ! is_readable( $absolute ) ) {
					continue;
				}

				$filetype = wp_check_filetype( basename( $absolute ), null );
				$mime = '';
				if ( is_array( $filetype ) && isset( $filetype['type'] ) ) {
					$mime = (string) $filetype['type'];
				}
				if ( '' !== $mime ) {
					$row['mime'] = $mime;
				}

				if ( ! isset( $row['title'] ) || '' === trim( (string) $row['title'] ) ) {
					$row['title'] = self::manifest_title_for_row( array(), $relative_path );
				}

				if ( ! isset( $row['alt'] ) ) {
					$row['alt'] = '';
				}

				if ( ! isset( $row['caption'] ) ) {
					$row['caption'] = '';
				}

				if ( ! isset( $row['description'] ) ) {
					$row['description'] = '';
				}

				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public static function build_manifest_media_bindings_for_export(): array {
		$bindings = array();

		// Preserve setting bindings from existing bindings/filters
		$existing_bindings = self::load_manifest_media_bindings();
		$settings_keys = array();

		foreach ( $existing_bindings as $binding ) {
			if ( ! is_array( $binding ) ) {
				continue;
			}

			$target = trim( (string) ( $binding['target'] ?? '' ) );
			if ( 'setting' === $target ) {
				$option = (string) ( $binding['option'] ?? '' );
				$key = (string) ( $binding['key'] ?? '' );
				if ( '' === $option || '' === $key ) {
					continue;
				}

				$settings_key = $option . '::' . $key;
				if ( isset( $settings_keys[ $settings_key ] ) ) {
					continue;
				}
				$settings_keys[ $settings_key ] = true;

				$settings = get_option( $option, array() );
				if ( is_array( $settings ) && isset( $settings[ $key ] ) ) {
					$attachment_id = (int) $settings[ $key ];
					if ( $attachment_id > 0 ) {
						$media_filename = self::ensure_attachment_has_media_path( $attachment_id );
						if ( '' !== $media_filename ) {
							$bindings[] = array(
								'media_filename' => $media_filename,
								'target' => 'setting',
								'option' => $option,
								'key' => $key,
							);
							continue;
						}
					}
				}

				$bindings[] = $binding;
			}
		}

		// Dynamically collect featured image bindings for all synced post types
		if ( class_exists( '\ASC\AI_BOILER\Admin\ContentSyncProfile' ) ) {
			$sync_types = \ASC\AI_BOILER\Admin\ContentSyncProfile::sync_types();
			$post_types = array();
			foreach ( $sync_types as $type_config ) {
				$pt = (string) ( $type_config['post_type'] ?? '' );
				if ( '' !== $pt ) {
					$post_types[] = $pt;
				}
			}

			if ( ! empty( $post_types ) ) {
				global $wpdb;
				$in_types = "'" . implode( "', '", array_map( 'esc_sql', $post_types ) ) . "'";
				$results = $wpdb->get_results(
					"
					SELECT p.post_type, p.post_name, pm.meta_value AS thumbnail_id
					FROM $wpdb->posts p
					INNER JOIN $wpdb->postmeta pm ON p.ID = pm.post_id
					WHERE p.post_type IN ($in_types)
					AND p.post_status = 'publish'
					AND pm.meta_key = '_thumbnail_id'
					"
				);

				if ( is_array( $results ) ) {
					foreach ( $results as $row ) {
						$thumbnail_id = (int) $row->thumbnail_id;
						if ( $thumbnail_id > 0 ) {
							$media_filename = self::ensure_attachment_has_media_path( $thumbnail_id );
							if ( '' !== $media_filename ) {
								$bindings[] = array(
									'media_filename' => $media_filename,
									'target' => 'featured',
									'post_type' => $row->post_type,
									'slug' => $row->post_name,
								);
							}
						}
					}
				}
			}
		}

		// Canonically sort all bindings
		usort(
			$bindings,
			function( $a, $b ) {
				$file_a = $a['media_filename'] ?? '';
				$file_b = $b['media_filename'] ?? '';
				if ( $file_a === $file_b ) {
					$target_a = $a['target'] ?? '';
					$target_b = $b['target'] ?? '';
					if ( $target_a === $target_b ) {
						$slug_a = $a['slug'] ?? $a['key'] ?? '';
						$slug_b = $b['slug'] ?? $b['key'] ?? '';
						return strcmp( $slug_a, $slug_b );
					}
					return strcmp( $target_a, $target_b );
				}
				return strcmp( $file_a, $file_b );
			}
		);

		return $bindings;
	}

	/**
	 * @param string $relative_path Path under content/media/.
	 * @param array<string, mixed> $manifest_row Optional manifest metadata.
	 * @param list<string> $messages Log lines.
	 *
	 * @return bool True when created or updated.
	 */
	public static function import_media_file( string $relative_path, array $manifest_row, array &$messages ): bool {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( ! self::is_valid_media_relative_path( $relative_path ) ) {
			return false;
		}

		$absolute = self::resolve_media_file_path( $relative_path );
		if ( '' === $absolute || ! is_readable( $absolute ) ) {
			return false;
		}

		$disk_hash = md5_file( $absolute );
		if ( ! is_string( $disk_hash ) ) {
			return false;
		}

		$attachment_id = self::find_attachment_id_by_media_path( $relative_path );
		$changed = false;

		if ( $attachment_id <= 0 ) {
			$attachment_id = self::create_attachment_from_disk( $relative_path, $manifest_row, $messages );
			if ( $attachment_id <= 0 ) {
				return false;
			}

			$changed = true;
		} else {
			$attached = get_attached_file( $attachment_id );
			if ( is_string( $attached ) && is_readable( $attached ) ) {
				$existing_hash = self::get_attachment_file_hash( $attachment_id, $attached );
				if ( is_string( $existing_hash ) && $existing_hash !== $disk_hash ) {
					if ( self::replace_attachment_file( $attachment_id, $absolute, $messages ) ) {
						$changed = true;
					}
				}
			} else {
				if ( self::replace_attachment_file( $attachment_id, $absolute, $messages ) ) {
					$changed = true;
				}
			}

			if ( self::apply_manifest_metadata_to_attachment( $attachment_id, $manifest_row ) ) {
				$changed = true;
			}
		}

		if ( $changed ) {
			$messages[] = sprintf(
				/* translators: %s: relative media path */
				__( 'Imported media %s.', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path
			);
		}

		return $changed;
	}

	/**
	 * @param list<string> $messages Log lines.
	 *
	 * @return int Number of bindings applied.
	 */
	public static function apply_media_bindings( array &$messages ): int {
		$applied = 0;

		foreach ( self::load_manifest_media_bindings() as $binding ) {
			if ( ! is_array( $binding ) ) {
				continue;
			}

			$media_filename = self::normalize_relative_path( (string) ( $binding['media_filename'] ?? '' ) );
			if ( ! self::is_valid_media_relative_path( $media_filename ) ) {
				continue;
			}

			$attachment_id = self::find_attachment_id_by_media_path( $media_filename );
			if ( $attachment_id <= 0 ) {
				continue;
			}

			$target = trim( (string) ( $binding['target'] ?? '' ) );
			if ( 'setting' === $target ) {
				if ( self::apply_setting_binding( $binding, $attachment_id, $messages ) ) {
					$applied++;
				}
				continue;
			}

			if ( 'featured' === $target ) {
				if ( self::apply_featured_binding( $binding, $attachment_id, $messages ) ) {
					$applied++;
				}
			}
		}

		return $applied;
	}

	/**
	 * Compare content/media/ files against WordPress attachments and return rows in the same
	 * shape as {@see \ASC\AI_BOILER\Admin\ContentSync::run_detect_content_differences()} differences.
	 *
	 * @return list<array{relative_path:string, issues:list<string>, suggestion:string, suggestion_note:string, file_modified_gmt:string, wp_modified_gmt:string}>
	 */
	public static function detect_differences(): array {
		$differences = array();
		$manifest_rows = self::index_manifest_media_rows( self::load_manifest_media_rows() );
		$disk_files = self::list_media_files();
		$disk_files_indexed = array_fill_keys( $disk_files, true );

		// 1. Check disk files vs WordPress database
		foreach ( $disk_files as $relative_path ) {
			$absolute = self::resolve_media_file_path( $relative_path );
			$display_path = self::MEDIA_RELATIVE_DIR . $relative_path;
			$file_mtime = false;
			if ( '' !== $absolute && is_file( $absolute ) ) {
				$file_mtime = filemtime( $absolute );
			}
			$file_iso = '';
			if ( false !== $file_mtime ) {
				$file_iso = gmdate( 'c', (int) $file_mtime );
			}
			$attachment_id = self::find_attachment_id_by_media_path( $relative_path );

			if ( $attachment_id <= 0 ) {
				$differences[] = array(
					'relative_path' => $display_path,
					'issues' => array( __( 'Media file on disk has no matching attachment in the WordPress media library.', \ASC_AI_PLUGIN_DOMAIN ) ),
					'suggestion' => 'import',
					'suggestion_note' => __( 'Suggested: Import from plugin files to add this media file to WordPress.', \ASC_AI_PLUGIN_DOMAIN ),
					'file_modified_gmt' => $file_iso,
					'wp_modified_gmt' => '',
				);
				continue;
			}

			$disk_hash = false;
			if ( '' !== $absolute && is_readable( $absolute ) ) {
				$disk_hash = md5_file( $absolute );
			}
			$attached = get_attached_file( $attachment_id );
			$attach_hash = false;
			if ( is_string( $attached ) && is_readable( $attached ) ) {
				$attach_hash = self::get_attachment_file_hash( $attachment_id, $attached );
			}

			$file_mismatch = false;
			if ( false !== $disk_hash && false !== $attach_hash && $disk_hash !== $attach_hash ) {
				$file_mismatch = true;
			}
			$wp_post = get_post( $attachment_id );
			$wp_ts = 0;
			if ( $wp_post instanceof WP_Post ) {
				$wp_ts = (int) get_post_modified_time( 'U', true, $wp_post );
			}
			$wp_iso = '';
			if ( $wp_ts > 0 ) {
				$wp_iso = gmdate( 'c', $wp_ts );
			}

			if ( $file_mismatch ) {
				$differences[] = array(
					'relative_path' => $display_path,
					'issues' => array( __( 'Media file on disk differs from the WordPress attachment (MD5 mismatch).', \ASC_AI_PLUGIN_DOMAIN ) ),
					'suggestion' => 'import',
					'suggestion_note' => __( 'Suggested: Import from plugin files to update this media attachment in WordPress.', \ASC_AI_PLUGIN_DOMAIN ),
					'file_modified_gmt' => $file_iso,
					'wp_modified_gmt' => $wp_iso,
				);
			} else {
				// Check metadata differences
				$wp_row = self::build_manifest_media_row_from_attachment( $attachment_id, $relative_path );
				$row = $manifest_rows[ $relative_path ] ?? array();

				$meta_differ = false;
				foreach ( array( 'title', 'alt', 'caption', 'description' ) as $key ) {
					$wp_val = trim( (string) ( $wp_row[ $key ] ?? '' ) );
					$manifest_val = trim( (string) ( $row[ $key ] ?? '' ) );
					if ( $wp_val !== $manifest_val ) {
						$meta_differ = true;
						break;
					}
				}

				if ( $meta_differ ) {
					$manifest_path = ContentManifest::get_content_manifest_path();
					$manifest_ts = is_file( $manifest_path ) ? (int) filemtime( $manifest_path ) : 0;
					$effective_file_ts = max( $file_ts, $manifest_ts );

					if ( $effective_file_ts >= $wp_ts ) {
						$suggestion = 'import';
						$suggestion_note = __( 'Suggested: Import from plugin files to apply metadata from content-manifest.json to WordPress.', \ASC_AI_PLUGIN_DOMAIN );
					} else {
						$suggestion = 'export';
						$suggestion_note = __( 'Suggested: Export to plugin files to update content-manifest.json with WordPress metadata.', \ASC_AI_PLUGIN_DOMAIN );
					}

					$differences[] = array(
						'relative_path' => $display_path,
						'issues' => array( __( 'Manifest metadata (title, alt, caption, or description) differs from the WordPress attachment.', \ASC_AI_PLUGIN_DOMAIN ) ),
						'suggestion' => $suggestion,
						'suggestion_note' => $suggestion_note,
						'file_modified_gmt' => $file_iso,
						'wp_modified_gmt' => $wp_iso,
					);
				}
			}
		}

		// 2. Check for WordPress database attachments missing from disk
		$db_attachment_ids = self::collect_attachment_ids_for_export();
		foreach ( $db_attachment_ids as $attachment_id ) {
			$relative_path = trim( (string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true ) );
			if ( '' === $relative_path ) {
				continue;
			}

			if ( ! isset( $disk_files_indexed[ $relative_path ] ) ) {
				$display_path = self::MEDIA_RELATIVE_DIR . $relative_path;
				$wp_post = get_post( $attachment_id );
				$wp_ts = 0;
				if ( $wp_post instanceof WP_Post ) {
					$wp_ts = (int) get_post_modified_time( 'U', true, $wp_post );
				}
				$wp_iso = '';
				if ( $wp_ts > 0 ) {
					$wp_iso = gmdate( 'c', $wp_ts );
				}

				$differences[] = array(
					'relative_path' => $display_path,
					'issues' => array( __( 'Media attachment in WordPress has no matching file on disk.', \ASC_AI_PLUGIN_DOMAIN ) ),
					'suggestion' => 'export',
					'suggestion_note' => __( 'Suggested: Export to plugin files to write the missing media file to disk.', \ASC_AI_PLUGIN_DOMAIN ),
					'file_modified_gmt' => '',
					'wp_modified_gmt' => $wp_iso,
				);
			}
		}

		// 3. Check bindings differences
		$db_bindings = self::build_manifest_media_bindings_for_export();
		$manifest_bindings = self::load_manifest_media_bindings();
		if ( wp_json_encode( $db_bindings ) !== wp_json_encode( $manifest_bindings ) ) {
			$manifest_path = ContentManifest::get_content_manifest_path();
			$manifest_ts = is_file( $manifest_path ) ? (int) filemtime( $manifest_path ) : 0;
			$manifest_iso = $manifest_ts > 0 ? gmdate( 'c', $manifest_ts ) : '';

			// Determine if WordPress posts with bindings are newer than the manifest
			$max_wp_ts = 0;
			foreach ( $db_bindings as $b ) {
				if ( ( $b['target'] ?? '' ) === 'featured' && ! empty( $b['post_type'] ) && ! empty( $b['slug'] ) ) {
					$p = ContentSync::query_post_by_slug( (string) $b['post_type'], (string) $b['slug'], false );
					if ( $p instanceof WP_Post ) {
						$pts = (int) get_post_modified_time( 'U', true, $p );
						if ( $pts > $max_wp_ts ) {
							$max_wp_ts = $pts;
						}
					}
				}
			}

			$wp_iso = $max_wp_ts > 0 ? gmdate( 'c', $max_wp_ts ) : '';

			if ( $manifest_ts >= $max_wp_ts ) {
				$suggestion = 'import';
				$suggestion_note = sprintf(
					/* translators: 1: manifest modified (ISO 8601), 2: WordPress modified (ISO 8601) */
					__( 'Suggested: Import from plugin files — content-manifest.json (%1$s) contains updated media bindings to apply to WordPress (%2$s).', \ASC_AI_PLUGIN_DOMAIN ),
					$manifest_iso,
					$wp_iso ?: __( 'earlier', \ASC_AI_PLUGIN_DOMAIN )
				);
			} else {
				$suggestion = 'export';
				$suggestion_note = sprintf(
					/* translators: 1: WordPress modified (ISO 8601), 2: manifest modified (ISO 8601) */
					__( 'Suggested: Export to plugin files — WordPress (%1$s) has newer media bindings than content-manifest.json (%2$s).', \ASC_AI_PLUGIN_DOMAIN ),
					$wp_iso,
					$manifest_iso
				);
			}

			$differences[] = array(
				'relative_path' => 'content-manifest.json',
				'issues' => array( __( 'Media bindings in content-manifest.json differ from active settings and featured images in WordPress.', \ASC_AI_PLUGIN_DOMAIN ) ),
				'suggestion' => $suggestion,
				'suggestion_note' => $suggestion_note,
				'file_modified_gmt' => $manifest_iso,
				'wp_modified_gmt' => $wp_iso,
			);
		}

		return $differences;
	}

	public static function find_attachment_id_by_media_path( string $relative_path ): int {
		$relative_path = self::normalize_relative_path( $relative_path );
		if ( '' === $relative_path ) {
			return 0;
		}

		if ( null === self::$media_path_cache ) {
			self::$media_path_cache = array();
			global $wpdb;
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = %s",
					self::META_MEDIA_PATH
				)
			);
			
			if ( is_array( $results ) ) {
				foreach ( $results as $row ) {
					if ( is_object( $row ) && isset( $row->post_id, $row->meta_value ) ) {
						self::$media_path_cache[ (string) $row->meta_value ] = (int) $row->post_id;
					}
				}
			}
		}

		if ( isset( self::$media_path_cache[ $relative_path ] ) && self::$media_path_cache[ $relative_path ] > 0 ) {
			return self::$media_path_cache[ $relative_path ];
		}

		// Fallback: search by _wp_attached_file or filename in case attachment exists without custom meta
		global $wpdb;
		$filename = basename( $relative_path );
		$att_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND (meta_value = %s OR meta_value LIKE %s) ORDER BY post_id DESC LIMIT 1",
				$filename,
				'%/' . $wpdb->esc_like( $filename )
			)
		);
		if ( $att_id > 0 ) {
			self::$media_path_cache[ $relative_path ] = $att_id;
			update_post_meta( $att_id, self::META_MEDIA_PATH, $relative_path );
			return $att_id;
		}

		return 0;
	}

	/**
	 * Get the hash of an attachment file, caching it in post meta to avoid rehashing on every sync.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @param string $attached_path Absolute path to the file.
	 *
	 * @return string|false
	 */
	private static function get_attachment_file_hash( int $attachment_id, string $attached_path ) {
		$mtime = filemtime( $attached_path );
		if ( false === $mtime ) {
			return md5_file( $attached_path );
		}

		$cached_hash = get_post_meta( $attachment_id, '_asc_ai_boiler_media_hash', true );
		$cached_mtime = get_post_meta( $attachment_id, '_asc_ai_boiler_media_mtime', true );

		if ( (string) $mtime === (string) $cached_mtime && is_string( $cached_hash ) && '' !== $cached_hash ) {
			return $cached_hash;
		}

		$hash = md5_file( $attached_path );
		if ( is_string( $hash ) ) {
			update_post_meta( $attachment_id, '_asc_ai_boiler_media_hash', $hash );
			update_post_meta( $attachment_id, '_asc_ai_boiler_media_mtime', $mtime );
		}

		return $hash;
	}

	/**
	 * @param string $setting_key Settings field key (product-defined).
	 *
	 * @return string Plugin media URL or empty string.
	 */
	public static function get_setting_media_url( string $setting_key ): string {
		$relative_path = apply_filters( self::FILTER_SETTING_MEDIA_PATH, '', $setting_key );
		if ( ! is_string( $relative_path ) || '' === $relative_path ) {
			return '';
		}

		return self::get_attachment_url_for_path( $relative_path );
	}

	/**
	 * @param string $post_type Post type slug.
	 * @param string $slug Post slug.
	 *
	 * @return string Plugin media URL or empty string.
	 */
	public static function get_post_media_url( string $post_type, string $slug ): string {
		$relative_path = apply_filters( self::FILTER_POST_MEDIA_PATH, '', $post_type, $slug );
		if ( ! is_string( $relative_path ) || '' === $relative_path ) {
			return '';
		}

		return self::get_attachment_url_for_path( $relative_path );
	}

	/**
	 * @param list<array<string, mixed>> $rows Manifest media rows.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function index_manifest_media_rows( array $rows ): array {
		$indexed = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['filename'] ) ) {
				continue;
			}

			$filename = self::normalize_relative_path( (string) $row['filename'] );
			if ( self::is_valid_media_relative_path( $filename ) ) {
				$indexed[ $filename ] = $row;
			}
		}

		return $indexed;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private static function filtered_media_bindings(): array {
		$bindings = apply_filters( self::FILTER_MEDIA_BINDINGS, array() );
		if ( ! is_array( $bindings ) ) {
			return array();
		}

		$out = array();
		foreach ( $bindings as $row ) {
			if ( is_array( $row ) ) {
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * Collect attachment IDs that should be exported.
	 * 
	 * WARNING: This method calls build_manifest_media_bindings_for_export(), 
	 * which may write missing `_asc_ai_boiler_media_path` postmeta for featured 
	 * and setting attachments as a side-effect.
	 *
	 * @return list<int>
	 */
	public static function collect_attachment_ids_for_export(): array {
		$ids = array();

		// 1. Collect from updated bindings (possibly new ones from WP settings/posts)
		$bindings = self::build_manifest_media_bindings_for_export();
		foreach ( $bindings as $binding ) {
			if ( ! is_array( $binding ) ) {
				continue;
			}

			$target = trim( (string) ( $binding['target'] ?? '' ) );
			if ( 'setting' === $target ) {
				$option = (string) ( $binding['option'] ?? '' );
				$key = (string) ( $binding['key'] ?? '' );
				if ( '' === $option || '' === $key ) {
					continue;
				}

				$settings = get_option( $option, array() );
				if ( is_array( $settings ) && isset( $settings[ $key ] ) ) {
					$attachment_id = (int) $settings[ $key ];
					if ( $attachment_id > 0 ) {
						$ids[ $attachment_id ] = $attachment_id;
					}
				}
				continue;
			}

			if ( 'featured' === $target ) {
				$post_type = trim( (string) ( $binding['post_type'] ?? '' ) );
				$slug = trim( (string) ( $binding['slug'] ?? '' ) );
				if ( '' === $post_type || '' === $slug ) {
					continue;
				}

				$post = get_page_by_path( $slug, OBJECT, $post_type );
				if ( ! $post instanceof \WP_Post ) {
					continue;
				}

				$thumbnail_id = (int) get_post_thumbnail_id( (int) $post->ID );
				if ( $thumbnail_id > 0 ) {
					$ids[ $thumbnail_id ] = $thumbnail_id;
				}
			}
		}

		// 2. Collect all other plugin-managed attachments from the database
		$query = new \WP_Query(
			array(
				'post_type' => 'attachment',
				'post_status' => 'inherit',
				'posts_per_page' => -1,
				'fields' => 'ids',
				'meta_key' => self::META_MEDIA_PATH,
				'no_found_rows' => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		foreach ( $query->posts as $id ) {
			$attachment_id = (int) $id;
			if ( $attachment_id > 0 ) {
				$ids[ $attachment_id ] = $attachment_id;
			}
		}
		wp_reset_postdata();

		return array_values( $ids );
	}

	/**
	 * @param string $relative_path Path under content/media/.
	 * @param array<string, mixed> $manifest_row Manifest metadata.
	 * @param list<string> $messages Log lines.
	 *
	 * @return int Attachment ID or 0.
	 */
	private static function create_attachment_from_disk( string $relative_path, array $manifest_row, array &$messages ): int {
		$absolute = self::resolve_media_file_path( $relative_path );
		if ( '' === $absolute || ! is_readable( $absolute ) ) {
			return 0;
		}

		$date_gmt = trim( (string) ( $manifest_row['date_gmt'] ?? '' ) );
		$time_arg = null;
		$post_date_gmt = null;
		$post_date = null;

		if ( '' !== $date_gmt ) {
			$ts = strtotime( $date_gmt );
			if ( false !== $ts && $ts > 0 ) {
				$time_arg = date( 'Y/m', $ts );
				$post_date_gmt = gmdate( 'Y-m-d H:i:s', $ts );
				$post_date = date( 'Y-m-d H:i:s', $ts );
			}
		}

		$upload_dir = wp_upload_dir( $time_arg );
		if ( ! is_array( $upload_dir ) || ! empty( $upload_dir['error'] ) ) {
			$messages[] = sprintf(
				/* translators: 1: relative media path, 2: error message */
				__( 'Failed to import media %1$s: %2$s', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path,
				$upload_dir['error'] ?? 'Unknown error'
			);
			return 0;
		}

		$filename = wp_unique_filename( $upload_dir['path'], basename( $absolute ) );
		$destination = $upload_dir['path'] . '/' . $filename;

		if ( ! copy( $absolute, $destination ) ) {
			$messages[] = sprintf(
				/* translators: %s: relative media path */
				__( 'Failed to import media %s: could not copy file.', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path
			);
			return 0;
		}

		$upload = array( 'file' => $destination );

		$filetype = wp_check_filetype( basename( $absolute ), null );
		$mime = '';
		if ( is_array( $filetype ) && isset( $filetype['type'] ) ) {
			$mime = (string) $filetype['type'];
		}
		if ( '' === $mime ) {
			$messages[] = sprintf(
				/* translators: %s: relative media path */
				__( 'Skipped media %s: unknown MIME type.', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path
			);
			return 0;
		}

		$title = self::manifest_title_for_row( $manifest_row, $relative_path );
		$attachment_data = array(
			'post_mime_type' => $mime,
			'post_title' => $title,
			'post_status' => 'inherit',
		);
		if ( null !== $post_date_gmt ) {
			$attachment_data['post_date_gmt'] = $post_date_gmt;
			$attachment_data['post_date'] = $post_date;
		}

		$attachment_id = wp_insert_attachment(
			$attachment_data,
			(string) $upload['file']
		);

		if ( is_wp_error( $attachment_id ) || ! is_int( $attachment_id ) || $attachment_id <= 0 ) {
			$messages[] = sprintf(
				/* translators: %s: relative media path */
				__( 'Failed to import media %s.', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path
			);
			return 0;
		}

		update_post_meta( $attachment_id, self::META_MEDIA_PATH, $relative_path );
		if ( is_array( self::$media_path_cache ) ) {
			self::$media_path_cache[ $relative_path ] = $attachment_id;
		}
		self::apply_manifest_metadata_to_attachment( $attachment_id, $manifest_row );

		$metadata = wp_generate_attachment_metadata( $attachment_id, (string) $upload['file'] );
		if ( is_array( $metadata ) ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}

		return $attachment_id;
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @param string $absolute_source Absolute path to source bytes.
	 * @param list<string> $messages Log lines.
	 *
	 * @return bool
	 */
	private static function replace_attachment_file( int $attachment_id, string $absolute_source, array &$messages ): bool {
		$destination = get_attached_file( $attachment_id );
		if ( ! is_string( $destination ) || '' === $destination ) {
			$upload = wp_upload_dir();
			if ( ! is_array( $upload ) || ! empty( $upload['error'] ) ) {
				return false;
			}

			$destination = trailingslashit( (string) $upload['path'] ) . basename( $absolute_source );
		}

		if ( ! copy( $absolute_source, $destination ) ) {
			$messages[] = sprintf(
				/* translators: %s: attachment title */
				__( 'Failed to replace attachment file for %s.', \ASC_AI_PLUGIN_DOMAIN ),
				get_the_title( $attachment_id )
			);
			return false;
		}

		update_attached_file( $attachment_id, $destination );
		delete_post_meta( $attachment_id, '_asc_ai_boiler_media_hash' );
		delete_post_meta( $attachment_id, '_asc_ai_boiler_media_mtime' );

		$metadata = wp_generate_attachment_metadata( $attachment_id, $destination );
		if ( is_array( $metadata ) ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}

		return true;
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @param string $relative_path Path under content/media/.
	 * @param list<string> $messages Log lines.
	 *
	 * @return bool
	 */
	private static function export_attachment_to_media_path( int $attachment_id, string $relative_path, array &$messages ): bool {
		$relative_path = self::normalize_relative_path( $relative_path );
		$absolute = self::resolve_media_file_path( $relative_path );
		if ( '' === $absolute ) {
			return false;
		}

		$source = get_attached_file( $attachment_id );
		if ( ! is_string( $source ) || ! is_readable( $source ) ) {
			return false;
		}

		$target_dir = dirname( $absolute );
		if ( ! is_dir( $target_dir ) ) {
			wp_mkdir_p( $target_dir );
		}

		$source_hash = self::get_attachment_file_hash( $attachment_id, $source );
		$target_hash = false;
		if ( is_file( $absolute ) ) {
			$target_hash = md5_file( $absolute );
		}
		if ( is_string( $source_hash ) && is_string( $target_hash ) && $source_hash === $target_hash ) {
			update_post_meta( $attachment_id, self::META_MEDIA_PATH, $relative_path );
			return false;
		}

		if ( ! copy( $source, $absolute ) ) {
			$messages[] = sprintf(
				/* translators: %s: relative media path */
				__( 'Failed to write media %s.', \ASC_AI_PLUGIN_DOMAIN ),
				self::MEDIA_RELATIVE_DIR . $relative_path
			);
			return false;
		}

		update_post_meta( $attachment_id, self::META_MEDIA_PATH, $relative_path );

		return true;
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @param string $relative_path Path under content/media/.
	 *
	 * @return array<string, mixed>
	 */
	private static function build_manifest_media_row_from_attachment( int $attachment_id, string $relative_path ): array {
		$filetype = wp_check_filetype( basename( $relative_path ), null );
		$mime = '';
		if ( is_array( $filetype ) && isset( $filetype['type'] ) ) {
			$mime = (string) $filetype['type'];
		}

		$post = get_post( $attachment_id );
		$title = '';
		$caption = '';
		$description = '';
		if ( $post instanceof \WP_Post ) {
			$title = (string) $post->post_title;
			$caption = (string) $post->post_excerpt;
			$description = (string) $post->post_content;
		}
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

		$row = array(
			'filename' => $relative_path,
			'title' => $title,
			'alt' => $alt,
			'caption' => $caption,
			'description' => $description,
		);

		if ( '' !== $mime ) {
			$row['mime'] = $mime;
		}

		return $row;
	}

	/**
	 * Ensure that an attachment has a META_MEDIA_PATH meta value.
	 *
	 * If none exists, defaults to the basename of the attached file.
	 *
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return string Media relative path.
	 */
	public static function ensure_attachment_has_media_path( int $attachment_id ): string {
		$relative_path = trim( (string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true ) );
		if ( '' !== $relative_path ) {
			return $relative_path;
		}

		$file = get_attached_file( $attachment_id );
		if ( is_string( $file ) && '' !== $file ) {
			$basename = basename( $file );
			if ( '' !== $basename ) {
				update_post_meta( $attachment_id, self::META_MEDIA_PATH, $basename );
				if ( is_array( self::$media_path_cache ) ) {
					self::$media_path_cache[ $basename ] = $attachment_id;
				}
				return $basename;
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $binding Binding row.
	 * @param int $attachment_id Attachment ID.
	 * @param list<string> $messages Log lines.
	 *
	 * @return bool
	 */
	private static function apply_setting_binding( array $binding, int $attachment_id, array &$messages ): bool {
		$option = (string) ( $binding['option'] ?? '' );
		$key = (string) ( $binding['key'] ?? '' );
		if ( '' === $option || '' === $key ) {
			return false;
		}

		$settings = get_option( $option, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$current = (int) ( $settings[ $key ] ?? 0 );
		if ( $current === $attachment_id ) {
			return false;
		}

		$settings[ $key ] = $attachment_id;
		update_option( $option, $settings );

		$messages[] = sprintf(
			/* translators: 1: option key, 2: media path */
			__( 'Linked media binding %1$s → %2$s.', \ASC_AI_PLUGIN_DOMAIN ),
			$key,
			(string) ( $binding['media_filename'] ?? '' )
		);

		return true;
	}

	/**
	 * @param array<string, mixed> $binding Binding row.
	 * @param int $attachment_id Attachment ID.
	 * @param list<string> $messages Log lines.
	 *
	 * @return bool
	 */
	private static function apply_featured_binding( array $binding, int $attachment_id, array &$messages ): bool {
		$post_type = trim( (string) ( $binding['post_type'] ?? '' ) );
		$slug = trim( (string) ( $binding['slug'] ?? '' ) );
		if ( '' === $post_type || '' === $slug ) {
			return false;
		}

		$post = ContentSync::query_post_by_slug( $post_type, $slug, false );
		if ( ! $post instanceof \WP_Post ) {
			$post = get_page_by_path( $slug, OBJECT, $post_type );
		}
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$current = (int) get_post_thumbnail_id( (int) $post->ID );
		if ( $current === $attachment_id ) {
			return false;
		}

		set_post_thumbnail( (int) $post->ID, $attachment_id );

		$messages[] = sprintf(
			/* translators: 1: post slug, 2: media path */
			__( 'Set featured image for %1$s from %2$s.', \ASC_AI_PLUGIN_DOMAIN ),
			$slug,
			(string) ( $binding['media_filename'] ?? '' )
		);

		return true;
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 * @param array<string, mixed> $manifest_row Manifest metadata.
	 *
	 * @return bool True when metadata changed.
	 */
	private static function apply_manifest_metadata_to_attachment( int $attachment_id, array $manifest_row ): bool {
		$changed = false;
		$post = get_post( $attachment_id );
		if ( $post ) {
			$update_data = array();
			$title = self::manifest_title_for_row( $manifest_row, '' );
			if ( '' !== $title && $title !== $post->post_title ) {
				$update_data['post_title'] = $title;
			}

			if ( isset( $manifest_row['caption'] ) ) {
				$caption = trim( (string) $manifest_row['caption'] );
				if ( $caption !== trim( $post->post_excerpt ) ) {
					$update_data['post_excerpt'] = $caption;
				}
			}

			if ( isset( $manifest_row['description'] ) ) {
				$description = trim( (string) $manifest_row['description'] );
				if ( $description !== trim( $post->post_content ) ) {
					$update_data['post_content'] = $description;
				}
			}

			if ( ! empty( $update_data ) ) {
				$update_data['ID'] = $attachment_id;
				wp_update_post( $update_data );
				$changed = true;
			}
		}

		if ( isset( $manifest_row['alt'] ) ) {
			$alt = trim( (string) $manifest_row['alt'] );
			$current_alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
			if ( $alt !== $current_alt ) {
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
				$changed = true;
			}
		}

		return $changed;
	}

	/**
	 * @param array<string, mixed> $manifest_row Manifest metadata.
	 * @param string $relative_path Fallback title source.
	 *
	 * @return string
	 */
	private static function manifest_title_for_row( array $manifest_row, string $relative_path ): string {
		if ( isset( $manifest_row['title'] ) ) {
			$title = trim( (string) $manifest_row['title'] );
			if ( '' !== $title ) {
				return $title;
			}
		}

		if ( '' === $relative_path ) {
			return '';
		}

		$base = pathinfo( $relative_path, PATHINFO_FILENAME );
		$base = str_replace( array( '-', '_' ), ' ', $base );

		return ucwords( $base );
	}

	/**
	 * Delete WordPress media attachments managed by the boiler whose file is missing from content/media/.
	 *
	 * @param list<string> $messages Messages accumulator.
	 *
	 * @return int Number of attachments deleted.
	 */
	public static function delete_orphan_wordpress_media_for_import( array &$messages ): int {
		$query = new \WP_Query(
			array(
				'post_type' => 'attachment',
				'post_status' => 'inherit',
				'posts_per_page' => -1,
				'fields' => 'ids',
				'meta_key' => self::META_MEDIA_PATH,
				'no_found_rows' => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$attachment_ids = $query->posts;
		wp_reset_postdata();

		if ( empty( $attachment_ids ) ) {
			return 0;
		}

		$disk_files = array_flip( self::list_media_files() );
		$removed = 0;

		foreach ( $attachment_ids as $id ) {
			$attachment_id = (int) $id;
			if ( $attachment_id <= 0 ) {
				continue;
			}

			$relative_path = self::normalize_relative_path(
				(string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true )
			);
			if ( '' === $relative_path ) {
				continue;
			}

			if ( isset( $disk_files[ $relative_path ] ) ) {
				continue;
			}

			if ( ! current_user_can( 'delete_post', $attachment_id ) ) {
				$messages[] = sprintf(
					/* translators: 1: media path, 2: attachment ID */
					__( 'Skipped removing media "%1$s" (ID %2$d): insufficient permission.', \ASC_AI_PLUGIN_DOMAIN ),
					$relative_path,
					$attachment_id
				);
				continue;
			}

			$deleted = wp_delete_attachment( $attachment_id, true );
			if ( false !== $deleted && null !== $deleted ) {
				++$removed;
				if ( is_array( self::$media_path_cache ) ) {
					unset( self::$media_path_cache[ $relative_path ] );
				}
				$messages[] = sprintf(
					/* translators: 1: media path, 2: attachment ID */
					__( 'Removed orphan WordPress media "%1$s" (missing file, ID %2$d).', \ASC_AI_PLUGIN_DOMAIN ),
					$relative_path,
					$attachment_id
				);
			} else {
				$messages[] = sprintf(
					/* translators: 1: media path, 2: attachment ID */
					__( 'Could not remove orphan WordPress media "%1$s" (ID %2$d).', \ASC_AI_PLUGIN_DOMAIN ),
					$relative_path,
					$attachment_id
				);
			}
		}

		return $removed;
	}

	/**
	 * Delete files in content/media/ on disk that have no matching WordPress attachment.
	 *
	 * @param list<string> $messages Messages accumulator.
	 *
	 * @return int Number of files deleted.
	 */
	public static function delete_orphan_disk_media_for_export( array &$messages ): int {
		$disk_files = self::list_media_files();
		if ( array() === $disk_files ) {
			return 0;
		}

		$exported_paths = array();
		foreach ( self::collect_attachment_ids_for_export() as $attachment_id ) {
			$relative_path = self::normalize_relative_path(
				(string) get_post_meta( $attachment_id, self::META_MEDIA_PATH, true )
			);
			if ( '' !== $relative_path ) {
				$exported_paths[ $relative_path ] = true;
			}
		}

		$deleted = 0;
		foreach ( $disk_files as $relative_path ) {
			if ( isset( $exported_paths[ $relative_path ] ) ) {
				continue;
			}

			$absolute = self::resolve_media_file_path( $relative_path );
			if ( '' === $absolute || ! file_exists( $absolute ) || ! is_file( $absolute ) ) {
				continue;
			}

			if ( unlink( $absolute ) ) {
				++$deleted;
				$messages[] = sprintf(
					/* translators: %s: relative media path */
					__( 'Deleted orphan media file content/media/%s.', \ASC_AI_PLUGIN_DOMAIN ),
					$relative_path
				);
			} else {
				$messages[] = sprintf(
					/* translators: %s: relative media path */
					__( 'Could not delete orphan media file content/media/%s.', \ASC_AI_PLUGIN_DOMAIN ),
					$relative_path
				);
			}
		}

		return $deleted;
	}

	/**
	 * @param string $relative_path Path under content/media/.
	 *
	 * @return string
	 */
	private static function normalize_relative_path( string $relative_path ): string {
		$relative_path = str_replace( '\\', '/', trim( $relative_path ) );
		return ltrim( $relative_path, '/' );
	}
}
