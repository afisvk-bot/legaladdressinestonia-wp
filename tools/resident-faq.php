<?php
$id = 5544;
foreach ( array( 'faqs_title', '_faqs_title', 'faqs_items', '_faqs_items' ) as $k ) { echo "== $k\n"; var_export( get_post_meta( $id, $k, true ) ); echo "\n"; }
// a translated post (Latvia EN) for comparison of faq meta
$o = pll_get_post( 5185, 'en' ); echo "== latvia en #$o faq: "; var_export( get_post_meta( $o, 'faqs_items', true ) ); echo "\n";
$c = get_post( $id )->post_content; foreach ( array( 'FAQ', 'Полезное', 'Получить консультацию', '<hr' ) as $s ) echo "$s: ", substr_count( $c, $s ), "\n";
