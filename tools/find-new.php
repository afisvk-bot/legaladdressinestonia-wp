<?php
global $wpdb;
$st = get_option( 'lai_mig_20261224' ); echo "mig20261224 option: ", is_array( $st ) ? ( $st['time'] ?? '?' ) : 'none', "\n";
$st = get_option( 'lai_mig_20261223' ); echo "mig20261223 option: ", is_array( $st ) ? ( $st['time'] ?? '?' ) : 'none', "\n";
foreach ( array( 5171, 5172, 5169, 5185 ) as $id ) echo "$id tr: ", implode( ',', array_keys( pll_get_post_translations( $id ) ) ), "\n";
echo "== RU posts newer than 2026-12-15 (any type)\n";
$rows = $wpdb->get_results( "SELECT ID, post_type, post_status, post_name, post_title, post_date, post_modified FROM {$wpdb->posts} WHERE post_type IN ('page','service','licensing','industry','target','post') AND post_status IN ('publish','draft','pending','future') AND (post_date > '2026-12-15' OR post_modified > '2026-12-24') ORDER BY post_date" );
foreach ( $rows as $r ) {
	$l = pll_get_post_language( $r->ID );
	if ( 'ru' !== $l ) continue;
	$tr = pll_get_post_translations( $r->ID ); unset( $tr['ru'] );
	$th = (int) get_post_thumbnail_id( $r->ID );
	echo "#{$r->ID} {$r->post_type} {$r->post_status} {$r->post_date} mod {$r->post_modified} tr=[" . implode( ',', array_keys( $tr ) ) . "] thumb=$th " . get_post_mime_type( $th ) . " {$r->post_name} «{$r->post_title}»\n";
}
echo "== upload check: missing thumb files among RU services\n";
$n = 0; foreach ( get_posts( array( 'post_type' => array( 'service', 'licensing' ), 'numberposts' => -1, 'lang' => 'ru' ) ) as $p ) { $t = get_post_thumbnail_id( $p ); if ( $t && ! file_exists( get_attached_file( $t ) ) ) { $n++; echo "  missing #$t for #{$p->ID}\n"; } } echo "missing=$n\n";
echo "== RU menu items not in EN master\n";
$ru = lai_sync_lang_menu_id( 'primary-menu', 'ru' );
foreach ( (array) wp_get_nav_menu_items( $ru ) as $i ) { if ( ! get_post_meta( $i->ID, '_lai_master_item', true ) ) echo "  #{$i->ID} {$i->type} obj={$i->object_id} «{$i->title}» parent={$i->menu_item_parent}\n"; }
