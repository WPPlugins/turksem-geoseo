<?php
// GEOSEO ÖLÇ katmanı — AI bot isabetleri + AI kaynaklı ziyaretçiler.
//
// Kayıt noktası template_redirect (prio 2): sorgu çözülmüş (post_id belli),
// yalnız gerçek ön yüz sayfa yüklemelerinde koşar. Maliyet disiplini: bot
// olmayan ziyaretçi TEK strtolower + kısa strpos döngüsüyle çıkar; tabloya
// yalnız eşleşmede yazılır. IP HİÇBİR ZAMAN SAKLANMAZ (gizlilik duruşu,
// readme'de beyan edilir); doğrulama ipucu UA'nın CRC32 özetidir.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- {$tablo} her sorguda table() çıktısıdır: $wpdb->prefix + sabit ad. Tablo adı placeholder olamaz; kullanıcı girdisi değildir.

class GEOSEO_Bot_Logger {

	/** AI kaynaklı ziyaretçi sayılan referrer host'ları. */
	const AI_REFERRERS = array(
		'chatgpt.com',
		'chat.openai.com',
		'perplexity.ai',
		'www.perplexity.ai',
		'gemini.google.com',
		'copilot.microsoft.com',
		'claude.ai',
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
		'chatgpt.com',
		'chatgpt',
		'openai',
		'perplexity',
		'perplexity.ai',
		'gemini',
		'copilot',
		'claude',
		'claude.ai',
	);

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

		// Bot değilse: AI referral mı? (gerçek insan, AI cevabından tıklamış)
		if ( '' === $bot && $ayar['referral_track'] ) {
			$ref = isset( $_SERVER['HTTP_REFERER'] )
				? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST )
				: null;
			if ( $ref && in_array( strtolower( $ref ), self::AI_REFERRERS, true ) ) {
				$bot      = strtolower( $ref );
				$kategori = 'referral';
			} elseif ( isset( $_GET['utm_source'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okuma, yan etki yok.
				// Başlık düşmüş olabilir; sorgu dizesi uygulama içi tarayıcıda kalır.
				$utm = strtolower( sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( in_array( $utm, self::AI_UTM, true ) ) {
					$bot      = ( false !== strpos( $utm, '.' ) ) ? $utm : $utm . '.com';
					$kategori = 'referral';
				}
			}
		}

		if ( '' === $bot ) {
			return; // ne bot ne referral: tek strtolower maliyetiyle çık
		}

		global $wpdb;
		$yol = isset( $_SERVER['REQUEST_URI'] )
			? substr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 0, 191 )
			: '/';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz, cache anlamsız.
		$wpdb->insert(
			self::table(),
			array(
				'hit_at'   => current_time( 'mysql', true ),
				'bot'      => substr( $bot, 0, 32 ),
				'category' => substr( $kategori, 0, 16 ),
				'url'      => $yol,
				'post_id'  => is_singular() ? (int) get_queried_object_id() : null,
				'ua_hash'  => substr( sprintf( '%08x', crc32( $ua ) ), 0, 8 ),
				// Botun GERÇEKTEN aldığı yanıt. 404 ise bu istek boşa gitti.
				'status'   => is_404() ? 404 : 200,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
		);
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
				  WHERE hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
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
				  WHERE hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)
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
				  WHERE category <> 'referral'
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
				  WHERE category <> 'referral'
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
				  WHERE category <> 'referral'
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
				WHERE hit_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)",
				$gun
			),
			ARRAY_A
		);
		return array(
			'ai'    => isset( $satir['ai'] ) ? (int) $satir['ai'] : 0,
			'arama' => isset( $satir['arama'] ) ? (int) $satir['arama'] : 0,
		);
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
	}
}
