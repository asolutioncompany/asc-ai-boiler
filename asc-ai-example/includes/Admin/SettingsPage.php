<?php
/**
 * Minimum Example Settings: quick links, default images, and organization details.
 *
 * @package asc-ai-example
 * @since 1.0
 */

declare( strict_types = 1 );

namespace ASC\AI_EXAMPLE\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ASC\AI_EXAMPLE\Core\CoreSettings;
use ASC\AI_EXAMPLE\Core\Media;
use ASC\AI_EXAMPLE\Core\OrganizationSettings;
use ASC\AI_EXAMPLE\Core\RegisterPartials;
use ASC\AI_EXAMPLE\Core\RegisterPortfolio;

/**
 * Top-level Minimum Example Settings admin page.
 */
class SettingsPage {

	/**
	 * Admin page slug (menu slug).
	 *
	 * @var string
	 */
	public const PAGE_SLUG = CoreSettings::ADMIN_SETTINGS_PAGE_SLUG;

	/**
	 * Admin-post action for unified settings save.
	 *
	 * @var string
	 */
	private const SAVE_ACTION = 'example_site_save_settings';

	/**
	 * Admin-post action for standalone organization settings save.
	 *
	 * @var string
	 */
	private const SAVE_ORG_ACTION = 'example_site_save_organization';

	private const AJAX_SET_IMAGE_ACTION = 'example_site_set_default_image';

	private const TASK_SAVE_SETTINGS = 'save_settings';

	/**
	 * Nonce action for settings save.
	 *
	 * @var string
	 */
	private const NONCE_ACTION = 'example_site_settings_save';

