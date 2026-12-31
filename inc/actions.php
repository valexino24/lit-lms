<?php
/** What happens when a form is sent. Each handler checks permission before doing anything. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$GLOBALS['lit_error'] = '';

function lit_in( $key, $default = '' ) {
	return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default; // phpcs:ignore
}

function lit_go( $url ) {
	nocache_headers();
	wp_safe_redirect( $url, 303 );
	exit;
}

function lit_back( $text = '', $kind = 'ok', $hash = '' ) {
	if ( $text ) { lit_flash( $text, $kind ); }
	// Not wp_get_referer(): that returns nothing when a form is sent to its own page.
	$ref = wp_validate_redirect( (string) wp_get_raw_referer(), '' );
	lit_go( ( $ref ? strtok( $ref, '#' ) : lit_landing_for() ) . ( $hash ? '#' . $hash : '' ) );
}

function lit_need( $cap ) {
	if ( ! current_user_can( $cap ) ) { lit_stop( 'You do not have access to this.', 403 ); }
}

/** Slow down repeated tries from one place. */
function lit_too_many( $what, $max, $minutes, $count = true ) {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore
	$key = 'lit_rate_' . md5( $what . '|' . $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) { return true; }
	if ( $count ) { set_transient( $key, $n + 1, $minutes * MINUTE_IN_SECONDS ); }
	return false;
}

function lit_handle_post() {
	$action = sanitize_key( lit_in( 'lit_action' ) );
	if ( ! $action ) { return; }
	$fn = 'lit_do_' . $action;
	if ( ! function_exists( $fn ) ) { lit_stop( 'That form is not recognised.', 400 ); }
	if ( ! wp_verify_nonce( lit_in( '_litnonce' ), 'lit_' . $action ) ) {
		if ( in_array( $action, array( 'login', 'register' ), true ) ) { $GLOBALS['lit_error'] = 'This page had been open for a while. Please try again.'; return; }
		lit_stop( 'This page had been open for too long, so nothing was saved. Go back, refresh the page and try again.', 403 );
	}
	if ( ! is_user_logged_in() && ! in_array( $action, array( 'login', 'register' ), true ) ) { lit_go( lit_url( 'login' ) ); }
	$fn();
}

/* ---------- Accounts ---------- */

function lit_next_url( $user ) {
	$next = (string) lit_in( 'next' );
	return $next ? wp_validate_redirect( $next, lit_landing_for( $user ) ) : lit_landing_for( $user );
}

function lit_do_login() {
	$who  = trim( (string) lit_in( 'who' ) );
	$user = wp_signon( array( 'user_login' => $who, 'user_password' => (string) lit_in( 'pass' ), 'remember' => (bool) lit_in( 'remember' ) ), is_ssl() );
	if ( is_wp_error( $user ) ) {
		$known = array( 'lit_slow_down', 'lit_off' );
		$GLOBALS['lit_error'] = in_array( $user->get_error_code(), $known, true ) ? $user->get_error_message() : 'That email and password do not match. Check them and try again.';
		return;
	}
	lit_go( lit_next_url( $user ) );
}

function lit_do_register() {
	$fail = function ( $t ) { $GLOBALS['lit_error'] = $t; };
	if ( ! lit_can_signup() ) { return $fail( 'Sign-up is closed at the moment.' ); }
	if ( '' !== lit_in( 'website' ) ) { return $fail( 'Something went wrong. Please try again.' ); } // Filled in only by bots.
	if ( lit_too_many( 'register', 200, 60, false ) ) { return $fail( 'Too many accounts were made from here. Try again in an hour.' ); }
	$name  = mb_substr( sanitize_text_field( lit_in( 'name' ) ), 0, 80 );
	$email = strtolower( sanitize_email( lit_in( 'email' ) ) );
	$pass  = (string) lit_in( 'pass' );
	if ( mb_strlen( $name ) < 2 || preg_match( '~https?:|www\.|[<>]~i', $name ) ) { return $fail( 'Enter your full name.' ); }
	$bad = lit_email_problem( $email );
	if ( $bad ) { return $fail( $bad ); }
	$bad = lit_password_problem( $pass, $email, $name );
	if ( $bad ) { return $fail( $bad ); }
	if ( lit_email_taken( $email ) ) { return $fail( 'There is already an account with that email. Log in instead.' ); }
	$id = lit_make_user( $name, $email, $pass, 'lit_student' );
	if ( is_wp_error( $id ) ) { return $fail( 'The account could not be made. Please try again.' ); }
	lit_too_many( 'register', 200, 60 );
	if ( lit_new_accounts_wait() ) { update_user_meta( $id, 'lit_waiting', 1 ); }
	$want = preg_match( '~courses/([a-z0-9-]+)~', (string) lit_in( 'next' ), $m ) ? lit_course_by_slug( $m[1] ) : null;
	if ( $want && lit_can_enrol( $want ) && 'approval' === lit_settings( 'access' ) ) { lit_request( $want->id, $id ); }
	$path = preg_match( '~paths/([a-z0-9-]+)~', (string) lit_in( 'next' ), $m ) ? lit_path_by_slug( $m[1] ) : null;
	if ( $path && lit_can_join( $path ) && ( 'ask' === lit_join_rule( $path ) || ( 'self' === lit_join_rule( $path ) && 'open' !== lit_settings( 'access' ) ) ) ) { lit_ask_path( $path->id, $id ); }
	if ( lit_settings( 'verify' ) ) { lit_send_code( $id ); } else { lit_auto_paths( $id ); }
	$user = wp_signon( array( 'user_login' => $email, 'user_password' => $pass, 'remember' => true ), is_ssl() );
	if ( is_wp_error( $user ) ) { lit_go( lit_url( 'login' ) ); }
	if ( lit_settings( 'verify' ) || lit_new_accounts_wait() ) {
		if ( ! lit_settings( 'verify' ) && lit_is_waiting( $id ) ) { lit_tell_staff_request( $id ); }
		lit_go( lit_url( 'learn' ) );
	}
	lit_go( lit_next_url( $user ) );
}

function lit_tell_staff_request( $id ) {
	$want = (int) lit_val( 'SELECT course_id FROM {requests} WHERE user_id = %d LIMIT 1', $id );
	$c    = $want ? lit_row( 'courses', $want ) : lit_row( 'paths', (int) lit_val( 'SELECT path_id FROM {path_members} WHERE user_id = %d AND joined_at = 0 LIMIT 1', $id ) );
	lit_notify_staff( $want, 0, 'request', lit_name( $id ) . ' is waiting for approval', lit_name( $id ) . ( $c ? ' asked to enroll in ' . $c->title . '.' : ' created an account and has not chosen a course yet.' ), 'teach/requests', 'new-' . $id );
}

function lit_do_verify() {
	$id  = get_current_user_id();
	$bad = lit_check_code( $id, (string) lit_in( 'code' ) );
	if ( $bad ) { lit_back( $bad, 'bad' ); }
	$on = lit_auto_paths( $id );
	if ( lit_is_waiting( $id ) ) { lit_tell_staff_request( $id ); }
	$c = lit_rows( 'SELECT c.* FROM {requests} r JOIN {courses} c ON c.id = r.course_id WHERE r.user_id = %d LIMIT 1', $id );
	lit_flash( 'Your email is confirmed.' . ( $on ? ' You are on ' . $on . '.' : '' ) );
	if ( $on ) { lit_go( lit_url( 'learn' ) ); }
	lit_go( lit_url( 'open' === lit_settings( 'access' ) ? 'courses' : 'learn' ) );
}

function lit_do_resend_code() {
	$id = get_current_user_id();
	$c  = get_user_meta( $id, 'lit_code', true );
	if ( ! $c ) { lit_back(); }
	if ( is_array( $c ) && time() - $c['sent'] < 60 ) { lit_back( 'Wait a minute before asking for another code.', 'bad' ); }
	if ( lit_too_many( 'resend|' . $id, 6, 60 ) ) { lit_back( 'You have asked for a lot of codes. Try again in an hour.', 'bad' ); }
	$ok = lit_send_code( $id );
	lit_back( $ok ? 'A new code is on its way. Check your spam folder too.' : 'The email could not be sent. Tell an admin, who can approve you without it.', $ok ? 'ok' : 'bad' );
}

