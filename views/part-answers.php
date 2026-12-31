<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$data  = json_decode( $sub->answers, true );
$marks = (array) json_decode( $sub->marks, true );
?>
<h2>Answers</h2>
<ol class="answers">
<?php foreach ( $data['questions'] as $n => $q ) : $a = $data['given'][ $n ] ?? null; $m = $marks[ $n ] ?? null; $good = $m && (float) $m >= $q['points']; ?>
	<li><p><b><?php echo nl2br( esc_html( $q['q'] ) ); ?></b> <span class="pts"><?php echo null === $m ? 'Not marked' : esc_html( rtrim( rtrim( number_format( $m, 1 ), '0' ), '.' ) . ' of ' . $q['points'] ); ?></span></p>
	<?php if ( 'text' === $q['type'] ) : ?><blockquote><?php echo $a ? nl2br( esc_html( $a ) ) : 'No answer'; ?></blockquote>
	<?php elseif ( 'blank' === $q['type'] ) : ?><ul><li class="<?php echo $good ? 'right' : 'wrong'; ?>"><?php echo $a ? esc_html( $a ) : 'No answer'; ?></li><?php if ( ! $good ) : ?><li class="right"><?php echo esc_html( $q['accept'][0] ); ?> <em>correct answer</em></li><?php endif; ?></ul>
	<?php elseif ( 'order' === $q['type'] ) : ?><ul><?php foreach ( $q['options'] as $o => $t ) : $at = (int) ( $a[ array_search( $o, $q['show'], true ) ] ?? 0 ); ?><li class="<?php echo $at === $o + 1 ? 'right' : 'wrong'; ?>"><?php echo (int) $o + 1; ?>. <?php echo esc_html( $t ); ?><?php echo $at === $o + 1 ? '' : ' <em>' . ( $at ? 'you put this at ' . (int) $at : 'no answer' ) . '</em>'; ?></li><?php endforeach; ?></ul>
	<?php elseif ( 'match' === $q['type'] ) : ?><ul><?php foreach ( $q['pairs'] as $o => $p ) : $s = $q['show'][ (int) ( $a[ $o ] ?? 0 ) - 1 ] ?? -1; ?><li class="<?php echo $s === $o ? 'right' : 'wrong'; ?>"><?php echo esc_html( $p[0] . ': ' . $p[1] ); ?><?php echo $s === $o ? '' : ' <em>' . ( $s >= 0 ? 'you chose ' . esc_html( $q['pairs'][ $s ][1] ) : 'no answer' ) . '</em>'; ?></li><?php endforeach; ?></ul>
	<?php else : ?><ul><?php foreach ( $q['options'] as $o => $t ) : $right = in_array( $o, $q['correct'], true ); $chose = in_array( $o, (array) $a, true ); ?>
		<li class="<?php echo $right ? 'right' : ( $chose ? 'wrong' : '' ); ?>"><?php echo esc_html( $t ); ?><?php echo $chose ? ' <em>' . ( $right ? 'chosen, correct' : 'chosen' ) . '</em>' : ( $right ? ' <em>correct answer</em>' : '' ); ?></li>
	<?php endforeach; ?></ul><?php endif; ?>
	<?php if ( ! empty( $q['why'] ) ) : ?><p class="why"><?php echo nl2br( esc_html( $q['why'] ) ); ?></p><?php endif; ?></li>
<?php endforeach; ?>
</ol>
