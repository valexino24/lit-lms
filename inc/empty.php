<?php
/** What a page shows when there is nothing on it yet: a drawing, what the page is for, and what to do next. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The drawings. All on the same pale circle and ground, in the site's main colour. */
function lit_art( $name ) {
	$m = 'fill="var(--main)"';
	$d = 'fill="var(--main-d)"';
	$p = 'fill="var(--tint2)"';
	$w = 'fill="#fff" stroke="var(--main)" stroke-width="2.5" stroke-linejoin="round"';
	$l = 'fill="none" stroke="var(--main)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"';
	$s = 'fill="none" stroke="var(--tint2)" stroke-width="4" stroke-linecap="round"';
	$x = 'fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"';
	$person = function ( $cx, $y, $k, $f ) { return '<circle cx="' . $cx . '" cy="' . $y . '" r="' . 10 * $k . '" ' . $f . '/><path d="M' . ( $cx - 18 * $k ) . ' ' . ( $y + 38 * $k ) . 'v' . -6 * $k . 'a' . 18 * $k . ' ' . 18 * $k . ' 0 0 1 ' . 36 * $k . ' 0v' . 6 * $k . 'z" ' . $f . '/>'; };
	$art = array(
		'questions'    => "<path d='M58 40h74a10 10 0 0 1 10 10v36a10 10 0 0 1-10 10H92l-18 16V96H58a10 10 0 0 1-10-10V50a10 10 0 0 1 10-10z' $m/><path d='M86 60c1-7 6-10 11-10 6 0 11 4 11 10 0 7-9 8-10 15' $x/><circle cx='98' cy='85' r='3' fill='#fff'/><path d='M128 84h42a8 8 0 0 1 8 8v24a8 8 0 0 1-8 8h-6v11l-13-11h-23a8 8 0 0 1-8-8V92a8 8 0 0 1 8-8z' $w/><circle cx='137' cy='104' r='3.500' $m/><circle cx='149' cy='104' r='3.500' $m/><circle cx='161' cy='104' r='3.500' $m/>",
		'groups'       => $person( 70, 58, 1.05, $p ) . $person( 150, 58, 1.05, $p ) . $person( 110, 48, 1.3, $m ) . "<path d='M48 101h124a6 6 0 0 1 6 6v4H42v-4a6 6 0 0 1 6-6z' $d/><path d='M60 111l-7 28M160 111l7 28' $l/><path d='M96 101V88l14 4 14-4v13z' $w/>",
		'courses'      => "<path d='M110 66c-14-10-32-12-52-9v58c20-3 38-1 52 9 14-10 32-12 52-9V57c-20-3-38-1-52 9z' $w/><path d='M110 66v58' $l/><path d='M70 72c10-1 20 0 28 4M70 86c10-1 20 0 28 4M70 100c10-1 20 0 28 4' $s/><path d='M134 57v34l9-7 9 7V57c-6-.6-12-.6-18 0z' $m/><path d='M110 46V30M86 44l-7-12M134 44l7-12' $l/>",
		'students'     => "<rect x='66' y='30' width='88' height='108' rx='9' $w/><rect x='92' y='22' width='36' height='16' rx='5' $m/><circle cx='84' cy='60' r='8' $m/><path d='M100 60h38' $s/><circle cx='84' cy='86' r='8' $p/><path d='M100 86h30' $s/><circle cx='84' cy='112' r='7' fill='none' stroke='var(--main)' stroke-width='2.500' stroke-dasharray='4 4'/><path d='M100 112h22' $s/>",
		'marking'      => "<path d='M76 34h50l18 18v52H76z' $w/><path d='M126 34v18h18' $l/><path d='M88 62h34M88 76h40' $s/><path d='M50 96h32l8 12h40l8-12h32v32a8 8 0 0 1-8 8H58a8 8 0 0 1-8-8z' $m/><circle cx='158' cy='54' r='17' $d/><path d='M150 54l6 6 11-12' $x/>",
		'requests'     => "<path d='M54 74l56-38 56 38v56a8 8 0 0 1-8 8H62a8 8 0 0 1-8-8z' $d/><path d='M72 48h76v60H72z' $w/><circle cx='110' cy='66' r='9' $m/><path d='M94 92a16 16 0 0 1 32 0z' $m/><path d='M54 76l56 36 56-36v54a8 8 0 0 1-8 8H62a8 8 0 0 1-8-8z' $m/><path d='M56 136l40-33M164 136l-40-33' fill='none' stroke='var(--tint2)' stroke-width='2.500'/>",
		'certificates' => "<rect x='48' y='38' width='124' height='84' rx='7' $w/><rect x='56' y='46' width='108' height='68' rx='3' fill='none' stroke='var(--tint2)' stroke-width='2.500'/><path d='M84 62h52' $l/><path d='M74 78h50M74 92h34' $s/><path d='M132 104l-6 34 14-8 14 8-6-34z' $d/><circle cx='140' cy='98' r='17' $m/><path d='M133 98l5 5 9-10' $x/>",
		'notices'      => "<path d='M110 32c-22 0-34 17-34 38 0 22-8 30-14 38h96c-6-8-14-16-14-38 0-21-12-38-34-38z' $m/><path d='M98 114a12 12 0 0 0 24 0z' $d/><circle cx='110' cy='29' r='6' $d/><path d='M90 72c0-14 7-23 18-25' $x/><path d='M150 40h14l-14 15h14M170 22h10l-10 11h10' $l/>",
		'search'       => "<rect x='58' y='32' width='78' height='100' rx='8' $w/><path d='M72 52h46M72 68h50M72 84h26' $s/><path d='M140 118l22 20' fill='none' stroke='var(--main-d)' stroke-width='11' stroke-linecap='round'/><circle cx='122' cy='98' r='27' fill='var(--tint)' stroke='var(--main)' stroke-width='7'/><path d='M108 94c2-7 7-11 13-11' $x/>",
		'paths'        => "<path d='M58 136c40 0 62-6 62-22s-44-14-44-32 26-20 52-20' fill='none' stroke='var(--tint2)' stroke-width='15' stroke-linecap='round'/><path d='M58 136c40 0 62-6 62-22s-44-14-44-32 26-20 52-20' fill='none' stroke='#fff' stroke-width='2.500' stroke-dasharray='6 7'/><circle cx='60' cy='135' r='8' $m/><circle cx='119' cy='113' r='8' $m/><circle cx='77' cy='82' r='8' $m/><path d='M136 66V22' $l/><path d='M137 23c12-5 20 5 34 0v24c-14 5-22-5-34 0z' $m/>",
		'editing'      => "<rect x='56' y='30' width='84' height='106' rx='8' $w/><path d='M72 52h50M72 68h42M72 84h50M72 100h26' $s/><path d='M160 50l14 14-50 50-19 5 5-19z' $m/><path d='M160 50l14 14 6-6a6 6 0 0 0 0-8l-6-6a6 6 0 0 0-8 0z' $d/>",
		'messages'     => "<path d='M44 78l128-46-36 100-32-34z' $w/><path d='M172 32l-68 66-4 34 18-20' $m/><path d='M172 32L104 98' $l/><path d='M46 128c12 6 26 6 36-2' fill='none' stroke='var(--main)' stroke-width='2.500' stroke-dasharray='5 6' stroke-linecap='round'/>",
		'done'         => "<path d='M110 28l44 15v34c0 28-18 46-44 58-26-12-44-30-44-58V43z' $m/><path d='M110 28l44 15v34c0 28-18 46-44 58z' $d/><path d='M91 80l14 14 27-30' fill='none' stroke='#fff' stroke-width='7' stroke-linecap='round' stroke-linejoin='round'/><path d='M46 52v12M40 58h12M172 84v12M166 90h12' $l/>",
		'instructors'  => "<rect x='76' y='30' width='102' height='70' rx='6' $w/><path d='M92 50h48M92 66h68M92 82h36' $s/><path d='M112 100l-8 36M144 100l8 36' $l/>" . $person( 62, 74, 1.5, $m ) . "<path d='M78 100l26-22' fill='none' stroke='var(--main-d)' stroke-width='7' stroke-linecap='round'/>",
		'waiting'      => "<path d='M78 32h64M78 136h64' fill='none' stroke='var(--main-d)' stroke-width='8' stroke-linecap='round'/><path d='M84 36h52c0 26-20 34-20 48s20 22 20 48H84c0-26 20-34 20-48S84 62 84 36z' $w/><path d='M92 54h36c-4 12-14 18-18 26-4-8-14-14-18-26zM90 130c2-14 12-18 20-26 8 8 18 12 20 26z' $m/>",
	);
	return isset( $art[ $name ] ) ? '<svg class="art" viewBox="0 0 220 160" aria-hidden="true"><circle cx="110" cy="80" r="70" fill="var(--tint)"/><ellipse cx="110" cy="146" rx="78" ry="7" fill="var(--tint2)"/>' . str_replace( "'", '"', $art[ $name ] ) . '</svg>' : '';
}

/** $links: label => page. The first is the main button. */
function lit_empty( $art, $title, $text = '', $links = array(), $small = false ) {
	$b = '';
	foreach ( $links as $label => $to ) { $b .= '<a class="btn' . ( $b ? ' btn-line' : '' ) . '" href="' . esc_url( preg_match( '~^https?://|^#~', $to ) ? $to : lit_url( $to ) ) . '">' . esc_html( $label ) . '</a>'; }
	return '<div class="empty' . ( $small ? ' empty-s' : '' ) . '">' . lit_art( $art ) . '<h2>' . esc_html( $title ) . '</h2>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . ( $b ? '<p class="acts">' . $b . '</p>' : '' ) . '</div>';
}
