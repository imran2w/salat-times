<?php
/**
 * Settings page (Settings > Salat Times), manual timetable, dashboard widget and plugin links.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the setting.
 */
function salat_times_register_setting() {
	register_setting(
		'salat_times',
		Salat_Times::OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => array( 'Salat_Times', 'sanitize_options' ),
		)
	);
}
add_action( 'admin_init', 'salat_times_register_setting' );

/**
 * Add the settings page.
 */
function salat_times_add_settings_page() {
	$GLOBALS['salat_times_page_hook'] = add_options_page(
		__( 'Salat Times', 'salat-times' ),
		__( 'Salat Times', 'salat-times' ),
		'manage_options',
		'salat-times',
		'salat_times_render_settings_page'
	);
}
add_action( 'admin_menu', 'salat_times_add_settings_page' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function salat_times_action_links( $links ) {
	array_unshift(
		$links,
		sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=salat-times' ) ), esc_html__( 'Settings', 'salat-times' ) )
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( SALAT_TIMES_FILE ), 'salat_times_action_links' );

/**
 * Plugins screen, update row: show the readme's "Upgrade Notice" for the new
 * version, so administrators see it before they update.
 *
 * @param array  $plugin_data Plugin data.
 * @param object $response    Update details from WordPress.org.
 */
function salat_times_update_message( $plugin_data, $response ) {
	$notice = isset( $response->upgrade_notice ) ? trim( wp_strip_all_tags( (string) $response->upgrade_notice ) ) : '';
	if ( '' === $notice ) {
		return;
	}
	printf(
		'</p><div class="salat-times-update-notice" style="margin:8px 0 6px;padding:8px 12px;border-left:4px solid #dba617;background:#fcf9e8;"><strong>%s</strong> %s</div><p class="hidden">',
		esc_html__( 'Before you update:', 'salat-times' ),
		esc_html( $notice )
	);
}
add_action( 'in_plugin_update_message-' . plugin_basename( SALAT_TIMES_FILE ), 'salat_times_update_message', 10, 2 );

/**
 * One notice after updating from version 3: check the moved settings.
 */
function salat_times_upgraded_notice() {
	if ( '1' !== get_option( 'salat_times_upgraded_from_3' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && isset( $GLOBALS['salat_times_page_hook'] ) && $screen->id === $GLOBALS['salat_times_page_hook'] ) {
		delete_option( 'salat_times_upgraded_from_3' ); // Seen: the settings page is open.
	}
	$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=salat_times_dismiss_upgrade' ), 'salat_times_dismiss_upgrade' );
	?>
	<div class="notice notice-warning">
		<p><strong><?php esc_html_e( 'Salat Times 4.0 is a major update.', 'salat-times' ); ?></strong>
		<?php esc_html_e( 'Your settings and manual timetable were moved over. Please check the place, calculation method and times once; they may differ by a minute or two from version 3. The old "Daily Salat Times" widget still works, and can be replaced by the new Salat Times widget or block.', 'salat-times' ); ?></p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'options-general.php?page=salat-times' ) ); ?>"><?php esc_html_e( 'Check the settings', 'salat-times' ); ?></a>
			<a class="button-link" style="margin-left:10px" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'salat-times' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'salat_times_upgraded_notice' );

/**
 * Dismiss the notice above.
 */
function salat_times_dismiss_upgrade() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'salat-times' ), 403 );
	}
	check_admin_referer( 'salat_times_dismiss_upgrade' );
	delete_option( 'salat_times_upgraded_from_3' );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}
add_action( 'admin_post_salat_times_dismiss_upgrade', 'salat_times_dismiss_upgrade' );

/**
 * Styles and scripts for the settings page and the dashboard.
 *
 * @param string $hook Current admin page.
 */
function salat_times_admin_assets( $hook ) {
	$settings_page = isset( $GLOBALS['salat_times_page_hook'] ) && $hook === $GLOBALS['salat_times_page_hook'];
	if ( ! $settings_page && 'index.php' !== $hook ) {
		return;
	}
	Salat_Times::instance()->enqueue_front( true );
	wp_enqueue_style( 'salat-times-admin', SALAT_TIMES_URL . 'assets/css/admin.css', array( 'salat-times' ), SALAT_TIMES_VERSION );
	if ( $settings_page ) {
		wp_enqueue_script( 'salat-times-admin', SALAT_TIMES_URL . 'assets/js/admin.js', array( 'wp-api-fetch' ), SALAT_TIMES_VERSION, true );
		wp_add_inline_script(
			'salat-times-admin',
			'var salatTimesAdmin = ' . wp_json_encode(
				array(
					'locating'    => __( 'Finding your location…', 'salat-times' ),
					'located'     => __( 'Location filled in. Check the place name, then save.', 'salat-times' ),
					'denied'      => __( 'The browser did not share a location. Allow it in the address bar, or enter the coordinates yourself.', 'salat-times' ),
					'unsupported' => __( 'This browser cannot share a location. Enter the coordinates yourself.', 'salat-times' ),
					'searching'   => __( 'Searching…', 'salat-times' ),
					'noResults'   => __( 'No places found. Try a shorter name, or add the country.', 'salat-times' ),
					'searchError' => __( 'The place search is not available right now. Click the map instead.', 'salat-times' ),
					'mapError'    => __( 'The map could not be loaded. Enter the coordinates yourself.', 'salat-times' ),
					/* translators: %s: place name */
					'picked'      => __( 'Place set: %s. Check the name and timezone, then save.', 'salat-times' ),
					'noMatch'     => __( 'No matching city. Use "Any place" to search the map.', 'salat-times' ),
					'cityLabel'   => __( 'City: type to search', 'salat-times' ),
					'leafletJs'   => SALAT_TIMES_URL . 'assets/vendor/leaflet/leaflet.js?ver=1.9.4',
					'leafletCss'  => SALAT_TIMES_URL . 'assets/vendor/leaflet/leaflet.css?ver=1.9.4',
					'leafletImg'  => SALAT_TIMES_URL . 'assets/vendor/leaflet/images/',
					'tiles'       => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
					'nominatim'   => 'https://nominatim.openstreetmap.org/',
					'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>',
				)
			) . ';',
			'before'
		);
	}
}
add_action( 'admin_enqueue_scripts', 'salat_times_admin_assets' );

