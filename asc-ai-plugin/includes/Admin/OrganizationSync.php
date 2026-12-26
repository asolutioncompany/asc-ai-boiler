<?php
/**
 * Sync top-level `organization` object in content-manifest.json with the active site layer.
 *
 * @package asc-ai-boiler
 */

declare( strict_types = 1 );

namespace ASC\AI_BOILER\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provider-neutral organization manifest synchronization via filter hooks.
 */
final class OrganizationSync {

	/**
	 * Filter: import `organization` manifest data into the active site layer.
	 *
	 * @var string
	 */
	public const FILTER_IMPORT = 'asc_ai_boiler_organization_import';

	/**
	 * Filter: export `organization` data from the active site layer.
	 *
	 * @var string
	 */
	public const FILTER_EXPORT = 'asc_ai_boiler_organization_export';

	/**
	 * Filter: detect differences between manifest `organization` data and the active site layer.
	 *
	 * @var string
	 */
	public const FILTER_DIFFERENCES = 'asc_ai_boiler_organization_differences';

	/**
	 * Load the top-level `organization` object from content-manifest.json.
	 *
	 * @return array<string, mixed>|null Null when the manifest does not declare `organization`.
	 */
	public static function load_manifest_organization(): ?array {
		$data = ContentManifest::load_content_manifest();
		if ( ! is_array( $data ) || ! array_key_exists( 'organization', $data ) || ! is_array( $data['organization'] ) ) {
			return null;
		}

		return $data['organization'];
	}

	/**
	 * Import `organization` from content-manifest.json via the site layer filter.
	 *
	 * @param list<string> $messages Messages accumulator.
	 *
	 * @return bool True when organization settings were updated.
	 */
	public static function import_manifest_organization( array &$messages ): bool {
		$manifest_org = self::load_manifest_organization();
		if ( null === $manifest_org ) {
			return false;
		}

		$changed = (bool) apply_filters( self::FILTER_IMPORT, false, $manifest_org );
		if ( $changed ) {
			$messages[] = __( 'Updated organization and contact settings from content-manifest.json.', \ASC_AI_PLUGIN_DOMAIN );
		}

		return $changed;
	}

	/**
	 * Build the `organization` object for content-manifest.json export.
	 *
	 * @return array<string, mixed>|null Null when no site layer handles organization export.
	 */
	public static function build_export_manifest_organization(): ?array {
		$exported = apply_filters( self::FILTER_EXPORT, null );
		if ( ! is_array( $exported ) ) {
			return null;
		}

		return $exported;
	}

	/**
	 * Detect differences between manifest `organization` and the active site layer.
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function detect_differences(): array {
		$manifest_org = self::load_manifest_organization();
		if ( null === $manifest_org ) {
			return array();
		}

		$issues = apply_filters( self::FILTER_DIFFERENCES, array(), $manifest_org );
		if ( ! is_array( $issues ) || array() === $issues ) {
			return array();
		}

		$clean_issues = array();
		foreach ( $issues as $issue ) {
			if ( is_string( $issue ) && '' !== trim( $issue ) ) {
				$clean_issues[] = $issue;
			}
		}

		if ( array() === $clean_issues ) {
			return array();
		}

		return array(
			array(
				'relative_path' => 'content/content-manifest.json organization',
				'issues' => $clean_issues,
				'suggestion' => 'unclear',
				'suggestion_note' => __( 'Organization settings do not store modification times. Review the values, then import from the manifest or export from WordPress.', \ASC_AI_PLUGIN_DOMAIN ),
				'file_modified_gmt' => '',
				'wp_modified_gmt' => '',
			),
		);
	}
}
