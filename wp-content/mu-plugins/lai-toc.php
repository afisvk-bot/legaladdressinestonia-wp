<?php
/**
 * Plugin Name: LAI — TOC (оглавление статей: карточка + липкое боковое)
 * Description: Превью трёх вариантов оглавления статей блога. Включается только параметром в адресе: ?lai_toc=1 (открытая карточка), ?lai_toc=2 (карточка + липкое боковое оглавление), ?lai_toc=3 (карточка + липкая полоса сверху), ?lai_toc=4 (липкие вкладки-чипы), ?lai_toc=5 (шкала с точками справа + круглая кнопка прогресса), ?lai_toc=6 (карточки разделов с описанием + кнопка «к оглавлению»). Без параметра страница не меняется. Пункты берутся из оглавления Easy TOC, поэтому совпадают с ним на всех языках.
 * Version:     0.1.0
 */
defined( 'ABSPATH' ) || exit;

function lai_toc_variant(): int {
	if ( ! is_singular( array( 'post', 'service', 'licensing', 'industry', 'target' ) ) ) return 0;
	// По умолчанию — вариант 2 (карточка + липкое боковое оглавление). ?lai_toc=0 — старое оглавление Easy TOC, ?lai_toc=1…6 — превью других вариантов.
	$v = isset( $_GET['lai_toc'] ) ? (int) $_GET['lai_toc'] : 8;
	return ( $v >= 1 && $v <= 9 ) ? $v : 0;
}

add_action( 'wp_head', function () {
	if ( ! lai_toc_variant() ) return;
	echo "<style id=\"lai-toc\">\n" . lai_toc_css() . "\n</style>\n";
}, 102 );

add_action( 'wp_footer', function () {
	$v = lai_toc_variant();
	if ( ! $v ) return;
	echo '<script id="lai-toc-js">window.LAI_TOC=' . (int) $v . ";\n" . lai_toc_js() . "\n</script>\n";
}, 99 );

