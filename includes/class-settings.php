<?php
// GEOSEO ayarları — TEK erişim noktası. Option şeması, varsayılanlar ve
// sanitize burada durur; başka hiçbir sınıf get_option'ı doğrudan çağırmaz.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Settings {

	const OPTION = 'geoseo_settings';

	/** Varsayılanlar — sihirbaz ve Settings sayfası aynı şemadan okur. */
	public static function defaults() {
		return array(
			'bot_log'        => 1,      // AI bot kaydı (varsayılan açık; sihirbaz onaylatır)
			'retention_days' => 90,     // 30 | 60 | 90
			'sampling'       => 1,      // 1/N örnekleme (1 = hepsi)
			'referral_track' => 1,      // AI kaynaklı ziyaretçi sayımı
			/* Bot doğrulama her zaman çalışır (paketteki liste + ters DNS). Bu
			   anahtar yalnız sağlayıcıların listelerini GÜNLÜK ÇEKER: dış istek
			   olduğu için varsayılan kapalı. */
			'verify_lists'   => 0,
			'indexnow'       => 0,      // sihirbazda tek tıkla açılır
			'indexnow_key'   => '',     // activation'da üretilir
			'schema'         => 1,      // tamamlayıcı şema (çakışmada kendini kapatır)
			'llms_published' => 0,
			'llms_body'      => '',     // yayınlanan llms.txt gövdesi
			'bot_rules'      => array(),// bot => 'allow'|'block' (yalnız değiştirilenler)
			'bridge'         => 0,      // koruma kalkanı köprüsü (opt-in)
			'keep_data'      => 1,      // uninstall politikası: 1=verileri bırak
			'wizard_done'    => 0,
			/* 1.1b mailleri. Varsayılan KAPALI: güncelleme alan kurulum habersiz
			   mail almaz; yeni kurulumda kurulum ekranı açık seçim olarak sunar. */
			'alert_email'    => 0,      // erişim kaybı uyarısı (yalnız değişimde)
			'digest'         => 0,      // haftalık özet
			/* İçerik Zekası (BYOK): kullanıcı KENDİ yapay zeka anahtarını
			   bağlar. Varsayılan boş = özellik kapalı, hiçbir şey gönderilmez. */
			'ai_provider'    => '',     // '' | wordpress (WP 7.0+) | openai | anthropic | gemini | custom
			'ai_key'         => '',     // karartılmış (GEOSEO_AI_Client::store_key yazar)
			'ai_model'       => '',     // boşsa listedeki öneri (GEOSEO_AI_Client::model)
			'ai_endpoint'    => '',     // yalnız custom: OpenAI-uyumlu kök adres
			'ai_monthly_limit' => 100,  // kullanıcının faturasını koruyan tavan
		);
	}

	public static function all() {
		$kayitli = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $kayitli ) ? $kayitli : array(), self::defaults() );
	}

	public static function get( $anahtar ) {
		$hepsi = self::all();
		return isset( $hepsi[ $anahtar ] ) ? $hepsi[ $anahtar ] : null;
	}

	/** Kısmi güncelleme — yalnız şemada olan anahtarlar, sanitize edilerek. */
	public static function update( array $degisim ) {
		$mevcut = self::all();
		$temiz  = self::sanitize( $degisim );
		// autoload AÇIK: ayarlar her ön yüz isteğinde okunur; kapalıyken her
		// sayfa görüntüleme fazladan bir veritabanı sorgusu açıyordu.
		update_option( self::OPTION, array_merge( $mevcut, $temiz ), true );
	}

	/**
	 * Çok satırlı düz metin (llms.txt gövdesi). sanitize_textarea_field
	 * KULLANILMAZ: yüzde kodlu baytları siler ve Latin dışı adresli her linki
	 * bozardı ("/%E6%97%A5.../" -> "//").
	 */
	public static function duz_metin( $s ) {
		$s = wp_strip_all_tags( wp_check_invalid_utf8( (string) $s ) );
		$s = str_replace( array( "\r\n", "\r" ), "\n", $s );
		return trim( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s ) );
	}

	private static function sanitize( array $girdi ) {
		$out = array();
		foreach ( $girdi as $k => $v ) {
			switch ( $k ) {
				case 'bot_log':
				case 'referral_track':
				case 'verify_lists':
				case 'indexnow':
				case 'schema':
				case 'llms_published':
				case 'bridge':
				case 'keep_data':
				case 'wizard_done':
				case 'alert_email':
				case 'digest':
					$out[ $k ] = $v ? 1 : 0;
					break;
				case 'retention_days':
					$out[ $k ] = in_array( (int) $v, array( 30, 60, 90 ), true ) ? (int) $v : 90;
					break;
				case 'sampling':
					$out[ $k ] = max( 1, min( 100, (int) $v ) );
					break;
				case 'ai_provider':
					$out[ $k ] = is_string( $v ) && isset( GEOSEO_AI_Client::providers()[ $v ] ) ? $v : '';
					break;
				case 'ai_key':
					// Karartılmış değer olduğu gibi saklanır (store_key üretir).
					$out[ $k ] = (string) $v;
					break;
				case 'ai_model':
					$out[ $k ] = sanitize_text_field( (string) $v );
					break;
				case 'ai_endpoint':
					$temiz_uc  = esc_url_raw( (string) $v );
					// Yerel model (http://localhost:11434/v1) meşru; şema http(s) olmalı.
					$out[ $k ] = preg_match( '~^https?://~', $temiz_uc ) ? $temiz_uc : '';
					break;
				case 'ai_monthly_limit':
					$out[ $k ] = max( 0, min( 10000, (int) $v ) );
					break;
				case 'indexnow_key':
					// IndexNow şartı: 8-128 karakter. Süzgeçten kısa çıkan anahtar
					// GEÇERSİZDİR; '' bırakılır ki ensure_key yenisini üretsin.
					$temiz     = preg_replace( '/[^a-f0-9]/', '', (string) $v );
					$out[ $k ] = strlen( $temiz ) >= 8 ? $temiz : '';
					break;
				case 'llms_body':
					// Düz metin dosyası: HTML istemiyoruz ama satır yapısı korunmalı.
					$out[ $k ] = self::duz_metin( $v );
					break;
				case 'bot_rules':
					$kurallar = array();
					if ( is_array( $v ) ) {
						$gecerli = GEOSEO_Bot_Matrix::tokens();
						foreach ( $v as $bot => $karar ) {
							if ( in_array( $bot, $gecerli, true ) && in_array( $karar, array( 'allow', 'block' ), true ) ) {
								$kurallar[ $bot ] = $karar;
							}
						}
					}
					$out[ $k ] = $kurallar;
					break;
			}
		}
		return $out;
	}
}

