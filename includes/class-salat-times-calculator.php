<?php
/**
 * Prayer time calculation.
 *
 * Standard astronomical formulas for the sun's position (as used by most
 * prayer time software): Fajr and Isha by the sun's angle below the horizon,
 * sunrise and sunset at 0.833 degrees, Asr by shadow length.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calculates prayer times for one day and place.
 */
final class Salat_Times_Calculator {

	/**
	 * Calculation methods.
	 *
	 * fajr:    angle in degrees.
	 * isha:    angle in degrees, or minutes after Maghrib when isha_minutes is set.
	 * maghrib: angle in degrees (0 = at sunset).
	 * midnight: 'standard' (sunset to sunrise) or 'jafari' (sunset to Fajr).
	 * adjust:  minutes the method itself adds to times.
	 *
	 * @return array<string, array>
	 */
	public static function methods() {
		return array(
			'mwl'       => array( 'name' => 'Muslim World League', 'fajr' => 18, 'isha' => 17 ),
			'isna'      => array( 'name' => 'Islamic Society of North America (ISNA)', 'fajr' => 15, 'isha' => 15 ),
			'egypt'     => array( 'name' => 'Egyptian General Authority of Survey', 'fajr' => 19.5, 'isha' => 17.5 ),
			'makkah'    => array( 'name' => 'Umm al-Qura University, Makkah', 'fajr' => 18.5, 'isha_minutes' => 90, 'ramadan_isha_minutes' => 120 ),
			'karachi'   => array( 'name' => 'University of Islamic Sciences, Karachi', 'fajr' => 18, 'isha' => 18 ),
			'tehran'    => array( 'name' => 'Institute of Geophysics, University of Tehran', 'fajr' => 17.7, 'isha' => 14, 'maghrib' => 4.5, 'midnight' => 'jafari' ),
			'jafari'    => array( 'name' => 'Shia Ithna Ashari (Jafari)', 'fajr' => 16, 'isha' => 14, 'maghrib' => 4, 'midnight' => 'jafari' ),
			'gulf'      => array( 'name' => 'Gulf Region', 'fajr' => 19.5, 'isha_minutes' => 90 ),
			'kuwait'    => array( 'name' => 'Kuwait', 'fajr' => 18, 'isha' => 17.5 ),
			'qatar'     => array( 'name' => 'Qatar', 'fajr' => 18, 'isha_minutes' => 90 ),
			'dubai'     => array( 'name' => 'Dubai', 'fajr' => 18.2, 'isha' => 18.2, 'adjust' => array( 'sunrise' => -3, 'dhuhr' => 3, 'asr' => 3, 'maghrib' => 3 ) ),
			'singapore' => array( 'name' => 'Singapore, Malaysia and Indonesia', 'fajr' => 20, 'isha' => 18 ),
			'turkey'    => array( 'name' => 'Diyanet, Turkey', 'fajr' => 18, 'isha' => 17, 'adjust' => array( 'sunrise' => -7, 'dhuhr' => 5, 'asr' => 4, 'maghrib' => 7 ) ),
			'france'    => array( 'name' => 'Union of Islamic Organisations of France (12°)', 'fajr' => 12, 'isha' => 12 ),
			'russia'    => array( 'name' => 'Spiritual Administration of Muslims of Russia', 'fajr' => 16, 'isha' => 15 ),
			'custom'    => array( 'name' => 'Custom angles', 'fajr' => 18, 'isha' => 17 ),
		);
	}

