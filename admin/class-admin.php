<?php
// GEOSEO yönetim kabuğu — menü, ekran yönlendirme, varlık yükleme, AJAX uçları.
// Her uç nonce + manage_options ister; varlıklar yalnız kendi ekranlarımızda
// yüklenir (başka sayfalara CSS/JS sızdırmak komşuluk hukukuna aykırı).
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/illustrations.php';
require_once __DIR__ . '/components.php';

class GEOSEO_Admin {

	const CAP = 'manage_options';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_wizard_redirect' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ), 20 );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );

		add_action( 'wp_ajax_geoseo_audit_tick', array( __CLASS__, 'ajax_audit_tick' ) );
		add_action( 'wp_ajax_geoseo_ai_review', array( __CLASS__, 'ajax_ai_review' ) );
		add_action( 'wp_ajax_geoseo_ai_connect', array( __CLASS__, 'ajax_ai_connect' ) );
		add_action( 'wp_ajax_geoseo_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_geoseo_llms_save', array( __CLASS__, 'ajax_llms_save' ) );
		add_action( 'wp_ajax_geoseo_robots_save', array( __CLASS__, 'ajax_robots_save' ) );
		add_action( 'wp_ajax_geoseo_wizard_done', array( __CLASS__, 'ajax_wizard_done' ) );
		add_action( 'wp_ajax_geoseo_watch_add', array( __CLASS__, 'ajax_watch_add' ) );
		add_action( 'wp_ajax_geoseo_watch_remove', array( __CLASS__, 'ajax_watch_remove' ) );
		add_action( 'wp_ajax_geoseo_watch_test', array( __CLASS__, 'ajax_watch_test' ) );
		add_action( 'wp_ajax_geoseo_tour_seen', array( __CLASS__, 'ajax_tour_seen' ) );
	}

	/** Turun sürümü: kullanıcı bu değeri gördüyse kendiliğinden açılmaz. */
	const TUR_SURUM = '1.1';

	/**
	 * Panoda kendiliğinden açılacak tur: 'full' (yeni kurulum), 'new' (1.0'dan
	 * güncelleyen kurulum, "yenilikler") ya da '' (bu kullanıcı gördü).
	 * Kullanıcı başınadır: aynı sitedeki ikinci yönetici de bir kez görür.
	 */
	public static function tour_kind() {
		if ( self::TUR_SURUM === (string) get_user_meta( get_current_user_id(), 'geoseo_tour_seen', true ) ) {
			return '';
		}
		return self::TUR_SURUM === (string) get_option( 'geoseo_whats_new', '' ) ? 'new' : 'full';
	}

	public static function menu() {
		// İkon: Türk SEM logosunun güneş işareti (generated/brand.php). WordPress
		// base64 SVG menü ikonunu kullanıcının renk şemasına göre boyar.
		$ikon = 'data:image/svg+xml;base64,' . base64_encode( geoseo_brand_svg( 'gunes' ) );
		add_menu_page( 'Turksem GEO SEO', 'GEO SEO', self::CAP, 'geoseo', array( __CLASS__, 'render_dashboard' ), $ikon, 81 );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.dashboard' ), geoseo_t( 'menu.dashboard' ), self::CAP, 'geoseo', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'geo.title' ), geoseo_t( 'geo.title' ), self::CAP, 'geoseo-visibility', array( __CLASS__, 'render_visibility' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'brain.title' ), geoseo_t( 'brain.title' ), self::CAP, 'geoseo-brain', array( __CLASS__, 'render_brain' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.audit' ), geoseo_t( 'menu.audit' ), self::CAP, 'geoseo-audit', array( __CLASS__, 'render_audit' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'menu.aiAccess' ), geoseo_t( 'menu.aiAccess' ), self::CAP, 'geoseo-ai-access', array( __CLASS__, 'render_ai_access' ) );
		add_submenu_page( 'geoseo', geoseo_t( 'crawl.menu' ), geoseo_t( 'crawl.menu' ), self::CAP, 'geoseo-crawlers', array( __CLASS__, 'render_crawlers' ) );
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
				'settings' => admin_url( 'admin.php?page=geoseo-settings#gs-ai' ),
				'copy'  => array(
					'progress'  => geoseo_t( 'audit.progress' ),
					'runContent' => geoseo_t( 'wiz2.runContent' ),
					'mini'      => geoseo_t( 'wiz.miniScore' ),
					'saved'     => geoseo_t( 'common.saved' ),
					'error'     => geoseo_t( 'common.error' ),
					'loading'   => geoseo_t( 'common.loading' ),
					'analyzing' => geoseo_t( 'brain.analyzing' ),
					'openSettings' => geoseo_t( 'brain.openSettings' ),
					'aiErr'     => array(
						'noKey'       => geoseo_t( 'brain.err.noKey' ),
						'limit'       => geoseo_t( 'brain.err.limit' ),
						'noModel'     => geoseo_t( 'brain.err.noModel' ),
						'modelGone'   => geoseo_t( 'brain.err.modelGone' ),
						'wpModelGone' => geoseo_t( 'brain.err.wpModelGone' ),
						'wpNoModel'   => geoseo_t( 'brain.err.wpNoModel' ),
						'provider'    => geoseo_t( 'brain.err.provider' ),
						'parse'       => geoseo_t( 'brain.err.parse' ),
					),
				),
			)
		);
	}

	/**
	 * Alt bilgi (1.1): YALNIZ eklentinin kendi ekranlarında sürüm + destek
	 * forumu + puan linki. Yoast ve Rank Math aynı alanı kullanır; dırdır
	 * değildir: bildirim kutusu açmaz, kapatılması gereken bir şey yoktur.
	 * Mağazadaki yorumlar dağıtımın en büyük kaldıracıdır (2026-10-06 araştırması).
	 */
	public static function footer_text( $metin ) {
		$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $ekran || false === strpos( (string) $ekran->id, 'geoseo' ) ) {
			return $metin;
		}
		$forum = 'https://wordpress.org/support/plugin/turksem-geoseo/';
		return esc_html( geoseo_t( 'footer.thanks', array( 'version' => GEOSEO_VERSION ) ) )
			. ' <a href="' . esc_url( $forum . 'reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( geoseo_t( 'footer.rate' ) ) . ' &#9733;&#9733;&#9733;&#9733;&#9733;</a>'
			. ' &middot; <a href="' . esc_url( $forum ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( geoseo_t( 'footer.support' ) ) . '</a>';
	}

	/** Eklenti ekranlarında gövde sınıfı: panelin açık gri kanvası (CSS: body.gs-ekran). */
	public static function body_class( $siniflar ) {
		$ekran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $ekran && false !== strpos( (string) $ekran->id, 'geoseo' ) ) {
			$siniflar .= ' gs-ekran';
		}
		return $siniflar;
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
				'tur'       => self::tour_kind(),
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
				'dogrulama'     => GEOSEO_Bot_Verifier::ozet( 30 ),
			)
		);
	}

	/** Tarayıcılar (1.1): geniş kütük, izleme listesi, arama, 30 günlük döküm. */
	public static function render_crawlers() {
		self::view(
			'page-crawlers',
			array(
				'kutuk'     => GEOSEO_Crawlers::kutuk(),
				'ozet'      => GEOSEO_Crawlers::ozet( 30 ),
				'ai'        => GEOSEO_Bot_Logger::bot_summary( 30 ),
				'izleme'    => GEOSEO_Crawlers::izleme(),
				'dogrulama' => GEOSEO_Bot_Verifier::ozet( 30 ),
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

	/* ── İzleme listesi (1.1) ── */

	public static function ajax_watch_add() {
		self::guard();
		$ad    = isset( $_POST['ad'] ) ? sanitize_text_field( wp_unslash( $_POST['ad'] ) ) : '';
		$sonuc = GEOSEO_Crawlers::izlemeye_ekle( $ad );
		if ( true === $sonuc ) {
			wp_send_json_success( array( 'ok' => 1 ) );
		}
		$anahtar = array( 'invalid' => 'crawl.errInvalid', 'full' => 'crawl.errFull', 'dup' => 'crawl.errDup' );
		wp_send_json_error( array( 'message' => geoseo_t( isset( $anahtar[ $sonuc ] ) ? $anahtar[ $sonuc ] : 'common.error' ) ), 400 );
	}

	public static function ajax_watch_remove() {
		self::guard();
		GEOSEO_Crawlers::izlemeden_cikar( isset( $_POST['ad'] ) ? sanitize_text_field( wp_unslash( $_POST['ad'] ) ) : '' );
		wp_send_json_success( array( 'ok' => 1 ) );
	}

	/** Tek ad için erişim testi; yalnız izleme listesindeki adlar (keyfi istek yok). */
	public static function ajax_watch_test() {
		self::guard();
		$ad   = isset( $_POST['ad'] ) ? sanitize_text_field( wp_unslash( $_POST['ad'] ) ) : '';
		$var  = false;
		foreach ( GEOSEO_Crawlers::izleme() as $b ) {
			if ( 0 === strcasecmp( $b['ad'], $ad ) ) {
				$var = $b['ad'];
				break;
			}
		}
		if ( false === $var ) {
			wp_send_json_error( array( 'message' => geoseo_t( 'common.error' ) ), 400 );
		}
		$r = GEOSEO_Audit_Access::test_adi( $var );
		if ( 'baseline_failed' === $r['status'] ) {
			wp_send_json_success( array( 'ton' => 'warn', 'text' => geoseo_t( 'access.notTested', array( 'code' => (int) $r['baseline'] ) ) ) );
		}
		if ( 'ok' !== $r['status'] ) {
			wp_send_json_success( array( 'ton' => 'warn', 'text' => geoseo_t( 'access.notTestedNet' ) ) );
		}
		$tonlar = array( 'ok' => 'ok', 'engelli' => 'fail', 'kisitli' => 'warn', 'farkli' => 'warn', 'kenar' => 'warn' );
		$metin  = geoseo_t( 'access.state.' . $r['verdict'], array( 'edge' => (string) $r['edge'] ) );
		if ( $r['http'] ) {
			$metin .= ' (HTTP ' . (int) $r['http'] . ')';
		}
		wp_send_json_success( array( 'ton' => isset( $tonlar[ $r['verdict'] ] ) ? $tonlar[ $r['verdict'] ] : 'info', 'text' => $metin ) );
	}

	public static function ajax_audit_tick() {
		self::guard();
		$d = GEOSEO_Audit::tick();
		// Not snapshot'ta dil-bağımsız (TR kanonik) saklanır; istemciye ETKİN
		// DİLDEKİ etiket gider. Eskiden ham değer gidiyordu ve İngilizce
		// sihirbaz "ready: İyi" yazıyordu (2026-10-06 ilk açılış yürüyüşü).
		if ( isset( $d['grade'] ) ) {
			$d['grade'] = geoseo_grade_label( $d['grade'] );
		}
		wp_send_json_success( $d );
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
					'model'   => isset( $r['model'] ) ? $r['model'] : '',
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
		$once = GEOSEO_Settings::all();
		if ( isset( $degisim['ai_provider'] ) && $degisim['ai_provider'] !== $once['ai_provider']
			&& ( ! isset( $degisim['ai_model'] ) || $degisim['ai_model'] === $once['ai_model'] ) ) {
			$degisim['ai_model'] = ''; // eski sağlayıcının model adı yenisinde yoktur
		}
		GEOSEO_Settings::update( $degisim );
		$sonra = GEOSEO_Settings::all();

		$ham = isset( $_POST['ai_key'] ) ? trim( (string) wp_unslash( $_POST['ai_key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- anahtar olduğu gibi karartılır, sanitize bozar.
		if ( in_array( $sonra['ai_provider'], array( '', 'wordpress' ), true ) ) {
			GEOSEO_AI_Client::store_key( '' ); // bağlantı yok ya da WordPress'te: burada anahtar durmaz
		} elseif ( '' !== $ham ) {
			GEOSEO_AI_Client::store_key( $ham );
		} elseif ( $sonra['ai_provider'] !== $once['ai_provider'] || $sonra['ai_endpoint'] !== $once['ai_endpoint'] ) {
			// Anahtar bir sağlayıcıya aittir; hedef değişince eskisi yeni adrese gönderilmez.
			GEOSEO_AI_Client::store_key( '' );
		}
		// Model listesi: yeni bağlantıda ya da kullanıcı isteyince, her kayıtta değil.
		if ( ! empty( $_POST['ai_refresh'] ) || '' !== $ham || null === GEOSEO_AI_Client::models() ) {
			GEOSEO_AI_Client::refresh_models();
		}
		if ( ! $eski_bagli && GEOSEO_AI_Client::connected() ) {
			GEOSEO_Annotations::add( 'aiConnected' );
		}
		wp_send_json_success( array( 'connected' => GEOSEO_AI_Client::connected() ) );
	}

	public static function ajax_save_settings() {
		self::guard();
		$izinli = array( 'bot_log', 'retention_days', 'sampling', 'referral_track', 'indexnow', 'schema', 'bridge', 'keep_data', 'alert_email', 'digest', 'verify_lists' );
		$degisim = array();
		foreach ( $izinli as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$degisim[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) );
			}
		}
		$eski = GEOSEO_Settings::all();
		GEOSEO_Settings::update( $degisim );
		GEOSEO_Cron::schedule_ranges(); // liste indirme görevi ayarla birlikte kurulur ya da kalkar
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
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- duz_metin temizler; sanitize_textarea_field yüzde kodlu linkleri bozar.
		$govde   = isset( $_POST['body'] ) && is_string( $_POST['body'] ) ? GEOSEO_Settings::duz_metin( wp_unslash( $_POST['body'] ) ) : '';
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

	/** Tur kendiliğinden açıldığı anda işaretlenir: bir kez gösterilir, "Turu başlat" ile yeniden açılır. */
	public static function ajax_tour_seen() {
		self::guard();
		update_user_meta( get_current_user_id(), 'geoseo_tour_seen', self::TUR_SURUM );
		wp_send_json_success( array( 'ok' => 1 ) );
	}

	public static function ajax_wizard_done() {
		self::guard();
		GEOSEO_Settings::update( array( 'wizard_done' => 1 ) );
		wp_send_json_success( array( 'ok' => 1 ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
