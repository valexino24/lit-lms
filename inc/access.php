<?php
/**
 * The rules about who can see and submit what. Every page and every form goes
 * through these functions, so a locked week cannot be reached by typing its address.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_enrolment( $course_id, $user_id ) {
	$rows = lit_rows( 'SELECT * FROM {enrolments} WHERE course_id = %d AND user_id = %d', $course_id, $user_id );
	return $rows ? $rows[0] : null;
}

/** When a course starts for this student. */
function lit_course_start( $course, $enrol = null ) {
	$x = lit_path_of( $enrol );
	if ( $x ) { return lit_path_start( $x[0], $x[1] ); }
	if ( 'rolling' === $course->schedule ) { return $enrol ? (int) $enrol->starts_at : 0; }
	return (int) $course->starts_at;
}

function lit_week_count( $course_id ) {
	return (int) lit_val( 'SELECT COUNT(*) FROM {weeks} WHERE course_id = %d', $course_id );
}

/** The moment quizzes and assignments close for good. */
function lit_course_end( $course, $enrol = null ) {
	$x = lit_path_of( $enrol );
	if ( $x ) { return lit_path_end( $x[0], $x[1] ); }
	$start = lit_course_start( $course, $enrol );
	if ( ! $start ) { return 0; }
	return lit_add_days( $start, max( 1, lit_week_count( $course->id ) ) * (int) $course->week_days + (int) $course->grace_days );
}

/** The end date for this student, counting any extra time an admin gave them. */
function lit_student_end( $course, $enrol ) {
	$end = lit_course_end( $course, $enrol );
	return $enrol ? max( $end, (int) $enrol->extended_until ) : $end;
}

/** upcoming, running, or ended. */
function lit_course_state( $course, $enrol = null ) {
	$start = lit_course_start( $course, $enrol );
	if ( ! $start ) { return 'rolling' === $course->schedule && ! lit_path_of( $enrol ) ? 'running' : 'upcoming'; }
	if ( time() < $start ) { return 'upcoming'; }
	return time() >= lit_student_end( $course, $enrol ) ? 'ended' : 'running';
}

/** For sorting: courses open to join first, soonest at the front; then the rest, newest first. */
function lit_soonest( $a, $b ) {
	$x = lit_can_enrol( $a );
	$y = lit_can_enrol( $b );
	return $x === $y ? ( $x ? $a->starts_at <=> $b->starts_at : $b->starts_at <=> $a->starts_at ) : (int) $y - (int) $x;
}

function lit_can_enrol( $course ) {
	return 'published' === $course->status && $course->enrol_open && lit_week_count( $course->id ) > 0
		&& ( 'rolling' === $course->schedule || ( $course->starts_at && 'ended' !== lit_course_state( $course ) ) );
}

/**
 * Whether a week is open for a student, and whether its work can still be handed in.
 * $no is the week's place in the course, counting from 1.
 */
function lit_week_state( $course, $week, $no, $enrol ) {
	$x = lit_path_of( $enrol );
	if ( $x ) {
		// On a learning path only the path's own time frame counts. The course's dates, locks and closing rules are ignored.
		list( $p, $m ) = $x;
		$start = lit_path_start( $p, $m );
		$end   = lit_student_end( $course, $enrol );
		$opens = $start && 'finish' !== $p->pace ? lit_path_share( $p, $m, $course->id, $no ) : $start;
		$slot  = lit_path_slot( $p, $m, $course->id );
		$ended = $end && time() >= $end;
		$wait  = $ended ? null : lit_path_wait( $p, $course->id, $enrol->user_id );
		$shut  = $ended && 'finished' === $p->after_end && ! $m->completed_at;
		$open  = $opens && time() >= $opens && ! $wait && ! $shut;
		return (object) array( 'open' => $open, 'opens' => $opens, 'closes' => $end, 'submit' => $open && ! $ended, 'ended' => $ended, 'shut' => $shut, 'held' => false, 'wait' => $wait, 'due' => $slot ? $slot->due : 0 );
	}
	$start  = lit_course_start( $course, $enrol );
	$opens  = $start ? lit_add_days( $start, ( $no - 1 ) * (int) $course->week_days ) : 0;
	$end    = lit_student_end( $course, $enrol );
	$closes = $end;
	if ( 'week' === $course->late_rule && $opens ) {
		$closes = lit_add_days( $opens, (int) $course->week_days + (int) $course->grace_days );
		if ( $enrol ) { $closes = max( $closes, (int) $enrol->extended_until ); }
	}
	$now  = time();
	$open = $opens && $now >= $opens;
	if ( 'open' === $week->lock_mode ) { $open = true; }
	if ( 'locked' === $week->lock_mode ) { $open = false; }

	$ended = $end && $now >= $end;
	$shut  = false;
	if ( $ended && 'finished' === $course->after_end && $enrol && ! $enrol->completed_at ) {
		$open = false;
		$shut = true;
	}
	return (object) array(
		'open'   => $open,
		'opens'  => $opens,
		'closes' => $closes,
		'submit' => $open && $closes && $now < $closes,
		'ended'  => $ended,
		'shut'   => $shut,
		'held'   => 'locked' === $week->lock_mode,
		'wait'   => null,
		'due'    => 0,
	);
}

