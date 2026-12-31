<?php
/**
 * Everything about the public pages that people may want to change: sections, menu, footer,
 * extra styling and the wording of any label. It is all data, so changing it never needs a
 * new copy of the plugin. Each change is kept in the history and can be undone.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The kinds of section, and the fields each one has. */
function lit_section_types() {
	return array(
		'hero'      => array( 'Headline', array( 'title', 'text', 'button', 'button_link', 'button2', 'button2_link', 'image' ) ),
		'facts'     => array( 'Key facts', array( 'title', 'items' ) ),
		'text'      => array( 'Text', array( 'title', 'body' ) ),
		'numbered'  => array( 'Numbered list', array( 'title', 'text', 'items' ) ),
		'checklist' => array( 'Ticked list', array( 'title', 'text', 'items' ) ),
		'cards'     => array( 'Cards', array( 'title', 'text', 'items' ) ),
		'courses'   => array( 'Courses', array( 'title', 'text' ) ),
		'paths'     => array( 'Learning paths', array( 'title', 'text' ) ),
		'steps'     => array( 'Steps', array( 'title', 'items' ) ),
		'picture'   => array( 'Picture and text', array( 'title', 'body', 'image', 'button', 'button_link' ) ),
		'quote'     => array( 'Quote', array( 'text', 'name' ) ),
		'faq'       => array( 'Questions', array( 'title', 'items' ) ),
		'cta'       => array( 'Call to action', array( 'title', 'text', 'button', 'button_link', 'image' ) ),
	);
}

/** The home page: a big centred headline, photos and dark bands. Text between two stars is shown in colour. */
function lit_home_default() {
	$i = function ( $t, $x = '' ) { return array( 'title' => $t, 'text' => $x ); };
	$faqs = array( $i( 'How do I enroll?', 'Create an account, open a course and choose Enroll. An admin or instructor approves you, and the course then appears on your page.' ) );
	foreach ( lit_settings( 'faqs' ) as $f ) { if ( 'How do I get in?' !== $f['q'] ) { $faqs[] = $i( $f['q'], $f['a'] ); } }
	return array(
		array( 'id' => 'homehero', 'type' => 'hero', 'back' => 'white', 'title' => 'Church leadership training *for people who serve*', 'text' => 'Learn from short videos, practise each week, and get feedback from an instructor who reads your work.', 'button' => 'Find your course', 'button_link' => '#courses', 'button2' => 'Create your account', 'button2_link' => 'register', 'image' => 'photo:hall' ),
		array( 'id' => 'homefacts', 'type' => 'facts', 'back' => 'white', 'title' => '', 'items' => array( $i( 'Free', 'Every course and every learning path.' ), $i( 'Weekly', 'New lessons open on a set date, so your group learns together.' ), $i( 'Personal', 'An instructor reads your work and writes back to you.' ) ) ),
		array( 'id' => 'homelead', 'type' => 'picture', 'back' => 'white', 'title' => 'Lead yourself *before you lead others*', 'body' => '<p>Leaders in Training prepares men and women to serve well in the church and wherever God has placed them. You start with character and daily habits, then learn to serve, to correct people kindly, and to share the work.</p>', 'image' => 'photo:notes', 'button' => 'See the courses', 'button_link' => '#courses' ),
		array( 'id' => 'homecoach', 'type' => 'picture', 'back' => 'white', 'title' => 'Learn with *an instructor beside you*', 'body' => '<p>You are not left alone with a video. Quizzes are marked straight away. Your assignments are read by a real person, who sends you a score, comments and answers to your questions.</p>', 'image' => 'photo:teaching', 'button' => '', 'button_link' => '' ),
		array( 'id' => 'homephone', 'type' => 'picture', 'back' => 'white', 'title' => 'Fit your studies *around your life*', 'body' => '<p>Everything works on your phone, so you can study on the way home or after work. You always know what is open, what is next and when it closes.</p>', 'image' => 'photo:listening', 'button' => 'Create your account', 'button_link' => 'register' ),
		array( 'id' => 'homepaths', 'type' => 'paths', 'back' => 'soft', 'title' => 'Learning paths *that end in a certificate*', 'text' => 'Take several courses in order, within one time frame. Finish them all and you graduate.' ),
		array( 'id' => 'homecourse', 'type' => 'courses', 'back' => 'dark', 'title' => 'Courses *you can enroll in*', 'text' => 'Look through the lessons in each course, then enroll. Your place is confirmed once an admin or instructor approves it.' ),
		array( 'id' => 'homelearn', 'type' => 'numbered', 'back' => 'white', 'title' => 'What *you’ll learn*', 'text' => '', 'items' => array(
			$i( 'Lead yourself first', 'Build the character and daily habits that make other people willing to follow you.' ),
			$i( 'Serve like Jesus did', 'See what leadership looks like when it starts with a towel and a basin.' ),
			$i( 'Correct people well', 'Know when to speak, when to wait, and how to do it privately and kindly.' ),
			$i( 'Share the load', 'Choose capable people, trust them with real responsibility and follow up.' ),
			$i( 'Care for a small group', 'Prepare, host and look after people between meetings.' ),
			$i( 'Finish what you start', 'Turn a good intention into a plan with names and dates.' ),
		) ),
		array( 'id' => 'homesteps', 'type' => 'steps', 'back' => 'soft', 'title' => 'How it *works*', 'items' => array(
			$i( 'Enroll in a course', 'Create an account and choose a course. An admin or instructor approves you.' ),
			$i( 'Learn a week at a time', 'Each week opens on its date, with lessons, a quiz or an assignment.' ),
			$i( 'Get feedback and finish', 'Your instructor reads your work. Finish every course in a learning path and you receive a certificate.' ),
		) ),
		array( 'id' => 'homevision', 'type' => 'picture', 'back' => 'dark', 'title' => 'The vision *behind LIT*', 'body' => '<p>Leaders in Training is powered and sponsored by <strong>Spiritbreed Ministry</strong>. The vision bearer is <strong>Pastor Austin Oarhe</strong>.</p><p><strong>Our vision:</strong> developing a breed of people to demonstrate God’s faith and power.</p><p><strong>Our mission:</strong> empowering lives with biblical principles and building impactful relationships.</p><p><strong>Our values:</strong> love, integrity, faith, truth, excellence and discipline. Together they spell LIFTED: lifted to shine in a dark world.</p>', 'image' => 'photo:choir', 'button' => '', 'button_link' => '' ),
		array( 'id' => 'homefaqs', 'type' => 'faq', 'back' => 'white', 'title' => 'Questions', 'items' => $faqs ),
		array( 'id' => 'homestart', 'type' => 'cta', 'back' => 'main', 'title' => 'Ready to grow as a leader?', 'text' => 'Choose a course and enroll today. It is free.', 'button' => 'Create your account', 'button_link' => 'register', 'image' => 'photo:together' ),
	);
}

