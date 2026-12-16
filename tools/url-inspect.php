<?php
echo "permalink: ", get_option( 'permalink_structure' ), "\n";
echo "cat base: ", get_option( 'category_base' ), "\n";
echo "polylang: ", defined( 'POLYLANG_VERSION' ) ? POLYLANG_VERSION : '-', " pro=", defined( 'POLYLANG_PRO' ) ? 'yes' : 'no', "\n";
$o = get_option( 'polylang' ); echo "pll force_lang=", $o['force_lang'] ?? '', " hide_default=", $o['hide_default'] ?? '', " rewrite=", $o['rewrite'] ?? '', "\n";
foreach ( array( 'ru', 'en', 'uk', 'de', 'zh' ) as $l ) {
	$id = pll_get_post( 5129, $l ); if ( ! $id ) $id = pll_get_post( 5133, $l );
	echo $l, " ", $id, " ", get_permalink( $id ), " cats=", implode( ',', wp_list_pluck( get_the_category( $id ), 'slug' ) ), "\n";
}
foreach ( get_categories( array( 'hide_empty' => false, 'lang' => '' ) ) as $c ) echo "cat ", $c->term_id, " ", $c->slug, " parent=", $c->parent, " lang=", pll_get_term_language( $c->term_id ), " n=", $c->count, "\n";