/**
 * Dashboard widget: today's times.
 */
function salat_times_add_dashboard_widget() {
	wp_add_dashboard_widget( 'salat_times_dashboard', __( 'Salat Times', 'salat-times' ), 'salat_times_render_dashboard_widget' );
}
add_action( 'wp_dashboard_setup', 'salat_times_add_dashboard_widget' );

/**
 * Dashboard widget content.
 */
function salat_times_render_dashboard_widget() {
	echo '<div class="salat-times-dash">';
	echo Salat_Times::instance()->render_times( array( 'layout' => 'table' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<p class="salat-times-dash__footer"><a href="%s">%s</a></p>', esc_url( admin_url( 'options-general.php?page=salat-times' ) ), esc_html__( 'Salat Times settings', 'salat-times' ) );
	}
	echo '</div>';
}

/**
 * Upload or clear the manual timetable (admin-post.php).
 */
function salat_times_handle_manual() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'salat-times' ), 403 );
	}
	check_admin_referer( 'salat_times_manual' );

	$action = isset( $_POST['salat_times_action'] ) ? sanitize_key( wp_unslash( $_POST['salat_times_action'] ) ) : 'upload';
	$args   = array(
		'page' => 'salat-times',
		'tab'  => 'manual',
	);

	if ( 'clear' === $action ) {
		delete_option( Salat_Times::MANUAL_OPTION );
		$args['st_notice'] = 'cleared';
	} else {
		$result = salat_times_read_upload();
		if ( is_wp_error( $result ) ) {
			$errors = array( $result->get_error_message() );
		} else {
			$parsed = Salat_Times::parse_manual_rows( $result );
			$errors = $parsed['errors'];
			if ( ! $errors && ! $parsed['rows'] ) {
				$errors = array( __( 'No dates with times were found in the file.', 'salat-times' ) );
			}
		}
		if ( $errors ) {
			set_transient(
				'salat_times_manual_errors_' . get_current_user_id(),
				array(
					'errors' => array_slice( $errors, 0, 20 ),
					'count'  => count( $errors ),
				),
				10 * MINUTE_IN_SECONDS
			);
			$args['st_notice'] = 'errors';
		} else {
			update_option( Salat_Times::MANUAL_OPTION, $parsed['rows'], false );
			$args['st_notice'] = 'saved';
			$args['st_count']  = count( $parsed['rows'] );
		}
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_salat_times_manual', 'salat_times_handle_manual' );

/**
 * Rows from the uploaded file. The file is read where PHP put it, then left for PHP to delete.
 *
 * @return array[]|WP_Error
 */
function salat_times_read_upload() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked by the caller.
	$file = isset( $_FILES['salat_times_file'] ) && is_array( $_FILES['salat_times_file'] ) ? $_FILES['salat_times_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
	// phpcs:enable
	if ( ! $file || ! isset( $file['error'], $file['tmp_name'], $file['name'] ) || is_array( $file['error'] ) ) {
		return new WP_Error( 'no_file', __( 'Choose a file to upload.', 'salat-times' ) );
	}
	if ( UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
		return new WP_Error( 'no_file', __( 'Choose a file to upload.', 'salat-times' ) );
	}
	if ( in_array( (int) $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
		return new WP_Error( 'too_big', __( 'The file is too large.', 'salat-times' ) );
	}
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'upload', __( 'The upload did not finish. Please try again.', 'salat-times' ) );
	}
	return Salat_Times_Import::read( $file['tmp_name'], sanitize_file_name( wp_unslash( $file['name'] ) ) );
}

/**
 * Download the timetable, or a template of calculated times, as CSV.
 */
function salat_times_handle_download() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to download this.', 'salat-times' ), 403 );
	}
	check_admin_referer( 'salat_times_download' );
	$type = isset( $_GET['type'] ) && 'template' === $_GET['type'] ? 'template' : 'current';
	$rows = 'template' === $type ? salat_times_calculated_year() : Salat_Times::instance()->manual_timetable();
	$name = 'template' === $type ? 'salat-times-template.csv' : 'salat-times-timetable.csv';

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- download stream.
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- BOM so Excel reads UTF-8.
	foreach ( Salat_Times::manual_to_rows( $rows ) as $line ) {
		fputcsv( $out, $line, ',', '"', '' );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_post_salat_times_download', 'salat_times_handle_download' );

/**
 * Settings page.
 */
function salat_times_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab choice only.
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$tabs = array(
		'settings' => __( 'Settings', 'salat-times' ),
		'wording'  => __( 'Wording', 'salat-times' ),
		'manual'   => __( 'Manual timetable', 'salat-times' ),
	);
	$tab  = isset( $tabs[ $tab ] ) ? $tab : 'settings';
	?>
	<div class="wrap salat-times-settings">
		<h1><?php esc_html_e( 'Salat Times', 'salat-times' ); ?></h1>
		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Secondary menu', 'salat-times' ); ?>">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=salat-times' . ( 'settings' === $key ? '' : '&tab=' . $key ) ) ); ?>" class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="salat-times-layout">
			<div class="salat-times-main">
				<?php
				if ( 'manual' === $tab ) {
					salat_times_render_manual_tab();
				} elseif ( 'wording' === $tab ) {
					salat_times_render_wording_tab();
				} else {
					salat_times_render_settings_tab();
				}
				?>
			</div>
			<?php salat_times_render_sidebar(); ?>
		</div>
	</div>
	<?php
}

/**
 * Settings tab.
 */
