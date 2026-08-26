<?php
/**
 * KOSVIX homepage.
 *
 * @package Kosvix
 */

get_header();
$latest = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 4,
		'ignore_sticky_posts' => true,
	)
);
?>
<main id="main" class="site-main">
	<div class="site-wrap">
		<?php if ( $latest->have_posts() ) : ?>
			<div class="hero-grid">
				<?php $latest->the_post(); ?>
				<article class="lead-story">
					<a class="lead-story__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php kosvix_post_thumbnail( 'kosvix-lead' ); ?></a>
					<div class="lead-story__content">
						<?php kosvix_category_pill(); ?>
						<h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
						<p class="lead-story__summary"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<?php kosvix_story_meta( null, true ); ?>
					</div>
				</article>
				<div class="hero-stack">
					<?php while ( $latest->have_posts() ) : $latest->the_post(); get_template_part( 'template-parts/card', null, array( 'compact' => true ) ); endwhile; ?>
				</div>
			</div>
		<?php else : get_template_part( 'template-parts/content', 'none' ); endif; wp_reset_postdata(); ?>

		<?php
		$most_read = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'meta_key'       => '_kosvix_views',
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'date_query'     => array( array( 'after' => '30 days ago' ) ),
			)
		);
		if ( $most_read->have_posts() ) :
		?>
		<section class="section" aria-labelledby="most-read-title">
			<div class="section-heading"><h2 id="most-read-title"><?php esc_html_e( 'Më të lexuarat', 'kosvix' ); ?></h2><span class="eyebrow"><?php esc_html_e( '30 ditët e fundit', 'kosvix' ); ?></span></div>
			<div class="ranked-list">
				<?php while ( $most_read->have_posts() ) : $most_read->the_post(); ?><article class="ranked-item"><div><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php kosvix_story_meta(); ?></div></article><?php endwhile; ?>
			</div>
		</section>
		<?php endif; wp_reset_postdata(); ?>

		<?php
		$sections = array(
			'politike'    => __( 'Politikë', 'kosvix' ),
			'ekonomi'     => __( 'Ekonomi', 'kosvix' ),
			'kosove'      => __( 'Kosovë', 'kosvix' ),
			'sport'       => __( 'Sport', 'kosvix' ),
			'teknologji'  => __( 'Teknologji', 'kosvix' ),
			'bote'        => __( 'Botë', 'kosvix' ),
			'opinione'    => __( 'Opinione', 'kosvix' ),
		);
		foreach ( $sections as $slug => $label ) :
			$category = get_category_by_slug( $slug );
			if ( ! $category ) { continue; }
			$section_query = new WP_Query(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					'cat'            => $category->term_id,
				)
			);
			if ( ! $section_query->have_posts() ) { continue; }
			?>
			<section class="section" aria-labelledby="section-<?php echo esc_attr( $slug ); ?>">
				<div class="section-heading"><h2 id="section-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></h2><a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php esc_html_e( 'Shiko të gjitha →', 'kosvix' ); ?></a></div>
				<div class="story-grid">
					<?php while ( $section_query->have_posts() ) : $section_query->the_post(); get_template_part( 'template-parts/card' ); endwhile; ?>
				</div>
			</section>
			<?php wp_reset_postdata(); ?>
		<?php endforeach; ?>
	</div>
</main>
<?php get_footer(); ?>
