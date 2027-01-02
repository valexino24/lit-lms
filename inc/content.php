<?php
/**
 * Creating and changing courses, weeks, items and quizzes. The admin screens, the
 * course file import and the Claude connector all use these same functions.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_unique_slug( $title, $ignore = 0 ) {
	$base = sanitize_title( $title );
	$base = substr( $base ? $base : 'course', 0, 100 );
	$slug = $base;
	$n    = 2;
	while ( lit_val( 'SELECT id FROM {courses} WHERE slug = %s AND id <> %d', $slug, $ignore ) ) { $slug = $base . '-' . $n++; }
	return $slug;
}

function lit_pick( $value, $allowed, $default ) {
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/** Create or change a course. Only the fields given are changed. */
function lit_save_course( $d, $id = 0 ) {
	$row = array();
	if ( isset( $d['title'] ) ) {
		$row['title'] = mb_substr( sanitize_text_field( $d['title'] ), 0, 200 );
		if ( '' === $row['title'] ) { return new WP_Error( 'lit', 'Give the course a title.' ); }
	} elseif ( ! $id ) {
		return new WP_Error( 'lit', 'Give the course a title.' );
	}
	if ( isset( $d['summary'] ) ) { $row['summary'] = sanitize_textarea_field( $d['summary'] ); }
	if ( isset( $d['description'] ) ) { $row['description'] = lit_clean_html( $d['description'] ); }
	if ( isset( $d['status'] ) ) { $row['status'] = lit_pick( $d['status'], array( 'draft', 'published' ), 'draft' ); }
	if ( isset( $d['schedule'] ) ) { $row['schedule'] = lit_pick( $d['schedule'], array( 'cohort', 'rolling' ), 'cohort' ); }
	if ( isset( $d['late_rule'] ) ) { $row['late_rule'] = lit_pick( $d['late_rule'], array( 'course', 'week' ), 'course' ); }
	if ( isset( $d['after_end'] ) ) { $row['after_end'] = lit_pick( $d['after_end'], array( 'read', 'finished' ), 'read' ); }
	if ( isset( $d['week_days'] ) ) { $row['week_days'] = min( 60, max( 1, (int) $d['week_days'] ) ); }
	if ( isset( $d['grace_days'] ) ) { $row['grace_days'] = min( 90, max( 0, (int) $d['grace_days'] ) ); }
	if ( isset( $d['enrol_open'] ) ) { $row['enrol_open'] = $d['enrol_open'] ? 1 : 0; }
	if ( isset( $d['image'] ) ) { $row['image'] = lit_clean_img( $d['image'] ); }
	if ( isset( $d['in_order'] ) ) { $row['in_order'] = $d['in_order'] ? 1 : 0; }
	if ( isset( $d['prereq'] ) ) { $row['prereq'] = (int) $d['prereq'] !== (int) $id && lit_row( 'courses', (int) $d['prereq'] ) ? (int) $d['prereq'] : 0; }
	if ( isset( $d['is_demo'] ) ) { $row['is_demo'] = $d['is_demo'] ? 1 : 0; }
	if ( isset( $d['start_date'] ) && '' !== $d['start_date'] ) {
		$row['starts_at'] = lit_day_start( $d['start_date'] );
		if ( ! $row['starts_at'] ) { return new WP_Error( 'lit', 'The start date should look like 2027-01-31.' ); }
	}
	$old      = $id ? lit_row( 'courses', $id ) : null;
	if ( $id && ! $old ) { return new WP_Error( 'lit', 'That course no longer exists.' ); }
	$schedule = isset( $row['schedule'] ) ? $row['schedule'] : ( $old ? $old->schedule : 'cohort' );
	$starts   = isset( $row['starts_at'] ) ? $row['starts_at'] : ( $old ? (int) $old->starts_at : 0 );
	$status   = isset( $row['status'] ) ? $row['status'] : ( $old ? $old->status : 'draft' );
	if ( 'published' === $status && 'cohort' === $schedule && ! $starts ) {
		return new WP_Error( 'lit', 'Choose a start date before publishing this course.' );
	}
	if ( $old && 'published' === $old->status && 'published' !== $status ) {
		$in = lit_paths_with( $id, true );
		if ( $in ) { return new WP_Error( 'lit', 'This course is part of the learning path ' . $in[0]->title . '. Take it off the path first.' ); }
	}
	if ( $id ) {
		if ( $row ) { lit_keep( 'courses', $old, $row ); lit_update( 'courses', $row, $id ); }
		return $id;
	}
	$row += array( 'summary' => '', 'description' => '' );
	$row['slug']       = lit_unique_slug( $row['title'] );
	$row['created_at'] = time();
	$new = lit_insert( 'courses', $row );
	return $new ? $new : new WP_Error( 'lit', 'The course could not be saved. Try again.' );
}

