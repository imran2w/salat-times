<?php
/**
 * Main plugin class: settings, daily times, output, shortcodes, blocks and REST routes.
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

/**
 * Salat Times plugin.
 */
final class Salat_Times {

	/** Option names. */
	const OPTION        = 'salat_times';
	const MANUAL_OPTION = 'salat_times_manual';

	/** REST namespace. */
	const REST_NAMESPACE = 'salat-times/v1';

	/** Prayers that can have a Jama'ah time. */
	const JAMAAH_PRAYERS = array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' );

	/** Times that can be adjusted by minutes. */
	const ADJUSTABLE = array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' );

	/** Colour schemes. */
	const SCHEMES = array( 'teal', 'blue', 'sky', 'green', 'orange', 'gray', 'black', 'theme' );

	/** Layouts. */
	const LAYOUTS = array( 'table', 'card', 'bar' );

	/**
	 * Singleton instance.
	 *
	 * @var Salat_Times|null
	 */
	private static $instance = null;

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private $options = null;

	/**
	 * Cached manual timetable.
	 *
	 * @var array|null
	 */
	private $manual = null;

	/**
	 * Get the plugin instance.
	 *
	 * @return Salat_Times
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_for_shortcodes' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		add_filter( 'widget_types_to_hide_from_legacy_widget_block', array( $this, 'hide_widget_from_block_inserter' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'update_option_' . self::OPTION, array( $this, 'flush_cache' ) );
		add_action( 'update_option_' . self::MANUAL_OPTION, array( $this, 'flush_cache' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'location_mode' => 'city',
			'city'          => 'dhaka-bangladesh',
			'latitude'      => '23.8103',
			'longitude'     => '90.4125',
			'timezone'      => '',
			'location_name' => '',
			'timetable'     => 'auto',
			'method'        => 'karachi',
			'asr'           => 'standard',
			'high_lats'     => 'angle',
			'custom_fajr'   => '18',
			'custom_isha'   => '17',
			'custom_isha_minutes' => '0',
			'adjust'        => array_fill_keys( self::ADJUSTABLE, 0 ),
			'jamaah'        => '0',
			'jamaah_rules'  => array_fill_keys( self::JAMAAH_PRAYERS, array( 'mode' => 'after', 'value' => '15' ) ),
			'jumuah'        => '',
			'language'      => 'en',
			'time_format'   => '12',
			'periods'       => '1',
			'show_date'     => '1',
			'show_hijri'    => '1',
			'show_sunrise'  => '1',
			'show_imsak'    => '0',
			'show_midnight' => '0',
			'show_next'     => '1',
			'hijri_adjust'  => 0,
			'hijri_maghrib' => '0',
			'layout'        => 'table',
			'scheme'        => 'teal',
			'labels'        => array(),
		);
	}

	/**
	 * Current settings merged over the defaults.
	 *
	 * @return array
	 */
	public function get_options() {
		if ( null === $this->options ) {
			$saved         = get_option( self::OPTION, array() );
			$this->options = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return $this->options;
	}

	/**
	 * Use these settings instead of the saved ones (settings page preview).
	 *
	 * @param array $options Sanitized settings.
	 */
	public function set_options_for_preview( array $options ) {
		$this->options = array_merge( self::defaults(), $options );
	}

	/**
	 * Forget cached settings.
	 */
	public function flush_cache() {
		$this->options = null;
		$this->manual  = null;
	}

	/**
	 * Clean settings from the settings form or another source.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize_options( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$out      = array();

		// Each settings tab sends only its own fields: keep the saved value of the others.
		if ( isset( $input['_section'] ) ) {
			$input = array_merge( $defaults, $stored, $input );
			unset( $input['_section'] );
		}

		$pick = function ( $key, array $allowed ) use ( $input, $defaults ) {
			return isset( $input[ $key ] ) && in_array( (string) $input[ $key ], $allowed, true ) ? (string) $input[ $key ] : $defaults[ $key ];
		};
		$flag = function ( $key ) use ( $input ) {
			return empty( $input[ $key ] ) ? '0' : '1';
		};
		$number = function ( $key, $min, $max ) use ( $input, $defaults ) {
			$value = isset( $input[ $key ] ) && is_numeric( $input[ $key ] ) ? (float) $input[ $key ] : (float) $defaults[ $key ];
			return (string) max( $min, min( $max, $value ) );
		};

		$out['location_mode'] = $pick( 'location_mode', array( 'city', 'custom' ) );
		$city                 = isset( $input['city'] ) ? sanitize_key( $input['city'] ) : '';
		$out['city']          = self::find_city( $city ) ? $city : $defaults['city'];
		$out['latitude']      = $number( 'latitude', -90, 90 );
		$out['longitude']     = $number( 'longitude', -180, 180 );
		$out['timezone']      = isset( $input['timezone'] ) ? self::sanitize_timezone( $input['timezone'] ) : '';
		$out['location_name'] = isset( $input['location_name'] ) ? self::limit( sanitize_text_field( (string) $input['location_name'] ), 100 ) : '';

		$out['timetable']           = $pick( 'timetable', array( 'auto', 'manual' ) );
		$out['method']              = $pick( 'method', array_keys( Salat_Times_Calculator::methods() ) );
		$out['asr']                 = $pick( 'asr', array( 'standard', 'hanafi' ) );
		$out['high_lats']           = $pick( 'high_lats', array( 'none', 'midnight', 'seventh', 'angle' ) );
		$out['custom_fajr']         = $number( 'custom_fajr', 5, 25 );
		$out['custom_isha']         = $number( 'custom_isha', 5, 25 );
		$out['custom_isha_minutes'] = (string) (int) $number( 'custom_isha_minutes', 0, 180 );

		$out['adjust'] = array();
		foreach ( self::ADJUSTABLE as $name ) {
			$value                  = $input['adjust'][ $name ] ?? 0;
			$out['adjust'][ $name ] = is_numeric( $value ) ? max( -60, min( 60, (int) $value ) ) : 0;
		}

		$out['jamaah']       = $flag( 'jamaah' );
		$out['jamaah_rules'] = array();
		foreach ( self::JAMAAH_PRAYERS as $name ) {
			$rule  = isset( $input['jamaah_rules'][ $name ] ) && is_array( $input['jamaah_rules'][ $name ] ) ? $input['jamaah_rules'][ $name ] : array();
			$mode  = isset( $rule['mode'] ) && in_array( $rule['mode'], array( 'off', 'after', 'fixed' ), true ) ? $rule['mode'] : 'off';
			$value = isset( $rule['value'] ) ? trim( sanitize_text_field( (string) $rule['value'] ) ) : '';
			if ( 'after' === $mode ) {
				$value = is_numeric( $value ) ? (string) max( 0, min( 180, (int) $value ) ) : '0';
			} elseif ( 'fixed' === $mode ) {
				$minutes = self::parse_time( $value );
				$value   = null === $minutes ? '' : self::minutes_to_hhmm( $minutes );
				if ( '' === $value ) {
					$mode = 'off';
				}
			}
			$out['jamaah_rules'][ $name ] = array(
				'mode'  => $mode,
				'value' => $value,
			);
		}
		$jumuah = array();
		foreach ( preg_split( '/\s*[,;]\s*/', isset( $input['jumuah'] ) ? sanitize_text_field( (string) $input['jumuah'] ) : '' ) as $part ) {
			$minutes = '' === $part ? null : self::parse_time( $part );
			if ( null !== $minutes && count( $jumuah ) < 4 ) {
				$jumuah[] = self::minutes_to_hhmm( $minutes );
			}
		}
		$out['jumuah'] = implode( ', ', $jumuah );

		$out['language']    = $pick( 'language', array_keys( salat_times_language_presets() ) );
		$out['time_format'] = $pick( 'time_format', array( '12', '12ns', '24' ) );
		foreach ( array( 'periods', 'show_date', 'show_hijri', 'show_sunrise', 'show_imsak', 'show_midnight', 'show_next', 'hijri_maghrib' ) as $key ) {
			$out[ $key ] = $flag( $key );
		}
		$out['hijri_adjust'] = isset( $input['hijri_adjust'] ) && is_numeric( $input['hijri_adjust'] ) ? max( -2, min( 2, (int) $input['hijri_adjust'] ) ) : 0;
		$out['layout']       = $pick( 'layout', self::LAYOUTS );
		$out['scheme']       = $pick( 'scheme', self::SCHEMES );

		$out['labels'] = array();
		$labels        = isset( $input['labels'] ) && is_array( $input['labels'] ) ? $input['labels'] : array();
		foreach ( self::label_keys() as $key ) {
			$value = isset( $labels[ $key ] ) && is_scalar( $labels[ $key ] ) ? self::limit( sanitize_text_field( (string) $labels[ $key ] ), 40 ) : '';
			if ( '' !== $value ) {
				$out['labels'][ $key ] = $value;
			}
		}