function lit_make_user( $name, $email, $pass, $role ) {
	$base  = sanitize_user( strstr( $email, '@', true ), true );
	$login = $base ? $base : 'member';
	$n     = 2;
	while ( username_exists( $login ) ) { $login = $base . $n++; }
	$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $name, 'first_name' => strtok( $name, ' ' ), 'last_name' => trim( (string) strstr( $name, ' ' ) ), 'user_nicename' => sanitize_title( $name ) . '-' . wp_rand( 1000, 9999 ), 'role' => $role ) );
	if ( ! is_wp_error( $id ) ) { update_user_meta( $id, 'lit_email_key', lit_email_key( $email ) ); }
	return $id;
}

function lit_do_logout() {
	wp_logout();
	lit_go( lit_home_url() );
}

/* ---------- Students ---------- */

function lit_do_enrol() {
	$c = lit_row( 'courses', (int) lit_in( 'course_id' ) );
	if ( lit_is_staff( get_current_user_id() ) ) { lit_back( 'Instructors and admins do not enroll. You can open any course without it.', 'bad' ); }
	if ( ! $c || ! lit_can_enrol( $c ) ) { lit_back( 'This course is not taking new students right now.', 'bad' ); }
	if ( lit_unverified( get_current_user_id() ) ) { lit_go( lit_url( 'learn' ) ); }
	$first = lit_missing_prereq( $c, get_current_user_id() );
	if ( $first ) { lit_back( 'Finish ' . $first->title . ' before you take this course.', 'bad' ); }
	if ( 'manual' === lit_join_rule() ) { lit_back( 'An admin or instructor adds students to this course.', 'bad' ); }
	if ( 'ask' === lit_join_rule() ) {
		lit_request( $c->id, get_current_user_id() );
		lit_notify_staff( $c->id, 0, 'request', lit_name( get_current_user_id() ) . ' asked to enroll in ' . $c->title, 'Approve or decline this under Requests.', 'teach/requests', 'req-' . $c->id . '-' . get_current_user_id() );
		lit_back( 'Enrollment sent. The course opens on your page once it is approved.' );
	}
	lit_enrol( $c, get_current_user_id() );
	lit_flash( 'You are enrolled in ' . $c->title . '.' );
	lit_go( lit_url( 'learn/' . $c->slug ) );
}

/** Load an item and check that this student may hand in work for it right now. */
function lit_open_item( $types ) {
	$i = lit_row( 'items', (int) lit_in( 'item_id' ) );
	if ( ! $i || ! in_array( $i->type, $types, true ) ) { lit_stop( 'That page no longer exists.', 404 ); }
	$c = lit_row( 'courses', $i->course_id );
	$e = lit_enrolment( $c->id, get_current_user_id() );
	if ( ! $e || 'published' !== $c->status ) { lit_stop( 'You are not on this course.', 403 ); }
	if ( $e->paused_at ) { lit_stop( 'Your access to this course is paused. Speak to your instructor.', 403 ); }
	$w  = lit_row( 'weeks', $i->week_id );
	$st = lit_week_state( $c, $w, lit_week_no( $w ), $e );
	$first = $st->open ? lit_blocked_by( $c, $i, get_current_user_id() ) : null;
	if ( $first ) { lit_stop( 'Finish ' . $first->title . ' before this one.', 403 ); }
	return array( $i, $c, $e, $st );
}

/** Where to go after the last lesson of a course: the next course on the path, the path, or the course page. */
function lit_after_course( $c, $e ) {
	$x = lit_path_of( $e );
	if ( ! $x ) { return lit_url( 'learn/' . $c->slug ); }
	$n = lit_path_next( $x[0], $c->id );
	if ( $n && ! lit_path_wait( $x[0], $n->id, $e->user_id ) ) { foreach ( lit_items( $n->id ) as $i ) { return lit_url( 'learn/' . $n->slug . '/' . $i->id ); } }
	return lit_url( 'paths/' . $x[0]->slug );
}

function lit_week_no( $week ) {
	foreach ( lit_weeks( $week->course_id ) as $n => $w ) { if ( (int) $w->id === (int) $week->id ) { return $n + 1; } }
	return 1;
}

function lit_do_lesson_done() {
	list( $i, $c, $e, $st ) = lit_open_item( array( 'lesson' ) );
	if ( ! $st->submit ) { lit_back( $st->open ? 'This course has ended, so progress can no longer change.' : 'This week is not open.', 'bad' ); }
	$uid = get_current_user_id();
	if ( lit_in( 'undo' ) ) {
		lit_delete( 'progress', array( 'user_id' => $uid, 'item_id' => $i->id ) );
		lit_back();
	}
	if ( lit_questions( $i ) ) {
		// The lesson check: every answer has to be right before the lesson counts as done.
		$paper = lit_paper( $i, lit_check_seed( $i->id, $uid ) );
		$given = lit_read_answers( $paper, lit_in( 'a', array() ) );
		$marks = lit_mark( $paper, $given );
		if ( in_array( 0, $marks, true ) ) { $GLOBALS['lit_check'] = array( 'given' => $given, 'marks' => $marks ); return; }
	}
	if ( ! lit_val( 'SELECT id FROM {progress} WHERE user_id = %d AND item_id = %d', $uid, $i->id ) ) {
		lit_insert( 'progress', array( 'user_id' => $uid, 'course_id' => $c->id, 'item_id' => $i->id, 'done_at' => time() ) );
	}
	lit_recount( $c->id, $uid );
	$go = (int) lit_in( 'then' );
	lit_go( $go ? lit_url( 'learn/' . $c->slug . '/' . $go ) : lit_after_course( $c, $e ) );
}

function lit_do_start_quiz() {
	list( $i, $c, $e, $st ) = lit_open_item( array( 'quiz', 'exam' ) );
	if ( ! $st->submit ) { lit_back( 'This ' . $i->type . ' is closed.', 'bad' ); }
	$uid = get_current_user_id();
	lit_close_expired( $i, $uid );
	$subs = lit_attempts( $i->id, $uid );
	$last = $subs ? end( $subs ) : null;
	if ( $last && 'started' === $last->status ) { lit_back(); }
	if ( $last && 'submitted' === $last->status ) { lit_back( 'Your last attempt is still being marked.', 'bad' ); }
	if ( count( $subs ) >= $i->attempts ) { lit_back( 'You have used all your attempts.', 'bad' ); }
	$q = lit_paper( $i, wp_generate_password( 12, false ) );
	if ( ! $q ) { lit_back( 'This quiz has no questions yet.', 'bad' ); }
	lit_insert( 'submissions', array( 'course_id' => $c->id, 'item_id' => $i->id, 'user_id' => $uid, 'attempt' => count( $subs ) + 1, 'status' => 'started', 'answers' => wp_json_encode( array( 'questions' => $q, 'given' => array() ) ), 'content' => '', 'marks' => '', 'feedback' => '', 'started_at' => time() ) );
	lit_back();
}

function lit_do_submit_quiz() {
	list( $i, $c, $e, $st ) = lit_open_item( array( 'quiz', 'exam' ) );
	$uid = get_current_user_id();
	if ( ! $st->submit ) { lit_back( 'This ' . $i->type . ' has closed, so your answers were not accepted.', 'bad' ); }
	lit_close_expired( $i, $uid );
	$s = lit_rows( "SELECT * FROM {submissions} WHERE item_id = %d AND user_id = %d AND status = 'started' ORDER BY attempt DESC LIMIT 1", $i->id, $uid );
	if ( ! $s ) { lit_back( 'There is no attempt in progress. If you were being timed, the time ran out.', 'bad' ); }
	$s    = $s[0];
	$data = json_decode( $s->answers, true );
	$given = lit_read_answers( $data['questions'], lit_in( 'a', array() ) );
	$marks  = lit_mark( $data['questions'], $given );
	$review = in_array( null, $marks, true );
	$data['given'] = $given;
	global $wpdb;
	// The status check in the WHERE stops a double tap from being counted twice.
	lit_update( 'submissions', array(
		'answers' => wp_json_encode( $data ), 'marks' => wp_json_encode( $marks ), 'submitted_at' => time(),
		'status' => $review ? 'submitted' : 'graded', 'graded_at' => $review ? 0 : time(),
	) + ( $review ? array() : array( 'score' => lit_marks_to_score( $data['questions'], $marks ) ) ), array( 'id' => $s->id, 'status' => 'started' ) );
	if ( $review ) { lit_notify_staff( $c->id, $uid, 'marking', 'To mark: ' . $i->title, lit_name( $uid ) . ' handed in ' . $i->title . '.', 'teach/work/' . $s->id, 'mark-' . $s->id ); }
	lit_recount( $c->id, $uid );
	lit_back( '', 'ok', 'result' );
}

