<?php
/**
 * Site header.
 *
 * @package Kosvix
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#main"><?php esc_html_e( 'Kalo te përmbajtja', 'kosvix' ); ?></a>
<div class="topline">
	<div class="site-wrap topline__inner">
		<span class="topline__date"><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></span>
		<div class="topline__links"><a href="<?php echo esc_url( home_url( '/rreth-nesh/' ) ); ?>"><?php esc_html_e( 'Rreth nesh', 'kosvix' ); ?></a><a href="<?php echo esc_url( home_url( '/kontakti/' ) ); ?>"><?php esc_html_e( 'Kontakti', 'kosvix' ); ?></a></div>
	</div>
</div>
<header class="site-header">
	<div class="site-wrap masthead">
		<?php kosvix_logo(); ?>
		<nav id="primary-menu" class="primary-nav" aria-label="<?php esc_attr_e( 'Navigimi kryesor', 'kosvix' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => 'kosvix_fallback_menu', 'depth' => 2 ) ); ?>
		</nav>
		<div class="header-actions">
			<button class="search-toggle" type="button" aria-controls="site-search" aria-expanded="false"><span aria-hidden="true">⌕</span><span class="screen-reader-text"><?php esc_html_e( 'Kërko', 'kosvix' ); ?></span></button>
			<button class="menu-toggle" type="button" aria-controls="primary-menu" aria-expanded="false"><span aria-hidden="true">☰</span><span class="screen-reader-text"><?php esc_html_e( 'Hap menunë', 'kosvix' ); ?></span></button>
		</div>
	</div>
	<div id="site-search" class="search-panel"><div class="site-wrap"><?php get_search_form(); ?></div></div>
</header>
<?php
$breaking = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => '_kosvix_breaking',
		'meta_value'     => '1',
		'no_found_rows'  => true,
	)
);
if ( $breaking->have_posts() ) :
	$breaking->the_post();
	?>
	<div class="breaking"><div class="site-wrap breaking__inner"><span class="breaking__label">LIVE</span><a class="breaking__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a><span class="breaking__time"><?php echo esc_html( get_the_modified_time( 'H:i' ) ); ?></span></div></div>
	<?php
	wp_reset_postdata();
endif;
?>
