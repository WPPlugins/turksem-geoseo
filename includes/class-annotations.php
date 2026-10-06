<?php
// GEOSEO değişiklik günlüğü — KANITLA katmanının omurgası. Her düzeltme
// (llms yayını, robots güncellemesi, IndexNow, şema, denetim koşusu) zaman
// damgasıyla buraya işlenir; Dashboard grafikleri bu işaretleri çizer ve
// "şu tarihte şunu açtın, sonrasında botlar böyle davrandı" cümlesi kurulur.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Annotations {

	const OPTION = 'geoseo_annotations';
	const LIMIT  = 100; // en yeni 100 olay tutulur; günlük şişmez

	/** @param string $olay copy.php'deki event.* anahtarının son parçası (auditRun...) */
	public static function add( $olay, array $detay = array() ) {
		$liste = get_option( self::OPTION, array() );
		if ( ! is_array( $liste ) ) {
			$liste = array();
		}
		$liste[] = array(
			// sanitize_key KULLANILMAZ: küçük harfe çevirir ve copy.php'deki
			// camelCase anahtarla (event.auditRun) eşleşme kopar. Olay adları
			// yalnız kendi kodumuzdan gelir; harf dışı her şey süzülür.
			'olay'  => preg_replace( '/[^A-Za-z]/', '', (string) $olay ),
			'zaman' => time(),
			'detay' => array_map( 'sanitize_text_field', $detay ),
		);
		if ( count( $liste ) > self::LIMIT ) {
			$liste = array_slice( $liste, -self::LIMIT );
		}
		update_option( self::OPTION, $liste, false );
	}

	/** En yeni önce. Ekleme sırasına değil ZAMANA göre dizilir: içe aktarılan
	 *  ya da sonradan yazılan eski bir kayıt sıranın ortasına doğru yere düşer. */
	public static function all( $adet = 20 ) {
		$liste = get_option( self::OPTION, array() );
		if ( ! is_array( $liste ) ) {
			return array();
		}
		usort(
			$liste,
			static function ( $a, $b ) {
				return (int) $b['zaman'] - (int) $a['zaman'];
			}
		);
		return array_slice( $liste, 0, $adet );
	}
}
