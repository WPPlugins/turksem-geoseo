<?php
// Turksem GEO SEO — Tarayıcılar (1.1). Ekranın sorusu: "siteme kimler geliyor,
// benim önemsediğim bot geldi mi?" Belgeli yapay zeka ajanları (39) + açık
// listedeki tarayıcılar (crawler-user-agents) + kullanıcının izleme listesi.
// Dürüstlük: listede olmayan bir botun geçmişini bilemeyiz (UA saklanmaz);
// arama sonucu ve izleme listesi bunu açıkça söyler.
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.

/** @var array $kutuk @var array $ozet @var array $ai @var array $izleme @var array $dogrulama */

$belgeli  = GEOSEO_Bot_Matrix::crawlers();
$acik     = count( $kutuk['kayit'] );
$toplam   = count( $belgeli ) + $acik;
$kat_ad   = function ( $kat ) {
	$m = geoseo_t( 'cat.' . $kat );
	return 'cat.' . $kat === $m ? geoseo_t( 'cat.diger' ) : $m;
};
$tarih    = function ( $utc ) {
	return geoseo_tarih( strtotime( $utc . ' UTC' ), false );
};

// Son 30 gün: açık liste + izleme listesi (günlük özet tablosu).
$ziyaret = 0;
$bos     = 0;
$turler  = array();
foreach ( $ozet as $o ) {
	$ziyaret += $o['hits'];
	$bos     += $o['nf'];
	$turler[ $o['kat'] ] = ( isset( $turler[ $o['kat'] ] ) ? $turler[ $o['kat'] ] : 0 ) + $o['hits'];
}
arsort( $turler );

// Belgeli ajanların 30 günlük özeti (jeton → satır).
$ai_harita = array();
foreach ( $ai as $s ) {
	$ai_harita[ $s['bot'] ] = $s;
}

