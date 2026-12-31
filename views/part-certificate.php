<?php
/** The certificate itself, laid out on the church's artwork (assets/cert-bg.webp, 2480 by 3508). Needs $c, $e and perhaps $sample. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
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
$fit    = function ( $t, $size, $room ) { return min( $size, (int) round( $size * $room / max( 1, mb_strlen( $t ) ) ) ); };
?>
	<div class="cert"><div class="cert-in">
		<img class="cert-bg" src="<?php echo esc_url( LIT_URL . 'assets/cert-bg.webp?v=' . LIT_VERSION ); ?>" alt="">
		<div class="cert-logos"><span><?php echo $s['logo'] ? '<img src="' . esc_url( $s['logo'] ) . '" alt="' . esc_attr( $s['name'] ) . '">' : lit_logo( '30rem' ) . '<b>' . esc_html( $s['short'] ) . '</b>'; // phpcs:ignore ?></span><img src="<?php echo esc_url( $s['partner_logo'] ? $s['partner_logo'] : LIT_URL . 'assets/spiritbreed.webp' ); ?>" alt="Spiritbreed Ministry"></div>
		<h1 class="cert-t" data-c="cert_title" style="--n:<?php echo (int) $fit( $s['cert_title'], 233, 11.5 ); ?>"><?php echo esc_html( $s['cert_title'] ); ?></h1>
		<p class="cert-of"><span data-c="cert_kind" style="--n:<?php echo (int) $fit( $s['cert_kind'], 75, 24 ); ?>"><?php echo esc_html( $s['cert_kind'] ); ?></span></p>
		<p class="cert-k" data-c="cert_intro"><?php echo esc_html( $s['cert_intro'] ); ?></p>
		<h2 class="cert-n<?php echo $marks ? ' marks' : ''; ?>" style="--n:<?php echo (int) $size; ?>"><?php echo esc_html( $name ); ?></h2>
		<p class="cert-d">has successfully completed <b><?php echo esc_html( $c->title ); ?></b>, <?php echo esc_html( $path ? 'a learning path of ' . lit_number_word( $n ) . ( 1 === $n ? ' course' : ' courses' ) . ' in ' . $s['name'] . '.' : 'a course in ' . $s['name'] . '.' ); ?><?php if ( $path ) : ?> <span data-c="cert_text[<?php echo (int) $c->id; ?>]"><?php echo esc_html( lit_cert_highlight( $c ) ); ?></span><?php endif; ?><br>Completed on <?php echo esc_html( $on ); ?>.</p>
		<?php if ( $s['signer'] ) : ?><div class="cert-s"><span class="sig"><?php if ( $s['signature'] ) : ?><img src="<?php echo esc_url( $s['signature'] ); ?>" alt="Signature of <?php echo esc_attr( $s['signer'] ); ?>"><?php else : ?><i data-c="sign_text" style="--n:<?php echo (int) $fit( $s['sign_text'], 165, 15 ); ?>"><?php echo esc_html( $s['sign_text'] ); ?></i><?php endif; ?></span><b data-c="signer"><?php echo esc_html( $s['signer'] ); ?></b><span data-c="signer_role"><?php echo esc_html( $s['signer_role'] ); ?></span></div><?php endif; ?>
		<div class="cert-q"><span>Scan to verify</span><?php echo lit_qr_svg( lit_url( 'verify/' . $e->cert_code ) ); // phpcs:ignore ?></div>
		<svg class="cert-seal" viewBox="0 0 400 400" aria-hidden="true"><path id="sealring" fill="none" d="M200 354a154 154 0 1 1 .1 0"/><text><textPath href="#sealring" textLength="960" lengthAdjust="spacing" data-c="cert_seal" data-tail=" · "><?php echo esc_html( $s['cert_seal'] ); ?> · </textPath></text></svg>
	</div></div>
