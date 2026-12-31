<?php
/** Log in, create an account, ask for a reset link, choose a new password. Needs $mode. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$s    = lit_settings();
$new  = 'register' === $mode && lit_can_signup();
$next = isset( $_REQUEST['next'] ) && is_string( $_REQUEST['next'] ) ? wp_validate_redirect( wp_unslash( $_REQUEST['next'] ), '' ) : ''; // phpcs:ignore
$args = $next ? array( 'next' => $next ) : array();
$q    = function ( $k ) { $v = $_POST[ $k ] ?? ( $_GET[ $k ] ?? '' ); return is_string( $v ) ? sanitize_text_field( wp_unslash( $v ) ) : ''; }; // phpcs:ignore
$who  = 'reset' === $mode ? lit_reset_person( $q( 'u' ), $q( 'k' ) ) : null;
$sent = 'forgot' === $mode && $q( 'sent' ) && ! $GLOBALS['lit_error'];
if ( $new ) { $h = 'Create your account'; $say = 'It is free, and it takes about a minute.' . ( lit_new_accounts_wait() ? ' An admin approves you before you start.' : '' ); }
elseif ( 'forgot' === $mode ) { $h = $sent ? 'Check your email' : 'Forgot your password?'; $say = $sent ? 'If that email has an account, a link to choose a new password is on its way. It works for one hour.' : 'Enter the email you signed up with and we will send you a link to choose a new one.'; }
elseif ( 'reset' === $mode ) { $h = $who ? 'Choose a new password' : 'This link has expired'; $say = $who ? 'For ' . $who->user_email . '. You will be logged out on every device.' : 'Reset links work once, for one hour. Send yourself a new one.'; }
else { $h = 'Log in to start learning'; $say = 'Welcome back to ' . $s['name'] . '. Your lessons are right where you left them.'; }
lit_set( $h, 'account' );
?>
<div class="doors"><div class="door-p"><?php echo lit_pic( $s['door_image'] ? $s['door_image'] : 'photo:together', '(max-width:59.99rem) 1px, 36rem' ); // phpcs:ignore ?></div>
<div class="door panel">
	<h1><?php echo esc_html( $h ); ?></h1>
	<p class="lede"><?php echo esc_html( $say ); ?></p>
	<?php if ( 'register' === $mode && ! $new ) : ?><p class="flash flash-ok">Sign-up is closed at the moment. If you have an account, log in here.</p><?php endif; ?>
	<?php if ( 'login' === $mode && $q( 'done' ) && ! $GLOBALS['lit_error'] ) : ?><p class="flash flash-ok" role="status">Your new password is saved. Log in with it.</p>
	<?php elseif ( 'login' === $mode && ! $GLOBALS['lit_error'] && lit_was_logged_out() ) : ?><p class="flash flash-ok" role="status">You were logged out on this device. This happens when your account logs in somewhere else, or its password changes.</p><?php endif; ?>
	<?php if ( $GLOBALS['lit_error'] ) : ?><p class="flash flash-bad" role="alert" data-problem="<?php echo $new ? 'Your account was not created yet' : ( 'login' === $mode || 'register' === $mode ? 'You are not logged in yet' : 'Not done yet' ); ?>"><?php echo esc_html( $GLOBALS['lit_error'] ); ?></p><?php endif; ?>
	<?php if ( $sent ) : ?>
	<p>Nothing after a few minutes? Look in your spam folder, and check that you used the same email you signed up with.</p>
	<p><a class="btn wide" href="<?php echo esc_url( lit_url( 'login' ) ); ?>">Back to log in</a></p><p class="mid"><a href="<?php echo esc_url( lit_url( 'forgot' ) ); ?>">Try another email</a></p>
	<?php elseif ( 'reset' === $mode && ! $who ) : ?>
	<p><a class="btn wide" href="<?php echo esc_url( lit_url( 'forgot' ) ); ?>">Send a new link</a></p>
	<?php else : ?>
	<form method="post" class="stack">
		<?php echo lit_nonce( $new ? 'register' : ( in_array( $mode, array( 'forgot', 'reset' ), true ) ? $mode : 'login' ) ); // phpcs:ignore ?>
		<?php if ( $new ) : ?>
		<input type="hidden" name="next" value="<?php echo esc_attr( $next ); ?>">
		<label>Full name<input name="name" required autocomplete="name" placeholder="Enter your full name" value="<?php echo esc_attr( lit_in( 'name' ) ); ?>"></label>
		<label>Email<input type="email" name="email" required autocomplete="email" placeholder="Enter your email address" value="<?php echo esc_attr( lit_in( 'email' ) ); ?>"><?php $er = $s['email_rule']; if ( 'any' !== $er ) : ?><small><?php echo 'gmail' === $er ? 'Use your Gmail address.' : 'Use Gmail, or an address from your church or workplace.'; ?></small><?php endif; ?></label>
		<label>Password<input type="password" name="pass" required minlength="8" autocomplete="new-password" placeholder="Create a password"><small>At least 8 characters.</small></label>
		<label class="gone" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
		<button class="btn wide">Create account</button>
		<p class="mid">Already have an account? <a href="<?php echo esc_url( lit_url( 'login', $args ) ); ?>">Log in</a></p>
		<?php elseif ( 'forgot' === $mode ) : ?>
		<label>Email<input name="who" required inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Enter your email address" value="<?php echo esc_attr( lit_in( 'who' ) ); ?>"></label>
		<button class="btn wide">Send reset link</button>
		<p class="mid"><a href="<?php echo esc_url( lit_url( 'login' ) ); ?>">Back to log in</a></p>
		<?php elseif ( 'reset' === $mode ) : ?>
		<input type="hidden" name="u" value="<?php echo (int) $who->ID; ?>"><input type="hidden" name="k" value="<?php echo esc_attr( $q( 'k' ) ); ?>">
		<label>New password<input type="password" name="pass" required minlength="8" autocomplete="new-password" placeholder="Enter your new password"><small>At least 8 characters.</small></label>
		<button class="btn wide">Save new password</button>
		<?php else : ?>
		<input type="hidden" name="next" value="<?php echo esc_attr( $next ); ?>">
		<label>Email<input name="who" required inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Enter your email address" value="<?php echo esc_attr( lit_in( 'who' ) ); ?>"></label>
		<label>Password<input type="password" name="pass" required autocomplete="current-password" placeholder="Enter your password"></label>
		<div class="between"><label class="tick"><input type="checkbox" name="remember" value="1" checked> Keep me logged in</label><a href="<?php echo esc_url( lit_url( 'forgot' ) ); ?>">Forgot your password?</a></div>
		<button class="btn wide">Log in</button>
		<?php if ( lit_can_signup() ) : ?><p class="mid">New here? <a href="<?php echo esc_url( lit_url( 'register', $args ) ); ?>">Create an account</a></p><?php endif; ?>
		<?php endif; ?>
	</form>
	<?php endif; ?>
</div></div>
