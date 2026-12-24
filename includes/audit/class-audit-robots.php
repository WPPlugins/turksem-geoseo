<?php
// GEOSEO robots karnesi — sitedeki lib/robots/audit.ts'in eklenti portu.
// Loopback GET ile /robots.txt okunur; erişilemezse "kontrol edilemedi" döner,
// ASLA yanlış F basılmaz (yanlış karne güveni bitirir — plan riski 2).
// Kontrol anahtarları TS kaynağıyla birebir (generated/rules-labels.php
// etiketleri bu anahtarlarla eşleşir; parite bekçisi tutarlılığı korur).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Robots {

	const MAX_BYTES = 512000; // 500 KiB — Google'ın okuma tavanı (TS ile aynı)

	/** @return array{status:string, checks:array<string,string>, matrix:array<string,bool>} */
	public static function run() {
		$yanit = wp_remote_get( home_url( '/robots.txt' ), GEOSEO_Bot_Logger::loopback_args( 8 ) );
		if ( is_wp_error( $yanit ) ) {
			return array( 'status' => 'unreachable', 'checks' => array(), 'matrix' => array() );
		}
		$kod   = (int) wp_remote_retrieve_response_code( $yanit );
		$govde = (string) wp_remote_retrieve_body( $yanit );

		$checks = array();

		// erisim: 200 dışındaki her şey sorunlu (5xx en kötüsü: Google taramayı durdurur).
		$checks['erisim'] = ( 200 === $kod ) ? 'pass' : ( $kod >= 500 ? 'fail' : 'warn' );
		if ( 200 !== $kod ) {
			return array( 'status' => 'ok', 'checks' => $checks, 'matrix' => array() );
		}

		// boyut: Google 500 KiB sonrasını okumaz.
		$checks['boyut'] = strlen( $govde ) <= self::MAX_BYTES ? 'pass' : 'warn';

		// bom: BOM ilk satırı bozar.
		$checks['bom'] = ( "\xEF\xBB\xBF" === substr( $govde, 0, 3 ) ) ? 'warn' : 'pass';

		// sozdizimi: tanınmayan alan adları (Google bilinmeyeni yok sayar ama niyet hatasıdır).
		// Son satır yapay zeka kullanım tercihleridir (Content-Signal, aipref, RSL):
		// Google okumaz ama yazım hatası da değildir. Liste lib/robots/audit.ts ile aynı.
		$taninan = array(
			'user-agent', 'disallow', 'allow', 'sitemap',
			'crawl-delay', 'host', 'noindex', 'clean-param', 'request-rate', 'visit-time',
			'content-signal', 'content-usage', 'license',
		);
		$bozuk   = 0;
		$noindex = 0;
		foreach ( preg_split( '/\r\n|\r|\n/', $govde ) as $satir ) {
			$satir = trim( preg_replace( '/#.*$/', '', $satir ) );
			if ( '' === $satir ) {
				continue;
			}
			$parcalar = explode( ':', $satir, 2 );
			$alan     = strtolower( trim( $parcalar[0] ) );
			if ( ! in_array( $alan, $taninan, true ) || count( $parcalar ) < 2 ) {
				$bozuk++;
			}
			if ( 'noindex' === $alan ) {
				$noindex++;
			}
		}
		$checks['sozdizimi'] = ( 0 === $bozuk ) ? 'pass' : 'warn';

		// yoksayilan: robots.txt içi noindex 2019'dan beri ölü; güvenen site yanılır.
		$checks['yoksayilan'] = ( 0 === $noindex ) ? 'pass' : 'fail';

		// sitemapBildirim: sitemap satırı var mı.
		$checks['sitemapBildirim'] = preg_match( '/^\s*sitemap\s*:/im', $govde ) ? 'pass' : 'warn';

		// varlik: CSS/JS/tema yollarını engellemek render'ı körleştirir.
		$checks['varlik'] = preg_match( '/disallow\s*:\s*\S*(\.css|\.js|wp-includes|wp-content\/themes)/i', $govde ) ? 'warn' : 'pass';

		// kuralHijyen: 200+ disallow satırı bakım kokusu.
		$checks['kuralHijyen'] = ( preg_match_all( '/^\s*disallow\s*:/im', $govde ) <= 200 ) ? 'pass' : 'warn';

		// Bot matrisi: her ajan için en-uzun-eşleşme kararı (TS decide portu).
		// JETONLAR HARİÇ: Google-Extended gibi satırlar istek yapmaz, "kök
		// erişimi" sorusu onlar için anlamsızdır (robots.txt'te ayrı iş görürler).
		$matrix = array();
		$ai_engel = false;
		foreach ( GEOSEO_Bot_Matrix::crawlers() as $a ) {
			$izinli = self::decide( $govde, $a['token'] );
			$matrix[ $a['token'] ] = $izinli;
			if ( ! $izinli && 'ai-arama' === $a['kind'] ) {
				$ai_engel = true;
			}
		}
		// aiErisim: AI ARAMA botunu engellemek görünürlüğü kapatır (eğitim serbest tercih).
		$checks['aiErisim'] = $ai_engel ? 'warn' : 'pass';

		// googlebot: arama botlarının kök erişimi.
		$checks['googlebot'] = ( isset( $matrix['googlebot'] ) && ! $matrix['googlebot'] ) ? 'fail' : 'pass';

		return array( 'status' => 'ok', 'checks' => $checks, 'matrix' => $matrix );
	}

	/**
	 * Bir botun "/" için allow/disallow kararı — src/lib/robots/audit.ts'teki
	 * groupFor + decide çiftinin birebir portu (Google spec): botun token'ıyla
	 * EN UZUN önek eşleşmesini veren user-agent grubu geçerli, yoksa "*";
	 * kurallar arasında en uzun EŞLEŞEN yol kazanır, eşitlikte allow. Parite
	 * fixture'ları (check:wp) iki tarafı aynı gövdelerle kilitler.
	 */
	public static function decide( $govde, $bot ) {
		$gruplar = self::parse_groups( $govde );
		$bot     = strtolower( $bot );

		// Grup seçimi (TS groupFor): agent, bot token'ının ÖNEKİ olmalı.
		$en_uzun  = '';
		$kurallar = array();
		foreach ( $gruplar as $g ) {
			foreach ( $g['agents'] as $ua ) {
				if ( '*' === $ua || 0 !== strpos( $bot, $ua ) || strlen( $ua ) < strlen( $en_uzun ) ) {
					continue;
				}
				if ( strlen( $ua ) > strlen( $en_uzun ) ) {
					$en_uzun  = $ua;
					$kurallar = array();
				}
				$kurallar = array_merge( $kurallar, $g['rules'] );
			}
		}
		if ( '' === $en_uzun ) {
			$kurallar = array();
			foreach ( $gruplar as $g ) {
				if ( in_array( '*', $g['agents'], true ) ) {
					$kurallar = array_merge( $kurallar, $g['rules'] );
				}
			}
		}
		if ( empty( $kurallar ) ) {
			return true; // kural yokluğu = izin
		}

		// Karar (TS decide): en uzun eşleşen yol; eşitlikte allow kazanır.
		$en_iyi = null;
		foreach ( $kurallar as $k ) {
			if ( '' === $k['path'] ) {
				continue; // "Disallow:" (boş) eşleşme üretmez
			}
			if ( ! self::path_matches( $k['path'], '/' ) ) {
				continue;
			}
			$len = strlen( $k['path'] );
			if ( null === $en_iyi || $len > $en_iyi['len']
				|| ( $len === $en_iyi['len'] && 'allow' === $k['type'] && 'disallow' === $en_iyi['type'] ) ) {
				$en_iyi = array( 'type' => $k['type'], 'len' => $len );
			}
		}
		return null === $en_iyi ? true : ( 'allow' === $en_iyi['type'] );
	}

	/** Kural yolu → yol eşleşmesi: `*` joker, sondaki `$` çapa (TS pathMatches). */
	private static function path_matches( $kural_yolu, $yol ) {
		$p      = $kural_yolu;
		$capali = false;
		if ( '' !== $p && '$' === substr( $p, -1 ) ) {
			$capali = true;
			$p      = substr( $p, 0, -1 );
		}
		$parcalar = array_map(
			function ( $x ) {
				return preg_quote( $x, '~' );
			},
			explode( '*', $p )
		);
		$desen = '~^' . implode( '.*', $parcalar ) . ( $capali ? '$~' : '~' );
		return 1 === @preg_match( $desen, $yol ); // bozuk desen = eşleşmedi (TS catch dengi)
	}

	private static function parse_groups( $govde ) {
		// İndeksle kurulur, referansla DEĞİL: `$gruplar[] = &$aktif` deseni
		// PHP'de her yeni `$aktif = array()` atamasında eski grubu da ezer
		// (referans değişkene işaret eder, değere değil).
		$gruplar = array();
		$i       = -1;
		$son_ua  = false;
		foreach ( preg_split( '/\r\n|\r|\n/', $govde ) as $satir ) {
			$satir = trim( preg_replace( '/#.*$/', '', $satir ) );
			if ( '' === $satir ) {
				continue;
			}
			$parcalar = explode( ':', $satir, 2 );
			if ( count( $parcalar ) < 2 ) {
				continue;
			}
			$alan  = strtolower( trim( $parcalar[0] ) );
			$deger = trim( $parcalar[1] );
			if ( 'user-agent' === $alan ) {
				if ( ! $son_ua || $i < 0 ) {
					$gruplar[] = array( 'agents' => array(), 'rules' => array() );
					$i         = count( $gruplar ) - 1;
				}
				$gruplar[ $i ]['agents'][] = strtolower( $deger );
				$son_ua = true;
			} elseif ( 'disallow' === $alan || 'allow' === $alan ) {
				if ( $i >= 0 ) {
					$gruplar[ $i ]['rules'][] = array( 'type' => $alan, 'path' => $deger );
				}
				$son_ua = false;
			} else {
				$son_ua = false;
			}
		}
		return $gruplar;
	}
}
