<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( lit_name( $e->user_id ) );
$items = lit_items( $c->id );
$r     = lit_report( $c->id, $e->user_id, $items );
$all   = current_user_can( 'lit_manage' );
$subs  = array();
foreach ( lit_rows( "SELECT * FROM {submissions} WHERE course_id = %d AND user_id = %d AND status <> 'started' ORDER BY attempt", $c->id, $e->user_id ) as $x ) { $subs[ $x->item_id ] = $x; }
$u = get_userdata( $e->user_id );
?>
<div class="wrap narrow">
	<?php echo lit_goback( lit_url( 'teach/students/' . $c->id ) ); // phpcs:ignore ?>
	<h1><?php echo esc_html( lit_name( $e->user_id ) ); ?></h1>
	<p class="lede"><?php echo esc_html( $c->title . '. ' . $r['done'] . ' of ' . $r['total'] . ' done' . ( null !== $r['average'] ? ', average ' . lit_score( $r['average'] ) : '' ) . '.' ); ?> <?php if ( $u ) : ?><a href="mailto:<?php echo esc_attr( $u->user_email ); ?>"><?php echo esc_html( $u->user_email ); ?></a><?php endif; ?></p>
	<div class="acts line"><span class="tag <?php echo $e->paused_at ? 'tag-failed' : 'tag-done'; ?>"><?php echo $e->paused_at ? 'Access paused' : 'Has access'; ?></span><?php echo lit_button( 'pause', array( 'enrolment_id' => $e->id ), $e->paused_at ? 'Give access back' : 'Turn off access', 'btn btn-line', $e->paused_at ? '' : 'They will not be able to open this course until you give access back. Their work is kept.' ); // phpcs:ignore ?><small>Last seen: <?php echo esc_html( lit_seen( $e->user_id ) ); ?></small></div>
	<ul class="items list">
	<?php foreach ( $items as $i ) : $is = $r['status'][ $i->id ]; $x = $subs[ $i->id ] ?? null; ?>
		<li class="<?php echo $x ? '' : 'flat'; ?>"><?php echo $x ? '<a href="' . esc_url( lit_url( 'teach/work/' . $x->id ) ) . '">' : '<div>'; ?>
			<span class="dot <?php echo 'done' === $is ? 'done' : ''; ?>"><?php echo lit_icon( 'done' === $is ? 'check' : $i->type ); // phpcs:ignore ?></span>
			<span class="what"><b><?php echo esc_html( $i->title ); ?></b><small>Week <?php echo (int) $i->week_no; ?>, <?php echo esc_html( strtolower( lit_type_name( $i->type ) ) ); ?></small></span>
			<?php echo lit_tag( $is, $r['score'][ $i->id ] ); // phpcs:ignore ?>
		<?php echo $x ? '</a>' : '</div>'; ?>
		<?php if ( $all && lit_may_have_chance( $i, $e->user_id ) ) { echo lit_button( 'chance', array( 'item_id' => $i->id, 'user_id' => $e->user_id ), 'Give a second chance', 'btn btn-line', lit_name( $e->user_id ) . ' will be able to take ' . $i->title . ' one more time. Their first attempt is kept, and they will be told.' ); } // phpcs:ignore
			elseif ( $all && lit_has_chance( $i, $e->user_id ) ) { echo '<div class="given"><span class="tag tag-waiting">Second chance given</span>' . lit_button( 'chance', array( 'item_id' => $i->id, 'user_id' => $e->user_id, 'undo' => 1 ), 'Take it back', 'btn-link' ) . '</div>'; } // phpcs:ignore
			elseif ( $all && $x && 'done' !== $is && 'exam' !== $i->type ) { echo lit_button( 'reset_item', array( 'item_id' => $i->id, 'user_id' => $e->user_id ), 'Let them start again', 'btn-link', 'This deletes their attempts at ' . $i->title . ' so they can start again.' ); } // phpcs:ignore ?></li>
	<?php endforeach; ?>
	</ul>
	<?php if ( $all ) : ?>
	<h2>Instructor and extra time</h2>
	<form method="post" class="stack"><?php echo lit_nonce( 'save_enrolment' ); // phpcs:ignore ?><input type="hidden" name="enrolment_id" value="<?php echo (int) $e->id; ?>">
		<?php $onpath = lit_path_of( $e ); if ( $onpath ) : ?><p>Their instructor comes from the learning path <a href="<?php echo esc_url( lit_url( 'manage/path/' . $onpath[0]->id ) ); ?>#students"><?php echo esc_html( $onpath[0]->title ); ?></a>.</p>
		<?php else : ?><label>Instructor<select name="group_id"><option value="0">Not chosen</option><?php foreach ( lit_rows( 'SELECT * FROM {groups} WHERE course_id = %d AND path_id = 0 ORDER BY name', $c->id ) as $g ) : ?><option value="<?php echo (int) $g->id; ?>"<?php selected( $g->id, $e->group_id ); ?>><?php echo esc_html( $g->instructor_id ? lit_name( $g->instructor_id ) : $g->name ); ?></option><?php endforeach; ?></select></label><?php endif; ?>
		<label>Accept their work until the end of<input type="date" name="extended_until" value="<?php echo $e->extended_until ? esc_attr( wp_date( 'Y-m-d', $e->extended_until - 1 ) ) : ''; ?>"><small>Leave empty to use the normal closing date, <?php echo esc_html( lit_close_date( lit_course_end( $c, $e ) ) ); ?>.</small></label>
		<button class="btn">Save</button>
	</form>
	<div class="line"><?php echo lit_button( 'remove_enrolment', array( 'enrolment_id' => $e->id ), 'Remove from course', 'btn-link danger', 'This removes ' . lit_name( $e->user_id ) . ' and deletes their work on this course. It cannot be undone.' ); // phpcs:ignore ?></div>
	<?php endif; ?>
</div>
