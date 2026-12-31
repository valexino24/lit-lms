<?php
/** Private notes, and questions to the group's instructor, under a lesson. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$note  = $preview ? '' : (string) lit_val( 'SELECT body FROM {notes} WHERE user_id = %d AND item_id = %d', $uid, $i->id );
$posts = lit_posts( $i, $uid, $e );
?>
<div class="talk">
<?php if ( ! $preview ) : ?><details id="notes"><summary>My notes<?php echo $note ? ' (1)' : ''; ?></summary><form method="post" class="stack"><?php echo lit_nonce( 'note' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><label class="sr" for="notebox">My notes</label><textarea id="notebox" name="body" rows="4" placeholder="Only you can see this"><?php echo esc_textarea( $note ); ?></textarea><div><button class="btn btn-line">Save note</button></div></form></details><?php endif; ?>
<details id="ask"<?php echo $preview && $posts ? ' open' : ''; ?>><summary><?php echo $preview ? 'Questions' : 'Ask a question'; ?><?php echo $posts ? ' (' . count( $posts ) . ')' : ''; ?></summary>
	<?php foreach ( $posts as $p ) : ?><div class="post"><p class="meta"><b><?php echo esc_html( lit_name( $p->user_id ) ); ?></b><span><?php echo esc_html( human_time_diff( $p->created_at ) ); ?> ago</span></p><p><?php echo nl2br( esc_html( $p->body ) ); ?></p>
		<?php foreach ( $p->replies as $x ) : ?><div class="reply"><p class="meta"><b><?php echo esc_html( lit_name( $x->user_id ) ); ?></b><?php echo user_can( $x->user_id, 'lit_teach' ) ? '<span>Instructor</span>' : ''; ?></p><p><?php echo nl2br( esc_html( $x->body ) ); ?></p></div><?php endforeach; ?>
		<?php if ( ! $preview || lit_can_answer( $p, $uid ) ) : ?><details class="answer"><summary>Reply</summary><form method="post" class="stack"><?php echo lit_nonce( 'post' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><input type="hidden" name="parent_id" value="<?php echo (int) $p->id; ?>"><textarea name="body" rows="3" required aria-label="Your reply"></textarea><div><button class="btn">Post reply</button></div></form></details><?php endif; ?>
		<?php if ( (int) $p->user_id === $uid || lit_can_answer( $p, $uid ) ) { echo lit_button( 'delete_post', array( 'post_id' => $p->id ), 'Delete', 'btn-link danger', 'Delete this question and its replies?' ); } // phpcs:ignore ?></div><?php endforeach; ?>
	<?php if ( ! $preview ) : ?><form method="post" class="stack"><?php echo lit_nonce( 'post' ); // phpcs:ignore ?><input type="hidden" name="item_id" value="<?php echo (int) $i->id; ?>"><label for="askbox" class="sr">Ask a question</label><textarea id="askbox" name="body" rows="3" required placeholder="Ask your instructor. Your group can see this and reply."></textarea><div><button class="btn btn-line">Ask question</button></div></form><?php elseif ( ! $posts ) : ?><p>No questions yet.</p><?php endif; ?>
</details></div>
