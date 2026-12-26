<?php
/**
 * Organization and LocalBusiness structured data output for Yoast and standalone sites.
 *
 * @package asc-ai-example
 */

declare( strict_types = 1 );

namespace ASC\AI_EXAMPLE\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ASC\AI_EXAMPLE\Core\Media;
use ASC\AI_EXAMPLE\Core\OrganizationSettings;

/**
 * Extends Yoast Organization schema or outputs standalone JSON-LD when Yoast is inactive.
 */
final class OrganizationSchema {

	/**
	 * Register schema hooks.
	 */
	public function __construct() {
		add_filter( 'wpseo_schema_organization', array( $this, 'filter_yoast_organization_schema' ), 10, 1 );
		add_action( 'wp_head', array( $this, 'render_standalone_schema' ), 20 );
	}

	/**
	 * Extend Yoast SEO's Organization graph node with missing business details.
	 *
	 * Preserves the existing @id and any values already supplied by Yoast.
	 *
	 * @param array<string, mixed> $data Yoast Organization schema node.
	 *
	 * @return array<string, mixed>
	 */
	public function filter_yoast_organization_schema( array $data ): array {
		$settings = OrganizationSettings::get_settings();
		$business_type = (string) ( $settings['business_type'] ?? 'Organization' );

		if ( 'Church' === $business_type ) {
			$data['@type'] = array( 'Organization', 'Church' );
		} elseif ( 'Organization' !== $business_type ) {
			$data['@type'] = $business_type;
		}

		if ( empty( $data['name'] ) ) {
			$name = OrganizationSettings::get_effective_name();
			if ( '' !== $name ) {
				$data['name'] = $name;
			}
		}

		$org_url = trim( (string) ( $settings['url'] ?? '' ) );
		if ( '' !== $org_url ) {
			$data['url'] = $org_url;
		}

		return self::populate_common_properties( $data, $settings, $business_type, true );
	}

	/**
	 * Output standalone JSON-LD Organization / LocalBusiness schema when Yoast SEO is inactive.
	 *
	 * @return void
	 */
	public function render_standalone_schema(): void {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return;
		}

		$settings = OrganizationSettings::get_settings();
		$name = OrganizationSettings::get_effective_name();
		if ( '' === $name ) {
			return;
		}

		$business_type = (string) ( $settings['business_type'] ?? 'Organization' );
		$schema_type = $business_type;
		if ( 'Church' === $business_type ) {
			$schema_type = array( 'Organization', 'Church' );
		}

		$home = trailingslashit( home_url() );
		$org_url = trim( (string) ( $settings['url'] ?? '' ) );
		if ( '' === $org_url ) {
			$org_url = $home;
		}
		$node = array(
			'@type' => $schema_type,
			'@id' => $home . '#organization',
			'name' => $name,
			'url' => $org_url,
		);

		$node = self::populate_common_properties( $node, $settings, $business_type, false );

		if ( empty( $node['logo'] ) ) {
			$site_icon_url = get_site_icon_url();
			if ( is_string( $site_icon_url ) && '' !== $site_icon_url ) {
				$node['logo'] = esc_url_raw( $site_icon_url );
			}
		}

		$graph = array(
			'@context' => 'https://schema.org',
			'@graph' => array( $node ),
		);

