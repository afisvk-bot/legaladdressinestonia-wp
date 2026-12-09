<?php
/**
 * Plugin Name: LAI — Meta (карточка автора с датами в статьях и услугах)
 * Description: Превью трёх вариантов строки «дата + автор» в статьях и на страницах услуг. Включается только параметром: ?lai_meta=1 (строка с фото автора), ?lai_meta=2 (метки-«пилюли»), ?lai_meta=3 (карточка автора с датами). Без параметра страница не меняется. Данные автора берутся из профиля (как в блоке «Об авторе»), даты — публикации и обновления, на языке страницы.
 * Version:     0.1.0
 */
defined( 'ABSPATH' ) || exit;

function lai_meta_variant(): int {
	if ( ! is_singular( array( 'post', 'service', 'licensing', 'industry', 'target' ) ) ) return 0;
	// По умолчанию — вариант 3 (карточка автора). ?lai_meta=0 — старая строка темы, ?lai_meta=1|2 — превью других вариантов.
	$v = isset( $_GET['lai_meta'] ) ? (int) $_GET['lai_meta'] : 3;
	return ( $v >= 1 && $v <= 3 ) ? $v : 0;
}

function lai_meta_labels(): array {
	$l = function_exists( 'lai_ab_lang' ) ? lai_ab_lang() : 'en';
	$t = array(
		'en' => array( 'pub' => 'Published', 'upd' => 'Updated', 'min' => 'min read', 'by' => 'Written by', 'read' => 'Reading time', 'ms' => 'min' ),
		'ru' => array( 'pub' => 'Опубликовано', 'upd' => 'Обновлено', 'min' => 'мин чтения', 'by' => 'Автор', 'read' => 'Время чтения', 'ms' => 'мин' ),
		'uk' => array( 'pub' => 'Опубліковано', 'upd' => 'Оновлено', 'min' => 'хв читання', 'by' => 'Автор', 'read' => 'Час читання', 'ms' => 'хв' ),
		'de' => array( 'pub' => 'Veröffentlicht', 'upd' => 'Aktualisiert', 'min' => 'Min. Lesezeit', 'by' => 'Geschrieben von', 'read' => 'Lesezeit', 'ms' => 'Min.' ),
		'es' => array( 'pub' => 'Publicado', 'upd' => 'Actualizado', 'min' => 'min de lectura', 'by' => 'Autor', 'read' => 'Lectura', 'ms' => 'min' ),
		'fr' => array( 'pub' => 'Publié', 'upd' => 'Mis à jour', 'min' => 'min de lecture', 'by' => 'Auteur', 'read' => 'Lecture', 'ms' => 'min' ),
		'pt' => array( 'pub' => 'Publicado', 'upd' => 'Atualizado', 'min' => 'min de leitura', 'by' => 'Autor', 'read' => 'Leitura', 'ms' => 'min' ),
		'tr' => array( 'pub' => 'Yayınlandı', 'upd' => 'Güncellendi', 'min' => 'dk okuma', 'by' => 'Yazar', 'read' => 'Okuma süresi', 'ms' => 'dk' ),
		'zh' => array( 'pub' => '发布于', 'upd' => '更新于', 'min' => '分钟阅读', 'by' => '作者', 'read' => '阅读时间', 'ms' => '分钟' ),
	);
	return $t[ $l ] ?? $t['en'];
}

add_action( 'wp_head', function () {
	if ( ! lai_meta_variant() ) return;
	echo "<style id=\"lai-meta\">\n" . lai_meta_css() . "\n</style>\n";
}, 103 );

