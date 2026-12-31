<?php
/**
 * Plugin Name: LAI — Migration 2026-12-31 (статья «Налоговый резидент Эстонии»: финальный RU-текст, 8 языков, метки, WebP-обложка)
 * Description: Одноразово по кнопке: русский текст статьи «Налоговый резидент Эстонии: критерии и последствия» заменяется финальной версией (сверенной с законом; старая остаётся в редакциях записи), без FAQ и блока ссылок в конце, как в версии на сайте; переводы на en, uk, de, es, fr, pt, tr, zh (ссылки в тексте ведут на страницы того же языка), метки «Налоги» и «e-Residency» на всех языках, анонс для русской версии, WebP-обложка с английским alt. Повторный запуск безопасен. После применения файл и lai-data/migrate-20261231.json можно удалить.
 * Version:     1.0.0
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'pll_get_post' ) ) return;
	$st = get_option( 'lai_mig_20261231c' );
	if ( is_array( $st ) ) {
		if ( isset( $_GET['lai_mig_k'] ) ) echo '<div class="notice notice-success"><p><b>LAI migration 2026-12-31 — выполнено.</b></p><pre style="white-space:pre-wrap;font-size:12px;max-height:420px;overflow:auto">' . esc_html( implode( "\n", $st['log'] ) ) . '</pre><p>Файлы <code>mu-plugins/lai-migrate-20261231.php</code> и <code>mu-plugins/lai-data/migrate-20261231.json</code> можно удалить.</p></div>';
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=lai_mig_20261231c' ), 'lai_mig_20261231c' );
	echo '<div class="notice notice-warning"><p><b>LAI: готова миграция 2026-12-31.</b> Статья «Налоговый резидент Эстонии»: финальный русский текст, переводы на 8 языков, метки и WebP-обложка. Перед запуском сделайте бэкап базы.</p><p><a class="button button-primary" href="' . esc_url( $url ) . '">Применить миграцию 2026-12-31</a></p></div>';
} );

add_action( 'admin_post_lai_mig_20261231c', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'forbidden' );
	check_admin_referer( 'lai_mig_20261231c' );
	if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 900 );
	update_option( 'lai_mig_20261231c', array( 'log' => lai_mig_20261231_run(), 'time' => current_time( 'mysql' ) ), false );
	wp_safe_redirect( admin_url( 'index.php?lai_mig_k=1' ) );
	exit;
} );

/** Опубликованный перевод записи; 0 — нет. */
function lai_mig_20261231_tr( int $id, string $lang ): int {
	$t = (int) pll_get_post( $id, $lang );
	return ( $t && 'publish' === get_post_status( $t ) ) ? $t : 0;
}

/** Относительная ссылка (/blog-ru/…/, /услуга/) → адрес на нужном языке; нет перевода — запасная страница; иначе ссылка снимается (текст остаётся). */
function lai_mig_20261231_path_links( string $html, string $lang, int &$miss, array $fb ): string {
	return preg_replace_callback( '#<a href="(/[^"/][^"]*)"([^>]*)>(.*?)</a>#su', function ( $m ) use ( $lang, $fb, &$miss ) {
		$path = html_entity_decode( $m[1] );
		$pid  = url_to_postid( home_url( $path ) );
		if ( ! $pid ) {
			$p   = get_page_by_path( trim( $path, '/' ), OBJECT, array( 'page', 'service', 'licensing', 'industry', 'target', 'post' ) );
			$p   = $p ?: get_page_by_path( basename( trim( $path, '/' ) ), OBJECT, array( 'post', 'service', 'licensing', 'industry', 'target' ) );
			$pid = $p ? $p->ID : 0;
		}
		$t = $pid ? lai_mig_20261231_tr( $pid, $lang ) : 0;
		if ( ! $t ) {
			$slug = basename( untrailingslashit( $path ) );
			if ( ! empty( $fb[ $slug ] ) ) $t = lai_mig_20261231_tr( (int) $fb[ $slug ], $lang );
			$miss++;
		}
		return $t ? '<a href="' . esc_url( get_permalink( $t ) ) . '"' . $m[2] . '>' . $m[3] . '</a>' : $m[3];
	}, $html );
}

