<?php
/** Certificates: who has one, and how they look. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Certificates' );
$s     = lit_settings();
$edit  = 'design' === ( $_GET['tab'] ?? '' ); // phpcs:ignore
$find  = isset( $_GET['find'] ) && is_string( $_GET['find'] ) ? sanitize_text_field( wp_unslash( $_GET['find'] ) ) : ''; // phpcs:ignore
$all   = lit_certificates();
$rows  = '' === $find ? $all : lit_certificates( $find );
$paths = lit_rows( 'SELECT * FROM {paths} ORDER BY title' );
$going = (int) lit_val( 'SELECT COUNT(*) FROM {path_members} WHERE joined_at > 0 AND completed_at = 0' );
$month = count( array_filter( $all, function ( $r ) { return $r->completed_at > time() - 30 * DAY_IN_SECONDS; } ) );
?>
<div class="wrap">
	<h1>Certificates</h1>
	<p class="lede">A student receives one automatically when they finish every course on a learning path.</p>
	<nav class="links qtabs" aria-label="Certificates"><a href="<?php echo esc_url( lit_url( 'manage/certificates' ) ); ?>"<?php echo $edit ? '' : ' aria-current="page"'; ?>>Issued <span><?php echo count( $all ); ?></span></a><a href="<?php echo esc_url( lit_url( 'manage/certificates', array( 'tab' => 'design' ) ) ); ?>"<?php echo $edit ? ' aria-current="page"' : ''; ?>>Edit certificate</a></nav>
	<?php if ( ! $edit ) : ?>
	<div class="todo"><div><b><?php echo count( $all ); ?></b><span>issued</span></div><div><b><?php echo (int) $month; ?></b><span>in the last 30 days</span></div><div><b><?php echo (int) $going; ?></b><span>still working towards one</span></div></div>
	<?php if ( $all ) : ?><form method="get" class="bar" action="<?php echo esc_url( lit_url( 'manage/certificates' ) ); ?>"><?php if ( isset( $_GET['lit'] ) ) : ?><input type="hidden" name="lit" value="manage/certificates"><?php endif; // phpcs:ignore ?><label>Find by name, email or number<input type="search" name="find" value="<?php echo esc_attr( $find ); ?>"></label><button class="btn btn-line">Search</button></form><?php endif; ?>
	<ul class="items list slist"><?php foreach ( array_slice( $rows, 0, 300 ) as $r ) : ?><li><a href="<?php echo esc_url( lit_url( 'certificate/' . $r->cert_code ) ); ?>"><span class="face"><?php echo esc_html( mb_strtoupper( mb_substr( lit_name( $r->user_id ), 0, 1 ) ) ); ?></span><span class="what"><b><?php echo esc_html( lit_name( $r->user_id ) ); ?></b><small><?php echo esc_html( $r->title ); ?><br>Number <?php echo esc_html( $r->cert_code ); ?></small></span><span class="when"><?php echo esc_html( wp_date( 'j M Y', (int) $r->completed_at ) ); ?></span></a></li><?php endforeach; ?></ul>
	<?php if ( ! $rows ) : ?><?php echo $all ? lit_empty( 'search', 'Nobody matches that', 'Check the spelling, or try part of the name, the email or the certificate number.', array( 'Show every certificate' => 'manage/certificates' ) ) : lit_empty( 'certificates', 'No certificates yet', 'The first one appears here when a student finishes every course on a learning path.', array( 'See the learning paths' => 'manage/paths', 'See students' => 'students' ) ); // phpcs:ignore ?><?php endif; ?>
	<?php foreach ( $paths as $p ) : $n = (int) lit_val( "SELECT COUNT(*) FROM {path_members} WHERE path_id = %d AND cert_code <> ''", $p->id ); $m = (int) lit_val( 'SELECT COUNT(*) FROM {path_members} WHERE path_id = %d AND joined_at > 0', $p->id ); ?><p class="meta"><b><?php echo esc_html( $p->title ); ?></b><span><?php echo esc_html( $p->certificate ? $n . ' of ' . lit_plural( $m, 'student' ) . ' have a certificate' : 'gives no certificate' ); ?></span></p><?php endforeach; ?>
	<?php else : ?>
	<div class="certedit">
	<form method="post" enctype="multipart/form-data" class="stack panel pad"><?php echo lit_nonce( 'save_cert' ); // phpcs:ignore ?>
		<div class="shorts"><label>Title<input name="cert_title" maxlength="24" value="<?php echo esc_attr( $s['cert_title'] ); ?>" data-cert></label><label>Line under the title<input name="cert_kind" maxlength="34" value="<?php echo esc_attr( $s['cert_kind'] ); ?>" data-cert></label></div>
		<label>Before the student’s name<input name="cert_intro" maxlength="80" value="<?php echo esc_attr( $s['cert_intro'] ); ?>" data-cert></label>
		<label>Around the gold seal<input name="cert_seal" maxlength="34" value="<?php echo esc_attr( $s['cert_seal'] ); ?>" data-cert></label>
		<div class="shorts"><label>Signed by<input name="signer" value="<?php echo esc_attr( $s['signer'] ); ?>" data-cert></label><label>Their title<input name="signer_role" value="<?php echo esc_attr( $s['signer_role'] ); ?>" data-cert></label></div>
		<label>Signature in handwriting<input name="sign_text" maxlength="40" value="<?php echo esc_attr( $s['sign_text'] ); ?>" data-cert><small>Written in the same handwriting font as the student’s name. Empty leaves the line blank to sign by hand.</small></label>
		<label>Or a picture of the signature<input type="file" name="signature" accept="image/png,image/jpeg,image/webp"><small>A clear photo on plain white paper. It replaces the handwriting above.</small></label>
		<?php if ( $s['signature'] ) : ?><div class="thumb"><img src="<?php echo esc_url( $s['signature'] ); ?>" alt="Signature"><label class="tick"><input type="checkbox" name="clear_signature" value="1"> Remove</label></div><?php endif; ?>
		<label>Ministry logo<input type="file" name="partner_logo" accept="image/png,image/jpeg,image/webp"><small>Shown beside the LIT logo. Add the original file for the sharpest print.</small></label>
		<?php if ( $s['partner_logo'] ) : ?><div class="thumb"><img src="<?php echo esc_url( $s['partner_logo'] ); ?>" alt="Ministry logo"><label class="tick"><input type="checkbox" name="clear_partner_logo" value="1"> Go back to the built-in one</label></div><?php endif; ?>
		<?php foreach ( $paths as $p ) : ?><label>What it says for <?php echo esc_html( $p->title ); ?><textarea name="cert_text[<?php echo (int) $p->id; ?>]" rows="4" maxlength="320" data-cert placeholder="<?php echo esc_attr( lit_cert_highlight( $p ) ); ?>"><?php echo esc_textarea( $p->cert_text ); ?></textarea><small>One or two sentences on what students learned. The path’s name and the date are added for you. Empty lists the courses. <a href="<?php echo esc_url( lit_url( 'manage/certificate/' . $p->id ) ); ?>">See full size</a></small></label><?php endforeach; ?>
		<div><button class="btn">Save certificate</button></div>
	</form>
	<div class="certshow"><?php if ( $paths ) : $c = $paths[0]; $sample = true; $e = (object) array( 'user_id' => 0, 'completed_at' => $c->ends_at ? $c->ends_at - 60 : time(), 'cert_code' => 'SAMPLE' ); require LIT_DIR . 'views/part-certificate.php'; else : ?><?php echo lit_empty( 'paths', 'Create a learning path first', 'Certificates come from learning paths. Once you have one, a preview appears here.', array( 'Create a learning path' => 'manage/newpath' ), true ); // phpcs:ignore ?><?php endif; ?></div>
	</div>
	<?php endif; ?>
</div>