	/**
	 * Nonce action for standalone organization settings save.
	 *
	 * @var string
	 */
	private const ORG_NONCE_ACTION = 'example_site_organization_save';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_' . self::SAVE_ACTION, array( $this, 'handle_save' ) );
		add_action( 'admin_post_' . self::SAVE_ORG_ACTION, array( $this, 'handle_save_organization' ) );
		add_action( 'wp_ajax_' . self::AJAX_SET_IMAGE_ACTION, array( $this, 'handle_ajax_set_default_image' ) );
	}

	/**
	 * Register top-level menu and first submenu.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'aS.c AI Example Settings', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			__( 'aS.c AI Example', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-admin-site-alt3',
			58
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'aS.c AI Example Settings', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			__( 'aS.c AI Example Settings', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Save default images and organization settings.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to update settings.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
				'',
				array( 'response' => 403 )
			);
		}

		check_admin_referer( self::NONCE_ACTION );

		$task = self::TASK_SAVE_SETTINGS;
		if ( isset( $_POST['example_settings_task'] ) ) {
			$task = sanitize_key( (string) wp_unslash( $_POST['example_settings_task'] ) );
		}

		if ( self::TASK_SAVE_SETTINGS !== $task ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
			exit;
		}

		if ( isset( $_POST[ CoreSettings::OPTION_KEY ] ) ) {
			$image_settings_input = wp_unslash( $_POST[ CoreSettings::OPTION_KEY ] );
			$sanitized_image_settings = CoreSettings::sanitize_image_settings_input( $image_settings_input );
			update_option( CoreSettings::OPTION_KEY, $sanitized_image_settings );
		}

		if ( isset( $_POST[ OrganizationSettings::OPTION_KEY ] ) ) {
			$org_input = wp_unslash( $_POST[ OrganizationSettings::OPTION_KEY ] );
			$sanitized_org = OrganizationSettings::sanitize_settings_input( $org_input );
			update_option( OrganizationSettings::OPTION_KEY, $sanitized_org );
		}

		$redirect_url = add_query_arg(
			array(
				'page' => self::PAGE_SLUG,
				'settings-updated' => '1',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Save Organization and Contact settings when posted standalone.
	 *
	 * @return void
	 */
	public function handle_save_organization(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to update organization settings.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
				'',
				array( 'response' => 403 )
			);
		}

		check_admin_referer( self::ORG_NONCE_ACTION );

		$org_input = array();
		if ( isset( $_POST[ OrganizationSettings::OPTION_KEY ] ) ) {
			$org_input = wp_unslash( $_POST[ OrganizationSettings::OPTION_KEY ] );
		}
		$sanitized = OrganizationSettings::sanitize_settings_input( $org_input );
		update_option( OrganizationSettings::OPTION_KEY, $sanitized );

		$redirect_url = add_query_arg(
			array(
				'page' => self::PAGE_SLUG,
				'settings-updated' => '1',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Render Settings page.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$is_settings_updated = isset( $_GET['settings-updated'] );
		$form_action_url = admin_url( 'admin-post.php' );
		$save_action = self::SAVE_ACTION;
		$save_task = self::TASK_SAVE_SETTINGS;

		$settings = CoreSettings::get_settings();
		$prepared_image_fields = array();
		foreach ( $this->get_image_fields() as $field ) {
			$key = $field['key'];
			$attachment_id = 0;
			if ( isset( $settings[ $key ] ) ) {
				$attachment_id = (int) $settings[ $key ];
			}
			$image_url = '';
			if ( $attachment_id > 0 ) {
				$url = wp_get_attachment_image_url( $attachment_id, 'medium' );
				if ( is_string( $url ) ) {
					$image_url = $url;
				}
			}
			$preview_style = 'display: none;';
			if ( '' !== $image_url ) {
				$preview_style = '';
			}
			$prepared_image_fields[] = array(
				'key' => $key,
				'label' => $field['label'],
				'input_name' => CoreSettings::OPTION_KEY . '[' . $key . ']',
				'attachment_id' => (string) $attachment_id,
				'image_url' => $image_url,
				'preview_style' => $preview_style,
			);
		}

		$content_links = $this->get_content_admin_links();
		$org_option_key = OrganizationSettings::OPTION_KEY;
		$org_settings = OrganizationSettings::get_settings();
		$org_business_types = OrganizationSettings::get_business_types();
		$org_name = (string) ( $org_settings['name'] ?? '' );
		$org_business_type = (string) ( $org_settings['business_type'] ?? 'Organization' );
		$org_url = (string) ( $org_settings['url'] ?? '' );
		$org_url_placeholder = trailingslashit( home_url() );
		$org_logo = trim( (string) ( $org_settings['logo'] ?? '' ) );
		$org_logo_id = 0;
		$org_logo_preview_url = '';
		if ( '' !== $org_logo ) {
			$org_logo_id = Media::find_attachment_id_by_media_path( $org_logo );
			if ( $org_logo_id > 0 ) {
				$preview = wp_get_attachment_image_url( $org_logo_id, 'medium' );
				if ( is_string( $preview ) ) {
					$org_logo_preview_url = $preview;
				}
			}
			if ( '' === $org_logo_preview_url ) {
				$org_logo_preview_url = Media::get_attachment_url_for_path( $org_logo );
			}
		}

		$yoast_active = defined( 'WPSEO_VERSION' );
		$org_yoast_logo_id = 0;
		$org_yoast_logo_url = '';
		if ( $yoast_active ) {
			$yoast_logo = OrganizationSettings::get_yoast_logo_info();
			$org_yoast_logo_id = (int) $yoast_logo['id'];
			$org_yoast_logo_url = (string) $yoast_logo['url'];
		}

		$org_site_icon_url = '';
		if ( has_site_icon() ) {
			$icon_url = get_site_icon_url( 150 );
			if ( is_string( $icon_url ) ) {
				$org_site_icon_url = $icon_url;
			}
		}

		if ( '' === $org_logo && '' === $org_logo_preview_url ) {
			if ( '' !== $org_yoast_logo_url ) {
				$org_logo_preview_url = $org_yoast_logo_url;
			} elseif ( '' !== $org_site_icon_url ) {
				$org_logo_preview_url = $org_site_icon_url;
			}
		}
		$org_display_logo_id = $org_logo_id;
		if ( 0 === $org_display_logo_id && '' === $org_logo && $org_yoast_logo_id > 0 ) {
			$org_display_logo_id = $org_yoast_logo_id;
		}
		$org_logo_preview_style = 'display: none;';
		if ( '' !== $org_logo_preview_url ) {
			$org_logo_preview_style = '';
		}
		$org_logo_filename_style = 'display: none;';
		if ( '' !== $org_logo ) {
			$org_logo_filename_style = '';
		}

		$org_logo_fallback_note = '';
		if ( '' === $org_logo && '' !== $org_yoast_logo_url ) {
			if ( $org_yoast_logo_id > 0 ) {
				$org_logo_fallback_note = sprintf(
					/* translators: %d: Yoast logo attachment ID */
					__( 'Provided by Yoast SEO (Attachment ID: %d). Select an image above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
					$org_yoast_logo_id
				);
			} else {
				$org_logo_fallback_note = __( 'Provided by Yoast SEO. Select an image above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
			}
		} elseif ( '' === $org_logo && '' !== $org_site_icon_url ) {
			$org_logo_fallback_note = __( 'Provided by WordPress Site Icon. Select an image above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
		}

		$org_name_fallback_note = '';
		if ( '' === $org_name ) {
			$yoast_org_name = '';
			if ( $yoast_active ) {
				$yoast_org_name = OrganizationSettings::get_yoast_organization_name();
			}
			$wp_site_title = sanitize_text_field( (string) get_bloginfo( 'name' ) );
			if ( '' !== $yoast_org_name ) {
				$org_name_fallback_note = sprintf(
					/* translators: %s: Yoast organization name */
					__( 'Provided by Yoast SEO: "%s". Enter a name above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
					$yoast_org_name
				);
			} elseif ( '' !== $wp_site_title ) {
				$org_name_fallback_note = sprintf(
					/* translators: %s: WordPress site title */
					__( 'Provided by WordPress Site Title: "%s". Enter a name above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
					$wp_site_title
				);
			}
		}

		$org_url_fallback_note = '';
		if ( '' === trim( $org_url ) ) {
			$org_url_fallback_note = sprintf(
				/* translators: %s: WordPress site URL */
				__( 'Provided by WordPress Site URL: %s. Set only if this site is a subdomain or demo for a parent organization.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
				$org_url_placeholder
			);
		} else {
			$org_url_fallback_note = __( 'Overrides the WordPress Site URL for this organization.', \ASC_AI_EXAMPLE_TEXT_DOMAIN );
		}

		$org_phone = (string) ( $org_settings['phone'] ?? '' );
		$org_phone_24h = (string) ( $org_settings['phone_24h'] ?? '' );
		$org_fax = (string) ( $org_settings['fax'] ?? '' );
		$org_email = (string) ( $org_settings['email'] ?? '' );
		$org_address = (string) ( $org_settings['address'] ?? '' );
		$org_hours = (string) ( $org_settings['hours'] ?? '' );
		$org_price_range = (string) ( $org_settings['price_range'] ?? '' );
		$org_map_url = (string) ( $org_settings['map_url'] ?? '' );
		$org_latitude = (string) ( $org_settings['latitude'] ?? '' );
		$org_longitude = (string) ( $org_settings['longitude'] ?? '' );

		$org_area_served_list = array();
		if ( is_array( $org_settings['area_served'] ?? null ) ) {
			$org_area_served_list = $org_settings['area_served'];
		}
		$org_area_served_text = implode( "\n", $org_area_served_list );

		$org_specialties_list = array();
		if ( is_array( $org_settings['specialties'] ?? null ) ) {
			$org_specialties_list = $org_settings['specialties'];
		}
		$org_specialties_text = implode( "\n", $org_specialties_list );

		$org_social_urls_list = array();
		if ( is_array( $org_settings['social_urls'] ?? null ) ) {
			$org_social_urls_list = $org_settings['social_urls'];
		}
		$org_social_urls_text = implode( "\n", $org_social_urls_list );
		$org_social_fallback_note = '';
		if ( array() === $org_social_urls_list && $yoast_active ) {
			$yoast_social_urls = OrganizationSettings::get_yoast_social_urls();
			if ( array() !== $yoast_social_urls ) {
				$org_social_fallback_note = sprintf(
					/* translators: %s: comma-separated list of Yoast social profile URLs */
					__( 'Provided by Yoast SEO: %s. Enter URLs above to override.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
					implode( ', ', $yoast_social_urls )
				);
			}
		}

		$hours_row_style = 'display: none;';
		if ( OrganizationSettings::type_supports_hours( $org_business_type ) ) {
			$hours_row_style = '';
		}
		$price_row_style = 'display: none;';
		if ( OrganizationSettings::type_supports_hours( $org_business_type ) && 'Church' !== $org_business_type ) {
			$price_row_style = '';
		}

		$name_input_name = $org_option_key . '[name]';
		$type_input_name = $org_option_key . '[business_type]';
		$url_input_name = $org_option_key . '[url]';
		$logo_input_name = $org_option_key . '[logo_attachment_id]';
		$logo_filename_input_name = $org_option_key . '[logo]';
		$specialties_input_name = $org_option_key . '[specialties]';
		$social_input_name = $org_option_key . '[social_urls]';
		$phone_input_name = $org_option_key . '[phone]';
		$phone_24h_input_name = $org_option_key . '[phone_24h]';
		$fax_input_name = $org_option_key . '[fax]';
		$email_input_name = $org_option_key . '[email]';
		$address_input_name = $org_option_key . '[address]';
		$hours_input_name = $org_option_key . '[hours]';
		$area_input_name = $org_option_key . '[area_served]';
		$price_input_name = $org_option_key . '[price_range]';
		$map_input_name = $org_option_key . '[map_url]';
		$lat_input_name = $org_option_key . '[latitude]';
		$lng_input_name = $org_option_key . '[longitude]';
		$org_logo_id_str = (string) $org_logo_id;
		$org_display_logo_id_str = (string) $org_display_logo_id;

		?>
		<div class="wrap example-settings-page example-admin-settings-hub">
			<div class="example-admin-header">
				<h1><?php esc_html_e( 'aS.c AI Boiler Example Settings', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></h1>
				<p class="description"><?php esc_html_e( 'Manage site content shortcuts, fallback images, public organization details, and structured data.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
			</div>

			<?php if ( $is_settings_updated ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( $form_action_url ); ?>" class="example-settings-page__form">
				<input type="hidden" name="action" value="<?php echo esc_attr( $save_action ); ?>">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="example_settings_task" value="<?php echo esc_attr( $save_task ); ?>">

				<div class="example-admin-card-row">
					<div class="example-admin-card-col">
						<div class="example-admin-card">
							<h2>
								<span class="dashicons dashicons-edit-page"></span>
								<?php esc_html_e( 'Content Shortcuts', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
							</h2>
							<p class="card-intro"><?php esc_html_e( 'Jump directly to synced WordPress content screens.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							<ul class="example-admin-links">
								<?php foreach ( $content_links as $link ) : ?>
									<li>
										<a href="<?php echo esc_url( $link['url'] ); ?>">
											<span class="dashicons <?php echo esc_attr( $link['icon'] ); ?>"></span>
											<?php echo esc_html( $link['label'] ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<div class="example-admin-card example-admin-card--grow">
							<h2>
								<span class="dashicons dashicons-format-image"></span>
								<?php esc_html_e( 'Default Images', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
							</h2>
							<p class="card-intro">
								<?php esc_html_e( 'Fallback images for archive cards (4:3 aspect ratio, recommended 1440x1080). Setting alt text on selected images is advised.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
							</p>
							<div class="example-admin-field-list">
								<?php foreach ( $prepared_image_fields as $field ) : ?>
									<div class="example-admin-field example-admin-media-control">
										<label for="<?php echo esc_attr( $field['key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
										<input
											type="hidden"
											id="<?php echo esc_attr( $field['key'] ); ?>"
											name="<?php echo esc_attr( $field['input_name'] ); ?>"
											value="<?php echo esc_attr( $field['attachment_id'] ); ?>"
											class="example-settings-media-id"
										>
										<div class="example-admin-media-actions">
											<button
												type="button"
												class="button example-settings-media-select"
												data-target-input="<?php echo esc_attr( $field['key'] ); ?>"
											>
												<?php esc_html_e( 'Select Image', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
											</button>
											<button
												type="button"
												class="button example-settings-media-clear"
												data-target-input="<?php echo esc_attr( $field['key'] ); ?>"
											>
												<?php esc_html_e( 'Clear', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
											</button>
											<span class="description">
												<?php esc_html_e( 'ID:', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
												<span class="example-settings-media-id-text"><?php echo esc_html( $field['attachment_id'] ); ?></span>
											</span>
										</div>
										<div class="example-settings-media-preview-wrap" style="<?php echo esc_attr( $field['preview_style'] ); ?>">
											<img class="example-settings-media-preview" src="<?php echo esc_url( $field['image_url'] ); ?>" alt="" style="<?php echo esc_attr( $field['preview_style'] ); ?>">
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<div class="example-admin-card">
						<h2>
							<span class="dashicons dashicons-building"></span>
							<?php esc_html_e( 'Organization & Identity', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
						</h2>
						<p class="card-intro">
							<?php esc_html_e( 'Core organization identity, schema classification, logo, and public profile links.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
						</p>
						<div class="example-admin-field-list">
							<div class="example-admin-field">
								<label for="example-org-name"><?php esc_html_e( 'Organization Name', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="text"
									id="example-org-name"
									name="<?php echo esc_attr( $name_input_name ); ?>"
									value="<?php echo esc_attr( $org_name ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="name"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
								<?php if ( '' !== $org_name_fallback_note ) : ?>
									<p class="description"><?php echo esc_html( $org_name_fallback_note ); ?></p>
								<?php endif; ?>
							</div>

							<div class="example-admin-field">
								<label for="example-org-business-type"><?php esc_html_e( 'Schema Type', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<select
									id="example-org-business-type"
									name="<?php echo esc_attr( $type_input_name ); ?>"
								>
									<?php foreach ( $org_business_types as $type_key => $type_label ) : ?>
										<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $org_business_type, $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="example-admin-field">
								<label for="example-org-url"><?php esc_html_e( 'Organization URL', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="url"
									id="example-org-url"
									name="<?php echo esc_attr( $url_input_name ); ?>"
									value="<?php echo esc_attr( $org_url ); ?>"
									placeholder="<?php echo esc_attr( $org_url_placeholder ); ?>"
								>
								<p class="description"><?php echo esc_html( $org_url_fallback_note ); ?></p>
							</div>

							<div class="example-admin-field example-admin-media-control">
								<label for="example-org-logo-id"><?php esc_html_e( 'Organization Logo', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="hidden"
									id="example-org-logo-id"
									name="<?php echo esc_attr( $logo_input_name ); ?>"
									value="<?php echo esc_attr( $org_logo_id_str ); ?>"
									class="example-settings-media-id"
								>
								<input
									type="hidden"
									name="<?php echo esc_attr( $logo_filename_input_name ); ?>"
									value="<?php echo esc_attr( $org_logo ); ?>"
									class="example-settings-media-filename-input"
								>
								<div class="example-admin-media-actions">
									<button
										type="button"
										class="button example-settings-media-select"
										data-target-input="example-org-logo-id"
									>
										<?php esc_html_e( 'Select Image', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
									</button>
									<button
										type="button"
										class="button example-settings-media-clear"
										data-target-input="example-org-logo-id"
									>
										<?php esc_html_e( 'Clear', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
									</button>
									<span class="description">
										<?php esc_html_e( 'ID:', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
										<span class="example-settings-media-id-text"><?php echo esc_html( $org_display_logo_id_str ); ?></span>
										<code class="example-settings-media-filename" style="<?php echo esc_attr( $org_logo_filename_style ); ?>"><?php echo esc_html( $org_logo ); ?></code>
									</span>
								</div>
								<div class="example-settings-media-preview-wrap" style="<?php echo esc_attr( $org_logo_preview_style ); ?>">
									<img class="example-settings-media-preview" src="<?php echo esc_url( $org_logo_preview_url ); ?>" alt="" style="<?php echo esc_attr( $org_logo_preview_style ); ?>">
								</div>
								<p class="description">
									<?php esc_html_e( 'Minimum 112x112px; recommended 512x512px PNG, JPG, or WebP. Shortcode: [example_org field="logo"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
								</p>
								<?php if ( '' !== $org_logo_fallback_note ) : ?>
									<p class="description"><?php echo esc_html( $org_logo_fallback_note ); ?></p>
								<?php endif; ?>
							</div>

							<div class="example-admin-field example-org-price-row" style="<?php echo esc_attr( $price_row_style ); ?>">
								<label for="example-org-price-range"><?php esc_html_e( 'Price Range', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="text"
									id="example-org-price-range"
									name="<?php echo esc_attr( $price_input_name ); ?>"
									value="<?php echo esc_attr( $org_price_range ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Optional (for example, $$). Shortcode: [example_org field="price_range"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-specialties"><?php esc_html_e( 'Services / Specialties', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<textarea
									id="example-org-specialties"
									name="<?php echo esc_attr( $specialties_input_name ); ?>"
									rows="3"
								><?php echo esc_textarea( $org_specialties_text ); ?></textarea>
								<p class="description"><?php esc_html_e( 'One per line. Emits medicalSpecialty for medical types or knowsAbout for other types. Shortcode: [example_org field="specialties"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-social"><?php esc_html_e( 'Social Profile URLs', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<textarea
									id="example-org-social"
									name="<?php echo esc_attr( $social_input_name ); ?>"
									rows="4"
								><?php echo esc_textarea( $org_social_urls_text ); ?></textarea>
								<p class="description"><?php esc_html_e( 'One URL per line. Shortcode: [example_org field="social_urls"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
								<?php if ( '' !== $org_social_fallback_note ) : ?>
									<p class="description"><?php echo esc_html( $org_social_fallback_note ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="example-admin-card">
						<h2>
							<span class="dashicons dashicons-location"></span>
							<?php esc_html_e( 'Contact & Location', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
						</h2>
						<p class="card-intro">
							<?php esc_html_e( 'Public contact channels, hours, service areas, and location details. Leave optional fields blank to hide them.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>
						</p>
						<div class="example-admin-field-list">
							<div class="example-admin-field">
								<label for="example-org-phone"><?php esc_html_e( 'Phone Number', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="text"
									id="example-org-phone"
									name="<?php echo esc_attr( $phone_input_name ); ?>"
									value="<?php echo esc_attr( $org_phone ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="phone"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-phone-24h"><?php esc_html_e( '24-Hour Phone Number', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="text"
									id="example-org-phone-24h"
									name="<?php echo esc_attr( $phone_24h_input_name ); ?>"
									value="<?php echo esc_attr( $org_phone_24h ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="phone_24h"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-fax"><?php esc_html_e( 'Fax Number', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="text"
									id="example-org-fax"
									name="<?php echo esc_attr( $fax_input_name ); ?>"
									value="<?php echo esc_attr( $org_fax ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="fax"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-email"><?php esc_html_e( 'Email Address', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="email"
									id="example-org-email"
									name="<?php echo esc_attr( $email_input_name ); ?>"
									value="<?php echo esc_attr( $org_email ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="email"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-address"><?php esc_html_e( 'Postal Address', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<textarea
									id="example-org-address"
									name="<?php echo esc_attr( $address_input_name ); ?>"
									rows="3"
								><?php echo esc_textarea( $org_address ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Shortcode: [example_org field="address"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field example-org-hours-row" style="<?php echo esc_attr( $hours_row_style ); ?>">
								<label for="example-org-hours"><?php esc_html_e( 'Business Hours', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<textarea
									id="example-org-hours"
									name="<?php echo esc_attr( $hours_input_name ); ?>"
									rows="3"
								><?php echo esc_textarea( $org_hours ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Not used for Organization schema. Use Schema.org format, one range per line (for example, Mo-Fr 09:00-17:00 or Sa 09:00-13:00). Shortcode: [example_org field="hours"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-area-served"><?php esc_html_e( 'Service Area', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<textarea
									id="example-org-area-served"
									name="<?php echo esc_attr( $area_input_name ); ?>"
									rows="3"
								><?php echo esc_textarea( $org_area_served_text ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Cities, counties, or regions served (one per line). Useful for home-based field services. Shortcode: [example_org field="area_served"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<label for="example-org-map-url"><?php esc_html_e( 'Map URL', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></label>
								<input
									type="url"
									id="example-org-map-url"
									name="<?php echo esc_attr( $map_input_name ); ?>"
									value="<?php echo esc_attr( $org_map_url ); ?>"
								>
								<p class="description"><?php esc_html_e( 'Google Maps or location URL (emits hasMap). Shortcode: [example_org field="map_url"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>

							<div class="example-admin-field">
								<p class="example-admin-field-title"><?php esc_html_e( 'Geo Coordinates', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
								<div class="example-admin-geo-inputs">
									<input
										type="text"
										id="example-org-latitude"
										name="<?php echo esc_attr( $lat_input_name ); ?>"
										value="<?php echo esc_attr( $org_latitude ); ?>"
										placeholder="<?php esc_attr_e( 'Latitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>"
										aria-label="<?php esc_attr_e( 'Latitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>"
									>
									<input
										type="text"
										id="example-org-longitude"
										name="<?php echo esc_attr( $lng_input_name ); ?>"
										value="<?php echo esc_attr( $org_longitude ); ?>"
										placeholder="<?php esc_attr_e( 'Longitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>"
										aria-label="<?php esc_attr_e( 'Longitude', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?>"
									>
								</div>
								<p class="description"><?php esc_html_e( 'Optional latitude and longitude for brick-and-mortar locations. Shortcodes: [example_org field="latitude"], [example_org field="longitude"]', \ASC_AI_EXAMPLE_TEXT_DOMAIN ); ?></p>
							</div>
						</div>
					</div>
				</div>

				<div class="example-admin-submit-wrap">
					<?php submit_button( __( 'Save Settings', \ASC_AI_EXAMPLE_TEXT_DOMAIN ), 'primary large' ); ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Admin list/edit links for synced content types.
	 *
	 * @return list<array{url:string, label:string, icon:string}>
	 */
	private function get_content_admin_links(): array {
		$out = array();

		$out[] = array(
			'url' => admin_url( 'edit.php?post_type=page' ),
			'label' => __( 'Pages', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'icon' => 'dashicons-admin-page',
		);

		$out[] = array(
			'url' => admin_url( 'edit.php' ),
			'label' => __( 'Posts', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			'icon' => 'dashicons-admin-post',
		);

		$partial_obj = get_post_type_object( RegisterPartials::POST_TYPE );
		if ( $partial_obj instanceof \WP_Post_Type ) {
			$out[] = array(
				'url' => admin_url( 'edit.php?post_type=' . RegisterPartials::POST_TYPE ),
				'label' => $partial_obj->labels->name,
				'icon' => 'dashicons-layout',
			);
		}

		$portfolio_obj = get_post_type_object( RegisterPortfolio::POST_TYPE );
		if ( $portfolio_obj instanceof \WP_Post_Type ) {
			$out[] = array(
				'url' => admin_url( 'edit.php?post_type=' . RegisterPortfolio::POST_TYPE ),
				'label' => $portfolio_obj->labels->name,
				'icon' => 'dashicons-portfolio',
			);
		}

		return $out;
	}

	/**
	 * Image field config for settings page.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function get_image_fields(): array {
		return array(
			array(
				'key' => CoreSettings::SETTING_IMAGE_BLOG_DEFAULT,
				'label' => __( 'Blog default image', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			),
			array(
				'key' => CoreSettings::SETTING_IMAGE_PORTFOLIO,
				'label' => __( 'Portfolio default image', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
			),
		);
	}

	/**
	 * AJAX: set one default image setting value.
	 *
	 * @return void
	 */
	public function handle_ajax_set_default_image(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to update settings.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
				),
				403
			);
		}

		check_ajax_referer( 'asc-ai-boiler-admin-ajax-nonce' );

		$setting_key = '';
		if ( isset( $_POST['setting_key'] ) ) {
			$setting_key = sanitize_key( (string) wp_unslash( $_POST['setting_key'] ) );
		}
		$attachment_id = 0;
		if ( isset( $_POST['attachment_id'] ) ) {
			$attachment_id = absint( wp_unslash( $_POST['attachment_id'] ) );
		}

		$allowed_keys = CoreSettings::get_image_setting_keys();
		if ( ! in_array( $setting_key, $allowed_keys, true ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid settings key.', \ASC_AI_EXAMPLE_TEXT_DOMAIN ),
				),
				400
			);
		}

		$settings = CoreSettings::get_settings();
		$settings[ $setting_key ] = $attachment_id;
		update_option( CoreSettings::OPTION_KEY, $settings );

		$preview_url = '';
		if ( $attachment_id > 0 ) {
			$url = wp_get_attachment_image_url( $attachment_id, 'medium' );
			if ( is_string( $url ) ) {
				$preview_url = $url;
			}
		}

		wp_send_json_success(
			array(
				'setting_key' => $setting_key,
				'attachment_id' => $attachment_id,
				'preview_url' => $preview_url,
			)
		);
	}
}
