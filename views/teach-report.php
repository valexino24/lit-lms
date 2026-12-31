<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Report: ' . $c->title );
$all = current_user_can( 'lit_manage' );
$r   = lit_course_report( $c, get_current_user_id() );
$n   = count( $r['students'] );
?>
<div class="wrap"><p class="crumb"><a href="<?php echo esc_url( lit_url( $all ? 'manage/course/' . $c->id : 'teach/students/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></p>
	<div class="headrow"><h1>Report</h1><?php if ( $all ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/results/' . $c->id ) ); ?>">Download results</a><?php endif; ?></div>
	<div class="todo"><div><b><?php echo (int) $n; ?></b><span><?php echo 1 === $n ? 'student' : 'students'; ?></span></div><div><b><?php echo (int) $r['finished']; ?></b><span>finished</span></div><div><b><?php echo null === $r['average'] ? '0' : esc_html( lit_score( $r['average'] ) ); ?></b><span>average score</span></div><div><b><?php echo (int) $r['risk']; ?></b><span>falling behind</span></div></div>
	<?php if ( $r['risk'] && $all ) : ?><p><a href="<?php echo esc_url( lit_url( 'teach/message', array( 'to' => 'behind-' . $c->id ) ) ); ?>">Write to everyone with work left to do</a></p><?php endif; ?>
	<h2>Students</h2>
	<ul class="items list"><?php foreach ( $r['students'] as $x ) : ?><li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id . '/' . $x->e->user_id ) ); ?>"><span class="what"><b><?php echo esc_html( lit_name( $x->e->user_id ) ); ?></b><small>Last seen: <?php echo esc_html( lit_seen( $x->e->user_id ) ); ?><?php echo $x->due ? ', ' . (int) $x->due . ' to do now' : ''; ?></small></span><span class="meter"><i style="width:<?php echo (int) $x->r['percent']; ?>%"></i></span><span class="when"><?php echo esc_html( $x->r['done'] . ' of ' . $x->r['total'] ); ?><?php echo null !== $x->r['average'] ? '<br>' . esc_html( lit_score( $x->r['average'] ) ) : ''; ?></span><?php echo $x->e->paused_at ? '<span class="tag tag-shut">Paused</span>' : ( $x->e->completed_at ? '<span class="tag tag-done">Finished</span>' : ( $x->risk ? '<span class="tag tag-failed">Falling behind</span>' : '' ) ); ?></a></li><?php endforeach; ?></ul>
	<?php if ( ! $n ) : ?><?php echo lit_empty( 'students', 'No students on this course yet', 'Progress and marks appear here once people start learning.', array(), true ); // phpcs:ignore ?><?php endif; ?>
	<h2>Lessons and tests</h2>
	<ul class="items list"><?php foreach ( $r['items'] as $x ) : $pc = $n ? (int) round( 100 * $x->done / $n ) : 0; ?><li><div><span class="dot"><?php echo lit_icon( $x->item->type ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $x->item->title ); ?></b><small>Week <?php echo (int) $x->item->week_no; ?></small></span><span class="meter"><i style="width:<?php echo (int) $pc; ?>%"></i></span><span class="when"><?php echo (int) $pc; ?>% done<?php echo $x->scores ? '<br>' . esc_html( lit_score( array_sum( $x->scores ) / count( $x->scores ) ) ) . ' average' : ''; ?></span></div></li><?php endforeach; ?></ul>
</div>