function lit_save_week( $d, $id = 0, $course_id = 0 ) {
	$row = array();
	if ( isset( $d['title'] ) ) { $row['title'] = mb_substr( sanitize_text_field( $d['title'] ), 0, 200 ); }
	if ( isset( $d['intro'] ) ) { $row['intro'] = sanitize_textarea_field( $d['intro'] ); }
	if ( isset( $d['lock_mode'] ) ) { $row['lock_mode'] = lit_pick( $d['lock_mode'], array( 'auto', 'open', 'locked' ), 'auto' ); }
	if ( isset( $row['title'] ) && '' === $row['title'] ) { return new WP_Error( 'lit', 'Give the week a title.' ); }
	if ( $id ) {
		$old = lit_row( 'weeks', $id );
		if ( ! $old ) { return new WP_Error( 'lit', 'That week no longer exists.' ); }
		if ( $row ) { lit_keep( 'weeks', $old, $row ); lit_update( 'weeks', $row, $id ); }
		return $id;
	}
	$n = lit_week_count( $course_id );
	$row += array( 'title' => 'Week ' . ( $n + 1 ), 'intro' => '' );
	$row['course_id'] = $course_id;
	$row['position']  = $n + 1;
	return lit_insert( 'weeks', $row );
}

function lit_save_item( $d, $id = 0, $week_id = 0 ) {
	$old = $id ? lit_row( 'items', $id ) : null;
	if ( $id && ! $old ) { return new WP_Error( 'lit', 'That item no longer exists.' ); }
	$week = $id ? null : lit_row( 'weeks', $week_id );
	if ( ! $id && ! $week ) { return new WP_Error( 'lit', 'That week no longer exists.' ); }
	$row  = array();
	$type = $old ? $old->type : lit_pick( isset( $d['type'] ) ? $d['type'] : 'lesson', array( 'lesson', 'quiz', 'exam', 'assignment' ), 'lesson' );
	if ( isset( $d['title'] ) ) { $row['title'] = mb_substr( sanitize_text_field( $d['title'] ), 0, 200 ); }
	if ( ( ! $id && empty( $row['title'] ) ) || ( isset( $row['title'] ) && '' === $row['title'] ) ) { return new WP_Error( 'lit', 'Give this ' . strtolower( lit_type_name( $type ) ) . ' a title.' ); }
	if ( isset( $d['body'] ) ) { $row['body'] = lit_clean_html( $d['body'] ); }
	if ( isset( $d['video'] ) || isset( $d['video_start'] ) || isset( $d['video_end'] ) ) {
		$given = isset( $d['video'] );
		if ( ! $given ) { $d['video'] = $old ? $old->video : ''; }
		$row['video'] = '';
		if ( '' !== trim( $d['video'] ) ) {
			$yt = lit_youtube_id( $d['video'] );
			if ( ! $yt ) { return new WP_Error( 'lit', 'That does not look like a YouTube link. Copy it from the Share button on YouTube.' ); }
			$clip = lit_clip( $d['video'] );
			foreach ( array( 'video_start', 'video_end' ) as $n => $k ) {
				if ( ! isset( $d[ $k ] ) || ( $given && '' === trim( $d[ $k ] ) ) ) { continue; }
				$clip[ $n ] = lit_seconds( $d[ $k ] );
				if ( null === $clip[ $n ] ) { return new WP_Error( 'lit', 'Write video times as minutes and seconds, such as 1:22.' ); }
			}
			if ( $clip[1] && $clip[1] <= $clip[0] ) { return new WP_Error( 'lit', 'The video has to stop after it starts. Check the two times.' ); }
			$row['video'] = 'https://www.youtube.com/watch?v=' . $yt . ( $clip[0] ? '&start=' . $clip[0] : '' ) . ( $clip[1] ? '&end=' . $clip[1] : '' );
		}
	}
	if ( isset( $d['minutes'] ) ) { $row['minutes'] = min( 600, max( 0, (int) $d['minutes'] ) ); }
	if ( isset( $d['pass_mark'] ) ) { $row['pass_mark'] = min( 100, max( 0, (int) $d['pass_mark'] ) ); }
	if ( isset( $d['attempts'] ) ) { $row['attempts'] = min( 20, max( 1, (int) $d['attempts'] ) ); }
	if ( 'exam' === $type ) { $row['attempts'] = 1; }
	if ( isset( $d['time_limit'] ) ) { $row['time_limit'] = min( 300, max( 0, (int) $d['time_limit'] ) ); }
	if ( isset( $d['draw'] ) ) { $row['draw'] = min( 200, max( 0, (int) $d['draw'] ) ); }
	if ( isset( $d['shuffle'] ) ) { $row['shuffle'] = $d['shuffle'] ? 1 : 0; }
	if ( isset( $d['questions'] ) ) {
		$q = lit_clean_questions( $d['questions'], 'lesson' !== $type );
		if ( is_wp_error( $q ) ) { return $q; }
		$row['questions'] = wp_json_encode( $q );
	}
	// The notes tell students which part to watch. Keep that sentence true when the times move.
	if ( isset( $row['video'] ) || isset( $row['body'] ) ) {
		$was  = isset( $row['body'] ) ? $row['body'] : ( $old ? $old->body : '' );
		$line = lit_watch_line( $was, isset( $row['video'] ) ? $row['video'] : ( $old ? $old->video : '' ) );
		if ( $line !== $was ) { $row['body'] = $line; }
	}
	if ( $id ) {
		if ( $row ) { lit_keep( 'items', $old, $row ); lit_update( 'items', $row, $id ); }
		return $id;
	}
	$row += array( 'body' => '', 'questions' => '[]' );
	$row['type']      = $type;
	$row['week_id']   = $week->id;
	$row['course_id'] = $week->course_id;
	$row['position']  = 1 + (int) lit_val( 'SELECT COALESCE(MAX(position),0) FROM {items} WHERE week_id = %d', $week->id );
	return lit_insert( 'items', $row );
}