function lai_toc_css(): string {
	return <<<'CSS'
:root{--lt-ink:#10192d;--lt-green:#31d44b;--lt-green-d:#15802a;--lt-muted:#6b7385;--lt-line:#eceef2;--lt-soft:#f4fbf5}
html{scroll-behavior:smooth}
.lt-target{scroll-margin-top:90px}
#ez-toc-container.lt-hidden,.i10v-toc.lt-hidden{display:none!important}

/* ── Карточка (все варианты): открыта сразу, нумерация, 2 колонки на компьютере ── */
.lt-card{background:#fff;border:1px solid var(--lt-line);border-radius:24px;box-shadow:0 10px 40px rgba(16,25,45,.06);padding:28px 32px 24px;margin:8px 0 40px}
.lt-card__head{display:flex;align-items:baseline;justify-content:space-between;gap:16px;margin-bottom:16px}
.lt-card__title{font-size:20px;line-height:28px;font-weight:600;color:var(--lt-ink)}
.lt-card__meta{font-size:13px;line-height:20px;color:var(--lt-muted);white-space:nowrap}
.lt-list{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;column-gap:32px;row-gap:2px}
.lt-list li{break-inside:avoid;padding:0!important;margin:0!important}
.lt-list li:before{content:none!important;display:none!important}
.lt-list a{display:flex;gap:12px;padding:9px 10px;margin:0 -10px;border-radius:12px;color:var(--lt-ink)!important;text-decoration:none!important;font-size:15px!important;line-height:22px;font-weight:400;background:none;transition:background-color .15s,color .15s}
.lt-list a:hover{background:var(--lt-soft);color:var(--lt-green-d)!important}
.lt-num{flex:0 0 auto;min-width:22px;font-size:13px;line-height:22px;font-weight:600;color:var(--lt-green-d);font-variant-numeric:tabular-nums}
.lt-list a.is-active{background:var(--lt-soft);color:var(--lt-green-d)!important;font-weight:500}
.lt-list a.is-done .lt-num{color:var(--lt-muted)}
.lt-card.is-collapsed .lt-list li:nth-child(n+7){display:none}
.lt-more{margin-top:12px;border:0;background:none;padding:6px 0;font:inherit;font-size:14px;font-weight:600;color:var(--lt-green-d);cursor:pointer;display:inline-flex;align-items:center;gap:6px}
.lt-more:hover{text-decoration:underline;text-underline-offset:4px}
.lt-more svg{transition:transform .2s}
.lt-card:not(.is-collapsed) .lt-more svg{transform:rotate(180deg)}
@media (max-width:767.98px){
 .lt-card{padding:22px 20px 18px;border-radius:20px}
 .lt-list{grid-template-columns:1fr}
 .lt-card__head{flex-direction:column;gap:2px}
 .lt-card.is-folded{padding-bottom:22px}
 .lt-card.is-folded .lt-list,.lt-card.is-folded .lt-more{display:none!important}
 .lt-card.is-folded .lt-card__head{margin-bottom:0}
 .lt-card.lt-foldable .lt-card__head{position:relative;cursor:pointer;padding-right:36px;-webkit-tap-highlight-color:transparent}
 .lt-card.lt-foldable .lt-card__head:after{content:"";position:absolute;right:4px;top:8px;width:9px;height:9px;border-right:2px solid var(--lt-ink);border-bottom:2px solid var(--lt-ink);transform:rotate(45deg);transition:transform .2s}
 .lt-card.lt-foldable:not(.is-folded) .lt-card__head:after{transform:rotate(-135deg);top:12px}
 .lt-card.is-collapsed .lt-list li:nth-child(n+6){display:none}
}

/* ── Вариант 2: липкое боковое оглавление (широкий экран) + кнопка с выезжающей панелью (узкий) ── */
.lt-side{position:fixed;top:110px;width:250px;max-height:calc(100vh - 140px);overflow:auto;opacity:0;visibility:hidden;transform:translateY(8px);transition:opacity .2s,transform .2s,visibility .2s;z-index:50;padding-right:4px}
.lt-side.is-on{opacity:1;visibility:visible;transform:none}
.lt-side__title{font-size:13px;line-height:20px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--lt-muted);margin:0 0 10px 14px}
.lt-side .lt-list{grid-template-columns:1fr;row-gap:0;border-left:2px solid var(--lt-line)}
.lt-side .lt-list a{margin:0 0 0 -2px;padding:7px 10px 7px 14px;border-radius:0 10px 10px 0;border-left:2px solid transparent;font-size:14px!important;line-height:20px}
.lt-side .lt-list a.is-active{border-left-color:var(--lt-green);background:var(--lt-soft)}
.lt-side .lt-num{display:none}
.lt-side__bar{height:3px;background:var(--lt-line);border-radius:3px;margin:14px 0 0 14px;overflow:hidden}
.lt-side__bar i{display:block;height:100%;width:0;background:var(--lt-green);transition:width .1s linear}
.lt-fab{position:fixed;left:16px;bottom:18px;transform:translateY(20px);opacity:0;visibility:hidden;z-index:60;display:flex;align-items:center;gap:10px;max-width:calc(100vw - 120px);border:0;border-radius:999px;background:var(--lt-ink);color:#fff;padding:12px 18px;font:inherit;font-size:14px;line-height:20px;font-weight:500;box-shadow:0 10px 30px rgba(16,25,45,.25);cursor:pointer;transition:opacity .2s,transform .2s,visibility .2s}
.lt-fab.is-on{opacity:1;visibility:visible;transform:none}
.lt-fab.is-on.is-away,.lt-ring.is-on.is-away,.lt-back.is-on.is-away{opacity:0;visibility:hidden;transform:translateY(24px)}
.lt-fab__cur{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;color:#cfd3db}
.lt-fab__cnt{color:var(--lt-green);font-variant-numeric:tabular-nums}
.lt-sheet{position:fixed;inset:0;z-index:2147483647;display:none}
.lt-sheet.is-open{display:block}
.lt-sheet__bg{position:absolute;inset:0;background:rgba(16,25,45,.45)}
.lt-sheet__panel{position:absolute;left:0;right:0;bottom:0;max-height:75vh;overflow:auto;background:#fff;border-radius:24px 24px 0 0;padding:12px 20px 28px;animation:ltUp .22s ease-out}
.lt-sheet__grip{width:40px;height:4px;border-radius:4px;background:#d9dce2;margin:0 auto 14px}
.lt-sheet .lt-list{grid-template-columns:1fr}
@keyframes ltUp{from{transform:translateY(40px);opacity:.4}to{transform:none;opacity:1}}

/* ── Вариант 3: липкая полоса сверху с текущим разделом и прогрессом ── */
.lt-top{position:fixed;left:0;right:0;top:0;z-index:90;background:#fff;box-shadow:0 4px 20px rgba(16,25,45,.08);transform:translateY(-100%);transition:transform .22s}
body.admin-bar .lt-top{top:32px}
.lt-top.is-on{transform:none}
.lt-top__row{max-width:900px;margin:0 auto;padding:0 20px;height:58px;display:flex;align-items:center;gap:14px}
.lt-top__btn{flex:1 1 auto;min-width:0;display:flex;align-items:center;gap:12px;border:0;background:none;font:inherit;color:var(--lt-ink);cursor:pointer;padding:0;text-align:left}
.lt-top__lbl{flex:0 0 auto;font-size:12px;line-height:18px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--lt-muted)}
.lt-top__cur{flex:1 1 auto;min-width:0;font-size:15px;line-height:22px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lt-top__cnt{flex:0 0 auto;font-size:13px;color:var(--lt-green-d);font-weight:600;font-variant-numeric:tabular-nums}
.lt-top__chev{flex:0 0 auto;transition:transform .2s}
.lt-top.is-open .lt-top__chev{transform:rotate(180deg)}
.lt-top__bar{height:3px;background:var(--lt-line)}
.lt-top__bar i{display:block;height:100%;width:0;background:var(--lt-green);transition:width .1s linear}
.lt-top__drop{display:none;max-width:900px;margin:0 auto;padding:8px 20px 20px;max-height:65vh;overflow:auto}
.lt-top.is-open .lt-top__drop{display:block}
.lt-top__drop .lt-list{grid-template-columns:1fr}
@media (max-width:782px){body.admin-bar .lt-top{top:46px}}
@media (max-width:767.98px){.lt-top__lbl{display:none}.lt-top__row{height:54px}}

/* ── Вариант 4: липкие вкладки-чипы ── */
.lt-chips{position:fixed;left:0;right:0;top:0;z-index:90;background:#fff;box-shadow:0 4px 20px rgba(16,25,45,.08);transform:translateY(-100%);transition:transform .22s}
body.admin-bar .lt-chips{top:32px}
.lt-chips.is-on{transform:none}
.lt-chips__row{max-width:1224px;margin:0 auto;display:flex;gap:8px;overflow-x:auto;padding:10px 20px;scrollbar-width:none;scroll-behavior:smooth;-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 20px,#000 calc(100% - 28px),transparent)}
.lt-chips__row::-webkit-scrollbar{display:none}
.lt-chip{flex:0 0 auto;max-width:260px;display:flex;align-items:center;gap:8px;padding:7px 14px;border:1px solid var(--lt-line);border-radius:999px;background:#fff;color:var(--lt-ink)!important;text-decoration:none!important;font-size:14px;line-height:20px;white-space:nowrap;transition:background-color .15s,border-color .15s,color .15s}
.lt-chip span:last-child{overflow:hidden;text-overflow:ellipsis}
.lt-chip .lt-num{min-width:0;font-size:12px;line-height:20px}
.lt-chip:hover{border-color:var(--lt-green)}
.lt-chip.is-active{background:var(--lt-soft);border-color:var(--lt-green);color:var(--lt-green-d)!important;font-weight:500}
.lt-chips__bar{height:3px;background:var(--lt-line)}
.lt-chips__bar i{display:block;height:100%;width:0;background:var(--lt-green);transition:width .1s linear}
@media (max-width:782px){body.admin-bar .lt-chips{top:46px}}
@media (max-width:767.98px){.lt-chip{max-width:200px;font-size:13px;padding:6px 12px}}

/* ── Вариант 5: шкала с точками справа (компьютер) + круглая кнопка прогресса (телефон) ── */
.lt-rail{position:fixed;top:50%;transform:translateY(-50%);z-index:50;display:flex;flex-direction:column;align-items:flex-end;opacity:0;visibility:hidden;transition:opacity .2s,visibility .2s}
.lt-rail.is-on{opacity:1;visibility:visible}
.lt-rail:before{content:"";position:absolute;right:6px;top:8px;bottom:8px;width:2px;background:var(--lt-line);border-radius:2px}
.lt-rail a{position:relative;display:flex;align-items:center;justify-content:flex-end;gap:12px;padding:7px 0;text-decoration:none!important;color:var(--lt-muted)!important}
.lt-rail a .lt-dot{position:relative;z-index:1;width:14px;height:14px;border-radius:50%;background:#fff;border:2px solid #cfd3db;transition:all .15s}
.lt-rail a.is-done .lt-dot{border-color:var(--lt-green);background:var(--lt-green);transform:scale(.7)}
.lt-rail a.is-active .lt-dot{border-color:var(--lt-green);background:#fff;box-shadow:0 0 0 4px rgba(49,212,75,.2)}
.lt-rail a .lt-tip{font-size:13px;line-height:18px;white-space:nowrap;max-width:240px;overflow:hidden;text-overflow:ellipsis;background:#fff;border:1px solid var(--lt-line);border-radius:10px;padding:5px 10px;box-shadow:0 6px 20px rgba(16,25,45,.08);opacity:0;transform:translateX(6px);transition:opacity .15s,transform .15s;pointer-events:none}
.lt-rail a.is-active .lt-tip{opacity:1;transform:none;color:var(--lt-green-d)}
.lt-rail:hover a .lt-tip{opacity:1;transform:none}
.lt-rail a:hover .lt-tip{color:var(--lt-ink)}
.lt-ring{position:fixed;left:16px;bottom:18px;z-index:60;width:56px;height:56px;border:0;border-radius:50%;background:#fff;box-shadow:0 8px 24px rgba(16,25,45,.18);display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;visibility:hidden;transform:translateY(20px);transition:opacity .2s,transform .2s,visibility .2s;padding:0}
.lt-ring.is-on{opacity:1;visibility:visible;transform:none}
.lt-ring svg{position:absolute;inset:0}
.lt-ring__txt{position:relative;font-size:12px;line-height:14px;font-weight:600;color:var(--lt-ink);font-variant-numeric:tabular-nums}

/* ── Вариант 6: карточки разделов с описанием + кнопка «к оглавлению» ── */
.lt-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;list-style:none;margin:0;padding:0}
.lt-grid li{padding:0!important;margin:0!important}
.lt-grid li:before{content:none!important;display:none!important}
.lt-grid a{display:block;height:100%;margin:0!important;padding:16px 18px;border:1px solid var(--lt-line);border-radius:16px;background:#fff;text-decoration:none!important;color:var(--lt-ink)!important;transition:border-color .15s,box-shadow .15s,transform .15s}
.lt-grid a:hover{border-color:var(--lt-green);box-shadow:0 8px 24px rgba(16,25,45,.08);transform:translateY(-2px)}
.lt-grid .lt-num{display:inline-block;font-size:12px;margin-bottom:4px}
.lt-grid b{display:block;font-size:15px;line-height:21px;font-weight:600;margin-bottom:4px}
.lt-grid small{display:block;font-size:13px;line-height:19px;color:var(--lt-muted)}
.lt-card--grid{background:#f8f9fb;box-shadow:none}
.lt-card--grid.is-collapsed .lt-grid li:nth-child(n+5){display:none}
.lt-back{position:fixed;left:16px;bottom:18px;z-index:60;display:flex;align-items:center;gap:8px;border:0;border-radius:999px;background:#fff;color:var(--lt-ink);padding:11px 16px;font:inherit;font-size:14px;line-height:20px;font-weight:500;box-shadow:0 8px 24px rgba(16,25,45,.18);cursor:pointer;opacity:0;visibility:hidden;transform:translateY(20px);transition:opacity .2s,transform .2s,visibility .2s}
.lt-back.is-on{opacity:1;visibility:visible;transform:none}
.lt-back svg{color:var(--lt-green-d)}
@media (max-width:767.98px){.lt-grid{grid-template-columns:1fr}.lt-grid a{padding:14px 16px}}
/* телефон: плавающие кнопки над виджетом чата, прячутся при прокрутке вниз */
@media (max-width:767.98px){.lt-fab,.lt-ring,.lt-back{bottom:92px}}

/* ── Вариант 7: полоски у края экрана, при наведении — список; 8: кнопка внизу слева и на ПК; 9: боковой список, у широких блоков сворачивается в полоски ── */
.lt-rail2{position:fixed;left:18px;top:50%;transform:translateY(-50%);z-index:55;opacity:0;visibility:hidden;transition:opacity .2s,visibility .2s}
.lt-rail2.is-on{opacity:1;visibility:visible}
.lt-rail2__dashes{display:flex;flex-direction:column;gap:10px;padding:14px 11px;border-radius:14px;background:rgba(255,255,255,.94);box-shadow:0 4px 18px rgba(16,25,45,.10)}
.lt-dash{display:block;width:14px;height:3px;border-radius:2px;background:#d5d9e0;transition:width .2s,background-color .2s}
.lt-dash.is-done{background:#9aa1ad}.lt-dash.is-active{width:22px;background:var(--lt-green)}
.lt-rail2 .lt-rail2__pop{position:absolute;left:0;top:50%;width:300px;max-height:72vh;overflow:auto;background:#fff;border-radius:16px;box-shadow:0 14px 44px rgba(16,25,45,.18);padding:16px 14px 16px 8px;opacity:0;visibility:hidden;transform:translate(-6px,-50%);transition:opacity .18s,transform .18s,visibility .18s}
.lt-rail2:hover .lt-rail2__pop,.lt-rail2:focus-within .lt-rail2__pop{opacity:1;visibility:visible;transform:translate(0,-50%)}
.lt-rail2 .lt-rail2__pop .lt-side__bar{display:none}
@media (min-width:768px){
 .lt-sheet--pop .lt-sheet__bg{background:transparent!important}
 .lt-sheet--pop .lt-sheet__panel{left:16px!important;right:auto!important;bottom:76px!important;width:360px!important;max-height:65vh!important;border-radius:18px!important;box-shadow:0 14px 44px rgba(16,25,45,.18)!important}
 .lt-sheet--pop .lt-sheet__grip{display:none}
}

/* ── Вариант 8 в стиле сайта: зелёная кнопка «Оглавление» (как кнопки сайта) + кнопка «наверх» ── */
.lt-dock{position:fixed;left:16px;bottom:18px;z-index:60;display:flex;align-items:center;gap:10px;pointer-events:none}
.lt-dock>*{pointer-events:auto}
.lt-dock .lt-fab{position:relative!important;left:auto!important;bottom:auto!important}
.lt-fab.lt-fab--site{height:48px;box-sizing:border-box;padding:0 20px 0 16px;gap:10px;border:2px solid var(--lt-green);border-radius:12px;background:var(--lt-green);color:#fff;font-family:Poppins,sans-serif;font-size:14px;line-height:20px;font-weight:600;letter-spacing:.6px;text-transform:uppercase;box-shadow:0 8px 22px rgba(49,212,75,.32)}
.lt-fab.lt-fab--site:hover{background:#2bc645;border-color:#2bc645}
.lt-fab--site .lt-fab__lbl{white-space:nowrap}
.lt-up{width:48px;height:48px;box-sizing:border-box;border:2px solid var(--lt-green);border-radius:12px;background:var(--lt-green);color:#fff;display:flex;align-items:center;justify-content:center;padding:0;cursor:pointer;box-shadow:0 8px 22px rgba(49,212,75,.32);opacity:0;visibility:hidden;transform:translateY(12px);transition:opacity .2s,transform .2s,visibility .2s,background-color .15s}
.lt-up.is-on{opacity:1;visibility:visible;transform:none}
.lt-up:hover{background:#2bc645;border-color:#2bc645}
@media (max-width:767.98px){.lt-dock{bottom:112px}}
.lt-sheet--pop .lt-sheet__panel{padding:22px 18px 14px 22px}
.lt-pop__title{font-size:20px!important;line-height:28px!important;font-weight:600!important;color:var(--lt-ink);margin:0 44px 10px 0!important}
.lt-pop__x{position:absolute;top:18px;right:16px;width:34px;height:34px;border:0;border-radius:50%;background:#f2f4f7;color:var(--lt-ink);display:flex;align-items:center;justify-content:center;cursor:pointer;padding:0}
.lt-pop__x:hover{background:var(--lt-soft);color:var(--lt-green-d)}
.lt-sheet__panel{position:absolute}
.lt-pop__bar{height:4px;background:var(--lt-line);border-radius:4px;margin:0 0 12px;overflow:hidden}
.lt-pop__bar i{display:block;height:100%;width:0;background:var(--lt-green);transition:width .1s linear}
.lt-sheet--pop .lt-list{grid-template-columns:1fr}
.lt-sheet--pop .lt-list a.is-done{color:var(--lt-muted)!important}
@media (min-width:768px){.lt-sheet--pop .lt-sheet__panel{bottom:82px!important;width:380px!important;border-radius:24px!important;border:1px solid var(--lt-line);animation:ltPop .18s ease-out!important}}
@keyframes ltPop{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
html.lt-open #LeadboosterContainer{visibility:hidden!important}
.lt-dock--tight .lt-fab.lt-fab--site{font-size:12px;letter-spacing:.3px;padding:0 12px;gap:8px}.lt-dock--tight{gap:8px}.lt-dock--tight .lt-up{width:44px}
CSS;
}

function lai_toc_js(): string {
	return <<<'JS'
(function(){
var V=window.LAI_TOC, ez=document.getElementById('ez-toc-container')||document.querySelector('.content-page details.i10v-toc'), svc=!ez;
var dataBox=document.querySelector('.content-page .data');var blk=[],lastH=0,scanBlk=function(){};
if(svc&&!dataBox) return;
var lang=(document.documentElement.lang||'en').slice(0,2);
var T={
 en:{all:'Show all',less:'Show less',sec:'sections',min:'min read',cur:'Contents',inart:'In this article',back:'Contents'},
 ru:{all:'Показать все',less:'Свернуть',sec:'разделов',min:'мин чтения',cur:'Содержание',inart:'Что в статье',back:'К оглавлению'},
 uk:{all:'Показати всі',less:'Згорнути',sec:'розділів',min:'хв читання',cur:'Зміст',inart:'Що в статті',back:'До змісту'},
 de:{all:'Alle anzeigen',less:'Weniger',sec:'Abschnitte',min:'Min. Lesezeit',cur:'Inhalt',inart:'In diesem Artikel',back:'Zum Inhalt'},
 es:{all:'Ver todo',less:'Ver menos',sec:'secciones',min:'min de lectura',cur:'Contenido',inart:'En este artículo',back:'Al índice'},
 fr:{all:'Tout afficher',less:'Réduire',sec:'sections',min:'min de lecture',cur:'Sommaire',inart:'Dans cet article',back:'Au sommaire'},
 pt:{all:'Ver tudo',less:'Ver menos',sec:'secções',min:'min de leitura',cur:'Índice',inart:'Neste artigo',back:'Ao índice'},
 tr:{all:'Tümünü göster',less:'Daralt',sec:'bölüm',min:'dk okuma',cur:'İçindekiler',inart:'Bu makalede',back:'İçindekiler'},
 zh:{all:'显示全部',less:'收起',sec:'个部分',min:'分钟阅读',cur:'目录',inart:'本文内容',back:'返回目录'}
}[lang]||null; if(!T) T={all:'Show all',less:'Show less',sec:'sections',min:'min read',cur:'Contents',inart:'In this article',back:'Contents'};
var titleEl=ez&&ez.querySelector('.ez-toc-title,.i10v-toc__summary'), title=(titleEl&&titleEl.textContent.trim())||T.cur;
var slug=function(t){return t.toLowerCase().replace(/[^\p{L}\p{N}]+/gu,'-').replace(/^-|-$/g,'').slice(0,60)||'s'};
var items=svc?[].slice.call(document.querySelectorAll('.content-page.single-page h2')).filter(function(h){
 if(h.closest('header,footer,nav,.head-title')) return false;
 if(h.closest('.blog,.article-card')) return false;
 return h.textContent.trim().length>2;
}).sort(function(a,b){return a.getBoundingClientRect().top-b.getBoundingClientRect().top}).map(function(h,i){
 if(!h.id) h.id=slug(h.textContent)+'-'+i; h.classList.add('lt-target'); return {id:h.id,text:h.textContent.trim().replace(/\s+/g,' '),el:h};
}):[].slice.call(ez.querySelectorAll('a.ez-toc-link, .i10v-toc__list a')).map(function(a){
 var raw=(a.getAttribute('href')||'').split('#')[1]||'', el=raw&&(document.getElementById(raw)||document.getElementById((function(){try{return decodeURIComponent(raw)}catch(e){return raw}})())), id=el?el.id:'';
 if(!el||el.closest('.blog,.article-card')) return null; var h=el.closest('h2,h3,h4')||el; h.classList.add('lt-target'); el.classList.add('lt-target');
 return {id:id,text:a.textContent.trim(),el:h};
}).filter(Boolean);
if(items.length<2) return;
var i10=ez&&ez.tagName==='DETAILS', body=svc?dataBox.parentElement:ez.parentElement, area=(svc||i10)?document.querySelector('.content-page.single-page'):body, words=(area.innerText||'').split(/\s+/).length, mins=/^zh/.test(document.documentElement.lang||'')?Math.max(1,Math.round((area.innerText||'').replace(/\s+/g,'').length/450)):Math.max(1,Math.round(words/200));
var pad=function(n){return (n<10?'0':'')+n};
function excerpt(h){var n=h.nextElementSibling,k=0;while(n&&k<6){if(/^H[1-3]$/.test(n.tagName))break;var p=n.tagName==='P'?n:n.querySelector&&n.querySelector('p,li');var tb=!p&&(n.tagName==='TABLE'?n:n.querySelector&&n.querySelector('table'));if(tb){var th=[].slice.call((tb.rows[0]?tb.rows[0].cells:[])).map(function(c){return c.textContent.trim()}).filter(Boolean);if(th.length>1)return th.slice(1).join(' · ').slice(0,110)}if(p&&p.textContent.trim().length>30){var t=p.textContent.trim().replace(/\s+/g,' ');if(t.length>110){t=t.slice(0,110);t=t.slice(0,t.lastIndexOf(' '))+'…'}return t}n=n.nextElementSibling;k++}return ''}
var chev='<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
function list(num){var ol=document.createElement('ol');ol.className='lt-list';items.forEach(function(it,i){var li=document.createElement('li');var a=document.createElement('a');a.href='#'+it.id;a.dataset.i=i;a.innerHTML=(num?'<span class="lt-num">'+pad(i+1)+'</span>':'')+'<span></span>';a.lastChild.textContent=it.text;li.appendChild(a);ol.appendChild(li)});return ol}
/* карточка вместо свёрнутого Easy TOC */
var card=document.createElement('nav');card.className='lt-card'+(V===6?' lt-card--grid':'');card.setAttribute('aria-label',title);
card.innerHTML='<div class="lt-card__head"><span class="lt-card__title"></span><span class="lt-card__meta">'+items.length+' '+T.sec+' · '+mins+' '+T.min+'</span></div>';
card.querySelector('.lt-card__title').textContent=V===6?T.inart:title;
if(V===6){var gr=document.createElement('ol');gr.className='lt-grid lt-list';items.forEach(function(it,i){var li=document.createElement('li'),a=document.createElement('a');a.href='#'+it.id;a.dataset.i=i;a.innerHTML='<span class="lt-num">'+pad(i+1)+'</span><b></b><small></small>';a.querySelector('b').textContent=it.text;a.querySelector('small').textContent=excerpt(it.el);li.appendChild(a);gr.appendChild(li)});card.appendChild(gr)}else card.appendChild(list(true));
var limit=V===6?4:(window.innerWidth<768?5:6);
if(items.length>limit+(V===6?1:2)){card.classList.add('is-collapsed');var mb=document.createElement('button');mb.type='button';mb.className='lt-more';var upd=function(){mb.innerHTML=(card.classList.contains('is-collapsed')?T.all+' '+items.length:T.less)+' '+chev};upd();mb.onclick=function(){card.classList.toggle('is-collapsed');upd()};card.appendChild(mb)}
if(window.innerWidth<768&&V!==6){var hd=card.querySelector('.lt-card__head');card.classList.add('lt-foldable','is-folded');hd.setAttribute('role','button');hd.setAttribute('tabindex','0');hd.setAttribute('aria-expanded','false');var fold=function(){var f=card.classList.toggle('is-folded');hd.setAttribute('aria-expanded',f?'false':'true')};hd.addEventListener('click',fold);hd.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();fold()}})}
var S=V===2||V>=7;
if(S){if(ez)ez.classList.add('lt-hidden')}/* вариант 2: без карточки в начале — только боковой список / кнопка на телефоне */
else if(svc){dataBox.parentNode.insertBefore(card,dataBox.nextSibling);card.style.marginTop='24px'}else{ez.parentNode.insertBefore(card,ez);ez.classList.add('lt-hidden')}
var lists=[card.querySelector('.lt-list')], bars=[], curEls=[], cntEls=[], showEls=[];
var close=function(){};
function mkSheet(){var sh=document.createElement('div');sh.className='lt-sheet';sh.innerHTML='<div class="lt-sheet__bg"></div><div class="lt-sheet__panel" role="dialog" aria-modal="true"><div class="lt-sheet__grip"></div><div class="lt-card__title" style="margin-bottom:8px"></div></div>';sh.querySelector('.lt-card__title').textContent=title;sh.querySelector('.lt-sheet__panel').appendChild(list(true));document.body.appendChild(sh);lists.push(sh.querySelector('.lt-list'));sh.querySelector('.lt-sheet__bg').onclick=function(){sh.classList.remove('is-open')};return sh}
var away=[], rings=[], rail=null;
if(S){
 var side=document.createElement('aside');side.className='lt-side';side.innerHTML='<div class="lt-side__title"></div>';side.firstChild.textContent=title;side.appendChild(list(false));side.insertAdjacentHTML('beforeend','<div class="lt-side__bar"><i></i></div>');document.body.appendChild(side);
 lists.push(side.querySelector('.lt-list'));bars.push(side.querySelector('i'));
 var fab=document.createElement('button');fab.type='button';fab.className='lt-fab';fab.innerHTML='<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4h12M2 8h12M2 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span class="lt-fab__cur"></span><span class="lt-fab__cnt"></span>';document.body.appendChild(fab);
 if(V===8){fab.classList.add('lt-fab--site');fab.setAttribute('aria-haspopup','dialog');fab.innerHTML='<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M3 4.5h12M3 9h12M3 13.5h7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span class="lt-fab__lbl"></span>';fab.querySelector('.lt-fab__lbl').textContent=title;
  var dock=document.createElement('div');dock.className='lt-dock';document.body.appendChild(dock);dock.appendChild(fab);
  var up=document.createElement('button');up.type='button';up.className='lt-up';up.setAttribute('aria-label','Scroll to top');up.innerHTML='<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M9 14V4M4.5 8.5L9 4l4.5 4.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';up.onclick=function(){window.scrollTo({top:0,behavior:'smooth'})};dock.appendChild(up);
  var chatFit=function(){var c=document.getElementById('LeadboosterContainer'),b='';dock.classList.remove('lt-dock--tight');
   if(window.innerWidth<768&&c){var r=c.getBoundingClientRect(),ih=window.innerHeight;
    if(r.height>0&&r.height<240&&r.bottom>=ih-4){
     if(r.width<180){var cl=r.left+Math.max(0,(r.width-64)/2),fit=function(){return 16+dock.offsetWidth<=cl-10};
      if(!fit())dock.classList.add('lt-dock--tight');
      if(fit())b=Math.round(ih-(r.top+r.height/2)-24);else{dock.classList.remove('lt-dock--tight');b=Math.round(ih-r.top+12)}}
     else b=Math.round(ih-r.top+12)}}
   dock.style.bottom=b!==''?b+'px':''};setInterval(chatFit,600);window.addEventListener('resize',chatFit);
  var upT=function(){up.classList.toggle('is-on',window.scrollY>700)};window.addEventListener('scroll',upT,{passive:true});upT()}
 if(fab.querySelector('.lt-fab__cur'))curEls.push(fab.querySelector('.lt-fab__cur'));if(fab.querySelector('.lt-fab__cnt'))cntEls.push(fab.querySelector('.lt-fab__cnt'));
 var sh=document.createElement('div');sh.className='lt-sheet';sh.innerHTML='<div class="lt-sheet__bg"></div><div class="lt-sheet__panel" role="dialog" aria-modal="true"><div class="lt-sheet__grip"></div><div class="lt-card__title" style="margin-bottom:8px"></div></div>';sh.querySelector('.lt-card__title').textContent=title;sh.querySelector('.lt-sheet__panel').appendChild(list(true));document.body.appendChild(sh);
 lists.push(sh.querySelector('.lt-list'));
 fab.onclick=function(){document.body.appendChild(sh);sh.classList.add('is-open');document.documentElement.classList.add('lt-open')};close=function(){sh.classList.remove('is-open');document.documentElement.classList.remove('lt-open')};sh.querySelector('.lt-sheet__bg').onclick=close;
 if(V!==8)away.push(fab);
 if(V===7||V===9){rail=document.createElement('nav');rail.className='lt-rail2';rail.setAttribute('aria-label',title);var dw=document.createElement('div');dw.className='lt-rail2__dashes';
  items.forEach(function(it,k){var a=document.createElement('a');a.className='lt-dash';a.href='#'+it.id;a.dataset.i=k;a.setAttribute('aria-label',it.text);dw.appendChild(a)});
  var pop=document.createElement('div');pop.className='lt-rail2__pop lt-side';pop.innerHTML='<div class="lt-side__title"></div>';pop.firstChild.textContent=title;pop.appendChild(list(false));
  rail.appendChild(dw);rail.appendChild(pop);document.body.appendChild(rail);lists.push(dw);lists.push(pop.querySelector('.lt-list'))}
 if(V===8){sh.classList.add('lt-sheet--pop');var pn=sh.querySelector('.lt-sheet__panel'),hd=pn.querySelector('.lt-card__title');hd.classList.add('lt-pop__title');
  var x=document.createElement('button');x.type='button';x.className='lt-pop__x';x.setAttribute('aria-label','Close');x.innerHTML='<svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';x.onclick=function(){close()};pn.insertBefore(x,hd);
  var pb=document.createElement('div');pb.className='lt-pop__bar';pb.innerHTML='<i></i>';hd.parentNode.insertBefore(pb,hd.nextSibling);bars.push(pb.firstChild);
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});[].forEach.call(pn.querySelectorAll('.lt-list a'),function(a){a.addEventListener('click',function(){setTimeout(close,50)})})}
 var place=function(){var r=body.getBoundingClientRect(),sw=Math.min(250,r.left-80),wide=window.innerWidth>=1280&&sw>=200;side.style.width=Math.max(200,sw)+'px';side.style.left=Math.max(16,r.left-sw-64)+'px';
  if(V===7){var w7=window.innerWidth>=1024;showEls=w7?[rail]:[fab];(w7?fab:rail).classList.remove('is-on');side.classList.remove('is-on');return}
  if(V===8){showEls=[fab];side.classList.remove('is-on');return}
  if(V===9&&!wide){rail.classList.remove('is-on')}
  showEls=wide?(V===9?[side,rail]:[side]):[fab];(wide?fab:side).classList.remove('is-on')};
 scanBlk=function(){blk=[];if(showEls[0]!==side)return;var lim=parseFloat(side.style.left)+side.offsetWidth+8,sy=window.scrollY;
  [].forEach.call(document.querySelectorAll('body *'),function(e){var r=e.getBoundingClientRect();if(r.left>=lim||r.right<=0||r.width<16||r.height<16||e.contains(body)||!e.offsetParent&&e.tagName!=='IMG')return;
   if(e.closest('.lt-side,.lt-fab,.lt-sheet,header,footer,script,style,noscript'))return;var cs=getComputedStyle(e);if(cs.position==='fixed'||cs.visibility==='hidden'||+cs.opacity===0)return;
   var v=cs.backgroundColor!=='rgba(0, 0, 0, 0)'||cs.backgroundImage!=='none'||cs.boxShadow!=='none'||/^(IMG|PICTURE|SVG|VIDEO|IFRAME|CANVAS|TABLE)$/.test(e.tagName)||[].some.call(e.childNodes,function(n){return n.nodeType===3&&n.textContent.trim()});
   if(v)blk.push([r.top+sy-24,r.bottom+sy+24])})};
 place();scanBlk();window.addEventListener('resize',function(){place();scanBlk();tick()});window.addEventListener('load',function(){scanBlk();tick()});setTimeout(function(){scanBlk();tick()},2500);
}
if(V===3){
 var top=document.createElement('div');top.className='lt-top';top.innerHTML='<div class="lt-top__row"><button type="button" class="lt-top__btn" aria-expanded="false"><span class="lt-top__lbl"></span><span class="lt-top__cur"></span><span class="lt-top__cnt"></span><span class="lt-top__chev">'+chev+'</span></button></div><div class="lt-top__drop"></div><div class="lt-top__bar"><i></i></div>';
 top.querySelector('.lt-top__lbl').textContent=title;top.querySelector('.lt-top__drop').appendChild(list(true));document.body.appendChild(top);
 lists.push(top.querySelector('.lt-top__drop .lt-list'));bars.push(top.querySelector('.lt-top__bar i'));curEls.push(top.querySelector('.lt-top__cur'));cntEls.push(top.querySelector('.lt-top__cnt'));showEls=[top];
 var btn=top.querySelector('.lt-top__btn');btn.onclick=function(){var o=top.classList.toggle('is-open');btn.setAttribute('aria-expanded',o)};close=function(){top.classList.remove('is-open');btn.setAttribute('aria-expanded','false')};
}
if(V===4){
 var ch=document.createElement('div');ch.className='lt-chips';ch.innerHTML='<div class="lt-chips__row"></div><div class="lt-chips__bar"><i></i></div>';var row=ch.firstChild;
 items.forEach(function(it,i){var a=document.createElement('a');a.className='lt-chip';a.href='#'+it.id;a.dataset.i=i;a.innerHTML='<span class="lt-num">'+pad(i+1)+'</span><span></span>';a.lastChild.textContent=it.text;row.appendChild(a)});
 document.body.appendChild(ch);lists.push(row);bars.push(ch.querySelector('i'));showEls=[ch];
 row.addEventListener('click',function(e){var a=e.target.closest('a');if(a)setTimeout(close,50)});
}
if(V===5){
 var rail=document.createElement('nav');rail.className='lt-rail';rail.setAttribute('aria-label',title);
 items.forEach(function(it,i){var a=document.createElement('a');a.href='#'+it.id;a.dataset.i=i;a.innerHTML='<span class="lt-tip"></span><span class="lt-dot"></span>';a.firstChild.textContent=pad(i+1)+'  '+it.text;rail.appendChild(a)});
 document.body.appendChild(rail);lists.push(rail);
 var C=2*Math.PI*24, ring=document.createElement('button');ring.type='button';ring.className='lt-ring';ring.setAttribute('aria-label',title);
 ring.innerHTML='<svg width="56" height="56" viewBox="0 0 56 56"><circle cx="28" cy="28" r="24" fill="none" stroke="#eceef2" stroke-width="4"/><circle class="lt-ring__p" cx="28" cy="28" r="24" fill="none" stroke="#31d44b" stroke-width="4" stroke-linecap="round" transform="rotate(-90 28 28)" stroke-dasharray="'+C.toFixed(1)+'" stroke-dashoffset="'+C.toFixed(1)+'"/></svg><span class="lt-ring__txt"></span>';
 document.body.appendChild(ring);cntEls.push(ring.querySelector('.lt-ring__txt'));away.push(ring);rings.push({el:ring.querySelector('.lt-ring__p'),c:C});
 var sh5=mkSheet();ring.onclick=function(){sh5.classList.add('is-open')};close=function(){sh5.classList.remove('is-open')};
 var place5=function(){var r=body.getBoundingClientRect(),wide=window.innerWidth>=1200&&(window.innerWidth-r.right)>=60;rail.style.right=Math.max(16,(window.innerWidth-r.right)/2-8)+'px';showEls=wide?[rail]:[ring];(wide?ring:rail).classList.remove('is-on')};
 place5();window.addEventListener('resize',place5);
}
if(V===6){
 var back=document.createElement('button');back.type='button';back.className='lt-back';back.innerHTML='<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 13V3M3.5 7.5L8 3l4.5 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><span></span>';back.lastChild.textContent=T.back;
 document.body.appendChild(back);away.push(back);showEls=[back];
 back.onclick=function(){window.scrollTo({top:card.getBoundingClientRect().top+window.scrollY-24,behavior:'smooth'})};
}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('.lt-list a');if(a)setTimeout(close,50)});
document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
var last=-2,lastY=window.scrollY;
function tick(){
 var y=Math.round(window.innerHeight*0.35),act=-1;for(var i=0;i<items.length;i++){if(items[i].el.getBoundingClientRect().top<=y)act=i;else break}
 var br=area.getBoundingClientRect(),cr=card.getBoundingClientRect();
 var prog=Math.min(1,Math.max(0,(y-br.top)/Math.max(1,br.height-window.innerHeight*0.6)));
 var st=S?(dataBox||body).getBoundingClientRect():cr;
 var on=(S?st.bottom<110:cr.bottom<0)&&br.bottom>window.innerHeight*0.5;
 if((V===2||V===9)&&document.body.scrollHeight!==lastH){lastH=document.body.scrollHeight;scanBlk()}
 var hit=false;if((V===2||V===9)&&on&&blk.length&&showEls[0]===side){var t0=window.scrollY+side.getBoundingClientRect().top,t1=t0+side.offsetHeight;for(var k=0;k<blk.length;k++){if(blk[k][0]<t1&&blk[k][1]>t0){hit=true;break}}}
 if(V===9&&showEls[0]===side){side.classList.toggle('is-on',on&&!hit);rail.classList.toggle('is-on',on&&hit)}else showEls.forEach(function(e){e.classList.toggle('is-on',on&&!hit)});
 if(!on)close();
 var dy=window.scrollY-lastY;if(Math.abs(dy)>6){away.forEach(function(e){e.classList.toggle('is-away',dy>0&&window.scrollY>300)});lastY=window.scrollY}
 rings.forEach(function(r){r.el.setAttribute('stroke-dashoffset',(r.c*(1-prog)).toFixed(1))});
 bars.forEach(function(b){b.style.width=(prog*100).toFixed(1)+'%'});
 if(act!==last){last=act;lists.forEach(function(l){[].forEach.call(l.querySelectorAll('a'),function(a){var k=+a.dataset.i;a.classList.toggle('is-active',k===act);a.classList.toggle('is-done',k<act)})});
  var t=act>=0?items[act].text:items[0].text;curEls.forEach(function(c){c.textContent=t});cntEls.forEach(function(c){c.textContent=(Math.max(act,0)+1)+'/'+items.length});
  var ca=document.querySelector('.lt-chips .is-active');if(ca){var rw=ca.parentElement;rw.scrollLeft=ca.offsetLeft-rw.clientWidth/2+ca.offsetWidth/2}
  var sa=document.querySelector('.lt-side .is-active');if(sa&&sa.scrollIntoViewIfNeeded)sa.scrollIntoViewIfNeeded(false);}
}
var raf=0;window.addEventListener('scroll',function(){if(!raf)raf=requestAnimationFrame(function(){raf=0;tick()})},{passive:true});window.addEventListener('resize',tick);tick();
})();
JS;
}
