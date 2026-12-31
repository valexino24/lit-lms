<?php
/** The answer boxes for one question. Needs $q, $n, and $given when showing a check again. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$old = $given[ $n ] ?? null;
$nm  = 'a[' . (int) $n . ']';
$pick = function ( $name, $max, $labels, $sel, $label ) {
	$h = '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '"><option value="">Choose</option>';
	for ( $at = 1; $at <= $max; $at++ ) { $h .= '<option value="' . $at . '"' . selected( (int) $sel, $at, false ) . '>' . esc_html( $labels ? $labels[ $at - 1 ] : $at ) . '</option>'; }
	return $h . '</select>';
};
if ( 'text' === $q['type'] ) : ?><textarea name="<?php echo esc_attr( $nm ); ?>" rows="6" aria-label="Your answer" placeholder="Write your answer"></textarea><small>Your instructor marks this one, out of <?php echo (int) $q['points']; ?>.</small>
<?php elseif ( 'blank' === $q['type'] ) : ?><input type="text" name="<?php echo esc_attr( $nm ); ?>" autocomplete="off" aria-label="Your answer" placeholder="Type the missing word" value="<?php echo esc_attr( (string) $old ); ?>">
<?php elseif ( 'order' === $q['type'] ) : ?><small>Give each one its place, starting with 1.</small><?php foreach ( $q['show'] as $at => $true ) : ?><div class="pairrow"><span><?php echo esc_html( $q['options'][ $true ] ); ?></span><?php echo $pick( $nm . '[' . $at . ']', count( $q['show'] ), null, $old[ $at ] ?? 0, 'Place for ' . $q['options'][ $true ] ); // phpcs:ignore ?></div><?php endforeach; ?>
<?php elseif ( 'match' === $q['type'] ) : $right = array_map( function ( $x ) use ( $q ) { return $q['pairs'][ $x ][1]; }, $q['show'] ); foreach ( $q['pairs'] as $at => $p ) : ?><div class="pairrow"><span><?php echo esc_html( $p[0] ); ?></span><?php echo $pick( $nm . '[' . $at . ']', count( $right ), $right, $old[ $at ] ?? 0, 'Match for ' . $p[0] ); // phpcs:ignore ?></div><?php endforeach; ?>
<?php else : ?><?php if ( 'multi' === $q['type'] ) : ?><small>Choose every answer that is right.</small><?php endif; ?><?php foreach ( $q['options'] as $o => $t ) : ?><label class="opt"><input type="<?php echo 'multi' === $q['type'] ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr( $nm . ( 'multi' === $q['type'] ? '[]' : '' ) ); ?>" value="<?php echo (int) $o; ?>"<?php checked( in_array( $o, (array) $old, true ) ); ?>><span><?php echo esc_html( $t ); ?></span></label><?php endforeach; ?>
<?php endif; ?>
