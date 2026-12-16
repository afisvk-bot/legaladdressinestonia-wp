<?php
/**
 * Plugin Name: LAI — Guides (раздел «Гайды → Сравнения»)
 * Description: Адрес статьи строится по главной рубрике (Rank Math → «Основная рубрика»). Так статья из «Гайды → Сравнения» получает адрес /guides/compare/<slug>/, оставаясь и в списке блога.
 * Version:     0.1.0
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'post_link_category', function ( $cat, $cats, $post ) {
	$pid = (int) get_post_meta( $post->ID, 'rank_math_primary_category', true );
	if ( ! $pid ) return $cat;
	foreach ( (array) $cats as $c ) {
		if ( (int) $c->term_id === $pid ) return $c;
	}
	return $cat;
}, 20, 3 );
