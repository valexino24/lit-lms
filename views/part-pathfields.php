<?php
/** Fields shared by the new and edit screens. Needs $p, which may be null. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$v = function ( $k, $d = '' ) use ( $p ) { return $p ? $p->$k : $d; };
?>
<label>Name of the path<input name="title" required maxlength="200" value="<?php echo esc_attr( $v( 'title' ) ); ?>"></label>
<label>One-line summary<textarea name="summary" rows="2"><?php echo esc_textarea( $v( 'summary' ) ); ?></textarea></label>
<fieldset class="choice"><legend>Time frame</legend>
	<label class="tick"><input type="radio" name="schedule" value="cohort"<?php checked( $v( 'schedule', 'cohort' ), 'cohort' ); ?>> <span><b>Same dates for everyone</b></span></label>
	<label class="tick"><input type="radio" name="schedule" value="rolling"<?php checked( $v( 'schedule', 'cohort' ), 'rolling' ); ?>> <span><b>A number of days</b> from when each student joins</span></label>
</fieldset>
<div class="shorts" data-if="cohort"><label>Starts<input type="date" name="start_date" value="<?php echo $v( 'starts_at' ) ? esc_attr( wp_date( 'Y-m-d', (int) $v( 'starts_at' ) ) ) : ''; ?>"></label><label>Last day for work<input type="date" name="end_date" value="<?php echo $v( 'ends_at' ) ? esc_attr( wp_date( 'Y-m-d', $v( 'ends_at' ) - 60 ) ) : ''; ?>"></label></div>
<label class="short" data-if="rolling">Days to finish<input type="number" inputmode="numeric" name="days" min="1" max="1000" value="<?php echo (int) $v( 'days', 60 ); ?>"></label>
<p class="deadline">The dates and locks set on each course do not apply to students on this path. Only this time frame does.</p>
<label>When does the next course open?<select name="pace"><option value="finish"<?php selected( $v( 'pace', 'finish' ), 'finish' ); ?>>As soon as the one before is finished</option><option value="spread"<?php selected( $v( 'pace', 'finish' ), 'spread' ); ?>>Week by week, shared evenly over the time frame</option></select></label>
<label>How do students get on it?<select name="joining"><option value="approve"<?php selected( $v( 'joining', 'approve' ), 'approve' ); ?>>They ask, you approve</option><option value="auto"<?php selected( $v( 'joining', 'approve' ), 'auto' ); ?>>They enroll themselves</option><option value="everyone"<?php selected( $v( 'joining', 'approve' ), 'everyone' ); ?>>Everyone who signs up</option></select><small>The last two need no approval. Whichever you choose, you can still add students yourself.</small></label>
