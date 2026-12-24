<?php
// GEOSEO çekirdek — TÜM hook kayıtları tek yerde. Eklentinin ne zaman ne
// yaptığını öğrenmek isteyen bu dosyayı okur; sınıflar kendi kancalarını
// dağınık kaydetmez (okunabilirlik ilkesi).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Plugin {

	public static function boot() {
		// Rewrite + sanal dosya servisleri.
		add_action( 'init', array( __CLASS__, 'init' ) );
		add_filter( 'query_vars', array( 'GEOSEO_Llms_Writer', 'query_vars' ) );
		add_filter( 'query_vars', array( 'GEOSEO_IndexNow', 'query_vars' ) );
		add_action( 'parse_request', array( 'GEOSEO_Llms_Writer', 'parse_request' ) );
		add_action( 'parse_request', array( 'GEOSEO_IndexNow', 'parse_request' ) );
		add_action( 'template_redirect', array( 'GEOSEO_Llms_Writer', 'maybe_serve' ), 1 );
		add_action( 'template_redirect', array( 'GEOSEO_IndexNow', 'maybe_serve' ), 1 );

		// ÖLÇ: bot + AI referral kaydı (sorgu çözülmüş, yalnız gerçek ön yüz).
		add_action( 'template_redirect', array( 'GEOSEO_Bot_Logger', 'maybe_log' ), 2 );
		// Bot doğrulama: Apache mod_php'de DNS sorgusunu taşıyan imzalı iç istek
		// (diğer sunucularda sorgu yanıttan sonra aynı süreçte yapılır).
		add_action( 'wp_ajax_nopriv_' . GEOSEO_Bot_Verifier::AJAX, array( 'GEOSEO_Bot_Verifier', 'ajax_sorgula' ) );

		// DÜZELT: robots yönetilen bloğu + IndexNow + tamamlayıcı şema.
		add_filter( 'robots_txt', array( 'GEOSEO_Robots_Manager', 'filter_robots' ), 99 );
		add_action( 'transition_post_status', array( 'GEOSEO_IndexNow', 'on_transition' ), 10, 3 );
		add_action( 'wp_head', array( 'GEOSEO_Schema_Emitter', 'maybe_emit' ), 5 );

		// Cron işleri.
		add_action( GEOSEO_Cron::PRUNE, array( 'GEOSEO_Cron', 'run_prune' ) );
		add_action( GEOSEO_Cron::AUDIT, array( 'GEOSEO_Cron', 'run_weekly_audit' ) );
		add_action( GEOSEO_Cron::WATCH, array( 'GEOSEO_Cron', 'run_watch' ) );
		add_action( GEOSEO_Cron::DIGEST, array( 'GEOSEO_Cron', 'run_digest' ) );
		add_action( GEOSEO_Cron::RANGES, array( 'GEOSEO_Cron', 'run_ranges' ) );

		if ( is_admin() ) {
			// Şema hizalaması yalnız yönetim tarafında: eklenti güncellemesinden
			// sonra ilk admin isteğinde koşar, ön yüze maliyet bindirmez.
			add_action( 'admin_init', array( 'GEOSEO_Activator', 'maybe_upgrade' ) );
			GEOSEO_Admin::boot();
		}
	}

	public static function init() {
		GEOSEO_Llms_Writer::rewrite();
		GEOSEO_IndexNow::rewrite();
		// Activation'da kurallar henüz kayıtlı değildi; ilk init'te tek sefer flush.
		if ( get_option( 'geoseo_flush_needed' ) ) {
			flush_rewrite_rules();
			// Silinmez, 0 yazılır: olmayan seçenek her istekte ayrı bir sorgudur.
			update_option( 'geoseo_flush_needed', 0, true );
		}
	}
}
