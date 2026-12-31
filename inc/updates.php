<?php
/**
 * Lets the site fetch new versions of this plugin from a public GitHub repository, so nobody
 * has to upload a zip. Whoever controls the repository controls the code on this website, so
 * only a WordPress administrator can choose it, on the plugin's page in the dashboard.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_update_repo() {
	$r = (string) get_option( 'lit_update_repo', '' );
	return preg_match( '~^[A-Za-z0-9][A-Za-z0-9-]{0,38}/[A-Za-z0-9._-]{1,100}$~', $r ) ? $r : '';
}

/** The newest version in the repository, or an error. */
function lit_latest( $fresh = false ) {
	$repo = lit_update_repo();
	if ( ! $repo ) { return new WP_Error( 'lit', 'No update source has been set.' ); }
	$got = $fresh ? false : get_transient( 'lit_latest' );
	if ( is_array( $got ) && $got['repo'] === $repo ) { return $got; }
	$base = apply_filters( 'lit_update_base', array( 'file' => "https://raw.githubusercontent.com/$repo/main/lit-lms.php?t=" . time(), 'zip' => "https://github.com/$repo/archive/refs/heads/main.zip" ), $repo );
	$r = wp_remote_get( $base['file'], array( 'timeout' => 15, 'limit_response_size' => 20000 ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) || ! preg_match( '/^ \* Version: (\d+\.\d+\.\d+)\s*$/m', wp_remote_retrieve_body( $r ), $m ) ) {
		return new WP_Error( 'lit', 'The update source could not be read. Check that the repository is public and has lit-lms.php at the top level of its main branch.' );
	}
	$got = array( 'repo' => $repo, 'version' => $m[1], 'zip' => $base['zip'] );
	set_transient( 'lit_latest', $got, 30 * MINUTE_IN_SECONDS );
	return $got;
}

add_filter( 'site_transient_update_plugins', function ( $t ) {
	if ( ! is_object( $t ) || ! lit_update_repo() ) { return $t; }
	$l = get_transient( 'lit_latest' );
	if ( ! is_array( $l ) || $l['repo'] !== lit_update_repo() ) { return $t; }
	$f    = plugin_basename( LIT_FILE );
	$item = (object) array( 'id' => 'lit-lms', 'slug' => 'lit-lms', 'plugin' => $f, 'new_version' => $l['version'], 'url' => 'https://github.com/' . $l['repo'], 'package' => $l['zip'] );
	if ( version_compare( $l['version'], LIT_VERSION, '>' ) ) { $t->response[ $f ] = $item; unset( $t->no_update[ $f ] ); }
	else { $t->no_update[ $f ] = $item; unset( $t->response[ $f ] ); }
	return $t;
} );

// GitHub names the folder inside the zip after the branch. WordPress needs the plugin's own folder name.
add_filter( 'upgrader_source_selection', function ( $source, $remote, $up, $extra ) {
	global $wp_filesystem;
	if ( is_wp_error( $source ) || ( $extra['plugin'] ?? '' ) !== plugin_basename( LIT_FILE ) ) { return $source; }
	if ( ! $wp_filesystem->exists( trailingslashit( $source ) . 'lit-lms.php' ) || ! $wp_filesystem->exists( trailingslashit( $source ) . 'inc/access.php' ) ) { return new WP_Error( 'lit', 'The update does not look like the LIT plugin, so it was not installed.' ); }
	$to = trailingslashit( $remote ) . dirname( plugin_basename( LIT_FILE ) ) . '/';
	return trailingslashit( $source ) === $to || $wp_filesystem->move( $source, $to ) ? $to : new WP_Error( 'lit', 'The update could not be unpacked.' );
}, 10, 4 );

add_filter( 'auto_update_plugin', function ( $yes, $item ) { return isset( $item->plugin ) && plugin_basename( LIT_FILE ) === $item->plugin && lit_update_repo() ? true : $yes; }, 10, 2 );

