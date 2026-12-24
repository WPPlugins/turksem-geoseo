<?php
// GEOSEO ÖLÇ katmanı — AI bot isabetleri + AI kaynaklı ziyaretçiler.
//
// Kayıt noktası template_redirect (prio 2): sorgu çözülmüş (post_id belli),
// yalnız gerçek ön yüz sayfa yüklemelerinde koşar. Maliyet disiplini: bot
// olmayan ziyaretçi TEK strtolower + kısa strpos döngüsüyle çıkar; tabloya
// yalnız eşleşmede yazılır. IP HİÇBİR ZAMAN SAKLANMAZ (gizlilik duruşu,
// readme'de beyan edilir); GEOSEO_Bot_Verifier adresi yalnız sınar, tabloya
// hüküm girer (`verified`: 0 doğrulanamadı, 1 doğrulandı, 2 sahte).
//
// SAHTE ZİYARET HİÇBİR SAYIMA GİRMEZ: aşağıdaki bütün sorgular verified = 2
// satırlarını dışarıda bırakır. Sahteler yalnız doğrulama tablosunda görünür
// (GEOSEO_Bot_Verifier::ozet). Yeni sorgu eklerken bu süzgeç unutulmaz.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- {$tablo} her sorguda table() çıktısıdır: $wpdb->prefix + sabit ad. Tablo adı placeholder olamaz; kullanıcı girdisi değildir.

class GEOSEO_Bot_Logger {

	/**
	 * AI kaynaklı ziyaretçi sayılan referrer host'ları => kayda yazılan TEK ad.
	 * Aynı servisin eski ve yeni adresi tek satırda toplanır; "www." önce atılır.
	 */
	const AI_REFERRERS = array(
		'chatgpt.com'           => 'chatgpt.com',
		'chat.openai.com'       => 'chatgpt.com',
		'perplexity.ai'         => 'perplexity.ai',
		'gemini.google.com'     => 'gemini.google.com',
		'bard.google.com'       => 'gemini.google.com',
		'copilot.microsoft.com' => 'copilot.microsoft.com',
		'copilot.com'           => 'copilot.microsoft.com',
		'claude.ai'             => 'claude.ai',
		'grok.com'              => 'grok.com',
		'chat.deepseek.com'     => 'chat.deepseek.com',
		'chat.mistral.ai'       => 'chat.mistral.ai',
		'meta.ai'               => 'meta.ai',
		'you.com'               => 'you.com',
		'phind.com'             => 'phind.com',
	);

	/**
	 * İKİNCİ YAKALAMA YOLU — utm_source.
	 *
	 * AI ziyaretçilerinin büyük bölümü `Referer` başlığı OLMADAN gelir:
	 * uygulama içi tarayıcı (ChatGPT mobil uygulaması gibi) başlığı düşürür,
	 * kullanıcı adresi kopyalayıp yapıştırdığında da başlık hiç oluşmaz. Bu
	 * ziyaretler her ölçüm aracında "doğrudan trafik" görünür. Sorgu dizesi
	 * ise uygulama içi tarayıcıda HAYATTA KALIR; bu yüzden utm_source de
	 * kontrol edilir. Yine de sayım eksik kalır ve arayüz bunu söyler
	 * (dash.referralUndercount): kaybolan ziyareti hiçbir araç geri getiremez.
	 */
	const AI_UTM = array(
		'chatgpt'    => 'chatgpt.com',
		'openai'     => 'chatgpt.com',
		'perplexity' => 'perplexity.ai',
		'gemini'     => 'gemini.google.com',
		'copilot'    => 'copilot.microsoft.com',
		'claude'     => 'claude.ai',
		'grok'       => 'grok.com',
		'deepseek'   => 'chat.deepseek.com',
	);

