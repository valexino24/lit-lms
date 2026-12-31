<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Editing' );
$uid     = get_current_user_id();
$courses = array_filter( lit_rows( 'SELECT * FROM {courses} ORDER BY starts_at DESC, id DESC' ), function ( $c ) use ( $uid ) { return lit_can_edit( $c, $uid ); } );
$paths   = array_filter( lit_rows( 'SELECT * FROM {paths} ORDER BY title' ), function ( $p ) use ( $uid ) { return lit_can_edit_path( $p, $uid ); } );
?>
<div class="wrap">
	<h1>Editing</h1>
	<?php if ( ! $courses && ! $paths ) : ?><?php echo lit_empty( 'editing', 'Nothing to edit yet', 'An admin can let you edit a course or a learning path, and it will appear here. You can still read every lesson.', array( 'Look through the courses' => 'courses' ) ); // phpcs:ignore ?><?php endif; ?>
	<?php if ( $paths ) : ?><h2>Learning paths</h2><ul class="items list"><?php foreach ( $paths as $p ) : ?><li><a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>"><span class="dot"><?php echo lit_icon( 'cap' ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $p->title ); ?></b><small><?php echo esc_html( lit_plural( count( lit_path_courses( $p ) ), 'course' ) ); ?></small></span></a></li><?php endforeach; ?></ul><?php endif; ?>
	<?php if ( $courses ) : ?><h2>Courses</h2><?php require LIT_DIR . 'views/part-courselist.php'; endif; ?>
</div>
