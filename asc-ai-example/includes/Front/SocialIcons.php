<?php

declare( strict_types = 1 );

namespace ASC\AI_EXAMPLE\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ASC\AI_EXAMPLE\Core\OrganizationSettings;

final class SocialIcons {
	private static function networks(): array {
		$networks = array(
			'facebook' => array(
				'label' => 'Facebook',
				'domains' => array( 'facebook.com', 'fb.com' ),
				'path' => 'M14 22v-9h3l.5-3.5H14V7.3c0-1.1.4-1.8 1.9-1.8H18V2.3c-.6-.1-1.7-.3-3-.3-3.3 0-5.2 2-5.2 5.2v2.3H7V13h2.8v9Z',
			),
			'instagram' => array(
				'label' => 'Instagram',
				'domains' => array( 'instagram.com' ),
				'path' => 'M8 2h8q6 0 6 6v8q0 6-6 6H8q-6 0-6-6V8q0-6 6-6Zm0 2q-4 0-4 4v8q0 4 4 4h8q4 0 4-4V8q0-4-4-4ZM12 7a5 5 0 1 0 0 10 5 5 0 1 0 0-10Zm0 2a3 3 0 1 1 0 6 3 3 0 1 1 0-6Zm5.4-3.6a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 1 0 0-2.4Z',
			),
			'linkedin' => array(
				'label' => 'LinkedIn',
				'domains' => array( 'linkedin.com' ),
				'path' => 'M3 8h4v13H3ZM5 2a2.3 2.3 0 1 0 0 4.6A2.3 2.3 0 1 0 5 2ZM10 8h3.8v1.8Q15 7.7 17.6 7.7 22 7.7 22 13v8h-4v-7.2q0-2.6-2-2.6t-2 2.6V21h-4Z',
			),
			'youtube' => array(
				'label' => 'YouTube',
				'domains' => array( 'youtube.com', 'youtu.be' ),
				'path' => 'M12 4.5C2 4.5 1 5 1 12s1 7.5 11 7.5S23 19 23 12 22 4.5 12 4.5ZM10 8.5v7l6-3.5Z',
			),
			'tiktok' => array(
				'label' => 'TikTok',
				'domains' => array( 'tiktok.com' ),
				'path' => 'M13 2h3.6Q17 7 22 7.4V11q-3.1 0-5.4-1.9v6.2A6.8 6.8 0 1 1 10.8 8.6v3.8a3.1 3.1 0 1 0 2.2 3Z',
			),
			'x' => array(
				'label' => 'X',
				'domains' => array( 'x.com', 'twitter.com' ),
				'path' => 'M2 2h6l5.5 7.4L20 2h2l-7.6 8.7L22.7 22h-6L10.6 13.8 3.5 22H1.4l8.2-9.5ZM5 3.5l12.5 17H20L7.3 3.5Z',
			),
			'threads' => array(
				'label' => 'Threads',
				'domains' => array( 'threads.com', 'threads.net' ),
				'path' => 'M21.5 8.1 19.4 8.7C18.7 5 16.3 3.2 12 3.2 6.9 3.2 4.5 6.1 4.5 12S7 20.8 12 20.8c4.2 0 7-2 7-4.9q0-2.2-2.5-3.1-.6 5.1-5 5.1c-5.8 0-6-7.7 1.1-7.7l1.7.1C14 7.7 11 7 9.2 9.3L7.5 8C10 4.2 16 5 16.5 10.7c3.1.9 4.7 2.7 4.7 5.2 0 4.2-3.9 7.1-9.2 7.1C5.6 23 2.2 19.2 2.2 12S5.6 1 12 1q8 0 9.5 7.1ZM14.3 12.4c-6-1-6.1 3.4-2.8 3.4q2.5 0 2.8-3.4Z',
			),
			'bluesky' => array(
				'label' => 'Bluesky',
				'domains' => array( 'bsky.app' ),
				'path' => 'M12 11C10 7.5 5 2 2.5 2.5.8 2.8 1 5.4 1.6 9.6c.4 2.7 2.6 3.5 5.8 3.1-5.8 1-5.4 3.9-2.2 7 3.7 3.5 5.6-.5 6.8-3.9 1.2 3.4 3.1 7.4 6.8 3.9 3.2-3.1 3.6-6-2.2-7 3.2.4 5.4-.4 5.8-3.1.6-4.2.8-6.8-.9-7.1C19 2 14 7.5 12 11Z',
			),
			'pinterest' => array(
				'label' => 'Pinterest',
				'domains' => array( 'pinterest.com', 'pin.it' ),
				'path' => 'M9 22c1-1 2-3 2.5-5.4 1 1 2 1.4 3.4 1.4 4 0 7-4 7-9C22 4 18 1 12.5 1 6 1 2 5.4 2 10c0 3 1.5 5 3.5 6l.8-3C3 9 7 3.8 12 3.8c4 0 6.4 2.4 6.4 5.6 0 3-1.4 6-4 6-1.4 0-2.2-1-1.8-2.5.5-2 1.5-4.1.6-5.3-1.5-2-5 .4-3.8 4.5L7.8 19q-.3 2 0 4Z',
			),
			'github' => array(
				'label' => 'GitHub',
				'domains' => array( 'github.com' ),
				'path' => 'M12 1a11 11 0 0 0-3.5 21.4c.5.1.7-.2.7-.5v-2c-3 .6-3.7-1.3-3.7-1.3-.5-1.3-1.2-1.6-1.2-1.6-1-.7.1-.7.1-.7 1.1.1 1.7 1.2 1.7 1.2 1 1.7 2.5 1.2 3.2.9.1-.7.4-1.2.7-1.5-2.5-.3-5.1-1.2-5.1-5.5 0-1.2.5-2.2 1.2-3-.1-.3-.5-1.4.1-3 0 0 .9-.3 3.1 1a11 11 0 0 1 5.6 0c2.1-1.3 3-1 3-1 .7 1.6.3 2.7.2 3 .7.8 1.1 1.8 1.1 3 0 4.3-2.6 5.2-5.1 5.5.4.4.8 1.1.8 2.1v2.9c0 .3.2.6.7.5A11 11 0 0 0 12 1Z',
			),
		);

		return apply_filters( 'example_social_networks', $networks );
	}

