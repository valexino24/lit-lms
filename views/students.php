<?php
/** Every student an admin has, or an instructor looks after, and how each is doing. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$uid   = get_current_user_id();
$admin = current_user_can( 'lit_manage' );
$get   = function ( $k ) { return isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; }; // phpcs:ignore
$who   = $admin && lit_is_staff( (int) $get( 'teacher' ) ) ? (int) $get( 'teacher' ) : 0;
$find  = $get( 'find' );
$tabs  = array( 'all' => 'All', 'attention' => 'Need attention', 'track' => 'On track', 'finished' => 'Finished', 'none' => 'Not on a course' );
if ( ! $admin ) { unset( $tabs['none'] ); }
$show  = isset( $tabs[ $get( 'show' ) ] ) ? $get( 'show' ) : 'all';
lit_set( $admin ? 'Students' : 'My students' );
$ids   = lit_students_of( $uid, $who );
$total = count( $ids );
if ( '' !== $find ) { $ids = array_values( array_filter( $ids, function ( $id ) use ( $find ) { return false !== stripos( lit_name( $id ) . ' ' . get_userdata( $id )->user_email, $find ); } ) ); }
$scope = $admin ? $who : $uid;
$pg    = max( 1, (int) $get( 'pg' ) );
$per   = 30;
// Working out progress takes a few lookups each, so very long lists are counted only as far as the page shown.
$small = count( $ids ) <= 400;
$count = array();
if ( $small || 'all' !== $show ) {
	$all = array();
	foreach ( $ids as $id ) { $x = lit_student_summary( $id, $scope ); $k = 'new' === $x->status[0] || 'paused' === $x->status[0] ? 'other' : $x->status[0]; $count[ $k ] = ( $count[ $k ] ?? 0 ) + 1; if ( 'all' === $show || $k === $show ) { $all[] = array( $id, $x ); } }
	usort( $all, function ( $a, $b ) { return ( 'attention' === $b[1]->status[0] ) <=> ( 'attention' === $a[1]->status[0] ); } );
	$found = count( $all );
	$rows  = array_slice( $all, ( $pg - 1 ) * $per, $per );
} else {
	$found = count( $ids );
	$rows  = array_map( function ( $id ) use ( $scope ) { return array( $id, lit_student_summary( $id, $scope ) ); }, array_slice( $ids, ( $pg - 1 ) * $per, $per ) );
}
$link = function ( $a ) use ( $show, $who, $find ) { return lit_url( 'students', array_filter( $a + array( 'show' => 'all' === $show ? '' : $show, 'teacher' => $who, 'find' => $find ) ) ); };
?>
<div class="wrap">
	<h1><?php echo $admin ? 'Students' : 'My students'; ?></h1>
	<p class="lede"><?php echo $total ? esc_html( lit_plural( $total, 'student' ) . ( $who ? ' with ' . lit_name( $who ) : '' ) . '. Open one to see their courses, missed work and marks.' ) : ( $admin ? 'Everyone who is learning, with their progress and marks.' : 'The students you look after, with their progress and marks.' ); ?><?php if ( $who ) : ?> <a href="<?php echo esc_url( lit_url( 'students' ) ); ?>">See all students</a><?php endif; ?></p>
	<?php if ( $admin && ! $who ) { require LIT_DIR . 'views/part-makelogins.php'; } ?>
	<?php if ( ! $who && 'all' === $show && '' === $find ) { lit_pending(); } ?>
	<?php if ( $total ) : ?>
	<nav class="links qtabs" aria-label="Show"><?php foreach ( $tabs as $k => $t ) : ?><a href="<?php echo esc_url( lit_url( 'students', array_filter( array( 'show' => 'all' === $k ? '' : $k, 'teacher' => $who, 'find' => $find ) ) ) ); ?>"<?php echo $show === $k ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t ); ?><?php echo $small ? ' <span>' . (int) ( 'all' === $k ? count( $ids ) : ( $count[ $k ] ?? 0 ) ) . '</span>' : ''; ?></a><?php endforeach; ?></nav>
	<form method="get" class="bar" action="<?php echo esc_url( lit_url( 'students' ) ); ?>"><?php if ( isset( $_GET['lit'] ) ) : ?><input type="hidden" name="lit" value="students"><?php endif; // phpcs:ignore ?><?php if ( $who ) : ?><input type="hidden" name="teacher" value="<?php echo (int) $who; ?>"><?php endif; ?><label>Find by name or email<input type="search" name="find" value="<?php echo esc_attr( $find ); ?>"></label><button class="btn btn-line">Search</button></form>
	<?php endif; ?>
	<?php if ( $rows ) : ?><ul class="items list slist"><?php foreach ( $rows as list( $id, $x ) ) : $on = array_merge( wp_list_pluck( $x->paths, 'title' ), array_map( function ( $k ) { return $k->c->title; }, array_filter( $x->courses, function ( $k ) { return ! $k->e->path_id; } ) ) ); ?>
		<li><a href="<?php echo esc_url( lit_url( 'students/' . $id ) ); ?>"><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( lit_name( $id ), 0, 1 ) ) ); ?></span>
			<span class="what"><b><?php echo esc_html( lit_name( $id ) ); ?></b><small><?php echo esc_html( $on ? implode( ', ', array_slice( $on, 0, 2 ) ) . ( count( $on ) > 2 ? ' and ' . ( count( $on ) - 2 ) . ' more' : '' ) : get_userdata( $id )->user_email ); ?><?php if ( $x->missed || $x->late ) : ?><br><?php echo esc_html( implode( ', ', array_filter( array( $x->missed ? $x->missed . ' missed' : '', $x->late ? $x->late . ' late' : '' ) ) ) ); ?><?php endif; ?></small></span>
			<?php if ( $x->courses ) : ?><span class="prog"><?php echo lit_bar( $x->percent ); // phpcs:ignore ?><span><?php echo (int) $x->percent; ?>%</span></span><?php endif; ?>
			<span class="tag tag-<?php echo esc_attr( $x->status[1] ); ?>"><?php echo esc_html( $x->status[2] ); ?></span></a></li>
	<?php endforeach; ?></ul>
	<?php elseif ( $total ) : ?><?php echo '' !== $find ? lit_empty( 'search', 'Nobody matches “' . $find . '”', 'Check the spelling, or try part of the name or email.', array( 'Show every student' => 'students' ) ) : ( 'attention' === $show ? lit_empty( 'done', 'Everyone is on track', 'Nobody has missed work or fallen behind.', array( 'See every student' => 'students' ) ) : lit_empty( 'students', 'Nobody here right now', 'Students move here as their progress changes.', array( 'See every student' => 'students' ) ) ); // phpcs:ignore ?>
	<?php else : echo $admin ? lit_empty( 'students', $who ? lit_name( $who ) . ' has no students yet' : 'No students yet', $who ? 'Give them a learning path or course to teach.' : 'Make logins for them above, or let them sign up and approve them.', $who ? array( 'Learning groups' => 'teach/students' ) : array( 'See requests' => 'teach/requests' ) ) : lit_empty( 'groups', 'You have no students yet', 'An admin will add you to a learning group. The students in it will appear here, with their progress.', array( 'Look through the courses' => 'courses' ) ); // phpcs:ignore ?><?php endif; ?>
	<p class="acts"><?php if ( $pg > 1 ) : ?><a class="btn btn-line" href="<?php echo esc_url( $link( array( 'pg' => $pg - 1 ) ) ); ?>">Previous</a><?php endif; ?><?php if ( $found > $pg * $per ) : ?><a class="btn btn-line" href="<?php echo esc_url( $link( array( 'pg' => $pg + 1 ) ) ); ?>">Next</a><?php endif; ?></p>
	<?php if ( $admin ) : ?><p><a href="<?php echo esc_url( lit_url( 'manage/people' ) ); ?>">Logins, passwords and roles</a></p><?php endif; ?>
</div>
