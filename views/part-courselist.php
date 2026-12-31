<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="shelf">
<?php foreach ( $courses as $c ) : $state = lit_course_state( $c ); $n = (int) lit_val( 'SELECT COUNT(*) FROM {enrolments} WHERE course_id = %d', $c->id );
	$when = 'rolling' === $c->schedule ? 'Starts when each student joins' : ( $c->starts_at ? array( 'upcoming' => 'Starts ' . lit_date( $c->starts_at ), 'running' => 'Closes ' . lit_close_date( lit_course_end( $c ) ), 'ended' => 'Closed ' . lit_date( lit_course_end( $c ) - 60 ) )[ $state ] : 'No start date yet' );
	$tag = 'draft' === $c->status ? array( 'shut', 'Draft' ) : array( 'upcoming' => array( 'waiting', 'Upcoming' ), 'running' => array( 'done', 'Running' ), 'ended' => array( 'shut', 'Ended' ) )[ $state ]; ?>
	<article class="row panel link">
		<div class="pic"><?php echo lit_thumb( $c, 0, '(max-width:47.99rem) 94vw, 12rem' ); // phpcs:ignore ?></div>
		<div class="row-t"><h3><a href="<?php echo esc_url( lit_url( 'manage/course/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></h3><p class="meta"><?php echo esc_html( $when ); ?><span><?php echo esc_html( lit_plural( $n, 'student' ) ); ?></span></p></div>
		<span class="tag tag-<?php echo esc_attr( $tag[0] ); ?>"><?php echo esc_html( $tag[1] ); ?></span>
	</article>
<?php endforeach; ?>
</div>
