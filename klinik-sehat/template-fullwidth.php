<?php
/**
 * Template Name: Lebar Penuh
 * Template Post Type: page
 *
 * Tanpa judul dan batas lebar, cocok untuk halaman buatan Elementor.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	the_content();
endwhile;
get_footer();
