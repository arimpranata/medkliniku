<?php
defined( 'ABSPATH' ) || exit;

$klinik_key   = Klinik_Portal::key();
$klinik_user  = wp_get_current_user();
$klinik_brand = Klinik_Portal::current_brand();
$klinik_tv    = 'antrean' === $klinik_key && Klinik_Portal::clinic_from_request();
$klinik_site  = in_array( $klinik_key, array( 'klinik', 'register', 'status' ), true );
$klinik_bare  = $klinik_tv || $klinik_site || in_array( $klinik_key, array( 'masuk', 'daftar' ), true );
$klinik_staff = 'staff' === $klinik_key;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ( $klinik_brand['logo'] ) : ?>
	<link rel="icon" href="<?php echo esc_url( $klinik_brand['logo'] ); ?>">
<?php endif; ?>
<meta name="theme-color" content="<?php echo esc_attr( $klinik_brand['accent'] ); ?>">
<?php wp_head(); ?>
</head>
<body class="klinik-app klinik-app-<?php echo esc_attr( $klinik_key ); ?><?php echo $klinik_tv ? ' klinik-tv' : ''; ?>">
<?php wp_body_open(); ?>
<?php if ( ! $klinik_bare && ! $klinik_staff ) : ?>
<header class="app-top">
	<a class="app-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( $klinik_brand['logo'] ) : ?><img src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
		<span><?php echo esc_html( $klinik_brand['name'] ); ?></span>
	</a>
	<nav aria-label="Menu" class="app-nav">
		<a href="<?php echo esc_url( klinik_page_url( 'antrean', $klinik_brand['slug'] ) ); ?>" target="_blank" rel="noopener">Layar antrean</a>
		<?php if ( $klinik_user->exists() ) : ?>
			<span class="app-user"><?php echo esc_html( $klinik_user->display_name ); ?></span>
			<a href="<?php echo esc_url( wp_logout_url( Klinik_Portal::login_url( $klinik_brand['slug'] ) ) ); ?>">Keluar</a>
		<?php else : ?>
			<a href="<?php echo esc_url( Klinik_Portal::login_url( $klinik_brand['slug'] ) ); ?>">Masuk</a>
		<?php endif; ?>
	</nav>
</header>
<?php endif; ?>
<?php if ( $klinik_staff ) : ?>
<div class="app-shell">
<aside class="app-side">
	<a class="side-brand" href="<?php echo esc_url( Klinik_Admin::url( 'klinik' ) ); ?>">
		<?php if ( $klinik_brand['logo'] ) : ?><img src="<?php echo esc_url( $klinik_brand['logo'] ); ?>" alt=""><?php endif; ?>
		<span><?php echo esc_html( $klinik_brand['name'] ); ?></span>
	</a>
	<nav class="side-nav" aria-label="Menu utama">
		<?php $klinik_here = Klinik_Admin::current_page(); ?>
		<?php foreach ( Klinik_Admin::PAGES as $klinik_p ) : ?>
			<?php if ( current_user_can( $klinik_p[1] ) ) : ?>
				<a class="<?php echo $klinik_here === $klinik_p[2] ? 'is-active' : ''; ?>" <?php echo $klinik_here === $klinik_p[2] ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( Klinik_Admin::url( $klinik_p[2] ) ); ?>"><?php echo Klinik_Portal::icon( $klinik_p[4] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $klinik_p[0] ); ?></span></a>
			<?php endif; ?>
		<?php endforeach; ?>
		<a href="<?php echo esc_url( klinik_page_url( 'antrean', $klinik_brand['slug'] ) ); ?>" target="_blank" rel="noopener"><?php echo Klinik_Portal::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Layar antrean</span></a>
	</nav>
	<div class="side-foot">
		<span><?php echo esc_html( $klinik_user->display_name ); ?></span>
		<a href="<?php echo esc_url( wp_logout_url( Klinik_Portal::login_url( $klinik_brand['slug'] ) ) ); ?>"><?php echo Klinik_Portal::icon( 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Keluar</span></a>
	</div>
</aside>
<?php endif; ?>
<?php
if ( $klinik_site ) {
	include KLINIK_DIR . 'templates/clinic-nav.php';
}
?>
<main class="<?php echo $klinik_bare ? 'app-bare' : 'app-main'; ?>">
	<?php
	if ( in_array( $klinik_key, array( 'staff', 'pasien' ), true ) ) {
		echo Klinik_Portal::welcome_html( $klinik_brand ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( 'staff' === $klinik_key ) {
		Klinik_Admin::portal_notices();
		$klinik_def = Klinik_Admin::page_def( Klinik_Admin::current_page() );
		call_user_func( array( 'Klinik_Admin', $klinik_def[3] ) );
	} else {
		include KLINIK_DIR . 'templates/' . $klinik_key . '.php';
	}
	?>
</main>
<?php
if ( $klinik_site ) {
	include KLINIK_DIR . 'templates/clinic-foot.php';
}
?>
<?php if ( $klinik_staff ) : ?></div><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