		// Not part of the form.
		foreach ( array( 'legacy_widget_title', 'version' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( (string) $input[ $key ] );
			} elseif ( isset( $stored[ $key ] ) ) {
				$out[ $key ] = $stored[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Keys of the wording that can be changed: prayer names and headings.
	 *
	 * @return string[]
	 */
	public static function label_keys() {
		return array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha', 'jumuah', 'imsak', 'midnight', 'prayer', 'begins', 'jamaah' );
	}

	/**
	 * Accept '' (site timezone), an IANA name, or a WordPress offset like UTC+5.5.
	 *
	 * @param mixed $timezone Raw value.
	 * @return string
	 */
	public static function sanitize_timezone( $timezone ) {
		$timezone = is_scalar( $timezone ) ? trim( (string) $timezone ) : '';
		if ( '' === $timezone ) {
			return '';
		}
		if ( preg_match( '/^UTC([+-]\d{1,2}(\.\d{1,2})?)?$/', $timezone ) ) {
			return $timezone;
		}
		return in_array( $timezone, timezone_identifiers_list(), true ) ? $timezone : '';
	}

	/**
	 * Cut text to a number of characters.
	 *
	 * @param string $text   Text.
	 * @param int    $length Characters.
	 * @return string
	 */
	private static function limit( $text, $length ) {
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $chars ) ? implode( '', array_slice( $chars, 0, $length ) ) : '';
	}

	/* ---------------------------------------------------------------------
	 * Location
	 * ------------------------------------------------------------------ */

	/**
	 * Look up a city by slug.
	 *
	 * @param string $slug City slug.
	 * @return array|null [ name, latitude, longitude, timezone ]
	 */
	public static function find_city( $slug ) {
		foreach ( salat_times_cities() as $cities ) {
			if ( isset( $cities[ $slug ] ) ) {
				return $cities[ $slug ];
			}
		}
		return null;
	}

	/**
	 * The location in use.
	 *
	 * @return array { name ('' if none), latitude, longitude, timezone (DateTimeZone) }
	 */
	public function location() {
		$options = $this->get_options();
		$city    = 'city' === $options['location_mode'] ? self::find_city( $options['city'] ) : null;
		if ( $city ) {
			$name     = $city[0];
			$lat      = $city[1];
			$lng      = $city[2];
			$timezone = self::timezone_object( $city[3] );
		} else {
			$lat      = (float) $options['latitude'];
			$lng      = (float) $options['longitude'];
			$name     = sprintf( '%s, %s', $lat, $lng );
			$timezone = self::timezone_object( $options['timezone'] );
		}
		// With the mosque's own timetable the place is not chosen: the timezone
		// and the name come from their own settings.
		if ( 'manual' === $options['timetable'] ) {
			$timezone = self::timezone_object( $options['timezone'] );
			$name     = '';
		}
		return array(
			'name'      => '' !== $options['location_name'] ? $options['location_name'] : $name,
			'latitude'  => $lat,
			'longitude' => $lng,
			'timezone'  => $timezone,
		);
	}

	/**
	 * A timezone setting as a DateTimeZone ('' = the site's timezone).
	 *
	 * @param string $timezone Setting.
	 * @return DateTimeZone
	 */
	public static function timezone_object( $timezone ) {
		if ( '' === $timezone ) {
			return wp_timezone();
		}
		if ( preg_match( '/^UTC([+-])(\d{1,2})(?:\.(\d{1,2}))?$/', $timezone, $m ) ) {
			$minutes = (int) round( (float) ( '0.' . ( $m[3] ?? '0' ) ) * 60 );
			return new DateTimeZone( sprintf( '%s%02d:%02d', $m[1], $m[2], $minutes ) );
		}
		if ( 'UTC' === $timezone ) {
			return new DateTimeZone( 'UTC' );
		}
		try {
			return new DateTimeZone( $timezone );
		} catch ( Exception $e ) {
			return wp_timezone();
		}
	}

	/* ---------------------------------------------------------------------
	 * Times
	 * ------------------------------------------------------------------ */

	/**
	 * Today's date at the location.
	 *
	 * @return int[] [ year, month, day ]
	 */
	public function today() {
		$now = new DateTime( 'now', $this->location()['timezone'] );
		return array( (int) $now->format( 'Y' ), (int) $now->format( 'n' ), (int) $now->format( 'j' ) );
	}

	/**
	 * Everything about one day: begin times, Jama'ah times and Unix timestamps.
	 *
	 * @param int[]|null $date [ year, month, day ] at the location; default today.
	 * @return array {
	 *     @type int[]  $date      [ y, m, d ].
	 *     @type string $source    auto or manual.
	 *     @type bool   $missing   True if the manual timetable has no row for this day.
	 *     @type array  $times     Minutes after midnight (null if none) for imsak, fajr, sunrise,
	 *                             dhuhr, asr, sunset, maghrib, isha, midnight.
	 *     @type array  $jamaah    Minutes for fajr, dhuhr, asr, maghrib, isha (null = none).
	 *     @type int[]  $jumuah    Minutes of Jumu'ah prayers (Fridays only).
	 *     @type array  $stamps    Unix timestamps for the times.
	 * }
	 */
	public function day( $date = null ) {
		$date               = $date ? $date : $this->today();
		list( $y, $m, $d )  = $date;
		$options            = $this->get_options();
		$location           = $this->location();
		$noon               = new DateTime( sprintf( '%04d-%02d-%02d 12:00:00', $y, $m, $d ), $location['timezone'] );
		$offset             = $location['timezone']->getOffset( $noon ) / 3600;
		$jdn                = Salat_Times_Hijri::gregorian_to_jdn( $y, $m, $d );
		list( , $h_month )  = Salat_Times_Hijri::jdn_to_hijri( $jdn );

		$calc = Salat_Times_Calculator::calculate(
			$y,
			$m,
			$d,
			$location['latitude'],
			$location['longitude'],
			$offset,
			array(
				'method'              => $options['method'],
				'asr'                 => $options['asr'],
				'high_lats'           => $options['high_lats'],
				'adjust'              => $options['adjust'],
				'custom_fajr'         => $options['custom_fajr'],
				'custom_isha'         => $options['custom_isha'],
				'custom_isha_minutes' => $options['custom_isha_minutes'],
				'ramadan'             => 9 === $h_month,
			)
		);
		$times = array();
		foreach ( $calc as $name => $hours ) {
			$times[ $name ] = null === $hours ? null : ( (int) round( $hours * 60 ) ) % 1440;
		}

		$source  = 'auto';
		$missing = false;
		$jamaah  = array_fill_keys( self::JAMAAH_PRAYERS, null );

		if ( 'manual' === $options['timetable'] ) {
			$row = $this->manual_row( $m, $d );
			if ( $row ) {
				$source = 'manual';
				foreach ( array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $name ) {
					if ( isset( $row[ $name ] ) ) {
						$times[ $name ] = $row[ $name ];
					}
				}
				$times['sunset'] = $times['maghrib'];
				$times['imsak']  = null === $times['fajr'] ? null : ( $times['fajr'] + 1430 ) % 1440;
				foreach ( self::JAMAAH_PRAYERS as $name ) {
					if ( isset( $row[ 'j_' . $name ] ) ) {
						$jamaah[ $name ] = $row[ 'j_' . $name ];
					}
				}
			} else {
				$missing = true;
			}
		}

		// Jama'ah rules fill in what the timetable does not give.
		if ( '1' === $options['jamaah'] ) {
			foreach ( self::JAMAAH_PRAYERS as $name ) {
				$rule = $options['jamaah_rules'][ $name ] ?? array( 'mode' => 'off' );
				if ( null !== $jamaah[ $name ] || null === $times[ $name ] ) {
					continue;
				}
				if ( 'after' === $rule['mode'] ) {
					$jamaah[ $name ] = ( $times[ $name ] + (int) $rule['value'] ) % 1440;
				} elseif ( 'fixed' === $rule['mode'] ) {
					$jamaah[ $name ] = self::parse_time( $rule['value'] );
				}
			}
		}

		$jumuah = array();
		if ( 5 === Salat_Times_Hijri::weekday( $jdn ) && '' !== $options['jumuah'] ) {
			foreach ( explode( ',', $options['jumuah'] ) as $part ) {
				$minutes = self::parse_time( trim( $part ) );
				if ( null !== $minutes ) {
					$jumuah[] = $minutes;
				}
			}
		}

		// Unix timestamps; evening times that fall after midnight belong to the next day.
		$midnight_utc = gmmktime( 0, 0, 0, $m, $d, $y ) - (int) round( $offset * 3600 );
		$stamps       = array();
		foreach ( $times as $name => $minutes ) {
			if ( null === $minutes ) {
				$stamps[ $name ] = null;
				continue;
			}
			if ( in_array( $name, array( 'asr', 'sunset', 'maghrib', 'isha', 'midnight' ), true ) && $minutes < 720 ) {
				$minutes += 1440;
			}
			$stamps[ $name ] = $midnight_utc + $minutes * 60;
		}

		return array(
			'date'    => array( $y, $m, $d ),
			'source'  => $source,
			'missing' => $missing,
			'times'   => $times,
			'jamaah'  => $jamaah,
			'jumuah'  => $jumuah,
			'stamps'  => $stamps,
			'next_midnight' => $midnight_utc + 86400,
		);
	}

	/* ---------------------------------------------------------------------
	 * Manual timetable
	 * ------------------------------------------------------------------ */

	/**
	 * The stored manual timetable: 'MM-DD' => times in minutes.
	 *
	 * @return array
	 */
	public function manual_timetable() {
		if ( null === $this->manual ) {
			$stored       = get_option( self::MANUAL_OPTION, array() );
			$this->manual = is_array( $stored ) ? $stored : array();
		}
		return $this->manual;
	}

	/**
	 * One day of the manual timetable. 29 February falls back to 28 February.
	 *
	 * @param int $month Month.
	 * @param int $day   Day.
	 * @return array|null
	 */
	private function manual_row( $month, $day ) {
		$table = $this->manual_timetable();
		$key   = sprintf( '%02d-%02d', $month, $day );
		if ( isset( $table[ $key ] ) ) {
			return $table[ $key ];
		}
		return '02-29' === $key && isset( $table['02-28'] ) ? $table['02-28'] : null;
	}

	/** Timetable columns after the date, in file order. */
	const MANUAL_COLUMNS = array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'j_fajr', 'j_dhuhr', 'j_asr', 'j_maghrib', 'j_isha', 'sunrise' );

	/**
	 * Read timetable text: the version 3 file ("--" between fields) or lines
	 * with commas, semicolons or tabs between fields.
	 *
	 * @param string $text Text.
	 * @return array { rows: array 'MM-DD' => times, errors: string[] }
	 */
	public static function parse_manual( $text ) {
		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line    = trim( $line );
			$lines[] = '' === $line || '#' === $line[0] ? array() : ( false !== strpos( $line, '--' ) ? explode( '--', $line ) : preg_split( '/\s*[,;\t]\s*/', $line ) );
		}
		return self::parse_manual_rows( $lines );
	}

