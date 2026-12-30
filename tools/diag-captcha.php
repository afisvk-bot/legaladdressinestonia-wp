<?php
global $wpdb;
echo "siteurl=", $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name='siteurl'" ), "\n";
echo "env=", wp_get_environment_type(), "\n";
echo "mu=", implode( ', ', array_map( 'basename', glob( WPMU_PLUGIN_DIR . '/*.php' ) ) ), "\n";
foreach ( array( 'updraft_restore_in_progress', 'updraft_restorer_working_dir' ) as $o ) echo "$o=", var_export( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $o ) ), true ), "\n";
echo "updraft jobdata rows: ", $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'updraft_jobdata_%'" ), "\n";
foreach ( $wpdb->get_results( "SELECT option_name, LEFT(option_value,300) v FROM {$wpdb->options} WHERE option_name LIKE 'updraft_jobdata_%' OR option_name LIKE 'updraft_restore%' LIMIT 10" ) as $r ) echo "  {$r->option_name}: {$r->v}\n";
$c = maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name='aio_wp_security_configs'" ) );
if ( is_array( $c ) ) foreach ( $c as $k => $v ) if ( false !== stripos( $k, 'captcha' ) && ! is_array( $v ) ) echo "aios $k=", ( false !== stripos( $k, 'secret' ) ? '***' : $v ), "\n";
echo "plugins with captcha: "; foreach ( (array) maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name='active_plugins'" ) ) as $p ) if ( preg_match( '#captcha|security|aios|wordfence|limit-login#i', $p ) ) echo $p, ' '; echo "\n";
echo "restore dirs: "; foreach ( glob( WP_CONTENT_DIR . '/*-old' ) ?: array() as $d ) echo basename( $d ), ' '; echo "\n";