function lit_do_submit_assignment() {
	list( $i, $c, $e, $st ) = lit_open_item( array( 'assignment' ) );
	$uid = get_current_user_id();
	if ( ! $st->submit ) { lit_back( 'This assignment has closed, so your work was not accepted.', 'bad' ); }
	$subs = lit_attempts( $i->id, $uid );
	$last = $subs ? end( $subs ) : null;
	if ( $last && 'graded' === $last->status ) { lit_back( 'This assignment has already been marked.', 'bad' ); }
	$text = mb_substr( sanitize_textarea_field( lit_in( 'content' ) ), 0, 50000 );
	$link = esc_url_raw( trim( (string) lit_in( 'link' ) ), array( 'http', 'https' ) );
	$file = null;
	if ( ! empty( $_FILES['file']['name'] ) ) {
		$file = lit_store_file( $_FILES['file'] ); // phpcs:ignore
		if ( is_wp_error( $file ) ) { lit_back( $file->get_error_message(), 'bad' ); }
	}
	$keep = $last && in_array( $last->status, array( 'submitted', 'returned' ), true ) && $last->file_path;
	if ( '' === $text && '' === $link && ! $file && ! $keep ) { lit_back( 'Write something, add a link or attach a file first.', 'bad' ); }
	$row = array( 'content' => $text, 'link' => mb_substr( $link, 0, 500 ), 'status' => 'submitted', 'submitted_at' => time() );
	if ( $file ) { $row['file_path'] = $file[0]; $row['file_name'] = $file[1]; }
	if ( $last && 'submitted' === $last->status ) {
		if ( $file ) { lit_delete_files( array( $last ) ); }
		lit_update( 'submissions', $row, $last->id );
	} else {
		if ( $keep && ! $file ) {
			// A returned piece keeps its own file; the new version gets a copy.
			$copy = wp_generate_password( 32, false ) . '.' . pathinfo( $last->file_path, PATHINFO_EXTENSION );
			if ( copy( lit_file_dir() . basename( $last->file_path ), lit_file_dir() . $copy ) ) { $row['file_path'] = $copy; $row['file_name'] = $last->file_name; }
		}
		lit_insert( 'submissions', $row + array( 'course_id' => $c->id, 'item_id' => $i->id, 'user_id' => $uid, 'attempt' => count( $subs ) + 1, 'answers' => '', 'marks' => '', 'feedback' => '', 'started_at' => time() ) );
	}
	$new = lit_attempts( $i->id, $uid );
	lit_notify_staff( $c->id, $uid, 'marking', 'To mark: ' . $i->title, lit_name( $uid ) . ' handed in ' . $i->title . '.', 'teach/work/' . end( $new )->id, 'mark-' . end( $new )->id );
	lit_back( 'Your assignment is in. Your instructor will read it.' );
}

/* ---------- Instructors ---------- */

/** Mark one piece of work. $d: feedback, decision (grade or return), score, and m for written quiz answers. */
function lit_grade( $s, $d, $by ) {
	if ( ! $s || 'started' === $s->status || ! lit_can_mark( $s->course_id, $s->user_id, $by ) ) { return new WP_Error( 'lit', 'You cannot mark this piece of work.' ); }
	$i   = lit_row( 'items', $s->item_id );
	$c   = lit_row( 'courses', $s->course_id );
	$row = array( 'feedback' => sanitize_textarea_field( (string) ( $d['feedback'] ?? '' ) ), 'graded_by' => $by, 'graded_at' => time() );
	if ( 'assignment' === $i->type ) {
		if ( 'return' === ( $d['decision'] ?? '' ) ) {
			if ( '' === $row['feedback'] ) { return new WP_Error( 'lit', 'Say what needs changing before you send it back.' ); }
			$row['status'] = 'returned';
			$row['score']  = null;
		} else {
			if ( ! is_numeric( $d['score'] ?? '' ) ) { return new WP_Error( 'lit', 'Enter a score from 0 to 100.' ); }
			$row['score']  = min( 100, max( 0, (float) $d['score'] ) );
			$row['status'] = 'graded';
		}
	} else {
		$data  = json_decode( $s->answers, true );
		$marks = (array) json_decode( $s->marks, true );
		$new   = (array) ( $d['m'] ?? array() );
		foreach ( $data['questions'] as $n => $q ) {
			if ( 'text' !== $q['type'] ) { continue; }
			if ( ! isset( $new[ $n ] ) || ! is_numeric( $new[ $n ] ) ) { return new WP_Error( 'lit', 'Give a mark for every written answer.' ); }
			$marks[ $n ] = min( $q['points'], max( 0, (float) $new[ $n ] ) );
		}
		$row['marks']  = wp_json_encode( $marks );
		$row['score']  = lit_marks_to_score( $data['questions'], $marks );
		$row['status'] = 'graded';
	}
	lit_update( 'submissions', $row, $s->id );
	lit_notify( $s->user_id, 'marked', ( 'returned' === $row['status'] ? 'Changes needed: ' : 'Marked: ' ) . $i->title, ( 'returned' === $row['status'] ? 'Your instructor asked for changes.' : 'You scored ' . lit_score( $row['score'] ) . '.' ) . ( $row['feedback'] ? "\n\n" . $row['feedback'] : '' ), 'learn/' . $c->slug . '/' . $i->id, 'marked-' . $s->id . '-' . time(), $by );
	lit_recount( $s->course_id, $s->user_id );
	return lit_row( 'submissions', $s->id );
}

function lit_do_grade() {
	lit_need( 'lit_teach' );
	$s = lit_row( 'submissions', (int) lit_in( 'submission_id' ) );
	if ( ! $s || ! lit_can_mark( $s->course_id, $s->user_id, get_current_user_id() ) ) { lit_stop( 'You cannot mark this piece of work.', 403 ); }
	$r = lit_grade( $s, array( 'feedback' => lit_in( 'feedback' ), 'decision' => lit_in( 'decision' ), 'score' => lit_in( 'score' ), 'm' => lit_in( 'm', array() ) ), get_current_user_id() );
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	lit_flash( 'returned' === $r->status ? 'Sent back to ' . lit_name( $s->user_id ) . '.' : 'Marked: ' . lit_score( $r->score ) . ' for ' . lit_name( $s->user_id ) . '.' );
	lit_go( lit_url( 'teach' ) );
}

/** Pause or bring back one student on one course. Instructors can do this for their own groups. */
function lit_do_pause() {
	lit_need( 'lit_teach' );
	$e = lit_row( 'enrolments', (int) lit_in( 'enrolment_id' ) );
	if ( ! $e || ! lit_can_mark( $e->course_id, $e->user_id, get_current_user_id() ) ) { lit_stop( 'That student is not in your groups.', 403 ); }
	lit_update( 'enrolments', array( 'paused_at' => $e->paused_at ? 0 : time() ), $e->id );
	lit_back( lit_name( $e->user_id ) . ( $e->paused_at ? ' can use this course again.' : ' can no longer open this course.' ) );
}

/** Switch a whole account off or on. Admins only. */
function lit_do_switch() {
	lit_need( 'lit_manage' );
	$id = (int) lit_in( 'user_id' );
	if ( ! lit_can_edit_person( $id ) || get_current_user_id() === $id ) { lit_back( 'That account is managed in WordPress.', 'bad' ); }
	$off = ! lit_is_off( $id );
	lit_switch_account( $id, $off );
	lit_back( lit_name( $id ) . ( $off ? ' has been logged out and cannot log in.' : ' can log in again.' ) );
}

function lit_do_message() {
	lit_need( 'lit_manage' );
	if ( lit_too_many( 'message|' . get_current_user_id(), 20, 60 ) ) { lit_back( 'You have sent a lot of messages. Try again in an hour.', 'bad' ); }
	$r = lit_send_message( get_current_user_id(), (string) lit_in( 'to' ), (string) lit_in( 'subject' ), (string) lit_in( 'body' ) );
	if ( is_wp_error( $r ) ) { $GLOBALS['lit_error'] = $r->get_error_message(); return; }
	lit_back( 'Sent to ' . lit_plural( $r, 'person', 'people' ) . '. The emails go out over the next few minutes.' );
}

