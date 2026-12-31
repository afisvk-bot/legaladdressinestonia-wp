<?php
if ( ( $argv[1] ?? '' ) === 'striptags' ) { $s0 = get_page_by_path( 'nalogovyj-rezident-estonii', OBJECT, 'post' ); foreach ( pll_get_post_translations( $s0->ID ) as $pid ) wp_set_post_terms( $pid, array(), 'post_tag' ); echo "tags stripped\n"; if ( function_exists( 'PLL' ) ) { PLL()->curlang = PLL()->model->get_language( 'en' ); echo "curlang forced to en\n"; } }
if ( ( $argv[1] ?? '' ) !== 'check' && ! empty( $GLOBALS['wpdb'] ) ) { foreach ( lai_mig_20261231_run() as $l ) echo $l, "\n"; }
echo "== check\n";
$src = get_page_by_path( 'nalogovyj-rezident-estonii', OBJECT, 'post' );
foreach ( pll_get_post_translations( $src->ID ) as $lang => $id ) {
	$p = get_post( $id ); $c = $p->post_content;
	preg_match_all( '#href="([^"]+)"#', $c, $m );
	$bad = array();
	foreach ( $m[1] as $u ) {
		$t = url_to_postid( $u );
		if ( ! $t ) { $bad[] = "nolink:$u"; continue; }
		if ( pll_get_post_language( $t ) !== $lang ) $bad[] = "lang:$u";
	}
	if ( ! in_array( $lang, array( 'ru', 'uk' ), true ) && preg_match( '/[а-яё]/iu', strip_tags( $c ) ) ) $bad[] = 'cyrillic';
	if ( false !== strpos( $c, 'font-weight' ) ) $bad[] = 'span';
	$th = get_post_thumbnail_id( $id );
	echo "$lang #$id {$p->post_status} links=", count( $m[1] ), " thumb=$th ", get_post_mime_type( $th ), " tags=", implode( '|', wp_get_post_terms( $id, 'post_tag', array( 'fields' => 'names' ) ) ), " cats=", implode( '|', wp_get_post_categories( $id, array( 'fields' => 'names' ) ) ), ' ', get_permalink( $id ), " rmt=«", get_post_meta( $id, 'rank_math_title', true ), "» exc=", mb_strlen( $p->post_excerpt ), "\n";
	foreach ( $bad as $b ) echo "   BAD $b\n";
}
