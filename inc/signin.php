<?php
/** Finding someone's account from what they type, resetting a password on our own pages, and how many devices may be logged in. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The account for an email or user name. Forgives capitals, stray and hidden spaces, and dots in a Gmail address. */
function lit_find_person( $who ) {
	$who = trim( (string) preg_replace( '/[\s\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}]+/u', ' ', (string) $who ) );
	if ( '' === $who ) { return false; }
	$u = get_user_by( 'login', $who );
	if ( $u || false === strpos( $who, '@' ) ) { return $u; }
	$who = strtolower( str_replace( ' ', '', $who ) );
	$u   = get_user_by( 'email', $who );
	if ( $u ) { return $u; }
	$key = lit_email_key( $who );
	if ( ! preg_match( '/@gmail\.com$/', $key ) ) { return false; }
	// The same Gmail inbox, saved with other dots. Used only when exactly one account has it.
	$ids = array();
	foreach ( get_users( array( 'search' => '*mail.com', 'search_columns' => array( 'user_email' ), 'fields' => array( 'ID', 'user_email' ), 'number' => 5000 ) ) as $x ) { if ( lit_email_key( $x->user_email ) === $key ) { $ids[] = (int) $x->ID; } }
	return 1 === count( $ids ) ? get_userdata( $ids[0] ) : false;
}

/* ---------- Forgotten passwords ---------- */

add_filter( 'lostpassword_url', function () { return lit_url( 'forgot' ); }, 20 );
add_action( 'login_form_lostpassword', function () { if ( 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_safe_redirect( lit_url( 'forgot' ) ); exit; } } );
add_action( 'login_form_retrievepassword', function () { if ( 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_safe_redirect( lit_url( 'forgot' ) ); exit; } } );
add_filter( 'password_reset_expiration', function () { return HOUR_IN_SECONDS; } );

function lit_do_forgot() {
	$who = trim( (string) lit_in( 'who' ) );
	if ( '' === $who ) { $GLOBALS['lit_error'] = 'Enter the email you signed up with.'; return; }
	if ( lit_too_many( 'forgot|' . strtolower( $who ), 5, 15 ) || lit_too_many( 'forgot-any', 60, 15 ) ) { $GLOBALS['lit_error'] = 'You have asked a few times already. Check your email, or try again in 15 minutes.'; return; }
	$u = lit_find_person( $who );
	if ( $u && ! lit_is_off( $u->ID ) ) {
		$k = get_password_reset_key( $u );
		if ( ! is_wp_error( $k ) && ! lit_mail_now( $u, 'Reset your ' . lit_settings( 'short' ) . ' password', "You asked to reset your password. Press the button to choose a new one. The link works for one hour, and only once.\n\nIf you did not ask for this, ignore this email. Your password stays the same.", lit_url( 'reset', array( 'u' => $u->ID, 'k' => $k ) ), 0, false, 'Choose a new password' ) ) {
			$GLOBALS['lit_error'] = 'The email could not be sent. Please try again in a few minutes.';
			return;
		}
	}
	// The same answer either way, so nobody can use this page to find out who has an account.
	lit_go( lit_url( 'forgot', array( 'sent' => 1 ) ) );
}

/** The person a reset link belongs to, or null when it is old, used or wrong. */
function lit_reset_person( $id, $key ) {
	$u = get_userdata( (int) $id );
	if ( ! $u || ! is_string( $key ) || '' === $key || lit_is_off( $u->ID ) || lit_too_many( 'reset-link', 60, 15, false ) ) { return null; }
	$r = check_password_reset_key( $key, $u->user_login );
	if ( is_wp_error( $r ) ) { lit_too_many( 'reset-link', 60, 15 ); return null; }
	return $r;
}

function lit_do_reset() {
	$u = lit_reset_person( lit_in( 'u' ), (string) lit_in( 'k' ) );
	if ( ! $u ) { return; } // The page says the link has expired.
	$pass = (string) lit_in( 'pass' );
	$bad  = lit_password_problem( $pass, $u->user_email, $u->display_name );
	if ( $bad ) { $GLOBALS['lit_error'] = $bad; return; }
	reset_password( $u, $pass );
	WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
	lit_clear_tries( $u->user_login );
	lit_go( lit_url( 'login', array( 'done' => 1 ) ) );
}

/* ---------- One device at a time ---------- */

/** Students and instructors: one. Admins: three. 0 for people who are not part of the programme. */
function lit_device_limit( $id ) {
	$n = user_can( $id, 'lit_manage' ) || user_can( $id, 'manage_options' ) ? 3 : ( user_can( $id, 'lit_learn' ) || user_can( $id, 'lit_teach' ) ? 1 : 0 );
	return (int) apply_filters( 'lit_device_limit', $n, $id );
}

/** After each login, end the oldest ones over the limit. The new login always stays. */
add_action( 'set_logged_in_cookie', function ( $cookie, $expire, $expiration, $id, $scheme, $token = '' ) {
	$max = lit_device_limit( $id );
	if ( ! $max || ! $token ) { return; }
	$all = get_user_meta( $id, 'session_tokens', true );
	if ( ! is_array( $all ) ) { return; }
	$mine = hash( 'sha256', $token );
	$old  = array_filter( $all, function ( $s ) { return is_array( $s ) && ( $s['expiration'] ?? 0 ) > time(); } );
	uasort( $old, function ( $a, $b ) { return ( $b['login'] ?? 0 ) <=> ( $a['login'] ?? 0 ); } );
	$keep = isset( $old[ $mine ] ) ? array( $mine => $old[ $mine ] ) : array();
	unset( $old[ $mine ] );
	$keep += array_slice( $old, 0, max( 0, $max - count( $keep ) ), true );
	if ( count( $keep ) !== count( $all ) ) { update_user_meta( $id, 'session_tokens', $keep ); }
}, 10, 6 );

/** True when this browser still holds a login that no longer works. */
function lit_was_logged_out() {
	if ( is_user_logged_in() || empty( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) { return false; }
	$c = wp_parse_auth_cookie( '', 'logged_in' );
	return $c && (int) $c['expiration'] > time();
}

/* ---------- Suspending an account ---------- */

function lit_suspend_button( $id ) {
	if ( ! current_user_can( 'lit_manage' ) || get_current_user_id() === (int) $id || ! lit_can_edit_person( $id ) ) { return ''; }
	return lit_button( 'switch', array( 'user_id' => $id ), lit_is_off( $id ) ? 'Restore account' : 'Suspend account', 'btn btn-line', lit_is_off( $id ) ? '' : 'This logs ' . lit_name( $id ) . ' out now and they cannot log in until you restore the account. Nothing is deleted.' );
}
