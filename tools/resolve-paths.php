<?php
foreach ( explode( ',', (string) ( $args[0] ?? '' ) ) as $p ) {
	$id = url_to_postid( home_url( $p ) );
	if ( ! $id ) { $o = get_page_by_path( trim( $p, '/' ), OBJECT, array( 'page', 'service', 'licensing', 'industry', 'target', 'post' ) ) ?: get_page_by_path( basename( trim( $p, '/' ) ), OBJECT, array( 'post', 'service', 'licensing' ) ); $id = $o ? $o->ID : 0; }
	echo $p, " ", $id, " ", $id ? get_post_type( $id ) . ' ' . pll_get_post_language( $id ) . ' tr=' . implode( ',', array_keys( pll_get_post_translations( $id ) ) ) : '-', "\n";
}
// меню лицензий: EN-мастер
foreach ( wp_get_nav_menus() as $m ) echo "menu #", $m->term_id, " ", $m->name, " ", $m->count, "\n";
