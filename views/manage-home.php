<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Overview' );
$wait    = (int) lit_val( "SELECT COUNT(*) FROM {submissions} s JOIN {enrolments} e ON e.course_id = s.course_id AND e.user_id = s.user_id WHERE s.status = 'submitted'" );
$people  = (int) lit_val( 'SELECT COUNT(DISTINCT user_id) FROM {enrolments}' );
$loose   = lit_rows( 'SELECT c.id, c.title, COUNT(*) AS n FROM {enrolments} e JOIN {courses} c ON c.id = e.course_id WHERE e.group_id = 0 AND e.path_id = 0 GROUP BY c.id, c.title' );
$empty   = lit_rows( 'SELECT g.name, c.id, c.title FROM {groups} g JOIN {courses} c ON c.id = g.course_id WHERE g.instructor_id = 0' );
$courses = lit_rows( 'SELECT * FROM {courses} ORDER BY starts_at DESC, id DESC' );
?>
<div class="wrap">
	<h1>Overview</h1>
	<div class="todo">
		<?php $asks = count( lit_waiting_list( get_current_user_id() ) ); ?><a href="<?php echo esc_url( lit_url( 'teach/requests' ) ); ?>"><b><?php echo (int) $asks; ?></b><span>waiting for approval</span></a>
		<a href="<?php echo esc_url( lit_url( 'teach' ) ); ?>"><b><?php echo (int) $wait; ?></b><span>waiting to be marked</span></a>
		<a href="<?php echo esc_url( lit_url( 'questions', array( 'show' => 'wait' ) ) ); ?>"><b><?php echo count( lit_open_questions( get_current_user_id() ) ); ?></b><span>questions need a reply</span></a>
		<a href="<?php echo esc_url( lit_url( 'manage/people' ) ); ?>"><b><?php echo (int) $people; ?></b><span><?php echo 1 === $people ? 'student' : 'students'; ?> on courses</span></a>
	</div>
	<?php foreach ( $loose as $x ) : ?><p class="flag"><?php echo esc_html( lit_plural( $x->n, 'student' ) . ' on ' . $x->title ); ?> have no group, so no instructor sees their work. <a href="<?php echo esc_url( lit_url( 'manage/groups/' . $x->id ) ); ?>">Set up groups</a></p><?php endforeach; ?>
	<?php foreach ( lit_rows( 'SELECT p.id, p.title, COUNT(*) AS n FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.joined_at > 0 AND m.instructor_id = 0 GROUP BY p.id, p.title' ) as $x ) : ?><p class="flag"><?php echo esc_html( lit_plural( $x->n, 'student' ) . ' on ' . $x->title ); ?> have no instructor. <a href="<?php echo esc_url( lit_url( 'manage/path/' . $x->id ) ); ?>#team">Choose instructors</a></p><?php endforeach; ?>
	<?php foreach ( $empty as $x ) : ?><p class="flag"><?php echo esc_html( $x->name . ' on ' . $x->title ); ?> has no instructor. <a href="<?php echo esc_url( lit_url( 'manage/groups/' . $x->id ) ); ?>">Choose one</a></p><?php endforeach; ?>
	<?php if ( ! $courses ) : ?><div class="empty"><h2>Create your first course</h2><p>Give it a title, choose a start date and how many weeks it runs. You can also load two demo courses from <a href="<?php echo esc_url( lit_url( 'manage/settings' ) ); ?>#demo">Settings</a>.</p><p><a class="btn" href="<?php echo esc_url( lit_url( 'manage/new' ) ); ?>">Create a course</a></p></div>
	<?php else : ?><h2>Courses</h2><?php require LIT_DIR . 'views/part-courselist.php'; endif; ?>
</div>
