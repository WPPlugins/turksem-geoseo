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
		foreach ( $yazilar as $y ) {
			if ( ! preg_match_all( '/href=["\']([^"\']+)["\']/i', (string) $y->post_content, $m ) ) {
				continue;
			}
			foreach ( $m[1] as $href ) {
				$hedef = self::hedef( $href );
				if ( $hedef !== (int) $y->ID ) {
					self::ekle( $gelen_link, $hedef );
				}
			}
		}
	}

	private static function ekle( array &$gelen_link, $hedef ) {
		if ( $hedef > 0 ) {
			$gelen_link[ $hedef ] = ( isset( $gelen_link[ $hedef ] ) ? $gelen_link[ $hedef ] : 0 ) + 1;
		}
	}

	/** Adres bu sitenin bir içeriğine gidiyorsa kimliği, değilse 0. */
	private static function hedef( $href ) {
		static $bilinen = array(); // aynı adres yüzlerce yazıda geçer; url_to_postid pahalıdır
		$href = trim( html_entity_decode( (string) $href, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $href || '#' === $href[0] || preg_match( '~^(?!https?:)[a-z][a-z0-9+.-]*:~i', $href ) ) {
			return 0; // sayfa içi çapa, mailto:, tel:, javascript:
		}
		$href = preg_replace( '~#.*$~', '', $href );
		if ( isset( $bilinen[ $href ] ) ) {
			return $bilinen[ $href ];
		}
		$host = self::yalin_host( wp_parse_url( $href, PHP_URL_HOST ) );
		if ( '' !== $host && self::yalin_host( wp_parse_url( home_url(), PHP_URL_HOST ) ) !== $host ) {
			return $bilinen[ $href ] = 0; // dış link
		}
		return $bilinen[ $href ] = (int) url_to_postid( $href );
	}

	private static function yalin_host( $host ) {
		return preg_replace( '/^www\./', '', strtolower( (string) $host ) );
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
				// Yalnız içerik ögeleri kimlik taşır: kategori ögesinin object_id'si
				// TERİM kimliğidir ve aynı numaralı yazıyı yanlışlıkla linkli sayardı.
				if ( 'post_type' === $oge->type ) {
					self::ekle( $gelen_link, (int) $oge->object_id );
				} elseif ( 'custom' === $oge->type ) {
					self::ekle( $gelen_link, self::hedef( $oge->url ) );
				}
			}
		}

		// Blok temalarda menü bir gezinme bloğudur (wp_navigation) ve başlık ile
		// altlık linkleri şablon parçalarında yaşar; klasik menü listesi boştur.
		$parcalar = get_posts(
			array(
				'post_type'   => array( 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_block' ),
				'post_status' => 'publish',
				'numberposts' => -1,
			)
		);
		self::collect_batch( $parcalar, $gelen_link );
		foreach ( $parcalar as $parca ) {
			self::blok_hedefleri( parse_blocks( (string) $parca->post_content ), $gelen_link );
		}
	}

	/** Gezinme bloklarının hedefleri; alt menüler dahil. */
	private static function blok_hedefleri( array $bloklar, array &$gelen_link ) {
		foreach ( $bloklar as $b ) {
			if ( 'core/navigation-link' === $b['blockName'] || 'core/navigation-submenu' === $b['blockName'] ) {
				$oz = $b['attrs'];
				if ( ! empty( $oz['id'] ) && ( ! isset( $oz['kind'] ) || 'post-type' === $oz['kind'] ) ) {
					self::ekle( $gelen_link, (int) $oz['id'] );
				} elseif ( ! empty( $oz['url'] ) ) {
					self::ekle( $gelen_link, self::hedef( $oz['url'] ) );
				}
			} elseif ( 'core/page-list' === $b['blockName'] ) {
				// Sayfa listesi bloğu yayındaki bütün sayfaları basar (varsa bir üst sayfanın altını).
				$ust = isset( $b['attrs']['parentPageID'] ) ? (int) $b['attrs']['parentPageID'] : 0;
				foreach ( get_pages( array( 'child_of' => $ust ) ) as $sayfa ) {
					self::ekle( $gelen_link, (int) $sayfa->ID );
				}
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				self::blok_hedefleri( $b['innerBlocks'], $gelen_link );
			}
		}
	}

	/** Öksüz sayfaların HEPSİ: yayınlı + hiç gelen iç linki yok (sayı gerçek olsun diye tavansız). */
	public static function orphans( array $gelen_link ) {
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
			}
		}
		return $oksuz;
	}
}
