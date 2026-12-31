<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
lit_set( 'Website' );
$s = lit_site();
$w = array(); foreach ( $s['wording'] as $a => $b ) { $w[] = array( 'from' => $a, 'to' => $b ); }
?>
<div class="wrap narrow"><div class="headrow"><h1>Website</h1><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/history' ) ); ?>">History and undo</a></div>
	<p class="lede">Everything here goes live as soon as you save. Claude can change it too, once connected.</p>
	<h2 id="homesections">Home page sections</h2>
	<p class="lede">Switch a section off to hide it. Nothing is deleted, and you can switch it back on at any time.</p>
	<ul class="items list switches"><?php foreach ( $s['pages']['home']['sections'] as $x ) : ?><li><div><span class="what"><b><?php echo esc_html( lit_section_name( $x ) ); ?></b><small><?php echo esc_html( lit_section_types()[ $x['type'] ][0] ); ?></small></span>
		<form method="post" class="inline"><?php echo lit_nonce( 'toggle_section' ); // phpcs:ignore ?><input type="hidden" name="page" value="home"><input type="hidden" name="section_id" value="<?php echo esc_attr( $x['id'] ); ?>"><button class="switch" role="switch" aria-checked="<?php echo $x['hidden'] ? 'false' : 'true'; ?>" aria-label="Show <?php echo esc_attr( lit_section_name( $x ) ); ?>"><i></i><span><?php echo $x['hidden'] ? 'Hidden' : 'Showing'; ?></span></button></form></div></li><?php endforeach; ?></ul>
	<p><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'manage/pages/home' ) ); ?>">Edit words and pictures</a></p>
	<h2>Pages</h2>
	<ul class="items list"><?php foreach ( $s['pages'] as $k => $p ) : ?><li><a href="<?php echo esc_url( lit_url( 'manage/pages/' . $k ) ); ?>"><span class="what"><b><?php echo esc_html( $p['title'] ); ?></b><small><?php echo esc_html( lit_plural( count( $p['sections'] ), 'section' ) ); ?><?php echo 'home' === $k ? '' : ', link: ' . esc_html( $k ); ?></small></span><?php echo lit_icon( 'chevron' ); // phpcs:ignore ?></a></li><?php endforeach; ?></ul>
	<form method="post" class="bar"><?php echo lit_nonce( 'add_page' ); // phpcs:ignore ?><label>New page<input name="title" required placeholder="About us"></label><button class="btn">Add page</button></form>
	<h2>Menu, footer and wording</h2>
	<form method="post" class="stack panel pad" data-site><?php echo lit_nonce( 'save_site' ); // phpcs:ignore ?><textarea name="data" hidden></textarea>
		<div data-list="menu" data-fields="label:Menu label,link:Link" data-value="<?php echo esc_attr( wp_json_encode( $s['menu'] ) ); ?>" data-title="Top menu"></div>
		<label>Footer text<textarea rows="2" data-key="footer_text"><?php echo esc_textarea( $s['footer']['text'] ); ?></textarea></label>
		<div data-list="footer_links" data-fields="label:Footer label,link:Link" data-value="<?php echo esc_attr( wp_json_encode( $s['footer']['links'] ) ); ?>" data-title="Footer links"></div>
		<div data-list="wording" data-fields="from:Change this wording,to:To this" data-value="<?php echo esc_attr( wp_json_encode( $w ) ); ?>" data-title="Change any label on the site"></div>
		<p><small>A link can be a page name such as <b>courses</b>, <b>register</b>, <b>login</b> or a page above, or a full web address. For wording, type the label exactly as it appears, for example “My learning”.</small></p>
		<details><summary>Extra styling (CSS)</summary><label>CSS<textarea rows="8" data-key="css" spellcheck="false"><?php echo esc_textarea( $s['css'] ); ?></textarea></label></details>
		<div><button class="btn">Save</button></div>
	</form>
</div>