	private static function match_network( string $host, array $networks ): string {
		foreach ( $networks as $key => $network ) {
			foreach ( $network['domains'] as $domain ) {
				$domain = strtolower( $domain );
				if ( $host === $domain || str_ends_with( $host, '.' . $domain ) ) {
					return $key;
				}
			}
		}
		return '';
	}

	public static function render( array|string $attributes, ?string $content, string $tag ): string {
		$single = 'example_social_icon' === $tag;
		$requested = $attributes['network'] ?? '';
		$networks = self::networks();
		if ( $single && ( ! is_string( $requested ) || ! isset( $networks[ $requested ] ) ) ) {
			return '';
		}

		$links = array();
		foreach ( OrganizationSettings::get_effective_social_urls() as $url ) {
			$parts = wp_parse_url( $url );
			$scheme = strtolower( $parts['scheme'] ?? '' );
			if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || isset( $parts['user'] ) ) {
				continue;
			}
			$key = self::match_network( strtolower( $parts['host'] ?? '' ), $networks );
			if ( '' === $key || ( $single && $requested !== $key ) ) {
				continue;
			}
			$href = esc_url( $url, array( 'http', 'https' ) );
			if ( '' === $href ) {
				continue;
			}

			$label = esc_attr( $networks[ $key ]['label'] );
			$path = esc_attr( $networks[ $key ]['path'] );
			$icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="' . $path . '"/></svg>';
			$link = '<a class="example-social-icon" href="' . $href . '" aria-label="' . $label . '" target="_blank" rel="noopener noreferrer">' . $icon . '</a>';
			if ( $single ) {
				return $link;
			}
			$links[] = $link;
		}

		if ( array() === $links ) {
			return '';
		}
		return '<span class="example-social-icons">' . implode( '', $links ) . '</span>';
	}
}
