<?php
/**
 * Plugin Name:       Salat Times
 * Plugin URI:        https://wordpress.org/plugins/salat-times/
 * Description:       Daily prayer (salat, namaz) times and a monthly timetable for any place, with 15 calculation methods, Jama'ah times, a countdown to the next prayer and seven languages. Shortcodes, blocks and a widget.
 * Version:           4.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            ALI IMRAN
 * Author URI:        https://imran.link/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       salat-times
 *
 * @package Salat_Times
 */

defined( 'ABSPATH' ) || exit;

define( 'SALAT_TIMES_VERSION', '4.0.0' );
define( 'SALAT_TIMES_FILE', __FILE__ );
define( 'SALAT_TIMES_DIR', plugin_dir_path( __FILE__ ) );
define( 'SALAT_TIMES_URL', plugin_dir_url( __FILE__ ) );

require_once SALAT_TIMES_DIR . 'includes/languages.php';
require_once SALAT_TIMES_DIR . 'includes/cities.php';
require_once SALAT_TIMES_DIR . 'includes/class-salat-times-calculator.php';
require_once SALAT_TIMES_DIR . 'includes/class-salat-times-hijri.php';
require_once SALAT_TIMES_DIR . 'includes/class-salat-times.php';
require_once SALAT_TIMES_DIR . 'includes/class-salat-times-widget.php';
require_once SALAT_TIMES_DIR . 'includes/functions.php';

Salat_Times::instance();

if ( is_admin() ) {
	require_once SALAT_TIMES_DIR . 'includes/class-salat-times-import.php';
	require_once SALAT_TIMES_DIR . 'includes/admin.php';
}
