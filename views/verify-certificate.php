<?php
/** The answer someone gets after scanning a certificate. Needs $code, $busy and $found. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Check a certificate', 'land' );
$s = lit_settings();
if ( $found ) { $e = $found['e']; $c = $found['c']; $path = isset( $c->course_ids ); $list = $path ? lit_path_courses( $c ) : array(); }
?>
<div class="wrap narrow vwrap">
	<?php if ( $found ) : ?>
	<section class="panel verdict good"><div class="vtop"><span class="vmark"><?php echo lit_icon( 'check' ); // phpcs:ignore ?></span><div><h1>This certificate is genuine</h1><p>Issued by <b>Spiritbreed Ministry</b> through <b><?php echo esc_html( $s['name'] . ' (' . $s['short'] . ')' ); ?></b>.</p></div></div>
		<dl class="rows"><div><dt>Awarded to</dt><dd><b><?php echo esc_html( lit_name( $e->user_id ) ); ?></b></dd></div>
		<div><dt>For completing</dt><dd><?php echo esc_html( $c->title ); ?><?php if ( $list ) : ?><small>A learning path of <?php echo esc_html( lit_number_word( count( $list ) ) . ( 1 === count( $list ) ? ' course' : ' courses' ) ); ?></small><?php endif; ?></dd></div>
		<div><dt>Completed on</dt><dd><?php echo esc_html( wp_date( 'j F Y', (int) $e->completed_at ) ); ?></dd></div>
		<div><dt>Certificate number</dt><dd><?php echo esc_html( $e->cert_code ); ?></dd></div>
		<?php if ( $s['signer'] ) : ?><div><dt>Signed by</dt><dd><?php echo esc_html( $s['signer'] ); ?><small><?php echo esc_html( $s['signer_role'] ); ?></small></dd></div><?php endif; ?></dl>
		<p class="vnote">The name and course here should match the certificate you are holding. If they do not, the paper has been changed.</p>
		<p class="acts"><a class="btn" href="<?php echo esc_url( lit_url( 'certificate/' . $e->cert_code ) ); ?>">See the certificate</a></p></section>
	<?php elseif ( $busy ) : ?>
	<section class="panel verdict"><h1>Too many checks at once</h1><p>Wait ten minutes, then scan again. This says nothing about the certificate itself.</p></section>
	<?php elseif ( 'SAMPLE' === $code ) : ?>
	<section class="panel verdict"><h1>This is a sample</h1><p>It shows how a certificate looks. It has not been given to anyone.</p></section>
	<?php elseif ( '' !== $code ) : ?>
	<section class="panel verdict bad"><div class="vtop"><span class="vmark" aria-hidden="true">!</span><div><h1>We did not issue this certificate</h1><p>There is no certificate with the number <b><?php echo esc_html( mb_substr( $code, 0, 24 ) ); ?></b>. Check the number, or ask <?php echo esc_html( $s['name'] ); ?> about it.</p></div></div></section>
	<?php else : ?>
	<h1>Check a certificate</h1><p class="lede">Scan the QR code on the certificate, or type its number here.</p>
	<?php endif; ?>
	<?php if ( ! $found ) : ?><form method="get" class="bar" action="<?php echo esc_url( lit_url( 'verify' ) ); ?>"><?php if ( isset( $_GET['lit'] ) ) : ?><input type="hidden" name="lit" value="verify"><?php endif; // phpcs:ignore ?><label>Certificate number<input name="number" maxlength="12" autocomplete="off" autocapitalize="characters" required></label><button class="btn">Check</button></form><?php endif; ?>
</div>
