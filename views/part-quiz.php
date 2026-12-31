<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$word = 'exam' === $i->type ? 'exam' : 'quiz';
if ( ! $preview ) { lit_close_expired( $i, $uid ); }
$subs = $preview ? array() : lit_attempts( $i->id, $uid );
$last = $subs ? end( $subs ) : null;
list( $is, $best ) = lit_item_status( $i, $uid, null, array( $i->id => $subs ) );
$left    = $i->attempts - count( $subs );
$running = $last && 'started' === $last->status && $can;
$qs      = lit_questions( $i );
?>
<?php if ( $running || $preview ) :
	$data = $running ? json_decode( $last->answers, true ) : array( 'questions' => lit_paper( $i, 'preview' . $uid ) );
	$ends = $running && $i->time_limit ? $last->started_at + $i->time_limit * 60 : 0;
?>
<form method="post" class="quiz" id="quiz" data-draft="lit-<?php echo $running ? (int) $last->id : 0; ?>">
	<?php if ( $running ) { echo lit_nonce( 'submit_quiz' ); } // phpcs:ignore ?>
	<input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>">
	<?php if ( $ends ) : ?><p class="timer" data-left="<?php echo (int) max( 0, $ends - time() ); ?>" role="timer">Time left <b></b></p><?php endif; ?>
	<?php foreach ( $data['questions'] as $n => $q ) : ?>
	<fieldset>
		<legend><span><?php echo (int) $n + 1; ?></span> <?php echo nl2br( esc_html( $q['q'] ) ); ?></legend>
		<?php $given = array(); require LIT_DIR . 'views/part-inputs.php'; ?>
	</fieldset>
	<?php endforeach; ?>
</form>
<?php else : ?>
<div class="panelbox" id="result">
	<?php if ( $last && 'submitted' === $last->status ) : ?>
		<h2>Handed in</h2><p>Your instructor is marking your written answers. Your score will appear here.</p>
	<?php elseif ( $last && 'graded' === $last->status ) : ?>
		<p class="score <?php echo $best >= $i->pass_mark ? 'pass' : 'fail'; ?>"><b><?php echo esc_html( lit_score( $best ) ); ?></b><span><?php echo $best >= $i->pass_mark ? 'Passed' : 'Not passed yet'; ?>. The pass mark is <?php echo (int) $i->pass_mark; ?>%.</span></p>
		<?php if ( $last->feedback ) : ?><blockquote><?php echo nl2br( esc_html( $last->feedback ) ); ?><?php if ( $last->graded_by ) : ?><cite><?php echo esc_html( lit_name( $last->graded_by ) ); ?></cite><?php endif; ?></blockquote><?php endif; ?>
	<?php elseif ( $qs ) : ?>
		<dl class="rows">
			<div><dt>Questions</dt><dd><?php echo (int) ( $i->draw && $i->draw < count( $qs ) ? $i->draw : count( $qs ) ); ?></dd></div>
			<div><dt>Pass mark</dt><dd><?php echo (int) $i->pass_mark; ?>%</dd></div>
			<div><dt>Attempts</dt><dd><?php echo (int) $i->attempts; ?></dd></div>
			<div><dt>Time limit</dt><dd><?php echo $i->time_limit ? esc_html( lit_plural( $i->time_limit, 'minute' ) ) : 'None'; ?></dd></div>
		</dl>
	<?php endif; ?>
	<?php $may = $can && $left > 0 && $qs && 'done' !== $is && ( ! $last || 'graded' === $last->status ); ?>
	<?php if ( $may ) : ?>
		<?php if ( $i->time_limit ) : ?><p>The clock starts when you press the button and does not stop if you leave the page.</p><?php endif; ?>
		<?php echo lit_button( 'start_quiz', array( 'item_id' => $i->id ), $last ? 'Try again (' . lit_plural( $left, 'attempt' ) . ' left)' : 'Start ' . $word, 'btn' ); // phpcs:ignore ?>
	<?php elseif ( ! $qs ) : ?><p>No questions have been added yet.</p>
	<?php elseif ( ! $st->submit && 'done' !== $is ) : ?><p class="closed"><?php echo lit_icon( 'lock' ); // phpcs:ignore ?> This <?php echo esc_html( $word ); ?> closed on <?php echo esc_html( lit_close_date( $st->closes ) ); ?>.</p>
	<?php elseif ( $last && 'failed' === $is ) : ?><p>You have used all your attempts. Speak to your instructor if you need another.</p>
	<?php endif; ?>
</div>
<?php
	// Answers are only shown once they can no longer help with another attempt.
	if ( $last && 'graded' === $last->status && $last->marks && ! $may ) :
		$sub = $last; require LIT_DIR . 'views/part-answers.php';
	endif;
?>
<?php endif; ?>
