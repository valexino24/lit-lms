<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Locked' ); ?>
<div class="wrap narrow"><div class="panel pad note">
	<?php echo lit_icon( 'lock' ); // phpcs:ignore ?>
	<?php if ( $st->wait ) : ?><h1>Finish “<?php echo esc_html( $st->wait->title ); ?>” first</h1>
	<p>The courses on this learning path are taken in order. <?php echo esc_html( $c->title ); ?> opens as soon as you finish that one.</p>
	<p><a class="btn" href="<?php echo esc_url( lit_url( 'learn/' . $st->wait->slug ) ); ?>">Go to it</a></p>
	<?php else : ?>
	<h1><?php echo $st->shut ? 'This course has closed' : ( $st->due ? esc_html( $c->title ) . ' has not opened yet' : 'Week ' . (int) $no . ' is locked' ); ?></h1>
	<p><?php echo $st->shut ? 'The material is only open to students who finished the course.' : ( $st->held || ! $st->opens || $st->opens <= time() ? 'Your instructor will open it when the group is ready.' : 'It opens ' . esc_html( lit_date( $st->opens ) ) . ', in ' . esc_html( lit_until( $st->opens ) ) . '.' ); ?></p>
	<p><a class="btn" href="<?php echo esc_url( lit_url( $st->due ? 'learn' : 'learn/' . $c->slug ) ); ?>"><?php echo $st->due ? 'Back to my learning' : 'Back to the course'; ?></a></p>
	<?php endif; ?>
</div></div>
