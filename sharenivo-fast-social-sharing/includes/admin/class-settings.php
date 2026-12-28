<?php
/**
 * Settings storage, migration, validation, and admin screen.
 *
 * @package ShareNivo
 */

namespace ShareNivo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ShareNivo settings manager.
 */
class Settings {

	/**
	 * Get the current defaults.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$networks = array( 'facebook', 'x', 'linkedin', 'whatsapp', 'pinterest', 'threads', 'bluesky', 'telegram', 'reddit', 'email', 'copy' );

		return array(
			'schema_version'   => SHARENIVO_SCHEMA_VERSION,
			'enabled'          => true,
			'networks'         => $networks,
			'network_order'    => $networks,
			'post_types'       => array( 'post', 'page' ),
			'show_on_homepage' => false,
			'locations'        => array(
				'floating' => array(
					'enabled'         => true,
					'side'            => 'left',
					'vertical'        => 50,
					'hide_mobile'     => true,
					'mobile_position' => 'off',
					'max_buttons'     => 0,
					'style'           => array(
						'inherit'      => true,
						'shape'        => 'rounded',
						'size'         => 'medium',
						'color_scheme' => 'network',
						'hover'        => 'lift',
						'hover_colors' => 'shared',
					),
				),
				'inline'   => array(
					'enabled'   => false,
					'position'  => 'bottom',
					'alignment' => 'left',
				),
				'sticky'   => array(
					'enabled'   => true,
					'width'     => 'compact',
					'alignment' => 'center',
				),
				'popup'    => array(
					'enabled'       => false,
					'title'         => 'Enjoyed this article?',
					'message'       => 'Share it with your network.',
					'trigger'       => 'scroll',
					'trigger_value' => 70,
					'frequency'     => 'session',
				),
				'flyin'    => array(
					'enabled'       => false,
					'side'          => 'right',
					'title'         => 'Worth sharing?',
					'message'       => 'Help others discover this page.',
					'trigger'       => 'bottom',
					'trigger_value' => 70,
					'frequency'     => 'session',
				),
				'media'    => array(
					'enabled'            => false,
					'min_width'          => 300,
					'min_height'         => 180,
					'position'           => 'top-right',
					'image_source'       => 'current',
					'description_source' => 'alt',
					'networks'           => array( 'pinterest', 'facebook', 'x', 'copy' ),
				),
			),
			'style'            => array(
				'shape'        => 'rounded',
				'size'         => 'medium',
				'color_scheme' => 'network',
				'brand_bg'     => '#3a1f4f',
				'brand_hover'  => '#ff5a4f',
				'icon_color'   => '#ffffff',
				'show_labels'  => false,
				'gap'          => 8,
				'hover'        => 'lift',
				'hover_colors' => 'shared',
				'entrance'     => 'fade',
				'more_button'  => true,
				'max_visible'  => 6,
			),
			'follow'           => array(
				'enabled'  => false,
				'heading'  => 'Follow us',
				'profiles' => array(),
			),
			'social_meta'      => array(
				'enabled' => false,
			),
		);
	}

	/**
	 * Get settings, migrating legacy ShareNivo and ShareNova configurations.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option( 'sharenivo_settings', false );

		if ( false === $stored ) {
			$stored = get_option( 'sharenova_settings', false );
		}

		if ( ! is_array( $stored ) ) {
			$stored = self::get_defaults();
		}

		if ( empty( $stored['schema_version'] ) || 2 > absint( $stored['schema_version'] ) ) {
			$stored = self::migrate_legacy_settings( $stored );
			update_option( 'sharenivo_settings', $stored, false );
			update_option( 'sharenivo_schema_version', SHARENIVO_SCHEMA_VERSION, false );
		}

		// Normalize earlier 2.x settings to the current allowlisted schema.
		if ( SHARENIVO_SCHEMA_VERSION > absint( $stored['schema_version'] ?? 0 ) ) {
			$stored                   = self::sanitize_settings( self::normalize_settings( $stored ) );
			$stored['schema_version'] = SHARENIVO_SCHEMA_VERSION;
			update_option( 'sharenivo_settings', $stored, false );
			update_option( 'sharenivo_schema_version', SHARENIVO_SCHEMA_VERSION, false );
		}

		// Move the original 2.0 default pair to the refined plum/coral brand.
		if (
			isset( $stored['style']['brand_bg'], $stored['style']['brand_hover'] ) &&
			'#635bff' === strtolower( $stored['style']['brand_bg'] ) &&
			'#ff7a66' === strtolower( $stored['style']['brand_hover'] )
		) {
			$stored['style']['brand_bg']    = '#3a1f4f';
			$stored['style']['brand_hover'] = '#ff5a4f';
			update_option( 'sharenivo_settings', $stored, false );
		}

		$settings = self::normalize_settings( $stored );

		/**
		 * Filter normalized settings at runtime.
		 *
		 * @param array $settings ShareNivo settings.
		 */
		$settings = apply_filters( 'sharenivo_settings', $settings );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Retained for backward compatibility with existing ShareNova integrations.
		$settings = apply_filters( 'sharenova_settings', $settings );

