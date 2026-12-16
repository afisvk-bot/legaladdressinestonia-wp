<?php
/** Пример: рубрики Guides → Compare на 9 языках, статья «Эстония или Кипр» в них. */
$langs = array(
	'en' => array( 'Guides', 'guides', 'Comparisons', 'compare', 'estonia-vs-cyprus' ),
	'ru' => array( 'Гайды', 'guides-ru', 'Сравнения', 'compare-ru', 'estoniya-ili-kipr' ),
	'uk' => array( 'Гайди', 'guides-uk', 'Порівняння', 'compare-uk', 'estoniya-chy-kipr' ),
	'de' => array( 'Ratgeber', 'guides-de', 'Vergleiche', 'compare-de', 'estland-oder-zypern' ),
	'es' => array( 'Guías', 'guides-es', 'Comparativas', 'compare-es', 'estonia-o-chipre' ),
	'fr' => array( 'Guides', 'guides-fr', 'Comparatifs', 'compare-fr', 'estonie-ou-chypre' ),
	'pt' => array( 'Guias', 'guides-pt', 'Comparações', 'compare-pt', 'estonia-ou-chipre' ),
	'tr' => array( 'Rehberler', 'guides-tr', 'Karşılaştırmalar', 'compare-tr', 'estonya-mi-kibris-mi' ),
	'zh' => array( '指南', 'guides-zh', '对比', 'compare-zh', 'aishaniya-vs-saipulusi' ),
);
$posts = array( 'ru' => 5129, 'en' => 5132, 'uk' => 5133, 'de' => 5134, 'es' => 5135, 'fr' => 5136, 'pt' => 5137, 'tr' => 5138, 'zh' => 5139 );
$par = $ch = array();
foreach ( $langs as $l => $x ) {
	$t = get_term_by( 'slug', $x[1], 'category' );
	$pid = $t ? $t->term_id : wp_insert_term( $x[0], 'category', array( 'slug' => $x[1] ) )['term_id'];
	pll_set_term_language( $pid, $l ); $par[ $l ] = $pid;
	$t = get_term_by( 'slug', $x[3], 'category' );
	$cid = $t ? $t->term_id : wp_insert_term( $x[2], 'category', array( 'slug' => $x[3], 'parent' => $pid ) )['term_id'];
	pll_set_term_language( $cid, $l ); $ch[ $l ] = $cid;
}
pll_save_term_translations( $par ); pll_save_term_translations( $ch );
foreach ( $posts as $l => $id ) {
	$old = get_permalink( $id );
	$cats = wp_get_post_categories( $id );
	wp_set_post_categories( $id, array_unique( array_merge( $cats, array( $ch[ $l ] ) ) ) );
	update_post_meta( $id, 'rank_math_primary_category', $ch[ $l ] );
	wp_update_post( array( 'ID' => $id, 'post_name' => $langs[ $l ][4] ) );
	clean_post_cache( $id );
	echo $l, " ", $old, " -> ", get_permalink( $id ), " old_slug=", implode( ',', get_post_meta( $id, '_wp_old_slug' ) ), "\n";
}
flush_rewrite_rules( false );
do_action( 'litespeed_purge_all' );