add_action( 'wp_footer', function () {
	$v = lai_meta_variant();
	if ( ! $v ) return;
	$id  = get_queried_object_id();
	$uid = (int) get_post_field( 'post_author', $id );
	$p   = ( $uid && function_exists( 'lai_author_profile' ) ) ? lai_author_profile( $uid ) : array( 'name' => '', 'job' => '', 'image' => '', 'url' => '' );
	$pub = (int) get_post_time( 'U', true, $id );
	$mod = (int) get_post_modified_time( 'U', true, $id );
	$lang = function_exists( 'lai_ab_lang' ) ? lai_ab_lang() : 'en';
	$fmts = array( 'en' => 'M j, Y', 'de' => 'j. M Y', 'zh' => 'Y年n月j日' );
	$fmt  = $fmts[ $lang ] ?? 'j M Y'; // ru/uk/es/fr/pt/tr: 23 ноя 2026
	$lc   = in_array( $lang, array( 'ru', 'uk', 'es', 'fr', 'pt', 'tr' ), true ) ? fn( $x ) => mb_strtolower( $x ) : fn( $x ) => $x; // 23 ноя 2026
	$d = array(
		'v'      => $v,
		'name'   => $p['name'],
		'job'    => $p['job'],
		'image'  => $p['image'],
		'url'    => $p['url'],
		'pub'    => gmdate( 'c', $pub ),
		'pubF'   => $lc( wp_date( $fmt, $pub ) ),
		'mod'    => ( $mod - $pub >= DAY_IN_SECONDS ) ? gmdate( 'c', $mod ) : '',
		'modF'   => ( $mod - $pub >= DAY_IN_SECONDS ) ? $lc( wp_date( $fmt, $mod ) ) : '',
		't'      => lai_meta_labels(),
	);
	echo '<script id="lai-meta-js">window.LAI_META=' . wp_json_encode( $d ) . ";\n" . lai_meta_js() . "\n</script>\n";
}, 98 );

