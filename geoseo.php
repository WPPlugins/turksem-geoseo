<?php
/**
 * Plugin Name:       Turksem GEO SEO – AI Bot Tracker, llms.txt & GEO Audit
 * Plugin URI:        https://www.turksem.com/geoseo
 * Description:       Measure AI bot activity and 1,500 known crawlers, audit your SEO with plain-language reasons, manage AI crawler access, publish llms.txt, and prove the impact. Runs alongside other SEO plugins.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Turk SEM
 * Author URI:        https://www.turksem.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       turksem-geoseo
 *
 * Mimari not (geliştirici için): bu eklenti d:\next\turksem monoreposunda
 * yaşar; generated/ altındaki tablolar sitenin TS motorundan derlenir
 * (wp-plugin/generate.mts) ve ELLE DÜZENLENMEZ. Bağımlılık yok: composer yok,
 * autoloader yok; dış istek yalnız kullanıcının açtığı özelliklerde yapılır
 * (liste readme.txt "External services" bölümünde).
 */

defined( 'ABSPATH' ) || exit;

define( 'GEOSEO_VERSION', '1.2.0' );
define( 'GEOSEO_FILE', __FILE__ );
define( 'GEOSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'GEOSEO_URL', plugin_dir_url( __FILE__ ) );

// Açık require zinciri: dosya sayısı küçük, sıra okunur, Plugin Check dostu.
require_once GEOSEO_DIR . 'includes/class-settings.php';
require_once GEOSEO_DIR . 'includes/class-i18n.php';
require_once GEOSEO_DIR . 'includes/class-conflict-detector.php';
require_once GEOSEO_DIR . 'includes/class-annotations.php';
require_once GEOSEO_DIR . 'includes/class-bot-logger.php';
require_once GEOSEO_DIR . 'includes/class-bot-verifier.php';
require_once GEOSEO_DIR . 'includes/class-crawlers.php';
require_once GEOSEO_DIR . 'includes/class-llms-writer.php';
require_once GEOSEO_DIR . 'includes/class-robots-manager.php';
require_once GEOSEO_DIR . 'includes/class-indexnow.php';
require_once GEOSEO_DIR . 'includes/class-schema-emitter.php';
require_once GEOSEO_DIR . 'includes/class-cron.php';
require_once GEOSEO_DIR . 'includes/class-ai-client.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-content.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-geo.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-access.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-links.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-robots.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-llms.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-schema.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-eeat.php';
require_once GEOSEO_DIR . 'includes/audit/class-audit-security.php';
require_once GEOSEO_DIR . 'includes/class-audit.php';
require_once GEOSEO_DIR . 'includes/class-watch.php';
require_once GEOSEO_DIR . 'includes/class-mailer.php';
require_once GEOSEO_DIR . 'includes/class-activator.php';
require_once GEOSEO_DIR . 'includes/class-deactivator.php';
require_once GEOSEO_DIR . 'includes/class-geoseo.php';

if ( is_admin() ) {
	require_once GEOSEO_DIR . 'admin/class-admin.php';
}

register_activation_hook( __FILE__, array( 'GEOSEO_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GEOSEO_Deactivator', 'deactivate' ) );

GEOSEO_Plugin::boot();
