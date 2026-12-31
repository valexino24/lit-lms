<?php
/**
 * A small QR code maker, so certificates never depend on another website. Byte mode, error level M,
 * versions 1 to 6, which holds up to 106 characters.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Rows of 0 and 1, or an empty array when the text is too long. */
function lit_qr_matrix( $text ) {
	// Version => error bytes per block, then the data bytes of each block.
	$spec = array( 1 => array( 10, array( 16 ) ), 2 => array( 16, array( 28 ) ), 3 => array( 26, array( 44 ) ), 4 => array( 18, array( 32, 32 ) ), 5 => array( 24, array( 43, 43 ) ), 6 => array( 16, array( 27, 27, 27, 27 ) ) );
	$v    = 0;
	foreach ( $spec as $k => $x ) { if ( strlen( $text ) + 2 <= array_sum( $x[1] ) ) { $v = $k; break; } }
	if ( ! $v ) { return array(); }
	list( $ecc, $blocks ) = $spec[ $v ];
	$room = array_sum( $blocks );

	$bits = '0100' . sprintf( '%08b', strlen( $text ) );
	foreach ( str_split( $text ) as $ch ) { $bits .= sprintf( '%08b', ord( $ch ) ); }
	$bits .= str_repeat( '0', min( 4, $room * 8 - strlen( $bits ) ) );
	$bits .= str_repeat( '0', ( 8 - strlen( $bits ) % 8 ) % 8 );
	$data  = array_map( 'bindec', str_split( $bits, 8 ) );
	for ( $i = 0; count( $data ) < $room; $i++ ) { $data[] = $i % 2 ? 17 : 236; }

	// Reed-Solomon error bytes over GF(256).
	$exp = array();
	$log = array();
	for ( $i = 0, $x = 1; $i < 255; $i++ ) { $exp[ $i ] = $x; $log[ $x ] = $i; $x <<= 1; if ( $x > 255 ) { $x ^= 285; } }
	$mul = function ( $a, $b ) use ( $exp, $log ) { return $a && $b ? $exp[ ( $log[ $a ] + $log[ $b ] ) % 255 ] : 0; };
	$gen = array( 1 );
	for ( $i = 0; $i < $ecc; $i++ ) {
		$new = array_fill( 0, count( $gen ) + 1, 0 );
		foreach ( $gen as $j => $g ) { $new[ $j ] ^= $g; $new[ $j + 1 ] ^= $mul( $g, $exp[ $i ] ); }
		$gen = $new;
	}
	$d  = array();
	$e  = array();
	$at = 0;
	foreach ( $blocks as $n ) {
		$part = array_slice( $data, $at, $n );
		$at  += $n;
		$rem  = array_merge( $part, array_fill( 0, $ecc, 0 ) );
		for ( $i = 0; $i < $n; $i++ ) { $f = $rem[ $i ]; if ( $f ) { foreach ( $gen as $j => $g ) { $rem[ $i + $j ] ^= $mul( $g, $f ); } } }
		$d[] = $part;
		$e[] = array_slice( $rem, $n );
	}
	$out = array();
	for ( $i = 0; $i < max( $blocks ); $i++ ) { foreach ( $d as $b ) { if ( isset( $b[ $i ] ) ) { $out[] = $b[ $i ]; } } }
	for ( $i = 0; $i < $ecc; $i++ ) { foreach ( $e as $b ) { $out[] = $b[ $i ]; } }
	$stream = implode( '', array_map( function ( $b ) { return sprintf( '%08b', $b ); }, $out ) ) . ( $v > 1 ? '0000000' : '' );

	// The fixed patterns. $f marks the squares that data may not use.
	$n = 17 + 4 * $v;
	$m = array_fill( 0, $n, array_fill( 0, $n, 0 ) );
	$f = $m;
	foreach ( array( array( 0, 0 ), array( 0, $n - 7 ), array( $n - 7, 0 ) ) as list( $r, $c ) ) {
		for ( $y = -1; $y < 8; $y++ ) { for ( $x = -1; $x < 8; $x++ ) {
			if ( ! isset( $m[ $r + $y ][ $c + $x ] ) ) { continue; }
			$ring = max( abs( $y - 3 ), abs( $x - 3 ) );
			$m[ $r + $y ][ $c + $x ] = $ring < 2 || 3 === $ring ? 1 : 0;
			$f[ $r + $y ][ $c + $x ] = 1;
		} }
	}
	if ( $v > 1 ) {
		$p = 10 + 4 * $v;
		for ( $y = -2; $y < 3; $y++ ) { for ( $x = -2; $x < 3; $x++ ) { $m[ $p + $y ][ $p + $x ] = 1 === max( abs( $y ), abs( $x ) ) ? 0 : 1; $f[ $p + $y ][ $p + $x ] = 1; } }
	}
	for ( $i = 8; $i < $n - 8; $i++ ) { $m[6][ $i ] = $m[ $i ][6] = 1 - $i % 2; $f[6][ $i ] = $f[ $i ][6] = 1; }
	for ( $i = 0; $i < 9; $i++ ) { $f[8][ $i ] = $f[ $i ][8] = 1; }
	for ( $i = 1; $i < 9; $i++ ) { $f[8][ $n - $i ] = $f[ $n - $i ][8] = 1; }
	$m[ $n - 8 ][8] = 1;

	// Data goes up and down in pairs of columns, from the right.
	$k  = 0;
	$up = true;
	for ( $c = $n - 1; $c > 0; $c -= 2 ) {
		if ( 6 === $c ) { $c = 5; }
		for ( $i = 0; $i < $n; $i++ ) {
			$r = $up ? $n - 1 - $i : $i;
			foreach ( array( $c, $c - 1 ) as $x ) { if ( ! $f[ $r ][ $x ] ) { $m[ $r ][ $x ] = (int) ( $stream[ $k++ ] ?? 0 ); } }
		}
		$up = ! $up;
	}

	// Try the eight masks and keep the one that is easiest to scan.
	$best = null;
	for ( $mask = 0; $mask < 8; $mask++ ) {
		$t = $m;
		for ( $r = 0; $r < $n; $r++ ) { for ( $c = 0; $c < $n; $c++ ) {
			if ( $f[ $r ][ $c ] ) { continue; }
			$rc = $r * $c;
			$on = array( ( $r + $c ) % 2, $r % 2, $c % 3, ( $r + $c ) % 3, ( intdiv( $r, 2 ) + intdiv( $c, 3 ) ) % 2, $rc % 2 + $rc % 3, ( $rc % 2 + $rc % 3 ) % 2, ( ( $r + $c ) % 2 + $rc % 3 ) % 2 )[ $mask ];
			if ( ! $on ) { $t[ $r ][ $c ] ^= 1; }
		} }
		// Level M is 00, so the format is just the mask, with its own error bits.
		$x = $mask << 10;
		for ( $i = 14; $i >= 10; $i-- ) { if ( $x >> $i & 1 ) { $x ^= 1335 << ( $i - 10 ); } }
		$x = ( $mask << 10 | $x ) ^ 21522;
		for ( $i = 0; $i < 15; $i++ ) {
			$b = $x >> $i & 1;
			if ( $i < 8 ) { $t[8][ $n - 1 - $i ] = $b; } else { $t[ $n - 15 + $i ][8] = $b; }
			if ( $i < 6 ) { $t[ $i ][8] = $b; } elseif ( $i < 8 ) { $t[ $i + 1 ][8] = $b; } elseif ( 8 === $i ) { $t[8][7] = $b; } else { $t[8][ 14 - $i ] = $b; }
		}
		$cost = 0;
		$dark = 0;
		for ( $r = 0; $r < $n; $r++ ) {
			$h = implode( '', $t[ $r ] );
			$w = implode( '', array_column( $t, $r ) );
			$dark += substr_count( $h, '1' );
			foreach ( array( $h, $w ) as $line ) {
				preg_match_all( '/0{5,}|1{5,}/', $line, $z );
				foreach ( $z[0] as $run ) { $cost += strlen( $run ) - 2; }
				$cost += 40 * ( substr_count( $line, '10111010000' ) + substr_count( $line, '00001011101' ) );
			}
			for ( $c = 0; $r + 1 < $n && $c + 1 < $n; $c++ ) { $q = $t[ $r ][ $c ] + $t[ $r ][ $c + 1 ] + $t[ $r + 1 ][ $c ] + $t[ $r + 1 ][ $c + 1 ]; $cost += 0 === $q || 4 === $q ? 3 : 0; }
		}
		$cost += 10 * (int) floor( abs( 100 * $dark / ( $n * $n ) - 50 ) / 5 );
		if ( null === $best || $cost < $best[0] ) { $best = array( $cost, $t ); }
	}
	return $best[1];
}

/** The QR code as an SVG picture with the empty edge that scanners need. */
function lit_qr_svg( $text, $class = 'qr' ) {
	$m = lit_qr_matrix( $text );
	if ( ! $m ) { return ''; }
	$n = count( $m ) + 6;
	$d = '';
	foreach ( $m as $y => $row ) { foreach ( $row as $x => $on ) { if ( $on ) { $d .= 'M' . ( $x + 3 ) . ' ' . ( $y + 3 ) . 'h1v1h-1z'; } } }
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 ' . $n . ' ' . $n . '" role="img" aria-label="QR code to check this certificate" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h' . $n . 'v' . $n . 'H0z"/><path fill="#1D1D1D" d="' . $d . '"/></svg>';
}
