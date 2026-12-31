<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Marking' );
$uid = get_current_user_id();
$all = current_user_can( 'lit_manage' );
$sql = 'SELECT s.*, i.title AS item_title, i.type, c.title AS course_title, g.name AS group_name FROM {submissions} s JOIN {items} i ON i.id = s.item_id JOIN {courses} c ON c.id = s.course_id JOIN {enrolments} e ON e.course_id = s.course_id AND e.user_id = s.user_id LEFT JOIN {groups} g ON g.id = e.group_id WHERE ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' );
$wait = lit_rows( $sql . " AND s.status = 'submitted' ORDER BY s.submitted_at LIMIT 300", $uid );
$done = lit_rows( $sql . " AND s.status IN ('graded','returned') AND s.graded_by > 0 ORDER BY s.graded_at DESC LIMIT 30", $uid );
?>
<div class="wrap">
	<h1>Marking</h1>
	<p class="lede"><?php echo $wait ? esc_html( lit_plural( count( $wait ), 'piece' ) . ' of work waiting, oldest first.' ) : 'Nothing is waiting to be marked.'; ?></p>
	<?php $asks = lit_open_questions( $uid ); if ( $asks ) : ?><h2>Questions to answer</h2><ul class="items list"><?php foreach ( $asks as $x ) : ?><li><a href="<?php echo esc_url( lit_url( 'learn/' . $x->slug . '/' . $x->item_id ) ); ?>#ask"><span class="dot"><?php echo lit_icon( 'feedback' ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( lit_name( $x->user_id ) ); ?></b><small><?php echo esc_html( wp_trim_words( $x->body, 18 ) ); ?><br><?php echo esc_html( $x->item_title . ', ' . $x->course_title ); ?></small></span><span class="when"><?php echo esc_html( human_time_diff( $x->created_at ) ); ?> ago</span></a></li><?php endforeach; ?></ul><?php if ( $wait ) : ?><h2>Work to mark</h2><?php endif; endif; ?>
	<?php foreach ( array( array( $wait, '' ), array( $done, 'Recently marked' ) ) as list( $rows, $head ) ) : if ( ! $rows ) { continue; } ?>
	<?php if ( $head ) : ?><h2><?php echo esc_html( $head ); ?></h2><?php endif; ?>
	<ul class="items list">
	<?php foreach ( $rows as $x ) : ?>
		<li><a href="<?php echo esc_url( lit_url( 'teach/work/' . $x->id ) ); ?>">
			<span class="dot"><?php echo lit_icon( $x->type ); // phpcs:ignore ?></span>
			<span class="what"><b><?php echo esc_html( lit_name( $x->user_id ) ); ?></b><small><?php echo esc_html( $x->item_title ); ?><br><?php echo esc_html( $x->course_title . ( $x->group_name ? ', ' . $x->group_name : ', no group' ) ); ?></small></span>
			<?php echo 'submitted' === $x->status ? '<span class="when">' . esc_html( human_time_diff( $x->submitted_at ) ) . ' ago</span>' : lit_tag( 'returned' === $x->status ? 'returned' : 'marked' ) . '<b class="num">' . esc_html( lit_score( $x->score ) ) . '</b>'; // phpcs:ignore ?>
		</a></li>
	<?php endforeach; ?>
	</ul>
	<?php endforeach; ?>
	<?php if ( ! $all && ! lit_val( 'SELECT COUNT(*) FROM {groups} WHERE instructor_id = %d', $uid ) ) : ?><div class="empty"><p>You have not been given a group yet. An admin does this from the course page.</p></div><?php endif; ?>
</div>
