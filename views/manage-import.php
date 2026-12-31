<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Import a course' ); ?>
<div class="wrap narrow">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( 'manage/courses' ) ); ?>">Courses</a></p>
	<h1>Import a course</h1>
	<p class="lede">Bring in a course file you downloaded from here, or one Claude wrote for you. It arrives as a draft, so students see nothing until you publish.</p>
	<form method="post" enctype="multipart/form-data" class="stack"><?php echo lit_nonce( 'import_course' ); // phpcs:ignore ?>
		<label>Course file<input type="file" name="file" accept=".json,application/json"></label>
		<label>Or paste it here<textarea name="json" rows="8" spellcheck="false"></textarea></label>
		<button class="btn">Import course</button>
	</form>
	<h2>Asking Claude for a course file</h2>
	<p>Copy this into any Claude chat, then add your topic, notes or video transcript underneath.</p>
	<div class="copy"><textarea readonly rows="14"><?php echo esc_textarea( lit_course_prompt() ); ?></textarea><button type="button" class="btn btn-line" data-copy>Copy</button></div>
</div>