/* ---------- Questions, notes and profile ---------- */

function lit_do_post() {
	$i = lit_row( 'items', (int) lit_in( 'item_id' ) );
	$u = get_current_user_id();
	if ( ! $i ) { lit_stop( 'That page no longer exists.', 404 ); }
	$body = mb_substr( sanitize_textarea_field( lit_in( 'body' ) ), 0, 4000 );
	if ( '' === $body ) { lit_back( 'Write something first.', 'bad', 'ask' ); }
	if ( lit_too_many( 'post|' . $u, 30, 60 ) ) { lit_back( 'You have posted a lot. Try again in an hour.', 'bad', 'ask' ); }
	$c      = lit_row( 'courses', $i->course_id );
	$parent = lit_row( 'posts', (int) lit_in( 'parent_id' ) );
	$e      = lit_enrolment( $c->id, $u );
	if ( $parent && (int) $parent->item_id === (int) $i->id && ! $parent->parent_id && lit_can_answer( $parent, $u ) ) {
		lit_insert( 'posts', array( 'course_id' => $c->id, 'item_id' => $i->id, 'user_id' => $u, 'group_id' => $parent->group_id, 'parent_id' => $parent->id, 'body' => $body, 'created_at' => time() ) );
		lit_update( 'posts', array( 'answered' => 1 ), $parent->id );
		lit_notify( $parent->user_id, 'answer', 'Your question was answered', $body . "\n\n" . lit_name( $u ), 'questions#q' . $parent->id, 'answer-' . $parent->id . '-' . time(), $u );
		lit_back( 'Reply sent to ' . lit_name( $parent->user_id ) . '.', 'ok', 'q' . $parent->id );
	}
	list( $i, $c, $e, $st ) = lit_open_item( array( 'lesson', 'quiz', 'exam', 'assignment' ) );
	if ( ! $st->open ) { lit_stop( 'This week is not open.', 403 ); }
	if ( $parent && ( (int) $parent->item_id !== (int) $i->id || $parent->parent_id || (int) $parent->group_id !== (int) $e->group_id ) ) { lit_stop( 'That question is not in your group.', 403 ); }
	$id = lit_insert( 'posts', array( 'course_id' => $c->id, 'item_id' => $i->id, 'user_id' => $u, 'group_id' => $e->group_id, 'parent_id' => $parent ? $parent->id : 0, 'body' => $body, 'created_at' => time() ) );
	if ( ! $parent ) { lit_notify_staff( $c->id, $u, 'question', 'Question on ' . $i->title, lit_name( $u ) . " asked:\n\n" . $body, 'questions#q' . $id, 'post-' . $id ); }
	elseif ( (int) $parent->user_id === $u && $parent->answered ) {
		// The student wrote back, so the question needs a reply again.
		lit_update( 'posts', array( 'answered' => 0 ), $parent->id );
		lit_notify_staff( $c->id, $u, 'question', 'Another question on ' . $i->title, lit_name( $u ) . " wrote back:\n\n" . $body, 'questions#q' . $parent->id, 'post-' . $id );
	}
	lit_back( $parent ? 'Reply posted.' : 'Question sent. You will be told when your instructor replies.', 'ok', $parent ? 'q' . $parent->id : 'ask' );
}

function lit_do_delete_post() {
	$p = lit_row( 'posts', (int) lit_in( 'post_id' ) );
	if ( ! $p || ( (int) $p->user_id !== get_current_user_id() && ! lit_can_answer( $p, get_current_user_id() ) ) ) { lit_stop( 'You cannot delete that.', 403 ); }
	lit_delete( 'posts', array( 'parent_id' => $p->id ) );
	lit_delete( 'posts', array( 'id' => $p->id ) );
	if ( $p->parent_id ) {
		// Without a reply from staff the question is waiting again.
		$left = array_filter( lit_rows( 'SELECT user_id FROM {posts} WHERE parent_id = %d', $p->parent_id ), function ( $r ) { return lit_is_staff( $r->user_id ); } );
		if ( ! $left ) { lit_update( 'posts', array( 'answered' => 0 ), $p->parent_id ); }
		lit_back( 'Reply deleted.', 'ok', 'q' . $p->parent_id );
	}
	lit_back( 'Question deleted.' );
}

function lit_do_note() {
	list( $i, $c, $e, $st ) = lit_open_item( array( 'lesson', 'quiz', 'exam', 'assignment' ) );
	if ( ! $st->open ) { lit_stop( 'This week is not open.', 403 ); }
	$body = mb_substr( sanitize_textarea_field( lit_in( 'body' ) ), 0, 20000 );
	$id   = lit_val( 'SELECT id FROM {notes} WHERE user_id = %d AND item_id = %d', get_current_user_id(), $i->id );
	if ( '' === $body ) { if ( $id ) { lit_delete( 'notes', array( 'id' => $id ) ); } }
	elseif ( $id ) { lit_update( 'notes', array( 'body' => $body, 'updated_at' => time() ), $id ); }
	else { lit_insert( 'notes', array( 'user_id' => get_current_user_id(), 'course_id' => $c->id, 'item_id' => $i->id, 'body' => $body, 'updated_at' => time() ) ); }
	lit_back( 'Note saved.', 'ok', 'notes' );
}

function lit_do_profile() {
	$u    = wp_get_current_user();
	$name = mb_substr( sanitize_text_field( lit_in( 'name' ) ), 0, 80 );
	if ( mb_strlen( $name ) < 2 || preg_match( '~https?:|www\.~i', $name ) ) { lit_back( 'Enter your full name.', 'bad' ); }
	wp_update_user( array( 'ID' => $u->ID, 'display_name' => $name, 'first_name' => strtok( $name, ' ' ), 'last_name' => trim( (string) strstr( $name, ' ' ) ) ) );
	if ( lit_in( 'mail' ) ) { delete_user_meta( $u->ID, 'lit_mail_off' ); } else { update_user_meta( $u->ID, 'lit_mail_off', 1 ); }
	lit_back( 'Saved.' );
}

function lit_do_change_password() {
	$u = wp_get_current_user();
	if ( lit_too_many( 'pw|' . $u->ID, 8, 15 ) ) { lit_back( 'Too many tries. Wait 15 minutes.', 'bad' ); }
	if ( ! wp_check_password( (string) lit_in( 'old' ), $u->user_pass, $u->ID ) ) { lit_back( 'Your current password is not right.', 'bad' ); }
	$new = (string) lit_in( 'pass' );
	$bad = lit_password_problem( $new, $u->user_email, $u->display_name );
	if ( $bad ) { lit_back( $bad, 'bad' ); }
	wp_set_password( $new, $u->ID );
	WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
	wp_set_auth_cookie( $u->ID, true, is_ssl() );
	lit_go( lit_url( 'profile', array( 'changed' => 1 ) ) );
}

/* ---------- Admins: courses ---------- */

function lit_done( $r, $ok, $hash = '' ) {
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	lit_back( $ok, 'ok', $hash );
}

/** What instructors with edit privilege may change on a course. Dates, publishing and joining stay with admins. */
function lit_only( $d, $keys ) { return current_user_can( 'lit_manage' ) ? $d : array_intersect_key( $d, array_flip( $keys ) ); }

/** Editors may not delete anything students have already worked on. */
function lit_need_unused( $item_ids ) {
	if ( current_user_can( 'lit_manage' ) || ! $item_ids ) { return; }
	$in = implode( ',', array_map( 'intval', $item_ids ) );
	foreach ( array( 'submissions', 'progress', 'posts', 'notes' ) as $t ) { if ( lit_val( 'SELECT COUNT(*) FROM {' . $t . "} WHERE item_id IN ($in)" ) ) { lit_back( 'Students have already worked on this, so only an admin can delete it.', 'bad' ); } }
}

function lit_do_set_editor() {
	lit_need( 'lit_manage' );
	$kind = 'path' === lit_in( 'kind' ) ? 'path' : 'course';
	$x    = lit_row( 'path' === $kind ? 'paths' : 'courses', (int) lit_in( 'ref_id' ) );
	$u    = (int) lit_in( 'user_id' );
	$on   = (bool) lit_in( 'on' );
	if ( ! $x || ! lit_is_staff( $u ) ) { lit_back( 'Choose an instructor.', 'bad' ); }
	lit_set_editor( $kind, $x->id, $u, $on );
	lit_back( lit_name( $u ) . ( $on ? ' can now edit ' : ' can no longer edit ' ) . $x->title . ( 'path' === $kind ? ' and the courses on it.' : '.' ), 'ok', 'editors' );
}

