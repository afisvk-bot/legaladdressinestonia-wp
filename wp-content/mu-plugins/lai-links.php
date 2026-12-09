<?php
/**
 * Plugin Name: LAI — Links (единый стиль ссылок в тексте)
 * Description: Один стиль текстовых ссылок во всех блоках услуг, лицензий, отраслей, клиентов, статей блога и обычных страниц: зелёный текст сайта (затемнённый до читаемого контраста 5:1), полупрозрачное зелёное подчёркивание, при наведении подчёркивание яркое и лёгкая зелёная подложка. Плюс один читаемый цвет текста в карточках «картинка + текст». Кнопки, меню, оглавление, хлебные крошки, карточки статей и формы не трогает. ?lai_old=1 — посмотреть страницу без правки.
 * Version:     1.1.0
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', function () {
	if ( is_admin() || isset( $_GET['lai_old'] ) ) return;
	echo "<style id=\"lai-links\">\n" . lai_links_css() . "\n</style>\n";
}, 101 );

function lai_links_css(): string {
	// Где живёт текст: абзацы, списки, таблицы, цитаты внутри контента страницы + текстовые модули услуг и тело статьи.
	$IN  = 'body .content-page :is(p,li,td,th,dd,blockquote,figcaption,.block-text,.article-content,.service-img-text,.card-body)';
	// Что не трогаем: кнопки, оглавление, крошки, автор, карточки статей, формы, cookie-баннер, меню.
	$NOT = ':not(.btn):not([class*="btn-"]):not(.ez-toc-link):not(.ez-toc-btn):not(.collapsed):not([data-toggle]):not([data-bs-toggle])';
	$X   = ':not(:is(.lt-card,.ez-toc-container,#ez-toc-container,.rank-math-breadcrumb,.author,.author-data,.lai-ab,.article-card,.wpcf7,.lcf,.lae-cookie-consent,nav,.menu,.tariffs) *)';
	$A   = "$IN a$NOT$X";
	// Пункты списков в тексте: тот же размер, что у абзацев (16/24). Пакеты цен, автор, оглавление, меню — без изменений.
	$P   = 'body .content-page p:not(.lai-disc__note):not(.lai-ab__bio):not(.txt-sm):not(:is(.lt-card,.author-block,.ez-toc-container,#ez-toc-container,.rank-math-breadcrumb,.tariffs,.packag,.lai-ab,.article-card,.blog,nav,.menu,form,.wpcf7,.lai-disc,.lm,.lai-cookie-box,.lt-sheet,table) *)';
	$LI  = 'body .content-page :is(ul,ol):not(.list-checked):not(.author-data) > li:not(:is(.lt-card,.author-block,.ez-toc-container,#ez-toc-container,.rank-math-breadcrumb,.tariffs,.packag,.lai-ab,.article-card,nav,.menu,form,.wpcf7) *)';
	return <<<CSS
:root{--lai-green:#31d44b;--lai-link:#15802a;--lai-link-line:rgba(49,212,75,.55);--lai-link-bg:rgba(49,212,75,.12);--lai-muted:#5b6475}

/* ── Ссылки в тексте: один стиль во всех блоках ── */
$A{color:var(--lai-link)!important;font-weight:500;text-decoration:underline!important;text-decoration-color:var(--lai-link-line)!important;text-decoration-thickness:2px!important;text-underline-offset:4px;text-decoration-skip-ink:auto;border-bottom:0!important;background:none;border-radius:3px;transition:background-color .2s,text-decoration-color .2s,color .2s}
$A:hover{color:var(--lai-link)!important;text-decoration-color:var(--lai-green)!important;background-color:var(--lai-link-bg)}
$A:visited{color:var(--lai-link)!important}
$A:focus-visible{outline:2px solid var(--lai-green);outline-offset:2px}
/* у темы на ссылках услуг своя линия через ::before/::after — убираем, чтобы не было двойного подчёркивания */
$A::before,$A::after{content:none!important;display:none!important}
$A :is(b,strong){color:inherit;font-weight:600}

/* ── Списки в тексте: размер как у абзацев ── */
$LI,$P{font-size:16px!important;line-height:26px!important}

/* ── Текст в карточках «картинка + текст»: вместо бледно-серого #a5a5a5 — читаемый приглушённый ── */
body .content-page .service-img-text :is(p,li):not(.txt-grey){color:#10192d!important}
body .content-page :is(.txt-grey,.service-faq .card-body){color:var(--lai-muted)!important}
CSS;
}
