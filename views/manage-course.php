<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $c->title );
$weeks = lit_weeks( $c->id );
$items = lit_items( $c->id );
$n_st  = (int) lit_val( 'SELECT COUNT(*) FROM {enrolments} WHERE course_id = %d', $c->id );
$live  = 'published' === $c->status;
$admin = current_user_can( 'lit_manage' );
$tch   = lit_can_preview( $c, get_current_user_id() );
?>
<div class="wrap">
	<?php echo lit_goback( lit_url( $admin ? 'manage/courses' : 'teach/editing' ) ); // phpcs:ignore ?>
	<div class="headrow"><h1><?php echo esc_html( $c->title ); ?></h1>
	<div class="acts"><?php echo ! $admin ? '' : ( $live ? lit_button( 'publish', array( 'course_id' => $c->id, 'to' => 'draft' ), 'Unpublish', 'btn btn-line', 'Students will lose access until you publish it again.' ) : lit_button( 'publish', array( 'course_id' => $c->id, 'to' => 'published' ), 'Publish', 'btn' ) ); // phpcs:ignore ?></div></div>
	<p class="lede"><?php echo $live ? 'Published.' : 'Draft. Students cannot see it yet.'; ?></p>
	<?php foreach ( lit_paths_with( $c->id ) as $p ) : ?><p class="flag">Part of the learning path <a href="<?php echo esc_url( lit_url( lit_can_edit_path( $p, get_current_user_id() ) ? 'manage/path/' . $p->id : 'paths/' . $p->slug ) ); ?>"><?php echo esc_html( $p->title ); ?></a>. For students on it, the path’s dates apply and the dates here do not.</p><?php endforeach; ?>
	<nav class="links" aria-label="Course">
		<?php if ( $tch ) : ?><a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id ) ); ?>"><?php echo esc_html( lit_plural( $n_st, 'student' ) ); ?></a>
		<a href="<?php echo esc_url( lit_url( 'teach/report/' . $c->id ) ); ?>">Report</a><?php endif; ?>
		<?php if ( $admin ) : ?><a href="#team">Instructors</a><a href="#editors">Edit privilege</a><?php endif; ?>
		<a href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>">View lessons</a>
		<?php if ( $admin ) : ?><a href="<?php echo esc_url( lit_url( 'manage/export/' . $c->id ) ); ?>">Download course file</a>
		<a href="<?php echo esc_url( lit_url( 'manage/results/' . $c->id ) ); ?>">Download results</a><?php endif; ?>
	</nav>

	<div class="build">
	<div>
	<?php foreach ( $weeks as $n => $w ) :
		$st   = lit_week_state( $c, $w, $n + 1, null );
		$list = array_values( array_filter( $items, function ( $i ) use ( $w ) { return (int) $i->week_id === (int) $w->id; } ) );
		$say  = 'open' === $w->lock_mode ? 'Opened by hand' : ( $st->held ? 'Held closed by hand' : ( 'rolling' === $c->schedule ? 'Opens ' . ( $n ? 'on day ' . ( $n * $c->week_days + 1 ) : 'the day they join' ) : ( $st->opens ? ( $st->open ? 'Opened ' : 'Opens ' ) . lit_date( $st->opens ) : 'Needs a start date' ) ) );
	?>
	<section class="bweek <?php echo $st->open ? 'on' : ''; ?>" id="week-<?php echo (int) $w->id; ?>">
		<header><div><h2><small>Week <?php echo (int) $n + 1; ?></small> <?php echo esc_html( 'Week ' . ( $n + 1 ) === $w->title ? '' : $w->title ); ?></h2><p><?php echo esc_html( $say ); ?></p></div>
		<div class="tools"><?php
			if ( $n ) { echo lit_button( 'move', array( 'table' => 'weeks', 'id' => $w->id, 'by' => -1, 'week_id' => $w->id ), lit_icon( 'up' ) . '<span class="sr">Move week up</span>', 'btn-icon' ); } // phpcs:ignore
			if ( $n < count( $weeks ) - 1 ) { echo lit_button( 'move', array( 'table' => 'weeks', 'id' => $w->id, 'by' => 1, 'week_id' => $w->id ), lit_icon( 'down' ) . '<span class="sr">Move week down</span>', 'btn-icon' ); } // phpcs:ignore
		?></div></header>
		<details class="wset"><summary><?php echo $admin ? 'Title and locking' : 'Title'; ?></summary>
			<form method="post" class="stack"><?php echo lit_nonce( 'save_week' ); // phpcs:ignore ?><input type="hidden" name="week_id" value="<?php echo (int) $w->id; ?>">
				<label>Week title<input name="title" required value="<?php echo esc_attr( $w->title ); ?>"></label>
				<label>Short introduction<textarea name="intro" rows="2"><?php echo esc_textarea( $w->intro ); ?></textarea></label>
				<?php if ( $admin ) : ?><label>Locking<select name="lock_mode"><option value="auto"<?php selected( $w->lock_mode, 'auto' ); ?>>Follow the schedule</option><option value="open"<?php selected( $w->lock_mode, 'open' ); ?>>Open it now, whatever the date</option><option value="locked"<?php selected( $w->lock_mode, 'locked' ); ?>>Keep it locked until I say so</option></select></label><?php endif; ?>
				<button class="btn">Save week</button>
			</form>
			<?php echo lit_button( 'delete_week', array( 'week_id' => $w->id ), 'Delete this week', 'btn-link danger', 'This deletes the week, everything in it and any student work on it. It cannot be undone.' ); // phpcs:ignore ?>
		</details>
		<ul class="items">
			<?php foreach ( $list as $k => $i ) : $qn = count( lit_questions( $i ) ); ?>
			<li class="edit"><a href="<?php echo esc_url( lit_url( 'manage/item/' . $i->id ) ); ?>"><span class="dot"><?php echo lit_icon( $i->type ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $i->title ); ?></b><small><?php echo esc_html( lit_type_name( $i->type ) . ( in_array( $i->type, array( 'quiz', 'exam' ), true ) ? ', ' . lit_plural( $qn, 'question' ) : ( 'lesson' === $i->type ? ( $i->video ? ', video' : ', no video yet' ) : '' ) ) ); ?></small></span></a>
			<div class="tools"><?php
				if ( $k ) { echo lit_button( 'move', array( 'table' => 'items', 'id' => $i->id, 'by' => -1, 'week_id' => $w->id ), lit_icon( 'up' ) . '<span class="sr">Move up</span>', 'btn-icon' ); } // phpcs:ignore
				if ( $k < count( $list ) - 1 ) { echo lit_button( 'move', array( 'table' => 'items', 'id' => $i->id, 'by' => 1, 'week_id' => $w->id ), lit_icon( 'down' ) . '<span class="sr">Move down</span>', 'btn-icon' ); } // phpcs:ignore
			?></div></li>
			<?php endforeach; ?>
		</ul>
		<div class="adds"><span>Add</span><?php foreach ( array( 'lesson', 'quiz', 'assignment', 'exam' ) as $t ) : ?><a href="<?php echo esc_url( lit_url( 'manage/add/' . $w->id . '/' . $t ) ); ?>"><?php echo lit_icon( $t ); // phpcs:ignore ?><?php echo esc_html( lit_type_name( $t ) ); ?></a><?php endforeach; ?></div>
	</section>
	<?php endforeach; ?>
	<?php echo lit_button( 'add_week', array( 'course_id' => $c->id ), 'Add a week', 'btn btn-line' ); // phpcs:ignore ?>
	<?php if ( $admin ) : $team = lit_course_team( $c->id ); $staff = get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) ); ?>
	<section class="bweek" id="team"><header><div><h2>Instructors</h2><p>They mark the work and answer the questions of students who enroll in this course. With more than one, students are shared out evenly.</p></div></header>
		<form method="post" class="stack pad"><?php echo lit_nonce( 'course_team' ); // phpcs:ignore ?><input type="hidden" name="course_id" value="<?php echo (int) $c->id; ?>">
			<fieldset><legend class="sr">Who teaches this course</legend><?php foreach ( $staff as $t ) : $on = in_array( (int) $t->ID, $team, true ); ?><label class="tick"><input type="checkbox" name="instructors[]" value="<?php echo (int) $t->ID; ?>"<?php checked( $on ); ?>> <span><?php echo esc_html( $t->display_name ); ?><?php echo $on ? ' <small>' . esc_html( lit_plural( (int) lit_val( 'SELECT COUNT(*) FROM {enrolments} e JOIN {groups} g ON g.id = e.group_id WHERE g.course_id = %d AND g.path_id = 0 AND g.instructor_id = %d', $c->id, $t->ID ), 'student' ) ) . '</small>' : ''; ?></span></label><?php endforeach; ?></fieldset>
			<?php foreach ( lit_paths_with( $c->id ) as $p ) : $who = lit_path_instructors( $p ); ?><p class="meta">Students on <a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>#team"><?php echo esc_html( $p->title ); ?></a> are taught by <?php echo esc_html( $who ? implode( ' and ', array_map( 'lit_name', $who ) ) : 'nobody yet' ); ?>.</p><?php endforeach; ?>
			<div class="acts"><button class="btn btn-line">Save instructors</button><a href="<?php echo esc_url( lit_url( 'manage/instructors' ) ); ?>">Add a new instructor</a></div>
		</form></section>
	<?php endif; ?>
	<?php if ( $admin ) { $kind = 'course'; $ref = $c; require LIT_DIR . 'views/part-editors.php'; } ?>
	</div>

	<aside>
		<h2>Course settings</h2>
		<form method="post" enctype="multipart/form-data" class="stack"><?php echo lit_nonce( 'save_course' ); // phpcs:ignore ?><input type="hidden" name="course_id" value="<?php echo (int) $c->id; ?>">
			<?php if ( $admin ) { require LIT_DIR . 'views/part-coursefields.php'; } else { ?><label>Course title<input name="title" required maxlength="200" value="<?php echo esc_attr( $c->title ); ?>"></label><label>One-line summary<textarea name="summary" rows="2"><?php echo esc_textarea( $c->summary ); ?></textarea><small>Shown on the course card.</small></label><?php } ?>
			<label>Course picture<input type="file" name="image" accept="image/png,image/jpeg,image/webp"><small>Wide pictures work best, 1280 by 720 or larger.</small></label>
			<?php if ( $c->image ) : ?><div class="thumb"><?php echo lit_pic( $c->image, '12rem' ); // phpcs:ignore ?><label class="tick"><input type="checkbox" name="clear_image" value="1"> Remove</label></div><?php endif; ?>
			<?php if ( $admin ) : ?><label class="short">A new week opens every<span class="unit"><input type="number" inputmode="numeric" name="week_days" min="1" max="60" value="<?php echo (int) $c->week_days; ?>"> days</span></label>
			<label class="short">Extra days after the last week<span class="unit"><input type="number" inputmode="numeric" name="grace_days" min="0" max="90" value="<?php echo (int) $c->grace_days; ?>"> days</span></label>
			<?php if ( 'cohort' === $c->schedule && $c->starts_at ) : ?><p class="deadline">All work closes <b><?php echo esc_html( lit_close_date( lit_course_end( $c ) ) ); ?></b></p><?php endif; ?>
			<label>When does each week's work close?<select name="late_rule"><option value="course"<?php selected( $c->late_rule, 'course' ); ?>>When the whole course ends</option><option value="week"<?php selected( $c->late_rule, 'week' ); ?>>When that week ends</option></select></label>
			<label>After the course ends<select name="after_end"><option value="read"<?php selected( $c->after_end, 'read' ); ?>>Everyone can still read and watch</option><option value="finished"<?php selected( $c->after_end, 'finished' ); ?>>Only students who finished can get in</option></select></label>
			<label>Finish this course first<select name="prereq"><option value="0">Nothing needed</option><?php foreach ( lit_rows( 'SELECT id, title FROM {courses} WHERE id <> %d ORDER BY title', $c->id ) as $o ) : ?><option value="<?php echo (int) $o->id; ?>"<?php selected( $c->prereq, $o->id ); ?>><?php echo esc_html( $o->title ); ?></option><?php endforeach; ?></select></label>
			<label class="tick"><input type="checkbox" name="in_order" value="1"<?php checked( $c->in_order ); ?>> Lessons must be done in order</label>
			<label class="tick"><input type="checkbox" name="enrol_open" value="1"<?php checked( $c->enrol_open ); ?>> New students can ask to join</label>
			<?php else : ?><p class="deadline">Dates, locking and publishing are set by an admin.</p><?php endif; ?>
			<div class="field"><span id="desc-l">About this course</span><?php $rich = array( 'description', $c->description, 'desc-l' ); require LIT_DIR . 'views/part-rich.php'; ?></div>
			<button class="btn">Save settings</button>
		</form>
		<?php if ( $admin ) : ?><details class="danger-zone"><summary>Delete this course</summary><form method="post" class="stack"><?php echo lit_nonce( 'delete_course' ); // phpcs:ignore ?><input type="hidden" name="course_id" value="<?php echo (int) $c->id; ?>"><p>This deletes every lesson, quiz and piece of student work on the course. It cannot be undone.</p><label>Type the course title to confirm<input name="confirm" autocomplete="off"></label><button class="btn btn-danger">Delete course</button></form></details><?php endif; ?>
	</aside>
	</div>
</div>
