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
			return array( 'status' => 'unreachable', 'baseline' => null, 'agents' => array(), 'engelli' => array() );
		}

		$ajanlar = array();
		$engelli = array();
		foreach ( self::TEMSILCILER as $token ) {
			$ajan = GEOSEO_Bot_Matrix::get( $token );
			if ( ! $ajan ) {
				continue;
			}
			$sonuc = self::cek( $url, self::ua_kur( $ajan ) );
			$tani  = self::tani_koy( $taban, $sonuc );
			$ajanlar[ $token ] = array(
				'name'   => $ajan['name'],
				'status' => $sonuc['kod'],
				'bytes'  => $sonuc['bayt'],
				'verdict' => $tani,
			);
			if ( 'ok' !== $tani ) {
				$engelli[] = $token;
			}
		}

		return array(
			'status'   => 'ok',
			'baseline' => $taban['kod'],
			'agents'   => $ajanlar,
			'engelli'  => $engelli,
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

	/** Ajanın gerçek kullanıcı ajanı dizgisine yakın bir kimlik kurar. */
	private static function ua_kur( array $ajan ) {
		return 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; '
			. $ajan['name'] . '/1.0; +https://www.turksem.com/geoseo';
	}

	private static function cek( $url, $ua ) {
		$r = wp_remote_get(
			$url,
			array(
				'timeout'     => 12,
				'user-agent'  => $ua,
				'redirection' => 3,
				'sslverify'   => false, // kendi sunucumuz; yerel sertifika sorunları teşhisi bozmasın
			)
		);
		if ( is_wp_error( $r ) ) {
			return array( 'ok' => false, 'kod' => 0, 'bayt' => 0, 'govde' => '' );
		}
		$govde = (string) wp_remote_retrieve_body( $r );
		return array(
			'ok'    => true,
			'kod'   => (int) wp_remote_retrieve_response_code( $r ),
			'bayt'  => strlen( $govde ),
			'govde' => $govde,
		);
	}

	/* ── Render paritesi ──────────────────────────────────────────────────── */

	/**
	 * Örnek yazılarda ham HTML kapsaması ölçer.
	 *
	 * @param int $ornek Kaç yazı denenecek (yayın tarihine göre en yeniler).
	 * @return array{status:string, sayfalar:array, ortalama:?int}
	 */
	public static function render_parity( $ornek = 5 ) {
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

		$ajan     = GEOSEO_Bot_Matrix::get( 'gptbot' );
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
			array( 'timeout' => 12, 'user-agent' => $ua, 'redirection' => 3, 'sslverify' => false )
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
