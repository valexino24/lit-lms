<?php
/**
 * Learning paths: several courses in a set order, with one time frame and one certificate.
 *
 * A student who takes a course through a path has the path's id on their enrolment. For them the
 * path's dates replace every date and lock the course has of its own (see lit_week_state()). The
 * same course can still run by itself, on its own dates, for people who are not on the path.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Reading ---------- */

/** Things worked out once per page. Call this after changing any of them. */
function lit_forget() { $GLOBALS['lit_known'] = array(); }

function lit_path( $id ) {
	if ( ! isset( $GLOBALS['lit_known']['path'][ $id ] ) ) { $GLOBALS['lit_known']['path'][ $id ] = lit_row( 'paths', $id ); }
	return $GLOBALS['lit_known']['path'][ $id ];
}

function lit_path_by_slug( $slug ) {
	$r = lit_rows( 'SELECT * FROM {paths} WHERE slug = %s', sanitize_title( $slug ) );
	return $r ? $r[0] : null;
}

/** The courses on a path, in order. */
function lit_path_courses( $p ) {
	$k = $p->id . ':' . $p->course_ids;
	if ( ! isset( $GLOBALS['lit_known']['courses'][ $k ] ) ) {
		$out = array();
		foreach ( array_unique( array_filter( array_map( 'intval', explode( ',', $p->course_ids ) ) ) ) as $id ) { $c = lit_row( 'courses', $id ); if ( $c ) { $out[] = $c; } }
		$GLOBALS['lit_known']['courses'][ $k ] = $out;
	}
	return $GLOBALS['lit_known']['courses'][ $k ];
}

/** Paths that include a course. */
function lit_paths_with( $course_id, $only_live = false ) {
	return lit_rows( 'SELECT * FROM {paths} WHERE FIND_IN_SET(%d, course_ids)' . ( $only_live ? " AND status = 'published'" : '' ) . ' ORDER BY title', $course_id );
}

/** Someone's place on a path, or null. A row that has only been asked for is not a place yet. */
function lit_member( $path_id, $user_id ) {
	$r = lit_rows( 'SELECT * FROM {path_members} WHERE path_id = %d AND user_id = %d AND joined_at > 0', $path_id, $user_id );
	return $r ? $r[0] : null;
}
function lit_asked_path( $path_id, $user_id ) { return (bool) lit_val( 'SELECT id FROM {path_members} WHERE path_id = %d AND user_id = %d AND joined_at = 0', $path_id, $user_id ); }

/** The path and place behind an enrolment, as array( path, member ), or null for a course taken by itself. */
function lit_path_of( $enrol ) {
	if ( ! $enrol || empty( $enrol->path_id ) ) { return null; }
	$k = $enrol->path_id . ':' . $enrol->user_id;
	if ( ! isset( $GLOBALS['lit_known']['of'][ $k ] ) ) {
		$p = lit_path( $enrol->path_id );
		$m = $p ? lit_member( $p->id, $enrol->user_id ) : null;
		$GLOBALS['lit_known']['of'][ $k ] = $m ? array( $p, $m ) : false;
	}
	return $GLOBALS['lit_known']['of'][ $k ] ? $GLOBALS['lit_known']['of'][ $k ] : null;
}

/* ---------- Time ---------- */

function lit_path_start( $p, $m = null ) { return 'rolling' === $p->schedule ? ( $m ? (int) $m->starts_at : 0 ) : (int) $p->starts_at; }

/** The moment all work on the path closes. */
function lit_path_end( $p, $m = null ) {
	$s   = lit_path_start( $p, $m );
	$end = 'rolling' === $p->schedule ? ( $s ? lit_add_days( $s, max( 1, (int) $p->days ) ) : 0 ) : (int) $p->ends_at;
	return $m ? max( $end, (int) $m->extended_until ) : $end;
}

function lit_path_state( $p, $m = null ) {
	$s = lit_path_start( $p, $m );
	if ( ! $s ) { return 'rolling' === $p->schedule ? 'running' : 'upcoming'; }
	if ( time() < $s ) { return 'upcoming'; }
	return time() >= lit_path_end( $p, $m ) ? 'ended' : 'running';
}

function lit_can_join( $p ) { return 'published' === $p->status && $p->enrol_open && lit_path_courses( $p ) && ( 'rolling' === $p->schedule || 'ended' !== lit_path_state( $p ) ); }

/** How many courses a path gives each week, or 0 when it does not run week by week. */
function lit_path_pace( $p ) { return 'weekly' === $p->pace ? 1 : ( 'weekly2' === $p->pace ? 2 : 0 ); }

