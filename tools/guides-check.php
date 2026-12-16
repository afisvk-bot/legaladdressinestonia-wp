<?php
foreach ( array( 5129, 5132, 5133, 5134, 5135, 5136, 5137, 5138, 5139 ) as $id ) { clean_post_cache( $id ); echo get_permalink( $id ), "\n"; }
flush_rewrite_rules( false );
do_action( 'litespeed_purge_all' );
