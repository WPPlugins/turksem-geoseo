<?php
// GEOSEO çakışma dedektörü — birlikte-yaşama stratejisinin kalbi.
// Bilinen SEO eklentilerini tanır; meta açıklama KAYNAK SIRASINI ve şema
// modunun kendini kapatma kararını buradan herkes okur.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Conflict_Detector {

	/** Aktif bilinen SEO eklentisi -> görünen ad (yoksa null). */
	public static function active_seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( class_exists( 'RankMath' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'The SEO Framework';
		}
		if ( defined( 'SLIM_SEO_VER' ) ) {
			return 'Slim SEO';
		}
		if ( defined( 'SURERANK_VERSION' ) ) {
			return 'SureRank';
		}
		if ( defined( 'SMARTCRAWL_VERSION' ) ) {
			return 'SmartCrawl';
		}
		if ( defined( 'SQ_VERSION' ) ) {
			return 'Squirrly SEO';
		}
		return null;
	}

	/**
	 * Şema bizim işimiz mi? Yukarıdaki eklentilerin hepsi aktifken kendi şemasını
	 * basar; çift şema Google'da sorun çıkarır. Onlar varken GEOSEO şema
	 * ÜRETMEZ (tamamlayıcı mod, sahip kararı 2026-08-19).
	 */
	public static function schema_is_ours() {
		return null === self::active_seo_plugin();
	}

	/**
	 * Bir yazının meta açıklaması — hangi eklenti yazdıysa ORADAN okunur;
	 * hiçbiri yazmadıysa excerpt'e düşülür. Denetim modülü "meta açıklama yok"
	 * demeden önce komşunun alanına bakar; komşuyu yok saymak yanlış bulgu üretir.
	 */
	public static function meta_description( $post_id ) {
		$sirali = array(
			'_yoast_wpseo_metadesc',
			'rank_math_description',
			'_aioseo_description',
			'_seopress_titles_desc',
			'_genesis_description', // The SEO Framework
			'_wds_metadesc',        // SmartCrawl
		);
		foreach ( $sirali as $anahtar ) {
			$deger = get_post_meta( $post_id, $anahtar, true );
			if ( is_string( $deger ) && '' !== trim( $deger ) ) {
				return trim( $deger );
			}
		}
		// Bu ikisi açıklamayı dizi içinde saklar.
		foreach ( array( 'slim_seo' => 'description', 'surerank_settings_general' => 'page_description' ) as $anahtar => $alan ) {
			$deger = get_post_meta( $post_id, $anahtar, true );
			if ( is_array( $deger ) && ! empty( $deger[ $alan ] ) && is_string( $deger[ $alan ] ) ) {
				return trim( $deger[ $alan ] );
			}
		}
		$ozet = get_post_field( 'post_excerpt', $post_id );
		return is_string( $ozet ) ? trim( $ozet ) : '';
	}

	/** Sayfa oluşturucu var mı? (öksüz sayfa bulgusunun güven etiketi için) */
	public static function page_builder_active() {
		return defined( 'ELEMENTOR_VERSION' )
			|| defined( 'WPB_VC_VERSION' )
			|| defined( 'ET_BUILDER_VERSION' )
			|| class_exists( 'FLBuilder' );
	}

	/**
	 * Etkin güvenlik eklentisi (SUÇLU ADLANDIRMA için). Erişim teşhisi bir
	 * engel bulduğunda "bir şey engelliyor" demek çaresizlik, "Wordfence
	 * engelliyor olabilir, şu ayara bak" demek çözümdür. Tespit bilinen
	 * sabitler/sınıflar üzerinden; kesinlik iddiası yok, arayüz "muhtemel
	 * kaynak" der.
	 */
	public static function security_plugin() {
		if ( defined( 'WORDFENCE_VERSION' ) ) {
			return 'Wordfence';
		}
		if ( defined( 'SUCURISCAN' ) || class_exists( 'SucuriScan' ) ) {
			return 'Sucuri Security';
		}
		if ( defined( 'ITSEC_PLUGIN_FILE' ) || class_exists( 'ITSEC_Core' ) ) {
			return 'Solid Security';
		}
		if ( defined( 'AIO_WP_SECURITY_VERSION' ) ) {
			return 'All In One WP Security';
		}
		if ( defined( 'CERBER_VER' ) ) {
			return 'WP Cerber';
		}
		return null;
	}
}
