<?php
/**
 * Plugin Name: LIT Learning Platform
 * Description: Leaders in Training: courses that open week by week, with student, instructor and admin areas.
 * Version: 3.15.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Leaders in Training
 * License: GPL-2.0-or-later
 * Text Domain: lit-lms
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'LIT_VERSION', '3.15.0' );
define( 'LIT_FILE', __FILE__ );
define( 'LIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'LIT_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'db', 'helpers', 'images', 'empty', 'faces', 'guard', 'signin', 'access', 'paths', 'questions', 'content', 'approval', 'notify', 'site', 'extras', 'qr', 'people', 'actions', 'router', 'mcp', 'updates', 'demo', 'wpadmin' ) as $lit_part ) {
	require_once LIT_DIR . 'inc/' . $lit_part . '.php';
}

register_activation_hook( __FILE__, 'lit_activate' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'lit_tick' );
	flush_rewrite_rules();
} );
