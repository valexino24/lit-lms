<?php
/**
 * Notices on the site, and the emails that go with them. Emails wait in a queue and
 * leave a few at a time, because free hosting limits how many can be sent each hour.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The address emails come from: the one in Settings, or hello@ the website's own domain. */
function lit_from_email() {
	$v = lit_settings( 'from_email' );
	if ( is_email( $v ) ) { return $v; }
	$v = 'hello@' . preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return is_email( $v ) ? $v : '';
}

// Emails WordPress writes itself, such as password resets, use the same sender and name.
add_filter( 'wp_mail_from', function ( $was ) { $v = lit_from_email(); return $v && 0 === strpos( (string) $was, 'wordpress@' ) ? $v : $was; } );
add_filter( 'wp_mail_from_name', function ( $was ) { return 'WordPress' === $was ? lit_settings( 'name' ) : $was; } );
add_filter( 'retrieve_password_title', function () { return 'Reset your ' . lit_settings( 'short' ) . ' password'; } );

/** Send one email straight away. */
function lit_mail_now( $user, $subject, $body, $url, $reply_to = 0, $optional = false, $button = '' ) {
	if ( ! $user || preg_match( '/@example\.(com|test|org)$/', $user->user_email ) && ! defined( 'LIT_TEST_MAIL' ) ) { return true; } // Demo accounts.
	$s    = lit_settings();
	$off  = $optional ? lit_url( 'mail-off', array( 'u' => $user->ID, 'k' => lit_mail_key( $user->ID ) ) ) : '';
	$home = home_url( '/' );
	$logo = $s['logo'] ? $s['logo'] : LIT_URL . 'assets/email-logo.png?v=' . LIT_VERSION;
	$c    = esc_attr( $s['primary'] );
	$html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $subject ) . '</title></head><body style="margin:0;background:#F6F5F6">'
		. '<div style="display:none;max-height:0;overflow:hidden">' . esc_html( mb_substr( preg_replace( '/\s+/', ' ', $body ), 0, 110 ) ) . '</div>'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F5F6"><tr><td align="center" style="padding:28px 12px">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;font-family:Arial,Helvetica,sans-serif;color:#1F1B1D;text-align:left">'
		. '<tr><td style="padding:0 4px 18px"><a href="' . esc_url( $home ) . '"><img src="' . esc_url( $logo ) . '" height="44" alt="' . esc_attr( $s['name'] ) . '" style="display:block;border:0;height:44px;width:auto;color:' . $c . ';font-weight:bold;font-size:20px"></a></td></tr>'
		. '<tr><td style="background:#ffffff;border:1px solid #E3DFE1;border-top:4px solid ' . $c . ';border-radius:10px;padding:28px"><h1 style="margin:0 0 14px;font-size:21px;line-height:1.3">' . esc_html( $subject ) . '</h1><div style="font-size:16px;line-height:1.6">' . wpautop( make_clickable( esc_html( $body ) ) ) . '</div>'
		. ( $url ? '<p style="margin:24px 0 0"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . $c . ';color:#ffffff;text-decoration:none;font-weight:bold;padding:13px 28px;border-radius:99px">' . esc_html( $button ? $button : 'Open in ' . $s['short'] ) . '</a></p>' : '' ) . '</td></tr>'
		. '<tr><td align="center" style="padding:20px 8px 0;font-size:13px;line-height:1.6;color:#635C5F"><b style="color:#1F1B1D">' . esc_html( $s['name'] ) . '</b><br>Powered and sponsored by Spiritbreed Ministry<br><a href="' . esc_url( $home ) . '" style="color:#635C5F">' . esc_html( wp_parse_url( $home, PHP_URL_HOST ) ) . '</a>'
		. '<br><br>You get this because you have an account with ' . esc_html( $s['short'] ) . '.' . ( $off ? ' <a href="' . esc_url( $off ) . '" style="color:#635C5F">Stop reminder and message emails</a>' : '' ) . '</td></tr></table></td></tr></table></body></html>';
	$text = $subject . "\n\n" . $body . ( $url ? "\n\nOpen: " . $url : '' ) . "\n\n--\n" . $s['name'] . "\nPowered and sponsored by Spiritbreed Ministry\n" . $home . ( $off ? "\nStop reminder and message emails: " . $off : '' );
	$head = array( 'Content-Type: text/html; charset=UTF-8' );
	$r    = $reply_to ? get_userdata( $reply_to ) : null;
	$back = $r ? $r->user_email : $s['email'];
	if ( is_email( $back ) ) { $head[] = 'Reply-To: ' . $back; }
	if ( $off ) { $head[] = 'List-Unsubscribe: <' . $off . '>'; $head[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'; }
	$from = lit_from_email();
	$name = function () use ( $s ) { return $s['name']; };
	add_filter( 'wp_mail_from_name', $name );
	$addr = function ( $was ) use ( $from ) { return $from ? $from : $was; };
	// A plain text copy, and the same sender on the envelope, so the domain's own records vouch for the email.
	$make = function ( $m ) use ( $text, $from ) { $m->AltBody = $text; if ( $from && 'mail' === $m->Mailer ) { $m->Sender = $from; } }; // phpcs:ignore
	add_filter( 'wp_mail_from', $addr );
	add_action( 'phpmailer_init', $make );
	$ok = wp_mail( $user->user_email, wp_specialchars_decode( $subject, ENT_QUOTES ), $html, $head );
	remove_filter( 'wp_mail_from_name', $name );
	remove_filter( 'wp_mail_from', $addr );
	remove_action( 'phpmailer_init', $make );
	return $ok;
}

function lit_mail_key( $user_id ) { return substr( hash_hmac( 'sha256', 'mail-off|' . $user_id, wp_salt( 'auth' ) ), 0, 32 ); }

/** Kinds a person can switch off. Decisions about their account and work always arrive. */
function lit_mail_optional( $kind ) { return in_array( $kind, array( 'week', 'due', 'message', 'answer' ), true ); }

/** Tell someone something, on the site and by email. $once stops the same thing being said twice. */
function lit_notify( $user_id, $kind, $subject, $body, $path = '', $once = '', $reply_to = 0 ) {
	$u = get_userdata( $user_id );
	if ( ! $u || lit_is_off( $user_id ) ) { return false; }
	$once = $once ? $once : $kind . '-' . wp_generate_password( 12, false );
	if ( lit_val( 'SELECT id FROM {notices} WHERE user_id = %d AND dedupe = %s', $user_id, $once ) ) { return false; }
	$mail = ! ( lit_mail_optional( $kind ) && get_user_meta( $user_id, 'lit_mail_off', true ) );
	return (bool) lit_insert( 'notices', array( 'user_id' => $user_id, 'kind' => $kind, 'dedupe' => mb_substr( $once, 0, 80 ), 'subject' => mb_substr( $subject, 0, 200 ), 'body' => $body, 'url' => $path, 'reply_to' => $reply_to, 'created_at' => time(), 'mail' => $mail ? 1 : 0 ) );
}

/** Tell the people who can approve or mark: the group's instructor, or the admins when there is none. */
function lit_notify_staff( $course_id, $student_id, $kind, $subject, $body, $path, $once ) {
	$t = $student_id ? (int) lit_val( 'SELECT g.instructor_id FROM {enrolments} e JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d AND e.user_id = %d', $course_id, $student_id ) : 0;
	$to = $t ? array( $t ) : get_users( array( 'capability' => 'lit_manage', 'fields' => 'ID', 'number' => 20 ) );
	if ( ! $student_id && $course_id ) { foreach ( lit_rows( 'SELECT DISTINCT instructor_id FROM {groups} WHERE course_id = %d AND path_id = 0 AND instructor_id > 0', $course_id ) as $g ) { $to[] = $g->instructor_id; } }
	foreach ( array_unique( array_map( 'intval', $to ) ) as $id ) { lit_notify( $id, $kind, $subject, 'request' === $kind && ! user_can( $id, 'lit_manage' ) ? str_replace( 'Approve or decline this under Requests.', 'An admin will approve or decline this. You can see who is waiting under Requests.', $body ) : $body, $path, $once ); }
}

/* ---------- The regular job ---------- */

add_filter( 'cron_schedules', function ( $s ) { $s['lit_five'] = array( 'interval' => 300, 'display' => 'Every five minutes' ); return $s; } );
add_action( 'init', function () { if ( get_option( 'lit_db_version' ) && ! wp_next_scheduled( 'lit_tick' ) ) { wp_schedule_event( time() + 60, 'lit_five', 'lit_tick' ); } } );
add_action( 'lit_tick', 'lit_tick' );

function lit_tick() {
	global $wpdb;
	// Only one copy of this job may run at a time, or people would get emails twice.
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', DB_NAME . $wpdb->prefix . 'lit_tick' ) ) ) { return; }
	lit_reminders();
	$rate = min( 100, max( 1, (int) lit_settings( 'mail_rate' ) ) );
	foreach ( lit_rows( 'SELECT * FROM {notices} WHERE mail = 1 ORDER BY id LIMIT %d', $rate ) as $n ) {
		$u  = get_userdata( $n->user_id );
		$ok = $u && lit_mail_now( $u, $n->subject, $n->body, $n->url ? lit_url( $n->url ) : '', $n->reply_to, lit_mail_optional( $n->kind ) );
		lit_update( 'notices', array( 'mail' => $ok ? 2 : ( $n->tries >= 4 || ! $u ? 3 : 1 ), 'tries' => $n->tries + 1 ), $n->id );
		if ( ! $ok && $u ) { break; } // The mail server is refusing, so wait for the next turn.
	}
	// Accounts that were never confirmed or approved are cleared after two weeks.
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( get_users( array( 'meta_key' => 'lit_code', 'fields' => 'all', 'number' => 20, 'date_query' => array( array( 'before' => '14 days ago' ) ) ) ) as $u ) { // phpcs:ignore
		if ( lit_can_edit_person( $u->ID ) && ! lit_val( 'SELECT COUNT(*) FROM {enrolments} WHERE user_id = %d', $u->ID ) ) { wp_delete_user( $u->ID ); }
	}
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . lit_t( 'notices' ) . ' WHERE created_at < %d AND mail <> 1', time() - 120 * DAY_IN_SECONDS ) );
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', DB_NAME . $wpdb->prefix . 'lit_tick' ) );
}

