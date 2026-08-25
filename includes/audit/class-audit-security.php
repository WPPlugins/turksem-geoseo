<?php
/**
 * GEOSEO — SALDIRI İZİ TARAMASI (içerik enjeksiyonu dedektörü).
 *
 * ÇÖZDÜĞÜ GERÇEK SORUN: enjeksiyon saldırıları (Endonezce kumar dalgası,
 * eczane spam'i, replika ürün linkleri) aylarca fark edilmez; site sahibi
 * ilk haberi Google ceza verdiğinde alır. Genel güvenlik eklentileri dosya
 * bütünlüğüne bakar; İÇERİĞİN İÇİNE gömülen spam metni ve gizli linkleri
 * SEO gözüyle taramazlar. Biz tam orayı tarıyoruz.
 *
 * İMZALAR TEK KAYNAKTAN: generated/security-signatures.php, ajansın canlı
 * vakalardan beslenen imza çekirdeğinden (src/lib/monitor/security/imzalar.ts)
 * derlenir. Yeni saldırı dalgası görüldüğünde imza oraya eklenir ve buraya
 * kendiliğinden akar; elle kopya yoktur.
 *
 * YANLIŞ ALARM FRENİ (çekirdeğin kuralı): power=2 imza tek başına işaretler,
 * power=1 imza aynı yazıda İKİNCİ bir vuruş ister. "Alphabet" bet değildir,
 * "time slot" kumar değildir, "Ford Escort" otomobildir. Ayrıca sitenin kendi
 * sektörü buysa bulgu iştir, saldırı değil; bunu bilemeyiz, arayüz açıkça söyler
 * (sec.sectorNote) ve kararı sahibine bırakır.
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Security {

	private static $imzalar = null;

	private static function imzalar() {
		if ( null === self::$imzalar ) {
			self::$imzalar = include GEOSEO_DIR . 'generated/security-signatures.php';
		}
		return self::$imzalar;
	}

	/**
	 * Bir batch yazıyı tarar; bulgular aile bazında sayaçlara yazılır
	 * (sec.kumar, sec.eczane, sec.replika, sec.yetiskin, sec.tuzak, sec.gizli).
	 *
	 * @param WP_Post[] $yazilar
	 * @param array     $sayac Referansla güncellenen bulgu havuzu.
	 */
	public static function check_batch( array $yazilar, array &$sayac ) {
		$imza = self::imzalar();
		$kendi = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		foreach ( $yazilar as $y ) {
			$govde = (string) $y->post_content;
			/* Metin havuzu: başlık + etiketsiz gövde. Slug da eklenir: spam
			   sayfaları çoğu zaman adresinden belli olur (probet88-slot-gacor).
			   Slug'ın tireleri BOŞLUĞA çevrilir; yoksa imzaların bağlam
			   korumaları çalışmaz ("ford-escort" tireli halde \bescort'a
			   yakalanır, boşluklu halde lookbehind korur — yerel testte
			   yakalanan gerçek yanlış alarm). */
			$metin = $y->post_title . ' ' . str_replace( '-', ' ', $y->post_name ) . ' '
				. wp_strip_all_tags( preg_replace( '~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $govde ) );

			$vurus = self::sayfa_vuruslari( $imza['page'], $metin );

			// Dış linklerin alan adları spam kokuyorsa power-1 vuruşu sayılır.
			if ( preg_match_all( '~<a\b[^>]*href=["\']https?://([^/"\'\s]+)~i', $govde, $m ) ) {
				foreach ( array_unique( array_map( 'strtolower', $m[1] ) ) as $alan ) {
					if ( $alan === $kendi || 'www.' . $kendi === $alan ) {
						continue;
					}
					foreach ( $imza['domain'] as $d ) {
						if ( preg_match( $d['rx'], $alan ) ) {
							$vurus[] = array( 'family' => $d['family'], 'power' => 1 );
							break;
						}
					}
				}
			}

			// Aile bazında karar: 1 güçlü vuruş YA DA 2+ zayıf vuruş.
			foreach ( self::aile_karari( $vurus ) as $aile ) {
				self::bulgu( $sayac, 'sec.' . $aile, $y->ID );
			}

			// HTML tuzakları (packer, kodlanmış document.write) gövdede aranır.
			$tuzak = 0;
			foreach ( $imza['html'] as $h ) {
				if ( preg_match( $h['rx'], $govde ) ) {
					$tuzak += (int) $h['power'];
				}
			}
			if ( $tuzak >= 2 ) {
				self::bulgu( $sayac, 'sec.tuzak', $y->ID );
			}

			/* GİZLİ LİNK: display:none ya da visibility:hidden taşıyan bir öğenin
			   İÇİNDE dış link. Meşru temalarda da gizli blok olur ama içinde
			   LİNK olması enjeksiyonun klasik el yazısıdır (Google'a görünen,
			   insana görünmeyen link). */
			if ( preg_match( '~<[a-z]+\b[^>]*style\s*=\s*["\'][^"\']*(?:display\s*:\s*none|visibility\s*:\s*hidden)[^"\']*["\'][^>]*>(?:(?!</?(?:div|section|aside)\b).){0,600}?<a\b[^>]*href=["\']https?://~isu', $govde ) ) {
				self::bulgu( $sayac, 'sec.gizli', $y->ID );
			}
		}
	}

	/** Sayfa imzalarını koşturur; vuruş listesi döndürür. */
	private static function sayfa_vuruslari( array $imzalar, $metin ) {
		$vurus = array();
		foreach ( $imzalar as $i ) {
			if ( preg_match( $i['rx'], $metin ) ) {
				$vurus[] = array( 'family' => $i['family'], 'power' => (int) $i['power'] );
			}
		}
		return $vurus;
	}

	/**
	 * Vuruşlardan aile kararı (çekirdeğin kapısı): ailede en az bir power-2
	 * imza YA DA toplamda 2+ vuruş varsa o aile işaretlenir.
	 *
	 * @return string[] işaretlenen aileler.
	 */
	private static function aile_karari( array $vurus ) {
		$aile = array();
		foreach ( $vurus as $v ) {
			if ( ! isset( $aile[ $v['family'] ] ) ) {
				$aile[ $v['family'] ] = array( 'guclu' => 0, 'adet' => 0 );
			}
			$aile[ $v['family'] ]['adet']++;
			if ( $v['power'] >= 2 ) {
				$aile[ $v['family'] ]['guclu']++;
			}
		}
		$sonuc = array();
		foreach ( $aile as $ad => $s ) {
			if ( $s['guclu'] >= 1 || $s['adet'] >= 2 ) {
				$sonuc[] = $ad;
			}
		}
		return $sonuc;
	}

	private static function bulgu( array &$sayac, $anahtar, $post_id ) {
		if ( ! isset( $sayac[ $anahtar ] ) ) {
			// Saldırı izi her zaman en yüksek ciddiyet: bad.
			$sayac[ $anahtar ] = array( 'status' => 'bad', 'count' => 0, 'ids' => array() );
		}
		$sayac[ $anahtar ]['count']++;
		if ( count( $sayac[ $anahtar ]['ids'] ) < 20 ) {
			$sayac[ $anahtar ]['ids'][] = (int) $post_id;
		}
	}
}
