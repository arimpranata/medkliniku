<?php
defined( 'ABSPATH' ) || exit;

global $wpdb;
$klinik_rows  = Klinik_Clinics::all();
$klinik_load  = $wpdb->get_results( 'SELECT clinic_id, COUNT(*) AS n FROM ' . klinik_table( 'patients' ) . ' GROUP BY clinic_id', OBJECT_K );
$klinik_staff = get_users( array( 'role__in' => array( 'klinik_pengelola', 'klinik_resepsionis', 'klinik_perawat', 'klinik_dokter' ) ) );
$klinik_open  = static function ( $id, $target, $label, $icon ) {
	?>
	<form method="post">
		<?php Klinik_Admin::form_fields( 'open_clinic' ); ?>
		<input type="hidden" name="clinic_id" value="<?php echo (int) $id; ?>">
		<input type="hidden" name="target" value="<?php echo esc_attr( $target ); ?>">
		<button class="k-btn"><?php echo Klinik_Portal::icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};
?>
<header class="k-head">
	<div><h1>Daftar Klinik</h1><p><?php echo count( $klinik_rows ); ?> klinik</p></div>
	<div class="k-viewbar" role="group" aria-label="Tampilan daftar">
		<button type="button" class="k-btn" data-view-set="list" aria-pressed="true"><?php echo Klinik_Portal::icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>List</button>
		<button type="button" class="k-btn" data-view-set="grid" aria-pressed="false"><?php echo Klinik_Portal::icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Thumbnail</button>
	</div>
</header>
<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
	<div class="k-card k-warn-card">URL khusus butuh permalink selain “Plain”. Ubah di wp-admin: Pengaturan → Permalink.</div>
<?php endif; ?>

<div class="k-clinics" data-clinics data-view="list">
	<?php foreach ( $klinik_rows as $c ) : ?>
		<?php
		$klinik_count = count(
			array_filter(
				$klinik_staff,
				static function ( $u ) use ( $c ) {
					return in_array( $c['id'], Klinik_Clinics::user_ids( $u->ID ), true );
				}
			)
		);
		$klinik_home  = Klinik_Portal::clinic_home_url( $c['slug'] );
		$klinik_brand = Klinik_Portal::brand( $c['id'] );
		$klinik_own   = (string) Klinik_Settings::get( 'logo_url', $c['id'] );
		$klinik_short = preg_replace( '#^https?://#', '', untrailingslashit( $klinik_home ) );
		?>
		<article class="k-cl" style="--c:<?php echo esc_attr( $klinik_brand['accent'] ); ?>;--c-on:<?php echo esc_attr( $klinik_brand['on'] ); ?>">
			<form method="post" enctype="multipart/form-data" class="k-cl-logo">
				<?php Klinik_Admin::form_fields( 'set_clinic_logo' ); ?>
				<input type="hidden" name="clinic_id" value="<?php echo (int) $c['id']; ?>">
				<label title="Ganti logo">
					<?php if ( $klinik_own ) : ?>
						<img src="<?php echo esc_url( $klinik_own ); ?>" alt="">
					<?php else : ?>
						<span class="k-cl-initial"><?php echo esc_html( strtoupper( mb_substr( $c['name'], 0, 1 ) ) ); ?></span>
					<?php endif; ?>
					<span class="k-cl-change">Ganti</span>
					<input class="screen-reader" type="file" name="clinic_logo" accept="image/png,image/jpeg,image/webp" aria-label="Ganti logo <?php echo esc_attr( $c['name'] ); ?>" data-autosubmit>
				</label>
			</form>
			<div class="k-cl-main">
				<h2><?php echo esc_html( $c['name'] ); ?></h2>
				<a class="k-cl-url" href="<?php echo esc_url( $klinik_home ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $klinik_short ); ?></a>
			</div>
			<div class="k-cl-meta">
				<span><strong><?php echo (int) ( $klinik_load[ $c['id'] ]->n ?? 0 ); ?></strong> pasien</span>
				<span><strong><?php echo (int) $klinik_count; ?></strong> staf</span>
				<span class="k-badge <?php echo $c['is_active'] ? 'is-done' : 'is-danger'; ?>"><?php echo $c['is_active'] ? 'Aktif' : 'Nonaktif'; ?></span>
			</div>
			<div class="k-cl-actions">
				<?php
				$klinik_open( $c['id'], 'klinik-pengaturan', 'Pengaturan', 'gear' );
				$klinik_open( $c['id'], 'klinik-pengguna', 'Pengguna', 'users' );
				?>
			</div>
			<details class="k-cl-more">
				<summary>Tautan dan opsi</summary>
				<div class="k-home-url">
					<span class="k-mono"><?php echo esc_html( $klinik_home ); ?></span>
					<a class="k-btn k-btn-primary" href="<?php echo esc_url( $klinik_home ); ?>" target="_blank" rel="noopener">Buka</a>
					<button type="button" class="k-btn" data-copy="<?php echo esc_attr( $klinik_home ); ?>">Salin</button>
				</div>
				<div class="k-link-btns">
					<?php foreach ( Klinik_Portal::clinic_links( $c['slug'] ) as $klinik_link ) : ?>
						<a class="k-link-btn" href="<?php echo esc_url( $klinik_link['url'] ); ?>" target="_blank" rel="noopener"><?php echo Klinik_Portal::icon( $klinik_link['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $klinik_link['label'] ); ?></span></a>
					<?php endforeach; ?>
				</div>
				<form method="post" class="k-inline">
					<?php Klinik_Admin::form_fields( 'set_clinic_slug' ); ?>
					<input type="hidden" name="clinic_id" value="<?php echo (int) $c['id']; ?>">
					<label for="k-slug-<?php echo (int) $c['id']; ?>"><?php echo esc_html( trailingslashit( home_url() ) ); ?></label>
					<input id="k-slug-<?php echo (int) $c['id']; ?>" name="clinic_slug" value="<?php echo esc_attr( $c['slug'] ); ?>" required>
					<button class="k-btn">Simpan alamat</button>
				</form>
				<small class="k-muted">Tautan lama berhenti bekerja setelah alamat diubah.</small>
				<form method="post">
					<?php Klinik_Admin::form_fields( 'set_clinic_active' ); ?>
					<input type="hidden" name="clinic_id" value="<?php echo (int) $c['id']; ?>">
					<input type="hidden" name="active" value="<?php echo $c['is_active'] ? 0 : 1; ?>">
					<button class="k-btn k-btn-ghost" data-confirm="Ubah status klinik ini? Data tetap tersimpan, tetapi klinik nonaktif tidak menerima pendaftaran."><?php echo $c['is_active'] ? 'Nonaktifkan klinik' : 'Aktifkan klinik'; ?></button>
				</form>
			</details>
		</article>
	<?php endforeach; ?>
</div>

<form method="post" class="k-card">
	<h2>Tambah klinik</h2>
	<?php Klinik_Admin::form_fields( 'add_clinic' ); ?>
	<div class="klinik-grid">
		<div class="klinik-field"><label for="k-name">Nama klinik</label><input id="k-name" name="clinic_label" required></div>
		<div class="klinik-field"><label for="k-prefix">Awalan nomor RM</label><input id="k-prefix" name="mrn_prefix" value="RM-"></div>
	</div>
	<div class="k-formbar"><button class="k-btn k-btn-primary">Tambah klinik</button></div>
</form>
<?php do_action( 'klinik_clinics_after' ); ?>