	/**
	 * Read timetable rows (from a CSV or XLSX file, or text).
	 *
	 * Each row: date, Fajr, Dhuhr, Asr, Maghrib, Isha; then optionally Sunrise;
	 * or the five Jama'ah times; or the five Jama'ah times and Sunrise. Jama'ah
	 * cells may be empty. Heading rows and empty rows are skipped.
	 *
	 * Dates: 01-31, 31/01/2027, 2027-01-31, Jan 31, 31 Jan, 31-Jan-2027. With
	 * numbers only, the order (day or month first) is worked out from the file;
	 * if no day is above 12 the month is taken as first.
	 * Times: 17:45, 5:45 PM, 17:45:00.
	 *
	 * @param array[] $lines Rows of cell strings; keys are not used, row numbers count from 1.
	 * @return array { rows: array 'MM-DD' => times, errors: string[] }
	 */
	public static function parse_manual_rows( array $lines ) {
		$rows   = array();
		$errors = array();
		$lines  = array_values( $lines );

		// Day or month first, for dates written with numbers only.
		$day_first = false;
		foreach ( $lines as $fields ) {
			if ( isset( $fields[0] ) && preg_match( '/^(\d{1,2})[-\/.](\d{1,2})(?:[-\/.]\d{2,4})?$/', trim( (string) $fields[0] ), $m ) ) {
				if ( (int) $m[1] > 12 ) {
					$day_first = true;
					break;
				}
				if ( (int) $m[2] > 12 ) {
					break;
				}
			}
		}

		foreach ( $lines as $index => $fields ) {
			$number = $index + 1;
			$fields = array_map( 'trim', array_map( 'strval', (array) $fields ) );
			while ( $fields && '' === end( $fields ) ) {
				array_pop( $fields ); // Spreadsheets add empty cells at the end.
			}
			if ( ! $fields ) {
				continue;
			}

			$date  = array_shift( $fields );
			$parts = self::parse_date( $date, $day_first );
			if ( ! $parts ) {
				// A heading or title row has no times in it: skip it quietly.
				$has_time = array_filter(
					$fields,
					function ( $field ) {
						return null !== self::parse_time( $field );
					}
				);
				if ( ! $has_time ) {
					continue;
				}
				/* translators: 1: row number, 2: the date text */
				$errors[] = sprintf( __( 'Row %1$d: "%2$s" is not a date. Use 01-31, 31/01/2027 or Jan 31.', 'salat-times' ), $number, $date );
				continue;
			}
			if ( ! checkdate( $parts[0], $parts[1], 2024 ) ) {
				/* translators: 1: row number, 2: the date text */
				$errors[] = sprintf( __( 'Row %1$d: there is no date "%2$s".', 'salat-times' ), $number, $date );
				continue;
			}

			$count = count( $fields );
			if ( ! in_array( $count, array( 5, 6, 10, 11 ), true ) ) {
				/* translators: 1: row number, 2: number of times found */
				$errors[] = sprintf( __( 'Row %1$d: found %2$d times. Give 5 (Fajr to Isha), 6 (and Sunrise), 10 (and the Jama\'ah times) or 11 (and Sunrise).', 'salat-times' ), $number, $count );
				continue;
			}
			$names = array_slice( self::MANUAL_COLUMNS, 0, 5 );
			if ( $count >= 10 ) {
				$names = array_slice( self::MANUAL_COLUMNS, 0, 10 );
			}
			if ( 6 === $count || 11 === $count ) {
				$names[] = 'sunrise';
			}
			$row = array();
			foreach ( $fields as $i => $field ) {
				$name = $names[ $i ];
				if ( '' === $field && 0 === strpos( $name, 'j_' ) ) {
					continue; // No Jama'ah for this prayer.
				}
				$value = self::parse_time( $field );
				if ( null === $value ) {
					/* translators: 1: row number, 2: the time text */
					$errors[] = sprintf( __( 'Row %1$d: "%2$s" is not a time. Use 17:45 or 5:45 PM.', 'salat-times' ), $number, '' === $field ? __( '(empty)', 'salat-times' ) : $field );
					continue 2;
				}
				$row[ $name ] = $value;
			}
			$rows[ sprintf( '%02d-%02d', $parts[0], $parts[1] ) ] = $row;
		}
		ksort( $rows );
		return array(
			'rows'   => $rows,
			'errors' => $errors,
		);
	}