function lit_menu_default() { return array( array( 'label' => 'Courses', 'link' => 'courses' ), array( 'label' => 'How it works', 'link' => '#how' ), array( 'label' => 'Our vision', 'link' => '#s-homevision' ), array( 'label' => 'Questions', 'link' => '#faqs' ) ); }

/** Version 3.2 brought the photo home page. The old one is kept in the history, so it can be put back. */
function lit_site_refresh( $from ) {
	$s = get_option( 'lit_site' );
	if ( ! $from || version_compare( $from, '3.2.0', '>=' ) || ! is_array( $s ) ) { return; }
	$s['pages']['home']['sections'] = lit_home_default();
	if ( count( $s['menu'] ?? array() ) < 2 ) { $s['menu'] = lit_menu_default(); }
	lit_save_site( $s, 'New home page design with photos' );
}

/** Version 3.4: the church's own photos, a place for learning paths, and quizzes mixed up for each student. */
function lit_refresh_34( $from ) {
	$s = get_option( 'lit_site' );
	if ( ! $from || version_compare( $from, '3.4.0', '>=' ) || ! is_array( $s ) ) { return; }
	$pics = array( 'homehero' => 'hall', 'homelead' => 'notes', 'homecoach' => 'teaching', 'homephone' => 'listening', 'homestart' => 'together' );
	$list = array();
	$has  = false;
	foreach ( $s['pages']['home']['sections'] ?? array() as $x ) { if ( 'paths' === $x['type'] ) { $has = true; } }
	foreach ( $s['pages']['home']['sections'] ?? array() as $x ) {
		if ( ! $has && 'courses' === $x['type'] ) { foreach ( lit_home_default() as $d ) { if ( 'homepaths' === $d['id'] ) { $list[] = $d; $has = true; } } }
		// Only stock photos are swapped. A picture someone uploaded stays.
		if ( isset( $pics[ $x['id'] ] ) && 0 === strpos( $x['image'] ?? '', 'photo:' ) ) { $x['image'] = 'photo:' . $pics[ $x['id'] ]; }
		foreach ( $x['items'] ?? array() as $n => $i ) {
			$x['items'][ $n ]['text'] = str_replace( array( 'Pass everything and you receive a certificate.', 'Every course, and every certificate.' ), array( 'Finish every course in a learning path and you receive a certificate.', 'Every course and every learning path.' ), $i['text'] );
		}
		$list[] = $x;
	}
	$s['pages']['home']['sections'] = $list;
	lit_save_site( $s, 'Our own photos and a learning paths section on the home page' );
	$covers = array( 'readiness to serve' => 'women', 'the church worker' => 'writer', 'co-labourer with god' => 'together', 'what is ministry?' => 'crew', 'the consequences of strife and envy' => 'speaker', 'rebellion in the church' => 'word' );
	foreach ( lit_rows( "SELECT * FROM {courses} WHERE image = ''" ) as $c ) { $k = strtolower( trim( $c->title ) ); if ( isset( $covers[ $k ] ) ) { lit_update( 'courses', array( 'image' => 'photo:' . $covers[ $k ] ), $c->id ); } }
	$GLOBALS['wpdb']->query( 'UPDATE ' . lit_t( 'items' ) . " SET shuffle = 1 WHERE type IN ('quiz','exam')" ); // phpcs:ignore
	$o = get_option( 'lit_settings' );
	if ( is_array( $o ) ) { foreach ( array( 'signer', 'signer_role' ) as $k ) { if ( empty( $o[ $k ] ) ) { $o[ $k ] = lit_default_settings()[ $k ]; } } update_option( 'lit_settings', $o ); }
}

