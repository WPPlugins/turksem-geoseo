<?php
// GEOSEO içerik denetçisi — WP veritabanının İÇİNDEN, dış tarama yok.
// Dış crawler'ın HTTP ile süründüğü şeyi tek SQL batch'iyle okuruz; eklentinin
// yerleşik avantajı budur. Bulgular dil-bağımsız anahtarlarla saklanır
// (check-meta.php etiket/nedenleri okuma anında dile çevrilir — site deseni).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Content {

	/**
	 * Bir batch yazıyı denetler; bulgu sayaçlarını günceller.
	 *
	 * Kontrol anahtarları sitenin CHECK_META anahtarlarıyla AYNI (kararlı
	 * anahtar anayasası): meta.title, meta.description, content.h1,
	 * content.imgAlt, content.freshness.
	 *
	 * @param WP_Post[] $yazilar  Batch.
	 * @param array     $sayac    Referansla güncellenen bulgu havuzu.
	 */
	public static function check_batch( array $yazilar, array &$sayac ) {
		foreach ( $yazilar as $y ) {
			$icerik = (string) $y->post_content;

			// meta.title: başlık uzunluğu (SERP kesme bandı ~60 karakter).
			$baslik = trim( wp_strip_all_tags( $y->post_title ) );
			if ( '' === $baslik ) {
				self::bulgu( $sayac, 'meta.title', 'bad', $y->ID );
			} elseif ( mb_strlen( $baslik ) > 65 || mb_strlen( $baslik ) < 15 ) {
				self::bulgu( $sayac, 'meta.title', 'warn', $y->ID );
			}

			// meta.description: komşu eklentinin alanına da bakılır (çakışma dedektörü).
			$aciklama = GEOSEO_Conflict_Detector::meta_description( $y->ID );
			if ( '' === $aciklama ) {
				self::bulgu( $sayac, 'meta.description', 'warn', $y->ID );
			} elseif ( mb_strlen( $aciklama ) > 170 ) {
				self::bulgu( $sayac, 'meta.description', 'warn', $y->ID );
			}

			// content.h1: tema başlığı H1 basar; İÇERİKTE ek H1 çoklu-H1 üretir.
			if ( preg_match( '/<h1[\s>]/i', $icerik ) ) {
				self::bulgu( $sayac, 'content.h1', 'warn', $y->ID );
			}

			// content.imgAlt: alt'sız <img> (boş alt="" dekoratif sayılır, geçer).
			if ( preg_match_all( '/<img\b[^>]*>/i', $icerik, $imgler ) ) {
				foreach ( $imgler[0] as $img ) {
					if ( ! preg_match( '/\balt\s*=/i', $img ) ) {
						self::bulgu( $sayac, 'content.imgAlt', 'warn', $y->ID );
						break; // yazı başına bir bulgu yeter
					}
				}
			}

			// content.freshness: 18+ ay dokunulmamış içerik.
			$yas_gun = ( time() - strtotime( $y->post_modified_gmt . ' UTC' ) ) / DAY_IN_SECONDS;
			if ( $yas_gun > 548 ) {
				self::bulgu( $sayac, 'content.freshness', 'notice', $y->ID );
			}
		}
	}

	private static function bulgu( array &$sayac, $anahtar, $durum, $post_id ) {
		if ( ! isset( $sayac[ $anahtar ] ) ) {
			$sayac[ $anahtar ] = array( 'status' => $durum, 'count' => 0, 'ids' => array() );
		}
		$sayac[ $anahtar ]['count']++;
		// Ciddiyet yükselebilir, düşmez (bad > warn > notice).
		$agirlik = array( 'notice' => 0, 'warn' => 1, 'bad' => 2 );
		if ( $agirlik[ $durum ] > $agirlik[ $sayac[ $anahtar ]['status'] ] ) {
			$sayac[ $anahtar ]['status'] = $durum;
		}
		if ( count( $sayac[ $anahtar ]['ids'] ) < 20 ) {
			$sayac[ $anahtar ]['ids'][] = (int) $post_id; // örnek liste; tamamı değil
		}
	}
}
