<?php
/** Page template. @package Kosvix */
get_header();
?>
<main id="main" class="site-main"><div class="site-wrap"><article class="page-content"><?php while ( have_posts() ) : the_post(); ?><p class="eyebrow"><?php esc_html_e( 'KOSVIX', 'kosvix' ); ?></p><h1><?php the_title(); ?></h1><div class="article-content"><?php the_content(); ?></div><?php endwhile; ?></article></div></main>
<?php get_footer(); ?>
