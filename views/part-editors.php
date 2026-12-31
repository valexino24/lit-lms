<?php
/** Switches for who may edit a course or a learning path. Admins only. Needs $kind and $ref. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$people = array_filter( get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) ), function ( $u ) { return ! $u->has_cap( 'lit_manage' ); } );
?>
<section class="bweek" id="editors"><header><div><h2>Edit privilege</h2><p><?php echo 'path' === $kind ? 'On: they can edit this path and every course on it. Off: they can open the lessons but change nothing.' : 'On: they can edit this course. Off: they can open the lessons but change nothing.'; ?></p></div></header>
	<?php if ( ! $people ) : ?><p class="pad">You have no instructors yet. <a href="<?php echo esc_url( lit_url( 'manage/instructors' ) ); ?>">Add one under Instructors</a>.</p><?php endif; ?>
	<ul class="items switches"><?php foreach ( $people as $t ) : $on = lit_has_edit( $kind, $ref->id, $t->ID ); $via = 'course' === $kind ? lit_edit_through( $ref->id, $t->ID ) : null; ?>
		<li><div><span class="what"><b><?php echo esc_html( $t->display_name ); ?></b><?php if ( $via ) : ?><small>Can edit through the path <a href="<?php echo esc_url( lit_url( 'manage/path/' . $via->id ) ); ?>#editors"><?php echo esc_html( $via->title ); ?></a></small><?php endif; ?></span>
		<?php if ( ! $via || $on ) : ?><form method="post"><?php echo lit_nonce( 'set_editor' ); // phpcs:ignore ?><input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>"><input type="hidden" name="ref_id" value="<?php echo (int) $ref->id; ?>"><input type="hidden" name="user_id" value="<?php echo (int) $t->ID; ?>"><input type="hidden" name="on" value="<?php echo $on ? 0 : 1; ?>"><button class="switch" role="switch" aria-checked="<?php echo $on ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $t->display_name ); ?> can edit"><i></i><span><?php echo $on ? 'Can edit' : 'View only'; ?></span></button></form><?php endif; ?></div></li>
	<?php endforeach; ?></ul>
</section>