/**
 * AI ajan kütüğü okuyucusu — generated/ai-agents.php'nin TEK kapısı.
 *
 * Kütükteki her satır sağlayıcının belgesine dayanır ve `kind` alanı taşır.
 * `jeton` türü TARAYICI DEĞİLDİR (Google-Extended, Applebot-Extended): hiçbir
 * istek yapmazlar, günlükte asla görünmezler, yalnız robots.txt içinde
 * "alınmış içeriği şu amaçla kullanma" der. Bu ayrımı kaybeden bir arayüz
 * kullanıcıya "bu bot sitenizi hiç gezmemiş" diye yanlış bilgi verir.
 */
class GEOSEO_Bot_Matrix {

	private static $cache = null;

	public static function all() {
		if ( null === self::$cache ) {
			self::$cache = include GEOSEO_DIR . 'generated/ai-agents.php';
		}
		return self::$cache;
	}

	/** Gerçekten istek yapan ajanlar (jetonlar hariç) — günlük ve teşhis bunları kullanır. */
	public static function crawlers() {
		return array_values(
			array_filter(
				self::all(),
				static function ( $a ) {
					return 'jeton' !== $a['kind'];
				}
			)
		);
	}

	/** Ayar doğrulaması: robots.txt kuralı yazılabilen jetonlar (hepsi dahil). */
	public static function tokens() {
		return array_map(
			static function ( $a ) {
				return $a['token'];
			},
			self::all()
		);
	}

	public static function get( $token ) {
		foreach ( self::all() as $a ) {
			if ( $a['token'] === $token ) {
				return $a;
			}
		}
		return null;
	}

	/** Türe göre gruplu (arama / ai-arama / ai-egitim / ai-kullanici / jeton). */
	public static function by_category() {
		$gruplar = array();
		foreach ( self::all() as $a ) {
			$gruplar[ $a['kind'] ][] = $a;
		}
		return $gruplar;
	}
}
