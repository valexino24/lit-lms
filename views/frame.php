<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$g      = $GLOBALS['lit_page'];
$s      = lit_settings();
$user   = wp_get_current_user();
$here   = (string) lit_current_path();
$class  = $g['class'] ? $g['class'] : 'app';
$menu   = array();
if ( current_user_can( 'lit_manage' ) ) {
	$menu = array(
		array( 'manage', 'Overview', 'home' ),
		array( 'manage/courses', 'Courses', 'book', 1 ), array( 'manage/paths', 'Paths', 'cap' ), array( 'manage/certificates', 'Certificates', 'exam' ),
		array( 'students', 'Students', 'people', 1 ), array( 'manage/instructors', 'Instructors', 'people' ), array( 'teach/requests', 'Requests', 'approve' ),
		array( 'teach', 'Student score', 'inbox', 1 ), array( 'questions', 'Questions', 'feedback' ), array( 'teach/message', 'Messages', 'bell' ),
		array( 'manage/pages', 'Website', 'browse', 1 ), array( 'manage/settings', 'Settings', 'gear' ),
	);
} elseif ( current_user_can( 'lit_teach' ) ) {
	$menu = array( array( 'teach', 'Student score', 'inbox' ), array( 'teach/requests', 'Requests', 'approve' ), array( 'questions', 'Questions', 'feedback' ), array( 'students', 'My students', 'people' ), array( 'teach/students', 'My courses', 'cap' ), array( 'courses', 'All courses', 'book' ) );
	if ( lit_val( 'SELECT id FROM {editors} WHERE user_id = %d LIMIT 1', $user->ID ) ) { $menu[] = array( 'teach/editing', 'Editing', 'assignment' ); }
	// Someone who was a student before they became an instructor can still reach their old courses.
	if ( lit_val( 'SELECT id FROM {enrolments} WHERE user_id = %d LIMIT 1', $user->ID ) ) { $menu[] = array( 'learn', 'My learning', 'cap' ); }
} elseif ( $user->ID ) {
	$menu = array( array( 'learn', 'My learning', 'home' ), array( 'questions', 'My questions', 'feedback' ), array( 'courses', 'Browse', 'browse' ) );
}
$active = '';
foreach ( $menu as $m ) { if ( $here === $m[0] || ( 0 === strpos( $here, $m[0] . '/' ) && 'manage' !== $m[0] ) ) { if ( strlen( $m[0] ) > strlen( $active ) ) { $active = $m[0]; } } }
if ( ! $active && current_user_can( 'lit_manage' ) && preg_match( '~^(teach/report|manage/(course|item|add|new|import)|teach/students/|learn|courses)~', $here ) ) { $active = 'manage/courses'; }
if ( current_user_can( 'lit_manage' ) && preg_match( '~^(manage/(path/|newpath)|paths/)~', $here ) ) { $active = 'manage/paths'; }
if ( ! $active && current_user_can( 'lit_teach' ) && ! current_user_can( 'lit_manage' ) && preg_match( '~^(paths/|learn/)~', $here ) ) { $active = 'courses'; }
if ( current_user_can( 'lit_teach' ) && ! current_user_can( 'lit_manage' ) && preg_match( '~^manage/~', $here ) ) { $active = 'teach/editing'; }
if ( current_user_can( 'lit_manage' ) ) { if ( 0 === strpos( $here, 'manage/instructor' ) ) { $active = 'manage/instructors'; } if ( 0 === strpos( $here, 'manage/certificate' ) ) { $active = 'manage/certificates'; } }
$count = array();
if ( current_user_can( 'lit_teach' ) ) { $count['teach/requests'] = count( lit_waiting_list( $user->ID ) ); $count['questions'] = count( lit_open_questions( $user->ID ) ); }
elseif ( $user->ID && 'questions' !== $here ) { $count['questions'] = lit_new_replies( $user->ID ); }
$side  = $menu && in_array( $class, array( 'app', 'player' ), true );
$flash = lit_take_flash();
if ( ! $flash && $GLOBALS['lit_error'] && 'account' !== $class ) { $flash = array( $GLOBALS['lit_error'], 'bad' ); }
$site  = lit_site();
$bell  = $user->ID ? lit_unread() : 0;
if ( 'manage/history' === $here ) { $active = 'manage/pages'; }
$ver   = LIT_VERSION . '.' . filemtime( LIT_DIR . 'assets/lit.css' );
$find  = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore
ob_start();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( ( $g['title'] && $g['title'] !== $s['name'] ? $g['title'] . ' | ' : '' ) . $s['name'] ); ?></title>
<?php if ( 'land' === $class ) : ?><meta name="description" content="<?php echo esc_attr( lit_site()['pages']['home']['sections'][0]['text'] ?? $s['name'] ); ?>"><?php else : ?><meta name="robots" content="noindex"><?php endif; ?>
<meta name="theme-color" content="#ffffff">
<link rel="icon" type="image/png" sizes="64x64" href="<?php echo esc_url( lit_icon_url( 64 ) ); ?>"><link rel="icon" type="image/png" sizes="512x512" href="<?php echo esc_url( lit_icon_url( 512 ) ); ?>"><link rel="apple-touch-icon" href="<?php echo esc_url( lit_icon_url( 180 ) ); ?>">
<link rel="preload" href="<?php echo esc_url( LIT_URL . 'assets/archivo.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( LIT_URL . 'assets/lit.css?v=' . $ver ); ?>">
<style>:root{--main:<?php echo esc_attr( $s['primary'] ); ?>;--main-d:<?php echo esc_attr( lit_shade( $s['primary'], -0.3 ) ); ?>;--tint:<?php echo esc_attr( lit_shade( $s['primary'], 0.93 ) ); ?>;--tint2:<?php echo esc_attr( lit_shade( $s['primary'], 0.84 ) ); ?>;--deep:<?php echo esc_attr( lit_shade( $s['primary'], -0.68 ) ); ?>;--glow:<?php echo esc_attr( lit_shade( $s['primary'], 0.62 ) ); ?>;--bright:<?php echo esc_attr( lit_shade( $s['primary'], 0.12 ) ); ?>}<?php echo $site['css']; // phpcs:ignore -- cleaned in lit_clean_css(). ?></style>
<?php if ( $user->ID ) : ?><script src="<?php echo esc_url( LIT_URL . 'assets/arrive.js?v=' . LIT_VERSION ); ?>" data-cfasync="false"></script>
<?php endif; ?></head>
<body class="<?php echo esc_attr( $class . ( $side ? ' has-side' : '' ) ); ?>">
<?php if ( $user->ID ) : ?><div class="loading" role="status"><?php echo lit_passed( $user->ID ); // phpcs:ignore ?><div class="wait"><i aria-hidden="true"></i><b>Loading next lesson</b></div></div><?php endif; ?>
<a class="skip" href="#main">Skip to content</a>
<header class="top"><div class="bar-in">
	<a class="brand" href="<?php echo esc_url( $menu && 'land' !== $class ? lit_landing_for() : lit_home_url() ); ?>">
		<?php if ( $s['logo'] ) : ?><img src="<?php echo esc_url( $s['logo'] ); ?>" alt="<?php echo esc_attr( $s['name'] ); ?>"><?php else : ?><?php echo lit_logo(); // phpcs:ignore ?><b><?php echo esc_html( $s['short'] ); ?></b><span class="sr"><?php echo esc_html( $s['name'] ); ?></span><?php endif; ?>
	</a>
	<?php if ( 'account' !== $class ) : ?>
	<form class="find" method="get" action="<?php echo esc_url( lit_url( 'courses' ) ); ?>" role="search">
		<?php if ( false !== strpos( lit_url( 'courses' ), '?lit=' ) ) : ?><input type="hidden" name="lit" value="courses"><?php endif; ?>
		<?php echo lit_icon( 'search' ); // phpcs:ignore ?><input type="search" name="q" value="<?php echo esc_attr( $find ); ?>" placeholder="Search courses" aria-label="Search courses">
	</form>
	<?php endif; ?>
	<?php if ( 'land' === $class ) : ?><nav class="pub links-top" aria-label="Main"><?php foreach ( $site['menu'] as $l ) : ?><a class="wide" href="<?php echo esc_url( lit_link( $l['link'] ) ); ?>"><?php echo esc_html( $l['label'] ); ?></a><?php endforeach; ?></nav><?php endif; ?>
	<?php if ( $user->ID ) : ?>
	<details class="me"><summary aria-label="Your account<?php echo $bell ? ', ' . (int) $bell . ' new ' . ( 1 === (int) $bell ? 'notification' : 'notifications' ) : ''; ?>"><span class="mine"><?php echo lit_avatar( $user->ID ); // phpcs:ignore ?><?php echo $bell ? '<i></i>' : ''; ?></span><span class="nm"><?php echo esc_html( strtok( $user->display_name, ' ' ) ); ?></span><?php echo lit_icon( 'down' ); // phpcs:ignore ?></summary>
		<div class="drop"><b><?php echo esc_html( $user->display_name ); ?></b><small><?php echo esc_html( $user->user_email ); ?></small><a class="nots" href="<?php echo esc_url( lit_url( 'notices' ) ); ?>">Notifications<?php echo $bell ? '<em>' . (int) min( 99, $bell ) . '<span class="sr"> new</span></em>' : ''; ?></a><a href="<?php echo esc_url( lit_landing_for() ); ?>">My page</a><a href="<?php echo esc_url( lit_url( 'profile' ) ); ?>">Profile</a><a href="<?php echo esc_url( lit_home_url() ); ?>">Home page</a><?php echo lit_button( 'logout', array(), 'Log out', 'btn-link' ); // phpcs:ignore ?></div>
	</details>
	<?php elseif ( 'account' !== $class ) : ?>
	<nav class="pub" aria-label="Account"><a class="btn btn-line" href="<?php echo esc_url( lit_url( 'login' ) ); ?>">Log in</a></nav>
	<?php endif; ?>