/** Queue "a week has opened" and "work closes soon" for everyone they apply to. */
function lit_reminders() {
	foreach ( lit_rows( "SELECT * FROM {courses} WHERE status = 'published'" ) as $c ) {
		$weeks = lit_weeks( $c->id );
		$items = lit_items( $c->id );
		if ( ! $weeks || ! $items ) { continue; }
		foreach ( lit_rows( 'SELECT * FROM {enrolments} WHERE course_id = %d AND completed_at = 0 AND paused_at = 0', $c->id ) as $e ) {
			$todo = null;
			$due  = array();
			foreach ( $weeks as $n => $w ) {
				$st = lit_week_state( $c, $w, $n + 1, $e );
				$new = $st->open && $st->opens && time() >= $st->opens && time() - $st->opens < DAY_IN_SECONDS;
				if ( $st->due ) {
					$slot = lit_path_slot( lit_path( $e->path_id ), lit_path_of( $e )[1], $c->id );
					if ( $new && ! $n && $slot->no > 1 ) { lit_notify( $e->user_id, 'week', 'Week ' . $slot->no . ' is open: ' . $c->title, 'This week is ' . $c->title . '. Try to finish it by ' . lit_date( $st->due - 60 ) . ', because the next one opens after that.', 'learn/' . $c->slug, 'pweek-' . $e->path_id . '-' . $c->id ); }
				} elseif ( $n && $new && ( ! $e->path_id || 'spread' === lit_path( $e->path_id )->pace ) ) {
					lit_notify( $e->user_id, 'week', 'Week ' . ( $n + 1 ) . ' is open: ' . $c->title, 'Week ' . ( $n + 1 ) . ( 'Week ' . ( $n + 1 ) === $w->title ? '' : ', ' . $w->title . ',' ) . ' has just opened.', 'learn/' . $c->slug, 'week-' . $w->id );
				}
				// On a week-by-week path the reminder comes before the end of the course's own week, and again before the path closes.
				$by   = $st->due && time() < $st->due ? $st->due : $st->closes;
				$left = $by - time();
				if ( ! $st->submit || $left > 2 * DAY_IN_SECONDS ) { continue; }
				$todo = null === $todo ? lit_report( $c->id, $e->user_id, $items ) : $todo;
				foreach ( $items as $i ) { if ( (int) $i->week_id === (int) $w->id && in_array( $todo['status'][ $i->id ], array( 'todo', 'started', 'returned' ), true ) && 'lesson' !== $i->type ) { $due[ $by ][] = $i->title; } }
			}
			// One reminder for everything that closes at the same moment.
			foreach ( $due as $closes => $open ) {
				$soft = $e->path_id && $closes < lit_student_end( $c, $e );
				lit_notify( $e->user_id, 'due', ( $soft ? 'Due ' : 'Closing ' ) . lit_date( $closes - 60 ) . ': ' . $c->title, "Still to hand in:\n\n" . implode( "\n", array_slice( $open, 0, 10 ) ) . "\n\n" . ( $soft ? 'This week ends ' : 'Work closes ' ) . lit_close_date( $closes ) . '.', 'learn/' . $c->slug, 'due-' . $c->id . '-' . $closes );
			}
		}
	}
}

