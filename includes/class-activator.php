<?php
// GEOSEO etkinleştirme: tablo + varsayılan ayarlar + cron + sihirbaz yönlendirme.
// Şema sürümü ayrı tutulur: eklenti güncellendiğinde etkinleştirme kancası
// ÇALIŞMAZ (WordPress onu yalnız aktifleştirmede tetikler), bu yüzden
// maybe_upgrade() her yüklemede sürümü karşılaştırır ve gerekirse dbDelta koşar.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Activator {

	/** Tablo şeması sürümü — kolon eklendikçe artar. */
	const DB_VERSION = 2;
	const DB_OPTION  = 'geoseo_db_version';

	public static function activate() {
		self::install_table();
		GEOSEO_Settings::update( array() ); // varsayılanları yaz (mevcutları ezmez)
		GEOSEO_IndexNow::ensure_key();
		GEOSEO_Cron::schedule();

		// Rewrite kuralları bir SONRAKİ init'te kaydolur; flush o zaman yapılır.
		update_option( 'geoseo_flush_needed', 1, false );

		// İlk kurulumda sihirbaza yönlendirme (bir kez).
		if ( ! GEOSEO_Settings::get( 'wizard_done' ) ) {
			set_transient( 'geoseo_wizard_redirect', 1, MINUTE_IN_SECONDS );
		}
	}

	/** Güncellemeden sonra şemayı hizala (sürüm aynıysa tek option okuması). */
	public static function maybe_upgrade() {
		if ( (int) get_option( self::DB_OPTION, 0 ) === self::DB_VERSION ) {
			return;
		}
		self::install_table();
		GEOSEO_Cron::schedule(); // yeni cron eklendiyse kaydolsun
	}

	private static function install_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tablo   = $wpdb->prefix . 'geoseo_bot_hits';
		$charset = $wpdb->get_charset_collate();
		// IP KOLONU BİLEREK YOK: gizlilik duruşu (readme'de beyan). `verified`
		// hep 0; yayımlanmış IP aralıklarıyla doğrulama sonraki sürümün işi.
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
				KEY bot_time (bot, hit_at)
			) {$charset};"
		);

		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}
}
