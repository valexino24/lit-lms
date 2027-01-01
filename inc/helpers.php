<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_default_settings() {
	return array(
		'name'      => 'Leaders in Training',
		'short'     => 'LIT',
		'email_rule' => 'gmail_work', // gmail, gmail_work or any. See inc/guard.php.
		'verify'    => 1,
		'mail_rate' => 10,
		'signer'       => 'Pastor Austin Oarhe',
		'signer_role'  => 'Lead Pastor, Spiritbreed Ministry',
		'signature'    => '',
		'sign_text'    => 'Austin Oarhe', // Written in the handwriting font when there is no picture of a signature.
		'cert_title'   => 'Certificate',
		'cert_kind'    => 'of completion',
		'cert_intro'   => 'This is to certify that',
		'cert_seal'    => 'certificate of completion',
		'from_email'   => '', // Empty sends from hello@ this website's own address.
		'partner_logo' => '', // Empty shows assets/spiritbreed.webp.
		'headline'  => 'Learn to lead, one week at a time',
		'intro'     => 'Short church leadership courses with an instructor who reads your work. Follow them from your phone, at the same pace as your group.',
		'about'     => 'Leaders in Training prepares men and women to serve well in the church and wherever God has placed them.',
		'email'     => '',
		'phone'     => '',
		'primary'   => '#7A1230',
		'accent'    => '#F2B01E',
		'logo'      => '',
		'door_image' => '', // Beside the log in and sign-up forms. Empty shows a built-in photo.
		'photos'    => array( '', '', '' ),
		'access'    => 'approval', // approval, private or open. See inc/approval.php.
		'home'      => 0,
		'faqs'      => array(
			array( 'q' => 'How do I get in?', 'a' => 'Create an account and choose a course. An admin approves you, and the course then appears on your page.' ),
			array( 'q' => 'Do I need a laptop?', 'a' => 'No. Everything works on a phone, including quizzes and assignments.' ),
			array( 'q' => 'Can I work ahead?', 'a' => 'No. Each week opens on its own date so your group moves together. You can go back to any week that has already opened.' ),
			array( 'q' => 'What if I miss a deadline?', 'a' => 'When a course ends, quizzes and assignments close. You can still read and watch the material. If something serious came up, speak to your instructor: an admin can give you more time.' ),
			array( 'q' => 'Who marks my work?', 'a' => 'Multiple choice quizzes are marked straight away. Written answers and assignments are read by your instructor, who sends you a score and comments.' ),
		),
	);
}

function lit_settings( $key = null ) {
	$s = wp_parse_args( (array) get_option( 'lit_settings', array() ), lit_default_settings() );
	return null === $key ? $s : ( isset( $s[ $key ] ) ? $s[ $key ] : null );
}

/** Address of a page on the platform, for example lit_url( 'learn' ). */
function lit_url( $path = '', $args = array() ) {
	$hash = strpos( $path, '#' );
	if ( false !== $hash ) { return lit_url( substr( $path, 0, $hash ), $args ) . substr( $path, $hash ); }
	$path = trim( $path, '/' );
	$pretty = (string) get_option( 'permalink_structure' );
	if ( '' !== $pretty && 0 !== strpos( $pretty, '/index.php' ) ) {
		$url = home_url( '/lit/' . ( '' === $path ? '' : $path . '/' ) );
	} else {
		$url = add_query_arg( 'lit', '' === $path ? 'home' : $path, home_url( '/' ) );
	}
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
}

function lit_home_url() {
	return lit_settings( 'home' ) ? home_url( '/' ) : lit_url();
}

function lit_landing_for( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	if ( user_can( $user, 'lit_manage' ) ) { return lit_url( 'manage' ); }
	if ( user_can( $user, 'lit_teach' ) ) { return lit_url( 'teach' ); }
	return lit_url( 'learn' );
}

