<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$cs = lit_course_state( $c );
$when = 'rolling' === $c->schedule ? 'Start any time' : ( 'ended' === $cs ? 'Ended ' . lit_date( lit_course_end( $c ) - 60 ) : ( 'upcoming' === $cs ? 'Starts ' . lit_date( $c->starts_at ) : 'Running until ' . lit_date( lit_course_end( $c ) - 60 ) ) );
$wp = lit_weekly_path( $c->id );
if ( $wp ) { $when = 'Week ' . lit_path_slot( $wp, null, $c->id )->no . ' of ' . $wp->title; }
?>
<article class="card">
	<?php echo lit_thumb( $c, lit_course_minutes( $c->id ) ); // phpcs:ignore ?>
	<h3><a href="<?php echo esc_url( lit_url( 'courses/' . $c->slug ) ); ?>"><?php echo esc_html( $c->title ); ?></a></h3>
	<p class="meta"><?php echo esc_html( lit_size( $c->id ) ); ?><span><?php echo esc_html( $when ); ?></span></p>
</article>
