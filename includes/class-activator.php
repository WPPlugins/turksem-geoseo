<?php
// GEOSEO etkinleştirme: tablo + varsayılan ayarlar + cron + sihirbaz yönlendirme.
// Şema sürümü ayrı tutulur: eklenti güncellendiğinde etkinleştirme kancası
// ÇALIŞMAZ (WordPress onu yalnız aktifleştirmede tetikler), bu yüzden
// maybe_upgrade() her yüklemede sürümü karşılaştırır ve gerekirse dbDelta koşar.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Activator {

	/** Tablo şeması sürümü — kolon eklendikçe artar. */
	const DB_VERSION = 6; // 3: 1.0'ın sahte test satırları temizlenir; 4: tarayıcı günlük özet tablosu; 5: post_id anahtarı, autoload, AI servis adları; 6: bot doğrulama başlangıcı
	const DB_OPTION  = 'geoseo_db_version';

	public static function activate() {
		// Eski şema sürümü tablo kurulmadan ÖNCE okunur: 1.0 kullanıcısı
		// eklentiyi kapatıp 1.1 ile yeniden açarsa yükseltme adımları burada
		// koşar (maybe_upgrade o noktada sürümü zaten güncel bulur).
		$eski = (int) get_option( self::DB_OPTION, 0 );
		self::install_table();
		self::yukselt( $eski );
		GEOSEO_Settings::update( array() ); // varsayılanları yaz (mevcutları ezmez)
		GEOSEO_IndexNow::ensure_key();
		GEOSEO_Cron::schedule();

		// Kurulum anı (1.1 kilometre taşı). add_option mevcut değeri ezmez:
		// kaldırıp yeniden etkinleştiren kullanıcının ilk günü korunur.
		add_option( 'geoseo_installed_at', time(), '', false );

		// Rewrite kuralları bir SONRAKİ init'te kaydolur; flush o zaman yapılır.
		update_option( 'geoseo_flush_needed', 1, true );

		// İlk kurulumda sihirbaza yönlendirme (bir kez).
		if ( ! GEOSEO_Settings::get( 'wizard_done' ) ) {
			set_transient( 'geoseo_wizard_redirect', 1, MINUTE_IN_SECONDS );
		}
	}

	/** Güncellemeden sonra şemayı hizala (sürüm aynıysa tek option okuması). */
	public static function maybe_upgrade() {
		// Yeni zamanlanmış görev eklenince (1.1b bekçi + özet) şema sürümü
		// değişmese de kurulmalı. wp_next_scheduled autoload'lu cron dizisini
		// okur; her admin yüklemesinde dört okuma, sorgu yok.
		GEOSEO_Cron::schedule();
		if ( (int) get_option( self::DB_OPTION, 0 ) === self::DB_VERSION ) {
			return;
		}
		$eski = (int) get_option( self::DB_OPTION, 0 );
		self::install_table();
		self::yukselt( $eski );
	}

	/** Sürüme bağlı tek seferlik yükseltme adımları ($eski = 0: ilk kurulum). */
	private static function yukselt( $eski ) {
		// Ön yüzün her istekte okuduğu seçenekler toplu yüklenen kümede durur;
		// olmayan ya da autoload'suz seçenek her sayfada ayrı bir sorgudur.
		add_option( 'geoseo_flush_needed', 0, '', true );
		add_option( 'geoseo_watch_bots', array(), '', true );
		// Bot doğrulamanın başladığı an. Daha eski satırlar hiç sınanmadı;
		// ekran onları "doğrulanamadı" diye saymasın diye özet buradan başlar.
		add_option( GEOSEO_Bot_Verifier::BASLANGIC, time(), '', false );
		if ( $eski > 0 && $eski < 5 ) {
			self::autoload_ac( GEOSEO_Settings::OPTION );
			self::autoload_ac( self::DB_OPTION );
			GEOSEO_Bot_Logger::normalize_referrals();
		}
		if ( $eski > 0 && $eski < 4 ) {
			// 1.0'dan gelen kurulum: panoda bir kez "1.1'de yeni" turu (kullanıcı başına).
			add_option( 'geoseo_whats_new', '1.1', '', false );
		}
		if ( $eski > 0 && $eski < 3 ) {
			GEOSEO_Bot_Logger::purge_self_probes();
			/* 1.0 ayar formu radyo düğmesinde SON değeri gönderiyordu: Kaydet'e
			   basan herkesin kaldırma politikası habersizce "verileri sil" oldu.
			   Bilerek seçeni ayıramayız; güvenli yön "sakla"dır (en kötü ihtimalle
			   veri kalır, kimsenin verisi habersiz silinmez). Bir kez, yükseltmede. */
			GEOSEO_Settings::update( array( 'keep_data' => 1 ) );
		}
	}

	/** update_option değer değişmeyince autoload'u da değiştirmez; bayrak ayrıca çevrilir. */
	private static function autoload_ac( $secenek ) {
		if ( function_exists( 'wp_set_option_autoload' ) ) { // WP 6.4+
			wp_set_option_autoload( $secenek, true );
			return;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WP 6.4 öncesinde bunun için bir API yok; önbellek hemen altta temizleniyor.
		$wpdb->update( $wpdb->options, array( 'autoload' => 'yes' ), array( 'option_name' => $secenek ) );
		wp_cache_delete( 'alloptions', 'options' );
	}

	private static function install_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tablo   = $wpdb->prefix . 'geoseo_bot_hits';
		$charset = $wpdb->get_charset_collate();
		// IP KOLONU BİLEREK YOK: gizlilik duruşu (readme'de beyan). `verified`:
		// 0 doğrulanamadı, 1 doğrulandı, 2 sahte (GEOSEO_Bot_Verifier). Yalnız
		// hüküm yazılır; hükmün dayandığı adres yazılmaz.
		// `status`: sunucunun BOTA döndürdüğü HTTP kodu. Ölçüm der ki AI
		// tarayıcıları bütçelerinin üçte birini 404'e harcıyor (Googlebot'ta
		// bu oran %8); bu kolon olmadan "tarama israfı" ölçülemez.
		dbDelta(
			"CREATE TABLE {$tablo} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				hit_at DATETIME NOT NULL,
				bot VARCHAR(32) NOT NULL,
				category VARCHAR(16) NOT NULL,
				url VARCHAR(191) NOT NULL,
				post_id BIGINT UNSIGNED DEFAULT NULL,
				ua_hash CHAR(8) NOT NULL DEFAULT '',
				status SMALLINT UNSIGNED NOT NULL DEFAULT 200,
				verified TINYINT(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY hit_at (hit_at),
				KEY bot_time (bot, hit_at),
				KEY post_id (post_id)
			) {$charset};"
		);

		// 1.1: açık listedeki tarayıcılar + izleme listesi için GÜNLÜK ÖZET.
		// Bot başına günde tek satır: SEO araçlarının binlerce isteği tabloyu
		// şişirmez. Birincil anahtar (gun, kimlik) upsert'i tek sorgu yapar.
		$ozet = $wpdb->prefix . 'geoseo_crawler_daily';
		dbDelta(
			"CREATE TABLE {$ozet} (
				gun DATE NOT NULL,
				kimlik VARCHAR(64) NOT NULL,
				kat VARCHAR(24) NOT NULL DEFAULT '',
				hits INT UNSIGNED NOT NULL DEFAULT 0,
				nf INT UNSIGNED NOT NULL DEFAULT 0,
				son DATETIME NOT NULL,
				PRIMARY KEY  (gun, kimlik),
				KEY kimlik (kimlik)
			) {$charset};"
		);

		update_option( self::DB_OPTION, self::DB_VERSION, true );
	}
}
