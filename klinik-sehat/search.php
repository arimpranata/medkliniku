<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="ks-container ks-page">
	<h1>Hasil pencarian: <?php echo esc_html( get_search_query() ); ?></h1>
	<?php get_search_form(); ?>
	<?php if ( have_posts() ) : ?>
		<div class="ks-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/card' );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p>Tidak ada hasil. Coba kata kunci lain.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
