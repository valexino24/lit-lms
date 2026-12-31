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
	<?php if ( ! $courses ) : ?><p class="lede"><?php echo $q ? 'Nothing matches that. Try a shorter word, or <a href="' . esc_url( lit_url( 'courses' ) ) . '">see every course</a>.' : 'No courses are open yet. Check back soon.'; ?></p><?php endif; ?>
	<?php $paths = lit_rows( "SELECT * FROM {paths} WHERE status = 'published' AND ( title LIKE %s OR summary LIKE %s ) ORDER BY starts_at", $like, $like ); ?>
	<?php if ( $paths ) : ?><h2>Learning paths</h2><div class="pathcards"><?php foreach ( $paths as $p ) { require LIT_DIR . 'views/part-pathcard.php'; } ?></div><h2>Single courses</h2><?php endif; ?>
	<div class="cards"><?php foreach ( $courses as $c ) { require LIT_DIR . 'views/part-card.php'; } ?></div>
</div>