	/** Referrer host'u ya da utm_source değerini servisin tek adına çevirir ('' = AI servisi değil). */
	public static function ai_servisi( $deger, $utm = false ) {
		$deger = preg_replace( '/^www\./', '', strtolower( trim( (string) $deger ) ) );
		if ( isset( self::AI_REFERRERS[ $deger ] ) ) {
			return self::AI_REFERRERS[ $deger ];
		}
		return $utm && isset( self::AI_UTM[ $deger ] ) ? self::AI_UTM[ $deger ] : '';
	}

	/**
	 * 1.1.0'a kadar aynı servis birkaç ayrı adla yazılıyordu ("gemini.com",
	 * "www.perplexity.ai"). Eski satırlar tek ada çekilir (güncellemede bir kez).
	 */
	public static function normalize_referrals() {
		global $wpdb;
		$eski_adlar = array(
			'chat.openai.com'   => 'chatgpt.com',
			'openai.com'        => 'chatgpt.com',
			'www.perplexity.ai' => 'perplexity.ai',
			'perplexity.com'    => 'perplexity.ai',
			'gemini.com'        => 'gemini.google.com',
			'copilot.com'       => 'copilot.microsoft.com',
			'claude.com'        => 'claude.ai',
		);
		foreach ( $eski_adlar as $eski => $yeni ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz, tek seferlik düzeltme.
			$wpdb->update( self::table(), array( 'bot' => $yeni ), array( 'bot' => $eski, 'category' => 'referral' ), array( '%s' ), array( '%s', '%s' ) );
		}
	}

	/**
	 * KENDİ TEST İSTEKLERİMİZ KAYDA GİRMEZ (1.1, kritik düzeltme).
	 *
	 * Erişim teşhisi ve JS'siz kapsama ölçümü sitenin kendi sayfalarını AI
	 * ajanı kimliğiyle ister. 1.0'da bu istekler gerçek bot ziyareti gibi
	 * kaydediliyordu: her kontrol 9 sahte satır yazıyor, "ilk bot ziyareti"
	 * kilometre taşı hiç bot gelmemiş sitede doluyordu (2026-10-06 taze kurulum
	 * yürüyüşünde yakalandı). Nişin en sık şikâyeti "veri sahte"dir; bu kural
	 * o şikâyetin bizde doğmasını engeller.
	 *
	 * Test istekleri iki işaret taşır: kullanıcı ajanında PROBE_IZ ve
	 * PROBE_BASLIK başlığı. Biri kaybolsa (bir proxy başlığı düşürse) öbürü yeter.
	 */
	const PROBE_IZ     = 'turksem.com/geoseo';
	const PROBE_BASLIK = 'X-GEOSEO-Probe';

	/** Test isteğinin kullanıcı ajanı (tek kaynak; temizlik de bundan hesaplar). */
	public static function probe_ua( $ajan_adi ) {
		return 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; '
			. $ajan_adi . '/1.0; +https://www.' . self::PROBE_IZ;
	}

	/** wp_remote_get argümanlarına eklenecek test başlığı. */
	public static function probe_headers() {
		return array( self::PROBE_BASLIK => '1' );
	}

	/**
	 * Sitenin KENDİ adresine giden denetim isteklerinin ortak argümanları.
	 * İşaret taşımayan bir istek "WordPress" tarayıcısı diye günlüğe düşer.
	 * sslverify kapalı: hedef kendi sunucumuz, yerel sertifika teşhisi bozmasın.
	 */
	public static function loopback_args( $sure ) {
		return array(
			'timeout'    => $sure,
			'user-agent' => self::probe_ua( 'GEOSEO' ),
			'headers'    => self::probe_headers(),
			'sslverify'  => false,
		);
	}