/** Put the real times into "Watch the video from 1:22 to 3:57". Notes written any other way are left alone. */
function lit_watch_line( $body, $video ) {
	if ( ! $video ) { return $body; }
	list( $from, $to ) = lit_clip( $video );
	$t = '(?:\d+:)?\d{1,2}:\d{2}';
	return preg_replace_callback( '/(Watch the video from )(?:the start|' . $t . ')( to )(?:the end|' . $t . ')/', function ( $m ) use ( $from, $to ) { return $m[1] . ( $from ? lit_clock( $from ) : 'the start' ) . $m[2] . ( $to ? lit_clock( $to ) : 'the end' ); }, (string) $body, 1 );
}

/** Move a week within its course, or an item within its week. $by is -1 or 1. */
function lit_move( $table, $id, $by ) {
	$row = lit_row( $table, $id );
	if ( ! $row ) { return; }
	$rows = 'weeks' === $table ? lit_weeks( $row->course_id ) : lit_rows( 'SELECT * FROM {items} WHERE week_id = %d ORDER BY position, id', $row->week_id );
	$ids  = array_map( function ( $r ) { return (int) $r->id; }, $rows );
	$at   = array_search( (int) $id, $ids, true );
	$to   = $at + $by;
	if ( isset( $ids[ $to ] ) ) {
		$ids[ $at ] = $ids[ $to ];
		$ids[ $to ] = (int) $id;
	}
	foreach ( $ids as $n => $i ) { lit_update( $table, array( 'position' => $n + 1 ), $i ); }
}

function lit_delete_files( $subs ) {
	foreach ( $subs as $s ) {
		if ( $s->file_path && is_file( lit_file_dir() . basename( $s->file_path ) ) ) { wp_delete_file( lit_file_dir() . basename( $s->file_path ) ); }
	}
}

function lit_delete_item( $id ) {
	lit_delete_files( lit_rows( 'SELECT * FROM {submissions} WHERE item_id = %d', $id ) );
	lit_delete( 'submissions', array( 'item_id' => $id ) );
	lit_delete( 'progress', array( 'item_id' => $id ) );
	lit_delete( 'posts', array( 'item_id' => $id ) );
	lit_delete( 'notes', array( 'item_id' => $id ) );
	lit_delete( 'items', array( 'id' => $id ) );
}

