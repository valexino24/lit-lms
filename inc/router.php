<?php
/** Finds which screen was asked for and shows it. Everything lives under /lit/. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The platform page being asked for, or null when it is an ordinary WordPress page. */
function lit_current_path() {
	if ( isset( $_GET['lit'] ) && is_string( $_GET['lit'] ) ) { // phpcs:ignore
		$p = trim( wp_unslash( $_GET['lit'] ), '/' ); // phpcs:ignore
		return 'home' === $p ? '' : $p;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH ); // phpcs:ignore
	$root = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( 0 !== strpos( $path, $root ) ) { return null; }
	$rest = trim( substr( $path, strlen( $root ) ), '/' );
	if ( 'lit' === $rest ) { return ''; }
	if ( 0 === strpos( $rest, 'lit/' ) ) { return trim( rawurldecode( substr( $rest, 4 ) ), '/' ); }
	$other = array_diff( array_keys( $_GET ), array( 'fbclid', 'gclid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term' ) ); // phpcs:ignore
	if ( '' === $rest && ! $other && lit_settings( 'home' ) ) { return ''; }
	return null;
}

add_action( 'wp_loaded', function () {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || false !== strpos( $_SERVER['SCRIPT_NAME'] ?? '', 'wp-login.php' ) ) { return; }
	$path = lit_current_path();
	if ( null === $path || ! get_option( 'lit_db_version' ) ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	lit_headers();
	if ( is_user_logged_in() && lit_is_off( get_current_user_id() ) ) { wp_logout(); lit_go( lit_url( 'login' ) ); }
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		if ( ! $_POST && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) { lit_stop( 'That upload was bigger than this website allows (' . size_format( wp_max_upload_size() ) . '). Go back and choose a smaller file.', 413 ); }
		lit_handle_post();
	}
	lit_route( $path );
	exit;
} );

