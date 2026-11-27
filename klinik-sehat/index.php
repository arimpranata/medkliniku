<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="ks-container ks-page">
	<h1><?php echo is_home() ? esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ?: 'Artikel kesehatan' ) : wp_kses_post( get_the_archive_title() ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<div class="ks-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/card' );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( array( 'prev_text' => 'Sebelumnya', 'next_text' => 'Berikutnya' ) ); ?>
	<?php else : ?>
		<p>Belum ada tulisan.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
