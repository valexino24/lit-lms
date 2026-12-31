<?php
/** Question types: checking them, laying out a paper, marking it. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lit_question_types() {
	return array( 'single' => 'Multiple choice', 'multi' => 'Several answers', 'blank' => 'Fill in the blank', 'order' => 'Put in order', 'match' => 'Match pairs', 'text' => 'Written answer' );
}

/** Check a list of questions and return them in a standard shape. Written answers need an instructor, so lesson checks leave them out. */
function lit_clean_questions( $list, $allow_text = true ) {
	$out = array();
	foreach ( array_slice( array_values( (array) $list ), 0, 200 ) as $n => $q ) {
		$no   = $n + 1;
		$q    = (array) $q;
		$text = sanitize_textarea_field( is_string( $q['q'] ?? null ) ? $q['q'] : '' );
		if ( '' === $text ) { return new WP_Error( 'lit', "Question $no has no wording." ); }
		$type = lit_pick( $q['type'] ?? 'single', array_keys( lit_question_types() ), 'single' );
		if ( 'text' === $type && ! $allow_text ) { return new WP_Error( 'lit', "Question $no is a written answer. Lesson checks are marked straight away, so use another type." ); }
		$new   = array( 'type' => $type, 'q' => $text, 'points' => min( 100, max( 1, (int) ( $q['points'] ?? 1 ) ) ) );
		$clean = function ( $v ) { return array_values( array_filter( array_map( function ( $x ) { return is_scalar( $x ) ? sanitize_text_field( (string) $x ) : ''; }, array_slice( (array) $v, 0, 30 ) ), 'strlen' ) ); };
		if ( ! empty( $q['why'] ) && is_string( $q['why'] ) ) { $new['why'] = sanitize_textarea_field( $q['why'] ); }
		if ( 'single' === $type || 'multi' === $type ) {
			$opts    = array();
			$ok      = array();
			$correct = array_map( 'intval', (array) ( $q['correct'] ?? array() ) );
			foreach ( array_slice( array_values( (array) ( $q['options'] ?? array() ) ), 0, 30 ) as $i => $o ) {
				$o = is_scalar( $o ) ? sanitize_text_field( (string) $o ) : '';
				if ( '' === $o ) { continue; }
				if ( in_array( $i, $correct, true ) ) { $ok[] = count( $opts ); }
				$opts[] = $o;
			}
			if ( count( $opts ) < 2 ) { return new WP_Error( 'lit', "Question $no needs at least two answers to choose from." ); }
			if ( ! $ok ) { return new WP_Error( 'lit', "Mark the right answer for question $no." ); }
			$new['options'] = $opts;
			$new['correct'] = 'single' === $type ? array( $ok[0] ) : $ok;
		} elseif ( 'blank' === $type ) {
			$new['accept'] = $clean( $q['accept'] ?? array() );
			if ( ! $new['accept'] ) { return new WP_Error( 'lit', "Give at least one accepted answer for question $no." ); }
		} elseif ( 'order' === $type ) {
			$new['options'] = $clean( $q['options'] ?? array() );
			if ( count( $new['options'] ) < 3 ) { return new WP_Error( 'lit', "Question $no needs at least three things to put in order." ); }
		} elseif ( 'match' === $type ) {
			$new['pairs'] = array();
			foreach ( array_slice( (array) ( $q['pairs'] ?? array() ), 0, 15 ) as $p ) {
				$p = $clean( array_values( (array) $p ) );
				if ( 2 === count( $p ) ) { $new['pairs'][] = $p; }
			}
			if ( count( $new['pairs'] ) < 2 ) { return new WP_Error( 'lit', "Question $no needs at least two complete pairs." ); }
		}
		$out[] = $new;
	}
	return $out;
}

/** A mixed-up order of 0..n-1. The same seed always gives the same order, and it is never already in order. */
function lit_mix( $n, $seed ) {
	$ids = range( 0, $n - 1 );
	usort( $ids, function ( $a, $b ) use ( $seed ) { return strcmp( md5( $seed . '|' . $a ), md5( $seed . '|' . $b ) ); } );
	if ( $n > 1 && range( 0, $n - 1 ) === $ids ) { $ids[] = array_shift( $ids ); }
	return $ids;
}

/** A fair shuffle of 0..n-1. Unlike lit_mix() it may come out in the original order, so students really do differ. */
function lit_deal( $n, $seed ) {
	$ids = $n ? range( 0, $n - 1 ) : array();
	usort( $ids, function ( $a, $b ) use ( $seed ) { return strcmp( md5( $seed . '|' . $a ), md5( $seed . '|' . $b ) ); } );
	return $ids;
}

/** The seed for a lesson check. It is the student's own, and stays the same each time they try. */
function lit_check_seed( $item_id, $user_id ) { return 'lesson' . $item_id . '|' . $user_id; }

