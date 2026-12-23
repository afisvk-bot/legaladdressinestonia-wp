<?php
/**
 * Plugin Name: LAI — Blog (темы-вкладки, автор в карточках, SEO списка статей)
 * Description: Превью новой страницы блога на всех языках. Включается параметром ?lai_blog=1 (вкладки-«пилюли» + сетка), ?lai_blog=2 (подчёркнутые вкладки + главная статья), ?lai_blog=3 (темы в боковой колонке + список). Без параметра страница блога не меняется. Тема — ?topic=tax и т. п. Темы статей задаются в lai-data/blog-topics.json по слагу русской версии и действуют для всех переводов.
 * Version:     0.2.0
 */
defined( 'ABSPATH' ) || exit;

/** Вариант для текущей страницы: 0 — блог темы без изменений. */
function lai_blog_variant(): int {
	static $v = null;
	if ( null !== $v ) return $v;
	$v = 0;
	if ( is_tag() ) return $v = ( lai_card_variant() && ! isset( $_GET['lai_blog'] ) ) ? 4 : 0; // страница темы (метки)
	if ( ! is_category() ) return $v;
	$t = get_queried_object();
	if ( ! $t || ! preg_match( '#^blog(ue)?(-[a-z]{2})?$#', (string) $t->slug ) ) return $v;
	$q = isset( $_GET['lai_blog'] ) ? (int) $_GET['lai_blog'] : 0;
	$v = ( $q >= 1 && $q <= 3 ) ? $q : 0;
	if ( ! $v && lai_card_variant() ) $v = 4;
	return $v;
}

function lai_blog_data(): array {
	static $d = null;
	if ( null === $d ) $d = (array) json_decode( (string) file_get_contents( __DIR__ . '/lai-data/blog-topics.json' ), true );
	return $d;
}

function lai_blog_lang(): string {
	return function_exists( 'lai_ab_lang' ) ? lai_ab_lang() : ( function_exists( 'pll_current_language' ) ? (string) pll_current_language() : 'en' );
}

/** Рубрика «Блог» текущего языка. */
function lai_blog_cat(): int {
	if ( is_category() ) return (int) get_queried_object_id();
	$c = function_exists( 'pll_get_term' ) ? (int) pll_get_term( 106, lai_blog_lang() ) : 0;
	return $c ?: 106;
}

/** Порядок важности темы: какая тема показывается на карточке первой. */
function lai_blog_rank( WP_Term $t ): int {
	$i = array_search( (string) get_term_meta( $t->term_id, 'lai_topic', true ), (array) ( lai_blog_data()['primary'] ?? array() ), true );
	return false === $i ? 99 : (int) $i;
}

/** Темы статьи = её метки (теги), самая важная первой. */
function lai_blog_terms( int $pid ): array {
	$t = get_the_terms( $pid, 'post_tag' );
	if ( ! is_array( $t ) ) return array();
	usort( $t, function ( $a, $b ) { return array( lai_blog_rank( $a ), $a->name ) <=> array( lai_blog_rank( $b ), $b->name ); } );
	return $t;
}

function lai_blog_post_topics( int $pid ): array {
	return wp_list_pluck( lai_blog_terms( $pid ), 'term_id' );
}

/** Текущая тема: метка, если открыта страница метки. */
function lai_blog_topic(): int {
	return is_tag() ? (int) get_queried_object_id() : 0;
}

/** Все статьи текущей рубрики «Блог» (до ~100), новые сверху. */
function lai_blog_posts(): array {
	static $p = null;
	if ( null !== $p ) return $p;
	$p = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'cat' => lai_blog_cat(), 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => false, 'lai_all' => 1 ) );
	return $p;
}

// тема ставит 12 записей любому запросу в архиве — для полного списка снимаем ограничение
add_action( 'pre_get_posts', function ( $q ) {
	if ( $q->get( 'lai_all' ) ) $q->set( 'posts_per_page', 100 );
}, 99 );

add_filter( 'template_include', function ( $tpl ) {
	return lai_blog_variant() ? __DIR__ . '/lai-data/blog-template.php' : $tpl;
}, 99 );

// Заголовок страницы темы для поисковиков: «Налоги — Блог | …»
add_filter( 'rank_math/frontend/title', function ( $title ) {
	if ( ! lai_blog_variant() || ! ( $k = lai_blog_topic() ) ) return $title;
	$d = lai_blog_data();
	return single_tag_title( '', false ) . ' — ' . ( $d['ui'][ lai_blog_lang() ]['h1'] ?? 'Blog' ) . ' | ' . get_bloginfo( 'name' );
} );

add_action( 'wp_head', function () {
	if ( lai_card_variant() ) echo "<style id=\"lai-card\">\n" . lai_card_css() . "\n</style>\n";
	if ( ! lai_blog_variant() ) return;
	echo "<style id=\"lai-blog\">\n" . lai_blog_css() . "\n</style>\n";
	// SEO: CollectionPage + ItemList статей текущего списка
	$items = array();
	foreach ( lai_blog_filtered() as $i => $post ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $post ), 'name' => get_the_title( $post ) );
	}
	$ld = array(
		'@context' => 'https://schema.org', '@type' => 'CollectionPage',
		'name' => wp_strip_all_tags( lai_blog_h1() ), 'url' => lai_blog_url( lai_blog_topic() ), 'inLanguage' => lai_blog_lang(),
		'mainEntity' => array( '@type' => 'ItemList', 'numberOfItems' => count( $items ), 'itemListElement' => $items ),
	);
	echo '<script type="application/ld+json" id="lai-blog-ld">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}, 104 );

// Страницы меток (тем) закрыты от индексации, ссылки на статьи учитываются; в карту сайта не попадают
add_filter( 'rank_math/frontend/robots', function ( $robots ) {
	if ( is_tag() ) { $robots['index'] = 'noindex'; $robots['follow'] = 'follow'; }
	return $robots;
} );
add_filter( 'rank_math/sitemap/exclude_taxonomy', function ( $exclude, $tax ) {
	return 'post_tag' === $tax ? true : $exclude;
}, 10, 2 );

