<?php
/**
 * Turksem GEO SEO — MAİLLER (1.1b): erişim uyarısı + haftalık özet.
 *
 * İkisi de sitenin KENDİ WordPress'inden (wp_mail) sitenin yöneticisine gider.
 * Hiçbir veri bize ya da üçüncü bir tarafa gönderilmez. Maildeki tek bağlantı
 * sitenin kendi yönetim paneline gider; reklam yok, başka siteye link yok.
 *
 * İZİN: iki mail de ayar anahtarıyla açılır (alert_email, digest). Varsayılan
 * KAPALI: güncelleme alan bir kurulum habersiz mail almaz. Yeni kurulumda
 * kurulum ekranı ikisini açık seçim olarak sunar.
 *
 * Panel dışında (cron) koşar: arayüz yardımcıları burada ayrıca yüklenir.
 */
defined( 'ABSPATH' ) || exit;

class GEOSEO_Mailer {

	/** Alıcı: sitenin yönetici adresi (Ayarlar → Genel). */
	public static function recipient() {
		return (string) get_option( 'admin_email' );
	}

	private static function yardimcilar() {
		require_once GEOSEO_DIR . 'admin/components.php';
	}

	/** Alan adı: "example.com" (mail konusu ve gövdesi için). */
	private static function site() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host ? preg_replace( '/^www\./', '', (string) $host ) : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	/**
	 * Erişim kaybı uyarısı (yalnız geçiş anında, bir kez).
	 *
	 * @param array $botlar jeton => {name, verdict, status, edge}
	 */
	public static function access_alert( array $botlar ) {
		self::yardimcilar();
		$site    = self::site();
		$satirlar = array();
		foreach ( $botlar as $b ) {
			$durum = geoseo_t( 'access.state.' . $b['verdict'], array( 'edge' => $b['edge'] ) );
			$satirlar[] = $b['name'] . ': ' . $durum . ( $b['status'] ? ' (HTTP ' . (int) $b['status'] . ')' : '' );
		}
		$govde = self::paragraf( geoseo_t( 'mail.alertIntro', array( 'site' => $site ) ) )
			. self::liste( $satirlar )
			. self::paragraf( geoseo_t( 'mail.alertFix' ) );
		return self::gonder(
			geoseo_t( 'mail.alertSubject', array( 'site' => $site ) ),
			$govde,
			geoseo_t( 'mail.footerAlert' )
		);
	}

	/** Haftalık özet (cron). Ayar kapalıysa hiçbir şey yapmaz. */
	public static function weekly_digest() {
		if ( ! GEOSEO_Settings::get( 'digest' ) ) {
			return false;
		}
		self::yardimcilar();
		$site     = self::site();
		$snapshot = GEOSEO_Audit::snapshot();
		$bu       = GEOSEO_Bot_Logger::window_summary( 7, 0 );
		$onceki   = GEOSEO_Bot_Logger::window_summary( 14, 7 );

		$govde = self::paragraf(
			geoseo_t(
				'mail.digestIntro',
				array(
					'site' => $site,
					'from' => geoseo_tarih( time() - 7 * DAY_IN_SECONDS, false ),
					'to'   => geoseo_tarih( time(), false ),
				)
			)
		);

		$kutular = array();
		if ( ! empty( $snapshot['overall'] ) ) {
			$kutular[] = array( geoseo_t( 'mail.digestScore' ), (int) $snapshot['overall'] . '/100', '' );
		}
		$kutular[] = array(
			geoseo_t( 'mail.digestVisits' ),
			number_format_i18n( $bu['ai'] ),
			geoseo_t( 'mail.digestBefore', array( 'n' => number_format_i18n( $onceki['ai'] ) ) ),
		);
		$kutular[] = array(
			geoseo_t( 'mail.digestVisitors' ),
			number_format_i18n( $bu['referral'] ),
			geoseo_t( 'mail.digestBefore', array( 'n' => number_format_i18n( $onceki['referral'] ) ) ),
		);
		$govde .= self::kutular( $kutular );

		if ( $bu['top'] ) {
			$satir = array();
			foreach ( $bu['top'] as $t ) {
				$kutuk   = GEOSEO_Bot_Matrix::get( $t['bot'] );
				$satir[] = ( $kutuk ? $kutuk['name'] : $t['bot'] ) . ': ' . number_format_i18n( (int) $t['adet'] );
			}
			$govde .= self::baslik( geoseo_t( 'mail.digestTopBots' ) ) . self::liste( $satir );
		} else {
			$govde .= self::paragraf( geoseo_t( 'mail.digestNoVisits' ) );
		}

		// Erişim: bekçinin ya da denetimin en yeni sonucu.
		$erisim = GEOSEO_Watch::latest_access( $snapshot );
		if ( isset( $erisim['status'] ) && 'ok' === $erisim['status'] ) {
			$sorun = 0;
			foreach ( $erisim['agents'] as $a ) {
				if ( 'ok' !== $a['verdict'] ) {
					$sorun++;
				}
			}
			$govde .= self::paragraf( $sorun ? geoseo_t( 'mail.digestAccessIssue', array( 'n' => number_format_i18n( $sorun ) ) ) : geoseo_t( 'mail.digestAccessOk' ) );
		} else {
			$govde .= self::paragraf( geoseo_t( 'mail.digestAccessUnknown' ) );
		}

		if ( $snapshot ) {
			$isler = geoseo_top_actions( $snapshot );
			if ( $isler ) {
				$govde .= self::baslik( geoseo_t( 'mail.digestNext' ) )
					. self::paragraf( '<strong>' . esc_html( $isler[0]['baslik'] ) . '</strong>' . ( $isler[0]['rehber'] ? '<br>' . esc_html( $isler[0]['rehber'] ) : '' ), false );
			}
		}

		return self::gonder(
			geoseo_t( 'mail.digestSubject', array( 'site' => $site ) ),
			$govde,
			geoseo_t( 'mail.footerDigest' )
		);
	}

