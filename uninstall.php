<?php
/**
 * Deleting the plugin keeps courses and student work, so removing it by accident
 * loses nothing. Add  define( 'LIT_DELETE_EVERYTHING', true );  to wp-config.php first
 * if you really want everything gone.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) || ! defined( 'LIT_DELETE_EVERYTHING' ) || ! LIT_DELETE_EVERYTHING ) { return; }
global $wpdb;
foreach ( array( 'courses', 'paths', 'path_members', 'editors', 'weeks', 'items', 'groups', 'enrolments', 'progress', 'submissions', 'requests', 'notices', 'messages', 'posts', 'notes', 'history' ) as $t ) { $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}lit_$t" ); } // phpcs:ignore
foreach ( array( 'lit_settings', 'lit_db_version', 'lit_mcp', 'lit_demo', 'lit_setup_done', 'lit_site', 'lit_update_repo' ) as $o ) { delete_option( $o ); }
foreach ( array( 'lit_student', 'lit_instructor', 'lit_admin' ) as $r ) { remove_role( $r ); }
