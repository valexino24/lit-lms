<?php
/** The courses on a path as steps. Needs $p; $g is lit_path_progress() for a member, or null for a visitor. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$GLOBALS['lit_step_path'] = $p;
$steps = $g ? $g['courses'] : array_map( function ( $c ) { return (object) array( 'slot' => lit_path_slot( $GLOBALS['lit_step_path'], null, $c->id ), 'c' => $c, 'e' => null, 'r' => null, 'done' => false, 'wait' => null, 'next' => null ); }, lit_path_courses( $p ) );
?>
<ol class="steps panel">
<?php foreach ( $steps as $n => $x ) :
	$link = ( $x->e && ! $x->wait ) || lit_is_staff( get_current_user_id() ) ? lit_url( 'learn/' . $x->c->slug ) : '';
	$say  = ! $g ? lit_size( $x->c->id ) : ( $x->done ? 'Finished' : ( $x->slot && time() < $x->slot->opens ? 'Opens ' . lit_date( $x->slot->opens ) . ( $x->wait ? ', once the one before it is finished' : '' ) : ( $x->wait ? 'Opens when you finish ' . $x->wait->title : $x->r['done'] . ' of ' . $x->r['total'] . ' done' ) ) );
	$shut = $g && ! $x->done && ( $x->wait || ( $x->slot && time() < $x->slot->opens ) );
?>
	<li class="<?php echo $x->done ? 'is-done' : ( $g && $x->next ? 'is-now' : ( $shut ? 'is-shut' : '' ) ); ?>"><span class="no"><?php echo $x->done ? lit_icon( 'check' ) : (int) $n + 1; // phpcs:ignore ?></span>
		<span class="what"><?php if ( $x->slot ) : ?><small class="wkline"><?php echo esc_html( lit_slot_line( $x->slot ) ); ?></small><?php endif; ?><b><?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $x->c->title ); ?></a><?php else : echo esc_html( $x->c->title ); endif; ?></b><small><?php echo esc_html( $say ); ?></small></span>
		<?php if ( $shut ) { echo lit_icon( 'lock' ); } elseif ( $x->next ) { echo '<a class="btn" href="' . esc_url( lit_url( 'learn/' . $x->c->slug . '/' . $x->next->id ) ) . '">' . ( $x->r['done'] ? 'Resume' : 'Start' ) . '</a>'; } // phpcs:ignore ?></li>
<?php endforeach; ?>
</ol>
