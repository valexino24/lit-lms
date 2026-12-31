<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Create a course' ); $c = null; ?>
<div class="wrap narrow">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( 'manage/courses' ) ); ?>">Courses</a></p>
	<h1>Create a course</h1>
	<form method="post" class="stack"><?php echo lit_nonce( 'save_course' ); // phpcs:ignore ?><input type="hidden" name="enrol_open" value="1">
		<?php require LIT_DIR . 'views/part-coursefields.php'; ?>
		<label class="short">How many weeks?<input type="number" inputmode="numeric" name="weeks" min="1" max="30" value="2"><small>You can add or remove weeks later.</small></label>
		<button class="btn">Create course</button>
	</form>
</div>