	/**
	 * A date cell to [ month, day ]. The year, if any, is ignored.
	 *
	 * @param string $text      Date.
	 * @param bool   $day_first For numbers only: day before month.
	 * @return int[]|null
	 */
	private static function parse_date( $text, $day_first ) {
		$months = array( 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec' );
		$text   = trim( (string) $text );
		if ( preg_match( '/^\d{4}[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $text, $m ) ) {
			return array( (int) $m[1], (int) $m[2] );
		}
		if ( preg_match( '/^(\d{1,2})[-\/.](\d{1,2})(?:[-\/.]\d{2,4})?$/', $text, $m ) ) {
			return $day_first ? array( (int) $m[2], (int) $m[1] ) : array( (int) $m[1], (int) $m[2] );
		}
		// Jan 31 / Jan-31-2027 / 31 Jan / 31-Jan-27.
		if ( preg_match( '/^([a-z]{3})[a-z]*\.?[\s\-\/]+(\d{1,2})(?:[\s,\-\/]+\d{2,4})?$/i', $text, $m ) ) {
			$month = array_search( strtolower( $m[1] ), $months, true );
			return false === $month ? null : array( $month + 1, (int) $m[2] );
		}
		if ( preg_match( '/^(\d{1,2})[\s\-\/]+([a-z]{3})[a-z]*\.?(?:[\s,\-\/]+\d{2,4})?$/i', $text, $m ) ) {
			$month = array_search( strtolower( $m[2] ), $months, true );
			return false === $month ? null : array( $month + 1, (int) $m[1] );
		}
		return null;
	}

	/**
	 * The timetable as spreadsheet rows, with a heading row.
	 *
	 * @param array $rows Timetable rows ('MM-DD' => times).
	 * @return array[]
	 */
	public static function manual_to_rows( array $rows ) {
		$out = array( array( 'Date', 'Fajr', 'Dhuhr', 'Asr', 'Maghrib', 'Isha', "Fajr Jama'ah", "Dhuhr Jama'ah", "Asr Jama'ah", "Maghrib Jama'ah", "Isha Jama'ah", 'Sunrise' ) );
		foreach ( $rows as $key => $row ) {
			$line = array( $key );
			foreach ( self::MANUAL_COLUMNS as $name ) {
				$line[] = isset( $row[ $name ] ) ? self::minutes_to_hhmm( $row[ $name ] ) : '';
			}
			$out[] = $line;
		}
		return $out;
	}

	/**
	 * "17:45", "17:45:00", "5:45 PM", "05:45am" to minutes after midnight.
	 *
	 * @param string $text Time.
	 * @return int|null
	 */
	public static function parse_time( $text ) {
		if ( ! preg_match( '/^(\d{1,2})[:.](\d{2})(?::\d{2})?\s*([ap])?\.?\s*m?\.?$/i', trim( (string) $text ), $m ) ) {
			return null;
		}
		$hour   = (int) $m[1];
		$minute = (int) $m[2];
		if ( $minute > 59 ) {
			return null;
		}
		if ( ! empty( $m[3] ) ) {
			if ( $hour < 1 || $hour > 12 ) {
				return null;
			}
			$hour = ( $hour % 12 ) + ( 'p' === strtolower( $m[3] ) ? 12 : 0 );
		} elseif ( $hour > 23 ) {
			return null;
		}
		return $hour * 60 + $minute;
	}

	/**
	 * Minutes after midnight to "HH:MM".
	 *
	 * @param int $minutes Minutes.
	 * @return string
	 */
	public static function minutes_to_hhmm( $minutes ) {
		$minutes = ( (int) $minutes % 1440 + 1440 ) % 1440;
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}

	/* ---------------------------------------------------------------------
	 * Upgrade from 3.x
	 * ------------------------------------------------------------------ */

	/**
	 * Move 3.x settings and the timetable file to the new options once.
	 */
	public function maybe_upgrade() {
		$current = get_option( self::OPTION );
		if ( is_array( $current ) && isset( $current['version'] ) && SALAT_TIMES_VERSION === $current['version'] ) {
			return;
		}
		if ( ! is_array( $current ) ) {
			$current = self::migrate_legacy();
		}
		$current['version'] = SALAT_TIMES_VERSION;
		remove_all_filters( 'sanitize_option_' . self::OPTION );
		update_option( self::OPTION, $current );
		$this->flush_cache();
	}

	/**
	 * Build settings from the 3.x option and import the 3.x timetable file.
	 *
	 * @return array
	 */
	private static function migrate_legacy() {
		$options = self::defaults();
		$old     = get_option( 'st_options' );

		// A 3.x site that never saved its settings used these defaults.
		if ( ! is_array( $old ) && self::legacy_widget_in_use() ) {
			$old = array();
		}

		if ( is_array( $old ) ) {
			// Ask the administrator to check the moved settings once.
			update_option( 'salat_times_upgraded_from_3', '1', false );
			$old = array_merge(
				array(
					'lat_long_tz'  => '23.7 90.4 6',
					'lat'          => '23.7',
					'long'         => '90.4',
					'custom_loc'   => '0',
					'calc_method'  => '1',
					'asr_method'   => '0',
					'highlats'     => '0',
					'time_format'  => '1',
					'time_zone'    => '6',
					'daylight'     => '0',
					'wgt_title1'   => 'Salat Times',
					'location'     => 'Dhaka, Bangladesh',
					'show_date'    => '1',
					'show_hdate'   => '0',
					'hijri_adjust' => '0',
					'scheme'       => '#4189dd #ffffff #4472C4 #ffffff #B4C6E7 #D9E2F3 #000000',
					'custom'       => '',
					'lang'         => 'en',
					'timetable'    => '0',
				),
				$old
			);

			// Location: a listed city when the coordinates match one, otherwise custom.
			if ( '1' === (string) $old['custom_loc'] ) {
				$lat    = (float) $old['lat'];
				$lng    = (float) $old['long'];
				$offset = (float) $old['time_zone'] + (float) $old['daylight'];
				$city   = null;
			} else {
				$parts  = explode( ' ', (string) $old['lat_long_tz'] );
				$lat    = (float) ( $parts[0] ?? 23.7 );
				$lng    = (float) ( $parts[1] ?? 90.4 );
				$offset = (float) ( $parts[2] ?? 6 ) + (float) $old['daylight'];
				$city   = self::nearest_city( $lat, $lng );
			}
			if ( $city ) {
				$options['location_mode'] = 'city';
				$options['city']          = $city;
			} else {
				$options['location_mode'] = 'custom';
				$options['latitude']      = (string) $lat;
				$options['longitude']     = (string) $lng;
				$options['timezone']      = self::guess_timezone( $lat, $lng, $offset );
			}
			$options['location_name'] = sanitize_text_field( (string) $old['location'] );

			$methods            = array( '0' => 'jafari', '1' => 'karachi', '2' => 'isna', '3' => 'mwl', '4' => 'makkah', '5' => 'egypt', '7' => 'tehran' );
			$options['method']  = $methods[ (string) $old['calc_method'] ] ?? 'karachi';
			$options['asr']     = '1' === (string) $old['asr_method'] ? 'hanafi' : 'standard';
			$high               = array( '0' => 'none', '1' => 'midnight', '2' => 'seventh', '3' => 'angle' );
			$options['high_lats'] = $high[ (string) $old['highlats'] ] ?? 'none';

			$formats                = array( '0' => '24', '1' => '12', '2' => '12ns', '3' => '24' );
			$options['time_format'] = $formats[ (string) $old['time_format'] ] ?? '12';
			$options['show_date']   = '1' === (string) $old['show_date'] ? '1' : '0';
			$options['show_hijri']  = '1' === (string) $old['show_hdate'] ? '1' : '0';
			$options['hijri_adjust'] = max( -2, min( 2, (int) round( (float) $old['hijri_adjust'] / 24 ) ) );
			$options['timetable']   = '1' === (string) $old['timetable'] ? 'manual' : 'auto';

			$options['language'] = 'bn' === $old['lang'] ? 'bn' : 'en';
			if ( 'custom' === $old['lang'] && '' !== (string) $old['custom'] ) {
				// Salat-Time-Fajr-Sunrise-Zuhr-Asr-Magrib-Isha-Begins-Jama'ah.
				$parts = array_map( 'sanitize_text_field', explode( '-', (string) $old['custom'] ) );
				$keys  = array( 0 => 'prayer', 2 => 'fajr', 3 => 'sunrise', 4 => 'dhuhr', 5 => 'asr', 6 => 'maghrib', 7 => 'isha', 8 => 'begins', 9 => 'jamaah' );
				$english = salat_times_language_presets()['en'];
				$english = $english['prayers'] + $english['headings'];
				foreach ( $keys as $i => $key ) {
					if ( isset( $parts[ $i ] ) && '' !== trim( $parts[ $i ] ) && trim( $parts[ $i ] ) !== $english[ $key ] ) {
						$options['labels'][ $key ] = trim( $parts[ $i ] );
					}
				}
			}

			$schemes = array(
				'#313232 #ffffff #181818 #ffffff #313232 #585858 #ffffff' => 'black',
				'#4189dd #ffffff #4472C4 #ffffff #B4C6E7 #D9E2F3 #000000' => 'blue',
				'#4189dd #ffffff #5b9bd5 #ffffff #bdd6ee #deeaf6 #000000' => 'sky',
				'#778496 #ffffff #65707f #ffffff #dddcdc #f0f0f0 #000000' => 'gray',
				'#48ae03 #ffffff #70ad47 #ffffff #c5e0b3 #e2efd9 #000000' => 'green',
				'#ee6204 #ffffff #ed7d31 #ffffff #f7caac #fbe4d5 #000000' => 'orange',
			);
			$options['scheme'] = $schemes[ (string) $old['scheme'] ] ?? 'blue';

			if ( self::legacy_widget_in_use() ) {
				$title                          = sanitize_text_field( (string) $old['wgt_title1'] );
				$options['legacy_widget_title'] = '' !== $title ? $title : 'Salat Times';
			}
		}

		// Import the 3.x timetable file (the file itself is left in place).
		$file = WP_CONTENT_DIR . '/plugin_data/salat-times/manual_time.data';
		if ( false === get_option( self::MANUAL_OPTION ) && is_readable( $file ) ) {
			$parsed = self::parse_manual( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
			if ( $parsed['rows'] ) {
				update_option( self::MANUAL_OPTION, $parsed['rows'], false );
			}
		}

		delete_option( 'st_options' );
		return $options;
	}

	/**
	 * A timezone for 3.x coordinates and UTC offset: the site's timezone or a nearby
	 * city's timezone when it has that offset in winter or summer (so daylight saving
	 * time follows), otherwise the fixed offset.
	 *
	 * @param float $lat    Latitude.
	 * @param float $lng    Longitude.
	 * @param float $offset Hours from UTC, daylight saving included.
	 * @return string
	 */
	private static function guess_timezone( $lat, $lng, $offset ) {
		$year    = (int) gmdate( 'Y' );
		$dates   = array( new DateTime( $year . '-01-15' ), new DateTime( $year . '-07-15' ) );
		$matches = function ( DateTimeZone $zone ) use ( $dates, $offset ) {
			foreach ( $dates as $date ) {
				if ( abs( $zone->getOffset( $date ) / 3600 - $offset ) < 0.01 ) {
					return true;
				}
			}
			return false;
		};
		if ( $matches( wp_timezone() ) ) {
			return '';
		}
		$best      = null;
		$best_dist = 6.0;
		foreach ( salat_times_cities() as $cities ) {
			foreach ( $cities as $city ) {
				$dist = abs( $city[1] - $lat ) + abs( $city[2] - $lng );
				if ( $dist < $best_dist && $matches( new DateTimeZone( $city[3] ) ) ) {
					$best      = $city[3];
					$best_dist = $dist;
				}
			}
		}
		if ( $best ) {
			return $best;
		}
		return 'UTC' . ( $offset >= 0 ? '+' : '' ) . rtrim( rtrim( number_format( $offset, 2, '.', '' ), '0' ), '.' );
	}

	/**
	 * The timezone whose main city is closest to a point, from PHP's timezone
	 * database; within the country when its two-letter code is known.
	 *
	 * @param float  $lat     Latitude.
	 * @param float  $lng     Longitude.
	 * @param string $country ISO 3166 country code, or ''.
	 * @return string IANA timezone name.
	 */
	public static function nearest_timezone( $lat, $lng, $country = '' ) {
		$allowed = array();
		if ( preg_match( '/^[A-Za-z]{2}$/', $country ) ) {
			$allowed = DateTimeZone::listIdentifiers( DateTimeZone::PER_COUNTRY, strtoupper( $country ) );
		}
		if ( 1 === count( $allowed ) ) {
			return $allowed[0];
		}

		// A listed city within about 150 km knows its timezone best.
		$best      = '';
		$best_dist = 150 / 6371;
		foreach ( salat_times_cities() as $cities ) {
			foreach ( $cities as $city ) {
				$dist = self::distance( $lat, $lng, $city[1], $city[2] );
				if ( $dist < $best_dist && ( ! $allowed || in_array( $city[3], $allowed, true ) ) ) {
					$best      = $city[3];
					$best_dist = $dist;
				}
			}
		}
		if ( '' !== $best ) {
			return $best;
		}

		// Otherwise the timezone with the closest main city. Small zones with
		// their own rules are skipped: they are rarely the right answer.
		$skip      = array( 'America/Creston', 'America/Dawson_Creek', 'America/Fort_Nelson', 'America/Atikokan', 'America/Blanc-Sablon', 'America/Metlakatla', 'Australia/Eucla', 'Australia/Broken_Hill', 'Australia/Lord_Howe', 'Asia/Famagusta' );
		$best      = 'UTC';
		$best_dist = INF;
		foreach ( $allowed ? $allowed : timezone_identifiers_list() as $name ) {
			if ( in_array( $name, $skip, true ) ) {
				continue;
			}
			$where = ( new DateTimeZone( $name ) )->getLocation();
			if ( ! $where || ( 0.0 === (float) $where['latitude'] && 0.0 === (float) $where['longitude'] ) ) {
				continue;
			}
			$dist = self::distance( $lat, $lng, $where['latitude'], $where['longitude'] );
			if ( $dist < $best_dist ) {
				$best      = $name;
				$best_dist = $dist;
			}
		}
		return $best;
	}

	/**
	 * Great-circle distance between two points, in radians (haversine).
	 *
	 * @param float $lat1 Latitude 1.
	 * @param float $lng1 Longitude 1.
	 * @param float $lat2 Latitude 2.
	 * @param float $lng2 Longitude 2.
	 * @return float
	 */
	private static function distance( $lat1, $lng1, $lat2, $lng2 ) {
		$rad = M_PI / 180;
		$a   = sin( ( $lat2 - $lat1 ) * $rad / 2 ) ** 2 + cos( $lat1 * $rad ) * cos( $lat2 * $rad ) * sin( ( $lng2 - $lng1 ) * $rad / 2 ) ** 2;
		return 2 * asin( min( 1, sqrt( $a ) ) );
	}

	/**
	 * Closest listed city within about 30 km.
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return string|null City slug.
	 */
	private static function nearest_city( $lat, $lng ) {
		$best      = null;
		$best_dist = 0.3;
		foreach ( salat_times_cities() as $cities ) {
			foreach ( $cities as $slug => $city ) {
				$dist = max( abs( $city[1] - $lat ), abs( $city[2] - $lng ) );
				if ( $dist < $best_dist ) {
					$best      = $slug;
					$best_dist = $dist;
				}
			}
		}
		return $best;
	}

	/**
	 * Is the 3.x widget in a sidebar or a widget block?
	 *
	 * @return bool
	 */
	private static function legacy_widget_in_use() {
		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( is_array( $sidebars ) ) {
			foreach ( $sidebars as $sidebar => $widgets ) {
				if ( 'wp_inactive_widgets' !== $sidebar && is_array( $widgets ) && in_array( 'daily_salat_times', $widgets, true ) ) {
					return true;
				}
			}
		}
		$blocks = get_option( 'widget_block', array() );
		if ( is_array( $blocks ) ) {
			foreach ( $blocks as $block ) {
				if ( isset( $block['content'] ) && is_string( $block['content'] ) && false !== strpos( $block['content'], '"id":"daily_salat_times"' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------------
	 * Language and formatting
	 * ------------------------------------------------------------------ */

	/**
	 * A language with the site's custom wording applied (site language only).
	 *
	 * @param string $code Language code, or '' for the site language.
	 * @return array
	 */
	public function language( $code = '' ) {
		$languages = salat_times_language_presets();
		$options   = $this->get_options();
		$site      = isset( $languages[ $options['language'] ] ) ? $options['language'] : 'en';
		$code      = '' !== $code && isset( $languages[ $code ] ) ? $code : $site;
		$lang      = array( 'code' => $code ) + $languages[ $code ];
		if ( $code === $site ) {
			foreach ( (array) $options['labels'] as $key => $value ) {
				if ( isset( $lang['prayers'][ $key ] ) ) {
					$lang['prayers'][ $key ] = $value;
				} elseif ( isset( $lang['headings'][ $key ] ) ) {
					$lang['headings'][ $key ] = $value;
				}
			}
		}
		return $lang;
	}

	/**
	 * Write a number with the language's digits.
	 *
	 * @param int|string $text Number or text with digits.
	 * @param array      $lang Language.
	 * @return string
	 */
	public static function digits( $text, array $lang ) {
		$digits = preg_split( '//u', (string) $lang['digits'], -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $digits ) || 10 !== count( $digits ) ) {
			return (string) $text;
		}
		return strtr( (string) $text, array_combine( str_split( '0123456789' ), $digits ) );
	}

	/**
	 * Format a time.
	 *
	 * @param int|null $minutes Minutes after midnight.
	 * @param array    $lang    Language.
	 * @param string   $prayer  Prayer key (for Bangla time-of-day words).
	 * @param bool     $short   Without AM/PM or time-of-day words (timetable cells).
	 * @return string
	 */
	public function format_time( $minutes, array $lang, $prayer = '', $short = false ) {
		if ( null === $minutes ) {
			return '—';
		}
		$options = $this->get_options();
		$minutes = ( $minutes % 1440 + 1440 ) % 1440;
		$hour    = intdiv( $minutes, 60 );
		$minute  = $minutes % 60;
		$period  = ! $short && '24' !== $options['time_format'] && '1' === $options['periods'] && ! empty( $lang['periods'][ $prayer ] ) ? $lang['periods'][ $prayer ] : '';

		if ( '24' === $options['time_format'] ) {
			$text = sprintf( '%02d:%02d', $hour, $minute );
		} else {
			$text = sprintf( '%d:%02d', 0 === $hour % 12 ? 12 : $hour % 12, $minute );
			if ( '12' === $options['time_format'] && '' === $period && ! $short ) {
				$text .= ' ' . ( $hour < 12 ? $lang['am'] : $lang['pm'] );
			}
		}
		$text = self::digits( $text, $lang );
		return '' !== $period ? $period . ' ' . $text : $text;
	}

	/**
	 * Format a date with the language's names.
	 *
	 * Tokens: j, d, S, F, n, m, Y, E (era, Hijri only), l, D. Backslash escapes.
	 *
	 * @param int[]  $date    [ y, m, d ].
	 * @param int    $weekday 0 = Sunday.
	 * @param string $format  Format.
	 * @param array  $lang    Language.
	 * @param bool   $hijri   Hijri month names and era.
	 * @return string
	 */
	public static function format_date( array $date, $weekday, $format, array $lang, $hijri = false ) {
		list( $year, $month, $day ) = $date;
		$months = $hijri ? $lang['months'] : $lang['gregorian'];
		$chars  = preg_split( '//u', $format, -1, PREG_SPLIT_NO_EMPTY );
		$out    = '';
		$count  = count( $chars );
		for ( $i = 0; $i < $count; $i++ ) {
			switch ( $chars[ $i ] ) {
				case '\\':
					$out .= $chars[ ++$i ] ?? '';
					break;
				case 'j':
					$out .= self::digits( $day, $lang );
					break;
				case 'd':
					$out .= self::digits( sprintf( '%02d', $day ), $lang );
					break;
				case 'S':
					if ( ! empty( $lang['ordinal'] ) ) {
						$suffixes = array( 1 => 'st', 2 => 'nd', 3 => 'rd' );
						$out     .= in_array( $day % 100, array( 11, 12, 13 ), true ) ? 'th' : ( $suffixes[ $day % 10 ] ?? 'th' );
					}
					break;
				case 'F':
					$out .= $months[ $month - 1 ] ?? '';
					break;
				case 'n':
					$out .= self::digits( $month, $lang );
					break;
				case 'm':
					$out .= self::digits( sprintf( '%02d', $month ), $lang );
					break;
				case 'Y':
					$out .= self::digits( $year, $lang );
					break;
				case 'E':
					$out .= $hijri ? $lang['era'] : '';
					break;
				case 'l':
					$out .= $lang['weekdays'][ $weekday ] ?? '';
					break;
				case 'D':
					$out .= $lang['weekdays_short'][ $weekday ] ?? '';
					break;
				case ',':
					$out .= empty( $lang['rtl'] ) ? ',' : '،';
					break;
				default:
					$out .= $chars[ $i ];
			}
		}
		return trim( preg_replace( '/ {2,}/', ' ', $out ) );
	}

	/**
	 * The Hijri date for a day, after the adjustment (and Maghrib, for today).
	 *
	 * @param array $day  Result of day().
	 * @param array $lang Language.
	 * @return string
	 */
	public function hijri_text( array $day, array $lang ) {
		$options = $this->get_options();
		list( $y, $m, $d ) = $day['date'];
		$jdn     = Salat_Times_Hijri::gregorian_to_jdn( $y, $m, $d ) + (int) $options['hijri_adjust'];
		if ( '1' === $options['hijri_maghrib'] && null !== $day['stamps']['maghrib'] && time() >= $day['stamps']['maghrib'] && $day['date'] === $this->today() ) {
			++$jdn;
		}
		return self::format_date( Salat_Times_Hijri::jdn_to_hijri( $jdn ), Salat_Times_Hijri::weekday( $jdn ), 'j F Y E', $lang, true );
	}

	/* ---------------------------------------------------------------------
	 * Daily times output
	 * ------------------------------------------------------------------ */

	/**
	 * Clean display arguments.
	 *
	 * @param array $args layout, lang, scheme, date.
	 * @return array
	 */
	public function display_args( array $args ) {
		$options = $this->get_options();
		$date    = null;
		if ( isset( $args['date'] ) && preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim( (string) $args['date'] ), $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			$date = array( (int) $m[1], (int) $m[2], (int) $m[3] );
		}
		return array(
			'layout' => isset( $args['layout'] ) && in_array( $args['layout'], self::LAYOUTS, true ) ? $args['layout'] : $options['layout'],
			'scheme' => isset( $args['scheme'] ) && in_array( $args['scheme'], self::SCHEMES, true ) ? $args['scheme'] : $options['scheme'],
			'lang'   => $this->language( isset( $args['lang'] ) ? sanitize_key( (string) $args['lang'] ) : '' )['code'],
			'date'   => $date,
		);
	}

	/**
	 * Today's (or one day's) prayer times as HTML.
	 *
	 * @param array  $args               layout, lang, scheme, date (Y-m-d).
	 * @param string $wrapper_attributes Extra attributes (already escaped).
	 * @return string
	 */
	public function render_times( array $args = array(), $wrapper_attributes = '' ) {
		$args     = $this->display_args( $args );
		$options  = $this->get_options();
		$lang     = $this->language( $args['lang'] );
		$location = $this->location();
		$day      = $this->day( $args['date'] );
		$is_today = null === $args['date'] || $args['date'] === $this->today();
		$now      = time();
		list( $y, $m, $d ) = $day['date'];
		$weekday  = Salat_Times_Hijri::weekday( Salat_Times_Hijri::gregorian_to_jdn( $y, $m, $d ) );
		$names    = $lang['prayers'];

		// Rows to show.
		$rows = array();
		foreach ( array( 'imsak', 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha', 'midnight' ) as $key ) {
			if ( ( 'imsak' === $key && '1' !== $options['show_imsak'] ) || ( 'sunrise' === $key && '1' !== $options['show_sunrise'] ) || ( 'midnight' === $key && '1' !== $options['show_midnight'] ) ) {
				continue;
			}
			$rows[ $key ] = array(
				'name'   => $names[ $key ],
				'begins' => $day['times'][ $key ],
				'jamaah' => in_array( $key, self::JAMAAH_PRAYERS, true ) ? array( $day['jamaah'][ $key ] ) : array(),
				'stamp'  => $day['stamps'][ $key ],
			);
		}
		$has_jamaah = (bool) array_filter( $day['jamaah'], 'is_int' );

		// Fridays: Jumu'ah instead of Dhuhr when its times are set.
		if ( $day['jumuah'] && isset( $rows['dhuhr'] ) ) {
			$rows['dhuhr']['name'] = $names['jumuah'];
			if ( $has_jamaah ) {
				$rows['dhuhr']['jamaah'] = $day['jumuah'];
			} else {
				$rows = $this->insert_after( $rows, 'dhuhr', 'jumuah', array( 'name' => $names['jumuah'], 'begins' => null, 'jamaah' => array(), 'list' => $day['jumuah'], 'stamp' => null ) );
				$rows['dhuhr']['name'] = $names['dhuhr'];
			}
		}

		// Next prayer (today only).
		$next      = null;
		$tomorrow  = null;
		if ( $is_today && '1' === $options['show_next'] ) {
			foreach ( array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ) as $key ) {
				if ( isset( $rows[ $key ] ) && null !== $rows[ $key ]['stamp'] && $rows[ $key ]['stamp'] > $now ) {
					$next = $key;
					break;
				}
			}
			$t_date = ( new DateTime( sprintf( '%04d-%02d-%02d', $y, $m, $d ), $location['timezone'] ) )->modify( '+1 day' );
			$t_day  = $this->day( array( (int) $t_date->format( 'Y' ), (int) $t_date->format( 'n' ), (int) $t_date->format( 'j' ) ) );
			$tomorrow = array(
				'name' => $names['fajr'],
				'ts'   => $t_day['stamps']['fajr'],
			);
		}

		// When the card must be rebuilt: next midnight, or Maghrib if the Hijri date changes then.
		$refresh = $day['next_midnight'];
		if ( '1' === $options['show_hijri'] && '1' === $options['hijri_maghrib'] && null !== $day['stamps']['maghrib'] && $day['stamps']['maghrib'] > $now ) {
			$refresh = min( $refresh, $day['stamps']['maghrib'] );
		}

		$data = array(
			'layout'   => $args['layout'],
			'scheme'   => $args['scheme'],
			'lang'     => $args['lang'],
			'next'     => $lang['next'],
			'h'        => $lang['hours'],
			'min'      => $lang['minutes'],
			'digits'   => $lang['digits'],
			'tomorrow' => $tomorrow,
		);

		$classes = array( 'salat-times', 'salat-times--' . $args['layout'], 'salat-times--' . $args['scheme'] );
		$html    = sprintf(
			'<div class="%1$s" lang="%2$s"%3$s data-st="%4$s"%5$s%6$s>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $lang['code'] ),
			empty( $lang['rtl'] ) ? '' : ' dir="rtl"',
			esc_attr( wp_json_encode( $data ) ),
			$is_today && null === $args['date'] ? sprintf( ' data-st-refresh="%d"', (int) $refresh ) : '',
			$wrapper_attributes
		);

		// Header: place and dates.
		$html .= '<div class="salat-times__head">';
		if ( '' !== $location['name'] ) {
			$html .= '<div class="salat-times__place">' . esc_html( $location['name'] ) . '</div>';
		}
		if ( '1' === $options['show_date'] ) {
			$html .= '<div class="salat-times__date">' . esc_html( self::format_date( $day['date'], $weekday, 'l, j F Y', $lang ) ) . '</div>';
		}
		if ( '1' === $options['show_hijri'] ) {
			$html .= '<div class="salat-times__hijri">' . esc_html( $this->hijri_text( $day, $lang ) ) . '</div>';
		}
		$html .= '</div>';

		if ( $is_today && '1' === $options['show_next'] ) {
			$html .= '<div class="salat-times__next" aria-live="polite">' . esc_html( $this->countdown_text( $next ? $rows[ $next ]['name'] : $tomorrow['name'], $next ? $rows[ $next ]['stamp'] : $tomorrow['ts'], $lang, $now ) ) . '</div>';
		}

		if ( 'bar' === $args['layout'] ) {
			$html .= '<ul class="salat-times__list">';
			foreach ( $rows as $key => $row ) {
				$html .= sprintf(
					'<li class="salat-times__item salat-times__item--%1$s%2$s"%3$s><span class="salat-times__name">%4$s</span> <span class="salat-times__time">%5$s</span>%6$s</li>',
					esc_attr( $key ),
					$key === $next ? ' is-next' : '',
					$this->row_data( $key, $row ),
					esc_html( $row['name'] ),
					esc_html( $this->row_begins( $key, $row, $lang ) ),
					$row['jamaah'] && null !== $row['jamaah'][0] ? '<span class="salat-times__jamaah">' . esc_html( $this->time_list( $row['jamaah'], $lang, $key ) ) . '</span>' : ''
				);
			}
			$html .= '</ul>';
		} else {
			$html .= '<table class="salat-times__table"><thead><tr>';
			$html .= '<th scope="col">' . esc_html( $lang['headings']['prayer'] ) . '</th>';
			$html .= '<th scope="col">' . esc_html( $lang['headings']['begins'] ) . '</th>';
			if ( $has_jamaah ) {
				$html .= '<th scope="col">' . esc_html( $lang['headings']['jamaah'] ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
			foreach ( $rows as $key => $row ) {
				$cells = '<td>' . esc_html( $this->row_begins( $key, $row, $lang ) ) . '</td>';
				if ( $has_jamaah ) {
					$cells .= '<td>' . esc_html( $row['jamaah'] && null !== $row['jamaah'][0] ? $this->time_list( $row['jamaah'], $lang, $key ) : '' ) . '</td>';
				}
				$html .= sprintf(
					'<tr class="salat-times__row salat-times__row--%1$s%2$s"%3$s><th scope="row">%4$s</th>%5$s</tr>',
					esc_attr( $key ),
					$key === $next ? ' is-next' : '',
					$this->row_data( $key, $row ),
					esc_html( $row['name'] ),
					$cells
				);
			}
			$html .= '</tbody></table>';
		}
		$html .= '</div>';

		$this->enqueue_front( $is_today );

		/**
		 * Filters the prayer times HTML.
		 *
		 * @param string $html HTML.
		 * @param array  $day  The day's times (see Salat_Times::day()).
		 * @param array  $args Display arguments.
		 */
		return apply_filters( 'salat_times_html', $html, $day, $args );
	}

	/**
	 * Data attributes for rows that count down.
	 *
	 * @param string $key Row key.
	 * @param array  $row Row.
	 * @return string
	 */
	private function row_data( $key, array $row ) {
		if ( ! in_array( $key, array( 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ), true ) || null === $row['stamp'] ) {
			return '';
		}
		return sprintf( ' data-st-ts="%d" data-st-name="%s"', (int) $row['stamp'], esc_attr( $row['name'] ) );
	}

	/**
	 * Begin time text for a row (Jumu'ah row without a Jama'ah column lists its times).
	 *
	 * @param string $key  Row key.
	 * @param array  $row  Row.
	 * @param array  $lang Language.
	 * @return string
	 */
	private function row_begins( $key, array $row, array $lang ) {
		if ( isset( $row['list'] ) ) {
			return $this->time_list( $row['list'], $lang, 'jumuah' );
		}
		return $this->format_time( $row['begins'], $lang, $key );
	}

	/**
	 * Several times, joined.
	 *
	 * @param int[]  $times  Minutes.
	 * @param array  $lang   Language.
	 * @param string $prayer Prayer key.
	 * @return string
	 */
	private function time_list( array $times, array $lang, $prayer ) {
		$out = array();
		foreach ( $times as $minutes ) {
			$out[] = $this->format_time( $minutes, $lang, $prayer );
		}
		return implode( ' · ', $out );
	}

	/**
	 * Insert an item after a key.
	 *
	 * @param array  $array Array.
	 * @param string $after Key.
	 * @param string $key   New key.
	 * @param mixed  $value Value.
	 * @return array
	 */
	private function insert_after( array $array, $after, $key, $value ) {
		$out = array();
		foreach ( $array as $k => $v ) {
			$out[ $k ] = $v;
			if ( $k === $after ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * "Asr in 1 h 12 min".
	 *
	 * @param string $name  Prayer name.
	 * @param int    $stamp Unix time of the prayer.
	 * @param array  $lang  Language.
	 * @param int    $now   Unix time now.
	 * @return string
	 */
	public function countdown_text( $name, $stamp, array $lang, $now ) {
		$minutes = max( 0, (int) ceil( ( (int) $stamp - $now ) / 60 ) );
		$hours   = intdiv( $minutes, 60 );
		$rest    = $minutes % 60;
		$left    = $hours ? self::digits( $hours, $lang ) . ' ' . $lang['hours'] . ' ' : '';
		$left   .= self::digits( $rest, $lang ) . ' ' . $lang['minutes'];
		return sprintf( $lang['next'], $name, $left );
	}

	/* ---------------------------------------------------------------------
	 * Monthly timetable
	 * ------------------------------------------------------------------ */

	/**
	 * A month's timetable as HTML.
	 *
	 * @param array  $args               lang, year, month, nav.
	 * @param string $wrapper_attributes Extra attributes (already escaped).
	 * @return string
	 */
	public function render_timetable( array $args = array(), $wrapper_attributes = '' ) {
		$options = $this->get_options();
		$lang    = $this->language( isset( $args['lang'] ) ? sanitize_key( (string) $args['lang'] ) : '' );
		$today   = $this->today();
		$year    = isset( $args['year'] ) ? (int) $args['year'] : 0;
		$month   = isset( $args['month'] ) ? (int) $args['month'] : 0;
		if ( $year < 1900 || $year > 2200 || $month < 1 || $month > 12 ) {
			list( $year, $month ) = $today;
		}
		$nav      = ! isset( $args['nav'] ) || ! in_array( $args['nav'], array( false, 0, '0', 'no', 'false' ), true );
		$location = $this->location();
		$days     = (int) gmdate( 't', gmmktime( 0, 0, 0, $month, 1, $year ) );
		$columns  = array( 'fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha' );
		if ( '1' === $options['show_imsak'] ) {
			array_unshift( $columns, 'imsak' );
		}

		$title = self::format_date( array( $year, $month, 1 ), 0, 'F Y', $lang );
		$prev  = 1 === $month ? array( $year - 1, 12 ) : array( $year, $month - 1 );
		$next  = 12 === $month ? array( $year + 1, 1 ) : array( $year, $month + 1 );

		$html  = sprintf( '<div class="salat-timetable salat-times--%s" lang="%s"%s%s>', esc_attr( $options['scheme'] ), esc_attr( $lang['code'] ), empty( $lang['rtl'] ) ? '' : ' dir="rtl"', $wrapper_attributes );
		$html .= '<div class="salat-timetable__head">';
		if ( $nav ) {
			$html .= $this->month_link( $prev, $lang, 'prev' );
		}
		$html .= '<div class="salat-timetable__title"><span class="salat-timetable__month">' . esc_html( $title ) . '</span>' . ( '' !== $location['name'] ? '<span class="salat-timetable__place">' . esc_html( $location['name'] ) . '</span>' : '' ) . '</div>';
		if ( $nav ) {
			$html .= $this->month_link( $next, $lang, 'next' );
		}
		$html .= '</div>';

		$html .= '<div class="salat-timetable__scroll"><table class="salat-timetable__table"><thead><tr>';
		$html .= '<th scope="col">' . esc_html( $lang['table']['date'] ) . '</th>';
		if ( '1' === $options['show_hijri'] ) {
			$html .= '<th scope="col" class="salat-timetable__hijri-col">' . esc_html( $lang['table']['hijri'] ) . '</th>';
		}
		foreach ( $columns as $key ) {
			$html .= '<th scope="col">' . esc_html( $lang['prayers'][ $key ] ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';

		for ( $d = 1; $d <= $days; $d++ ) {
			$day     = $this->day( array( $year, $month, $d ) );
			$jdn     = Salat_Times_Hijri::gregorian_to_jdn( $year, $month, $d );
			$weekday = Salat_Times_Hijri::weekday( $jdn );
			$classes = array();
			if ( array( $year, $month, $d ) === $today ) {
				$classes[] = 'is-today';
			}
			if ( 5 === $weekday ) {
				$classes[] = 'is-friday';
			}
			$html .= sprintf( '<tr%s%s>', $classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : '', in_array( 'is-today', $classes, true ) ? ' aria-current="date"' : '' );
			$html .= '<th scope="row">' . esc_html( self::format_date( array( $year, $month, $d ), $weekday, 'j D', $lang ) ) . '</th>';
			if ( '1' === $options['show_hijri'] ) {
				$hijri = Salat_Times_Hijri::jdn_to_hijri( $jdn + (int) $options['hijri_adjust'] );
				$html .= '<td class="salat-timetable__hijri-col">' . esc_html( self::format_date( $hijri, $weekday, 'j F', $lang, true ) ) . '</td>';
			}
			foreach ( $columns as $key ) {
				$html .= '<td>' . esc_html( $this->format_time( $day['times'][ $key ], $lang, $key, true ) ) . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
		$html .= '<p class="salat-timetable__foot"><button type="button" class="salat-timetable__print" data-st-print>' . esc_html( $lang['table']['print'] ) . '</button></p>';
		$html .= '</div>';

		$this->enqueue_front( true );

		/**
		 * Filters the monthly timetable HTML.
		 *
		 * @param string $html  HTML.
		 * @param int    $year  Year.
		 * @param int    $month Month.
		 */
		return apply_filters( 'salat_times_timetable_html', $html, $year, $month );
	}

	/**
	 * Previous/next month link (?st_month=2026-12).
	 *
	 * @param int[]  $target [ year, month ].
	 * @param array  $lang   Language.
	 * @param string $dir    prev or next.
	 * @return string
	 */
	private function month_link( array $target, array $lang, $dir ) {
		$name  = self::format_date( array( $target[0], $target[1], 1 ), 0, 'F Y', $lang );
		$label = 'prev' === $dir
			/* translators: %s: month and year */
			? sprintf( __( 'Previous month: %s', 'salat-times' ), $name )
			/* translators: %s: month and year */
			: sprintf( __( 'Next month: %s', 'salat-times' ), $name );
		return sprintf(
			'<a class="salat-timetable__nav salat-timetable__%1$s" href="%2$s" rel="nofollow" aria-label="%3$s" title="%4$s">%5$s</a>',
			esc_attr( $dir ),
			esc_url( add_query_arg( 'st_month', sprintf( '%04d-%02d', $target[0], $target[1] ) ) ),
			esc_attr( $label ),
			esc_attr( $name ),
			'prev' === $dir ? '‹' : '›'
		);
	}

	/**
	 * Month asked for with ?st_month=YYYY-MM.
	 *
	 * @return int[] [ year, month ] or [ 0, 0 ].
	 */
	private static function requested_month() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$value = isset( $_GET['st_month'] ) ? sanitize_text_field( wp_unslash( $_GET['st_month'] ) ) : '';
		return preg_match( '/^(\d{4})-(\d{2})$/', $value, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( 0, 0 );
	}

	/* ---------------------------------------------------------------------
	 * Shortcodes
	 * ------------------------------------------------------------------ */

	/**
	 * Register shortcodes, including the 3.x name.
	 */
	public function register_shortcodes() {
		add_shortcode( 'salat_times', array( $this, 'shortcode_times' ) );
		add_shortcode( 'daily_salat_times', array( $this, 'shortcode_times' ) );
		add_shortcode( 'salat_timetable', array( $this, 'shortcode_timetable' ) );
	}

	/**
	 * [salat_times layout="table|card|bar" lang="" scheme="" date="YYYY-MM-DD"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function shortcode_times( $atts ) {
		$atts = shortcode_atts(
			array(
				'layout' => '',
				'lang'   => '',
				'scheme' => '',
				'date'   => '',
			),
			$atts,
			'salat_times'
		);
		return $this->render_times( $atts );
	}

	/**
	 * [salat_timetable lang="" month="YYYY-MM" nav="yes|no"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function shortcode_timetable( $atts ) {
		$atts = shortcode_atts(
			array(
				'lang'  => '',
				'month' => '',
				'nav'   => 'yes',
			),
			$atts,
			'salat_timetable'
		);
		list( $year, $month ) = self::requested_month();
		if ( ! $year && preg_match( '/^(\d{4})-(\d{1,2})$/', trim( $atts['month'] ), $m ) ) {
			$year  = (int) $m[1];
			$month = (int) $m[2];
		}
		return $this->render_timetable(
			array(
				'lang'  => $atts['lang'],
				'year'  => $year,
				'month' => $month,
				'nav'   => $atts['nav'],
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	/**
	 * Register the front-end style and script.
	 */
	public function register_assets() {
		wp_register_style( 'salat-times', SALAT_TIMES_URL . 'assets/css/salat-times.css', array(), SALAT_TIMES_VERSION );
		wp_register_script(
			'salat-times',
			SALAT_TIMES_URL . 'assets/js/salat-times.js',
			array(),
			SALAT_TIMES_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'salat-times', 'var salatTimesData = ' . wp_json_encode( array( 'rest' => esc_url_raw( rest_url( self::REST_NAMESPACE . '/' ) ) ) ) . ';', 'before' );
	}

	/**
	 * Load the style, and the script when needed.
	 *
	 * @param bool $script Also load the script.
	 */
	public function enqueue_front( $script = true ) {
		if ( ! wp_style_is( 'salat-times', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'salat-times' );
		if ( $script ) {
			wp_enqueue_script( 'salat-times' );
		}
	}

	/**
	 * Load the style in the page head when the post uses a shortcode.
	 */
	public function enqueue_for_shortcodes() {
		$post = is_singular() ? get_post() : null;
		if ( ! $post ) {
			return;
		}
		foreach ( array( 'salat_times', 'daily_salat_times', 'salat_timetable' ) as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				wp_enqueue_style( 'salat-times' );
				return;
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Blocks and widgets
	 * ------------------------------------------------------------------ */

	/**
	 * Register the Prayer Times and Monthly Timetable blocks.
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'salat-times-blocks',
			SALAT_TIMES_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			SALAT_TIMES_VERSION,
			true
		);
		$languages = array();
		foreach ( salat_times_language_presets() as $code => $language ) {
			$languages[ $code ] = $language['name'];
		}
		wp_add_inline_script(
			'salat-times-blocks',
			'var salatTimesBlocks = ' . wp_json_encode(
				array(
					'languages' => $languages,
					'layouts'   => salat_times_layout_names(),
					'schemes'   => salat_times_scheme_names(),
				)
			) . ';',
			'before'
		);
		wp_set_script_translations( 'salat-times-blocks', 'salat-times' );

		register_block_type( SALAT_TIMES_DIR . 'blocks/prayer-times', array( 'render_callback' => array( $this, 'render_times_block' ) ) );
		register_block_type( SALAT_TIMES_DIR . 'blocks/timetable', array( 'render_callback' => array( $this, 'render_timetable_block' ) ) );
	}

	/**
	 * Server render: Prayer Times block.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public function render_times_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes(),
			$this->render_times(
				array(
					'layout' => $attributes['layout'] ?? '',
					'lang'   => $attributes['lang'] ?? '',
					'scheme' => $attributes['scheme'] ?? '',
				)
			)
		);
	}

	/**
	 * Server render: Monthly Timetable block.
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public function render_timetable_block( $attributes ) {
		$attributes           = is_array( $attributes ) ? $attributes : array();
		list( $year, $month ) = self::requested_month();
		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes(),
			$this->render_timetable(
				array(
					'lang'  => $attributes['lang'] ?? '',
					'nav'   => $attributes['nav'] ?? true,
					'year'  => $year,
					'month' => $month,
				)
			)
		);
	}

	/**
	 * Register the widget, and the 3.x widget if a sidebar still uses it.
	 */
	public function register_widgets() {
		register_widget( 'Salat_Times_Widget' );
		$options = $this->get_options();
		if ( isset( $options['legacy_widget_title'] ) ) {
			wp_register_sidebar_widget(
				'daily_salat_times',
				__( 'Daily Salat Times (old)', 'salat-times' ),
				array( $this, 'render_legacy_widget' ),
				array( 'description' => __( 'The widget from version 3. Replace it with the new Salat Times widget.', 'salat-times' ) )
			);
		}
	}

	/**
	 * In the block widget editor, offer only the blocks.
	 *
	 * @param string[] $widget_types Hidden widget IDs.
	 * @return string[]
	 */
	public function hide_widget_from_block_inserter( $widget_types ) {
		$widget_types[] = 'salat_times_widget';
		return $widget_types;
	}

	/**
	 * Output of the 3.x widget.
	 *
	 * @param array $args Sidebar arguments.
	 */
	public function render_legacy_widget( $args ) {
		$title = (string) ( $this->get_options()['legacy_widget_title'] ?? '' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo $this->render_times(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/* ---------------------------------------------------------------------
	 * REST API
	 * ------------------------------------------------------------------ */

	/**
	 * Routes: the daily card (public, read-only) and the settings preview.
	 */
	public function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/times',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'layout' => array( 'type' => 'string' ),
					'lang'   => array( 'type' => 'string' ),
					'scheme' => array( 'type' => 'string' ),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					return rest_ensure_response(
						array(
							'html' => $this->render_times(
								array(
									'layout' => (string) $request->get_param( 'layout' ),
									'lang'   => (string) $request->get_param( 'lang' ),
									'scheme' => (string) $request->get_param( 'scheme' ),
								)
							),
						)
					);
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/timezone',
			array(
				'methods'             => 'GET',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'lat'     => array(
						'type'     => 'number',
						'minimum'  => -90,
						'maximum'  => 90,
						'required' => true,
					),
					'lng'     => array(
						'type'     => 'number',
						'minimum'  => -180,
						'maximum'  => 180,
						'required' => true,
					),
					'country' => array(
						'type'    => 'string',
						'pattern' => '^[A-Za-z]{2}$',
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$timezone = self::nearest_timezone( (float) $request->get_param( 'lat' ), (float) $request->get_param( 'lng' ), (string) $request->get_param( 'country' ) );
					return rest_ensure_response(
						array(
							'timezone' => $timezone === wp_timezone_string() ? '' : $timezone,
							'name'     => $timezone,
						)
					);
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$options = self::sanitize_options( (array) $request->get_param( 'options' ) );
					$this->set_options_for_preview( $options );
					$lang     = $this->language();
					$preset   = salat_times_language_presets()[ $lang['code'] ];
					$day      = $this->day();
					$response = array(
						'html'     => $this->render_times(),
						'defaults' => $preset['prayers'] + $preset['headings'],
						'rtl'      => ! empty( $lang['rtl'] ),
						'notice'   => $day['missing'] ? __( "The manual timetable has no row for today, so today's times are calculated.", 'salat-times' ) : '',
					);
					$this->flush_cache();
					return rest_ensure_response( $response );
				},
			)
		);
	}
}
