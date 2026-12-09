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