/** Photos that come with the plugin are written photo:name. Anything else is a web address. */
function lit_photos() { return array( 'hall' => 'Our hall, full', 'teaching' => 'Teaching with the Word on the board', 'notes' => 'Three people taking notes', 'together' => 'A row taking notes', 'listening' => 'Smiling and listening', 'women' => 'Writing notes', 'crew' => 'Media crew and audience', 'writer' => 'Camera operator at work', 'speaker' => 'Woman preaching', 'word' => 'Preaching from Luke 24', 'forth' => 'Preaching, I Show Forth', 'worship' => 'Worship', 'study' => 'Bible study group', 'coach' => 'Instructor and student', 'cafe' => 'Two friends learning', 'group' => 'Class at a table', 'choir' => 'Choir', 'reading' => 'Reading the Bible', 'friends' => 'Friends reading', 'prayer' => 'Prayer in church' ); }
function lit_img( $v ) { return 0 === strpos( (string) $v, 'photo:' ) ? LIT_URL . 'assets/photos/' . substr( $v, 6 ) . '.webp' : (string) $v; }
function lit_clean_img( $v ) {
	$v = trim( is_scalar( $v ) ? (string) $v : '' );
	if ( 0 === strpos( $v, 'photo:' ) ) { return isset( lit_photos()[ substr( $v, 6 ) ] ) ? $v : ''; }
	return esc_url_raw( $v, array( 'http', 'https' ) );
}

function lit_section_name( $x ) {
	$t = trim( lit_no_stars( $x['title'] ?? '' ) );
	return '' !== $t ? $t : lit_section_types()[ $x['type'] ][0];
}

/** Heading text. Words between *stars* get the highlight colour. */
function lit_title( $t ) { return preg_replace( '/\*([^*]+)\*/', '<em class="hl">$1</em>', esc_html( $t ) ); }
function lit_no_stars( $t ) { return str_replace( '*', '', (string) $t ); }

function lit_site_default() {
	$s = lit_settings();
	return array(
		'pages'   => array(
			'home' => array( 'title' => 'Home', 'sections' => lit_home_default() ),
		),
		'menu'    => lit_menu_default(),
		'footer'  => array( 'text' => $s['about'], 'links' => array( array( 'label' => 'Browse courses', 'link' => 'courses' ), array( 'label' => 'Log in', 'link' => 'login' ) ) ),
		'css'     => '',
		'wording' => array(),
	);
}