/** Русская статья: найти; если её нет (тестовый сайт) — создать из данных миграции. */
function lai_mig_20261231_ru( array $pp, array $d, array &$log ): int {
	$src = get_post( (int) $pp['source_id'] );
	if ( ! $src || $src->post_name !== $pp['source_slug'] || 'post' !== $src->post_type ) $src = get_page_by_path( $pp['source_slug'], OBJECT, 'post' );
	if ( $src && 'ru' === pll_get_post_language( $src->ID ) ) return (int) $src->ID;
	$c = (array) ( $pp['ru_create'] ?? array() );
	if ( ! $c ) return 0;
	$cat    = get_category_by_slug( (string) $c['category'] );
	$author = get_userdata( (int) $c['author'] ) ? (int) $c['author'] : get_current_user_id();
	$miss   = 0;
	$id     = wp_insert_post( wp_slash( array(
		'post_type' => 'post', 'post_status' => 'publish', 'post_title' => (string) $c['title'], 'post_name' => (string) $pp['source_slug'],
		'post_content' => lai_mig_20261231_path_links( (string) $c['content'], 'ru', $miss, (array) $d['post_fallback'] ),
		'post_author' => $author, 'post_date' => (string) $c['date'], 'post_date_gmt' => get_gmt_from_date( (string) $c['date'] ),
		'post_category' => $cat ? array( (int) $cat->term_id ) : array(),
	) ), true );
	if ( is_wp_error( $id ) ) { $log[] = 'RU create ERROR ' . $id->get_error_message(); return 0; }
	pll_set_post_language( $id, 'ru' );
	if ( $cat ) wp_set_post_categories( $id, array( (int) $cat->term_id ) );
	foreach ( (array) $c['meta'] as $k => $v ) {
		if ( 'rank_math_primary_category' === $k ) $v = $cat ? (int) $cat->term_id : 0;
		if ( '' !== (string) $v || 0 === strpos( $k, 'faqs' ) ) update_post_meta( $id, $k, wp_slash( maybe_unserialize( $v ) ) );
	}
	if ( ! empty( $c['thumb_url'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = media_sideload_image( (string) $c['thumb_url'], $id, (string) $c['thumb_title'], 'id' );
		if ( is_wp_error( $att ) ) $log[] = 'RU thumbnail download ERROR ' . $att->get_error_message();
		else set_post_thumbnail( $id, (int) $att );
	}
	$log[] = "RU article created #$id " . get_permalink( $id ) . ( $miss ? " ($miss links unlinked)" : '' );
	return (int) $id;
}

/** Лишние span font-weight:400 и style у li (вставка из Google Docs) в русском тексте. */
function lai_mig_20261231_clean_ru( int $pid ): string {
	$c     = (string) get_post_field( 'post_content', $pid, 'raw' );
	$open  = preg_match_all( '#<span\b#i', $c );
	$fw    = preg_match_all( '#<span style="font-weight:\s*400;?">#i', $c );
	if ( ! $open || $open !== $fw ) return "  RU #$pid: text already clean";
	$w = preg_replace( '#<span style="font-weight:\s*400;?">#i', '', $c );
	$w = str_ireplace( '</span>', '', $w );
	$w = preg_replace( '#<li style="font-weight:\s*400;?"(?: aria-level="\d+")?>#i', '<li>', $w );
	wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $w ) ) );
	return "  RU #$pid: removed $fw span tags";
}

