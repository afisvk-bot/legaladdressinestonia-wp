<?php
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );
$IDS = array( 5349, 5350, 5348, 5346, 5347, 5184, 5345, 5183 );
if ( empty( $args ) || 'check' !== ( $args[0] ?? '' ) ) {
	$log = lai_mig_20261230_run();
	update_option( 'lai_mig_20261230', array( 'log' => $log, 'time' => current_time( 'mysql' ), 'v' => lai_mig_20261230_ver() ), false );
	echo implode( "\n", $log ), "\n";
}
echo "== check\n";
foreach ( $IDS as $src ) {
	foreach ( pll_get_post_translations( $src ) as $l => $pid ) {
		$bad = array(); $n = 0;
		foreach ( get_post_meta( $pid ) as $k => $v ) {
			if ( '_' === $k[0] ) continue;
			$s = (string) $v[0];
			if ( 'ru' !== $l && 'uk' !== $l && preg_match( '#[А-Яа-яЁё]#u', $s ) ) $bad[] = "cyr:$k";
			if ( false !== strpos( $s, '{L:' ) || false !== strpos( $s, '<span' ) || false !== strpos( $s, '<юli>' ) || false !== strpos( $s, '/<li>' ) ) $bad[] = "raw:$k";
			if ( preg_match( '#[ \x{00A0}]</li>#u', $s ) ) $bad[] = "nbsp:$k";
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
echo "== menus (Other Services branch)\n";
foreach ( pll_languages_list( array( 'fields' => 'slug' ) ) as $l ) {
	$mid   = 'en' === $l ? (int) ( lai_menu_map()['primary-menu'] ?? 0 ) : lai_sync_lang_menu_id( 'primary-menu', $l );
	$items = (array) wp_get_nav_menu_items( $mid );
	$kids  = array(); foreach ( $items as $i ) $kids[ (int) $i->menu_item_parent ][] = $i;
	$root  = 0;
	$en    = lai_mig_20261230_tr( 2189, $l );
	foreach ( $items as $i ) if ( (int) $i->object_id === $en && 'post_type' === $i->type ) $root = (int) $i->menu_item_parent;
	$out = array();
	$walk = function ( $p, $d ) use ( &$walk, &$out, $kids ) { foreach ( $kids[ $p ] ?? array() as $i ) { $out[] = str_repeat( '  ', $d ) . $i->title . ( 'post_type' === $i->type ? ' [' . $i->object_id . ']' : '' ); $walk( (int) $i->ID, $d + 1 ); } };
	$walk( $root, 1 );
	echo "$l menu#$mid items=" . count( $items ) . "\n" . implode( "\n", $out ) . "\n";
	// дубли и старые места
	$seen = array();
	foreach ( $items as $i ) if ( 'post_type' === $i->type ) { if ( isset( $seen[ $i->object_id ] ) ) echo "  DUP object {$i->object_id} «{$i->title}»\n"; $seen[ $i->object_id ] = 1; }
}
do_action( 'litespeed_purge_all' );
