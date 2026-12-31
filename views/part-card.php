<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$cn = lit_week_count( $c->id );
$ct = lit_teachers( $c->id );
$cs = lit_course_state( $c );
$when = 'rolling' === $c->schedule ? 'Start any time' : ( 'ended' === $cs ? 'Ended ' . lit_date( lit_course_end( $c ) - 60 ) : ( 'upcoming' === $cs ? 'Starts ' . lit_date( $c->starts_at ) : 'Running until ' . lit_date( lit_course_end( $c ) - 60 ) ) );
?>
<article class="card">
	<?php echo lit_thumb( $c, lit_course_minutes( $c->id ) ); // phpcs:ignore ?>
	<h3><a href="<?php echo esc_url( lit_url( 'courses/' . $c->slug ) ); ?>"><?php echo esc_html( $c->title ); ?></a></h3>
	<?php if ( $ct ) : ?><p class="by">With <?php echo esc_html( implode( ', ', array_slice( $ct, 0, 2 ) ) ); ?></p><?php endif; ?>
	<p class="meta"><?php echo esc_html( 7 === (int) $c->week_days ? lit_plural( $cn, 'week' ) : lit_plural( $cn * $c->week_days, 'day' ) ); ?><span><?php echo esc_html( $when ); ?></span></p>
</article>
