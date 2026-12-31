<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$v = function ( $k, $d = '' ) use ( $c ) { return $c ? $c->$k : $d; };
?>
<label>Course title<input name="title" required maxlength="200" value="<?php echo esc_attr( $v( 'title' ) ); ?>"></label>
<label>One-line summary<textarea name="summary" rows="2"><?php echo esc_textarea( $v( 'summary' ) ); ?></textarea><small>Shown on the course card.</small></label>
<fieldset class="choice"><legend>When does it start?</legend>
	<label class="tick"><input type="radio" name="schedule" value="cohort"<?php checked( $v( 'schedule', 'cohort' ), 'cohort' ); ?>> <span><b>Everyone together</b>, on one start date</span></label>
	<label class="tick"><input type="radio" name="schedule" value="rolling"<?php checked( $v( 'schedule', 'cohort' ), 'rolling' ); ?>> <span><b>Whenever a student joins</b>. Their week 1 is the day they join</span></label>
</fieldset>
<label class="short" data-if="cohort">Start date<input type="date" name="start_date" value="<?php echo $c && $c->starts_at ? esc_attr( wp_date( 'Y-m-d', (int) $c->starts_at ) ) : ''; ?>"><small>Week 1 opens at midnight at the start of this day (<?php echo esc_html( wp_timezone_string() ); ?> time).</small></label>
