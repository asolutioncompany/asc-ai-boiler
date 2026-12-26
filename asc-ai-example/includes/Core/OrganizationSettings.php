<?php
/**
 * Organization and Contact settings, Yoast fallback helpers, and manifest sync.
 *
 * @package asc-ai-example
 */

declare( strict_types = 1 );

namespace ASC\AI_EXAMPLE\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared organization settings for admin, shortcodes, schema, and sync.
 */
final class OrganizationSettings {

	/**
	 * Option key for organization settings.
	 *
	 * @var string
	 */
	public const OPTION_KEY = 'example_organization_settings';

	/**
	 * Default supported Schema.org types and labels.
	 *
	 * @return array<string, string>
	 */
	public static function get_business_types(): array {
		$types = array(
			'Organization' => __( 'Organization (general / online / software)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'LocalBusiness' => __( 'LocalBusiness (general brick-and-mortar or local service)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'HomeAndConstructionBusiness' => __( 'HomeAndConstructionBusiness (plumber, handyman, trades, landscaping)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'LegalService' => __( 'LegalService (law firm / solo attorney)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'Physician' => __( 'Physician (solo medical practice)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'Dentist' => __( 'Dentist (dental practice)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'MedicalClinic' => __( 'MedicalClinic (medical clinic)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'Church' => __( 'Church (church / place of worship)', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
		);

		$filtered = apply_filters( 'example_organization_schema_types', $types );
		if ( ! is_array( $filtered ) || array() === $filtered ) {
			return $types;
		}

		$clean = array();
		foreach ( $filtered as $key => $label ) {
			$clean_key = preg_replace( '/[^A-Za-z0-9]/', '', (string) $key );
			if ( is_string( $clean_key ) && '' !== $clean_key ) {
				$clean[ $clean_key ] = sanitize_text_field( (string) $label );
			}
		}

		if ( array() === $clean ) {
			return $types;
		}

		return $clean;
	}

	/**
	 * Whether a schema type supports openingHours in Schema.org.
	 *
	 * @param string $type Schema.org type.
	 *
	 * @return bool
	 */
	public static function type_supports_hours( string $type ): bool {
		return 'Organization' !== $type;
	}

	/**
	 * Whether a schema type is a medical practice subtype.
	 *
	 * @param string $type Schema.org type.
	 *
	 * @return bool
	 */
	public static function is_medical_type( string $type ): bool {
		return in_array( $type, array( 'Physician', 'Dentist', 'MedicalClinic' ), true );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			'name' => '',
			'business_type' => 'Organization',
			'url' => '',
			'logo' => '',
			'phone' => '',
			'phone_24h' => '',
			'fax' => '',
			'email' => '',
			'address' => '',
			'hours' => '',
			'area_served' => array(),
			'price_range' => '',
			'map_url' => '',
			'latitude' => '',
			'longitude' => '',
			'specialties' => array(),
			'social_urls' => array(),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$defaults = self::get_default_settings();
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = $defaults;
		$text_keys = array(
			'name',
			'url',
			'logo',
			'phone',
			'phone_24h',
			'fax',
			'email',
			'address',
			'hours',
			'price_range',
			'map_url',
			'latitude',
			'longitude',
		);
		foreach ( $text_keys as $text_key ) {
			if ( isset( $stored[ $text_key ] ) ) {
				$settings[ $text_key ] = (string) $stored[ $text_key ];
			}
		}
		$settings['logo'] = self::sanitize_logo_filename( (string) $settings['logo'] );

		$allowed_types = array_keys( self::get_business_types() );
		if ( isset( $stored['business_type'] ) && in_array( $stored['business_type'], $allowed_types, true ) ) {
			$settings['business_type'] = (string) $stored['business_type'];
		}

		if ( isset( $stored['area_served'] ) && is_array( $stored['area_served'] ) ) {
			$settings['area_served'] = self::sanitize_text_list( $stored['area_served'] );
		}

		if ( isset( $stored['specialties'] ) && is_array( $stored['specialties'] ) ) {
			$settings['specialties'] = self::sanitize_text_list( $stored['specialties'] );
		}

		if ( isset( $stored['social_urls'] ) && is_array( $stored['social_urls'] ) ) {
			$settings['social_urls'] = self::sanitize_social_urls_list( $stored['social_urls'] );
		}

		return $settings;
	}

	/**
	 * Sanitize posted form input for organization settings.
	 *
	 * @param mixed $input Posted array.
	 *
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings_input( mixed $input ): array {
		$out = self::get_default_settings();
		if ( ! is_array( $input ) ) {
			return $out;
		}

		$single_line_keys = array( 'name', 'phone', 'phone_24h', 'fax', 'price_range', 'latitude', 'longitude' );
		foreach ( $single_line_keys as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( (string) $input[ $key ] );
			}
		}

		if ( isset( $input['logo'] ) ) {
			$out['logo'] = self::sanitize_logo_filename( (string) $input['logo'] );
		}

		$allowed_types = array_keys( self::get_business_types() );
		if ( isset( $input['business_type'] ) ) {
			$type = sanitize_text_field( (string) $input['business_type'] );
			if ( in_array( $type, $allowed_types, true ) ) {
				$out['business_type'] = $type;
			}
		}

		if ( isset( $input['logo_attachment_id'] ) ) {
			$logo_id = absint( $input['logo_attachment_id'] );
			if ( $logo_id > 0 && 'attachment' === get_post_type( $logo_id ) && wp_attachment_is_image( $logo_id ) ) {
				$media_path = self::sanitize_logo_filename(
					(string) get_post_meta( $logo_id, Media::META_MEDIA_PATH, true )
				);
				if ( '' === $media_path ) {
					$attached_file = get_attached_file( $logo_id );
					if ( is_string( $attached_file ) && '' !== $attached_file ) {
						$media_path = self::sanitize_logo_filename( sanitize_file_name( wp_basename( $attached_file ) ) );
						if ( '' !== $media_path ) {
							update_post_meta( $logo_id, Media::META_MEDIA_PATH, $media_path );
						}
					}
				}
				$out['logo'] = $media_path;
			} elseif ( 0 === $logo_id && ! isset( $input['logo'] ) ) {
				$out['logo'] = '';
			}
		}

		if ( isset( $input['url'] ) ) {
			$raw_url = trim( (string) $input['url'] );
			if ( '' !== $raw_url ) {
				$out['url'] = esc_url_raw( $raw_url, array( 'http', 'https' ) );
			}
		}

		if ( isset( $input['email'] ) ) {
			$raw_email = trim( (string) $input['email'] );
			if ( '' !== $raw_email ) {
				$out['email'] = sanitize_email( $raw_email );
			}
		}

		if ( isset( $input['map_url'] ) ) {
			$raw_map = trim( (string) $input['map_url'] );
			if ( '' !== $raw_map ) {
				$out['map_url'] = esc_url_raw( $raw_map, array( 'http', 'https' ) );
			}
		}

		if ( isset( $input['address'] ) ) {
			$out['address'] = sanitize_textarea_field( (string) $input['address'] );
		}

		if ( isset( $input['hours'] ) ) {
			$out['hours'] = sanitize_textarea_field( (string) $input['hours'] );
		}

		$out['area_served'] = self::parse_list_input( $input['area_served'] ?? array() );
		$out['specialties'] = self::parse_list_input( $input['specialties'] ?? array() );

		if ( isset( $input['social_urls'] ) ) {
			if ( is_array( $input['social_urls'] ) ) {
				$out['social_urls'] = self::sanitize_social_urls_list( $input['social_urls'] );
			} else {
				$lines = preg_split( '/\r\n|\r|\n/', (string) $input['social_urls'] );
				if ( is_array( $lines ) ) {
					$out['social_urls'] = self::sanitize_social_urls_list( $lines );
				}
			}
		}

		return $out;
	}

	/**
	 * @param mixed $raw Array or newline-separated string.
	 *
	 * @return list<string>
	 */
	private static function parse_list_input( mixed $raw ): array {
		if ( is_array( $raw ) ) {
			return self::sanitize_text_list( $raw );
		}
		if ( is_string( $raw ) ) {
			$lines = preg_split( '/\r\n|\r|\n/', $raw );
			if ( is_array( $lines ) ) {
				return self::sanitize_text_list( $lines );
			}
		}

		return array();
	}

	/**
	 * @param array<int|string, mixed> $items Raw string list.
	 *
	 * @return list<string>
	 */
	public static function sanitize_text_list( array $items ): array {
		$out = array();
		foreach ( $items as $item ) {
			$clean = sanitize_text_field( trim( (string) $item ) );
			if ( '' !== $clean && ! in_array( $clean, $out, true ) ) {
				$out[] = $clean;
			}
		}

		return $out;
	}

	/**
	 * Validate a portable relative image filename under content/media/.
	 *
	 * @param string $filename Raw relative path.
	 *
	 * @return string Validated path or empty string.
	 */
	public static function sanitize_logo_filename( string $filename ): string {
		$normalized = ltrim( str_replace( '\\', '/', trim( $filename ) ), '/' );
		if ( '' === $normalized || str_contains( $normalized, '..' ) ) {
			return '';
		}

		if ( 1 !== preg_match( '#^[a-zA-Z0-9][a-zA-Z0-9_\-./]*\.(jpg|jpeg|png|webp|gif|svg)$#', $normalized ) ) {
			return '';
		}

		return $normalized;
	}

	/**
	 * @param array<int|string, mixed> $urls Raw URL list.
	 *
	 * @return list<string>
	 */
	public static function sanitize_social_urls_list( array $urls ): array {
		$out = array();
		foreach ( $urls as $raw_url ) {
			$trimmed = trim( (string) $raw_url );
			if ( '' === $trimmed ) {
				continue;
			}
			$clean = esc_url_raw( $trimmed, array( 'http', 'https' ) );
			if ( '' !== $clean && ! in_array( $clean, $out, true ) ) {
				$out[] = $clean;
			}
		}

		return $out;
	}

	/**
	 * Read Yoast SEO Free organization logo attachment ID and URL if configured.
	 *
	 * @return array{id:int, url:string}
	 */
	public static function get_yoast_logo_info(): array {
		$titles = get_option( 'wpseo_titles', array() );
		if ( ! is_array( $titles ) ) {
			return array(
				'id' => 0,
				'url' => '',
			);
		}

		$logo_id = 0;
		$logo_url = '';
		if ( ! empty( $titles['company_logo_id'] ) ) {
			$logo_id = (int) $titles['company_logo_id'];
			$url = wp_get_attachment_image_url( $logo_id, 'medium' );
			if ( is_string( $url ) && '' !== $url ) {
				$logo_url = esc_url_raw( $url );
			}
		}

		if ( '' === $logo_url && ! empty( $titles['company_logo'] ) ) {
			$logo_url = esc_url_raw( (string) $titles['company_logo'] );
		}

		return array(
			'id' => $logo_id,
			'url' => $logo_url,
		);
	}

	/**
	 * Read Yoast SEO Free organization name if configured.
	 *
	 * @return string
	 */
	public static function get_yoast_organization_name(): string {
		$titles = get_option( 'wpseo_titles', array() );
		if ( ! is_array( $titles ) ) {
			return '';
		}

		$name = trim( (string) ( $titles['company_name'] ?? '' ) );
		return sanitize_text_field( $name );
	}

	/**
	 * Read Yoast SEO Free social profile URLs if configured.
	 *
	 * @return list<string>
	 */
	public static function get_yoast_social_urls(): array {
		$social = get_option( 'wpseo_social', array() );
		if ( ! is_array( $social ) ) {
			return array();
		}

		$candidates = array();
		if ( ! empty( $social['facebook_site'] ) ) {
			$candidates[] = (string) $social['facebook_site'];
		}
		if ( ! empty( $social['twitter_site'] ) ) {
			$handle = ltrim( trim( (string) $social['twitter_site'] ), '@' );
			if ( '' !== $handle ) {
				if ( 0 === strpos( $handle, 'http://' ) || 0 === strpos( $handle, 'https://' ) ) {
					$candidates[] = $handle;
				} else {
					$candidates[] = 'https://x.com/' . $handle;
				}
			}
		}
		if ( ! empty( $social['other_social_urls'] ) && is_array( $social['other_social_urls'] ) ) {
			foreach ( $social['other_social_urls'] as $url ) {
				$candidates[] = (string) $url;
			}
		}

		$legacy_keys = array(
			'instagram_url',
			'linkedin_url',
			'myspace_url',
			'pinterest_url',
			'youtube_url',
			'wikipedia_url',
		);
		foreach ( $legacy_keys as $key ) {
			if ( ! empty( $social[ $key ] ) ) {
				$candidates[] = (string) $social[ $key ];
			}
		}

		return self::sanitize_social_urls_list( $candidates );
	}

	/**
	 * Resolve public organization name, reusing Yoast or site title when blank.
	 *
	 * @return string
	 */
	public static function get_effective_name(): string {
		$settings = self::get_settings();
		$name = trim( (string) $settings['name'] );
		if ( '' !== $name ) {
			return $name;
		}

		$yoast_name = self::get_yoast_organization_name();
		if ( '' !== $yoast_name ) {
			return $yoast_name;
		}

		return sanitize_text_field( (string) get_bloginfo( 'name' ) );
	}

	/**
	 * Resolve social URLs, merging site layer URLs with Yoast URLs when present.
	 *
	 * @return list<string>
	 */
	public static function get_effective_social_urls(): array {
		$settings = self::get_settings();
		$stored = array();
		if ( is_array( $settings['social_urls'] ) ) {
			$stored = $settings['social_urls'];
		}
		if ( array() !== $stored ) {
			return $stored;
		}

		return self::get_yoast_social_urls();
	}

	/**
	 * Read a single named organization field for shortcodes.
	 *
	 * @param string $field Field name.
	 *
	 * @return string|list<string>
	 */
	public static function get_field_value( string $field ): string|array {
		$settings = self::get_settings();
		switch ( $field ) {
			case 'name':
				return self::get_effective_name();
			case 'url':
				$org_url = trim( (string) $settings['url'] );
				if ( '' !== $org_url ) {
					return $org_url;
				}
				return trailingslashit( home_url() );
			case 'logo':
				return trim( (string) $settings['logo'] );
			case 'phone':
				return trim( (string) $settings['phone'] );
			case 'phone_24h':
				return trim( (string) $settings['phone_24h'] );
			case 'fax':
				return trim( (string) $settings['fax'] );
			case 'email':
				return trim( (string) $settings['email'] );
			case 'address':
				return trim( (string) $settings['address'] );
			case 'hours':
				return trim( (string) $settings['hours'] );
			case 'price_range':
				return trim( (string) $settings['price_range'] );
			case 'map_url':
				return trim( (string) $settings['map_url'] );
			case 'latitude':
				return trim( (string) $settings['latitude'] );
			case 'longitude':
				return trim( (string) $settings['longitude'] );
			case 'area_served':
				return is_array( $settings['area_served'] ) ? $settings['area_served'] : array();
			case 'specialties':
				return is_array( $settings['specialties'] ) ? $settings['specialties'] : array();
			case 'social':
			case 'social_urls':
				return self::get_effective_social_urls();
			case 'business_type':
				return (string) $settings['business_type'];
			default:
				return '';
		}
	}

	/**
	 * Import `organization` object from content-manifest.json.
	 *
	 * Preserves existing settings when a manifest omits a field.
	 * Treats an explicit empty value as a request to clear that field.
	 *
	 * @param bool $changed Existing filter state.
	 * @param array<string, mixed> $manifest_org Manifest `organization` object.
	 *
	 * @return bool True when settings changed.
	 */
	public static function import_from_manifest( bool $changed, array $manifest_org ): bool {
		$current = self::get_settings();
		$updated = $current;

		$single_line = array( 'name', 'phone', 'phone_24h', 'fax', 'price_range', 'latitude', 'longitude' );
		foreach ( $single_line as $key ) {
			if ( array_key_exists( $key, $manifest_org ) ) {
				$updated[ $key ] = sanitize_text_field( (string) $manifest_org[ $key ] );
			}
		}

		if ( array_key_exists( 'logo', $manifest_org ) ) {
			$updated['logo'] = self::sanitize_logo_filename( (string) $manifest_org['logo'] );
		}

		foreach ( array( 'address', 'hours' ) as $textarea_key ) {
			if ( array_key_exists( $textarea_key, $manifest_org ) ) {
				$updated[ $textarea_key ] = sanitize_textarea_field( (string) $manifest_org[ $textarea_key ] );
			}
		}

		if ( array_key_exists( 'url', $manifest_org ) ) {
			$raw_url = trim( (string) $manifest_org['url'] );
			if ( '' === $raw_url ) {
				$updated['url'] = '';
			} else {
				$updated['url'] = esc_url_raw( $raw_url, array( 'http', 'https' ) );
			}
		}

		if ( array_key_exists( 'email', $manifest_org ) ) {
			$raw_email = trim( (string) $manifest_org['email'] );
			if ( '' === $raw_email ) {
				$updated['email'] = '';
			} else {
				$sanitized_email = sanitize_email( $raw_email );
				if ( '' !== $sanitized_email ) {
					$updated['email'] = $sanitized_email;
				}
			}
		}

		if ( array_key_exists( 'map_url', $manifest_org ) ) {
			$raw_map = trim( (string) $manifest_org['map_url'] );
			if ( '' === $raw_map ) {
				$updated['map_url'] = '';
			} else {
				$updated['map_url'] = esc_url_raw( $raw_map, array( 'http', 'https' ) );
			}
		}

		$allowed_types = array_keys( self::get_business_types() );
		if ( array_key_exists( 'business_type', $manifest_org ) ) {
			$type = sanitize_text_field( (string) $manifest_org['business_type'] );
			if ( in_array( $type, $allowed_types, true ) ) {
				$updated['business_type'] = $type;
			} elseif ( '' === $type ) {
				$updated['business_type'] = 'Organization';
			}
		}

		if ( array_key_exists( 'area_served', $manifest_org ) && is_array( $manifest_org['area_served'] ) ) {
			$updated['area_served'] = self::sanitize_text_list( $manifest_org['area_served'] );
		}

		if ( array_key_exists( 'specialties', $manifest_org ) && is_array( $manifest_org['specialties'] ) ) {
			$updated['specialties'] = self::sanitize_text_list( $manifest_org['specialties'] );
		}

		if ( array_key_exists( 'social_urls', $manifest_org ) && is_array( $manifest_org['social_urls'] ) ) {
			$updated['social_urls'] = self::sanitize_social_urls_list( $manifest_org['social_urls'] );
		}

		if ( $updated === $current ) {
			return $changed;
		}

		update_option( self::OPTION_KEY, $updated );
		return true;
	}

	/**
	 * Export current dashboard organization settings for content-manifest.json.
	 *
	 * Includes cleared values so the next import preserves those edits.
	 *
	 * @return array<string, mixed>
	 */
	public static function export_to_manifest(): array {
		$settings = self::get_settings();
		return array(
			'name' => (string) $settings['name'],
			'business_type' => (string) $settings['business_type'],
			'url' => (string) $settings['url'],
			'logo' => (string) $settings['logo'],
			'phone' => (string) $settings['phone'],
			'phone_24h' => (string) $settings['phone_24h'],
			'fax' => (string) $settings['fax'],
			'email' => (string) $settings['email'],
			'address' => (string) $settings['address'],
			'hours' => (string) $settings['hours'],
			'area_served' => array_values( (array) $settings['area_served'] ),
			'price_range' => (string) $settings['price_range'],
			'map_url' => (string) $settings['map_url'],
			'latitude' => (string) $settings['latitude'],
			'longitude' => (string) $settings['longitude'],
			'specialties' => array_values( (array) $settings['specialties'] ),
			'social_urls' => array_values( (array) $settings['social_urls'] ),
		);
	}

	/**
	 * Detect differences between manifest `organization` and stored settings.
	 *
	 * @param list<string> $issues Existing issues.
	 * @param array<string, mixed> $manifest_org Manifest `organization` object.
	 *
	 * @return list<string>
	 */
	public static function detect_manifest_differences( array $issues, array $manifest_org ): array {
		$current = self::get_settings();

		$string_fields = array(
			'name' => __( 'Organization name', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'business_type' => __( 'Organization schema type', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'url' => __( 'Organization URL', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'logo' => __( 'Organization logo', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'phone' => __( 'Organization phone', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'phone_24h' => __( 'Organization 24-hour phone', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'fax' => __( 'Organization fax', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'email' => __( 'Organization email', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'address' => __( 'Organization address', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'hours' => __( 'Organization business hours', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'price_range' => __( 'Organization price range', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'map_url' => __( 'Organization map URL', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'latitude' => __( 'Organization latitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'longitude' => __( 'Organization longitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
		);

		foreach ( $string_fields as $key => $label ) {
			if ( ! array_key_exists( $key, $manifest_org ) ) {
				continue;
			}
			$manifest_val = trim( (string) $manifest_org[ $key ] );
			if ( 'email' === $key && '' !== $manifest_val ) {
				$manifest_val = sanitize_email( $manifest_val );
			} elseif ( ( 'map_url' === $key || 'url' === $key ) && '' !== $manifest_val ) {
				$manifest_val = esc_url_raw( $manifest_val, array( 'http', 'https' ) );
			} elseif ( 'logo' === $key && '' !== $manifest_val ) {
				$manifest_val = self::sanitize_logo_filename( $manifest_val );
			} elseif ( 'business_type' === $key && '' === $manifest_val ) {
				$manifest_val = 'Organization';
			}
			$current_val = trim( (string) ( $current[ $key ] ?? '' ) );
			if ( $manifest_val !== $current_val ) {
				$issues[] = sprintf(
					/* translators: %s: field label */
					__( '%s differs from content-manifest.json.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
					$label
				);
			}
		}

		if ( array_key_exists( 'area_served', $manifest_org ) && is_array( $manifest_org['area_served'] ) ) {
			$manifest_areas = self::sanitize_text_list( $manifest_org['area_served'] );
			$current_areas = array();
			if ( is_array( $current['area_served'] ) ) {
				$current_areas = $current['area_served'];
			}
			if ( $manifest_areas !== $current_areas ) {
				$issues[] = __( 'Organization service areas differ from content-manifest.json.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
			}
		}

		if ( array_key_exists( 'specialties', $manifest_org ) && is_array( $manifest_org['specialties'] ) ) {
			$manifest_spec = self::sanitize_text_list( $manifest_org['specialties'] );
			$current_spec = array();
			if ( is_array( $current['specialties'] ) ) {
				$current_spec = $current['specialties'];
			}
			if ( $manifest_spec !== $current_spec ) {
				$issues[] = __( 'Organization specialties differ from content-manifest.json.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
			}
		}

		if ( array_key_exists( 'social_urls', $manifest_org ) && is_array( $manifest_org['social_urls'] ) ) {
			$manifest_urls = self::sanitize_social_urls_list( $manifest_org['social_urls'] );
			$current_urls = array();
			if ( is_array( $current['social_urls'] ) ) {
				$current_urls = $current['social_urls'];
			}
			if ( $manifest_urls !== $current_urls ) {
				$issues[] = __( 'Organization social profile URLs differ from content-manifest.json.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
			}
		}

		return $issues;
	}
}
