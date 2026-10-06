<?php
// GEOSEO i18n — üç dil (tr/en/de), kaynak generated/copy.php (siteden derlenir).
// BİLİNÇLİ SAPMA: load_plugin_textdomain kullanılmıyor; metinlerin tek doğruluk
// kaynağı monorepodaki wp-plugin-copy.ts ve oradaki bekçiler (em dash, Amerikan
// İngilizcesi, Almanca doğallık). Tanınmayan locale İngilizceye düşer (global
// anayasa: birincil dil İngilizce, Türkçe değil).
defined( 'ABSPATH' ) || exit;

class GEOSEO_I18n {

	private static $copy = null;
	private static $lang = null;

	/**
	 * v1 TEK DİL: İNGİLİZCE (sahip kararı 2026-08-20: "İngilizce düşün,
	 * Türkçe olmasın eklenti; ileride dil ekleriz ama şimdi İngilizce").
	 *
	 * TR/DE metinler copy.php'de HAZIR duruyor ve bekçilerden geçmiş halde;
	 * dilleri açmak aşağıdaki yorumlu satırı geri koymaktan ibaret. Mimarî
	 * bilerek korunuyor: karar "çeviri yok" değil, "önce İngilizce".
	 */
	public static function lang() {
		if ( null === self::$lang ) {
			self::$lang = 'en';
			/* Çok dili açınca bu blok geri gelir:
			$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
			$kok    = strtolower( substr( (string) $locale, 0, 2 ) );
			self::$lang = ( 'tr' === $kok ) ? 'tr' : ( ( 'de' === $kok ) ? 'de' : 'en' );
			*/
		}
		return self::$lang;
	}

	/** Metin oku; {ad} yer tutucuları $degisken ile doldurulur. */
	public static function t( $anahtar, array $degisken = array() ) {
		if ( null === self::$copy ) {
			self::$copy = include GEOSEO_DIR . 'generated/copy.php';
		}
		$dil   = self::lang();
		$metin = isset( self::$copy[ $dil ][ $anahtar ] ) ? self::$copy[ $dil ][ $anahtar ] : '';
		if ( '' === $metin && isset( self::$copy['en'][ $anahtar ] ) ) {
			$metin = self::$copy['en'][ $anahtar ]; // eksik anahtar İngilizceye düşer
		}
		if ( $degisken ) {
			/* TEKİL/ÇOĞUL (1.1): {n?visit|visits} → sayı tam 1 ise ilk biçim,
			   değilse ikinci. Biçimli sayıda ("1.000") yalnız rakamlara bakılır.
			   Türkçede sayıdan sonra isim tekil kaldığı için TR metinleri bunu
			   kullanmaz; EN/DE "1 visits" yazmasın diye var. */
			$metin = preg_replace_callback(
				'~\{(\w+)\?([^|{}]*)\|([^{}]*)\}~',
				static function ( $m ) use ( $degisken ) {
					$v = isset( $degisken[ $m[1] ] ) ? preg_replace( '/[^0-9]/', '', (string) $degisken[ $m[1] ] ) : '';
					return '1' === $v ? $m[2] : $m[3];
				},
				$metin
			);
			$harita = array();
			foreach ( $degisken as $k => $v ) {
				$harita[ '{' . $k . '}' ] = (string) $v;
			}
			$metin = strtr( $metin, $harita );
		}
		return $metin;
	}
}

/** Kısayol — view dosyalarında okunaklılık için. */
function geoseo_t( $anahtar, array $degisken = array() ) {
	return GEOSEO_I18n::t( $anahtar, $degisken );
}

/**
 * Zaman damgasını SİTENİN kendi biçiminde yazar.
 *
 * NEDEN VAR: görünümlerde `wp_date( 'd.m.Y H:i', ... )` sabiti duruyordu ve
 * İngilizce arayüzde "25.08.2026" üretiyordu. Tarih biçimi eklentinin değil
 * SİTE SAHİBİNİN kararıdır (Ayarlar → Genel); WordPress'in kendi ekranları da
 * bu iki seçeneği okur. Sabit biçim hem yabancı kullanıcıyı yanıltır hem de
 * aynı ekranda iki ayrı biçim çıkmasına yol açardı (karne kartı site biçimini
 * kullanıyordu, hemen yanındaki değişiklik günlüğü kullanmıyordu).
 *
 * @param int  $zaman  Unix zaman damgası.
 * @param bool $saatle Saat de yazılsın mı.
 */
function geoseo_tarih( $zaman, $saatle = true ) {
	$bicim = (string) get_option( 'date_format', 'Y-m-d' );
	if ( $saatle ) {
		$bicim .= ' ' . (string) get_option( 'time_format', 'H:i' );
	}
	return wp_date( $bicim, (int) $zaman );
}
