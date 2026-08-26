<?php
/** Story card. @package Kosvix */
$card_class = $args['class'] ?? '';
?>
<article <?php post_class( 'story-card ' . $card_class ); ?>>
	<a class="story-card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php kosvix_post_thumbnail( 'kosvix-card' ); ?></a>
	<div class="story-card__body">
		<?php kosvix_category_pill(); ?>
		<h3 class="story-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if ( empty( $args['compact'] ) ) : ?><p class="story-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
		<?php kosvix_story_meta(); ?>
	</div>
</article>
