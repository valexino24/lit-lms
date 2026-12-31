<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Not available' ); ?>
<div class="wrap narrow"><div class="panel pad note mid"><?php echo lit_art( 'search' ); // phpcs:ignore ?>
	<h1><?php echo esc_html( $message ); ?></h1>
	<p><a class="btn" href="<?php echo esc_url( is_user_logged_in() ? lit_landing_for() : lit_home_url() ); ?>"><?php echo is_user_logged_in() ? 'Go to my page' : 'Go to the home page'; ?></a></p>
</div></div>
