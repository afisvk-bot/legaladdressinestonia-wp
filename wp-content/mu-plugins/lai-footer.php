<?php
/**
 * Plugin Name: LAI — Footer (убирает пункт «Cookie settings» из меню футера)
 * Description: Тема добавляет пункт в footer.php через wp_nav_menu_items (приоритет 10); здесь он вырезается на приоритете 99. ?lai_old=1 — вернуть.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( isset( $_GET['lai_old'] ) ) return $items;
	if ( isset( $args->theme_location ) && 'menu-footer' === $args->theme_location ) {
		$items = preg_replace( '#<li class="[^"]*lae-cookie-settings-item[^"]*">.*?</li>#s', '', $items );
	}
	return $items;
}, 99, 2 );

/* Кнопка «Cookie settings» в начале страницы Cookie Notice (на всех языках): снова открывает баннер согласия (cookies.js ловит [data-lae-cookie-settings]). */
add_filter( 'the_content', function ( $content ) {
	if ( isset( $_GET['lai_old'] ) || ! is_page() ) return $content;
	static $done = false; if ( $done ) return $content;
	$slugs = array( 'cookies', 'cookies-cn', 'cookies-de', 'cookies-es', 'cookies-fr', 'cookies-ru', 'cookies-pt', 'cerezler', 'povidomlennia-pro-fayly-cookie' );
	$p = get_post();
	if ( ! $p || (int) $p->ID !== (int) get_queried_object_id() || ! in_array( $p->post_name, $slugs, true ) ) return $content;
	$done = true;
	$lang = function_exists( 'pll_get_post_language' ) ? ( pll_get_post_language( $p->ID, 'slug' ) ?: 'en' ) : 'en';
	$txt = array(
		'en' => 'You can change or withdraw your cookie consent at any time.',
		'ru' => 'Вы можете изменить или отозвать согласие на cookie в любой момент.',
		'uk' => 'Ви можете змінити або відкликати згоду на cookie будь-коли.',
		'de' => 'Sie können Ihre Cookie-Einwilligung jederzeit ändern oder widerrufen.',
		'es' => 'Puede cambiar o retirar su consentimiento de cookies en cualquier momento.',
		'fr' => 'Vous pouvez modifier ou retirer votre consentement aux cookies à tout moment.',
		'pt' => 'Pode alterar ou retirar o seu consentimento de cookies a qualquer momento.',
		'tr' => 'Çerez onayınızı istediğiniz zaman değiştirebilir veya geri çekebilirsiniz.',
		'zh' => '您可以随时更改或撤回对 Cookie 的同意。',
	);
	$lbl = array( 'en' => 'Cookie settings', 'ru' => 'Настройки cookie', 'uk' => 'Налаштування cookie', 'de' => 'Cookie-Einstellungen', 'es' => 'Configuración de cookies', 'fr' => 'Paramètres des cookies', 'pt' => 'Definições de cookies', 'tr' => 'Çerez ayarları', 'zh' => 'Cookie 设置' );
	$t = $txt[ $lang ] ?? $txt['en'];
	$l = $lbl[ $lang ] ?? $lbl['en'];
	$box = '<div class="lai-cookie-box" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px 24px;margin:0 0 32px;padding:20px 24px;border:1px solid #eceef2;border-radius:18px;background:#f8f9fb">'
		. '<p style="margin:0;flex:1 1 260px">' . esc_html( $t ) . '</p>'
		. '<a href="#lae-cookie-consent" role="button" rel="nofollow" aria-controls="lae-cookie-consent" data-lae-cookie-settings class="lai-cookie-btn" style="display:inline-flex;align-items:center;justify-content:center;height:48px;padding:0 24px;border:2px solid #31d44b;border-radius:12px;background:#31d44b;color:#fff;font-weight:600;font-size:14px;letter-spacing:.6px;text-transform:uppercase;text-decoration:none;white-space:nowrap">' . esc_html( $l ) . '</a>'
		. '</div>';
	return $box . $content;
}, 5 );
