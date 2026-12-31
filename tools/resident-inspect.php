<?php
$o = get_option( 'lai_mig_20261230' ); echo "mig20261230 done: ", $o ? ( $o['time'] . ' v=' . $o['v'] . ' log=' . count( $o['log'] ) ) : 'NO', " state=", get_option( 'lai_mig_20261230_state' ) ? 'pending' : 'none', "\n";
$q = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 5, 'lang' => '', 's' => 'резидент Эстонии', 'orderby' => 'date' ) );
foreach ( $q as $x ) echo "found #{$x->ID} {$x->post_status} {$x->post_date} {$x->post_name} | {$x->post_title}\n";
$p = $q[0] ?? null; if ( ! $p ) exit;
$id = $p->ID; echo "lang: ", pll_get_post_language( $id ), " tr: ", json_encode( pll_get_post_translations( $id ) ), "\n";
echo "excerpt: ", $p->post_excerpt, "\n";
$t = get_post_thumbnail_id( $id ); echo "thumb: $t ", $t ? get_attached_file( $t ) : '', " exists=", $t && file_exists( get_attached_file( $t ) ) ? 'yes' : 'no', " mime=", $t ? get_post_mime_type( $t ) : '', " url=", $t ? wp_get_attachment_url( $t ) : '', " alt=", get_post_meta( $t, '_wp_attachment_image_alt', true ), "\n";
foreach ( array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword' ) as $k ) echo "$k: ", get_post_meta( $id, $k, true ), "\n";
echo "author: ", $p->post_author, " cats: "; foreach ( wp_get_post_categories( $id ) as $c ) echo $c, '=', get_cat_name( $c ), ' '; echo "\n";
echo "tags/topics: "; foreach ( get_object_taxonomies( 'post' ) as $tx ) { $ts = wp_get_object_terms( $id, $tx, array( 'fields' => 'names' ) ); if ( $ts && ! is_wp_error( $ts ) ) echo "$tx=", implode( '|', $ts ), ' '; } echo "\n";
echo "meta keys: ", implode( ',', array_keys( get_post_meta( $id ) ) ), "\n";
echo "=== content\n", $p->post_content;
