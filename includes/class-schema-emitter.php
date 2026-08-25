<?php
// GEOSEO tamamlayıcı şema (sahip kararı 2026-08-19).
//
// KENDİNİ KAPATMA KURALI: bilinen bir SEO eklentisi aktifse (Yoast/RankMath/
// AIOSEO/SEOPress) GEOSEO ŞEMA BASMAZ; hepsi kendi şemasını üretir ve çift
// şema Google'da sorun çıkarır. Hiçbiri yoksa temel üçlü üretilir:
// Organization + WebSite (ana sayfa) ve Article (tekil yazı).
//
// KAÇIŞ LOAD-BEARING: JSON_HEX_TAG "<" karakterini < yapar — sitedeki
// components/json-ld.tsx'in < kaçışının PHP dengi. Bu bayrak olmadan
// içerikten gelen "</script>" dizisi bloğu kırar (XSS kapısı).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Schema_Emitter {

	public static function maybe_emit() {
		if ( ! GEOSEO_Settings::get( 'schema' ) ) {
			return;
		}
		if ( ! GEOSEO_Conflict_Detector::schema_is_ours() ) {
			return; // komşu eklenti şema basıyor; tamamlayıcı mod = sessizlik
		}

		$bloklar = array();
		if ( is_front_page() ) {
			$bloklar[] = array(
				'@context' => 'https://schema.org',
				'@type'    => 'Organization',
				'@id'      => home_url( '/#organization' ),
				'name'     => get_bloginfo( 'name' ),
				'url'      => home_url( '/' ),
			);
			$bloklar[] = array(
				'@context' => 'https://schema.org',
				'@type'    => 'WebSite',
				'@id'      => home_url( '/#website' ),
				'name'     => get_bloginfo( 'name' ),
				'url'      => home_url( '/' ),
				'publisher' => array( '@id' => home_url( '/#organization' ) ),
			);
		} elseif ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$blok = array(
					'@context'      => 'https://schema.org',
					'@type'         => 'Article',
					'headline'      => wp_html_excerpt( get_the_title( $post ), 110 ),
					'datePublished' => get_the_date( 'c', $post ),
					'dateModified'  => get_the_modified_date( 'c', $post ),
					'mainEntityOfPage' => get_permalink( $post ),
					'publisher'     => array( '@id' => home_url( '/#organization' ) ),
				);
				// Boş adlı Person düğümü Google'da "author eksik" uyarısına döner;
				// ad yoksa düğüm hiç yazılmaz.
				$yazar = get_the_author_meta( 'display_name', (int) $post->post_author );
				if ( '' !== trim( (string) $yazar ) ) {
					$blok['author'] = array( '@type' => 'Person', 'name' => $yazar );
				}
				$gorsel = get_the_post_thumbnail_url( $post, 'full' );
				if ( $gorsel ) {
					$blok['image'] = $gorsel;
				}
				$bloklar[] = $blok;
			}
		}

		foreach ( $bloklar as $b ) {
			echo '<script type="application/ld+json">'
				. wp_json_encode( $b, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
				. '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON_HEX_TAG kaçışı yukarıda gerekçeli.
		}
	}
}
