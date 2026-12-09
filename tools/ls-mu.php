<?php
$d = WPMU_PLUGIN_DIR;
echo "dir=$d\n";
foreach ( glob( "$d/*.php" ) as $f ) printf( "%s %d %s\n", basename( $f ), filesize( $f ), date( 'Y-m-d H:i', filemtime( $f ) ) );
echo "loaded lai_links_css: " . ( function_exists( 'lai_links_css' ) ? 'yes' : 'no' ) . "\n";
echo "loaded lai_toc_js: " . ( function_exists( 'lai_toc_js' ) ? 'yes' : 'no' ) . "\n";
echo "home=" . home_url() . "\n";