function salat_times_render_settings_tab() {
	$plugin   = Salat_Times::instance();
	$options  = $plugin->get_options();
	$name     = Salat_Times::OPTION;
	$presets  = salat_times_language_presets();
	$preset   = $presets[ $options['language'] ] ?? $presets['en'];
	$methods  = Salat_Times_Calculator::methods();
	$manual   = $plugin->manual_timetable();
	$site_tz  = wp_timezone_string();
	$field    = function ( $key ) use ( $name ) {
		return esc_attr( $name . $key );
	};

	// Timezone list from WordPress, with "same as the site" as the empty choice.
	$timezones = wp_timezone_choice( $options['timezone'], get_user_locale() );
	/* translators: %s: the site's timezone, e.g. Asia/Dhaka */
	$site_choice = sprintf( __( 'Same as the site (%s)', 'salat-times' ), $site_tz );
	if ( '' === $options['timezone'] ) {
		$timezones = preg_replace( '/<option selected="selected" value="">[^<]*<\/option>/', '<option selected="selected" value="">' . esc_html( $site_choice ) . '</option>', $timezones, 1 );
	} else {
		$timezones = '<option value="">' . esc_html( $site_choice ) . '</option>' . $timezones;
	}

	if ( 'manual' === $options['timetable'] && ! $manual ) {
		printf(
			'<div class="notice notice-warning inline"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'The manual timetable is empty, so calculated times are shown.', 'salat-times' ),
			esc_url( admin_url( 'options-general.php?page=salat-times&tab=manual' ) ),
			esc_html__( 'Add your timetable', 'salat-times' )
		);
	}
	?>
	<form method="post" action="options.php" id="salat-times-form">
		<?php settings_fields( 'salat_times' ); ?>
		<input type="hidden" name="<?php echo $field( '[_section]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="settings">

		<h2 class="title"><?php esc_html_e( 'Prayer times', 'salat-times' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Times come from', 'salat-times' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Times come from', 'salat-times' ); ?></legend>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[timetable]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="auto" <?php checked( $options['timetable'], 'auto' ); ?>> <?php esc_html_e( 'Calculation for a place', 'salat-times' ); ?></label>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[timetable]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="manual" <?php checked( $options['timetable'], 'manual' ); ?>>
							<?php
							printf(
								/* translators: %d: number of days in the manual timetable */
								esc_html( _n( 'My mosque\'s timetable (%d day entered)', 'My mosque\'s timetable (%d days entered)', count( $manual ), 'salat-times' ) ),
								count( $manual )
							);
							?>
						</label>
						<p class="description" data-st-show="timetable=manual"><?php esc_html_e( 'Days your timetable does not cover are calculated with the place and calculation settings you chose last.', 'salat-times' ); ?> <a href="<?php echo esc_url( admin_url( 'options-general.php?page=salat-times&tab=manual' ) ); ?>"><?php esc_html_e( 'Edit the timetable', 'salat-times' ); ?></a></p>
					</fieldset>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Location', 'salat-times' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr data-st-show="timetable=auto">
				<th scope="row"><?php esc_html_e( 'Place', 'salat-times' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Place', 'salat-times' ); ?></legend>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[location_mode]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>" value="city" <?php checked( $options['location_mode'], 'city' ); ?>> <?php esc_html_e( 'A city from the list', 'salat-times' ); ?></label>
						<div class="st-indent" data-st-show="location_mode=city">
							<label for="st-city" class="screen-reader-text"><?php esc_html_e( 'City', 'salat-times' ); ?></label>
							<select id="st-city" name="<?php echo $field( '[city]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
								<?php foreach ( salat_times_cities() as $region => $cities ) : ?>
									<optgroup label="<?php echo esc_attr( $region ); ?>">
										<?php foreach ( $cities as $slug => $city ) : ?>
											<option value="<?php echo esc_attr( $slug ); ?>" data-lat="<?php echo esc_attr( $city[1] ); ?>" data-lng="<?php echo esc_attr( $city[2] ); ?>" <?php selected( $options['city'], $slug ); ?>><?php echo esc_html( $city[0] ); ?></option>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
						</div>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[location_mode]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="custom" <?php checked( $options['location_mode'], 'custom' ); ?>> <?php esc_html_e( 'Any place: map, search or coordinates', 'salat-times' ); ?></label>
						<div class="st-indent" data-st-show="location_mode=custom">
							<div class="st-map-panel" id="st-map-panel" hidden>
								<div class="st-map-search" role="search">
									<label for="st-map-query" class="screen-reader-text"><?php esc_html_e( 'Search for a place', 'salat-times' ); ?></label>
									<input type="search" id="st-map-query" class="regular-text" placeholder="<?php esc_attr_e( 'Town, mosque or address', 'salat-times' ); ?>" autocomplete="off">
									<button type="button" class="button" id="st-map-search"><?php esc_html_e( 'Search', 'salat-times' ); ?></button>
								</div>
								<ul class="st-map-results" id="st-map-results" hidden></ul>
								<div class="st-map" id="st-map" role="application" aria-label="<?php esc_attr_e( 'Map: click to place the pin, or drag it.', 'salat-times' ); ?>"></div>
								<p class="description"><?php esc_html_e( 'Click the map or drag the pin to the exact place, e.g. your mosque.', 'salat-times' ); ?></p>
							</div>
							<div class="st-inline-fields">
								<label><span><?php esc_html_e( 'Latitude', 'salat-times' ); ?></span>
									<input type="number" id="st-latitude" name="<?php echo $field( '[latitude]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['latitude'] ); ?>" step="any" min="-90" max="90" class="small-text st-coord"></label>
								<label><span><?php esc_html_e( 'Longitude', 'salat-times' ); ?></span>
									<input type="number" id="st-longitude" name="<?php echo $field( '[longitude]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['longitude'] ); ?>" step="any" min="-180" max="180" class="small-text st-coord"></label>
							</div>
							<p class="description"><?php esc_html_e( 'Filled in when you pick a place. North and east are positive, south and west negative.', 'salat-times' ); ?></p>
						</div>
						<p class="st-location-actions">
							<button type="button" class="button" id="st-map-open" aria-controls="st-map-panel" aria-expanded="false"><span class="dashicons dashicons-location-alt" aria-hidden="true"></span> <?php esc_html_e( 'Pick on map', 'salat-times' ); ?></button>
							<button type="button" class="button" id="st-locate"><span class="dashicons dashicons-location" aria-hidden="true"></span> <?php esc_html_e( 'Use my current location', 'salat-times' ); ?></button>
							<span id="st-locate-status" class="st-locate-status" role="status"></span>
						</p>
						<p class="description"><?php esc_html_e( 'The map and place search use OpenStreetMap and load only when you open the map. Your browser asks before sharing your location.', 'salat-times' ); ?></p>
					</fieldset>
				</td>
			</tr>
			<tr data-st-show="timetable=manual|location_mode=custom">
				<th scope="row"><label for="st-timezone"><?php esc_html_e( 'Timezone', 'salat-times' ); ?></label></th>
				<td>
					<select id="st-timezone" name="<?php echo $field( '[timezone]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<?php echo $timezones; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?>
					</select>
					<p class="description"><?php esc_html_e( 'Decides when the day changes and the countdown. Filled in when you pick a place; check it near borders. Daylight saving time is followed.', 'salat-times' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="st-location-name"><?php esc_html_e( 'Place name shown', 'salat-times' ); ?></label></th>
				<td>
					<input type="text" id="st-location-name" class="regular-text" name="<?php echo $field( '[location_name]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['location_name'] ); ?>" maxlength="100">
					<p class="description"><?php esc_html_e( 'Shown above the times. Filled in when you pick a place on the map; leave empty to show the city name (or no name, with your own timetable). Write it in any language, e.g. ঢাকা.', 'salat-times' ); ?></p>
				</td>
			</tr>
		</table>

		<div data-st-show="timetable=auto">
			<h2 class="title"><?php esc_html_e( 'Calculation', 'salat-times' ); ?></h2>
			<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="st-method"><?php esc_html_e( 'Calculation method', 'salat-times' ); ?></label></th>
				<td>
					<select id="st-method" name="<?php echo $field( '[method]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<?php foreach ( salat_times_method_names() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $options['method'], $key ); ?>><?php echo esc_html( $label . ( 'custom' === $key ? '' : salat_times_method_summary( $methods[ $key ] ?? array() ) ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Use the method of your country or local mosque. Karachi is common in Bangladesh, India and Pakistan; ISNA in North America; Muslim World League in Europe.', 'salat-times' ); ?></p>
					<div class="st-inline-fields st-custom-angles" data-st-show="method=custom">
						<label><span><?php esc_html_e( 'Fajr angle', 'salat-times' ); ?></span>
							<input type="number" name="<?php echo $field( '[custom_fajr]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['custom_fajr'] ); ?>" step="0.1" min="5" max="25" class="small-text"> °</label>
						<label><span><?php esc_html_e( 'Isha angle', 'salat-times' ); ?></span>
							<input type="number" name="<?php echo $field( '[custom_isha]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['custom_isha'] ); ?>" step="0.1" min="5" max="25" class="small-text"> °</label>
						<label><span><?php esc_html_e( 'or Isha after Maghrib', 'salat-times' ); ?></span>
							<input type="number" name="<?php echo $field( '[custom_isha_minutes]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['custom_isha_minutes'] ); ?>" step="1" min="0" max="180" class="small-text"> <?php esc_html_e( 'min (0 = use the angle)', 'salat-times' ); ?></label>
					</div>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Asr', 'salat-times' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Asr', 'salat-times' ); ?></legend>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[asr]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="standard" <?php checked( $options['asr'], 'standard' ); ?>> <?php esc_html_e( "Standard: Shafi'i, Maliki, Hanbali (shadow = object)", 'salat-times' ); ?></label>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[asr]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="hanafi" <?php checked( $options['asr'], 'hanafi' ); ?>> <?php esc_html_e( 'Hanafi (shadow = twice the object)', 'salat-times' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="st-high-lats"><?php esc_html_e( 'High latitudes', 'salat-times' ); ?></label></th>
				<td>
					<select id="st-high-lats" name="<?php echo $field( '[high_lats]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<option value="angle" <?php selected( $options['high_lats'], 'angle' ); ?>><?php esc_html_e( 'Angle-based (recommended)', 'salat-times' ); ?></option>
						<option value="seventh" <?php selected( $options['high_lats'], 'seventh' ); ?>><?php esc_html_e( 'One-seventh of the night', 'salat-times' ); ?></option>
						<option value="midnight" <?php selected( $options['high_lats'], 'midnight' ); ?>><?php esc_html_e( 'Middle of the night', 'salat-times' ); ?></option>
						<option value="none" <?php selected( $options['high_lats'], 'none' ); ?>><?php esc_html_e( 'None', 'salat-times' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Far north or south, the sky may not get dark enough in summer for Fajr and Isha. This rule sets them then. It changes nothing elsewhere.', 'salat-times' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Adjust by minutes', 'salat-times' ); ?></th>
				<td>
					<div class="st-adjust-grid">
						<?php foreach ( Salat_Times::ADJUSTABLE as $key ) : ?>
							<label><span><?php echo esc_html( $preset['prayers'][ $key ] ); ?></span>
								<input type="number" name="<?php echo $field( '[adjust][' . $key . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo (int) ( $options['adjust'][ $key ] ?? 0 ); ?>" step="1" min="-60" max="60" class="small-text"></label>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Add or take away minutes to match your local mosque, e.g. 2 or -1.', 'salat-times' ); ?></p>
				</td>
			</tr>
			</table>
		</div>


		<h2 class="title"><?php esc_html_e( "Jama'ah", 'salat-times' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( "Jama'ah times", 'salat-times' ); ?></th>
				<td>
					<input type="hidden" name="<?php echo $field( '[jamaah]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="0">
					<label><input type="checkbox" name="<?php echo $field( '[jamaah]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="1" <?php checked( $options['jamaah'], '1' ); ?>> <?php esc_html_e( "Show a Jama'ah (congregation) column", 'salat-times' ); ?></label>
					<div class="st-jamaah" data-st-show="jamaah=1">
						<?php foreach ( Salat_Times::JAMAAH_PRAYERS as $key ) : ?>
							<?php $rule = $options['jamaah_rules'][ $key ] ?? array( 'mode' => 'off', 'value' => '' ); ?>
							<div class="st-jamaah-row">
								<span class="st-jamaah-name"><?php echo esc_html( $preset['prayers'][ $key ] ); ?></span>
								<select name="<?php echo $field( '[jamaah_rules][' . $key . '][mode]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" aria-label="<?php echo esc_attr( $preset['prayers'][ $key ] ); ?>" class="st-jamaah-mode">
									<option value="off" <?php selected( $rule['mode'], 'off' ); ?>><?php esc_html_e( 'None', 'salat-times' ); ?></option>
									<option value="after" <?php selected( $rule['mode'], 'after' ); ?>><?php esc_html_e( 'Minutes after it begins', 'salat-times' ); ?></option>
									<option value="fixed" <?php selected( $rule['mode'], 'fixed' ); ?>><?php esc_html_e( 'At a fixed time', 'salat-times' ); ?></option>
								</select>
								<input type="text" name="<?php echo $field( '[jamaah_rules][' . $key . '][value]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $rule['value'] ); ?>" class="small-text st-jamaah-value" placeholder="15 / 13:30" aria-label="<?php /* translators: %s: prayer name */ echo esc_attr( sprintf( __( '%s: minutes or time', 'salat-times' ), $preset['prayers'][ $key ] ) ); ?>">
							</div>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Fixed times are 24-hour, e.g. 13:30. A manual timetable with Jama\'ah columns is used first.', 'salat-times' ); ?></p>
					</div>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="st-jumuah"><?php esc_html_e( "Jumu'ah", 'salat-times' ); ?></label></th>
				<td>
					<input type="text" id="st-jumuah" class="regular-text" name="<?php echo $field( '[jumuah]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $options['jumuah'] ); ?>" placeholder="13:15, 14:00">
					<p class="description"><?php esc_html_e( "Friday prayer times, 24-hour, separated by commas. On Fridays they are shown in place of Dhuhr's Jama'ah. Leave empty to hide.", 'salat-times' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="title"><?php esc_html_e( 'Display', 'salat-times' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="st-language"><?php esc_html_e( 'Language', 'salat-times' ); ?></label></th>
				<td>
					<select id="st-language" name="<?php echo $field( '[language]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<?php foreach ( $presets as $code => $language ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $options['language'], $code ); ?>><?php echo esc_html( $language['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Time format', 'salat-times' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Time format', 'salat-times' ); ?></legend>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[time_format]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="12" <?php checked( $options['time_format'], '12' ); ?>> 5:45 PM</label>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[time_format]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="12ns" <?php checked( $options['time_format'], '12ns' ); ?>> 5:45</label>
						<label class="st-choice"><input type="radio" name="<?php echo $field( '[time_format]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="24" <?php checked( $options['time_format'], '24' ); ?>> 17:45</label>
						<input type="hidden" name="<?php echo $field( '[periods]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="0">
						<label class="st-choice"><input type="checkbox" name="<?php echo $field( '[periods]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="1" <?php checked( $options['periods'], '1' ); ?>> <?php esc_html_e( 'Bangla: time-of-day words instead of AM/PM (ভোর ৫:০৮, বিকাল ৩:৩৫)', 'salat-times' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Show', 'salat-times' ); ?></th>
				<td>
					<fieldset class="st-checks">
						<legend class="screen-reader-text"><?php esc_html_e( 'Show', 'salat-times' ); ?></legend>
						<?php
						$checks = array(
							'show_date'     => __( "Today's date", 'salat-times' ),
							'show_hijri'    => __( 'Hijri date', 'salat-times' ),
							'show_next'     => __( 'Next prayer, with a countdown', 'salat-times' ),
							'show_sunrise'  => __( 'Sunrise', 'salat-times' ),
							'show_imsak'    => __( 'Imsak (10 minutes before Fajr)', 'salat-times' ),
							'show_midnight' => __( 'Midnight (end of Isha)', 'salat-times' ),
						);
						foreach ( $checks as $key => $label ) :
							?>
							<input type="hidden" name="<?php echo $field( '[' . $key . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="0">
							<label class="st-choice"><input type="checkbox" name="<?php echo $field( '[' . $key . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="1" <?php checked( $options[ $key ], '1' ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr data-st-show="show_hijri=1">
				<th scope="row"><label for="st-hijri-adjust"><?php esc_html_e( 'Hijri date', 'salat-times' ); ?></label></th>
				<td>
					<select id="st-hijri-adjust" name="<?php echo $field( '[hijri_adjust]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<?php for ( $i = -2; $i <= 2; $i++ ) : ?>
							<option value="<?php echo (int) $i; ?>" <?php selected( (int) $options['hijri_adjust'], $i ); ?>>
								<?php
								if ( 0 === $i ) {
									esc_html_e( 'Umm al-Qura, no adjustment', 'salat-times' );
								} else {
									/* translators: %s: number of days, e.g. -1 or +1 */
									echo esc_html( sprintf( _n( '%s day', '%s days', abs( $i ), 'salat-times' ), ( $i > 0 ? '+' : '−' ) . abs( $i ) ) );
								}
								?>
							</option>
						<?php endfor; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Where months start after a local moon sighting, the date is often a day behind: choose −1 day.', 'salat-times' ); ?></p>
					<input type="hidden" name="<?php echo $field( '[hijri_maghrib]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="0">
					<label><input type="checkbox" name="<?php echo $field( '[hijri_maghrib]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="1" <?php checked( $options['hijri_maghrib'], '1' ); ?>> <?php esc_html_e( 'Start the new Hijri date at Maghrib', 'salat-times' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Layout', 'salat-times' ); ?></th>
				<td>
					<fieldset class="st-layouts">
						<legend class="screen-reader-text"><?php esc_html_e( 'Layout', 'salat-times' ); ?></legend>
						<?php foreach ( salat_times_layout_names() as $key => $label ) : ?>
							<label class="st-choice"><input type="radio" name="<?php echo $field( '[layout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $options['layout'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Colours', 'salat-times' ); ?></th>
				<td>
					<fieldset class="st-schemes">
						<legend class="screen-reader-text"><?php esc_html_e( 'Colours', 'salat-times' ); ?></legend>
						<?php foreach ( salat_times_scheme_names() as $key => $label ) : ?>
							<label class="st-scheme salat-times--<?php echo esc_attr( $key ); ?>">
								<input type="radio" name="<?php echo $field( '[scheme]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $options['scheme'], $key ); ?>>
								<span class="st-swatch" aria-hidden="true"></span>
								<span><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description"><?php esc_html_e( "\"Theme's colours\" uses your theme's text and link colours.", 'salat-times' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
	<?php
}

/**
 * Wording tab: prayer names and headings.
 */
function salat_times_render_wording_tab() {
	$plugin   = Salat_Times::instance();
	$options  = $plugin->get_options();
	$name     = Salat_Times::OPTION;
	$presets  = salat_times_language_presets();
	$preset   = $presets[ $options['language'] ] ?? $presets['en'];
	$groups   = array(
		__( 'Prayer names', 'salat-times' ) => array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha', 'jumuah', 'imsak', 'midnight' ),
		__( 'Table headings', 'salat-times' ) => array( 'prayer', 'begins', 'jamaah' ),
	);
	?>
	<form method="post" action="options.php" id="salat-times-form">
		<?php settings_fields( 'salat_times' ); ?>
		<input type="hidden" name="<?php echo esc_attr( $name . '[_section]' ); ?>" value="wording">
		<h2 class="title"><?php esc_html_e( 'Your own wording', 'salat-times' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: 1: language name, e.g. English; 2: link to the Settings tab */
				esc_html__( 'Change prayer names and headings for %1$s, the language chosen on the %2$s tab. For example, write Zuhr instead of Dhuhr. Leave a box empty to keep the word shown in it.', 'salat-times' ),
				'<strong>' . esc_html( $preset['name'] ) . '</strong>',
				'<a href="' . esc_url( admin_url( 'options-general.php?page=salat-times' ) ) . '">' . esc_html__( 'Settings', 'salat-times' ) . '</a>'
			);
			?>
		</p>
		<?php foreach ( $groups as $heading => $keys ) : ?>
			<h3><?php echo esc_html( $heading ); ?></h3>
			<div class="st-label-grid">
				<?php foreach ( $keys as $key ) : ?>
					<?php $placeholder = $preset['prayers'][ $key ] ?? $preset['headings'][ $key ]; ?>
					<label class="st-label-field">
						<span><?php echo esc_html( salat_times_label_name( $key ) ); ?></span>
						<input type="text" class="st-custom" data-default="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name . '[labels][' . $key . ']' ); ?>" value="<?php echo esc_attr( $options['labels'][ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" maxlength="40" <?php echo ! empty( $preset['rtl'] ) ? 'dir="rtl"' : ''; ?>>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		<?php submit_button(); ?>
	</form>
	<?php
}

/**
 * Short description of a method's angles, for the method list.
 *
 * @param array $method Method parameters.
 * @return string
 */
function salat_times_method_summary( array $method ) {
	if ( ! isset( $method['fajr'] ) ) {
		return '';
	}
	$isha = isset( $method['isha_minutes'] )
		/* translators: %d: minutes */
		? sprintf( __( 'Isha %d min', 'salat-times' ), $method['isha_minutes'] )
		/* translators: %s: angle in degrees */
		: sprintf( __( 'Isha %s°', 'salat-times' ), $method['isha'] );
	/* translators: %s: angle in degrees */
	return ' (' . sprintf( __( 'Fajr %s°', 'salat-times' ), $method['fajr'] ) . ', ' . $isha . ')';
}

/**
 * English name of a wording key, for the "Your own wording" boxes.
 *
 * @param string $key Key.
 * @return string
 */
function salat_times_label_name( $key ) {
	$names = array(
		'fajr'     => __( 'Fajr', 'salat-times' ),
		'sunrise'  => __( 'Sunrise', 'salat-times' ),
		'dhuhr'    => __( 'Dhuhr', 'salat-times' ),
		'asr'      => __( 'Asr', 'salat-times' ),
		'maghrib'  => __( 'Maghrib', 'salat-times' ),
		'isha'     => __( 'Isha', 'salat-times' ),
		'jumuah'   => __( "Jumu'ah", 'salat-times' ),
		'imsak'    => __( 'Imsak', 'salat-times' ),
		'midnight' => __( 'Midnight', 'salat-times' ),
		'prayer'   => __( 'Prayer', 'salat-times' ),
		'begins'   => __( 'Begins', 'salat-times' ),
		'jamaah'   => __( "Jama'ah", 'salat-times' ),
	);
	return $names[ $key ] ?? $key;
}

/**
 * Manual timetable tab.
 */
function salat_times_render_manual_tab() {
	$plugin = Salat_Times::instance();
	$rows   = $plugin->manual_timetable();
	$lang   = $plugin->language();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- notices after a redirect.
	$notice = isset( $_GET['st_notice'] ) ? sanitize_key( wp_unslash( $_GET['st_notice'] ) ) : '';
	$count  = isset( $_GET['st_count'] ) ? absint( $_GET['st_count'] ) : 0;
	// phpcs:enable
	$errors = get_transient( 'salat_times_manual_errors_' . get_current_user_id() );

	if ( 'errors' === $notice && is_array( $errors ) ) {
		delete_transient( 'salat_times_manual_errors_' . get_current_user_id() );
		echo '<div class="notice notice-error inline"><p><strong>';
		if ( $errors['count'] > 1 ) {
			/* translators: %d: number of problems */
			echo esc_html( sprintf( __( 'Nothing was saved: %d rows need fixing.', 'salat-times' ), $errors['count'] ) );
		} else {
			esc_html_e( 'Nothing was saved.', 'salat-times' );
		}
		echo '</strong></p><ul class="st-errors">';
		foreach ( $errors['errors'] as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	} elseif ( 'saved' === $notice ) {
		/* translators: %d: number of days */
		echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( 'Timetable saved: %d day.', 'Timetable saved: %d days.', $count, 'salat-times' ), $count ) ) . '</p></div>';
	} elseif ( 'cleared' === $notice ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Timetable cleared.', 'salat-times' ) . '</p></div>';
	}

	if ( $rows && 'manual' !== $plugin->get_options()['timetable'] ) {
		printf(
			'<div class="notice notice-info inline"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'This timetable is saved but not used: the Settings tab says to calculate times.', 'salat-times' ),
			esc_url( admin_url( 'options-general.php?page=salat-times' ) ),
			esc_html__( 'Change it', 'salat-times' )
		);
	}

	$download = function ( $type ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=salat_times_download&type=' . $type ), 'salat_times_download' );
	};
	?>
	<h2 class="title"><?php esc_html_e( "Your mosque's timetable", 'salat-times' ); ?></h2>
	<p><?php esc_html_e( 'Upload a spreadsheet with one row per day. The same table is used every year; 29 February uses 28 February if it is missing.', 'salat-times' ); ?></p>

	<ol class="st-steps">
		<li>
			<?php esc_html_e( 'Download the template. It has this year\'s calculated times, ready to change.', 'salat-times' ); ?><br>
			<a class="button" href="<?php echo esc_url( $download( 'template' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download template (CSV)', 'salat-times' ); ?></a>
		</li>
		<li><?php esc_html_e( 'Open it in Excel, Google Sheets or LibreOffice and enter your mosque\'s times. Leave a Jama\'ah cell empty if there is none.', 'salat-times' ); ?></li>
		<li>
			<?php esc_html_e( 'Save it as CSV or Excel Workbook (.xlsx) and upload it here.', 'salat-times' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="st-upload">
				<input type="hidden" name="action" value="salat_times_manual">
				<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo (int) Salat_Times_Import::MAX_BYTES; ?>">
				<?php wp_nonce_field( 'salat_times_manual' ); ?>
				<label for="st-file" class="screen-reader-text"><?php esc_html_e( 'Timetable file', 'salat-times' ); ?></label>
				<input type="file" id="st-file" name="salat_times_file" accept=".csv,.xlsx,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
				<button type="submit" name="salat_times_action" value="upload" class="button button-primary"><?php esc_html_e( 'Upload timetable', 'salat-times' ); ?></button>
				<p class="description"><?php esc_html_e( 'Uploading replaces the saved timetable. If a row has a problem, nothing is saved and the rows to fix are listed.', 'salat-times' ); ?></p>
			</form>
		</li>
	</ol>

	<details class="st-format">
		<summary><?php esc_html_e( 'Columns and formats', 'salat-times' ); ?></summary>
		<table class="widefat striped">
			<tbody>
				<tr><td><?php esc_html_e( 'Columns', 'salat-times' ); ?></td><td><?php esc_html_e( "Date, Fajr, Dhuhr, Asr, Maghrib, Isha; then (optional) the five Jama'ah times; then (optional) Sunrise.", 'salat-times' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Dates', 'salat-times' ); ?></td><td><code>01-31</code> <code>31/01/2027</code> <code>2027-01-31</code> <code>Jan 31</code> <code>31-Jan</code> <?php esc_html_e( '(the year is ignored)', 'salat-times' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Times', 'salat-times' ); ?></td><td><code>17:38</code> <code>5:38 PM</code> <code>17:38:00</code> <?php esc_html_e( 'or Excel time cells', 'salat-times' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Other', 'salat-times' ); ?></td><td><?php esc_html_e( 'A heading row is skipped. Comma, semicolon or tab separated CSV files work, and so do files saved by version 3 of this plugin. Only the first sheet of an Excel file is read.', 'salat-times' ); ?></td></tr>
			</tbody>
		</table>
	</details>

	<h2 class="title"><?php esc_html_e( 'Saved timetable', 'salat-times' ); ?></h2>
	<?php if ( ! $rows ) : ?>
		<p><?php esc_html_e( 'No timetable is saved yet.', 'salat-times' ); ?></p>
	<?php else : ?>
		<?php
		$has_jamaah  = (bool) array_filter( $rows, function ( $row ) { return isset( $row['j_fajr'] ) || isset( $row['j_dhuhr'] ) || isset( $row['j_asr'] ) || isset( $row['j_maghrib'] ) || isset( $row['j_isha'] ); } ); // phpcs:ignore Generic.Functions.OpeningFunctionBraceKernighanRitchie,Squiz.Functions.MultiLineFunctionDeclaration
		$has_sunrise = (bool) array_filter( array_column( $rows, 'sunrise' ), 'is_int' );
		$columns     = array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' );
		?>
		<p class="st-saved-summary">
			<?php
			/* translators: %d: number of days */
			echo esc_html( sprintf( _n( '%d day', '%d days', count( $rows ), 'salat-times' ), count( $rows ) ) );
			echo $has_jamaah ? ' · ' . esc_html__( "with Jama'ah times", 'salat-times' ) : '';
			echo $has_sunrise ? ' · ' . esc_html__( 'with Sunrise', 'salat-times' ) : '';
			if ( count( $rows ) < 365 ) {
				echo ' · ' . esc_html__( 'missing days are calculated', 'salat-times' );
			}
			?>
		</p>
		<div class="st-saved-scroll">
			<table class="widefat striped st-saved">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Date', 'salat-times' ); ?></th>
						<?php if ( $has_sunrise ) : ?>
							<th scope="col"><?php echo esc_html( $lang['prayers']['sunrise'] ); ?></th>
						<?php endif; ?>
						<?php foreach ( $columns as $key ) : ?>
							<th scope="col"><?php echo esc_html( $lang['prayers'][ $key ] ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $date => $row ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( Salat_Times::format_date( array( 2024, (int) substr( $date, 0, 2 ), (int) substr( $date, 3, 2 ) ), 0, 'j F', $lang ) ); ?></th>
							<?php if ( $has_sunrise ) : ?>
								<td><?php echo isset( $row['sunrise'] ) ? esc_html( Salat_Times::minutes_to_hhmm( $row['sunrise'] ) ) : '—'; ?></td>
							<?php endif; ?>
							<?php foreach ( $columns as $key ) : ?>
								<td>
									<?php echo esc_html( Salat_Times::minutes_to_hhmm( $row[ $key ] ) ); ?>
									<?php if ( isset( $row[ 'j_' . $key ] ) ) : ?>
										<span class="st-saved-jamaah"><?php echo esc_html( Salat_Times::minutes_to_hhmm( $row[ 'j_' . $key ] ) ); ?></span>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ( $has_jamaah ) : ?>
			<p class="description"><?php esc_html_e( "Jama'ah times are in grey after the begin time.", 'salat-times' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="st-saved-actions">
			<input type="hidden" name="action" value="salat_times_manual">
			<?php wp_nonce_field( 'salat_times_manual' ); ?>
			<a class="button" href="<?php echo esc_url( $download( 'current' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download this timetable (CSV)', 'salat-times' ); ?></a>
			<button type="submit" name="salat_times_action" value="clear" class="button button-link-delete" onclick="return window.confirm( this.getAttribute( 'data-confirm' ) );" data-confirm="<?php esc_attr_e( 'Delete the whole timetable?', 'salat-times' ); ?>"><?php esc_html_e( 'Clear timetable', 'salat-times' ); ?></button>
		</form>
	<?php endif; ?>
	<?php
}

/**
 * Calculated times for every day of this year, as timetable rows.
 *
 * @return array 'MM-DD' => times
 */
function salat_times_calculated_year() {
	$plugin = Salat_Times::instance();
	$year   = (int) $plugin->today()[0];
	$rows   = array();
	for ( $m = 1; $m <= 12; $m++ ) {
		$days = (int) gmdate( 't', gmmktime( 0, 0, 0, $m, 1, $year ) );
		for ( $d = 1; $d <= $days; $d++ ) {
			$day = $plugin->day( array( $year, $m, $d ) );
			$row = array();
			foreach ( array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'sunrise' ) as $name ) {
				$row[ $name ] = (int) $day['times'][ $name ];
			}
			$rows[ sprintf( '%02d-%02d', $m, $d ) ] = $row;
		}
	}
	return $rows;
}

/**
 * Sidebar: preview, usage, more plugins, credits.
 */
function salat_times_render_sidebar() {
	$plugin = Salat_Times::instance();
	?>
	<div class="salat-times-sidebar">
		<div class="postbox" id="st-preview">
			<h2 class="st-box-title"><?php esc_html_e( 'Live preview', 'salat-times' ); ?></h2>
			<div class="inside">
				<div id="st-preview-output"><?php echo $plugin->render_times(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built. ?></div>
				<p class="st-preview-notice" id="st-preview-notice" role="status"></p>
				<p class="description"><?php esc_html_e( 'Updates as you change the settings. Click "Save Changes" to use them on your site.', 'salat-times' ); ?></p>
			</div>
		</div>

		<div class="postbox">
			<h2 class="st-box-title"><?php esc_html_e( 'How to use', 'salat-times' ); ?></h2>
			<div class="inside">
				<p><strong><?php esc_html_e( 'Blocks', 'salat-times' ); ?>:</strong> <?php esc_html_e( '"Prayer Times" and "Monthly Prayer Timetable".', 'salat-times' ); ?></p>
				<p><strong><?php esc_html_e( 'Widget', 'salat-times' ); ?>:</strong> <?php esc_html_e( 'Appearance > Widgets, add "Salat Times" (or the blocks).', 'salat-times' ); ?></p>
				<p><strong><?php esc_html_e( 'Shortcodes', 'salat-times' ); ?>:</strong></p>
				<ul class="st-shortcodes">
					<li><code>[salat_times]</code></li>
					<li><code>[salat_times layout="card" lang="bn"]</code></li>
					<li><code>[salat_times layout="bar" scheme="theme"]</code></li>
					<li><code>[salat_timetable]</code></li>
					<li><code>[salat_timetable month="2027-02" nav="no"]</code></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Layouts: table, card, bar. Languages: en, ar, bn, ur, id, ms, tr. The old [daily_salat_times] shortcode still works.', 'salat-times' ); ?></p>
			</div>
		</div>

		<div class="postbox">
			<h2 class="st-box-title"><?php esc_html_e( 'More plugins by the author', 'salat-times' ); ?></h2>
			<div class="inside">
				<ul class="st-more-plugins">
					<?php
					// Static list: nothing is fetched from external sites.
					$salat_times_plugins = array(
						array(
							'name'        => 'Hijri Calendar',
							'slug'        => 'hijri-calendar',
							'description' => __( "Today's Hijri date and a monthly Hijri calendar (Umm al-Qura).", 'salat-times' ),
						),
						array(
							'name'        => 'Bangla Date Display',
							'slug'        => 'bangla-date-display',
							'description' => __( 'Show Bangla, Gregorian and Hijri dates in Bangla.', 'salat-times' ),
						),
						array(
							'name'        => 'Bangla Web Fonts',
							'slug'        => 'bangla-web-fonts',
							'description' => __( 'Beautiful Bangla fonts for your site, with a live preview.', 'salat-times' ),
						),
						array(
							'name'        => 'Interactive Divisional Maps Bangladesh',
							'slug'        => 'interactive-divisional-maps-bangladesh',
							'description' => __( 'An interactive map of Bangladesh with 8 clickable divisions.', 'salat-times' ),
						),
					);
					foreach ( $salat_times_plugins as $salat_times_plugin ) :
						?>
						<li>
							<a href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $salat_times_plugin['slug'] . '/' ); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html( $salat_times_plugin['name'] ); ?></strong></a><br>
							<span class="description"><?php echo esc_html( $salat_times_plugin['description'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>

		<div class="postbox">
			<h2 class="st-box-title"><?php esc_html_e( 'Credits', 'salat-times' ); ?></h2>
			<div class="inside">
				<div class="st-credits">
					<a class="st-credits-avatar" href="https://imran.link/" target="_blank" rel="noopener noreferrer" aria-hidden="true" tabindex="-1"><span class="dashicons dashicons-admin-users"></span></a>
					<div>
						<p><?php esc_html_e( 'Built by', 'salat-times' ); ?> <a href="https://imran.link/" target="_blank" rel="noopener noreferrer">ALI IMRAN</a></p>
						<p class="st-credits-links">
							<a href="https://profiles.wordpress.org/imran2w/" target="_blank" rel="noopener noreferrer" title="WordPress.org"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span><span class="screen-reader-text">WordPress.org</span></a>
							<a href="https://github.com/imran2w" target="_blank" rel="noopener noreferrer" title="GitHub"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span><span class="screen-reader-text">GitHub</span></a>
							<a href="https://www.linkedin.com/in/imran2w/" target="_blank" rel="noopener noreferrer" title="LinkedIn"><span class="dashicons dashicons-linkedin" aria-hidden="true"></span><span class="screen-reader-text">LinkedIn</span></a>
							<a href="mailto:imran4dev@gmail.com" title="<?php esc_attr_e( 'Email', 'salat-times' ); ?>"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Email', 'salat-times' ); ?></span></a>
						</p>
						<p><a href="https://wordpress.org/support/plugin/salat-times/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support forum', 'salat-times' ); ?></a> · <a href="https://wordpress.org/support/plugin/salat-times/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'salat-times' ); ?></a></p>
					</div>
				</div>
				<p class="description st-data-credit"><?php esc_html_e( 'Calculation formulas after PrayTimes.org by Hamid Zarrabi-Zadeh. Hijri dates: Umm al-Qura calendar.', 'salat-times' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}
