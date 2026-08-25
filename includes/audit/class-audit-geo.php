<?php
/**
 * GEOSEO — GEO (üretken motor) içerik ölçümleri. SAF: ağ yok, WP fonksiyonu
 * yok, veritabanı yok. Girdi yazının HTML gövdesi, çıktı sayılar.
 *
 * ÖLÇÜM SEÇİMİ KANITA DAYALIDIR (2026-08 literatür turu). Buraya yalnız
 * ölçülmüş ya da en azından yöntemi açık yayımlanmış sinyaller girer:
 *
 * - Bölüm uzunluğu 150-300 kelime: yapısal deneyde 300 kelimeyi aşan
 *   bölümlerin ORTASI dikkatten düşüyor, 150'nin altındakiler tek başına
 *   anlam taşımıyor. Model sayfayı bütün olarak değil parça parça alır.
 * - Kanıt birimleri (sayı, tanım, karşılaştırma, adım, alıntı, dış kaynak):
 *   gözlemsel çalışmada alıntılanma payını en çok artıran içerik özellikleri.
 *   NEDENSELLİK KANITLANMIŞ DEĞİL, arayüzde de böyle yazar.
 * - Cevap önde: soru soran başlığın cevabı ilk cümlede mi.
 *
 * BİLEREK DIŞARIDA BIRAKILANLAR (ölçüm bunları ÖNERMEZ):
 * - Kelime sayısı hedefi: 174 bin sayfalık ölçümde alıntılanmayla korelasyon
 *   0.04, yani yok. Uzunluk hedefi göstermeyiz.
 * - Anahtar kelime yoğunluğu: hakemli deneyde temel çizginin ALTINDA kalan
 *   tek yöntem. Artırmayı asla önermeyiz, aşırısını uyarırız.
 * - SSS/soru-cevap blokları: ölçen tek çalışmada etkisi hafif NEGATİF.
 *
 * Sınıf saf olduğu için parite koşucusu (tests/parity-fixtures.php) WordPress
 * olmadan çağırır; eşik değişirse fixture kırmızı yanar.
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Geo {

	/** Bölüm uzunluğu bandı (kelime). */
	const CHUNK_MIN = 150;
	const CHUNK_MAX = 300;

	/**
	 * Her kontrolün KENDİ anlamlı tabanı var; tek bir uzunluk kapısı üçüne
	 * birden uygulanmaz.
	 * - Bölüm uzunluğu: 300 kelimenin altında "bölüm dengesi" diye bir şey
	 *   yoktur, ölçmek gürültü üretir.
	 * - Kanıt yoğunluğu: 200 kelimenin altındaki bir duyuruda tutamak aramak
	 *   haksızlık olur.
	 * - Cevap önde: uzunluktan BAĞIMSIZ. Başlık soru soruyorsa cevabın ilk
	 *   cümlede olması 150 kelimelik yazıda da geçerlidir.
	 */
	const MIN_CHUNK  = 300;
	const MIN_KANIT  = 200;

	/**
	 * Girişte okuru oyalayan kalıplar (TR/EN/DE) — cevabı geciktirirler.
	 * SADELEŞTİRİLMİŞ yazılırlar: karşılaştırma sadelestir() üzerinden yapılır,
	 * çünkü Türkçe içerik sahada sık sık şapkasız yazılıyor ("bu yazida") ve
	 * şapkalı kalıp o metni ıskalar.
	 */
	private static $oyalama = array(
		'bu yazida', 'bu makalede', 'gunumuzde', 'bilindigi gibi', 'oncelikle sunu',
		'hepimizin bildigi', 'son yillarda', 'teknolojinin gelismesiyle',
		'in this article', 'in today', 'as we all know', 'first of all',
		'in the world of', 'when it comes to', 'it is important to note',
		'in diesem artikel', 'heutzutage', 'wie wir alle wissen', 'zunachst einmal',
	);

	/**
	 * Tanım kalıpları — hepsi SADELEŞTİRİLMİŞ düzlemde aranır.
	 * Türkçe sondan eklemeli bir dildir: "karşılaştırma", "farkı", "tanımlanır"
	 * gövdeye ek alır. Bu yüzden kalıpların SONUNDA `\b` YOKTUR; olsaydı
	 * "karsilastir" kalıbı "karsilastirma" kelimesini ıskalardı.
	 */
	private static $tanim = array(
		'/\b\w+\s+(nedir|ne demektir)\b/u',
		'/\b(demektir|anlamina gelir|olarak tanimlan|su anlama gelir)/u',
		'/\b(is a|is an|is the|refers to|means that|is defined as|stands for)\b/u',
		'/\b(ist ein|ist eine|bezeichnet|bedeutet|versteht man)\b/u',
	);

	/** Karşılaştırma kalıpları — sadeleştirilmiş düzlemde, sonda `\b` yok. */
	private static $karsilastirma = array(
		'/\b(vs\.?|versus)\b/u',
		'/\b(karsilastir|farki|arasindaki fark|hangisi daha)/u',
		'/\b(compared to|comparison|difference between|better than)\b/u',
		'/\b(im vergleich|unterschied zwischen|besser als)\b/u',
	);

	/**
	 * Yazı gövdesini ölçer.
	 *
	 * @param string $html Yazının HTML gövdesi (post_content).
	 * @param string $host Sitenin kendi alan adı — dış kaynak sayımı için.
	 * @return array ölçümler.
	 */
	public static function analyze( $html, $host = '' ) {
		$html = self::temizle( $html );

		$bolumler = self::bolumler( $html );
		$toplam   = self::kelime_say( self::metin( $html ) );

		$uzun  = 0;
		$kisa  = 0;
		$kanit_bolum = 0;
		$soru_baslik = 0;
		$cevap_onde  = 0;
		$kanit = array(
			'sayi'           => 0,
			'tanim'          => 0,
			'karsilastirma'  => 0,
			'adim'           => 0,
			'alinti'         => 0,
			'kaynak'         => 0,
		);

		foreach ( $bolumler as $i => $b ) {
			$govde_metin = self::metin( $b['html'] );
			$kelime      = self::kelime_say( $govde_metin );

			// Başlıksız giriş bloğu (ilk bölüm) kısa olabilir, bandı ona uygulamayız.
			if ( null !== $b['baslik'] ) {
				if ( $kelime > self::CHUNK_MAX ) {
					$uzun++;
				} elseif ( $kelime < self::CHUNK_MIN && $kelime > 0 ) {
					$kisa++;
				}
			}

			$b_kanit = self::kanit_birimleri( $b['html'], $govde_metin, $host );
			foreach ( $b_kanit as $k => $v ) {
				$kanit[ $k ] += $v;
			}
			if ( array_sum( $b_kanit ) > 0 ) {
				$kanit_bolum++;
			}

			// Cevap önde: yalnız SORU soran başlıklarda ölçülür.
			if ( null !== $b['baslik'] && false !== mb_strpos( $b['baslik'], '?' ) ) {
				$soru_baslik++;
				if ( self::cevap_onde_mu( $govde_metin ) ) {
					$cevap_onde++;
				}
			}
			unset( $i );
		}

		$basliklar = self::baslik_seviyeleri( $html );

		return array(
			'words'            => $toplam,
			'sections'         => count( $bolumler ),
			'titledSections'   => count( array_filter( $bolumler, function ( $b ) { return null !== $b['baslik']; } ) ),
			'longSections'     => $uzun,
			'shortSections'    => $kisa,
			'evidence'         => $kanit,
			'evidenceSections' => $kanit_bolum,
			'questionHeadings' => $soru_baslik,
			'answerFirst'      => $cevap_onde,
			'headingLevels'    => $basliklar,
			'skippedLevel'     => self::seviye_atlanmis_mi( $basliklar ),
		);
	}

	/* ── Alt ölçümler ─────────────────────────────────────────────────────── */

	/** HTML yorumları (Gutenberg blok işaretleri) ve script/style dışarı. */
	private static function temizle( $html ) {
		$html = preg_replace( '~<(script|style)\b[^>]*>.*?</\1>~is', ' ', (string) $html );
		return preg_replace( '/<!--.*?-->/s', ' ', $html );
	}

	/** Etiketsiz, boşlukları sadeleştirilmiş metin. */
	private static function metin( $html ) {
		$d = preg_replace( '/<[^>]*>/', ' ', (string) $html );
		$d = html_entity_decode( $d, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $d ) );
	}

	private static function kelime_say( $metin ) {
		if ( '' === $metin ) {
			return 0;
		}
		return count( preg_split( '/\s+/u', $metin, -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * Gövdeyi H2/H3 sınırlarında bölümlere ayırır. İlk bölümün başlığı null
	 * olabilir (girişteki başlıksız blok).
	 *
	 * @return array<int,array{baslik:?string, html:string}>
	 */
	public static function bolumler( $html ) {
		$html   = self::temizle( $html );
		$parcalar = preg_split( '~(<h[23]\b[^>]*>.*?</h[23]>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		$bolumler = array();
		$acik     = array( 'baslik' => null, 'html' => '' );

		foreach ( $parcalar as $p ) {
			if ( preg_match( '~^<h[23]\b~i', $p ) ) {
				// Önceki bölümü kapat (boş giriş bloğu atlanır).
				if ( null !== $acik['baslik'] || '' !== trim( self::metin( $acik['html'] ) ) ) {
					$bolumler[] = $acik;
				}
				$acik = array( 'baslik' => self::metin( $p ), 'html' => '' );
				continue;
			}
			$acik['html'] .= $p;
		}
		if ( null !== $acik['baslik'] || '' !== trim( self::metin( $acik['html'] ) ) ) {
			$bolumler[] = $acik;
		}
		return $bolumler;
	}

	/**
	 * Bir bölümdeki kanıt birimleri. Markup tabanlı olanlar dilden bağımsızdır
	 * (tablo, liste, alıntı, dış link); dile bağlı olanlar üç dilde aranır.
	 */
	private static function kanit_birimleri( $html, $metin, $host ) {
		$out = array( 'sayi' => 0, 'tanim' => 0, 'karsilastirma' => 0, 'adim' => 0, 'alinti' => 0, 'kaynak' => 0 );

		// Kalıplar sadeleştirilmiş düzlemde yazıldı; metin de oraya indirilir.
		$sade = self::sadelestir( $metin );

		// Sayı: yüzde, para birimi ya da birimli ölçü. Yalın yıl/tarih sayılmaz
		// (her metinde bulunur, kanıt değeri yoktur). Birimler sadeleştirilmiş
		// yazımla aranır (gun/yil/kisi), çünkü haystack de öyle.
		$out['sayi'] = (int) preg_match_all(
			'/\b\d+(?:[.,]\d+)?\s*(?:%|₺|\$|€|£|tl|usd|eur|kg|gr|km|cm|mm|lt|kwh|gb|mb|adet|kisi|dakika|saat|gun|hafta|ay|yil|years?|days?|hours?|minutes?|weeks?|months?|jahre?|tage?|stunden?|minuten?|prozent)\b/u',
			$sade
		);
		// Sembolsüz yüzde yazımı: Türkçe metinde "yüzde 15" en az "%15" kadar
		// yaygındır ve sembol arayan bir ölçüm Türkçe içeriğin yarısını kaçırır.
		$out['sayi'] += (int) preg_match_all( '/(?:%\s*\d+|\d+\s*%|\byuzde\s+\d+|\bprozent\s+\d+|\d+\s+prozent|\bpercent\s+\d+|\d+\s+percent)/u', $sade );

		foreach ( self::$tanim as $desen ) {
			if ( preg_match( $desen, $sade ) ) {
				$out['tanim'] = 1;
				break;
			}
		}
		/* KARŞILAŞTIRMA — kelimenin GEÇMESİ yetmez.
		   "Rakam yok, kaynak yok, karşılaştırma yok" cümlesi karşılaştırma
		   kelimesini içerir ama hiçbir şey karşılaştırmaz; kelimeye bakan bir
		   ölçüm bunu kanıt sayar ve kullanıcıya "bu bölüm iyi" der. Bu yüzden
		   ya TABLO ararız (dilden bağımsız, en güçlü işaret) ya da karşılaştırma
		   ifadesinin yanında karşılaştırılacak bir SAYI bulunmasını isteriz. */
		if ( preg_match( '~<table\b~i', $html ) ) {
			$out['karsilastirma'] = 1;
		} elseif ( $out['sayi'] > 0 ) {
			foreach ( self::$karsilastirma as $desen ) {
				if ( preg_match( $desen, $sade ) ) {
					$out['karsilastirma'] = 1;
					break;
				}
			}
		}

		// Adım: en az 3 maddeli sıralı liste.
		if ( preg_match_all( '~<ol\b[^>]*>(.*?)</ol>~is', $html, $listeler ) ) {
			foreach ( $listeler[1] as $liste ) {
				if ( preg_match_all( '~<li\b~i', $liste ) >= 3 ) {
					$out['adim'] = 1;
					break;
				}
			}
		}

		$out['alinti'] = preg_match( '~<(blockquote|q|cite)\b~i', $html ) ? 1 : 0;

		// Dış kaynak: kendi alan adımız dışına giden linkler.
		if ( preg_match_all( '~<a\b[^>]*href=["\']https?://([^/"\'\s]+)~i', $html, $linkler ) ) {
			foreach ( $linkler[1] as $alan ) {
				$alan = strtolower( preg_replace( '/^www\./i', '', $alan ) );
				$kendi = strtolower( preg_replace( '/^www\./i', '', (string) $host ) );
				if ( '' !== $kendi && $alan !== $kendi ) {
					$out['kaynak']++;
				}
			}
		}

		return $out;
	}

	/**
	 * Türkçe/Almanca harfleri ASCII karşılığına indirger ve küçültür.
	 * Neden: (1) sahadaki Türkçe metin sık sık şapkasız yazılıyor,
	 * (2) Türkçede "I/İ" büyük-küçük dönüşümü mb_strtolower ile bile
	 * yanıltıcıdır. Kalıp eşleştirmesi bu düzlemde yapılır.
	 */
	private static function sadelestir( $metin ) {
		$metin = mb_strtolower( (string) $metin, 'UTF-8' );
		return strtr(
			$metin,
			array(
				'ı' => 'i', 'İ' => 'i', 'i̇' => 'i', 'ş' => 's', 'ğ' => 'g',
				'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u',
				'ä' => 'a', 'ß' => 'ss',
			)
		);
	}

	/** İlk cümle doğrudan cevap veriyor mu (oyalama kalıbı yoksa ve makul uzunluktaysa). */
	private static function cevap_onde_mu( $metin ) {
		if ( '' === $metin ) {
			return false;
		}
		$cumleler = preg_split( '/(?<=[.!?])\s+/u', $metin, 2 );
		$ilk      = isset( $cumleler[0] ) ? trim( $cumleler[0] ) : '';
		$uzunluk  = mb_strlen( $ilk );
		if ( $uzunluk < 20 || $uzunluk > 300 ) {
			return false; // ya cümle değil ya da tek nefeste okunmuyor
		}
		$sade = self::sadelestir( $ilk );
		foreach ( self::$oyalama as $kalip ) {
			if ( 0 === strpos( $sade, $kalip ) ) {
				return false;
			}
		}
		return true;
	}

	/** Gövdedeki başlık seviyeleri (belge sırasında). */
	private static function baslik_seviyeleri( $html ) {
		if ( ! preg_match_all( '~<h([1-6])\b~i', $html, $m ) ) {
			return array();
		}
		return array_map( 'intval', $m[1] );
	}

	/** H2'den H4'e atlama gibi seviye sıçraması var mı. */
	private static function seviye_atlanmis_mi( array $seviyeler ) {
		$onceki = 0;
		foreach ( $seviyeler as $s ) {
			if ( $onceki > 0 && $s > $onceki + 1 ) {
				return true;
			}
			$onceki = $s;
		}
		return false;
	}

	/* ── Batch denetimi (WP tarafı) ───────────────────────────────────────── */

	/**
	 * Bir batch yazıyı GEO gözüyle denetler.
	 *
	 * @param WP_Post[] $yazilar
	 * @param array     $sayac Referansla güncellenen bulgu havuzu.
	 * @param array     $olcum Referansla biriken toplam ölçüm (rapor için).
	 */
	public static function check_batch( array $yazilar, array &$sayac, array &$olcum ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );

		foreach ( $yazilar as $y ) {
			$o = self::analyze( (string) $y->post_content, (string) $host );

			$olcum['posts']    = isset( $olcum['posts'] ) ? $olcum['posts'] + 1 : 1;
			$olcum['sections'] = isset( $olcum['sections'] ) ? $olcum['sections'] + $o['sections'] : $o['sections'];

			// ── Bölüm uzunluğu (uzun içerik) ──────────────────────────────
			if ( $o['words'] >= self::MIN_CHUNK ) {
				$olcum['scored'] = isset( $olcum['scored'] ) ? $olcum['scored'] + 1 : 1;

				// Bantta olmayan bölümler yazının üçte birini aşarsa.
				$bantsiz = $o['longSections'] + $o['shortSections'];
				if ( $o['titledSections'] > 0 && $bantsiz / $o['titledSections'] > 0.34 ) {
					self::bulgu( $sayac, 'ai.chunkLength', 'warn', $y->ID );
				}
				// Başlıksız uzun yazı: parçalanacak yeri yok.
				if ( 0 === $o['titledSections'] && $o['words'] >= 600 ) {
					self::bulgu( $sayac, 'ai.chunkLength', 'warn', $y->ID );
				}
			}

			// ── Kanıt yoğunluğu ───────────────────────────────────────────
			if ( $o['words'] >= self::MIN_KANIT && $o['sections'] > 0
				&& $o['evidenceSections'] / $o['sections'] < 0.5 ) {
				self::bulgu( $sayac, 'ai.evidenceDensity', 'warn', $y->ID );
			}

			// ── Cevap önde (uzunluktan bağımsız) ──────────────────────────
			if ( $o['questionHeadings'] > 0 && $o['answerFirst'] / $o['questionHeadings'] < 0.5 ) {
				self::bulgu( $sayac, 'ai.answerFirst', 'warn', $y->ID );
			}
		}
	}

	private static function bulgu( array &$sayac, $anahtar, $durum, $post_id ) {
		if ( ! isset( $sayac[ $anahtar ] ) ) {
			$sayac[ $anahtar ] = array( 'status' => $durum, 'count' => 0, 'ids' => array() );
		}
		$sayac[ $anahtar ]['count']++;
		$agirlik = array( 'notice' => 0, 'warn' => 1, 'bad' => 2 );
		if ( $agirlik[ $durum ] > $agirlik[ $sayac[ $anahtar ]['status'] ] ) {
			$sayac[ $anahtar ]['status'] = $durum;
		}
		if ( count( $sayac[ $anahtar ]['ids'] ) < 20 ) {
			$sayac[ $anahtar ]['ids'][] = (int) $post_id;
		}
	}
}
