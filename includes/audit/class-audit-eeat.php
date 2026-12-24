<?php
/**
 * GEOSEO — İÇERİK ZEKASI: yazıların E-E-A-T gözüyle LLM değerlendirmesi.
 *
 * Sitedeki EEAT karnesinin (20 kriter) eklenti uyarlaması: sekiz SABİT
 * kriter, kullanıcının bağladığı yapay zekaya sorulur ve cevap yapılandırılmış
 * JSON olarak istenir. Kriter ANAHTARLARI kararlıdır (kararlı anahtar
 * anayasası): model yalnız status/why/fix üretir, etiketler copy.php'den
 * okuma anında gelir. Model neden/öneri metnini KULLANICININ DİLİNDE yazar;
 * Türkçe içerik denetimini hiçbir rakip vermiyor.
 *
 * DÜRÜSTLÜK (arayüzde de yazar): bu YORUMDUR, ölçüm değil. Aynı yazıya iki
 * koşu farklı kanaat verebilir. Kanıt katmanıyla (erişim, kapsama, israf)
 * bilerek ayrı sayfalarda dururlar; sayı ile kanaat karıştırılmaz.
 *
 * MALİYET DİSİPLİNİ (TSMind dataHash deseninin portu): sonuç yazı metasında
 * içerik özetiyle (hash) birlikte saklanır. Yazı değişmedikçe sağlayıcıya
 * İKİNCİ KEZ SORULMAZ; kullanıcının anahtar kotası korunur. Toplu otomatik
 * koşu YOKTUR: her değerlendirme tek tek, kullanıcının tıkıyla başlar
 * (başkasının faturasını arka planda yakmak olmaz).
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Eeat {

	const META = '_geoseo_eeat'; // array{hash, time, summary, criteria}

	/** Sabit kriter anahtarları — copy.php "brain.crit.*" ile eşleşir. */
	const KRITERLER = array(
		'deneyim',
		'uzmanlik',
		'yazar',
		'kaynak',
		'guncellik',
		'cevap',
		'ozgunluk',
		'guven',
	);

	/** Modele giden metin tavanı (karakter): jeton maliyeti kontrol altında. */
	const METIN_TAVANI = 9000;

	/**
	 * Bir yazıyı değerlendirir (önbellek varsa sormadan onu döndürür).
	 *
	 * @return array{ok:bool, cached?:bool, verdict?:array, errKind?:string, err?:string}
	 */
	public static function review( $post_id, $zorla = false ) {
		$yazi = get_post( $post_id );
		if ( ! $yazi || 'publish' !== $yazi->post_status ) {
			return array( 'ok' => false, 'errKind' => 'provider', 'err' => 'post not found' );
		}

		$ozet = self::icerik_ozeti( $yazi );
		$hash = self::ozet_hash( $ozet );

		$eski = get_post_meta( $post_id, self::META, true );
		if ( ! $zorla && is_array( $eski ) && isset( $eski['hash'] ) && $eski['hash'] === $hash ) {
			return array( 'ok' => true, 'cached' => true, 'verdict' => $eski );
		}

		$dil = GEOSEO_I18n::lang();
		$r   = GEOSEO_AI_Client::complete( self::sistem_istemi( $dil ), self::kullanici_istemi( $ozet ) );
		if ( ! $r['ok'] ) {
			return $r;
		}

		$kanaat = self::cevap_coz( $r['text'] );
		if ( null === $kanaat ) {
			return array( 'ok' => false, 'errKind' => 'parse', 'err' => 'schema mismatch' );
		}

		$kayit = array(
			'hash'     => $hash,
			'time'     => time(),
			'lang'     => $dil,
			'summary'  => $kanaat['summary'],
			'criteria' => $kanaat['criteria'],
		);
		update_post_meta( $post_id, self::META, $kayit );
		GEOSEO_Annotations::add( 'aiReview', array( 'post' => (string) $post_id ) );

		return array( 'ok' => true, 'cached' => false, 'verdict' => $kayit );
	}

	private static function ozet_hash( array $ozet ) {
		return md5( wp_json_encode( $ozet ) );
	}

	/** Kayıtlı değerlendirme yazının BUGÜNKÜ hâline mi ait? */
	public static function guncel_mi( $yazi, array $kanaat ) {
		return isset( $kanaat['hash'] ) && self::ozet_hash( self::icerik_ozeti( $yazi ) ) === $kanaat['hash'];
	}

	/** Kayıtlı değerlendirme (varsa). */
	public static function stored( $post_id ) {
		$v = get_post_meta( $post_id, self::META, true );
		return is_array( $v ) && isset( $v['criteria'] ) ? $v : null;
	}

	/**
	 * Modele giden içerik özeti — HAM HTML DEĞİL, yapılandırılmış çıkarım:
	 * jeton maliyeti düşer ve model gövdeye değil sinyallere bakar.
	 */
	public static function icerik_ozeti( $yazi ) {
		$govde = (string) $yazi->post_content;
		$metin = wp_strip_all_tags( preg_replace( '~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $govde ) );
		$metin = trim( preg_replace( '/\s+/u', ' ', $metin ) );

		$basliklar = array();
		if ( preg_match_all( '~<h([2-4])\b[^>]*>(.*?)</h\1>~is', $govde, $m ) ) {
			foreach ( $m[2] as $b ) {
				$basliklar[] = trim( wp_strip_all_tags( $b ) );
			}
		}

		$yazar = get_the_author_meta( 'display_name', (int) $yazi->post_author );

		return array(
			'title'    => (string) $yazi->post_title,
			'author'   => (string) $yazar,
			'created'  => (string) $yazi->post_date_gmt,
			'modified' => (string) $yazi->post_modified_gmt,
			'headings' => array_slice( $basliklar, 0, 24 ),
			'links'    => preg_match_all( '~<a\b[^>]*href=["\']https?://~i', $govde ),
			'text'     => mb_substr( $metin, 0, self::METIN_TAVANI ),
			'truncated' => mb_strlen( $metin ) > self::METIN_TAVANI,
		);
	}

	/**
	 * Sistem istemi İngilizce kurulur (modeller en tutarlı İngilizce talimatla
	 * çalışır); neden/öneri metinlerinin DİLİ ayrıca emredilir.
	 */
	private static function sistem_istemi( $dil ) {
		$dil_adi = array( 'tr' => 'Turkish', 'de' => 'German', 'en' => 'English' );
		$hedef   = isset( $dil_adi[ $dil ] ) ? $dil_adi[ $dil ] : 'English';

		return 'You review one web article through Google\'s E-E-A-T lens. '
			. 'Judge only what the provided material supports; never invent facts about the site. '
			. 'Be specific and practical: every "fix" must be an action the author can take on this article. '
			. 'Return STRICT JSON, no markdown fences, exactly this shape: '
			. '{"summary": string, "criteria": [{"key": string, "status": "pass"|"warn"|"fail", "why": string, "fix": string}]} '
			. 'The "criteria" array must contain exactly these keys once each, in this order: '
			. implode( ', ', self::KRITERLER ) . '. '
			. 'Key meanings: deneyim = first-hand experience signals (I did/we measured, concrete cases); '
			. 'uzmanlik = depth of expertise (precision, correct terminology, non-obvious insight); '
			. 'yazar = author identity visible and credible; '
			. 'kaynak = claims grounded in sources or data; '
			. 'guncellik = content freshness and date honesty; '
			. 'cevap = does the opening answer the title\'s promise directly; '
			. 'ozgunluk = originality versus generic filler; '
			. 'guven = overall trust signals (contact, transparency, balanced claims). '
			. 'For a criterion the material gives no evidence about, use "warn" and say what is missing. '
			. 'Write "summary", every "why" and every "fix" in ' . $hedef . '. '
			. 'Plain punctuation only: never use the em dash character.';
	}

	private static function kullanici_istemi( array $ozet ) {
		return "ARTICLE\n"
			. 'Title: ' . $ozet['title'] . "\n"
			. 'Author name: ' . ( '' !== $ozet['author'] ? $ozet['author'] : '(none visible)' ) . "\n"
			. 'Published: ' . $ozet['created'] . ' UTC, last modified: ' . $ozet['modified'] . " UTC\n"
			. 'Outbound links: ' . $ozet['links'] . "\n"
			. 'Headings: ' . ( $ozet['headings'] ? implode( ' | ', $ozet['headings'] ) : '(none)' ) . "\n"
			. 'Body text' . ( $ozet['truncated'] ? ' (truncated)' : '' ) . ":\n"
			. $ozet['text'];
	}

	/** Model cevabını çözer ve ŞEMAYA ZORLAR; uymayan cevap reddedilir. */
	private static function cevap_coz( $metin ) {
		// Bazı modeller talimatı dinlemeyip ```json çiti basar; toleransla soy.
		$metin = trim( $metin );
		$metin = preg_replace( '/^```(?:json)?\s*|\s*```$/', '', $metin );
		$veri  = json_decode( $metin, true );
		if ( ! is_array( $veri ) || ! isset( $veri['summary'], $veri['criteria'] ) || ! is_array( $veri['criteria'] ) ) {
			return null;
		}

		$temiz = array();
		foreach ( $veri['criteria'] as $k ) {
			if ( ! is_array( $k ) || ! isset( $k['key'], $k['status'] ) ) {
				continue;
			}
			$anahtar = (string) $k['key'];
			$durum   = (string) $k['status'];
			if ( ! in_array( $anahtar, self::KRITERLER, true ) || ! in_array( $durum, array( 'pass', 'warn', 'fail' ), true ) ) {
				continue;
			}
			$temiz[ $anahtar ] = array(
				'status' => $durum,
				'why'    => self::metin_temizle( isset( $k['why'] ) ? $k['why'] : '' ),
				'fix'    => self::metin_temizle( isset( $k['fix'] ) ? $k['fix'] : '' ),
			);
		}
		// Sekiz kriterin en az altısı gelmediyse cevap güvenilmez sayılır.
		if ( count( $temiz ) < 6 ) {
			return null;
		}
		return array(
			'summary'  => self::metin_temizle( $veri['summary'] ),
			'criteria' => $temiz,
		);
	}

	/** Model metni saklanmadan önce süzülür: etiket yok, em dash yok, tavan var. */
	private static function metin_temizle( $s ) {
		$s = wp_strip_all_tags( (string) $s );
		$s = str_replace( "\xE2\x80\x94", ',', $s ); // em dash sızarsa virgüle iner
		return mb_substr( trim( $s ), 0, 600 );
	}
}
