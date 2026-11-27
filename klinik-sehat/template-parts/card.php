<?php defined( 'ABSPATH' ) || exit; ?>
<article <?php post_class( 'ks-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium_large' ); ?></a>
	<?php endif; ?>
	<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
	<p class="ks-muted"><?php echo esc_html( get_the_date() ); ?></p>
	<?php the_excerpt(); ?>
</article>
