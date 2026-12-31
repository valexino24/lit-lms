<?php
/** Illustrated people for instructors who have not uploaded a picture. Eight to choose from. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const LIT_FACES = 8;

/** Which one someone has: their choice, or one that stays the same for them. */
function lit_face_no( $id ) {
	$n = get_user_meta( $id, 'lit_face', true );
	return '' === $n || false === $n ? (int) $id % LIT_FACES : (int) $n % LIT_FACES;
}

function lit_face( $n ) {
	$n    = (int) $n % LIT_FACES;
	$back = array( '#F3D9C4', '#DCE6E1', '#F1D3D8', '#F4E3B8', '#D9DFEC', '#EAD8E8', '#D6E7DA', '#F6D6BE' )[ $n ];
	$skin = array( '#8A5434', '#6B3F28', '#7A4A2E', '#9A6440', '#5E3622', '#8A5434', '#704329', '#A06A45' )[ $n ];
	$dark = array( '#744328', '#57311E', '#653B23', '#835232', '#4B2A19', '#744328', '#5B341F', '#895735' )[ $n ];
	$top  = array( '#7A1230', '#C7913A', '#234A54', '#7A1230', '#2F5D46', '#B5475C', '#33415F', '#C7913A' )[ $n ];
	$hair = '#1E1513';
	$behind = array( 1 => '<circle cx="48" cy="35" r="24" fill="' . $hair . '"/>', 3 => '<path d="M27 40c0-17 9-25 21-25s21 8 21 25v27c0 4-7 5-9 1H36c-2 4-9 3-9-1z" fill="' . $hair . '"/>', 7 => '<circle cx="48" cy="12" r="9.500" fill="' . $hair . '"/>' );
	$over = array(
		0 => '<path d="M30.500 38c-1.500-15 6-21.500 17.500-21.500S67 23 65.500 38c-2-7-4-10-6-11-7 1.600-16 1.600-23 0-2 1-4 4-6 11z" fill="' . $hair . '"/>',
		1 => '<path d="M31 37c1-10 7-15 17-15s16 5 17 15c-5-6-10-8-17-8s-12 2-17 8z" fill="' . $hair . '"/><circle cx="29.500" cy="50" r="2.200" fill="#E2B04A"/><circle cx="66.500" cy="50" r="2.200" fill="#E2B04A"/>',
		2 => '<path d="M31 35c0-13 7-18 17-18s17 5 17 18c-2-5-4-7-7-8.500-6 1-14 1-20 0-3 1.500-5 3.500-7 8.500z" fill="' . $hair . '"/><path d="M31 44c0 17 7 25 17 25s17-8 17-25c-1 6-3 9-6 10-3-3-6-4-11-4s-8 1-11 4c-3-1-5-4-6-10z" fill="' . $hair . '"/><path d="M43.500 56.500c3 2 6 2 9 0" fill="none" stroke="#F4DED0" stroke-width="2.200" stroke-linecap="round"/>',
		3 => '<path d="M30.500 40c0-14 7-20 17.500-20s17.500 6 17.500 20c-3-7-6-10-10-12-5 5-14 8-22 8-1 1-2 2-3 4z" fill="' . $hair . '"/>',
		4 => '<path d="M31 33c1-10 7-15.500 17-15.500S64 23 65 33c-5-3.500-10-5-17-5s-12 1.500-17 5z" fill="' . $hair . '"/><g fill="none" stroke="#2A2022" stroke-width="2"><circle cx="40.500" cy="43" r="6.200"/><circle cx="55.500" cy="43" r="6.200"/><path d="M46.700 42c1-.8 1.600-.8 2.600 0M34.300 42l-3.500-1.500M61.700 42l3.500-1.500"/></g>',
		5 => '<path d="M27 34c-3-17 8-26 22-26 15 0 24 10 20 26-5-6-12-8-21-8s-16 2-21 8z" fill="#7A1230"/><path d="M58 11c6-7 15-5 14 1 5-1 7 7-1 9-5 1-10-3-13-10z" fill="#9B2445"/><path d="M29 28c10-9 28-10 38-1M33 18c9-6 22-6 31 1" fill="none" stroke="#C7913A" stroke-width="2"/><circle cx="29.500" cy="50" r="2.200" fill="#E2B04A"/><circle cx="66.500" cy="50" r="2.200" fill="#E2B04A"/>',
		6 => '<path d="M31 36c0-13 6-19 17-19s17 6 17 19c-2-4-4-6-6-7-6-2-16-2-22 0-2 1-4 3-6 7z" fill="#6D6765"/><path d="M41 53.500c4-2.200 10-2.200 14 0" fill="none" stroke="#6D6765" stroke-width="3" stroke-linecap="round"/>',
		7 => '<path d="M30.500 39c0-14 7-20 17.500-20s17.500 6 17.500 20c-3-8-8-11-17.500-11S33.500 31 30.500 39z" fill="' . $hair . '"/><circle cx="29.500" cy="50" r="2.200" fill="#fff"/><circle cx="66.500" cy="50" r="2.200" fill="#fff"/>',
	)[ $n ];
	return '<svg viewBox="0 0 96 96" aria-hidden="true"><rect width="96" height="96" fill="' . $back . '"/>' . ( $behind[ $n ] ?? '' )
		. '<path d="M14 98c0-19 13-27 34-27s34 8 34 27z" fill="' . $top . '"/><path d="M38 71l10 11 10-11z" fill="' . ( in_array( $n, array( 0, 2, 4, 6 ), true ) ? '#fff' : $skin ) . '"/><path d="M40 58h16v13c0 4-3.500 7-8 7s-8-3-8-7z" fill="' . $dark . '"/>'
		. '<circle cx="30.500" cy="44" r="4.200" fill="' . $dark . '"/><circle cx="65.500" cy="44" r="4.200" fill="' . $dark . '"/><path d="M31 38c0-12 7-17 17-17s17 5 17 17c0 17-7 27-17 27s-17-10-17-27z" fill="' . $skin . '"/>'
		. '<circle cx="41" cy="43" r="2.100" fill="#1E1513"/><circle cx="55" cy="43" r="2.100" fill="#1E1513"/><path d="M37 37.500c2.500-1.800 5-1.800 7-.6M52 36.900c2-1.200 4.500-1.200 7 .6" fill="none" stroke="#1E1513" stroke-width="1.800" stroke-linecap="round"/><path d="M48 44v5.500h-2.200" fill="none" stroke="' . $dark . '" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round"/>'
		. ( 2 === $n ? '' : '<path d="M42 56c3.600 3.400 8.400 3.400 12 0-1 5-11 5-12 0z" fill="#fff"/>' ) . $over . '</svg>';
}