		return is_array( $settings ) ? self::sanitize_settings( self::normalize_settings( $settings ) ) : self::get_defaults();
	}

	/**
	 * Convert 1.x settings into the 2.0 schema.
	 *
	 * @param array $legacy Legacy settings.
	 * @return array
	 */
	private static function migrate_legacy_settings( $legacy ) {
		$settings = self::get_defaults();

		$settings['enabled']          = isset( $legacy['enabled'] ) ? (bool) $legacy['enabled'] : true;
		$settings['networks']         = isset( $legacy['networks'] ) ? Networks::sanitize_network_list( $legacy['networks'] ) : $settings['networks'];
		$settings['network_order']    = isset( $legacy['network_order'] ) ? self::sort_networks( $settings['networks'], $legacy['network_order'] ) : $settings['networks'];
		$settings['post_types']       = isset( $legacy['post_types'] ) && is_array( $legacy['post_types'] ) ? $legacy['post_types'] : $settings['post_types'];
		$settings['show_on_homepage'] = ! empty( $legacy['show_on_homepage'] );
		$position                     = isset( $legacy['position'] ) ? sanitize_key( $legacy['position'] ) : 'floating_left';
		if ( in_array( $position, array( 'inline_top', 'inline_bottom' ), true ) ) {
			$settings['locations']['floating']['enabled'] = false;
			$settings['locations']['inline']['enabled']   = true;
			$settings['locations']['inline']['position']  = 'inline_top' === $position ? 'top' : 'bottom';
		} else {
			$settings['locations']['floating']['side'] = 'floating_right' === $position ? 'right' : 'left';
		}

		$settings['locations']['sticky']['enabled'] = 'sticky_bottom' === ( $legacy['mobile_position'] ?? 'sticky_bottom' );
		$settings['style']['shape']                 = self::map_legacy_shape( $legacy['button_shape'] ?? 'circle' );
		$settings['style']['size']                  = $legacy['button_size'] ?? 'medium';
		$settings['style']['hover']                 = $legacy['hover_animation'] ?? 'lift';
		$settings['style']['gap']                   = absint( $legacy['button_gap'] ?? 8 );
		$settings['style']['more_button']           = ! isset( $legacy['show_more_network_button'] ) || ! empty( $legacy['show_more_network_button'] );

		if ( 'custom' === ( $legacy['color_scheme'] ?? 'brand' ) ) {
			$settings['style']['color_scheme'] = 'brand';
			$settings['style']['brand_bg']     = $legacy['custom_bg_color'] ?? '#3a1f4f';
			$settings['style']['brand_hover']  = $legacy['custom_hover_bg'] ?? '#ff5a4f';
			$settings['style']['icon_color']   = $legacy['custom_icon_color'] ?? '#ffffff';
		}

		$settings['schema_version'] = SHARENIVO_SCHEMA_VERSION;
		return self::sanitize_settings( $settings );
	}

	/**
	 * Map old button shapes.
	 *
	 * @param string $shape Legacy shape.
	 * @return string
	 */
	private static function map_legacy_shape( $shape ) {
		$shape = sanitize_key( $shape );
		if ( in_array( $shape, array( 'landscape', 'portrait', 'landscape_rectangle' ), true ) ) {
			return 'pill';
		}
		return in_array( $shape, array( 'circle', 'square', 'rounded' ), true ) ? $shape : 'rounded';
	}

	/**
	 * Merge nested defaults without discarding valid saved values.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private static function normalize_settings( $settings ) {
		$defaults              = self::get_defaults();
		$settings              = is_array( $settings ) ? array_intersect_key( $settings, $defaults ) : array();
		$settings              = wp_parse_args( $settings, $defaults );
		$settings['locations'] = wp_parse_args( is_array( $settings['locations'] ) ? $settings['locations'] : array(), $defaults['locations'] );
		foreach ( $defaults['locations'] as $location => $location_defaults ) {
			$settings['locations'][ $location ] = wp_parse_args( is_array( $settings['locations'][ $location ] ) ? $settings['locations'][ $location ] : array(), $location_defaults );
		}
		$settings['locations']['floating']['style'] = wp_parse_args(
			is_array( $settings['locations']['floating']['style'] ?? null ) ? $settings['locations']['floating']['style'] : array(),
			$defaults['locations']['floating']['style']
		);
		$settings['style']                          = wp_parse_args( is_array( $settings['style'] ) ? $settings['style'] : array(), $defaults['style'] );
		$settings['follow']                         = wp_parse_args( is_array( $settings['follow'] ) ? $settings['follow'] : array(), $defaults['follow'] );
		$settings['social_meta']                    = wp_parse_args( is_array( $settings['social_meta'] ?? null ) ? $settings['social_meta'] : array(), $defaults['social_meta'] );
		$settings['networks']                       = Networks::sanitize_network_list( $settings['networks'] );
		$settings['network_order']                  = self::sort_networks( $settings['networks'], $settings['network_order'] );
		return $settings;
	}

	/**
	 * Sort active networks by a submitted order.
	 *
	 * @param array        $networks Active networks.
	 * @param array|string $order    Preferred order.
	 * @return array
	 */
	public static function sort_networks( $networks, $order ) {
		$networks = Networks::sanitize_network_list( $networks );
		if ( is_string( $order ) ) {
			$order = explode( ',', $order );
		}
		$order = Networks::sanitize_network_list( is_array( $order ) ? $order : array() );

		$sorted = array();
		foreach ( $order as $network ) {
			if ( in_array( $network, $networks, true ) ) {
				$sorted[] = $network;
			}
		}
		foreach ( $networks as $network ) {
			if ( ! in_array( $network, $sorted, true ) ) {
				$sorted[] = $network;
			}
		}
		return $sorted;
	}

	/**
	 * Validate the complete settings tree.
	 *
	 * @param array $input Untrusted settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$defaults    = self::get_defaults();
		$input       = is_array( $input ) ? $input : array();
		$locations   = isset( $input['locations'] ) && is_array( $input['locations'] ) ? $input['locations'] : array();
		$style       = isset( $input['style'] ) && is_array( $input['style'] ) ? $input['style'] : array();
		$follow      = isset( $input['follow'] ) && is_array( $input['follow'] ) ? $input['follow'] : array();
		$social_meta = isset( $input['social_meta'] ) && is_array( $input['social_meta'] ) ? $input['social_meta'] : array();

		$networks = Networks::sanitize_network_list( $input['networks'] ?? array() );
		$order    = self::sort_networks( $networks, $input['network_order'] ?? array() );

		$public_post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_post_types['attachment'] );
		$post_types = array();
		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$post_types = array_values( array_intersect( array_values( $public_post_types ), array_map( 'sanitize_key', $input['post_types'] ) ) );
		}

		$trigger_options     = array( 'delay', 'scroll', 'bottom', 'inactivity', 'exit', 'comment', 'purchase' );
		$frequency_options   = array( 'always', 'session', 'day', 'week' );
		$shape_options       = array( 'circle', 'rounded', 'square', 'pill', 'soft', 'leaf' );
		$size_options        = array( 'small', 'medium', 'large' );
		$color_options       = array( 'network', 'brand', 'minimal', 'outline', 'contrast' );
		$hover_options       = array( 'lift', 'grow', 'slide', 'glow', 'tilt', 'pulse', 'twist', 'none' );
		$hover_color_options = array( 'shared', 'individual' );
		$entrance_options    = array( 'fade', 'slide', 'zoom', 'none' );

		$clean = array(
			'schema_version'   => SHARENIVO_SCHEMA_VERSION,
			'enabled'          => ! empty( $input['enabled'] ),
			'networks'         => $networks,
			'network_order'    => $order,
			'post_types'       => $post_types,
			'show_on_homepage' => ! empty( $input['show_on_homepage'] ),
			'locations'        => array(),
			'style'            => array(),
			'follow'           => array(),
			'social_meta'      => array(),
		);

		$floating                                = isset( $locations['floating'] ) && is_array( $locations['floating'] ) ? $locations['floating'] : array();
		$clean['locations']['floating']          = array(
			'enabled'         => ! empty( $floating['enabled'] ),
			'side'            => self::allow_value( $floating['side'] ?? '', array( 'left', 'right' ), 'left' ),
			'vertical'        => max( 10, min( 90, absint( $floating['vertical'] ?? 50 ) ) ),
			'hide_mobile'     => ! empty( $floating['hide_mobile'] ),
			'mobile_position' => self::allow_value( $floating['mobile_position'] ?? '', array( 'off', 'top', 'bottom' ), 'off' ),
			'max_buttons'     => max( 0, min( 11, absint( $floating['max_buttons'] ?? 0 ) ) ),
			'style'           => array(),
		);
		$floating_style                          = isset( $floating['style'] ) && is_array( $floating['style'] ) ? $floating['style'] : array();
		$clean['locations']['floating']['style'] = array(
			'inherit'      => ! empty( $floating_style['inherit'] ),
			'shape'        => self::allow_value( $floating_style['shape'] ?? '', $shape_options, 'rounded' ),
			'size'         => self::allow_value( $floating_style['size'] ?? '', $size_options, 'medium' ),
			'color_scheme' => self::allow_value( $floating_style['color_scheme'] ?? '', $color_options, 'network' ),
			'hover'        => self::allow_value( $floating_style['hover'] ?? '', $hover_options, 'lift' ),
			'hover_colors' => self::allow_value( $floating_style['hover_colors'] ?? '', $hover_color_options, 'shared' ),
		);

		$inline                       = isset( $locations['inline'] ) && is_array( $locations['inline'] ) ? $locations['inline'] : array();
		$clean['locations']['inline'] = array(
			'enabled'   => ! empty( $inline['enabled'] ),
			'position'  => self::allow_value( $inline['position'] ?? '', array( 'top', 'bottom', 'both' ), 'bottom' ),
			'alignment' => self::allow_value( $inline['alignment'] ?? '', array( 'left', 'center', 'right' ), 'left' ),
		);

		$sticky                       = isset( $locations['sticky'] ) && is_array( $locations['sticky'] ) ? $locations['sticky'] : array();
		$clean['locations']['sticky'] = array(
			'enabled'   => ! empty( $sticky['enabled'] ),
			'width'     => self::allow_value( $sticky['width'] ?? '', array( 'compact', 'full' ), 'compact' ),
			'alignment' => self::allow_value( $sticky['alignment'] ?? '', array( 'left', 'center', 'right' ), 'center' ),
		);

		foreach ( array( 'popup', 'flyin' ) as $location ) {
			$value                           = isset( $locations[ $location ] ) && is_array( $locations[ $location ] ) ? $locations[ $location ] : array();
			$clean['locations'][ $location ] = array(
				'enabled'       => ! empty( $value['enabled'] ),
				'title'         => sanitize_text_field( $value['title'] ?? $defaults['locations'][ $location ]['title'] ),
				'message'       => sanitize_textarea_field( $value['message'] ?? $defaults['locations'][ $location ]['message'] ),
				'trigger'       => self::allow_value( $value['trigger'] ?? '', $trigger_options, $defaults['locations'][ $location ]['trigger'] ),
				'trigger_value' => max( 1, min( 600, absint( $value['trigger_value'] ?? $defaults['locations'][ $location ]['trigger_value'] ) ) ),
				'frequency'     => self::allow_value( $value['frequency'] ?? '', $frequency_options, 'session' ),
			);
			if ( 'flyin' === $location ) {
				$clean['locations'][ $location ]['side'] = self::allow_value( $value['side'] ?? '', array( 'left', 'right' ), 'right' );
			}
		}

		$media                       = isset( $locations['media'] ) && is_array( $locations['media'] ) ? $locations['media'] : array();
		$clean['locations']['media'] = array(
			'enabled'            => ! empty( $media['enabled'] ),
			'min_width'          => max( 120, min( 1200, absint( $media['min_width'] ?? 300 ) ) ),
			'min_height'         => max( 120, min( 1200, absint( $media['min_height'] ?? 180 ) ) ),
			'position'           => self::allow_value( $media['position'] ?? '', array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), 'top-right' ),
			'image_source'       => self::allow_value( $media['image_source'] ?? '', array( 'current', 'featured', 'post' ), 'current' ),
			'description_source' => self::allow_value( $media['description_source'] ?? '', array( 'alt', 'title', 'post', 'share' ), 'alt' ),
			'networks'           => Networks::sanitize_network_list( $media['networks'] ?? array() ),
		);

		$brand_bg    = is_string( $style['brand_bg'] ?? null ) ? sanitize_hex_color( $style['brand_bg'] ) : null;
		$brand_hover = is_string( $style['brand_hover'] ?? null ) ? sanitize_hex_color( $style['brand_hover'] ) : null;
		$icon_color  = is_string( $style['icon_color'] ?? null ) ? sanitize_hex_color( $style['icon_color'] ) : null;

		$clean['style'] = array(
			'shape'        => self::allow_value( $style['shape'] ?? '', $shape_options, 'rounded' ),
			'size'         => self::allow_value( $style['size'] ?? '', $size_options, 'medium' ),
			'color_scheme' => self::allow_value( $style['color_scheme'] ?? '', $color_options, 'network' ),
			'brand_bg'     => $brand_bg ? $brand_bg : $defaults['style']['brand_bg'],
			'brand_hover'  => $brand_hover ? $brand_hover : $defaults['style']['brand_hover'],
			'icon_color'   => $icon_color ? $icon_color : $defaults['style']['icon_color'],
			'show_labels'  => ! empty( $style['show_labels'] ),
			'gap'          => min( 30, absint( $style['gap'] ?? 8 ) ),
			'hover'        => self::allow_value( $style['hover'] ?? '', $hover_options, 'lift' ),
			'hover_colors' => self::allow_value( $style['hover_colors'] ?? '', $hover_color_options, 'shared' ),
			'entrance'     => self::allow_value( $style['entrance'] ?? '', $entrance_options, 'fade' ),
			'more_button'  => ! empty( $style['more_button'] ),
			'max_visible'  => max( 3, min( 12, absint( $style['max_visible'] ?? 6 ) ) ),
		);

		$profiles         = array();
		$allowed_profiles = Networks::get_follow_networks();
		if ( isset( $follow['profiles'] ) && is_array( $follow['profiles'] ) ) {
			foreach ( $follow['profiles'] as $network => $profile_url ) {
				$network = sanitize_key( $network );
				$url     = is_string( $profile_url ) ? esc_url_raw( $profile_url ) : '';
				if ( isset( $allowed_profiles[ $network ] ) && $url ) {
					$profiles[ $network ] = $url;
				}
			}
		}
		$clean['follow']      = array(
			'enabled'  => ! empty( $follow['enabled'] ),
			'heading'  => sanitize_text_field( $follow['heading'] ?? $defaults['follow']['heading'] ),
			'profiles' => $profiles,
		);
		$clean['social_meta'] = array(
			'enabled' => ! empty( $social_meta['enabled'] ),
		);

		return $clean;
	}

	/**
	 * Validate an enumerated value.
	 *
	 * @param mixed  $value    Submitted value.
	 * @param array  $allowed  Allowed values.
	 * @param string $fallback Fallback value.
	 * @return string
	 */
	private static function allow_value( $value, $allowed, $fallback ) {
		$value = sanitize_key( $value );
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Render the settings dashboard.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings               = self::get_settings();
		$share_networks         = Networks::get_share_networks();
		$follow_networks        = Networks::get_follow_networks();
		$share_network_count    = count( $settings['networks'] );
		$enabled_location_count = self::count_active_locations( $settings['locations'] );
		$follow_profile_count   = count( $settings['follow']['profiles'] );
		$post_types             = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );
		?>
		<div class="wrap sharenivo-admin" data-sharenivo-version="<?php echo esc_attr( SHARENIVO_VERSION ); ?>">
			<?php if ( isset( $_GET['sharenivo-updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['sharenivo-updated'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag. ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'ShareNivo settings saved.', 'sharenivo-fast-social-sharing' ); ?></p></div>
			<?php endif; ?>
			<header class="sharenivo-admin__header">
				<div class="sharenivo-brand">
					<span class="sharenivo-brand__mark" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="13" cy="14" r="7"/><circle cx="35" cy="10" r="6"/><circle cx="34" cy="36" r="8"/><path d="m19 13 10-2M17 19l12 12"/></svg></span>
					<div><h1><?php esc_html_e( 'ShareNivo', 'sharenivo-fast-social-sharing' ); ?></h1><p><?php esc_html_e( 'Fast social reach. Zero tracking. Your design.', 'sharenivo-fast-social-sharing' ); ?></p></div>
				</div>
				<div class="sharenivo-admin__status"><span><?php esc_html_e( 'No automatic external requests', 'sharenivo-fast-social-sharing' ); ?></span><strong>v<?php echo esc_html( SHARENIVO_VERSION ); ?></strong></div>
			</header>

			<div class="sharenivo-admin__shell">
				<nav class="sharenivo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'ShareNivo settings', 'sharenivo-fast-social-sharing' ); ?>">
					<?php
					$tabs = array(
						'overview'  => __( 'Overview', 'sharenivo-fast-social-sharing' ),
						'networks'  => __( 'Networks', 'sharenivo-fast-social-sharing' ),
						'locations' => __( 'Locations', 'sharenivo-fast-social-sharing' ),
						'design'    => __( 'Design', 'sharenivo-fast-social-sharing' ),
						'follow'    => __( 'Follow', 'sharenivo-fast-social-sharing' ),
						'advanced'  => __( 'Advanced', 'sharenivo-fast-social-sharing' ),
					);
					foreach ( $tabs as $tab => $label ) :
						?>
						<button type="button" id="sharenivo-tab-<?php echo esc_attr( $tab ); ?>" class="sharenivo-tabs__button<?php echo esc_attr( 'overview' === $tab ? ' is-active' : '' ); ?>" data-tab="<?php echo esc_attr( $tab ); ?>" role="tab" aria-controls="sharenivo-panel-<?php echo esc_attr( $tab ); ?>" aria-selected="<?php echo esc_attr( 'overview' === $tab ? 'true' : 'false' ); ?>" tabindex="<?php echo esc_attr( 'overview' === $tab ? '0' : '-1' ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</nav>

				<form class="sharenivo-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'sharenivo_save_settings', 'sharenivo_settings_nonce' ); ?>
					<input type="hidden" name="action" value="sharenivo_save_settings_action">

					<section class="sharenivo-panel is-active" id="sharenivo-panel-overview" data-panel="overview" role="tabpanel" aria-labelledby="sharenivo-tab-overview" tabindex="0">
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Control center', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'ShareNivo at a glance', 'sharenivo-fast-social-sharing' ); ?></h2></div></div>
						<div class="sharenivo-metrics">
							<div><strong><?php echo esc_html( $share_network_count ); ?></strong><span><?php esc_html_e( 'Active share options', 'sharenivo-fast-social-sharing' ); ?></span></div>
							<div><strong><?php echo esc_html( $enabled_location_count ); ?></strong><span><?php esc_html_e( 'Enabled locations', 'sharenivo-fast-social-sharing' ); ?></span></div>
							<div><strong><?php echo esc_html( $follow_profile_count ); ?></strong><span><?php esc_html_e( 'Follow profiles added', 'sharenivo-fast-social-sharing' ); ?></span></div>
						</div>
						<div class="sharenivo-card sharenivo-master-card">
							<div><h3><?php esc_html_e( 'Master switch', 'sharenivo-fast-social-sharing' ); ?></h3><p><?php esc_html_e( 'Pause all ShareNivo output without losing your configuration.', 'sharenivo-fast-social-sharing' ); ?></p></div>
							<?php self::render_toggle( 'sharenivo_settings[enabled]', $settings['enabled'], __( 'Enable ShareNivo', 'sharenivo-fast-social-sharing' ) ); ?>
						</div>
						<div class="sharenivo-setup-heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Quick setup', 'sharenivo-fast-social-sharing' ); ?></span><h3><?php esc_html_e( 'Make sharing yours', 'sharenivo-fast-social-sharing' ); ?></h3></div><p><?php esc_html_e( 'Start with the essentials. Your choices are saved in WordPress and can be changed any time.', 'sharenivo-fast-social-sharing' ); ?></p></div>
						<div class="sharenivo-setup-grid">
							<article class="sharenivo-setup-card<?php echo esc_attr( $share_network_count ? ' is-ready' : '' ); ?>">
								<div class="sharenivo-setup-card__top">
									<span class="sharenivo-setup-card__step" aria-hidden="true">01</span>
									<span class="sharenivo-setup-card__status">
										<?php
										$network_status = __( 'Choose networks', 'sharenivo-fast-social-sharing' );
										if ( $share_network_count ) {
											$network_status = sprintf(
												/* translators: %d: Number of selected sharing networks. */
												_n( '%d network selected', '%d networks selected', $share_network_count, 'sharenivo-fast-social-sharing' ),
												$share_network_count
											);
										}
										echo esc_html( $network_status );
										?>
									</span>
								</div>
								<h3><?php esc_html_e( 'Choose networks', 'sharenivo-fast-social-sharing' ); ?></h3><p><?php esc_html_e( 'Select the sharing options visitors can use on your site.', 'sharenivo-fast-social-sharing' ); ?></p>
								<button type="button" class="sharenivo-setup-card__button" data-open-tab="networks"><?php esc_html_e( 'Select networks', 'sharenivo-fast-social-sharing' ); ?><span aria-hidden="true">→</span></button>
							</article>
							<article class="sharenivo-setup-card<?php echo esc_attr( $enabled_location_count ? ' is-ready' : '' ); ?>">
								<div class="sharenivo-setup-card__top">
									<span class="sharenivo-setup-card__step" aria-hidden="true">02</span>
									<span class="sharenivo-setup-card__status">
										<?php
										$location_status = __( 'Choose placements', 'sharenivo-fast-social-sharing' );
										if ( $enabled_location_count ) {
											$location_status = sprintf(
												/* translators: %d: Number of enabled sharing locations. */
												_n( '%d location active', '%d locations active', $enabled_location_count, 'sharenivo-fast-social-sharing' ),
												$enabled_location_count
											);
										}
										echo esc_html( $location_status );
										?>
									</span>
								</div>
								<h3><?php esc_html_e( 'Choose placements', 'sharenivo-fast-social-sharing' ); ?></h3><p><?php esc_html_e( 'Decide where buttons appear, from post content to mobile bars.', 'sharenivo-fast-social-sharing' ); ?></p>
								<button type="button" class="sharenivo-setup-card__button" data-open-tab="locations"><?php esc_html_e( 'Set placements', 'sharenivo-fast-social-sharing' ); ?><span aria-hidden="true">→</span></button>
							</article>
							<article class="sharenivo-setup-card is-ready">
								<div class="sharenivo-setup-card__top"><span class="sharenivo-setup-card__step" aria-hidden="true">03</span><span class="sharenivo-setup-card__status"><?php esc_html_e( 'Defaults active', 'sharenivo-fast-social-sharing' ); ?></span></div>
								<h3><?php esc_html_e( 'Personalize design', 'sharenivo-fast-social-sharing' ); ?></h3><p><?php esc_html_e( 'The plum and coral defaults are ready. Adjust shape, spacing, labels, and motion whenever you like.', 'sharenivo-fast-social-sharing' ); ?></p>
								<button type="button" class="sharenivo-setup-card__button" data-open-tab="design"><?php esc_html_e( 'Customize design', 'sharenivo-fast-social-sharing' ); ?><span aria-hidden="true">→</span></button>
							</article>
						</div>
					</section>

					<section class="sharenivo-panel" id="sharenivo-panel-networks" data-panel="networks" role="tabpanel" aria-labelledby="sharenivo-tab-networks" tabindex="0" hidden>
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( '2026-ready', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'Sharing networks', 'sharenivo-fast-social-sharing' ); ?></h2><p><?php esc_html_e( 'Only networks with current browser sharing flows are included.', 'sharenivo-fast-social-sharing' ); ?></p></div></div>
						<div class="sharenivo-network-grid">
							<?php
							foreach ( $share_networks as $network => $data ) :
								$checked = in_array( $network, $settings['networks'], true );
								?>
								<label class="sharenivo-network-card<?php echo esc_attr( $checked ? ' is-selected' : '' ); ?>" data-network="<?php echo esc_attr( $network ); ?>">
									<input class="sharenivo-network-checkbox" type="checkbox" name="sharenivo_settings[networks][]" value="<?php echo esc_attr( $network ); ?>" <?php checked( $checked ); ?>>
									<span class="sharenivo-network-card__icon" style="--network-color:<?php echo esc_attr( $data['color'] ); ?>"><?php echo wp_kses( Networks::get_icon( $network ), self::svg_allowed_html() ); ?></span>
									<span><?php echo esc_html( $data['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="sharenivo-card"><h3><?php esc_html_e( 'Display order', 'sharenivo-fast-social-sharing' ); ?></h3><p><?php esc_html_e( 'Use the controls to set an accessible, deterministic order.', 'sharenivo-fast-social-sharing' ); ?></p><ol class="sharenivo-order-list" id="sharenivo-order-list">
							<?php
							foreach ( $settings['network_order'] as $network ) :
								if ( ! isset( $share_networks[ $network ] ) ) {
									continue;
								}
								?>
								<li data-network="<?php echo esc_attr( $network ); ?>"><span><?php echo esc_html( $share_networks[ $network ]['label'] ); ?></span><span><button type="button" class="sharenivo-order-up" aria-label="<?php esc_attr_e( 'Move up', 'sharenivo-fast-social-sharing' ); ?>">↑</button><button type="button" class="sharenivo-order-down" aria-label="<?php esc_attr_e( 'Move down', 'sharenivo-fast-social-sharing' ); ?>">↓</button></span></li>
							<?php endforeach; ?>
						</ol><input type="hidden" id="sharenivo-network-order" name="sharenivo_settings[network_order]" value="<?php echo esc_attr( implode( ',', $settings['network_order'] ) ); ?>"></div>
					</section>

					<section class="sharenivo-panel" id="sharenivo-panel-locations" data-panel="locations" role="tabpanel" aria-labelledby="sharenivo-tab-locations" tabindex="0" hidden>
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Placement engine', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'Choose where sharing appears', 'sharenivo-fast-social-sharing' ); ?></h2></div></div>
						<div class="sharenivo-location-grid">
							<?php self::render_location_card( 'floating', __( 'Floating rail', 'sharenivo-fast-social-sharing' ), __( 'Persistent desktop sharing on the left or right edge.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
							<?php self::render_location_card( 'inline', __( 'Inline buttons', 'sharenivo-fast-social-sharing' ), __( 'Place buttons above, below, or around the post content.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
							<?php self::render_location_card( 'sticky', __( 'Mobile sticky bar', 'sharenivo-fast-social-sharing' ), __( 'Thumb-friendly sharing at the bottom of small screens.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
							<?php self::render_location_card( 'popup', __( 'Share popup', 'sharenivo-fast-social-sharing' ), __( 'Accessible modal prompt controlled by a local trigger.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
							<?php self::render_location_card( 'flyin', __( 'Share fly-in', 'sharenivo-fast-social-sharing' ), __( 'A compact corner prompt for engaged readers.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
							<?php self::render_location_card( 'media', __( 'Image sharing', 'sharenivo-fast-social-sharing' ), __( 'Show lightweight share controls over eligible post images.', 'sharenivo-fast-social-sharing' ), $settings ); ?>
						</div>
					</section>

					<section class="sharenivo-panel" id="sharenivo-panel-design" data-panel="design" role="tabpanel" aria-labelledby="sharenivo-tab-design" tabindex="0" hidden>
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Original ShareNivo system', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'Design and motion', 'sharenivo-fast-social-sharing' ); ?></h2></div></div>
						<div class="sharenivo-design-layout"><div class="sharenivo-card sharenivo-fields">
							<?php
							self::render_select_field(
								__( 'Button shape', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][shape]',
								$settings['style']['shape'],
								array(
									'circle'  => __( 'Circle', 'sharenivo-fast-social-sharing' ),
									'rounded' => __( 'Rounded', 'sharenivo-fast-social-sharing' ),
									'square'  => __( 'Square', 'sharenivo-fast-social-sharing' ),
									'pill'    => __( 'Pill', 'sharenivo-fast-social-sharing' ),
									'soft'    => __( 'Soft', 'sharenivo-fast-social-sharing' ),
									'leaf'    => __( 'Leaf', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<?php
							self::render_select_field(
								__( 'Button size', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][size]',
								$settings['style']['size'],
								array(
									'small'  => __( 'Small', 'sharenivo-fast-social-sharing' ),
									'medium' => __( 'Medium', 'sharenivo-fast-social-sharing' ),
									'large'  => __( 'Large', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<?php
							self::render_select_field(
								__( 'Color system', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][color_scheme]',
								$settings['style']['color_scheme'],
								array(
									'network'  => __( 'Network colors', 'sharenivo-fast-social-sharing' ),
									'brand'    => __( 'ShareNivo brand', 'sharenivo-fast-social-sharing' ),
									'minimal'  => __( 'Minimal monochrome', 'sharenivo-fast-social-sharing' ),
									'outline'  => __( 'Outline', 'sharenivo-fast-social-sharing' ),
									'contrast' => __( 'Contrast', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<div class="sharenivo-field sharenivo-color-fields"><label><?php esc_html_e( 'Brand background', 'sharenivo-fast-social-sharing' ); ?><input class="sharenivo-color" type="text" name="sharenivo_settings[style][brand_bg]" value="<?php echo esc_attr( $settings['style']['brand_bg'] ); ?>"></label><label><?php esc_html_e( 'Brand hover', 'sharenivo-fast-social-sharing' ); ?><input class="sharenivo-color" type="text" name="sharenivo_settings[style][brand_hover]" value="<?php echo esc_attr( $settings['style']['brand_hover'] ); ?>"></label><label><?php esc_html_e( 'Icon color', 'sharenivo-fast-social-sharing' ); ?><input class="sharenivo-color" type="text" name="sharenivo_settings[style][icon_color]" value="<?php echo esc_attr( $settings['style']['icon_color'] ); ?>"></label></div>
							<?php
							self::render_select_field(
								__( 'Hover effect', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][hover]',
								$settings['style']['hover'],
								array(
									'lift'  => __( 'Lift', 'sharenivo-fast-social-sharing' ),
									'grow'  => __( 'Grow', 'sharenivo-fast-social-sharing' ),
									'slide' => __( 'Icon slide', 'sharenivo-fast-social-sharing' ),
									'glow'  => __( 'Glow', 'sharenivo-fast-social-sharing' ),
									'tilt'  => __( 'Tilt', 'sharenivo-fast-social-sharing' ),
									'pulse' => __( 'Pulse', 'sharenivo-fast-social-sharing' ),
									'twist' => __( 'Icon twist', 'sharenivo-fast-social-sharing' ),
									'none'  => __( 'None', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<?php
							self::render_select_field(
								__( 'Hover colors', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][hover_colors]',
								$settings['style']['hover_colors'],
								array(
									'shared'     => __( 'Shared hover color', 'sharenivo-fast-social-sharing' ),
									'individual' => __( 'Each network color', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<?php
							self::render_select_field(
								__( 'Entrance effect', 'sharenivo-fast-social-sharing' ),
								'sharenivo_settings[style][entrance]',
								$settings['style']['entrance'],
								array(
									'fade'  => __( 'Fade', 'sharenivo-fast-social-sharing' ),
									'slide' => __( 'Slide', 'sharenivo-fast-social-sharing' ),
									'zoom'  => __( 'Zoom', 'sharenivo-fast-social-sharing' ),
									'none'  => __( 'None', 'sharenivo-fast-social-sharing' ),
								)
							);
							?>
							<div class="sharenivo-field"><label><?php esc_html_e( 'Gap (px)', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="0" max="30" name="sharenivo_settings[style][gap]" value="<?php echo esc_attr( $settings['style']['gap'] ); ?>"></label></div>
							<div class="sharenivo-field"><label><?php esc_html_e( 'Visible before More', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="3" max="12" name="sharenivo_settings[style][max_visible]" value="<?php echo esc_attr( $settings['style']['max_visible'] ); ?>"></label></div>
							<?php self::render_toggle( 'sharenivo_settings[style][show_labels]', $settings['style']['show_labels'], __( 'Show network labels', 'sharenivo-fast-social-sharing' ) ); ?>
							<?php self::render_toggle( 'sharenivo_settings[style][more_button]', $settings['style']['more_button'], __( 'Use compact More menu', 'sharenivo-fast-social-sharing' ) ); ?>
						</div><div class="sharenivo-preview"><span><?php esc_html_e( 'Live preview', 'sharenivo-fast-social-sharing' ); ?></span><div class="sharenivo-preview__canvas"><div class="sharenivo-preview__buttons"><i class="is-facebook"><?php echo wp_kses( Networks::get_icon( 'facebook' ), self::svg_allowed_html() ); ?></i><i class="is-x"><?php echo wp_kses( Networks::get_icon( 'x' ), self::svg_allowed_html() ); ?></i><i class="is-linkedin"><?php echo wp_kses( Networks::get_icon( 'linkedin' ), self::svg_allowed_html() ); ?></i></div></div></div></div>
					</section>

					<section class="sharenivo-panel" id="sharenivo-panel-follow" data-panel="follow" role="tabpanel" aria-labelledby="sharenivo-tab-follow" tabindex="0" hidden>
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Audience growth', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'Social follow profiles', 'sharenivo-fast-social-sharing' ); ?></h2><p><?php esc_html_e( 'Add links to your profiles. ShareNivo stores them in WordPress and never looks them up or contacts them automatically.', 'sharenivo-fast-social-sharing' ); ?></p></div></div>
						<div class="sharenivo-card sharenivo-fields">
							<?php self::render_toggle( 'sharenivo_settings[follow][enabled]', $settings['follow']['enabled'], __( 'Enable follow tools', 'sharenivo-fast-social-sharing' ) ); ?>
							<div class="sharenivo-field"><label><?php esc_html_e( 'Heading', 'sharenivo-fast-social-sharing' ); ?><input type="text" name="sharenivo_settings[follow][heading]" value="<?php echo esc_attr( $settings['follow']['heading'] ); ?>"></label></div>
							<div class="sharenivo-profile-grid">
							<?php foreach ( $follow_networks as $network => $data ) : ?>
								<div class="sharenivo-profile-card" data-network="<?php echo esc_attr( $network ); ?>">
									<label class="sharenivo-profile-card__label" for="sharenivo-profile-<?php echo esc_attr( $network ); ?>"><span class="sharenivo-profile-card__icon" aria-hidden="true" style="--network-color:<?php echo esc_attr( $data['color'] ); ?>"><?php echo wp_kses( Networks::get_icon( $network ), self::svg_allowed_html() ); ?></span><span><?php echo esc_html( $data['label'] ); ?></span></label>
									<input id="sharenivo-profile-<?php echo esc_attr( $network ); ?>" type="url" name="sharenivo_settings[follow][profiles][<?php echo esc_attr( $network ); ?>]" value="<?php echo esc_attr( $settings['follow']['profiles'][ $network ] ?? '' ); ?>" placeholder="https://" autocomplete="url" aria-describedby="sharenivo-profile-help">
								</div>
							<?php endforeach; ?>
							</div>
							<p class="description" id="sharenivo-profile-help"><?php esc_html_e( 'Add a full profile URL. Empty profiles are not shown. A network is contacted only after a visitor follows a link.', 'sharenivo-fast-social-sharing' ); ?> <?php esc_html_e( 'Use [sharenivo_follow], the Follow block, or the ShareNivo Follow widget to display your links.', 'sharenivo-fast-social-sharing' ); ?></p>
						</div>
					</section>

					<section class="sharenivo-panel" id="sharenivo-panel-advanced" data-panel="advanced" role="tabpanel" aria-labelledby="sharenivo-tab-advanced" tabindex="0" hidden>
						<div class="sharenivo-panel__heading"><div><span class="sharenivo-eyebrow"><?php esc_html_e( 'Rules and portability', 'sharenivo-fast-social-sharing' ); ?></span><h2><?php esc_html_e( 'Advanced settings', 'sharenivo-fast-social-sharing' ); ?></h2></div></div>
						<div class="sharenivo-card sharenivo-fields">
							<h3><?php esc_html_e( 'Content types', 'sharenivo-fast-social-sharing' ); ?></h3><div class="sharenivo-checkbox-grid">
							<?php
							foreach ( $post_types as $post_type ) :
								?>
								<label><input type="checkbox" name="sharenivo_settings[post_types][]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( $post_type->name, $settings['post_types'], true ) ); ?>> <?php echo esc_html( $post_type->labels->singular_name ); ?></label><?php endforeach; ?>
							</div>
							<?php self::render_toggle( 'sharenivo_settings[show_on_homepage]', $settings['show_on_homepage'], __( 'Allow automatic buttons on the front page', 'sharenivo-fast-social-sharing' ) ); ?>
							<?php self::render_toggle( 'sharenivo_settings[social_meta][enabled]', $settings['social_meta']['enabled'], __( 'Add duplicate-safe social preview metadata', 'sharenivo-fast-social-sharing' ) ); ?>
							<p class="description"><?php esc_html_e( 'When enabled, ShareNivo adds local Open Graph and X card tags only when common SEO metadata providers are not active. No tracking or remote request is involved.', 'sharenivo-fast-social-sharing' ); ?></p>
							<div class="sharenivo-portability"><div><label><?php esc_html_e( 'Export configuration', 'sharenivo-fast-social-sharing' ); ?><textarea class="sharenivo-export" rows="8" readonly><?php echo esc_textarea( wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea></label><button type="button" class="button sharenivo-copy-export"><?php esc_html_e( 'Copy JSON', 'sharenivo-fast-social-sharing' ); ?></button></div><div><label><?php esc_html_e( 'Import configuration', 'sharenivo-fast-social-sharing' ); ?><textarea name="sharenivo_import_json" rows="8" placeholder="{ }"></textarea></label><p class="description"><?php esc_html_e( 'Paste a ShareNivo 2.x JSON export. Imported values are validated before saving.', 'sharenivo-fast-social-sharing' ); ?></p></div></div>
						</div>
					</section>

					<footer class="sharenivo-savebar"><span class="sharenivo-savebar__message" role="status" aria-live="polite"></span><button type="submit" class="button button-primary sharenivo-save-button"><?php esc_html_e( 'Save ShareNivo settings', 'sharenivo-fast-social-sharing' ); ?></button></footer>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Reject unrelated JSON before the form sanitizer treats missing switches as off.
	 *
	 * @param string $json ShareNivo export.
	 * @return array|null
	 */
	private static function decode_export( $json ) {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || ! is_bool( $data['enabled'] ?? null ) ||
			! is_int( $data['schema_version'] ?? null ) ||
			$data['schema_version'] < 2 || $data['schema_version'] > SHARENIVO_SCHEMA_VERSION ) {
			return null;
		}

		foreach ( array( 'networks', 'post_types', 'locations', 'style', 'follow' ) as $section ) {
			if ( ! is_array( $data[ $section ] ?? null ) ) {
				return null;
			}
		}
		if ( empty( $data['locations']['inline'] ) || ! is_array( $data['locations']['inline'] ) ) {
			return null;
		}
		foreach ( array( 'brand_bg', 'brand_hover', 'icon_color' ) as $color ) {
			if ( ! is_string( $data['style'][ $color ] ?? null ) ) {
				return null;
			}
		}
		return $data;
	}

	/**
	 * AJAX settings save handler.
	 */
	public static function ajax_save_settings() {
		check_ajax_referer( 'sharenivo_save_settings', 'sharenivo_settings_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to change these settings.', 'sharenivo-fast-social-sharing' ) ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The full nested array is validated by sanitize_settings().
		$input = isset( $_POST['sharenivo_settings'] ) && is_array( $_POST['sharenivo_settings'] ) ? wp_unslash( $_POST['sharenivo_settings'] ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode the JSON first, then sanitize the configuration fields.
		$import_json = isset( $_POST['sharenivo_import_json'] ) && is_string( $_POST['sharenivo_import_json'] ) ? wp_unslash( $_POST['sharenivo_import_json'] ) : '';

		if ( '' !== trim( $import_json ) ) {
			$imported = self::decode_export( $import_json );
			if ( ! is_array( $imported ) ) {
				wp_send_json_error( array( 'message' => __( 'Paste a complete ShareNivo 2.x JSON export. No settings were changed.', 'sharenivo-fast-social-sharing' ) ), 400 );
			}
			$input = $imported;
		}

		$settings = self::sanitize_settings( $input );
		update_option( 'sharenivo_settings', $settings, false );
		update_option( 'sharenivo_schema_version', SHARENIVO_SCHEMA_VERSION, false );

		wp_send_json_success(
			array(
				'message'  => __( 'Settings saved.', 'sharenivo-fast-social-sharing' ),
				'imported' => '' !== trim( $import_json ),
				'export'   => wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			)
		);
	}

	/**
	 * Non-JavaScript settings save fallback.
	 */
	public static function save_settings_redirect() {
		check_admin_referer( 'sharenivo_save_settings', 'sharenivo_settings_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'sharenivo-fast-social-sharing' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The full nested array is validated below.
		$input = isset( $_POST['sharenivo_settings'] ) && is_array( $_POST['sharenivo_settings'] ) ? wp_unslash( $_POST['sharenivo_settings'] ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode the JSON first, then sanitize the configuration fields.
		$import_json = isset( $_POST['sharenivo_import_json'] ) && is_string( $_POST['sharenivo_import_json'] ) ? wp_unslash( $_POST['sharenivo_import_json'] ) : '';
		if ( '' !== trim( $import_json ) ) {
			$imported = self::decode_export( $import_json );
			if ( ! is_array( $imported ) ) {
				wp_die( esc_html__( 'Paste a complete ShareNivo 2.x JSON export. No settings were changed.', 'sharenivo-fast-social-sharing' ) );
			}
			$input = $imported;
		}

		update_option( 'sharenivo_settings', self::sanitize_settings( $input ), false );
		update_option( 'sharenivo_schema_version', SHARENIVO_SCHEMA_VERSION, false );
		wp_safe_redirect( add_query_arg( 'sharenivo-updated', '1', admin_url( 'options-general.php?page=sharenivo' ) ) );
		exit;
	}

	/**
	 * Count enabled locations.
	 *
	 * @param array $locations Locations.
	 * @return int
	 */
	private static function count_active_locations( $locations ) {
		$count = 0;
		foreach ( $locations as $location ) {
			if ( ! empty( $location['enabled'] ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Render a toggle control.
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked Checked state.
	 * @param string $label   Label.
	 */
	private static function render_toggle( $name, $checked, $label ) {
		?>
		<label class="sharenivo-toggle"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>><span aria-hidden="true"></span><b><?php echo esc_html( $label ); ?></b></label>
		<?php
	}

	/**
	 * Render a select field.
	 *
	 * @param string $label   Label.
	 * @param string $name    Field name.
	 * @param string $value   Current value.
	 * @param array  $options Options.
	 */
	private static function render_select_field( $label, $name, $value, $options ) {
		?>
		<div class="sharenivo-field"><label><?php echo esc_html( $label ); ?><select name="<?php echo esc_attr( $name ); ?>">
		<?php
		foreach ( $options as $option => $option_label ) :
			?>
			<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $option_label ); ?></option><?php endforeach; ?></select></label></div>
		<?php
	}

	/**
	 * Render one location configuration card.
	 *
	 * @param string $key      Location key.
	 * @param string $title    Card title.
	 * @param string $summary  Card summary.
	 * @param array  $settings Settings.
	 */
	private static function render_location_card( $key, $title, $summary, $settings ) {
		$value = $settings['locations'][ $key ];
		?>
		<article class="sharenivo-location-card<?php echo esc_attr( ! empty( $value['enabled'] ) ? ' is-enabled' : '' ); ?>" data-location-card="<?php echo esc_attr( $key ); ?>">
			<header><div><span class="sharenivo-location-card__number"><?php echo esc_html( strtoupper( substr( $key, 0, 2 ) ) ); ?></span><h3><?php echo esc_html( $title ); ?></h3></div><?php self::render_toggle( 'sharenivo_settings[locations][' . $key . '][enabled]', ! empty( $value['enabled'] ), __( 'Enabled', 'sharenivo-fast-social-sharing' ) ); ?></header>
			<p><?php echo esc_html( $summary ); ?></p><div class="sharenivo-location-card__settings">
			<?php if ( 'floating' === $key ) : ?>
				<?php
				self::render_select_field(
					__( 'Side', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][floating][side]',
					$value['side'],
					array(
						'left'  => __( 'Left', 'sharenivo-fast-social-sharing' ),
						'right' => __( 'Right', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Vertical position (%)', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="10" max="90" name="sharenivo_settings[locations][floating][vertical]" value="<?php echo esc_attr( $value['vertical'] ); ?>"></label></div>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Maximum rail buttons', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="0" max="11" name="sharenivo_settings[locations][floating][max_buttons]" value="<?php echo esc_attr( $value['max_buttons'] ); ?>"><small><?php esc_html_e( 'Zero keeps all enabled networks available.', 'sharenivo-fast-social-sharing' ); ?></small></label></div>
				<?php self::render_toggle( 'sharenivo_settings[locations][floating][hide_mobile]', $value['hide_mobile'], __( 'Hide rail on mobile', 'sharenivo-fast-social-sharing' ) ); ?>
				<?php
				self::render_select_field(
					__( 'Mobile rail position', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][floating][mobile_position]',
					$value['mobile_position'],
					array(
						'off'    => __( 'Use hide setting', 'sharenivo-fast-social-sharing' ),
						'top'    => __( 'Top edge', 'sharenivo-fast-social-sharing' ),
						'bottom' => __( 'Bottom edge', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php self::render_toggle( 'sharenivo_settings[locations][floating][style][inherit]', $value['style']['inherit'], __( 'Use global design', 'sharenivo-fast-social-sharing' ) ); ?>
				<?php
				self::render_select_field(
					__( 'Floating shape', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][floating][style][shape]',
					$value['style']['shape'],
					array(
						'circle'  => __( 'Circle', 'sharenivo-fast-social-sharing' ),
						'rounded' => __( 'Rounded', 'sharenivo-fast-social-sharing' ),
						'square'  => __( 'Square', 'sharenivo-fast-social-sharing' ),
						'pill'    => __( 'Pill', 'sharenivo-fast-social-sharing' ),
						'soft'    => __( 'Soft', 'sharenivo-fast-social-sharing' ),
						'leaf'    => __( 'Leaf', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Floating colors', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][floating][style][color_scheme]',
					$value['style']['color_scheme'],
					array(
						'network'  => __( 'Network colors', 'sharenivo-fast-social-sharing' ),
						'brand'    => __( 'ShareNivo brand', 'sharenivo-fast-social-sharing' ),
						'minimal'  => __( 'Minimal', 'sharenivo-fast-social-sharing' ),
						'outline'  => __( 'Outline', 'sharenivo-fast-social-sharing' ),
						'contrast' => __( 'Contrast', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Floating hover colors', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][floating][style][hover_colors]',
					$value['style']['hover_colors'],
					array(
						'shared'     => __( 'Shared hover color', 'sharenivo-fast-social-sharing' ),
						'individual' => __( 'Each network color', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
			<?php elseif ( 'inline' === $key ) : ?>
				<?php
				self::render_select_field(
					__( 'Content position', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][inline][position]',
					$value['position'],
					array(
						'top'    => __( 'Above', 'sharenivo-fast-social-sharing' ),
						'bottom' => __( 'Below', 'sharenivo-fast-social-sharing' ),
						'both'   => __( 'Above and below', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Alignment', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][inline][alignment]',
					$value['alignment'],
					array(
						'left'   => __( 'Left', 'sharenivo-fast-social-sharing' ),
						'center' => __( 'Center', 'sharenivo-fast-social-sharing' ),
						'right'  => __( 'Right', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
			<?php elseif ( 'sticky' === $key ) : ?>
				<?php
				self::render_select_field(
					__( 'Bar width', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][sticky][width]',
					$value['width'],
					array(
						'compact' => __( 'Fit buttons', 'sharenivo-fast-social-sharing' ),
						'full'    => __( 'Full screen', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Bar alignment', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][sticky][alignment]',
					$value['alignment'],
					array(
						'left'   => __( 'Left', 'sharenivo-fast-social-sharing' ),
						'center' => __( 'Center', 'sharenivo-fast-social-sharing' ),
						'right'  => __( 'Right', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<p class="description"><?php esc_html_e( 'Alignment positions a fitted bar. Full-screen bars use equal responsive columns and wrap when needed instead of scrolling.', 'sharenivo-fast-social-sharing' ); ?></p>
			<?php elseif ( in_array( $key, array( 'popup', 'flyin' ), true ) ) : ?>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Title', 'sharenivo-fast-social-sharing' ); ?><input type="text" name="sharenivo_settings[locations][<?php echo esc_attr( $key ); ?>][title]" value="<?php echo esc_attr( $value['title'] ); ?>"></label></div>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Message', 'sharenivo-fast-social-sharing' ); ?><textarea rows="3" name="sharenivo_settings[locations][<?php echo esc_attr( $key ); ?>][message]"><?php echo esc_textarea( $value['message'] ); ?></textarea></label></div>
				<?php
				if ( 'flyin' === $key ) {
					self::render_select_field(
						__( 'Corner', 'sharenivo-fast-social-sharing' ),
						'sharenivo_settings[locations][flyin][side]',
						$value['side'],
						array(
							'left'  => __( 'Bottom left', 'sharenivo-fast-social-sharing' ),
							'right' => __( 'Bottom right', 'sharenivo-fast-social-sharing' ),
						)
					);
				}
				?>
				<?php
				self::render_select_field(
					__( 'Trigger', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][' . $key . '][trigger]',
					$value['trigger'],
					array(
						'delay'      => __( 'Time delay', 'sharenivo-fast-social-sharing' ),
						'scroll'     => __( 'Scroll percentage', 'sharenivo-fast-social-sharing' ),
						'bottom'     => __( 'Bottom of content', 'sharenivo-fast-social-sharing' ),
						'inactivity' => __( 'Inactivity', 'sharenivo-fast-social-sharing' ),
						'exit'       => __( 'Desktop exit intent', 'sharenivo-fast-social-sharing' ),
						'comment'    => __( 'After commenting', 'sharenivo-fast-social-sharing' ),
						'purchase'   => __( 'After WooCommerce purchase', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Trigger value', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="1" max="600" name="sharenivo_settings[locations][<?php echo esc_attr( $key ); ?>][trigger_value]" value="<?php echo esc_attr( $value['trigger_value'] ); ?>"><small><?php esc_html_e( 'Seconds for delay/inactivity, percentage for scroll.', 'sharenivo-fast-social-sharing' ); ?></small></label></div>
				<?php
				self::render_select_field(
					__( 'Frequency', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][' . $key . '][frequency]',
					$value['frequency'],
					array(
						'always'  => __( 'Every page view', 'sharenivo-fast-social-sharing' ),
						'session' => __( 'Once per session', 'sharenivo-fast-social-sharing' ),
						'day'     => __( 'Once per day', 'sharenivo-fast-social-sharing' ),
						'week'    => __( 'Once per week', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
			<?php elseif ( 'media' === $key ) : ?>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Minimum image width (px)', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="120" max="1200" name="sharenivo_settings[locations][media][min_width]" value="<?php echo esc_attr( $value['min_width'] ); ?>"></label></div>
				<div class="sharenivo-field"><label><?php esc_html_e( 'Minimum image height (px)', 'sharenivo-fast-social-sharing' ); ?><input type="number" min="120" max="1200" name="sharenivo_settings[locations][media][min_height]" value="<?php echo esc_attr( $value['min_height'] ); ?>"></label></div>
				<?php
				self::render_select_field(
					__( 'Button position', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][media][position]',
					$value['position'],
					array(
						'top-left'     => __( 'Top left', 'sharenivo-fast-social-sharing' ),
						'top-right'    => __( 'Top right', 'sharenivo-fast-social-sharing' ),
						'bottom-left'  => __( 'Bottom left', 'sharenivo-fast-social-sharing' ),
						'bottom-right' => __( 'Bottom right', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Pinterest image source', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][media][image_source]',
					$value['image_source'],
					array(
						'current'  => __( 'Current image', 'sharenivo-fast-social-sharing' ),
						'featured' => __( 'Featured image', 'sharenivo-fast-social-sharing' ),
						'post'     => __( 'Per-post Pinterest image', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<?php
				self::render_select_field(
					__( 'Pinterest description source', 'sharenivo-fast-social-sharing' ),
					'sharenivo_settings[locations][media][description_source]',
					$value['description_source'],
					array(
						'alt'   => __( 'Image alt text', 'sharenivo-fast-social-sharing' ),
						'title' => __( 'Image title', 'sharenivo-fast-social-sharing' ),
						'post'  => __( 'Per-post Pinterest description', 'sharenivo-fast-social-sharing' ),
						'share' => __( 'Share description', 'sharenivo-fast-social-sharing' ),
					)
				);
				?>
				<div class="sharenivo-checkbox-grid">
				<?php
				foreach ( array( 'pinterest', 'facebook', 'x', 'copy' ) as $network ) :
					?>
					<label><input type="checkbox" name="sharenivo_settings[locations][media][networks][]" value="<?php echo esc_attr( $network ); ?>" <?php checked( in_array( $network, $value['networks'], true ) ); ?>> <?php echo esc_html( Networks::get_share_networks()[ $network ]['label'] ); ?></label><?php endforeach; ?></div>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Uses the global network and design settings.', 'sharenivo-fast-social-sharing' ); ?></p>
			<?php endif; ?>
			</div>
		</article>
		<?php
	}

	/**
	 * Allowed markup for local SVG icons in admin.
	 *
	 * @return array
	 */
	private static function svg_allowed_html() {
		return array(
			'svg'    => array(
				'viewbox'     => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path'   => array( 'd' => true ),
			'circle' => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
		);
	}
}
