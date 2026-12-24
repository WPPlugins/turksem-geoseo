<?php
// GEOSEO IndexNow — içerik yayımlanınca/güncellenince destekleyen motorlara
// (Bing, Yandex) anında bildirim. Ucuz, çakışmasız etki: Rank Math da yapsa
// çifte ping zararsızdır (IndexNow idempotent).
//
// DIŞ İSTEK BEYANI: yalnız bu modül AÇIKKEN api.indexnow.org'a URL gönderilir;
// readme "External services" bölümünde beyan edilir (wp.org zorunluluğu).
defined( 'ABSPATH' ) || exit;

class GEOSEO_IndexNow {

	const QUERY_VAR = 'geoseo_inkey';
	const ENDPOINT  = 'https://api.indexnow.org/indexnow';

	/** Anahtar yoksa üret (activation'da çağrılır). 32 hex karakter — sanitize
	 * süzgeci ([a-f0-9]) hiçbir şey törpülemez; IndexNow şartı 8-128 karakter. */
	public static function ensure_key() {
		if ( '' === (string) GEOSEO_Settings::get( 'indexnow_key' ) ) {
			GEOSEO_Settings::update( array( 'indexnow_key' => str_replace( '-', '', wp_generate_uuid4() ) ) );
		}
	}

	/** /{key}.txt doğrulama dosyası — sanal servis (rewrite + yedek). */
	public static function rewrite() {
		$key = (string) GEOSEO_Settings::get( 'indexnow_key' );
		if ( '' !== $key ) {
			add_rewrite_rule( '^' . preg_quote( $key, '/' ) . '\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
		}
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	public static function parse_request( $wp ) {
		$key = (string) GEOSEO_Settings::get( 'indexnow_key' );
		if ( '' === $key ) {
			return;
		}
		$yol = isset( $_SERVER['REQUEST_URI'] )
			? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH )
			: '';
		if ( '/' . $key . '.txt' === $yol ) {
			$wp->query_vars = array( self::QUERY_VAR => '1' ); // bkz. GEOSEO_Llms_Writer::parse_request
		}
	}

	public static function maybe_serve() {
		if ( '1' !== get_query_var( self::QUERY_VAR ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( (string) GEOSEO_Settings::get( 'indexnow_key' ) );
		exit;
	}

	/** transition_post_status kancası — yayın/güncelleme anı. */
	public static function on_transition( $yeni, $eski, $post ) {
		if ( ! GEOSEO_Settings::get( 'indexnow' ) ) {
			return;
		}
		if ( 'publish' !== $yeni || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		if ( ! is_post_type_viewable( get_post_type( $post ) ) ) {
			return;
		}
		// Site "arama motorları dizine eklemesin" diyorsa (hazırlık sitesi) ya da
		// yazı parolalıysa adres dışarı bildirilmez.
		if ( '0' === (string) get_option( 'blog_public' ) || '' !== (string) $post->post_password ) {
			return;
		}
		// Debounce: aynı URL 5 dk içinde ikinci kez ping'lenmez (toplu düzenleme koruması).
		$kilit = 'geoseo_inping_' . $post->ID;
		if ( get_transient( $kilit ) ) {
			return;
		}
		set_transient( $kilit, 1, 5 * MINUTE_IN_SECONDS );

		$url = get_permalink( $post );
		if ( ! $url ) {
			return;
		}
		wp_remote_post(
			self::ENDPOINT,
			array(
				'blocking' => false, // yayın akışını asla bekletme
				'timeout'  => 2,
				'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'     => wp_json_encode(
					array(
						'host'    => wp_parse_url( home_url(), PHP_URL_HOST ),
						'key'     => (string) GEOSEO_Settings::get( 'indexnow_key' ),
						// Alt dizine kurulu sitede anahtar kökte değildir; yeri açıkça yazılır.
						'keyLocation' => home_url( '/' . GEOSEO_Settings::get( 'indexnow_key' ) . '.txt' ),
						'urlList' => array( $url ),
					)
				),
			)
		);
		GEOSEO_Annotations::add( 'indexnowPing', array( 'url' => $url ) );
	}
}
