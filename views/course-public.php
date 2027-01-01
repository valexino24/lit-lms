<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( $c->title );
$weeks = lit_weeks( $c->id );
$items = lit_items( $c->id );
$uid   = get_current_user_id();
$e     = $uid ? lit_enrolment( $c->id, $uid ) : null;
$can   = lit_can_enrol( $c );
$here  = lit_url( 'courses/' . $c->slug );
$open  = 'self' === lit_join_rule();
$first = lit_missing_prereq( $c, $uid );
$mins  = lit_course_minutes( $c->id );
$word  = lit_part_word( $c->id, $e );
$wp    = lit_weekly_path( $c->id );
$slot  = $wp ? lit_path_slot( $wp, null, $c->id ) : null;
// Until someone is on the course they see the week and lesson titles and nothing else about them.
$inside = $e || ( $uid && lit_can_see( $c, $uid ) );
ob_start();
if ( $e ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>">Go to the course</a>
<?php elseif ( $inside ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug ) ); ?>">View lessons</a><?php if ( lit_can_edit( $c, $uid ) ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/course/' . $c->id ) ); ?>">Edit course</a><?php endif; ?>
<?php elseif ( lit_is_staff( $uid ) ) : ?><p><b>This course is still a draft.</b></p>
<?php elseif ( ! $can ) : ?><p><b><?php echo 'ended' === lit_course_state( $c ) ? 'This course has ended.' : 'This course is not taking new students.'; ?></b></p>
<?php elseif ( 'manual' === lit_join_rule() ) : ?><p><b>An admin or instructor adds students to this course.</b><?php if ( ! $uid && lit_can_signup() ) : ?> <a href="<?php echo esc_url( lit_url( 'register' ) ); ?>">Create an account</a> so they can add you.<?php endif; ?></p>
<?php elseif ( $first && $uid ) : ?><p><b>Finish <a href="<?php echo esc_url( lit_url( 'courses/' . $first->slug ) ); ?>"><?php echo esc_html( $first->title ); ?></a> first.</b> Then you can take this course.</p>
<?php elseif ( $uid && ! $open && lit_has_requested( $c->id, $uid ) ) : ?><p><b>Enrollment sent.</b> The course opens on your page once an admin approves it.</p>
<?php elseif ( $uid ) : echo lit_button( 'enrol', array( 'course_id' => $c->id ), 'Enroll in this course', 'btn' ); // phpcs:ignore ?>
<?php elseif ( lit_can_signup() ) : ?><a class="btn" href="<?php echo esc_url( lit_url( 'register', array( 'next' => $here ) ) ); ?>">Enroll in this course</a><p>Have an account? <a href="<?php echo esc_url( lit_url( 'login', array( 'next' => $here ) ) ); ?>">Log in</a></p>
<?php else : ?><a class="btn" href="<?php echo esc_url( lit_url( 'login', array( 'next' => $here ) ) ); ?>">Log in to start</a><p>New sign-ups are closed right now.</p><?php endif;
$cta = ob_get_clean();
?>
<div class="cband"><div class="wrap">
	<div><?php echo lit_goback( lit_url( 'courses' ) ); // phpcs:ignore ?>
		<h1><?php echo esc_html( $c->title ); ?></h1>
		<?php if ( $c->summary ) : ?><p class="lede"><?php echo esc_html( $c->summary ); ?></p><?php endif; ?>
		<div class="acts"><?php echo $cta; // phpcs:ignore ?></div>
	</div>
	<?php echo lit_thumb( $c ); // phpcs:ignore ?>
</div></div>
<div class="wrap cpage">
	<div class="cmain">
		<?php if ( $inside && trim( wp_strip_all_tags( $c->description ) ) ) : ?><div class="prose"><?php echo lit_clean_html( $c->description ); // phpcs:ignore ?></div><?php endif; ?>
		<h2>What’s in this course</h2>
		<?php if ( ! $inside ) : ?><p class="lockline"><?php echo lit_icon( 'lock' ); // phpcs:ignore ?> <?php echo $can && 'manual' !== lit_join_rule() ? 'Enroll to open these lessons.' : 'These lessons are open to enrolled students.'; ?></p><?php endif; ?>
		<div class="panel">
		<?php foreach ( $weeks as $n => $w ) : $in = array_filter( $items, function ( $i ) use ( $w ) { return (int) $i->week_id === (int) $w->id; } ); ?>
			<details class="wk"<?php echo $n ? '' : ' open'; ?>><summary><span><small><?php echo esc_html( $word . ' ' . ( (int) $n + 1 ) ); ?></small><?php echo 'Week ' . ( $n + 1 ) === $w->title ? '' : esc_html( $w->title ); ?></span><?php echo lit_icon( 'down' ); // phpcs:ignore ?></summary>
			<?php if ( $inside && $w->intro ) : ?><p class="intro"><?php echo esc_html( $w->intro ); ?></p><?php endif; ?>
			<ul class="toc"><?php foreach ( $in as $i ) : ?><li><div><?php echo lit_icon( $i->type ); // phpcs:ignore ?><span><?php echo esc_html( $i->title ); ?><?php if ( $inside ) : ?><small><?php echo esc_html( lit_type_name( $i->type ) . ( $i->minutes ? ', ' . $i->minutes . ' min' : '' ) ); ?></small><?php endif; ?></span><?php echo $inside ? '' : lit_icon( 'lock' ); // phpcs:ignore ?></div></li><?php endforeach; ?></ul></details>
		<?php endforeach; ?>
		</div>
	</div>
	<aside class="cside"><div class="panel pad">
		<h2>At a glance</h2>
		<dl class="rows">
			<?php if ( $slot ) : ?><div><dt>When</dt><dd><?php echo esc_html( lit_slot_line( $slot ) ); ?></dd></div><?php else : ?>
			<div><dt>Starts</dt><dd><?php echo esc_html( 'rolling' === $c->schedule ? 'When you are added' : lit_date( $c->starts_at ) ); ?></dd></div>
			<?php if ( 'cohort' === $c->schedule ) : ?><div><dt>Closes</dt><dd><?php echo esc_html( lit_close_date( lit_course_end( $c ) ) ); ?></dd></div><?php endif; endif; ?>
			<div><dt>Lessons</dt><dd><?php echo count( array_filter( $items, function ( $i ) { return 'lesson' === $i->type; } ) ); ?></dd></div>
			<?php if ( $c->prereq && $first ) : ?><div><dt>Before this</dt><dd><?php echo esc_html( $first->title ); ?></dd></div><?php endif; ?>
			<?php $in = lit_paths_with( $c->id, true ); if ( $in ) : ?><div><dt>Part of</dt><dd><?php foreach ( $in as $k => $p ) : echo $k ? '<br>' : ''; ?><a href="<?php echo esc_url( lit_url( 'paths/' . $p->slug ) ); ?>"><?php echo esc_html( $p->title ); ?></a><?php endforeach; ?></dd></div><?php endif; ?>
			<?php if ( $mins ) : ?><div><dt>Study time</dt><dd>About <?php echo esc_html( lit_span( $mins ) ); ?></dd></div><?php endif; ?>
		</dl>
	</div></aside>
</div>
