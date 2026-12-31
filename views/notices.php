<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Notifications' );
$uid  = get_current_user_id();
$rows = lit_rows( 'SELECT * FROM {notices} WHERE user_id = %d ORDER BY id DESC LIMIT 60', $uid );
$GLOBALS['wpdb']->query( $GLOBALS['wpdb']->prepare( 'UPDATE ' . lit_t( 'notices' ) . ' SET read_at = %d WHERE user_id = %d AND read_at = 0', time(), $uid ) );
?>
<div class="wrap narrow"><?php echo lit_goback( lit_landing_for() ); // phpcs:ignore ?><h1>Notifications</h1>
	<?php if ( ! $rows ) : ?><?php echo lit_empty( 'notices', 'You are all caught up', 'Reminders, marks and messages will appear here, and in your email.', array( 'Go to my page' => lit_landing_for() ) ); // phpcs:ignore ?><?php endif; ?>
	<div class="shelf"><?php foreach ( $rows as $n ) : ?>
		<article class="panel pad notice<?php echo $n->read_at ? '' : ' new'; ?>"><h3><?php echo esc_html( $n->subject ); ?></h3><p><?php echo nl2br( esc_html( $n->body ) ); ?></p><p class="meta"><?php echo esc_html( human_time_diff( $n->created_at ) ); ?> ago<?php if ( $n->url && 'notices' !== $n->url ) : ?><span><a href="<?php echo esc_url( lit_url( $n->url ) ); ?>">Open</a></span><?php endif; ?></p></article>
	<?php endforeach; ?></div>
</div>
