<?php
// GEOSEO iç link denetçisi — komşuluk grafiği ve öksüz sayfalar.
// MENÜ LİNKLERİ GRAFİĞE DAHİLDİR: menüde duran sayfa "içerikten link almıyor"
// diye öksüz sayılırsa her site yanlış alarma boğulur. Sayfa oluşturucu
// (Elementor vb.) aktifse bulgu "düşük güven" etiketi taşır: onların içeriği
// postmeta'da yaşar, grafiğimiz eksik kalır ve bunu SAKLAMAYIZ.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Links {

	/**
	 * Tüm yayınlı içerik üzerinden iç link grafiği kurar (tek geçiş; içerik
	 * batch'lerde zaten okunuyor, linkler tick sırasında toplanır).
	 *
	 * @param array $gelen_link post_id => gelen iç link sayısı (tick'ler arası taşınır).
	 * @param WP_Post[] $yazilar Bu batch.
	 */
	public static function collect_batch( array $yazilar, array &$gelen_link ) {
		$ev = wp_parse_url( home_url(), PHP_URL_HOST );
		foreach ( $yazilar as $y ) {
			if ( ! preg_match_all( '/href=["\']([^"\']+)["\']/i', (string) $y->post_content, $m ) ) {
				continue;
			}
			foreach ( $m[1] as $href ) {
				$host = wp_parse_url( $href, PHP_URL_HOST );
				if ( $host && strtolower( $host ) !== strtolower( (string) $ev ) ) {
					continue; // dış link
				}
				$hedef = url_to_postid( $href );
				if ( $hedef > 0 && $hedef !== (int) $y->ID ) {
					$gelen_link[ $hedef ] = ( isset( $gelen_link[ $hedef ] ) ? $gelen_link[ $hedef ] : 0 ) + 1;
				}
			}
		}
	}

	/** Menü hedeflerini grafiğe ekler (finalize'da bir kez). */
	public static function add_menu_targets( array &$gelen_link ) {
		$menuler = wp_get_nav_menus();
		foreach ( $menuler as $menu ) {
			$ogeler = wp_get_nav_menu_items( $menu );
			if ( ! $ogeler ) {
				continue;
			}
			foreach ( $ogeler as $oge ) {
				$hedef = (int) $oge->object_id;
				if ( $hedef > 0 && 'nav_menu_item' !== $oge->object ) {
					$gelen_link[ $hedef ] = ( isset( $gelen_link[ $hedef ] ) ? $gelen_link[ $hedef ] : 0 ) + 1;
				}
			}
		}
	}

	/** Öksüz sayfaları bulur: yayınlı + hiç gelen iç linki yok. */
	public static function orphans( array $gelen_link, $tavan = 20 ) {
		$hepsi = get_posts(
			array(
				'post_type'   => array( 'post', 'page' ),
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		$oksuz = array();
		$on    = (int) get_option( 'page_on_front' );
		foreach ( $hepsi as $id ) {
			if ( (int) $id === $on ) {
				continue; // ana sayfa öksüz olamaz
			}
			if ( empty( $gelen_link[ $id ] ) ) {
				$oksuz[] = (int) $id;
				if ( count( $oksuz ) >= $tavan ) {
					break;
				}
			}
		}
		return $oksuz;
	}
}
