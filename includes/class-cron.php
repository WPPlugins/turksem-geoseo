<?php
// GEOSEO cron işleri: günlük budama + haftalık denetim fotoğrafı.
// Haftalık fotoğraf KANITLA çizgisini besler: karne skoru zamana yayılır,
// "düzeltmeden sonra karne yükseldi mi" sorusu grafikte cevaplanır.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Cron {

	const PRUNE = 'geoseo_daily_prune';
	const AUDIT = 'geoseo_weekly_audit';
	const WATCH = 'geoseo_daily_watch';   // 1.1b erişim bekçisi
	const DIGEST = 'geoseo_weekly_digest'; // 1.1b haftalık özet (ayar kapalıysa susar)

	const RANGES = 'geoseo_daily_ranges';  // 1.2 bot IP listeleri (yalnız ayar açıkken)

	public static function schedule() {
		if ( ! wp_next_scheduled( self::PRUNE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PRUNE );
		}
		if ( ! wp_next_scheduled( self::AUDIT ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::AUDIT );
		}
		if ( ! wp_next_scheduled( self::WATCH ) ) {
			wp_schedule_event( time() + 6 * HOUR_IN_SECONDS, 'daily', self::WATCH );
		}
		if ( ! wp_next_scheduled( self::DIGEST ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::DIGEST );
		}
		self::schedule_ranges();
	}

	/** Liste tazeleme görevi ayarı izler: açılınca hemen kurulur, kapanınca listeyle birlikte gider. */
	public static function schedule_ranges() {
		$kurulu = wp_next_scheduled( self::RANGES );
		if ( GEOSEO_Settings::get( 'verify_lists' ) ) {
			if ( ! $kurulu ) {
				wp_schedule_event( time(), 'daily', self::RANGES );
			}
		} elseif ( $kurulu ) {
			wp_clear_scheduled_hook( self::RANGES );
			delete_option( GEOSEO_Bot_Verifier::LISTE_OPTION );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::PRUNE );
		wp_clear_scheduled_hook( self::AUDIT );
		wp_clear_scheduled_hook( self::WATCH );
		wp_clear_scheduled_hook( self::DIGEST );
		wp_clear_scheduled_hook( self::RANGES );
	}

	public static function run_prune() {
		GEOSEO_Bot_Logger::prune();
	}

	/** Haftalık: denetimi baştan sona arka planda koşturur (tick'siz tam tur). */
	public static function run_weekly_audit() {
		GEOSEO_Audit::run_full_background();
	}

	/** Günlük: sağlayıcıların bot IP listeleri (ayar kapalıysa hiçbir şey yapmaz). */
	public static function run_ranges() {
		GEOSEO_Bot_Verifier::listeleri_tazele();
	}

	/** Günlük: erişim bekçisi (değişim varsa alarm + isteğe bağlı mail). */
	public static function run_watch() {
		GEOSEO_Watch::run();
	}

	/** Haftalık: özet maili (ayar kapalıysa hiçbir şey yapmaz). */
	public static function run_digest() {
		GEOSEO_Mailer::weekly_digest();
	}
}
