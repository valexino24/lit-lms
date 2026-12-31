<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Profile' );
$u    = wp_get_current_user();
$mine = lit_rows( 'SELECT e.*, c.title, c.slug FROM {enrolments} e JOIN {courses} c ON c.id = e.course_id WHERE e.user_id = %d ORDER BY e.enrolled_at DESC', $u->ID );
$note = lit_rows( 'SELECT n.*, i.title, c.slug FROM {notes} n JOIN {items} i ON i.id = n.item_id JOIN {courses} c ON c.id = n.course_id WHERE n.user_id = %d ORDER BY n.updated_at DESC LIMIT 100', $u->ID );
?>
<div class="wrap narrow"><?php echo lit_goback( lit_landing_for() ); // phpcs:ignore ?><h1><?php echo esc_html( $u->display_name ); ?></h1><p class="lede"><?php echo esc_html( $u->user_email ); ?></p>
	<?php if ( isset( $_GET['changed'] ) ) : // phpcs:ignore ?><p class="flash flash-ok">Password changed. You have been logged out everywhere else.</p><?php endif; ?>
	<?php if ( $mine ) : ?><h2>My record</h2><ul class="items list"><?php foreach ( $mine as $e ) : $r = lit_report( $e->course_id, $u->ID ); ?>
		<li><div><span class="what"><b><?php echo esc_html( $e->title ); ?></b><small><?php echo esc_html( $r['done'] . ' of ' . $r['total'] . ' done' . ( null !== $r['average'] ? ', average score ' . lit_score( $r['average'] ) : '' ) ); ?></small></span><?php if ( $e->cert_code ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'certificate/' . $e->cert_code ) ); ?>">Certificate</a><?php elseif ( $e->completed_at ) : ?><span class="tag tag-done">Finished</span><?php endif; ?></div></li>
	<?php endforeach; ?></ul><?php endif; ?>
	<?php $done = lit_rows( "SELECT m.*, p.title FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.user_id = %d AND m.cert_code <> ''", $u->ID ); if ( $done ) : ?><h2>My certificates</h2><ul class="items list"><?php foreach ( $done as $m ) : ?><li><div><span class="what"><b><?php echo esc_html( $m->title ); ?></b><small><?php echo esc_html( wp_date( 'j F Y', (int) $m->completed_at ) ); ?></small></span><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'certificate/' . $m->cert_code ) ); ?>">Certificate</a></div></li><?php endforeach; ?></ul><?php endif; ?>
	<?php if ( $note ) : ?><h2>My notes</h2><ul class="items list"><?php foreach ( $note as $n ) : ?><li><a href="<?php echo esc_url( lit_url( 'learn/' . $n->slug . '/' . $n->item_id ) ); ?>#notes"><span class="what"><b><?php echo esc_html( $n->title ); ?></b><small><?php echo esc_html( wp_trim_words( $n->body, 24 ) ); ?></small></span></a></li><?php endforeach; ?></ul><?php endif; ?>
	<h2>Details</h2>
	<form method="post" class="stack panel pad"><?php echo lit_nonce( 'profile' ); // phpcs:ignore ?><label>Full name<input name="name" required maxlength="80" value="<?php echo esc_attr( $u->display_name ); ?>"><small>This is the name on your certificates.</small></label><label class="tick"><input type="checkbox" name="mail" value="1"<?php checked( ! get_user_meta( $u->ID, 'lit_mail_off', true ) ); ?>> Email me reminders and messages</label><div><button class="btn">Save</button></div></form>
	<h2>Password</h2>
	<form method="post" class="stack panel pad"><?php echo lit_nonce( 'change_password' ); // phpcs:ignore ?><label>Current password<input type="password" name="old" required autocomplete="current-password"></label><label>New password<input type="password" name="pass" required minlength="8" autocomplete="new-password"></label><div><button class="btn">Change password</button></div></form>
</div>
