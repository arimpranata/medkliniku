<?php
/** @var array $klinik_brand */
defined( 'ABSPATH' ) || exit;

$klinik_fs     = $klinik_brand['id'] ? Klinik_Settings::all( $klinik_brand['id'] ) : array();
$klinik_social = array_filter(
	array(
		'Situs web' => $klinik_fs['website'] ?? '',
		'Instagram' => $klinik_fs['instagram'] ?? '',
		'Facebook'  => $klinik_fs['facebook'] ?? '',
	)
);
$klinik_credit = Klinik_Portal::credit( $klinik_brand );
?>
<footer class="cf">
	<div class="cf-in">
		<div>
			<strong><?php echo esc_html( $klinik_brand['name'] ); ?></strong>
			<?php if ( ! empty( $klinik_fs['address'] ) ) : ?><p><?php echo nl2br( esc_html( $klinik_fs['address'] ) ); ?></p><?php endif; ?>
		</div>
		<div class="cf-links">
			<?php foreach ( $klinik_social as $klinik_label => $klinik_url ) : ?>
				<a href="<?php echo esc_url( $klinik_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $klinik_label ); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( Klinik_Portal::login_url( $klinik_brand['slug'] ) ); ?>">Masuk</a>
			<?php if ( get_privacy_policy_url() ) : ?><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Kebijakan Privasi</a><?php endif; ?>
		</div>
		<p class="cf-emergency"><strong>Gawat darurat?</strong> Segera ke IGD terdekat atau hubungi 119.</p>
	</div>
	<?php if ( $klinik_credit ) : ?><p class="cf-credit"><?php echo esc_html( $klinik_credit ); ?></p><?php endif; ?>
</footer>
