<?php
/** Questions under lessons, private notes, reports and the order of learning. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Learning in order ---------- */

/**
 * When a course is taken in order, the first unfinished item before this one, or null.
 * Work that is waiting to be marked, or has run out of attempts, does not hold a student back.
 */
function lit_blocked_by( $course, $item, $user_id ) {
	// On a learning path the lessons are always taken in order.
	if ( ! $course->in_order && ! lit_path_of( lit_enrolment( $course->id, $user_id ) ) ) { return null; }
	$items = lit_items( $course->id );
	$r     = lit_report( $course->id, $user_id, $items );
	foreach ( $items as $i ) {
		if ( (int) $i->id === (int) $item->id ) { return null; }
		$s = $r['status'][ $i->id ];
		if ( in_array( $s, array( 'todo', 'started', 'returned' ), true ) ) { return $i; }
		if ( 'failed' === $s && 'assignment' !== $i->type && count( lit_attempts( $i->id, $user_id ) ) < $i->attempts ) { return $i; }
	}
	return null;
}

/** The course someone must finish before this one, or null when nothing stands in the way. */
function lit_missing_prereq( $course, $user_id ) {
	if ( ! $course->prereq ) { return null; }
	$p = lit_row( 'courses', $course->prereq );
	if ( ! $p ) { return null; }
	$e = $user_id ? lit_enrolment( $p->id, $user_id ) : null;
	return $e && $e->completed_at ? null : $p;
}

/* ---------- Questions under lessons ---------- */

/** The questions this person may read under an item: their own group's, or all their groups for staff. */
function lit_posts( $item, $user_id, $enrol ) {
	if ( user_can( $user_id, 'lit_manage' ) ) { $rows = lit_rows( 'SELECT * FROM {posts} WHERE item_id = %d ORDER BY created_at', $item->id ); }
	elseif ( $enrol ) { $rows = lit_rows( 'SELECT * FROM {posts} WHERE item_id = %d AND group_id = %d ORDER BY created_at', $item->id, $enrol->group_id ); }
	else { $rows = lit_rows( 'SELECT p.* FROM {posts} p JOIN {groups} g ON g.id = p.group_id WHERE p.item_id = %d AND g.instructor_id = %d ORDER BY p.created_at', $item->id, $user_id ); }
	$out = array();
	foreach ( $rows as $p ) { if ( ! $p->parent_id ) { $p->replies = array(); $out[ $p->id ] = $p; } }
	foreach ( $rows as $p ) { if ( $p->parent_id && isset( $out[ $p->parent_id ] ) ) { $out[ $p->parent_id ]->replies[] = $p; } }
	return $out;
}

function lit_can_answer( $post, $user_id ) {
	if ( user_can( $user_id, 'lit_manage' ) ) { return true; }
	return user_can( $user_id, 'lit_teach' ) && $post->group_id && (int) lit_val( 'SELECT instructor_id FROM {groups} WHERE id = %d', $post->group_id ) === (int) $user_id;
}

/**
 * Questions with their replies, for the Questions page. Admins get every question, instructors their own
 * students', students their own. $show is wait, done or all. Newest first.
 */
function lit_question_threads( $user_id, $show = 'all', $course_id = 0 ) {
	$sql  = 'SELECT p.*, i.title AS item_title, i.type AS item_type, c.title AS course_title, c.slug, g.instructor_id AS teacher FROM {posts} p JOIN {items} i ON i.id = p.item_id JOIN {courses} c ON c.id = p.course_id LEFT JOIN {groups} g ON g.id = p.group_id WHERE p.parent_id = 0 AND ';
	$sql .= user_can( $user_id, 'lit_manage' ) ? '%d > 0' : ( lit_is_staff( $user_id ) ? 'g.instructor_id = %d' : 'p.user_id = %d' );
	if ( 'wait' === $show ) { $sql .= ' AND p.answered = 0'; } elseif ( 'done' === $show ) { $sql .= ' AND p.answered = 1'; }
	$rows = lit_rows( $sql . ' AND (%d = 0 OR p.course_id = %d) ORDER BY p.created_at DESC LIMIT 200', $user_id, $course_id, $course_id );
	$out  = array();
	foreach ( $rows as $p ) { $p->replies = array(); $out[ $p->id ] = $p; }
	if ( $out ) { foreach ( lit_rows( 'SELECT * FROM {posts} WHERE parent_id IN (' . implode( ',', array_map( 'intval', array_keys( $out ) ) ) . ') AND %d > 0 ORDER BY created_at, id', 1 ) as $r ) { $out[ $r->parent_id ]->replies[] = $r; } }
	return $out;
}

