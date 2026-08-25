<?php
// GEOSEO devre dışı bırakma: cron sökülür, rewrite temizlenir. VERİ SİLİNMEZ
// (silme yalnız uninstall.php'de ve kullanıcının seçtiği politikayla).
defined( 'ABSPATH' ) || exit;

class GEOSEO_Deactivator {

	public static function deactivate() {
		GEOSEO_Cron::unschedule();
		flush_rewrite_rules();
	}
}
