<?php
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );
if ( empty( $args ) || 'check' !== ( $args[0] ?? '' ) ) {
	$log = lai_mig_20261224_run();
	update_option( 'lai_mig_20261224', array( 'log' => $log, 'time' => current_time( 'mysql' ), 'v' => lai_mig_20261224_ver() ), false );
	echo implode( "\n", $log ), "\n";
}
echo "== check\n";
foreach ( array( 5169, 5170, 5132, 5167, 5168, 5171, 5172 ) as $src ) {
	foreach ( pll_get_post_translations( $src ) as $l => $pid ) {
		$bad = array(); $n = 0;
		foreach ( get_post_meta( $pid ) as $k => $v ) {
			if ( '_' === $k[0] ) continue;
			$s = (string) $v[0];
			if ( 'ru' !== $l && 'uk' !== $l && preg_match( '#[А-Яа-яЁё]#u', $s ) ) $bad[] = "cyr:$k";
			if ( false !== strpos( $s, '{L:' ) || false !== strpos( $s, '<span' ) || false !== strpos( $s, '<l/i>' ) ) $bad[] = "raw:$k";
			preg_match_all( '#href="([^"]+)"#', $s, $m );
			foreach ( $m[1] as $u ) {
				$n++;
				$t = url_to_postid( $u );
				if ( $t && pll_get_post_language( $t ) !== $l ) $bad[] = "lang($l≠" . pll_get_post_language( $t ) . "):$u";
				if ( false !== strpos( $u, 'staging' ) && 'ru' !== $l ) $bad[] = "abs:$u";
			}
		}
		$th = (int) get_post_thumbnail_id( $pid );
		echo "$src/$l #$pid ", get_post_status( $pid ), " links=$n thumb=$th ", get_post_mime_type( $th ), " ", get_permalink( $pid ), " rmt=«", get_post_meta( $pid, 'rank_math_title', true ), "»\n";
		foreach ( array_unique( $bad ) as $b ) echo "   BAD $b\n";
	}
}
echo "== menus\n";
foreach ( pll_languages_list( array( 'fields' => 'slug' ) ) as $l ) {
	$loc = get_nav_menu_locations();
	$mid = function_exists( 'lai_sync_lang_menu_id' ) ? lai_sync_lang_menu_id( 'primary-menu', $l ) : 0;
	$items = (array) wp_get_nav_menu_items( $mid );
	$top = 0;
	foreach ( $items as $i ) if ( 0 === (int) $i->menu_item_parent && in_array( $i->object_id, array(), true ) ) $top = $i->ID;
	$par = array(); foreach ( $items as $i ) $par[ $i->ID ] = $i;
	$out = array();
	foreach ( $items as $i ) {
		if ( in_array( (int) $i->object_id, array_map( 'intval', array_values( array_filter( array_map( function ( $s ) use ( $l ) { return pll_get_post( $s, $l ); }, array( 4984, 5169, 5170, 5132, 5167, 5168, 4845, 5171, 2345, 5172 ) ) ) ) ), true ) ) {
			$p = $par[ (int) $i->menu_item_parent ] ?? null;
			$out[] = $i->menu_order . ':' . $i->title . ' <' . ( $p ? $p->title : 'TOP' ) . '>';
		}
	}
	echo "$l menu#$mid items=" . count( $items ) . ': ' . implode( ' | ', $out ) . "\n";
}
do_action( 'litespeed_purge_all' );