/** The number of weeks a week-by-week path lasts. */
function lit_path_weeks( $p ) { $n = lit_path_pace( $p ); return $n ? (int) ceil( count( lit_path_courses( $p ) ) / $n ) : 0; }

/**
 * Where a course falls on a week-by-week path: its week number, and the first and last moment of that week.
 * The dates are 0 when they depend on a student who is not known. Null on any other kind of path.
 */
function lit_path_slot( $p, $m, $course_id ) {
	$per = lit_path_pace( $p );
	if ( ! $per ) { return null; }
	foreach ( lit_path_courses( $p ) as $n => $c ) {
		if ( (int) $c->id !== (int) $course_id ) { continue; }
		$w = intdiv( $n, $per );
		$s = lit_path_start( $p, $m );
		return (object) array( 'no' => $w + 1, 'opens' => $s ? lit_add_days( $s, 7 * $w ) : 0, 'due' => $s ? lit_add_days( $s, 7 * $w + 7 ) : 0 );
	}
	return null;
}

/** That week in words, such as "Week 2: 6 Jan to 12 Jan". */
function lit_slot_line( $slot ) { return 'Week ' . $slot->no . ( $slot->opens ? ': ' . lit_date( $slot->opens ) . ' to ' . lit_date( $slot->due - 60 ) : '' ); }

/** The published week-by-week path a course is on, if any. */
function lit_weekly_path( $course_id ) { foreach ( lit_paths_with( $course_id, true ) as $p ) { if ( lit_path_pace( $p ) ) { return $p; } } return null; }

/** A course's own sections are weeks, except where the path already counts the weeks. There they are parts of one week. */
function lit_part_word( $course_id, $enrol = null ) {
	$x = lit_path_of( $enrol );
	return ( $x ? lit_path_pace( $x[0] ) : lit_weekly_path( $course_id ) ) ? 'Part' : 'Week';
}

/** When a week opens if the time frame is shared out evenly over every week on the path. */
function lit_path_share( $p, $m, $course_id, $no ) {
	$slot   = lit_path_slot( $p, $m, $course_id );
	if ( $slot ) { return $slot->opens; }
	$start  = lit_path_start( $p, $m );
	$end    = 'rolling' === $p->schedule ? lit_add_days( $start, max( 1, (int) $p->days ) ) : (int) $p->ends_at;
	$before = 0;
	$total  = 0;
	$seen   = false;
	foreach ( lit_path_courses( $p ) as $c ) {
		if ( (int) $c->id === (int) $course_id ) { $seen = true; }
		$n = max( 1, lit_week_count( $c->id ) );
		if ( ! $seen ) { $before += $n; }
		$total += $n;
	}
	return $total ? lit_add_days( $start, (int) floor( ( $before + $no - 1 ) * round( ( $end - $start ) / DAY_IN_SECONDS ) / $total ) ) : $start;
}

/** Has someone done everything they can on a course? Work that is only waiting to be marked does not hold them back. */
function lit_course_clear( $course_id, $user_id ) {
	$k = $course_id . ':' . $user_id;
	if ( isset( $GLOBALS['lit_known']['clear'][ $k ] ) ) { return $GLOBALS['lit_known']['clear'][ $k ]; }
	$e  = lit_enrolment( $course_id, $user_id );
	$ok = $e && $e->completed_at;
	if ( ! $ok ) {
		$ok    = true;
		$items = lit_items( $course_id );
		$r     = lit_report( $course_id, $user_id, $items );
		foreach ( $items as $i ) {
			$s = $r['status'][ $i->id ];
			if ( in_array( $s, array( 'todo', 'started', 'returned' ), true ) || ( 'failed' === $s && 'assignment' !== $i->type && count( lit_attempts( $i->id, $user_id ) ) < $i->attempts ) ) { $ok = false; break; }
		}
	}
	return $GLOBALS['lit_known']['clear'][ $k ] = (bool) $ok;
}

/** The course on the path that has to be finished before this one, or null. */
function lit_path_wait( $p, $course_id, $user_id ) {
	foreach ( lit_path_courses( $p ) as $c ) {
		if ( (int) $c->id === (int) $course_id ) { return null; }
		if ( ! lit_course_clear( $c->id, $user_id ) ) { return $c; }
	}
	return null;
}

/** The course that comes after this one on the path, or null. */
function lit_path_next( $p, $course_id ) {
	$hit = false;
	foreach ( lit_path_courses( $p ) as $c ) { if ( $hit ) { return $c; } if ( (int) $c->id === (int) $course_id ) { $hit = true; } }
	return null;
}

