<?php
// Turksem GEO SEO kurulumu (1.1) — üç durak, her biri sunucuda çizilir:
//   check   → tek soru, tek düğme, canlı kontrol listesi
//   results → puan + "yapay zeka sitenizi okuyabiliyor mu" + ilk 3 iş
//   keep    → arka planda çalışacaklar (anahtarlar) → pano
// 1.0'da sonuç sihirbazda görünmüyor, kullanıcı boş panoya düşüyordu
// (docs/geoseo-1.1-plan.md §1). Değer İLK DAKİKADA burada gösterilir.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.

/** @var ?string $komsu @var array $ayar */
$snapshot = GEOSEO_Audit::snapshot();
$adim     = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'check'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt gezinme, yan etki yok.
if ( ! in_array( $adim, array( 'check', 'results', 'keep' ), true ) || ( 'results' === $adim && empty( $snapshot ) ) ) {
	$adim = 'check';
}
$adres = function ( $durak ) {
	return admin_url( 'admin.php?page=geoseo-wizard&step=' . $durak );
};
?>
<div class="wrap geoseo">
<div class="gs-onboard">
	<div class="gs-onboard-marka"><?php geoseo_ui_brand(); ?></div>

	<?php if ( 'check' === $adim ) : ?>
		<section class="gs-hero">
			<p class="gs-eyebrow"><?php echo esc_html( geoseo_t( 'wiz2.eyebrow' ) ); ?></p>
			<h1><?php geoseo_ui_vurgu( geoseo_t( 'wiz2.title' ), geoseo_t( 'wiz2.titleMark' ) ); ?></h1>
			<p class="gs-lead"><?php echo esc_html( geoseo_t( 'wiz2.lead' ) ); ?></p>
			<button type="button" class="gs-btn birincil dev" data-gs-audit data-gs-next="<?php echo esc_url( $adres( 'results' ) ); ?>">
				<?php echo esc_html( geoseo_t( 'wiz2.cta' ) ); ?>
			</button>
			<p class="gs-note uyari" data-gs-audit-hata role="alert" hidden></p>
			<ul class="gs-checklist" data-gs-checklist hidden>
				<?php
				// Toplam, GEOSEO_Audit::tick() ile AYNI formül: liste ilk anda da gerçek sayıyı gösterir.
				$icerik_toplam = (int) wp_count_posts( 'post' )->publish + (int) wp_count_posts( 'page' )->publish;
				?>
				<li data-gs-row="content"><span class="cip" aria-hidden="true"></span><span class="metin" data-gs-row-text><?php echo esc_html( geoseo_t( 'wiz2.runContent', array( 'done' => number_format_i18n( 0 ), 'total' => number_format_i18n( $icerik_toplam ) ) ) ); ?></span></li>
				<li data-gs-row="access"><span class="cip" aria-hidden="true"></span><span><?php echo esc_html( geoseo_t( 'wiz2.runAccess' ) ); ?></span></li>
				<li data-gs-row="render"><span class="cip" aria-hidden="true"></span><span><?php echo esc_html( geoseo_t( 'wiz2.runRender' ) ); ?></span></li>
			</ul>
			<?php if ( $komsu ) : ?>
				<p class="gs-privacy"><?php echo esc_html( geoseo_t( 'wiz.coexist', array( 'plugin' => $komsu ) ) ); ?></p>
			<?php endif; ?>
		</section>

	<?php elseif ( 'results' === $adim ) : ?>
		<div class="gs-result-head">
			<h1><?php geoseo_ui_vurgu( geoseo_t( 'wiz2.resultTitle' ), geoseo_t( 'wiz2.resultTitleMark' ) ); ?></h1>
			<p class="gs-sub"><?php echo esc_html( geoseo_t( 'wiz2.resultLead' ) ); ?></p>
		</div>
		<div class="gs-grid bir-iki gs-row">
			<section class="gs-card">
				<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'score.title' ) ); ?></h2></div>
				<div class="gs-card-body gs-score">
					<?php geoseo_ui_ring( $snapshot['overall'], $snapshot['grade'] ); ?>
					<?php if ( ! empty( $snapshot['categories'] ) ) { geoseo_ui_category_bars( $snapshot['categories'] ); } ?>
				</div>
			</section>
			<?php geoseo_ui_access_card( $snapshot ); ?>
		</div>
		<?php geoseo_ui_actions_card( $snapshot, 3 ); ?>
		<div class="gs-onboard-foot">
			<a class="gs-btn birincil" href="<?php echo esc_url( $adres( 'keep' ) ); ?>"><?php echo esc_html( geoseo_t( 'wiz2.continue' ) ); ?> →</a>
		</div>

	<?php else : ?>
		<form class="gs-card" data-gs-settings>
			<div class="gs-card-head">
				<div>
					<h2><?php echo esc_html( geoseo_t( 'wiz2.keepTitle' ) ); ?></h2>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'wiz2.keepLead' ) ); ?></p>
				</div>
			</div>
			<div class="gs-card-body">
				<ul class="gs-toggles">
					<?php
					$secenekler = array(
						array( 'bot_log', 'set.botLog', 'set.botLogSub', true ),
						array( 'referral_track', 'dash.referralTitle', 'dash.referralSub', true ),
						array( 'indexnow', 'set.indexnow', 'set.indexnowSub', false ),
						array( 'schema', 'set.schema', $komsu ? 'set.schemaConflict' : 'set.schemaSub', false ),
						array( 'alert_email', 'set.alertEmail', 'set.alertEmailSub', true ),
						array( 'digest', 'set.digest', 'set.digestSub', true ),
					);
					/* Mail anahtarları ayar şemasında varsayılan KAPALI (güncelleme alan
					   kurulum habersiz mail almasın). Kurulum ekranında ise ilk kez açık
					   gösterilir: kullanıcı görür, kapatabilir, "Panoyu aç" seçimi kaydeder. */
					$ilk_kurulum = empty( $ayar['wizard_done'] );
					$alici       = GEOSEO_Mailer::recipient();
					foreach ( $secenekler as $s ) :
						?>
						<li>
							<div class="metin">
								<strong>
									<?php echo esc_html( geoseo_t( $s[1] ) ); ?>
									<?php if ( $s[3] ) : ?>
										<span class="gs-badge indigo"><?php echo esc_html( geoseo_t( 'wiz2.recommended' ) ); ?></span>
									<?php endif; ?>
								</strong>
								<span class="gs-sub"><?php echo esc_html( geoseo_t( $s[2], array( 'plugin' => (string) $komsu, 'email' => $alici ) ) ); ?></span>
							</div>
							<label class="gs-switch">
								<input type="checkbox" name="<?php echo esc_attr( $s[0] ); ?>" <?php checked( ! empty( $ayar[ $s[0] ] ) || ( $ilk_kurulum && in_array( $s[0], array( 'alert_email', 'digest' ), true ) ) ); ?>>
								<span class="iz"></span>
								<span class="screen-reader-text"><?php echo esc_html( geoseo_t( $s[1] ) ); ?></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
				<span data-gs-notice role="status" style="display:none" class="gs-badge ok"></span>
			</div>
		</form>
		<div class="gs-onboard-foot">
			<a class="gs-btn golge" href="<?php echo esc_url( $adres( 'results' ) ); ?>"><?php echo esc_html( geoseo_t( 'common.back' ) ); ?></a>
			<button type="button" class="gs-btn birincil" data-gs-finish data-gs-href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo' ) ); ?>">
				<?php echo esc_html( geoseo_t( 'wiz2.finish' ) ); ?> →
			</button>
		</div>
	<?php endif; ?>
</div>
</div>
