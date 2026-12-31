<?php
/** The bar that stays at the foot of the lesson: where you are, and the one thing to do next. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$list = lit_items( $c->id );
$at   = 0;
foreach ( $list as $n => $x ) { if ( (int) $x->id === (int) $i->id ) { $at = $n; } }
$x    = lit_path_of( $e );
$go   = '';
$say  = '';
$link = function ( $url, $text ) { return '<a class="btn" href="' . esc_url( $url ) . '" data-go>' . $text . '</a>'; };
$onto = function () use ( $next, $c, $e, $x, $preview, $link ) {
	if ( $next ) { return $link( lit_url( 'learn/' . $c->slug . '/' . $next->id ), 'Next' ); }
	$url = $preview ? lit_url( 'learn/' . $c->slug ) : lit_after_course( $c, $e );
	return $link( $url, $x ? ( false !== strpos( $url, '/learn/' ) || false !== strpos( $url, 'lit=learn' ) ? 'Next course' : 'Back to the path' ) : 'Back to the course' );
};
if ( 'lesson' === $i->type ) {
	if ( ! $can || 'done' === $is ) { $go = $onto(); }
	elseif ( $paper ) { $go = '<button class="btn" form="check" data-go>Check and continue</button>'; }
	else { $go = '<button class="btn" form="lessondone" data-go>Mark as done and continue</button>'; }
} elseif ( 'assignment' === $i->type ) {
	if ( ! $preview && ( ! $form || ( $last && 'returned' !== $last->status ) ) ) { $go = $onto(); }
	elseif ( $form ) { $go = '<button class="btn" form="work" data-go>Hand in assignment</button>'; }
} elseif ( $running ) { $go = '<button class="btn" form="quiz" data-go>Hand in ' . esc_html( $word ) . '</button>'; }
elseif ( ( $last && empty( $may ) ) || $preview ) { $go = $onto(); }
if ( $preview && ! $go ) { $go = $onto(); }
if ( ! $go && $can ) { $say = 'lesson' === $i->type ? '' : 'Finish this ' . strtolower( lit_type_name( $i->type ) ) . ' to go on.'; }
?>
<div class="nextbar"><div>
	<?php if ( $at ) : ?><a class="prev" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug . '/' . $list[ $at - 1 ]->id ) ); ?>"><?php echo lit_icon( 'back' ); // phpcs:ignore ?><span>Previous</span></a><?php endif; ?>
	<p><b><?php echo (int) $at + 1; ?> of <?php echo count( $list ); ?></b><?php if ( $next ) : ?><span>Next: <?php echo esc_html( $next->title ); ?></span><?php endif; ?></p>
	<?php echo $go ? $go : '<small>' . esc_html( $say ) . '</small>'; // phpcs:ignore ?>
</div></div>