	/**
	 * Calculate one day's times.
	 *
	 * @param int   $year      Gregorian year.
	 * @param int   $month     Month 1-12.
	 * @param int   $day       Day.
	 * @param float $latitude  Degrees, north positive.
	 * @param float $longitude Degrees, east positive.
	 * @param float $timezone  Hours from UTC on that day.
	 * @param array $settings  method, asr (standard|hanafi), high_lats (none|midnight|seventh|angle),
	 *                         adjust (minutes per time), custom_fajr, custom_isha, custom_isha_minutes,
	 *                         ramadan (bool, for Umm al-Qura Isha).
	 * @return array<string, float|null> Local hours (e.g. 5.25 = 05:15) for imsak, fajr, sunrise,
	 *                                   dhuhr, asr, sunset, maghrib, isha, midnight. Null if the
	 *                                   time does not occur (polar day or night).
	 */
	public static function calculate( $year, $month, $day, $latitude, $longitude, $timezone, array $settings = array() ) {
		$methods = self::methods();
		$key     = isset( $settings['method'] ) && isset( $methods[ $settings['method'] ] ) ? $settings['method'] : 'mwl';
		$method  = $methods[ $key ];

		if ( 'custom' === $key ) {
			$method['fajr'] = isset( $settings['custom_fajr'] ) ? (float) $settings['custom_fajr'] : 18;
			if ( ! empty( $settings['custom_isha_minutes'] ) ) {
				$method['isha_minutes'] = (int) $settings['custom_isha_minutes'];
			} else {
				$method['isha'] = isset( $settings['custom_isha'] ) ? (float) $settings['custom_isha'] : 17;
			}
		}
		if ( ! empty( $settings['ramadan'] ) && isset( $method['ramadan_isha_minutes'] ) ) {
			$method['isha_minutes'] = $method['ramadan_isha_minutes'];
		}

		$lat        = (float) $latitude;
		$lng        = (float) $longitude;
		$asr_factor = isset( $settings['asr'] ) && 'hanafi' === $settings['asr'] ? 2 : 1;
		$high_lats  = $settings['high_lats'] ?? 'angle';
		$jdate      = self::julian( $year, $month, $day ) - $lng / ( 15 * 24 );

		// First guesses as fractions of the day, then one refinement pass.
		$t = array(
			'fajr'    => 5 / 24,
			'sunrise' => 6 / 24,
			'dhuhr'   => 12 / 24,
			'asr'     => 13 / 24,
			'sunset'  => 18 / 24,
			'maghrib' => 18 / 24,
			'isha'    => 18 / 24,
		);
		$times = array(
			'fajr'    => self::sun_angle_time( $jdate, $lat, $method['fajr'], $t['fajr'], true ),
			'sunrise' => self::sun_angle_time( $jdate, $lat, 0.833, $t['sunrise'], true ),
			'dhuhr'   => self::mid_day( $jdate, $t['dhuhr'] ),
			'asr'     => self::asr_time( $jdate, $lat, $asr_factor, $t['asr'] ),
			'sunset'  => self::sun_angle_time( $jdate, $lat, 0.833, $t['sunset'], false ),
			'maghrib' => self::sun_angle_time( $jdate, $lat, $method['maghrib'] ?? 0.833, $t['maghrib'], false ),
			'isha'    => self::sun_angle_time( $jdate, $lat, $method['isha'] ?? 18, $t['isha'], false ),
		);

		// Local time.
		foreach ( $times as $name => $value ) {
			if ( null !== $value ) {
				$times[ $name ] = $value + $timezone - $lng / 15;
			}
		}

		// High latitudes: limit Fajr and Isha to a part of the night.
		if ( 'none' !== $high_lats && null !== $times['sunrise'] && null !== $times['sunset'] ) {
			$night = self::diff( $times['sunset'], $times['sunrise'] );
			$times['fajr'] = self::adjust_high_lat( $times['fajr'], $times['sunrise'], $method['fajr'], $night, true, $high_lats );
			if ( ! isset( $method['isha_minutes'] ) ) {
				$times['isha'] = self::adjust_high_lat( $times['isha'], $times['sunset'], $method['isha'], $night, false, $high_lats );
			}
			if ( isset( $method['maghrib'] ) ) {
				$times['maghrib'] = self::adjust_high_lat( $times['maghrib'], $times['sunset'], $method['maghrib'], $night, false, $high_lats );
			}
		}

		// Times given in minutes. Imsak is 10 minutes before Fajr.
		$times['imsak'] = null === $times['fajr'] ? null : $times['fajr'] - 10 / 60;
		if ( ! isset( $method['maghrib'] ) ) {
			$times['maghrib'] = $times['sunset'];
		}
		if ( isset( $method['isha_minutes'] ) && null !== $times['maghrib'] ) {
			$times['isha'] = $times['maghrib'] + $method['isha_minutes'] / 60;
		}

		// Midnight.
		$times['midnight'] = null;
		if ( null !== $times['sunset'] ) {
			$end = ( $method['midnight'] ?? 'standard' ) === 'jafari' ? $times['fajr'] : $times['sunrise'];
			if ( null !== $end ) {
				$times['midnight'] = $times['sunset'] + self::diff( $times['sunset'], $end ) / 2;
			}
		}

		// Method minutes, then the site's own adjustments (Imsak follows Fajr).
		$times = array( 'imsak' => $times['imsak'] ) + $times;
		$adjust = array();
		foreach ( (array) ( $method['adjust'] ?? array() ) as $name => $minutes ) {
			$adjust[ $name ] = ( $adjust[ $name ] ?? 0 ) + $minutes;
		}
		foreach ( (array) ( $settings['adjust'] ?? array() ) as $name => $minutes ) {
			$adjust[ $name ] = ( $adjust[ $name ] ?? 0 ) + (int) $minutes;
		}
		foreach ( $adjust as $name => $minutes ) {
			if ( isset( $times[ $name ] ) ) {
				$times[ $name ] += $minutes / 60;
				if ( 'fajr' === $name && null !== $times['imsak'] ) {
					$times['imsak'] += $minutes / 60;
				}
			}
		}

		foreach ( $times as $name => $value ) {
			$times[ $name ] = null === $value || is_nan( $value ) ? null : self::fix_hour( $value );
		}
		return $times;
	}

