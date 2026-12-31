<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Logins and roles' );
$find = isset( $_GET['find'] ) && is_string( $_GET['find'] ) ? sanitize_text_field( wp_unslash( $_GET['find'] ) ) : ''; // phpcs:ignore
$pg   = max( 1, (int) ( $_GET['pg'] ?? 1 ) ); // phpcs:ignore
$q    = new WP_User_Query( array( 'capability' => 'lit_learn', 'orderby' => 'display_name', 'number' => 50, 'paged' => $pg, 'search' => $find ? '*' . $find . '*' : '', 'search_columns' => array( 'user_email', 'display_name', 'user_login' ) ) );
$name = function ( $u ) { if ( $u->has_cap( 'lit_manage' ) ) { return 'lit_admin'; } return $u->has_cap( 'lit_teach' ) ? 'lit_instructor' : 'lit_student'; };
?>
<div class="wrap">
	<p class="crumb"><a href="<?php echo esc_url( lit_url( 'students' ) ); ?>">Students</a>, <a href="<?php echo esc_url( lit_url( 'manage/instructors' ) ); ?>">Instructors</a></p>
	<h1>Logins and roles</h1>
	<?php require LIT_DIR . 'views/part-makelogins.php'; require LIT_DIR . 'views/part-addstaff.php'; ?>
	<form method="get" class="bar" action="<?php echo esc_url( lit_url( 'manage/people' ) ); ?>"><?php if ( isset( $_GET['lit'] ) ) : ?><input type="hidden" name="lit" value="manage/people"><?php endif; // phpcs:ignore ?><label>Find by name or email<input type="search" name="find" value="<?php echo esc_attr( $find ); ?>"></label><button class="btn btn-line">Search</button></form>
	<ul class="items list">
	<?php foreach ( $q->get_results() as $u ) : $rl = $name( $u ); $ok = lit_can_edit_person( $u->ID ) && get_current_user_id() !== $u->ID; ?>
		<li class="person"><div><span class="what"><b><?php echo esc_html( $u->display_name ); ?></b><small><?php echo esc_html( $u->user_email ); ?></small></span><?php if ( lit_is_off( $u->ID ) ) : ?><span class="tag tag-failed">Off</span><?php endif; ?><?php if ( lit_is_waiting( $u->ID ) ) : ?><a class="tag tag-waiting" href="<?php echo esc_url( lit_url( 'teach/requests' ) ); ?>">Waiting</a><?php endif; ?>
		<?php if ( $ok ) : ?><details class="more-menu"><summary><?php echo esc_html( lit_lit_roles()[ $rl ] ); ?></summary>
			<form method="post" class="bar"><?php echo lit_nonce( 'set_role' ); // phpcs:ignore ?><input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>"><label>Role<select name="role"><?php foreach ( lit_lit_roles() as $k => $t ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( $rl, $k ); ?>><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select></label><button class="btn btn-line">Save role</button></form>
			<?php echo lit_button( 'new_password', array( 'user_id' => $u->ID ), 'Give them a new password', 'btn-link', 'Their current password stops working and you will be shown a new one.' ); // phpcs:ignore ?> <?php echo lit_button( 'switch', array( 'user_id' => $u->ID ), lit_is_off( $u->ID ) ? 'Switch account back on' : 'Switch account off', 'btn-link danger', lit_is_off( $u->ID ) ? '' : 'They will be logged out now and cannot log in again until you switch the account back on.' ); // phpcs:ignore ?></details>
		<?php else : ?><span class="when"><?php echo user_can( $u, 'manage_options' ) ? 'Site owner' : esc_html( lit_lit_roles()[ $rl ] ); ?></span><?php endif; ?></div></li>
	<?php endforeach; ?>
	</ul>
	<?php if ( ! $q->get_results() ) : ?><p>Nobody matches that.</p><?php endif; ?>
	<p class="acts"><?php if ( $pg > 1 ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/people', array( 'pg' => $pg - 1, 'find' => $find ) ) ); ?>">Previous</a><?php endif; ?><?php if ( $q->get_total() > $pg * 50 ) : ?><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/people', array( 'pg' => $pg + 1, 'find' => $find ) ) ); ?>">Next</a><?php endif; ?></p>
</div>
