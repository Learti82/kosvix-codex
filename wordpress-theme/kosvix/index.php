<?php
/** Main posts index. @package Kosvix */
get_header();
?>
<main id="main" class="site-main"><div class="site-wrap content-with-sidebar"><div>
	<header class="archive-header"><p class="eyebrow"><?php esc_html_e( 'KOSVIX', 'kosvix' ); ?></p><h1><?php esc_html_e( 'Lajmet e fundit', 'kosvix' ); ?></h1></header>
	<?php if ( have_posts() ) : ?><div class="archive-grid"><?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/card' ); endwhile; ?></div><?php the_posts_pagination(); else : get_template_part( 'template-parts/content', 'none' ); endif; ?>
</div><?php get_sidebar(); ?></div></main>
<?php get_footer(); ?>