function lit_route( $path ) {
	$p    = '' === $path ? array( 'home' ) : explode( '/', $path );
	$page = $p[0];
	$in   = is_user_logged_in();

	if ( 'home' === $page ) { lit_view( 'page', array( 'slug' => 'home' ) ); return; }
	if ( 'page' === $page ) {
		if ( empty( $p[1] ) || 'home' === $p[1] || ! isset( lit_site()['pages'][ $p[1] ] ) ) { lit_stop( 'There is no page at this address.', 404 ); }
		lit_view( 'page', array( 'slug' => $p[1] ) );
		return;
	}
	if ( 'certificate' === $page ) {
		$x = lit_too_many( 'cert', 120, 10 ) ? null : lit_find_certificate( $p[1] ?? '' );
		if ( ! $x ) { lit_stop( 'There is no certificate with that number.', 404 ); }
		lit_view( 'certificate', $x );
		return;
	}
	if ( 'verify' === $page ) {
		// Where the QR code on a certificate leads.
		$code = strtoupper( trim( $p[1] ?? ( isset( $_GET['number'] ) && is_string( $_GET['number'] ) ? sanitize_text_field( wp_unslash( $_GET['number'] ) ) : '' ) ) ); // phpcs:ignore
		$busy = '' !== $code && lit_too_many( 'cert', 120, 10 );
		$x    = '' === $code || $busy ? null : lit_find_certificate( $code );
		if ( $busy ) { status_header( 429 ); } elseif ( '' !== $code && ! $x && 'SAMPLE' !== $code ) { status_header( 404 ); }
		lit_view( 'verify-certificate', array( 'code' => $code, 'busy' => $busy, 'found' => $x ) );
		return;
	}
	if ( 'mail-off' === $page ) {
		$u = isset( $_GET['u'] ) ? (int) $_GET['u'] : 0; // phpcs:ignore
		if ( ! $u || ! hash_equals( lit_mail_key( $u ), (string) ( is_string( $_GET['k'] ?? '' ) ? ( $_GET['k'] ?? '' ) : '' ) ) ) { lit_stop( 'That link is not complete. Open it again from the email.', 400 ); } // phpcs:ignore
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { update_user_meta( $u, 'lit_mail_off', 1 ); }
		lit_view( 'mail-off', array( 'done' => (bool) get_user_meta( $u, 'lit_mail_off', true ) ) );
		return;
	}
	if ( in_array( $page, array( 'login', 'register', 'forgot', 'reset' ), true ) ) {
		if ( $in ) { lit_go( lit_landing_for() ); }
		lit_view( 'account', array( 'mode' => $page ) );
		return;
	}
	if ( 'courses' === $page ) {
		if ( empty( $p[1] ) ) { lit_view( 'catalogue' ); return; }
		$c = lit_course_by_slug( $p[1] );
		if ( ! $c || ( 'published' !== $c->status && ! current_user_can( 'lit_manage' ) ) ) { lit_stop( 'There is no course at this address.', 404 ); }
		lit_view( 'course-public', array( 'c' => $c ) );
		return;
	}
	if ( 'paths' === $page && ! empty( $p[1] ) ) {
		$x = lit_path_by_slug( $p[1] );
		$m = $x && $in ? lit_member( $x->id, get_current_user_id() ) : null;
		if ( ! $x || ( 'published' !== $x->status && ! $m && ! current_user_can( 'lit_manage' ) ) ) { lit_stop( 'There is no learning path at this address.', 404 ); }
		lit_view( 'path-public', array( 'p' => $x, 'm' => $m ) );
		return;
	}
	if ( ! in_array( $page, array( 'learn', 'teach', 'manage', 'file', 'notices', 'profile', 'questions', 'students' ), true ) ) { lit_stop( 'There is no page at this address.', 404 ); }
	if ( ! $in ) { lit_go( lit_url( 'login', array( 'next' => lit_url( $path ) ) ) ); }

	if ( 'learn' === $page && lit_unverified( get_current_user_id() ) ) { lit_view( 'verify' ); return; }
	if ( 'notices' === $page || 'profile' === $page || 'questions' === $page ) { lit_view( $page ); return; }
	if ( 'students' === $page ) {
		lit_need( 'lit_teach' );
		$id = (int) ( $p[1] ?? 0 );
		if ( ! $id ) { lit_view( 'students' ); return; }
		if ( ! get_userdata( $id ) || ! in_array( $id, lit_students_of( get_current_user_id() ), true ) ) { lit_stop( 'That is not one of your students.', 404 ); }
		lit_view( 'student', array( 'id' => $id ) );
		return;
	}
	if ( 'file' === $page ) { lit_send_file( (int) ( $p[1] ?? 0 ) ); }
	if ( 'learn' === $page && lit_is_waiting( get_current_user_id() ) ) { lit_view( 'waiting' ); return; }
	if ( 'learn' === $page ) { lit_route_learn( $p ); return; }
	if ( 'teach' === $page ) {
		lit_need( 'lit_teach' );
		$sub = $p[1] ?? '';
		if ( '' === $sub ) { lit_view( 'teach-inbox' ); return; }
		if ( 'message' === $sub ) {
			// Instructors talk with their students through Questions. Messages to many people come from admins.
			if ( ! current_user_can( 'lit_manage' ) ) { lit_go( lit_url( 'questions' ) ); } lit_view( 'teach-message' ); return; }
		if ( 'report' === $sub ) {
			$c = lit_row( 'courses', (int) ( $p[2] ?? 0 ) );
			if ( ! $c || ! lit_can_preview( $c, get_current_user_id() ) ) { lit_stop( 'You do not teach that course.', 404 ); }
			lit_view( 'teach-report', array( 'c' => $c ) );
			return;
		}
		if ( 'requests' === $sub ) { lit_view( 'teach-requests' ); return; }
		if ( 'editing' === $sub ) { lit_view( 'teach-editing' ); return; }
		if ( 'work' === $sub ) {
			$s = lit_row( 'submissions', (int) ( $p[2] ?? 0 ) );
			if ( ! $s || 'started' === $s->status || ! lit_can_mark( $s->course_id, $s->user_id, get_current_user_id() ) ) { lit_stop( 'That work is not from one of your students.', 404 ); }
			lit_view( 'teach-work', array( 's' => $s ) );
			return;
		}
		if ( 'students' === $sub ) {
			$c = isset( $p[2] ) ? lit_row( 'courses', (int) $p[2] ) : null;
			if ( isset( $p[2] ) && ( ! $c || ! lit_can_preview( $c, get_current_user_id() ) ) ) { lit_stop( 'You do not teach that course.', 404 ); }
			if ( isset( $p[3] ) ) {
				$e = lit_enrolment( $c->id, (int) $p[3] );
				if ( ! $e || ! lit_can_mark( $c->id, $e->user_id, get_current_user_id() ) ) { lit_stop( 'That is not one of your students.', 404 ); }
				lit_view( 'teach-student', array( 'c' => $c, 'e' => $e ) );
				return;
			}
			// The list of everything taught is for instructors. Admins have Students, Courses and Paths.
			if ( ! $c && current_user_can( 'lit_manage' ) ) { lit_go( lit_url( 'students' ) ); }
			lit_view( 'teach-students', array( 'c' => $c ) );
			return;
		}
	}
	if ( 'manage' === $page ) {
		$sub = $p[1] ?? '';
		$id  = (int) ( $p[2] ?? 0 );
		$uid = get_current_user_id();
		if ( ! current_user_can( 'lit_manage' ) ) {
			// Instructors reach only the editing screens of what they have been given.
			if ( ! lit_is_staff( $uid ) || ! in_array( $sub, array( 'course', 'item', 'add', 'path', 'certificate' ), true ) ) { lit_need( 'lit_manage' ); }
			if ( 'path' === $sub || 'certificate' === $sub ) { if ( ! lit_can_edit_path( lit_row( 'paths', $id ), $uid ) ) { lit_need( 'lit_manage' ); } }
			else { $x = 'course' === $sub ? null : lit_row( 'item' === $sub ? 'items' : 'weeks', $id ); lit_need_edit( lit_row( 'courses', 'course' === $sub ? $id : ( $x ? $x->course_id : 0 ) ) ); }
		}
		if ( '' === $sub ) { lit_view( 'manage-home' ); return; }
		if ( 'people' === $sub ) { lit_go( lit_url( 'students' ) ); } // An older page.
		if ( 'pages' === $sub ) {
			$slug = $p[2] ?? '';
			if ( $slug && ! isset( lit_site()['pages'][ $slug ] ) ) { lit_stop( 'That page no longer exists.', 404 ); }
			lit_view( $slug ? 'manage-page' : 'manage-pages', array( 'slug' => $slug ) );
			return;
		}
		if ( in_array( $sub, array( 'history', 'courses', 'paths', 'newpath', 'instructors', 'certificates', 'settings', 'new', 'import' ), true ) ) { lit_view( 'manage-' . $sub ); return; }
		if ( 'certificate' === $sub ) {
			$x = lit_row( 'paths', $id );
			if ( ! $x ) { lit_stop( 'That learning path no longer exists.', 404 ); }
			lit_view( 'certificate', array( 'c' => $x, 'e' => (object) array( 'user_id' => 0, 'completed_at' => $x->ends_at ? $x->ends_at - 60 : time(), 'cert_code' => 'SAMPLE' ), 'sample' => true ) );
			return;
		}
		if ( 'instructor' === $sub ) {
			if ( ! lit_is_staff( $id ) ) { lit_stop( 'That person is not an instructor.', 404 ); }
			lit_view( 'manage-instructor', array( 'id' => $id ) );
			return;
		}
		if ( 'path' === $sub ) {
			$x = lit_row( 'paths', $id );
			if ( ! $x ) { lit_stop( 'That learning path no longer exists.', 404 ); }
			lit_view( 'manage-path', array( 'p' => $x ) );
			return;
		}
		if ( in_array( $sub, array( 'course', 'export', 'results' ), true ) ) {
			$c = lit_row( 'courses', $id );
			if ( ! $c ) { lit_stop( 'That course no longer exists.', 404 ); }
			if ( 'export' === $sub ) { lit_send_export( $c ); }
			if ( 'results' === $sub ) { lit_send_results( $c ); }
			lit_view( 'manage-' . $sub, array( 'c' => $c ) );
			return;
		}
		if ( 'item' === $sub || 'add' === $sub ) {
			$i = 'item' === $sub ? lit_row( 'items', $id ) : null;
			$w = lit_row( 'weeks', $i ? $i->week_id : $id );
			if ( ! $w ) { lit_stop( 'That page no longer exists.', 404 ); }
			$type = $i ? $i->type : lit_pick( $p[3] ?? '', array( 'lesson', 'quiz', 'exam', 'assignment' ), 'lesson' );
			lit_view( 'manage-item', array( 'i' => $i, 'w' => $w, 'type' => $type, 'c' => lit_row( 'courses', $w->course_id ) ) );
			return;
		}
	}
	lit_stop( 'There is no page at this address.', 404 );
}

