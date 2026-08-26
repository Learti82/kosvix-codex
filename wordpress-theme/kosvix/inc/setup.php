<?php
/**
 * Theme setup, assets, menus, and widgets.
 *
 * @package Kosvix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kosvix_setup() {
	load_theme_textdomain( 'kosvix', KOSVIX_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 90,
			'width'       => 300,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_image_size( 'kosvix-lead', 1280, 760, true );
	add_image_size( 'kosvix-card', 720, 460, true );
	add_image_size( 'kosvix-thumb', 320, 220, true );

	register_nav_menus(
		array(
			'primary' => __( 'Navigimi kryesor', 'kosvix' ),
			'footer'  => __( 'Navigimi në fund', 'kosvix' ),
			'legal'   => __( 'Lidhjet ligjore', 'kosvix' ),
		)
	);
}
add_action( 'after_setup_theme', 'kosvix_setup' );

function kosvix_assets() {
	wp_enqueue_style( 'kosvix-style', get_stylesheet_uri(), array(), KOSVIX_VERSION );
	wp_enqueue_script( 'kosvix-main', KOSVIX_URI . '/assets/js/main.js', array(), KOSVIX_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'kosvix_assets' );

function kosvix_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Anësorja e arkivit', 'kosvix' ),
			'id'            => 'archive-sidebar',
			'before_widget' => '<section id="%1$s" class="sidebar-box widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2>',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'kosvix_widgets_init' );

function kosvix_excerpt_length() {
	return 22;
}
add_filter( 'excerpt_length', 'kosvix_excerpt_length', 99 );

function kosvix_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'kosvix_excerpt_more' );

function kosvix_body_classes( $classes ) {
	if ( is_singular( 'post' ) ) {
		$classes[] = 'kosvix-article';
	}
	return $classes;
}
add_filter( 'body_class', 'kosvix_body_classes' );

/** Count anonymous article views without cookies or personal data. */
function kosvix_count_article_view() {
	if ( ! is_singular( 'post' ) || is_admin() || is_preview() ) {
		return;
	}
	$post_id = get_queried_object_id();
	$views   = (int) get_post_meta( $post_id, '_kosvix_views', true );
	update_post_meta( $post_id, '_kosvix_views', $views + 1 );
}
add_action( 'template_redirect', 'kosvix_count_article_view' );
