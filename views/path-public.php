<?php
/** A learning path: what it is for visitors, and where they have got to for students. Needs $p and $m. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $p->title );
$uid  = get_current_user_id();
$g    = $m ? lit_path_progress( $p, $m ) : null;
$here = lit_url( 'paths/' . $p->slug );
$st   = lit_path_state( $p, $m );
$end  = lit_path_end( $p, $m );
$mins = array_sum( array_map( function ( $c ) { return lit_course_minutes( $c->id ); }, lit_path_courses( $p ) ) );
ob_start();
if ( $m && $m->cert_code ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'certificate/' . $m->cert_code ) ); ?>">See your certificate</a>
<?php elseif ( $g && $g['next'] ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'learn/' . $g['now']->slug . '/' . $g['next']->id ) ); ?>"><?php echo $g['items_done'] ? 'Resume' : 'Start'; ?></a><p>Next: <?php echo esc_html( $g['next']->title ); ?></p>
<?php elseif ( $m ) : ?><p><b><?php echo $m->completed_at ? 'You finished this path.' : ( 'upcoming' === $st ? 'It starts ' . esc_html( lit_date( lit_path_start( $p, $m ) ) ) . '.' : ( 'ended' === $st ? 'This path has closed.' : 'Nothing to do right now.' ) ); ?></b><?php echo ! $m->completed_at && 'running' === $st ? ' Your work may still be with your instructor.' : ''; ?></p>
<?php elseif ( lit_is_staff( $uid ) ) : if ( lit_can_edit_path( $p, $uid ) ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>"><?php echo current_user_can( 'lit_manage' ) ? 'Manage this path' : 'Edit path'; ?></a><?php endif; if ( ! current_user_can( 'lit_manage' ) && in_array( $uid, lit_path_instructors( $p ), true ) ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'teach/students' ) ); ?>">My students</a><?php endif; ?>
<?php elseif ( ! lit_can_join( $p ) ) : ?><p><b><?php echo 'ended' === $st ? 'This learning path has ended.' : 'This learning path is not taking new students.'; ?></b></p>
<?php elseif ( $uid && 'ask' === lit_join_rule( $p ) && lit_asked_path( $p->id, $uid ) ) : ?><p><b>Enrollment sent.</b> The path opens on your page once an admin approves it.</p>
<?php elseif ( 'manual' === lit_join_rule( $p ) ) : ?><p><b>An admin or instructor adds students to this learning path.</b><?php if ( ! $uid && lit_can_signup() ) : ?> <a href="<?php echo esc_url( lit_url( 'register' ) ); ?>">Create an account</a> so they can add you.<?php endif; ?></p>
<?php elseif ( $uid ) : echo lit_button( 'join_path', array( 'path_id' => $p->id ), 'Enroll in this path', 'btn' ); // phpcs:ignore ?>
<?php elseif ( lit_can_signup() ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'register', array( 'next' => $here ) ) ); ?>">Enroll in this path</a><p>Have an account? <a href="<?php echo esc_url( lit_url( 'login', array( 'next' => $here ) ) ); ?>">Log in</a></p>
<?php else : ?><a class="btn" href="<?php echo esc_url( lit_url( 'login', array( 'next' => $here ) ) ); ?>">Log in to start</a><?php endif;
$cta = ob_get_clean();
?>
<div class="cband"><div class="wrap">
	<div><?php echo lit_goback( lit_url( 'courses' ) ); // phpcs:ignore ?>
		<p class="by">Learning path</p>
		<h1><?php echo esc_html( $p->title ); ?></h1>
		<?php if ( $p->summary ) : ?><p class="lede"><?php echo esc_html( $p->summary ); ?></p><?php endif; ?>
		<?php echo $m ? lit_assigned( $m->instructor_id ) : ''; // phpcs:ignore ?>
		<?php if ( $g ) : ?><div class="prog"><?php echo lit_bar( $g['percent'] ); // phpcs:ignore ?><span><?php echo esc_html( $g['done'] . ' of ' . lit_plural( $g['total'], 'course' ) ); ?></span></div><?php endif; ?>
		<div class="acts"><?php echo $cta; // phpcs:ignore ?></div>
	</div>
	<?php echo lit_thumb( $p ); // phpcs:ignore ?>
</div></div>
<div class="wrap cpage">
	<div class="cmain">
		<?php if ( trim( wp_strip_all_tags( $p->description ) ) ) : ?><div class="prose"><?php echo lit_clean_html( $p->description ); // phpcs:ignore ?></div><?php endif; ?>
		<h2>Courses in this path</h2>
		<?php if ( ! $m ) : ?><p class="lockline"><?php echo lit_icon( 'lock' ); // phpcs:ignore ?> <?php echo lit_path_pace( $p ) ? 'Take them in this order. Each one opens in its own week, once you have finished the one before.' : 'Take them in this order. Each one opens when you finish the one before.'; ?></p><?php endif; ?>
		<?php require LIT_DIR . 'views/part-pathsteps.php'; ?>
	</div>
	<aside class="cside"><div class="panel pad">
		<h2>At a glance</h2>
		<dl class="rows">
			<div><dt>Starts</dt><dd><?php echo esc_html( 'rolling' === $p->schedule && ! $m ? 'The day you join' : lit_date( lit_path_start( $p, $m ) ) ); ?></dd></div>
			<div><dt>Finish by</dt><dd><?php echo esc_html( $end ? lit_close_date( $end ) : lit_plural( $p->days, 'day' ) . ' after you join' ); ?></dd></div>
			<?php if ( lit_path_weeks( $p ) ) : ?><div><dt>Length</dt><dd><?php echo esc_html( lit_plural( lit_path_weeks( $p ), 'week' ) ); ?></dd></div><?php endif; ?>
			<div><dt>Courses</dt><dd><?php echo count( lit_path_courses( $p ) ); ?><?php echo lit_path_pace( $p ) ? ', ' . ( 1 === lit_path_pace( $p ) ? 'one' : 'two' ) . ' a week' : ''; ?></dd></div>
			<?php if ( $mins ) : ?><div><dt>Study time</dt><dd>About <?php echo esc_html( lit_span( $mins ) ); ?><?php if ( lit_path_weeks( $p ) ) : ?> in all<?php endif; ?></dd></div><?php endif; ?>
			<?php if ( $p->certificate ) : ?><div><dt>Certificate</dt><dd>Yes, when you finish every course</dd></div><?php endif; ?>
		</dl>
	</div></aside>
</div>
