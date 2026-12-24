<?php
/**
 * GEOSEO — AI Görünürlük (KANIT sayfası).
 *
 * Pazardaki her araç bir TAHMİN satar: görünürlük skoru, alıntılanma tahmini,
 * örnek soru sonuçları. Bu sayfa KANIT gösterir ve hepsi kendi sunucumuzdan
 * ölçülür: botun ne istediği, sunucunun ne döndürdüğü, botun ne okuyabildiği,
 * kimin geldiği. Ölçülemeyen hiçbir şey burada sayı olarak görünmez.
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var array $snapshot @var array $ilk @var array $susan @var array $karsilastirma @var array $ugramamis @var array $dogrulama */

$erisim = GEOSEO_Watch::latest_access( $snapshot ); // denetim ya da günlük bekçi, hangisi yeniyse
$render = isset( $snapshot['render'] ) ? $snapshot['render'] : array();
$israf  = isset( $snapshot['waste'] ) ? $snapshot['waste'] : array();

$rozet = array( 'ok' => 'ok', 'engelli' => 'fail', 'kisitli' => 'warn', 'farkli' => 'warn', 'kenar' => 'warn' );
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo-visibility' ); ?>
	<h1><?php echo esc_html( geoseo_t( 'geo.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.sub' ) ); ?></p>

	<?php if ( empty( $snapshot ) ) : ?>
		<div class="gs-card"><div class="gs-card-body">
			<p><?php echo esc_html( geoseo_t( 'audit.never' ) ); ?></p>
			<p><button type="button" class="gs-btn birincil" data-gs-audit data-gs-reload="1"><?php echo esc_html( geoseo_t( 'wiz.startScan' ) ); ?></button></p>
			<p class="gs-live" data-gs-live style="display:none"><span class="cip kos" aria-hidden="true"></span><span data-gs-audit-status class="gs-sub"></span></p>
		</div></div>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<!-- 1) ERİŞİM TEŞHİSİ — sayfanın en değerli kartı -->
	<div class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.accessTitle' ) ); ?></h2></div>
		<div class="gs-card-body">
			<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.accessSub' ) ); ?></p>

			<?php if ( isset( $erisim['status'] ) && 'baseline_failed' === $erisim['status'] ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'access.notTested', array( 'code' => (int) $erisim['baseline'] ) ) ); ?></p>
			<?php elseif ( isset( $erisim['status'] ) && 'unreachable' === $erisim['status'] ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'access.notTestedNet' ) ); ?></p>
			<?php elseif ( ! isset( $erisim['status'] ) || 'ok' !== $erisim['status'] ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'common.notChecked' ) ); ?></p>
			<?php else : ?>
				<?php foreach ( $erisim['agents'] as $token => $a ) : ?>
					<div class="gs-matrix-row">
						<span><?php echo esc_html( $a['name'] ); ?>
							<?php if ( ! empty( $a['status'] ) ) : // 0 = cevap gelmedi; "HTTP 0" diye bir kod yoktur. ?>
								<span class="gs-sub"><?php echo esc_html( 'HTTP ' . $a['status'] ); ?></span>
							<?php endif; ?></span>
						<span class="gs-badge <?php echo esc_attr( isset( $rozet[ $a['verdict'] ] ) ? $rozet[ $a['verdict'] ] : 'info' ); ?>">
							<?php echo esc_html( geoseo_t( 'geo.verdict.' . $a['verdict'], array( 'edge' => isset( $a['edge'] ) ? (string) $a['edge'] : '' ) ) ); ?>
						</span>
					</div>
				<?php endforeach; ?>

				<?php foreach ( $erisim['engelli'] as $token ) : ?>
					<?php $ajan = GEOSEO_Bot_Matrix::get( $token ); ?>
					<p class="gs-note uyari">
						<?php echo esc_html( geoseo_t( 'geo.blockedWarn', array( 'bot' => $ajan ? $ajan['name'] : $token ) ) ); ?>
					</p>
				<?php endforeach; ?>
				<?php
				// SUÇLU ADLANDIRMA: engel varsa ve bilinen bir güvenlik eklentisi
				// etkinse muhtemel kaynağı adıyla söyle (çözülebilir sorun bırak).
				$suclu = ! empty( $erisim['engelli'] ) ? GEOSEO_Conflict_Detector::security_plugin() : null;
				if ( $suclu ) :
				?>
					<p class="gs-note"><?php echo esc_html( geoseo_t( 'geo.blockedCulprit', array( 'eklenti' => $suclu ) ) ); ?></p>
				<?php endif; ?>
			<?php endif; ?>

			<?php
			// Panodaki erişim kartıyla AYNI not: CDN izi varsa adıyla, yoksa "iz görmedik".
			// (1.0'daki "istek kenar katmanına hiç ulaşmaz" cümlesi her sitede doğru değildi.)
			if ( isset( $erisim['status'] ) && 'ok' === $erisim['status'] ) :
				?>
				<p class="gs-note durust">
					<?php
					echo esc_html(
						! empty( $erisim['edge'] )
							? geoseo_t( 'access.edgeNoteCdn', array( 'edge' => (string) $erisim['edge'] ) )
							: geoseo_t( 'access.edgeNote' )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<!-- 1b) SAHTE BOTLAR: aşağıdaki israf, süre ve karşılaştırma sayıları bunları içermez -->
	<div class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'verify.geoTitle' ) ); ?></h2></div>
		<div class="gs-card-body">
			<p class="gs-sub"><?php echo esc_html( geoseo_t( 'verify.geoSub' ) ); ?></p>
			<div class="gs-grid uc">
				<?php foreach ( array( 'sahte' => 'verify.fake', 'gercek' => 'verify.real', 'belirsiz' => 'verify.unknown' ) as $h => $ad ) : ?>
					<div class="gs-stat">
						<span class="gs-label"><?php echo esc_html( geoseo_t( $ad ) ); ?></span>
						<span class="gs-value"><?php echo esc_html( number_format_i18n( $dogrulama[ $h ] ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="gs-footnote">
				<?php echo esc_html( $dogrulama['tam'] ? geoseo_t( 'crawl.last30' ) . '.' : geoseo_t( 'verify.since', array( 'date' => geoseo_tarih( $dogrulama['bas'], false ) ) ) ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-crawlers#gs-verify' ) ); ?>"><?php echo esc_html( geoseo_t( 'verify.geoLink' ) ); ?></a>
			</p>
		</div>
	</div>

	<div class="gs-grid iki">
		<!-- 2) HAM HTML GÖRÜNÜRLÜĞÜ -->
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.renderTitle' ) ); ?></h2>
				<?php if ( isset( $render['ortalama'] ) && null !== $render['ortalama'] ) : ?>
					<span class="gs-badge <?php echo esc_attr( $render['ortalama'] >= 90 ? 'ok' : ( $render['ortalama'] >= 70 ? 'warn' : 'fail' ) ); ?>">
						<?php echo esc_html( $render['ortalama'] . '%' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.renderSub' ) ); ?></p>
				<?php if ( isset( $render['status'] ) && 'blocked' === $render['status'] ) : ?>
					<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'geo.renderBlocked' ) ); ?></p>
				<?php elseif ( ! empty( $render['sayfalar'] ) ) : ?>
					<table class="widefat striped gs-tablo-iki">
						<tbody>
						<?php foreach ( $render['sayfalar'] as $s ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( (string) get_edit_post_link( $s['id'] ) ); ?>"><?php echo esc_html( $s['title'] ); ?></a></td>
								<td class="sayi">
									<span class="gs-badge <?php echo esc_attr( $s['pct'] >= 90 ? 'ok' : ( $s['pct'] >= 70 ? 'warn' : 'fail' ) ); ?>">
										<?php echo esc_html( $s['pct'] . '%' ); ?></span>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'common.notChecked' ) ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<!-- 3) TARAMA İSRAFI -->
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.wasteTitle' ) ); ?></h2>
				<?php if ( isset( $israf['oran'] ) && null !== $israf['oran'] ) : ?>
					<span class="gs-badge <?php echo esc_attr( $israf['oran'] <= 10 ? 'ok' : ( $israf['oran'] <= 25 ? 'warn' : 'fail' ) ); ?>">
						<?php echo esc_html( $israf['oran'] . '%' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.wasteSub' ) ); ?></p>
				<?php if ( isset( $israf['oran'] ) && null !== $israf['oran'] ) : ?>
					<div class="gs-stat">
						<span class="gs-label"><?php echo esc_html( geoseo_t( 'geo.wasteRate' ) ); ?></span>
						<span class="gs-value"><?php
							echo esc_html( number_format_i18n( (int) $israf['bos'] ) . ' / ' . number_format_i18n( (int) $israf['toplam'] ) );
						?></span>
					</div>
				<?php else : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.botEmpty' ) ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="gs-grid iki">
		<!-- 4) İLK TARAMA SÜRESİ -->
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.firstCrawl' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.firstCrawlSub' ) ); ?></p>
				<?php if ( null !== $ilk['orta'] ) : ?>
					<div class="gs-stat">
						<span class="gs-label"><?php echo esc_html( geoseo_t( 'geo.firstCrawl' ) ); ?></span>
						<span class="gs-value"><?php echo esc_html( geoseo_t( 'geo.hours', array( 'n' => number_format_i18n( (float) $ilk['orta'], 0 ) ) ) ); ?></span>
					</div>
				<?php else : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.botEmpty' ) ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $ugramamis ) ) : ?>
					<h3><?php echo esc_html( geoseo_t( 'geo.neverCrawled' ) ); ?></h3>
					<ul class="gs-events">
						<?php foreach ( $ugramamis as $u ) : ?>
							<li><a href="<?php echo esc_url( (string) get_edit_post_link( (int) $u['ID'] ) ); ?>"><?php echo esc_html( $u['post_title'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<!-- 5) SUSAN AJANLAR + AI/ARAMA KARŞILAŞTIRMASI -->
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.silentTitle' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'geo.silentSub' ) ); ?></p>
				<?php if ( $susan ) : ?>
					<?php foreach ( $susan as $s ) : ?>
						<?php $ajan = GEOSEO_Bot_Matrix::get( $s['bot'] ); ?>
						<div class="gs-matrix-row">
							<span><?php echo esc_html( $ajan ? $ajan['name'] : $s['bot'] ); ?></span>
							<span class="gs-sub"><?php
								echo esc_html( geoseo_t( 'dash.tableLastSeen' ) . ': ' . geoseo_tarih( strtotime( $s['son'] . ' UTC' ), false ) );
							?></span>
						</div>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'audit.clean' ) ); ?></p>
				<?php endif; ?>

				<h3><?php echo esc_html( geoseo_t( 'geo.aiVsSearch' ) ); ?></h3>
				<div class="gs-grid iki">
					<div class="gs-stat">
						<span class="gs-label"><?php echo esc_html( geoseo_t( 'botcat.ai-arama' ) ); ?></span>
						<span class="gs-value"><?php echo esc_html( number_format_i18n( (int) $karsilastirma['ai'] ) ); ?></span>
					</div>
					<div class="gs-stat">
						<span class="gs-label"><?php echo esc_html( geoseo_t( 'botcat.arama' ) ); ?></span>
						<span class="gs-value"><?php echo esc_html( number_format_i18n( (int) $karsilastirma['arama'] ) ); ?></span>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- 6) İÇERİK YAPISI — gözlemsel kanıt, dürüst etiketle -->
	<div class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'audit.findings' ) ); ?></h2></div>
		<div class="gs-card-body">
			<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'geo.evidenceNote' ) ); ?></p>
			<?php
			$meta = include GEOSEO_DIR . 'generated/check-meta.php';
			$dil  = GEOSEO_I18n::lang();
			$geo_anahtarlar = array( 'ai.chunkLength', 'ai.evidenceDensity', 'ai.answerFirst' );
			$bulundu = false;
			foreach ( $geo_anahtarlar as $anahtar ) :
				if ( empty( $snapshot['findings'][ $anahtar ] ) ) {
					continue;
				}
				$bulundu = true;
				$b       = $snapshot['findings'][ $anahtar ];
				?>
				<div class="gs-finding">
					<span class="gs-badge warn"><?php echo esc_html( geoseo_t( 'status.warn' ) ); ?></span>
					<div style="min-width:0">
						<strong><?php echo esc_html( isset( $meta['checks'][ $anahtar ]['label'][ $dil ] ) ? $meta['checks'][ $anahtar ]['label'][ $dil ] : $anahtar ); ?></strong>
						· <?php echo esc_html( geoseo_t( 'audit.affectedCount', array( 'n' => number_format_i18n( (int) $b['count'] ) ) ) ); ?>
						<?php if ( ! empty( $meta['checks'][ $anahtar ]['why'][ $dil ] ) ) : ?>
							<p class="gs-why"><?php echo esc_html( geoseo_t( 'common.why' ) . ': ' . $meta['checks'][ $anahtar ]['why'][ $dil ] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $b['ids'] ) ) : ?>
							<p class="gs-why">
								<?php foreach ( array_slice( $b['ids'], 0, 6 ) as $id ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ? get_the_title( $id ) : ( '#' . $id ) ); ?></a><?php echo ' '; ?>
								<?php endforeach; ?>
							</p>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<?php if ( ! $bulundu ) : ?>
				<p><?php echo esc_html( geoseo_t( 'audit.clean' ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<!-- 7) YÖNTEM — müşteriye gösterilebilir açıklama. Piyasadaki hiçbir araç
	     kendi yöntemini yazmıyor; en sık dile getirilen şikayet de bu. -->
	<div class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'geo.methodTitle' ) ); ?></h2></div>
		<div class="gs-card-body">
			<p><?php echo esc_html( geoseo_t( 'geo.methodBody' ) ); ?></p>
			<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'geo.methodLimits' ) ); ?></p>
		</div>
	</div>
</div>
