<?php
/** Questions students asked under their lessons. Staff answer them here; students read the replies. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$uid   = get_current_user_id();
$admin = current_user_can( 'lit_manage' );
$staff = lit_is_staff( $uid );
lit_set( $staff ? 'Student questions' : 'My questions' );
$every = lit_question_threads( $uid );
$whom  = $admin ? (int) ( $_GET['teacher'] ?? 0 ) : 0; // phpcs:ignore
if ( $whom ) { $every = array_filter( $every, function ( $p ) use ( $whom ) { return (int) $p->teacher === $whom; } ); }
$GLOBALS['lit_whom'] = $whom;
$count = array( 'wait' => 0, 'done' => 0, 'all' => count( $every ) );
$names = array();
$by    = array();
foreach ( $every as $p ) {
	$count[ $p->answered ? 'done' : 'wait' ]++;
	$names[ $p->course_id ] = $p->course_title;
	$t = (int) $p->teacher;
	$by[ $t ] = $by[ $t ] ?? array( 'wait' => 0, 'done' => 0, 'time' => array() );
	$by[ $t ][ $p->answered ? 'done' : 'wait' ]++;
	foreach ( $p->replies as $r ) { if ( lit_is_staff( $r->user_id ) ) { $by[ $t ]['time'][] = $r->created_at - $p->created_at; break; } }
}
$get  = function ( $k ) { return isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? sanitize_key( wp_unslash( $_GET[ $k ] ) ) : ''; }; // phpcs:ignore
$show = in_array( $get( 'show' ), array( 'wait', 'done', 'all' ), true ) ? $get( 'show' ) : 'all';
$only = isset( $names[ (int) $get( 'course' ) ] ) ? (int) $get( 'course' ) : 0;
$list = array_filter( $every, function ( $p ) use ( $show, $only ) { return ( ! $only || (int) $p->course_id === $only ) && ( 'all' === $show || ( 'done' === $show ) === (bool) $p->answered ); } );
$seen = (int) get_user_meta( $uid, 'lit_q_last', true ); // The newest reply this student has seen, by number, so none is missed.
if ( $staff ) { unset( $seen ); } else { update_user_meta( $uid, 'lit_q_last', (int) lit_val( 'SELECT MAX(id) FROM {posts} WHERE %d > 0', 1 ) ); }
// Course, then lesson, then its questions.
$tree = array();
foreach ( $list as $p ) { $tree[ $p->course_id ][ $p->item_id ][] = $p; }
$tabs = array( 'all' => 'All', 'wait' => $staff ? 'Need a reply' : 'Waiting', 'done' => 'Answered' );
$link = function ( $s, $c ) { return lit_url( 'questions', array_filter( array( 'show' => 'all' === $s ? '' : $s, 'course' => $c, 'teacher' => $GLOBALS['lit_whom'] ?? 0 ) ) ); };
$reply_open = 1 === count( $list );
?>
<div class="wrap narrow">
	<h1><?php echo $staff ? 'Student questions' : 'My questions'; ?></h1>
	<p class="lede"><?php
	if ( ! $every ) { echo $staff ? 'Questions students ask under their lessons.' : 'Questions you ask under your lessons, and the replies.'; }
	elseif ( $staff ) { echo $count['wait'] ? esc_html( lit_plural( $count['wait'], 'question needs', 'questions need' ) . ' a reply.' ) : 'Every question has a reply.'; }
	else { echo 'Questions you asked under your lessons, and the replies.'; }
	?></p>
	<?php if ( $admin && $every ) : ?>
	<details class="wset panel overview"><summary>How instructors are doing</summary><ul class="plain"><?php foreach ( $by as $t => $n ) : $avg = $n['time'] ? array_sum( $n['time'] ) / count( $n['time'] ) : 0; ?>
		<li><b><?php echo $t ? '<a href="' . esc_url( lit_url( 'questions', array( 'teacher' => $t ) ) ) . '">' . esc_html( lit_name( $t ) ) . '</a>' : 'No instructor'; // phpcs:ignore ?></b><small><?php echo esc_html( $n['wait'] . ' waiting, ' . $n['done'] . ' answered' . ( $avg ? ', usually replies in ' . human_time_diff( 0, (int) max( 60, $avg ) ) : '' ) ); ?></small></li>
	<?php endforeach; ?></ul></details>
	<?php endif; ?>
	<?php if ( $every ) : ?>
	<nav class="links qtabs" aria-label="Show"><?php foreach ( $tabs as $k => $t ) : ?><a href="<?php echo esc_url( $link( $k, $only ) ); ?>"<?php echo $show === $k ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t ); ?> <span><?php echo (int) $count[ $k ]; ?></span></a><?php endforeach; ?></nav>
	<?php if ( count( $names ) > 1 ) : ?><form method="get" class="bar qpick" action="<?php echo esc_url( lit_url( 'questions' ) ); ?>"><?php if ( isset( $_GET['lit'] ) ) : ?><input type="hidden" name="lit" value="questions"><?php endif; // phpcs:ignore ?><?php if ( 'all' !== $show ) : ?><input type="hidden" name="show" value="<?php echo esc_attr( $show ); ?>"><?php endif; ?><label>Course<select name="course" data-pick><option value="">All courses</option><?php foreach ( $names as $k => $t ) : ?><option value="<?php echo (int) $k; ?>"<?php selected( $only, $k ); ?>><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select></label><button class="btn btn-line">Show</button></form><?php endif; ?>
	<?php endif; ?>
	<?php foreach ( $tree as $items ) : $first = reset( $items )[0]; ?>
	<section class="qcourse"><h2><?php echo esc_html( $first->course_title ); ?></h2>
		<?php foreach ( $items as $qs ) : $wait = count( array_filter( $qs, function ( $p ) { return ! $p->answered; } ) ); $fresh = 0; if ( ! $staff ) { foreach ( $qs as $p ) { foreach ( $p->replies as $r ) { $fresh += $r->id > $seen && (int) $r->user_id !== $uid ? 1 : 0; } } } ?>
		<details class="bweek qlesson"<?php echo $wait || $fresh || 1 === count( $list ) ? ' open' : ''; ?>><summary><span class="dot"><?php echo lit_icon( $qs[0]->item_type ); // phpcs:ignore ?></span><span class="what"><b><?php echo esc_html( $qs[0]->item_title ); ?></b><small><?php echo esc_html( lit_plural( count( $qs ), 'question' ) ); ?></small></span><?php if ( $fresh ) : ?><span class="tag tag-done"><?php echo esc_html( lit_plural( $fresh, 'new reply', 'new replies' ) ); ?></span><?php elseif ( $wait && $staff ) : ?><span class="tag tag-waiting"><?php echo (int) $wait; ?> to answer</span><?php endif; ?><?php echo lit_icon( 'down' ); // phpcs:ignore ?></summary>
			<div class="qs"><?php foreach ( $qs as $p ) { $can_reply = true; require LIT_DIR . 'views/part-thread.php'; } ?>
			<p><a href="<?php echo esc_url( lit_url( 'learn/' . $qs[0]->slug . '/' . $qs[0]->item_id ) ); ?>">Open this <?php echo esc_html( strtolower( lit_type_name( $qs[0]->item_type ) ) ); ?></a></p></div></details>
		<?php endforeach; ?>
	</section>
	<?php endforeach; ?>
	<?php // phpcs:disable
	if ( ! $every && $staff ) { echo lit_empty( 'questions', 'No questions yet', 'When a student asks something under a lesson, it appears here with the lesson name, ready for a reply.', $admin ? array( 'See students' => 'students' ) : array( 'See my learning groups' => 'teach/students' ) ); }
	elseif ( ! $every ) { echo lit_empty( 'questions', 'You have not asked anything yet', 'Open any lesson and choose “Ask a question” below it. Your instructor’s reply will appear here.', array( 'Go to my learning' => 'learn' ) ); }
	elseif ( ! $list && 'wait' === $show ) { echo lit_empty( 'done', $staff ? 'Every question has a reply' : 'All your questions have replies', $staff ? 'New ones will appear here as students ask them.' : 'Ask another one under any lesson.', array( 'See all questions' => $link( 'all', $only ) ) ); }
	elseif ( ! $list ) { echo lit_empty( 'questions', 'done' === $show ? 'Nothing has been answered yet' : 'No questions on this course', 'done' === $show ? 'Questions move here once they have a reply.' : 'Choose another course, or see them all.', array( 'See all questions' => 'questions' ) ); }
	// phpcs:enable ?>
</div>