</div></header>
<?php if ( $side ) : ?>
<?php
	// Phones show four links and put the rest behind More. Up to five links simply fit.
	$pick = current_user_can( 'lit_manage' ) ? array( 'manage', 'manage/courses', 'students', 'teach/requests' ) : array( 'teach', 'questions', 'students', 'teach/students' );
	$rest = count( $menu ) > 5 ? array_filter( $menu, function ( $m ) use ( $pick ) { return ! in_array( $m[0], $pick, true ); } ) : array();
	$link = function ( $m, $class = '' ) use ( $count, $active ) {
		$n = $count[ $m[0] ] ?? 0;
		return '<a href="' . esc_url( lit_url( $m[0] ) ) . '"' . ( $active === $m[0] ? ' aria-current="page"' : '' ) . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . lit_icon( $m[2] ) . '<span>' . esc_html( $m[1] ) . '</span>' . ( $n ? '<em>' . (int) $n . '<span class="sr"> new</span></em>' : '' ) . '</a>';
	};
	$more = 0;
	foreach ( $rest as $m ) { $more += $count[ $m[0] ] ?? 0; }
?>
<nav class="side" aria-label="Main">
	<?php foreach ( $menu as $k => $m ) { echo $link( $m, trim( ( empty( $m[3] ) ? '' : 'gap ' ) . ( isset( $rest[ $k ] ) ? 'xtra' : '' ) ) ); } // phpcs:ignore ?>
	<?php if ( $rest ) : ?><details class="more"><summary<?php echo in_array( $active, array_column( $rest, 0 ), true ) ? ' class="on"' : ''; ?>><?php echo lit_icon( 'more' ); // phpcs:ignore ?><span>More</span><?php echo $more ? '<em>' . (int) $more . '<span class="sr"> new</span></em>' : ''; ?></summary><div class="sheet"><?php foreach ( $rest as $m ) { echo $link( $m ); } // phpcs:ignore ?></div></details><?php endif; ?>
