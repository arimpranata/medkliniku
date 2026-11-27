<?php
/**
 * Bingkai halaman masuk dan daftar.
 *
 * @var array    $klinik_brand
 * @var callable $klinik_body Mencetak isi panel.
 */
defined( 'ABSPATH' ) || exit;

$klinik_bg = $klinik_brand['bg'] ? ' style="background-image:url(' . esc_url( $klinik_brand['bg'] ) . ')"' : '';
?>
<div class="auth-split">
	<aside class="auth-brand<?php echo $klinik_brand['bg'] ? ' has-image' : ''; ?>"<?php echo $klinik_bg; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="auth-brand-inner">
			<?php if ( $klinik_brand['logo'] ) : ?><img class="auth-logo" src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt="<?php echo esc_attr( $klinik_brand['name'] ); ?>"><?php endif; ?>
			<p class="auth-brand-title"><?php echo esc_html( $klinik_brand['title'] ); ?></p>
			<?php if ( $klinik_brand['text'] ?: $klinik_brand['tagline'] ) : ?>
				<p class="auth-brand-text"><?php echo esc_html( $klinik_brand['text'] ?: $klinik_brand['tagline'] ); ?></p>
			<?php endif; ?>
		</div>
	</aside>
	<section class="auth-panel">
		<div class="auth-box">
			<?php if ( $klinik_brand['logo'] ) : ?><img class="auth-logo-sm" src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
			<?php $klinik_body(); ?>
		</div>
		<footer class="auth-foot">
			<?php if ( $klinik_brand['slug'] ) : ?>
				<a href="<?php echo esc_url( Klinik_Portal::clinic_home_url( $klinik_brand['slug'] ) ); ?>">‹ Kembali ke <?php echo esc_html( $klinik_brand['name'] ); ?></a>
			<?php else : ?>
				<a href="<?php echo esc_url( klinik_page_url( 'akses' ) ); ?>">Semua tautan</a>
			<?php endif; ?>
			<?php if ( get_privacy_policy_url() ) : ?><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Kebijakan Privasi</a><?php endif; ?>
			<span><?php echo esc_html( Klinik_Portal::credit( $klinik_brand ) ); ?></span>
		</footer>
	</section>
</div>
