<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$word  = strtolower( lit_type_name( $type ) );
lit_set( $i ? $i->title : 'Add ' . ( 'lesson' === $type || 'quiz' === $type ? 'a ' : 'an ' ) . $word );
$draft = $GLOBALS['lit_draft'] ?? array();
$quiz  = in_array( $type, array( 'quiz', 'exam' ), true );
$v     = function ( $k, $d = '' ) use ( $i, $draft ) { return $draft[ $k ] ?? ( $i ? $i->$k : $d ); };
$qs    = $draft['questions'] ?? ( $i ? lit_questions( $i ) : array() );
$back  = lit_url( 'manage/course/' . $c->id );
$tried = $i && $quiz ? (int) lit_val( 'SELECT COUNT(DISTINCT user_id) FROM {submissions} WHERE item_id = %d', $i->id ) : 0;
?>
<div class="wrap narrow">
	<?php echo lit_goback( $back . '#week-' . $w->id ); // phpcs:ignore ?>
	<h1><?php echo $i ? 'Edit ' . esc_html( $word ) : esc_html( $GLOBALS['lit_page']['title'] ); ?></h1>
	<form method="post" class="stack" id="itemform"><?php echo lit_nonce( 'save_item' ); // phpcs:ignore ?>
		<input type="hidden" name="item_id" value="<?php echo $i ? (int) $i->id : 0; ?>"><input type="hidden" name="week_id" value="<?php echo (int) $w->id; ?>"><input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<label>Title<input name="title" required maxlength="200" value="<?php echo esc_attr( $v( 'title' ) ); ?>"></label>
		<label>YouTube link<?php echo 'lesson' === $type ? '' : ' (optional)'; ?><input name="video" inputmode="url" placeholder="https://youtu.be/..." value="<?php echo esc_attr( strtok( (string) $v( 'video' ), '&' ) ); ?>"><small>Set the video to Unlisted on YouTube so only your students have the link.</small></label>
		<?php $clip = lit_clip( $v( 'video' ) ); ?>
		<div class="shorts">
		<label>Start video at<input name="video_start" placeholder="0:00" maxlength="9" value="<?php echo $clip[0] ? esc_attr( lit_clock( $clip[0] ) ) : ''; ?>"></label>
		<label>Stop video at<input name="video_end" placeholder="The end" maxlength="9" value="<?php echo $clip[1] ? esc_attr( lit_clock( $clip[1] ) ) : ''; ?>"></label>
		</div>
		<div class="field"><span id="body-l"><?php echo 'lesson' === $type ? 'Lesson notes' : ( 'assignment' === $type ? 'What students should do' : 'Instructions (optional)' ); ?></span><?php $rich = array( 'body', $v( 'body' ), 'body-l' ); require LIT_DIR . 'views/part-rich.php'; ?></div>
		<div class="shorts">
		<label>Minutes it takes<input type="number" inputmode="numeric" name="minutes" min="0" max="600" value="<?php echo (int) $v( 'minutes', 0 ); ?>"></label>
		<?php if ( 'lesson' !== $type ) : ?><label>Pass mark (%)<input type="number" inputmode="numeric" name="pass_mark" min="0" max="100" value="<?php echo (int) $v( 'pass_mark', 60 ); ?>"></label><?php endif; ?>
		<?php if ( $quiz ) : ?>
		<?php if ( 'exam' !== $type ) : ?><label>Attempts allowed<input type="number" inputmode="numeric" name="attempts" min="1" max="20" value="<?php echo (int) $v( 'attempts', 2 ); ?>"></label><?php endif; ?>
		<label>Time limit (minutes)<input type="number" inputmode="numeric" name="time_limit" min="0" max="300" value="<?php echo (int) $v( 'time_limit', 'exam' === $type ? 30 : 0 ); ?>"><small>0 means no limit.</small></label>
		<?php endif; ?>
		</div>
		<?php if ( 'exam' === $type ) : ?><p class="flag">Students take an exam once. If someone does not pass, you can give them a second chance from Student score.</p><?php endif; ?>
		<?php if ( $quiz ) : ?>
		<div class="shorts"><label>Questions each student gets<input type="number" inputmode="numeric" name="draw" min="0" max="200" value="<?php echo (int) $v( 'draw', 0 ); ?>"><small>0 means all of them. A smaller number picks at random from your list.</small></label></div>
		<label class="tick"><input type="checkbox" name="shuffle" value="1"<?php checked( $v( 'shuffle', 1 ) ); ?>> Mix up the order of questions and answers for each student</label>
		<?php endif; ?>
		<?php if ( $quiz || 'lesson' === $type ) : ?>
		<h2><?php echo $quiz ? 'Questions' : 'Lesson check (optional)'; ?></h2>
		<?php if ( ! $quiz ) : ?><p>Students must get these right before the lesson counts as done. They can try as often as they like. Each student gets the questions and answers in their own order.</p><?php endif; ?>
		<?php if ( $tried ) : ?><p class="flag"><?php echo esc_html( lit_plural( $tried, 'student' ) ); ?> already started this. Changes apply to new attempts only.</p><?php endif; ?>
		<div id="questions" data-questions="<?php echo esc_attr( wp_json_encode( $qs ) ); ?>"></div>
		<textarea name="questions" hidden><?php echo esc_textarea( wp_json_encode( $qs ) ); ?></textarea>
		<p class="acts"><label>Add a question<select id="newq"><?php foreach ( lit_question_types() as $k => $t ) : if ( ( 'text' === $k && ! $quiz ) || 'multi' === $k ) { continue; } ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t ); ?></option><?php endforeach; ?><option value="tf">True or false</option></select></label><button type="button" class="btn btn-line" data-addq>Add question</button></p>
		<?php endif; ?>
		<div class="savebar"><button class="btn">Save <?php echo esc_html( $word ); ?></button><a href="<?php echo esc_url( $back . '#week-' . $w->id ); ?>">Cancel</a></div>
	</form>
	<?php if ( $i ) : ?><div class="line"><?php echo lit_button( 'delete_item', array( 'item_id' => $i->id ), 'Delete this ' . $word, 'btn-link danger', 'This deletes it along with any student work on it. It cannot be undone.' ); // phpcs:ignore ?></div><?php endif; ?>
</div>