/** Everything a screen needs about one person on one path. */
function lit_path_progress( $p, $m ) {
	$out = array( 'courses' => array(), 'done' => 0, 'total' => 0, 'items' => 0, 'items_done' => 0, 'now' => null, 'next' => null );
	foreach ( lit_path_courses( $p ) as $c ) {
		$e     = lit_enrolment( $c->id, $m->user_id );
		$items = lit_items( $c->id );
		$r     = lit_report( $c->id, $m->user_id, $items );
		$done  = $e && $e->completed_at;
		$wait  = $done ? null : lit_path_wait( $p, $c->id, $m->user_id );
		$next  = null;
		if ( $e && ! $done && ! $wait && ! $e->paused_at ) {
			$open = array();
			foreach ( lit_weeks( $c->id ) as $n => $w ) { $open[ $w->id ] = lit_week_state( $c, $w, $n + 1, $e )->submit; }
			foreach ( $items as $i ) { if ( $open[ $i->week_id ] && in_array( $r['status'][ $i->id ], array( 'todo', 'started', 'returned' ), true ) ) { $next = $i; break; } }
		}
		$slot = lit_path_slot( $p, $m, $c->id );
		$out['courses'][] = (object) array( 'slot' => $slot, 'c' => $c, 'e' => $e, 'r' => $r, 'done' => $done, 'wait' => $wait, 'next' => $next );
		$out['total']++;
		$out['done']       += $done ? 1 : 0;
		$out['items']      += $r['total'];
		$out['items_done'] += $done ? $r['total'] : $r['done'];
		if ( $next && ! $out['next'] ) { $out['next'] = $next; $out['now'] = $c; }
	}
	$out['percent'] = $out['items'] ? (int) floor( 100 * $out['items_done'] / $out['items'] ) : 0;
	return $out;
}

/* ---------- Instructors ---------- */

/** Ids of the instructors on a path. People who are no longer instructors drop out. */
function lit_path_instructors( $p ) {
	return array_values( array_filter( array_unique( array_map( 'intval', explode( ',', $p->instructor_ids ) ) ), 'lit_is_staff' ) );
}

/** Move an enrolment, and the student's questions with their answers, to a group. */
function lit_set_group( $e, $group_id ) {
	if ( (int) $e->group_id === (int) $group_id ) { return; }
	lit_update( 'enrolments', array( 'group_id' => $group_id ), $e->id );
	foreach ( lit_rows( 'SELECT id FROM {posts} WHERE course_id = %d AND user_id = %d AND parent_id = 0', $e->course_id, $e->user_id ) as $x ) {
		lit_update( 'posts', array( 'group_id' => $group_id ), $x->id );
		lit_update( 'posts', array( 'group_id' => $group_id ), array( 'parent_id' => $x->id ) );
	}
}

/**
 * Bring instructors and students on a path into line. Marking, questions and messages all work through
 * groups, so each instructor gets one group on each course of the path. These groups are kept by this
 * function alone and are not shown on a course's own groups page.
 */
function lit_path_team( $p ) {
	$who  = lit_path_instructors( $p );
	$list = array_map( function ( $c ) { return (int) $c->id; }, lit_path_courses( $p ) );
	$map  = array();
	foreach ( lit_rows( 'SELECT * FROM {groups} WHERE path_id = %d', $p->id ) as $g ) {
		if ( in_array( (int) $g->instructor_id, $who, true ) && in_array( (int) $g->course_id, $list, true ) && ! isset( $map[ $g->course_id ][ $g->instructor_id ] ) ) { $map[ $g->course_id ][ $g->instructor_id ] = (int) $g->id; continue; }
		lit_update( 'enrolments', array( 'group_id' => 0 ), array( 'group_id' => $g->id ) );
		lit_delete( 'groups', array( 'id' => $g->id ) );
	}
	foreach ( $list as $c ) {
		foreach ( $who as $w ) {
			$name = mb_substr( $p->title, 0, 120 );
			if ( isset( $map[ $c ][ $w ] ) ) { lit_update( 'groups', array( 'name' => $name ), $map[ $c ][ $w ] ); }
			else { $map[ $c ][ $w ] = (int) lit_insert( 'groups', array( 'course_id' => $c, 'name' => $name, 'instructor_id' => $w, 'path_id' => $p->id ) ); }
		}
	}
	$load = array_fill_keys( $who, 0 );
	$all  = lit_rows( 'SELECT * FROM {path_members} WHERE path_id = %d AND joined_at > 0 ORDER BY joined_at, id', $p->id );
	foreach ( $all as $m ) { if ( isset( $load[ $m->instructor_id ] ) ) { $load[ $m->instructor_id ]++; } }
	foreach ( $all as $m ) {
		$t = (int) $m->instructor_id;
		if ( ! isset( $load[ $t ] ) ) {
			$t = 0;
			if ( $who && 'even' === $p->placing ) { $t = (int) array_search( min( $load ), $load, true ); $load[ $t ]++; }
			if ( $t !== (int) $m->instructor_id ) { lit_update( 'path_members', array( 'instructor_id' => $t ), $m->id ); }
		}
		// With no instructors on the path, students keep whatever group the course itself gives them.
		if ( $who ) { foreach ( lit_rows( 'SELECT * FROM {enrolments} WHERE path_id = %d AND user_id = %d', $p->id, $m->user_id ) as $e ) { lit_set_group( $e, $t ? ( $map[ $e->course_id ][ $t ] ?? 0 ) : 0 ); } }
	}
	lit_forget();
}