	/**
	 * İstenen adres, kayda yazılacak hâliyle.
	 *
	 * sanitize_text_field BURADA KULLANILMAZ: yüzde kodlu baytları siler ve
	 * Japonca, Arapça ya da Kiril adresli bir yazının ziyareti "//" diye
	 * yazılırdı (2026-12-24'te WP 7.2'de görüldü). Latin dışı harfler okunur
	 * hâline çözülür; geri kalan yüzde kodları (%2F, %00...) kodlu kalır.
	 */
	private static function istek_yolu() {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return '/';
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- hemen altta karakter süzgecinden geçer; ekranda esc_html ile basılır.
		$yol = (string) wp_unslash( $_SERVER['REQUEST_URI'] );
		$yol = preg_replace( '/[\x00-\x20\x7F<>"\'\\\\`]/', '', $yol );
		$yol = preg_replace_callback(
			'/[\x80-\xFF]/',
			static function ( $m ) {
				return rawurlencode( $m[0] );
			},
			$yol
		);
		$yol = preg_replace_callback(
			'/(?:%[89A-F][0-9A-F])+/i',
			static function ( $m ) {
				$cozuk = rawurldecode( $m[0] );
				// Dört baytlık karakter (emoji) eski utf8 tablolara yazılamaz: kodlu kalır.
				return preg_match( '//u', $cozuk ) && ! preg_match( '/[\xF0-\xF7]/', $cozuk ) ? $cozuk : $m[0];
			},
			$yol
		);
		$yol = preg_replace( '/%[0-9A-F]?$/i', '', mb_substr( $yol, 0, 191 ) );
		return '' === $yol ? '/' : $yol;
	}