function lit_course_by_slug( $slug ) {
	$r = lit_rows( 'SELECT * FROM {courses} WHERE slug = %s', sanitize_title( $slug ) );
	return $r ? $r[0] : null;
}

function lit_route_learn( $p ) {
	$uid = get_current_user_id();
	if ( empty( $p[1] ) ) { lit_view( 'learn-home' ); return; }
	$c = lit_course_by_slug( $p[1] );
	if ( ! $c ) { lit_stop( 'There is no course at this address.', 404 ); }
	$e       = lit_enrolment( $c->id, $uid );
	$preview = ! $e && lit_can_see( $c, $uid );
	if ( ! $preview && 'published' !== $c->status ) { lit_stop( 'This course is not available at the moment.', 404 ); }
	if ( ! $e && ! $preview ) { lit_go( lit_url( 'courses/' . $c->slug ) ); }
	if ( $e && $e->paused_at ) { lit_stop( 'Your access to ' . $c->title . ' is paused. Speak to your instructor.', 403 ); }
	if ( empty( $p[2] ) ) { lit_view( 'learn-course', compact( 'c', 'e', 'preview' ) ); return; }

	$i = lit_row( 'items', (int) $p[2] );
	if ( ! $i || (int) $i->course_id !== (int) $c->id ) { lit_stop( 'That page no longer exists.', 404 ); }
	$w  = lit_row( 'weeks', $i->week_id );
	$no = lit_week_no( $w );
	$st = lit_week_state( $c, $w, $no, $e );
	if ( ! $preview && ! $st->open ) { lit_view( 'learn-locked', compact( 'c', 'w', 'no', 'st' ) ); return; }
	// Once work has closed nobody can finish anything, so the order no longer holds people back from reading.
	$first = $preview || $st->ended ? null : lit_blocked_by( $c, $i, $uid );
	if ( $first ) { lit_view( 'learn-first', compact( 'c', 'i', 'first' ) ); return; }
	lit_view( 'learn-item', compact( 'c', 'e', 'preview', 'i', 'w', 'no', 'st' ) );
}

