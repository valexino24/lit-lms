<?php
/** One learning path on the home page or in the catalogue. Needs $p. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$pc = lit_path_courses( $p );
$ps = lit_path_state( $p );
$when = 'rolling' === $p->schedule ? ( lit_path_weeks( $p ) ? 'Starts the day you join' : lit_plural( $p->days, 'day' ) . ' from when you join' ) : ( 'ended' === $ps ? 'Ended ' . lit_date( $p->ends_at - 60 ) : lit_date( $p->starts_at ) . ' to ' . lit_date( $p->ends_at - 60 ) );
?>
<article class="pathcard panel">
	<?php echo lit_thumb( $p, array_sum( array_map( function ( $c ) { return lit_course_minutes( $c->id ); }, $pc ) ) ); // phpcs:ignore ?>
	<div class="pad">
		<h3><a href="<?php echo esc_url( lit_url( 'paths/' . $p->slug ) ); ?>"><?php echo esc_html( $p->title ); ?></a></h3>
		<p class="meta"><?php echo esc_html( lit_plural( count( $pc ), 'course' ) . ( lit_path_weeks( $p ) ? ' over ' . lit_plural( lit_path_weeks( $p ), 'week' ) : '' ) ); ?><span><?php echo esc_html( $when ); ?></span></p>
		<?php if ( $p->summary ) : ?><p><?php echo esc_html( $p->summary ); ?></p><?php endif; ?>
		<ol><?php foreach ( array_slice( $pc, 0, 4 ) as $c ) : ?><li><?php echo esc_html( $c->title ); ?></li><?php endforeach; ?></ol>
		<?php if ( count( $pc ) > 4 ) : ?><p class="meta">and <?php echo count( $pc ) - 4; ?> more</p><?php endif; ?>
	</div>
</article>
