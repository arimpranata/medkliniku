<?php
defined( 'ABSPATH' ) || exit;

/**
 * Enkripsi kolom sensitif (XChaCha20-Poly1305; sodium_compat ikut WordPress).
 *
 * Kunci diambil dari konstanta KLINIK_ENCRYPTION_KEY di wp-config.php. Sebelum
 * konstanta itu diatur, kunci acak disimpan di database agar plugin tetap jalan,
 * dan halaman Pengaturan meminta admin memindahkannya.
 */
class Klinik_Crypto {
	const PREFIX = 'k1:';

	private static $key   = null;
	private static $ready = null;

	private static function key() {
		if ( null === self::$key ) {
			$raw       = defined( 'KLINIK_ENCRYPTION_KEY' ) ? (string) KLINIK_ENCRYPTION_KEY : (string) get_option( 'klinik_fallback_key', '' );
			self::$key = '' === $raw ? '' : hash( 'sha256', $raw, true );
		}
		return self::$key;
	}

	public static function ensure_key() {
		if ( ! defined( 'KLINIK_ENCRYPTION_KEY' ) && ! get_option( 'klinik_fallback_key' ) ) {
			add_option( 'klinik_fallback_key', bin2hex( random_bytes( 32 ) ), '', 'no' );
			self::$key = null;
		}
		if ( ! get_option( 'klinik_key_check' ) && self::key() ) {
			add_option( 'klinik_key_check', self::encrypt( 'klinik-ok', 'check' ), '', 'no' );
		}
		self::$ready = null;
	}

	/** Benar hanya bila kunci aktif sama dengan kunci yang dipakai saat data dibuat. */
	public static function ready() {
		if ( null === self::$ready ) {
			try {
				self::$ready = '' !== self::key() && 'klinik-ok' === self::decrypt( (string) get_option( 'klinik_key_check' ), 'check' );
			} catch ( Exception $e ) {
				self::$ready = false;
			}
		}
		return self::$ready;
	}

	public static function uses_constant() {
		return defined( 'KLINIK_ENCRYPTION_KEY' );
	}

	public static function encrypt( $plain, $context ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		$nonce = random_bytes( 24 );
		$ct    = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $plain, $context, $nonce, self::key() );
		return self::PREFIX . base64_encode( $nonce . $ct );
	}

	/** @throws RuntimeException Bila data tidak dapat dibuka; jangan pernah diperlakukan sebagai data kosong. */
	public static function decrypt( $stored, $context ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 !== strpos( $stored, self::PREFIX ) ) {
			throw new RuntimeException( 'Format data terenkripsi tidak dikenal.' );
		}
		$raw   = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true );
		$plain = false;
		if ( false !== $raw && strlen( $raw ) > 24 ) {
			$plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $raw, 24 ), $context, substr( $raw, 0, 24 ), self::key() );
		}
		if ( false === $plain ) {
			throw new RuntimeException( 'Data tidak dapat didekripsi. Periksa kunci enkripsi.' );
		}
		return $plain;
	}

	/** Indeks buta: mencari kecocokan persis tanpa menyimpan nilai aslinya. */
	public static function blind_index( $value ) {
		return hash_hmac( 'sha256', 'idx|' . $value, self::key() );
	}
}