/** How many replies this student has not seen yet. */
function lit_new_replies( $user_id ) {
	return (int) lit_val( 'SELECT COUNT(*) FROM {posts} r JOIN {posts} p ON p.id = r.parent_id WHERE p.user_id = %d AND r.user_id <> %d AND r.created_at > %d', $user_id, $user_id, (int) get_user_meta( $user_id, 'lit_q_seen', true ) );
}

/** Questions nobody on staff has answered yet. */
function lit_open_questions( $user_id ) {
	$sql = 'SELECT p.*, i.title AS item_title, c.title AS course_title, c.slug FROM {posts} p JOIN {items} i ON i.id = p.item_id JOIN {courses} c ON c.id = p.course_id LEFT JOIN {groups} g ON g.id = p.group_id WHERE p.parent_id = 0 AND p.answered = 0 AND ';
	return lit_rows( $sql . ( user_can( $user_id, 'lit_manage' ) ? '%d > 0' : 'g.instructor_id = %d' ) . ' ORDER BY p.created_at LIMIT 100', $user_id );
}

/* ---------- Activity ---------- */

add_action( 'wp_loaded', function () {
	$id = get_current_user_id();
	if ( $id && ! wp_doing_ajax() && time() - (int) get_user_meta( $id, 'lit_seen', true ) > 300 ) { update_user_meta( $id, 'lit_seen', time() ); }
}, 5 );

function lit_seen( $user_id ) {
	$t = (int) get_user_meta( $user_id, 'lit_seen', true );
	return $t ? human_time_diff( $t ) . ' ago' : 'Never';
}

/** Everything the report page and Claude show about one course. */
function lit_course_report( $course, $viewer ) {
	$all   = user_can( $viewer, 'lit_manage' );
	$items = lit_items( $course->id );
	$rows  = lit_rows( 'SELECT e.*, g.name AS group_name FROM {enrolments} e LEFT JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d AND ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' ), $course->id, $viewer );
	$open  = array();
	foreach ( lit_weeks( $course->id ) as $n => $w ) { $open[ $w->id ] = $n + 1; }
	$out = array( 'students' => array(), 'items' => array(), 'finished' => 0, 'risk' => 0, 'average' => null );
	foreach ( $items as $i ) { $out['items'][ $i->id ] = (object) array( 'item' => $i, 'done' => 0, 'scores' => array() ); }
	$avg = array();
	foreach ( $rows as $e ) {
		$r    = lit_report( $course->id, $e->user_id, $items );
		$due  = 0;
		foreach ( lit_weeks( $course->id ) as $n => $w ) { if ( lit_week_state( $course, $w, $n + 1, $e )->submit ) { foreach ( $items as $i ) { if ( (int) $i->week_id === (int) $w->id && in_array( $r['status'][ $i->id ], array( 'todo', 'started', 'returned', 'failed' ), true ) ) { $due++; } } } }
		$seen = (int) get_user_meta( $e->user_id, 'lit_seen', true );
		$risk = ! $e->completed_at && ! $e->paused_at && $due && time() - max( $seen, (int) $e->enrolled_at ) > 4 * DAY_IN_SECONDS;
		foreach ( $items as $i ) {
			if ( 'done' === $r['status'][ $i->id ] ) { $out['items'][ $i->id ]->done++; }
			if ( null !== $r['score'][ $i->id ] ) { $out['items'][ $i->id ]->scores[] = $r['score'][ $i->id ]; }
		}
		if ( null !== $r['average'] ) { $avg[] = $r['average']; }
		if ( $e->completed_at ) { $out['finished']++; }
		if ( $risk ) { $out['risk']++; }
		$out['students'][] = (object) array( 'e' => $e, 'r' => $r, 'due' => $due, 'risk' => $risk );
	}
	usort( $out['students'], function ( $a, $b ) { return array( $b->risk, $a->r['percent'] ) <=> array( $a->risk, $b->r['percent'] ); } );
	if ( $avg ) { $out['average'] = array_sum( $avg ) / count( $avg ); }
	return $out;
}
