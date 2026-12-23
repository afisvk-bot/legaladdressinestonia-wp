<?php
/** Скачать с прода файлы вложений, которых нет на тестовом (после восстановления только базы). */
require_once ABSPATH . 'wp-admin/includes/image.php';
$prod = 'https://legaladdressinestonia.com';
$up = wp_get_upload_dir();
foreach ( get_posts( array( 'post_type' => 'attachment', 'numberposts' => -1, 'post_status' => 'inherit', 'fields' => 'ids' ) ) as $id ) {
	$f = get_attached_file( $id );
	if ( ! $f || file_exists( $f ) ) continue;
	$rel = ltrim( str_replace( $up['basedir'], '', $f ), '/' );
	$r = wp_remote_get( "$prod/wp-content/uploads/$rel", array( 'timeout' => 60, 'sslverify' => false ) );
	$code = wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) { echo "FAIL $id $rel ($code)\n"; continue; }
	wp_mkdir_p( dirname( $f ) );
	file_put_contents( $f, wp_remote_retrieve_body( $r ) );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $f ) );
	echo "OK $id $rel ", filesize( $f ), "\n";
}
echo "=== faqs 5185\n"; var_export( get_post_meta( 5185, 'faqs_title', true ) ); echo "\n"; var_export( get_post_meta( 5185, 'faqs_items', true ) ); echo "\n";
foreach ( get_post_meta( 5185 ) as $k => $v ) if ( 0 === strpos( $k, 'faqs_items_' ) || 0 === strpos( $k, '_faqs' ) ) echo $k, " = ", mb_substr( $v[0], 0, 300 ), "\n";
echo "cyprus faqs: "; var_export( get_post_meta( 5133, 'faqs_items', true ) ); echo "\n";
do_action( 'litespeed_purge_all' );
