<?php
defined( 'ABSPATH' ) || exit;

/**
 * Kabupaten/kota dan kecamatan di Provinsi Bali (9 kabupaten/kota, 57 kecamatan).
 * Dipakai form pasien agar alamat dipilih, bukan diketik.
 *
 * @return array<string,string[]>
 */
function klinik_bali_regions() {
	return array(
		'Kota Denpasar'        => array( 'Denpasar Barat', 'Denpasar Selatan', 'Denpasar Timur', 'Denpasar Utara' ),
		'Kabupaten Badung'     => array( 'Abiansemal', 'Kuta', 'Kuta Selatan', 'Kuta Utara', 'Mengwi', 'Petang' ),
		'Kabupaten Bangli'     => array( 'Bangli', 'Kintamani', 'Susut', 'Tembuku' ),
		'Kabupaten Buleleng'   => array( 'Banjar', 'Buleleng', 'Busungbiu', 'Gerokgak', 'Kubutambahan', 'Sawan', 'Seririt', 'Sukasada', 'Tejakula' ),
		'Kabupaten Gianyar'    => array( 'Blahbatuh', 'Gianyar', 'Payangan', 'Sukawati', 'Tampaksiring', 'Tegallalang', 'Ubud' ),
		'Kabupaten Jembrana'   => array( 'Jembrana', 'Melaya', 'Mendoyo', 'Negara', 'Pekutatan' ),
		'Kabupaten Karangasem' => array( 'Abang', 'Bebandem', 'Karangasem', 'Kubu', 'Manggis', 'Rendang', 'Selat', 'Sidemen' ),
		'Kabupaten Klungkung'  => array( 'Banjarangkan', 'Dawan', 'Klungkung', 'Nusa Penida' ),
		'Kabupaten Tabanan'    => array( 'Baturiti', 'Kediri', 'Kerambitan', 'Marga', 'Penebel', 'Pupuan', 'Selemadeg', 'Selemadeg Barat', 'Selemadeg Timur', 'Tabanan' ),
	);
}
