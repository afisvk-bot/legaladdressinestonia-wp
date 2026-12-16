<?php
/** Шаблон страницы блога для превью lai-blog.php (?lai_blog=1..3). */
defined( 'ABSPATH' ) || exit;
$v    = lai_blog_variant();
$list = lai_blog_filtered();
$d    = lai_blog_data();
$l    = lai_blog_lang();
get_header(); ?>
<section class="blog lb lb--v<?php echo (int) $v; ?>">
	<div class="container content-page">
		<div class="row">
			<div class="col-12 head-title"><h1 class="h2 my-4"><?php echo esc_html( lai_blog_h1() ); ?></h1></div>
		</div>
	</div>
	<div class="lb-wrap">
		<div class="lb-head">
			<?php if ( function_exists( 'rank_math_the_breadcrumbs' ) ) rank_math_the_breadcrumbs(); ?>
			<?php $desc = lai_blog_topic() ? tag_description() : category_description(); if ( $desc ) echo '<p>' . esc_html( wp_strip_all_tags( $desc ) ) . '</p>'; ?>
		</div>
		<?php if ( 3 === $v ) : ?>
			<div class="lb-3col">
				<aside class="lb-side-wrap"><?php echo str_replace( '<ul>', '<p class="lb-side-t">' . esc_html( $d['ui'][ $l ]['topics'] ) . '</p><ul>', lai_blog_tabs( 'lb-side' ) ); ?></aside>
				<div class="lb-list">
					<?php foreach ( $list as $p ) echo lai_blog_card( $p, 'lb-card--row' ); ?>
					<?php if ( ! $list ) echo '<p class="lb-empty">' . esc_html( $d['ui'][ $l ]['empty'] ) . '</p>'; ?>
				</div>
			</div>
		<?php else : ?>
			<?php echo lai_blog_tabs( 1 === $v ? 'lb-pills' : ( 4 === $v && lai_tabs_variant() ? 'lb-t lb-t--' . lai_tabs_variant() : 'lb-under' ) ); ?>
			<script>(function(){var a=document.querySelector('.lb nav a[aria-current]');if(a&&a.closest('ul'))a.closest('ul').scrollLeft=Math.max(0,a.parentNode.offsetLeft-16);})();</script>
			<?php if ( 4 === $v ) : ?>
			<div class="lb-grid">
				<?php foreach ( $list as $p ) echo lai_card_html( $p, 'h2' ); ?>
			</div>
			<?php else : ?>
			<?php if ( 2 === $v && $list ) echo lai_blog_card( array_shift( $list ), 'lb-card--hero' ); ?>
			<div class="lb-grid">
				<?php foreach ( $list as $p ) echo lai_blog_card( $p ); ?>
			</div>
			<?php endif; ?>
			<?php if ( ! lai_blog_filtered() ) echo '<p class="lb-empty">' . esc_html( $d['ui'][ $l ]['empty'] ) . '</p>'; ?>
		<?php endif; ?>
	</div>
</section>
<?php get_footer();
