<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Waiting for approval' );
$asked = lit_rows( 'SELECT c.title FROM {requests} r JOIN {courses} c ON c.id = r.course_id WHERE r.user_id = %d', get_current_user_id() );
$asked = array_merge( lit_rows( 'SELECT p.title FROM {path_members} m JOIN {paths} p ON p.id = m.path_id WHERE m.user_id = %d AND m.joined_at = 0', get_current_user_id() ), $asked );
$s     = lit_settings();
?>
<div class="wrap narrow"><div class="panel pad note mid">
	<?php echo lit_art( 'waiting' ); // phpcs:ignore ?>
	<h1>Your account is waiting for approval</h1>
	<?php if ( $asked ) : ?><p>You asked for <?php echo esc_html( implode( ' and ', wp_list_pluck( $asked, 'title' ) ) ); ?>. An admin or instructor will look at it, and the course will appear here.</p>
	<?php elseif ( 'manual' === lit_join_rule() ) : ?><p>An admin or instructor will add you to a course. It will appear here when they do.</p>
	<?php else : ?><p>Choose the course you want so your instructor knows where to put you.</p><?php endif; ?>
	<?php if ( $s['phone'] || $s['email'] ) : ?><p>Questions? <?php echo esc_html( implode( ' or ', array_filter( array( $s['phone'], $s['email'] ) ) ) ); ?></p><?php endif; ?>
	<p class="acts"><a class="btn<?php echo $asked ? ' btn-line' : ''; ?>" href="<?php echo esc_url( lit_url( 'courses' ) ); ?>">Browse courses</a></p>
</div></div>
