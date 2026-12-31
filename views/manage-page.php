<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$p = lit_site()['pages'][ $slug ];
lit_set( 'Edit: ' . $p['title'] );
$types = array(); foreach ( lit_section_types() as $k => $t ) { $types[ $k ] = array( 'name' => $t[0], 'fields' => $t[1] ); }
$pic = get_transient( 'lit_picture_' . get_current_user_id() );
?>
<div class="wrap narrow"><p class="crumb"><a href="<?php echo esc_url( lit_url( 'manage/pages' ) ); ?>">Website</a></p>
	<div class="headrow"><h1><?php echo esc_html( $p['title'] ); ?></h1><a class="btn btn-line" href="<?php echo esc_url( 'home' === $slug ? lit_home_url() : lit_url( 'page/' . $slug ) ); ?>" target="_blank" rel="noopener">See the page</a></div>
	<details class="wset panel"<?php echo $pic ? ' open' : ''; ?>><summary><?php echo lit_icon( 'plus' ); // phpcs:ignore ?> Add a picture</summary>
		<?php if ( $pic ) : ?><div class="copy"><img src="<?php echo esc_url( $pic ); ?>" alt="" style="max-height:8rem"><textarea readonly rows="2"><?php echo esc_textarea( $pic ); ?></textarea><button type="button" class="btn" data-copy>Copy address</button></div><?php endif; ?>
		<form method="post" enctype="multipart/form-data" class="bar"><?php echo lit_nonce( 'add_picture' ); // phpcs:ignore ?><label>Picture<input type="file" name="picture" accept="image/png,image/jpeg,image/webp" required></label><button class="btn btn-line">Upload</button></form></details>
	<p><small>Put *stars* around words in a heading to show them in colour.</small></p>
	<form method="post" class="stack" data-page><?php echo lit_nonce( 'save_site' ); // phpcs:ignore ?><input type="hidden" name="page" value="<?php echo esc_attr( $slug ); ?>"><textarea name="data" hidden></textarea>
		<?php if ( 'home' !== $slug ) : ?><label>Page title<input name="title" value="<?php echo esc_attr( $p['title'] ); ?>"></label><?php endif; ?>
		<div id="sections" data-types="<?php echo esc_attr( wp_json_encode( $types ) ); ?>" data-value="<?php echo esc_attr( wp_json_encode( $p['sections'] ) ); ?>" data-photos="<?php echo esc_attr( wp_json_encode( lit_photos() ) ); ?>" data-base="<?php echo esc_url( LIT_URL . 'assets/photos/' ); ?>"></div>
		<div class="bar"><label>Add a section<select id="newsection"><?php foreach ( $types as $k => $t ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $t['name'] ); ?></option><?php endforeach; ?></select></label><button type="button" class="btn btn-line" data-addsection>Add section</button></div>
		<div class="savebar"><button class="btn">Save page</button></div>
	</form>
	<?php if ( 'home' !== $slug ) { echo lit_button( 'delete_page', array( 'page' => $slug ), 'Delete this page', 'btn-link danger', 'Delete this page? You can bring it back from History.' ); } // phpcs:ignore ?>
</div>
