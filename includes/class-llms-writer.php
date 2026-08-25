<?php
// GEOSEO llms.txt üreticisi ve sunucusu.
//
// DÜRÜSTLÜK SÖZLEŞMESİ (arayüzde de yazar): bugün büyük AI şirketlerinin
// llms.txt okuduğuna dair kanıt yok; Google dosyayı yok saydığını açıkladı.
// Dosya "maliyeti sıfır hazırlık" olarak sunulur, mucize vaat edilmez.
//
// Biçim şartnamesi llmstxt.org + sitedeki denetçi (lib/llms/audit.ts): tek H1,
// H1 sonrası blockquote özet, H2 bölümleri, "- [ad](mutlak url): açıklama"
// satırları. Kabul ölçütü: kendi denetçimizden A almak.
//
// Servis: fiziksel dosya YAZILMAZ; rewrite + template_redirect ile sanal
// /llms.txt basılır. Kökte gerçek llms.txt varsa ona dokunulmaz, uyarı çıkar.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Llms_Writer {

	const QUERY_VAR = 'geoseo_llms';

	public static function rewrite() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/** Düz permalink yedeği: rewrite çalışmayan sitede REQUEST_URI yakalanır. */
	public static function parse_request( $wp ) {
		$yol = isset( $_SERVER['REQUEST_URI'] )
			? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH )
			: '';
		if ( '/llms.txt' === $yol ) {
			$wp->query_vars[ self::QUERY_VAR ] = '1';
		}
	}

	public static function maybe_serve() {
		if ( '1' !== get_query_var( self::QUERY_VAR ) ) {
			return;
		}
		if ( self::physical_file_exists() ) {
			return; // gerçek dosya varsa web sunucusu onu servis eder, biz çekiliriz
		}
		$ayar = GEOSEO_Settings::all();
		if ( ! $ayar['llms_published'] || '' === trim( $ayar['llms_body'] ) ) {
			// Yayınlanmamış adres DÜRÜST 404 döner. Akışı bırakmak WP'nin
			// canonical yönlendirmesine düşer (301 → /llms.txt/ → 200 ana
			// sayfa HTML'i): bot gözünde soft-404, bizim gözde yalan.
			status_header( 404 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			exit;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		// Düz metin yanıt: HTML bağlamı yok; esc_html burada içeriği BOZAR
		// ("> özet" satırı "&gt; özet" olur). Gövde yalnız yöneticinin
		// sanitize_textarea_field'den geçmiş metnidir.
		echo $ayar['llms_body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain gövde.
		exit;
	}

	public static function physical_file_exists() {
		return file_exists( ABSPATH . 'llms.txt' );
	}

	/**
	 * Taslak üretimi — sitenin gerçek içeriğinden. Şablon turksem.com'un kendi
	 * llms.txt'siyle aynı iskelet: H1 → blockquote → serbest gövde → H2 listeleri.
	 */
	public static function build_draft() {
		$ad     = get_bloginfo( 'name' );
		$slogan = get_bloginfo( 'description' );
		$satir  = array();

		$satir[] = '# ' . $ad;
		$satir[] = '';
		$satir[] = '> ' . ( $slogan ? $slogan : $ad );
		$satir[] = '';

		// Ana sayfalar: en çok içeriğe sahip, yayınlanmış sayfalar.
		$sayfalar = get_pages( array( 'sort_column' => 'menu_order', 'number' => 8 ) );
		if ( $sayfalar ) {
			$satir[] = '## Pages';
			$satir[] = '';
			foreach ( $sayfalar as $s ) {
				$satir[] = '- [' . $s->post_title . '](' . get_permalink( $s ) . ')';
			}
			$satir[] = '';
		}

		// Son yazılar.
		$yazilar = get_posts( array( 'numberposts' => 10, 'post_status' => 'publish' ) );
		if ( $yazilar ) {
			$satir[] = '## Posts';
			$satir[] = '';
			foreach ( $yazilar as $y ) {
				$ozet    = wp_strip_all_tags( get_the_excerpt( $y ) );
				$satir[] = '- [' . $y->post_title . '](' . get_permalink( $y ) . ')'
					. ( $ozet ? ': ' . wp_html_excerpt( $ozet, 120 ) : '' );
			}
			$satir[] = '';
		}

		$satir[] = '## Optional';
		$satir[] = '';
		$satir[] = '- [Sitemap](' . home_url( '/sitemap.xml' ) . ')';

		return implode( "\n", $satir ) . "\n";
	}

	/**
	 * Öz-denetim — tek doğruluk kaynağı GEOSEO_Audit_Llms portudur (o da TS
	 * lib/llms/audit.ts'i birebir izler; check:wp fixture'larla kilitler).
	 * llms-full sanal serviste yoktur → full=false (info, puana etkisiz).
	 */
	public static function self_grade( $govde ) {
		return GEOSEO_Audit_Llms::grade_from_checks(
			GEOSEO_Audit_Llms::checks_from_body( (string) $govde, false )
		);
	}
}
