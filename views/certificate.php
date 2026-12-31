<?php
/**
 * A certificate, laid out on the church's own artwork (assets/cert-bg.webp, 2480 by 3508).
 * $e is a place on a learning path, or an old course enrolment. $c is that path or course.
 * $sample is set when an admin is only looking at the design.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Certificate', 'land' );
$sample = ! empty( $sample );
?>
<div class="wrap certwrap"><div class="noprint"><?php echo lit_goback( is_user_logged_in() ? lit_landing_for() : lit_home_url() ); // phpcs:ignore ?></div>
	<?php if ( $sample ) : ?><p class="crumb noprint"><a href="<?php echo esc_url( lit_url( 'manage/path/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></p><?php endif; ?>
	<?php require LIT_DIR . 'views/part-certificate.php'; ?>
	<p class="acts noprint"><button type="button" class="btn" data-print>Print or save as PDF</button><span class="lede"><?php if ( $sample ) : ?>This is a sample. Nobody has been given it.<?php else : echo lit_icon( 'check' ); // phpcs:ignore ?> This certificate is genuine.<?php endif; ?></span></p>
</div>
