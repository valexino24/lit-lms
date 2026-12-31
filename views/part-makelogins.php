<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
	<?php
	$made = get_transient( 'lit_new_logins_' . get_current_user_id() );
	if ( $made ) :
		delete_transient( 'lit_new_logins_' . get_current_user_id() );
		$text = '';
		foreach ( $made as $m ) { $text .= $m[0] . "\nWelcome to " . lit_settings( 'name' ) . '. Log in at ' . lit_url( 'login' ) . "\nEmail: " . $m[1] . "\nPassword: " . $m[2] . "\n\n"; }
	?>
	<div class="panel pad"><h2><?php echo esc_html( lit_plural( count( $made ), 'login' ) ); ?> ready to send</h2><p>Copy these now. The passwords are not shown again.</p>
	<div class="copy"><textarea readonly rows="<?php echo (int) min( 16, 5 * count( $made ) ); ?>"><?php echo esc_textarea( trim( $text ) ); ?></textarea><button type="button" class="btn" data-copy>Copy</button></div></div>
	<?php endif; ?>
	<?php $can = array_filter( lit_assignable( get_current_user_id() ), function ( $c ) { return 'rolling' === $c->schedule || 'ended' !== lit_course_state( $c ); } ); ?>
	<details class="wset panel"><summary><?php echo lit_icon( 'plus' ); // phpcs:ignore ?> Make logins</summary>
		<form method="post" class="stack"><?php echo lit_nonce( 'add_people' ); // phpcs:ignore ?>
			<label>Students, one on each line<textarea name="people" rows="5" placeholder="Ada Obi, ada@example.com"></textarea><small>Write a name, then an email address. You can paste straight from a spreadsheet, up to 200 at a time.</small></label>
			<?php if ( $can ) : ?><fieldset><legend>Put students on</legend><?php foreach ( lit_rows( "SELECT * FROM {paths} WHERE status = 'published' ORDER BY title" ) as $p ) : if ( 'ended' === lit_path_state( $p ) ) { continue; } ?><label class="tick"><input type="checkbox" name="paths[]" value="<?php echo (int) $p->id; ?>"> <span><?php echo esc_html( $p->title ); ?> <small>learning path</small></span></label><?php endforeach; ?><?php foreach ( $can as $c ) : ?><label class="tick"><input type="checkbox" name="courses[]" value="<?php echo (int) $c->id; ?>"> <?php echo esc_html( $c->title ); ?></label><?php endforeach; ?></fieldset><?php endif; ?>
			<div><button class="btn">Make logins</button></div>
		</form>
	</details>