/** Can this person look at a course without being a student on it? */
/** Instructors and admins run courses, so they look at them as staff and never enroll. */
function lit_is_staff( $user_id ) { return $user_id && user_can( $user_id, 'lit_teach' ); }

/* Edit privilege. Admins edit everything. An instructor edits what an admin has switched on for them:
   a course, or a learning path, which covers every course on it for as long as it is on that path. */

function lit_has_edit( $kind, $ref_id, $user_id ) {
	return lit_is_staff( $user_id ) && (bool) lit_val( 'SELECT id FROM {editors} WHERE kind = %s AND ref_id = %d AND user_id = %d', $kind, $ref_id, $user_id );
}

function lit_can_edit( $course, $user_id ) {
	if ( ! $course || ! lit_is_staff( $user_id ) ) { return false; }
	if ( user_can( $user_id, 'lit_manage' ) || lit_has_edit( 'course', $course->id, $user_id ) ) { return true; }
	return (bool) lit_edit_through( $course->id, $user_id );
}

/** The learning path that lets this instructor edit a course, or null. */
function lit_edit_through( $course_id, $user_id ) {
	foreach ( lit_paths_with( $course_id ) as $p ) { if ( lit_has_edit( 'path', $p->id, $user_id ) ) { return $p; } }
	return null;
}

function lit_can_edit_path( $p, $user_id ) { return $p && ( user_can( $user_id, 'lit_manage' ) || lit_has_edit( 'path', $p->id, $user_id ) ); }

function lit_set_editor( $kind, $ref_id, $user_id, $on ) {
	lit_delete( 'editors', array( 'kind' => $kind, 'ref_id' => $ref_id, 'user_id' => $user_id ) );
	if ( $on ) { lit_insert( 'editors', array( 'kind' => $kind, 'ref_id' => $ref_id, 'user_id' => $user_id ) ); }
}

/** Stop here unless this person may edit the course. */
function lit_need_edit( $course ) {
	if ( ! lit_can_edit( $course, get_current_user_id() ) ) { lit_stop( 'You can open this course but not change it. Ask an admin if you need to edit it.', 403 ); }
}

/** Who may open a course to look at it: whoever teaches it, and any instructor once it is published. */
function lit_can_see( $course, $user_id ) { return lit_can_preview( $course, $user_id ) || lit_can_edit( $course, $user_id ) || ( lit_is_staff( $user_id ) && 'published' === $course->status ); }

function lit_can_preview( $course, $user_id ) {
	if ( user_can( $user_id, 'lit_manage' ) ) { return true; }
	return user_can( $user_id, 'lit_teach' ) && (int) lit_val( 'SELECT COUNT(*) FROM {groups} WHERE course_id = %d AND instructor_id = %d', $course->id, $user_id ) > 0;
}

