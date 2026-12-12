<?php
/**
 * Remove the plugin's settings when it is deleted.
 *
 * @package Salat_Times
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'salat_times', 'salat_times_manual', 'st_options', 'widget_salat_times_widget', 'salat_times_upgraded_from_3' ) as $salat_times_option ) {
	delete_option( $salat_times_option );
}
