<?php
/**
 * GEOSEO — BYOK yapay zeka istemcisi (kullanıcı KENDİ anahtarını bağlar).
 *
 * NEDEN BYOK: SaaS rakipler ayda 99-800 dolar alıyor ve o paranın büyük
 * kısmı LLM sorgu maliyeti. Kullanıcı kendi anahtarını bağlayınca aynı iş
 * ayda birkaç dolara iner, veri KULLANICININ seçtiği sağlayıcıya gider ve
 * biz aradan tamamen çıkarız. Bu, eklentinin "eve telefon yok" duruşunun
 * zekalı halidir: dış istek var ama hedefini ve anahtarını kullanıcı seçer.
 *
 * SAĞLAYICILAR: OpenAI, Anthropic, Google Gemini ve OpenAI-uyumlu herhangi
 * bir uç nokta (yerel Ollama dahil; gizliliğe en düşkün kullanıcı modeli
 * kendi makinesinde çalıştırır, içerik evden hiç çıkmaz).
 *
 * GÜVENLİK:
 * - Anahtar yalnız `wp_options` içinde durur ve YALNIZ sunucu tarafında
 *   okunur; hiçbir AJAX cevabına, HTML'e ya da JS'e yazılmaz. Arayüz yalnız
 *   "kayıtlı" bilgisini görür.
 * - AUTH_KEY tuzuyla XOR + base64 ile saklanır. Bu ŞİFRELEME DEĞİL
 *   karartmadır ve yorumda dürüstçe böyle yazar: veritabanı dökümü tek
 *   başına anahtarı ele vermesin diye vardır. Sunucuya girebilen zaten
 *   wp-config'i de okur; o tehdide karşı hiçbir eklenti anahtar koruyamaz.
 * - Aylık koşu SINIRI kullanıcının faturasını korur (varsayılan 100).
 *
 * NEDEN WordPress AI Client (wp_ai_client_prompt, WP 7.0) DEĞİL: eklenti
 * WP 6.0'a kadar destek verir ve OpenAI-uyumlu ÖZEL uç nokta (yerel Ollama)
 * bizim için birinci sınıf senaryodur. Plugin Check'in bu dosyada verdiği
 * DirectIntegration uyarısı bilinçli olarak susturulmamıştır: incelemeci
 * görsün, gerekçe burada. WP 7.0+ kurulumlarda AI Client'a köprü, çekirdek
 * API olgunlaşınca değerlendirilecek.
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_AI_Client {

	const SAYAC = 'geoseo_ai_usage'; // array{ay: string, adet: int}
	const SURE  = 120;               // saniye; düşünen modeller 60 saniyeyi aşabiliyor

	/**
	 * Desteklenen sağlayıcılar ve varsayılan modelleri.
	 *
	 * MODEL ADI ESKİR: 1.1.0'ın OpenAI ve Gemini varsayılanları Aralık 2026'da
	 * sağlayıcılarınca kapatıldı ve değerlendirme hata vermeye başladı. Her
	 * sürümden önce sağlayıcıların kullanımdan kaldırma sayfalarına bakılır.
	 */
	public static function providers() {
		return array(
			'openai'    => array( 'label' => 'OpenAI', 'model' => 'gpt-6.1-terra' ),
			'anthropic' => array( 'label' => 'Anthropic Claude', 'model' => 'claude-haiku-5-5' ),
			'gemini'    => array( 'label' => 'Google Gemini', 'model' => 'gemini-3.5-flash-lite' ),
			'custom'    => array( 'label' => '', 'model' => '' ), // etiket copy'den gelir
		);
	}

	public static function connected() {
		$ayar = GEOSEO_Settings::all();
		// Özel uç noktada anahtar şart değil: yerel model (Ollama) anahtar istemez.
		if ( 'custom' === $ayar['ai_provider'] ) {
			return '' !== (string) $ayar['ai_endpoint'];
		}
		return '' !== (string) $ayar['ai_provider'] && '' !== self::key();
	}

	/* ── Anahtar saklama ─────────────────────────────────────────────────── */

	public static function store_key( $ham ) {
		GEOSEO_Settings::update( array( 'ai_key' => self::karart( (string) $ham ) ) );
	}

	private static function key() {
		return self::aydinlat( (string) GEOSEO_Settings::get( 'ai_key' ) );
	}

	/** Karartma (şifreleme DEĞİL): DB dökümü tek başına anahtarı vermesin. */
	private static function karart( $duz ) {
		if ( '' === $duz ) {
			return '';
		}
		$tuz = wp_salt( 'auth' );
		$cik = '';
		for ( $i = 0, $n = strlen( $duz ); $i < $n; $i++ ) {
			$cik .= $duz[ $i ] ^ $tuz[ $i % strlen( $tuz ) ];
		}
		return base64_encode( $cik ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- karartma, veri kaçırma değil.
	}

	private static function aydinlat( $sakli ) {
		if ( '' === $sakli ) {
			return '';
		}
		$ham = base64_decode( $sakli, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( false === $ham ) {
			return '';
		}
		return self::karart_xor( $ham );
	}

	private static function karart_xor( $veri ) {
		$tuz = wp_salt( 'auth' );
		$cik = '';
		for ( $i = 0, $n = strlen( $veri ); $i < $n; $i++ ) {
			$cik .= $veri[ $i ] ^ $tuz[ $i % strlen( $tuz ) ];
		}
		return $cik;
	}

	/* ── Aylık sınır ─────────────────────────────────────────────────────── */

	public static function usage() {
		$s  = get_option( self::SAYAC, array() );
		$ay = gmdate( 'Y-m' );
		if ( ! is_array( $s ) || ( isset( $s['ay'] ) && $s['ay'] !== $ay ) ) {
			$s = array( 'ay' => $ay, 'adet' => 0 );
		}
		return array( 'ay' => $ay, 'adet' => isset( $s['adet'] ) ? (int) $s['adet'] : 0 );
	}

	private static function sayac_artir() {
		$s = self::usage();
		$s['adet']++;
		update_option( self::SAYAC, $s, false );
	}

	/* ── Sohbet çağrısı ──────────────────────────────────────────────────── */

	/**
	 * Tek istek: sistem + kullanıcı mesajı gönderir, düz metin cevap döndürür.
	 *
	 * @return array{ok:bool, text?:string, err?:string, errKind?:string}
	 */
	public static function complete( $sistem, $mesaj ) {
		$ayar = GEOSEO_Settings::all();
		if ( ! self::connected() ) {
			return array( 'ok' => false, 'errKind' => 'noKey', 'err' => '' );
		}
		$sinir = (int) $ayar['ai_monthly_limit'];
		if ( $sinir > 0 && self::usage()['adet'] >= $sinir ) {
			return array( 'ok' => false, 'errKind' => 'limit', 'err' => '' );
		}

		$saglayici = (string) $ayar['ai_provider'];
		$model     = (string) $ayar['ai_model'];
		if ( '' === $model && isset( self::providers()[ $saglayici ] ) ) {
			$model = self::providers()[ $saglayici ]['model'];
		}

		switch ( $saglayici ) {
			case 'anthropic':
				$r = self::anthropic( $model, $sistem, $mesaj );
				break;
			case 'gemini':
				$r = self::gemini( $model, $sistem, $mesaj );
				break;
			case 'openai':
			case 'custom':
			default:
				$r = self::openai_uyumlu( $saglayici, $model, $sistem, $mesaj );
				break;
		}

		if ( $r['ok'] ) {
			self::sayac_artir();
		}
		return $r;
	}

	private static function openai_uyumlu( $saglayici, $model, $sistem, $mesaj ) {
		$ayar = GEOSEO_Settings::all();
		$kok  = 'custom' === $saglayici
			? rtrim( (string) $ayar['ai_endpoint'], '/' )
			: 'https://api.openai.com/v1';
		if ( '' === $kok ) {
			return array( 'ok' => false, 'errKind' => 'provider', 'err' => 'endpoint missing' );
		}
		$baslik = array( 'Content-Type' => 'application/json' );
		if ( '' !== self::key() ) {
			$baslik['Authorization'] = 'Bearer ' . self::key();
		}
		$yanit = wp_remote_post(
			$kok . '/chat/completions',
			array(
				'timeout'     => self::SURE,
				'redirection' => 0, // yönlendirme anahtarı başka bir sunucuya taşırdı
				'headers'     => $baslik,
				'body'    => wp_json_encode(
					array(
						'model'    => $model,
						'messages' => array(
							array( 'role' => 'system', 'content' => $sistem ),
							array( 'role' => 'user', 'content' => $mesaj ),
						),
					)
				),
			)
		);
		return self::coz(
			$yanit,
			static function ( $g ) {
				return isset( $g['choices'][0]['message']['content'] ) ? $g['choices'][0]['message']['content'] : null;
			}
		);
	}

	private static function anthropic( $model, $sistem, $mesaj ) {
		$yanit = wp_remote_post(
			'https://api.anthropic.com/v1/messages',
			array(
				'timeout'     => self::SURE,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'      => 'application/json',
					'x-api-key'         => self::key(),
					'anthropic-version' => '2023-06-01',
				),
				'body'    => wp_json_encode(
					array(
						'model'      => $model,
						'max_tokens' => 8000, // düşünen modellerde düşünme payı da bu tavandan yer
						'system'     => $sistem,
						'messages'   => array( array( 'role' => 'user', 'content' => $mesaj ) ),
					)
				),
			)
		);
		return self::coz(
			$yanit,
			static function ( $g ) {
				return isset( $g['content'] ) ? $g['content'] : null;
			}
		);
	}

	private static function gemini( $model, $sistem, $mesaj ) {
		$yanit = wp_remote_post(
			'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent',
			array(
				'timeout'     => self::SURE,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => self::key(),
				),
				'body'    => wp_json_encode(
					array(
						'system_instruction' => array( 'parts' => array( array( 'text' => $sistem ) ) ),
						'contents'           => array( array( 'parts' => array( array( 'text' => $mesaj ) ) ) ),
					)
				),
			)
		);
		return self::coz(
			$yanit,
			static function ( $g ) {
				return isset( $g['candidates'][0]['content']['parts'] ) ? $g['candidates'][0]['content']['parts'] : null;
			}
		);
	}

	/**
	 * Ortak çözümleme: HTTP hatası, sağlayıcı hatası, metin çıkarımı.
	 *
	 * $al gövdeden cevabı verir: düz metin ya da parça listesi. Listede İLK
	 * parça cevap olmayabilir; düşünen modeller önce düşünme parçası yollar.
	 * Yalnız metin parçaları birleştirilir.
	 */
	private static function coz( $yanit, callable $al ) {
		if ( is_wp_error( $yanit ) ) {
			return array( 'ok' => false, 'errKind' => 'provider', 'err' => $yanit->get_error_message() );
		}
		$kod   = (int) wp_remote_retrieve_response_code( $yanit );
		$govde = json_decode( (string) wp_remote_retrieve_body( $yanit ), true );
		if ( $kod < 200 || $kod >= 300 ) {
			$mesaj = '';
			if ( is_array( $govde ) ) {
				// OpenAI/Gemini: error.message; Anthropic: error.message.
				$mesaj = isset( $govde['error']['message'] ) ? (string) $govde['error']['message'] : '';
			}
			return array(
				'ok'      => false,
				'errKind' => 'provider',
				'err'     => 'HTTP ' . $kod . ( $mesaj ? ': ' . mb_substr( $mesaj, 0, 160 ) : '' ),
			);
		}
		$deger = is_array( $govde ) ? $al( $govde ) : null;
		if ( is_array( $deger ) ) {
			$metin = '';
			foreach ( $deger as $parca ) {
				$dusunme = ! empty( $parca['thought'] ) || ( isset( $parca['type'] ) && 'text' !== $parca['type'] );
				if ( ! $dusunme && isset( $parca['text'] ) && is_string( $parca['text'] ) ) {
					$metin .= $parca['text'];
				}
			}
			$deger = $metin;
		}
		if ( null === $deger ) {
			return array( 'ok' => false, 'errKind' => 'parse', 'err' => 'unexpected shape' );
		}
		if ( ! is_string( $deger ) || '' === trim( $deger ) ) {
			return array( 'ok' => false, 'errKind' => 'parse', 'err' => 'empty text' );
		}
		return array( 'ok' => true, 'text' => $deger );
	}
}
