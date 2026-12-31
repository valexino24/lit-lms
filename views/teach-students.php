<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$uid = get_current_user_id();
$all = current_user_can( 'lit_manage' );
if ( ! $c ) :
	lit_set( 'My courses' );
	// Each learning path once, with its courses under it. Groups made on single courses are gathered by name.
	$paths  = array_filter( lit_rows( 'SELECT * FROM {paths} ORDER BY title' ), function ( $p ) use ( $all, $uid ) { return $all || in_array( $uid, lit_path_instructors( $p ), true ); } );
	$groups = lit_rows( 'SELECT g.*, c.title AS course_title, (SELECT COUNT(*) FROM {enrolments} e WHERE e.group_id = g.id) AS n FROM {groups} g JOIN {courses} c ON c.id = g.course_id WHERE g.path_id = 0 AND ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' ) . ' ORDER BY g.name, c.starts_at, c.id', $uid );
	$marks  = array();
	foreach ( lit_rows( "SELECT s.course_id, e.path_id, COUNT(*) AS n FROM {submissions} s JOIN {enrolments} e ON e.course_id = s.course_id AND e.user_id = s.user_id LEFT JOIN {groups} g ON g.id = e.group_id WHERE s.status = 'submitted' AND " . ( $all ? '%d > 0' : 'g.instructor_id = %d' ) . ' GROUP BY s.course_id, e.path_id', $uid ) as $m ) { $marks[ $m->path_id . '-' . $m->course_id ] = (int) $m->n; }
	$row = function ( $id, $title, $small, $path_id ) use ( $marks ) { $n = $marks[ $path_id . '-' . $id ] ?? 0; ?>
		<li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $id ) ); ?>"><span class="dot"><?php echo lit_icon( 'book' ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $title ); ?></b><?php echo $small ? '<small>' . esc_html( $small ) . '</small>' : ''; ?></span><?php echo $n ? '<span class="tag tag-waiting">' . (int) $n . ' to mark</span>' : ''; ?></a></li>
	<?php };
?>
<div class="wrap"><h1>My courses</h1>
	<p class="lede">The learning paths and courses you teach, with the students on them.</p>
	<?php lit_pending(); ?>
	<?php foreach ( $paths as $p ) :
		$who  = lit_rows( 'SELECT * FROM {path_members} WHERE path_id = %d AND joined_at > 0 AND ' . ( $all ? '%d > 0' : 'instructor_id = %d' ) . ' ORDER BY joined_at', $p->id, $uid );
		$team = array_map( 'lit_name', lit_path_instructors( $p ) );
	?>
	<section class="bweek lgroup"><header><div><h2><?php echo esc_html( $p->title ); ?></h2><p>Learning path, <?php echo esc_html( lit_plural( count( $who ), 'student' ) . ( $all ? ( $team ? ', with ' . implode( ' and ', $team ) : ', no instructor yet' ) : '' ) ); ?></p></div><?php if ( $all ) : ?><a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>#team">Manage</a><?php endif; ?></header>
		<?php if ( $who ) : ?><details class="wset"><summary>Students</summary><ul class="plain"><?php foreach ( $who as $m ) : $g = lit_path_progress( $p, $m ); ?><li><b><?php echo esc_html( lit_name( $m->user_id ) ); ?></b> <small><?php echo esc_html( $g['done'] . ' of ' . lit_plural( $g['total'], 'course' ) . ' finished' . ( $g['now'] ? ', now on ' . $g['now']->title : '' ) . ( $all && $m->instructor_id ? ', with ' . lit_name( $m->instructor_id ) : '' ) ); ?></small></li><?php endforeach; ?></ul></details><?php endif; ?>
		<h3>Courses</h3><ul class="items"><?php foreach ( lit_path_courses( $p ) as $c ) { $row( $c->id, $c->title, '', $p->id ); } ?></ul>
	</section>
	<?php endforeach; ?>
	<?php if ( $groups ) : ?>
	<section class="bweek lgroup"><header><div><h2>Single courses</h2><p>Students who enrolled in the course by itself</p></div></header>
		<ul class="items"><?php foreach ( $groups as $g ) { $row( $g->course_id, $g->course_title, lit_plural( $g->n, 'student' ), 0 ); } ?></ul>
	</section>
	<?php endif; ?>
	<?php if ( ! $paths && ! $groups ) { echo lit_empty( 'groups', 'You are not teaching anything yet', 'An admin will give you a learning path or course to teach. Your students will then appear here. Until then you can read through the lessons.', array( 'Look through the courses' => 'courses' ) ); } // phpcs:ignore ?>
</div>
<?php else :
	lit_set( 'Students: ' . $c->title );
	$items = lit_items( $c->id );
	$rows  = lit_rows( 'SELECT e.*, g.name AS group_name, g.instructor_id AS teacher FROM {enrolments} e LEFT JOIN {groups} g ON g.id = e.group_id WHERE e.course_id = %d AND ' . ( $all ? '%d > 0' : 'g.instructor_id = %d' ) . ' ORDER BY g.name, e.id', $c->id, $uid );
?>
<div class="wrap"><?php echo lit_goback( lit_url( $all ? 'manage/course/' . $c->id : 'teach/students' ) ); // phpcs:ignore ?>
	<h1>Students</h1>
	<p class="lede"><?php echo esc_html( $c->title . ', ' . lit_plural( count( $rows ), 'student' ) ); ?>. <a href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>">See the course material</a>, <a href="<?php echo esc_url( lit_url( 'teach/report/' . $c->id ) ); ?>">report</a><?php if ( $all ) : ?>, <a href="<?php echo esc_url( lit_url( 'manage/results/' . $c->id ) ); ?>">download results</a><?php endif; ?></p>
	<?php lit_pending( 'course-' . $c->id ); ?>
	<ul class="items list people">
	<?php foreach ( $rows as $e ) : $r = lit_report( $c->id, $e->user_id, $items ); $need = count( array_keys( $r['status'], 'waiting', true ) ); ?>
		<li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id . '/' . $e->user_id ) ); ?>">
			<span class="what"><b><?php echo esc_html( lit_name( $e->user_id ) ); ?></b><small><?php echo esc_html( $e->teacher ? 'With ' . lit_name( $e->teacher ) : 'No instructor yet' ); ?></small></span>
			<span class="meter"><i style="width:<?php echo (int) $r['percent']; ?>%"></i></span>
			<span class="when"><?php echo esc_html( $r['done'] . ' of ' . $r['total'] ); ?><?php echo null !== $r['average'] ? '<br>' . esc_html( lit_score( $r['average'] ) ) . ' average' : ''; ?></span>
			<?php if ( $e->paused_at ) { echo '<span class="tag tag-shut">Paused</span>'; } elseif ( $e->completed_at ) { echo '<span class="tag tag-done">Finished</span>'; } elseif ( $need ) { echo '<span class="tag tag-waiting">' . (int) $need . ' to mark</span>'; } ?>
		</a></li>
	<?php endforeach; ?>
	</ul>
	<?php if ( ! $rows ) : ?><?php echo lit_empty( 'students', 'No students on this course yet', $all ? 'Students appear here once you approve them.' : 'Students appear here once an admin approves them.', $all ? array( 'See requests' => 'teach/requests' ) : array(), true ); // phpcs:ignore ?><?php endif; ?>
</div>
<?php endif; ?>
