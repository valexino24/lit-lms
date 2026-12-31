<?php
/** The one page this plugin adds to the WordPress dashboard: first-time setup. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_menu_page( 'LIT', 'LIT', 'manage_options', 'lit-setup', 'lit_setup_page', 'dashicons-welcome-learn-more', 3 );
} );

add_action( 'admin_init', function () {
	if ( get_transient( 'lit_just_activated' ) && current_user_can( 'manage_options' ) && ! wp_doing_ajax() && ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore
		delete_transient( 'lit_just_activated' );
		wp_safe_redirect( admin_url( 'admin.php?page=lit-setup' ) );
		exit;
	}
} );

add_action( 'admin_post_lit_repo', function () {
	if ( ! current_user_can( 'update_plugins' ) ) { wp_die( 'Not allowed.' ); }
	check_admin_referer( 'lit_repo' );
	$r = trim( (string) wp_unslash( $_POST['repo'] ?? '' ) ); // phpcs:ignore
	$r = trim( preg_replace( '~^https?://github\.com/|\.git$~i', '', $r ), '/' );
	update_option( 'lit_update_repo', $r );
	delete_transient( 'lit_latest' );
	delete_transient( 'lit_update_wait' );
	$l = '' === $r ? null : lit_latest( true );
	wp_safe_redirect( admin_url( 'admin.php?page=lit-setup&source=' . ( '' === $r ? 'off' : ( is_wp_error( $l ) ? 'bad' : 'ok' ) ) ) );
	exit;
} );

add_action( 'admin_post_lit_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.' ); }
	check_admin_referer( 'lit_setup' );
	$s = lit_settings();
	$s['home'] = empty( $_POST['home'] ) ? 0 : 1;
	update_option( 'lit_settings', $s );
	if ( ! empty( $_POST['lagos'] ) ) { update_option( 'timezone_string', 'Africa/Lagos' ); }
	if ( ! empty( $_POST['demo'] ) ) { lit_demo_load(); }
	update_option( 'lit_setup_done', 1 );
	wp_safe_redirect( lit_url( ! empty( $_POST['demo'] ) ? 'manage/settings' : 'manage' ) . ( ! empty( $_POST['demo'] ) ? '#demo' : '' ) );
	exit;
} );

function lit_setup_page() {
	$tz = wp_timezone_string();
	?>
	<div class="wrap" style="max-width:640px">
		<h1><?php echo esc_html( lit_settings( 'name' ) ); ?></h1>
		<?php if ( get_option( 'lit_setup_done' ) ) : ?>
		<p style="font-size:15px">Everything is run from the platform itself, not from this dashboard.</p>
		<p><a class="button button-primary button-hero" href="<?php echo esc_url( lit_url( 'manage' ) ); ?>">Open the admin area</a> <a class="button button-hero" href="<?php echo esc_url( lit_home_url() ); ?>">See the home page</a></p>
		<h2>Updates without uploading</h2>
		<p style="font-size:14px">Wording, pages, colours and courses are changed from the platform or from Claude, and never need this. This is only for new features. Put the plugin's code in a public GitHub repository, enter it here, and the site installs each new version by itself within the hour.</p>
		<?php $src = $_GET['source'] ?? ''; if ( 'bad' === $src ) : // phpcs:ignore ?><div class="notice notice-error inline"><p><?php echo esc_html( is_wp_error( lit_latest() ) ? lit_latest()->get_error_message() : 'Saved.' ); ?></p></div><?php elseif ( 'ok' === $src ) : ?><div class="notice notice-success inline"><p>Connected. This site now updates itself.</p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="lit_repo"><?php wp_nonce_field( 'lit_repo' ); ?>
			<p><label for="lit-repo">GitHub repository</label><br><input id="lit-repo" name="repo" class="regular-text" placeholder="your-name/lit-lms" value="<?php echo esc_attr( get_option( 'lit_update_repo', '' ) ); ?>"> <button class="button">Save</button></p>
			<p><small>Whoever can change that repository can change the code on this website, so protect the GitHub account with two-step login. Leave this empty to update by hand.</small></p></form>
		<?php else : ?>
		<p style="font-size:15px">Three choices and you are ready. You can change all of them later.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="font-size:15px">
			<input type="hidden" name="action" value="lit_setup"><?php wp_nonce_field( 'lit_setup' ); ?>
			<p><label><input type="checkbox" name="home" value="1"> Use the LIT landing page as this website's home page</label><br><small>If this website already has a home page, leave this off. You will find LIT at <?php echo esc_html( lit_url() ); ?></small></p>
			<?php if ( 'Africa/Lagos' !== $tz ) : ?><p><label><input type="checkbox" name="lagos" value="1" checked> Set the website clock to Lagos time (it is now <?php echo esc_html( $tz ); ?>)</label><br><small>Weeks open and close by this clock.</small></p><?php endif; ?>
			<p><small>New students can sign up, but cannot learn until you or an instructor approve them. You can change this in Settings.</small></p>
			<p><label><input type="checkbox" name="demo" value="1" checked> Load two demo courses and demo accounts</label><br><small>One button removes them again.</small></p>
			<p><button class="button button-primary button-hero">Finish setup</button></p>
		</form>
		<?php endif; ?>
	</div>
	<?php
}