/** WebP-обложка (≈1600 px, q80) с английским alt; переводы берут ту же обложку. */
function lai_mig_20261231_webp( int $pid, string $name, string $alt ): string {
	$old = (int) get_post_thumbnail_id( $pid );
	if ( ! $old ) return "  RU #$pid: no thumbnail";
	if ( 'image/webp' === get_post_mime_type( $old ) ) {
		update_post_meta( $old, '_wp_attachment_image_alt', $alt );
		return "  RU #$pid: thumbnail already WebP (#$old), alt set";
	}
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) { update_post_meta( $old, '_wp_attachment_image_alt', $alt ); return "  RU #$pid: server cannot write WebP, thumbnail kept, alt set"; }
	$file = get_attached_file( $old );
	if ( ! $file || ! file_exists( $file ) ) return "  RU #$pid: thumbnail file missing";
	$ed = wp_get_image_editor( $file );
	if ( is_wp_error( $ed ) ) return "  RU #$pid: editor error " . $ed->get_error_message();
	$size = $ed->get_size();
	if ( ( $size['width'] ?? 0 ) > 1600 ) $ed->resize( 1600, null, false );
	$ed->set_quality( 80 );
	$dir  = dirname( $file );
	$dest = $dir . '/' . wp_unique_filename( $dir, sanitize_file_name( $name ) . '.webp' );
	$res  = $ed->save( $dest, 'image/webp' );
	if ( is_wp_error( $res ) ) return "  RU #$pid: save error " . $res->get_error_message();
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$att = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit', 'post_parent' => $pid ), $res['path'], $pid, true );
	if ( is_wp_error( $att ) ) return "  RU #$pid: attachment error " . $att->get_error_message();
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $res['path'] ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att, '_lai_webp_of', $old );
	if ( function_exists( 'pll_set_post_language' ) && pll_is_translated_post_type( 'attachment' ) ) pll_set_post_language( $att, 'ru' );
	set_post_thumbnail( $pid, $att );
	return sprintf( '  RU #%d: thumbnail → WebP #%d %s (%d KB → %d KB)', $pid, $att, basename( $res['path'] ), filesize( $file ) / 1024, filesize( $res['path'] ) / 1024 );
}

/** Переводы: дата и автор оригинала, рубрика «Блог» языка, та же обложка, SEO-мета. */
function lai_mig_20261231_post( int $src_id, array $pp, array $d ): array {
	$src   = get_post( $src_id );
	$log   = array();
	$langs = pll_languages_list( array( 'fields' => 'slug' ) );
	$group = pll_get_post_translations( $src->ID );
	foreach ( $pp['langs'] as $lang => $tr ) {
		if ( ! in_array( $lang, $langs, true ) ) continue;
		$existing = (int) ( $group[ $lang ] ?? 0 );
		if ( $existing && (int) get_post_meta( $existing, '_lai_tr_source', true ) !== $src->ID && 'publish' === get_post_status( $existing ) ) { $log[] = "  $lang: skipped, published translation #$existing already exists"; continue; }
		$miss = 0;
		$cats = array();
		foreach ( wp_get_post_categories( $src->ID ) as $cid ) { $t = pll_get_term( $cid, $lang ); if ( $t ) $cats[] = (int) $t; }
		$arr = array(
			'post_type' => 'post', 'post_status' => $src->post_status, 'post_title' => (string) $tr['title'], 'post_name' => sanitize_title( (string) $tr['slug'] ),
			'post_content' => lai_mig_20261231_path_links( (string) $tr['content'], $lang, $miss, (array) $d['post_fallback'] ), 'post_excerpt' => (string) $tr['excerpt'],
			'post_author' => (int) $src->post_author, 'post_date' => $src->post_date, 'post_date_gmt' => $src->post_date_gmt,
			'comment_status' => $src->comment_status, 'ping_status' => $src->ping_status, 'post_category' => $cats,
		);
		if ( $existing ) $arr['ID'] = $existing;
		$id = wp_insert_post( wp_slash( $arr ), true );
		if ( is_wp_error( $id ) ) { $log[] = "  $lang: ERROR " . $id->get_error_message(); continue; }
		pll_set_post_language( $id, $lang );
		wp_set_post_categories( $id, $cats );
		$thumb = (int) get_post_thumbnail_id( $src->ID );
		if ( $thumb ) { $tt = (int) pll_get_post( $thumb, $lang ); set_post_thumbnail( $id, $tt ?: $thumb ); }
		foreach ( get_post_meta( $src->ID ) as $k => $vals ) {
			if ( 0 === strpos( $k, '_ez-toc-' ) || 'rank_math_primary_category' === $k ) {
				$v = maybe_unserialize( $vals[0] );
				if ( 'rank_math_primary_category' === $k ) $v = (int) pll_get_term( (int) $v, $lang );
				if ( $v ) update_post_meta( $id, $k, $v );
			}
		}
		update_post_meta( $id, '_lai_tr_source', $src->ID );
		foreach ( array( 'title' => 'rank_math_title', 'desc' => 'rank_math_description', 'kw' => 'rank_math_focus_keyword' ) as $k => $mk ) {
			if ( ! empty( $tr['rm'][ $k ] ) ) update_post_meta( $id, $mk, wp_slash( $tr['rm'][ $k ] ) );
		}
		$group[ $lang ] = $id;
		pll_save_post_translations( $group );
		clean_post_cache( $id );
		$log[] = '  ' . $lang . ': ' . ( $existing ? 'updated' : 'created' ) . " #$id " . get_permalink( $id ) . ( $miss ? " ($miss links → fallback/unlinked)" : '' );
	}
	return $log;
}