	/**
	 * 1.0'ın yazdığı sahte satırları siler (güncellemede bir kez). Satırlar
	 * ua_hash ile tanınır: test kimliğinin crc32'si. Gerçek bir bot bu kimliği
	 * taşımadığı için gerçek veri silinmez.
	 *
	 * @return int Silinen satır.
	 */
	public static function purge_self_probes() {
		global $wpdb;
		$tablo = self::table();
		$izler = array();
		foreach ( GEOSEO_Bot_Matrix::crawlers() as $a ) {
			if ( ! empty( $a['name'] ) ) {
				$izler[] = substr( sprintf( '%08x', crc32( strtolower( self::probe_ua( $a['name'] ) ) ) ), 0, 8 );
			}
		}
		if ( ! $izler ) {
			return 0;
		}
		$yer = implode( ',', array_fill( 0, count( $izler ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- kendi tablomuz; yer tutucular izler sayısı kadar üretiliyor.
		$silinen = $wpdb->query( $wpdb->prepare( "DELETE FROM {$tablo} WHERE ua_hash IN ({$yer})", $izler ) );
		delete_option( 'geoseo_milestones' ); // sahte satırdan doğmuş "ilk ziyaret" de gider
		return (int) $silinen;
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'geoseo_bot_hits';
	}

	/** template_redirect kancası. */
	public static function maybe_log() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_user_logged_in() ) {
			return;
		}
		$ayar = GEOSEO_Settings::all();
		if ( ! $ayar['bot_log'] && ! $ayar['referral_track'] ) {
			return;
		}
		// Örnekleme: 1/N (yoğun trafik için). Bot da referral da aynı zar.
		if ( $ayar['sampling'] > 1 && 0 !== wp_rand( 0, $ayar['sampling'] - 1 ) ) {
			return;
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] )
			? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) )
			: '';
		// Kendi test isteğimiz: gerçek ziyaret değil, kayda girmez (bkz. PROBE_IZ).
		if ( isset( $_SERVER['HTTP_X_GEOSEO_PROBE'] ) || false !== strpos( $ua, self::PROBE_IZ ) ) {
			return;
		}

		$bot = '';
		$kategori = '';
		if ( $ayar['bot_log'] && '' !== $ua ) {
			foreach ( self::eslesme_sirasi() as $a ) {
				if ( false !== strpos( $ua, $a['token'] ) ) {
					$bot      = $a['token'];
					$kategori = $a['kind'];
					break;
				}
			}
		}

		/* 1.1: belgeli yapay zeka ajanı değilse önce kullanıcının izleme listesi,
		   sonra açık listedeki tarayıcılar. İkisi de günlük özete yazılır
		   (GEOSEO_Crawlers::kaydet) ve burada biter: tarayıcı, yapay zeka
		   cevabından gelen bir insan ziyaretçi olamaz. Ham UA (harf korunmuş)
		   kullanılır; açık listedeki desenler harfe duyarlıdır. */
		if ( '' === $bot && $ayar['bot_log'] && '' !== $ua ) {
			$ua_ham = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
			$izlenen = GEOSEO_Crawlers::izlemede( $ua_ham );
			if ( null !== $izlenen ) {
				GEOSEO_Crawlers::kaydet( $izlenen, 'ozel', is_404() );
				return;
			}
			$kayit = GEOSEO_Crawlers::tani( $ua_ham );
			if ( null !== $kayit ) {
				GEOSEO_Crawlers::kaydet( $kayit['ad'], $kayit['kat'], is_404() );
				return;
			}
		}

		// Bot değilse: AI referral mı? (gerçek insan, AI cevabından tıklamış)
		if ( '' === $bot && $ayar['referral_track'] ) {
			$ref = isset( $_SERVER['HTTP_REFERER'] )
				? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST )
				: null;
			$bot = $ref ? self::ai_servisi( $ref ) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okuma, yan etki yok.
			if ( '' === $bot && isset( $_GET['utm_source'] ) && is_string( $_GET['utm_source'] ) ) {
				// Başlık düşmüş olabilir; sorgu dizesi uygulama içi tarayıcıda kalır.
				$bot = self::ai_servisi( sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			$kategori = '' !== $bot ? 'referral' : '';
		}

		if ( '' === $bot ) {
			return; // ne bot ne referral: tek strtolower maliyetiyle çık
		}

		// Hüküm: referral bir insandır, sınanmaz.
		list( $hukum, $bekleyen_ip ) = 'referral' === $kategori
			? array( GEOSEO_Bot_Verifier::DOGRULANAMADI, '' )
			: GEOSEO_Bot_Verifier::hemen( $bot );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz, cache anlamsız.
		$yazildi = $wpdb->insert(
			self::table(),
			array(
				'hit_at'   => current_time( 'mysql', true ),
				'bot'      => substr( $bot, 0, 32 ),
				'category' => substr( $kategori, 0, 16 ),
				'url'      => self::istek_yolu(),
				'post_id'  => is_singular() ? (int) get_queried_object_id() : null,
				'ua_hash'  => substr( sprintf( '%08x', crc32( $ua ) ), 0, 8 ),
				// Botun GERÇEKTEN aldığı yanıt. 404 ise bu istek boşa gitti.
				'status'   => is_404() ? 404 : 200,
				'verified' => $hukum,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d' )
		);
		if ( $yazildi ) {
			GEOSEO_Bot_Verifier::sirala( $wpdb->insert_id, $bot, $bekleyen_ip );
		}
	}

	/**
	 * Eşleştirme sırası: UZUN JETON ÖNCE. "googlebot-image" taşıyan bir
	 * kullanıcı ajanı "googlebot" jetonunu da içerir; kısa olan önce denenirse
	 * görsel tarayıcısının her isabeti Googlebot'a yazılır ve tablo yalan söyler.
	 * Sıra bir kez hesaplanır (istek başına tek sıralama).
	 */
	private static function eslesme_sirasi() {
		static $sira = null;
		if ( null === $sira ) {
			$sira = GEOSEO_Bot_Matrix::crawlers();
			usort(
				$sira,
				static function ( $a, $b ) {
					return strlen( $b['token'] ) - strlen( $a['token'] );
				}
			);
		}
		return $sira;
	}

	/** Dashboard verisi: gün × kategori isabet sayıları (son N gün). */
	public static function daily_series( $gun = 30 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(hit_at) AS gun, category, COUNT(*) AS adet
				   FROM {$tablo}
				  WHERE verified <> 2 AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY DATE(hit_at), category
				  ORDER BY gun ASC",
				$gun
			),
			ARRAY_A
		);
	}

	/** Bot başına özet: isabet + son görülme (son N gün). */
	public static function bot_summary( $gun = 30 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot, category, COUNT(*) AS adet, MAX(hit_at) AS son
				   FROM {$tablo}
				  WHERE verified <> 2 AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY bot, category
				  ORDER BY adet DESC",
				$gun
			),
			ARRAY_A
		);
	}

	/** En çok gezilen sayfalar (yalnız bot kategorileri, referral hariç). */
	public static function top_pages( $gun = 30, $adet = 10 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT url, COUNT(*) AS adet
				   FROM {$tablo}
				  WHERE category <> 'referral' AND verified <> 2
				    AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY url ORDER BY adet DESC LIMIT %d",
				$gun,
				$adet
			),
			ARRAY_A
		);
	}

	/**
	 * TARAMA İSRAFI: bot başına 404 oranı. Ölçüm der ki AI tarayıcıları
	 * isteklerinin üçte birini ölü adreslere harcıyor, Googlebot'ta bu oran
	 * yüzde 8 dolayında. Kırık adres, okunabilecek bir sayfanın yerini alır.
	 *
	 * @return array<int,array{bot:string,category:string,toplam:int,bos:int}>
	 */
	public static function crawl_waste( $gun = 30 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot, category, COUNT(*) AS toplam,
				        SUM(CASE WHEN status = 404 THEN 1 ELSE 0 END) AS bos
				   FROM {$tablo}
				  WHERE category <> 'referral' AND verified <> 2
				    AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY bot, category
				 HAVING toplam >= 5
				  ORDER BY bos DESC, toplam DESC",
				$gun
			),
			ARRAY_A
		);
	}

	/**
	 * İLK TARAMA GECİKMESİ: yayından sonra ilk AI botu kaç saat sonra geldi.
	 * IndexNow, site haritası ve iç linkleme gerçekten işe yarıyor mu sorusunun
	 * tek dürüst cevabı budur. Hiçbir rakip eklenti bunu ölçmüyor.
	 *
	 * @return array{orta:?float, ornek:int, gelmeyen:int}
	 */
	public static function first_crawl( $gun = 90 ) {
		global $wpdb;
		$tablo = self::table();
		$posts = $wpdb->posts;
		// Yayın anı ile o yazıya gelen İLK ai isabeti arasındaki saat farkı.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$satirlar = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT TIMESTAMPDIFF(HOUR, p.post_date_gmt, MIN(h.hit_at))
				   FROM {$posts} p
				   JOIN {$tablo} h ON h.post_id = p.ID
				  WHERE p.post_status = 'publish'
				    AND p.post_type IN ('post','page')
				    AND p.post_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND h.category IN ('ai-egitim','ai-arama','ai-kullanici')
				    AND h.verified <> 2
				    AND h.hit_at >= p.post_date_gmt
				  GROUP BY p.ID",
				$gun
			)
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$gelmeyen = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$posts} p
				  WHERE p.post_status = 'publish'
				    AND p.post_type IN ('post','page')
				    AND p.post_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND NOT EXISTS (
				          SELECT 1 FROM {$tablo} h
				           WHERE h.post_id = p.ID
				             AND h.category IN ('ai-egitim','ai-arama','ai-kullanici')
				             AND h.verified <> 2
				        )",
				$gun
			)
		);

		$sayilar = array_map( 'intval', array_filter( (array) $satirlar, 'is_numeric' ) );
		sort( $sayilar );
		$n    = count( $sayilar );
		$orta = 0 === $n ? null : ( 0 === $n % 2
			? ( $sayilar[ $n / 2 - 1 ] + $sayilar[ $n / 2 ] ) / 2
			: $sayilar[ (int) floor( $n / 2 ) ] );

		return array( 'orta' => $orta, 'ornek' => $n, 'gelmeyen' => $gelmeyen );
	}

	/**
	 * SUSAN BOT: daha önce düzenli gelen ama son N gündür hiç uğramayan ajan.
	 * Herkes ani artışa bakar; asıl haber, altı ay gelen GPTBot'un kesilmesidir.
	 *
	 * @return array<int,array{bot:string,son:string,onceki_adet:int}>
	 */
	public static function silent_bots( $sessiz_gun = 30, $gecmis_gun = 120 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot, MAX(hit_at) AS son, COUNT(*) AS onceki_adet
				   FROM {$tablo}
				  WHERE category <> 'referral' AND verified <> 2
				    AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY bot
				 HAVING son < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND onceki_adet >= 10
				  ORDER BY onceki_adet DESC",
				$gecmis_gun,
				$sessiz_gun
			),
			ARRAY_A
		);
	}

	/** AI tarayıcıları ile arama motoru tarayıcılarının isabet oranı. */
	public static function ai_vs_search( $gun = 30 ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$satir = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
				   SUM(CASE WHEN category IN ('ai-egitim','ai-arama','ai-kullanici') THEN 1 ELSE 0 END) AS ai,
				   SUM(CASE WHEN category = 'arama' THEN 1 ELSE 0 END) AS arama
				 FROM {$tablo}
				WHERE verified <> 2 AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)",
				$gun
			),
			ARRAY_A
		);
		return array(
			'ai'    => isset( $satir['ai'] ) ? (int) $satir['ai'] : 0,
			'arama' => isset( $satir['arama'] ) ? (int) $satir['arama'] : 0,
		);
	}

	/**
	 * KİLOMETRE TAŞLARI (1.1): her kategorinin İLK görüldüğü an. Panoda
	 * "ilk yapay zeka botu", "bir kişi adına ilk getirme" ve "ilk ziyaretçi"
	 * satırlarını besler; bekleyen kullanıcıya boş kart yerine ilerleme
	 * gösterir. Budama eski satırları silse de ilk an option'da korunur:
	 * kilometre taşı bir kez geçilir, geri alınmaz.
	 *
	 * @return array{bot:?int,fetch:?int,visitor:?int} Unix zamanı ya da null.
	 */
	public static function milestones() {
		$kayitli = get_option( 'geoseo_milestones', array() );
		$kayitli = is_array( $kayitli ) ? $kayitli : array();
		if ( isset( $kayitli['bot'], $kayitli['fetch'], $kayitli['visitor'] ) ) {
			if ( $kayitli['fetch'] < $kayitli['bot'] ) { // aşağıdaki tutarlılık kuralı, erken dönüş yolunda da
				$kayitli['bot'] = $kayitli['fetch'];
				update_option( 'geoseo_milestones', $kayitli, false );
			}
			return $kayitli;
		}
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz; sonuç option'a yazılıyor, eksik kalan taş için tek GROUP BY.
		$satirlar = $wpdb->get_results( "SELECT category, MIN(hit_at) AS ilk FROM {$tablo} WHERE verified <> 2 GROUP BY category", ARRAY_A );
		$ilk      = array();
		foreach ( (array) $satirlar as $s ) {
			$ilk[ $s['category'] ] = strtotime( $s['ilk'] . ' UTC' );
		}
		$botlar = array_filter(
			array(
				isset( $ilk['ai-egitim'] ) ? $ilk['ai-egitim'] : null,
				isset( $ilk['ai-arama'] ) ? $ilk['ai-arama'] : null,
				isset( $ilk['ai-kullanici'] ) ? $ilk['ai-kullanici'] : null,
			)
		);
		$yeni = array(
			'bot'     => isset( $kayitli['bot'] ) ? $kayitli['bot'] : ( $botlar ? min( $botlar ) : null ),
			'fetch'   => isset( $kayitli['fetch'] ) ? $kayitli['fetch'] : ( isset( $ilk['ai-kullanici'] ) ? $ilk['ai-kullanici'] : null ),
			'visitor' => isset( $kayitli['visitor'] ) ? $kayitli['visitor'] : ( isset( $ilk['referral'] ) ? $ilk['referral'] : null ),
		);
		// Bir kişi adına getirme de bir yapay zeka botu ziyaretidir: "ilk bot"
		// ondan sonra olamaz (kayıtlı taş eski veriden önce yazıldıysa düzeltilir).
		if ( $yeni['bot'] && $yeni['fetch'] && $yeni['fetch'] < $yeni['bot'] ) {
			$yeni['bot'] = $yeni['fetch'];
		}
		if ( array_filter( $yeni ) !== array_filter( $kayitli ) ) {
			update_option( 'geoseo_milestones', array_filter( $yeni ), false );
		}
		return $yeni;
	}

	/**
	 * Zaman penceresi özeti (haftalık mail): [şimdi-$bas gün, şimdi-$son gün).
	 * Yalnız yapay zeka ajanları sayılır; arama botları (Googlebot, bingbot)
	 * "yapay zeka botu ziyareti" değildir ve sayıya girmez.
	 *
	 * @return array{ai:int, referral:int, pages:int, top:array<int,array{bot:string,adet:int}>}
	 */
	public static function window_summary( $bas, $son ) {
		global $wpdb;
		$tablo = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz, haftada bir.
		$kat = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT category, COUNT(*) AS adet FROM {$tablo}
				  WHERE verified <> 2 AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND hit_at <  DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY category",
				(int) $bas,
				(int) $son
			),
			ARRAY_A
		);
		$ai  = 0;
		$ref = 0;
		foreach ( (array) $kat as $k ) {
			if ( in_array( $k['category'], array( 'ai-egitim', 'ai-arama', 'ai-kullanici' ), true ) ) {
				$ai += (int) $k['adet'];
			} elseif ( 'referral' === $k['category'] ) {
				$ref += (int) $k['adet'];
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz, haftada bir.
		$top = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot, COUNT(*) AS adet FROM {$tablo}
				  WHERE category IN ('ai-egitim','ai-arama','ai-kullanici') AND verified <> 2
				    AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND hit_at <  DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				  GROUP BY bot ORDER BY adet DESC LIMIT 3",
				(int) $bas,
				(int) $son
			),
			ARRAY_A
		);
		// Yapay zeka ajanlarının bu pencerede getirdiği FARKLI adres sayısı.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz.
		$sayfa = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT url) FROM {$tablo}
				  WHERE category IN ('ai-egitim','ai-arama','ai-kullanici') AND verified <> 2
				    AND hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
				    AND hit_at <  DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)",
				(int) $bas,
				(int) $son
			)
		);
		return array( 'ai' => $ai, 'referral' => $ref, 'pages' => $sayfa, 'top' => (array) $top );
	}

	/** Hiçbir AI ajanının uğramadığı yayınlanmış içerikler. */
	public static function never_crawled( $adet = 10 ) {
		global $wpdb;
		$tablo = self::table();
		$posts = $wpdb->posts;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title
				   FROM {$posts} p
				  WHERE p.post_status = 'publish'
				    AND p.post_type IN ('post','page')
				    AND NOT EXISTS (
				          SELECT 1 FROM {$tablo} h
				           WHERE h.post_id = p.ID
				             AND h.category IN ('ai-egitim','ai-arama','ai-kullanici')
				             AND h.verified <> 2
				        )
				  ORDER BY p.post_date_gmt DESC
				  LIMIT %d",
				$adet
			),
			ARRAY_A
		);
	}

	/** Günlük budama (cron): saklama süresi + emniyet tavanı. */
	public static function prune() {
		global $wpdb;
		$tablo = self::table();
		$gun   = (int) GEOSEO_Settings::get( 'retention_days' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$tablo} WHERE hit_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)",
				$gun
			)
		);
		// Emniyet tavanı: 200k satır üstü en eskiden silinir (kaçak büyüme freni).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$adet = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tablo}" );
		if ( $adet > 200000 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query(
				$wpdb->prepare( "DELETE FROM {$tablo} ORDER BY id ASC LIMIT %d", $adet - 200000 )
			);
		}
		// Tarayıcı günlük özeti de aynı saklama süresine uyar.
		GEOSEO_Crawlers::prune( $gun );
	}
}