/** Can this person see and mark this student's work on this course? */
function lit_can_mark( $course_id, $student_id, $user_id ) {
	if ( user_can( $user_id, 'lit_manage' ) ) { return true; }
	if ( ! user_can( $user_id, 'lit_teach' ) || (int) $student_id === (int) $user_id ) { return false; }
	return (int) lit_val( 'SELECT COUNT(*) FROM {enrolments} e JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d AND e.user_id = %d AND g.instructor_id = %d', $course_id, $student_id, $user_id ) > 0;
}

function lit_attempts( $item_id, $user_id ) {
	return lit_rows( 'SELECT * FROM {submissions} WHERE item_id = %d AND user_id = %d ORDER BY attempt', $item_id, $user_id );
}

/** Second chances an admin has given someone: item id => how many. */
function lit_chances( $user_id ) { $c = get_user_meta( $user_id, 'lit_chances', true ); return is_array( $c ) ? $c : array(); }

/** Attempts everyone gets. An exam is taken once. */
function lit_base_attempts( $item ) { return 'exam' === $item->type ? 1 : max( 1, (int) $item->attempts ); }

/** Attempts this person gets, second chances included. */
function lit_allowed( $item, $user_id ) { return lit_base_attempts( $item ) + (int) ( lit_chances( $user_id )[ $item->id ] ?? 0 ); }

/** Someone who has failed an exam, with nothing left to try, can be given a second chance. */
function lit_may_have_chance( $item, $user_id ) {
	if ( 'exam' !== $item->type ) { return false; }
	lit_close_expired( $item, $user_id );
	$subs = lit_attempts( $item->id, $user_id );
	return $subs && 'failed' === lit_item_status( $item, $user_id, null, array( $item->id => $subs ) )[0] && count( $subs ) >= lit_allowed( $item, $user_id );
}

/** A second chance that has been given and not used yet. */
function lit_has_chance( $item, $user_id ) { return 'exam' === $item->type && ! empty( lit_chances( $user_id )[ $item->id ] ) && count( lit_attempts( $item->id, $user_id ) ) < lit_allowed( $item, $user_id ); }

/** Give it. Everything already handed in is kept. Returns the last day to take it, or an error. */
function lit_give_chance( $item, $user_id ) {
	$e = lit_enrolment( $item->course_id, $user_id );
	if ( ! $e || ! lit_may_have_chance( $item, $user_id ) ) { return new WP_Error( 'lit', 'A second chance is for a student who has taken the exam and did not pass.' ); }
	$all = lit_chances( $user_id );
	$all[ $item->id ] = (int) ( $all[ $item->id ] ?? 0 ) + 1;
	update_user_meta( $user_id, 'lit_chances', $all );
	$c = lit_row( 'courses', $item->course_id );
	// If the course has closed, or is about to, a second chance is worth nothing without time to use it.
	$week = lit_add_days( lit_day_start( wp_date( 'Y-m-d' ) ), 8 );
	if ( lit_student_end( $c, $e ) < $week ) { lit_update( 'enrolments', array( 'extended_until' => $week ), $e->id ); $e = lit_enrolment( $c->id, $user_id ); }
	lit_forget();
	$by = lit_student_end( $c, $e );
	lit_notify( $user_id, 'chance', 'You have a second chance: ' . $item->title, 'You can take ' . $item->title . ' on ' . $c->title . ' one more time. Look through the lessons first, then start when you are ready. Hand it in by ' . lit_close_date( $by ) . '.', 'learn/' . $c->slug . '/' . $item->id, 'chance-' . $item->id . '-' . $all[ $item->id ] );
	return $by;
}

/** Does unfinished work stop a student from going further? Work out of attempts, and second chances, do not. */
function lit_holds( $item, $status, $user_id ) {
	if ( ! in_array( $status, array( 'todo', 'started', 'returned', 'failed' ), true ) ) { return false; }
	if ( 'assignment' === $item->type || 'lesson' === $item->type ) { return 'failed' !== $status; }
	if ( 'todo' === $status ) { return true; }
	$n = 0;
	foreach ( lit_attempts( $item->id, $user_id ) as $s ) { if ( 'graded' === $s->status ) { $n++; } }
	return $n < lit_base_attempts( $item );
}

/** Seconds of leeway for slow connections on timed quizzes. */
const LIT_TIMER_GRACE = 60;