/** Look for a new version every hour, and install it. */
add_action( 'lit_tick', function () {
	if ( ! lit_update_repo() || get_transient( 'lit_update_wait' ) ) { return; }
	set_transient( 'lit_update_wait', 1, HOUR_IN_SECONDS );
	lit_install_update();
}, 20 );

/** Install the newest version now. Returns a sentence saying what happened, or an error. */
function lit_install_update() {
	$l = lit_latest( true );
	if ( is_wp_error( $l ) ) { return $l; }
	if ( version_compare( $l['version'], LIT_VERSION, '<=' ) ) { return 'This site already has the newest version, ' . LIT_VERSION . '.'; }
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$file = plugin_basename( LIT_FILE );
	$t    = get_site_transient( 'update_plugins' );
	if ( ! is_object( $t ) ) { $t = (object) array( 'last_checked' => time(), 'response' => array(), 'no_update' => array(), 'checked' => array() ); }
	set_site_transient( 'update_plugins', $t );
	// Keep a copy, so a version that does not work can be put back.
	global $wp_filesystem;
	if ( 'direct' !== get_filesystem_method( array(), WP_PLUGIN_DIR ) || ! WP_Filesystem() ) { return new WP_Error( 'lit', 'This hosting does not let plugins update themselves. Upload the new version by hand.' ); }
	$dir  = trailingslashit( WP_PLUGIN_DIR ) . dirname( $file );
	// Not inside wp-content/upgrade: WordPress empties that folder at the start of an update.
	$keep = trailingslashit( WP_CONTENT_DIR ) . 'lit-safety-copy-' . strtolower( wp_generate_password( 12, false ) );
	wp_mkdir_p( $keep );
	if ( is_wp_error( copy_dir( $dir, $keep ) ) || ! is_file( $keep . '/lit-lms.php' ) ) { $wp_filesystem->delete( $keep, true ); return new WP_Error( 'lit', 'A safety copy could not be made, so nothing was changed.' ); }

	$up = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
	$r  = $up->upgrade( $file );
	$ok = true === $r && is_file( $dir . '/lit-lms.php' );
	lit_stay_active( $file );
	if ( $ok ) {
		// Open a page of the site with the new version. A crash means it goes back.
		$try = wp_remote_get( lit_url( 'login', array( 'check' => time() ) ), array( 'timeout' => 20, 'sslverify' => false ) );
		$ok  = is_wp_error( $try ) || wp_remote_retrieve_response_code( $try ) < 500;
		$why = 'The new version did not work on this site, so the old one was put back.';
	} else {
		$why = is_wp_error( $r ) ? $r->get_error_message() : ( is_wp_error( $up->skin->result ?? null ) ? $up->skin->result->get_error_message() : 'The update could not be installed, so nothing was changed.' );
	}
	if ( ! $ok && is_file( $keep . '/lit-lms.php' ) ) {
		$wp_filesystem->delete( $dir, true );
		wp_mkdir_p( $dir );
		copy_dir( $keep, $dir );
		if ( function_exists( 'wp_opcache_invalidate_directory' ) ) { wp_opcache_invalidate_directory( $dir ); }
	}
	$wp_filesystem->delete( $keep, true );
	return $ok ? 'Updated from ' . LIT_VERSION . ' to ' . $l['version'] . '.' : new WP_Error( 'lit', $why );
}

/** WordPress switches a plugin off while updating it, and leaves it off if the update fails. */
function lit_stay_active( $file ) {
	wp_cache_delete( 'alloptions', 'options' );
	$on = (array) get_option( 'active_plugins', array() );
	if ( ! in_array( $file, $on, true ) && ! ( is_multisite() && is_plugin_active_for_network( $file ) ) ) {
		$on[] = $file;
		sort( $on );
		update_option( 'active_plugins', $on );
	}
	if ( ! wp_next_scheduled( 'lit_tick' ) ) { wp_schedule_event( time() + 300, 'lit_five', 'lit_tick' ); }
}
