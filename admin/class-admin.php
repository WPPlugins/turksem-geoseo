<?php
// GEOSEO yönetim kabuğu — menü, ekran yönlendirme, varlık yükleme, AJAX uçları.
// Her uç nonce + manage_options ister; varlıklar yalnız kendi ekranlarımızda
// yüklenir (başka sayfalara CSS/JS sızdırmak komşuluk hukukuna aykırı).
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/illustrations.php';

class GEOSEO_Admin {

	const CAP = 'manage_options';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_wizard_redirect' ) );

		add_action( 'wp_ajax_geoseo_audit_tick', array( __CLASS__, 'ajax_audit_tick' ) );
		add_action( 'wp_ajax_geoseo_ai_review', array( __CLASS__, 'ajax_ai_review' ) );
		add_action( 'wp_ajax_geoseo_ai_connect', array( __CLASS__, 'ajax_ai_connect' ) );
		add_action( 'wp_ajax_geoseo_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_geoseo_llms_save', array( __CLASS__, 'ajax_llms_save' ) );
		add_action( 'wp_ajax_geoseo_robots_save', array( __CLASS__, 'ajax_robots_save' ) );
		add_action( 'wp_ajax_geoseo_wizard_done', array( __CLASS__, 'ajax_wizard_done' ) );
	}

	public static function menu() {
		// İkon: satır içi SVG (marka indigo çizgisinde kalkan; dış istek yok).
		$ikon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="1.8"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg>'
		);
		add_menu_page( 'GEOSEO', 'GEOSEO', self::CAP, 'geoseo', array( __CLASS__, 'render_dashboard' ), $ikon, 81 );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.dashboard' ), geoseo_t( 'menu.dashboard' ), self::CAP, 'geoseo', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'geo.title' ), geoseo_t( 'geo.title' ), self::CAP, 'geoseo-visibility', array( __CLASS__, 'render_visibility' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'brain.title' ), geoseo_t( 'brain.title' ), self::CAP, 'geoseo-brain', array( __CLASS__, 'render_brain' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.audit' ), geoseo_t( 'menu.audit' ), self::CAP, 'geoseo-audit', array( __CLASS__, 'render_audit' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.aiAccess' ), geoseo_t( 'menu.aiAccess' ), self::CAP, 'geoseo-ai-access', array( __CLASS__, 'render_ai_access' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.llms' ), geoseo_t( 'menu.llms' ), self::CAP, 'geoseo-llms', array( __CLASS__, 'render_llms' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.settings' ), geoseo_t( 'menu.settings' ), self::CAP, 'geoseo-settings', array( __CLASS__, 'render_settings' ) );
		/* Sihirbaz menüde GÖRÜNMEZ, doğrudan adresle açılır (aktivasyonda
		   oraya yönlendiriliyor).

		   İKİ YOL DENENDİ VE ELENDİ:
		   1. `add_submenu_page( '', ... )`: sayfa açılır ama ebeveyni boş
		      kaldığı için `admin-header.php` başlığı null bulur ve PHP 8.1+
		      ekranın tepesine "strip_tags(): Passing null" uyarısı basar;
		      çıktı erken başladığı için ardından iki "headers already sent"
		      uyarısı daha gelir. Kullanıcının kurulumda gördüğü İLK ekran bu.
		   2. Gerçek ebeveyn + `remove_submenu_page()`: başlık düzelir ama
		      WordPress yetkiyi $submenu üzerinden doğruladığı için sayfa
		      "Sorry, you are not allowed to access this page" der.

		   `options.php` ebeveyni ikisini birden çözer: geçerli bir ebeveyn
		   olduğu için başlık ve yetki doğru kurulur, kendisi bir üst menü
		   OLMADIĞI için de menüde hiçbir satır belirmez. */
		add_submenu_page( 'options.php', geoseo_t( 'menu.wizard' ), geoseo_t( 'menu.wizard' ), self::CAP, 'geoseo-wizard', array( __CLASS__, 'render_wizard' ) );
	}

	public static function assets( $kanca ) {
		if ( false === strpos( (string) $kanca, 'geoseo' ) ) {
			return;
		}
		wp_enqueue_style( 'geoseo-admin', GEOSEO_URL . 'admin/geoseo-admin.css', array(), GEOSEO_VERSION );
		wp_enqueue_script( 'geoseo-admin', GEOSEO_URL . 'admin/geoseo-admin.js', array(), GEOSEO_VERSION, true );
		wp_localize_script(
			'geoseo-admin',
			'GEOSEO',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'geoseo' ),
				'copy'  => array(
					'progress'  => geoseo_t( 'audit.progress' ),
					'mini'      => geoseo_t( 'wiz.miniScore' ),
					'saved'     => geoseo_t( 'common.saved' ),
					'error'     => geoseo_t( 'common.error' ),
					'analyzing' => geoseo_t( 'brain.analyzing' ),
					'aiErr'     => array(
						'noKey'    => geoseo_t( 'brain.err.noKey' ),
						'limit'    => geoseo_t( 'brain.err.limit' ),
						'provider' => geoseo_t( 'brain.err.provider' ),
						'parse'    => geoseo_t( 'brain.err.parse' ),
					),
				),
			)
		);
	}

	/** Etkinleştirme sonrası tek seferlik sihirbaz yönlendirmesi. */
	public static function maybe_wizard_redirect() {
		if ( get_transient( 'geoseo_wizard_redirect' ) && current_user_can( self::CAP ) && ! wp_doing_ajax() ) {
			delete_transient( 'geoseo_wizard_redirect' );
			wp_safe_redirect( admin_url( 'admin.php?page=geoseo-wizard' ) );
			exit;
		}
	}

	/* ── Ekranlar ── */

	private static function view( $ad, array $veri = array() ) {
		extract( $veri, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- view sözleşmesi, anahtarlar sabit.
		include GEOSEO_DIR . 'admin/views/' . $ad . '.php';
	}

	public static function render_dashboard() {
		self::view(
			'page-dashboard',
			array(
				'snapshot'  => GEOSEO_Audit::snapshot(),
				'seri'      => GEOSEO_Bot_Logger::daily_series( 30 ),
				'botlar'    => GEOSEO_Bot_Logger::bot_summary( 30 ),
				'sayfalar'  => GEOSEO_Bot_Logger::top_pages( 30 ),
				'olaylar'   => GEOSEO_Annotations::all( 12 ),
			)
		);
	}

	public static function render_audit() {
		self::view( 'page-audit', array( 'snapshot' => GEOSEO_Audit::snapshot() ) );
	}

	public static function render_visibility() {
		self::view(
			'page-visibility',
			array(
				'snapshot'      => GEOSEO_Audit::snapshot(),
				'ilk'           => GEOSEO_Bot_Logger::first_crawl(),
				'susan'         => GEOSEO_Bot_Logger::silent_bots(),
				'karsilastirma' => GEOSEO_Bot_Logger::ai_vs_search(),
				'ugramamis'     => GEOSEO_Bot_Logger::never_crawled( 5 ),
			)
		);
	}

	public static function render_ai_access() {
		self::view(
			'page-ai-access',
			array(
				'gruplar'  => GEOSEO_Bot_Matrix::by_category(),
				'kurallar' => GEOSEO_Settings::get( 'bot_rules' ),
				'fiziksel' => GEOSEO_Robots_Manager::physical_file_exists(),
			)
		);
	}

	public static function render_llms() {
		$ayar = GEOSEO_Settings::all();
		$govde = '' !== trim( $ayar['llms_body'] ) ? $ayar['llms_body'] : GEOSEO_Llms_Writer::build_draft();
		self::view(
			'page-llms',
			array(
				'govde'    => $govde,
				'yayinda'  => (bool) $ayar['llms_published'],
				'not'      => GEOSEO_Llms_Writer::self_grade( $govde ),
				'fiziksel' => GEOSEO_Llms_Writer::physical_file_exists(),
			)
		);
	}

	public static function render_brain() {
		$yazilar = get_posts(
			array(
				'post_type'   => array( 'post', 'page' ),
				'post_status' => 'publish',
				'numberposts' => 30,
				'orderby'     => 'modified',
				'order'       => 'DESC',
			)
		);
		self::view(
			'page-brain',
			array(
				'bagli'   => GEOSEO_AI_Client::connected(),
				'yazilar' => $yazilar,
			)
		);
	}

	public static function render_settings() {
		self::view(
			'page-settings',
			array(
				'ayar'    => GEOSEO_Settings::all(),
				'komsu'   => GEOSEO_Conflict_Detector::active_seo_plugin(),
			)
		);
	}

	public static function render_wizard() {
		self::view(
			'wizard',
			array(
				'komsu' => GEOSEO_Conflict_Detector::active_seo_plugin(),
				'ayar'  => GEOSEO_Settings::all(),
			)
		);
	}

	/* ── AJAX uçları ── */
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- her uç ilk satırında self::guard() çağırır; guard() check_ajax_referer('geoseo') koşturur. Statik analiz zinciri göremiyor.


	private static function guard() {
		check_ajax_referer( 'geoseo' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
	}

	public static function ajax_audit_tick() {
		self::guard();
		wp_send_json_success( GEOSEO_Audit::tick() );
	}

	/** İçerik Zekası: tek yazıyı değerlendir (kullanıcının tıkıyla, toplu değil). */
	public static function ajax_ai_review() {
		self::guard();
		$post_id = isset( $_POST['post'] ) ? (int) $_POST['post'] : 0;
		$zorla   = ! empty( $_POST['force'] );
		$r       = GEOSEO_Audit_Eeat::review( $post_id, $zorla );
		if ( ! $r['ok'] ) {
			wp_send_json_error(
				array(
					'kind'    => isset( $r['errKind'] ) ? $r['errKind'] : 'provider',
					'message' => isset( $r['err'] ) ? $r['err'] : '',
				)
			);
		}
		wp_send_json_success( $r );
	}

	/**
	 * Yapay zeka bağlantısını kaydet. Anahtar AYRI uçtan gelir ki genel ayar
	 * formunun yolundan (ve olası günlüklerden) geçmesin; boş anahtar mevcut
	 * kaydı KORUR (maskeli alanı her kayıtta yeniden yazdırmamak için).
	 */
	public static function ajax_ai_connect() {
		self::guard();
		$eski_bagli = GEOSEO_AI_Client::connected();
		$degisim    = array();
		foreach ( array( 'ai_provider', 'ai_model', 'ai_endpoint', 'ai_monthly_limit' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$degisim[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
			}
		}
		GEOSEO_Settings::update( $degisim );

		if ( isset( $_POST['ai_key'] ) ) {
			$ham = trim( (string) wp_unslash( $_POST['ai_key'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- anahtar olduğu gibi karartılır, sanitize bozar.
			if ( '' !== $ham ) {
				GEOSEO_AI_Client::store_key( $ham );
			}
		}
		if ( ! $eski_bagli && GEOSEO_AI_Client::connected() ) {
			GEOSEO_Annotations::add( 'aiConnected' );
		}
		wp_send_json_success( array( 'connected' => GEOSEO_AI_Client::connected() ) );
	}

	public static function ajax_save_settings() {
		self::guard();
		$izinli = array( 'bot_log', 'retention_days', 'sampling', 'referral_track', 'indexnow', 'schema', 'bridge', 'keep_data' );
		$degisim = array();
		foreach ( $izinli as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$degisim[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
			}
		}
		$eski = GEOSEO_Settings::all();
		GEOSEO_Settings::update( $degisim );
		// Değişiklik günlüğü: kapalıdan açığa geçen etki anahtarları işaretlenir.
		$olaylar = array( 'indexnow' => 'indexnowOn', 'schema' => 'schemaOn', 'bot_log' => 'botLogOn' );
		foreach ( $olaylar as $anahtar => $olay ) {
			if ( isset( $degisim[ $anahtar ] ) && $degisim[ $anahtar ] && ! $eski[ $anahtar ] ) {
				GEOSEO_Annotations::add( $olay );
			}
		}
		wp_send_json_success( array( 'ok' => 1 ) );
	}

	public static function ajax_llms_save() {
		self::guard();
		$govde   = isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '';
		$yayinla = ! empty( $_POST['publish'] );
		$eski    = (bool) GEOSEO_Settings::get( 'llms_published' );
		GEOSEO_Settings::update( array( 'llms_body' => $govde, 'llms_published' => $yayinla ? 1 : 0 ) );
		if ( $yayinla && ! $eski ) {
			GEOSEO_Annotations::add( 'llmsPublished' );
		} elseif ( ! $yayinla && $eski ) {
			GEOSEO_Annotations::add( 'llmsUnpublished' );
		}
		wp_send_json_success( array( 'grade' => GEOSEO_Llms_Writer::self_grade( $govde ) ) );
	}

	public static function ajax_robots_save() {
		self::guard();
		$kurallar = isset( $_POST['rules'] ) && is_array( $_POST['rules'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['rules'] ) )
			: array();
		GEOSEO_Settings::update( array( 'bot_rules' => $kurallar ) );
		GEOSEO_Annotations::add( 'robotsUpdated', array( 'n' => (string) count( $kurallar ) ) );
		wp_send_json_success( array( 'ok' => 1 ) );
	}

	public static function ajax_wizard_done() {
		self::guard();
		GEOSEO_Settings::update( array( 'wizard_done' => 1 ) );
		wp_send_json_success( array( 'ok' => 1 ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