function lit_do_save_course() {
	$id = (int) lit_in( 'course_id' );
	if ( $id ) { lit_need_edit( lit_row( 'courses', $id ) ); } else { lit_need( 'lit_manage' ); }
	$d  = array();
	foreach ( array( 'title', 'summary', 'description', 'status', 'schedule', 'late_rule', 'after_end', 'week_days', 'grace_days', 'start_date', 'prereq' ) as $k ) { if ( isset( $_POST[ $k ] ) ) { $d[ $k ] = lit_in( $k ); } }
	$d['enrol_open'] = (bool) lit_in( 'enrol_open' );
	if ( $id ) { $d['in_order'] = (bool) lit_in( 'in_order' ); }
	if ( ! $id ) { $d['status'] = 'draft'; }
	$pic = lit_picture( 'image' );
	if ( is_wp_error( $pic ) ) { lit_back( $pic->get_error_message(), 'bad' ); }
	if ( $pic ) { $d['image'] = $pic; } elseif ( lit_in( 'clear_image' ) ) { $d['image'] = ''; }
	$r = lit_save_course( lit_only( $d, array( 'title', 'summary', 'description', 'image' ) ), $id );
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	if ( ! $id ) {
		for ( $n = 0, $w = min( 30, max( 1, (int) lit_in( 'weeks', 2 ) ) ); $n < $w; $n++ ) { lit_save_week( array(), 0, $r ); }
		lit_flash( 'Course created as a draft. Add lessons to each week, then publish it.' );
		lit_go( lit_url( 'manage/course/' . $r ) );
	}
	lit_back( 'Course settings saved.' );
}

function lit_do_publish() {
	lit_need( 'lit_manage' );
	$id = (int) lit_in( 'course_id' );
	$to = 'published' === lit_in( 'to' ) ? 'published' : 'draft';
	if ( 'published' === $to && ! lit_val( 'SELECT COUNT(*) FROM {items} WHERE course_id = %d', $id ) ) { lit_back( 'Add at least one lesson before publishing.', 'bad' ); }
	lit_done( lit_save_course( array( 'status' => $to ), $id ), 'published' === $to ? 'Published. Students can now see this course.' : 'Moved back to draft. Students cannot see it.' );
}

function lit_do_delete_course() {
	lit_need( 'lit_manage' );
	$c = lit_row( 'courses', (int) lit_in( 'course_id' ) );
	if ( ! $c ) { lit_back(); }
	if ( trim( (string) lit_in( 'confirm' ) ) !== $c->title ) { lit_back( 'Type the course title exactly to delete it.', 'bad' ); }
	lit_delete_course( $c->id );
	lit_flash( 'Deleted ' . $c->title . '.' );
	lit_go( lit_url( 'manage/courses' ) );
}

function lit_do_add_week() { lit_need_edit( lit_row( 'courses', (int) lit_in( 'course_id' ) ) ); $id = lit_save_week( array(), 0, (int) lit_in( 'course_id' ) ); lit_back( 'Week added.', 'ok', 'week-' . $id ); }
function lit_do_save_week() { lit_need_edit( lit_course_of( 'weeks', lit_in( 'week_id' ) ) ); lit_done( lit_save_week( lit_only( array( 'title' => lit_in( 'title' ), 'intro' => lit_in( 'intro' ), 'lock_mode' => lit_in( 'lock_mode' ) ), array( 'title', 'intro' ) ), (int) lit_in( 'week_id' ) ), 'Week saved.', 'week-' . (int) lit_in( 'week_id' ) ); }
/** The course a week or an item belongs to. */
function lit_course_of( $table, $id ) { $x = lit_row( $table, (int) $id ); return $x ? lit_row( 'courses', $x->course_id ) : null; }

function lit_do_delete_week() { lit_need_edit( lit_course_of( 'weeks', lit_in( 'week_id' ) ) ); lit_need_unused( wp_list_pluck( lit_rows( 'SELECT id FROM {items} WHERE week_id = %d', (int) lit_in( 'week_id' ) ), 'id' ) ); lit_delete_week( (int) lit_in( 'week_id' ) ); lit_back( 'Week deleted.' ); }
function lit_do_move() {
	$t = 'weeks' === lit_in( 'table' ) ? 'weeks' : 'items';
	lit_need_edit( lit_course_of( $t, lit_in( 'id' ) ) );
	lit_move( $t, (int) lit_in( 'id' ), (int) lit_in( 'by' ) < 0 ? -1 : 1 );
	lit_back( '', 'ok', 'week-' . (int) lit_in( 'week_id' ) );
}

function lit_do_save_item() {
	$id = (int) lit_in( 'item_id' );
	lit_need_edit( $id ? lit_course_of( 'items', $id ) : lit_course_of( 'weeks', lit_in( 'week_id' ) ) );
	$d  = array();
	foreach ( array( 'type', 'title', 'body', 'video', 'video_start', 'video_end', 'minutes', 'pass_mark', 'attempts', 'time_limit', 'draw' ) as $k ) { if ( isset( $_POST[ $k ] ) ) { $d[ $k ] = lit_in( $k ); } }
	if ( isset( $_POST['draw'] ) ) { $d['shuffle'] = (bool) lit_in( 'shuffle' ); }
	if ( isset( $_POST['questions'] ) ) {
		$d['questions'] = json_decode( lit_in( 'questions' ), true );
		if ( ! is_array( $d['questions'] ) ) { lit_back( 'The questions could not be read, so nothing was saved. Try again.', 'bad' ); }
	}
	$r = lit_save_item( $d, $id, (int) lit_in( 'week_id' ) );
	if ( is_wp_error( $r ) ) {
		// Show the form again with what was typed, so nothing is lost.
		$GLOBALS['lit_error'] = $r->get_error_message();
		$GLOBALS['lit_draft'] = $d;
		return;
	}
	$i = lit_row( 'items', $r );
	lit_flash( lit_type_name( $i->type ) . ' saved.' );
	lit_go( lit_url( 'manage/course/' . $i->course_id ) . '#week-' . $i->week_id );
}

function lit_do_delete_item() {
	$i = lit_row( 'items', (int) lit_in( 'item_id' ) );
	if ( ! $i ) { lit_back(); }
	lit_need_edit( lit_row( 'courses', $i->course_id ) );
	lit_need_unused( array( $i->id ) );
	lit_delete_item( $i->id );
	lit_flash( 'Deleted ' . $i->title . '.' );
	lit_go( lit_url( 'manage/course/' . $i->course_id ) . '#week-' . $i->week_id );
}

function lit_do_import_course() {
	lit_need( 'lit_manage' );
	$raw = (string) lit_in( 'json' );
	if ( ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) ) { $raw = file_get_contents( $_FILES['file']['tmp_name'] ); } // phpcs:ignore
	$d = json_decode( preg_replace( '/^```(?:json)?\s*|\s*```$/', '', trim( $raw ) ), true );
	if ( ! is_array( $d ) ) { lit_back( 'That is not a course file. It should start with { and end with }.', 'bad' ); }
	$r = lit_import_course( $d );
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	lit_flash( 'Course added as a draft. Check it over, then publish.' );
	lit_go( lit_url( 'manage/course/' . $r ) );
}

/* ---------- Admins: groups and students ---------- */

function lit_do_save_group() {
	lit_need( 'lit_manage' );
	$name = mb_substr( sanitize_text_field( lit_in( 'name' ) ), 0, 120 );
	$ins  = (int) lit_in( 'instructor_id' );
	if ( '' === $name ) { lit_back( 'Give the group a name.', 'bad' ); }
	if ( $ins && ! user_can( $ins, 'lit_teach' ) ) { $ins = 0; }
	$row = array( 'name' => $name, 'instructor_id' => $ins );
	if ( (int) lit_in( 'group_id' ) ) { lit_update( 'groups', $row, (int) lit_in( 'group_id' ) ); }
	elseif ( lit_row( 'courses', (int) lit_in( 'course_id' ) ) ) { lit_insert( 'groups', $row + array( 'course_id' => (int) lit_in( 'course_id' ) ) ); }
	lit_back( 'Group saved.' );
}

