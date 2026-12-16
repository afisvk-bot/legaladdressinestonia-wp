<?php
delete_option( 'lai_blog_tags_v1' );
echo implode( "\n", lai_blog_tags_migrate() ), "\n";
update_option( 'lai_blog_tags_v1', array( 'log' => array( 'staging rerun' ), 'time' => current_time( 'mysql' ) ), false );
do_action( 'litespeed_purge_all' );
