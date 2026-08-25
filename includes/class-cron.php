<?php
// GEOSEO cron işleri: günlük budama + haftalık denetim fotoğrafı.
// Haftalık fotoğraf KANITLA çizgisini besler: karne skoru zamana yayılır,
// "düzeltmeden sonra karne yükseldi mi" sorusu grafikte cevaplanır.
defined( 'ABSPATH' ) || exit;

class GEOSEO_Cron {

	const PRUNE = 'geoseo_daily_prune';
	const AUDIT = 'geoseo_weekly_audit';

	public static function schedule() {
		if ( ! wp_next_scheduled( self::PRUNE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PRUNE );
		}
		if ( ! wp_next_scheduled( self::AUDIT ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::AUDIT );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::PRUNE );
		wp_clear_scheduled_hook( self::AUDIT );
	}

	public static function run_prune() {
		GEOSEO_Bot_Logger::prune();
	}

	/** Haftalık: denetimi baştan sona arka planda koşturur (tick'siz tam tur). */
	public static function run_weekly_audit() {
		GEOSEO_Audit::run_full_background();
	}
}