/** Ссылка на новую статью из близких статей на каждом языке: строка перед дисклеймером (если его нет — в конце). */
function lai_mig_20261231_incoming( int $new_ru, array $in ): array {
	$log = array();
	foreach ( (array) $in['sources'] as $key => $s ) {
		$ru = get_page_by_path( (string) $s['slug'], OBJECT, 'post' );
		if ( ! $ru || 'ru' !== pll_get_post_language( $ru->ID ) ) { $log[] = "  incoming: {$s['slug']} not found"; continue; }
		foreach ( pll_get_post_translations( $ru->ID ) as $lang => $pid ) {
			$tpl = (string) ( $in['text'][ $lang ] ?? '' );
			$to  = lai_mig_20261231_tr( $new_ru, $lang );
			if ( ! $tpl || ! $to || 'publish' !== get_post_status( $pid ) ) continue;
			$url = get_permalink( $to );
			$c   = (string) get_post_field( 'post_content', $pid, 'raw' );
			if ( false !== strpos( $c, $url ) ) { $log[] = "  incoming $lang #$pid: link already there"; continue; }
			$line   = str_replace( '{a}', '<a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $to ) ) . '</a>', $tpl );
			$before = (string) ( $s['before'][ $lang ] ?? '' );
			$pos    = '' !== $before ? strpos( $c, $before ) : false;
			if ( false !== $pos ) {
				$ins = 0 === strpos( $before, '<p' ) ? "<p>$line</p>\n" : "$line\n\n";
				$w   = substr( $c, 0, $pos ) . $ins . substr( $c, $pos );
				$where = 'before disclaimer';
			} else {
				$w     = rtrim( $c ) . "\n\n$line";
				$where = 'at the end';
			}
			wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $w ) ) );
			clean_post_cache( $pid );
			$log[] = "  incoming $lang #$pid " . get_permalink( $pid ) . " ($where)";
		}
	}
	return $log;
}

/** Русская версия: анонс и SEO-мета Rank Math, если они пустые. */
function lai_mig_20261231_ru_meta( int $pid, array $m ): string {
	$done = array();
	if ( ! empty( $m['excerpt'] ) && '' === trim( (string) get_post_field( 'post_excerpt', $pid, 'raw' ) ) ) { wp_update_post( wp_slash( array( 'ID' => $pid, 'post_excerpt' => (string) $m['excerpt'] ) ) ); $done[] = 'excerpt'; }
	foreach ( array( 'title' => 'rank_math_title', 'desc' => 'rank_math_description', 'kw' => 'rank_math_focus_keyword' ) as $k => $mk ) {
		if ( ! empty( $m['rm'][ $k ] ) && '' === (string) get_post_meta( $pid, $mk, true ) ) { update_post_meta( $pid, $mk, wp_slash( $m['rm'][ $k ] ) ); $done[] = $mk; }
	}
	return "  RU #$pid: " . ( $done ? 'set ' . implode( ', ', $done ) : 'SEO meta already filled, kept' );
}

