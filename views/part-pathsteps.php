<?php
/** The courses on a path as steps. Needs $p; $g is lit_path_progress() for a member, or null for a visitor. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$steps = $g ? $g['courses'] : array_map( function ( $c ) { return (object) array( 'c' => $c, 'e' => null, 'r' => null, 'done' => false, 'wait' => null, 'next' => null ); }, lit_path_courses( $p ) );
?>
<ol class="steps panel">
<?php foreach ( $steps as $n => $x ) :
	$link = ( $x->e && ! $x->wait ) || lit_is_staff( get_current_user_id() ) ? lit_url( 'learn/' . $x->c->slug ) : '';
	$say  = ! $g ? lit_plural( lit_week_count( $x->c->id ), 'week' ) : ( $x->done ? 'Finished' : ( $x->wait ? 'Opens when you finish ' . $x->wait->title : $x->r['done'] . ' of ' . $x->r['total'] . ' done' ) );
?>
	<li class="<?php echo $x->done ? 'is-done' : ( $g && $x->next ? 'is-now' : ( $x->wait ? 'is-shut' : '' ) ); ?>"><span class="no"><?php echo $x->done ? lit_icon( 'check' ) : (int) $n + 1; // phpcs:ignore ?></span>
		<span class="what"><b><?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $x->c->title ); ?></a><?php else : echo esc_html( $x->c->title ); endif; ?></b><small><?php echo esc_html( $say ); ?></small></span>
		<?php if ( $x->wait ) { echo lit_icon( 'lock' ); } elseif ( $x->next ) { echo '<a class="btn" href="' . esc_url( lit_url( 'learn/' . $x->c->slug . '/' . $x->next->id ) ) . '">' . ( $x->r['done'] ? 'Resume' : 'Start' ) . '</a>'; } // phpcs:ignore ?></li>
<?php endforeach; ?>
</ol>
