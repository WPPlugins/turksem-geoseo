<?php
// GEOSEO şema envanteri — ana sayfa + son yazıdan ld+json bloklarını okur,
// @type'ları generated/rich-results.php ile sınıflandırır (36 destekli +
// 8 emekli tip; kaynak sitenin rich-results.ts'i). Loopback engelliyse
// "kontrol edilemedi" döner; yanlış karne basılmaz.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Schema {

	/** @return array{status:string, types:array, supported:int, deprecated:int, none:int} */
	public static function run() {
		$listeler = include GEOSEO_DIR . 'generated/rich-results.php';
		$adresler = array( home_url( '/' ) );
		$son      = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish' ) );
		if ( $son ) {
			$adresler[] = get_permalink( $son[0] );
		}

		$tipler = array();
		$erisim = false;
		foreach ( $adresler as $adres ) {
			$yanit = wp_remote_get( $adres, GEOSEO_Bot_Logger::loopback_args( 8 ) );
			if ( is_wp_error( $yanit ) || 200 !== (int) wp_remote_retrieve_response_code( $yanit ) ) {
				continue;
			}
			$erisim = true;
			$html   = (string) wp_remote_retrieve_body( $yanit );
			if ( ! preg_match_all( '/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $m ) ) {
				continue;
			}
			foreach ( $m[1] as $blok ) {
				// Önce olduğu gibi: varlık çözmek, metninde &quot; geçen GEÇERLİ bir
				// bloğu bozar. Çözerek deneme yalnız ham hâli okunmuyorsa.
				$veri = json_decode( trim( $blok ), true );
				if ( null === $veri ) {
					$veri = json_decode( html_entity_decode( $blok ), true );
				}
				if ( null === $veri ) {
					continue;
				}
				self::collect_types( $veri, $tipler );
			}
		}

		if ( ! $erisim ) {
			return array( 'status' => 'unreachable', 'types' => array(), 'supported' => 0, 'deprecated' => 0, 'none' => 0 );
		}

		$sonuc = array( 'supported' => 0, 'deprecated' => 0, 'none' => 0 );
		$dokum = array();
		foreach ( array_unique( $tipler ) as $tip ) {
			$kucuk = strtolower( $tip );
			if ( in_array( $kucuk, $listeler['supported'], true ) ) {
				$durum = 'supported';
			} elseif ( in_array( $kucuk, $listeler['deprecated'], true ) ) {
				$durum = 'deprecated';
			} else {
				$durum = 'none';
			}
			$sonuc[ $durum ]++;
			$dokum[] = array( 'type' => $tip, 'status' => $durum );
		}

		return array(
			'status'     => 'ok',
			'types'      => $dokum,
			'supported'  => $sonuc['supported'],
			'deprecated' => $sonuc['deprecated'],
			'none'       => $sonuc['none'],
		);
	}

	/** @graph ve iç içe varlıkları gezerek @type toplar (structured-core flattenLd portu). */
	private static function collect_types( $dugum, array &$tipler, $derinlik = 0 ) {
		if ( $derinlik > 6 || ! is_array( $dugum ) ) {
			return;
		}
		if ( isset( $dugum['@type'] ) ) {
			foreach ( (array) $dugum['@type'] as $t ) {
				if ( is_string( $t ) ) {
					$tipler[] = $t;
				}
			}
		}
		foreach ( $dugum as $deger ) {
			if ( is_array( $deger ) ) {
				self::collect_types( $deger, $tipler, $derinlik + 1 );
			}
		}
	}
}
