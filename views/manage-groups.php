<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Learning groups' );
$teachers = get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) );
$groups   = lit_rows( 'SELECT g.*, (SELECT COUNT(*) FROM {enrolments} e WHERE e.group_id = g.id) AS n FROM {groups} g WHERE g.course_id = %d AND g.path_id = 0 ORDER BY g.name', $c->id );
$groups[] = null;
?>
<div class="wrap narrow">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( 'manage/course/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></p>
	<h1>Learning groups</h1>
	<p class="lede">An instructor sees and marks the work of students in their own groups. New students go into the smallest group, and you can move them from the student's page.</p>
	<?php foreach ( lit_paths_with( $c->id ) as $p ) : ?><p class="flag">Students who take this course through <a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>#team"><?php echo esc_html( $p->title ); ?></a> get their instructor from the path.</p><?php endforeach; ?>
	<?php foreach ( $groups as $g ) : ?>
	<?php if ( ! $g ) : ?><h2>Add a group</h2><?php endif; ?>
	<div class="grouprow"><form method="post" class="bar"><?php echo lit_nonce( 'save_group' ); // phpcs:ignore ?><input type="hidden" name="course_id" value="<?php echo (int) $c->id; ?>"><input type="hidden" name="group_id" value="<?php echo $g ? (int) $g->id : 0; ?>">
		<label>Group name<input name="name" required value="<?php echo $g ? esc_attr( $g->name ) : ''; ?>"></label>
		<label>Instructor<select name="instructor_id"><option value="0">Not chosen</option><?php foreach ( $teachers as $t ) : ?><option value="<?php echo (int) $t->ID; ?>"<?php selected( $g ? $g->instructor_id : 0, $t->ID ); ?>><?php echo esc_html( $t->display_name ); ?></option><?php endforeach; ?></select></label>
		<button class="btn<?php echo $g ? ' btn-line' : ''; ?>"><?php echo $g ? 'Save' : 'Add group'; ?></button></form>
		<?php if ( $g ) : ?><div class="line"><?php echo esc_html( lit_plural( $g->n, 'student' ) ); ?> <?php echo lit_button( 'delete_group', array( 'group_id' => $g->id ), 'Delete group', 'btn-link danger', 'Students stay on the course but will have no group.' ); // phpcs:ignore ?></div><?php endif; ?>
	</div>
	<?php endforeach; ?>
</div>
