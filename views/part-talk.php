<?php
/** Private notes, and questions to the group's instructor, under a lesson. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$note  = $preview ? '' : (string) lit_val( 'SELECT body FROM {notes} WHERE user_id = %d AND item_id = %d', $uid, $i->id );
$posts = lit_posts( $i, $uid, $e );
?>
<div class="talk">
<?php if ( ! $preview ) : ?><details id="notes"><summary>My notes<?php echo $note ? ' (1)' : ''; ?></summary><form method="post" class="stack"><?php echo lit_nonce( 'note' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><label class="sr" for="notebox">My notes</label><textarea id="notebox" name="body" rows="4" placeholder="Only you can see this"><?php echo esc_textarea( $note ); ?></textarea><div><button class="btn btn-line">Save note</button></div></form></details><?php endif; ?>
<details id="ask"<?php echo $preview && $posts ? ' open' : ''; ?>><summary><?php echo $preview ? 'Questions' : 'Ask a question'; ?><?php echo $posts ? ' (' . count( $posts ) . ')' : ''; ?></summary>
	<?php foreach ( $posts as $p ) { $can_reply = ! $preview || lit_can_answer( $p, $uid ); require LIT_DIR . 'views/part-thread.php'; } ?>
	<?php if ( ! $preview ) : ?><form method="post" class="stack"><?php echo lit_nonce( 'post' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><label for="askbox" class="sr">Ask a question</label><textarea id="askbox" name="body" rows="3" required placeholder="Ask your instructor. Other students with the same instructor can see this and reply."></textarea><div><button class="btn btn-line">Ask question</button></div></form><?php elseif ( ! $posts ) : ?><p>No questions yet.</p><?php endif; ?>
</details></div>