function lit_do_delete_group() {
	lit_need( 'lit_manage' );
	$id = (int) lit_in( 'group_id' );
	lit_update( 'enrolments', array( 'group_id' => 0 ), array( 'group_id' => $id ) );
	lit_delete( 'groups', array( 'id' => $id ) );
	lit_back( 'Group deleted. Its students are still on the course.' );
}

/** Admins: put ticked students on a course or a learning path. */
function lit_do_group_add() {
	lit_need( 'lit_manage' );
	list( $kind, $id ) = array_pad( explode( '-', (string) lit_in( 'group' ) ), 2, 0 );
	$n   = 0;
	$bad = '';
	foreach ( array_slice( array_unique( array_map( 'intval', (array) lit_in( 'students', array() ) ) ), 0, 500 ) as $u ) {
		$r = 'path' === $kind ? lit_approve( $u, array(), get_current_user_id(), array( (int) $id ) ) : lit_approve( $u, array( (int) $id ), get_current_user_id() );
		if ( is_wp_error( $r ) ) { $bad = $r->get_error_message(); } else { $n++; }
	}
	if ( ! $n ) { lit_back( $bad ? $bad : 'Tick at least one student first.', 'bad' ); }
	$x = lit_row( 'path' === $kind ? 'paths' : 'courses', (int) $id );
	lit_back( lit_plural( $n, 'student is', 'students are' ) . ' on ' . $x->title . '.' );
}

function lit_do_add_student() {
	lit_need( 'lit_manage' );
	$c = lit_row( 'courses', (int) lit_in( 'course_id' ) );
	if ( $c && ! lit_can_preview( $c, get_current_user_id() ) ) { lit_stop( 'You do not teach a group on that course.', 403 ); }
	$u = get_user_by( 'email', sanitize_email( lit_in( 'email' ) ) );
	if ( ! $c ) { lit_back(); }
	if ( ! $u ) { lit_back( 'Nobody has an account with that email. Ask an admin to make them one.', 'bad' ); }
	$r = lit_approve( $u->ID, array( $c->id ), get_current_user_id() );
	if ( is_wp_error( $r ) ) { lit_back( 'published' === $c->status ? $r->get_error_message() : 'Publish the course before adding students.', 'bad' ); }
	lit_back( $u->display_name . ' is on the course.' );
}

function lit_do_save_enrolment() {
	lit_need( 'lit_manage' );
	$e = lit_row( 'enrolments', (int) lit_in( 'enrolment_id' ) );
	if ( ! $e ) { lit_back(); }
	$g = lit_row( 'groups', lit_path_of( $e ) ? (int) $e->group_id : (int) lit_in( 'group_id' ) );
	$x = lit_in( 'extended_until' );
	$until = $x ? lit_day_start( $x ) : 0;
	// The extra day counts in full, so it closes at the following midnight.
	lit_update( 'enrolments', array( 'group_id' => $g && (int) $g->course_id === (int) $e->course_id ? $g->id : 0, 'extended_until' => $until ? lit_add_days( $until, 1 ) : 0 ), $e->id );
	lit_back( 'Saved for ' . lit_name( $e->user_id ) . '.' );
}

function lit_do_remove_enrolment() {
	lit_need( 'lit_manage' );
	$e = lit_row( 'enrolments', (int) lit_in( 'enrolment_id' ) );
	if ( ! $e ) { lit_back(); }
	if ( lit_path_of( $e ) ) { lit_back( 'They take this course through the learning path ' . lit_path( $e->path_id )->title . '. Take them off the path instead.', 'bad' ); }
	lit_delete_files( lit_rows( 'SELECT * FROM {submissions} WHERE course_id = %d AND user_id = %d', $e->course_id, $e->user_id ) );
	foreach ( array( 'submissions', 'progress', 'posts', 'notes', 'enrolments' ) as $t ) { lit_delete( $t, array( 'course_id' => $e->course_id, 'user_id' => $e->user_id ) ); }
	lit_flash( lit_name( $e->user_id ) . ' was removed from the course.' );
	lit_go( lit_url( 'teach/students/' . $e->course_id ) );
}

function lit_do_reset_item() {
	lit_need( 'lit_manage' );
	$i = lit_row( 'items', (int) lit_in( 'item_id' ) );
	$u = (int) lit_in( 'user_id' );
	if ( ! $i ) { lit_back(); }
	lit_delete_files( lit_rows( 'SELECT * FROM {submissions} WHERE item_id = %d AND user_id = %d', $i->id, $u ) );
	lit_delete( 'submissions', array( 'item_id' => $i->id, 'user_id' => $u ) );
	lit_back( lit_name( $u ) . ' can take ' . $i->title . ' again.' );
}

/* ---------- Admins: people ---------- */

function lit_lit_roles() { return array( 'lit_student' => 'Student', 'lit_instructor' => 'Instructor', 'lit_admin' => 'Admin' ); }

/** WordPress administrators and editors are managed in WordPress, never from here. */
function lit_can_edit_person( $user_id ) {
	return $user_id && get_userdata( $user_id ) && ! user_can( $user_id, 'manage_options' ) && ! user_can( $user_id, 'edit_posts' );
}

function lit_do_add_person() {
	lit_need( 'lit_manage' );
	$name  = sanitize_text_field( lit_in( 'name' ) );
	$email = sanitize_email( lit_in( 'email' ) );
	$role  = lit_in( 'role' );
	if ( '' === $name || ! is_email( $email ) || ! isset( lit_lit_roles()[ $role ] ) ) { lit_back( 'Enter a name and a working email address.', 'bad' ); }
	if ( email_exists( $email ) ) { lit_back( 'There is already an account with that email. Find it in the list below.', 'bad' ); }
	$pass = wp_generate_password( 10, false );
	$id   = lit_make_user( $name, $email, $pass, $role );
	if ( is_wp_error( $id ) ) { lit_back( $id->get_error_message(), 'bad' ); }
	$courses = (array) lit_in( 'courses', array() );
	$paths   = (array) lit_in( 'paths', array() );
	if ( $courses || $paths ) { lit_approve( $id, $courses, get_current_user_id(), $paths ); }
	lit_back( "Account made for $name. Send them these details now, because the password is not shown again. Email: $email  Password: $pass" );
}

function lit_do_set_role() {
	lit_need( 'lit_manage' );
	$id   = (int) lit_in( 'user_id' );
	$role = lit_in( 'role' );
	if ( ! lit_can_edit_person( $id ) || ! isset( lit_lit_roles()[ $role ] ) ) { lit_back( 'That account is managed in WordPress.', 'bad' ); }
	if ( get_current_user_id() === $id ) { lit_back( 'You cannot change your own role.', 'bad' ); }
	$u = get_userdata( $id );
	foreach ( array_keys( lit_lit_roles() ) as $r ) { $u->remove_role( $r ); }
	$u->add_role( $role );
	if ( 'lit_student' === $role ) { lit_delete( 'editors', array( 'user_id' => $id ) ); }
	if ( 'lit_student' !== $role ) { delete_user_meta( $id, 'lit_waiting' ); }
	lit_back( $u->display_name . ' is now: ' . lit_lit_roles()[ $role ] . '.' );
}

/** Admins only. Removes the account and everything tied to it, so the same email can sign up again. */
function lit_do_delete_person() {
	lit_need( 'lit_manage' );
	$id = (int) lit_in( 'user_id' );
	$me = get_current_user_id();
	if ( $id === $me ) { lit_back( 'You cannot delete your own account.', 'bad' ); }
	if ( ! lit_can_edit_person( $id ) || ! user_can( $id, 'lit_learn' ) && ! user_can( $id, 'lit_teach' ) ) { lit_back( 'That account is managed in WordPress.', 'bad' ); }
	$name  = lit_name( $id );
	$email = get_userdata( $id )->user_email;
	$staff = lit_is_staff( $id );
	$GLOBALS['lit_keep_replies'] = $staff;
	require_once ABSPATH . 'wp-admin/includes/user.php';
	// Pictures an instructor uploaded pass to this admin, or WordPress would delete them from the courses.
	if ( ! wp_delete_user( $id, $me ) ) { lit_back( 'The account could not be deleted. Please try again.', 'bad' ); }
	lit_flash( $name . '’s account is deleted. ' . $email . ' can be used to sign up again.' );
	lit_go( lit_url( $staff ? 'manage/instructors' : 'students' ) );
}

