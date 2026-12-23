<?php
echo implode( "\n", lai_mig_20261224_retag( array( array( 'id' => 5185, 'slug' => 'estoniya-ili-latviya-gde-otkryt-kompaniyu-v-es-v-2027-godu', 'topics' => array( 'compare', 'company' ) ) ) ) ), "\n";
foreach ( pll_get_post_translations( 5185 ) as $l => $p ) echo "$l #$p: ", implode( ', ', wp_list_pluck( (array) get_the_terms( $p, 'post_tag' ), 'name' ) ), "\n";
