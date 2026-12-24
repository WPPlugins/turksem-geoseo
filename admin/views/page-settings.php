<?php
// GEOSEO Ayarlar — ölçüm, etki ve köprü anahtarları + kaldırma politikası.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var array $ayar @var ?string $komsu */
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo-settings' ); ?>
	<h1><?php echo esc_html( geoseo_t( 'set.title' ) ); ?></h1>

	<form data-gs-settings>
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'set.botLog' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'set.botLogSub' ) ); ?></p>
				<p><label><input type="checkbox" name="bot_log" <?php checked( $ayar['bot_log'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.botLog' ) ); ?></label></p>
				<p><label><input type="checkbox" name="referral_track" <?php checked( $ayar['referral_track'] ); ?>>
					<?php echo esc_html( geoseo_t( 'dash.referralTitle' ) ); ?></label></p>
				<p><label><?php echo esc_html( geoseo_t( 'set.retention' ) ); ?>
					<select name="retention_days">
						<?php foreach ( array( 30, 60, 90 ) as $g ) : ?>
							<option value="<?php echo esc_attr( (string) $g ); ?>" <?php selected( $g, (int) $ayar['retention_days'] ); ?>>
								<?php echo esc_html( geoseo_t( 'set.retentionDays', array( 'n' => $g ) ) ); ?>
							</option>
						<?php endforeach; ?>
					</select></label></p>
				<p><label><?php echo esc_html( geoseo_t( 'set.sampling' ) ); ?>
					<select name="sampling">
						<?php foreach ( array( 1, 5, 10 ) as $n ) : ?>
							<option value="<?php echo esc_attr( (string) $n ); ?>" <?php selected( $n, (int) $ayar['sampling'] ); ?>>1/<?php echo esc_html( (string) $n ); ?></option>
						<?php endforeach; ?>
					</select></label>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.samplingSub' ) ); ?></span></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'set.indexnow' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'set.indexnowSub' ) ); ?></p>
				<p><label><input type="checkbox" name="indexnow" <?php checked( $ayar['indexnow'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.indexnow' ) ); ?></label></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'set.schema' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'set.schemaSub' ) ); ?></p>
				<?php if ( $komsu ) : ?>
					<p class="gs-note"><?php echo esc_html( geoseo_t( 'set.schemaConflict', array( 'plugin' => $komsu ) ) ); ?></p>
				<?php endif; ?>
				<p><label><input type="checkbox" name="schema" <?php checked( $ayar['schema'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.schema' ) ); ?></label></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'bridge.title' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'bridge.sub' ) ); ?></p>
				<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'bridge.privacy' ) ); ?></p>
				<?php
				/* 1.0 burada bir "Bağlı" durumu gösteriyordu ama onu açan hiçbir
				   kod yoktu ve panel adresteki site parametresini kullanmıyordu:
				   var olmayan bir bağlantının vaadiydi. Kart artık yalnız davettir;
				   sitenin adresi linke eklenmez (gizlilik cümlesi bunu söyler). */
				?>
				<p><a class="gs-btn birincil"
					href="<?php echo esc_url( 'https://www.turksem.com/dash?kaynak=geoseo' ); ?>"
					target="_blank" rel="noopener noreferrer"><?php echo esc_html( geoseo_t( 'bridge.connect' ) ); ?></a></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'set.emailTitle' ) ); ?></h2></div>
			<div class="gs-card-body">
				<?php $alici = GEOSEO_Mailer::recipient(); ?>
				<p><label><input type="checkbox" name="alert_email" <?php checked( $ayar['alert_email'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.alertEmail' ) ); ?></label><br>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.alertEmailSub', array( 'email' => $alici ) ) ); ?></span></p>
				<p><label><input type="checkbox" name="digest" <?php checked( $ayar['digest'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.digest' ) ); ?></label><br>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.digestSub', array( 'email' => $alici ) ) ); ?></span></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'set.uninstall' ) ); ?></h2></div><!-- kaldirma-karti-basi -->
			<div class="gs-card-body">
				<p><label><input type="radio" name="keep_data" value="1" <?php checked( $ayar['keep_data'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.uninstallKeep' ) ); ?></label></p>
				<p><label><input type="radio" name="keep_data" value="0" <?php checked( ! $ayar['keep_data'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.uninstallDelete' ) ); ?></label></p>
			</div>
		</div>

		<p><button type="submit" class="gs-btn birincil"><?php echo esc_html( geoseo_t( 'common.save' ) ); ?></button>
		<span data-gs-notice style="display:none" class="gs-badge ok"></span></p>
	</form>

	<!-- Yapay zeka bağlantısı AYRI FORM: anahtar genel ayar akışından geçmez,
	     kendi ucuna gider ve arayüze asla geri yazılmaz. -->
	<?php
	$ai_bagli   = GEOSEO_AI_Client::connected();
	$kullanim   = GEOSEO_AI_Client::usage();
	$saglayici  = (string) $ayar['ai_provider'];
	$saglayicilar = GEOSEO_AI_Client::providers();
	?>
	<form data-gs-ai-connect>
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'aiset.title' ) ); ?></h2>
				<?php if ( $ai_bagli ) : ?><span class="gs-badge ok"><?php echo esc_html( geoseo_t( 'bridge.connected' ) ); ?></span><?php endif; ?>
			</div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'aiset.sub' ) ); ?></p>
				<p><label><?php echo esc_html( geoseo_t( 'aiset.provider' ) ); ?>
					<select name="ai_provider">
						<option value="" <?php selected( '', $saglayici ); ?>><?php echo esc_html( geoseo_t( 'aiset.provider.none' ) ); ?></option>
						<?php foreach ( $saglayicilar as $kod => $s ) : ?>
							<option value="<?php echo esc_attr( $kod ); ?>" <?php selected( $kod, $saglayici ); ?>>
								<?php echo esc_html( 'custom' === $kod ? geoseo_t( 'aiset.provider.custom' ) : $s['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select></label></p>
				<p><label><?php echo esc_html( geoseo_t( 'aiset.key' ) ); ?>
					<input type="password" name="ai_key" value="" autocomplete="new-password" class="gs-genis"></label>
					<?php if ( '' !== (string) $ayar['ai_key'] ) : ?>
						<span class="gs-sub"><?php echo esc_html( geoseo_t( 'aiset.keySaved' ) ); ?></span>
					<?php endif; ?></p>
				<p><label><?php echo esc_html( geoseo_t( 'aiset.model' ) ); ?>
					<input type="text" name="ai_model" value="<?php echo esc_attr( (string) $ayar['ai_model'] ); ?>" placeholder="<?php echo esc_attr( isset( $saglayicilar[ $saglayici ]['model'] ) ? $saglayicilar[ $saglayici ]['model'] : '' ); ?>"></label></p>
				<p><label><?php echo esc_html( geoseo_t( 'aiset.endpoint' ) ); ?>
					<input type="url" name="ai_endpoint" value="<?php echo esc_attr( (string) $ayar['ai_endpoint'] ); ?>" placeholder="http://localhost:11434/v1" class="gs-genis"></label></p>
				<p><label><?php echo esc_html( geoseo_t( 'aiset.limit' ) ); ?>
					<input type="number" name="ai_monthly_limit" min="0" max="10000" value="<?php echo esc_attr( (string) $ayar['ai_monthly_limit'] ); ?>" class="gs-dar"></label>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( 'aiset.limitSub', array( 'n' => number_format_i18n( $kullanim['adet'] ) ) ) ); ?></span></p>
				<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'aiset.disclosure' ) ); ?></p>
				<p><button type="submit" class="gs-btn birincil"><?php echo esc_html( geoseo_t( 'common.save' ) ); ?></button>
				<span data-gs-notice role="status" style="display:none" class="gs-badge ok"></span></p>
			</div>
		</div>
	</form>
</div>
