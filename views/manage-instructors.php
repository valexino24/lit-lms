<?php
/** Instructors and admins, with what each is handling. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Instructors' );
$staff = get_users( array( 'capability' => 'lit_teach', 'orderby' => 'display_name' ) );
$list  = array();
foreach ( $staff as $u ) { $x = lit_instructor_summary( $u->ID ); if ( ! $u->has_cap( 'lit_manage' ) || $x->courses || $x->paths ) { $list[] = array( $u, $x ); } }
$only  = array_filter( $staff, function ( $u ) use ( $list ) { return ! in_array( $u->ID, array_map( function ( $l ) { return $l[0]->ID; }, $list ), true ); } );
?>
<div class="wrap">
	<h1>Instructors</h1>
	<p class="lede"><?php echo $list ? 'Who is teaching what, and what is waiting for them.' : 'People who teach, mark work and answer questions.'; ?></p>
	<?php require LIT_DIR . 'views/part-addstaff.php'; ?>
	<?php if ( ! $list ) { echo lit_empty( 'instructors', 'No instructors yet', 'Add someone above, then choose the learning path or course they will teach. Their students, marking and questions will show here.', array( 'See the learning paths' => 'manage/paths' ) ); } // phpcs:ignore ?>
	<div class="icards"><?php foreach ( $list as list( $u, $x ) ) : ?>
	<section class="bweek lgroup icard"><header><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( $u->display_name, 0, 1 ) ) ); ?></span><div><h2><?php echo esc_html( $u->display_name ); ?></h2><p><?php echo esc_html( $u->user_email ); ?><br>Last seen: <?php echo esc_html( lcfirst( lit_seen( $u->ID ) ) ); ?></p></div><?php if ( lit_is_off( $u->ID ) ) : ?><span class="tag tag-failed">Off</span><?php elseif ( $x->wait || $x->mark ) : ?><span class="tag tag-waiting">Has work waiting</span><?php elseif ( $x->students ) : ?><span class="tag tag-done">Up to date</span><?php endif; ?></header>
		<dl class="rows"><div><dt>Students</dt><dd><?php echo $x->students ? '<a href="' . esc_url( lit_url( 'students', array( 'teacher' => $u->ID ) ) ) . '">' . esc_html( lit_plural( $x->students, 'student' ) ) . '</a>' : 'None yet'; // phpcs:ignore ?></dd></div>
		<div><dt>Questions to answer</dt><dd><?php echo $x->wait ? '<a href="' . esc_url( lit_url( 'questions', array( 'show' => 'wait', 'teacher' => $u->ID ) ) ) . '"><b>' . (int) $x->wait . '</b></a>' : '0'; // phpcs:ignore ?><small><?php echo esc_html( $x->answered ? $x->answered . ' answered' . ( $x->speed ? ', usually in ' . human_time_diff( 0, max( 60, $x->speed ) ) : '' ) : '' ); ?></small></dd></div>
		<div><dt>Work to mark</dt><dd><?php echo $x->mark ? '<b>' . (int) $x->mark . '</b>' : '0'; // phpcs:ignore ?><small><?php echo $x->marked ? (int) $x->marked . ' marked so far' : ''; ?></small></dd></div>
		<div><dt>Learning paths</dt><dd><?php echo $x->paths ? implode( '<br>', array_map( function ( $p ) { return '<a href="' . esc_url( lit_url( 'manage/path/' . $p->id ) ) . '#team">' . esc_html( $p->title ) . '</a>'; }, $x->paths ) ) : 'None'; // phpcs:ignore ?></dd></div></dl>
		<?php if ( $x->courses ) : ?><details class="wset"><summary><?php echo esc_html( lit_plural( count( $x->courses ), 'course' ) ); ?></summary><ul class="plain"><?php foreach ( $x->courses as $c ) : ?><li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></li><?php endforeach; ?></ul></details>
		<?php else : ?><p class="pad">Not teaching anything yet. Choose them on a <a href="<?php echo esc_url( lit_url( 'manage/paths' ) ); ?>">learning path</a>.</p><?php endif; ?>
		<p class="pad"><a href="<?php echo esc_url( lit_url( 'manage/people', array( 'find' => rawurlencode( $u->user_email ) ) ) ); ?>">Login, password and role</a><br><?php echo lit_delete_person_button( $u->ID ); // phpcs:ignore ?></p>
	</section><?php endforeach; ?></div>
	<?php if ( $only ) : ?><h2>Admins</h2><ul class="items list"><?php foreach ( $only as $u ) : ?><li><div><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( $u->display_name, 0, 1 ) ) ); ?></span><span class="what"><b><?php echo esc_html( $u->display_name ); ?></b><small><?php echo esc_html( $u->user_email ); ?></small></span></div></li><?php endforeach; ?></ul><?php endif; ?>
</div>
