<?php
// GEOSEO kurulum sihirbazı — 4 adım (sitedeki setup-wizard telemetri deseni:
// adım rayı + canlı satırlar; kullanıcı asla donmuş ekran görmez). Adımların
// içeriği ÖLÇ → DENETLE → DÜZELT → KANITLA döngüsünü tanıtır; hiçbir düzeltme
// kendiliğinden açılmaz, hepsini kullanıcı onaylar.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var ?string $komsu @var array $ayar */
?>
<div class="wrap geoseo">
	<div class="gs-wizard" data-gs-wizard>
		<h1><?php echo esc_html( geoseo_t( 'wiz.title' ) ); ?></h1>
		<div class="gs-ray"><span></span><span></span><span></span><span></span></div>

		<!-- Adım 1: Tanışma ve ilk tarama -->
		<div class="gs-step acik">
			<div class="gs-card"><div class="gs-card-body">
				<?php geoseo_illus( 'wizard', true ); ?>
				<h2><?php echo esc_html( geoseo_t( 'wiz.step1' ) ); ?></h2>
				<?php if ( $komsu ) : ?>
					<p class="gs-note"><?php echo esc_html( geoseo_t( 'wiz.coexist', array( 'plugin' => $komsu ) ) ); ?></p>
				<?php else : ?>
					<p class="gs-note"><?php echo esc_html( geoseo_t( 'wiz.noSeoPlugin' ) ); ?></p>
				<?php endif; ?>
				<p>
					<button type="button" class="gs-btn birincil" data-gs-audit><?php echo esc_html( geoseo_t( 'wiz.startScan' ) ); ?></button>
				</p>
				<p class="gs-live" data-gs-live style="display:none"><span class="cip kos" aria-hidden="true"></span><span data-gs-audit-status class="gs-sub"></span></p>
			</div></div>
			<p><button type="button" class="gs-btn golge" data-gs-step="next"><?php echo esc_html( geoseo_t( 'common.next' ) ); ?></button></p>
		</div>

		<!-- Adım 2: Ölçümü aç -->
		<div class="gs-step">
			<div class="gs-card"><div class="gs-card-body">
				<h2><?php echo esc_html( geoseo_t( 'wiz.step2' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'wiz.measureIntro' ) ); ?></p>
				<form data-gs-settings>
					<p><label><input type="checkbox" name="bot_log" <?php checked( $ayar['bot_log'] ); ?>>
						<?php echo esc_html( geoseo_t( 'set.botLog' ) ); ?></label></p>
					<p><label><input type="checkbox" name="referral_track" <?php checked( $ayar['referral_track'] ); ?>>
						<?php echo esc_html( geoseo_t( 'dash.referralTitle' ) ); ?></label></p>
					<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'set.botLogSub' ) ); ?></p>
					<p><button type="submit" class="gs-btn golge"><?php echo esc_html( geoseo_t( 'common.save' ) ); ?></button>
					<span data-gs-notice style="display:none" class="gs-badge ok"></span></p>
				</form>
			</div></div>
			<p>
				<button type="button" class="gs-btn golge" data-gs-step="prev"><?php echo esc_html( geoseo_t( 'common.back' ) ); ?></button>
				<button type="button" class="gs-btn birincil" data-gs-step="next"><?php echo esc_html( geoseo_t( 'common.next' ) ); ?></button>
			</p>
		</div>

		<!-- Adım 3: Düzeltmeleri kur -->
		<div class="gs-step">
			<div class="gs-card"><div class="gs-card-body">
				<h2><?php echo esc_html( geoseo_t( 'wiz.step3' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'wiz.fixIntro' ) ); ?></p>
				<form data-gs-settings>
					<p><label><input type="checkbox" name="indexnow" <?php checked( $ayar['indexnow'] ); ?>>
						<?php echo esc_html( geoseo_t( 'set.indexnow' ) ); ?></label>
						<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.indexnowSub' ) ); ?></span></p>
					<p><label><input type="checkbox" name="schema" <?php checked( $ayar['schema'] ); ?>>
						<?php echo esc_html( geoseo_t( 'set.schema' ) ); ?></label>
						<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.schemaSub' ) ); ?></span></p>
					<p><button type="submit" class="gs-btn golge"><?php echo esc_html( geoseo_t( 'common.save' ) ); ?></button>
					<span data-gs-notice style="display:none" class="gs-badge ok"></span></p>
				</form>
				<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'llms.honest' ) ); ?></p>
				<p><a class="gs-btn golge" href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-llms' ) ); ?>">
					<?php echo esc_html( geoseo_t( 'menu.llms' ) . ' →' ); ?></a>
				<a class="gs-btn golge" href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-ai-access' ) ); ?>">
					<?php echo esc_html( geoseo_t( 'menu.aiAccess' ) . ' →' ); ?></a></p>
			</div></div>
			<p>
				<button type="button" class="gs-btn golge" data-gs-step="prev"><?php echo esc_html( geoseo_t( 'common.back' ) ); ?></button>
				<button type="button" class="gs-btn birincil" data-gs-step="next"><?php echo esc_html( geoseo_t( 'common.next' ) ); ?></button>
			</p>
		</div>

		<!-- Adım 4: Kanıtla ve bağlan -->
		<div class="gs-step">
			<div class="gs-card"><div class="gs-card-body">
				<h2><?php echo esc_html( geoseo_t( 'wiz.step4' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'wiz.proveIntro' ) ); ?></p>
				<h3><?php echo esc_html( geoseo_t( 'bridge.title' ) ); ?></h3>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'bridge.sub' ) ); ?></p>
				<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'bridge.privacy' ) ); ?></p>
				<p><a class="gs-btn golge"
					href="<?php echo esc_url( 'https://www.turksem.com/dash?kaynak=geoseo&site=' . rawurlencode( home_url( '/' ) ) ); ?>"
					target="_blank" rel="noopener noreferrer"><?php echo esc_html( geoseo_t( 'bridge.connect' ) ); ?></a></p>
			</div></div>
			<p>
				<button type="button" class="gs-btn golge" data-gs-step="prev"><?php echo esc_html( geoseo_t( 'common.back' ) ); ?></button>
				<button type="button" class="gs-btn birincil" data-gs-step="finish"
					data-gs-href="<?php echo esc_attr( admin_url( 'admin.php?page=geoseo' ) ); ?>">
					<?php echo esc_html( geoseo_t( 'common.finish' ) ); ?></button>
			</p>
		</div>
	</div>
</div>
