<?php
/**
 * Who gets in. The access setting has three values:
 *   approval  anyone can create an account, but it waits until an admin or instructor puts them on a course
 *   manual    anyone can create an account, but only admins and instructors put people on courses
 *   private   only admins create accounts
 *   open      anyone can create an account and join a course at once
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * How a student gets on a course ($p null) or a learning path: self (at once), ask (needs approval)
 * or manual (an admin or instructor adds them). A path can have its own rule or follow the setting.
 */
function lit_join_rule( $p = null ) {
	$own = $p ? $p->joining : 'approve'; // "approve" is the old name for following the setting.
	if ( 'auto' === $own || 'everyone' === $own ) { return 'self'; }
	if ( 'ask' === $own || 'manual' === $own ) { return $own; }
	return array( 'open' => 'self', 'manual' => 'manual' )[ lit_settings( 'access' ) ] ?? 'ask';
}

/** New accounts start as waiting unless students enroll themselves. */
function lit_new_accounts_wait() { return in_array( lit_settings( 'access' ), array( 'approval', 'manual' ), true ); }

function lit_can_signup() { return 'private' !== lit_settings( 'access' ); }

function lit_is_waiting( $user_id ) {
	return 'open' !== lit_settings( 'access' ) && (bool) get_user_meta( $user_id, 'lit_waiting', true );
}

function lit_request( $course_id, $user_id ) {
	if ( lit_enrolment( $course_id, $user_id ) || lit_has_requested( $course_id, $user_id ) ) { return; }
	lit_insert( 'requests', array( 'user_id' => $user_id, 'course_id' => $course_id, 'created_at' => time() ) );
}

function lit_has_requested( $course_id, $user_id ) {
	return (bool) lit_val( 'SELECT id FROM {requests} WHERE course_id = %d AND user_id = %d', $course_id, $user_id );
}

/** Courses this person may put students on. Admins: all of them. Instructors: the ones they teach. */
function lit_assignable( $user_id ) {
	$open = "c.status = 'published'";
	if ( user_can( $user_id, 'lit_manage' ) ) { return lit_rows( "SELECT c.* FROM {courses} c WHERE $open ORDER BY c.starts_at DESC" ); }
	return lit_rows( "SELECT DISTINCT c.* FROM {courses} c JOIN {groups} g ON g.course_id = c.id WHERE $open AND g.path_id = 0 AND g.instructor_id = %d ORDER BY c.starts_at DESC", $user_id );
}

/** Learning paths this person may put students on. Admins: all that are open. Instructors: the ones they are on. */
function lit_assignable_paths( $user_id ) {
	$all = user_can( $user_id, 'lit_manage' );
	return array_values( array_filter( lit_rows( "SELECT * FROM {paths} WHERE status = 'published' ORDER BY title" ), function ( $p ) use ( $all, $user_id ) { return 'ended' !== lit_path_state( $p ) && ( $all || in_array( (int) $user_id, lit_path_instructors( $p ), true ) ); } ) );
}

/** People waiting for a decision, each with the courses they asked for. */
function lit_waiting_list( $viewer ) {
	$mine = wp_list_pluck( lit_assignable( $viewer ), 'id' );
	$out  = array();
	foreach ( lit_rows( 'SELECT * FROM {requests} ORDER BY created_at' ) as $r ) { $out[ $r->user_id ][] = (int) $r->course_id; }
	foreach ( get_users( array( 'meta_key' => 'lit_waiting', 'fields' => 'ID', 'number' => 500 ) ) as $id ) { if ( ! isset( $out[ $id ] ) && lit_is_waiting( $id ) ) { $out[ $id ] = array(); } } // phpcs:ignore
	$admin = user_can( $viewer, 'lit_manage' );
	$paths = array();
	$teach = $admin ? array() : array_map( 'intval', wp_list_pluck( lit_assignable_paths( $viewer ), 'id' ) );
	foreach ( lit_rows( 'SELECT m.* FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.joined_at = 0 ORDER BY m.asked_at' ) as $m ) { $paths[ $m->user_id ][] = (int) $m->path_id; $out += array( $m->user_id => array() ); }
	$list  = array();
	foreach ( $out as $id => $want ) {
		$u = get_userdata( $id );
		// Instructors only see people who have confirmed their email.
		if ( ! $u || lit_is_staff( $id ) || lit_is_off( $id ) || ( ! $admin && lit_unverified( $id ) ) ) { continue; }
		$ok = array_values( array_intersect( $want, array_map( 'intval', $mine ) ) );
		// Someone who asked for another instructor's course is not this instructor's decision.
		$go = $paths[ $id ] ?? array();
		if ( ! $admin ) { $go = array_values( array_intersect( $go, $teach ) ); }
		if ( ( $want || isset( $paths[ $id ] ) ) && ! $ok && ! $go ) { continue; }
		$list[] = (object) array( 'user' => $u, 'courses' => $ok, 'paths' => $go, 'new' => lit_is_waiting( $id ), 'confirmed' => ! lit_unverified( $id ) );
	}
	return $list;
}

/** Approve someone onto courses, learning paths or both. Returns how many, or an error. Instructors can use the paths they are on, and the student is placed with them. */
function lit_approve( $user_id, $course_ids, $by, $path_ids = array() ) {
	$u = get_userdata( $user_id );
	if ( ! $u || ! $u->has_cap( 'lit_learn' ) ) { return new WP_Error( 'lit', 'That account no longer exists.' ); }
	if ( lit_is_staff( $user_id ) ) { return new WP_Error( 'lit', $u->display_name . ' is staff. Instructors and admins can open every course already, so they do not enroll.' ); }
	$allowed = array();
	foreach ( lit_assignable( $by ) as $c ) { $allowed[ (int) $c->id ] = $c; }
	$n = 0;
	foreach ( array_unique( array_map( 'intval', (array) $course_ids ) ) as $id ) {
		if ( ! isset( $allowed[ $id ] ) ) { continue; }
		$group = user_can( $by, 'lit_manage' ) ? 0 : (int) lit_val( 'SELECT id FROM {groups} WHERE course_id = %d AND path_id = 0 AND instructor_id = %d ORDER BY id LIMIT 1', $id, $by );
		lit_enrol( $allowed[ $id ], $user_id, $group );
		$n++;
	}
	$ids = array_map( 'intval', (array) $path_ids );
	foreach ( $ids ? lit_assignable_paths( $by ) : array() as $p ) {
		if ( in_array( (int) $p->id, $ids, true ) ) { lit_path_enrol( $p, $user_id, user_can( $by, 'lit_manage' ) ? 0 : $by ); $n++; }
	}
	return $n ? $n : new WP_Error( 'lit', 'Choose at least one course or learning path for ' . $u->display_name . '.' );
}