function lit_delete_week( $id ) {
	$w = lit_row( 'weeks', $id );
	if ( ! $w ) { return; }
	foreach ( lit_rows( 'SELECT id FROM {items} WHERE week_id = %d', $id ) as $i ) { lit_delete_item( $i->id ); }
	lit_delete( 'weeks', array( 'id' => $id ) );
	foreach ( lit_weeks( $w->course_id ) as $n => $r ) { lit_update( 'weeks', array( 'position' => $n + 1 ), $r->id ); }
}

function lit_delete_course( $id ) {
	lit_delete_files( lit_rows( 'SELECT * FROM {submissions} WHERE course_id = %d', $id ) );
	foreach ( array( 'submissions', 'progress', 'enrolments', 'requests', 'posts', 'notes', 'groups', 'items', 'weeks' ) as $t ) { lit_delete( $t, array( 'course_id' => $id ) ); }
	lit_delete( 'courses', array( 'id' => $id ) );
	lit_delete( 'editors', array( 'kind' => 'course', 'ref_id' => $id ) );
	foreach ( lit_paths_with( $id ) as $p ) { lit_update( 'paths', array( 'course_ids' => implode( ',', array_diff( explode( ',', $p->course_ids ), array( (string) $id ) ) ) ), $p->id ); lit_path_changed( $p->id ); }
}

/* ---------- Course files (copying a course in or out) ---------- */

function lit_export_course( $id ) {
	$c = lit_row( 'courses', $id );
	if ( ! $c ) { return null; }
	$out = array(
		'title' => $c->title, 'summary' => $c->summary, 'description' => $c->description, 'schedule' => $c->schedule,
		'start_date' => $c->starts_at ? wp_date( 'Y-m-d', (int) $c->starts_at ) : '',
		'week_days' => (int) $c->week_days, 'grace_days' => (int) $c->grace_days, 'late_rule' => $c->late_rule, 'after_end' => $c->after_end,
		'in_order' => (bool) $c->in_order,
		'weeks' => array(),
	);
	foreach ( lit_weeks( $id ) as $w ) {
		$wk = array( 'title' => $w->title, 'intro' => $w->intro, 'items' => array() );
		foreach ( lit_rows( 'SELECT * FROM {items} WHERE week_id = %d ORDER BY position, id', $w->id ) as $i ) {
			$it = array( 'type' => $i->type, 'title' => $i->title, 'body' => $i->body, 'minutes' => (int) $i->minutes );
			if ( $i->video ) { $it['video'] = $i->video; }
			if ( 'lesson' !== $i->type ) { $it['pass_mark'] = (int) $i->pass_mark; }
			if ( in_array( $i->type, array( 'quiz', 'exam' ), true ) ) {
				$it['attempts']   = (int) $i->attempts;
				$it['time_limit'] = (int) $i->time_limit;
				$it['draw']       = (int) $i->draw;
				$it['shuffle']    = (bool) $i->shuffle;
				$it['questions']  = lit_questions( $i );
			} elseif ( 'lesson' === $i->type && lit_questions( $i ) ) { $it['questions'] = lit_questions( $i ); }
			$wk['items'][] = $it;
		}
		$out['weeks'][] = $wk;
	}
	return $out;
}

/** Create a whole course from an array. It always arrives as a draft unless told otherwise. */
function lit_import_course( $d, $status = 'draft' ) {
	if ( ! is_array( $d ) || empty( $d['title'] ) || empty( $d['weeks'] ) || ! is_array( $d['weeks'] ) ) {
		return new WP_Error( 'lit', 'This course file needs a title and at least one week.' );
	}
	$d['status'] = $status;
	$id = lit_save_course( array_filter( $d, 'is_scalar' ) );
	if ( is_wp_error( $id ) ) { return $id; }
	foreach ( $d['weeks'] as $wn => $w ) {
		$wid = lit_save_week( array_filter( array( 'title' => isset( $w['title'] ) ? $w['title'] : '', 'intro' => isset( $w['intro'] ) ? $w['intro'] : '' ) ), 0, $id );
		foreach ( isset( $w['items'] ) ? (array) $w['items'] : array() as $in => $i ) {
			$r = lit_save_item( (array) $i, 0, $wid );
			if ( is_wp_error( $r ) ) {
				lit_delete_course( $id );
				return new WP_Error( 'lit', 'Week ' . ( $wn + 1 ) . ', item ' . ( $in + 1 ) . ': ' . $r->get_error_message() );
			}
		}
	}
	return $id;
}

