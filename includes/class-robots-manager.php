<?php
// GEOSEO robots yöneticisi — AI bot erişim matrisinin uygulandığı yer.
//
// YALNIZ kendi işaretli bloğunu yönetir (# BEGIN GEOSEO ... # END GEOSEO);
// sitenin diğer kurallarına dokunmaz. Kökte FİZİKSEL robots.txt varsa
// WordPress'in robots_txt filtresi zaten hiç koşmaz: admin'de uyarı gösterilir,
// dosyaya asla yazılmaz (sitedeki "fiziksel dosyaya dokunma" ilkesi).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Robots_Manager {

	const ISARET_BAS = '# BEGIN GEOSEO';
	const ISARET_SON = '# END GEOSEO';

	public static function physical_file_exists() {
		return file_exists( ABSPATH . 'robots.txt' );
	}

	/** robots_txt filtresi (prio 99): yönetilen bloğu sona ekler. */
	public static function filter_robots( $cikti ) {
		$blok = self::build_block();
		if ( '' === $blok ) {
			return $cikti;
		}
		return rtrim( (string) $cikti ) . "\n\n" . $blok . "\n";
	}

	/**
	 * Kullanıcının değiştirdiği kurallardan robots bloğu üretir. Varsayılan
	 * dokunulmamış bot bloğa GİRMEZ: robots.txt'te kural yokluğu "izinli"
	 * demektir ve gereksiz satır kalabalığı (kuralHijyen dersi) yapılmaz.
	 */
	public static function build_block() {
		$kurallar = GEOSEO_Settings::get( 'bot_rules' );
		if ( empty( $kurallar ) ) {
			return '';
		}
		$satirlar = array( self::ISARET_BAS );
		// Resmî yazım kütükten gelir (`name`): robots.txt eşleşmesi büyük/küçük
		// harfe duyarsızdır ama dosyayı insan da okur, sağlayıcının yazdığı adı
		// basarız. Elle tutulan bir eşleme tablosu YOK; kütük tek kaynaktır.
		$adlar = array();
		foreach ( GEOSEO_Bot_Matrix::all() as $a ) {
			$adlar[ $a['token'] ] = $a['name'];
		}
		foreach ( $kurallar as $bot => $karar ) {
			if ( ! isset( $adlar[ $bot ] ) ) {
				continue;
			}
			$satirlar[] = 'User-agent: ' . $adlar[ $bot ];
			$satirlar[] = 'block' === $karar ? 'Disallow: /' : 'Disallow:';
			$satirlar[] = '';
		}
		$satirlar[] = self::ISARET_SON;
		return implode( "\n", $satirlar );
	}
}
