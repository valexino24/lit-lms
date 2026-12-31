<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Requests' );
$list    = lit_waiting_list( get_current_user_id() );
$courses = lit_assignable( get_current_user_id() );
$admin   = current_user_can( 'lit_manage' );
$paths   = lit_assignable_paths( get_current_user_id() );
?>
<div class="wrap">
	<h1>Requests</h1>
	<p class="lede"><?php echo $list ? 'Tick what to give each person, then approve. They can start learning straight away.' : 'New sign-ups and course requests appear here for you to approve.'; ?></p>
	<?php if ( $list && ! $courses && ! $paths ) : ?><p class="flag"><?php echo $admin ? 'Publish a course first, so you have somewhere to put people.' : 'You do not have a group on a published course yet, so an admin needs to handle these.'; ?></p><?php endif; ?>
	<?php if ( ! $list ) { echo lit_empty( 'requests', 'Nobody is waiting', 'When someone signs up or asks for a course, you will see their name here and can approve them in one step.', array( 'See students' => 'students' ) ); } // phpcs:ignore ?>
	<div class="shelf">
	<?php foreach ( $list as $w ) : ?>
		<div class="ask panel">
			<div class="who"><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( $w->user->display_name, 0, 1 ) ) ); ?></span><span class="what"><b><?php echo esc_html( $w->user->display_name ); ?></b><small><?php echo esc_html( $w->user->user_email ); ?></small><small><?php echo $w->new ? 'New account, ' . esc_html( human_time_diff( strtotime( $w->user->user_registered . ' UTC' ) ) ) . ' ago' : 'Already a student'; ?></small><?php echo $w->confirmed ? '' : '<small><span class="tag tag-waiting">Email not confirmed</span></small>'; ?></span></div>
			<form method="post"><?php echo lit_nonce( 'approve' ); // phpcs:ignore ?><input type="hidden" name="user_id" value="<?php echo (int) $w->user->ID; ?>">
				<fieldset><legend class="sr">Courses for <?php echo esc_html( $w->user->display_name ); ?></legend>
				<?php foreach ( $paths as $p ) : $has = in_array( (int) $p->id, $w->paths, true ); ?>
				<label class="tick"><input type="checkbox" name="paths[]" value="<?php echo (int) $p->id; ?>"<?php checked( $has ); ?>> <span><?php echo esc_html( $p->title ); ?> <small>learning path<?php echo $has ? ', asked for this' : ''; ?></small></span></label>
				<?php endforeach; ?>
				<?php foreach ( $courses as $c ) : if ( 'ended' === lit_course_state( $c ) && 'cohort' === $c->schedule ) { continue; } $has = in_array( (int) $c->id, $w->courses, true ); ?>
				<label class="tick"><input type="checkbox" name="courses[]" value="<?php echo (int) $c->id; ?>"<?php checked( $has ); ?>> <span><?php echo esc_html( $c->title ); ?><?php echo $has ? ' <small>asked for this</small>' : ''; ?></span></label>
				<?php endforeach; ?></fieldset>
				<button class="btn">Approve</button>
			</form>
			<?php echo lit_button( 'decline', array( 'user_id' => $w->user->ID ), 'Decline', 'btn-link', $w->new && $admin ? 'This deletes the account ' . $w->user->display_name . ' just made. They can sign up again.' : 'Decline this request from ' . $w->user->display_name . '?' ); // phpcs:ignore ?>
		</div>
	<?php endforeach; ?>
	</div>
</div>
