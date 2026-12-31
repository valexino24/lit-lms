<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php if ( $last->content ) : ?><div class="handed"><?php echo nl2br( esc_html( $last->content ) ); ?></div><?php endif; ?>
<?php if ( $last->link ) : ?><p>Link: <a href="<?php echo esc_url( $last->link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $last->link ); ?></a></p><?php endif; ?>
<?php if ( $last->file_path ) : ?><p>File: <a href="<?php echo esc_url( lit_url( 'file/' . $last->id ) ); ?>"><?php echo esc_html( $last->file_name ); ?></a></p><?php endif; ?>
