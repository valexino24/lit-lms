<?php
/**
 * A certificate, laid out on the church's own artwork (assets/cert-bg.webp, 2480 by 3508).
 * $e is a place on a learning path, or an old course enrolment. $c is that path or course.
 * $sample is set when an admin is only looking at the design.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Certificate', 'land' );
$s      = lit_settings();
$path   = isset( $c->course_ids );
$sample = ! empty( $sample );
$name   = $sample ? 'Your Student’s Name' : lit_name( $e->user_id );
// Long names get smaller so they stay on one line.
$size   = min( 230, (int) round( 3900 / max( 1, mb_strlen( $name ) ) ) );
// Allura has no letter for these Yoruba marks, so such names use a script font that does.
$marks  = preg_match( '/[\x{1E62}\x{1E63}\x{0300}-\x{036F}]/u', $name );
$n      = $path ? count( lit_path_courses( $c ) ) : 0;
$on     = wp_date( 'j F Y', (int) $e->completed_at );
?>
<div class="wrap certwrap">
	<?php if ( $sample ) : ?><p class="crumb noprint"><a href="<?php echo esc_url( lit_url( 'manage/path/' . $c->id ) ); ?>"><?php echo esc_html( $c->title ); ?></a></p><?php endif; ?>
	<div class="cert"><div class="cert-in">
		<img class="cert-bg" src="<?php echo esc_url( LIT_URL . 'assets/cert-bg.webp?v=' . LIT_VERSION ); ?>" alt="">
		<div class="cert-logos"><span><?php echo $s['logo'] ? '<img src="' . esc_url( $s['logo'] ) . '" alt="' . esc_attr( $s['name'] ) . '">' : lit_logo() . '<b>' . esc_html( $s['short'] ) . '</b>'; // phpcs:ignore ?></span><img src="<?php echo esc_url( $s['partner_logo'] ? $s['partner_logo'] : LIT_URL . 'assets/spiritbreed.webp' ); ?>" alt="Spiritbreed Ministry"></div>
		<h1 class="cert-t">Certificate</h1>
		<p class="cert-of"><span>of completion</span></p>
		<p class="cert-k">This is to certify that</p>
		<h2 class="cert-n<?php echo $marks ? ' marks' : ''; ?>" style="--n:<?php echo (int) $size; ?>"><?php echo esc_html( $name ); ?></h2>
		<p class="cert-d">has successfully completed <b><?php echo esc_html( $c->title ); ?></b>, <?php echo esc_html( $path ? 'a learning path of ' . lit_number_word( $n ) . ( 1 === $n ? ' course' : ' courses' ) . ' in ' . $s['name'] . '. ' . lit_cert_highlight( $c ) : 'a course in ' . $s['name'] . '.' ); ?><br>Completed on <?php echo esc_html( $on ); ?>.</p>
		<?php if ( $s['signer'] ) : ?><div class="cert-s"><span class="sig"><?php if ( $s['signature'] ) : ?><img src="<?php echo esc_url( $s['signature'] ); ?>" alt="Signature of <?php echo esc_attr( $s['signer'] ); ?>"><?php endif; ?></span><b><?php echo esc_html( $s['signer'] ); ?></b><span><?php echo esc_html( $s['signer_role'] ); ?></span></div><?php endif; ?>
		<p class="cert-c">Certificate <?php echo esc_html( $e->cert_code ); ?>. Check it at <?php echo esc_html( preg_replace( '~^https?://~', '', lit_url( 'certificate/' . $e->cert_code ) ) ); ?></p>
		<svg class="cert-seal" viewBox="0 0 400 400" aria-hidden="true"><path id="sealring" fill="none" d="M200 354a154 154 0 1 1 .1 0"/><text><textPath href="#sealring" textLength="960" lengthAdjust="spacing">certificate of completion · </textPath></text></svg>
	</div></div>
	<p class="acts noprint"><button type="button" class="btn" data-print>Print or save as PDF</button><span class="lede"><?php if ( $sample ) : ?>This is a sample. Nobody has been given it.<?php else : echo lit_icon( 'check' ); // phpcs:ignore ?> This certificate is genuine.<?php endif; ?></span></p>
</div>