function lit_date( $ts, $with_time = false ) {
	if ( ! $ts ) { return ''; }
	return wp_date( $with_time ? 'D j M, g:i a' : 'D j M', (int) $ts );
}

/** Work closes at midnight, which reads more clearly as 11:59 pm on the last day. */
function lit_close_date( $ts ) { return $ts ? lit_date( $ts - 60, true ) : ''; }

/** Midnight at the start of a Y-m-d date, in the site's time zone. */
function lit_day_start( $ymd ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $ymd, wp_timezone() );
	return ( $d && $d->format( 'Y-m-d' ) === $ymd ) ? $d->getTimestamp() : 0;
}

function lit_add_days( $ts, $days ) {
	$d = ( new DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( wp_timezone() );
	return $d->modify( ( $days >= 0 ? '+' : '' ) . (int) $days . ' days' )->getTimestamp();
}

function lit_until( $ts ) {
	$s = max( 0, (int) $ts - time() );
	if ( $s >= 2 * DAY_IN_SECONDS ) { return floor( $s / DAY_IN_SECONDS ) . ' days'; }
	if ( $s >= DAY_IN_SECONDS ) { return '1 day'; }
	if ( $s >= 2 * HOUR_IN_SECONDS ) { return floor( $s / HOUR_IN_SECONDS ) . ' hours'; }
	if ( $s >= HOUR_IN_SECONDS ) { return '1 hour'; }
	$m = max( 1, (int) ceil( $s / 60 ) );
	return $m . ( 1 === $m ? ' minute' : ' minutes' );
}

function lit_plural( $n, $one, $many = null ) {
	return number_format_i18n( $n ) . ' ' . ( 1 === (int) $n ? $one : ( $many ? $many : $one . 's' ) );
}

function lit_score( $n ) {
	return null === $n ? '' : rtrim( rtrim( number_format( (float) $n, 1 ), '0' ), '.' ) . '%';
}

function lit_youtube_id( $url ) {
	$url = trim( (string) $url );
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) { return $url; }
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', $url, $m ) ) { return $m[1]; }
	return '';
}

/** Reads 83, 1:23, 1:02:03 or 1m23s as seconds. Blank is 0, anything else is null. */
function lit_seconds( $t ) {
	$t = strtolower( trim( (string) $t ) );
	if ( '' === $t ) { return 0; }
	if ( preg_match( '/^\d{1,6}s?$/', $t ) ) { return (int) $t; }
	if ( preg_match( '/^(?:(\d{1,2}):)?(\d{1,3}):([0-5]\d)$/', $t, $m ) ) { return 3600 * (int) $m[1] + 60 * (int) $m[2] + (int) $m[3]; }
	if ( preg_match( '/^(?:(\d{1,2})h)?(?:(\d{1,3})m)?(?:(\d{1,2})s)?$/', $t, $m ) ) { return 3600 * (int) ( $m[1] ?? 0 ) + 60 * (int) ( $m[2] ?? 0 ) + (int) ( $m[3] ?? 0 ); }
	return null;
}

function lit_clock( $s ) {
	$s = (int) $s;
	return $s >= 3600 ? sprintf( '%d:%02d:%02d', intdiv( $s, 3600 ), intdiv( $s % 3600, 60 ), $s % 60 ) : sprintf( '%d:%02d', intdiv( $s, 60 ), $s % 60 );
}

/** The part of a video to play, as [start, end] in seconds. End 0 means play to the end. */
function lit_clip( $url ) {
	parse_str( str_replace( '&amp;', '&', (string) wp_parse_url( trim( (string) $url ), PHP_URL_QUERY ) ), $q );
	$get = function ( $k ) use ( $q ) { return isset( $q[ $k ] ) && is_string( $q[ $k ] ) ? (int) lit_seconds( $q[ $k ] ) : 0; };
	return array( $get( 'start' ) ? $get( 'start' ) : $get( 't' ), $get( 'end' ) );
}

