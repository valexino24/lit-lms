<?php
/** How students are doing and what instructors are handling, for the Students, Instructors and Certificates pages. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Ids of the students this person looks after. Admins: every student. */
function lit_students_of( $viewer, $teacher = 0 ) {
	if ( user_can( $viewer, 'lit_manage' ) && ! $teacher ) {
		return array_values( array_filter( array_map( 'intval', get_users( array( 'capability' => 'lit_learn', 'fields' => 'ID', 'orderby' => 'display_name', 'number' => 3000 ) ) ), function ( $id ) { return ! lit_is_staff( $id ); } ) );
	}
	return lit_students_by( user_can( $viewer, 'lit_manage' ) ? (int) $teacher : (int) $viewer );
}

/** Ids of one instructor's students, by name. */
function lit_students_by( $t ) {
	$ids = array_merge(
		wp_list_pluck( lit_rows( 'SELECT DISTINCT e.user_id FROM {enrolments} e JOIN {groups} g ON g.id = e.group_id WHERE g.instructor_id = %d', $t ), 'user_id' ),
		wp_list_pluck( lit_rows( 'SELECT user_id FROM {path_members} WHERE joined_at > 0 AND instructor_id = %d', $t ), 'user_id' )
	);
	$ids = array_filter( array_unique( array_map( 'intval', $ids ) ), 'get_userdata' );
	usort( $ids, function ( $a, $b ) { return strcasecmp( lit_name( $a ), lit_name( $b ) ); } );
	return $ids;
}

/**
 * One student's courses with what is done, open now, late and missed. $teacher limits it to that instructor's groups.
 * Missed: the time to hand it in has passed. Late: still open, but a later week has opened already.
 */
function lit_student_summary( $user_id, $teacher = 0 ) {
	$rows = lit_rows( 'SELECT e.*, g.instructor_id AS teacher FROM {enrolments} e LEFT JOIN {groups} g ON g.id = e.group_id WHERE e.user_id = %d AND (%d = 0 OR g.instructor_id = %d) ORDER BY e.id', $user_id, $teacher, $teacher );
	$out  = (object) array( 'courses' => array(), 'paths' => array(), 'items' => 0, 'done' => 0, 'finished' => 0, 'missed' => 0, 'late' => 0, 'due' => 0, 'percent' => 0, 'average' => null, 'seen' => (int) get_user_meta( $user_id, 'lit_seen', true ) );
	$avg  = array();
	$began = false;
	$paused = 0;
	foreach ( $rows as $e ) {
		$c = lit_row( 'courses', $e->course_id );
		if ( ! $c ) { continue; }
		$items = lit_items( $c->id );
		$r     = lit_report( $c->id, $user_id, $items );
		$x     = (object) array( 'c' => $c, 'e' => $e, 'r' => $r, 'missed' => array(), 'due' => array(), 'late' => array(), 'open' => false );
		$weeks = array();
		$last  = 0;
		foreach ( lit_weeks( $c->id ) as $n => $w ) { $weeks[ $w->id ] = array( $n + 1, lit_week_state( $c, $w, $n + 1, $e ) ); if ( $weeks[ $w->id ][1]->open ) { $x->open = true; $last = $n + 1; } }
		if ( ! $e->completed_at && ! $e->paused_at ) {
			foreach ( $items as $i ) {
				if ( ! in_array( $r['status'][ $i->id ], array( 'todo', 'started', 'returned' ), true ) ) { continue; }
				list( $n, $st ) = $weeks[ $i->week_id ];
				if ( $st->ended || ( $st->open && $st->closes && time() >= $st->closes ) ) { $x->missed[] = $i; }
				elseif ( $st->submit ) { $x->due[] = $i; if ( $n < $last && time() - (int) $e->enrolled_at > 3 * DAY_IN_SECONDS && 'finish' !== ( lit_path_of( $e )[0]->pace ?? '' ) ) { $x->late[] = $i; } }
			}
		}
		$began  = $began || $x->open;
		$paused += $e->paused_at ? 1 : 0;
		$out->courses[] = $x;
		$out->items    += $r['total'];
		$out->done     += $e->completed_at ? $r['total'] : $r['done'];
		$out->finished += $e->completed_at ? 1 : 0;
		foreach ( array( 'missed', 'late', 'due' ) as $k ) { $out->$k += count( $x->$k ); }
		if ( null !== $r['average'] ) { $avg[] = $r['average']; }
	}
	$out->paths   = lit_rows( 'SELECT p.*, m.id AS member, m.instructor_id AS teacher, m.cert_code, m.completed_at AS finished_at FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.user_id = %d AND m.joined_at > 0 AND (%d = 0 OR m.instructor_id = %d) ORDER BY m.joined_at', $user_id, $teacher, $teacher );
	$out->percent = $out->items ? (int) floor( 100 * $out->done / $out->items ) : 0;
	$out->average = $avg ? array_sum( $avg ) / count( $avg ) : null;
	$n     = count( $out->courses );
	$quiet = $out->due && $out->seen && time() - $out->seen > 4 * DAY_IN_SECONDS;
	if ( ! $n ) { $s = array( 'none', 'shut', 'Not on a course' ); }
	elseif ( $out->finished === $n ) { $s = array( 'finished', 'done', 'Finished' ); }
	elseif ( $paused === $n ) { $s = array( 'paused', 'shut', 'Paused' ); }
	elseif ( $out->missed ) { $s = array( 'attention', 'failed', 'Missed work' ); }
	elseif ( $out->late || $quiet ) { $s = array( 'attention', 'failed', 'Falling behind' ); }
	elseif ( ! $began ) { $s = array( 'track', 'waiting', 'Starts soon' ); }
	elseif ( ! $out->done ) { $s = array( 'new', 'waiting', 'Not started' ); }
	else { $s = array( 'track', 'done', 'On track' ); }
	$out->status = $s;
	return $out;
}

