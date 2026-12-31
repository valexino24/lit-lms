<?php
/** One student, across everything they are taking. Needs $id. Instructors see only the courses they teach them on. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$admin = current_user_can( 'lit_manage' );
$u     = get_userdata( $id );
$x     = lit_student_summary( $id, $admin ? 0 : get_current_user_id() );
lit_set( lit_name( $id ) );
$asked = array_filter( lit_question_threads( get_current_user_id() ), function ( $p ) use ( $id ) { return (int) $p->user_id === (int) $id; } );
$row   = function ( $k ) use ( $id ) {
	$e = $k->e; $r = $k->r; ?>
	<li><a href="<?php echo esc_url( lit_url( 'teach/students/' . $k->c->id . '/' . $id ) ); ?>"><span class="what"><b><?php echo esc_html( $k->c->title ); ?></b><small><?php echo esc_html( $r['done'] . ' of ' . $r['total'] . ' done' . ( null !== $r['average'] ? ', average ' . lit_score( $r['average'] ) : '' ) . ( $k->due && ! $k->late ? ', ' . count( $k->due ) . ' to do now' : '' ) ); ?></small></span>
		<span class="prog"><?php echo lit_bar( $e->completed_at ? 100 : $r['percent'] ); // phpcs:ignore ?><span><?php echo (int) ( $e->completed_at ? 100 : $r['percent'] ); ?>%</span></span>
		<?php if ( $e->paused_at ) { echo '<span class="tag tag-shut">Paused</span>'; } elseif ( $e->completed_at ) { echo '<span class="tag tag-done">Finished</span>'; } elseif ( $k->missed ) { echo '<span class="tag tag-failed">' . count( $k->missed ) . ' missed</span>'; } elseif ( $k->late ) { echo '<span class="tag tag-waiting">' . count( $k->late ) . ' late</span>'; } elseif ( ! $k->open ) { echo '<span class="tag tag-shut">Not open yet</span>'; } ?></a>
	<?php if ( $k->missed || $k->late ) : ?><p class="gaps"><b><?php echo $k->missed ? 'Missed:' : 'Late:'; ?></b> <?php echo esc_html( implode( ', ', array_map( function ( $i ) { return $i->title . ' (' . strtolower( lit_type_name( $i->type ) ) . ')'; }, $k->missed ? $k->missed : $k->late ) ) ); ?></p><?php endif; ?></li>
<?php };
?>
<div class="wrap narrow">
	<?php echo lit_goback( lit_url( 'students' ) ); // phpcs:ignore ?>
	<div class="headrow"><h1><?php echo esc_html( lit_name( $id ) ); ?></h1><span class="tag tag-<?php echo esc_attr( $x->status[1] ); ?>"><?php echo esc_html( $x->status[2] ); ?></span></div>
	<p class="lede"><a href="mailto:<?php echo esc_attr( $u->user_email ); ?>"><?php echo esc_html( $u->user_email ); ?></a>. Last seen: <?php echo esc_html( lcfirst( lit_seen( $id ) ) ); ?>.</p>
	<?php lit_pending( '', (int) $id ); ?>
	<div class="todo"><div><b><?php echo (int) $x->percent; ?>%</b><span>completed</span></div><div><b><?php echo (int) $x->finished; ?></b><span>of <?php echo esc_html( lit_plural( count( $x->courses ), 'course' ) ); ?> finished</span></div><div><b><?php echo (int) $x->missed; ?></b><span>missed</span></div><div><b><?php echo null === $x->average ? 'None' : esc_html( lit_score( $x->average ) ); ?></b><span><?php echo null === $x->average ? 'marked yet' : 'average mark'; ?></span></div></div>
	<?php foreach ( $x->paths as $p ) : $in = array_filter( $x->courses, function ( $k ) use ( $p ) { return (int) $k->e->path_id === (int) $p->id; } ); $order = array_flip( array_map( function ( $c ) { return (int) $c->id; }, lit_path_courses( $p ) ) ); usort( $in, function ( $a, $b ) use ( $order ) { return ( $order[ $a->c->id ] ?? 99 ) <=> ( $order[ $b->c->id ] ?? 99 ); } ); ?>
	<section class="bweek lgroup"><header><div><h2><?php echo esc_html( $p->title ); ?></h2><p>Learning path<?php echo $p->teacher ? ', with ' . esc_html( lit_name( $p->teacher ) ) : ''; ?></p></div><?php if ( $p->cert_code ) : ?><a href="<?php echo esc_url( lit_url( 'certificate/' . $p->cert_code ) ); ?>">Certificate</a><?php elseif ( $admin ) : ?><a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>#students">Manage</a><?php endif; ?></header>
		<ul class="items"><?php foreach ( $in as $k ) { $row( $k ); } ?></ul></section>
	<?php endforeach; ?>
	<?php $one = array_filter( $x->courses, function ( $k ) { return ! $k->e->path_id; } ); if ( $one ) : ?><section class="bweek lgroup"><header><div><h2>Single courses</h2></div></header><ul class="items"><?php foreach ( $one as $k ) { $row( $k ); } ?></ul></section><?php endif; ?>
	<?php if ( ! $x->courses ) : ?><?php echo lit_empty( 'courses', 'Not on a course yet', $admin ? 'Once you approve them for a course or learning path, their progress will show here.' : 'Their progress will show here once they join one.', $admin ? array( 'See requests' => 'teach/requests' ) : array(), true ); // phpcs:ignore ?><?php endif; ?>
	<?php if ( $asked ) : $w = count( array_filter( $asked, function ( $p ) { return ! $p->answered; } ) ); ?><p>Asked <?php echo esc_html( lit_plural( count( $asked ), 'question' ) . ( $w ? ', ' . $w . ' waiting for a reply' : ', all answered' ) ); ?>. <a href="<?php echo esc_url( lit_url( 'questions' ) ); ?>">Open questions</a></p><?php endif; ?>
	<?php if ( $admin ) : ?><p><a href="<?php echo esc_url( lit_url( 'manage/people', array( 'find' => rawurlencode( $u->user_email ) ) ) ); ?>">Login, password and role</a></p><p><?php echo lit_delete_person_button( $id ); // phpcs:ignore ?></p><?php endif; ?>
</div>
