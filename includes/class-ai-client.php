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
 * İKİ YOL:
 * 1. WordPress AI Client (`wp_ai_client_prompt`, WP 7.0+). Sağlayıcı ve anahtar
 *    sitenin tamamı için Ayarlar > Bağlayıcılar'da durur, modeli WordPress
 *    seçer; biz ne anahtar saklarız ne model adı. Varsa listede ilk sıradadır,
 *    ama kendiliğinden SEÇİLMEZ: özellik kullanıcı açana kadar kapalıdır.
 * 2. Doğrudan sağlayıcı: OpenAI, Anthropic, Google Gemini ve OpenAI-uyumlu
 *    herhangi bir uç nokta (yerel Ollama dahil; içerik evden hiç çıkmaz).
 *    WP 6.0-6.9 siteleri ve yerel model kullananlar için kalır.
 *
 * MODEL ADINA BAĞIMLI DEĞİLİZ: doğrudan yolda model listesi sağlayıcının kendi
 * ucundan gelir, kullanıcı oradan seçer. Bir model kapanınca hata "modelGone"
 * diye ayrılır ve ekran ne yapılacağını söyler.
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
 * AĞ İSTEĞİ YALNIZ TIKLA: değerlendirme, bağlantıyı kaydetme ve listeyi
 * yenileme. Ekran çizmek istek atmaz; bu yüzden connected() WordPress yolunda
 * is_supported_for_text_generation() ÇAĞIRMAZ (kalıcı nesne önbelleği olmayan
 * sitede her sayfa açılışında sağlayıcıya model listesi sorar).
 *
 * Plugin Check'in bu dosyada verdiği DirectIntegration uyarısı bilinçli olarak
 * susturulmamıştır: incelemeci görsün, gerekçe yukarıda (2. yol).
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_AI_Client {

	const SAYAC = 'geoseo_ai_usage'; // array{ay: string, adet: int}
	const LISTE = 'geoseo_ai_models'; // array{hedef, time, models: array{id, ends}[], err: string}
	const SURE  = 120;               // saniye; düşünen modeller 60 saniyeyi aşabiliyor

	/**
	 * Desteklenen sağlayıcılar.
	 *
	 * `model` ÖNERİDİR, bağımlılık değil: kullanıcı listeden seçmediyse ve
	 * öneri sağlayıcının listesinde hâlâ duruyorsa kullanılır (bkz. model()).
	 */
	public static function providers() {
		$liste = array();
		if ( function_exists( 'wp_ai_client_prompt' ) ) {
			$liste['wordpress'] = array( 'label' => 'WordPress AI', 'model' => '' );
		}
		return $liste + array(
			'openai'    => array( 'label' => 'OpenAI', 'model' => 'gpt-6.1-terra' ),
			'anthropic' => array( 'label' => 'Anthropic Claude', 'model' => 'claude-haiku-5-5' ),
			'gemini'    => array( 'label' => 'Google Gemini', 'model' => 'gemini-3.5-flash-lite' ),
			'custom'    => array( 'label' => '', 'model' => '' ), // etiket copy'den gelir
		);
	}

	public static function connected() {
		$ayar = GEOSEO_Settings::all();
		if ( 'wordpress' === $ayar['ai_provider'] ) {
			return self::wp_hazir();
		}
		// Özel uç noktada anahtar şart değil: yerel model (Ollama) anahtar istemez.
		if ( 'custom' === $ayar['ai_provider'] ) {
			return '' !== (string) $ayar['ai_endpoint'];
		}
		return '' !== (string) $ayar['ai_provider'] && '' !== self::key();
	}

	/**
	 * WordPress yolu hazır mı: YZ bu sitede açık ve Bağlayıcılar'da en az bir
	 * yapay zeka sağlayıcısının eklentisi etkin, anahtarı girilmiş. Ağa çıkmaz;
	 * anahtarın GEÇERLİ olup olmadığını ilk değerlendirme gösterir.
	 */
	public static function wp_hazir() {
		if ( ! function_exists( 'wp_ai_client_prompt' ) || ! function_exists( 'wp_get_connectors' ) ) {
			return false;
		}
		if ( function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() ) {
			return false;
		}
		foreach ( wp_get_connectors() as $b ) {
			if ( ! isset( $b['type'] ) || 'ai_provider' !== $b['type'] ) {
				continue;
			}
			$etkin = isset( $b['plugin']['is_active'] ) ? $b['plugin']['is_active'] : null;
			if ( is_callable( $etkin ) && ! call_user_func( $etkin ) ) {
				continue;
			}
			$k = isset( $b['authentication'] ) ? $b['authentication'] : array();
			if ( ! isset( $k['method'] ) || 'api_key' !== $k['method'] ) {
				return true; // anahtar istemeyen sağlayıcı (yerel model gibi)
			}
			if ( ! empty( $k['env_var_name'] ) && getenv( $k['env_var_name'] ) ) {
				return true;
			}
			if ( ! empty( $k['constant_name'] ) && defined( $k['constant_name'] ) && constant( $k['constant_name'] ) ) {
				return true;
			}
			if ( ! empty( $k['setting_name'] ) && get_option( $k['setting_name'], '' ) ) {
				return true;
			}
		}
		return false;
	}

	/* ── Model listesi (sağlayıcının kendi ucundan) ──────────────────────── */

	/** Liste hangi sağlayıcıya ait: hedef değişince eski liste kendiliğinden geçersizdir. */
	private static function hedef() {
		$ayar = GEOSEO_Settings::all();
		return $ayar['ai_provider'] . ( 'custom' === $ayar['ai_provider'] ? '|' . $ayar['ai_endpoint'] : '' );
	}

	/**
	 * Kayıtlı liste; ağa çıkmaz. Hiç çekilmediyse null.
	 *
	 * @return array{time:int, models:array, err:string}|null
	 */
	public static function models() {
		$l = get_option( self::LISTE );
		if ( ! is_array( $l ) || ! isset( $l['hedef'], $l['models'] ) || $l['hedef'] !== self::hedef() ) {
			return null;
		}
		return $l;
	}

	/**
	 * Kullanılacak model: kullanıcının seçimi, yoksa sağlayıcının listesinde
	 * hâlâ duran öneri. İkisi de yoksa '' döner; yerine model UYDURULMAZ,
	 * çünkü modelin fiyatını kullanıcı öder.
	 */
	public static function model() {
		$ayar = GEOSEO_Settings::all();
		if ( '' !== (string) $ayar['ai_model'] ) {
			return (string) $ayar['ai_model'];
		}
		$s     = self::providers();
		$oneri = isset( $s[ $ayar['ai_provider'] ] ) ? $s[ $ayar['ai_provider'] ]['model'] : '';
		$liste = self::models();
		if ( '' !== $oneri && $liste && $liste['models'] && ! in_array( $oneri, wp_list_pluck( $liste['models'], 'id' ), true ) ) {
			return '';
		}
		return $oneri;
	}

	/**
	 * Listeyi sağlayıcıdan çeker ve saklar. İstekte anahtardan başka bir şey
	 * yoktur. Çekilemezse eldeki liste korunur, nedeni `err` alanına yazılır.
	 */
	public static function refresh_models() {
		$saglayici = (string) GEOSEO_Settings::get( 'ai_provider' );
		if ( '' === $saglayici || 'wordpress' === $saglayici || ! self::connected() ) {
			delete_option( self::LISTE );
			return;
		}
		$adres = array(
			'anthropic' => 'https://api.anthropic.com/v1/models?limit=1000',
			'gemini'    => 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000',
		);
		$yanit = wp_remote_get(
			isset( $adres[ $saglayici ] ) ? $adres[ $saglayici ] : self::kok( $saglayici ) . '/models',
			array(
				'timeout'     => 20,
				'redirection' => 0, // yönlendirme anahtarı başka bir sunucuya taşırdı
				'headers'     => self::basliklar( $saglayici ),
			)
		);
		$hata   = self::http_hatasi( $yanit );
		$govde  = is_wp_error( $yanit ) ? null : json_decode( (string) wp_remote_retrieve_body( $yanit ), true );
		$satir  = 'gemini' === $saglayici ? 'models' : 'data';
		$eski   = self::models();
		$liste  = $eski ? $eski['models'] : array();
		if ( null !== $hata ) {
			$mesaj = $hata['err'];
		} elseif ( ! isset( $govde[ $satir ] ) || ! is_array( $govde[ $satir ] ) ) {
			$mesaj = 'unexpected shape';
		} else {
			$mesaj = '';
			$liste = self::sohbet_modelleri( $saglayici, $govde[ $satir ] );
		}
		update_option(
			self::LISTE,
			array(
				'hedef'  => self::hedef(),
				'time'   => '' === $mesaj || ! $eski ? time() : (int) $eski['time'],
				'models' => $liste,
				'err'    => $mesaj,
			),
			false
		);
	}

	/**
	 * Yazı değerlendirebilecek modeller, yenisi üstte. Kapanış tarihini OpenAI
	 * (shutdown_date) ve Anthropic (retires_at) bildirir; Gemini bildirmez.
	 */
	private static function sohbet_modelleri( $saglayici, array $satirlar ) {
		// Metin yazmayan ya da sohbet ucunda çalışmayan aileler.
		$disarida = 'custom' === $saglayici
			? '~embed|whisper|rerank~i'
			: '~embed|whisper|tts|dall-e|image|moderation|audio|realtime|transcribe|translate|sora|veo|imagen|lyria|babbage|davinci|instruct|deep-research|computer-use|robotics|live|aqa~i';
		$cikti    = array();
		foreach ( $satirlar as $m ) {
			$id = is_array( $m ) ? (string) ( isset( $m['id'] ) ? $m['id'] : ( isset( $m['name'] ) ? $m['name'] : '' ) ) : '';
			$id = sanitize_text_field( preg_replace( '~^models/~', '', $id ) );
			if ( '' === $id || preg_match( $disarida, $id ) ) {
				continue;
			}
			if ( 'gemini' === $saglayici && ! in_array( 'generateContent', isset( $m['supportedGenerationMethods'] ) ? (array) $m['supportedGenerationMethods'] : array(), true ) ) {
				continue;
			}
			$bitis = 0;
			foreach ( array( 'shutdown_date', 'retires_at' ) as $alan ) {
				if ( ! empty( $m[ $alan ] ) && is_string( $m[ $alan ] ) ) {
					$bitis = (int) strtotime( $m[ $alan ] );
				}
			}
			// Anthropic'te geçmiş tarih "kapandı" demek değildir; hükmü lifecycle verir.
			$kapandi = isset( $m['lifecycle'] ) ? 'retired' === $m['lifecycle'] : ( $bitis && $bitis <= time() );
			if ( $kapandi ) {
				continue;
			}
			$dogum        = isset( $m['created'] ) ? (int) $m['created'] : ( isset( $m['created_at'] ) ? (int) strtotime( (string) $m['created_at'] ) : 0 );
			$cikti[ $id ] = array( 'id' => $id, 'ends' => $bitis > time() ? $bitis : 0, 'dogum' => $dogum );
		}
		$cikti = array_values( $cikti );
		$sira  = array_flip( wp_list_pluck( $cikti, 'id' ) ); // usort PHP 7.4'te kararlı değil
		usort(
			$cikti,
			static function ( $a, $b ) use ( $sira ) {
				return $a['dogum'] === $b['dogum'] ? $sira[ $a['id'] ] - $sira[ $b['id'] ] : $b['dogum'] - $a['dogum'];
			}
		);
		return array_map(
			static function ( $m ) {
				return array( 'id' => $m['id'], 'ends' => $m['ends'] );
			},
			array_slice( $cikti, 0, 300 )
		);
	}

	private static function kok( $saglayici ) {
		return 'custom' === $saglayici
			? rtrim( (string) GEOSEO_Settings::get( 'ai_endpoint' ), '/' )
			: 'https://api.openai.com/v1';
	}

	private static function basliklar( $saglayici ) {
		$b = array( 'Content-Type' => 'application/json' );
		if ( 'anthropic' === $saglayici ) {
			$b['x-api-key']         = self::key();
			$b['anthropic-version'] = '2023-06-01';
		} elseif ( 'gemini' === $saglayici ) {
			$b['x-goog-api-key'] = self::key();
		} elseif ( '' !== self::key() ) {
			$b['Authorization'] = 'Bearer ' . self::key();
		}
		return $b;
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
	 * errKind: noKey | limit | noModel | modelGone | wpModelGone | wpNoModel | provider | parse
	 *
	 * @return array{ok:bool, text?:string, err?:string, errKind?:string, model?:string}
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
		$model     = 'wordpress' === $saglayici ? '' : self::model();
		if ( '' === $model && 'wordpress' !== $saglayici ) {
			return array( 'ok' => false, 'errKind' => 'noModel', 'err' => '' );
		}

		switch ( $saglayici ) {
			case 'wordpress':
				$r = self::wordpress( $sistem, $mesaj );
				break;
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
		} elseif ( 'modelGone' === $r['errKind'] ) {
			$r['model'] = $model;
			self::refresh_models(); // Ayarlar güncel listeyle açılsın
		}
		return $r;
	}

	/** WordPress AI Client: sağlayıcı Bağlayıcılar'dan, model WordPress'ten gelir. */
	private static function wordpress( $sistem, $mesaj ) {
		// Çekirdeğin varsayılanı 30 saniye; düşünen modele yetmez. Yalnız bu çağrıda uzar.
		$sure = static function () {
			return (float) self::SURE;
		};
		add_filter( 'wp_ai_client_default_request_timeout', $sure );
		try {
			$metin = wp_ai_client_prompt( $mesaj )
				->using_system_instruction( $sistem )
				->using_max_tokens( 8000 )
				->generate_text();
		} catch ( \Throwable $e ) {
			$metin = new WP_Error( 'geoseo_ai', $e->getMessage() );
		}
		remove_filter( 'wp_ai_client_default_request_timeout', $sure );

		if ( is_wp_error( $metin ) ) {
			$veri = $metin->get_error_data();
			$kod  = is_array( $veri ) && isset( $veri['status'] ) ? (int) $veri['status'] : 0;
			$err  = mb_substr( $metin->get_error_message(), 0, 200 );
			// Yanlış anahtarda çekirdek sağlayıcının 401'ini yutar, "No models found" der.
			$bos  = false !== stripos( $err, 'No models found' );
			return array(
				'ok'      => false,
				'errKind' => $bos ? 'wpNoModel' : ( self::model_kapali_mi( $kod, '', $err ) ? 'wpModelGone' : 'provider' ),
				'err'     => $err,
			);
		}
		if ( ! is_string( $metin ) || '' === trim( $metin ) ) {
			return array( 'ok' => false, 'errKind' => 'parse', 'err' => 'empty text' );
		}
		return array( 'ok' => true, 'text' => $metin );
	}

	private static function openai_uyumlu( $saglayici, $model, $sistem, $mesaj ) {
		$kok = self::kok( $saglayici );
		if ( '' === $kok ) {
			return array( 'ok' => false, 'errKind' => 'provider', 'err' => 'endpoint missing' );
		}
		$yanit = wp_remote_post(
			$kok . '/chat/completions',
			array(
				'timeout'     => self::SURE,
				'redirection' => 0, // yönlendirme anahtarı başka bir sunucuya taşırdı
				'headers'     => self::basliklar( $saglayici ),
				'body'        => wp_json_encode(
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
				'headers'     => self::basliklar( 'anthropic' ),
				'body'        => wp_json_encode(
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
				'headers'     => self::basliklar( 'gemini' ),
				'body'        => wp_json_encode(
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

	/** Bağlantı ya da HTTP hatası varsa hata cevabı, yoksa null. */
	private static function http_hatasi( $yanit ) {
		if ( is_wp_error( $yanit ) ) {
			return array( 'ok' => false, 'errKind' => 'provider', 'err' => $yanit->get_error_message() );
		}
		$kod = (int) wp_remote_retrieve_response_code( $yanit );
		if ( $kod >= 200 && $kod < 300 ) {
			return null;
		}
		$govde = json_decode( (string) wp_remote_retrieve_body( $yanit ), true );
		$e     = is_array( $govde ) && isset( $govde['error'] ) ? $govde['error'] : array();
		$mesaj = is_string( $e ) ? $e : ( isset( $e['message'] ) && is_string( $e['message'] ) ? $e['message'] : '' );
		$tur   = '';
		foreach ( array( 'code', 'type', 'status' ) as $alan ) { // OpenAI | Anthropic | Gemini
			$tur .= is_array( $e ) && isset( $e[ $alan ] ) && is_string( $e[ $alan ] ) ? ' ' . $e[ $alan ] : '';
		}
		return array(
			'ok'      => false,
			'errKind' => self::model_kapali_mi( $kod, $tur, $mesaj ) ? 'modelGone' : 'provider',
			'err'     => 'HTTP ' . $kod . ( $mesaj ? ': ' . mb_substr( $mesaj, 0, 160 ) : '' ),
		);
	}

	/**
	 * Hata "bu model yok" mu diyor? 404 tek başına yetmez: yanlış uç nokta ve
	 * OpenAI'ın "This is not a chat model" cevabı da 404'tür; ikisinde de
	 * "model kapandı" demek kullanıcıyı yanlış yere yollar.
	 */
	private static function model_kapali_mi( $kod, $tur, $mesaj ) {
		if ( $kod < 400 || $kod >= 500 ) {
			return false;
		}
		if ( preg_match( '~model_not_found|not_found_error|NOT_FOUND~', $tur ) ) {
			return true;
		}
		return (bool) preg_match( '~\bmodels?\b.*(not found|does not exist|deprecated|retired|decommissioned|shut ?down|no longer (available|supported))|not_found_error|not found.*\bmodel\b~is', $mesaj );
	}

	/**
	 * Ortak çözümleme: HTTP hatası, sağlayıcı hatası, metin çıkarımı.
	 *
	 * $al gövdeden cevabı verir: düz metin ya da parça listesi. Listede İLK
	 * parça cevap olmayabilir; düşünen modeller önce düşünme parçası yollar.
	 * Yalnız metin parçaları birleştirilir.
	 */
	private static function coz( $yanit, callable $al ) {
		$hata = self::http_hatasi( $yanit );
		if ( null !== $hata ) {
			return $hata;
		}
		$govde = json_decode( (string) wp_remote_retrieve_body( $yanit ), true );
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