/** The button for it. */
function lit_delete_person_button( $id ) {
	if ( ! current_user_can( 'lit_manage' ) || get_current_user_id() === (int) $id || ! lit_can_edit_person( $id ) ) { return ''; }
	$n = lit_name( $id );
	return lit_button( 'delete_person', array( 'user_id' => $id ), 'Delete account', 'btn-link danger', lit_is_staff( $id ) ? 'This deletes ' . $n . '’s account and cannot be undone. Their students, courses and answers stay, and you will need to choose another instructor. They can be added again with the same email.' : 'This deletes ' . $n . '’s account, progress, work and certificates, and cannot be undone. They can sign up again with the same email.' );
}

function lit_do_new_password() {
	lit_need( 'lit_manage' );
	$id = (int) lit_in( 'user_id' );
	if ( ! lit_can_edit_person( $id ) || get_current_user_id() === $id ) { lit_back( 'That account is managed in WordPress.', 'bad' ); }
	$pass = wp_generate_password( 10, false );
	wp_set_password( $pass, $id );
	lit_back( 'New password for ' . lit_name( $id ) . ": $pass  Send it to them now, because it is not shown again." );
}

/** Make logins for several people at once, one per line: Name, email */
function lit_do_add_people() {
	lit_need( 'lit_manage' );
	$courses = array_map( 'intval', (array) lit_in( 'courses', array() ) );
	$paths   = array_map( 'intval', (array) lit_in( 'paths', array() ) );
	$made = array();
	$bad  = array();
	foreach ( array_slice( preg_split( '/\r?\n/', (string) lit_in( 'people' ) ), 0, 200 ) as $line ) {
		if ( '' === trim( $line ) ) { continue; }
		if ( ! preg_match( '/([^\s,;<>\t]+@[^\s,;<>\t]+)/', $line, $m ) || ! is_email( $m[1] ) ) { $bad[] = trim( $line ) . ' (no email)'; continue; }
		$email = sanitize_email( $m[1] );
		$name  = sanitize_text_field( trim( str_replace( $m[1], '', $line ), " \t,;<>-" ) );
		if ( email_exists( $email ) ) { $bad[] = $email . ' (already has an account)'; continue; }
		$pass = wp_generate_password( 10, false );
		$id   = lit_make_user( $name ? $name : strstr( $email, '@', true ), $email, $pass, 'lit_student' );
		if ( is_wp_error( $id ) ) { $bad[] = $email; continue; }
		if ( $courses || $paths ) { lit_approve( $id, $courses, get_current_user_id(), $paths ); }
		$made[] = array( lit_name( $id ), $email, $pass );
	}
	if ( $made ) { set_transient( 'lit_new_logins_' . get_current_user_id(), $made, 600 ); }
	if ( $bad ) { lit_back( 'Not added: ' . implode( '; ', $bad ), 'bad' ); }
	lit_back( $made ? '' : 'Write one person on each line, with their email address.', 'bad' );
}

/* ---------- Requests (admins and instructors) ---------- */

/** "path-1" or "course-3", as array( kind, id ). */
function lit_one() { return preg_match( '/^(path|course)-(\d+)$/', (string) lit_in( 'one' ), $m ) ? array( $m[1], (int) $m[2] ) : null; }

function lit_do_approve() {
	lit_need( 'lit_manage' );
	$id  = (int) lit_in( 'user_id' );
	$one = lit_one();
	$r   = $one ? lit_approve( $id, 'course' === $one[0] ? array( $one[1] ) : array(), get_current_user_id(), 'path' === $one[0] ? array( $one[1] ) : array() ) : lit_approve( $id, (array) lit_in( 'courses', array() ), get_current_user_id(), (array) lit_in( 'paths', array() ) );
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	lit_back( lit_name( $id ) . ' is approved and can start learning.' );
}

function lit_do_decline() {
	lit_need( 'lit_manage' );
	$id   = (int) lit_in( 'user_id' );
	$name = lit_name( $id );
	$one  = lit_one();
	if ( $one ) {
		$x = lit_row( 'path' === $one[0] ? 'paths' : 'courses', $one[1] );
		$n = 'path' === $one[0] ? lit_delete( 'path_members', array( 'user_id' => $id, 'path_id' => $one[1], 'joined_at' => 0 ) ) : lit_delete( 'requests', array( 'user_id' => $id, 'course_id' => $one[1] ) );
		if ( $x && $n ) { lit_notify( $id, 'request', 'Your request for ' . $x->title, 'Your place on ' . $x->title . ' was not approved this time. You can look through the other courses, or write to us if you have a question.', 'courses', 'no-' . $one[0] . $one[1] . '-' . $id . '-' . time() ); }
		lit_back( $n ? 'Declined ' . $name . ' for ' . $x->title . '.' : 'That request is already gone.', $n ? 'ok' : 'bad' );
	}
	foreach ( lit_assignable( get_current_user_id() ) as $c ) { lit_delete( 'requests', array( 'user_id' => $id, 'course_id' => $c->id ) ); }
	if ( current_user_can( 'lit_manage' ) ) { lit_delete( 'path_members', array( 'user_id' => $id, 'joined_at' => 0 ) ); }
	if ( current_user_can( 'lit_manage' ) && get_user_meta( $id, 'lit_waiting', true ) && lit_can_edit_person( $id ) && ! lit_val( 'SELECT COUNT(*) FROM {enrolments} WHERE user_id = %d', $id ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
	}
	lit_back( 'Declined ' . $name . '.' );
}

/* ---------- Admins: settings ---------- */

/** Change the name, colour, contact details or rules. Only the fields given are changed. */
function lit_change_settings( $d, $via = 'site', $by = 0 ) {
	$s   = lit_settings();
	$old = $s;
	foreach ( array( 'name', 'short', 'email', 'phone', 'signer', 'signer_role' ) as $k ) { if ( isset( $d[ $k ] ) ) { $s[ $k ] = mb_substr( sanitize_text_field( $d[ $k ] ), 0, 120 ); } }
	foreach ( array( 'name', 'short' ) as $k ) { if ( '' === $s[ $k ] ) { $s[ $k ] = lit_default_settings()[ $k ]; } }
	foreach ( array( 'cert_title' => 24, 'cert_kind' => 34, 'cert_intro' => 80, 'cert_seal' => 34 ) as $k => $n ) { if ( isset( $d[ $k ] ) ) { $v = mb_substr( trim( sanitize_text_field( $d[ $k ] ) ), 0, $n ); $s[ $k ] = '' === $v ? lit_default_settings()[ $k ] : $v; } }
	if ( isset( $d['sign_text'] ) ) { $s['sign_text'] = mb_substr( trim( sanitize_text_field( $d['sign_text'] ) ), 0, 40 ); }
	if ( isset( $d['from_email'] ) ) { $v = strtolower( sanitize_email( $d['from_email'] ) ); $s['from_email'] = is_email( $v ) ? $v : ''; }
	if ( isset( $d['primary'] ) ) { $v = sanitize_hex_color( $d['primary'] ); if ( $v && 7 === strlen( $v ) ) { $s['primary'] = strtoupper( $v ); } }
	if ( isset( $d['access'] ) ) { $s['access'] = lit_pick( $d['access'], array( 'approval', 'private', 'open', 'manual' ), $s['access'] ); }
	if ( isset( $d['email_rule'] ) ) { $s['email_rule'] = lit_pick( $d['email_rule'], array( 'gmail', 'gmail_work', 'any' ), $s['email_rule'] ); }
	if ( isset( $d['mail_rate'] ) ) { $s['mail_rate'] = min( 100, max( 1, (int) $d['mail_rate'] ) ); }
	foreach ( array( 'home', 'verify' ) as $k ) { if ( isset( $d[ $k ] ) ) { $s[ $k ] = $d[ $k ] ? 1 : 0; } }
	foreach ( array( 'logo', 'signature', 'partner_logo' ) as $k ) { if ( isset( $d[ $k ] ) ) { $s[ $k ] = esc_url_raw( $d[ $k ], array( 'http', 'https' ) ); } }
	if ( $s !== $old ) {
		lit_remember( 'settings', 0, 'Changed settings', $old, $via, $by );
		update_option( 'lit_settings', $s );
	}
	return $s;
}

/** Save an uploaded picture. Returns its address, '' when none was sent, or an error. */
function lit_picture( $field ) {
	if ( empty( $_FILES[ $field ]['name'] ) ) { return ''; }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$up = wp_handle_upload( $_FILES[ $field ], array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) ); // phpcs:ignore
	return isset( $up['error'] ) ? new WP_Error( 'lit', 'That picture was not accepted. Use JPG, PNG or WebP.' ) : $up['url'];
}