/* ---------- Joining ---------- */

/** Put someone on a course. Being on a course is what lets a person learn, so this also approves them. */
function lit_enrol( $course, $user_id, $group_id = 0, $path_id = 0 ) {
	delete_user_meta( $user_id, 'lit_waiting' );
	delete_user_meta( $user_id, 'lit_code' );
	lit_delete( 'requests', array( 'user_id' => $user_id, 'course_id' => $course->id ) );
	if ( lit_enrolment( $course->id, $user_id ) ) { return true; }
	if ( ! $group_id ) {
		// Put new students in whichever group is smallest.
		$g = lit_rows( 'SELECT g.id, COUNT(e.id) AS n FROM {groups} g LEFT JOIN {enrolments} e ON e.group_id = g.id WHERE g.course_id = %d AND g.path_id = 0 GROUP BY g.id ORDER BY n, g.id LIMIT 1', $course->id );
		$group_id = $g ? $g[0]->id : 0;
	}
	$new = (bool) lit_insert( 'enrolments', array(
		'course_id'   => $course->id,
		'user_id'     => $user_id,
		'group_id'    => $group_id,
		'starts_at'   => 'rolling' === $course->schedule ? lit_day_start( wp_date( 'Y-m-d' ) ) : 0,
		'enrolled_at' => time(),
		'path_id'     => $path_id,
	) );
	if ( $new && ! $course->is_demo && ! $path_id ) { lit_notify( $user_id, 'added', 'You are on ' . $course->title, 'You now have access to ' . $course->title . '. ' . ( 'cohort' === $course->schedule && $course->starts_at > time() ? 'It starts on ' . lit_date( $course->starts_at ) . '.' : 'Week 1 is ready for you.' ), 'learn/' . $course->slug, 'added-' . $course->id ); }
	return $new;
}

/* ---------- Uploaded files ---------- */

function lit_file_dir() {
	$u   = wp_upload_dir();
	$dir = trailingslashit( $u['basedir'] ) . 'lit-private/';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '.htaccess', "Require all denied\n" );
		file_put_contents( $dir . 'index.php', "<?php\n" );
	}
	return $dir;
}

function lit_file_types() {
	return array( 'pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'txt' => 'text/plain', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4' );
}

function lit_file_limit() { return min( 10 * MB_IN_BYTES, wp_max_upload_size() ); }

/** Store an uploaded assignment file under a random name, out of public reach. */
function lit_store_file( $f ) {
	if ( UPLOAD_ERR_INI_SIZE === $f['error'] || UPLOAD_ERR_FORM_SIZE === $f['error'] || $f['size'] > lit_file_limit() ) {
		return new WP_Error( 'lit', 'That file is too big. The limit is ' . size_format( lit_file_limit() ) . '.' );
	}
	if ( UPLOAD_ERR_OK !== $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) { return new WP_Error( 'lit', 'The file did not finish uploading. Try again.' ); }
	$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], lit_file_types() );
	if ( ! $check['ext'] ) { return new WP_Error( 'lit', 'That kind of file is not accepted. Use PDF, Word, JPG, PNG, TXT, MP3 or M4A.' ); }
	$name = wp_generate_password( 32, false ) . '.' . $check['ext'];
	if ( ! move_uploaded_file( $f['tmp_name'], lit_file_dir() . $name ) ) { return new WP_Error( 'lit', 'The file could not be saved. Tell an admin.' ); }
	return array( $name, sanitize_file_name( $f['name'] ) );
}

/** Note a change to a course, week or item in the history, if anything is really different. */
function lit_keep( $table, $old, $new ) {
	foreach ( $new as $k => $v ) {
		if ( (string) $old->$k !== (string) $v ) {
			lit_remember( $table, $old->id, 'Changed ' . rtrim( $table, 's' ) . ': ' . $old->title, $old, $GLOBALS['lit_via'] ?? 'site', $GLOBALS['lit_by'] ?? 0 );
			return;
		}
	}
}
