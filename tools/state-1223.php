<?php
echo "== options\n";
foreach ( array( 'lai_mig_20261216', 'lai_blog_tags_v1', 'lai_mig_20261223' ) as $o ) { $v = get_option( $o ); echo $o, ": ", is_array( $v ) ? ( $v['time'] ?? 'set' ) : var_export( $v, true ), "\n"; }
echo "== latvia\n";
foreach ( pll_get_post_translations( 5185 ) as $l => $id ) echo "  $l #$id ", get_post_status( $id ), " thumb=", get_post_thumbnail_id( $id ), " tags=", implode( ',', wp_get_post_tags( $id, array( 'fields' => 'names' ) ) ), "\n";
echo "== latest content (14 days)\n";
foreach ( get_posts( array( 'post_type' => array( 'page', 'post', 'service', 'licensing', 'industry', 'target' ), 'numberposts' => 40, 'lang' => '', 'post_status' => 'any', 'date_query' => array( array( 'after' => '2026-12-09' ) ), 'orderby' => 'date' ) ) as $p ) {
	$tr = pll_get_post_translations( $p->ID );
	echo "  #", $p->ID, " ", $p->post_type, " ", pll_get_post_language( $p->ID ), " ", $p->post_status, " ", $p->post_date, " /", $p->post_name, "/ tr=", implode( ',', array_keys( $tr ) ), " len=", strlen( $p->post_content ), " thumb=", get_post_thumbnail_id( $p->ID ), " tpl=", get_post_meta( $p->ID, '_wp_page_template', true ), "\n";
}
echo "== missing uploads (fixing from prod)\n";
require_once ABSPATH . 'wp-admin/includes/image.php';
$up = wp_get_upload_dir(); $n = 0;
foreach ( get_posts( array( 'post_type' => 'attachment', 'numberposts' => -1, 'post_status' => 'inherit', 'fields' => 'ids' ) ) as $id ) {
	$f = get_attached_file( $id );
	if ( ! $f || file_exists( $f ) ) continue;
	$n++;
	$rel = ltrim( str_replace( $up['basedir'], '', $f ), '/' );
	$r = wp_remote_get( "https://legaladdressinestonia.com/wp-content/uploads/$rel", array( 'timeout' => 60 ) );
	if ( 200 !== wp_remote_retrieve_response_code( $r ) ) { echo "FAIL $id $rel\n"; continue; }
	wp_mkdir_p( dirname( $f ) ); file_put_contents( $f, wp_remote_retrieve_body( $r ) );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $f ) );
	echo "OK $id $rel ", filesize( $f ), "\n";
}
echo "missing: $n\n";
do_action( 'litespeed_purge_all' );
