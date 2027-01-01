<?php
/** The list of weeks and lessons. Used on the course page and beside each lesson. Needs $c, $e, $preview; $now is the item on screen. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$now   = $now ?? 0;
$cw    = lit_weeks( $c->id );
$ci    = lit_items( $c->id );
$cr    = lit_report( $c->id, get_current_user_id(), $ci );
$cend  = $preview ? 0 : lit_student_end( $c, $e );
$cur   = 0;
$word  = lit_part_word( $c->id, $e );
foreach ( $cw as $k => $x ) { if ( lit_week_state( $c, $x, $k + 1, $e )->open ) { $cur = $k; } }
foreach ( $ci as $x ) { if ( (int) $x->id === (int) $now ) { foreach ( $cw as $k => $y ) { if ( (int) $y->id === (int) $x->week_id ) { $cur = $k; } } } }
?>
<?php foreach ( $cw as $k => $x ) :
	$xs = lit_week_state( $c, $x, $k + 1, $e );
	$li = array_filter( $ci, function ( $i ) use ( $x ) { return (int) $i->week_id === (int) $x->id; } );
	$dn = count( array_filter( $li, function ( $i ) use ( $cr ) { return 'done' === $cr['status'][ $i->id ]; } ) );
	$tt = 'Week ' . ( $k + 1 ) === $x->title ? '' : $x->title;
	if ( ! $xs->open && ! $preview ) : ?>
<div class="wk shut"><div class="wk-h"><span><small><?php echo esc_html( $word . ' ' . ( (int) $k + 1 ) ); ?></small><?php echo esc_html( $tt ); ?><em><?php echo $xs->shut ? 'Closed' : ( $xs->wait ? 'Opens when you finish ' . esc_html( $xs->wait->title ) : ( $xs->held || ! $xs->opens || $xs->opens <= time() ? 'Your instructor will open this' : 'Opens ' . esc_html( lit_date( $xs->opens ) ) ) ); ?></em></span><?php echo lit_icon( 'lock' ); // phpcs:ignore ?></div></div>
	<?php else : ?>
<details class="wk"<?php echo $k === $cur ? ' open' : ''; ?>><summary><span><small><?php echo esc_html( $word . ' ' . ( (int) $k + 1 ) ); ?></small><?php echo esc_html( $tt ); ?><?php if ( ! $preview ) : ?><em><?php echo esc_html( $dn . ' of ' . count( $li ) . ' done' ); if ( $xs->submit && $xs->closes < $cend ) { echo ', closes ' . esc_html( lit_close_date( $xs->closes ) ); } elseif ( ! $xs->submit && ! $xs->ended ) { echo ', work closed'; } ?></em><?php endif; ?></span><?php echo lit_icon( 'down' ); // phpcs:ignore ?></summary>
	<ul class="toc">
	<?php foreach ( $li as $i ) : $is = $cr['status'][ $i->id ]; ?>
		<li><a href="<?php echo esc_url( lit_url( 'learn/' . $c->slug . '/' . $i->id ) ); ?>"<?php echo (int) $i->id === (int) $now ? ' aria-current="page"' : ''; ?> class="is-<?php echo esc_attr( $is ); ?>"><?php echo lit_icon( 'done' === $is ? 'check' : $i->type ); // phpcs:ignore ?><span><?php echo esc_html( $i->title ); ?><small><?php echo esc_html( lit_type_name( $i->type ) . ( $i->minutes ? ', ' . $i->minutes . ' min' : '' ) ); ?></small></span>
		<?php if ( ! $preview ) { if ( 'todo' === $is && ! $xs->submit && 'lesson' !== $i->type ) { echo '<span class="tag tag-shut">Closed</span>'; } elseif ( 'todo' !== $is && ( 'done' !== $is || null !== $cr['score'][ $i->id ] ) ) { echo 'done' === $is ? '<span class="tag tag-done">' . esc_html( lit_score( $cr['score'][ $i->id ] ) ) . '</span>' : lit_tag( $is ); } } // phpcs:ignore ?></a></li>
	<?php endforeach; ?>
	<?php if ( ! $li ) : ?><li class="none">Nothing has been added to this week yet.</li><?php endif; ?>
	</ul>
</details>
	<?php endif; ?>
<?php endforeach; ?>
