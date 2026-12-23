<?php
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );
$log = lai_mig_20261223_run();
update_option( 'lai_mig_20261223', array( 'log' => $log, 'time' => current_time( 'mysql' ) ), false );
echo implode( "\n", $log ), "\n";
// проверка: русские ссылки в переводах
$src = 5185;
foreach ( pll_get_post_translations( $src ) as $l => $pid ) {
	if ( 'ru' === $l ) continue;
	$c = (string) get_post_field( 'post_content', $pid, 'raw' );
	preg_match_all( '#href="([^"]+)"#', $c, $m );
	$ru = array_filter( $m[1], function ( $u ) { return preg_match( '#/blog-ru/|[а-я]#u', $u ) || ( false === strpos( $u, 'riigiteataja' ) && 'ru' === pll_get_post_language( url_to_postid( $u ) ) ); } );
	echo "$l #$pid links=" . count( $m[1] ) . ' ru=' . count( $ru ) . ' tags=' . implode( ',', wp_get_post_tags( $pid, array( 'fields' => 'names' ) ) ) . ' thumb=' . get_post_thumbnail_id( $pid ) . ' ' . get_permalink( $pid ) . "\n";
	foreach ( $ru as $u ) echo "   RU LINK $u\n";
}
echo 'ru tags=' . implode( ',', wp_get_post_tags( $src, array( 'fields' => 'names' ) ) ) . ' thumb=' . get_post_thumbnail_id( $src ) . ' mime=' . get_post_mime_type( get_post_thumbnail_id( $src ) ) . "\n";