/** Put a new student straight onto the paths that do not need approval. Returns the names of those paths. */
function lit_auto_paths( $user_id ) {
	$on = array();
	if ( lit_is_staff( $user_id ) ) { return ''; }
	foreach ( lit_rows( "SELECT * FROM {paths} WHERE status = 'published' AND joining IN ('auto', 'everyone')" ) as $p ) {
		if ( lit_can_join( $p ) && ! lit_member( $p->id, $user_id ) && ( 'everyone' === $p->joining || lit_asked_path( $p->id, $user_id ) ) ) { lit_path_enrol( $p, $user_id ); $on[] = $p->title; }
	}
	return implode( ' and ', $on );
}

/* ---------- Changing ---------- */

/** Create or change a path. Only the fields given are changed. */
function lit_save_path( $d, $id = 0 ) {
	$old = $id ? lit_row( 'paths', $id ) : null;
	if ( $id && ! $old ) { return new WP_Error( 'lit', 'That learning path no longer exists.' ); }
	$row = array();
	if ( isset( $d['title'] ) ) { $row['title'] = mb_substr( sanitize_text_field( $d['title'] ), 0, 200 ); }
	if ( ( ! $id && empty( $row['title'] ) ) || ( isset( $row['title'] ) && '' === $row['title'] ) ) { return new WP_Error( 'lit', 'Give the learning path a name.' ); }
	if ( isset( $d['summary'] ) ) { $row['summary'] = sanitize_textarea_field( $d['summary'] ); }
	if ( isset( $d['description'] ) ) { $row['description'] = lit_clean_html( $d['description'] ); }
	if ( isset( $d['status'] ) ) { $row['status'] = lit_pick( $d['status'], array( 'draft', 'published' ), 'draft' ); }
	if ( isset( $d['schedule'] ) ) { $row['schedule'] = lit_pick( $d['schedule'], array( 'cohort', 'rolling' ), 'cohort' ); }
	if ( isset( $d['pace'] ) ) { $row['pace'] = lit_pick( $d['pace'], array( 'finish', 'spread', 'weekly', 'weekly2' ), 'finish' ); }
	elseif ( ! $id && empty( $d['end_date'] ) && empty( $d['days'] ) ) { $row['pace'] = 'weekly'; }
	if ( isset( $d['joining'] ) ) { $row['joining'] = lit_pick( $d['joining'], array( 'approve', 'ask', 'auto', 'everyone', 'manual' ), 'approve' ); }
	if ( isset( $d['placing'] ) ) { $row['placing'] = lit_pick( $d['placing'], array( 'even', 'choose' ), 'even' ); }
	if ( isset( $d['instructor_ids'] ) ) {
		$who = array_unique( array_filter( array_map( 'intval', (array) $d['instructor_ids'] ) ) );
		foreach ( $who as $w ) { if ( ! lit_is_staff( $w ) ) { return new WP_Error( 'lit', 'Number ' . $w . ' is not an instructor. Make them one under Students first.' ); } }
		$row['instructor_ids'] = implode( ',', $who );
	}
	if ( isset( $d['after_end'] ) ) { $row['after_end'] = lit_pick( $d['after_end'], array( 'read', 'finished' ), 'read' ); }
	if ( isset( $d['days'] ) ) { $row['days'] = min( 1000, max( 1, (int) $d['days'] ) ); }
	if ( isset( $d['enrol_open'] ) ) { $row['enrol_open'] = $d['enrol_open'] ? 1 : 0; }
	if ( isset( $d['cert_text'] ) ) { $row['cert_text'] = mb_substr( trim( sanitize_text_field( $d['cert_text'] ) ), 0, 320 ); }
	if ( isset( $d['certificate'] ) ) { $row['certificate'] = $d['certificate'] ? 1 : 0; }
	if ( isset( $d['image'] ) ) { $row['image'] = lit_clean_img( $d['image'] ); }
	foreach ( array( 'start_date' => 'starts_at', 'end_date' => 'ends_at' ) as $k => $col ) {
		if ( ! isset( $d[ $k ] ) || '' === $d[ $k ] ) { continue; }
		$t = lit_day_start( $d[ $k ] );
		if ( ! $t ) { return new WP_Error( 'lit', 'Dates should look like 2027-01-31.' ); }
		// The last day counts in full, so work closes at the midnight that follows it.
		$row[ $col ] = 'ends_at' === $col ? lit_add_days( $t, 1 ) : $t;
	}
	if ( isset( $d['course_ids'] ) ) {
		$ids = array();
		foreach ( (array) $d['course_ids'] as $c ) { $c = (int) $c; if ( ! $c || in_array( $c, $ids, true ) ) { continue; } if ( ! lit_row( 'courses', $c ) ) { return new WP_Error( 'lit', 'There is no course with the id ' . $c . '.' ); } $ids[] = $c; }
		$row['course_ids'] = implode( ',', array_slice( $ids, 0, 60 ) );
	}
	$base = $old ? (array) $old : array( 'status' => 'draft', 'pace' => 'finish', 'schedule' => 'cohort', 'starts_at' => 0, 'ends_at' => 0, 'course_ids' => '', 'id' => 0 );
	$now  = (object) ( $row + $base );
	// Week by week, the number of courses decides how long the path lasts, so the last day is never typed in.
	$weeks = max( 1, lit_path_weeks( $now ) );
	if ( lit_path_pace( $now ) && array_intersect_key( $row, array_flip( array( 'pace', 'schedule', 'course_ids', 'starts_at', 'ends_at', 'days' ) ) ) ) {
		$row['days']    = 7 * $weeks;
		$row['ends_at'] = $now->starts_at ? lit_add_days( (int) $now->starts_at, 7 * $weeks ) : 0;
		$now = (object) ( $row + $base );
	}
	if ( 'cohort' === $now->schedule && $now->starts_at && $now->ends_at && $now->ends_at <= $now->starts_at ) { return new WP_Error( 'lit', 'The path has to end after it starts. Check the two dates.' ); }
	if ( 'published' === $now->status ) {
		$list = lit_path_courses( $now );
		if ( ! $list ) { return new WP_Error( 'lit', 'Add at least one course before you publish this path.' ); }
		if ( 'cohort' === $now->schedule && ( ! $now->starts_at || ! $now->ends_at ) ) { return new WP_Error( 'lit', lit_path_pace( $now ) ? 'Choose a start date before you publish this path.' : 'Choose a start date and an end date before you publish this path.' ); }
		foreach ( $list as $c ) { if ( 'published' !== $c->status ) { return new WP_Error( 'lit', $c->title . ' is still a draft. Publish that course first.' ); } }
	}
	if ( $id ) {
		if ( $row ) { lit_keep( 'paths', $old, $row ); lit_update( 'paths', $row, $id ); lit_path_changed( $id ); }
		return $id;
	}
	$base = substr( sanitize_title( $row['title'] ), 0, 100 );
	$base = $base ? $base : 'path';
	$slug = $base;
	for ( $n = 2; lit_val( 'SELECT id FROM {paths} WHERE slug = %s', $slug ); $n++ ) { $slug = $base . '-' . $n; }
	$new = lit_insert( 'paths', $row + array( 'slug' => $slug, 'summary' => '', 'description' => '', 'course_ids' => '', 'instructor_ids' => '', 'created_at' => time() ) );
	if ( $new ) { lit_path_changed( $new ); }
	return $new ? $new : new WP_Error( 'lit', 'The learning path could not be saved. Try again.' );
}

