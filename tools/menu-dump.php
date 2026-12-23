<?php
/** wp eval-file tools/menu-dump.php <lang> — дерево primary-menu языка: order, id, parent, type, object_id(lang), title. */
$l = $args[0] ?? 'ru';
$mid = lai_sync_lang_menu_id( 'primary-menu', $l );
$items = (array) wp_get_nav_menu_items( $mid, array( 'post_status' => 'any' ) );
$by = array(); foreach ( $items as $i ) $by[ $i->ID ] = $i;
foreach ( $items as $i ) {
	$d = 0; $p = (int) $i->menu_item_parent; while ( $p && isset( $by[ $p ] ) ) { $d++; $p = (int) $by[ $p ]->menu_item_parent; }
	echo str_repeat( '  ', $d ), $i->menu_order, ' #', $i->ID, ' ', $i->type, ':', $i->object, ':', $i->object_id, ( 'post_type' === $i->type ? '(' . pll_get_post_language( (int) $i->object_id ) . ')' : '' ), ' «', $i->title, '» master=', get_post_meta( $i->ID, '_lai_sync_master', true ), "\n";
}