/** Close timed attempts whose time ran out without being handed in. */
function lit_close_expired( $item, $user_id ) {
	if ( ! $item->time_limit ) { return; }
	$cut = time() - $item->time_limit * 60 - LIT_TIMER_GRACE;
	foreach ( lit_rows( "SELECT * FROM {submissions} WHERE item_id = %d AND user_id = %d AND status = 'started' AND started_at < %d", $item->id, $user_id, $cut ) as $s ) {
		lit_update( 'submissions', array( 'status' => 'graded', 'score' => 0, 'submitted_at' => $s->started_at + $item->time_limit * 60, 'graded_at' => time(), 'feedback' => 'Time ran out before this attempt was handed in.' ), $s->id );
	}
}

/** Where a student stands on one item: done, waiting, returned, failed, started or todo. */
function lit_item_status( $item, $user_id, $progress = null, $subs = null ) {
	if ( 'lesson' === $item->type ) {
		$done = null === $progress ? (bool) lit_val( 'SELECT id FROM {progress} WHERE item_id = %d AND user_id = %d', $item->id, $user_id ) : isset( $progress[ $item->id ] );
		return array( $done ? 'done' : 'todo', null );
	}
	$subs = null === $subs ? lit_attempts( $item->id, $user_id ) : ( isset( $subs[ $item->id ] ) ? $subs[ $item->id ] : array() );
	if ( ! $subs ) { return array( 'todo', null ); }
	$best = null;
	$last = end( $subs );
	foreach ( $subs as $s ) {
		if ( 'graded' === $s->status && ( null === $best || (float) $s->score > $best ) ) { $best = (float) $s->score; }
	}
	if ( null !== $best && $best >= $item->pass_mark ) { return array( 'done', $best ); }
	if ( 'submitted' === $last->status ) { return array( 'waiting', $best ); }
	if ( 'returned' === $last->status ) { return array( 'returned', $best ); }
	if ( 'started' === $last->status ) { return array( 'started', $best ); }
	return array( 'failed', $best );
}

/** Status of every item on a course for one student, plus totals. */
function lit_report( $course_id, $user_id, $items = null ) {
	$items = $items ? $items : lit_items( $course_id );
	$prog  = array();
	foreach ( lit_rows( 'SELECT item_id FROM {progress} WHERE course_id = %d AND user_id = %d', $course_id, $user_id ) as $p ) { $prog[ $p->item_id ] = 1; }
	$subs = array();
	foreach ( lit_rows( 'SELECT * FROM {submissions} WHERE course_id = %d AND user_id = %d ORDER BY attempt', $course_id, $user_id ) as $s ) { $subs[ $s->item_id ][] = $s; }
	$out = array( 'status' => array(), 'score' => array(), 'done' => 0, 'total' => count( $items ), 'average' => null );
	$sum = array();
	foreach ( $items as $i ) {
		list( $st, $score ) = lit_item_status( $i, $user_id, $prog, $subs );
		$out['status'][ $i->id ] = $st;
		$out['score'][ $i->id ]  = $score;
		if ( 'done' === $st ) { $out['done']++; }
		if ( null !== $score ) { $sum[] = $score; }
	}
	if ( $sum ) { $out['average'] = array_sum( $sum ) / count( $sum ); }
	$out['percent'] = $out['total'] ? (int) floor( 100 * $out['done'] / $out['total'] ) : 0;
	return $out;
}

/** Record or clear course completion after anything changes. */
function lit_recount( $course_id, $user_id ) {
	$e = lit_enrolment( $course_id, $user_id );
	if ( ! $e ) { return; }
	$r    = lit_report( $course_id, $user_id );
	$full = $r['total'] > 0 && $r['done'] === $r['total'];
	if ( $full && ! $e->completed_at ) { lit_update( 'enrolments', array( 'completed_at' => time() ), $e->id ); }
	lit_forget();
	// Certificates come from learning paths, so see whether this finishes one.
	if ( $full ) { foreach ( lit_paths_with( $course_id ) as $p ) { lit_path_check( $p, $user_id ); } }
	// Completion is not taken back when material is added to a course later.
}
