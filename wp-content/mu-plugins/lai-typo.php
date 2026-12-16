<?php
/**
 * Plugin Name: LAI — Typo (закреплённая шапка, шаги, дисклеймер, хлебные крошки, стиль таблиц)
 * Description: ?lai_old=1 — всё как в теме. Таблицы: ?lai_tbl=0 тема, 1 «чистая», 2 «фирменная», 3 «карточки на телефоне».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function lai_tbl_variant(): int {
	$v = isset( $_GET['lai_tbl'] ) ? (int) $_GET['lai_tbl'] : 3;
	return ( $v >= 0 && $v <= 3 ) ? $v : 0;
}

add_action( 'wp_head', function () {
	if ( isset( $_GET['lai_old'] ) ) return;
	$t = lai_tbl_variant(); ?>
<style id="lai-typo-css">
/* Шапка закреплена при скролле (в теме она position:absolute, поэтому сдвига контента нет) */
body>header{position:fixed!important;top:0;left:0;right:0;transition:box-shadow .2s}
body>header.lai-stuck{box-shadow:0 4px 20px rgba(16,25,45,.08)}
/* залогиненный: шапка под панелью WordPress, иначе между шапкой и страницей щель 32px */
body.admin-bar>header{top:32px}@media(max-width:782px){body.admin-bar>header{top:46px}}@media(max-width:600px){body.admin-bar>header{top:0}}
/* телефоны/планшеты: шапка 76px, а тема даёт контенту отступ 100px → над зелёным блоком щель 24px. Зелёный блок ставим вплотную к шапке */
@media(max-width:991px){html body.mm .content-page:has(> .row:first-child > .head-title){padding-top:76px}}
html{scroll-padding-top:116px}.lt-target{scroll-margin-top:116px!important}
.lt-side{top:124px!important;max-height:calc(100vh - 150px)!important}
/* Хлебные крошки и дисклеймер — мельче */
.rank-math-breadcrumb,.rank-math-breadcrumb a,.rank-math-breadcrumb span{font-size:12px!important;line-height:16px!important;text-transform:uppercase;letter-spacing:.04em}
.rank-math-breadcrumb{color:#6b7385!important}
.lai-disc__note,.lai-disc__note *{font-size:12px!important;line-height:18px!important}
.lai-disc__note{color:#8a919e!important}
.lai-disc__mark{font-size:13px!important;line-height:18px!important}
/* Шаги «Как это работает» — не сжатые строки */
.step-txt{font-size:18px!important;line-height:28px!important}
@media (max-width:767.98px){.step-txt{font-size:16px!important;line-height:24px!important}}
<?php if ( $t ) : ?>
/* ── Таблицы, вариант <?php echo (int) $t; ?> ── */
.content-page table{width:100%!important;border-collapse:separate!important;border-spacing:0!important;border-radius:16px!important;overflow:hidden;background:#fff}
.content-page table :is(th,td){vertical-align:top;text-align:left;border-left:0!important;border-right:0!important}
.content-page table td{font-size:15px!important;line-height:24px!important;color:#10192d!important;padding:14px 18px!important;background:#fff!important;border-top:1px solid #eef0f3!important;border-bottom:0!important}
.content-page table tr:first-child td{border-top:0!important}
.content-page table thead+tbody tr:first-child td{border-top:0!important}
.content-page table th{font-size:14px!important;line-height:20px!important;font-weight:600!important;padding:14px 18px!important;background-image:none!important}
.content-page table tr>td:first-child{font-weight:500}
.content-page table tr:hover td{background:#f8fbf8!important}
.content-page table tr td:first-child{box-shadow:none!important}
@media (max-width:767.98px){.content-page table td{font-size:14px!important;line-height:22px!important;padding:12px 12px!important}.content-page table th{font-size:13px!important;padding:12px!important}}
<?php endif; ?>
<?php if ( 1 === $t ) : ?>
.content-page table{border:1px solid #e4e7ec!important;box-shadow:none!important}
.content-page table th{background:#f4fbf5!important;color:#10192d!important;border-bottom:1px solid #d9f2de!important}
<?php elseif ( 2 === $t || 3 === $t ) : ?>
.content-page table{border:0!important;box-shadow:0 10px 30px rgba(16,25,45,.07)!important}
.content-page table th{background:#31d44b!important;color:#fff!important;font-size:15px!important;line-height:22px!important;padding:16px 18px!important;border:0!important}
.content-page table tbody tr:nth-child(even) td{background:#f8f9fb!important}
<?php endif; ?>
<?php if ( 3 === $t ) : ?>
@media (max-width:767.98px){
 .content-page table{box-shadow:none!important;background:transparent;border-radius:0!important;overflow:visible}
 .content-page table thead,.content-page table tr.lai-tbl-head{display:none!important}
 .content-page table,.content-page table tbody,.content-page table tr,.content-page table td{display:block!important;width:100%!important}
 .content-page table tr{background:#fff;border:1px solid #e4e7ec;border-radius:14px;padding:12px 16px;margin:0 0 12px;box-shadow:0 4px 14px rgba(16,25,45,.05)}
 .content-page table tbody tr:nth-child(even) td,.content-page table td{background:transparent!important;border:0!important;padding:4px 0!important}
 .content-page table tr>td:first-child{font-size:16px!important;line-height:24px!important;font-weight:600!important;padding-bottom:6px!important;border-bottom:1px solid #eef0f3!important;margin-bottom:4px}
 .content-page table td[data-label]:not(:first-child):before{content:attr(data-label);display:block;font-size:12px;line-height:16px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#6b7385;margin:6px 0 2px}
}
<?php endif; ?>
</style>
<?php }, 104 );

add_action( 'wp_footer', function () {
	if ( isset( $_GET['lai_old'] ) ) return; ?>
<script id="lai-typo-js">
(function(){var h=document.querySelector('body>header');if(h){var f=function(){h.classList.toggle('lai-stuck',window.scrollY>8)};window.addEventListener('scroll',f,{passive:true});f()}
<?php if ( 3 === lai_tbl_variant() ) : ?>
[].forEach.call(document.querySelectorAll('.content-page table'),function(t){var hr=t.querySelector('thead tr')||t.rows[0];if(!hr)return;var hs=[].map.call(hr.cells,function(c){return c.textContent.trim()});if(!t.querySelector('thead')&&hr.querySelector('th'))hr.classList.add('lai-tbl-head');
 [].forEach.call(t.querySelectorAll('tbody tr'),function(r){if(r===hr)return;[].forEach.call(r.cells,function(c,i){if(hs[i])c.setAttribute('data-label',hs[i])})})});
<?php endif; ?>
})();
</script>
<?php }, 100 );
