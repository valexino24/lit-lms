<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Settings' );
$s    = lit_settings();
$mcp  = get_option( 'lit_mcp' );
$show = get_transient( 'lit_mcp_show_' . get_current_user_id() );
if ( $show ) { delete_transient( 'lit_mcp_show_' . get_current_user_id() ); }
$demo = get_option( 'lit_demo' );
?>
<div class="wrap narrow">
	<h1>Settings</h1>
	<form method="post" enctype="multipart/form-data" class="stack"><?php echo lit_nonce( 'save_settings' ); // phpcs:ignore ?>
		<h2>How students join</h2>
		<fieldset class="choice"><legend class="sr">How students join</legend>
		<?php foreach ( array( 'open' => array( 'Students enroll themselves', 'Anyone can create an account, choose any course or learning path, and start straight away.' ), 'approval' => array( 'Students ask, you approve', 'Anyone can create an account and choose. They cannot learn until an admin or instructor approves them.' ), 'manual' => array( 'You add students yourself', 'Anyone can create an account, but there is no Enroll button. An admin or instructor puts them on a course or learning path.' ), 'private' => array( 'No sign-up', 'Admins make every login under People. Students with a login still ask for other courses.' ) ) as $k => $t ) : ?>
		<label class="tick"><input type="radio" name="access" value="<?php echo esc_attr( $k ); ?>"<?php checked( $s['access'], $k ); ?>> <span><b><?php echo esc_html( $t[0] ); ?></b><small><?php echo esc_html( $t[1] ); ?></small></span></label>
		<?php endforeach; ?></fieldset>
		<p><small>A learning path can have its own rule, on its page under Paths.</small></p>
		<h2>Which emails can sign up</h2>
		<label>Allowed emails<select name="email_rule"><option value="gmail_work"<?php selected( $s['email_rule'], 'gmail_work' ); ?>>Gmail, church and work emails</option><option value="gmail"<?php selected( $s['email_rule'], 'gmail' ); ?>>Gmail only</option><option value="any"<?php selected( $s['email_rule'], 'any' ); ?>>Any real email</option></select><small>Temporary, throwaway addresses are blocked whichever you choose. Logins you make yourself under People are not limited.</small></label>
		<label class="tick"><input type="checkbox" name="verify" value="1"<?php checked( $s['verify'] ); ?>> New people must confirm their email with a code</label>
		<h2>Home page and name</h2>
		<label class="tick"><input type="checkbox" name="home" value="1"<?php checked( $s['home'] ); ?>> <span>Use this as the home page of <?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></span></label>
		<p><small>To change what the pages say, go to <a href="<?php echo esc_url( lit_url( 'manage/pages' ) ); ?>">Website</a>.</small></p>
		<div class="shorts"><label>Programme name<input name="name" value="<?php echo esc_attr( $s['name'] ); ?>"></label><label>Short name<input name="short" maxlength="12" value="<?php echo esc_attr( $s['short'] ); ?>"></label></div>
		<div class="shorts"><label>Contact email<input type="email" name="email" value="<?php echo esc_attr( $s['email'] ); ?>"></label><label>Contact phone<input name="phone" value="<?php echo esc_attr( $s['phone'] ); ?>"></label></div>
		<h2>Look</h2>
		<label>Main colour<input type="color" name="primary" value="<?php echo esc_attr( $s['primary'] ); ?>"><small>Choose one dark enough for white text.</small></label>
		<label>Logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><small>Replaces the built-in LIT logo. It sits on white.</small></label>
		<?php if ( $s['logo'] ) : ?><div class="thumb"><img src="<?php echo esc_url( $s['logo'] ); ?>" alt=""><label class="tick"><input type="checkbox" name="clear_logo" value="1"> Remove</label></div><?php endif; ?>
		<label class="short">Emails sent every five minutes<input type="number" name="mail_rate" min="1" max="100" value="<?php echo (int) $s['mail_rate']; ?>"><small>Hosts limit emails each hour. 10 here means up to 120 an hour.</small></label>
		<h2 id="certificates">Certificates</h2>
		<p><small>Students receive one when they finish every course in a learning path.</small></p>
		<div class="shorts"><label>Signed by<input name="signer" value="<?php echo esc_attr( $s['signer'] ); ?>"></label><label>Their title<input name="signer_role" value="<?php echo esc_attr( $s['signer_role'] ); ?>"></label></div>
		<label>Signature<input type="file" name="signature" accept="image/png,image/jpeg,image/webp"><small>A photo or scan of the signature on white paper, or a PNG with no background. Until you add one, certificates leave a space to sign by hand.</small></label>
		<?php if ( $s['signature'] ) : ?><div class="thumb"><img src="<?php echo esc_url( $s['signature'] ); ?>" alt=""><label class="tick"><input type="checkbox" name="clear_signature" value="1"> Remove</label></div><?php endif; ?>
		<label>Ministry logo<input type="file" name="partner_logo" accept="image/png,image/jpeg,image/webp"><small>Shown beside the LIT logo. Add the original file for the sharpest print.</small></label>
		<div class="thumb"><img src="<?php echo esc_url( $s['partner_logo'] ? $s['partner_logo'] : LIT_URL . 'assets/spiritbreed.webp' ); ?>" alt=""><?php if ( $s['partner_logo'] ) : ?><label class="tick"><input type="checkbox" name="clear_partner_logo" value="1"> Go back to the built-in one</label><?php endif; ?></div>
		<div class="savebar"><button class="btn">Save settings</button></div>
	</form>

	<h2 id="email">Sending email</h2>
	<p>Codes, reminders and messages need your website to be able to send email. Press this to check.</p>
	<?php echo lit_button( 'test_mail', array(), 'Send me a test email', 'btn btn-line' ); // phpcs:ignore ?>
	<p><small>If nothing arrives, install the free plugin <b>WP Mail SMTP</b> and connect a Gmail account. LIT then sends through it.</small></p>

	<h2 id="claude">Manage with Claude</h2>
	<?php if ( $show ) : ?>
		<p class="flag">Copy this address now. It is shown once. Anyone who has it can change your courses and see student names and scores, so treat it like a password.</p>
		<div class="copy"><textarea readonly rows="3"><?php echo esc_textarea( rest_url( 'lit/v1/claude/' . $show ) ); ?></textarea><button type="button" class="btn btn-line" data-copy>Copy</button></div>
		<p>In Claude, add a custom connector, name it <?php echo esc_html( $s['short'] ); ?> and paste this as its address. No sign-in details are needed.</p>
	<?php elseif ( $mcp ) : ?>
		<p>Connected address made on <?php echo esc_html( lit_date( $mcp['made'] ) ); ?>. <?php echo $mcp['used'] ? 'Last used ' . esc_html( human_time_diff( $mcp['used'] ) ) . ' ago.' : 'Not used yet.'; ?></p>
	<?php else : ?><p>Connect a Claude account and you can ask it to change any page, menu, colour or wording, write courses, open or lock a week, approve students, send messages and tell you who is falling behind. Every change can be undone. The website works the same without it.</p><?php endif; ?>
	<div class="acts"><?php echo lit_button( 'mcp_new', array(), $mcp ? 'Make a new address' : 'Get a Claude address', 'btn', $mcp ? 'The old address stops working straight away.' : '' ); // phpcs:ignore ?><?php if ( $mcp ) { echo lit_button( 'mcp_off', array(), 'Disconnect Claude', 'btn btn-line' ); } // phpcs:ignore ?></div>
	<p><small>Handing over to someone else? Make a new address and give it to them. The old Claude account loses access at once.</small></p>

	<h2 id="demo">Demo</h2>
	<?php if ( $demo ) : ?>
		<p>Two demo courses are loaded. Log in with these in a private window to see each side.</p>
		<table class="plain"><thead><tr><th>Who</th><th>Email</th><th>Password</th></tr></thead><tbody><?php foreach ( $demo['logins'] as $l ) : ?><tr><td><?php echo esc_html( $l[0] ); ?></td><td><?php echo esc_html( $l[1] ); ?></td><td><code><?php echo esc_html( $l[2] ); ?></code></td></tr><?php endforeach; ?></tbody></table>
		<div class="line"><?php echo lit_button( 'demo_remove', array(), 'Remove the demo', 'btn btn-line', 'This deletes the two demo courses, the demo accounts and everything they did.' ); // phpcs:ignore ?></div>
	<?php else : ?>
		<p>Loads two sample courses, an instructor and some students, so you can see every screen with something in it. One button removes it all again.</p>
		<div class="line"><?php echo lit_button( 'demo_load', array(), 'Load the demo', 'btn btn-line' ); // phpcs:ignore ?></div>
	<?php endif; ?>
</div>