/** Questions put to one instructor: waiting, answered, and the usual time to a first reply in seconds. */
function lit_question_stats( $id ) {
	$wait = 0;
	$done = 0;
	$time = array();
	foreach ( lit_rows( 'SELECT p.answered, p.created_at, (SELECT MIN(r.created_at) FROM {posts} r WHERE r.parent_id = p.id AND r.user_id = %d) AS first FROM {posts} p JOIN {groups} g ON g.id = p.group_id WHERE p.parent_id = 0 AND g.instructor_id = %d', $id, $id ) as $p ) {
		if ( $p->answered ) { $done++; } else { $wait++; }
		if ( $p->first ) { $time[] = $p->first - $p->created_at; }
	}
	return array( $wait, $done, $time ? (int) ( array_sum( $time ) / count( $time ) ) : 0 );
}

/** What one instructor is handling. */
function lit_instructor_summary( $id ) {
	$q = lit_question_stats( $id );
	return (object) array(
		'paths'    => lit_rows( 'SELECT * FROM {paths} WHERE FIND_IN_SET(%d, instructor_ids) ORDER BY title', $id ),
		'courses'  => lit_rows( 'SELECT DISTINCT c.id, c.title, c.starts_at FROM {groups} g JOIN {courses} c ON c.id = g.course_id WHERE g.instructor_id = %d ORDER BY c.starts_at, c.id', $id ),
		'students' => count( lit_students_by( $id ) ),
		'mark'     => (int) lit_val( "SELECT COUNT(*) FROM {submissions} s JOIN {enrolments} e ON e.course_id = s.course_id AND e.user_id = s.user_id JOIN {groups} g ON g.id = e.group_id WHERE s.status = 'submitted' AND g.instructor_id = %d", $id ),
		'marked'   => (int) lit_val( 'SELECT COUNT(*) FROM {submissions} WHERE graded_by = %d', $id ),
		'wait'     => $q[0],
		'answered' => $q[1],
		'speed'    => $q[2],
		'edits'    => (int) lit_val( 'SELECT COUNT(*) FROM {editors} WHERE user_id = %d', $id ),
	);
}

/** Certificates already given, newest first. */
function lit_certificates( $find = '' ) {
	$rows = array_merge(
		lit_rows( "SELECT m.user_id, m.completed_at, m.cert_code, p.title, 'path' AS kind FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.cert_code <> '' AND %d > 0", 1 ),
		lit_rows( "SELECT e.user_id, e.completed_at, e.cert_code, c.title, 'course' AS kind FROM {enrolments} e JOIN {courses} c ON c.id = e.course_id WHERE e.cert_code <> '' AND %d > 0", 1 )
	);
	$rows = array_filter( $rows, function ( $r ) use ( $find ) { return get_userdata( $r->user_id ) && ( '' === $find || false !== stripos( lit_name( $r->user_id ) . ' ' . get_userdata( $r->user_id )->user_email . ' ' . $r->cert_code, $find ) ); } );
	usort( $rows, function ( $a, $b ) { return $b->completed_at <=> $a->completed_at; } );
	return $rows;
}

/** The certificate with this number: its holder's place (e) and its path or course (c), or null. */
function lit_find_certificate( $code ) {
	if ( ! is_string( $code ) || ! preg_match( '/^[A-Z0-9]{12}$/', $code ) ) { return null; }
	$e = lit_rows( 'SELECT * FROM {path_members} WHERE cert_code = %s AND completed_at > 0', $code );
	$c = $e ? lit_row( 'paths', $e[0]->path_id ) : null;
	// Courses gave certificates of their own before version 3.4. Those stay valid.
	if ( ! $e ) { $e = lit_rows( 'SELECT * FROM {enrolments} WHERE cert_code = %s AND completed_at > 0', $code ); $c = $e ? lit_row( 'courses', $e[0]->course_id ) : null; }
	return $c && get_userdata( $e[0]->user_id ) ? array( 'e' => $e[0], 'c' => $c ) : null;
}