	/* ── Biçim yardımcıları: tablo tabanlı, satır içi stil (mail istemcileri) ── */

	private static function paragraf( $metin, $kacis = true ) {
		return '<p style="margin:0 0 16px;font:15px/1.6 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;color:#1b2025">'
			. ( $kacis ? esc_html( $metin ) : $metin ) . '</p>';
	}

	private static function baslik( $metin ) {
		return '<p style="margin:22px 0 8px;font:700 12px/1.4 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#636b76">'
			. esc_html( $metin ) . '</p>';
	}

	private static function liste( array $satirlar ) {
		$html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px">';
		foreach ( $satirlar as $i => $s ) {
			$html .= '<tr><td style="padding:9px 0;' . ( $i ? 'border-top:1px solid #eef0f3;' : '' ) . 'font:15px/1.5 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;color:#1b2025">'
				. esc_html( $s ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	/** Yan yana sayı kutuları: [etiket, değer, alt satır]. */
	private static function kutular( array $kutular ) {
		$html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 8px"><tr>';
		foreach ( $kutular as $k ) {
			$html .= '<td valign="top" style="padding:14px 16px;border:1px solid #e3e6ea;border-radius:10px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif">'
				// "font:… inherit" kısaltması geçersizdir (aile zorunlu); özellikler tek tek yazılır.
				. '<div style="font-weight:700;font-size:11px;line-height:1.4;letter-spacing:.05em;text-transform:uppercase;color:#636b76">' . esc_html( $k[0] ) . '</div>'
				. '<div style="font-weight:800;font-size:26px;line-height:1.2;color:#0c0e12;padding-top:4px">' . esc_html( $k[1] ) . '</div>'
				. ( '' !== $k[2] ? '<div style="font-size:12.5px;line-height:1.4;color:#636b76;padding-top:2px">' . esc_html( $k[2] ) . '</div>' : '' )
				. '</td><td width="10"></td>';
		}
		return $html . '</tr></table>';
	}

	private static function gonder( $konu, $govde, $dipnot ) {
		$panel = admin_url( 'admin.php?page=geoseo' );
		$html  = '<!doctype html><html><body style="margin:0;padding:0;background:#f5f6f7">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5f6f7"><tr><td align="center" style="padding:28px 12px">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid #e3e6ea;border-radius:14px">'
			. '<tr><td style="padding:26px 32px 6px;font:800 15px/1.3 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;color:#282d79">Turksem GEO SEO</td></tr>'
			. '<tr><td style="padding:12px 32px 8px">' . $govde . '</td></tr>'
			. '<tr><td style="padding:4px 32px 28px"><a href="' . esc_url( $panel ) . '" style="display:inline-block;background:#000000;color:#ffffff;text-decoration:none;font:600 14px/1 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;padding:13px 22px;border-radius:8px">'
			. esc_html( geoseo_t( 'mail.open' ) ) . '</a></td></tr>'
			. '<tr><td style="padding:16px 32px 24px;border-top:1px solid #eef0f3;font:12.5px/1.55 -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Arial,sans-serif;color:#636b76">'
			. esc_html( $dipnot ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
		return wp_mail(
			self::recipient(),
			wp_specialchars_decode( $konu, ENT_QUOTES ),
			$html,
			array( 'Content-Type: text/html; charset=UTF-8' )
		);
	}
}
