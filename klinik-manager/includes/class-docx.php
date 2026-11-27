<?php
defined( 'ABSPATH' ) || exit;

/**
 * Mengisi template Word (.docx) tanpa mengubah tata letaknya.
 *
 * Template memakai penanda {{nama}} di dalam satu <w:t>. Baris tabel yang memuat
 * penanda {{r.kolom}} digandakan untuk setiap baris data; beberapa baris berurutan
 * yang memuat {{r.…}} digandakan sebagai satu kelompok. Penanda yang tidak punya
 * nilai dikosongkan.
 */
class Klinik_Docx {

	/**
	 * @param string $template Path file .docx.
	 * @param array  $vars     nama => nilai.
	 * @param array  $rows     Daftar baris untuk penanda {{r.…}}.
	 * @param int    $min_rows Jumlah baris minimal (baris kosong ditambahkan agar tampilan sama dengan formulir kertas).
	 * @return string|WP_Error Isi file .docx.
	 */
	public static function fill( $template, array $vars, array $rows = array(), $min_rows = 0 ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'klinik_zip', 'Server belum mendukung ZipArchive. Minta penyedia hosting mengaktifkan ekstensi PHP zip.' );
		}
		if ( ! is_readable( $template ) ) {
			return new WP_Error( 'klinik_template', 'Template laporan tidak ditemukan.' );
		}
		$tmp = self::tmp( 'klinik-docx' );
		copy( $template, $tmp );
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp ) ) {
			wp_delete_file( $tmp );
			return new WP_Error( 'klinik_template', 'Template laporan tidak bisa dibuka.' );
		}
		while ( count( $rows ) < $min_rows ) {
			$rows[] = array( 'no' => count( $rows ) + 1 );
		}
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$name = $zip->getNameIndex( $i );
			if ( ! preg_match( '#^word/(document|header\d*|footer\d*)\.xml$#', $name ) ) {
				continue;
			}
			$xml = $zip->getFromIndex( $i );
			if ( false === strpos( $xml, '{{' ) ) {
				continue;
			}
			$xml = self::rows( $xml, $rows );
			$xml = self::replace( $xml, $vars );
			$zip->addFromString( $name, $xml );
		}
		$zip->close();
		$out = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $tmp );
		return $out;
	}

	/** Gandakan kelompok baris tabel yang memuat {{r.…}}. */
	private static function rows( $xml, array $rows ) {
		if ( false === strpos( $xml, '{{r.' ) ) {
			return $xml;
		}
		preg_match_all( '#<w:tr[ >].*?</w:tr>#s', $xml, $m, PREG_OFFSET_CAPTURE );
		$group = array();
		foreach ( $m[0] as $tr ) {
			if ( false !== strpos( $tr[0], '{{r.' ) ) {
				$group[] = $tr;
			} elseif ( $group ) {
				break;
			}
		}
		if ( ! $group ) {
			return $xml;
		}
		$start = $group[0][1];
		$last  = end( $group );
		$end   = $last[1] + strlen( $last[0] );
		$block = substr( $xml, $start, $end - $start );
		$out   = '';
		foreach ( $rows as $row ) {
			$vars = array();
			foreach ( $row as $k => $v ) {
				$vars[ 'r.' . $k ] = $v;
			}
			$out .= self::replace( $block, $vars, false );
		}
		return substr( $xml, 0, $start ) . preg_replace( '#\{\{r\.[a-z0-9_]+\}\}#', '', $out ) . substr( $xml, $end );
	}

	/** Ganti penanda dengan teks yang aman untuk XML. Baris baru menjadi <w:br/>. */
	private static function replace( $xml, array $vars, $clear_rest = true ) {
		$xml = preg_replace_callback(
			'#\{\{([a-z0-9_.]+)\}\}#',
			static function ( $m ) use ( $vars, $clear_rest ) {
				if ( ! array_key_exists( $m[1], $vars ) ) {
					return $clear_rest ? '' : $m[0];
				}
				$text = htmlspecialchars( (string) $vars[ $m[1] ], ENT_XML1 | ENT_QUOTES, 'UTF-8' );
				return str_replace( array( "\r\n", "\n" ), '</w:t><w:br/><w:t xml:space="preserve">', $text );
			},
			$xml
		);
		return $xml;
	}

	/** File sementara; wp_tempnam() hanya dimuat otomatis di wp-admin. */
	public static function tmp( $prefix ) {
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return wp_tempnam( $prefix );
	}

	/** Kirim file ke browser lalu berhenti. */
	public static function send( $bytes, $filename, $type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ) {
		nocache_headers();
		header( 'Content-Type: ' . $type );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . strlen( $bytes ) );
		header( 'X-Robots-Tag: noindex' );
		echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
