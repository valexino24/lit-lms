<?php
/** Security: which emails may sign up, proving an email is real, login limits, switched-off accounts, page headers. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Which emails are allowed ---------- */

function lit_domain_listed( $domain, $file ) {
	static $lists = array();
	if ( ! isset( $lists[ $file ] ) ) { $lists[ $file ] = array_flip( array_filter( explode( "\n", (string) file_get_contents( LIT_DIR . 'data/' . $file . '.txt' ) ) ) ); }
	// Check the domain and each parent, so a.b.mailinator.com is caught too.
	$parts = explode( '.', $domain );
	while ( count( $parts ) >= 2 ) {
		if ( isset( $lists[ $file ][ implode( '.', $parts ) ] ) ) { return true; }
		array_shift( $parts );
	}
	return false;
}

/** Returns '' when this email may sign up, or the reason it may not. */
function lit_email_problem( $email ) {
	$email = strtolower( trim( $email ) );
	if ( ! is_email( $email ) ) { return 'Enter a working email address.'; }
	$rule   = lit_settings( 'email_rule' );
	$domain = substr( strrchr( $email, '@' ), 1 );
	if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) ) { return ''; }
	if ( 'gmail' === $rule ) { return 'Only Gmail addresses can sign up. Use one ending in @gmail.com.'; }
	if ( lit_domain_listed( $domain, 'disposable' ) ) { return 'Temporary email addresses are not accepted. Use your Gmail or work address.'; }
	if ( 'gmail_work' === $rule && lit_domain_listed( $domain, 'personal' ) ) { return 'Use a Gmail address, or one from your church or workplace.'; }
	$real = ! function_exists( 'checkdnsrr' ) || checkdnsrr( $domain . '.', 'MX' ) || checkdnsrr( $domain . '.', 'A' );
	if ( ! apply_filters( 'lit_domain_exists', $real, $domain ) ) { return 'We could not find ' . $domain . '. Check the spelling of your email.'; }
	return '';
}

/** Gmail ignores dots and anything after a plus sign, so those all count as one person. */
function lit_email_key( $email ) {
	list( $name, $domain ) = array_pad( explode( '@', strtolower( trim( $email ) ), 2 ), 2, '' );
	if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) ) { $name = str_replace( '.', '', strtok( $name, '+' ) ); $domain = 'gmail.com'; }
	return $name . '@' . $domain;
}

