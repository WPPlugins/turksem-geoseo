<?php
// GEOSEO Denetim sayfası — kategori skorları + bulgular. Her bulgunun etiketi
// ve "neden"i generated/check-meta.php'den AKTİF DİLDE okunur (snapshot
// dil-bağımsız anahtar saklar; okuma anında çeviri — site deseni).
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var array $snapshot */
$meta = include GEOSEO_DIR . 'generated/check-meta.php';
$dil  = GEOSEO_I18n::lang();

$etiket = function ( $anahtar ) use ( $meta, $dil ) {
	return isset( $meta['checks'][ $anahtar ]['label'][ $dil ] )
		? $meta['checks'][ $anahtar ]['label'][ $dil ]
		: $anahtar;
};
$neden = function ( $anahtar ) use ( $meta, $dil ) {
	// "why" dile düşmez: o dilde yazılmadıysa gösterilmez (çeviri iddiası bozulmaz).
	return isset( $meta['checks'][ $anahtar ]['why'][ $dil ] )
		? (string) $meta['checks'][ $anahtar ]['why'][ $dil ]
		: '';
};
$durum_sinif = array( 'bad' => 'fail', 'warn' => 'warn', 'notice' => 'info', 'good' => 'ok' );
?>
<div class="wrap geoseo">
	<h1><?php echo esc_html( geoseo_t( 'audit.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'audit.sub' ) ); ?></p>

	<div class="gs-card">
		<div class="gs-card-head">
			<h2><?php echo esc_html( geoseo_t( 'audit.lastRun' ) ); ?>:
				<?php echo esc_html( empty( $snapshot ) ? geoseo_t( 'audit.never' ) : geoseo_tarih( $snapshot['time'] ) ); ?></h2>
			<button type="button" class="gs-btn birincil" data-gs-audit data-gs-reload="1"><?php echo esc_html( geoseo_t( 'dash.rerun' ) ); ?></button>
		</div>
		<div class="gs-card-body">
		<?php if ( empty( $snapshot ) ) : ?>
			<?php geoseo_illus( 'audit' ); ?>
		<?php endif; ?>
		<p data-gs-audit-status class="gs-sub"></p>

		<?php if ( ! empty( $snapshot['categories'] ) ) : ?>
			<div class="gs-grid dort">
				<?php foreach ( $snapshot['categories'] as $kat => $skor ) : ?>
					<div class="gs-stat">
						<span class="gs-label"><?php
							echo esc_html( isset( $meta['category_label'][ $dil ][ $kat ] ) ? $meta['category_label'][ $dil ][ $kat ] : $kat );
						?></span>
						<span class="gs-value"><?php echo esc_html( (string) $skor ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $snapshot['findings'] ) ) : ?>
	<div class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'audit.findings' ) ); ?></h2></div>
		<div class="gs-card-body">
			<?php foreach ( $snapshot['findings'] as $anahtar => $bulgu ) : ?>
				<div class="gs-finding">
					<span class="gs-badge <?php echo esc_attr( $durum_sinif[ $bulgu['status'] ] ); ?>">
						<?php echo esc_html( geoseo_t( 'status.' . ( 'bad' === $bulgu['status'] ? 'fail' : ( 'notice' === $bulgu['status'] ? 'info' : $bulgu['status'] ) ) ) ); ?>
					</span>
					<div style="min-width:0">
						<strong><?php echo esc_html( $etiket( $anahtar ) ); ?></strong>
						· <?php echo esc_html( geoseo_t( 'audit.affectedCount', array( 'n' => number_format_i18n( (int) $bulgu['count'] ) ) ) ); ?>
						<?php if ( ! empty( $bulgu['low_confidence'] ) ) : ?>
							<span class="gs-badge info"><?php echo esc_html( geoseo_t( 'audit.lowConfidence' ) ); ?></span>
						<?php endif; ?>
						<?php $n = $neden( $anahtar ); ?>
						<?php if ( '' !== $n ) : ?>
							<p class="gs-why"><?php echo esc_html( geoseo_t( 'common.why' ) . ': ' . $n ); ?></p>
						<?php endif; ?>
						<?php
						/* NASIL DÜZELTİRİM: bulgu göstermek yetmez, adım söylenir.
						   sec.* aileleri tek ortak rehberi paylaşır (fix.sec). */
						$rehber_anahtar = 0 === strpos( $anahtar, 'sec.' ) ? 'fix.sec' : 'fix.' . $anahtar;
						$rehber         = geoseo_t( $rehber_anahtar );
						if ( $rehber !== $rehber_anahtar ) :
						?>
							<p class="gs-why"><strong><?php echo esc_html( geoseo_t( 'fixhead' ) ); ?>:</strong> <?php echo esc_html( $rehber ); ?></p>
						<?php endif; ?>
						<?php if ( 0 === strpos( $anahtar, 'sec.' ) ) : ?>
							<p class="gs-why"><?php echo esc_html( geoseo_t( 'sec.sectorNote' ) ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $bulgu['ids'] ) ) : ?>
							<p class="gs-why">
								<?php foreach ( array_slice( $bulgu['ids'], 0, 6 ) as $id ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ? get_the_title( $id ) : ( '#' . $id ) ); ?></a><?php echo ' '; ?>
								<?php endforeach; ?>
							</p>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php elseif ( ! empty( $snapshot ) ) : ?>
		<div class="gs-card"><div class="gs-card-body"><p><?php echo esc_html( geoseo_t( 'audit.clean' ) ); ?></p></div></div>
	<?php endif; ?>

	<?php
	// robots + llms karneleri (kontrol etiketi generated/rules-labels.php'den).
	$kurallar = include GEOSEO_DIR . 'generated/rules-labels.php';
	$karneler = array(
		'robots' => isset( $snapshot['robots'] ) ? $snapshot['robots'] : null,
		'llms'   => isset( $snapshot['llms'] ) ? $snapshot['llms'] : null,
	);
	foreach ( $karneler as $tur => $karne ) :
		if ( empty( $karne ) ) {
			continue;
		}
		?>
	<div class="gs-card">
		<div class="gs-card-head">
			<h2><?php echo esc_html( 'robots' === $tur ? 'robots.txt' : 'llms.txt' ); ?></h2>
			<?php if ( 'llms' === $tur && ! empty( $karne['grade'] ) ) : ?>
				<span class="gs-badge indigo"><?php echo esc_html( $karne['grade'] ); ?></span>
			<?php endif; ?>
		</div>
		<div class="gs-card-body">
			<?php if ( 'unreachable' === $karne['status'] ) : ?>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'common.notChecked' ) ); ?></p>
			<?php else : ?>
				<?php foreach ( $karne['checks'] as $anahtar => $sonuc ) : ?>
					<div class="gs-matrix-row">
						<span><?php
							echo esc_html( isset( $kurallar[ $tur ][ $dil ][ $anahtar ] ) ? $kurallar[ $tur ][ $dil ][ $anahtar ] : $anahtar );
						?></span>
						<span class="gs-badge <?php echo esc_attr( 'pass' === $sonuc ? 'ok' : $sonuc ); ?>">
							<?php echo esc_html( geoseo_t( 'status.' . $sonuc ) ); ?>
						</span>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
