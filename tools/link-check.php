<?php
$paths = array();
foreach ( array_map( 'intval', explode( ',', (string) ( $args[0] ?? '' ) ) ) as $id ) {
	$blob = (string) get_post_field( 'post_content', $id );
	foreach ( get_post_meta( $id ) as $k => $v ) if ( '_' !== $k[0] ) $blob .= ' ' . $v[0];
	preg_match_all( '#href="([^"]+)"#', $blob, $m );
	foreach ( $m[1] as $h ) {
		$p = wp_parse_url( $h );
		if ( ! empty( $p['host'] ) && ! preg_match( '#dragonslots|legaladdressinestonia#', $p['host'] ) ) continue;
		$paths[ $p['path'] ?? '/' ][] = $id;
	}
}
ksort( $paths );
foreach ( $paths as $path => $ids ) {
	$r = wp_remote_head( home_url( $path ), array( 'redirection' => 0, 'sslverify' => false, 'timeout' => 15 ) );
	$code = is_wp_error( $r ) ? 'ERR' : wp_remote_retrieve_response_code( $r );
	$loc = is_wp_error( $r ) ? '' : wp_remote_retrieve_header( $r, 'location' );
	$pid = url_to_postid( home_url( $path ) );
	echo str_pad( $code, 4 ) . " $path  [" . implode( ',', array_unique( $ids ) ) . "]" . ( $loc ? " → $loc" : '' ) . ( $pid ? " #$pid " . pll_get_post_language( $pid ) : '' ) . "\n";
}