/** Метки-темы блога (lai-data/blog-topics.json) на всех языковых версиях статьи. */
function lai_mig_20261231_tags( int $src, array $topics ): array {
	$log = array();
	if ( ! function_exists( 'lai_blog_data' ) ) return array( '  tags: lai-blog.php not loaded, skipped' );
	$bd = lai_blog_data();
	global $wpdb;
	foreach ( pll_get_post_translations( $src ) as $lang => $pid ) {
		$add = array();
		foreach ( $topics as $k ) {
			$slug = (string) ( $bd['slugs'][ $k ][ $lang ] ?? '' );
			// Без фильтра Polylang по языку админки (иначе на проде метки других языков не находятся).
			$tid  = $slug ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT t.term_id FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'post_tag' AND t.slug = %s LIMIT 1", $slug ) ) : 0;
			if ( $tid ) $add[] = $tid;
		}
		if ( $add ) wp_set_post_terms( $pid, $add, 'post_tag', true );
		clean_post_cache( $pid );
		$log[] = "  tags $lang #$pid: " . count( $add ) . '/' . count( $topics );
	}
	return $log;
}

/** Русский текст → финальная версия (если в нём ещё нет маркера финальной версии). Старый текст сохраняется в редакциях. */
function lai_mig_20261231_ru_content( int $pid, array $pp, array $d ): string {
	$c = (string) get_post_field( 'post_content', $pid, 'raw' );
	if ( empty( $pp['ru_content'] ) ) return "  RU #$pid: no final text in data";
	$miss = 0;
	$new  = lai_mig_20261231_path_links( (string) $pp['ru_content'], 'ru', $miss, (array) $d['post_fallback'] );
	if ( $new === $c ) return "  RU #$pid: text already final";
	if ( ! get_post_meta( $pid, '_lai_mig_20261231_old', true ) ) add_post_meta( $pid, '_lai_mig_20261231_old', wp_slash( $c ), true );
	wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $new ) ) );
	return "  RU #$pid: text replaced with final version (" . strlen( $c ) . ' → ' . strlen( $new ) . ' bytes' . ( $miss ? ", $miss links unlinked" : '' ) . ')';
}

function lai_mig_20261231_run(): array {
	$d = json_decode( (string) file_get_contents( __DIR__ . '/lai-data/migrate-20261231.json' ), true );
	if ( ! $d ) return array( 'data file missing' );
	$log = array();
	foreach ( (array) $d['posts'] as $key => $pp ) {
		$src = lai_mig_20261231_ru( $pp, $d, $log );
		if ( ! $src ) { $log[] = "SKIP post $key: RU article {$pp['source_slug']} not found"; continue; }
		$log[] = "== post $key: RU #$src " . get_permalink( $src );
		$log[] = lai_mig_20261231_ru_content( $src, $pp, $d );
		$log[] = lai_mig_20261231_webp( $src, (string) $pp['thumb_name'], (string) $pp['thumb_alt'] );
		clean_post_cache( $src );
		if ( ! empty( $pp['ru_meta'] ) ) $log[] = lai_mig_20261231_ru_meta( $src, (array) $pp['ru_meta'] );
		$log = array_merge( $log, lai_mig_20261231_post( $src, $pp, $d ) );
		$log = array_merge( $log, lai_mig_20261231_tags( $src, (array) ( $pp['topics'] ?? array() ) ) );
	}
	update_option( 'lai_il_salt', (string) microtime( true ), false );
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	return $log;
}
