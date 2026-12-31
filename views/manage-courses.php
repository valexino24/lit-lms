<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Courses' ); $courses = lit_rows( 'SELECT * FROM {courses} ORDER BY starts_at DESC, id DESC' ); ?>
<div class="wrap">
	<div class="headrow"><h1>Courses</h1><p class="acts"><a class="btn" href="<?php echo esc_url( lit_url( 'manage/new' ) ); ?>">Create a course</a><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/import' ) ); ?>">Import a course</a></p></div>
	<?php if ( ! $courses ) : ?><p class="lede">You have no courses yet.</p><?php endif; ?>
	<?php require LIT_DIR . 'views/part-courselist.php'; ?>
</div>
