<?php
// GEOSEO denetim orkestrasyonu — batch tick modeli.
//
// NEDEN TICK: paylaşımlı hostta 500+ içeriği tek istekte denetlemek zaman
// aşımıdır. Tarayıcı wp_ajax_geoseo_audit_tick'i döngüyle çağırır; her tick
// 50 yazı işler, ilerleme transient'ta durur, son tick karneyi mühürler.
// Sihirbaz ve Denetim sayfası AYNI ucu paylaşır (tek doğruluk).
//
// Snapshot dil-BAĞIMSIZ anahtar saklar (meta.title gibi); etiket ve "neden"
// okuma anında generated/check-meta.php'den aktif dilde kurulur (site deseni:
// kararlı anahtar + okuma anında çeviri).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit {

	const BATCH    = 50;
	const PROGRESS = 'geoseo_audit_progress';
	const SNAPSHOT = 'geoseo_audit_snapshot';
	const HISTORY  = 'geoseo_audit_history';

	/** Tick: bir batch işler; bitince finalize eder. @return array durum. */
	public static function tick() {
		$durum = get_transient( self::PROGRESS );
		if ( ! is_array( $durum ) ) {
			$toplam = (int) wp_count_posts( 'post' )->publish + (int) wp_count_posts( 'page' )->publish;
			$durum  = array(
				'offset'     => 0,
				'total'      => $toplam,
				'sayac'      => array(),
				'gelen_link' => array(),
			);
		}

		$yazilar = get_posts(
			array(
				'post_type'   => array( 'post', 'page' ),
				'post_status' => 'publish',
				'numberposts' => self::BATCH,
				'offset'      => $durum['offset'],
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);

		if ( $yazilar ) {
			GEOSEO_Audit_Content::check_batch( $yazilar, $durum['sayac'] );
			GEOSEO_Audit_Links::collect_batch( $yazilar, $durum['gelen_link'] );
			if ( ! isset( $durum['geo'] ) ) {
				$durum['geo'] = array();
			}
			GEOSEO_Audit_Geo::check_batch( $yazilar, $durum['sayac'], $durum['geo'] );
			GEOSEO_Audit_Security::check_batch( $yazilar, $durum['sayac'] );
			$durum['offset'] += count( $yazilar );
			set_transient( self::PROGRESS, $durum, HOUR_IN_SECONDS );
			return array(
				'done'  => min( $durum['offset'], $durum['total'] ),
				'total' => $durum['total'],
				'state' => 'running',
			);
		}

		// İçerik bitti: link grafiğini mühürle + tekil kontroller + karne.
		self::finalize( $durum );
		delete_transient( self::PROGRESS );
		$son = get_option( self::SNAPSHOT, array() );
		return array(
			'done'  => $durum['total'],
			'total' => $durum['total'],
			'state' => 'done',
			'grade' => isset( $son['grade'] ) ? $son['grade'] : null,
		);
	}

	/** Cron için tick'siz tam tur (arka planda, kimse beklemiyor). */
	public static function run_full_background() {
		delete_transient( self::PROGRESS );
		$emniyet = 0;
		do {
			$sonuc = self::tick();
			$emniyet++;
		} while ( 'running' === $sonuc['state'] && $emniyet < 400 );
	}

	private static function finalize( array $durum ) {
		// Menü hedefleri grafiğe girer; sonra öksüzler bulunur.
		GEOSEO_Audit_Links::add_menu_targets( $durum['gelen_link'] );
		$oksuzler = GEOSEO_Audit_Links::orphans( $durum['gelen_link'] );
		if ( $oksuzler ) {
			$durum['sayac']['links.internal'] = array(
				'status' => 'warn',
				'count'  => count( $oksuzler ),
				'ids'    => array_slice( $oksuzler, 0, 20 ),
				// Sayfa oluşturucu grafiği eksik bırakır; bulgu güven etiketi taşır.
				'low_confidence' => GEOSEO_Conflict_Detector::page_builder_active() ? 1 : 0,
			);
		}

		$robots = GEOSEO_Audit_Robots::run();
		$llms   = GEOSEO_Audit_Llms::run();
		$sema   = GEOSEO_Audit_Schema::run();

		// GEO kanıt katmanı: botun GERÇEKTEN aldığı yanıt ve GERÇEKTEN
		// okuyabildiği metin. Sıra önemli — önce erişim, sonra kapsama.
		$erisim = GEOSEO_Audit_Access::run();
		// Bekçiye işle: ilk kontrol tabanı kurar, düzelen erişim alarmı kaldırır.
		// Elle kontrolde YENİ alarm/mail yok: sonucu kullanıcı zaten ekranda görüyor.
		GEOSEO_Watch::observe( $erisim, false );
		/* Bir bot engelliyse (sunucuda ya da kenarda) kapsama TARAYICI kimliğiyle
		   ölçülür. 1.0 bu durumda ölçümü hiç yapmıyordu, çünkü engelli bot
		   kimliğiyle ölçmek "metnin görünmüyor" diye yanlış teşhis üretirdi.
		   Ama "metin ham HTML'de mi" sorusu kimlikten bağımsızdır: engel ayrı
		   bir bulgu olarak zaten raporlanır. Test hiç koşamadıysa ölçüm de yok. */
		$render = 'ok' === $erisim['status']
			? GEOSEO_Audit_Access::render_parity( 5, ! empty( $erisim['engelli'] ) || ! empty( $erisim['kenar'] ) )
			: array( 'status' => 'blocked', 'sayfalar' => array(), 'ortalama' => null );
		$israf  = self::israf_ozeti();

		// Karne: kategori skorları — sitedeki buildScorecardCore mantığının
		// sadeleştirilmiş portu (good=1, warn=0.5, bad=0; kategori ağırlıkları
		// generated/check-meta.php'den; parite fixture'ları formülü kilitler).
		$meta      = include GEOSEO_DIR . 'generated/check-meta.php';
		$agirlik   = $meta['category_weight'];
		$kategori  = array();
		$topla     = function ( $kat, $puan ) use ( &$kategori ) {
			if ( ! isset( $kategori[ $kat ] ) ) {
				$kategori[ $kat ] = array( 'sum' => 0.0, 'n' => 0 );
			}
			$kategori[ $kat ]['sum'] += $puan;
			$kategori[ $kat ]['n']++;
		};

		// İçerik bulguları: bulgu VARSA puanı durumundan gelir; bulgu YOKSA o
		// kontrol temiz demektir (good). Denetlenen kontrol listesi sabit.
		$icerik_kontrolleri = array(
			'meta.title'         => 'meta',
			'meta.description'   => 'meta',
			'content.h1'         => 'content',
			'content.imgAlt'     => 'media',
			'content.freshness'  => 'content',
			'links.internal'     => 'links',
			'ai.chunkLength'     => 'ai',
			'ai.evidenceDensity' => 'ai',
			'ai.answerFirst'     => 'ai',
			/* Saldırı izleri: bulgu yoksa site temiz sayılır (good), bulgu
			   varsa bad. Kategori 'security'; ağırlığı check-meta'dan gelir. */
			'sec.kumar'          => 'security',
			'sec.eczane'         => 'security',
			'sec.replika'        => 'security',
			'sec.yetiskin'       => 'security',
			'sec.tuzak'          => 'security',
			'sec.gizli'          => 'security',
		);
		$puanla = array( 'good' => 1.0, 'notice' => 1.0, 'warn' => 0.5, 'bad' => 0.0 );
		foreach ( $icerik_kontrolleri as $anahtar => $kat ) {
			$durum_adi = isset( $durum['sayac'][ $anahtar ] ) ? $durum['sayac'][ $anahtar ]['status'] : 'good';
			$topla( $kat, $puanla[ $durum_adi ] );
		}

		// Karne kontrolleri (robots): pass=1, warn=0.5, fail=0, info/na dışarıda.
		$karne_puan = array( 'pass' => 1.0, 'warn' => 0.5, 'fail' => 0.0 );
		foreach ( $robots['checks'] as $c ) {
			if ( isset( $karne_puan[ $c ] ) ) {
				$topla( 'indexing', $karne_puan[ $c ] );
			}
		}

		/* llms.txt PUANA GİRMEZ (2026-08-19 kararı, ölçüme dayanır). 137 bin
		   alan adlık çalışmada yayımlanan dosyaların %97'si bir kez bile
		   istenmemiş; dosyayı en çok okuyan taraf AI değil SEO denetim
		   araçları. Kanıtlanmamış bir dosyanın site notunu oynatması, tam da
		   eleştirdiğimiz şey olurdu. Kendi karnesi llms.txt sayfasında durur. */

		if ( 'ok' === $sema['status'] ) {
			$topla( 'structured-data', $sema['supported'] > 0 ? 1.0 : 0.5 );
		}

		/* GEO kanıt ölçümleri — AI kategorisinin omurgası. Kanıt gücü sırasına
		   göre: erişim (ölçülmüş, ikili), ham HTML kapsaması (ölçülmüş),
		   tarama israfı (ölçülmüş). İçerik yapısı kontrolleri yukarıda. */
		if ( 'ok' === $erisim['status'] ) {
			$topla( 'ai', empty( $erisim['engelli'] ) ? 1.0 : 0.0 );
		}
		if ( 'ok' === $render['status'] && null !== $render['ortalama'] ) {
			$k = $render['ortalama'];
			$topla( 'ai', $k >= 90 ? 1.0 : ( $k >= 70 ? 0.5 : 0.0 ) );
		}
		if ( null !== $israf['oran'] ) {
			$topla( 'ai', $israf['oran'] <= 10 ? 1.0 : ( $israf['oran'] <= 25 ? 0.5 : 0.0 ) );
		}

		// Ağırlıklı genel skor + TR-kanonik not (site kuralı: grade TR saklanır).
		$pay = 0.0;
		$payda = 0.0;
		$kat_skorlari = array();
		foreach ( $kategori as $kat => $v ) {
			if ( 0 === $v['n'] ) {
				continue;
			}
			$skor              = (int) round( ( $v['sum'] / $v['n'] ) * 100 );
			$kat_skorlari[ $kat ] = $skor;
			$w                  = isset( $agirlik[ $kat ] ) ? (float) $agirlik[ $kat ] : 1.0;
			$pay               += $skor * $w;
			$payda             += $w;
		}
		$genel = $payda > 0 ? (int) round( $pay / $payda ) : 0;
		$not   = $genel >= 80 ? 'İyi' : ( $genel >= 50 ? 'Orta' : 'Zayıf' );

		$snapshot = array(
			'time'       => time(),
			'total'      => $durum['total'],
			'overall'    => $genel,
			'grade'      => $not,
			'categories' => $kat_skorlari,
			'findings'   => $durum['sayac'],
			'robots'     => $robots,
			'llms'       => $llms,
			'schema'     => $sema,
			'access'     => $erisim,
			'render'     => $render,
			'waste'      => $israf,
			'geo'        => isset( $durum['geo'] ) ? $durum['geo'] : array(),
		);
		update_option( self::SNAPSHOT, $snapshot, false );

		// Tarihçe: son 12 fotoğraf (KANITLA çizgisi).
		$gecmis   = get_option( self::HISTORY, array() );
		$gecmis   = is_array( $gecmis ) ? $gecmis : array();
		$gecmis[] = array( 'time' => time(), 'overall' => $genel, 'grade' => $not );
		update_option( self::HISTORY, array_slice( $gecmis, -12 ), false );
		// İlk kontrol anı kilometre taşıdır; tarihçe 12'de kırpıldığı için
		// ayrı tutulur. add_option mevcut değeri ezmez.
		add_option( 'geoseo_first_check', time(), '', false );

		GEOSEO_Annotations::add( 'auditRun', array( 'grade' => $not, 'overall' => (string) $genel ) );
	}

	/**
	 * AI ajanlarının boşa giden istekleri (404 oranı). Yeterli veri yoksa
	 * `oran` null döner ve puana KARIŞMAZ: az sayıda isabetten oran çıkarmak
	 * uydurmadır.
	 *
	 * @return array{oran:?int, toplam:int, bos:int}
	 */
	private static function israf_ozeti() {
		$toplam = 0;
		$bos    = 0;
		foreach ( GEOSEO_Bot_Logger::crawl_waste( 30 ) as $satir ) {
			if ( ! in_array( $satir['category'], array( 'ai-egitim', 'ai-arama', 'ai-kullanici' ), true ) ) {
				continue;
			}
			$toplam += (int) $satir['toplam'];
			$bos    += (int) $satir['bos'];
		}
		return array(
			'oran'   => $toplam >= 20 ? (int) round( 100 * $bos / $toplam ) : null,
			'toplam' => $toplam,
			'bos'    => $bos,
		);
	}

	public static function snapshot() {
		$s = get_option( self::SNAPSHOT, array() );
		return is_array( $s ) ? $s : array();
	}
}