/* ---------- Downloads ---------- */

function lit_send_file( $id ) {
	$s = lit_row( 'submissions', $id );
	$u = get_current_user_id();
	if ( ! $s || ! $s->file_path || ( (int) $s->user_id !== $u && ! lit_can_mark( $s->course_id, $s->user_id, $u ) ) ) { lit_stop( 'That file is not available.', 404 ); }
	$path = lit_file_dir() . basename( $s->file_path );
	if ( ! is_file( $path ) ) { lit_stop( 'That file is missing from the server.', 404 ); }
	while ( ob_get_level() ) { ob_end_clean(); }
	header( 'Content-Type: application/octet-stream' );
	header( 'X-Content-Type-Options: nosniff' );
	header( "Content-Security-Policy: default-src 'none'; sandbox" );
	header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', "\r", "\n" ), '', $s->file_name ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore
	exit;
}

function lit_send_export( $c ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $c->slug . '.json"' );
	echo wp_json_encode( lit_export_course( $c->id ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

function lit_send_results( $c ) {
	$safe = function ( $v ) { $v = (string) $v; return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; };
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $c->slug . '-results.csv"' );
	$out   = fopen( 'php://output', 'w' );
	$items = lit_items( $c->id );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array_map( $safe, array_merge( array( 'Name', 'Email', 'Instructor', 'Joined', 'Progress %', 'Average score', 'Completed' ), array_map( function ( $i ) { return 'Week ' . $i->week_no . ': ' . $i->title; }, $items ) ) ), ',', '"', '' );
	foreach ( lit_rows( 'SELECT e.*, g.instructor_id AS teacher FROM {enrolments} e LEFT JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d', $c->id ) as $e ) {
		$u = get_userdata( $e->user_id );
		$r = lit_report( $c->id, $e->user_id, $items );
		$row = array( lit_name( $e->user_id ), $u ? $u->user_email : '', $e->teacher ? lit_name( $e->teacher ) : '', wp_date( 'Y-m-d', (int) $e->enrolled_at ), $r['percent'], null === $r['average'] ? '' : round( $r['average'], 1 ), $e->completed_at ? wp_date( 'Y-m-d', (int) $e->completed_at ) : '' );
		foreach ( $items as $i ) { $row[] = null !== $r['score'][ $i->id ] ? round( $r['score'][ $i->id ], 1 ) : lit_status_word( $r['status'][ $i->id ] ); }
		fputcsv( $out, array_map( $safe, $row ), ',', '"', '' );
	}
	exit;
}