function lit_site() {
	$s = get_option( 'lit_site' );
	return is_array( $s ) ? $s + array( 'pages' => array(), 'menu' => array(), 'footer' => array( 'text' => '', 'links' => array() ), 'css' => '', 'wording' => array() ) : lit_site_default();
}

/** First run, or the first run after an update from a version without editable pages. */
function lit_site_setup() {
	if ( is_array( get_option( 'lit_site' ) ) ) { return; }
	$clean = lit_clean_site( lit_site_default() );
	update_option( 'lit_site', $clean );
}

/* ---------- Checking what is saved ---------- */

function lit_clean_link( $v ) {
	$v = trim( (string) $v );
	if ( preg_match( '/^(?:#[\w-]*|[a-z0-9][a-z0-9\/_-]*)$/i', $v ) ) { return $v; }
	return esc_url_raw( $v, array( 'http', 'https', 'mailto', 'tel' ) );
}

/** Turn a saved link into an address. Plain words such as "register" or "about" mean a page on this site. */
function lit_link( $v ) {
	if ( '' === $v ) { return ''; }
	if ( '#' === $v[0] ) { return $v; }
	if ( ! preg_match( '/^[a-z0-9][a-z0-9\/_-]*$/i', $v ) ) { return $v; }
	if ( 'home' === $v ) { return lit_home_url(); }
	if ( 'register' === $v && is_user_logged_in() ) { return lit_landing_for(); }
	if ( 'register' === $v && ! lit_can_signup() ) { return lit_url( 'login' ); }
	return isset( lit_site()['pages'][ $v ] ) ? lit_url( 'page/' . $v ) : lit_url( $v );
}

function lit_clean_section( $d ) {
	$types = lit_section_types();
	$type  = is_string( $d['type'] ?? null ) && isset( $types[ $d['type'] ] ) ? $d['type'] : 'text';
	$out   = array( 'id' => preg_match( '/^[a-z0-9]{6,12}$/', (string) ( $d['id'] ?? '' ) ) ? $d['id'] : strtolower( wp_generate_password( 8, false ) ), 'type' => $type, 'back' => lit_pick( $d['back'] ?? 'white', array( 'white', 'soft', 'tint', 'main', 'dark' ), 'white' ), 'hidden' => ! empty( $d['hidden'] ) );
	foreach ( $types[ $type ][1] as $f ) {
		$v = $d[ $f ] ?? '';
		if ( 'items' === $f ) {
			$out['items'] = array();
			foreach ( array_slice( (array) $v, 0, 40 ) as $x ) {
				$x = is_array( $x ) ? $x : array( 'title' => $x );
				$t = sanitize_text_field( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '' );
				if ( '' !== $t ) { $out['items'][] = array( 'title' => $t, 'text' => sanitize_textarea_field( is_scalar( $x['text'] ?? '' ) ? (string) ( $x['text'] ?? '' ) : '' ) ) + ( empty( $x['image'] ) || ! lit_clean_img( $x['image'] ) ? array() : array( 'image' => lit_clean_img( $x['image'] ) ) ); }
			}
			continue;
		}
		$v = is_scalar( $v ) ? (string) $v : '';
		if ( 'body' === $f ) { $out[ $f ] = trim( wp_strip_all_tags( $v ) ) ? lit_clean_html( $v ) : ''; }
		elseif ( 'image' === $f ) { $out[ $f ] = lit_clean_img( $v ); }
		elseif ( '_link' === substr( $f, -5 ) ) { $out[ $f ] = lit_clean_link( $v ); }
		elseif ( 'text' === $f ) { $out[ $f ] = sanitize_textarea_field( $v ); }
		else { $out[ $f ] = sanitize_text_field( $v ); }
	}
	return $out;
}

/** Styling only: nothing that can load another website or run code. */
function lit_clean_css( $css ) {
	$css = str_replace( array( '<', '\\' ), '', (string) $css );
	$css = preg_replace( '~/\*.*?\*/~s', '', $css );
	$css = preg_replace( '/@import[^;]*;?|expression\s*\(|javascript:|behavior\s*:|-moz-binding\s*:|url\s*\([^)]*\)?|image-set\s*\([^)]*\)?/i', '', $css );
	return mb_substr( trim( $css ), 0, 30000 );
}