/** Put someone on a path, and on every course in it, with a chosen instructor or the one with the fewest students. */
function lit_path_enrol( $p, $user_id, $instructor_id = 0 ) {
	delete_user_meta( $user_id, 'lit_waiting' );
	delete_user_meta( $user_id, 'lit_code' );
	if ( lit_member( $p->id, $user_id ) ) { return; }
	lit_delete( 'path_members', array( 'path_id' => $p->id, 'user_id' => $user_id ) );
	lit_insert( 'path_members', array( 'path_id' => $p->id, 'user_id' => $user_id, 'instructor_id' => in_array( (int) $instructor_id, lit_path_instructors( $p ), true ) ? (int) $instructor_id : 0, 'asked_at' => time(), 'joined_at' => time(), 'starts_at' => 'rolling' === $p->schedule ? lit_day_start( wp_date( 'Y-m-d' ) ) : 0 ) );
	lit_forget();
	lit_path_place( $p, $user_id );
	lit_path_team( $p );
	$m = lit_member( $p->id, $user_id );
	$s = lit_path_start( $p, $m );
	lit_notify( $user_id, 'added', 'You are on ' . $p->title, 'You now have a place on the learning path ' . $p->title . ', with ' . lit_plural( count( lit_path_courses( $p ) ), 'course' ) . '. ' . ( $s > time() ? 'It starts on ' . lit_date( $s ) . '. ' : 'The first course is ready for you. ' ) . 'Finish by ' . lit_close_date( lit_path_end( $p, $m ) ) . '.', 'paths/' . $p->slug, 'path-' . $p->id );
	lit_path_check( $p, $user_id );
}