/* ---------- Page frame ---------- */

function lit_view( $name, $vars = array() ) {
	$GLOBALS['lit_page'] = array( 'title' => '', 'class' => '', 'bare' => false );
	extract( $vars, EXTR_SKIP ); // phpcs:ignore
	ob_start();
	require LIT_DIR . 'views/' . $name . '.php';
	$body = ob_get_clean();
	require LIT_DIR . 'views/frame.php';
}

function lit_set( $title, $class = '' ) {
	$GLOBALS['lit_page']['title'] = $title;
	$GLOBALS['lit_page']['class'] = $class;
}

function lit_stop( $message, $code = 400 ) {
	status_header( $code );
	lit_view( 'message', array( 'message' => $message ) );
	exit;
}

function lit_status_word( $s ) {
	$w = array( 'done' => 'Done', 'waiting' => 'Being marked', 'returned' => 'Needs changes', 'failed' => 'Not passed', 'started' => 'In progress', 'todo' => 'To do', 'marked' => 'Marked', 'paused' => 'Paused' );
	return $w[ $s ] ?? $s;
}

function lit_tag( $s, $score = null ) {
	return '<span class="tag tag-' . esc_attr( $s ) . '">' . esc_html( lit_status_word( $s ) . ( null !== $score && in_array( $s, array( 'done', 'failed' ), true ) ? ', ' . lit_score( $score ) : '' ) ) . '</span>';
}

function lit_video( $url, $title ) {
	$id = lit_youtube_id( $url );
	if ( ! $id ) { return ''; }
	list( $from, $to ) = lit_clip( $url );
	$note = $from || $to ? '<p class="clip">This part runs from ' . lit_clock( $from ) . ' to ' . ( $to ? lit_clock( $to ) : 'the end' ) . '.</p>' : '';
	return '<div class="video" data-yt="' . esc_attr( $id ) . '" data-start="' . (int) $from . '" data-end="' . (int) $to . '" data-title="' . esc_attr( $title ) . '"><button type="button" aria-label="Play video: ' . esc_attr( $title ) . '"><img src="https://i.ytimg.com/vi/' . esc_attr( $id ) . '/hqdefault.jpg" alt="" loading="lazy"><span class="play">' . lit_icon( 'lesson' ) . '</span></button></div>' . $note;
}

/** A small form that sends one instruction, shown as a button. */
/** The list of people waiting for a yes or no, kept apart so it cannot disturb the page it is on. */
function lit_pending( $only = '', $user = 0 ) { require LIT_DIR . 'views/part-pending.php'; }

/** What the loading screen says on the way to the next step of a course. */
function lit_loading_word( $next ) {
	if ( ! $next ) { return 'Loading'; }
	$w = array( 'lesson' => 'next lesson', 'quiz' => 'the quiz', 'assignment' => 'the assignment', 'exam' => 'the assessment' );
	return 'Loading ' . $w[ $next->type ];
}

