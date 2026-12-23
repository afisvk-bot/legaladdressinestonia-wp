<?php
/**
 * Plugin Name: LAI — Service head (шапка страниц услуг как в блоге)
 * Description: Хлебные крошки переносятся внутрь зелёного блока, над заголовком (как на странице блога, без описания). Пока превью: включается параметром ?lai_shead=1, без него страницы не меняются.
 * Version:     0.1.0
 */
defined( 'ABSPATH' ) || exit;

function lai_shead_on(): bool {
	if ( ! isset( $_GET['lai_shead'] ) || 1 !== (int) $_GET['lai_shead'] ) return false;
	return is_singular( array( 'service', 'licensing', 'industry', 'target' ) );
}

/** Переносит крошки из отдельной строки под шапкой в .head-title. Если разметка не совпала — HTML возвращается как есть. */
function lai_shead_html( string $html ): string {
	$re = '#(<div class="[^"]*\bhead-title\b[^"]*">)(\s*<h1\b.*?</h1>\s*</div>\s*</div>\s*<div class="row">\s*)<div class="[^"]*\bmy-4\b[^"]*">\s*(<nav\b[^>]*\brank-math-breadcrumb\b.*?</nav>)\s*</div>#s';
	$out = preg_replace_callback( $re, function ( $m ) {
		return $m[1] . '<div class="lai-shead-crumb">' . $m[3] . '</div>' . $m[2];
	}, $html, 1 );
	return null === $out ? $html : $out;
}

add_action( 'template_redirect', function () {
	if ( lai_shead_on() ) ob_start( 'lai_shead_html' );
} );

add_action( 'wp_head', function () {
	if ( ! lai_shead_on() ) return; ?>
<style id="lai-shead-css">
/* отступы те же, что у шапки блога (.lb-h1 в lai-blog.php) */
.content-page.services .head-title:has(.lai-shead-crumb){padding:28px 40px 32px!important;margin-bottom:32px}
.lai-shead-crumb .rank-math-breadcrumb,.lai-shead-crumb .rank-math-breadcrumb p{margin:0}
.content-page.services .lai-shead-crumb+h1{margin:10px 0 0!important}
@media(max-width:767px){.content-page.services .head-title:has(.lai-shead-crumb){padding:20px 18px 22px!important;margin-bottom:24px}}
</style>
<?php }, 106 );
