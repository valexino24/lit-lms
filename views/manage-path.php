<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $p->title );
$list = lit_path_courses( $p );
$in   = array_map( function ( $c ) { return (int) $c->id; }, $list );
$rest = array_filter( lit_rows( 'SELECT id, title, status FROM {courses} ORDER BY title' ), function ( $c ) use ( $in ) { return ! in_array( (int) $c->id, $in, true ); } );
$who  = lit_rows( 'SELECT * FROM {path_members} WHERE path_id = %d AND joined_at > 0 ORDER BY joined_at', $p->id );
$live = 'published' === $p->status;
$admin = current_user_can( 'lit_manage' );
$team = lit_path_instructors( $p );
$staff = get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) );
$load = array_count_values( array_map( 'intval', wp_list_pluck( $who, 'instructor_id' ) ) );
$free = $team ? array_filter( $who, function ( $m ) { return ! $m->instructor_id; } ) : array();
?>
<div class="wrap">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( $admin ? 'manage/paths' : 'teach/editing' ) ); ?>"><?php echo $admin ? 'Learning paths' : 'Editing'; ?></a></p>
	<div class="headrow"><h1><?php echo esc_html( $p->title ); ?></h1><div class="acts"><?php echo ! $admin ? '' : ( $live ? lit_button( 'publish_path', array( 'path_id' => $p->id, 'to' => 'draft' ), 'Unpublish', 'btn btn-line', 'New students will not be able to see it. Students already on it keep their place.' ) : lit_button( 'publish_path', array( 'path_id' => $p->id, 'to' => 'published' ), 'Publish', 'btn' ) ); // phpcs:ignore ?></div></div>
	<p class="lede"><?php echo $live ? 'Published.' : 'Draft. Students cannot see it yet.'; ?> <a href="<?php echo esc_url( lit_url( 'paths/' . $p->slug ) ); ?>">See the page</a></p>
	<div class="build">
	<div>
		<section class="bweek" id="courses"><header><div><h2>Courses, in order</h2></div></header>
			<ul class="items"><?php foreach ( $list as $n => $c ) : ?>
				<li class="edit"><a href="<?php echo esc_url( lit_url( 'manage/course/' . $c->id ) ); ?>"><span class="dot"><?php echo (int) $n + 1; ?></span><span class="what"><b><?php echo esc_html( $c->title ); ?></b><small><?php echo esc_html( lit_plural( lit_week_count( $c->id ), 'week' ) . ( 'draft' === $c->status ? ', draft' : '' ) ); ?></small></span></a><div class="tools"><?php
					if ( $n ) { echo lit_button( 'path_course', array( 'path_id' => $p->id, 'course_id' => $c->id, 'do' => 'up' ), lit_icon( 'up' ) . '<span class="sr">Move up</span>', 'btn-icon' ); } // phpcs:ignore
					if ( $n < count( $list ) - 1 ) { echo lit_button( 'path_course', array( 'path_id' => $p->id, 'course_id' => $c->id, 'do' => 'down' ), lit_icon( 'down' ) . '<span class="sr">Move down</span>', 'btn-icon' ); } // phpcs:ignore
					if ( $admin ) echo lit_button( 'path_course', array( 'path_id' => $p->id, 'course_id' => $c->id, 'do' => 'remove' ), 'Remove', 'btn-link danger', $who ? 'Students on this path will no longer need this course. Any work they have done on it is kept.' : '' ); // phpcs:ignore
				?></div></li><?php endforeach; ?></ul>
			<?php if ( $admin && $rest ) : ?><form method="post" class="bar pad"><?php echo lit_nonce( 'path_course' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>"><input type="hidden" name="do" value="add"><label>Add a course<select name="course_id"><?php foreach ( $rest as $c ) : ?><option value="<?php echo (int) $c->id; ?>"><?php echo esc_html( $c->title . ( 'draft' === $c->status ? ' (draft)' : '' ) ); ?></option><?php endforeach; ?></select></label><button class="btn btn-line">Add course</button></form><?php endif; ?>
		</section>
		<?php if ( $admin ) : ?>
		<section class="bweek" id="team"><header><div><h2>Instructors</h2><p>They mark the work and answer the questions of their own students, on every course in this path.</p></div></header>
			<form method="post" class="stack pad"><?php echo lit_nonce( 'path_team' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>">
				<fieldset><legend class="sr">Who teaches on this path</legend><?php foreach ( $staff as $t ) : $on = in_array( (int) $t->ID, $team, true ); ?><label class="tick"><input type="checkbox" name="instructors[]" value="<?php echo (int) $t->ID; ?>"<?php checked( $on ); ?>> <span><?php echo esc_html( $t->display_name ); ?><?php echo $on ? ' <small>' . esc_html( lit_plural( $load[ $t->ID ] ?? 0, 'student' ) ) . '</small>' : ''; ?></span></label><?php endforeach; ?></fieldset>
				<label>Who gets which student?<select name="placing"><option value="even"<?php selected( $p->placing, 'even' ); ?>>Share them out evenly</option><option value="choose"<?php selected( $p->placing, 'choose' ); ?>>I choose for each student</option></select></label>
				<div class="acts"><button class="btn btn-line">Save instructors</button><a href="<?php echo esc_url( lit_url( 'manage/people' ) ); ?>">Add a new instructor under People</a></div>
			</form>
		</section>
		<?php $kind = 'path'; $ref = $p; require LIT_DIR . 'views/part-editors.php'; ?>
		<section class="bweek" id="students"><header><div><h2>Students</h2><p><?php echo esc_html( lit_plural( count( $who ), 'student' ) ); ?></p></div></header>
			<?php if ( $free ) : ?><form method="post" class="stack pad"><?php echo lit_nonce( 'path_assign' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>"><fieldset><legend><?php echo esc_html( lit_plural( count( $free ), 'student' ) ); ?> without an instructor</legend><?php foreach ( $free as $m ) : ?><label class="tick"><input type="checkbox" name="members[]" value="<?php echo (int) $m->id; ?>"> <span><?php echo esc_html( lit_name( $m->user_id ) ); ?></span></label><?php endforeach; ?></fieldset><div class="bar"><label>Give the ticked students to<select name="instructor_id"><?php foreach ( $team as $t ) : ?><option value="<?php echo (int) $t; ?>"><?php echo esc_html( lit_name( $t ) ); ?></option><?php endforeach; ?></select></label><button class="btn">Assign</button></div></form><?php endif; ?>
			<ul class="items"><?php foreach ( $who as $m ) : $g = lit_path_progress( $p, $m ); ?>
				<li class="person"><div><span class="what"><b><?php echo esc_html( lit_name( $m->user_id ) ); ?></b><small><?php echo esc_html( $g['done'] . ' of ' . lit_plural( $g['total'], 'course' ) . ( $g['now'] ? ', now on ' . $g['now']->title : '' ) . ( $m->instructor_id ? ', with ' . lit_name( $m->instructor_id ) : ( $team ? ', no instructor yet' : '' ) ) ); ?></small></span><span class="meter"><i style="width:<?php echo (int) $g['percent']; ?>%"></i></span><?php if ( $m->cert_code ) : ?><a class="tag tag-done" href="<?php echo esc_url( lit_url( 'certificate/' . $m->cert_code ) ); ?>">Certificate</a><?php elseif ( $m->completed_at ) : ?><span class="tag tag-done">Finished</span><?php endif; ?>
				<details class="more-menu"><summary>Change</summary>
					<form method="post" class="bar"><?php echo lit_nonce( 'path_student' ); // phpcs:ignore ?><input type="hidden" name="member_id" value="<?php echo (int) $m->id; ?>"><label>Extra time, until the end of<input type="date" name="extended_until" value="<?php echo $m->extended_until ? esc_attr( wp_date( 'Y-m-d', $m->extended_until - 60 ) ) : ''; ?>"></label><?php if ( $team ) : ?><label>Instructor<select name="instructor_id"><?php if ( 'choose' === $p->placing ) : ?><option value="0">Not chosen</option><?php endif; ?><?php foreach ( $team as $t ) : ?><option value="<?php echo (int) $t; ?>"<?php selected( $m->instructor_id, $t ); ?>><?php echo esc_html( lit_name( $t ) ); ?></option><?php endforeach; ?></select></label><?php endif; ?><button class="btn btn-line">Save</button></form>
					<?php echo lit_button( 'path_student', array( 'member_id' => $m->id, 'remove' => 1 ), 'Take off this path', 'btn-link danger', 'This takes ' . lit_name( $m->user_id ) . ' off the learning path. Work they have done is kept.' ); // phpcs:ignore ?></details></div></li>
			<?php endforeach; ?></ul>
			<form method="post" class="bar pad"><?php echo lit_nonce( 'path_add_student' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>"><label>Add students by email<textarea name="email" rows="2" required></textarea><small>One email on each line.</small></label><?php if ( $team ) : ?><label>Instructor<select name="instructor_id"><option value="0"><?php echo 'even' === $p->placing ? 'Share out evenly' : 'Choose later'; ?></option><?php foreach ( $team as $t ) : ?><option value="<?php echo (int) $t; ?>"><?php echo esc_html( lit_name( $t ) ); ?></option><?php endforeach; ?></select></label><?php endif; ?><button class="btn btn-line">Add to path</button></form>
			<?php $rest = $live ? count( lit_path_others( $p ) ) : 0; if ( $rest ) : ?><div class="pad"><?php echo lit_button( 'path_add_student', array( 'path_id' => $p->id, 'everyone' => 1 ), 'Add all ' . lit_plural( $rest, 'other student' ), 'btn-link', 'This puts every student who is not on ' . $p->title . ' yet onto it, and tells them.' ); // phpcs:ignore ?></div><?php endif; ?>
		</section>
		<?php endif; ?>
	</div>
	<aside><h2>Path settings</h2>
		<form method="post" enctype="multipart/form-data" class="stack"><?php echo lit_nonce( 'save_path' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>">
			<?php if ( $admin ) : require LIT_DIR . 'views/part-pathfields.php'; ?>
			<label>After it ends<select name="after_end"><option value="read"<?php selected( $p->after_end, 'read' ); ?>>Everyone can still read and watch</option><option value="finished"<?php selected( $p->after_end, 'finished' ); ?>>Only students who finished can get in</option></select></label>
			<?php else : ?><label>Name of the path<input name="title" required maxlength="200" value="<?php echo esc_attr( $p->title ); ?>"></label><label>One-line summary<textarea name="summary" rows="2"><?php echo esc_textarea( $p->summary ); ?></textarea></label><p class="deadline">Dates, courses, students and publishing are set by an admin.</p><?php endif; ?>
			<label>Picture<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
			<?php if ( $p->image ) : ?><div class="thumb"><img src="<?php echo esc_url( lit_img( $p->image ) ); ?>" alt=""><label class="tick"><input type="checkbox" name="clear_image" value="1"> Remove</label></div><?php endif; ?>
			<?php if ( $admin ) : ?><label class="tick"><input type="checkbox" name="enrol_open" value="1"<?php checked( $p->enrol_open ); ?>> Open to new students</label><?php endif; ?>
			<label>What the certificate says about this path<textarea name="cert_text" rows="4" maxlength="320" placeholder="<?php echo esc_attr( lit_cert_highlight( $p ) ); ?>"><?php echo esc_textarea( $p->cert_text ); ?></textarea><small>One or two sentences on what students learned. The name of the path and the date are added for you. Leave it empty to list the courses. <a href="<?php echo esc_url( lit_url( 'manage/certificate/' . $p->id ) ); ?>">Preview the certificate</a></small></label>
			<div class="field"><span id="desc-l">About this path</span><?php $rich = array( 'description', $p->description, 'desc-l' ); require LIT_DIR . 'views/part-rich.php'; ?></div>
			<button class="btn">Save settings</button>
		</form>
		<?php if ( $admin ) : ?><details class="danger-zone"><summary>Delete this path</summary><form method="post" class="stack"><?php echo lit_nonce( 'delete_path' ); // phpcs:ignore ?><input type="hidden" name="path_id" value="<?php echo (int) $p->id; ?>"><p>The courses stay. Students lose their place on the path, and certificates it gave stop working.</p><label>Type the name of the path to confirm<input name="confirm" autocomplete="off"></label><button class="btn btn-danger">Delete path</button></form></details><?php endif; ?>
	</aside>
	</div>
</div>