/** Eight to pick from, for your own profile or an instructor's page. */
function lit_face_picker( $id ) {
	$now = lit_face_no( $id );
	$pic = get_user_meta( $id, 'lit_photo', true );
	$h   = '<div class="faces" role="group" aria-label="Avatars">';
	for ( $n = 0; $n < LIT_FACES; $n++ ) { $h .= '<form method="post">' . lit_nonce( 'face' ) . '<input type="hidden" name="user_id" value="' . (int) $id . '"><input type="hidden" name="face" value="' . $n . '"><button data-n="' . $n . '" aria-label="Avatar ' . ( $n + 1 ) . '"' . ( $n === $now && ! $pic ? ' aria-pressed="true"' : '' ) . '>' . lit_face( $n ) . '</button></form>'; }
	return $h . '</div>';
}

function lit_do_face() {
	$id = (int) lit_in( 'user_id' );
	if ( $id !== get_current_user_id() ) { lit_need( 'lit_manage' ); }
	if ( ! lit_is_staff( $id ) ) { lit_back( 'Only instructors and admins have an avatar.', 'bad' ); }
	update_user_meta( $id, 'lit_face', abs( (int) lit_in( 'face' ) ) % LIT_FACES );
	delete_user_meta( $id, 'lit_photo' );
	lit_back( 'Avatar saved.' );
}
