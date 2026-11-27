<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-body">
	<div class="prose">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'post-item' ); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<h1>Belum ada tulisan</h1>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
