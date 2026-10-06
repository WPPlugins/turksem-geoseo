<?php
// Turksem GEO SEO — Genel Bakış (1.1). Ekranın sorusu: "yapay zeka sitemi
// bugün nasıl görüyor ve sırada ne var?" Kurallar (docs/geoseo-1.1-plan.md):
// boş kart yok; veri gelmeden önce kart bugünkü durumu ve beklediğimizi söyler.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.

/** @var array $snapshot @var array $seri @var array $botlar @var array $sayfalar @var array $olaylar @var string $tur */

// Yapay zekadan gelen ziyaretçiler, gün gün (son 30 gün, UTC). Bot grafiği
// geoseo_ai_daily() ile ayrıca kurulur (yalnız yapay zeka kategorileri).
$ref_seri = array();
for ( $i = 29; $i >= 0; $i-- ) {
	$ref_seri[ gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
}
foreach ( $seri as $satir ) {
	if ( 'referral' === $satir['category'] && isset( $ref_seri[ $satir['gun'] ] ) ) {
		$ref_seri[ $satir['gun'] ] += (int) $satir['adet'];
	}
}
$ref_toplam = array_sum( $ref_seri );
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo' ); ?>

	<?php if ( empty( $snapshot ) ) : ?>
		<section class="gs-hero">
			<p class="gs-eyebrow"><?php echo esc_html( geoseo_t( 'wiz2.eyebrow' ) ); ?></p>
			<h1><?php geoseo_ui_vurgu( geoseo_t( 'wiz2.title' ), geoseo_t( 'wiz2.titleMark' ) ); ?></h1>
			<p class="gs-lead"><?php echo esc_html( geoseo_t( 'wiz2.lead' ) ); ?></p>
			<a class="gs-btn birincil dev" href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-wizard' ) ); ?>"><?php echo esc_html( geoseo_t( 'wiz2.cta' ) ); ?></a>
		</section>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<?php
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = $host ? preg_replace( '/^www\./', '', (string) $host ) : get_bloginfo( 'name' );
	?>
	<div class="gs-page-head">
		<h1><?php geoseo_ui_vurgu( geoseo_t( 'dash.hello', array( 'site' => $host ) ), $host ); ?></h1>
		<button type="button" class="gs-btn golge kucuk" data-gs-tour-open="full"><?php echo esc_html( geoseo_t( 'tour.again' ) ); ?></button>
	</div>
	<?php
	/* Tanıtım turu (1.1): beş adımlık tur her zaman çizilir ("Turu başlat"
	   düğmesi açar). Kullanıcı görmediyse kendiliğinden açılır; 1.0'dan
	   güncelleyen kurulumda onun yerine üç adımlık "yenilikler" açılır. */
	geoseo_ui_tour( 'full', $snapshot, $botlar, 'full' === $tur );
	if ( 'new' === $tur ) {
		geoseo_ui_tour( 'new', $snapshot, $botlar, true );
	}
	?>
	<?php geoseo_ui_kpis( $snapshot ); ?>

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

	<div class="gs-grid iki-bir gs-row">
		<?php geoseo_ui_actions_card( $snapshot, 3 ); ?>
		<?php geoseo_ui_milestones( $snapshot ); ?>
	</div>

	<?php
	/* Grafik, rozet ve başlık AYNI kapsamı sayar: yalnız yapay zeka botları.
	   (1.1 öncesi rozet arama botlarını da sayıyordu; grafikle çelişirdi.)
	   Alttaki tablo kategori sütunuyla bütün botları göstermeye devam eder. */
	$gunluk    = geoseo_ai_daily( 30 );
	$ai_toplam = array_sum( wp_list_pluck( $gunluk, 'n' ) );
	?>
	<section class="gs-card">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'chart.title' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'chart.sub' ) ); ?></p>
			</div>
			<span class="gs-badge indigo"><?php echo esc_html( number_format_i18n( $ai_toplam ) ); ?></span>
		</div>
		<div class="gs-card-body">
			<?php if ( $ai_toplam > 0 ) : ?>
				<div class="gs-chart" aria-label="<?php echo esc_attr( geoseo_t( 'chart.title' ) ); ?>" data-gs-chart="<?php echo esc_attr( wp_json_encode( array( 'points' => $gunluk, 'tip' => geoseo_t( 'chart.tip' ) ) ) ); ?>"></div>
			<?php else : ?>
				<div class="gs-waiting">
					<?php geoseo_illus( 'bots' ); ?>
					<p><?php echo esc_html( geoseo_t( 'ms.hint' ) ); ?></p>
				</div>
			<?php endif; ?>
			<p class="gs-footnote"><?php echo esc_html( geoseo_t( 'dash.cacheNote' ) ); ?></p>

			<?php
			// Tablo kartla aynı kapsamda: yalnız yapay zeka ajanları, en çok 10 satır.
			// (Arama botlarıyla kıyas AI Visibility sayfasında, ziyaretçiler aşağıda.)
			$botlar = array_slice(
				array_values(
					array_filter(
						$botlar,
						function ( $b ) {
							return in_array( $b['category'], array( 'ai-egitim', 'ai-arama', 'ai-kullanici' ), true );
						}
					)
				),
				0,
				10
			);
			?>
			<?php if ( $botlar ) : ?>
			<table class="widefat striped gs-tablo">
				<thead><tr>
					<th><?php echo esc_html( geoseo_t( 'dash.tableBot' ) ); ?></th>
					<th><?php echo esc_html( geoseo_t( 'dash.tableCategory' ) ); ?></th>
					<th class="sayi"><?php echo esc_html( geoseo_t( 'dash.tableHits' ) ); ?></th>
					<th><?php echo esc_html( geoseo_t( 'dash.tableLastSeen' ) ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $botlar as $b ) : ?>
					<tr>
						<?php $kutuk = GEOSEO_Bot_Matrix::get( $b['bot'] ); // ham jeton yerine kütükteki ad ("GPTBot") ?>
						<td><?php echo esc_html( $kutuk ? $kutuk['name'] : $b['bot'] ); ?></td>
						<td data-label="<?php echo esc_attr( geoseo_t( 'dash.tableCategory' ) ); ?>"><?php echo esc_html( geoseo_t( 'botcat.' . $b['category'] ) ); ?></td>
						<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'dash.tableHits' ) ); ?>"><?php echo esc_html( number_format_i18n( (int) $b['adet'] ) ); ?></td>
						<td data-label="<?php echo esc_attr( geoseo_t( 'dash.tableLastSeen' ) ); ?>"><?php echo esc_html( geoseo_tarih( strtotime( $b['son'] . ' UTC' ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
	</section>

	<div class="gs-grid iki gs-row">
		<section class="gs-card">
			<div class="gs-card-head">
				<div>
					<h2><?php echo esc_html( geoseo_t( 'dash.referralTitle' ) ); ?></h2>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.referralSub' ) ); ?></p>
				</div>
				<span class="gs-badge indigo"><?php echo esc_html( number_format_i18n( $ref_toplam ) ); ?></span>
			</div>
			<div class="gs-card-body">
				<?php if ( $ref_toplam > 0 ) : ?>
					<div class="gs-bars" data-gs-bars="<?php echo esc_attr( wp_json_encode( array_values( $ref_seri ) ) ); ?>"></div>
				<?php else : ?>
					<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'ms.waiting' ) ); ?></p>
				<?php endif; ?>
				<p class="gs-footnote"><?php echo esc_html( geoseo_t( 'dash.referralUndercount' ) ); ?></p>
			</div>
		</section>

		<section class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'dash.topPages' ) ); ?></h2></div>
			<div class="gs-card-body">
				<?php if ( $sayfalar ) : ?>
					<ul class="gs-events">
						<?php foreach ( $sayfalar as $s ) : ?>
							<li><span><?php echo esc_html( $s['url'] ); ?></span>
								<span class="zaman"><?php echo esc_html( number_format_i18n( (int) $s['adet'] ) ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'ms.waiting' ) ); ?></p>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<section class="gs-card">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'dash.annotations' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'dash.annotationsSub' ) ); ?></p>
			</div>
		</div>
		<div class="gs-card-body">
			<ul class="gs-events">
				<?php foreach ( $olaylar as $o ) : ?>
					<li>
						<span>
							<?php echo esc_html( geoseo_t( 'event.' . $o['olay'] ) ); ?>
							<?php if ( 'auditRun' === $o['olay'] && isset( $o['detay']['overall'] ) && '' !== $o['detay']['overall'] ) : // puan yazılmazsa art arda "Audit ran" satırları bir şey söylemez ?>
								<span class="gs-chip"><?php echo esc_html( (int) $o['detay']['overall'] . '/100' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="zaman"><?php echo esc_html( geoseo_tarih( $o['zaman'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
</div>
