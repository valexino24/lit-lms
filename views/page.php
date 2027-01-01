<?php
/** A public page, drawn from its saved sections. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$site = lit_site();
$page = $site['pages'][ $slug ];
lit_set( 'home' === $slug ? lit_settings( 'name' ) : $page['title'], 'land' );
$btn = function ( $x, $n = '', $line = false ) {
	$label = $x[ 'button' . $n ] ?? '';
	$link  = $x[ 'button' . $n . '_link' ] ?? '';
	if ( '' === $label || '' === $link ) { return ''; }
	if ( 'register' === $link ) { $label = is_user_logged_in() ? 'Continue learning' : ( lit_can_signup() ? $label : 'Log in' ); }
	return '<a class="btn' . ( $line ? ' btn-line' : '' ) . '" href="' . esc_url( lit_link( $link ) ) . '">' . esc_html( $label ) . '</a>';
};
$paths = lit_rows( "SELECT * FROM {paths} WHERE status = 'published' ORDER BY starts_at" );
// The learning paths section shows itself once there is a published path.
$list = array_values( array_filter( $page['sections'], function ( $x ) use ( $paths ) { return ! $x['hidden'] && ( 'paths' !== $x['type'] || $paths ); } ) );
if ( ! $list ) : ?><section class="sec"><div class="wrap"><h1><?php echo esc_html( $page['title'] ); ?></h1></div></section><?php endif;
$h = 'h1'; $pics = 0;
foreach ( $list as $x ) :
	$t = $x['title'] ?? '';
	if ( 'hero' !== $x['type'] && '' !== $t && 'h1' === $h && $x !== $list[0] ) { $h = 'h2'; }
	$anchor = 'courses' === $x['type'] ? 'courses' : ( 'faq' === $x['type'] ? 'faqs' : ( 'steps' === $x['type'] ? 'how' : ( 'paths' === $x['type'] ? 'paths' : 's-' . $x['id'] ) ) );
	$flip   = 'picture' === $x['type'] && 'dark' !== $x['back'] && 0 === ++$pics % 2 ? ' flip' : '';
?>
<section class="sec s-<?php echo esc_attr( $x['type'] ); ?> on-<?php echo esc_attr( $x['back'] . $flip ); ?>" id="<?php echo esc_attr( $anchor ); ?>"><div class="wrap">
<?php if ( 'hero' === $x['type'] ) : ?>
	<div class="hero-t"><h1><?php echo lit_title( $t ); ?></h1><?php if ( $x['text'] ) : ?><p><?php echo nl2br( esc_html( $x['text'] ) ); ?></p><?php endif; ?><div class="acts"><?php echo $btn( $x ) . $btn( $x, '2', true ); // phpcs:ignore ?></div></div>
	<?php if ( $x['image'] ) : ?><div class="hero-p"><?php echo lit_pic( $x['image'], '(max-width:80rem) 94vw, 76rem', true ); // phpcs:ignore ?></div>
	<?php else :
		$first = lit_rows( "SELECT * FROM {courses} WHERE status = 'published' ORDER BY starts_at DESC LIMIT 1" );
		if ( $first ) : $first = $first[0]; ?>
	<a class="hero-c" href="<?php echo esc_url( lit_url( 'courses/' . $first->slug ) ); ?>"><?php echo lit_thumb( $first, lit_course_minutes( $first->id ) ); // phpcs:ignore ?><b><?php echo esc_html( $first->title ); ?></b><span class="hero-w"><?php foreach ( array_slice( lit_weeks( $first->id ), 0, 3 ) as $n => $w ) : ?><span><?php echo lit_icon( lit_week_state( $first, $w, $n + 1, null )->open ? 'lesson' : 'lock' ); // phpcs:ignore ?><?php echo esc_html( lit_part_word( $first->id ) . ' ' . ( (int) $n + 1 ) ); ?><?php echo 'Week ' . ( $n + 1 ) === $w->title ? '' : ': ' . esc_html( $w->title ); ?></span><?php endforeach; ?></span></a>
	<?php endif; endif; $h = 'h2'; ?>
<?php elseif ( 'facts' === $x['type'] ) : ?>
	<?php if ( $t ) : ?><<?php echo $h; // phpcs:ignore ?>><?php echo lit_title( $t ); // phpcs:ignore ?></<?php echo $h; // phpcs:ignore ?>><?php endif; ?><ul class="facts"><?php foreach ( $x['items'] as $i ) : ?><li><b><?php echo esc_html( $i['title'] ); ?></b><?php if ( $i['text'] ) : ?><span><?php echo esc_html( $i['text'] ); ?></span><?php endif; ?></li><?php endforeach; ?></ul>
<?php elseif ( 'cta' === $x['type'] ) : ?>
	<div class="cta-box<?php echo empty( $x['image'] ) ? '' : ' has-pic'; ?>"><div><?php if ( $t ) : ?><<?php echo $h; // phpcs:ignore ?>><?php echo lit_title( $t ); // phpcs:ignore ?></<?php echo $h; // phpcs:ignore ?>><?php endif; ?><?php if ( $x['text'] ) : ?><p class="lede"><?php echo nl2br( esc_html( $x['text'] ) ); ?></p><?php endif; ?><div class="acts"><?php echo $btn( $x ); // phpcs:ignore ?></div></div><?php if ( ! empty( $x['image'] ) ) : ?><?php echo lit_pic( $x['image'], '(max-width:47.99rem) 94vw, 38rem' ); // phpcs:ignore ?><?php endif; ?></div>
<?php elseif ( 'quote' === $x['type'] ) : ?>
	<figure><blockquote><?php echo nl2br( esc_html( $x['text'] ) ); ?></blockquote><?php if ( $x['name'] ) : ?><figcaption><?php echo esc_html( $x['name'] ); ?></figcaption><?php endif; ?></figure>
<?php elseif ( 'picture' === $x['type'] ) : ?>
	<div><?php if ( $t ) : ?><<?php echo $h; // phpcs:ignore ?>><?php echo lit_title( $t ); ?></<?php echo $h; // phpcs:ignore ?>><?php endif; ?><div class="prose"><?php echo lit_clean_html( $x['body'] ); // phpcs:ignore ?></div><div class="acts"><?php echo $btn( $x ); // phpcs:ignore ?></div></div><?php if ( $x['image'] ) : ?><?php echo lit_pic( $x['image'], '(max-width:47.99rem) 94vw, 38rem' ); // phpcs:ignore ?><?php endif; ?>
<?php else : ?>
	<?php if ( $t ) : ?><<?php echo $h; // phpcs:ignore ?>><?php echo lit_title( $t ); ?></<?php echo $h; // phpcs:ignore ?>><?php endif; ?>
	<?php if ( ! empty( $x['text'] ) ) : ?><p class="lede"><?php echo nl2br( esc_html( $x['text'] ) ); ?></p><?php endif; ?>
	<?php if ( 'text' === $x['type'] ) : ?><div class="prose big"><?php echo $x['body'] ? lit_clean_html( $x['body'] ) : ''; // phpcs:ignore ?></div>
	<?php elseif ( in_array( $x['type'], array( 'numbered', 'steps' ), true ) ) : ?><ol><?php foreach ( $x['items'] as $i ) : ?><li><b><?php echo esc_html( $i['title'] ); ?></b><?php if ( $i['text'] ) : ?><span><?php echo nl2br( esc_html( $i['text'] ) ); ?></span><?php endif; ?></li><?php endforeach; ?></ol>
	<?php elseif ( 'checklist' === $x['type'] ) : ?><ul class="ticks"><?php foreach ( $x['items'] as $i ) : ?><li><?php echo lit_icon( 'check' ); // phpcs:ignore ?><span><?php echo esc_html( $i['title'] ); ?><?php echo $i['text'] ? '<small>' . esc_html( $i['text'] ) . '</small>' : ''; ?></span></li><?php endforeach; ?></ul>
	<?php elseif ( 'cards' === $x['type'] ) : ?><div class="boxes"><?php foreach ( $x['items'] as $i ) : ?><div class="panel"><?php if ( ! empty( $i['image'] ) ) : ?><?php echo lit_pic( $i['image'] ); // phpcs:ignore ?><?php endif; ?><div class="pad"><b><?php echo esc_html( $i['title'] ); ?></b><p><?php echo nl2br( esc_html( $i['text'] ) ); ?></p></div></div><?php endforeach; ?></div>
	<?php elseif ( 'faq' === $x['type'] ) : ?><div class="faqs"><?php foreach ( $x['items'] as $i ) : ?><details><summary><?php echo esc_html( $i['title'] ); ?><?php echo lit_icon( 'down' ); // phpcs:ignore ?></summary><p><?php echo nl2br( esc_html( $i['text'] ) ); ?></p></details><?php endforeach; ?></div>
	<?php elseif ( 'paths' === $x['type'] ) : ?><div class="pathcards"><?php foreach ( $paths as $p ) { require LIT_DIR . 'views/part-pathcard.php'; } ?></div>
	<?php elseif ( 'courses' === $x['type'] ) :
		$cs = lit_rows( "SELECT * FROM {courses} WHERE status = 'published' ORDER BY starts_at DESC LIMIT 30" );
		// Courses people can still join come first, the soonest at the front.
		usort( $cs, 'lit_soonest' );
		if ( ! $cs ) : ?><p class="lede">The first course is being prepared. Check back soon.</p><?php endif; ?>
		<div class="cards"><?php foreach ( $cs as $c ) { require LIT_DIR . 'views/part-card.php'; } ?></div>
	<?php endif; ?>
<?php endif; ?>
</div></section>
<?php endforeach; ?>
