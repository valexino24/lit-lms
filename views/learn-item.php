<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $i->title, 'player' );
$uid  = get_current_user_id();
$back = lit_url( 'learn/' . $c->slug );
// The next item this student can reach.
$next = null; $hit = false;
$all  = lit_weeks( $c->id );
foreach ( lit_items( $c->id ) as $x ) {
	if ( $hit ) {
		foreach ( $all as $wn => $xw ) { if ( (int) $xw->id === (int) $x->week_id && ( $preview || lit_week_state( $c, $xw, $wn + 1, $e )->open ) ) { $next = $x; } }
		break;
	}
	if ( (int) $x->id === (int) $i->id ) { $hit = true; }
}
$can = ! $preview && $st->submit;
?>
<div class="play-grid">
<div class="stage">
	<div class="stage-back"><?php echo lit_goback( $back, false ); // phpcs:ignore ?></div>
	<?php echo lit_video( $i->video, $i->title ); // phpcs:ignore ?>
	<div class="item">
	<p class="meta"><?php echo esc_html( $c->title ); ?><?php if ( lit_week_count( $c->id ) > 1 || 'Week' === lit_part_word( $c->id, $e ) ) : ?><span><?php echo esc_html( lit_part_word( $c->id, $e ) . ' ' . (int) $no ); ?></span><?php endif; ?></p>
	<h1><?php echo esc_html( $i->title ); ?></h1>
	<?php if ( ! $preview && $e && $e->group_id ) { echo lit_assigned( (int) lit_val( 'SELECT instructor_id FROM {groups} WHERE id = %d', $e->group_id ) ); } // phpcs:ignore ?>
	<p class="meta"><?php echo esc_html( lit_type_name( $i->type ) ); ?><?php echo $i->minutes ? '<span>' . esc_html( lit_plural( $i->minutes, 'minute' ) ) . '</span>' : ''; ?></p>
	<?php if ( lit_can_edit( $c, $uid ) ) : ?><p><a href="<?php echo esc_url( lit_url( 'manage/item/' . $i->id ) ); ?>">Edit this <?php echo esc_html( strtolower( lit_type_name( $i->type ) ) ); ?></a></p><?php endif; ?>
	<?php if ( trim( wp_strip_all_tags( $i->body ) ) ) : ?><div class="prose"><?php echo lit_clean_html( $i->body ); // phpcs:ignore ?></div><?php endif; ?>

	<?php $is = ''; $paper = array(); if ( 'lesson' === $i->type ) : list( $is ) = lit_item_status( $i, $uid ); ?>
		<?php
		$paper = lit_questions( $i ) ? lit_paper( $i, lit_check_seed( $i->id, $uid ) ) : array();
		$chk   = $GLOBALS['lit_check'] ?? null;
		$given = $chk['given'] ?? array();
		if ( $paper && ( $preview || ( $can && 'done' !== $is ) ) ) : ?>
		<form method="post" class="quiz check" id="check"><?php if ( ! $preview ) { echo lit_nonce( 'lesson_done' ); } // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><input type="hidden" name="then" value="<?php echo $next ? (int) $next->id : 0; ?>">
			<h2>Test your knowledge</h2>
			<p class="lead"><?php echo esc_html( lit_plural( count( $paper ), 'quick question' ) . ' from this lesson. Get ' . ( 1 === count( $paper ) ? 'it' : 'them all' ) . ' right to move on.' ); ?></p>
			<?php if ( $chk ) : $miss = array_map( function ( $n ) { return $n + 1; }, array_keys( $chk['marks'], 0, true ) ); $bad = count( $miss ); $tail = array_pop( $miss ); ?><p class="flash flash-bad" role="alert" data-problem="<?php echo esc_attr( $bad === count( $chk['marks'] ) ? ( 1 === $bad ? 'That answer is not right yet' : 'None of them are right yet' ) : 'You got ' . ( count( $chk['marks'] ) - $bad ) . ' of ' . count( $chk['marks'] ) . ' right' ); ?>" data-to=".miss">Have another look at <?php echo esc_html( ( 1 === $bad ? 'question ' : 'questions ' ) . ( $miss ? implode( ', ', $miss ) . ' and ' : '' ) . $tail ); ?>. The answer is in the video or the notes above, and you can try as many times as you need.</p><?php endif; ?>
			<?php foreach ( $paper as $n => $q ) : ?><fieldset<?php echo $chk && 0 === $chk['marks'][ $n ] ? ' class="miss"' : ''; ?>><legend><span><?php echo (int) $n + 1; ?></span> <?php echo nl2br( esc_html( $q['q'] ) ); ?></legend><?php require LIT_DIR . 'views/part-inputs.php'; ?></fieldset><?php endforeach; ?>
		</form>
		<?php elseif ( $can && 'done' !== $is ) : ?>
		<form method="post" id="lessondone"><?php echo lit_nonce( 'lesson_done' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><input type="hidden" name="then" value="<?php echo $next ? (int) $next->id : 0; ?>"></form>
		<?php elseif ( 'done' === $is ) : ?><div class="finish"><div class="donemark"><?php echo lit_icon( 'check' ); // phpcs:ignore ?> You have done this lesson.<?php if ( $can ) { echo ' ' . lit_button( 'lesson_done', array( 'item_id' => $i->id, 'undo' => 1 ), 'Undo', 'btn-link' ); } // phpcs:ignore ?></div></div><?php endif; ?>
	<?php elseif ( 'assignment' === $i->type ) : require LIT_DIR . 'views/part-assignment.php'; ?>
	<?php else : require LIT_DIR . 'views/part-quiz.php'; ?>
	<?php endif; ?>
	<?php if ( 'exam' !== $i->type ) { require LIT_DIR . 'views/part-talk.php'; } ?>
</div>
	<?php require LIT_DIR . 'views/part-nextbar.php'; ?>
</div>
<aside class="contents" aria-label="Course contents"><h2>Contents</h2><?php $now = $i->id; require LIT_DIR . 'views/part-contents.php'; ?></aside>
</div>
