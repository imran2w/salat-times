<?php
/**
 * Functions for themes and other plugins.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prayer times for a day at the location in Settings > Salat Times.
 *
 * Times are "HH:MM" (24-hour), or null where the sun does not reach the angle.
 *
 * @param string $date Date as YYYY-MM-DD; default today at the location.
 * @return array { date, fajr, sunrise, dhuhr, asr, maghrib, isha, imsak, midnight, jamaah => [ ... ], jumuah => [ ... ] }
 */
function salat_times_get( $date = '' ) {
	$plugin = Salat_Times::instance();
	$parts  = null;
	if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', (string) $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		$parts = array( (int) $m[1], (int) $m[2], (int) $m[3] );
	}
	$day    = $plugin->day( $parts );
	$format = function ( $minutes ) {
		return null === $minutes ? null : Salat_Times::minutes_to_hhmm( $minutes );
	};
	$out = array( 'date' => vsprintf( '%04d-%02d-%02d', $day['date'] ) );
	foreach ( array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha', 'imsak', 'midnight' ) as $name ) {
		$out[ $name ] = $format( $day['times'][ $name ] );
	}
	$out['jamaah'] = array_map( $format, $day['jamaah'] );
	$out['jumuah'] = array_map( $format, $day['jumuah'] );
	return $out;
}

/**
 * Layout names.
 *
 * @return string[]
 */
function salat_times_layout_names() {
	return array(
		'table' => __( 'Table', 'salat-times' ),
		'card'  => __( 'Card', 'salat-times' ),
		'bar'   => __( 'Bar (one line)', 'salat-times' ),
	);
}

/**
 * Colour scheme names.
 *
 * @return string[]
 */
function salat_times_scheme_names() {
	return array(
		'teal'   => __( 'Teal', 'salat-times' ),
		'blue'   => __( 'Blue', 'salat-times' ),
		'sky'    => __( 'Light blue', 'salat-times' ),
		'green'  => __( 'Green', 'salat-times' ),
		'orange' => __( 'Orange', 'salat-times' ),
		'gray'   => __( 'Gray', 'salat-times' ),
		'black'  => __( 'Black', 'salat-times' ),
		'theme'  => __( "Theme's colours", 'salat-times' ),
	);
}

/**
 * Calculation method names.
 *
 * @return string[]
 */
function salat_times_method_names() {
	return array(
		'mwl'       => __( 'Muslim World League', 'salat-times' ),
		'isna'      => __( 'Islamic Society of North America (ISNA)', 'salat-times' ),
		'egypt'     => __( 'Egyptian General Authority of Survey', 'salat-times' ),
		'makkah'    => __( 'Umm al-Qura University, Makkah', 'salat-times' ),
		'karachi'   => __( 'University of Islamic Sciences, Karachi', 'salat-times' ),
		'tehran'    => __( 'Institute of Geophysics, University of Tehran', 'salat-times' ),
		'jafari'    => __( "Shia Ithna-Ashari (Ja'fari), Qum", 'salat-times' ),
		'gulf'      => __( 'Gulf Region', 'salat-times' ),
		'kuwait'    => __( 'Kuwait', 'salat-times' ),
		'qatar'     => __( 'Qatar', 'salat-times' ),
		'dubai'     => __( 'Dubai (UAE)', 'salat-times' ),
		'singapore' => __( 'Singapore, Malaysia, Indonesia', 'salat-times' ),
		'turkey'    => __( 'Diyanet, Turkey', 'salat-times' ),
		'france'    => __( 'Union des Organisations Islamiques de France', 'salat-times' ),
		'russia'    => __( 'Spiritual Administration of Muslims of Russia', 'salat-times' ),
		'custom'    => __( 'Custom angles', 'salat-times' ),
	);
}

if ( ! function_exists( 'daily_salat_times' ) ) {
	/**
	 * Version 3 shortcode callback, kept for themes that call it directly.
	 *
	 * @deprecated 4.0.0 Use do_shortcode( '[salat_times]' ).
	 * @return string
	 */
	function daily_salat_times() {
		return Salat_Times::instance()->render_times();
	}
}
