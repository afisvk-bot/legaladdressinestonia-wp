<?php
/** Откат примера /guides/compare/ и запуск миграции меток-тем. */
$orig = array( 5129 => 'estoniya-ili-kipr-gde-otkryt-kompaniyu', 5132 => 'estonia-or-cyprus-company-eu-2027', 5133 => 'estoniya-chy-kipr-de-vidkryty-kompaniyu', 5134 => 'estland-oder-zypern-firmengruendung-eu-2027', 5135 => 'estonia-o-chipre-empresa-ue-2027', 5136 => 'estonie-ou-chypre-creer-societe-ue-2027', 5137 => 'estonia-ou-chipre-empresa-ue-2027', 5138 => 'estonya-mi-kibris-mi-sirket-kurulusu-2027', 5139 => 'aishaniya-haishi-saipulusi-kaishe-gongsi-2027' );
$g = array();
foreach ( array( 'guides', 'compare' ) as $b ) foreach ( array( '', '-ru', '-uk', '-de', '-es', '-fr', '-pt', '-tr', '-zh' ) as $s ) { $t = get_term_by( 'slug', $b . $s, 'category' ); if ( $t ) $g[] = (int) $t->term_id; }
foreach ( $orig as $id => $slug ) {
	wp_set_post_categories( $id, array_values( array_diff( wp_get_post_categories( $id ), $g ) ) );
	delete_post_meta( $id, 'rank_math_primary_category' );
	wp_update_post( array( 'ID' => $id, 'post_name' => $slug ) );
	delete_post_meta( $id, '_wp_old_slug', $slug );
	clean_post_cache( $id );
	echo get_permalink( $id ), "\n";
}
foreach ( $g as $tid ) wp_delete_term( $tid, 'category' );
echo "deleted cats: ", count( $g ), "\n";
delete_option( 'lai_blog_tags_v1' );
echo implode( "\n", lai_blog_tags_migrate() ), "\n";
foreach ( array( 5129, 5132 ) as $id ) echo $id, " tags: ", implode( ', ', wp_list_pluck( lai_blog_terms( $id ), 'name' ) ), "\n";
echo "tag link ru: ", get_term_link( 'sravneniya', 'post_tag' ), "\n";
flush_rewrite_rules( false );
