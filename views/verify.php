<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Confirm your email', 'account' ); $f = lit_take_flash(); ?>
<div class="door panel">
	<h1>Confirm your email</h1>
	<p class="lede">We sent a six-digit code to <b><?php echo esc_html( wp_get_current_user()->user_email ); ?></b>. It can take a minute. Check your spam folder too.</p>
	<?php if ( $f ) : ?><p class="flash flash-<?php echo esc_attr( $f[1] ); ?>" role="alert"><?php echo esc_html( $f[0] ); ?></p><?php endif; ?>
	<form method="post" class="stack"><?php echo lit_nonce( 'verify' ); // phpcs:ignore ?>
		<label>Code<input name="code" class="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="8"></label>
		<button class="btn wide">Confirm email</button>
	</form>
	<div class="mid"><?php echo lit_button( 'resend_code', array(), 'Send a new code', 'btn-link' ); // phpcs:ignore ?></div>
</div>