	/* ---------------------------------------------------------------------
	 * Astronomy
	 * ------------------------------------------------------------------ */

	/**
	 * Julian date at 0h UT.
	 *
	 * @param int $year  Year.
	 * @param int $month Month.
	 * @param int $day   Day.
	 * @return float
	 */
	private static function julian( $year, $month, $day ) {
		if ( $month <= 2 ) {
			--$year;
			$month += 12;
		}
		$a = floor( $year / 100 );
		$b = 2 - $a + floor( $a / 4 );
		return floor( 365.25 * ( $year + 4716 ) ) + floor( 30.6001 * ( $month + 1 ) ) + $day + $b - 1524.5;
	}

	/**
	 * Sun's declination and equation of time.
	 *
	 * @param float $jd Julian date.
	 * @return float[] [ declination in degrees, equation of time in hours ]
	 */
	private static function sun_position( $jd ) {
		$d    = $jd - 2451545.0;
		$g    = self::fix_angle( 357.529 + 0.98560028 * $d );
		$q    = self::fix_angle( 280.459 + 0.98564736 * $d );
		$l    = self::fix_angle( $q + 1.915 * self::sin( $g ) + 0.020 * self::sin( 2 * $g ) );
		$e    = 23.439 - 0.00000036 * $d;
		$ra   = self::atan2( self::cos( $e ) * self::sin( $l ), self::cos( $l ) ) / 15;
		$eqt  = $q / 15 - self::fix_hour( $ra );
		$decl = self::asin( self::sin( $e ) * self::sin( $l ) );
		return array( $decl, $eqt );
	}

	/**
	 * Solar noon (UT hours, before the timezone is applied).
	 *
	 * @param float $jdate Julian date adjusted for longitude.
	 * @param float $time  Day fraction guess.
	 * @return float
	 */
	private static function mid_day( $jdate, $time ) {
		list( , $eqt ) = self::sun_position( $jdate + $time );
		return self::fix_hour( 12 - $eqt );
	}

	/**
	 * Time when the sun is at an angle below the horizon.
	 *
	 * @param float $jdate     Julian date adjusted for longitude.
	 * @param float $lat       Latitude.
	 * @param float $angle     Degrees below the horizon.
	 * @param float $time      Day fraction guess.
	 * @param bool  $morning   True before noon.
	 * @return float|null Null when the sun never reaches the angle.
	 */
	private static function sun_angle_time( $jdate, $lat, $angle, $time, $morning ) {
		list( $decl ) = self::sun_position( $jdate + $time );
		$noon         = self::mid_day( $jdate, $time );
		$cos          = ( -self::sin( $angle ) - self::sin( $decl ) * self::sin( $lat ) ) / ( self::cos( $decl ) * self::cos( $lat ) );
		if ( $cos < -1 || $cos > 1 ) {
			return null;
		}
		$t = rad2deg( acos( $cos ) ) / 15;
		return $noon + ( $morning ? -$t : $t );
	}

