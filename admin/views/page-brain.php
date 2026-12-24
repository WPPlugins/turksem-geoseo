<?php
/**
 * GEOSEO — İçerik Zekası sayfası.
 *
 * Kullanıcının bağladığı yapay zeka yazıları E-E-A-T gözüyle değerlendirir.
 * DÜRÜST NOT sayfanın tepesinde durur: bu yorumdur, ölçüm değil. Toplu koşu
 * yok; her değerlendirme kullanıcının tıkıyla başlar (anahtar onun, fatura
 * onun). Sonuçlar yazı değişmedikçe önbellekten gelir.
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var bool $bagli @var WP_Post[] $yazilar */
$rozet = array( 'pass' => 'ok', 'warn' => 'warn', 'fail' => 'fail' );
$dil_bicim = get_option( 'date_format' );
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo-brain' ); ?>
	<h1><?php echo esc_html( geoseo_t( 'brain.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'brain.sub' ) ); ?></p>
	<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'brain.honest' ) ); ?></p>

	<?php if ( ! $bagli ) : ?>
		<div class="gs-card"><div class="gs-card-body">
			<?php geoseo_illus( 'brain', true ); ?>
			<p style="text-align:center"><?php echo esc_html( geoseo_t( 'brain.connect' ) ); ?></p>
			<p><a class="gs-btn birincil" href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-settings' ) ); ?>">
				<?php echo esc_html( geoseo_t( 'menu.settings' ) ); ?></a></p>
		</div></div>
	</div>
	<?php return; ?>
	<?php endif; ?>

	<?php if ( ! $yazilar ) : ?>
		<div class="gs-card"><div class="gs-card-body"><p><?php echo esc_html( geoseo_t( 'brain.noPosts' ) ); ?></p></div></div>
	<?php endif; ?>

	<?php foreach ( $yazilar as $yazi ) : ?>
		<?php $kanaat = GEOSEO_Audit_Eeat::stored( $yazi->ID ); ?>
		<div class="gs-card" data-gs-brain="<?php echo esc_attr( (string) $yazi->ID ); ?>">
			<div class="gs-card-head">
				<h2><a href="<?php echo esc_url( (string) get_edit_post_link( $yazi->ID ) ); ?>"><?php echo esc_html( $yazi->post_title ); ?></a></h2>
				<span>
					<span data-gs-brain-durum class="gs-sub"></span>
					<!-- force yalnız kayıtlı kanaat VARSA 1: ilk değerlendirme önbelleğe
					     düşebilsin, yanlış çift tık kullanıcının parasını yakmasın. -->
					<button type="button" class="gs-btn golge" data-gs-brain-calistir data-gs-force="<?php echo esc_attr( $kanaat ? '1' : '0' ); ?>">
						<?php echo esc_html( $kanaat ? geoseo_t( 'brain.reAnalyze' ) : geoseo_t( 'brain.analyze' ) ); ?>
					</button>
				</span>
			</div>
			<div class="gs-card-body" data-gs-brain-sonuc>
				<?php if ( $kanaat ) : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( GEOSEO_Audit_Eeat::guncel_mi( $yazi, $kanaat ) ? 'brain.cached' : 'brain.stale', array( 'tarih' => wp_date( $dil_bicim, $kanaat['time'] ) ) ) ); ?></p>
					<p><strong><?php echo esc_html( geoseo_t( 'brain.summary' ) ); ?>:</strong>
						<?php echo esc_html( $kanaat['summary'] ); ?></p>
					<?php foreach ( $kanaat['criteria'] as $anahtar => $k ) : ?>
						<div class="gs-finding">
							<span class="gs-badge <?php echo esc_attr( isset( $rozet[ $k['status'] ] ) ? $rozet[ $k['status'] ] : 'info' ); ?>">
								<?php echo esc_html( geoseo_t( 'status.' . ( 'pass' === $k['status'] ? 'pass' : $k['status'] ) ) ); ?>
							</span>
							<div style="min-width:0">
								<strong><?php echo esc_html( geoseo_t( 'brain.crit.' . $anahtar ) ); ?></strong>
								<?php if ( '' !== $k['why'] ) : ?>
									<p class="gs-why"><?php echo esc_html( $k['why'] ); ?></p>
								<?php endif; ?>
								<?php if ( '' !== $k['fix'] ) : ?>
									<p class="gs-why"><?php echo esc_html( $k['fix'] ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