		$json = wp_json_encode(
			$graph,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		);
		if ( ! is_string( $json ) || '' === $json ) {
			return;
		}

		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Populate missing business properties on an Organization/LocalBusiness/Church schema node.
	 *
	 * @param array<string, mixed> $node Schema node.
	 * @param array<string, mixed> $settings Organization settings.
	 * @param string $business_type Selected schema type.
	 * @param bool $is_yoast Whether extending an existing Yoast node.
	 *
	 * @return array<string, mixed>
	 */
	private static function populate_common_properties( array $node, array $settings, string $business_type, bool $is_yoast ): array {
		$logo_file = trim( (string) ( $settings['logo'] ?? '' ) );
		if ( empty( $node['logo'] ) && '' !== $logo_file ) {
			$logo_url = Media::get_attachment_url_for_path( $logo_file );
			if ( '' !== $logo_url ) {
				$node['logo'] = $logo_url;
			}
		}

		$phone = trim( (string) ( $settings['phone'] ?? '' ) );
		if ( empty( $node['telephone'] ) && '' !== $phone ) {
			$node['telephone'] = $phone;
		}

		$fax = trim( (string) ( $settings['fax'] ?? '' ) );
		if ( empty( $node['faxNumber'] ) && '' !== $fax ) {
			$node['faxNumber'] = $fax;
		}

		$phone_24h = trim( (string) ( $settings['phone_24h'] ?? '' ) );
		if ( '' !== $phone_24h ) {
			$contact_point = array(
				'@type' => 'ContactPoint',
				'telephone' => $phone_24h,
				'contactType' => '24-hour',
			);
			if ( empty( $node['contactPoint'] ) ) {
				$node['contactPoint'] = array( $contact_point );
			} elseif ( is_array( $node['contactPoint'] ) ) {
				if ( isset( $node['contactPoint']['@type'] ) ) {
					$node['contactPoint'] = array( $node['contactPoint'], $contact_point );
				} else {
					$node['contactPoint'][] = $contact_point;
				}
			}
		}

		$email = trim( (string) ( $settings['email'] ?? '' ) );
		if ( empty( $node['email'] ) && '' !== $email ) {
			$node['email'] = $email;
		}

		$address = trim( (string) ( $settings['address'] ?? '' ) );
		if ( empty( $node['address'] ) && '' !== $address ) {
			$node['address'] = array(
				'@type' => 'PostalAddress',
				'streetAddress' => $address,
			);
		}

		$hours = trim( (string) ( $settings['hours'] ?? '' ) );
		if ( OrganizationSettings::type_supports_hours( $business_type ) && empty( $node['openingHours'] ) && '' !== $hours ) {
			$node['openingHours'] = self::format_opening_hours( $hours );
		}

		$area_served = array();
		if ( is_array( $settings['area_served'] ?? null ) ) {
			$area_served = $settings['area_served'];
		}
		if ( empty( $node['areaServed'] ) && array() !== $area_served ) {
			$node['areaServed'] = $area_served;
		}

		$price_range = trim( (string) ( $settings['price_range'] ?? '' ) );
		if ( OrganizationSettings::type_supports_hours( $business_type ) && 'Church' !== $business_type && empty( $node['priceRange'] ) && '' !== $price_range ) {
			$node['priceRange'] = $price_range;
		}

		$map_url = trim( (string) ( $settings['map_url'] ?? '' ) );
		if ( empty( $node['hasMap'] ) && '' !== $map_url ) {
			$node['hasMap'] = $map_url;
		}

		$lat = trim( (string) ( $settings['latitude'] ?? '' ) );
		$lng = trim( (string) ( $settings['longitude'] ?? '' ) );
		if ( empty( $node['geo'] ) && '' !== $lat && '' !== $lng && is_numeric( $lat ) && is_numeric( $lng ) ) {
			$node['geo'] = array(
				'@type' => 'GeoCoordinates',
				'latitude' => (float) $lat,
				'longitude' => (float) $lng,
			);
		}

		$specialties = array();
		if ( is_array( $settings['specialties'] ?? null ) ) {
			$specialties = $settings['specialties'];
		}
		if ( array() !== $specialties ) {
			if ( OrganizationSettings::is_medical_type( $business_type ) ) {
				if ( empty( $node['medicalSpecialty'] ) ) {
					$node['medicalSpecialty'] = $specialties;
				}
			} elseif ( empty( $node['knowsAbout'] ) ) {
				$node['knowsAbout'] = $specialties;
			}
		}

		$social_urls = array();
		if ( $is_yoast ) {
			if ( is_array( $settings['social_urls'] ?? null ) ) {
				$social_urls = $settings['social_urls'];
			}
		} else {
			$social_urls = OrganizationSettings::get_effective_social_urls();
		}
		if ( array() !== $social_urls ) {
			$existing_same_as = array();
			if ( isset( $node['sameAs'] ) && is_array( $node['sameAs'] ) ) {
				$existing_same_as = $node['sameAs'];
			}
			$merged = OrganizationSettings::sanitize_social_urls_list( array_merge( $existing_same_as, $social_urls ) );
			if ( array() !== $merged ) {
				$node['sameAs'] = $merged;
			}
		}

		return $node;
	}

	/**
	 * Format multi-line opening hours into a string or array for Schema.org openingHours.
	 *
	 * @param string $hours Raw hours text.
	 *
	 * @return string|list<string>
	 */
	private static function format_opening_hours( string $hours ): string|array {
		$lines = preg_split( '/\r\n|\r|\n/', $hours );
		if ( ! is_array( $lines ) ) {
			return $hours;
		}

		$clean = array();
		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' !== $trimmed ) {
				$clean[] = $trimmed;
			}
		}

		if ( 1 === count( $clean ) ) {
			return $clean[0];
		}

		return $clean;
	}
}