function lit_do_save_settings() {
	lit_need( 'lit_manage' );
	$d = array( 'home' => (bool) lit_in( 'home' ), 'verify' => (bool) lit_in( 'verify' ) );
	foreach ( array( 'name', 'short', 'email', 'phone', 'primary', 'access', 'email_rule', 'mail_rate', 'from_email' ) as $k ) { $d[ $k ] = lit_in( $k ); }
	$new = '';
	foreach ( array( 'logo' ) as $k ) {
		if ( lit_in( 'clear_' . $k ) ) { $d[ $k ] = ''; }
		$one = lit_picture( $k );
		if ( is_wp_error( $one ) ) { $new = $one; } elseif ( $one ) { $d[ $k ] = $one; }
	}
	lit_change_settings( $d );
	lit_back( 'Settings saved.' . ( is_wp_error( $new ) ? ' ' . $new->get_error_message() : '' ), is_wp_error( $new ) ? 'bad' : 'ok' );
}

/** The words, signature and logos on every certificate, and what each path's own certificate says. */
function lit_do_save_cert() {
	lit_need( 'lit_manage' );
	$d   = array();
	$bad = '';
	foreach ( array( 'cert_title', 'cert_kind', 'cert_intro', 'cert_seal', 'signer', 'signer_role', 'sign_text' ) as $k ) { $d[ $k ] = lit_in( $k ); }
	foreach ( array( 'signature', 'partner_logo' ) as $k ) {
		if ( lit_in( 'clear_' . $k ) ) { $d[ $k ] = ''; }
		$one = lit_picture( $k );
		if ( is_wp_error( $one ) ) { $bad = $one->get_error_message(); } elseif ( $one ) { $d[ $k ] = $one; }
	}
	lit_change_settings( $d );
	foreach ( (array) lit_in( 'cert_text', array() ) as $id => $t ) { $p = lit_row( 'paths', (int) $id ); if ( $p && trim( (string) $t ) !== $p->cert_text ) { lit_save_path( array( 'cert_text' => (string) $t ), $p->id ); } }
	lit_back( $bad ? 'The words were saved. ' . $bad : 'Certificate saved. Every certificate now looks like this, including ones already given.', $bad ? 'bad' : 'ok' );
}

function lit_do_test_mail() {
	lit_need( 'lit_manage' );
	$u  = wp_get_current_user();
	$ok = lit_mail_now( $u, 'Test from ' . lit_settings( 'name' ), "This is how emails from your website look.\n\nIf it landed in spam, open it and press “Not spam”. That teaches Gmail to trust the address.", lit_url( 'manage' ) );
	lit_back( $ok ? 'Sent to ' . $u->user_email . '. If it does not arrive in five minutes, look in spam.' : 'Your hosting refused to send the email. See the note about sending email below.', $ok ? 'ok' : 'bad', 'email' );
}

/** Save the sections, menu, footer, styling or wording from the page editor. */
function lit_do_save_site() {
	lit_need( 'lit_manage' );
	$d = json_decode( (string) lit_in( 'data' ), true );
	if ( ! is_array( $d ) ) { lit_back( 'That could not be read, so nothing was saved. Try again.', 'bad' ); }
	$s    = lit_site();
	$slug = sanitize_title( lit_in( 'page' ) );
	if ( isset( $s['pages'][ $slug ], $d['sections'] ) ) { $s['pages'][ $slug ]['sections'] = $d['sections']; $s['pages'][ $slug ]['title'] = lit_in( 'title', $s['pages'][ $slug ]['title'] ); $what = 'Edited the page ' . $s['pages'][ $slug ]['title']; }
	else {
		foreach ( array( 'menu', 'footer', 'css', 'wording' ) as $k ) { if ( isset( $d[ $k ] ) ) { $s[ $k ] = $d[ $k ]; } }
		$what = 'Edited the menu, footer or wording';
	}
	lit_save_site( $s, $what );
	lit_back( 'Saved. Visitors see it now.' );
}

function lit_do_toggle_section() {
	lit_need( 'lit_manage' );
	$s    = lit_site();
	$page = sanitize_title( lit_in( 'page' ) );
	foreach ( $s['pages'][ $page ]['sections'] ?? array() as $n => $x ) {
		if ( $x['id'] !== lit_in( 'section_id' ) ) { continue; }
		$s['pages'][ $page ]['sections'][ $n ]['hidden'] = ! $x['hidden'];
		$name = lit_section_name( $x );
		lit_save_site( $s, ( $x['hidden'] ? 'Showed ' : 'Hid ' ) . $name );
		lit_back( $name . ( $x['hidden'] ? ' is showing on the page now.' : ' is hidden from the page now.' ), 'ok', 'homesections' );
	}
	lit_back( 'That section no longer exists.', 'bad' );
}

function lit_do_add_page() {
	lit_need( 'lit_manage' );
	$title = sanitize_text_field( lit_in( 'title' ) );
	$slug  = sanitize_title( $title );
	$s     = lit_site();
	if ( ! $slug || isset( $s['pages'][ $slug ] ) ) { lit_back( $slug ? 'There is already a page called that.' : 'Give the page a title.', 'bad' ); }
	$s['pages'][ $slug ] = array( 'title' => $title, 'sections' => array( array( 'type' => 'text', 'title' => $title, 'body' => '<p>Write something here.</p>' ) ) );
	lit_save_site( $s, 'Added the page ' . $title );
	lit_go( lit_url( 'manage/pages/' . $slug ) );
}

function lit_do_delete_page() {
	lit_need( 'lit_manage' );
	$s    = lit_site();
	$slug = sanitize_title( lit_in( 'page' ) );
	if ( 'home' === $slug || ! isset( $s['pages'][ $slug ] ) ) { lit_back( 'The home page cannot be deleted.', 'bad' ); }
	$t = $s['pages'][ $slug ]['title'];
	unset( $s['pages'][ $slug ] );
	lit_save_site( $s, 'Deleted the page ' . $t );
	lit_flash( 'Deleted ' . $t . '. You can bring it back from History.' );
	lit_go( lit_url( 'manage/pages' ) );
}

/** Add a picture and get its address back, for use in a section. */
function lit_do_add_picture() {
	lit_need( 'lit_manage' );
	$url = lit_picture( 'picture' );
	if ( is_wp_error( $url ) ) { lit_back( $url->get_error_message(), 'bad' ); }
	if ( ! $url ) { lit_back( 'Choose a picture first.', 'bad' ); }
	set_transient( 'lit_picture_' . get_current_user_id(), $url, 600 );
	lit_back( 'Picture added. Copy its address below into the section you want.' );
}

function lit_do_undo() {
	lit_need( 'lit_manage' );
	$r = lit_undo( (int) lit_in( 'history_id' ) );
	lit_back( is_wp_error( $r ) ? $r->get_error_message() : 'Put back the way it was.', is_wp_error( $r ) ? 'bad' : 'ok' );
}

function lit_do_mcp_new() {
	lit_need( 'lit_manage' );
	$key = wp_generate_password( 40, false );
	update_option( 'lit_mcp', array( 'hash' => hash( 'sha256', $key ), 'made' => time(), 'by' => get_current_user_id(), 'used' => 0 ), false );
	set_transient( 'lit_mcp_show_' . get_current_user_id(), $key, 300 );
	lit_go( lit_url( 'manage/settings' ) . '#claude' );
}
function lit_do_mcp_off() { lit_need( 'lit_manage' ); delete_option( 'lit_mcp' ); lit_back( 'Claude is disconnected. The old address no longer works.', 'ok', 'claude' ); }
function lit_do_demo_load() { lit_need( 'lit_manage' ); lit_demo_load(); lit_back( 'Demo courses and accounts are ready.', 'ok', 'demo' ); }
function lit_do_demo_remove() { lit_need( 'lit_manage' ); lit_demo_remove(); lit_back( 'Demo courses and accounts are gone.', 'ok', 'demo' ); }
