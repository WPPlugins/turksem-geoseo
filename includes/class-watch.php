<?php
/**
 * Turksem GEO SEO — ERİŞİM BEKÇİSİ (1.1b).
 *
 * Eklentiyi kalıcı yapan iş: her gün dört temsilci botla erişim testi koşar
 * ve yalnız DEĞİŞİKLİĞE bakar. Dün okuyabilen bir bot bugün okuyamıyorsa
 * (güvenlik eklentisi güncellendi, CDN kuralı değişti, barındırma firması
 * bot engeli açtı) kullanıcı bunu ilk gün öğrenir. Eklentiyi kaldıran bu
 * bekçiyi de kaldırmış olur. Plan: docs/geoseo-1.1-plan.md §3.
 *
 * YANLIŞ ALARM VERMEZ:
 * - Kayıp görülünce test hemen bir kez daha koşar; iki test de kaybı
 *   gösterirse alarm verilir. Tek seferlik ağ hıçkırığı alarm üretmez.
 * - Test hiç koşamadıysa (bakım, sunucu kendi adresine cevap vermiyor)
 *   karşılaştırma yapılmaz; son bilinen durum korunur.
 * - Alarm yalnız GEÇİŞ anında kurulur ve mail bir kez gider; her gün
 *   tekrarlanmaz. Erişim geri gelince alarm kalkar, günlüğe "geri geldi" düşer.
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Watch {

	const OPTION = 'geoseo_watch';
	const ALERT  = 'geoseo_access_alert';

	/** "Okuyamıyor" sayılan hükümler. robots kararı kullanıcının seçimidir, burada yok. */
	const KAYIP = array( 'engelli', 'kisitli', 'farkli', 'kenar' );

	/** Günlük cron. */
	public static function run() {
		self::observe( GEOSEO_Audit_Access::run(), true );
	}

	/**
	 * Yeni bir erişim sonucunu işler: durumu saklar, geçişleri bulur.
	 *
	 * @param array $simdi       GEOSEO_Audit_Access::run() çıktısı.
	 * @param bool  $alarm_kur   Yeni kayıp alarm kurar mı. Kullanıcının elle
	 *                           başlattığı kontrolde false: sonucu zaten ekranda
	 *                           görüyor, mail gereksiz. Geri dönüş her iki yolda işlenir.
	 */
	public static function observe( array $simdi, $alarm_kur ) {
		$onceki = get_option( self::OPTION, array() );
		$onceki = is_array( $onceki ) ? $onceki : array();
		$eski   = isset( $onceki['access']['agents'] ) && is_array( $onceki['access']['agents'] ) ? $onceki['access']['agents'] : array();

		if ( ! isset( $simdi['status'] ) || 'ok' !== $simdi['status'] ) {
			// Test koşamadı: kıyas yok, son bilinen durum korunur, yalnız deneme anı yazılır.
			$onceki['tried'] = time();
			update_option( self::OPTION, $onceki, false );
			return;
		}

		$kaybolan = self::kayiplar( $eski, $simdi['agents'] );
		if ( $kaybolan && $alarm_kur ) {
			// Teyit: aynı test bir kez daha. İkisinde de kayıp olan alarm olur.
			$ikinci = GEOSEO_Audit_Access::run();
			if ( isset( $ikinci['status'] ) && 'ok' === $ikinci['status'] ) {
				$kaybolan = array_values( array_intersect( $kaybolan, self::kayiplar( $eski, $ikinci['agents'] ) ) );
				$simdi    = $ikinci;
			} else {
				$kaybolan = array(); // teyit testi koşamadı: alarm verilmez
			}
		}

		update_option(
			self::OPTION,
			array(
				'time'   => time(),
				'tried'  => time(),
				'access' => $simdi,
			),
			false
		);

		self::alarmi_guncelle( $simdi['agents'], $alarm_kur ? $kaybolan : array() );
	}

	/** Eskiden "ok" olup şimdi okuyamayan jetonlar. */
	private static function kayiplar( array $eski, array $yeni ) {
		$liste = array();
		foreach ( $yeni as $token => $a ) {
			$once = isset( $eski[ $token ]['verdict'] ) ? $eski[ $token ]['verdict'] : null;
			if ( 'ok' === $once && in_array( $a['verdict'], self::KAYIP, true ) ) {
				$liste[] = $token;
			}
		}
		return $liste;
	}

	private static function alarmi_guncelle( array $ajanlar, array $yeni_kayip ) {
		$alarm = self::alert();

		// Geri gelenler: alarmdaki jetonlardan şimdi "ok" olanlar düşer.
		if ( $alarm ) {
			$kalan  = array();
			$donen  = array();
			foreach ( $alarm['bots'] as $token => $b ) {
				if ( isset( $ajanlar[ $token ] ) && 'ok' === $ajanlar[ $token ]['verdict'] ) {
					$donen[] = $b['name'];
				} else {
					$kalan[ $token ] = isset( $ajanlar[ $token ] ) ? self::ozet( $ajanlar[ $token ] ) : $b;
				}
			}
			if ( $donen ) {
				GEOSEO_Annotations::add( 'accessBack', array( 'bot' => implode( ', ', $donen ) ) );
			}
			$alarm = $kalan ? array( 'time' => $alarm['time'], 'bots' => $kalan ) : array();
		}

		if ( $yeni_kayip ) {
			$eklenen = array();
			foreach ( $yeni_kayip as $token ) {
				$eklenen[ $token ] = self::ozet( $ajanlar[ $token ] );
			}
			$alarm = array(
				'time' => $alarm ? $alarm['time'] : time(),
				'bots' => array_merge( $alarm ? $alarm['bots'] : array(), $eklenen ),
			);
			$adlar = array();
			foreach ( $eklenen as $b ) {
				$adlar[] = $b['name'];
			}
			GEOSEO_Annotations::add( 'accessLost', array( 'bot' => implode( ', ', $adlar ) ) );
			if ( GEOSEO_Settings::get( 'alert_email' ) ) {
				GEOSEO_Mailer::access_alert( $eklenen );
			}
		}

		if ( $alarm ) {
			update_option( self::ALERT, $alarm, false );
		} else {
			delete_option( self::ALERT );
		}
	}

	/** Alarmda saklanan bot özeti (görüntü için yeterli alanlar). */
	private static function ozet( array $a ) {
		return array(
			'name'    => isset( $a['name'] ) ? (string) $a['name'] : '',
			'verdict' => isset( $a['verdict'] ) ? (string) $a['verdict'] : '',
			'status'  => isset( $a['status'] ) ? (int) $a['status'] : 0,
			'edge'    => isset( $a['edge'] ) ? (string) $a['edge'] : '',
		);
	}

	/** @return array{time:int, bots:array}|array Etkin alarm ya da boş dizi. */
	public static function alert() {
		$a = get_option( self::ALERT, array() );
		return is_array( $a ) && ! empty( $a['bots'] ) ? $a : array();
	}

	/**
	 * Ekranda gösterilecek EN YENİ erişim sonucu: tam denetim mi daha yeni,
	 * günlük bekçi mi? Karolar ve iş listesi bundan okur; aksi halde bekçi
	 * kaybı yakaladığında karo eski "okuyabiliyor" sonucunu gösterir ve ekran
	 * kendisiyle çelişirdi.
	 */
	public static function latest_access( array $snapshot ) {
		$w = get_option( self::OPTION, array() );
		if ( is_array( $w ) && ! empty( $w['access'] ) && ! empty( $w['time'] )
			&& ( empty( $snapshot['time'] ) || (int) $w['time'] > (int) $snapshot['time'] ) ) {
			return $w['access'];
		}
		return isset( $snapshot['access'] ) && is_array( $snapshot['access'] ) ? $snapshot['access'] : array();
	}
}
