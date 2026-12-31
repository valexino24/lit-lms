<?php if ( ! defined( 'ABSPATH' ) ) { exit; } lit_set( 'Not yet' ); ?>
<div class="wrap narrow"><div class="panel pad note"><?php echo lit_icon( 'lock' ); // phpcs:ignore ?>
	<h1>Finish “<?php echo esc_html( $first->title ); ?>” first</h1>
	<p>This course is taken in order. <?php echo esc_html( $i->title ); ?> opens as soon as you finish that <?php echo esc_html( strtolower( lit_type_name( $first->type ) ) ); ?>.</p>
	<p><a class="btn" href="<?php echo esc_url( lit_url( 'learn/' . $c->slug . '/' . $first->id ) ); ?>">Go to it</a></p>
</div></div>