/* ---------- Messages from admins and instructors ---------- */

/** Who a person may write to: value => label. */
function lit_audiences( $user_id ) {
	$out = array();
	$all = user_can( $user_id, 'lit_manage' );
	if ( $all ) { $out['all'] = 'Everyone on a course'; $out['staff'] = 'All instructors and admins'; }
	if ( $all ) { foreach ( lit_rows( 'SELECT * FROM {paths} ORDER BY title' ) as $p ) { $out[ 'path-' . $p->id ] = 'Learning path: ' . $p->title; } }
	else { foreach ( lit_rows( 'SELECT * FROM {paths} WHERE FIND_IN_SET(%d, instructor_ids) ORDER BY title', $user_id ) as $p ) { $out[ 'mypath-' . $p->id ] = $p->title . ': my students'; } }
	foreach ( lit_rows( 'SELECT * FROM {courses} ORDER BY starts_at DESC' ) as $c ) {
		$groups = lit_rows( 'SELECT * FROM {groups} WHERE course_id = %d AND path_id = 0 ORDER BY name', $c->id );
		if ( $all ) { $out[ 'course-' . $c->id ] = $c->title; $out[ 'behind-' . $c->id ] = $c->title . ': students with work left to do'; }
		foreach ( $groups as $g ) { if ( $all || (int) $g->instructor_id === (int) $user_id ) { $out[ 'group-' . $g->id ] = $c->title . ': ' . $g->name; } }
	}
	return $out;
}