function lit_email_taken( $email ) {
	if ( email_exists( $email ) ) { return true; }
	return (bool) get_users( array( 'meta_key' => 'lit_email_key', 'meta_value' => lit_email_key( $email ), 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore
}

/* ---------- Proving the email is theirs ---------- */

function lit_unverified( $user_id ) { return (bool) get_user_meta( $user_id, 'lit_code', true ); }

function lit_send_code( $user_id ) {
	$code = (string) random_int( 100000, 999999 );
	update_user_meta( $user_id, 'lit_code', array( 'hash' => wp_hash_password( $code ), 'until' => time() + 30 * MINUTE_IN_SECONDS, 'tries' => 0, 'sent' => time() ) );
	$u = get_userdata( $user_id );
	return lit_mail_now( $u, $code . ' is your ' . lit_settings( 'short' ) . ' code', "Your code is $code\n\nEnter it to finish creating your account. It works for 30 minutes.\n\nIf you did not sign up, ignore this email.", '' );
}

/** Returns '' when the code is right, or what went wrong. */
function lit_check_code( $user_id, $code ) {
	$c = get_user_meta( $user_id, 'lit_code', true );
	if ( ! $c ) { return ''; }
	if ( ! is_array( $c ) || time() > $c['until'] || $c['tries'] >= 5 ) { return 'That code has expired. Send yourself a new one.'; }
	$c['tries']++;
	update_user_meta( $user_id, 'lit_code', $c );
	if ( ! wp_check_password( preg_replace( '/\D/', '', $code ), $c['hash'] ) ) { return 'That code is not right. Check the newest email from us.'; }
	delete_user_meta( $user_id, 'lit_code' );
	return '';
}

/* ---------- Passwords ---------- */

function lit_password_problem( $pass, $email = '', $name = '' ) {
	if ( strlen( $pass ) < 8 ) { return 'Your password needs at least 8 characters.'; }
	if ( strlen( $pass ) > 200 ) { return 'That password is too long.'; }
	$low = strtolower( $pass );
	if ( preg_match( '/^(.)\1+$/', $pass ) || preg_match( '/^(?:pass(?:word)?|qwerty\w*|jesus|welcome|admin|letmein|iloveyou|leadership|training|abc|god(?:isgood)?)[\d!@#.]*$/', $low ) || preg_match( '/^\d{1,10}$/', $pass ) ) { return 'That password is too easy to guess. Try three unrelated words.'; }
	foreach ( array( strstr( $email, '@', true ), $name ) as $x ) { if ( strlen( (string) $x ) > 3 && false !== strpos( $low, strtolower( $x ) ) ) { return 'Do not use your name or email in your password.'; } }
	return '';
}

/* ---------- Logging in ---------- */

/** One name per account, so tries count together whether the email, the user name or another spelling was typed. */
function lit_login_key( $login ) { $u = lit_find_person( $login ); return $u ? 'id' . $u->ID : strtolower( trim( (string) $login ) ); }

/** Slow down password guessing everywhere WordPress accepts one, not only on the LIT page. */
add_filter( 'authenticate', function ( $user, $login ) {
	if ( ! $login ) { return $user; }
	if ( lit_too_many( 'login|' . lit_login_key( $login ), 8, 15, false ) || lit_too_many( 'login-any', 200, 15, false ) || lit_account_tries( $login ) >= 40 ) {
		return new WP_Error( 'lit_slow_down', 'Too many tries. Wait 15 minutes, or reset your password.' );
	}
	return $user;
}, 99, 2 );

add_action( 'wp_login_failed', function ( $login ) {
	lit_too_many( 'login|' . lit_login_key( $login ), 8, 15 );
	lit_too_many( 'login-any', 200, 15 );
	// Counted per account as well, in case someone guesses from many addresses at once.
	set_transient( 'lit_acct_' . md5( lit_login_key( $login ) ), lit_account_tries( $login ) + 1, HOUR_IN_SECONDS );
} );
add_action( 'wp_login', function ( $login ) { lit_clear_tries( $login ); } );

function lit_account_tries( $login ) { return (int) get_transient( 'lit_acct_' . md5( lit_login_key( $login ) ) ); }

/** After a good login or a reset. */
function lit_clear_tries( $login ) {
	delete_transient( 'lit_acct_' . md5( lit_login_key( $login ) ) );
	delete_transient( 'lit_rate_' . md5( 'login|' . lit_login_key( $login ) . '|' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) ); // phpcs:ignore
}

/* ---------- Accounts that are switched off ---------- */

function lit_is_off( $user_id ) { return (bool) get_user_meta( $user_id, 'lit_off', true ); }

add_filter( 'wp_authenticate_user', function ( $user ) {
	return ( $user instanceof WP_User && lit_is_off( $user->ID ) ) ? new WP_Error( 'lit_off', 'This account is suspended. Speak to an admin.' ) : $user;
} );
// Password resets must not let a switched-off person back in.
add_filter( 'allow_password_reset', function ( $ok, $id ) { return lit_is_off( $id ) ? false : $ok; }, 10, 2 );

function lit_switch_account( $user_id, $off ) {
	if ( $off ) {
		update_user_meta( $user_id, 'lit_off', time() );
		WP_Session_Tokens::get_instance( $user_id )->destroy_all();
	} else { delete_user_meta( $user_id, 'lit_off' ); }
}

/* ---------- Page headers ---------- */

function lit_headers() {
	nocache_headers();
	$own = array( "'self'" );
	foreach ( array( LIT_URL, wp_upload_dir()['baseurl'] ) as $u ) { $p = wp_parse_url( $u ); $own[] = ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ); }
	$own = implode( ' ', array_unique( $own ) );
	header( "Content-Security-Policy: default-src 'none'; script-src $own; style-src $own 'unsafe-inline'; font-src $own; img-src $own https: data:; frame-src https://www.youtube-nocookie.com; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'self'; object-src 'none'" );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	if ( is_ssl() ) { header( 'Strict-Transport-Security: max-age=31536000' ); }
}