function lit_clean_html( $html ) {
	$tags = array( 'p' => array(), 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'blockquote' => array(), 'div' => array(), 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) );
	$html = wp_kses( (string) $html, $tags, array( 'http', 'https', 'mailto', 'tel' ) );
	return false === strpos( $html, '<p' ) && false === strpos( $html, '<div' ) ? wpautop( $html ) : $html;
}

function lit_items( $course_id ) {
	return lit_rows( 'SELECT i.*, w.position AS week_no FROM {items} i JOIN {weeks} w ON w.id = i.week_id WHERE i.course_id = %d ORDER BY w.position, w.id, i.position, i.id', $course_id );
}

function lit_weeks( $course_id ) {
	return lit_rows( 'SELECT * FROM {weeks} WHERE course_id = %d ORDER BY position, id', $course_id );
}

function lit_type_name( $type ) {
	$n = array( 'lesson' => 'Lesson', 'quiz' => 'Quiz', 'exam' => 'Exam', 'assignment' => 'Assignment' );
	return isset( $n[ $type ] ) ? $n[ $type ] : 'Lesson';
}

function lit_questions( $item ) {
	$q = json_decode( (string) $item->questions, true );
	return is_array( $q ) ? $q : array();
}

function lit_name( $user_id ) {
	$u = get_userdata( $user_id );
	return $u ? $u->display_name : 'Former member';
}

/** One-time message shown on the next page. */
function lit_flash( $text, $kind = 'ok' ) {
	if ( is_user_logged_in() ) { set_transient( 'lit_flash_' . get_current_user_id(), array( $text, $kind ), 120 ); }
}

function lit_take_flash() {
	if ( ! is_user_logged_in() ) { return null; }
	$f = get_transient( 'lit_flash_' . get_current_user_id() );
	if ( $f ) { delete_transient( 'lit_flash_' . get_current_user_id() ); }
	return $f;
}

