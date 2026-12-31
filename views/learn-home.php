<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'My learning' );
$uid  = get_current_user_id();
$mine = lit_rows( "SELECT c.*, e.id AS eid FROM {enrolments} e JOIN {courses} c ON c.id = e.course_id WHERE e.user_id = %d AND e.path_id = 0 AND c.status = 'published' ORDER BY e.enrolled_at DESC", $uid );
$more = array_filter( lit_rows( "SELECT * FROM {courses} WHERE status = 'published' AND id NOT IN (SELECT course_id FROM {enrolments} WHERE user_id = %d)", $uid ), 'lit_can_enrol' );
$sets = array( 'running' => array(), 'upcoming' => array(), 'ended' => array() );
foreach ( $mine as $c ) { $e = lit_row( 'enrolments', $c->eid ); $sets[ $e->completed_at ? 'ended' : lit_course_state( $c, $e ) ][] = array( $c, $e ); }
$onpath = lit_rows( 'SELECT * FROM {path_members} WHERE user_id = %d AND joined_at > 0 ORDER BY completed_at > 0, joined_at DESC', $uid );
$paths  = array_filter( lit_rows( "SELECT * FROM {paths} WHERE status = 'published' ORDER BY starts_at" ), function ( $p ) use ( $uid ) { return lit_can_join( $p ) && ! lit_member( $p->id, $uid ); } );
if ( lit_is_staff( $uid ) ) { $more = array(); $paths = array(); } // Staff open courses from the catalogue. They do not enroll.
if ( 'manual' === lit_join_rule() ) { $more = array(); }
$paths = array_filter( $paths, function ( $p ) { return 'manual' !== lit_join_rule( $p ); } );
$names = array( 'running' => 'Continue learning', 'upcoming' => 'Starting soon', 'ended' => 'Finished and closed' );
?>
<div class="wrap">
	<h1>Welcome, <?php echo esc_html( strtok( wp_get_current_user()->display_name, ' ' ) ); ?></h1>
	<?php foreach ( $onpath as $m ) : $p = lit_path( $m->path_id ); if ( ! $p ) { continue; } $g = lit_path_progress( $p, $m ); ?>
	<section class="mypath"><div class="headrow"><div><p class="by">Learning path</p><h2><a href="<?php echo esc_url( lit_url( 'paths/' . $p->slug ) ); ?>"><?php echo esc_html( $p->title ); ?></a></h2><p class="meta"><?php echo esc_html( $g['done'] . ' of ' . lit_plural( $g['total'], 'course' ) . ' finished' ); ?><?php if ( ! $m->completed_at ) : ?><span><?php echo esc_html( 'upcoming' === lit_path_state( $p, $m ) ? 'Starts ' . lit_date( lit_path_start( $p, $m ) ) : 'Finish by ' . lit_date( lit_path_end( $p, $m ) - 60 ) ); ?></span><?php endif; ?></p></div><?php if ( $m->cert_code ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'certificate/' . $m->cert_code ) ); ?>">Certificate</a><?php endif; ?></div>
	<?php echo lit_bar( $g['percent'] ); // phpcs:ignore ?>
	<?php require LIT_DIR . 'views/part-pathsteps.php'; ?></section>
	<?php endforeach; ?>
	<?php if ( ! $mine && ! $onpath ) : ?><?php
		if ( lit_is_staff( $uid ) ) { echo lit_empty( 'instructors', 'This page is for students', 'You teach or manage here, so you do not enroll in courses. You can open any lesson from the course list.', array( current_user_can( 'lit_manage' ) ? 'Go to the dashboard' : 'Go to my learning groups' => current_user_can( 'lit_manage' ) ? 'manage' : 'teach/students', 'Browse courses' => 'courses' ) ); } // phpcs:ignore
		elseif ( $more || $paths ) { echo lit_empty( 'courses', 'You are not enrolled in a course yet', 'Choose one below to get started. Your lessons, dates and progress will appear here.', array( 'See what you can join' => '#join' ) ); } // phpcs:ignore
		else { echo lit_empty( 'waiting', 'Your first course is on its way', 'An admin or instructor will add you to one. You will get an email, and it will appear here.', array( 'Look through the courses' => 'courses' ) ); } // phpcs:ignore
	?><?php endif; ?>
	<?php foreach ( $sets as $state => $list ) : if ( ! $list ) { continue; } ?>
	<h2><?php echo esc_html( $names[ $state ] ); ?></h2>
	<div class="shelf">
	<?php foreach ( $list as list( $c, $e ) ) :
		$items = lit_items( $c->id );
		$r     = lit_report( $c->id, $uid, $items );
		$end   = lit_student_end( $c, $e );
		$next  = null;
		$coming = 0;
		$weeks = array();
		foreach ( lit_weeks( $c->id ) as $n => $w ) { $weeks[ $w->id ] = lit_week_state( $c, $w, $n + 1, $e ); }
		foreach ( $items as $i ) { if ( $weeks[ $i->week_id ]->submit && in_array( $r['status'][ $i->id ], array( 'todo', 'started', 'returned' ), true ) ) { $next = $i; break; } }
		foreach ( $weeks as $st ) { if ( ! $st->open && ! $st->held && $st->opens > time() ) { $coming = $st->opens; break; } }
		$link  = lit_url( 'learn/' . $c->slug );
		$t     = lit_teachers( $c->id );
	?>
	<article class="row panel">
		<a class="pic" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true"><?php echo lit_thumb( $c, 0, '(max-width:47.99rem) 94vw, 16rem' ); // phpcs:ignore ?></a>
		<div class="row-t">
			<h3><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $c->title ); ?></a></h3>
			<?php if ( $t ) : ?><p class="by">With <?php echo esc_html( implode( ', ', $t ) ); ?></p><?php endif; ?>
			<div class="prog"><?php echo lit_bar( $r['percent'] ); // phpcs:ignore ?><span><?php echo esc_html( $r['done'] . ' of ' . $r['total'] ); ?></span></div>
			<p class="meta"><?php
			if ( $e->paused_at ) { echo 'Your access is paused. Speak to your instructor.'; }
			elseif ( $e->completed_at ) { echo 'Finished ' . esc_html( lit_date( $e->completed_at ) ); }
			elseif ( 'ended' === $state ) { echo 'Closed ' . esc_html( lit_date( $end - 60 ) ); }
			elseif ( 'upcoming' === $state ) { echo 'Starts ' . esc_html( lit_date( lit_course_start( $c, $e ) ) ); }
			elseif ( $next ) { echo ( 'returned' === $r['status'][ $next->id ] ? 'Needs changes: ' : 'Next: ' ) . esc_html( $next->title ) . '<span>Closes in ' . esc_html( lit_until( $end ) ) . '</span>'; }
			else { echo $coming ? 'You are up to date. The next week opens ' . esc_html( lit_date( $coming ) ) : 'Nothing to do right now'; }
			?></p>
		</div>
		<?php if ( $e->paused_at ) : ?><span class="tag tag-shut">Paused</span><?php elseif ( $e->cert_code ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'certificate/' . $e->cert_code ) ); ?>">Certificate</a><?php else : ?><a class="btn<?php echo $next ? '' : ' btn-line'; ?>" href="<?php echo esc_url( $next ? lit_url( 'learn/' . $c->slug . '/' . $next->id ) : $link ); ?>"><?php echo $next ? ( $r['done'] ? 'Resume' : 'Start' ) : 'Open'; ?></a><?php endif; ?>
	</article>
	<?php endforeach; ?>
	</div>
	<?php endforeach; ?>
	<span id="join"></span>
	<?php if ( $paths ) : ?><h2>Learning paths</h2><div class="pathcards"><?php foreach ( $paths as $p ) { require LIT_DIR . 'views/part-pathcard.php'; } ?></div><?php endif; ?>
	<?php if ( $more ) : ?><h2>More courses</h2><div class="cards"><?php foreach ( $more as $c ) { require LIT_DIR . 'views/part-card.php'; } ?></div><?php endif; ?>
</div>
