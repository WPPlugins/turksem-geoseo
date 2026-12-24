<?php
/**
 * GEOSEO kaldırma temizliği.
 *
 * Politika kullanıcının elinde (Ayarlar > Kaldırma politikası): keep_data=1
 * (varsayılan) ise bot isabet tablosu ve ayarlar YERİNDE bırakılır; eklenti
 * yeniden kurulunca tarihçe kaldığı yerden devam eder. keep_data=0 ise tablo
 * ve tüm geoseo_* seçenekleri silinir. Cron, geçici kayıtlar ve yapay
 * zeka anahtarı her iki politikada da temizlenir (çöp ve sır bırakmayız).
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- kaldırma temizliği: kendi tablomuz ve kendi seçeneklerimiz siliniyor; önbelleğin anlamı yok, WP API'si DROP TABLE sunmuyor.

function geoseo_uninstall_site() {
	global $wpdb;

	// Cron ve kısa ömürlü kayıtlar politika fark etmeksizin gider.
	wp_clear_scheduled_hook( 'geoseo_daily_prune' );
	wp_clear_scheduled_hook( 'geoseo_weekly_audit' );
	wp_clear_scheduled_hook( 'geoseo_daily_watch' );
	wp_clear_scheduled_hook( 'geoseo_weekly_digest' );
	wp_clear_scheduled_hook( 'geoseo_daily_ranges' );
	delete_transient( 'geoseo_wizard_redirect' );
	delete_transient( 'geoseo_audit_progress' );
	delete_transient( 'geoseo_verdicts' );
	delete_option( 'geoseo_bot_ranges' ); // yeniden çekilebilen liste, kullanıcının verisi değil
	// IndexNow debounce kilitleri (geoseo_inping_{id}) — desenle temizlik.
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '\_transient\_geoseo\_inping\_%'
		    OR option_name LIKE '\_transient\_timeout\_geoseo\_inping\_%'"
	);

	$ayar = get_option( 'geoseo_settings', array() );
	// Yapay zeka anahtarı bir sırdır: politika "verileri sakla" olsa da gider.
	if ( is_array( $ayar ) && ! empty( $ayar['ai_key'] ) ) {
		$ayar['ai_key'] = '';
		update_option( 'geoseo_settings', $ayar );
	}
	$koru = ! is_array( $ayar ) || ! isset( $ayar['keep_data'] ) || $ayar['keep_data'];
	if ( $koru ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- kaldırma temizliği.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}geoseo_bot_hits" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- kaldırma temizliği.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}geoseo_crawler_daily" );
	foreach ( array(
		'geoseo_settings',
		'geoseo_annotations',
		'geoseo_audit_snapshot',
		'geoseo_audit_history',
		'geoseo_flush_needed',
		'geoseo_db_version',
		'geoseo_ai_usage',
		'geoseo_ai_models',
		'geoseo_installed_at',
		'geoseo_milestones',
		'geoseo_first_check',
		'geoseo_watch',
		'geoseo_access_alert',
		'geoseo_watch_bots',
		'geoseo_whats_new',
		'geoseo_verify_since',
	) as $secenek ) {
		delete_option( $secenek );
	}
	// Tanıtım turu: kullanıcı başına "görüldü" işareti.
	delete_metadata( 'user', 0, 'geoseo_tour_seen', '', true );
	// İçerik Zekası kanaatleri (yazı metaları) da gider; anahtar zaten
	// geoseo_settings içindeydi ve yukarıda silindi.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_geoseo_eeat'" );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $geoseo_blog_id ) {
		switch_to_blog( $geoseo_blog_id );
		geoseo_uninstall_site();
		restore_current_blog();
	}
} else {
	geoseo_uninstall_site();
}
