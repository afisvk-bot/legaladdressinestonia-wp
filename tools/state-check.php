<?php
$dir = WPMU_PLUGIN_DIR;
echo "== mu-plugins\n";
foreach ( array_merge( glob( "$dir/*.php" ), glob( "$dir/lai-data/*" ) ) as $f ) echo str_replace( "$dir/", '', $f ), " ", filesize( $f ), " ", md5_file( $f ), "\n";
echo "== options\n";
foreach ( array( 'lai_mig_20261216', 'lai_blog_tags_v1' ) as $o ) { $v = get_option( $o ); echo $o, ": ", is_array( $v ) ? ( $v['time'] ?? 'set' ) : var_export( $v, true ), "\n"; }
echo "== cyprus\n";
$ru = get_posts( array( 'name' => 'estoniya-ili-kipr-gde-otkryt-kompaniyu', 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'lang' => '' ) );
if ( $ru ) { echo "ru #", $ru[0]->ID, " ", $ru[0]->post_status, "\n"; foreach ( pll_get_post_translations( $ru[0]->ID ) as $l => $id ) echo "  $l #$id ", get_post_status( $id ), " ", get_permalink( $id ), "\n"; } else echo "RU post not found\n";
echo "== tags\n";
$t = get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false, 'lang' => '' ) );
echo "count ", count( $t ), "\n";
foreach ( array_slice( $t, 0, 80 ) as $x ) echo $x->slug, "(", pll_get_term_language( $x->term_id ), ",", $x->count, ",", get_term_meta( $x->term_id, 'lai_topic', true ), ") ";
echo "\n== guides cats: ", get_term_by( 'slug', 'guides', 'category' ) ? 'yes' : 'no', "\n";
echo "posts blog-ru: ", get_category_by_slug( 'blog-ru' )->count ?? '-', " blog: ", get_category_by_slug( 'blog' )->count ?? '-', "\n";
echo "latest posts:\n"; foreach ( get_posts( array( 'numberposts' => 6, 'lang' => '', 'post_status' => 'any' ) ) as $p ) echo "  #", $p->ID, " ", pll_get_post_language( $p->ID ), " ", $p->post_status, " ", $p->post_date, " ", $p->post_name, "\n";