	/**
	 * Asr: when an object's shadow is its noon shadow plus factor times its length.
	 *
	 * @param float $jdate  Julian date adjusted for longitude.
	 * @param float $lat    Latitude.
	 * @param int   $factor 1 standard, 2 Hanafi.
	 * @param float $time   Day fraction guess.
	 * @return float|null
	 */
	private static function asr_time( $jdate, $lat, $factor, $time ) {
		list( $decl ) = self::sun_position( $jdate + $time );
		$angle        = -rad2deg( atan( 1 / ( $factor + self::tan( abs( $lat - $decl ) ) ) ) );
		return self::sun_angle_time( $jdate, $lat, $angle, $time, false );
	}

	/**
	 * Keep Fajr/Isha within a part of the night at high latitudes.
	 *
	 * @param float|null $time    Time.
	 * @param float      $base    Sunrise (for Fajr) or sunset (for Isha).
	 * @param float      $angle   The method's angle.
	 * @param float      $night   Night length in hours.
	 * @param bool       $morning True for Fajr.
	 * @param string     $rule    midnight, seventh or angle.
	 * @return float
	 */
	private static function adjust_high_lat( $time, $base, $angle, $night, $morning, $rule ) {
		switch ( $rule ) {
			case 'midnight':
				$portion = $night / 2;
				break;
			case 'seventh':
				$portion = $night / 7;
				break;
			default:
				$portion = $angle / 60 * $night;
		}
		$diff = null === $time ? INF : ( $morning ? self::diff( $time, $base ) : self::diff( $base, $time ) );
		if ( $diff > $portion ) {
			return $base + ( $morning ? -$portion : $portion );
		}
		return $time;
	}

	/* ---------------------------------------------------------------------
	 * Maths helpers (degrees)
	 * ------------------------------------------------------------------ */

	/**
	 * Hours from one time to the next, wrapping past midnight.
	 *
	 * @param float $from From.
	 * @param float $to   To.
	 * @return float
	 */
	private static function diff( $from, $to ) {
		return self::fix_hour( $to - $from );
	}

	/**
	 * Wrap to 0-360.
	 *
	 * @param float $a Angle.
	 * @return float
	 */
	private static function fix_angle( $a ) {
		$a -= 360 * floor( $a / 360 );
		return $a < 0 ? $a + 360 : $a;
	}

	/**
	 * Wrap to 0-24.
	 *
	 * @param float $h Hours.
	 * @return float
	 */
	private static function fix_hour( $h ) {
		$h -= 24 * floor( $h / 24 );
		return $h < 0 ? $h + 24 : $h;
	}

	/**
	 * Sine of degrees.
	 *
	 * @param float $d Degrees.
	 * @return float
	 */
	private static function sin( $d ) {
		return sin( deg2rad( $d ) );
	}

	/**
	 * Cosine of degrees.
	 *
	 * @param float $d Degrees.
	 * @return float
	 */
	private static function cos( $d ) {
		return cos( deg2rad( $d ) );
	}

	/**
	 * Tangent of degrees.
	 *
	 * @param float $d Degrees.
	 * @return float
	 */
	private static function tan( $d ) {
		return tan( deg2rad( $d ) );
	}

	/**
	 * Arcsine in degrees.
	 *
	 * @param float $x Value.
	 * @return float
	 */
	private static function asin( $x ) {
		return rad2deg( asin( $x ) );
	}

	/**
	 * Two-argument arctangent in degrees.
	 *
	 * @param float $y Y.
	 * @param float $x X.
	 * @return float
	 */
	private static function atan2( $y, $x ) {
		return rad2deg( atan2( $y, $x ) );
	}
}
