<?php
/**
 * Single news article.
 *
 * @package Kosvix
 */

get_header();
while ( have_posts() ) :
	the_post();
	$subtitle   = get_post_meta( get_the_ID(), '_kosvix_subtitle', true );
	$confidence = (float) get_post_meta( get_the_ID(), '_kosvix_confidence', true );
	$ai_used    = get_post_meta( get_the_ID(), '_kosvix_ai_generated', true ) || in_array( get_post_meta( get_the_ID(), '_kosvix_editorial_status', true ), array( 'ai_assisted', 'ai_generated' ), true );
	$sources    = kosvix_get_sources();
	$timeline   = kosvix_get_timeline();
	$credit     = get_post_meta( get_the_ID(), '_kosvix_image_credit', true );
	$category   = kosvix_primary_category();
	?>
	<main id="main" class="site-main">
		<article <?php post_class( 'site-wrap article-shell' ); ?>>
			<header class="article-header">
				<?php kosvix_category_pill(); ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( $subtitle ) : ?><p class="article-subtitle"><?php echo esc_html( $subtitle ); ?></p><?php elseif ( has_excerpt() ) : ?><p class="article-subtitle"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<?php kosvix_story_meta(); ?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="article-hero"><?php the_post_thumbnail( 'kosvix-lead', array( 'fetchpriority' => 'high' ) ); ?><?php if ( $credit ) : ?><figcaption class="image-caption"><?php echo esc_html( $credit ); ?></figcaption><?php endif; ?></figure>
			<?php endif; ?>

			<div class="article-layout">
				<div class="share-rail" aria-label="<?php esc_attr_e( 'Shpërndaje artikullin', 'kosvix' ); ?>">
					<a class="share-button" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( get_permalink() ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">f</a>
					<a class="share-button" href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode( get_permalink() ); ?>&text=<?php echo rawurlencode( get_the_title() ); ?>" target="_blank" rel="noopener noreferrer" aria-label="X">𝕏</a>
					<button class="share-button" type="button" data-copy-url aria-label="<?php esc_attr_e( 'Kopjo lidhjen', 'kosvix' ); ?>">↗</button>
				</div>

				<div>
					<div class="article-content"><?php the_content(); wp_link_pages(); ?></div>

					<?php if ( $ai_used || $confidence > 0 ) : ?>
						<section class="transparency-note" aria-labelledby="transparency-title">
							<h2 id="transparency-title"><?php esc_html_e( 'Transparenca editoriale', 'kosvix' ); ?></h2>
							<p><?php esc_html_e( 'Ky artikull është hulumtuar ose përgatitur me ndihmën e sistemit tonë lokal të redaksisë AI, bazuar në burime publike. Përmbajtja me rrezik të lartë kërkon miratim njerëzor para publikimit.', 'kosvix' ); ?></p>
							<?php if ( $confidence > 0 ) : ?><div class="confidence"><span><?php echo esc_html( number_format_i18n( $confidence, 0 ) ); ?>%</span><div class="confidence__bar" aria-hidden="true"><div class="confidence__fill" style="width:<?php echo esc_attr( min( 100, max( 0, $confidence ) ) ); ?>%"></div></div><span><?php esc_html_e( 'besueshmëri', 'kosvix' ); ?></span></div><?php endif; ?>
						</section>
					<?php endif; ?>

					<?php if ( $sources ) : ?>
						<section class="source-box" aria-labelledby="source-title"><h2 id="source-title"><?php esc_html_e( 'Burimet', 'kosvix' ); ?></h2><ol class="source-list">
							<?php foreach ( $sources as $source ) : ?><li><a href="<?php echo esc_url( $source['url'] ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( $source['name'] ?: wp_parse_url( $source['url'], PHP_URL_HOST ) ); ?></a></li><?php endforeach; ?>
						</ol></section>
					<?php endif; ?>

					<?php if ( $timeline ) : ?>
						<section class="timeline" aria-labelledby="timeline-title"><h2 id="timeline-title"><?php esc_html_e( 'Kronologjia e lajmit', 'kosvix' ); ?></h2><ol class="timeline__list">
							<?php foreach ( $timeline as $item ) : ?><li class="timeline__item"><time class="timeline__time"><?php echo esc_html( $item['time'] ); ?></time><span class="timeline__text"><?php echo esc_html( $item['text'] ); ?></span></li><?php endforeach; ?>
						</ol></section>
					<?php endif; ?>
				</div>

				<aside class="article-aside">
					<div class="sidebar-box"><h2><?php esc_html_e( 'Rreth artikullit', 'kosvix' ); ?></h2><ul><li><?php echo esc_html( get_the_author() ); ?></li><li><?php echo esc_html( sprintf( __( '%d min lexim', 'kosvix' ), max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) ) ) ); ?></li><?php if ( $category ) : ?><li><a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a></li><?php endif; ?></ul></div>
				</aside>
			</div>
		</article>

		<?php
		$related = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 4,
				'post__not_in'   => array( get_the_ID() ),
				'cat'            => $category ? $category->term_id : 0,
			)
		);
		if ( $related->have_posts() ) : ?>
			<section class="site-wrap section" aria-labelledby="related-title"><div class="section-heading"><h2 id="related-title"><?php esc_html_e( 'Artikuj të ngjashëm', 'kosvix' ); ?></h2></div><div class="story-grid"><?php while ( $related->have_posts() ) : $related->the_post(); get_template_part( 'template-parts/card', null, array( 'compact' => true ) ); endwhile; ?></div></section>
		<?php endif; wp_reset_postdata(); ?>
	</main>
	<?php
endwhile;
get_footer();