function lit_clean_links( $list ) {
	$out = array();
	foreach ( array_slice( (array) $list, 0, 12 ) as $l ) {
		$t = sanitize_text_field( (string) ( $l['label'] ?? '' ) );
		if ( '' !== $t ) { $out[] = array( 'label' => $t, 'link' => lit_clean_link( $l['link'] ?? '' ) ); }
	}
	return $out;
}

function lit_clean_site( $d ) {
	$out = array( 'pages' => array(), 'menu' => lit_clean_links( $d['menu'] ?? array() ), 'footer' => array( 'text' => sanitize_textarea_field( $d['footer']['text'] ?? '' ), 'links' => lit_clean_links( $d['footer']['links'] ?? array() ) ), 'css' => lit_clean_css( $d['css'] ?? '' ), 'wording' => array() );
	foreach ( array_slice( (array) ( $d['pages'] ?? array() ), 0, 40, true ) as $slug => $p ) {
		$slug = substr( sanitize_title( $slug ), 0, 60 );
		if ( ! $slug ) { continue; }
		$out['pages'][ $slug ] = array( 'title' => mb_substr( sanitize_text_field( $p['title'] ?? $slug ), 0, 120 ), 'sections' => array_map( 'lit_clean_section', array_slice( array_values( (array) ( $p['sections'] ?? array() ) ), 0, 40 ) ) );
	}
	if ( empty( $out['pages']['home'] ) ) { $out['pages'] = array( 'home' => array( 'title' => 'Home', 'sections' => array() ) ) + $out['pages']; }
	foreach ( array_slice( (array) ( $d['wording'] ?? array() ), 0, 300, true ) as $from => $to ) {
		$from = trim( sanitize_text_field( (string) $from ) );
		$to   = trim( sanitize_text_field( (string) $to ) );
		if ( '' !== $from && '' !== $to && $from !== $to ) { $out['wording'][ $from ] = $to; }
	}
	return $out;
}

function lit_save_site( $site, $what, $via = 'site', $by = 0 ) {
	lit_remember( 'site', 0, $what, lit_site(), $via, $by );
	$clean = lit_clean_site( $site );
	update_option( 'lit_site', $clean );
	return $clean;
}

/** Swap labels for the wording chosen in Settings or through Claude. Only whole labels are swapped. */
function lit_reword( $html ) {
	$map = lit_site()['wording'];
	if ( ! $map ) { return $html; }
	$parts = preg_split( '~(<(?:script|style|textarea)\b.*?</(?:script|style|textarea)>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $n => $p ) {
		if ( $n % 2 ) { continue; }
		$parts[ $n ] = preg_replace_callback( '/>(\s*)([^<>]+?)(\s*)</', function ( $m ) use ( $map ) {
			$t = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
			return isset( $map[ $t ] ) ? '>' . $m[1] . esc_html( $map[ $t ] ) . $m[3] . '<' : $m[0];
		}, $p );
	}
	return implode( '', $parts );
}

/* ---------- History ---------- */

/** Keep the state before a change so it can be put back. $kind is site, settings, courses, weeks, items or paths. */
function lit_remember( $kind, $ref, $what, $before, $via = 'site', $by = 0 ) {
	$id = lit_insert( 'history', array( 'made_at' => time(), 'user_id' => $by ? $by : get_current_user_id(), 'via' => $via, 'what' => mb_substr( $what, 0, 200 ), 'kind' => $kind, 'ref' => (int) $ref, 'before_state' => wp_json_encode( $before ) ) );
	if ( 0 === $id % 50 ) { $GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'DELETE FROM ' . lit_t( 'history' ) . ' WHERE id < %d', $id - 400 ) ); }
}

function lit_undo( $id, $via = 'site', $by = 0 ) {
	$h = lit_row( 'history', $id );
	if ( ! $h || $h->undone || '' === $h->before_state ) { return new WP_Error( 'lit', 'That change cannot be undone.' ); }
	$b = json_decode( $h->before_state, true );
	if ( ! is_array( $b ) ) { return new WP_Error( 'lit', 'That change cannot be undone.' ); }
	if ( 'site' === $h->kind ) { lit_save_site( $b, 'Undid: ' . $h->what, $via, $by ); }
	elseif ( 'settings' === $h->kind ) { lit_remember( 'settings', 0, 'Undid: ' . $h->what, lit_settings(), $via, $by ); if ( 'claude' === $via ) { $b = array_intersect_key( lit_settings(), array( 'email_rule' => 1, 'verify' => 1 ) ) + $b; } update_option( 'lit_settings', $b ); }
	elseif ( in_array( $h->kind, array( 'courses', 'weeks', 'items', 'paths' ), true ) ) {
		$now = lit_row( $h->kind, $h->ref );
		if ( ! $now ) { return new WP_Error( 'lit', 'That course, week or item has since been deleted.' ); }
		lit_remember( $h->kind, $h->ref, 'Undid: ' . $h->what, $now, $via, $by );
		unset( $b['id'] );
		lit_update( $h->kind, $b, $h->ref );
		if ( 'paths' === $h->kind ) { lit_path_changed( $h->ref ); }
	}
	lit_update( 'history', array( 'undone' => 1 ), $h->id );
	return true;
}