/** Make sure a member is on every course in the path, following the path's dates. */
function lit_path_place( $p, $user_id ) {
	foreach ( lit_path_courses( $p ) as $c ) {
		$e = lit_enrolment( $c->id, $user_id );
		if ( ! $e ) { lit_enrol( $c, $user_id, 0, $p->id ); }
		elseif ( ! $e->completed_at && (int) $e->path_id !== (int) $p->id ) { lit_update( 'enrolments', array( 'path_id' => $p->id ), $e->id ); }
	}
}

/** After a path's courses or dates change: bring every member into line. */
function lit_path_changed( $id ) {
	lit_forget();
	$p = lit_path( $id );
	if ( ! $p ) { return; }
	$ids = array_map( function ( $c ) { return (int) $c->id; }, lit_path_courses( $p ) );
	foreach ( lit_rows( 'SELECT * FROM {enrolments} WHERE path_id = %d', $id ) as $e ) { if ( ! in_array( (int) $e->course_id, $ids, true ) ) { lit_path_release( $e ); } }
	foreach ( lit_rows( 'SELECT * FROM {path_members} WHERE path_id = %d AND joined_at > 0', $id ) as $m ) { lit_path_place( $p, $m->user_id ); }
	lit_path_team( $p );
	foreach ( lit_rows( 'SELECT user_id FROM {path_members} WHERE path_id = %d AND joined_at > 0', $id ) as $m ) { lit_path_check( $p, $m->user_id ); }
	lit_forget();
}

/** Take one course off someone's path. Work they have done is never thrown away. */
function lit_path_release( $e ) {
	$used = lit_val( 'SELECT COUNT(*) FROM {progress} WHERE course_id = %d AND user_id = %d', $e->course_id, $e->user_id ) + lit_val( 'SELECT COUNT(*) FROM {submissions} WHERE course_id = %d AND user_id = %d', $e->course_id, $e->user_id );
	if ( $used ) { lit_update( 'enrolments', array( 'path_id' => 0, 'group_id' => lit_val( 'SELECT id FROM {groups} WHERE id = %d AND path_id = 0', $e->group_id ) ? $e->group_id : 0 ), $e->id ); } else { lit_delete( 'enrolments', array( 'id' => $e->id ) ); }
}

function lit_path_leave( $path_id, $user_id ) {
	lit_delete( 'path_members', array( 'path_id' => $path_id, 'user_id' => $user_id ) );
	foreach ( lit_rows( 'SELECT * FROM {enrolments} WHERE path_id = %d AND user_id = %d', $path_id, $user_id ) as $e ) { lit_path_release( $e ); }
	lit_forget();
}

function lit_delete_path( $id ) {
	lit_delete( 'path_members', array( 'path_id' => $id ) );
	foreach ( lit_rows( 'SELECT * FROM {enrolments} WHERE path_id = %d', $id ) as $e ) { lit_path_release( $e ); }
	foreach ( lit_rows( 'SELECT id FROM {groups} WHERE path_id = %d', $id ) as $g ) { lit_update( 'enrolments', array( 'group_id' => 0 ), array( 'group_id' => $g->id ) ); lit_delete( 'groups', array( 'id' => $g->id ) ); }
	lit_delete( 'paths', array( 'id' => $id ) );
	lit_delete( 'editors', array( 'kind' => 'path', 'ref_id' => $id ) );
	lit_forget();
}

/** Small numbers as words, for running text. */
function lit_number_word( $n ) { return array( '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve' )[ $n ] ?? (string) $n; }

/** The sentence on a certificate about what the path covered. An admin's own words, or the course titles. */
function lit_cert_highlight( $p ) {
	if ( '' !== (string) $p->cert_text ) { return $p->cert_text; }
	$t = array_map( function ( $c ) { return rtrim( $c->title, ' ?.!' ); }, lit_path_courses( $p ) );
	if ( ! $t ) { return ''; }
	if ( count( $t ) > 8 ) { $n = count( $t ) - 7; $t = array_merge( array_slice( $t, 0, 7 ), array( lit_number_word( $n ) . ' more' ) ); }
	$last = array_pop( $t );
	return 'It covered ' . ( $t ? implode( ', ', $t ) . ' and ' : '' ) . $last . '.';
}

