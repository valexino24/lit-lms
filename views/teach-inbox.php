<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Student score' );
$uid = get_current_user_id();
$all = current_user_can( 'lit_manage' );
$sql = 'SELECT s.*, i.title AS item_title, i.type, c.title AS course_title, g.name AS group_name FROM {submissions} s JOIN {items} i ON i.id = s.item_id JOIN {courses} c ON c.id = s.course_id JOIN {enrolments} e ON e.course_id = s.course_id AND e.user_id = s.user_id LEFT JOIN {groups} g ON g.id = e.group_id WHERE ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' );
$wait = lit_rows( $sql . " AND s.status = 'submitted' ORDER BY s.submitted_at LIMIT 300", $uid );
$done = lit_rows( $sql . " AND s.status IN ('graded','returned') AND s.graded_by > 0 ORDER BY s.graded_at DESC LIMIT 30", $uid );
?>
<div class="wrap">
	<h1>Student score</h1>
	<p class="lede"><?php echo $wait ? esc_html( lit_plural( count( $wait ), 'piece' ) . ' of work waiting, oldest first.' ) : 'Work your students hand in.'; ?></p>
	<?php $asks = count( lit_open_questions( $uid ) ); if ( $asks ) : ?><p class="flag"><?php echo esc_html( lit_plural( $asks, 'student question needs', 'student questions need' ) ); ?> a reply. <a href="<?php echo esc_url( lit_url( 'questions', array( 'show' => 'wait' ) ) ); ?>">Open questions</a></p><?php endif; ?>
	<?php // phpcs:disable
	if ( ! $all && ! lit_val( 'SELECT COUNT(*) FROM {groups} WHERE instructor_id = %d', $uid ) ) { echo lit_empty( 'groups', 'You are not teaching anything yet', 'An admin will give you a learning path or course to teach. Work from your students will then arrive here.', array( 'Look through the courses' => 'courses' ) ); }
	elseif ( ! $wait ) { echo lit_empty( 'marking', $done ? 'All caught up' : 'No work to mark yet', $done ? 'Everything handed in has been marked.' : 'Assignments and written answers arrive here as students hand them in, oldest first.', $all ? array( 'See students' => 'students' ) : array( 'See my students' => 'students' ), (bool) $done ); }
	// phpcs:enable ?>
	<?php // Exams that were not passed, where an admin can decide on a second chance. Newest first, one row per student and exam.
	$fail = array();
	if ( $all ) { foreach ( lit_rows( $sql . " AND i.type = 'exam' AND s.status = 'graded' AND s.score < i.pass_mark ORDER BY s.graded_at DESC LIMIT 200", $uid ) as $x ) {
		$k = $x->item_id . '-' . $x->user_id;
		if ( ! isset( $fail[ $k ] ) && lit_may_have_chance( lit_row( 'items', $x->item_id ), $x->user_id ) ) { $fail[ $k ] = $x; }
	} }
	if ( $fail ) : ?><h2>Did not pass the exam</h2>
	<ul class="items list"><?php foreach ( array_slice( $fail, 0, 30 ) as $x ) : $i = lit_row( 'items', $x->item_id ); ?><li><a href="<?php echo esc_url( lit_url( 'teach/work/' . $x->id ) ); ?>"><span class="dot"><?php echo lit_icon( 'exam' ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( lit_name( $x->user_id ) ); ?></b><small><?php echo esc_html( $x->item_title ); ?><br><?php echo esc_html( $x->course_title ); ?></small></span><b class="num"><?php echo esc_html( lit_score( $x->score ) ); ?></b></a><?php echo lit_button( 'chance', array( 'item_id' => $i->id, 'user_id' => $x->user_id ), 'Give a second chance', 'btn btn-line', lit_name( $x->user_id ) . ' will be able to take ' . $i->title . ' one more time. Their first attempt is kept, and they will be told.' ); // phpcs:ignore ?></li><?php endforeach; ?></ul><?php endif; ?>
	<?php foreach ( array( array( $wait, '' ), array( $done, 'Recently marked' ) ) as list( $rows, $head ) ) : if ( ! $rows ) { continue; } ?>
	<?php if ( $head ) : ?><h2><?php echo esc_html( $head ); ?></h2><?php endif; ?>
	<ul class="items list">
	<?php foreach ( $rows as $x ) : ?>
		<li><a href="<?php echo esc_url( lit_url( 'teach/work/' . $x->id ) ); ?>">
			<span class="dot"><?php echo lit_icon( $x->type ); // phpcs:ignore ?></span>
			<span class="what"><b><?php echo esc_html( lit_name( $x->user_id ) ); ?></b><small><?php echo esc_html( $x->item_title ); ?><br><?php echo esc_html( $x->course_title . '' ); ?></small></span>
			<?php echo 'submitted' === $x->status ? '<span class="when">' . esc_html( human_time_diff( $x->submitted_at ) ) . ' ago</span>' : lit_tag( 'returned' === $x->status ? 'returned' : 'marked' ) . '<b class="num">' . esc_html( lit_score( $x->score ) ) . '</b>'; // phpcs:ignore ?>
		</a></li>
	<?php endforeach; ?>
	</ul>
	<?php endforeach; ?>
</div>