/** The result of the lesson check someone has just passed, once. Empty for everyone else. */
function lit_passed( $user_id ) {
	$r = $user_id ? get_user_meta( $user_id, 'lit_passed', true ) : '';
	if ( ! is_array( $r ) ) { return ''; }
	delete_user_meta( $user_id, 'lit_passed' );
	if ( time() - $r['at'] > 60 ) { return ''; }
	$n    = (int) $r['n'];
	$say  = $r['tries'] < 2 ? ( 1 === $n ? 'You got it right first time.' : 'You got everything right first time.' ) : 'You got there on try ' . (int) $r['tries'] . '. Well done for going back to it.';
	$next = array( 'lesson' => 'Next lesson', 'quiz' => 'The quiz opens', 'assignment' => 'The assignment opens', 'exam' => 'The assessment opens' )[ $r['to'] ] ?? 'Moving on';
	return '<div class="passed"><span class="tick-big" aria-hidden="true">' . lit_icon( 'check' ) . '</span><p class="score">' . $n . ' of ' . $n . ' correct</p><p>' . esc_html( $say ) . '</p><p class="count" aria-hidden="true">' . esc_html( $next ) . ' in <em>3</em></p><button type="button" class="btn">Go now</button></div>';
}

/** The arrow on every way back. */
function lit_arrow() { return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12H5M11 5.500l-6.500 6.500 6.500 6.500"/></svg>'; }

function lit_goback( $url, $history = true ) {
	return '<p class="goback"><a href="' . esc_url( $url ) . '"' . ( $history ? ' data-back' : '' ) . '>' . lit_arrow() . 'Go back</a></p>';
}

function lit_button( $action, $fields, $label, $class = 'btn-quiet', $confirm = '' ) {
	$h = '<form method="post" class="inline"' . ( $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . lit_nonce( $action );
	foreach ( $fields as $k => $v ) { $h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; }
	return $h . '<button class="' . esc_attr( $class ) . '">' . $label . '</button></form>';
}

/* ---------- Keep students and instructors out of the WordPress dashboard ---------- */

add_filter( 'show_admin_bar', function ( $show ) { return current_user_can( 'edit_posts' ) ? $show : false; } );
add_action( 'admin_init', function () {
	if ( ! wp_doing_ajax() && current_user_can( 'lit_learn' ) && ! current_user_can( 'edit_posts' ) && false === strpos( $_SERVER['SCRIPT_NAME'] ?? '', 'admin-post.php' ) ) { wp_safe_redirect( lit_landing_for() ); exit; }
} );
add_filter( 'login_redirect', function ( $to, $req, $user ) {
	return ( $user instanceof WP_User && $user->has_cap( 'lit_learn' ) && ! $user->has_cap( 'edit_posts' ) ) ? lit_landing_for( $user ) : $to;
}, 10, 3 );
add_action( 'deleted_user', function ( $id ) {
	lit_delete_files( lit_rows( 'SELECT * FROM {submissions} WHERE user_id = %d', $id ) );
	foreach ( array( 'submissions', 'progress', 'enrolments', 'requests', 'notices', 'posts', 'notes', 'path_members', 'editors' ) as $t ) { if ( 'posts' === $t && ! empty( $GLOBALS['lit_keep_replies'] ) ) { continue; } lit_delete( $t, array( 'user_id' => $id ) ); }
	lit_update( 'groups', array( 'instructor_id' => 0 ), array( 'instructor_id' => $id ) );
	lit_update( 'path_members', array( 'instructor_id' => 0 ), array( 'instructor_id' => $id ) );
	foreach ( lit_rows( 'SELECT * FROM {paths} WHERE FIND_IN_SET(%d, instructor_ids)', $id ) as $p ) { lit_update( 'paths', array( 'instructor_ids' => implode( ',', array_diff( explode( ',', $p->instructor_ids ), array( (string) $id ) ) ) ), $p->id ); lit_path_changed( $p->id ); }
} );
