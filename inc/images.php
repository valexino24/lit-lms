<?php
/**
 * Light copies of pictures. A cover uploaded as a two megabyte PNG is shown on a card a few hundred
 * pixels wide, so each picture gets small WebP copies and the browser picks the one that fits.
 * Originals are never changed or removed. Copies live in uploads/lit-img and can be deleted at any time.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const LIT_PIC_WIDTHS = array( 480, 960, 1600 );

/** The file on this server behind a picture's address, or '' when it is somewhere else. */
function lit_pic_file( $url ) {
	$up   = wp_upload_dir();
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$base = trailingslashit( (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH ) );
	$host = wp_parse_url( (string) $url, PHP_URL_HOST );
	if ( $host && preg_replace( '/^www\./', '', $host ) !== preg_replace( '/^www\./', '', (string) wp_parse_url( $up['baseurl'], PHP_URL_HOST ) ) ) { return ''; }
	if ( 0 !== strpos( $path, $base ) || ! preg_match( '/\.(jpe?g|png|webp)$/i', $path ) ) { return ''; }
	$file = realpath( trailingslashit( $up['basedir'] ) . rawurldecode( substr( $path, strlen( $base ) ) ) );
	return $file && 0 === strpos( $file, trailingslashit( realpath( $up['basedir'] ) ) ) && is_file( $file ) ? $file : '';
}

/** Where the copies of a file go. A changed file gets a new name, so nobody sees an old copy. */
function lit_pic_stem( $file ) { return 'lit-img/' . substr( md5( $file . '|' . filemtime( $file ) . '|' . filesize( $file ) ), 0, 16 ); }

/** The copies that exist: width => address. */
function lit_pic_copies( $file ) {
	static $seen = array();
	if ( isset( $seen[ $file ] ) ) { return $seen[ $file ]; }
	$up   = wp_upload_dir();
	$stem = lit_pic_stem( $file );
	$out  = array();
	foreach ( glob( trailingslashit( $up['basedir'] ) . $stem . '-*.*' ) ?: array() as $f ) { if ( preg_match( '/-(\d+)\.(webp|jpg)$/', $f, $m ) ) { $out[ (int) $m[1] ] = set_url_scheme( trailingslashit( $up['baseurl'] ) . $stem . '-' . $m[1] . '.' . $m[2] ); } }
	ksort( $out );
	if ( $out ) { $seen[ $file ] = $out; }
	return $out;
}

/** Make the copies of one file. Returns how many there are. */
function lit_pic_make( $file ) {
	if ( ! $file ) { return 0; }
	$have = lit_pic_copies( $file );
	if ( $have ) { return count( $have ); }
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'lit-img';
	if ( ! wp_mkdir_p( $dir ) ) { return 0; }
	if ( ! file_exists( $dir . '/.htaccess' ) ) { @file_put_contents( $dir . '/.htaccess', "<IfModule mod_headers.c>\nHeader set Cache-Control \"public, max-age=31536000, immutable\"\n</IfModule>\n" ); } // phpcs:ignore
	$size = @getimagesize( $file ); // phpcs:ignore
	if ( ! $size || $size[0] * $size[1] > 50000000 ) { return 0; }
	$web  = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	if ( ! $web && 'image/png' === $size['mime'] ) { return 0; } // A JPG copy would lose a see-through background.
	wp_raise_memory_limit( 'image' );
	$list = array_filter( LIT_PIC_WIDTHS, function ( $w ) use ( $size ) { return $w < $size[0]; } );
	$list[] = min( 1600, $size[0] );
	$n = 0;
	foreach ( array_unique( $list ) as $w ) {
		$ed = wp_get_image_editor( $file );
		if ( is_wp_error( $ed ) ) { return $n; }
		$ed->set_quality( 80 );
		if ( $w < $size[0] && is_wp_error( $ed->resize( $w, null ) ) ) { continue; }
		$to  = trailingslashit( $up['basedir'] ) . lit_pic_stem( $file ) . '-' . $w . ( $web ? '.webp' : '.jpg' );
		$ok  = $ed->save( $to . '.part', $web ? 'image/webp' : 'image/jpeg' );
		if ( ! is_wp_error( $ok ) && is_file( $ok['path'] ) && rename( $ok['path'], $to ) ) { $n++; } // phpcs:ignore
	}
	return $n;
}

/** Pictures seen without copies are done after the page has been sent, a few at a time. */
function lit_pic_later( $file ) {
	static $on = false;
	$GLOBALS['lit_pic_todo'][ $file ] = 1;
	if ( $on ) { return; }
	$on = true;
	add_action( 'shutdown', function () {
		if ( get_transient( 'lit_pic_busy' ) ) { return; }
		set_transient( 'lit_pic_busy', 1, 120 );
		if ( function_exists( 'litespeed_finish_request' ) ) { litespeed_finish_request(); } elseif ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); }
		ignore_user_abort( true );
		foreach ( array_slice( array_keys( $GLOBALS['lit_pic_todo'] ), 0, 8 ) as $f ) {
			// One that cannot be done is not tried again on every visit.
			$key = 'lit_pic_no_' . md5( $f );
			if ( get_transient( $key ) ) { continue; }
			set_transient( $key, 1, DAY_IN_SECONDS ); // Set first, so a picture the server chokes on is left alone.
			try { if ( lit_pic_make( $f ) ) { delete_transient( $key ); } } catch ( Throwable $e ) { unset( $e ); }
		}
		delete_transient( 'lit_pic_busy' );
	}, 1 );
}

/** Every copy of a picture: width => address. Empty until they are ready. */
function lit_pic_set( $v ) {
	if ( 0 === strpos( (string) $v, 'photo:' ) ) {
		$n   = basename( substr( $v, 6 ) );
		$big = LIT_DIR . 'assets/photos/' . $n . '.webp';
		if ( ! is_file( LIT_DIR . 'assets/photos/' . $n . '-480.webp' ) || ! is_file( $big ) ) { return array(); }
		$size = getimagesize( $big );
		return array( 480 => LIT_URL . 'assets/photos/' . $n . '-480.webp', $size[0] => LIT_URL . 'assets/photos/' . $n . '.webp' );
	}
	$file = lit_pic_file( $v );
	if ( ! $file ) { return array(); }
	$set = lit_pic_copies( $file );
	if ( ! $set ) { lit_pic_later( $file ); }
	return $set;
}

/** An <img> that loads the smallest copy that is sharp enough. $sizes says how wide it is shown. */
function lit_pic( $v, $sizes = '(max-width:47.99rem) 100vw, 24rem', $first = false, $max = 0 ) {
	$set = lit_pic_set( $v );
	if ( $max && $set ) { $set = array_filter( $set, function ( $w ) use ( $max, $set ) { return $w <= $max || $w === min( array_keys( $set ) ); }, ARRAY_FILTER_USE_KEY ); } // Cards never need the widest copy.
	$src = lit_img( $v );
	$at  = '';
	if ( $set ) {
		$src = $set[ isset( $set[960] ) ? 960 : max( array_keys( $set ) ) ];
		$at  = ' srcset="' . esc_attr( implode( ', ', array_map( function ( $w, $u ) { return esc_url( $u ) . ' ' . $w . 'w'; }, array_keys( $set ), $set ) ) ) . '" sizes="' . esc_attr( $sizes ) . '"';
	}
	return '<img src="' . esc_url( $src ) . '"' . $at . ' alt="" decoding="async"' . ( $first ? ' fetchpriority="high"' : ' loading="lazy"' ) . '>';
}
