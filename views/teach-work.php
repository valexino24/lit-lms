<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$i = lit_row( 'items', $s->item_id );
$c = lit_row( 'courses', $s->course_id );
lit_set( lit_name( $s->user_id ) . ': ' . $i->title );
$last  = $s;
$quiz  = 'assignment' !== $i->type;
$data  = $quiz ? json_decode( $s->answers, true ) : null;
$marks = $quiz ? (array) json_decode( $s->marks, true ) : array();
$newer = (int) lit_val( 'SELECT COUNT(*) FROM {submissions} WHERE item_id = %d AND user_id = %d AND attempt > %d', $s->item_id, $s->user_id, $s->attempt );
$texts = $quiz ? array_filter( $data['questions'], function ( $q ) { return 'text' === $q['type']; } ) : array();
?>
<div class="wrap narrow item">
	<?php echo lit_goback( lit_url( 'teach' ) ); // phpcs:ignore ?>
	<h1><?php echo esc_html( lit_name( $s->user_id ) ); ?></h1>
	<p class="lede"><?php echo esc_html( $i->title . ', ' . $c->title ); ?>. Handed in <?php echo esc_html( lit_date( $s->submitted_at, true ) ); ?><?php echo $s->attempt > 1 ? ', attempt ' . (int) $s->attempt : ''; ?>. <a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id . '/' . $s->user_id ) ); ?>">See all their work</a></p>
	<?php if ( ! $quiz && trim( wp_strip_all_tags( $i->body ) ) ) : ?><details class="brief"><summary>What they were asked to do</summary><div class="prose"><?php echo lit_clean_html( $i->body ); // phpcs:ignore ?></div></details><?php endif; ?>
	<?php if ( ! $quiz ) { require LIT_DIR . 'views/part-work.php'; } ?>
	<?php if ( current_user_can( 'lit_manage' ) && lit_may_have_chance( $i, $s->user_id ) ) : ?><div class="flag chance"><p><?php echo esc_html( lit_name( $s->user_id ) ); ?> did not pass this exam. The pass mark is <?php echo (int) $i->pass_mark; ?>%.</p><?php echo lit_button( 'chance', array( 'item_id' => $i->id, 'user_id' => $s->user_id ), 'Give a second chance', 'btn', lit_name( $s->user_id ) . ' will be able to take ' . $i->title . ' one more time. Their first attempt is kept, and they will be told.' ); // phpcs:ignore ?></div>
	<?php elseif ( lit_has_chance( $i, $s->user_id ) ) : ?><p class="flag">They have a second chance at this exam and have not used it yet.</p><?php endif; ?>
	<?php if ( $newer ) : ?><p class="flag">The student has handed in a newer version of this.</p><?php endif; ?>
	<form method="post" class="stack mark">
		<?php echo lit_nonce( 'grade' ); // phpcs:ignore ?><input type="hidden" name="submission_id" value="<?php echo (int) $s->id; ?>">
		<?php if ( $quiz ) : foreach ( $texts as $n => $q ) : ?>
			<div class="written"><p><b><?php echo nl2br( esc_html( $q['q'] ) ); ?></b></p><div class="handed"><?php echo ! empty( $data['given'][ $n ] ) ? nl2br( esc_html( $data['given'][ $n ] ) ) : 'No answer'; ?></div>
			<label class="short">Marks out of <?php echo (int) $q['points']; ?><input type="number" inputmode="decimal" step="0.5" min="0" max="<?php echo (int) $q['points']; ?>" name="m[<?php echo (int) $n; ?>]" required value="<?php echo isset( $marks[ $n ] ) ? esc_attr( $marks[ $n ] ) : ''; ?>"></label></div>
		<?php endforeach; endif; ?>
		<label>Comments for <?php echo esc_html( strtok( lit_name( $s->user_id ), ' ' ) ); ?><textarea name="feedback" rows="5"><?php echo esc_textarea( $s->feedback ); ?></textarea></label>
		<?php if ( ! $quiz ) : ?>
		<label class="short">Score out of 100<input type="number" inputmode="decimal" name="score" min="0" max="100" value="<?php echo null === $s->score ? '' : esc_attr( (float) $s->score ); ?>"><small>The pass mark is <?php echo (int) $i->pass_mark; ?>.</small></label>
		<p class="acts"><button class="btn" name="decision" value="grade">Save score</button><button class="btn btn-line" name="decision" value="return">Send back for changes</button></p>
		<?php else : ?><p class="acts"><button class="btn">Save marks</button></p><?php endif; ?>
	</form>
	<?php if ( $quiz ) { $sub = $s; require LIT_DIR . 'views/part-answers.php'; } ?>
</div>
