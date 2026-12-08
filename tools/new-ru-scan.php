<?php
$types = array( 'service', 'licensing', 'industry', 'target', 'post', 'page' );
$q = get_posts( array( 'post_type' => $types, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'lang' => 'ru', 'numberposts' => 40, 'orderby' => 'date', 'order' => 'DESC', 'date_query' => array( array( 'after' => '2026-11-20' ) ) ) );
$m = get_posts( array( 'post_type' => $types, 'post_status' => 'any', 'lang' => 'ru', 'numberposts' => 40, 'orderby' => 'modified', 'order' => 'DESC' ) );
$seen = array();
foreach ( array_merge( $q, $m ) as $p ) {
	if ( isset( $seen[ $p->ID ] ) ) continue; $seen[ $p->ID ] = 1;
	if ( strtotime( $p->post_modified ) < strtotime( '2026-11-20' ) ) continue;
	$tr = pll_get_post_translations( $p->ID ); unset( $tr['ru'] );
	$fl = (array) get_post_meta( $p->ID, 'content_blocks', true );
	echo "#{$p->ID} {$p->post_type} {$p->post_status} d={$p->post_date} m={$p->post_modified} parent={$p->post_parent}\n   «{$p->post_title}» " . get_permalink( $p->ID ) . "\n   tr=" . wp_json_encode( $tr ) . " layouts=" . wp_json_encode( $fl ) . " thumb=" . get_post_thumbnail_id( $p->ID ) . " " . get_post_mime_type( get_post_thumbnail_id( $p->ID ) ) . " rm_title=«" . get_post_meta( $p->ID, 'rank_math_title', true ) . "» kw=«" . get_post_meta( $p->ID, 'rank_math_focus_keyword', true ) . "»\n";
}
echo "\nmigration 20261128: " . ( get_option( 'lai_mig_20261128' ) ? 'applied' : 'NOT applied' ) . "\n";
foreach ( array( 4842, 4843, 4844, 4845, 4846, 4847 ) as $id ) echo "#$id " . get_post_status( $id ) . ' tr=' . count( pll_get_post_translations( $id ) ) . "\n";
// RU menu vs EN master
$o = (array) get_option( 'polylang', array() ); $theme = (string) get_option( 'stylesheet' );
$ru = (int) ( $o['nav_menus'][ $theme ]['primary-menu']['ru'] ?? 0 );
$en_objs = array(); foreach ( (array) wp_get_nav_menu_items( (int) lai_menu_map()['primary-menu'] ) as $i ) if ( 'post_type' === $i->type ) $en_objs[] = (int) $i->object_id;
$items = (array) wp_get_nav_menu_items( $ru ); $by = array(); foreach ( $items as $i ) $by[ $i->ID ] = $i;
echo "\nRU menu items without EN master counterpart:\n";
foreach ( $items as $i ) {
	$en = 'post_type' === $i->type ? (int) pll_get_post( (int) $i->object_id, 'en' ) : 0;
	$orphan = 'custom' === $i->type ? '' === (string) get_post_meta( $i->ID, LAI_SYNC_META_MASTER, true ) : ! in_array( $en, $en_objs, true );
	if ( ! $orphan ) continue;
	$p = $by[ $i->menu_item_parent ] ?? null; $pp = $p ? ( $by[ $p->menu_item_parent ] ?? null ) : null;
	echo "  #{$i->ID} [{$i->type}" . ( 'post_type' === $i->type ? ":{$i->object_id}" : '' ) . "] " . ( $pp ? $pp->title . ' › ' : '' ) . ( $p ? $p->title . ' › ' : '' ) . "«{$i->title}» order={$i->menu_order}\n";
}
