<?php
/** 404 template. @package Kosvix */
get_header();
?>
<main id="main" class="site-main"><div class="site-wrap"><div class="notice-empty"><p class="eyebrow">404</p><h1><?php esc_html_e( 'Kjo faqe nuk u gjet.', 'kosvix' ); ?></h1><p><?php esc_html_e( 'Provo kërkimin ose kthehu në ballinë.', 'kosvix' ); ?></p><?php get_search_form(); ?><p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kthehu në ballinë', 'kosvix' ); ?></a></p></div></div></main>
<?php get_footer(); ?>
