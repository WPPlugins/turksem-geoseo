<?php
// GEOSEO bot doğrulama — "GPTBot" diyen istek gerçekten OpenAI'dan mı geldi?
//
// Kullanıcı ajanını taklit etmek bedavadır. Bu sınıf ziyaretin IP adresini
// sağlayıcının KENDİ BELGESİNDE yayımladığı yöntemle sınar ve üç hükümden
// birini verir. Kurallar src/lib/robots/bot-dogrulama.ts'ten üretilir.
//
// DEĞİŞMEZLER:
// 1. IP ADRESİ HİÇBİR YERE YAZILMAZ. Tabloya yalnız hüküm girer. Önbelleğin
//    anahtarı günlük tuzla karıştırılmış 24 bitlik özettir: her özete yüzlerce
//    IPv4 adresi karşılık gelir, geriye doğru tek adrese inilemez.
// 2. EMİN DEĞİLSEK "SAHTE" DEMEYİZ. DNS cevap vermezse, liste bayatsa, araya
//    vekil sunucu girdiyse hüküm DOGRULANAMADI'dır. Gerçek bota sahte demek,
//    sahteye "bilmiyorum" demekten çok daha pahalıdır.
// 3. SAYFA BEKLEMEZ. Liste kontrolü mikrosaniyeliktir; DNS sorgusu yanıt
//    gönderildikten sonra yapılır (bkz. kapanis()).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Bot_Verifier {

	/** geoseo_bot_hits.verified değerleri. */
	const DOGRULANAMADI = 0;
	const GERCEK        = 1;
	const SAHTE         = 2;

	const LISTE_OPTION = 'geoseo_bot_ranges';  // günlük çekilen listeler (ayar açıksa)
	const BASLANGIC    = 'geoseo_verify_since'; // doğrulamanın başladığı an; öncesi sayılmaz
	const ONBELLEK     = 'geoseo_verdicts';
	const AJAX         = 'geoseo_verify_hit';

	/** Paketteki fotoğraf bu yaştan sonra kimseyi doğrulamaz (aralık el değiştirmiş olabilir). */
	const PAKET_OMRU = 180 * DAY_IN_SECONDS;
	/** Çekilen liste bu yaştan sonra kimseyi yalanlamaz (iki gün üst üste hata payı). */
	const LISTE_OMRU = 3 * DAY_IN_SECONDS;
	/**
	 * Ters kaydı yıllardır sabit bir adres (Googlebot'un ana aralığı). "Ters
	 * kayıt yok" cevabı kanıt sayılmadan önce çözücünün ters sorguya cevap
	 * verebildiği bununla sınanır.
	 */
	const SAGLAMA_IP    = '66.249.66.1';
	const SAGLAMA_SONEK = '.googlebot.com';

	/** Aynı anda en çok bu kadar DNS sorgusu: sahte bot yağmuru PHP işçilerini tüketmesin. */
	const DNS_KOLU = 3;

	/** Yanıt bittikten sonra sorgulanacak ziyaret (istek başına en çok bir tane). */
	private static $bekleyen = null;

	/* ── Kural ve liste okuma ───────────────────────────────────────────── */

	private static function tablo( $ad ) {
		static $bellek = array();
		if ( ! isset( $bellek[ $ad ] ) ) {
			$bellek[ $ad ] = include GEOSEO_DIR . 'generated/' . $ad . '.php';
		}
		return $bellek[ $ad ];
	}

	/** Ajanın yayımlanmış doğrulama yolu; null = sağlayıcı yöntem yayımlamıyor. */
	public static function kural( $jeton ) {
		$t = self::tablo( 'bot-verify' );
		return isset( $t['kurallar'][ $jeton ] ) ? $t['kurallar'][ $jeton ] : null;
	}

	/** Günlük çekilen listeler: ad => adres. */
	public static function tazelenen_listeler() {
		$t = self::tablo( 'bot-verify' );
		return $t['tazele'];
	}

	/** Bu ajanı yalanlamak için güncel liste gerekir mi (ters DNS yolu yok)? */
	public static function liste_gerekir( $jeton ) {
		$k = self::kural( $jeton );
		return null !== $k && empty( $k['ters'] ) && ! empty( $k['listeler'] );
	}

	/* ── Saf hesap (WordPress'siz sınanır: tests/bot-verifier.php) ──────── */

	/** Adresi ikili biçime çevirir; IPv4-eşlemeli IPv6 düz IPv4'e iner. '' = geçersiz. */
	public static function ikili( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}
		$b = inet_pton( $ip );
		if ( 16 === strlen( $b ) && 0 === strpos( $b, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
			$b = substr( $b, 12 );
		}
		return $b;
	}

	/** Adres, boşlukla ayrılmış aralık listesinin birinde mi? */
	public static function aralikta( $ip, $liste ) {
		$b = self::ikili( $ip );
		if ( '' === $b || '' === (string) $liste ) {
			return false;
		}
		$v6 = 16 === strlen( $b );
		foreach ( explode( ' ', $liste ) as $aralik ) {
			if ( $v6 !== ( false !== strpos( $aralik, ':' ) ) ) {
				continue;
			}
			$parca = explode( '/', $aralik );
			$ag    = self::ikili( $parca[0] );
			if ( strlen( $ag ) !== strlen( $b ) ) {
				continue;
			}
			$bit  = isset( $parca[1] ) ? (int) $parca[1] : 8 * strlen( $b );
			$bayt = $bit >> 3;
			$art  = $bit & 7;
			if ( 0 !== strncmp( $b, $ag, $bayt ) ) {
				continue;
			}
			if ( 0 === $art ) {
				return true;
			}
			$maske = ( 0xFF << ( 8 - $art ) ) & 0xFF;
			if ( ( ord( $b[ $bayt ] ) & $maske ) === ( ord( $ag[ $bayt ] ) & $maske ) ) {
				return true;
			}
		}
		return false;
	}

	/** Ters DNS sorgusunun adı: 66.249.66.1 → 1.66.249.66.in-addr.arpa */
	public static function ters_ad( $ip ) {
		$b = self::ikili( $ip );
		if ( 4 === strlen( $b ) ) {
			return implode( '.', array_reverse( array_map( 'ord', str_split( $b ) ) ) ) . '.in-addr.arpa';
		}
		return '' === $b ? '' : implode( '.', str_split( strrev( bin2hex( $b ) ) ) ) . '.ip6.arpa';
	}

	/**
	 * Ters + ileri DNS hükmü.
	 *
	 * @param array    $kural Kural satırı (ters, tersKesin, tersV6).
	 * @param string   $ip    Ziyaretçi adresi.
	 * @param callable $dns   ( $ad, $tur ) => string[] | false. Boş dizi "kayıt
	 *                        yok" demektir, false "sorgu cevapsız kaldı". İkisi
	 *                        aynı şey DEĞİLDİR: ilki kanıttır, ikincisi değil.
	 */
	public static function dns_hukmu( array $kural, $ip, $dns ) {
		$b = self::ikili( $ip );
		if ( '' === $b || empty( $kural['ters'] ) ) {
			return self::DOGRULANAMADI;
		}
		$v6    = 16 === strlen( $b );
		$kesin = ! empty( $kural['tersKesin'] ) && ( ! $v6 || ! isset( $kural['tersV6'] ) || $kural['tersV6'] );
		$adlar = call_user_func( $dns, self::ters_ad( $ip ), 'PTR' );
		if ( false === $adlar ) {
			return self::DOGRULANAMADI;
		}
		/* Bazı çözücüler (Docker'ın iç çözücüsü, kısıtlı barındırma ağları) her
		   ters sorguya "kayıt yok" der. 2026-12-24'te gerçek Bingbot, Applebot ve
		   Yandex bu yüzden "sahte" çıktı. Boş cevap ancak sağlamadan sonra kanıttır. */
		if ( ! $adlar && $kesin && ! self::ters_sorgu_calisiyor( $dns ) ) {
			return self::DOGRULANAMADI;
		}
		foreach ( $adlar as $ad ) {
			$ad  = strtolower( rtrim( $ad, '.' ) );
			$tut = false;
			foreach ( $kural['ters'] as $sonek ) {
				if ( substr( $ad, -strlen( $sonek ) ) === $sonek ) {
					$tut = true;
				}
			}
			if ( ! $tut ) {
				continue;
			}
			// Ters kaydı IP'nin sahibi istediği gibi yazar; kanıt ileri sorgudur.
			$adresler = call_user_func( $dns, $ad, $v6 ? 'AAAA' : 'A' );
			if ( false === $adresler ) {
				return self::DOGRULANAMADI;
			}
			foreach ( $adresler as $adres ) {
				if ( self::ikili( $adres ) === $b ) {
					return self::GERCEK;
				}
			}
		}
		return $kesin ? self::SAHTE : self::DOGRULANAMADI;
	}

	/** Sunucunun çözücüsü ters sorguya gerçekten cevap veriyor mu? */
	private static function ters_sorgu_calisiyor( $dns ) {
		foreach ( (array) call_user_func( $dns, self::ters_ad( self::SAGLAMA_IP ), 'PTR' ) as $ad ) {
			if ( is_string( $ad ) && substr( strtolower( rtrim( $ad, '.' ) ), -strlen( self::SAGLAMA_SONEK ) ) === self::SAGLAMA_SONEK ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Ziyaretçi IP'sine güvenilir mi? Güvenilmezse '' döner.
	 *
	 * @param array  $sunucu $_SERVER.
	 * @param string $ham    Web sunucusunun PHP'ye verdiği adres (getenv); '' = okunamadı.
	 */
	public static function guvenilir_ip( array $sunucu, $ham ) {
		$ip = isset( $sunucu['REMOTE_ADDR'] ) ? trim( (string) $sunucu['REMOTE_ADDR'] ) : '';
		if ( '' === self::ikili( $ip ) ) {
			return '';
		}
		// wp-config.php ya da bir eklenti adresi istek başlığından yeniden yazmış:
		// başlığı isteyen istediği gibi gönderir, bu adres kanıt sayılmaz.
		if ( '' !== $ham && $ham !== $ip ) {
			return '';
		}
		// CDN ve güvenlik duvarı izi: bağlantı ziyaretçiden değil onlardan gelir.
		$cdn = array(
			'HTTP_CF_RAY', 'HTTP_CF_CONNECTING_IP', 'HTTP_CDN_LOOP', 'HTTP_TRUE_CLIENT_IP',
			'HTTP_FASTLY_CLIENT_IP', 'HTTP_X_SUCURI_CLIENTIP', 'HTTP_INCAP_CLIENT_IP',
			'HTTP_X_AMZ_CF_ID', 'HTTP_X_AKAMAI_EDGESCAPE', 'HTTP_AKAMAI_ORIGIN_HOP',
			'HTTP_CDN_REQUESTID', 'HTTP_X_AZURE_CLIENTIP', 'HTTP_X_AZURE_REF',
			'HTTP_X_VERCEL_ID', 'HTTP_X_SHIELD_REQUEST_ID', 'HTTP_X_QC_POP',
		);
		foreach ( $cdn as $baslik ) {
			if ( ! empty( $sunucu[ $baslik ] ) ) {
				return '';
			}
		}
		// Genel vekil başlıkları: yalnız sunucu adresi zaten geri koymuşsa
		// (başlıktaki son adres = REMOTE_ADDR) bağlantı ziyaretçinindir.
		foreach ( array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_X_CLIENT_IP', 'HTTP_FORWARDED' ) as $baslik ) {
			if ( empty( $sunucu[ $baslik ] ) ) {
				continue;
			}
			$zincir = explode( ',', (string) $sunucu[ $baslik ] );
			if ( self::ikili( trim( end( $zincir ) ) ) !== self::ikili( $ip ) ) {
				return '';
			}
		}
		// Bağlantı sunucunun kendisinden geliyor: önde aynı makinede bir vekil var.
		if ( ! empty( $sunucu['SERVER_ADDR'] ) && self::ikili( $sunucu['SERVER_ADDR'] ) === self::ikili( $ip ) ) {
			return '';
		}
		// Özel ya da ayrılmış adres: araya vekil sunucu girmiş demektir.
		if ( ! filter_var( inet_ntop( self::ikili( $ip ) ), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return '';
		}
		return $ip;
	}

	/* ── İstek anı ──────────────────────────────────────────────────────── */

	/**
	 * Kayıt anındaki hüküm: ağ sorgusu YAPMAZ.
	 *
	 * @return array{0:int,1:string} Hüküm ve DNS sorgusu bekleyen IP ('' = beklemiyor).
	 */
	public static function hemen( $jeton ) {
		$kural = self::kural( $jeton );
		if ( null === $kural ) {
			return array( self::DOGRULANAMADI, '' );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- yalnız karşılaştırılır; adres filter_var süzgecinden geçer, hiçbir değer yazılmaz ve basılmaz.
		$ip = self::guvenilir_ip( wp_unslash( $_SERVER ), (string) getenv( 'REMOTE_ADDR' ) );
		if ( '' === $ip ) {
			return array( self::DOGRULANAMADI, '' );
		}
		$hukum = self::liste_hukmu( $kural, $ip );
		if ( null !== $hukum ) {
			return array( $hukum, '' );
		}
		if ( empty( $kural['ters'] ) ) {
			return array( self::DOGRULANAMADI, '' );
		}
		$kayitli = self::onbellekten( $kural, $ip );
		return null === $kayitli ? array( self::DOGRULANAMADI, $ip ) : array( $kayitli, '' );
	}

	/** Aralık listelerinin hükmü; null = liste tek başına karar veremiyor. */
	private static function liste_hukmu( array $kural, $ip ) {
		if ( empty( $kural['listeler'] ) ) {
			return null;
		}
		$cekilen = GEOSEO_Settings::get( 'verify_lists' ) ? get_option( self::LISTE_OPTION, array() ) : array();
		$guncel  = is_array( $cekilen );
		foreach ( $kural['listeler'] as $ad ) {
			$l = isset( $cekilen[ $ad ] ) ? $cekilen[ $ad ] : null;
			if ( ! $l || time() - (int) $l['zaman'] > self::LISTE_OMRU ) {
				$guncel = false;
			} elseif ( self::aralikta( $ip, $l['aralik'] ) ) {
				return self::GERCEK;
			}
		}
		$pakette = self::paket_araliginda( $kural, $ip );
		if ( $pakette && ! $guncel && self::paket_taze() ) {
			return self::GERCEK;
		}
		// Bütün listeler güncel ve adres hiçbirinde yok. Paketteki eski listede
		// duruyorsa sağlayıcı aralığı yeni bırakmış olabilir: sahte demeyiz.
		if ( $guncel && empty( $kural['ters'] ) ) {
			return $pakette ? self::DOGRULANAMADI : self::SAHTE;
		}
		return null;
	}

	private static function paket_taze() {
		$p = self::tablo( 'bot-ranges' );
		return time() - (int) strtotime( $p['alinma'] . ' UTC' ) < self::PAKET_OMRU;
	}

	private static function paket_araliginda( array $kural, $ip ) {
		$p = self::tablo( 'bot-ranges' );
		foreach ( isset( $kural['listeler'] ) ? $kural['listeler'] : array() as $ad ) {
			if ( isset( $p['listeler'][ $ad ] ) && self::aralikta( $ip, $p['listeler'][ $ad ] ) ) {
				return true;
			}
		}
		return false;
	}

	/** Kaydedilen satırı, yanıt bittikten sonra sorgulanmak üzere sıraya alır. */
	public static function sirala( $satir_id, $jeton, $ip ) {
		if ( $satir_id > 0 && '' !== $ip ) {
			self::$bekleyen = array( (int) $satir_id, $jeton, $ip );
			add_action( 'shutdown', array( __CLASS__, 'kapanis' ), 9999 );
		}
	}

	/* ── Yanıttan sonra ─────────────────────────────────────────────────── */

	/**
	 * shutdown kancası. PHP-FPM ve LiteSpeed yanıtı kapatmayı bilir: bot
	 * sayfasını alıp gider, sorgu arkadan yürür. Apache mod_php'de böyle bir
	 * işlev yoktur; iş, sitenin kendisine atılan beklemesiz bir isteğe bırakılır
	 * (wp-cron'un yaptığı gibi). IP o isteğin gövdesinde gider, saklanmaz.
	 */
	public static function kapanis() {
		if ( null === self::$bekleyen ) {
			return;
		}
		list( $id, $jeton, $ip ) = self::$bekleyen;
		self::$bekleyen          = null;

		if ( function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' ) ) {
			if ( PHP_SESSION_ACTIVE === session_status() ) {
				session_write_close(); // oturum kilidi ziyaretçinin sonraki isteğini bekletmesin
			}
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			} else {
				litespeed_finish_request();
			}
			self::sorgula( $id, $jeton, $ip );
			return;
		}

		$zaman = time();
		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'    => 1,
				'blocking'   => false,
				'sslverify'  => false, // hedef kendi sunucumuz
				'user-agent' => GEOSEO_Bot_Logger::probe_ua( 'GEOSEO' ),
				'headers'    => GEOSEO_Bot_Logger::probe_headers(),
				'body'       => array(
					'action' => self::AJAX,
					'id'     => $id,
					'bot'    => $jeton,
					'ip'     => $ip,
					't'      => $zaman,
					'imza'   => self::imza( $id, $jeton, $ip, $zaman ),
				),
			)
		);
	}

	private static function imza( $id, $jeton, $ip, $zaman ) {
		return hash_hmac( 'sha256', implode( '|', array( 'geoseo-verify', $id, $jeton, $ip, $zaman ) ), wp_salt( 'nonce' ) );
	}

	/** mod_php yolunun ikinci yarısı: imzalı iç istek. Dışarıdan çağrılamaz. */
	public static function ajax_sorgula() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- oturumsuz iç istek; nonce yerine süreli HMAC imzası doğrulanır.
		$id    = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$jeton = isset( $_POST['bot'] ) ? sanitize_text_field( wp_unslash( $_POST['bot'] ) ) : '';
		$ip    = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$zaman = isset( $_POST['t'] ) ? absint( $_POST['t'] ) : 0;
		$imza  = isset( $_POST['imza'] ) ? sanitize_text_field( wp_unslash( $_POST['imza'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( abs( time() - $zaman ) > 60 || ! hash_equals( self::imza( $id, $jeton, $ip, $zaman ), $imza ) ) {
			status_header( 403 );
			exit;
		}
		// İç istek hemen cevaplanır ki onu açan sayfa beklemesin; iş sonra yürür.
		ignore_user_abort( true );
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		// Gövdesiz yanıtı Apache betik bitene kadar tutar (ölçüldü: 204 ve boş
		// 200, üç saniyelik işi bekledi); iki baytlık sıkıştırılmayan gövde hemen çıkar.
		status_header( 200 );
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Length: 2' );
		header( 'Connection: close' );
		echo 'ok';
		flush();
		self::sorgula( $id, $jeton, $ip );
		exit;
	}

	/** DNS sorgusunu yapar, hükmü satıra ve önbelleğe yazar. */
	private static function sorgula( $satir_id, $jeton, $ip ) {
		$kural = self::kural( $jeton );
		if ( null === $kural ) {
			return;
		}
		$hukum = self::onbellekten( $kural, $ip ); // paralel istek önce bitirmiş olabilir
		if ( null === $hukum ) {
			$kol = self::kol_al();
			if ( '' === $kol ) {
				return; // çok sayıda sorgu sürüyor: satır "doğrulanamadı" kalır
			}
			$hukum = self::dns_hukmu( $kural, $ip, array( __CLASS__, 'dns' ) );
			// Sağlayıcının yayımladığı (artık bayat) aralıktaki adrese sahte denmez.
			if ( self::SAHTE === $hukum && self::paket_araliginda( $kural, $ip ) ) {
				$hukum = self::DOGRULANAMADI;
			}
			// Kanıtsız kalan adres on beş dakika sonra yeniden sorulur.
			self::onbellege( $kural, $ip, $hukum, self::DOGRULANAMADI === $hukum ? 15 * MINUTE_IN_SECONDS : DAY_IN_SECONDS );
			self::kol_birak( $kol );
		}
		if ( self::DOGRULANAMADI !== $hukum ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- kendi tablomuz.
			$wpdb->update( GEOSEO_Bot_Logger::table(), array( 'verified' => $hukum ), array( 'id' => $satir_id ), array( '%d' ), array( '%d' ) );
		}
	}

	/** Tek DNS sorgusu: kayıtlar, boş dizi (kayıt yok) ya da false (cevap yok). */
	public static function dns( $ad, $tur ) {
		if ( ! function_exists( 'dns_get_record' ) ) {
			return false; // barındırıcı kapatmış: kanıt toplayamayız
		}
		$alan   = array( 'PTR' => 'target', 'A' => 'ip', 'AAAA' => 'ipv6' );
		$turler = array( 'PTR' => DNS_PTR, 'A' => DNS_A, 'AAAA' => DNS_AAAA );
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- geçici DNS hatası uyarı basar; false dönüşü zaten ele alınıyor.
		$kayitlar = @dns_get_record( $ad, $turler[ $tur ] );
		return is_array( $kayitlar ) ? array_column( $kayitlar, $alan[ $tur ] ) : false;
	}

	/** Eşzamanlı sorgu tavanı: veritabanının adlı kilidi, beklemesiz. */
	private static function kol_al() {
		global $wpdb;
		for ( $i = 1; $i <= self::DNS_KOLU; $i++ ) {
			$ad = 'geoseo_' . substr( md5( DB_NAME . $wpdb->prefix ), 0, 12 ) . '_' . $i;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- adlı kilit; WP API'si yok.
			$sonuc = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $ad ) );
			if ( '0' !== (string) $sonuc ) {
				return $ad; // 1: alındı; null: sunucu desteklemiyor, tavansız sürülür
			}
		}
		return '';
	}

	private static function kol_birak( $ad ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- adlı kilit; WP API'si yok.
		$wpdb->query( $wpdb->prepare( 'DO RELEASE_LOCK(%s)', $ad ) );
	}

	/* ── Hüküm önbelleği (tek geçici kayıt, günde bir sıfırlanır) ───────── */

	private static function anahtar( array $kural, $ip ) {
		$aile = implode( ',', $kural['ters'] );
		return 'k' . substr( hash_hmac( 'sha256', gmdate( 'Y-m-d' ) . '|' . $aile . '|' . self::ikili( $ip ), wp_salt( 'nonce' ) ), 0, 6 );
	}

	private static function onbellekten( array $kural, $ip ) {
		$hepsi = get_transient( self::ONBELLEK );
		$a     = self::anahtar( $kural, $ip );
		return is_array( $hepsi ) && isset( $hepsi[ $a ] ) && $hepsi[ $a ][1] > time() ? (int) $hepsi[ $a ][0] : null;
	}

	private static function onbellege( array $kural, $ip, $hukum, $omur ) {
		$hepsi = get_transient( self::ONBELLEK );
		$simdi = time();
		$hepsi = array_filter(
			is_array( $hepsi ) ? $hepsi : array(),
			static function ( $k ) use ( $simdi ) {
				return $k[1] > $simdi;
			}
		);
		$hepsi[ self::anahtar( $kural, $ip ) ] = array( (int) $hukum, $simdi + $omur );
		set_transient( self::ONBELLEK, array_slice( $hepsi, -500, null, true ), DAY_IN_SECONDS );
	}

	/* ── Günlük liste tazeleme (varsayılan KAPALI) ──────────────────────── */

	/** Cron: ters DNS'i olmayan sağlayıcıların yayımladığı aralıkları çeker. */
	public static function listeleri_tazele() {
		if ( ! GEOSEO_Settings::get( 'verify_lists' ) ) {
			return;
		}
		$kayitli = get_option( self::LISTE_OPTION, array() );
		$kayitli = is_array( $kayitli ) ? $kayitli : array();
		$yeni    = array();
		foreach ( self::tazelenen_listeler() as $ad => $adres ) {
			$yanit = wp_safe_remote_get(
				$adres,
				array(
					'timeout'             => 10,
					'limit_response_size' => 2 * MB_IN_BYTES,
					// WordPress'in varsayılan kimliği site adresini taşır; bu istek taşımaz.
					'user-agent'          => 'Turksem GEO SEO/' . GEOSEO_VERSION,
				)
			);
			$aralik = is_wp_error( $yanit ) || 200 !== (int) wp_remote_retrieve_response_code( $yanit )
				? ''
				: self::araliklari_oku( wp_remote_retrieve_body( $yanit ) );
			if ( '' !== $aralik ) {
				$yeni[ $ad ] = array( 'zaman' => time(), 'aralik' => $aralik );
			} elseif ( isset( $kayitli[ $ad ] ) ) {
				$yeni[ $ad ] = $kayitli[ $ad ]; // eskisi kalır, yaşı dolunca kimseyi yalanlamaz
			}
		}
		update_option( self::LISTE_OPTION, $yeni, false );
	}

	/** Yayımlanan JSON'u aralık dizgesine çevirir; beklenmeyen TEK satır listeyi geçersiz kılar. */
	public static function araliklari_oku( $govde ) {
		$j = json_decode( (string) $govde, true );
		if ( ! is_array( $j ) || empty( $j['prefixes'] ) || ! is_array( $j['prefixes'] ) || count( $j['prefixes'] ) > 5000 ) {
			return '';
		}
		$cikti = array();
		foreach ( $j['prefixes'] as $p ) {
			$a = is_array( $p ) ? ( isset( $p['ipv4Prefix'] ) ? $p['ipv4Prefix'] : ( isset( $p['ipv6Prefix'] ) ? $p['ipv6Prefix'] : '' ) ) : '';
			if ( ! is_string( $a ) || ! preg_match( '~^([0-9a-f.:]+)(?:/(\d{1,3}))?$~i', trim( $a ), $m ) ) {
				return '';
			}
			$b = self::ikili( $m[1] );
			// Akıl almaz genişlikte bir aralık (0.0.0.0/0) herkesi gerçek yapardı.
			if ( '' === $b || ( isset( $m[2] ) && ( (int) $m[2] > 8 * strlen( $b ) || (int) $m[2] < ( 4 === strlen( $b ) ? 8 : 24 ) ) ) ) {
				return '';
			}
			$cikti[] = strtolower( $m[0] );
		}
		return implode( ' ', array_unique( $cikti ) );
	}

	/** Ekran için: şu anki bağlantıda ziyaretçinin kendi adresi görünmüyor mu (CDN, vekil sunucu)? */
	public static function vekil_arkasinda() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- yalnız karşılaştırılır; hiçbir değer yazılmaz ve basılmaz.
		return '' === self::guvenilir_ip( wp_unslash( $_SERVER ), (string) getenv( 'REMOTE_ADDR' ) );
	}

	/** Ekran için: bütün günlük listeler elimizde ve güncel mi? */
	public static function listeler_guncel() {
		$cekilen = get_option( self::LISTE_OPTION, array() );
		foreach ( array_keys( self::tazelenen_listeler() ) as $ad ) {
			if ( ! isset( $cekilen[ $ad ] ) || time() - (int) $cekilen[ $ad ]['zaman'] > self::LISTE_OMRU ) {
				return false;
			}
		}
		return true;
	}

	/* ── Ekran verisi ───────────────────────────────────────────────────── */

	/**
	 * Ajan başına üç hüküm (son N gün, en erken doğrulamanın başladığı an).
	 *
	 * `tam`: pencere bütünüyle doğrulama dönemine düşüyor (başlangıç notu gerekmez).
	 *
	 * @return array{bas:int,tam:bool,sahte:int,gercek:int,belirsiz:int,botlar:array<int,array{bot:string,gercek:int,sahte:int,belirsiz:int}>}
	 */
	public static function ozet( $gun = 30 ) {
		global $wpdb;
		$tablo = GEOSEO_Bot_Logger::table();
		$pencere = time() - $gun * DAY_IN_SECONDS;
		$ilk     = (int) get_option( self::BASLANGIC, time() );
		$bas     = max( $pencere, $ilk );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- kendi tablomuz; {$tablo} = $wpdb->prefix + sabit ad.
		$satirlar = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot,
				        SUM(CASE WHEN verified = 1 THEN 1 ELSE 0 END) AS gercek,
				        SUM(CASE WHEN verified = 2 THEN 1 ELSE 0 END) AS sahte,
				        SUM(CASE WHEN verified = 0 THEN 1 ELSE 0 END) AS belirsiz
				   FROM {$tablo}
				  WHERE category <> 'referral' AND hit_at >= %s
				  GROUP BY bot
				  ORDER BY sahte DESC, gercek DESC, belirsiz DESC",
				gmdate( 'Y-m-d H:i:s', $bas )
			),
			ARRAY_A
		);
		// phpcs:enable
		$ozet = array( 'bas' => $bas, 'tam' => $ilk <= $pencere, 'sahte' => 0, 'gercek' => 0, 'belirsiz' => 0, 'botlar' => array() );
		foreach ( (array) $satirlar as $s ) {
			$satir = array( 'bot' => $s['bot'] );
			foreach ( array( 'gercek', 'sahte', 'belirsiz' ) as $h ) {
				$satir[ $h ] = (int) $s[ $h ];
				$ozet[ $h ] += (int) $s[ $h ];
			}
			$ozet['botlar'][] = $satir;
		}
		return $ozet;
	}
}
