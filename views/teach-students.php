<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$uid = get_current_user_id();
$all = current_user_can( 'lit_manage' );
if ( ! $c ) :
	lit_set( 'My groups' );
	$groups = lit_rows( 'SELECT g.*, c.title AS course_title, (SELECT COUNT(*) FROM {enrolments} e WHERE e.group_id = g.id) AS n FROM {groups} g JOIN {courses} c ON c.id = g.course_id WHERE ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' ) . ' ORDER BY c.starts_at DESC, g.name', $uid );
?>
<div class="wrap"><h1><?php echo $all ? 'Groups' : 'My groups'; ?></h1>
	<ul class="items list"><?php foreach ( $groups as $x ) : ?><li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $x->course_id ) ); ?>"><span class="dot"><?php echo lit_icon( 'people' ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $x->name ); ?></b><small><?php echo esc_html( $x->course_title ); ?></small></span><span class="when"><?php echo esc_html( lit_plural( $x->n, 'student' ) ); ?></span></a></li><?php endforeach; ?></ul>
	<?php if ( ! $groups ) : ?><div class="empty"><p>You have not been given a group yet. An admin does this from the course page.</p></div><?php endif; ?>
</div>
<?php else :
	lit_set( 'Students: ' . $c->title );
	$items = lit_items( $c->id );
	$rows  = lit_rows( 'SELECT e.*, g.name AS group_name FROM {enrolments} e LEFT JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d AND ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' ) . ' ORDER BY g.name, e.id', $c->id, $uid );
?>
<div class="wrap"><p class="crumb"><a href="<?php echo esc_url( lit_url( $all ? 'manage/course/' . $c->id : 'teach/students' ) ); ?>"><?php echo $all ? esc_html( $c->title ) : 'My groups'; ?></a></p>
	<h1>Students</h1>
	<p class="lede"><?php echo esc_html( $c->title . ', ' . lit_plural( count( $rows ), 'student' ) ); ?>. <a href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>">See the course material</a>, <a href="<?php echo esc_url( lit_url( 'teach/report/' . $c->id ) ); ?>">report</a><?php if ( $all ) : ?>, <a href="<?php echo esc_url( lit_url( 'manage/results/' . $c->id ) ); ?>">download results</a><?php endif; ?></p>
	<ul class="items list people">
	<?php foreach ( $rows as $e ) : $r = lit_report( $c->id, $e->user_id, $items ); $need = count( array_keys( $r['status'], 'waiting', true ) ); ?>
		<li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id . '/' . $e->user_id ) ); ?>">
			<span class="what"><b><?php echo esc_html( lit_name( $e->user_id ) ); ?></b><small><?php echo esc_html( $e->group_name ? $e->group_name : 'No group' ); ?></small></span>
			<span class="meter"><i style="width:<?php echo (int) $r['percent']; ?>%"></i></span>
			<span class="when"><?php echo esc_html( $r['done'] . ' of ' . $r['total'] ); ?><?php echo null !== $r['average'] ? '<br>' . esc_html( lit_score( $r['average'] ) ) . ' average' : ''; ?></span>
			<?php if ( $e->paused_at ) { echo '<span class="tag tag-shut">Paused</span>'; } elseif ( $e->completed_at ) { echo '<span class="tag tag-done">Finished</span>'; } elseif ( $need ) { echo '<span class="tag tag-waiting">' . (int) $need . ' to mark</span>'; } ?>
		</a></li>
	<?php endforeach; ?>
	</ul>
	<?php if ( ! $rows ) : ?><div class="empty"><p>No students yet.</p></div><?php endif; ?>
	<form method="post" class="bar"><?php echo lit_nonce( 'add_student' ); // phpcs:ignore ?><input type="hidden" name="course_id" value="<?php echo (int) $c->id; ?>"><label>Add someone by email<input type="email" name="email" required></label><button class="btn">Add to course</button></form>
</div>
<?php endif; ?>
