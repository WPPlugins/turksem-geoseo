<?php
// GEOSEO llms.txt karnesi — sitedeki lib/llms/audit.ts'in BİREBİR portu.
// Yapı çözümlemesi (structure_from_body) TS'teki satır makinesiyle aynı
// dallara sahiptir; kontrol eşikleri checks_from_body'de, not formülü
// grade_from_checks'tedir. check:wp parite bekçisi üç fonksiyonu TS
// kaynağıyla aynı fixture gövdeleri üzerinde kıyaslar; buradaki bir
// "küçük" regex değişikliği orada kırmızı yanar.
//
// Dosyanın YOKLUĞU hata değildir (llms.txt yeni bir standart); varsa doğru
// biçimde olmalıdır. Loopback erişilemezse "kontrol edilemedi" döner, ASLA
// yanlış F basılmaz.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Audit_Llms {

	/** @return array{status:string, exists:bool, grade:?string, checks:array<string,string>} */
	public static function run() {
		$yanit = wp_remote_get( home_url( '/llms.txt' ), GEOSEO_Bot_Logger::loopback_args( 8 ) );
		if ( is_wp_error( $yanit ) ) {
			return array( 'status' => 'unreachable', 'exists' => false, 'grade' => null, 'checks' => array() );
		}
		$kod   = (int) wp_remote_retrieve_response_code( $yanit );
		$govde = (string) wp_remote_retrieve_body( $yanit );

		// Soft-404 kalkanı (TS ile aynı): her yola 200 + HTML dönen site "var" sayılmaz.
		$html = (bool) preg_match( '/^\s*<(!doctype|html)/i', $govde );
		$var  = ( 200 === $kod ) && ! $html && '' !== trim( $govde );
		if ( ! $var ) {
			return array(
				'status' => 'ok',
				'exists' => false,
				'grade'  => null,
				'checks' => array( 'varlik' => 'info' ),
			);
		}

		// full: /llms-full.txt (isteğe bağlı kardeş; aynı soft-404 kalkanı).
		$full     = wp_remote_get( home_url( '/llms-full.txt' ), GEOSEO_Bot_Logger::loopback_args( 5 ) );
		$full_g   = is_wp_error( $full ) ? '' : (string) wp_remote_retrieve_body( $full );
		$full_var = ! is_wp_error( $full )
			&& 200 === (int) wp_remote_retrieve_response_code( $full )
			&& ! preg_match( '/^\s*<(!doctype|html)/i', $full_g )
			&& '' !== trim( $full_g );

		$checks = self::checks_from_body( $govde, $full_var );

		return array(
			'status' => 'ok',
			'exists' => true,
			'grade'  => self::grade_from_checks( $checks ),
			'checks' => $checks,
		);
	}

	/**
	 * Markdown yapı çözümlemesi — TS fetchLlmsAudit'teki satır makinesinin
	 * portu. SAF: ağ yok, WP fonksiyonu yok (parite koşucusu WP'siz çağırır).
	 *
	 * @return array{h1:?string, hasBlockquote:bool, blockquoteAfterH1:bool,
	 *   sectionCount:int, linkCount:int, badListLines:int, deepHeadings:int,
	 *   hasOptional:bool, relativeLinks:int}
	 */
	public static function structure_from_body( $govde ) {
		$metin = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $govde );
		$s     = array(
			'h1'                => null,
			'hasBlockquote'     => false,
			'blockquoteAfterH1' => false,
			'sectionCount'      => 0,
			'linkCount'         => 0,
			'badListLines'      => 0,
			'deepHeadings'      => 0,
			'hasOptional'       => false,
			'relativeLinks'     => 0,
		);

		$h1_satir = -1;
		$bolumde  = false; // ilk H2 sonrası dosya-listesi bölgesi
		foreach ( preg_split( '/\r\n|\r|\n/', $metin ) as $i => $ham ) {
			$satir = rtrim( $ham );
			if ( preg_match( '/^#\s+/', $satir ) ) {
				if ( null === $s['h1'] ) {
					$s['h1'] = trim( preg_replace( '/^#\s+/', '', $satir ) );
					$h1_satir = $i;
				}
				continue;
			}
			if ( preg_match( '/^##\s+/', $satir ) ) {
				$s['sectionCount']++;
				$bolumde = true;
				if ( preg_match( '/^##\s+optional\s*$/i', $satir ) ) {
					$s['hasOptional'] = true;
				}
				continue;
			}
			if ( preg_match( '/^#{3,}\s+/', $satir ) ) {
				$s['deepHeadings']++;
				continue;
			}
			if ( preg_match( '/^>\s?/', $satir ) ) {
				$s['hasBlockquote'] = true;
				if ( $h1_satir >= 0 && $i > $h1_satir ) {
					$s['blockquoteAfterH1'] = true;
				}
				continue;
			}
			if ( preg_match( '/^\s*[-*]\s+/', $satir ) ) {
				if ( preg_match_all( '/\[[^\]]+\]\(([^)\s]+)\)/', $satir, $m ) ) {
					$s['linkCount'] += count( $m[0] );
					foreach ( $m[1] as $url ) {
						if ( '' !== $url && ! preg_match( '~^https?://~i', $url ) && 0 !== strpos( $url, 'mailto:' ) ) {
							$s['relativeLinks']++;
						}
					}
				} elseif ( $bolumde ) {
					$s['badListLines']++; // H2 bölümünde linksiz madde — liste biçimi ihlali
				}
			}
		}
		return $s;
	}

	/**
	 * Gövde → kontrol durumları (varlık=pass önkoşulu çağıranın; buradaki set
	 * TS buildLlmsChecks'in exists=true dalıyla anahtar anahtar aynıdır).
	 *
	 * @return array<string,string> anahtar => pass|warn|fail|info
	 */
	public static function checks_from_body( $govde, $full_var ) {
		$s      = self::structure_from_body( $govde );
		$checks = array( 'varlik' => 'pass' );

		$checks['h1']         = null !== $s['h1'] ? 'pass' : 'fail';
		$checks['ozet']       = ( $s['hasBlockquote'] && $s['blockquoteAfterH1'] ) ? 'pass' : 'warn';
		$checks['bolumler']   = ( $s['sectionCount'] > 0 && $s['linkCount'] > 0 ) ? 'pass' : 'warn';
		$checks['hiyerarsi']  = $s['deepHeadings'] > 0 ? 'warn' : 'pass';
		$checks['listeBicim'] = $s['badListLines'] > 0 ? 'warn' : 'pass';
		$checks['mutlakLink'] = $s['relativeLinks'] > 0 ? 'warn' : 'pass';
		$checks['optional']   = $s['hasOptional'] ? 'pass' : 'info';
		$checks['full']       = $full_var ? 'pass' : 'info';

		return $checks;
	}

	/** Not formülü (TS ile aynı): 100 - fail*20 - warn*8; A>=90 B>=75 C>=60 D>=40 F. */
	public static function grade_from_checks( $checks ) {
		$fail = count( array_keys( $checks, 'fail', true ) );
		$warn = count( array_keys( $checks, 'warn', true ) );
		$puan = max( 0, 100 - ( $fail * 20 ) - ( $warn * 8 ) );
		return $puan >= 90 ? 'A' : ( $puan >= 75 ? 'B' : ( $puan >= 60 ? 'C' : ( $puan >= 40 ? 'D' : 'F' ) ) );
	}
}