/** Give the certificate once every course on the path is finished. */
function lit_path_check( $p, $user_id ) {
	$m    = lit_member( $p->id, $user_id );
	$list = lit_path_courses( $p );
	if ( ! $m || ! $list ) { return; }
	if ( ! $m->completed_at ) {
		foreach ( $list as $c ) { $e = lit_enrolment( $c->id, $user_id ); if ( ! $e || ! $e->completed_at ) { return; } }
		lit_update( 'path_members', array( 'completed_at' => time() ), $m->id );
	}
	if ( $p->certificate && ! $m->cert_code ) {
		$code = strtoupper( substr( bin2hex( random_bytes( 8 ) ), 0, 12 ) );
		lit_update( 'path_members', array( 'cert_code' => $code ), $m->id );
		lit_notify( $user_id, 'certificate', 'Your certificate for ' . $p->title, 'Well done. You finished every course in ' . $p->title . ', and your certificate is ready to print or share.', 'certificate/' . $code, 'cert-path-' . $p->id );
	}
	lit_forget();
}

/* ---------- Forms ---------- */

function lit_do_join_path() {
	$p = lit_row( 'paths', (int) lit_in( 'path_id' ) );
	$u = get_current_user_id();
	if ( lit_is_staff( $u ) ) { lit_back( 'Instructors and admins do not enroll. You can open every course without it.', 'bad' ); }
	if ( ! $p || ! lit_can_join( $p ) ) { lit_back( 'This learning path is not taking new students right now.', 'bad' ); }
	if ( lit_unverified( $u ) ) { lit_go( lit_url( 'learn' ) ); }
	if ( 'manual' === lit_join_rule( $p ) ) { lit_back( 'An admin or instructor adds students to this learning path.', 'bad' ); }
	if ( 'ask' === lit_join_rule( $p ) ) {
		lit_ask_path( $p->id, $u );
		lit_notify_staff( 0, 0, 'request', lit_name( $u ) . ' asked to enroll in ' . $p->title, 'Approve or decline this under Requests.', 'teach/requests', 'reqp-' . $p->id . '-' . $u );
		foreach ( lit_path_instructors( $p ) as $w ) { lit_notify( $w, 'request', lit_name( $u ) . ' asked to enroll in ' . $p->title, 'An admin will approve or decline this. You can see who is waiting under Requests.', 'teach/requests', 'reqp-' . $p->id . '-' . $u ); }
		lit_back( 'Enrollment sent. The learning path opens on your page once it is approved.' );
	}
	lit_path_enrol( $p, $u );
	lit_flash( 'You are enrolled in ' . $p->title . '.' );
	lit_go( lit_url( 'paths/' . $p->slug ) );
}

function lit_ask_path( $path_id, $user_id ) {
	if ( lit_member( $path_id, $user_id ) || lit_asked_path( $path_id, $user_id ) ) { return; }
	lit_insert( 'path_members', array( 'path_id' => $path_id, 'user_id' => $user_id, 'asked_at' => time() ) );
}

function lit_do_save_path() {
	$id = (int) lit_in( 'path_id' );
	if ( ! $id || ! lit_can_edit_path( lit_row( 'paths', $id ), get_current_user_id() ) ) { lit_need( 'lit_manage' ); }
	$d  = array();
	foreach ( array( 'title', 'summary', 'description', 'schedule', 'pace', 'after_end', 'days', 'start_date', 'end_date', 'joining', 'placing', 'cert_text' ) as $k ) { if ( isset( $_POST[ $k ] ) ) { $d[ $k ] = lit_in( $k ); } }
	if ( $id ) { $d['enrol_open'] = (bool) lit_in( 'enrol_open' ); }
	if ( ! $id ) { $d['course_ids'] = (array) lit_in( 'courses', array() ); $d['instructor_ids'] = (array) lit_in( 'instructors', array() ); }
	$pic = lit_picture( 'image' );
	if ( is_wp_error( $pic ) ) { lit_back( $pic->get_error_message(), 'bad' ); }
	if ( $pic ) { $d['image'] = $pic; } elseif ( lit_in( 'clear_image' ) ) { $d['image'] = ''; }
	$r = lit_save_path( lit_only( $d, array( 'title', 'summary', 'description', 'image', 'cert_text' ) ), $id );
	if ( is_wp_error( $r ) ) { lit_back( $r->get_error_message(), 'bad' ); }
	if ( ! $id ) { lit_flash( 'Learning path created as a draft. Check the order of the courses, then publish it.' ); lit_go( lit_url( 'manage/path/' . $r ) ); }
	lit_back( 'Learning path saved.' );
}

