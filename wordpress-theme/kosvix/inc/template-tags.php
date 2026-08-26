<?php
/**
 * Reusable presentation helpers.
 *
 * @package Kosvix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kosvix_logo() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<img class="brand__image" src="<?php echo esc_url( KOSVIX_URI . '/assets/images/kosvix-logo.png' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	</a>
	<?php
}

function kosvix_primary_category( $post_id = null ) {
	$post_id    = $post_id ?: get_the_ID();
	$categories = get_the_category( $post_id );
	return ! empty( $categories ) ? $categories[0] : null;
}

function kosvix_category_pill( $post_id = null ) {
	$category = kosvix_primary_category( $post_id );
	if ( ! $category ) {
		return;
	}
	printf(
		'<a class="category-pill" href="%1$s">%2$s</a>',
		esc_url( get_category_link( $category ) ),
		esc_html( $category->name )
	);
}

function kosvix_story_meta( $post_id = null, $light = false ) {
	$post_id    = $post_id ?: get_the_ID();
	$updated    = get_the_modified_time( 'U', $post_id ) > get_the_time( 'U', $post_id ) + HOUR_IN_SECONDS;
	$source_num = count( kosvix_get_sources( $post_id ) );
	?>
	<div class="story-meta<?php echo $light ? ' story-meta--light' : ''; ?>">
		<span><?php echo esc_html( get_the_date( 'j M Y', $post_id ) ); ?></span>
		<span><?php echo esc_html( get_the_time( 'H:i', $post_id ) ); ?></span>
		<?php if ( $updated ) : ?>
			<span><?php esc_html_e( 'Përditësuar', 'kosvix' ); ?> <?php echo esc_html( get_the_modified_time( 'H:i', $post_id ) ); ?></span>
		<?php endif; ?>
		<?php if ( $source_num ) : ?>
			<span><?php echo esc_html( sprintf( _n( '%d burim', '%d burime', $source_num, 'kosvix' ), $source_num ) ); ?></span>
		<?php endif; ?>
	</div>
	<?php
}

function kosvix_post_thumbnail( $size = 'kosvix-card', $class = '' ) {
	if ( has_post_thumbnail() ) {
		the_post_thumbnail(
			$size,
			array(
				'class'   => $class,
				'loading' => 'lazy',
			)
		);
		return;
	}
	?>
	<div class="lead-story__placeholder" aria-hidden="true"></div>
	<?php
}

function kosvix_get_sources( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$sources = get_post_meta( $post_id, '_kosvix_sources', true );
	return is_array( $sources ) ? array_values( array_filter( $sources ) ) : array();
}

function kosvix_get_timeline( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$items   = get_post_meta( $post_id, '_kosvix_timeline', true );
	return is_array( $items ) ? array_values( array_filter( $items ) ) : array();
}

function kosvix_fallback_menu() {
	echo '<ul>';
	wp_list_categories(
		array(
			'title_li' => '',
			'number'   => 9,
			'orderby'  => 'name',
		)
	);
	echo '</ul>';
}
