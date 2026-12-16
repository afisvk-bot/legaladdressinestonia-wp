<?php
/** Шаблон страницы блога для превью lai-blog.php (?lai_blog=1..3). */
defined( 'ABSPATH' ) || exit;
$v    = lai_blog_variant();
$list = lai_blog_filtered();
$d    = lai_blog_data();
$l    = lai_blog_lang();
get_header(); ?>
<?php
$hv    = lai_head_variant();
$desc  = wp_strip_all_tags( (string) ( lai_blog_topic() ? tag_description() : category_description() ) );
$sub   = $desc ?: ( lai_blog_topic() ? '' : (string) ( $d['ui'][ $l ]['sub'] ?? '' ) );
$crumb = function () { if ( function_exists( 'rank_math_the_breadcrumbs' ) ) rank_math_the_breadcrumbs(); };
$meta  = count( $list ) . ' ' . ( $d['ui'][ $l ]['n'] ?? '' );
?>
<section class="blog lb lb--v<?php echo (int) $v; ?> lb-h<?php echo (int) $hv; ?>">
	<?php if ( 2 === $hv ) : ?>
	<div class="lb-wrap lb-h2-top">
		<?php $crumb(); ?>
		<h1 class="lb-h1"><?php echo esc_html( lai_blog_h1() ); ?></h1>
		<?php if ( $sub ) echo '<p class="lb-sub">' . esc_html( $sub ) . '</p>'; ?>
	</div>
	<?php else : ?>
	<div class="container content-page">
		<div class="row">
			<div class="col-12 head-title">
				<?php if ( $hv ) { echo '<div class="lb-hcrumb">'; $crumb(); echo '</div>'; } ?>
				<h1 class="h2 my-4"><?php echo esc_html( lai_blog_h1() ); ?></h1>
				<?php if ( $hv && $sub ) echo '<p class="lb-sub">' . esc_html( $sub ) . '</p>'; ?>
				<?php if ( 1 === $hv ) echo '<p class="lb-meta-c">' . esc_html( $meta ) . '</p>'; ?>
				<?php if ( 3 === $hv ) echo lai_blog_tabs( 'lb-t lb-t--' . lai_tabs_variant() ); ?>
			</div>
		</div>
	</div>
	<?php endif; ?>
	<div class="lb-wrap">
		<?php if ( ! $hv ) : ?>
		<div class="lb-head">
			<?php $crumb(); ?>
			<?php if ( $desc ) echo '<p>' . esc_html( $desc ) . '</p>'; ?>
		</div>
		<?php endif; ?>
		<?php if ( 3 === $v ) : ?>
			<div class="lb-3col">
				<aside class="lb-side-wrap"><?php echo str_replace( '<ul>', '<p class="lb-side-t">' . esc_html( $d['ui'][ $l ]['topics'] ) . '</p><ul>', lai_blog_tabs( 'lb-side' ) ); ?></aside>
				<div class="lb-list">
					<?php foreach ( $list as $p ) echo lai_blog_card( $p, 'lb-card--row' ); ?>
					<?php if ( ! $list ) echo '<p class="lb-empty">' . esc_html( $d['ui'][ $l ]['empty'] ) . '</p>'; ?>
				</div>
			</div>
		<?php else : ?>
			<?php if ( 3 !== $hv ) echo lai_blog_tabs( 1 === $v ? 'lb-pills' : ( 4 === $v && lai_tabs_variant() ? 'lb-t lb-t--' . lai_tabs_variant() : 'lb-under' ) ); ?>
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