function lit_do_publish_path() {
	lit_need( 'lit_manage' );
	$to = 'published' === lit_in( 'to' ) ? 'published' : 'draft';
	lit_done( lit_save_path( array( 'status' => $to ), (int) lit_in( 'path_id' ) ), 'published' === $to ? 'Published. Students can now see this learning path.' : 'Moved back to draft. New students cannot see it.' );
}

/** Add, remove or move one course on a path. */
function lit_do_path_course() {
	$p = lit_row( 'paths', (int) lit_in( 'path_id' ) );
	// Adding a course to a path would hand its editors that course too, so only admins add or remove.
	if ( ! in_array( lit_in( 'do' ), array( 'up', 'down' ), true ) || ! lit_can_edit_path( $p, get_current_user_id() ) ) { lit_need( 'lit_manage' ); }
	if ( ! $p ) { lit_back(); }
	$ids = array_map( function ( $c ) { return (int) $c->id; }, lit_path_courses( $p ) );
	$id  = (int) lit_in( 'course_id' );
	$at  = array_search( $id, $ids, true );
	$do  = lit_in( 'do' );
	if ( 'add' === $do && $id && false === $at ) { $ids[] = $id; }
	if ( 'remove' === $do && false !== $at ) { array_splice( $ids, $at, 1 ); }
	$to = 'up' === $do ? $at - 1 : ( 'down' === $do ? $at + 1 : -1 );
	if ( false !== $at && isset( $ids[ $to ] ) ) { $ids[ $at ] = $ids[ $to ]; $ids[ $to ] = $id; }
	lit_done( lit_save_path( array( 'course_ids' => $ids ), $p->id ), 'Saved.', 'courses' );
}

/** Choose who teaches on a path. */
function lit_do_path_team() {
	lit_need( 'lit_manage' );
	$p = lit_row( 'paths', (int) lit_in( 'path_id' ) );
	if ( ! $p ) { lit_back(); }
	lit_done( lit_save_path( array( 'instructor_ids' => (array) lit_in( 'instructors', array() ), 'placing' => lit_in( 'placing' ) ), $p->id ), 'Instructors saved.', 'team' );
}

/** Give ticked students to one instructor. */
function lit_do_path_assign() {
	lit_need( 'lit_manage' );
	$p = lit_row( 'paths', (int) lit_in( 'path_id' ) );
	$t = (int) lit_in( 'instructor_id' );
	if ( ! $p || ! in_array( $t, lit_path_instructors( $p ), true ) ) { lit_back( 'Choose an instructor who is on this path.', 'bad' ); }
	$n = 0;
	foreach ( array_map( 'intval', (array) lit_in( 'members', array() ) ) as $id ) { $m = lit_row( 'path_members', $id ); if ( $m && (int) $m->path_id === (int) $p->id && $m->joined_at ) { lit_update( 'path_members', array( 'instructor_id' => $t ), $id ); $n++; } }
	if ( ! $n ) { lit_back( 'Tick at least one student first.', 'bad' ); }
	lit_path_team( $p );
	lit_back( lit_plural( $n, 'student is', 'students are' ) . ' now with ' . lit_name( $t ) . '.', 'ok', 'students' );
}

function lit_do_path_student() {
	lit_need( 'lit_manage' );
	$m = lit_row( 'path_members', (int) lit_in( 'member_id' ) );
	if ( ! $m ) { lit_back(); }
	if ( lit_in( 'remove' ) ) { lit_path_leave( $m->path_id, $m->user_id ); lit_back( lit_name( $m->user_id ) . ' was taken off the learning path. Work they had done is kept.', 'ok', 'students' ); }
	$x = lit_in( 'extended_until' );
	$t = $x ? lit_day_start( $x ) : 0;
	$row = array( 'extended_until' => $t ? lit_add_days( $t, 1 ) : 0 );
	if ( null !== lit_in( 'instructor_id', null ) ) { $row['instructor_id'] = (int) lit_in( 'instructor_id' ); }
	lit_update( 'path_members', $row, $m->id );
	lit_path_team( lit_row( 'paths', $m->path_id ) );
	lit_back( 'Saved for ' . lit_name( $m->user_id ) . '.', 'ok', 'students' );
}

function lit_do_delete_path() {
	lit_need( 'lit_manage' );
	$p = lit_row( 'paths', (int) lit_in( 'path_id' ) );
	if ( ! $p ) { lit_back(); }
	if ( trim( (string) lit_in( 'confirm' ) ) !== $p->title ) { lit_back( 'Type the name of the learning path exactly to delete it.', 'bad' ); }
	lit_delete_path( $p->id );
	lit_flash( 'Deleted ' . $p->title . '. Its courses are still there.' );
	lit_go( lit_url( 'manage/paths' ) );
}
