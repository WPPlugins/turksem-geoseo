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
				<p id="gs-verify-lists"><label><input type="checkbox" name="verify_lists" <?php checked( $ayar['verify_lists'] ); ?>>
					<?php echo esc_html( geoseo_t( 'set.verifyLists' ) ); ?></label><br>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( 'set.verifyListsSub' ) ); ?></span></p>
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
	$dogrudan   = $ai_bagli && 'wordpress' !== $saglayici;
	$liste      = GEOSEO_AI_Client::models();
	$secili     = (string) $ayar['ai_model'];
	// Rozet anahtarın KAYITLI olduğunu değil çalıştığını söylemeli: liste ucu hata
	// verdiyse basılmaz. Özel uçta liste ucu hiç olmayabilir; orada yalnız ret sayılır.
	$rozet_var  = $ai_bagli && ! ( $dogrudan && $liste && '' !== $liste['err']
		&& ( 'custom' !== $saglayici || preg_match( '~^HTTP 40[13]\b~', $liste['err'] ) ) );
	?>
	<form data-gs-ai-connect="<?php echo esc_attr( $saglayici ); ?>" id="gs-ai">
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'aiset.title' ) ); ?></h2>
				<?php if ( $rozet_var ) : ?><span class="gs-badge ok"><?php echo esc_html( geoseo_t( 'bridge.connected' ) ); ?></span><?php endif; ?>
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
				<?php if ( isset( $saglayicilar['wordpress'] ) ) : ?>
				<div data-gs-ai-alan="wordpress">
					<p class="gs-note"><?php echo esc_html( geoseo_t( 'aiset.wpNote' ) ); ?></p>
					<?php if ( ! GEOSEO_AI_Client::wp_hazir() ) : ?>
						<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'aiset.wpMissing' ) ); ?></p>
					<?php endif; ?>
					<p><a class="gs-btn golge" href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php echo esc_html( geoseo_t( 'aiset.wpLink' ) ); ?></a></p>
				</div>
				<?php endif; ?>
				<p data-gs-ai-alan="custom"><label><?php echo esc_html( geoseo_t( 'aiset.endpoint' ) ); ?>
					<input type="url" name="ai_endpoint" value="<?php echo esc_attr( (string) $ayar['ai_endpoint'] ); ?>" placeholder="http://localhost:11434/v1" class="gs-genis"></label></p>
				<p data-gs-ai-alan="openai anthropic gemini custom"><label><?php echo esc_html( geoseo_t( 'aiset.key' ) ); ?>
					<input type="password" name="ai_key" value="" autocomplete="new-password" class="gs-genis"></label>
					<?php if ( '' !== (string) $ayar['ai_key'] ) : ?>
						<span class="gs-sub" data-gs-ai-alan="<?php echo esc_attr( $saglayici ); ?>"><?php echo esc_html( geoseo_t( 'aiset.keySaved' ) ); ?></span>
					<?php endif; ?></p>
				<p class="gs-sub" data-gs-ai-yeni><?php echo esc_html( geoseo_t( 'aiset.modelAfterSave' ) ); ?></p>
				<?php if ( $dogrudan ) : ?>
				<div data-gs-ai-alan="<?php echo esc_attr( $saglayici ); ?>">
					<p><label><?php echo esc_html( geoseo_t( 'aiset.model' ) ); ?>
					<?php if ( $liste && $liste['models'] ) : ?>
						<?php
						$oneri    = $saglayicilar[ $saglayici ]['model'];
						$bitisler = wp_list_pluck( $liste['models'], 'ends', 'id' );
						$gecerli  = GEOSEO_AI_Client::model();
						?>
						<select name="ai_model">
							<?php if ( '' !== $oneri && isset( $bitisler[ $oneri ] ) ) : ?>
								<option value="" <?php selected( '', $secili ); ?>><?php echo esc_html( geoseo_t( 'aiset.modelSuggested', array( 'model' => $oneri ) ) ); ?></option>
							<?php elseif ( '' === $secili ) : ?>
								<option value="" selected><?php echo esc_html( geoseo_t( 'aiset.modelPick' ) ); ?></option>
							<?php endif; ?>
							<?php if ( '' !== $secili && ! isset( $bitisler[ $secili ] ) ) : ?>
								<option value="<?php echo esc_attr( $secili ); ?>" selected><?php echo esc_html( geoseo_t( 'aiset.modelUnlisted', array( 'model' => $secili ) ) ); ?></option>
							<?php endif; ?>
							<?php foreach ( $bitisler as $kod => $bitis ) : ?>
								<option value="<?php echo esc_attr( (string) $kod ); ?>" <?php selected( (string) $kod, $secili ); ?>>
									<?php echo esc_html( $bitis ? geoseo_t( 'aiset.modelEnds', array( 'model' => $kod, 'tarih' => geoseo_tarih( $bitis, false ) ) ) : $kod ); ?>
								</option>
							<?php endforeach; ?>
						</select></label></p>
						<?php if ( '' !== $secili && ! isset( $bitisler[ $secili ] ) ) : ?>
							<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'aiset.modelGoneNote', array( 'model' => $secili ) ) ); ?></p>
						<?php elseif ( '' !== $gecerli && ! empty( $bitisler[ $gecerli ] ) ) : ?>
							<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'aiset.modelEndsNote', array( 'tarih' => geoseo_tarih( $bitisler[ $gecerli ], false ) ) ) ); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<input type="text" name="ai_model" value="<?php echo esc_attr( $secili ); ?>" placeholder="<?php echo esc_attr( $saglayicilar[ $saglayici ]['model'] ); ?>"></label>
						<span class="gs-sub"><?php echo esc_html( geoseo_t( 'aiset.modelType' ) ); ?></span></p>
					<?php endif; ?>
					<?php if ( $liste && '' !== $liste['err'] ) : ?>
						<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'aiset.modelErr', array( 'hata' => $liste['err'] ) ) ); ?></p>
					<?php endif; ?>
					<p><button type="submit" class="gs-btn golge" data-gs-ai-yenile><?php echo esc_html( $liste && $liste['models'] ? geoseo_t( 'aiset.modelRefresh' ) : geoseo_t( 'aiset.modelLoad' ) ); ?></button>
					<?php if ( $liste && $liste['models'] ) : ?>
						<span class="gs-sub"><?php echo esc_html( geoseo_t( 'aiset.modelListed', array( 'tarih' => geoseo_tarih( $liste['time'] ) ) ) ); ?></span>
					<?php endif; ?></p>
				</div>
				<?php endif; ?>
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