function lit_send_message( $sender, $audience, $subject, $body ) {
	$who = lit_audiences( $sender );
	if ( ! isset( $who[ $audience ] ) ) { return new WP_Error( 'lit', 'Choose who to write to.' ); }
	$subject = mb_substr( sanitize_text_field( $subject ), 0, 150 );
	$body    = mb_substr( sanitize_textarea_field( $body ), 0, 8000 );
	if ( '' === $subject || '' === $body ) { return new WP_Error( 'lit', 'Write a subject and a message.' ); }
	list( $kind, $id ) = array_pad( explode( '-', $audience ), 2, 0 );
	$id = (int) $id;
	if ( 'all' === $kind ) { $ids = wp_list_pluck( lit_rows( 'SELECT DISTINCT user_id FROM {enrolments} WHERE paused_at = 0' ), 'user_id' ); }
	elseif ( 'staff' === $kind ) { $ids = get_users( array( 'capability' => 'lit_teach', 'fields' => 'ID' ) ); }
	elseif ( 'path' === $kind ) { $ids = wp_list_pluck( lit_rows( 'SELECT user_id FROM {path_members} WHERE path_id = %d AND joined_at > 0', $id ), 'user_id' ); }
	elseif ( 'mypath' === $kind ) { $ids = wp_list_pluck( lit_rows( 'SELECT user_id FROM {path_members} WHERE path_id = %d AND joined_at > 0 AND instructor_id = %d', $id, $sender ), 'user_id' ); }
	elseif ( 'group' === $kind ) { $ids = wp_list_pluck( lit_rows( 'SELECT user_id FROM {enrolments} WHERE group_id = %d AND paused_at = 0', $id ), 'user_id' ); }
	else {
		$ids = wp_list_pluck( lit_rows( 'SELECT user_id FROM {enrolments} WHERE course_id = %d AND paused_at = 0', $id ), 'user_id' );
		if ( 'behind' === $kind ) { $items = lit_items( $id ); $ids = array_filter( $ids, function ( $u ) use ( $id, $items ) { $r = lit_report( $id, $u, $items ); return $r['done'] < $r['total']; } ); }
	}
	if ( ! $ids ) { return new WP_Error( 'lit', 'Nobody is in that group at the moment.' ); }
	$m = lit_insert( 'messages', array( 'sender_id' => $sender, 'audience' => $who[ $audience ], 'subject' => $subject, 'body' => $body, 'people' => count( $ids ), 'created_at' => time() ) );
	foreach ( $ids as $u ) { lit_notify( $u, 'message', $subject, $body . "\n\n" . lit_name( $sender ), 'notices', 'msg-' . $m, $sender ); }
	return count( $ids );
}

function lit_unread() { return (int) lit_val( 'SELECT COUNT(*) FROM {notices} WHERE user_id = %d AND read_at = 0', get_current_user_id() ); }