function lit_icon( $name ) {
	// Filled icons from Phosphor (MIT licence).
	$p = array(
		'more' => '<path d="M100,48H56A16,16,0,0,0,40,64v44a16,16,0,0,0,16,16h44a16,16,0,0,0,16-16V64A16,16,0,0,0,100,48Zm100,0H156a16,16,0,0,0-16,16v44a16,16,0,0,0,16,16h44a16,16,0,0,0,16-16V64A16,16,0,0,0,200,48ZM100,148H56a16,16,0,0,0-16,16v44a16,16,0,0,0,16,16h44a16,16,0,0,0,16-16V164A16,16,0,0,0,100,148Zm100,0H156a16,16,0,0,0-16,16v44a16,16,0,0,0,16,16h44a16,16,0,0,0,16-16V164A16,16,0,0,0,200,148Z"/>',
		'bell' => '<path d="M221.8,175.94C216.25,166.38,208,139.33,208,104a80,80,0,1,0-160,0c0,35.34-8.26,62.38-13.81,71.94A16,16,0,0,0,48,200H88.81a40,40,0,0,0,78.38,0H208a16,16,0,0,0,13.8-24.06ZM128,216a24,24,0,0,1-22.62-16h45.24A24,24,0,0,1,128,216Z"/>',
		'lesson' => '<path d="M240,128a15.74,15.74,0,0,1-7.6,13.51L88.32,229.65a16,16,0,0,1-16.2.3A15.86,15.86,0,0,1,64,216.13V39.87a15.86,15.86,0,0,1,8.12-13.82,16,16,0,0,1,16.2.3L232.4,114.49A15.74,15.74,0,0,1,240,128Z"/>',
		'quiz' => '<path d="M208,32H48A16,16,0,0,0,32,48V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V48A16,16,0,0,0,208,32ZM117.66,149.66l-32,32a8,8,0,0,1-11.32,0l-16-16a8,8,0,0,1,11.32-11.32L80,164.69l26.34-26.35a8,8,0,0,1,11.32,11.32Zm0-64-32,32a8,8,0,0,1-11.32,0l-16-16A8,8,0,0,1,69.66,90.34L80,100.69l26.34-26.35a8,8,0,0,1,11.32,11.32ZM192,168H144a8,8,0,0,1,0-16h48a8,8,0,0,1,0,16Zm0-64H144a8,8,0,0,1,0-16h48a8,8,0,0,1,0,16Z"/>',
		'exam' => '<path d="M96,113.89,107.06,136H84.94ZM232,56V216a8,8,0,0,1-11.58,7.16L192,208.94l-28.42,14.22a8,8,0,0,1-7.16,0L128,208.94,99.58,223.16a8,8,0,0,1-7.16,0L64,208.94,35.58,223.16A8,8,0,0,1,24,216V56A16,16,0,0,1,40,40H216A16,16,0,0,1,232,56ZM135.16,156.42l-32-64a8,8,0,0,0-14.32,0l-32,64a8,8,0,0,0,14.32,7.16L76.94,152h38.12l5.78,11.58a8,8,0,1,0,14.32-7.16ZM208,128a8,8,0,0,0-8-8H184V104a8,8,0,0,0-16,0v16H152a8,8,0,0,0,0,16h16v16a8,8,0,0,0,16,0V136h16A8,8,0,0,0,208,128Z"/>',
		'assignment' => '<path d="M227.32,73.37,182.63,28.69a16,16,0,0,0-22.63,0L36.69,152A15.86,15.86,0,0,0,32,163.31V208a16,16,0,0,0,16,16H216a8,8,0,0,0,0-16H115.32l112-112A16,16,0,0,0,227.32,73.37ZM192,108.69,147.32,64l24-24L216,84.69Z"/>',
		'lock' => '<path d="M208,80H176V56a48,48,0,0,0-96,0V80H48A16,16,0,0,0,32,96V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V96A16,16,0,0,0,208,80ZM96,56a32,32,0,0,1,64,0V80H96Z"/>',
		'check' => '<path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm45.66,85.66-56,56a8,8,0,0,1-11.32,0l-24-24a8,8,0,0,1,11.32-11.32L112,148.69l50.34-50.35a8,8,0,0,1,11.32,11.32Z"/>',
		'home' => '<path d="M224,120v96a8,8,0,0,1-8,8H160a8,8,0,0,1-8-8V164a4,4,0,0,0-4-4H108a4,4,0,0,0-4,4v52a8,8,0,0,1-8,8H40a8,8,0,0,1-8-8V120a16,16,0,0,1,4.69-11.31l80-80a16,16,0,0,1,22.62,0l80,80A16,16,0,0,1,224,120Z"/>',
		'inbox' => '<path d="M208,32H48A16,16,0,0,0,32,48V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V48A16,16,0,0,0,208,32Zm0,176H48V168H76.69L96,187.32A15.89,15.89,0,0,0,107.31,192h41.38A15.86,15.86,0,0,0,160,187.31L179.31,168H208v40Z"/>',
		'people' => '<path d="M64.12,147.8a4,4,0,0,1-4,4.2H16a8,8,0,0,1-7.8-6.17,8.35,8.35,0,0,1,1.62-6.93A67.79,67.79,0,0,1,37,117.51a40,40,0,1,1,66.46-35.8,3.94,3.94,0,0,1-2.27,4.18A64.08,64.08,0,0,0,64,144C64,145.28,64,146.54,64.12,147.8Zm182-8.91A67.76,67.76,0,0,0,219,117.51a40,40,0,1,0-66.46-35.8,3.94,3.94,0,0,0,2.27,4.18A64.08,64.08,0,0,1,192,144c0,1.28,0,2.54-.12,3.8a4,4,0,0,0,4,4.2H240a8,8,0,0,0,7.8-6.17A8.33,8.33,0,0,0,246.17,138.89Zm-89,43.18a48,48,0,1,0-58.37,0A72.13,72.13,0,0,0,65.07,212,8,8,0,0,0,72,224H184a8,8,0,0,0,6.93-12A72.15,72.15,0,0,0,157.19,182.07Z"/>',
		'book' => '<path d="M231.65,194.55,198.46,36.75a16,16,0,0,0-19-12.39L132.65,34.42a16.08,16.08,0,0,0-12.3,19l33.19,157.8A16,16,0,0,0,169.16,224a16.25,16.25,0,0,0,3.38-.36l46.81-10.06A16.09,16.09,0,0,0,231.65,194.55ZM136,50.15c0-.06,0-.09,0-.09l46.8-10,3.33,15.87L139.33,66Zm10,47.38-3.35-15.9,46.82-10.06,3.34,15.9Zm70,100.41-46.8,10-3.33-15.87L212.67,182,216,197.85C216,197.91,216,197.94,216,197.94ZM104,32H56A16,16,0,0,0,40,48V208a16,16,0,0,0,16,16h48a16,16,0,0,0,16-16V48A16,16,0,0,0,104,32ZM56,48h48V64H56Zm48,160H56V192h48v16Z"/>',
		'gear' => '<path d="M216,130.16q.06-2.16,0-4.32l14.92-18.64a8,8,0,0,0,1.48-7.06,107.6,107.6,0,0,0-10.88-26.25,8,8,0,0,0-6-3.93l-23.72-2.64q-1.48-1.56-3-3L186,40.54a8,8,0,0,0-3.94-6,107.29,107.29,0,0,0-26.25-10.86,8,8,0,0,0-7.06,1.48L130.16,40Q128,40,125.84,40L107.2,25.11a8,8,0,0,0-7.06-1.48A107.6,107.6,0,0,0,73.89,34.51a8,8,0,0,0-3.93,6L67.32,64.27q-1.56,1.49-3,3L40.54,70a8,8,0,0,0-6,3.94,107.71,107.71,0,0,0-10.87,26.25,8,8,0,0,0,1.49,7.06L40,125.84Q40,128,40,130.16L25.11,148.8a8,8,0,0,0-1.48,7.06,107.6,107.6,0,0,0,10.88,26.25,8,8,0,0,0,6,3.93l23.72,2.64q1.49,1.56,3,3L70,215.46a8,8,0,0,0,3.94,6,107.71,107.71,0,0,0,26.25,10.87,8,8,0,0,0,7.06-1.49L125.84,216q2.16.06,4.32,0l18.64,14.92a8,8,0,0,0,7.06,1.48,107.21,107.21,0,0,0,26.25-10.88,8,8,0,0,0,3.93-6l2.64-23.72q1.56-1.48,3-3L215.46,186a8,8,0,0,0,6-3.94,107.71,107.71,0,0,0,10.87-26.25,8,8,0,0,0-1.49-7.06ZM128,168a40,40,0,1,1,40-40A40,40,0,0,1,128,168Z"/>',
		'chevron' => '<path d="M181.66,133.66l-80,80A8,8,0,0,1,88,208V48a8,8,0,0,1,13.66-5.66l80,80A8,8,0,0,1,181.66,133.66Z"/>',
		'plus' => '<path d="M208,32H48A16,16,0,0,0,32,48V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V48A16,16,0,0,0,208,32ZM184,136H136v48a8,8,0,0,1-16,0V136H72a8,8,0,0,1,0-16h48V72a8,8,0,0,1,16,0v48h48a8,8,0,0,1,0,16Z"/>',
		'up' => '<path d="M215.39,163.06A8,8,0,0,1,208,168H48a8,8,0,0,1-5.66-13.66l80-80a8,8,0,0,1,11.32,0l80,80A8,8,0,0,1,215.39,163.06Z"/>',
		'down' => '<path d="M213.66,101.66l-80,80a8,8,0,0,1-11.32,0l-80-80A8,8,0,0,1,48,88H208a8,8,0,0,1,5.66,13.66Z"/>',
		'search' => '<path d="M168,112a56,56,0,1,1-56-56A56,56,0,0,1,168,112Zm61.66,117.66a8,8,0,0,1-11.32,0l-50.06-50.07a88,88,0,1,1,11.32-11.31l50.06,50.06A8,8,0,0,1,229.66,229.66ZM112,184a72,72,0,1,0-72-72A72.08,72.08,0,0,0,112,184Z"/>',
		'approve' => '<path d="M230.56,110.68a103.92,103.92,0,1,1-85.24-85.24,8,8,0,0,1-2.64,15.78A88.07,88.07,0,0,0,40,128a87.62,87.62,0,0,0,22.24,58.41A79.71,79.71,0,0,1,84,165.1a4,4,0,0,1,4.84.32,59.8,59.8,0,0,0,78.26,0,4,4,0,0,1,4.84-.32,79.86,79.86,0,0,1,21.79,21.31A87.62,87.62,0,0,0,216,128a88.85,88.85,0,0,0-1.22-14.68,8,8,0,1,1,15.78-2.64ZM84,120a44,44,0,1,0,44-44A44,44,0,0,0,84,120ZM237.66,34.34a8,8,0,0,0-11.32,0L200,60.69,189.66,50.34a8,8,0,0,0-11.32,11.32l16,16a8,8,0,0,0,11.32,0l32-32A8,8,0,0,0,237.66,34.34Z"/>',
		'cap' => '<path d="M176,207.24a119,119,0,0,0,16-7.73V240a8,8,0,0,1-16,0Zm11.76-88.43-56-29.87a8,8,0,0,0-7.52,14.12L171,128l17-9.06Zm64-29.87-120-64a8,8,0,0,0-7.52,0l-120,64a8,8,0,0,0,0,14.12L32,117.87v48.42a15.91,15.91,0,0,0,4.06,10.65C49.16,191.53,78.51,216,128,216a130,130,0,0,0,48-8.76V130.67L171,128l-43,22.93L43.83,106l0,0L25,96,128,41.07,231,96l-18.78,10-.06,0L188,118.94a8,8,0,0,1,4,6.93v73.64a115.63,115.63,0,0,0,27.94-22.57A15.91,15.91,0,0,0,224,166.29V117.87l27.76-14.81a8,8,0,0,0,0-14.12Z"/>',
		'clock' => '<path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm56,112H128a8,8,0,0,1-8-8V72a8,8,0,0,1,16,0v48h48a8,8,0,0,1,0,16Z"/>',
		'browse' => '<path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm51.58,57.79-32,64a4.08,4.08,0,0,1-1.79,1.79l-64,32a4,4,0,0,1-5.37-5.37l32-64a4.08,4.08,0,0,1,1.79-1.79l64-32A4,4,0,0,1,179.58,81.79Z"/>',
		'back' => '<path d="M168,48V208a8,8,0,0,1-13.66,5.66l-80-80a8,8,0,0,1,0-11.32l80-80A8,8,0,0,1,168,48Z"/>',
		'feedback' => '<path d="M216,48H40A16,16,0,0,0,24,64V224a15.84,15.84,0,0,0,9.25,14.5A16.05,16.05,0,0,0,40,240a15.89,15.89,0,0,0,10.25-3.78l.09-.07L83,208H216a16,16,0,0,0,16-16V64A16,16,0,0,0,216,48ZM160,152H96a8,8,0,0,1,0-16h64a8,8,0,0,1,0,16Zm0-32H96a8,8,0,0,1,0-16h64a8,8,0,0,1,0,16Z"/>',
		'file' => '<path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,176H96a8,8,0,0,1,0-16h64a8,8,0,0,1,0,16Zm0-32H96a8,8,0,0,1,0-16h64a8,8,0,0,1,0,16Zm-8-56V44l44,44Z"/>',
	);
	return '<svg class="ic" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">' . ( isset( $p[ $name ] ) ? $p[ $name ] : '' ) . '</svg>';
}

