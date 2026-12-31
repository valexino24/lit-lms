<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$new  = 'register' === $mode && lit_can_signup();
$next = isset( $_REQUEST['next'] ) && is_string( $_REQUEST['next'] ) ? wp_validate_redirect( wp_unslash( $_REQUEST['next'] ), '' ) : ''; // phpcs:ignore
$args = $next ? array( 'next' => $next ) : array();
lit_set( $new ? 'Create your account' : 'Log in', 'account' );
?>
<div class="door panel">
	<h1><?php echo $new ? 'Create your account' : 'Log in'; ?></h1>
	<?php if ( $new && lit_new_accounts_wait() ) : ?><p class="lede"><?php echo 'manual' === lit_settings( 'access' ) ? 'After you sign up, an admin or instructor adds you to your course.' : 'An admin or instructor approves new accounts before you can start learning.'; ?></p><?php endif; ?>
	<?php if ( 'register' === $mode && ! $new ) : ?><p class="lede">Accounts are made by an admin. If you have your login, use it here.</p><?php endif; ?>
	<?php if ( $GLOBALS['lit_error'] ) : ?><p class="flash flash-bad" role="alert" data-problem="<?php echo $new ? 'Your account was not created yet' : 'You are not logged in yet'; ?>"><?php echo esc_html( $GLOBALS['lit_error'] ); ?></p><?php endif; ?>
	<form method="post" class="stack">
		<?php echo lit_nonce( $new ? 'register' : 'login' ); // phpcs:ignore ?>
		<input type="hidden" name="next" value="<?php echo esc_attr( $next ); ?>">
		<?php if ( $new ) : ?>
		<label>Full name<input name="name" required autocomplete="name" value="<?php echo esc_attr( lit_in( 'name' ) ); ?>"></label>
		<label>Email<input type="email" name="email" required autocomplete="email" value="<?php echo esc_attr( lit_in( 'email' ) ); ?>"><?php $er = lit_settings( 'email_rule' ); if ( 'any' !== $er ) : ?><small><?php echo 'gmail' === $er ? 'Use your Gmail address.' : 'Use Gmail, or an address from your church or workplace.'; ?></small><?php endif; ?></label>
		<label>Password<input type="password" name="pass" required minlength="8" autocomplete="new-password"><small>At least 8 characters.</small></label>
		<label class="gone" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
		<button class="btn wide">Create account</button>
		<p class="mid">Already have an account? <a href="<?php echo esc_url( lit_url( 'login', $args ) ); ?>">Log in</a></p>
		<?php else : ?>
		<label>Email<input name="who" required autocomplete="username" autocapitalize="none" value="<?php echo esc_attr( lit_in( 'who' ) ); ?>"></label>
		<label>Password<input type="password" name="pass" required autocomplete="current-password"></label>
		<label class="tick"><input type="checkbox" name="remember" value="1" checked> Keep me logged in</label>
		<button class="btn wide">Log in</button>
		<p class="mid"><a href="<?php echo esc_url( wp_lostpassword_url( lit_url( 'login' ) ) ); ?>">Forgot your password?</a></p>
		<?php if ( lit_can_signup() ) : ?><p class="mid">New here? <a href="<?php echo esc_url( lit_url( 'register', $args ) ); ?>">Create an account</a></p><?php endif; ?>
		<?php endif; ?>
	</form>
</div>
