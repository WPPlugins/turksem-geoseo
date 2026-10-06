<?php
/**
 * GEOSEO — SESSİZ ENGEL TEŞHİSİ + RENDER PARİTESİ.
 *
 * Bu sınıf eklentinin en ayırt edici parçasıdır. Piyasadaki bot izleme
 * eklentileri boş bir tablo gösterip susar; site sahibi "demek AI beni
 * sevmiyor" diye düşünür. Oysa çoğu zaman sebep şudur: güvenlik eklentisi,
 * barındırma katmanı ya da CDN, botun isteğini 403/429/520 ile geri
 * çeviriyordur. Bunun HİÇBİR izi robots.txt'te yoktur, WordPress panelinde
 * de yoktur. Tek yolu denemektir.
 *
 * YÖNTEM: kendi sayfamızı önce normal bir tarayıcı kimliğiyle, sonra her AI
 * ajanının kimliğiyle çekeriz ve yanıtları karşılaştırırız. Fark varsa
 * ayrımcılık vardır ve kullanıcıya adıyla söylenir.
 *
 * DÜRÜST SINIR (arayüzde de yazar): bu istek sunucunun İÇİNDEN çıkar. Bu
 * yüzden WordPress seviyesindeki engelleri (güvenlik eklentisi, PHP kuralı,
 * .htaccess) görür; Cloudflare gibi KENAR katmanındaki engelleri göremez,
 * çünkü istek oraya hiç uğramaz. Kenar testi ancak dışarıdan yapılabilir.
 *
 * İKİNCİ ÖLÇÜM — RENDER PARİTESİ: ölçüme göre büyük AI tarayıcılarının hiçbiri
 * JavaScript çalıştırmaz. Yazının veritabanındaki cümlelerini alıp yayınlanmış
 * sayfanın HAM HTML'inde ararız. Bulunmayan cümle o botlar için yoktur.
 * SIRA ÖNEMLİDİR: önce erişim doğrulanır. Engelli bir sayfada kapsama ölçmek
 * "içeriğin görünmüyor" diye yanlış teşhis üretir (yerel testte tam bunu yaptı).
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Access {

	/** Karşılaştırma tabanı: sıradan bir masaüstü tarayıcı. */
	const TARAYICI = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36';

	/** Bot kimliğiyle denenecek ajanlar — her aileden bir temsilci yeter. */
	const TEMSILCILER = array( 'gptbot', 'claudebot', 'perplexitybot', 'googlebot' );

	/** Gövde farkı bu oranı aşarsa "farklı içerik" sayılır. */
	const FARK_ESIGI = 0.25;

	/**
	 * Erişim teşhisi: ana sayfa üzerinden her temsilciyi dener.
	 *
	 * @return array{status:string, baseline:?int, agents:array, engelli:array}
	 */
	public static function run() {
		$url   = home_url( '/' );
		$taban = self::cek( $url, self::TARAYICI );

		if ( ! $taban['ok'] ) {
			// Kendi sayfamızı çekemiyoruz: loopback kapalı olabilir. Teşhis
			// yapmıyoruz, YANLIŞ teşhis yapmaktansa bilmediğimizi söyleriz.
			return array( 'status' => 'unreachable', 'baseline' => null, 'edge' => null, 'agents' => array(), 'engelli' => array(), 'kenar' => array() );
		}
		if ( $taban['kod'] < 200 || $taban['kod'] > 299 ) {
			/* SIRADAN TARAYICI İSTEĞİ DE BAŞARISIZ (1.1). Site kendi sunucusundan
			   gelen isteğe 403/503 veriyorsa (bakım modu, sunucu IP'sini kesen
			   güvenlik kuralı) botların cevabını kıyaslayacak taban yoktur. 1.0
			   bu durumda dört botu da "engelli" sayıyordu: yanlış teşhis. */
			return array( 'status' => 'baseline_failed', 'baseline' => $taban['kod'], 'edge' => $taban['kenar'], 'agents' => array(), 'engelli' => array(), 'kenar' => array() );
		}

		$ajanlar = array();
		$engelli = array();
		$kenar   = array();
		foreach ( self::TEMSILCILER as $token ) {
			$ajan = GEOSEO_Bot_Matrix::get( $token );
			if ( ! $ajan ) {
				continue;
			}
			$sonuc = self::cek( $url, self::ua_kur( $ajan ) );
			$tani  = self::tani_koy( $taban, $sonuc );
			$kat   = $sonuc['kenar'] ? $sonuc['kenar'] : $taban['kenar'];
			/* KENAR KATMANI (1.1). İsteğimiz Cloudflare gibi bir kenar hizmetinden
			   geçtiyse ve orada durdurulduysa bu, GERÇEK botun da durdurulduğunu
			   kanıtlamaz: bu hizmetler gerçek botu geldiği ağdan tanır, bizim
			   isteğimiz ise sitenin kendi sunucusundan çıkar ve "sahte GPTBot"
			   sayılabilir. Böyle bir sonuç "kenar" hükmü alır: puanı düşürmez,
			   kullanıcıya o hizmetin bot ayarını kontrol etmesi söylenir. */
			if ( 'ok' !== $tani && $kat ) {
				$tani    = 'kenar';
				$kenar[] = $token;
			} elseif ( 'ok' !== $tani ) {
				$engelli[] = $token;
			}
			$ajanlar[ $token ] = array(
				'name'    => $ajan['name'],
				'status'  => $sonuc['kod'],
				'bytes'   => $sonuc['bayt'],
				'verdict' => $tani,
				'edge'    => $kat,
			);
		}

		return array(
			'status'   => 'ok',
			'baseline' => $taban['kod'],
			'edge'     => $taban['kenar'],
			'agents'   => $ajanlar,
			'engelli'  => $engelli,
			'kenar'    => $kenar,
		);
	}

	/**
	 * Tanı: tabana göre bu ajana ne oluyor?
	 * engelli   — yetkisiz/yasak yanıt (403/401)
	 * kisitli   — hız sınırı ya da sunucu hatası (429/5xx)
	 * farkli    — kod aynı ama gövde belirgin biçimde küçülmüş (kalkan sayfası)
	 * ok        — ayrımcılık yok
	 */
	private static function tani_koy( array $taban, array $sonuc ) {
		if ( ! $sonuc['ok'] ) {
			return 'kisitli';
		}
		if ( in_array( $sonuc['kod'], array( 401, 403 ), true ) ) {
			return 'engelli';
		}
		if ( 429 === $sonuc['kod'] || $sonuc['kod'] >= 500 ) {
			return 'kisitli';
		}
		if ( $sonuc['kod'] !== $taban['kod'] ) {
			return 'farkli';
		}
		if ( $taban['bayt'] > 0 ) {
			$oran = abs( $taban['bayt'] - $sonuc['bayt'] ) / $taban['bayt'];
			if ( $oran > self::FARK_ESIGI ) {
				return 'farkli';
			}
		}
		return 'ok';
	}

	/**
	 * Tek bir bot ADI için erişim testi (1.1, izleme listesi). run() ile aynı
	 * kurallar: önce sıradan tarayıcı tabanı (2xx değilse hüküm yok), sonra o
	 * adla istek; kenar hizmeti durdurduysa hüküm "kenar". Ad, izleme listesi
	 * kuralından (harf, rakam, boşluk, . _ - / +) geçmiş olmalıdır.
	 *
	 * @return array{status:string, baseline?:int, verdict?:string, http?:int, edge?:?string}
	 */
	public static function test_adi( $ad ) {
		$url   = home_url( '/' );
		$taban = self::cek( $url, self::TARAYICI );
		if ( ! $taban['ok'] ) {
			return array( 'status' => 'unreachable' );
		}
		if ( $taban['kod'] < 200 || $taban['kod'] > 299 ) {
			return array( 'status' => 'baseline_failed', 'baseline' => $taban['kod'] );
		}
		$sonuc = self::cek( $url, GEOSEO_Bot_Logger::probe_ua( $ad ) );
		$tani  = self::tani_koy( $taban, $sonuc );
		$kat   = $sonuc['kenar'] ? $sonuc['kenar'] : $taban['kenar'];
		if ( 'ok' !== $tani && $kat ) {
			$tani = 'kenar';
		}
		return array( 'status' => 'ok', 'verdict' => $tani, 'http' => $sonuc['kod'], 'edge' => $kat );
	}

	/** Ajanın gerçek kullanıcı ajanı dizgisine yakın bir kimlik kurar. */
	private static function ua_kur( array $ajan ) {
		// Tek kaynak bot kayıt sınıfında: kayıt bu kimliği tanıyıp test
		// isteğini gerçek ziyaret saymaz (GEOSEO_Bot_Logger::PROBE_IZ).
		return GEOSEO_Bot_Logger::probe_ua( $ajan['name'] );
	}

	private static function cek( $url, $ua ) {
		$r = wp_remote_get(
			$url,
			array(
				'timeout'     => 12,
				'user-agent'  => $ua,
				'headers'     => GEOSEO_Bot_Logger::probe_headers(),
				'redirection' => 3,
				'sslverify'   => false, // kendi sunucumuz; yerel sertifika sorunları teşhisi bozmasın
			)
		);
		if ( is_wp_error( $r ) ) {
			return array( 'ok' => false, 'kod' => 0, 'bayt' => 0, 'govde' => '', 'kenar' => null );
		}
		$govde = (string) wp_remote_retrieve_body( $r );
		return array(
			'ok'    => true,
			'kod'   => (int) wp_remote_retrieve_response_code( $r ),
			'bayt'  => strlen( $govde ),
			'govde' => $govde,
			'kenar' => self::kenar( $r ),
		);
	}

	/**
	 * Cevap bir kenar hizmetinden (CDN ya da güvenlik duvarı hizmeti) mi geçti?
	 * Yalnız o hizmetin KENDİ koyduğu başlıklara bakılır; tahmin yürütülmez.
	 * Tanınmayan hizmet null döner; arayüz bunu "iz görmedik" diye söyler,
	 * "yok" demez.
	 *
	 * @param array|WP_Error $r wp_remote_get cevabı.
	 * @return ?string Görünen hizmet adı.
	 */
	public static function kenar( $r ) {
		$h  = wp_remote_retrieve_headers( $r );
		$al = static function ( $k ) use ( $h ) {
			if ( ! isset( $h[ $k ] ) ) {
				return '';
			}
			$v = $h[ $k ];
			return strtolower( is_array( $v ) ? implode( ',', $v ) : (string) $v );
		};
		$sunucu = $al( 'server' );
		$cdn    = $al( 'x-cdn' );
		if ( '' !== $al( 'cf-ray' ) || false !== strpos( $sunucu, 'cloudflare' ) ) {
			return 'Cloudflare';
		}
		if ( '' !== $al( 'x-sucuri-id' ) || false !== strpos( $sunucu, 'sucuri' ) ) {
			return 'Sucuri';
		}
		if ( '' !== $al( 'x-iinfo' ) || false !== strpos( $cdn, 'incapsula' ) || false !== strpos( $cdn, 'imperva' ) ) {
			return 'Imperva';
		}
		if ( false !== strpos( $sunucu, 'akamaighost' ) ) {
			return 'Akamai';
		}
		if ( '' !== $al( 'x-fastly-request-id' ) ) {
			return 'Fastly';
		}
		if ( false !== strpos( $sunucu, 'bunnycdn' ) ) {
			return 'Bunny CDN';
		}
		return null;
	}

	/* ── Render paritesi ──────────────────────────────────────────────────── */

	/**
	 * Örnek yazılarda ham HTML kapsaması ölçer.
	 *
	 * @param int $ornek Kaç yazı denenecek (yayın tarihine göre en yeniler).
	 * @return array{status:string, sayfalar:array, ortalama:?int}
	 */
	public static function render_parity( $ornek = 5, $tarayici_kimligi = false ) {
		$yazilar = get_posts(
			array(
				'post_type'   => array( 'post', 'page' ),
				'post_status' => 'publish',
				'numberposts' => $ornek,
				'orderby'     => 'modified',
				'order'       => 'DESC',
			)
		);
		if ( ! $yazilar ) {
			return array( 'status' => 'empty', 'sayfalar' => array(), 'ortalama' => null );
		}

		// Bot kimliği kenar katmanında durdurulduysa ham HTML tarayıcı
		// kimliğiyle ölçülür: soru "metin HTML'de mi", kimlik ikincil.
		$ajan     = $tarayici_kimligi ? null : GEOSEO_Bot_Matrix::get( 'gptbot' );
		$ua       = $ajan ? self::ua_kur( $ajan ) : self::TARAYICI;
		$sayfalar = array();
		$toplam   = array();

		foreach ( $yazilar as $y ) {
			$kapsama = self::kapsama( $y, $ua );
			if ( null === $kapsama['pct'] ) {
				continue;
			}
			$sayfalar[] = array(
				'id'    => (int) $y->ID,
				'title' => $y->post_title,
				'pct'   => $kapsama['pct'],
				'cumle' => $kapsama['cumle'],
			);
			$toplam[] = $kapsama['pct'];
		}

		if ( ! $toplam ) {
			return array( 'status' => 'unmeasurable', 'sayfalar' => array(), 'ortalama' => null );
		}
		usort(
			$sayfalar,
			static function ( $a, $b ) {
				return $a['pct'] - $b['pct']; // en kötü önce
			}
		);
		return array(
			'status'   => 'ok',
			'sayfalar' => $sayfalar,
			'ortalama' => (int) round( array_sum( $toplam ) / count( $toplam ) ),
		);
	}

	/**
	 * Bir yazının cümlelerinden kaçı ham HTML'de görünüyor.
	 *
	 * @return array{pct:?int, cumle:int}
	 */
	private static function kapsama( $yazi, $ua ) {
		$db = self::duz_metin( preg_replace( '~<script\b[^>]*>.*?</script>~is', ' ', (string) $yazi->post_content ) );

		// Ölçülebilir cümleler: kısa satırlar (başlık, buton) eşleşme için güvenilmez.
		$cumleler = array_values(
			array_filter(
				array_map( 'trim', preg_split( '/(?<=[.!?])\s+/u', $db ) ),
				static function ( $c ) {
					return mb_strlen( $c ) > 40;
				}
			)
		);
		if ( count( $cumleler ) < 2 ) {
			return array( 'pct' => null, 'cumle' => 0 ); // ölçüye elverişli metin yok
		}

		$r = wp_remote_get(
			get_permalink( $yazi ),
			array( 'timeout' => 12, 'user-agent' => $ua, 'headers' => GEOSEO_Bot_Logger::probe_headers(), 'redirection' => 3, 'sslverify' => false )
		);
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			return array( 'pct' => null, 'cumle' => 0 ); // erişilemiyorsa kapsama ÖLÇÜLMEZ
		}

		$ham = self::duz_metin(
			preg_replace( '~<(script|style|noscript)\b[^>]*>.*?</\1>~is', ' ', (string) wp_remote_retrieve_body( $r ) )
		);

		$bulunan = 0;
		foreach ( $cumleler as $c ) {
			// İlk 60 karakter yeter: tema kısaltma/kırpma yapsa bile baş taraf tutar.
			if ( false !== mb_stripos( $ham, mb_substr( $c, 0, 60 ) ) ) {
				$bulunan++;
			}
		}
		return array(
			'pct'   => (int) round( 100 * $bulunan / count( $cumleler ) ),
			'cumle' => count( $cumleler ),
		);
	}

	private static function duz_metin( $html ) {
		$d = preg_replace( '/<[^>]*>/', ' ', (string) $html );
		$d = html_entity_decode( $d, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $d ) );
	}
}