function lit_nonce( $action ) {
	return '<input type="hidden" name="lit_action" value="' . esc_attr( $action ) . '">' . wp_nonce_field( 'lit_' . $action, '_litnonce', true, false );
}

/** Mix a hex colour with black (negative) or white (positive). */
function lit_shade( $hex, $amount ) {
	$n = array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );
	$t = $amount < 0 ? 0 : 255;
	$a = abs( $amount );
	return sprintf( '#%02X%02X%02X', ...array_map( function ( $v ) use ( $t, $a ) { return (int) round( $v + ( $t - $v ) * $a ); }, $n ) );
}

/** Course picture: the uploaded one, or one of the photos that come with the plugin. */
function lit_thumb( $c, $minutes = 0, $sizes = '(max-width:47.99rem) 94vw, 24rem' ) {
	$badge = $minutes ? '<span class="badge">' . esc_html( $minutes >= 60 ? floor( $minutes / 60 ) . 'h ' . ( $minutes % 60 ? $minutes % 60 . 'm' : '' ) : $minutes . 'm' ) . '</span>' : '';
	$mine  = array( 'notes', 'together', 'listening', 'teaching', 'women', 'crew' );
	$src   = ( $c->image ? $c->image : 'photo:' . ( isset( $c->course_ids ) ? 'forth' : $mine[ (int) $c->id % 6 ] ) );
	$first = ! empty( $GLOBALS['lit_eager'] ); // Only the first cover on a page that opens with them.
	$GLOBALS['lit_eager'] = 0;
	return '<div class="thumb16">' . lit_pic( $src, $sizes, $first, 1000 ) . $badge . '</div>';
}

