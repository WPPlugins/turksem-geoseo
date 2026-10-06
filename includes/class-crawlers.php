<?php
/**
 * Turksem GEO SEO — GENİŞ TARAYICI KÜTÜĞÜ + İZLEME LİSTESİ (1.1).
 *
 * İki katman:
 * 1. Belgeli yapay zeka ajanları (GEOSEO_Bot_Matrix): sayfa sayfa,
 *    her isabet bir satır (geoseo_bot_hits). DEĞİŞMEDİ.
 * 2. Açık listedeki tarayıcılar (crawler-user-agents, MIT) ve kullanıcının
 *    kendi izleme listesi: GÜNLÜK ÖZET, bot başına günde tek satır
 *    (geoseo_crawler_daily). SEO araçları günde binlerce istek atabilir;
 *    sayfa sayfa yazmak paylaşımlı barındırmada tabloyu şişirirdi.
 *
 * HIZ: her ziyaretçi isteğinde tek bir ağaç ifade denenir (insan isteğinde
 * ~9 µs, 2026-10-06 ölçümü). Büyük kütük dosyası yalnız eşleşme olursa ya da
 * yönetim ekranında yüklenir.
 *
 * DÜRÜSTLÜK: listede olmayan bir botun geçmişte gelip gelmediğini bilemeyiz;
 * eklenti kullanıcı ajanlarını saklamaz. İzleme listesine eklenen ad ancak
 * eklendiği andan itibaren sayılır ve arayüz bunu söyler.
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- {$tablo} her sorguda table() çıktısıdır: $wpdb->prefix + sabit ad. Tablo adı placeholder olamaz; kullanıcı girdisi değildir.

class GEOSEO_Crawlers {

	/** İzleme listesi tavanı ve ad kuralı (arayüz metni crawl.errInvalid ile aynı). */
	const IZLEME_TAVAN = 20;
	const AD_DESENI    = '~^[A-Za-z0-9 ._/+-]{2,40}$~';

	private static $desen = null;
	private static $kutuk = null;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'geoseo_crawler_daily';
	}

	/** Ağaç ifade (küçük dosya; her istekte yüklenebilir). */
	private static function desen() {
		if ( null === self::$desen ) {
			self::$desen = include GEOSEO_DIR . 'generated/crawler-regex.php';
		}
		return self::$desen;
	}

	/** Ad/kategori kütüğü (büyük dosya; yalnız gerektiğinde). */
	public static function kutuk() {
		if ( null === self::$kutuk ) {
			self::$kutuk = include GEOSEO_DIR . 'generated/crawlers.php';
		}
		return self::$kutuk;
	}

	/** Açık listedeki kayıt sayısı (belgeli ajanlar hariç). */
	public static function acik_sayi() {
		$k = self::kutuk();
		return count( $k['kayit'] );
	}

	/**
	 * Kullanıcı ajanı → açık listedeki kayıt (ad, kat) ya da null.
	 * Büyük/küçük harf KORUNMUŞ ham UA verilir: desenler harfe duyarlıdır.
	 */
	public static function tani( $ua ) {
		if ( '' === $ua || 1 !== preg_match( self::desen(), $ua, $m ) ) {
			return null;
		}
		$k = self::kutuk();
		if ( isset( $k['duz'][ $m[0] ] ) ) {
			return $k['kayit'][ $k['duz'][ $m[0] ] ];
		}
		foreach ( $k['karmasik'] as $p => $id ) {
			if ( 1 === preg_match( '~' . str_replace( '~', '\~', $p ) . '~', $ua ) ) {
				return $k['kayit'][ (int) $id ];
			}
		}
		// Ağaç daha uzun bir dizide durduysa (aynı konumda iki düz dizi): düz tarama.
		foreach ( $k['duz'] as $dizi => $id ) {
			if ( false !== strpos( $ua, (string) $dizi ) ) {
				return $k['kayit'][ $id ];
			}
		}
		return null;
	}

	/* ── İzleme listesi ─────────────────────────────────────────────────── */

	/** @return array<int,array{ad:string,eklenme:int}> */
	public static function izleme() {
		$l = get_option( 'geoseo_watch_bots', array() );
		return is_array( $l ) ? array_values( $l ) : array();
	}

	/** @return true|string Hata kodu: invalid | full | dup */
	public static function izlemeye_ekle( $ad ) {
		$ad = trim( preg_replace( '/\s+/', ' ', (string) $ad ) );
		if ( 1 !== preg_match( self::AD_DESENI, $ad ) ) {
			return 'invalid';
		}
		$liste = self::izleme();
		if ( count( $liste ) >= self::IZLEME_TAVAN ) {
			return 'full';
		}
		foreach ( $liste as $b ) {
			if ( 0 === strcasecmp( $b['ad'], $ad ) ) {
				return 'dup';
			}
		}
		$liste[] = array( 'ad' => $ad, 'eklenme' => time() );
		// autoload AÇIK: liste her ziyaretçi isteğinde okunur; açılışta toplu
		// yüklenen seçeneklerle gelsin, ayrıca sorgu açmasın (en çok 20 ad).
		update_option( 'geoseo_watch_bots', $liste, true );
		return true;
	}

	public static function izlemeden_cikar( $ad ) {
		$liste = array_values(
			array_filter(
				self::izleme(),
				static function ( $b ) use ( $ad ) {
					return 0 !== strcasecmp( $b['ad'], (string) $ad );
				}
			)
		);
		update_option( 'geoseo_watch_bots', $liste, true );
	}

	/** İzleme listesinde UA'da geçen ilk ad (harfe duyarsız) ya da null. */
	public static function izlemede( $ua ) {
		foreach ( self::izleme() as $b ) {
			if ( false !== stripos( $ua, $b['ad'] ) ) {
				return $b['ad'];
			}
		}
		return null;
	}

	/* ── Günlük özet ───────────────────────────────────────────────────── */

	/** Bir ziyareti günün satırına işler (tek sorgu, upsert). */
	public static function kaydet( $kimlik, $kat, $bulunamadi ) {
		/* Tablo şema yükseltmesiyle (admin_init) kurulur. Otomatik güncellemeden
		   sonra yönetici panele girmeden bir tarayıcı gelirse tablo henüz yoktur;
		   o zaman her istekte hata günlüğüne yazmak yerine sessizce atlanır.
		   Okuma yalnız tarayıcı isteğinde yapılır, insan isteğine yük binmez. */
		if ( (int) get_option( GEOSEO_Activator::DB_OPTION, 0 ) < 4 ) {
			return;
		}
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz.
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$tablo} (gun, kimlik, kat, hits, nf, son)
				 VALUES (UTC_DATE(), %s, %s, 1, %d, UTC_TIMESTAMP())
				 ON DUPLICATE KEY UPDATE hits = hits + 1, nf = nf + VALUES(nf), son = VALUES(son), kat = VALUES(kat)",
				substr( (string) $kimlik, 0, 64 ),
				substr( (string) $kat, 0, 24 ),
				$bulunamadi ? 1 : 0
			)
		);
	}

	/**
	 * Son N günün tarayıcı dökümü (kimlik başına).
	 *
	 * @return array<string,array{kimlik:string,kat:string,hits:int,nf:int,son:string}>
	 */
	public static function ozet( $gun = 30 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz.
		$satirlar = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT kimlik, kat, SUM(hits) AS hits, SUM(nf) AS nf, MAX(son) AS son
				   FROM {$tablo}
				  WHERE gun >= DATE_SUB(UTC_DATE(), INTERVAL %d DAY)
				  GROUP BY kimlik, kat
				  ORDER BY hits DESC",
				(int) $gun - 1
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $satirlar as $s ) {
			$out[ strtolower( $s['kimlik'] ) ] = array(
				'kimlik' => $s['kimlik'],
				'kat'    => $s['kat'],
				'hits'   => (int) $s['hits'],
				'nf'     => (int) $s['nf'],
				'son'    => $s['son'],
			);
		}
		return $out;
	}

	/** Günlük budama (cron): saklama süresi bot kaydıyla aynı. */
	public static function prune( $gun ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$tablo} WHERE gun < DATE_SUB(UTC_DATE(), INTERVAL %d DAY)", (int) $gun ) );
	}
}