/* ---------- Pictures ---------- */

/** Copy a picture from a public web address into this site. */
function lit_fetch_picture( $url ) {
	if ( ! preg_match( '~^https://~i', $url ) || ! wp_http_validate_url( $url ) ) { return new WP_Error( 'lit', 'Give a public https address for the picture.' ); }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'lit' );
	$r   = wp_safe_remote_get( $url, array( 'timeout' => 20, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 6 * MB_IN_BYTES, 'redirection' => 3 ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) { wp_delete_file( $tmp ); return new WP_Error( 'lit', 'That picture could not be downloaded.' ); }
	return lit_keep_picture( $tmp );
}

/** A picture sent as base64 text, for when the hosting cannot fetch from other websites. */
function lit_receive_picture( $text ) {
	$bytes = base64_decode( preg_replace( '~^data:image/[a-z]+;base64,|\s+~', '', (string) $text ), true ); // phpcs:ignore
	if ( ! $bytes || strlen( $bytes ) > 6 * MB_IN_BYTES ) { return new WP_Error( 'lit', 'That is not a picture written as base64 text.' ); }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'lit' );
	file_put_contents( $tmp, $bytes ); // phpcs:ignore
	return lit_keep_picture( $tmp );
}

/** Check that a downloaded or received file really is a picture, then put it in the uploads folder. */
function lit_keep_picture( $tmp ) {
	$info = getimagesize( $tmp );
	$ext  = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' )[ $info['mime'] ?? '' ] ?? '';
	if ( ! $ext ) { wp_delete_file( $tmp ); return new WP_Error( 'lit', 'That is not a JPG, PNG or WebP picture.' ); }
	$file = array( 'name' => 'lit-' . strtolower( wp_generate_password( 10, false ) ) . '.' . $ext, 'tmp_name' => $tmp, 'size' => filesize( $tmp ), 'error' => 0, 'type' => $info['mime'] );
	$up   = wp_handle_sideload( $file, array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) );
	if ( isset( $up['error'] ) ) { wp_delete_file( $tmp ); return new WP_Error( 'lit', 'That picture could not be saved.' ); }
	return $up['url'];
}

/** The LIT mark: a leader rising from an open book and lifting a flag in the programme's colour. */
function lit_logo( $sizes = '3rem' ) {
	return '<img class="logo" src="' . esc_url( LIT_URL . 'assets/logo.webp?v=' . LIT_VERSION ) . '" srcset="' . esc_url( LIT_URL . 'assets/logo-192.webp?v=' . LIT_VERSION ) . ' 192w, ' . esc_url( LIT_URL . 'assets/logo.webp?v=' . LIT_VERSION ) . ' 640w" sizes="' . esc_attr( $sizes ) . '" alt="" width="640" height="591">';
}

/** The logo as an icon for browser tabs and phone home screens. Sizes: 64, 180 (on white) and 512. */
function lit_icon_url( $size = 64 ) { return LIT_URL . 'assets/icon-' . ( $size <= 64 ? 64 : ( $size <= 192 ? 180 : 512 ) ) . '.png?v=' . LIT_VERSION; }

// The same icon for the WordPress dashboard, its login page and /favicon.ico.
add_filter( 'get_site_icon_url', function ( $url, $size ) { return lit_icon_url( (int) $size ); }, 10, 2 );
add_action( 'login_head', function () { echo '<style>#login h1 a,.login h1 a{background-image:url(' . esc_url( LIT_URL . 'assets/icon-512.png?v=' . LIT_VERSION ) . ');background-size:contain;width:96px;height:96px}</style>'; } );
add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return lit_settings( 'name' ); } );