function lai_meta_css(): string {
	return <<<'CSS'
:root{--lm-ink:#10192d;--lm-green:#31d44b;--lm-green-d:#15802a;--lm-muted:#6b7385;--lm-line:#eceef2}
.data.lm-on{display:block!important;padding:0!important}
.data.lm-on>.date,.data.lm-on>.author{display:none!important}
.lm{font-size:14px;line-height:20px;font-weight:400;color:var(--lm-ink)}
.lm a{text-decoration:none!important;color:inherit!important;background:none!important}
.lm a:before,.lm a:after{content:none!important;display:none!important}
.lm-ava{flex:0 0 auto;border-radius:50%;object-fit:cover;object-position:center top;display:block;background:#eef0f3}
.lm-name{font-weight:600;color:var(--lm-ink)!important}
.lm-name:hover{color:var(--lm-green-d)!important}
.lm-job{font-size:13px;line-height:18px;font-weight:400;color:var(--lm-muted)}
.lm-ico{flex:0 0 auto;color:var(--lm-green-d)}
.lm-dot{width:3px;height:3px;border-radius:50%;background:#c3c7cf;flex:0 0 auto}

/* 1 — строка: фото, имя, должность | даты и время чтения */
.lm1{display:flex;align-items:center;justify-content:space-between;gap:16px 24px;flex-wrap:wrap;padding:16px 0;border-top:1px solid var(--lm-line);border-bottom:1px solid var(--lm-line)}
.lm1__who{display:flex;align-items:center;gap:12px;min-width:0}
.lm1__who .lm-ava{width:44px;height:44px}
.lm1__who>div{min-width:0}
.lm1__name{display:block;font-size:15px;line-height:21px}
.lm1__when{display:flex;align-items:center;gap:10px;flex-wrap:wrap;color:var(--lm-muted);font-size:13px;line-height:18px}
.lm1__when b{font-weight:500;color:var(--lm-ink)}
@media (max-width:575.98px){.lm1{gap:12px}.lm1__when{width:100%;padding-left:56px}}

/* 2 — метки-«пилюли» */
.lm2{display:flex;flex-wrap:wrap;gap:8px}
.lm2__pill{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 14px;border:1px solid var(--lm-line);border-radius:999px;background:#fff;font-size:13px;line-height:18px;color:var(--lm-ink);white-space:nowrap}
.lm2__pill--who{padding-left:4px}
.lm2__pill--who .lm-ava{width:28px;height:28px}
.lm2__pill--upd{background:#f1fbf3;border-color:#cdeed3}
.lm2__pill span{color:var(--lm-muted)}
a.lm2__pill:hover{border-color:var(--lm-green)}
@media (max-width:575.98px){.lm2{gap:6px}.lm2__pill{height:32px;padding:0 11px;gap:6px;font-size:12.5px}.lm2__pill--who{padding-left:3px}.lm2__pill--who .lm-ava{width:24px;height:24px}.lm1__when{gap:6px;font-size:12.5px}}

/* 3 — карточка автора с датами */
.lm3{display:grid;grid-template-columns:1fr auto;gap:16px 32px;align-items:center;padding:18px 22px;border-radius:18px;background:#f8f9fb;border:1px solid var(--lm-line)}
.lm3__who{display:flex;align-items:center;gap:14px;min-width:0}
.lm3__who .lm-ava{width:56px;height:56px;box-shadow:0 0 0 3px #fff,0 0 0 4px var(--lm-line)}
.lm3__lbl{display:block;font-size:12px;line-height:16px;color:var(--lm-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px}
.lm3__name{display:block;font-size:16px;line-height:22px}
.lm3__facts{display:flex;gap:24px}
.lm3__facts div{min-width:0}
.lm3__facts b{display:block;font-size:14px;line-height:20px;font-weight:500;white-space:nowrap}
@media (max-width:767.98px){.lm3{grid-template-columns:1fr;gap:14px;padding:16px}.lm3__who .lm-ava{width:52px;height:52px}.lm3__facts{gap:20px;flex-wrap:wrap;padding-top:12px;border-top:1px solid var(--lm-line)}}
CSS;
}

function lai_meta_js(): string {
	return <<<'JS'
(function(){
var D=window.LAI_META, box=document.querySelector('.content-page .data');
if(!D||!box) return;
var T=D.t, esc=function(s){var e=document.createElement('i');e.textContent=s||'';return e.innerHTML};
var area=document.querySelector('.article-content')||document.querySelector('.content-page.single-page')||document.body;
var words=(area.innerText||'').split(/\s+/).length, mins=/^zh/.test(document.documentElement.lang||'')?Math.max(1,Math.round((area.innerText||'').replace(/\s+/g,'').length/450)):Math.max(1,Math.round(words/200));
var ava=function(sz){return D.image?'<img class="lm-ava" src="'+esc(D.image)+'" width="'+sz+'" height="'+sz+'" alt="'+esc(D.name)+'" loading="lazy" decoding="async">':''};
var name='<a class="lm-name" href="'+esc(D.url)+'" rel="author">'+esc(D.name)+'</a>';
var cal='<svg class="lm-ico" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><rect x="2" y="3" width="12" height="11" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M2 6.5h12M5.5 1.8v2.6M10.5 1.8v2.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
var upd='<svg class="lm-ico" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M13.5 8a5.5 5.5 0 1 1-1.6-3.9M13.5 2.5v3h-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
var clk='<svg class="lm-ico" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 4.8V8l2.2 1.4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
var tPub='<time datetime="'+esc(D.pub)+'">'+esc(D.pubF)+'</time>', tMod=D.mod?'<time datetime="'+esc(D.mod)+'">'+esc(D.modF)+'</time>':'';
var h='';
if(D.v===1){
 h='<div class="lm lm1"><div class="lm1__who">'+ava(44)+'<div>'+name.replace('lm-name','lm-name lm1__name')+(D.job?'<div class="lm-job">'+esc(D.job)+'</div>':'')+'</div></div>'+
   '<div class="lm1__when">'+(tMod?upd+'<span>'+esc(T.upd)+' <b>'+tMod+'</b></span><i class="lm-dot"></i>':cal+'<span>'+esc(T.pub)+' <b>'+tPub+'</b></span><i class="lm-dot"></i>')+'<span>'+mins+' '+esc(T.min)+'</span></div></div>';
}
if(D.v===2){
 h='<div class="lm lm2"><a class="lm2__pill lm2__pill--who" href="'+esc(D.url)+'" rel="author">'+ava(28)+'<strong class="lm-name" style="font-weight:600">'+esc(D.name)+'</strong></a>'+
   '<span class="lm2__pill">'+cal+tPub+'</span>'+(tMod?'<span class="lm2__pill lm2__pill--upd">'+upd+'<span>'+esc(T.upd)+'</span> '+tMod+'</span>':'')+
   '<span class="lm2__pill">'+clk+mins+' '+esc(T.min)+'</span></div>';
}
if(D.v===3){
 h='<div class="lm lm3"><div class="lm3__who">'+ava(56)+'<div><span class="lm3__lbl">'+esc(T.by)+'</span>'+name.replace('lm-name','lm-name lm3__name')+'</div></div>'+
   '<div class="lm3__facts"><div><span class="lm3__lbl">'+esc(T.pub)+'</span><b>'+tPub+'</b></div>'+(tMod?'<div><span class="lm3__lbl">'+esc(T.upd)+'</span><b>'+tMod+'</b></div>':'')+'<div><span class="lm3__lbl">'+esc(T.read)+'</span><b>'+mins+' '+esc(T.ms||T.min)+'</b></div></div></div>';
}
box.insertAdjacentHTML('beforeend',h);box.classList.add('lm-on');
})();
JS;
}