</nav>
<?php endif; ?>
<main id="main">
<?php if ( $flash ) : ?><div class="wrap flashbox"><p class="flash flash-<?php echo esc_attr( $flash[1] ); ?>" role="<?php echo 'bad' === $flash[1] ? 'alert" data-problem="That did not go through' : 'status'; ?>"><?php echo esc_html( $flash[0] ); ?></p></div><?php endif; ?>
<?php echo $body; // phpcs:ignore ?>
</main>
<?php if ( 'land' === $class || ( ! $user->ID && 'account' !== $class ) ) : ?><footer class="foot"><div class="wrap">
	<div class="foot-top"><h2>Lead yourself.<br><em class="hl">Then lead others.</em></h2><a class="btn" href="<?php echo esc_url( $user->ID ? lit_landing_for() : lit_url( lit_can_signup() ? 'register' : 'login' ) ); ?>"><?php echo $user->ID ? 'Continue learning' : ( lit_can_signup() ? 'Create your account' : 'Log in' ); ?></a></div>
	<div class="foot-c">
		<div class="foot-a"><div class="foot-b"><?php echo $s['logo'] ? '<img src="' . esc_url( $s['logo'] ) . '" alt="">' : lit_logo(); // phpcs:ignore ?><b><?php echo esc_html( $s['name'] ); ?></b></div><?php if ( $site['footer']['text'] ) : ?><p><?php echo nl2br( esc_html( $site['footer']['text'] ) ); ?></p><?php endif; ?></div>
		<nav aria-label="Explore"><b>Explore</b><ul><?php $links = $site['footer']['links'] ? $site['footer']['links'] : array( array( 'label' => 'Browse courses', 'link' => 'courses' ), array( 'label' => 'How it works', 'link' => '#how' ) ); foreach ( $links as $l ) : ?><li><a href="<?php echo esc_url( 0 === strpos( $l['link'], '#' ) ? lit_home_url() . $l['link'] : lit_link( $l['link'] ) ); ?>"><?php echo esc_html( $l['label'] ); ?></a></li><?php endforeach; ?></ul></nav>
		<?php if ( $s['email'] || $s['phone'] ) : ?><div><b>Contact</b><ul><?php if ( $s['email'] ) : ?><li><a href="mailto:<?php echo esc_attr( antispambot( $s['email'] ) ); ?>"><?php echo esc_html( antispambot( $s['email'] ) ); ?></a></li><?php endif; ?><?php if ( $s['phone'] ) : ?><li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $s['phone'] ) ); ?>"><?php echo esc_html( $s['phone'] ); ?></a></li><?php endif; ?></ul></div><?php endif; ?>
	</div>
	<div class="foot-e"><span>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $s['name'] ); ?></span><span class="foot-m">Powered by <img src="<?php echo esc_url( $s['partner_logo'] ? $s['partner_logo'] : LIT_URL . 'assets/spiritbreed.webp' ); ?>" alt="Spiritbreed Ministry" loading="lazy"></span></div>
</div><div class="foot-w" aria-hidden="true"><?php echo esc_html( $s['short'] ); ?></div></footer><?php endif; ?>
<script src="<?php echo esc_url( LIT_URL . 'assets/lit.js?v=' . LIT_VERSION . '.' . filemtime( LIT_DIR . 'assets/lit.js' ) ); ?>" defer data-cfasync="false"></script>
</body>
</html>
<?php echo lit_reword( ob_get_clean() ); // phpcs:ignore
