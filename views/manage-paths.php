<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Learning paths' ); $paths = lit_rows( 'SELECT * FROM {paths} ORDER BY id DESC' ); ?>
<div class="wrap">
	<div class="headrow"><h1>Learning paths</h1><p class="acts"><a class="btn" href="<?php echo esc_url( lit_url( 'manage/newpath' ) ); ?>">Create a learning path</a></p></div>
	<p class="lede">Group courses that belong together. Students take them in order, within one time frame, and receive a certificate at the end.</p>
	<?php if ( ! $paths ) { echo lit_empty( 'paths', 'No learning paths yet', 'Choose the courses, put them in order and set the dates. Students who finish them all receive a certificate.', array( 'Create a learning path' => 'manage/newpath' ) ); } // phpcs:ignore ?>
	<div class="shelf">
	<?php foreach ( $paths as $p ) : $st = lit_path_state( $p ); $n = (int) lit_val( 'SELECT COUNT(*) FROM {path_members} WHERE path_id = %d AND joined_at > 0', $p->id );
		$tag = 'draft' === $p->status ? array( 'shut', 'Draft' ) : array( 'upcoming' => array( 'waiting', 'Upcoming' ), 'running' => array( 'done', 'Running' ), 'ended' => array( 'shut', 'Ended' ) )[ $st ]; ?>
		<article class="row panel link"><div class="pic"><?php echo lit_thumb( $p, 0, '(max-width:47.99rem) 94vw, 12rem' ); // phpcs:ignore ?></div><div class="row-t"><h3><a href="<?php echo esc_url( lit_url( 'manage/path/' . $p->id ) ); ?>"><?php echo esc_html( $p->title ); ?></a></h3><p class="meta"><?php echo esc_html( lit_plural( count( lit_path_courses( $p ) ), 'course' ) ); ?><span><?php echo esc_html( lit_plural( $n, 'student' ) ); ?></span></p></div><span class="tag tag-<?php echo esc_attr( $tag[0] ); ?>"><?php echo esc_html( $tag[1] ); ?></span></article>
	<?php endforeach; ?>
	</div>
</div>
