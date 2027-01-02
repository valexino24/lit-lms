<?php
/** The bar that stays at the foot of the lesson: where you are, and the one thing to do next. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$list = lit_items( $c->id );
$at   = 0;
foreach ( $list as $n => $x ) { if ( (int) $x->id === (int) $i->id ) { $at = $n; } }
$x    = lit_path_of( $e );
$go   = '';
$say  = '';
$link = function ( $url, $text ) use ( $i, $next ) { return '<a class="btn" href="' . esc_url( $url ) . '" data-go data-load="' . lit_loading_word( $next ) . '">' . $text . '</a>'; };
$to     = array( 'lesson' => 'Go to next lesson', 'quiz' => 'Go to the quiz', 'assignment' => 'Go to the assignment', 'exam' => 'Go to the assessment' );
$onward = $next ? $to[ $next->type ] : ( 'lesson' === $i->type ? 'Finish this lesson' : 'Continue' );
$load   = lit_loading_word( $next );
$onto = function () use ( $next, $c, $e, $x, $preview, $link, $onward ) {
	if ( $next ) { return $link( lit_url( 'learn/' . $c->slug . '/' . $next->id ), $onward ); }
	$url = $preview ? lit_url( 'learn/' . $c->slug ) : lit_after_course( $c, $e );
	return $link( $url, $x ? ( false !== strpos( $url, '/learn/' ) || false !== strpos( $url, 'lit=learn' ) ? 'Next course' : 'Back to the path' ) : 'Back to the course' );
};
if ( 'lesson' === $i->type ) {
	if ( ! $can || 'done' === $is ) { $go = $onto(); }
	elseif ( $paper ) { $go = '<button class="btn" form="check" data-go data-load="' . $load . '">' . $onward . '</button>'; }
	else { $go = '<button class="btn" form="lessondone" data-go data-load="' . $load . '">' . $onward . '</button>'; }
} elseif ( 'assignment' === $i->type ) {
	if ( ! $preview && ( ! $form || ( $last && 'returned' !== $last->status ) ) ) { $go = $onto(); }
	elseif ( $form ) { $go = '<button class="btn" form="work" data-go>Hand in assignment</button>'; }
} elseif ( $running ) { $go = '<button class="btn" form="quiz" data-go>Hand in ' . esc_html( $word ) . '</button>'; }
elseif ( ( $last && ( empty( $may ) || 'exam' === $i->type ) ) || $preview ) { $go = $onto(); }
if ( $preview && ! $go ) { $go = $onto(); }
if ( ! $go && $can ) { $say = 'lesson' === $i->type ? '' : 'Finish this ' . strtolower( lit_type_name( $i->type ) ) . ' to go on.'; }
$lessons = array_values( array_filter( $list, function ( $x ) { return 'lesson' === $x->type; } ) );
$place   = lit_type_name( $i->type );
foreach ( $lessons as $n => $x ) { if ( (int) $x->id === (int) $i->id ) { $place = 'Lesson ' . ( $n + 1 ) . ' of ' . count( $lessons ); } }
?>
<div class="nextbar"><div>
	<?php if ( ! $at ) : ?><a class="prev prev-top" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>"><?php echo lit_arrow(); // phpcs:ignore ?><span>Course page</span></a><?php else : ?><a class="prev" data-load="Loading previous page" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug . '/' . $list[ $at - 1 ]->id ) ); ?>"><?php echo lit_arrow(); // phpcs:ignore ?><span>Previous</span></a><?php endif; ?>
	<p><b><?php echo esc_html( $place ); ?></b><?php if ( $next ) : ?><span>Next: <?php echo esc_html( $next->title ); ?></span><?php endif; ?></p>
	<?php echo $go ? $go : '<small>' . esc_html( $say ) . '</small>'; // phpcs:ignore ?>
</div></div>
