<?php
/** One instructor: what they teach, with tick lists to change it. Needs $id. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$u = get_userdata( $id );
$x = lit_instructor_summary( $id );
lit_set( lit_name( $id ) );
$paths   = lit_rows( 'SELECT * FROM {paths} ORDER BY title' );
$courses = lit_rows( 'SELECT * FROM {courses} ORDER BY title' );
$on_p    = array_map( 'intval', wp_list_pluck( $x->paths, 'id' ) );
$on_c    = lit_courses_taught( $id );
?>
<div class="wrap narrow">
	<?php echo lit_goback( lit_url( 'manage/instructors' ) ); // phpcs:ignore ?>
	<div class="headrow"><h1 class="named"><?php echo lit_avatar( $id ); // phpcs:ignore ?><?php echo esc_html( lit_name( $id ) ); ?></h1><?php if ( lit_is_off( $id ) ) : ?><span class="tag tag-failed">Suspended</span><?php endif; ?></div>
	<p class="lede"><a href="mailto:<?php echo esc_attr( $u->user_email ); ?>"><?php echo esc_html( $u->user_email ); ?></a>. Last seen: <?php echo esc_html( lcfirst( lit_seen( $id ) ) ); ?>.</p>
	<div class="todo"><a href="<?php echo esc_url( lit_url( 'students', array( 'teacher' => $id ) ) ); ?>"><b><?php echo (int) $x->students; ?></b><span><?php echo 1 === $x->students ? 'student' : 'students'; ?></span></a><div><b><?php echo (int) $x->mark; ?></b><span>to mark</span></div><a href="<?php echo esc_url( lit_url( 'questions', array( 'show' => 'wait', 'teacher' => $id ) ) ); ?>"><b><?php echo (int) $x->wait; ?></b><span>questions waiting</span></a></div>
	<form method="post"><?php echo lit_nonce( 'teach_list' ); // phpcs:ignore ?><input type="hidden" name="user_id" value="<?php echo (int) $id; ?>">
		<section class="bweek"><header><div><h2>Learning paths</h2><p>They teach every course on the paths you tick.</p></div></header>
			<?php if ( $paths ) : ?><fieldset class="pad picks"><legend class="sr">Learning paths</legend><?php foreach ( $paths as $p ) : ?><label class="tick"><input type="checkbox" name="paths[]" value="<?php echo (int) $p->id; ?>"<?php checked( in_array( (int) $p->id, $on_p, true ) ); ?>> <span><?php echo esc_html( $p->title ); ?> <small><?php echo esc_html( lit_plural( count( lit_path_courses( $p ) ), 'course' ) . ( 'draft' === $p->status ? ', draft' : '' ) ); ?></small></span></label><?php endforeach; ?></fieldset>
			<?php else : ?><p class="pad">No learning paths yet. <a href="<?php echo esc_url( lit_url( 'manage/newpath' ) ); ?>">Create one</a></p><?php endif; ?></section>
		<section class="bweek"><header><div><h2>Courses</h2><p>For students who enroll in the course by itself.</p></div></header>
			<?php if ( $courses ) : ?><fieldset class="pad picks"><legend class="sr">Courses</legend><?php foreach ( $courses as $c ) : ?><label class="tick"><input type="checkbox" name="courses[]" value="<?php echo (int) $c->id; ?>"<?php checked( in_array( (int) $c->id, $on_c, true ) ); ?>> <span><?php echo esc_html( $c->title ); ?><?php echo 'draft' === $c->status ? ' <small>draft</small>' : ''; ?></span></label><?php endforeach; ?></fieldset>
			<?php else : ?><p class="pad">No courses yet. <a href="<?php echo esc_url( lit_url( 'manage/new' ) ); ?>">Create one</a></p><?php endif; ?></section>
		<button class="btn">Save</button>
	</form>
	<section class="bweek ava"><header><div><h2>Avatar</h2><p>Their students see this. Choosing one replaces any picture they uploaded.</p></div></header><div class="pad"><?php echo lit_face_picker( $id ); // phpcs:ignore ?></div></section>
	<div class="acct"><?php echo lit_suspend_button( $id ) . lit_delete_person_button( $id ); // phpcs:ignore ?></div>
</div>