/** Turn an item's question list into the paper one student sees. Lesson checks are always mixed up. */
function lit_paper( $item, $seed ) {
	$qs  = lit_questions( $item );
	$mix = 'lesson' === $item->type || $item->shuffle;
	if ( 'lesson' !== $item->type && $item->draw > 0 && $item->draw < count( $qs ) ) {
		$keep = array_slice( lit_deal( count( $qs ), $seed . 'draw' ), 0, (int) $item->draw );
		if ( ! $item->shuffle ) { sort( $keep ); }
		$qs = array_map( function ( $i ) use ( $qs ) { return $qs[ $i ]; }, $keep );
	} elseif ( $mix && count( $qs ) > 1 ) {
		$qs = array_map( function ( $i ) use ( $qs ) { return $qs[ $i ]; }, lit_deal( count( $qs ), $seed . 'q' ) );
	}
	foreach ( $qs as $n => $q ) {
		if ( $mix && in_array( $q['type'], array( 'single', 'multi' ), true ) ) {
			$at = lit_deal( count( $q['options'] ), $seed . 'o' . $n );
			$qs[ $n ]['options'] = array_map( function ( $i ) use ( $q ) { return $q['options'][ $i ]; }, $at );
			$qs[ $n ]['correct'] = array_values( array_keys( array_filter( $at, function ( $i ) use ( $q ) { return in_array( $i, $q['correct'], true ); } ) ) );
		}
		// "show" says which true position sits in each place on screen.
		if ( 'order' === $q['type'] ) { $qs[ $n ]['show'] = lit_mix( count( $q['options'] ), $seed . 's' . $n ); }
		if ( 'match' === $q['type'] ) { $qs[ $n ]['show'] = lit_mix( count( $q['pairs'] ), $seed . 'm' . $n ); }
	}
	return $qs;
}

/** Read the answers someone sent, keeping only what could be a real answer. */
function lit_read_answers( $questions, $raw ) {
	$given = array();
	foreach ( $questions as $n => $q ) {
		$v = is_array( $raw ) ? ( $raw[ $n ] ?? null ) : null;
		switch ( $q['type'] ) {
			case 'text':
				$given[ $n ] = is_string( $v ) ? mb_substr( sanitize_textarea_field( $v ), 0, 10000 ) : '';
				break;
			case 'blank':
				$given[ $n ] = is_string( $v ) ? mb_substr( sanitize_text_field( $v ), 0, 200 ) : '';
				break;
			case 'order':
			case 'match':
				$given[ $n ] = array();
				$max = count( $q['show'] );
				for ( $i = 0; $i < $max; $i++ ) { $x = is_array( $v ) && isset( $v[ $i ] ) && is_scalar( $v[ $i ] ) ? (int) $v[ $i ] : 0; $given[ $n ][ $i ] = $x >= 1 && $x <= $max ? $x : 0; }
				break;
			default:
				$given[ $n ] = array_values( array_unique( array_filter( array_map( 'intval', array_filter( (array) $v, 'is_numeric' ) ), function ( $x ) use ( $q ) { return isset( $q['options'][ $x ] ); } ) ) );
		}
	}
	return $given;
}

function lit_plain( $s ) { return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', mb_strtolower( remove_accents( $s ) ) ) ); }

/** Mark a paper. Written answers get null until an instructor marks them. */
function lit_mark( $questions, $given ) {
	$marks = array();
	foreach ( $questions as $n => $q ) {
		$a  = $given[ $n ] ?? null;
		$ok = false;
		switch ( $q['type'] ) {
			case 'text':
				$marks[ $n ] = '' === trim( (string) $a ) ? 0 : null;
				continue 2;
			case 'blank':
				$ok = '' !== lit_plain( (string) $a ) && in_array( lit_plain( (string) $a ), array_map( 'lit_plain', $q['accept'] ), true );
				break;
			case 'order': // $a[place on screen] = the position the student chose, from 1.
				$ok = (bool) $a;
				foreach ( $q['show'] as $i => $true ) { if ( (int) ( $a[ $i ] ?? 0 ) !== $true + 1 ) { $ok = false; } }
				break;
			case 'match': // $a[left item] = the place on screen of the chosen right item, from 1.
				$ok = (bool) $a;
				foreach ( $q['pairs'] as $i => $p ) { $s = (int) ( $a[ $i ] ?? 0 ) - 1; if ( ! isset( $q['show'][ $s ] ) || $q['show'][ $s ] !== $i ) { $ok = false; } }
				break;
			default:
				$a = array_map( 'intval', (array) $a );
				$c = $q['correct'];
				sort( $a );
				sort( $c );
				$ok = $a === $c;
		}
		$marks[ $n ] = $ok ? $q['points'] : 0;
	}
	return $marks;
}

function lit_marks_to_score( $questions, $marks ) {
	$total = array_sum( array_column( $questions, 'points' ) );
	return $total ? round( 100 * array_sum( $marks ) / $total, 2 ) : 0;
}