// Хлебные крошки страницы темы: Главная — Блог — Тема
add_filter( 'rank_math/frontend/breadcrumb/items', function ( $crumbs ) {
	if ( ! lai_blog_topic() || ! lai_blog_variant() || count( $crumbs ) < 2 ) return $crumbs;
	$blog = array( get_cat_name( lai_blog_cat() ), get_category_link( lai_blog_cat() ) );
	array_splice( $crumbs, count( $crumbs ) - 1, 0, array( $blog ) );
	return $crumbs;
} );

function lai_blog_filtered(): array {
	$k = lai_blog_topic();
	if ( ! $k ) return lai_blog_posts();
	return array_values( array_filter( lai_blog_posts(), function ( $p ) use ( $k ) { return in_array( $k, array_map( 'intval', lai_blog_post_topics( $p->ID ) ), true ); } ) );
}

function lai_blog_url( int $topic ): string {
	$v    = lai_blog_variant();
	// параметры превью переносим в ссылки вкладок, только если они заданы в адресе
	$args = 4 === $v ? array_intersect_key( $_GET, array( 'lai_card' => 1, 'lai_tabs' => 1, 'lai_head' => 1 ) ) : array( 'lai_blog' => $v );
	$args = array_map( 'intval', $args );
	$link = $topic ? get_term_link( $topic, 'post_tag' ) : get_category_link( lai_blog_cat() );
	return add_query_arg( $args, is_wp_error( $link ) ? home_url( '/' ) : $link );
}

function lai_blog_h1(): string {
	$d = lai_blog_data();
	$l = lai_blog_lang();
	if ( lai_blog_topic() ) return single_tag_title( '', false );
	return single_cat_title( '', false ) ?: ( $d['ui'][ $l ]['h1'] ?? 'Blog' );
}

/** Вкладки тем с количеством статей. */
function lai_blog_tabs( string $cls ): string {
	$d   = lai_blog_data();
	$l   = lai_blog_lang();
	$cur = lai_blog_topic();
	$cnt = $trm = array();
	foreach ( lai_blog_posts() as $p ) foreach ( lai_blog_terms( $p->ID ) as $t ) { $cnt[ $t->term_id ] = ( $cnt[ $t->term_id ] ?? 0 ) + 1; $trm[ $t->term_id ] = $t; }
	uasort( $trm, function ( $a, $b ) { $o = array_keys( (array) lai_blog_data()['topics'] ); $ia = array_search( (string) get_term_meta( $a->term_id, 'lai_topic', true ), $o, true ); $ib = array_search( (string) get_term_meta( $b->term_id, 'lai_topic', true ), $o, true ); return array( false === $ia ? 99 : $ia, $a->name ) <=> array( false === $ib ? 99 : $ib, $b->name ); } );
	$h  = '<nav class="' . $cls . '" aria-label="' . esc_attr( $d['ui'][ $l ]['topics'] ) . '"><ul>';
	$h .= '<li><a href="' . esc_url( lai_blog_url( 0 ) ) . '"' . ( $cur ? '' : ' aria-current="page"' ) . '>' . lai_topic_icon( 'all' ) . '<b>' . esc_html( $d['ui'][ $l ]['all'] ) . '</b> <span>' . count( lai_blog_posts() ) . '</span></a></li>';
	foreach ( $trm as $k => $t ) {
		$h .= '<li><a href="' . esc_url( lai_blog_url( $k ) ) . '"' . ( $cur === $k ? ' aria-current="page"' : '' ) . '>' . lai_topic_icon( (string) get_term_meta( $k, 'lai_topic', true ) ) . '<b>' . esc_html( $t->name ) . '</b> <span>' . (int) $cnt[ $k ] . '</span></a></li>';
	}
	return $h . '</ul></nav>';
}

function lai_blog_date( int $ts ): string {
	$l    = lai_blog_lang();
	$fmts = array( 'en' => 'M j, Y', 'de' => 'j. M Y', 'zh' => 'Y年n月j日' );
	$s    = wp_date( $fmts[ $l ] ?? 'j M Y', $ts );
	return in_array( $l, array( 'ru', 'uk', 'es', 'fr', 'pt', 'tr' ), true ) ? mb_strtolower( $s ) : $s;
}

/** Карточка статьи: обложка, темы, заголовок h2, анонс, автор и дата. */
function lai_blog_card( WP_Post $p, string $mod = '' ): string {
	$d   = lai_blog_data();
	$l   = lai_blog_lang();
	$url = get_permalink( $p );
	$au  = function_exists( 'lai_author_profile' ) ? lai_author_profile( (int) $p->post_author ) : array( 'name' => get_the_author_meta( 'display_name', $p->post_author ), 'image' => '', 'url' => get_author_posts_url( $p->post_author ) );
	$pub = (int) get_post_time( 'U', true, $p );
	$mod_t = max( $pub, (int) get_post_modified_time( 'U', true, $p ) );
	$ex  = trim( (string) $p->post_excerpt );
	if ( '' === $ex ) $ex = trim( (string) get_post_meta( $p->ID, 'rank_math_description', true ) );
	if ( '' === $ex ) $ex = wp_trim_words( wp_strip_all_tags( strip_shortcodes( preg_replace( '#<blockquote.*?</blockquote>#si', '', $p->post_content ) ) ), 'zh' === $l ? 60 : 26 );
	$img = get_the_post_thumbnail( $p, 'medium_large', array( 'alt' => get_the_title( $p ), 'loading' => 'lazy', 'decoding' => 'async', 'class' => 'lb-img' ) );
	$tags = '';
	foreach ( lai_blog_terms( $p->ID ) as $t ) $tags .= '<a class="lb-tag" href="' . esc_url( lai_blog_url( $t->term_id ) ) . '">' . esc_html( $t->name ) . '</a>';
	$ava = $au['image'] ? '<img class="lb-ava" src="' . esc_url( $au['image'] ) . '" width="32" height="32" alt="" loading="lazy" decoding="async">' : '';
	return '<article class="lb-card ' . $mod . '">'
		. '<a class="lb-media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
		. '<div class="lb-body">'
		. ( $tags ? '<div class="lb-tags">' . $tags . '</div>' : '' )
		. '<h2 class="lb-title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h2>'
		. '<p class="lb-ex">' . esc_html( $ex ) . '</p>'
		. '<div class="lb-meta">' . $ava . '<span class="lb-who"><a href="' . esc_url( $au['url'] ) . '" rel="author">' . esc_html( $au['name'] ) . '</a>'
		. '<span class="lb-when"><time datetime="' . esc_attr( gmdate( 'c', $pub ) ) . '">' . esc_html( lai_blog_date( $pub ) ) . '</time>'
		. ( $mod_t - $pub > DAY_IN_SECONDS ? ' · ' . esc_html( $d['ui'][ $l ]['upd'] ) . ' <time datetime="' . esc_attr( gmdate( 'c', $mod_t ) ) . '">' . esc_html( lai_blog_date( $mod_t ) ) . '</time>' : '' )
		. '</span></span></div>'
		. '</div></article>';
}

