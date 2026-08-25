<?php
// GEOSEO Genel Bakış — karne + bot etkinliği + AI ziyaretçi + değişiklik günlüğü.
// KANITLA katmanının yüzü: sayılar ve işaretler yan yana durur.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var array $snapshot @var array $seri @var array $botlar @var array $sayfalar @var array $olaylar */

// Gün bazlı serileri kategoriye ayır (bot toplamı ve referral ayrı çizilir).
$gunler   = array();
$bot_seri = array();
$ref_seri = array();
for ( $i = 29; $i >= 0; $i-- ) {
	$g            = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
	$gunler[]     = $g;
	$bot_seri[ $g ] = 0;
	$ref_seri[ $g ] = 0;
}
foreach ( $seri as $satir ) {
	$g = $satir['gun'];
	if ( ! isset( $bot_seri[ $g ] ) ) {
		continue;
	}
	if ( 'referral' === $satir['category'] ) {
		$ref_seri[ $g ] += (int) $satir['adet'];
	} else {
		$bot_seri[ $g ] += (int) $satir['adet'];
	}
}
$bot_toplam = array_sum( $bot_seri );
$ref_toplam = array_sum( $ref_seri );
?>
<div class="wrap geoseo">
	<h1><?php echo esc_html( geoseo_t( 'dash.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'plugin.tagline' ) ); ?></p>

	<div class="gs-grid iki">
		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'dash.score' ) ); ?></h2>
				<button type="button" class="gs-btn golge" data-gs-audit data-gs-reload="1"><?php echo esc_html( geoseo_t( 'dash.rerun' ) ); ?></button>
			</div>
			<div class="gs-card-body">
				<?php if ( empty( $snapshot ) ) : ?>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'audit.never' ) ); ?></p>
					<p data-gs-audit-status></p>
				<?php else : ?>
					<div class="gs-dial">
						<div>
							<div class="gs-stat" style="border:0;padding:0">
								<span class="gs-label"><?php echo esc_html( geoseo_t( 'dash.score' ) ); ?></span>
								<span class="gs-value"><?php echo esc_html( (string) $snapshot['overall'] ); ?>/100</span>
							</div>
							<span class="gs-grade"><?php
								$meta = include GEOSEO_DIR . 'generated/check-meta.php';
								$dil  = GEOSEO_I18n::lang();
								echo esc_html( isset( $meta['grade'][ $dil ][ $snapshot['grade'] ] ) ? $meta['grade'][ $dil ][ $snapshot['grade'] ] : $snapshot['grade'] );
							?></span>
						</div>
						<p class="gs-sub" data-gs-audit-status>
							<?php echo esc_html( geoseo_t( 'common.lastUpdated' ) . ': ' . geoseo_tarih( $snapshot['time'], false ) ); ?>
						</p>
					</div>

					<?php
					/* KATEGORİ KIRILIMI: tek bir "77/100" hangi alanın zayıf
					   olduğunu söylemez ve kullanıcıyı Denetim sayfasına gitmeye
					   zorlar. Kırılım burada durunca genel bakış tek başına bir
					   cevap verir. Etiketler snapshot'tan değil check-meta'dan
					   AKTİF DİLDE okunur (snapshot dil-bağımsız anahtar saklar,
					   site deseni). */
					if ( ! empty( $snapshot['categories'] ) ) :
						?>
						<div class="gs-grid iki" style="margin-top:16px">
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
				<?php endif; ?>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'dash.annotations' ) ); ?></h2></div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.annotationsSub' ) ); ?></p>
				<ul class="gs-events">
					<?php foreach ( $olaylar as $o ) : ?>
						<li>
							<span><?php echo esc_html( geoseo_t( 'event.' . $o['olay'] ) ); ?></span>
							<span class="zaman"><?php echo esc_html( geoseo_tarih( $o['zaman'] ) ); ?></span>
						</li>
					<?php endforeach; ?>
					<?php if ( empty( $olaylar ) ) : ?>
						<li><span class="gs-sub"><?php echo esc_html( geoseo_t( 'audit.never' ) ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>

	<div class="gs-card">
		<div class="gs-card-head">
			<h2><?php echo esc_html( geoseo_t( 'dash.botTitle' ) ); ?></h2>
			<span class="gs-badge indigo"><?php echo esc_html( number_format_i18n( $bot_toplam ) ); ?></span>
		</div>
		<div class="gs-card-body">
			<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.botSub' ) ); ?></p>
			<?php if ( $bot_toplam > 0 ) : ?>
				<div class="gs-bars" data-gs-bars="<?php echo esc_attr( wp_json_encode( array_values( $bot_seri ) ) ); ?>"></div>
			<?php else : ?>
				<?php geoseo_illus( 'bots' ); ?>
				<p style="text-align:center"><?php echo esc_html( geoseo_t( 'dash.botEmpty' ) ); ?></p>
			<?php endif; ?>
			<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'dash.cacheNote' ) ); ?></p>

			<?php if ( $botlar ) : ?>
			<table class="widefat striped">
				<thead><tr>
					<th><?php echo esc_html( geoseo_t( 'dash.tableBot' ) ); ?></th>
					<th><?php echo esc_html( geoseo_t( 'dash.tableCategory' ) ); ?></th>
					<th><?php echo esc_html( geoseo_t( 'dash.tableHits' ) ); ?></th>
					<th><?php echo esc_html( geoseo_t( 'dash.tableLastSeen' ) ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $botlar as $b ) : ?>
					<tr>
						<td><?php echo esc_html( $b['bot'] ); ?></td>
						<td><?php echo esc_html( geoseo_t( 'botcat.' . $b['category'] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $b['adet'] ) ); ?></td>
						<td><?php echo esc_html( geoseo_tarih( strtotime( $b['son'] . ' UTC' ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
	</div>

	<div class="gs-grid iki">
		<div class="gs-card">
			<div class="gs-card-head">
				<h2><?php echo esc_html( geoseo_t( 'dash.referralTitle' ) ); ?></h2>
				<span class="gs-badge indigo"><?php echo esc_html( number_format_i18n( $ref_toplam ) ); ?></span>
			</div>
			<div class="gs-card-body">
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.referralSub' ) ); ?></p>
				<div class="gs-bars" data-gs-bars="<?php echo esc_attr( wp_json_encode( array_values( $ref_seri ) ) ); ?>"></div>
				<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'dash.referralUndercount' ) ); ?></p>
			</div>
		</div>

		<div class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'dash.topPages' ) ); ?></h2></div>
			<div class="gs-card-body">
				<ul class="gs-events">
					<?php foreach ( $sayfalar as $s ) : ?>
						<li><span><?php echo esc_html( $s['url'] ); ?></span>
							<span class="zaman"><?php echo esc_html( number_format_i18n( (int) $s['adet'] ) ); ?></span></li>
					<?php endforeach; ?>
					<?php if ( empty( $sayfalar ) ) : ?>
						<li><span class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.botEmpty' ) ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
</div>
