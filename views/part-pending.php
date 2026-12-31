<?php
/** People waiting for a yes or no, one line for each thing they asked for. Admins decide. Instructors only see it. Set $only to "path-1" or "course-3" to show one. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$pd_admin = current_user_can( 'lit_manage' );
$pd_only  = $only ?? '';
$pd_rows  = array();
foreach ( lit_waiting_list( get_current_user_id() ) as $w ) {
	if ( $user && (int) $w->user->ID !== $user ) { continue; }
	foreach ( array( 'path' => $w->paths, 'course' => $w->courses ) as $k => $ids ) { foreach ( $ids as $i ) { if ( ! $pd_only || $pd_only === $k . '-' . $i ) { $x = lit_row( 'path' === $k ? 'paths' : 'courses', $i ); if ( $x ) { $pd_rows[] = array( $w, $k . '-' . $i, $x->title ); } } } }
}
if ( $pd_rows ) : ?>
<section class="bweek pend"><header><div><h2>Waiting for approval <span class="tag tag-waiting"><?php echo count( $pd_rows ); ?></span></h2><p><?php echo $pd_admin ? 'They cannot start until you approve them.' : 'An admin will approve or decline them. They appear in your list after that.'; ?></p></div></header>
	<ul class="items"><?php foreach ( $pd_rows as list( $w, $key, $title ) ) : $nm = $w->user->display_name; ?>
	<li class="ask1"><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( $nm, 0, 1 ) ) ); ?></span><span class="what"><b><?php echo esc_html( $nm ); ?></b><small>Asked to enroll in <?php echo esc_html( $title ); ?><br><?php echo esc_html( $w->user->user_email ); ?><?php echo $w->confirmed ? '' : ', email not confirmed'; ?></small></span>
		<?php if ( $pd_admin ) : ?><div class="two"><?php echo lit_button( 'approve', array( 'user_id' => $w->user->ID, 'one' => $key ), 'Approve', 'btn' ) . lit_button( 'decline', array( 'user_id' => $w->user->ID, 'one' => $key ), 'Decline', 'btn btn-line', $nm . ' will be told that their place on ' . $title . ' was not approved. Their account stays, and they can ask again.' ); // phpcs:ignore ?></div>
		<?php else : ?><span class="tag tag-waiting">Pending admin approval</span><?php endif; ?></li>
	<?php endforeach; ?></ul></section>
<?php endif;