/** A length of study in words, to the nearest five minutes once it passes an hour. */
function lit_span( $mins ) {
	$mins = (int) $mins;
	if ( $mins < 60 ) { return lit_plural( $mins, 'minute' ); }
	$mins = (int) ( 5 * round( $mins / 5 ) );
	return lit_plural( intdiv( $mins, 60 ), 'hour' ) . ( $mins % 60 ? ' ' . lit_plural( $mins % 60, 'minute' ) : '' );
}

/** How many lessons a course has, and how long it takes. */
function lit_size( $course_id ) {
	$n = (int) lit_val( "SELECT COUNT(*) FROM {items} WHERE course_id = %d AND type = 'lesson'", $course_id );
	$m = lit_course_minutes( $course_id );
	return lit_plural( $n, 'lesson' ) . ( $m ? ', about ' . lit_span( $m ) : '' );
}

function lit_course_minutes( $id ) { return (int) lit_val( 'SELECT COALESCE(SUM(minutes),0) FROM {items} WHERE course_id = %d', $id ); }

/** Someone's picture. Instructors without one get an illustrated person, students the first letter of their name. */
function lit_avatar( $id ) {
	$pic = (string) get_user_meta( $id, 'lit_photo', true );
	if ( $pic ) { return '<span class="face face-p">' . lit_pic( $pic, '4rem' ) . '</span>'; }
	if ( lit_is_staff( $id ) ) { return '<span class="face face-p">' . lit_face( lit_face_no( $id ) ) . '</span>'; }
	return '<span class="face">' . esc_html( mb_strtoupper( mb_substr( lit_name( $id ), 0, 1 ) ) ) . '</span>';
}

/** Shown to a student on what they are taking. Nobody else sees who the instructor is. */
function lit_assigned( $id ) {
	if ( ! $id || ! get_userdata( $id ) ) { return ''; }
	return '<div class="assigned">' . lit_avatar( $id ) . '<p><small>Assigned instructor</small><b>' . esc_html( lit_name( $id ) ) . '</b></p></div>';
}

function lit_bar( $percent ) {
	return '<div class="progress" role="img" aria-label="' . (int) $percent . '% done"><i style="width:' . (int) $percent . '%"></i></div>';
}
