<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ks-container ks-page ks-prose' ); ?>>
		<h1><?php the_title(); ?></h1>
		<p class="ks-muted"><?php echo esc_html( get_the_date() ); ?></p>
		<?php the_post_thumbnail( 'large' ); ?>
		<?php the_content(); ?>
		<?php wp_link_pages(); ?>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php
endwhile;
get_footer();