function lai_blog_css(): string {
	return <<<'CSS'
.lb{--g:#31d44b;--gd:#15802a;--ink:#10192d;--mut:#5b6475;--ln:#e3e6eb;--bg:#f6f7f9;font-family:inherit;color:var(--ink)}
.lb-wrap{max-width:1200px;margin:0 auto;padding:0 20px 80px}
.lb .content-page{padding-bottom:12px!important;margin-bottom:0!important;min-height:0!important}.lb-wrap{padding-top:8px}.lb-head{padding:8px 0 0}.lb-head .rank-math-breadcrumb{margin:0}
.lb-head h1{font-size:40px;line-height:48px;margin:14px 0 6px;font-weight:600}
.lb-head p{color:var(--mut);font-size:16px;line-height:26px;margin:0;max-width:720px}
.lb nav ul{list-style:none;margin:0;padding:0;display:flex;gap:10px;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}
.lb nav ul::-webkit-scrollbar{display:none}
.lb nav li{flex:0 0 auto;margin:0}
.lb nav a{display:inline-flex;align-items:center;gap:8px;white-space:nowrap;text-decoration:none!important;transition:.15s}
.lb nav a span{font-size:12px;line-height:16px;font-weight:600;border-radius:10px;padding:1px 7px;background:rgba(16,25,45,.07);color:var(--mut)}
@media(min-width:992px){.lb-pills ul{flex-wrap:wrap}}
/* V1: пилюли */
.lb-pills{margin:24px 0 28px}
.lb-pills a{height:44px;padding:0 18px;border-radius:22px;border:1px solid var(--ln);background:#fff;color:var(--ink)!important;font-size:15px;font-weight:500}
.lb-pills a:hover{border-color:var(--g)}
.lb-pills a[aria-current]{background:var(--ink);border-color:var(--ink);color:#fff!important}
.lb-pills a[aria-current] span{background:rgba(255,255,255,.18);color:#fff}
/* V2: подчёркнутые вкладки */
.lb-under{margin:24px 0 28px;border-bottom:1px solid var(--ln)}
.lb-under ul{gap:24px}
.lb-under a{padding:12px 0 14px;color:var(--mut)!important;font-size:15px;font-weight:500;border-bottom:3px solid transparent;margin-bottom:-1px}
.lb-under a:hover{color:var(--ink)!important}
.lb-under a[aria-current]{color:var(--ink)!important;border-bottom-color:var(--g)}
.lb-under a[aria-current] span{background:var(--g);color:#fff}
/* V3: боковая колонка */
.lb-side{margin:0}
@media(min-width:992px){
 .lb-3col{display:grid;grid-template-columns:240px 1fr;gap:40px;align-items:start;margin-top:28px}
 .lb-side{position:sticky;top:120px}
 .lb-side .lb-side-t{font-size:12px;line-height:16px;letter-spacing:.06em;text-transform:uppercase;color:var(--mut);font-weight:600;margin:0 0 10px 14px}
 .lb-side ul{flex-direction:column;gap:2px;overflow:visible}
 .lb-side a{display:flex;justify-content:space-between;padding:10px 14px;border-radius:10px;color:var(--ink)!important;font-size:15px}
 .lb-side a:hover{background:var(--bg)}
 .lb-side a[aria-current]{background:#eafbea;color:var(--gd)!important;font-weight:600}
 .lb-side a[aria-current] span{background:var(--g);color:#fff}
}
@media(max-width:991px){
 .lb-side{margin:20px 0 24px}.lb-side .lb-side-t{display:none}
 .lb-side a{height:40px;padding:0 16px;border-radius:20px;border:1px solid var(--ln);background:#fff;color:var(--ink)!important;font-size:14px}
 .lb-side a[aria-current]{background:var(--g);border-color:var(--g);color:#fff!important}
 .lb-side a[aria-current] span{background:rgba(255,255,255,.25);color:#fff}
}
/* сетка и карточки */
.lb-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:28px}
@media(max-width:991px){.lb-grid{grid-template-columns:repeat(2,1fr);gap:20px}}
@media(max-width:600px){.lb-grid{grid-template-columns:1fr}.lb-head h1{font-size:30px;line-height:38px}}
.lb .lb-card{background:#fff;border:1px solid var(--ln)!important;padding:0!important;border-radius:18px;overflow:hidden;display:flex;flex-direction:column;transition:box-shadow .2s,transform .2s;position:relative}
.lb-card:hover{box-shadow:0 14px 34px rgba(16,25,45,.10);transform:translateY(-2px)}
.lb-media{display:block;aspect-ratio:16/9;overflow:hidden;background:var(--bg)}
.lb .lb-img{width:100%!important;height:100%!important;object-fit:cover;display:block;max-width:none;border-radius:0!important;margin:0!important}
.lb-body{padding:18px 20px 20px;display:flex;flex-direction:column;flex:1}
.lb-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.lb-tag{font-size:11px;line-height:16px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--gd)!important;background:#eafbea;border-radius:6px;padding:3px 8px;text-decoration:none!important;position:relative;z-index:2}
.lb-tag:hover{background:#d6f5d9}
.lb-title{font-size:20px;line-height:28px;font-weight:600;margin:0 0 8px}
.lb-title a{color:var(--ink)!important;text-decoration:none!important}
.lb-title a::after{content:"";position:absolute;inset:0;z-index:1}
.lb-ex{font-size:15px;line-height:24px;color:var(--mut);margin:0 0 16px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.lb-meta{margin-top:auto;display:flex;align-items:center;gap:10px;padding-top:14px;border-top:1px solid var(--ln)}
.lb-ava{width:32px!important;height:32px!important;border-radius:50%;object-fit:cover;flex:0 0 32px}
.lb-who{display:flex;flex-direction:column;font-size:13px;line-height:18px}
.lb-who a{color:var(--ink)!important;font-weight:600;text-decoration:none!important;position:relative;z-index:2}
.lb-who a:hover{color:var(--gd)!important}
.lb-when{color:var(--mut)}
/* V2: главная статья */
.lb .lb-card--hero{display:grid;grid-template-columns:1.25fr 1fr;margin-bottom:28px}
.lb-card--hero{min-height:400px}.lb-card--hero .lb-media,.lb-card--row .lb-media{aspect-ratio:auto;position:relative}.lb-card--hero .lb-img,.lb-card--row .lb-img{position:absolute;inset:0}
.lb-card--hero .lb-body{padding:32px 36px}
.lb-card--hero .lb-title{font-size:28px;line-height:36px}
.lb-card--hero .lb-ex{-webkit-line-clamp:5;font-size:16px;line-height:26px}
@media(max-width:991px){.lb .lb-card--hero{grid-template-columns:1fr;min-height:0}.lb-card--hero .lb-media{aspect-ratio:16/9}.lb-card--hero .lb-body{padding:20px}.lb-card--hero .lb-title{font-size:22px;line-height:30px}}
/* V3: список */
.lb-list{display:flex;flex-direction:column;gap:20px}
.lb .lb-card--row{display:grid;grid-template-columns:280px 1fr}
.lb-card--row{min-height:200px}
@media(max-width:700px){.lb .lb-card--row{grid-template-columns:1fr}.lb-card--row .lb-media{aspect-ratio:16/9}}
.lb-empty{padding:40px;text-align:center;color:var(--mut);background:var(--bg);border-radius:18px}
CSS;
}


/* ===== Маленькая карточка статьи (блог, страницы услуг, похожие статьи, главная) ===== */

/** Карточка статьи: по умолчанию вариант 5; ?lai_card=1..6 — превью другого варианта, ?lai_card=0 — карточки темы без изменений. */
function lai_card_variant(): int {
	if ( ! isset( $_GET['lai_card'] ) ) return 5;
	$q = (int) $_GET['lai_card'];
	return ( $q >= 1 && $q <= 6 ) ? $q : 0;
}

/** Основная тема статьи — самая важная из её меток: array( term_id, название ). */
function lai_blog_primary( int $pid ): array {
	$t = lai_blog_terms( $pid )[0] ?? null;
	return $t ? array( (int) $t->term_id, $t->name ) : array( 0, '' );
}

function lai_blog_topic_url( int $k ): string {
	$args = array_map( 'intval', array_intersect_key( $_GET, array( 'lai_card' => 1, 'lai_tabs' => 1, 'lai_head' => 1 ) ) );
	$link = get_term_link( $k, 'post_tag' );
	return is_wp_error( $link ) ? '' : add_query_arg( $args, $link );
}

function lai_card_html( WP_Post $p, string $hx = 'h3' ): string {
	$v   = lai_card_variant() ?: 1;
	$url = get_permalink( $p );
	$au  = function_exists( 'lai_author_profile' ) ? lai_author_profile( (int) $p->post_author ) : array( 'name' => get_the_author_meta( 'display_name', $p->post_author ), 'image' => '', 'url' => get_author_posts_url( $p->post_author ) );
	$pub = (int) get_post_time( 'U', true, $p );
	list( $tk, $tl ) = lai_blog_primary( $p->ID );
	$ex  = trim( (string) $p->post_excerpt );
	if ( '' === $ex ) $ex = trim( (string) get_post_meta( $p->ID, 'rank_math_description', true ) );
	if ( '' === $ex ) $ex = wp_trim_words( wp_strip_all_tags( strip_shortcodes( preg_replace( '#<blockquote.*?</blockquote>#si', '', $p->post_content ) ) ), 22 );
	$img  = get_the_post_thumbnail( $p, 'medium_large', array( 'alt' => get_the_title( $p ), 'loading' => 'lazy', 'decoding' => 'async', 'class' => 'lc-img' ) );
	$date = '<time class="lc-date" datetime="' . esc_attr( gmdate( 'c', $pub ) ) . '">' . esc_html( lai_blog_date( $pub ) ) . '</time>';
	$tag  = $tl ? '<a class="lc-tag" href="' . esc_url( lai_blog_topic_url( $tk ) ) . '">' . esc_html( $tl ) . '</a>' : '';
	$ava  = $au['image'] ? '<img class="lc-ava" src="' . esc_url( $au['image'] ) . '" width="24" height="24" alt="" loading="lazy" decoding="async">' : '';
	$who  = '<a class="lc-who" href="' . esc_url( $au['url'] ) . '" rel="author">' . $ava . '<span>' . esc_html( $au['name'] ) . '</span></a>';
	$ui   = lai_blog_data()['ui'][ lai_blog_lang() ] ?? array();
	$by   = (string) ( $ui['by'] ?? 'Автор' );
	$ava2 = $au['image'] ? '<img class="lc-ava lc-ava--l" src="' . esc_url( $au['image'] ) . '" width="36" height="36" alt="" loading="lazy" decoding="async">' : '';
	// автор с подписью: маленькая серая «Автор» над именем
	$whoS = '<a class="lc-who lc-who--s" href="' . esc_url( $au['url'] ) . '" rel="author">' . $ava2 . '<span class="lc-wt"><small>' . esc_html( $by ) . '</small><span>' . esc_html( $au['name'] ) . '</span></span></a>';
	// автор в строку: «Автор: Имя»
	$whoI = '<a class="lc-who" href="' . esc_url( $au['url'] ) . '" rel="author">' . $ava . '<small class="lc-by">' . esc_html( $by . ( array( 'ru' => ':', 'uk' => ':', 'tr' => ':', 'zh' => '：' )[ lai_blog_lang() ] ?? '' ) ) . '</small><span>' . esc_html( $au['name'] ) . '</span></a>';
	$more = '<span class="lc-more" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>';
	$ttl  = '<' . $hx . ' class="lc-title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $p ) ) . '</a></' . $hx . '>';
	$exh  = '<p class="lc-ex">' . esc_html( $ex ) . '</p>';
	$med  = '<div class="lc-media"><a class="lc-imgl" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' . ( in_array( $v, array( 1, 6 ), true ) ? $tag : '' ) . '</div>';
	if ( 1 === $v ) { // тема на обложке, внизу автор · дата
		$in = $med . $ttl . $exh . '<div class="lc-foot">' . $who . '<span class="lc-dot"></span>' . $date . '</div>';
	} elseif ( 2 === $v ) { // сверху тема · дата (как сейчас дата), внизу автор
		$in = '<div class="lc-top">' . $tag . '<span class="lc-dot"></span>' . $date . '</div>' . $med . $ttl . $exh . '<div class="lc-foot">' . $who . '</div>';
	} elseif ( 4 === $v ) { // как 3 + анонс в 2 строки, автор с подписью
		$in = $med . '<div class="lc-top">' . $tag . '<span class="lc-dot"></span>' . $date . '</div>' . $ttl . $exh . '<div class="lc-foot">' . $whoS . '</div>';
	} elseif ( 5 === $v ) { // анонс в 3 строки, внизу «Автор: Имя» и стрелка «Читать»
		$in = $med . '<div class="lc-top">' . $tag . '<span class="lc-dot"></span>' . $date . '</div>' . $ttl . $exh . '<div class="lc-foot">' . $whoI . $more . '</div>';
	} elseif ( 6 === $v ) { // тема на обложке, анонс, внизу автор с подписью и дата справа
		$in = $med . $ttl . $exh . '<div class="lc-foot">' . $whoS . $date . '</div>';
	} else { // компактная: без анонса, тема и дата под обложкой, автор с подписью внизу
		$in = $med . '<div class="lc-top">' . $tag . '<span class="lc-dot"></span>' . $date . '</div>' . $ttl . '<div class="lc-foot">' . $whoS . '</div>';
	}
	return '<article class="lc lc--v' . $v . '">' . $in . '</article>';
}

// Превью на всех страницах: карточки темы (блог, услуги, похожие статьи, главная) заменяются новой карточкой.
add_action( 'template_redirect', function () {
	if ( ! lai_card_variant() || is_admin() || is_feed() ) return;
	ob_start( function ( $html ) {
		return preg_replace_callback( '#<(article|div)\b([^>]*)>\s*<a href="([^"]+)">\s*<span class="date[^"]*">.*?</a>\s*</\1>#s', function ( $m ) {
			if ( 'div' === $m[1] && false === strpos( $m[2], 'article-card' ) ) return $m[0];
			$pid = url_to_postid( $m[3] );
			if ( ! $pid || 'post' !== get_post_type( $pid ) ) return $m[0];
			return lai_card_html( get_post( $pid ), is_category() ? 'h2' : 'h3' );
		}, $html );
	} );
}, 1 );

function lai_card_css(): string {
	return <<<'CSS'
.lc{--g:#31d44b;--gd:#15802a;--ink:#10192d;--mut:#5b6475;--ln:#e8eaee;position:relative;display:flex!important;flex-direction:column;height:100%;background:#fff;border-radius:24px;padding:20px!important;box-shadow:0 6px 24px rgba(16,25,45,.06);transition:box-shadow .2s,transform .2s;text-align:left}
.lc:hover{box-shadow:0 14px 34px rgba(16,25,45,.12);transform:translateY(-2px)}
.lc a{text-decoration:none!important}
.lc .lc-media{display:block;position:relative!important;aspect-ratio:16/9;border-radius:14px;overflow:hidden;background:#f2f4f7;margin:0 0 14px}
.lc-imgl{display:block;width:100%;height:100%}.lc .lc-img{width:100%!important;height:100%!important;object-fit:cover;display:block;margin:0!important;border-radius:0!important;max-width:none}
.lc-tag{display:inline-block;font-size:11px;line-height:16px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--gd)!important;position:relative;z-index:2}
.lc-tag:hover{color:var(--ink)!important}
.lc--v1 .lc-media .lc-tag{position:absolute!important;left:10px;top:10px;background:#fff;border-radius:8px;padding:4px 9px;box-shadow:0 2px 8px rgba(16,25,45,.12)}
.lc-top{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0 0 10px;font-size:12px;line-height:16px}
.lc-dot{width:3px;height:3px;border-radius:50%;background:#b5bac4;flex:0 0 3px}
.lc-date{color:var(--mut);font-size:12px;line-height:16px}
.lc-title{font-size:18px!important;line-height:26px!important;font-weight:600;margin:0 0 8px!important}
.lc-title a{color:var(--ink)!important}
.lc-title a::after{content:"";position:absolute;inset:0;z-index:1}
.lc-ex{font-size:14px;line-height:22px;color:var(--mut);margin:0 0 14px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.lc-foot{margin-top:auto;display:flex;align-items:center;gap:8px;padding-top:12px;border-top:1px solid var(--ln);font-size:13px;line-height:18px}
.lc-who{display:inline-flex;align-items:center;gap:8px;color:var(--ink)!important;font-weight:600;position:relative;z-index:2}
.lc-who:hover{color:var(--gd)!important}
.lc .lc-ava{width:24px!important;height:24px!important;border-radius:50%;object-fit:cover;margin:0 8px 0 0!important}
.lc--v3 .lc-title{font-size:17px!important;line-height:24px!important}
.lc--v3 .lc-foot{border-top:0;padding-top:4px}
.lc .lc-who{display:inline-flex!important;align-items:center}.lc .lc-who--s{gap:10px}.lc .lc-wt{display:flex!important;flex-direction:column}
.lc .lc-ava--l{width:36px!important;height:36px!important;margin:0!important;flex:0 0 36px}
.lc-wt{display:flex;flex-direction:column;line-height:18px}
.lc-wt small{font-size:11px;line-height:14px;font-weight:500;letter-spacing:.06em;text-transform:uppercase;color:var(--mut)}
.lc-by{font-size:13px;font-weight:400;color:var(--mut);margin-right:-4px}
.lc-more{margin-left:auto;flex:0 0 32px;width:32px;height:32px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:#eafbed;color:var(--gd);transition:background .2s,color .2s}.lc:hover .lc-more{background:var(--g);color:#fff}.lc--v5 .lc-who{min-width:0;white-space:nowrap}.lc--v5 .lc-who span{overflow:hidden;text-overflow:ellipsis}
.lc--v4 .lc-title,.lc--v5 .lc-title,.lc--v6 .lc-title{font-size:17px!important;line-height:24px!important}
.lc--v4 .lc-ex{-webkit-line-clamp:2}
.lc--v4 .lc-foot{border-top:0;padding-top:4px}
.lc--v6 .lc-media .lc-tag{position:absolute!important;left:10px;top:10px;background:#fff;border-radius:8px;padding:4px 9px;box-shadow:0 2px 8px rgba(16,25,45,.12)}
.lc--v6 .lc-foot{justify-content:space-between}
/* вкладки тем в стиле сайта */
.lb--v4 .lb-under{margin:8px 0 32px;border-bottom:1px solid #e3e6eb}
.lb--v4 .lb-under a{font-family:Poppins,sans-serif;font-size:14px;line-height:20px;letter-spacing:.04em;text-transform:uppercase;font-weight:500;padding:14px 0 16px;color:#5b6475!important}
.lb--v4 .lb-under a[aria-current]{color:#10192d!important;font-weight:600;border-bottom-color:#31d44b}
.lb--v4 .lb-under a span{display:none}
.lb--v4 .lb-grid{gap:28px}
CSS;
}


/** Верх страницы блога: по умолчанию вариант 1; ?lai_head=2|3 — превью других, ?lai_head=0 — старый вид. */
function lai_head_variant(): int {
	if ( ! isset( $_GET['lai_head'] ) ) return 1; // выбран вариант 1: зелёный блок с крошками, описанием и счётчиком
	$q = (int) $_GET['lai_head'];
	return ( $q >= 1 && $q <= 3 ) ? $q : 0;
}

/** Вкладки тем: по умолчанию вариант 12 (белая рамка, активная светло-зелёная); ?lai_tabs=1..3 — превью других, ?lai_tabs=0 — подчёркнутые. */
function lai_tabs_variant(): int {
	if ( ! isset( $_GET['lai_tabs'] ) ) return 12;
	$q = (int) $_GET['lai_tabs'];
	return ( $q >= 1 && $q <= 12 ) ? $q : 0;
}

function lai_topic_icon( string $k ): string {
	$p = array(
		'all'        => '<path d="M4 5h16M4 12h16M4 19h10"/>',
		'company'    => '<path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6"/>',
		'tax'        => '<path d="M7 17 17 7"/><circle cx="8" cy="8" r="2"/><circle cx="16" cy="16" r="2"/>',
		'accounting' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/>',
		'residency'  => '<rect x="3" y="6" width="18" height="13" rx="2"/><circle cx="9" cy="12" r="2"/><path d="M14 11h4M14 14h3"/>',
		'banking'    => '<path d="M3 10h18L12 4z"/><path d="M5 10v8M10 10v8M14 10v8M19 10v8M3 20h18"/>',
		'compliance' => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
		'compare'    => '<path d="M4 8h14l-4-4M20 16H6l4 4"/>',
		'news'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10M7 16h7"/>',
		''           => '<path d="M20 12 12 20 4 12V4h8z"/><circle cx="8.5" cy="8.5" r="1.3"/>',
	);
	return '<i class="lb-ico" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . ( $p[ $k ] ?? '' ) . '</svg></i>';
}

add_action( 'wp_head', function () {
	if ( 4 !== lai_blog_variant() ) return;
	echo "<style id=\"lai-tabs\">\n" . lai_tabs_css() . "\n</style>\n";
}, 105 );

function lai_tabs_css(): string {
	return <<<'CSS'
.lb .lb-ico{display:none;font-style:normal}
.lb nav a b{font-weight:inherit}
/* 1: кнопки с обводкой, как кнопки сайта */
.lb-t--1{margin:16px 0 36px!important;border:0!important}
.lb-t--1 ul{flex-wrap:wrap;gap:12px!important}
.lb-t--1 a{height:48px;padding:0 22px!important;border:1.5px solid #d5d9e0!important;border-radius:12px;font-family:Poppins,sans-serif;font-size:14px!important;letter-spacing:.04em;text-transform:uppercase;font-weight:500;color:#10192d!important;background:#fff;margin:0!important}
.lb-t--1 a:hover{border-color:#31d44b!important}
.lb-t--1 a[aria-current]{background:#31d44b;border-color:#31d44b!important;color:#fff!important;font-weight:600!important}
.lb-t--1 a span{display:none}
/* 2: мягкие «пилюли» с количеством, зелёная активная */
.lb-t--2{margin:16px 0 36px!important;border:0!important}
.lb-t--2 ul{flex-wrap:wrap;gap:10px 12px!important}
.lb-t--2 a{height:46px;padding:0 10px 0 20px!important;border:0!important;border-radius:23px;background:#f2f4f7;font-family:Poppins,sans-serif;font-size:15px!important;font-weight:500;color:#10192d!important;margin:0!important;text-transform:none!important;letter-spacing:0!important}
.lb-t--2 a:hover{background:#e6f9e9}
.lb-t--2 a span{display:inline-block!important;min-width:26px;text-align:center;background:#fff!important;color:#5b6475!important;border-radius:13px!important;padding:3px 8px!important;font-size:12px!important}
.lb-t--2 a[aria-current]{background:#31d44b;color:#fff!important;font-weight:600!important}
.lb-t--2 a[aria-current] span{color:#15802a!important}
/* 3: плитки с иконками */
.lb-t--3{margin:16px 0 36px!important;border:0!important}
.lb-t--3 ul{display:grid!important;grid-template-columns:repeat(7,1fr);gap:12px!important;overflow:visible!important}
.lb-t--3 a{display:flex!important;flex-direction:column;align-items:flex-start!important;gap:10px!important;height:100%;padding:16px!important;border:1.5px solid #e3e6eb!important;border-radius:16px;background:#fff;white-space:normal!important;font-family:Poppins,sans-serif;font-size:14px!important;line-height:19px;font-weight:500;color:#10192d!important;margin:0!important;text-transform:none!important;letter-spacing:0!important}
.lb-t--3 .lb-ico{display:inline-flex;width:40px;height:40px;border-radius:12px;background:#eafbea;color:#15802a;align-items:center;justify-content:center}
.lb-t--3 a span{display:block!important;background:none!important;padding:0!important;font-size:12px!important;color:#5b6475!important;font-weight:400}
.lb-t--3 a:hover{border-color:#31d44b!important;box-shadow:0 8px 20px rgba(16,25,45,.06)}
.lb-t--3 a[aria-current]{border-color:#31d44b!important;background:#f4fbf5}
.lb-t--3 a[aria-current] .lb-ico{background:#31d44b;color:#fff}
@media(max-width:1199px){.lb-t--3 ul{grid-template-columns:repeat(4,1fr)}}
@media(max-width:767px){.lb-t--3 ul{display:flex!important;overflow-x:auto!important;gap:10px!important}.lb-t--3 li{flex:0 0 150px}}
/* 4: сегменты на светлой подложке */
.lb-t--4{margin:16px 0 36px!important;border:0!important;background:#f2f4f7;border-radius:16px;padding:6px}
.lb-t--4 ul{gap:4px!important}
.lb-t--4 li{flex:1 0 auto!important}
.lb-t--4 a{width:100%;justify-content:center;height:48px;padding:0 18px!important;border:0!important;border-radius:12px;font-family:Poppins,sans-serif;font-size:14px!important;font-weight:500;color:#5b6475!important;margin:0!important;text-transform:none!important;letter-spacing:0!important}
.lb-t--4 a:hover{color:#10192d!important}
.lb-t--4 a[aria-current]{background:#fff;color:#10192d!important;font-weight:600!important;box-shadow:0 2px 8px rgba(16,25,45,.08)}
.lb-t--4 a span{display:none}
@media(min-width:992px){.lb-t--4 ul{flex-wrap:wrap;overflow:visible}.lb-t--4 a{padding:0 14px!important}}
/* 5–8: лёгкие варианты сегментов (общая основа как у 4) */
.lb-t--5,.lb-t--6,.lb-t--7,.lb-t--8{margin:16px 0 36px!important;border:0!important;background:#f2f4f7;border-radius:16px;padding:6px}
.lb-t--5 ul,.lb-t--6 ul,.lb-t--7 ul,.lb-t--8 ul{gap:4px!important}
.lb-t--5 li,.lb-t--6 li,.lb-t--7 li,.lb-t--8 li{flex:1 0 auto!important}
.lb-t--5 a,.lb-t--6 a,.lb-t--7 a,.lb-t--8 a{position:relative;width:100%;justify-content:center;height:48px;padding:0 14px!important;border:0!important;border-radius:12px;font-family:Poppins,sans-serif;font-size:14px!important;font-weight:500;color:#5b6475!important;margin:0!important;text-transform:none!important;letter-spacing:0!important}
.lb-t--5 a span,.lb-t--6 a span,.lb-t--7 a span,.lb-t--8 a span{display:none}
.lb-t--5 a:hover,.lb-t--6 a:hover,.lb-t--7 a:hover,.lb-t--8 a:hover{color:#10192d!important;background:rgba(255,255,255,.6)}
@media(min-width:992px){.lb-t--5 ul,.lb-t--6 ul,.lb-t--7 ul,.lb-t--8 ul{flex-wrap:wrap;overflow:visible}}
/* 5: активная — светло-зелёная */
.lb-t--5 a[aria-current]{background:#dff7e3;color:#15802a!important;font-weight:600!important}
/* 6: активная — белая с зелёной полоской снизу */
.lb-t--6 a[aria-current]{background:#fff;color:#10192d!important;font-weight:600!important;box-shadow:0 2px 8px rgba(16,25,45,.06)}
.lb-t--6 a[aria-current]::after{content:"";position:absolute;left:50%;bottom:7px;width:22px;height:3px;margin-left:-11px;border-radius:2px;background:#31d44b}
/* 7: активная — белая с зелёной точкой */
.lb-t--7 a[aria-current]{background:#fff;color:#10192d!important;font-weight:600!important;box-shadow:0 2px 8px rgba(16,25,45,.06)}
.lb-t--7 a[aria-current]::before{content:"";width:7px;height:7px;border-radius:50%;background:#31d44b;margin-right:8px;flex:0 0 7px}
/* 8: маленькие иконки у каждой темы */
.lb-t--8 .lb-ico{display:inline-flex!important;color:#9aa1ad}
.lb-t--8 .lb-ico svg{width:17px;height:17px}
.lb-t--8 a{gap:7px!important;padding:0 12px!important}
.lb-t--8 a[aria-current]{background:#fff;color:#10192d!important;font-weight:600!important;box-shadow:0 2px 8px rgba(16,25,45,.06)}
.lb-t--8 a[aria-current] .lb-ico{color:#31d44b}
/* 9–12: белая рамка вместо серой подложки */
.lb-t--9,.lb-t--10,.lb-t--11,.lb-t--12{margin:16px 0 36px!important;border:1px solid #e3e6eb!important;background:#fff;border-radius:16px;padding:6px}
.lb-t--9 ul,.lb-t--10 ul,.lb-t--11 ul,.lb-t--12 ul{gap:4px!important}
.lb-t--9 li,.lb-t--10 li,.lb-t--11 li,.lb-t--12 li{flex:1 0 auto!important}
.lb-t--9 a,.lb-t--10 a,.lb-t--11 a,.lb-t--12 a{width:100%;justify-content:center;height:46px;padding:0 14px!important;border:1.5px solid transparent!important;border-radius:11px;font-family:Poppins,sans-serif;font-size:14px!important;font-weight:500;color:#5b6475!important;margin:0!important;text-transform:none!important;letter-spacing:0!important}
.lb-t--9 a span,.lb-t--10 a span,.lb-t--11 a span,.lb-t--12 a span{display:none}
.lb-t--9 a:hover,.lb-t--10 a:hover,.lb-t--11 a:hover,.lb-t--12 a:hover{color:#10192d!important;background:#f6f7f9}
@media(min-width:992px){.lb-t--9 ul,.lb-t--10 ul,.lb-t--11 ul,.lb-t--12 ul{flex-wrap:wrap;overflow:visible}}
/* 9: активная — светло-серая */
.lb-t--9 a[aria-current]{background:#f2f4f7;color:#10192d!important;font-weight:600!important}
/* 10: активная — зелёная рамка */
.lb-t--10 a[aria-current]{background:#fff;border-color:#31d44b!important;color:#10192d!important;font-weight:600!important}
/* 11: активная — зелёная заливка */
.lb-t--11 a[aria-current]{background:#31d44b;color:#fff!important;font-weight:600!important}
/* 12: активная — светло-зелёная */
.lb-t--12 a[aria-current]{background:#e6f9e9;color:#15802a!important;font-weight:600!important}
/* ===== варианты верха страницы (?lai_head) ===== */
.lb-h1 .head-title,.lb-h3 .head-title{padding:28px 40px 32px!important}
.lb .lb-hcrumb .rank-math-breadcrumb{margin:0}
.lb .lb-hcrumb .rank-math-breadcrumb p{margin:0;font-size:13px}
.lb-h1 .head-title h1,.lb-h3 .head-title h1{margin:10px 0 8px!important}
.lb .lb-sub{font-size:17px;line-height:27px;color:#3d4657;margin:0;max-width:920px}
.lb .lb-meta-c{display:inline-block;margin:16px 0 0;font-size:13px;font-weight:600;color:#15802a;background:rgba(255,255,255,.7);border-radius:20px;padding:5px 14px}
/* 2: без зелёного блока, крупный заголовок на белом */
.lb-h2-top{padding-top:136px!important;padding-bottom:0!important}
.lb .lb-h1{font-size:48px;line-height:56px;font-weight:600;margin:14px 0 10px;letter-spacing:-.01em}
.lb-h2 .lb-h2-top .lb-sub{color:#5b6475}
.lb-h2 .lb-t{margin-top:28px!important}
/* 3: вкладки внутри зелёного блока */
.lb-h3 .head-title .lb-t{margin:24px 0 0!important;border-color:transparent!important;box-shadow:0 4px 16px rgba(16,25,45,.06)}
.lb-h3 .lb-wrap{padding-top:28px}
@media(max-width:767px){.lb-h1 .head-title,.lb-h3 .head-title{padding:20px 18px 22px!important}.lb .lb-sub{font-size:15px;line-height:23px}.lb .lb-h1{font-size:32px;line-height:40px}.lb-h2-top{padding-top:110px!important}}
CSS;
}

/* ===== Однократно: создать метки-темы на 9 языках и проставить их статьям блога ===== */

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'pll_set_term_language' ) ) return;
	$st = get_option( 'lai_blog_tags_v1' );
	if ( is_array( $st ) ) {
		if ( isset( $_GET['lai_bt_k'] ) ) echo '<div class="notice notice-success"><p><b>LAI: метки-темы блога созданы.</b></p><pre style="white-space:pre-wrap;font-size:12px;max-height:420px;overflow:auto">' . esc_html( implode( "\n", $st['log'] ) ) . '</pre></div>';
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=lai_blog_tags_v1' ), 'lai_blog_tags_v1' );
	echo '<div class="notice notice-warning"><p><b>LAI: темы блога.</b> Будут созданы метки-темы на 9 языках (Компания, Налоги, … Сравнения, Новости) и проставлены статьям блога. Адреса статей не меняются.</p><p><a class="button button-primary" href="' . esc_url( $url ) . '">Создать метки-темы</a></p></div>';
} );

add_action( 'admin_post_lai_blog_tags_v1', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'forbidden' );
	check_admin_referer( 'lai_blog_tags_v1' );
	update_option( 'lai_blog_tags_v1', array( 'log' => lai_blog_tags_migrate(), 'time' => current_time( 'mysql' ) ), false );
	wp_safe_redirect( admin_url( 'index.php?lai_bt_k=1' ) );
	exit;
} );

function lai_blog_tags_migrate(): array {
	$d   = lai_blog_data();
	$log = array();
	$ids = array(); // [topic][lang] => term_id
	foreach ( $d['topics'] as $k => $names ) {
		foreach ( $names as $l => $name ) {
			$slug = (string) ( $d['slugs'][ $k ][ $l ] ?? $k . '-' . $l );
			$t    = get_term_by( 'slug', $slug, 'post_tag' );
			if ( $t ) { $tid = (int) $t->term_id; if ( $t->name !== $name ) wp_update_term( $tid, 'post_tag', array( 'name' => $name ) ); }
			else {
				$r = wp_insert_term( $name, 'post_tag', array( 'slug' => $slug ) );
				if ( is_wp_error( $r ) ) { $log[] = "ERR $k/$l: " . $r->get_error_message(); continue; }
				$tid = (int) $r['term_id'];
			}
			pll_set_term_language( $tid, $l );
			update_term_meta( $tid, 'lai_topic', $k );
			$ids[ $k ][ $l ] = $tid;
		}
		pll_save_term_translations( $ids[ $k ] ?? array() );
		$log[] = "метка $k: " . implode( ', ', array_map( function ( $l, $id ) { return "$l#$id"; }, array_keys( $ids[ $k ] ?? array() ), $ids[ $k ] ?? array() ) );
	}
	$n = 0;
	foreach ( $d['map'] as $ru_slug => $topics ) {
		$ru = get_posts( array( 'name' => $ru_slug, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'lang' => 'ru', 'fields' => 'ids' ) );
		if ( ! $ru ) { $old = get_posts( array( 'meta_key' => '_wp_old_slug', 'meta_value' => $ru_slug, 'post_type' => 'post', 'numberposts' => 1, 'lang' => '', 'fields' => 'ids' ) ); $ru = $old; }
		if ( ! $ru ) { $log[] = "нет статьи: $ru_slug"; continue; }
		foreach ( pll_get_post_translations( (int) $ru[0] ) as $l => $pid ) {
			$add = array();
			foreach ( $topics as $k ) if ( ! empty( $ids[ $k ][ $l ] ) ) $add[] = $ids[ $k ][ $l ];
			if ( $add ) { wp_set_post_terms( $pid, $add, 'post_tag', true ); $n++; }
		}
	}
	$log[] = "метки проставлены записям: $n";
	if ( function_exists( 'wp_cache_flush' ) ) wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	return $log;
}
