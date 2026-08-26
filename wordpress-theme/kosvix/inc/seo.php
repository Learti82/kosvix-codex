<?php
/**
 * Lightweight SEO and structured data. Automatically yields to major SEO plugins.
 *
 * @package Kosvix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kosvix_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

function kosvix_meta_description() {
	if ( is_singular() ) {
		$description = get_post_meta( get_the_ID(), '_kosvix_subtitle', true );
		if ( ! $description ) {
			$description = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 28 );
		}
		return $description;
	}
	if ( is_category() || is_tax() ) {
		return wp_strip_all_tags( term_description() );
	}
	return get_bloginfo( 'description' );
}

function kosvix_output_meta() {
	if ( kosvix_has_seo_plugin() ) {
		return;
	}
	$description = kosvix_meta_description();
	$title       = wp_get_document_title();
	$url         = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	$image       = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( get_the_ID(), 'full' ) : KOSVIX_URI . '/assets/images/kosvix-logo.png';
	$type        = is_singular( 'post' ) ? 'article' : 'website';
	?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>">
	<link rel="canonical" href="<?php echo esc_url( $url ); ?>">
	<meta property="og:locale" content="sq_AL">
	<meta property="og:type" content="<?php echo esc_attr( $type ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:url" content="<?php echo esc_url( $url ); ?>">
	<meta property="og:site_name" content="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $image ); ?>">
	<?php
}
add_action( 'wp_head', 'kosvix_output_meta', 1 );

function kosvix_schema_data() {
	$site_url = home_url( '/' );
	$logo     = has_custom_logo() ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : KOSVIX_URI . '/assets/images/kosvix-logo.png';
	$graph    = array(
		array(
			'@type' => 'Organization',
			'@id'   => $site_url . '#organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => $site_url,
			'logo'  => array( '@type' => 'ImageObject', 'url' => $logo ),
		),
		array(
			'@type'           => 'WebSite',
			'@id'             => $site_url . '#website',
			'url'             => $site_url,
			'name'            => get_bloginfo( 'name' ),
			'inLanguage'      => 'sq-AL',
			'publisher'       => array( '@id' => $site_url . '#organization' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => home_url( '/?s={search_term_string}' ) ),
				'query-input' => 'required name=search_term_string',
			),
		),
	);

	if ( is_singular( 'post' ) ) {
		$category = kosvix_primary_category();
		$article  = array(
			'@type'            => 'NewsArticle',
			'@id'              => get_permalink() . '#article',
			'mainEntityOfPage' => get_permalink(),
			'headline'         => get_the_title(),
			'description'      => kosvix_meta_description(),
			'datePublished'    => get_the_date( DATE_W3C ),
			'dateModified'     => get_the_modified_date( DATE_W3C ),
			'inLanguage'       => 'sq-AL',
			'isAccessibleForFree' => true,
			'publisher'        => array( '@id' => $site_url . '#organization' ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name' ),
				'url'   => get_author_posts_url( (int) get_the_author_meta( 'ID' ) ),
			),
		);
		if ( has_post_thumbnail() ) {
			$article['image'] = array( get_the_post_thumbnail_url( get_the_ID(), 'full' ) );
		}
		if ( $category ) {
			$article['articleSection'] = $category->name;
		}
		$graph[] = $article;
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array_values(
				array_filter(
					array(
						array( '@type' => 'ListItem', 'position' => 1, 'name' => __( 'Ballina', 'kosvix' ), 'item' => $site_url ),
						$category ? array( '@type' => 'ListItem', 'position' => 2, 'name' => $category->name, 'item' => get_category_link( $category ) ) : null,
						array( '@type' => 'ListItem', 'position' => $category ? 3 : 2, 'name' => get_the_title(), 'item' => get_permalink() ),
					)
				)
			),
		);
	}

	return array( '@context' => 'https://schema.org', '@graph' => $graph );
}

function kosvix_output_schema() {
	if ( kosvix_has_seo_plugin() ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( kosvix_schema_data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'kosvix_output_schema', 20 );

function kosvix_news_sitemap_rewrite() {
	add_rewrite_rule( '^news-sitemap\.xml$', 'index.php?kosvix_news_sitemap=1', 'top' );
}
add_action( 'init', 'kosvix_news_sitemap_rewrite' );

function kosvix_news_sitemap_query_var( $vars ) {
	$vars[] = 'kosvix_news_sitemap';
	return $vars;
}
add_filter( 'query_vars', 'kosvix_news_sitemap_query_var' );

function kosvix_render_news_sitemap() {
	if ( ! get_query_var( 'kosvix_news_sitemap' ) ) {
		return;
	}
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'date_query'     => array( array( 'after' => '2 days ago' ) ),
		)
	);
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	echo '<?xml version="1.0" encoding="UTF-8"?>';
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';
	foreach ( $posts as $post ) {
		echo '<url><loc>' . esc_url( get_permalink( $post ) ) . '</loc><news:news><news:publication><news:name>' . esc_html( get_bloginfo( 'name' ) ) . '</news:name><news:language>sq</news:language></news:publication><news:publication_date>' . esc_html( get_the_date( DATE_W3C, $post ) ) . '</news:publication_date><news:title>' . esc_html( get_the_title( $post ) ) . '</news:title></news:news></url>';
	}
	echo '</urlset>';
	exit;
}
add_action( 'template_redirect', 'kosvix_render_news_sitemap' );

function kosvix_flush_rewrite_on_switch() {
	kosvix_news_sitemap_rewrite();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'kosvix_flush_rewrite_on_switch' );
