<?php
/**
 * Plugin Name: LAI — TOC preview (варианты оглавления статьи)
 * Description: Превью трёх вариантов оглавления статей блога. Включается только параметром в адресе: ?lai_toc=1 (открытая карточка), ?lai_toc=2 (карточка + липкое боковое оглавление), ?lai_toc=3 (карточка + липкая полоса сверху). Без параметра страница не меняется. Пункты берутся из оглавления Easy TOC, поэтому совпадают с ним на всех языках.
 * Version:     0.1.0
 */
defined( 'ABSPATH' ) || exit;

function lai_toc_variant(): int {
	$v = isset( $_GET['lai_toc'] ) ? (int) $_GET['lai_toc'] : 0;
	return ( $v >= 1 && $v <= 3 && is_singular( 'post' ) ) ? $v : 0;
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
#ez-toc-container.lt-hidden{display:none!important}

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
.lt-fab{position:fixed;left:50%;bottom:20px;transform:translate(-50%,20px);opacity:0;visibility:hidden;z-index:60;display:flex;align-items:center;gap:10px;max-width:calc(100vw - 32px);border:0;border-radius:999px;background:var(--lt-ink);color:#fff;padding:12px 18px;font:inherit;font-size:14px;line-height:20px;font-weight:500;box-shadow:0 10px 30px rgba(16,25,45,.25);cursor:pointer;transition:opacity .2s,transform .2s,visibility .2s}
.lt-fab.is-on{opacity:1;visibility:visible;transform:translate(-50%,0)}
.lt-fab__cur{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:60vw;color:#cfd3db}
.lt-fab__cnt{color:var(--lt-green);font-variant-numeric:tabular-nums}
.lt-sheet{position:fixed;inset:0;z-index:100;display:none}
.lt-sheet.is-open{display:block}
.lt-sheet__bg{position:absolute;inset:0;background:rgba(16,25,45,.45)}
.lt-sheet__panel{position:absolute;left:0;right:0;bottom:0;max-height:75vh;overflow:auto;background:#fff;border-radius:24px 24px 0 0;padding:12px 20px 28px;animation:ltUp .22s ease-out}
.lt-sheet__grip{width:40px;height:4px;border-radius:4px;background:#d9dce2;margin:0 auto 14px}
.lt-sheet .lt-list{grid-template-columns:1fr}
@keyframes ltUp{from{transform:translateY(40px);opacity:.4}to{transform:none;opacity:1}}

/* ── Вариант 3: липкая полоса сверху с текущим разделом и прогрессом ── */
.lt-top{position:fixed;left:0;right:0;top:0;z-index:90;background:rgba(255,255,255,.97);backdrop-filter:saturate(1.4) blur(8px);box-shadow:0 4px 20px rgba(16,25,45,.08);transform:translateY(-100%);transition:transform .22s}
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
CSS;
}

function lai_toc_js(): string {
	return <<<'JS'
(function(){
var V=window.LAI_TOC, ez=document.getElementById('ez-toc-container');
if(!ez) return;
var lang=(document.documentElement.lang||'en').slice(0,2);
var T={
 en:{all:'Show all',less:'Show less',sec:'sections',min:'min read',cur:'Contents'},
 ru:{all:'Показать все',less:'Свернуть',sec:'разделов',min:'мин чтения',cur:'Содержание'},
 uk:{all:'Показати всі',less:'Згорнути',sec:'розділів',min:'хв читання',cur:'Зміст'},
 de:{all:'Alle anzeigen',less:'Weniger',sec:'Abschnitte',min:'Min. Lesezeit',cur:'Inhalt'},
 es:{all:'Ver todo',less:'Ver menos',sec:'secciones',min:'min de lectura',cur:'Contenido'},
 fr:{all:'Tout afficher',less:'Réduire',sec:'sections',min:'min de lecture',cur:'Sommaire'},
 pt:{all:'Ver tudo',less:'Ver menos',sec:'secções',min:'min de leitura',cur:'Índice'},
 tr:{all:'Tümünü göster',less:'Daralt',sec:'bölüm',min:'dk okuma',cur:'İçindekiler'},
 zh:{all:'显示全部',less:'收起',sec:'个部分',min:'分钟阅读',cur:'目录'}
}[lang]||null; if(!T) T={all:'Show all',less:'Show less',sec:'sections',min:'min read',cur:'Contents'};
var titleEl=ez.querySelector('.ez-toc-title'), title=(titleEl&&titleEl.textContent.trim())||T.cur;
var items=[].slice.call(ez.querySelectorAll('a.ez-toc-link')).map(function(a){
 var id=decodeURIComponent((a.getAttribute('href')||'').split('#')[1]||''); var el=id&&document.getElementById(id);
 if(!el) return null; var h=el.closest('h2,h3,h4')||el; h.classList.add('lt-target'); el.classList.add('lt-target');
 return {id:id,text:a.textContent.trim(),el:h};
}).filter(Boolean);
if(items.length<2) return;
var body=ez.parentElement, words=(body.innerText||'').split(/\s+/).length, mins=Math.max(1,Math.round(words/200));
var pad=function(n){return (n<10?'0':'')+n};
var chev='<svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
function list(num){var ol=document.createElement('ol');ol.className='lt-list';items.forEach(function(it,i){var li=document.createElement('li');var a=document.createElement('a');a.href='#'+encodeURIComponent(it.id);a.dataset.i=i;a.innerHTML=(num?'<span class="lt-num">'+pad(i+1)+'</span>':'')+'<span></span>';a.lastChild.textContent=it.text;li.appendChild(a);ol.appendChild(li)});return ol}
/* карточка вместо свёрнутого Easy TOC */
var card=document.createElement('nav');card.className='lt-card';card.setAttribute('aria-label',title);
card.innerHTML='<div class="lt-card__head"><span class="lt-card__title"></span><span class="lt-card__meta">'+items.length+' '+T.sec+' · '+mins+' '+T.min+'</span></div>';
card.querySelector('.lt-card__title').textContent=title;card.appendChild(list(true));
var limit=window.innerWidth<768?5:6;
if(items.length>limit+2){card.classList.add('is-collapsed');var mb=document.createElement('button');mb.type='button';mb.className='lt-more';var upd=function(){mb.innerHTML=(card.classList.contains('is-collapsed')?T.all+' '+items.length:T.less)+' '+chev};upd();mb.onclick=function(){card.classList.toggle('is-collapsed');upd()};card.appendChild(mb)}
ez.parentNode.insertBefore(card,ez);ez.classList.add('lt-hidden');
var lists=[card.querySelector('.lt-list')], bars=[], curEls=[], cntEls=[], showEls=[];
var close=function(){};
if(V===2){
 var side=document.createElement('aside');side.className='lt-side';side.innerHTML='<div class="lt-side__title"></div>';side.firstChild.textContent=title;side.appendChild(list(false));side.insertAdjacentHTML('beforeend','<div class="lt-side__bar"><i></i></div>');document.body.appendChild(side);
 lists.push(side.querySelector('.lt-list'));bars.push(side.querySelector('i'));
 var fab=document.createElement('button');fab.type='button';fab.className='lt-fab';fab.innerHTML='<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4h12M2 8h12M2 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span class="lt-fab__cur"></span><span class="lt-fab__cnt"></span>';document.body.appendChild(fab);
 curEls.push(fab.querySelector('.lt-fab__cur'));cntEls.push(fab.querySelector('.lt-fab__cnt'));
 var sh=document.createElement('div');sh.className='lt-sheet';sh.innerHTML='<div class="lt-sheet__bg"></div><div class="lt-sheet__panel" role="dialog" aria-modal="true"><div class="lt-sheet__grip"></div><div class="lt-card__title" style="margin-bottom:8px"></div></div>';sh.querySelector('.lt-card__title').textContent=title;sh.querySelector('.lt-sheet__panel').appendChild(list(true));document.body.appendChild(sh);
 lists.push(sh.querySelector('.lt-list'));
 fab.onclick=function(){sh.classList.add('is-open')};close=function(){sh.classList.remove('is-open')};sh.querySelector('.lt-sheet__bg').onclick=close;
 var place=function(){var r=body.getBoundingClientRect(),wide=window.innerWidth>=1280&&r.left>=300;side.style.left=Math.max(16,r.left-250-48)+'px';showEls=wide?[side]:[fab];(wide?fab:side).classList.remove('is-on')};
 place();window.addEventListener('resize',place);
}
if(V===3){
 var top=document.createElement('div');top.className='lt-top';top.innerHTML='<div class="lt-top__row"><button type="button" class="lt-top__btn" aria-expanded="false"><span class="lt-top__lbl"></span><span class="lt-top__cur"></span><span class="lt-top__cnt"></span><span class="lt-top__chev">'+chev+'</span></button></div><div class="lt-top__drop"></div><div class="lt-top__bar"><i></i></div>';
 top.querySelector('.lt-top__lbl').textContent=title;top.querySelector('.lt-top__drop').appendChild(list(true));document.body.appendChild(top);
 lists.push(top.querySelector('.lt-top__drop .lt-list'));bars.push(top.querySelector('.lt-top__bar i'));curEls.push(top.querySelector('.lt-top__cur'));cntEls.push(top.querySelector('.lt-top__cnt'));showEls=[top];
 var btn=top.querySelector('.lt-top__btn');btn.onclick=function(){var o=top.classList.toggle('is-open');btn.setAttribute('aria-expanded',o)};close=function(){top.classList.remove('is-open');btn.setAttribute('aria-expanded','false')};
}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('.lt-list a');if(a)setTimeout(close,50)});
document.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
var last=-2;
function tick(){
 var y=110,act=-1;for(var i=0;i<items.length;i++){if(items[i].el.getBoundingClientRect().top<=y)act=i;else break}
 var br=body.getBoundingClientRect(),cr=card.getBoundingClientRect();
 var prog=Math.min(1,Math.max(0,(y-br.top)/Math.max(1,br.height-window.innerHeight*0.6)));
 var on=cr.bottom<0&&br.bottom>window.innerHeight*0.5;
 showEls.forEach(function(e){e.classList.toggle('is-on',on)});
 if(!on)close();
 bars.forEach(function(b){b.style.width=(prog*100).toFixed(1)+'%'});
 if(act!==last){last=act;lists.forEach(function(l){[].forEach.call(l.querySelectorAll('a'),function(a){var k=+a.dataset.i;a.classList.toggle('is-active',k===act);a.classList.toggle('is-done',k<act)})});
  var t=act>=0?items[act].text:items[0].text;curEls.forEach(function(c){c.textContent=t});cntEls.forEach(function(c){c.textContent=(Math.max(act,0)+1)+'/'+items.length});
  var sa=document.querySelector('.lt-side .is-active');if(sa&&sa.scrollIntoViewIfNeeded)sa.scrollIntoViewIfNeeded(false);}
}
var raf=0;window.addEventListener('scroll',function(){if(!raf)raf=requestAnimationFrame(function(){raf=0;tick()})},{passive:true});window.addEventListener('resize',tick);tick();
})();
JS;
}
