<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Create a learning path' ); $p = null; ?>
<div class="wrap narrow">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( 'manage/paths' ) ); ?>">Learning paths</a></p>
	<h1>Create a learning path</h1>
	<form method="post" class="stack"><?php echo lit_nonce( 'save_path' ); // phpcs:ignore ?>
		<?php require LIT_DIR . 'views/part-pathfields.php'; ?>
		<fieldset><legend>Courses to include</legend><?php foreach ( lit_rows( 'SELECT * FROM {courses} ORDER BY starts_at, id' ) as $c ) : ?><label class="tick"><input type="checkbox" name="courses[]" value="<?php echo (int) $c->id; ?>"> <span><?php echo esc_html( $c->title ); ?><?php echo 'draft' === $c->status ? ' <small>draft</small>' : ''; ?></span></label><?php endforeach; ?><small>You can change the order on the next screen.</small></fieldset>
		<?php $staff = get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) ); ?>
		<fieldset><legend>Instructors</legend><?php foreach ( $staff as $t ) : ?><label class="tick"><input type="checkbox" name="instructors[]" value="<?php echo (int) $t->ID; ?>"> <span><?php echo esc_html( $t->display_name ); ?></span></label><?php endforeach; ?><small>Students are shared out evenly between them. You can change this on the next screen.</small></fieldset>
		<button class="btn">Create learning path</button>
	</form>
</div>
