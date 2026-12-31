<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $c->title );
$uid   = get_current_user_id();
$items = lit_items( $c->id );
$r     = lit_report( $c->id, $uid, $items );
$end   = $preview ? lit_course_end( $c ) : lit_student_end( $c, $e );
$state = lit_course_state( $c, $e );
$group = $e && $e->group_id ? lit_row( 'groups', $e->group_id ) : null;
$next  = null;
foreach ( lit_weeks( $c->id ) as $n => $w ) {
	if ( $next || ! lit_week_state( $c, $w, $n + 1, $e )->submit ) { continue; }
	foreach ( $items as $i ) { if ( (int) $i->week_id === (int) $w->id && in_array( $r['status'][ $i->id ], array( 'todo', 'started', 'returned' ), true ) ) { $next = $i; break; } }
}
?>
<div class="wrap cpage">
	<div class="cmain">
		<?php $onpath = lit_path_of( $e ); if ( $onpath ) : ?><p class="crumb"><a href="<?php echo esc_url( lit_url( 'paths/' . $onpath[0]->slug ) ); ?>"><?php echo esc_html( $onpath[0]->title ); ?></a></p><?php endif; ?>
		<h1><?php echo esc_html( $c->title ); ?></h1>
		<?php if ( $group && $group->instructor_id ) : ?><p class="by">With <?php echo esc_html( lit_name( $group->instructor_id ) ); ?></p><?php endif; ?>
		<?php if ( ! $preview && $e->completed_at ) : ?><p class="flash flash-ok">Well done. You finished this course on <?php echo esc_html( lit_date( $e->completed_at ) ); ?>.<?php if ( $e->cert_code ) : ?> <a href="<?php echo esc_url( lit_url( 'certificate/' . $e->cert_code ) ); ?>">See your certificate</a><?php endif; ?></p>
		<?php elseif ( ! $preview && 'ended' === $state ) : ?><p class="flash flash-bad">This course closed on <?php echo esc_html( lit_close_date( $end ) ); ?>. Quizzes, assignments and exams no longer accept work.<?php echo 'read' === ( $onpath ? $onpath[0]->after_end : $c->after_end ) ? ' You can still read and watch everything.' : ' The material is only open to students who finished.'; ?></p><?php endif; ?>
		<div class="panel"><?php $now = 0; require LIT_DIR . 'views/part-contents.php'; ?></div>
	</div>
	<aside class="cside"><div class="panel"><?php echo lit_thumb( $c ); // phpcs:ignore ?><div class="pad">
		<?php if ( lit_can_edit( $c, $uid ) ) : ?><a class="btn wide" href="<?php echo esc_url( lit_url( 'manage/course/' . $c->id ) ); ?>">Edit course</a><?php endif; ?>
		<?php if ( ! $preview ) : ?>
		<div class="prog"><?php echo lit_bar( $r['percent'] ); // phpcs:ignore ?><span><?php echo (int) $r['percent']; ?>%</span></div>
		<?php if ( $next ) : ?><a class="btn wide" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug . '/' . $next->id ) ); ?>"><?php echo $r['done'] ? 'Resume' : 'Start'; ?></a><p class="mid">Next: <?php echo esc_html( $next->title ); ?></p><?php endif; ?>
		<?php endif; ?>
		<dl class="rows">
			<?php if ( $group ) : ?><div><dt>Learning group</dt><dd><?php echo esc_html( $group->name ); ?></dd></div><?php endif; ?>
			<?php if ( ! $preview ) : ?><div><dt>Done</dt><dd><?php echo esc_html( $r['done'] . ' of ' . $r['total'] ); ?></dd></div><?php endif; ?>
			<?php if ( null !== $r['average'] ) : ?><div><dt>Average score</dt><dd><?php echo esc_html( lit_score( $r['average'] ) ); ?></dd></div><?php endif; ?>
			<?php if ( $end ) : ?><div><dt><?php echo 'ended' === $state ? 'Closed' : 'Work closes'; ?></dt><dd><?php echo esc_html( lit_close_date( $end ) ); ?><?php echo $e && $e->extended_until && (int) $e->extended_until === $end ? '<br><small>You have extra time</small>' : ''; ?></dd></div><?php endif; ?>
		</dl>
	</div></div></aside>
</div>
