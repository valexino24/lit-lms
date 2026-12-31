<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$subs = $preview ? array() : lit_attempts( $i->id, $uid );
$last = $subs ? end( $subs ) : null;
$form = $can && ( ! $last || 'graded' !== $last->status );
?>
<?php if ( $last ) : ?>
<div class="panelbox" id="result">
	<?php if ( 'graded' === $last->status ) : ?>
	<p class="score <?php echo $last->score >= $i->pass_mark ? 'pass' : 'fail'; ?>"><b><?php echo esc_html( lit_score( $last->score ) ); ?></b><span><?php echo $last->score >= $i->pass_mark ? 'Passed' : 'Not passed'; ?>. The pass mark is <?php echo (int) $i->pass_mark; ?>%.</span></p>
	<?php elseif ( 'returned' === $last->status ) : ?><h2>Your instructor asked for changes</h2>
	<?php else : ?><h2>Handed in <?php echo esc_html( lit_date( $last->submitted_at, true ) ); ?></h2><p>Your instructor will read it. <?php echo $can ? 'You can still change it until it is marked.' : ''; ?></p><?php endif; ?>
	<?php if ( $last->feedback ) : ?><blockquote><?php echo nl2br( esc_html( $last->feedback ) ); ?><?php if ( $last->graded_by ) : ?><cite><?php echo esc_html( lit_name( $last->graded_by ) ); ?></cite><?php endif; ?></blockquote><?php endif; ?>
	<?php if ( ! $form ) : require LIT_DIR . 'views/part-work.php'; endif; ?>
</div>
<?php endif; ?>
<?php if ( $form || $preview ) : ?>
<form method="post" enctype="multipart/form-data" class="stack work" id="work"<?php echo $last && $last->file_path ? ' data-has="1"' : ''; ?>>
	<?php if ( $form ) { echo lit_nonce( 'submit_assignment' ); } // phpcs:ignore ?>
	<input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>">
	<label>Your answer<textarea name="content" rows="10"><?php echo $last ? esc_textarea( $last->content ) : ''; ?></textarea></label>
	<div class="extras">
		<label class="plus"><?php echo lit_icon( 'plus' ); // phpcs:ignore ?><span data-name="Attach a file"><?php echo $last && $last->file_name ? esc_html( 'Replace ' . $last->file_name ) : 'Attach a file'; ?></span><input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt,.mp3,.m4a" data-max="<?php echo (int) lit_file_limit(); ?>"></label>
		<details class="plus-link"<?php echo $last && $last->link ? ' open' : ''; ?>><summary class="plus"><?php echo lit_icon( 'plus' ); // phpcs:ignore ?><span>Add a link</span></summary><input type="text" inputmode="url" autocapitalize="none" name="link" aria-label="Link" placeholder="https://" value="<?php echo $last ? esc_attr( $last->link ) : ''; ?>"></details>
		<small>Both are optional. Files can be PDF, Word, a picture or audio, up to <?php echo esc_html( size_format( lit_file_limit() ) ); ?>.</small>
	</div>
	<?php if ( $form && $last ) : ?><div><button class="btn btn-line">Hand in again</button></div><?php endif; ?>
</form>
<?php elseif ( ! $last ) : ?>
<div class="panelbox"><p class="closed"><?php echo lit_icon( 'lock' ); // phpcs:ignore ?> This assignment closed on <?php echo esc_html( lit_close_date( $st->closes ) ); ?>.</p></div>
<?php endif; ?>
