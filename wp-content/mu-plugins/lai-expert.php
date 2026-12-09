<?php
/**
 * Plugin Name: LAI — Expert box (блок «Verified by an expert» на услугах в стиле блока «Об авторе» из блога)
 * Description: Только CSS поверх разметки темы (template-parts/content-flex.php). ?lai_old=1 — старый вид.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
add_action( 'wp_head', function () {
	if ( isset( $_GET['lai_old'] ) || is_singular( 'post' ) ) return; ?>
<style id="lai-expert-css">
.row>[class*="col-"]:has(>.author-block>.status .expert){flex:0 0 100%;max-width:880px;margin-left:auto;margin-right:auto}
.author-block:has(>.status .expert){display:grid!important;grid-template-columns:88px 1fr;grid-template-rows:auto 1fr;column-gap:20px;align-items:start;margin:48px 0 40px;padding:24px!important;border:1px solid #E4E7EC!important;border-radius:14px!important;background:#F9FAFB!important;box-shadow:none!important;text-align:left}
.author-block:has(>.status .expert)>.status{grid-column:2;grid-row:1;display:block!important;position:static!important;width:auto!important;margin:0 0 4px!important;padding:0!important;font-size:12px!important;line-height:16px!important;letter-spacing:.06em;text-transform:uppercase;color:#31d44b!important;font-weight:600}
.author-block:has(>.status .expert)>.status i{display:none!important}
.author-block:has(>.status .expert)>.status span{font:inherit!important;color:inherit!important;margin:0!important;padding:0!important}
.author-block:has(>.status .expert)>.avatar{grid-column:1;grid-row:1/span 2;width:88px!important;height:88px!important;margin:0!important;padding:0!important}
.author-block:has(>.status .expert)>.avatar img{width:88px!important;height:88px!important;max-width:none;border-radius:50%;object-fit:cover;object-position:center top;display:block;margin:0}
.author-block:has(>.status .expert)>.author-data{grid-column:2;grid-row:2;display:block!important;margin:0!important;padding:0!important;list-style:none}
.author-block:has(>.status .expert)>.author-data li{display:block!important;position:static!important;margin:0!important;padding:0!important;font-size:14px!important;line-height:1.6!important;color:#475467!important}
.author-block:has(>.status .expert)>.author-data li:before{content:none!important;display:none!important}
.author-block:has(>.status .expert)>.author-data li:first-child{font-size:20px!important;line-height:1.3!important;color:#10192D!important;margin-bottom:6px!important}
.author-block:has(>.status .expert)>.author-data li:first-child b{font-size:inherit!important;line-height:inherit!important;font-weight:600!important;color:inherit!important}
.author-block:has(>.status .expert)>.author-data li:nth-child(2),.author-block:has(>.status .expert)>.author-data li:nth-child(3){display:inline!important}
.author-block:has(>.status .expert)>.author-data li:nth-child(2):after{content:". "}
.author-block:has(>.status .expert)>.author-data li:last-child{display:block!important;margin-top:10px!important}
.author-block:has(>.status .expert)>.author-data li:last-child a{font-size:14px;color:#10192D!important;text-decoration:underline!important;text-underline-offset:3px;background:none!important}
@media (max-width:575px){.author-block:has(>.status .expert){grid-template-columns:1fr;row-gap:0;padding:20px!important}.author-block:has(>.status .expert)>.avatar{grid-column:1;grid-row:1;margin-bottom:14px!important}.author-block:has(>.status .expert)>.status{grid-column:1;grid-row:2}.author-block:has(>.status .expert)>.author-data{grid-column:1;grid-row:3}}
</style>
<?php }, 103 );
