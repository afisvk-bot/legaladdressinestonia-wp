<?php
$o = (array) get_option( 'polylang', array() ); $theme = (string) get_option( 'stylesheet' );
foreach ( array( 'RU' => (int) ( $o['nav_menus'][ $theme ]['primary-menu']['ru'] ?? 0 ), 'EN' => (int) lai_menu_map()['primary-menu'] ) as $n => $mid ) {
	$items = (array) wp_get_nav_menu_items( $mid ); $kids = array(); $by = array();
	foreach ( $items as $i ) { $kids[ (int) $i->menu_item_parent ][] = $i; $by[ $i->ID ] = $i; }
	$walk = function ( $p, $d ) use ( &$walk, $kids ) { foreach ( $kids[ $p ] ?? array() as $i ) { echo str_repeat( '  ', $d ) . "#{$i->ID} [{$i->type}" . ( 'post_type' === $i->type ? ":{$i->object_id}" : '' ) . "] «{$i->title}» " . wp_parse_url( $i->url, PHP_URL_PATH ) . "\n"; $walk( (int) $i->ID, $d + 1 ); } };
	echo "== $n\n";
	foreach ( $kids[0] as $top ) if ( preg_match( '#Услуги|Services|Лицензир|Licens#u', $top->title ) ) { echo "#{$top->ID} «{$top->title}»\n"; $walk( (int) $top->ID, 1 ); }
}
