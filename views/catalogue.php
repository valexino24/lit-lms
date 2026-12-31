<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Browse courses' );
$q       = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore
$like    = '%' . $GLOBALS['wpdb']->esc_like( $q ) . '%';
$courses = lit_rows( "SELECT * FROM {courses} c WHERE status = 'published' AND ( title LIKE %s OR summary LIKE %s OR EXISTS ( SELECT 1 FROM {weeks} w WHERE w.course_id = c.id AND w.title LIKE %s ) ) ORDER BY starts_at DESC", $like, $like, $like );
usort( $courses, 'lit_soonest' );
?>
<div class="wrap">
	<h1><?php echo $q ? 'Courses matching “' . esc_html( $q ) . '”' : 'Browse courses'; ?></h1>
	<?php $paths = lit_rows( "SELECT * FROM {paths} WHERE status = 'published' AND ( title LIKE %s OR summary LIKE %s ) ORDER BY starts_at", $like, $like ); ?>
	<?php $GLOBALS['lit_eager'] = 1;
	if ( ! $courses && ! $paths ) { echo $q ? lit_empty( 'search', 'Nothing matches that', 'Try a shorter word, or look through every course.', array( 'See every course' => 'courses' ) ) : lit_empty( 'courses', 'No courses are open yet', 'New courses will appear here. Please check back soon.', array( 'Go to the home page' => lit_home_url() ) ); } // phpcs:ignore ?>
	<?php if ( $paths ) : ?><h2>Learning paths</h2><div class="pathcards"><?php foreach ( $paths as $p ) { require LIT_DIR . 'views/part-pathcard.php'; } ?></div><?php if ( $courses ) : ?><h2>Single courses</h2><?php endif; endif; ?>
	<div class="cards"><?php foreach ( $courses as $c ) { require LIT_DIR . 'views/part-card.php'; } ?></div>
</div>
