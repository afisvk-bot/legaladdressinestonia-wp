<?php
/** wp eval-file tools/menu-dump2.php <lang> [<lang>...] — дерево primary-menu с привязкой к мастеру (_lai_master_item). */
foreach ( ( $args ?: array( 'ru', 'en' ) ) as $l ) {
	$mid = 'en' === $l ? (int) ( lai_menu_map()['primary-menu'] ?? 0 ) : lai_sync_lang_menu_id( 'primary-menu', $l );
	echo "=== $l menu $mid\n";
	$items = (array) wp_get_nav_menu_items( $mid, array( 'post_status' => 'any' ) );
	$by = array(); foreach ( $items as $i ) $by[ $i->ID ] = $i;
	foreach ( $items as $i ) {
		$d = 0; $p = (int) $i->menu_item_parent; while ( $p && isset( $by[ $p ] ) ) { $d++; $p = (int) $by[ $p ]->menu_item_parent; }
		echo str_repeat( '  ', $d ), $i->menu_order, ' #', $i->ID, ' ', $i->type, ':', $i->object_id, ( 'post_type' === $i->type ? '(' . pll_get_post_language( (int) $i->object_id ) . ')' : '' ), ' «', $i->title, '» m=', get_post_meta( $i->ID, '_lai_master_item', true ), "\n";
	}
}
