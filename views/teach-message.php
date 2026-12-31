<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Messages' );
$uid  = get_current_user_id();
$who  = lit_audiences( $uid );
$sent = lit_rows( 'SELECT * FROM {messages} WHERE ' . ( current_user_can( 'lit_manage' ) ? '%d > 0' : 'sender_id = %d' ) . ' ORDER BY id DESC LIMIT 30', $uid );
$to   = lit_in( 'to', isset( $_GET['to'] ) && is_string( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '' ); // phpcs:ignore
$wait = (int) lit_val( 'SELECT COUNT(*) FROM {notices} WHERE mail = 1' );
?>
<div class="wrap narrow"><h1>Messages</h1><p class="lede">Write to your students. It reaches them by email and in their notices, and replies come to your email address.</p>
	<?php if ( ! $who ) : ?><?php echo lit_empty( 'messages', 'Nobody to write to yet', 'Once students join a course or learning path, you can write to them from here.', array( 'See students' => 'students' ), true ); // phpcs:ignore ?><?php else : ?>
	<form method="post" class="stack panel pad" data-confirm="Send this message?"><?php echo lit_nonce( 'message' ); // phpcs:ignore ?>
		<label>To<select name="to" required><option value="">Choose</option><?php foreach ( $who as $k => $t ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( $to, $k ); ?>><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select></label>
		<label>Subject<input name="subject" required maxlength="150" value="<?php echo esc_attr( lit_in( 'subject' ) ); ?>"></label>
		<label>Message<textarea name="body" rows="7" required><?php echo esc_textarea( lit_in( 'body' ) ); ?></textarea></label><div><button class="btn">Send message</button></div></form>
	<?php endif; ?>
	<h2>Sent by the system</h2><p>Students are told when they are added to a course or learning path, when a new week opens, two days before work closes if something is missing, when their work is marked, and when they earn a certificate.<?php echo $wait && current_user_can( 'lit_manage' ) ? ' ' . esc_html( lit_plural( $wait, 'email' ) ) . ' waiting to go out.' : ''; ?></p>
	<?php if ( $sent ) : ?><h2>Sent messages</h2><ul class="items list"><?php foreach ( $sent as $m ) : ?><li><div><span class="what"><b><?php echo esc_html( $m->subject ); ?></b><small><?php echo esc_html( $m->audience . ', by ' . lit_name( $m->sender_id ) ); ?></small></span><span class="when"><?php echo esc_html( lit_plural( $m->people, 'person', 'people' ) ); ?><br><?php echo esc_html( lit_date( $m->created_at ) ); ?></span></div></li><?php endforeach; ?></ul><?php endif; ?>
</div>