// Arama listesi: belgeli ajanlar önce, sonra açık liste. Her kayıtta bu sitedeki 30 günlük durum.
$liste = array();
foreach ( $belgeli as $a ) {
	$s       = isset( $ai_harita[ $a['token'] ] ) ? $ai_harita[ $a['token'] ] : null;
	$liste[] = array(
		'a' => $a['name'],
		'k' => geoseo_t( 'botcat.' . $a['kind'] ),
		'u' => isset( $a['docs'] ) ? $a['docs'] : '',
		'v' => 1,
		'n' => $s ? (int) $s['adet'] : 0,
		'd' => $s ? $tarih( $s['son'] ) : '',
	);
}
foreach ( $kutuk['kayit'] as $r ) {
	$s       = isset( $ozet[ strtolower( $r['ad'] ) ] ) ? $ozet[ strtolower( $r['ad'] ) ] : null;
	$liste[] = array(
		'a' => $r['ad'],
		'k' => $kat_ad( $r['kat'] ),
		'v' => 0,
		'n' => $s ? $s['hits'] : 0,
		'd' => $s ? $tarih( $s['son'] ) : '',
	);
}
$metin = array(
	'seen'     => geoseo_t( 'crawl.seen' ),
	'notSeen'  => geoseo_t( 'crawl.notSeen' ),
	'none'     => geoseo_t( 'crawl.findNone' ),
	'more'     => geoseo_t( 'crawl.findMore' ),
	'docs'     => geoseo_t( 'crawl.docs' ),
	'verified' => geoseo_t( 'crawl.verified' ),
	'testing'  => geoseo_t( 'crawl.testing' ),
);
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo-crawlers' ); ?>

	<div class="gs-page-head">
		<div>
			<h1><?php echo esc_html( geoseo_t( 'crawl.title' ) ); ?></h1>
			<p class="gs-sub">
				<?php
				echo esc_html(
					geoseo_t(
						'crawl.sub',
						array(
							'total'   => number_format_i18n( $toplam ),
							'curated' => number_format_i18n( count( $belgeli ) ),
							'open'    => number_format_i18n( $acik ),
						)
					)
				);
				?>
			</p>
		</div>
	</div>

	<div class="gs-kpis uc">
		<?php
		$kutular = array(
			array( 'bot', 'crawl.kpiCrawlers', count( $ozet ) ),
			array( 'grid', 'crawl.kpiVisits', $ziyaret ),
			array( 'file', 'crawl.kpiNotFound', $bos ),
		);
		foreach ( $kutular as $k ) :
			?>
			<div class="gs-kpi">
				<span class="gs-kpi-ad"><?php echo esc_html( geoseo_t( $k[1] ) ); ?> <em><?php echo esc_html( geoseo_t( 'crawl.last30' ) ); ?></em></span>
				<span class="gs-kpi-deger"><?php echo esc_html( number_format_i18n( (int) $k[2] ) ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

	<section class="gs-card" id="gs-verify">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'verify.title' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'verify.sub' ) ); ?></p>
			</div>
		</div>
		<div class="gs-card-body">
			<?php if ( ! $dogrulama['botlar'] ) : ?>
				<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'verify.empty' ) ); ?></p>
			<?php else : ?>
				<?php // Üstteki KPI sırasına KONMAZ: o sayılar açık listeyi, bunlar yapay zeka ve arama botlarını sayar. ?>
				<div class="gs-grid uc gs-row">
					<?php foreach ( array( 'sahte' => 'verify.fake', 'gercek' => 'verify.real', 'belirsiz' => 'verify.unknown' ) as $h => $ad ) : ?>
						<div class="gs-stat">
							<span class="gs-label"><?php echo esc_html( geoseo_t( $ad ) ); ?></span>
							<span class="gs-value"><?php echo esc_html( number_format_i18n( $dogrulama[ $h ] ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<table class="widefat striped gs-tablo">
					<thead><tr>
						<th><?php echo esc_html( geoseo_t( 'crawl.colCrawler' ) ); ?></th>
						<th class="sayi"><?php echo esc_html( geoseo_t( 'verify.real' ) ); ?></th>
						<th class="sayi"><?php echo esc_html( geoseo_t( 'verify.fake' ) ); ?></th>
						<th class="sayi"><?php echo esc_html( geoseo_t( 'verify.unknown' ) ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( $dogrulama['botlar'] as $d ) : ?>
							<?php $ajan = GEOSEO_Bot_Matrix::get( $d['bot'] ); ?>
							<tr>
								<td><?php echo esc_html( $ajan ? $ajan['name'] : $d['bot'] ); ?></td>
								<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'verify.real' ) ); ?>"><?php echo esc_html( number_format_i18n( $d['gercek'] ) ); ?></td>
								<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'verify.fake' ) ); ?>">
									<?php if ( $d['sahte'] ) : ?>
										<span class="gs-badge fail"><?php echo esc_html( number_format_i18n( $d['sahte'] ) ); ?></span>
									<?php else : ?>
										0
									<?php endif; ?>
								</td>
								<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'verify.unknown' ) ); ?>"><?php echo esc_html( number_format_i18n( $d['belirsiz'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<?php
			// Belirsizliğin asıl sebebi önce söylenir: vekil sunucu varsa liste
			// indirmek hiçbir şeyi değiştirmez, o ipucu gösterilmez.
			$liste_bekleyen = false;
			foreach ( $dogrulama['botlar'] as $d ) {
				$liste_bekleyen = $liste_bekleyen || ( $d['belirsiz'] && GEOSEO_Bot_Verifier::liste_gerekir( $d['bot'] ) );
			}
			$listeler_acik = (bool) GEOSEO_Settings::get( 'verify_lists' );
			?>
			<?php if ( GEOSEO_Bot_Verifier::vekil_arkasinda() ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'verify.proxy' ) ); ?></p>
			<?php elseif ( $liste_bekleyen && ! $listeler_acik ) : ?>
				<p class="gs-note"><?php echo esc_html( geoseo_t( 'verify.listsOff' ) ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-settings#gs-verify-lists' ) ); ?>"><?php echo esc_html( geoseo_t( 'verify.listsLink' ) ); ?></a></p>
			<?php elseif ( $listeler_acik && ! GEOSEO_Bot_Verifier::listeler_guncel() ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'verify.listsStale' ) ); ?></p>
			<?php endif; ?>

			<?php if ( $dogrulama['botlar'] ) : ?>
				<p class="gs-footnote"><?php echo esc_html( geoseo_t( 'verify.unknownWhy' ) ); ?></p>
				<p class="gs-footnote">
					<?php echo esc_html( geoseo_t( 'verify.excluded' ) ); ?>
					<?php echo esc_html( $dogrulama['tam'] ? geoseo_t( 'crawl.last30' ) . '.' : geoseo_t( 'verify.since', array( 'date' => geoseo_tarih( $dogrulama['bas'], false ) ) ) ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<div class="gs-grid iki-bir gs-row">
		<section class="gs-card" data-gs-watch>
			<div class="gs-card-head">
				<div>
					<h2><?php echo esc_html( geoseo_t( 'crawl.watchTitle' ) ); ?></h2>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'crawl.watchSub' ) ); ?></p>
				</div>
			</div>
			<div class="gs-card-body">
				<form class="gs-inline-form" data-gs-watch-form>
					<label class="screen-reader-text" for="gs-watch-ad"><?php echo esc_html( geoseo_t( 'crawl.watchLabel' ) ); ?></label>
					<input type="text" id="gs-watch-ad" name="ad" maxlength="40" autocomplete="off" required
						placeholder="<?php echo esc_attr( geoseo_t( 'crawl.watchLabel' ) ); ?>">
					<button type="submit" class="gs-btn birincil"><?php echo esc_html( geoseo_t( 'crawl.watchAdd' ) ); ?></button>
				</form>
				<p class="gs-form-hata" data-gs-watch-hata hidden></p>

				<?php if ( ! $izleme ) : ?>
					<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'crawl.watchEmpty' ) ); ?></p>
				<?php else : ?>
					<ul class="gs-watchlist">
						<?php foreach ( $izleme as $b ) : ?>
							<?php $s = isset( $ozet[ strtolower( $b['ad'] ) ] ) ? $ozet[ strtolower( $b['ad'] ) ] : null; ?>
							<li data-gs-watch-ad="<?php echo esc_attr( $b['ad'] ); ?>">
								<div class="ust">
									<strong><?php echo esc_html( $b['ad'] ); ?></strong>
									<span class="eylem">
										<button type="button" class="gs-btn golge kucuk" data-gs-watch-test><?php echo esc_html( geoseo_t( 'crawl.test' ) ); ?></button>
										<button type="button" class="gs-link-btn" data-gs-watch-remove><?php echo esc_html( geoseo_t( 'crawl.remove' ) ); ?></button>
									</span>
								</div>
								<span class="gs-meta-text satir">
									<?php
									echo esc_html(
										$s
											? geoseo_t( 'crawl.watchSeen', array( 'n' => number_format_i18n( $s['hits'] ), 'date' => $tarih( $s['son'] ) ) )
											: geoseo_t( 'crawl.watchNever' )
									);
									?>
								</span>
								<span class="gs-meta-text satir"><?php echo esc_html( geoseo_t( 'crawl.watchSince', array( 'date' => geoseo_tarih( (int) $b['eklenme'], false ) ) ) ); ?></span>
								<span class="gs-watch-sonuc" data-gs-watch-sonuc hidden></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</section>

		<section class="gs-card">
			<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'crawl.byCat' ) ); ?></h2></div>
			<div class="gs-card-body">
				<?php if ( ! $turler ) : ?>
					<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'ms.waiting' ) ); ?></p>
				<?php else : ?>
					<ul class="gs-catbars">
						<?php $tepe = max( $turler ); ?>
						<?php foreach ( $turler as $kat => $adet ) : ?>
							<li>
								<span class="ad"><?php echo esc_html( $kat_ad( $kat ) ); ?></span>
								<span class="cubuk"><i style="width:<?php echo esc_attr( (string) max( 2, (int) round( 100 * $adet / $tepe ) ) ); ?>%"></i></span>
								<span class="deger"><?php echo esc_html( number_format_i18n( $adet ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<section class="gs-card" data-gs-find
		data-gs-find-list="<?php echo esc_attr( wp_json_encode( $liste ) ); ?>"
		data-gs-find-copy="<?php echo esc_attr( wp_json_encode( $metin ) ); ?>">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'crawl.findTitle' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'crawl.findSub', array( 'total' => number_format_i18n( $toplam ) ) ) ); ?></p>
			</div>
		</div>
		<div class="gs-card-body">
			<label class="screen-reader-text" for="gs-find-q"><?php echo esc_html( geoseo_t( 'crawl.findLabel' ) ); ?></label>
			<input type="search" id="gs-find-q" class="gs-search" autocomplete="off"
				placeholder="<?php echo esc_attr( geoseo_t( 'crawl.findLabel' ) ); ?>" data-gs-find-q>
			<ul class="gs-find-sonuc" data-gs-find-sonuc aria-live="polite"></ul>
		</div>
	</section>

	<section class="gs-card">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'crawl.seenTitle' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'crawl.seenSub' ) ); ?></p>
			</div>
		</div>
		<div class="gs-card-body">
			<?php if ( ! $ozet ) : ?>
				<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'crawl.empty' ) ); ?></p>
			<?php else : ?>
				<table class="widefat striped gs-tablo">
					<thead><tr>
						<th><?php echo esc_html( geoseo_t( 'crawl.colCrawler' ) ); ?></th>
						<th><?php echo esc_html( geoseo_t( 'crawl.colType' ) ); ?></th>
						<th class="sayi"><?php echo esc_html( geoseo_t( 'crawl.colVisits' ) ); ?></th>
						<th class="sayi"><?php echo esc_html( geoseo_t( 'crawl.col404' ) ); ?></th>
						<th><?php echo esc_html( geoseo_t( 'crawl.colLast' ) ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( array_slice( $ozet, 0, 50 ) as $o ) : ?>
							<tr>
								<td><?php echo esc_html( $o['kimlik'] ); ?></td>
								<td data-label="<?php echo esc_attr( geoseo_t( 'crawl.colType' ) ); ?>"><?php echo esc_html( $kat_ad( $o['kat'] ) ); ?></td>
								<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'crawl.colVisits' ) ); ?>"><?php echo esc_html( number_format_i18n( $o['hits'] ) ); ?></td>
								<td class="sayi" data-label="<?php echo esc_attr( geoseo_t( 'crawl.col404' ) ); ?>"><?php echo esc_html( number_format_i18n( $o['nf'] ) ); ?></td>
								<td data-label="<?php echo esc_attr( geoseo_t( 'crawl.colLast' ) ); ?>"><?php echo esc_html( $tarih( $o['son'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<p class="gs-footnote"><?php echo esc_html( geoseo_t( 'dash.cacheNote' ) ); ?></p>
			<p class="gs-footnote"><?php echo esc_html( geoseo_t( 'crawl.source', array( 'date' => geoseo_tarih( (int) strtotime( $kutuk['kaynak']['alinma'] . ' 12:00:00 UTC' ), false ) ) ) ); ?></p>
		</div>
	</section>
</div>
