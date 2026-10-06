<?php
/**
 * Turksem GEO SEO — ORTAK ARAYÜZ PARÇALARI (1.1).
 *
 * Her ekran aynı parçalardan kurulur: uygulama başlığı, puan halkası, erişim
 * kartı, sıradaki işler, kilometre taşları. Bir parça bir yerde düzelince her
 * yerde düzelir; sayfalarda tek tek biçim YAZILMAZ (sitedeki kit.tsx deseni).
 *
 * İlke (docs/geoseo-1.1-plan.md §2): boş kart yok. Veri yoksa kart bugünkü
 * durumu, neyi beklediğimizi ve ne zaman geleceğini söyler.
 */
defined( 'ABSPATH' ) || exit;

/** Not etiketi: snapshot TR-kanonik saklar ("İyi"), ekrana etkin dil gider. */
function geoseo_grade_label( $grade ) {
	static $meta = null;
	if ( null === $meta ) {
		$meta = include GEOSEO_DIR . 'generated/check-meta.php';
	}
	$dil = GEOSEO_I18n::lang();
	return isset( $meta['grade'][ $dil ][ $grade ] ) ? $meta['grade'][ $dil ][ $grade ] : (string) $grade;
}

/** Notun durum tonu (rozet ve halka rengi). */
function geoseo_grade_tone( $puan ) {
	$puan = (int) $puan;
	return $puan >= 80 ? 'ok' : ( $puan >= 50 ? 'warn' : 'fail' );
}

/**
 * Marka: Türk SEM logosu + ürün adı (1.1 tasarım turu). Logo sitenin kendi
 * dosyasından üretilir (generated/brand.php ← public/logo.svg); eklentiye özel
 * bir işaret çizilmez, ürün turksem.com ile aynı imzayı taşır.
 */
function geoseo_brand_svg( $ad ) {
	static $marka = null;
	if ( null === $marka ) {
		$marka = include GEOSEO_DIR . 'generated/brand.php';
	}
	return isset( $marka[ $ad ] ) ? $marka[ $ad ] : '';
}

function geoseo_ui_brand() {
	?>
	<span class="gs-brand">
		<span class="gs-logo" role="img" aria-label="Türk SEM"><?php echo geoseo_brand_svg( 'logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- üretilmiş sabit SVG (generated/brand.php), kullanıcı girdisi yok. ?></span>
		<span class="gs-urun">GEO SEO</span>
	</span>
	<?php
}

/**
 * Metnin içindeki bir parçanın altını sarı kalemle çizer (turksem.com araç
 * başlıklarının imzası, ToolHeroVurgu). Parça metinde yoksa düz basılır;
 * her iki parça da kaçışlanır.
 */
function geoseo_ui_vurgu( $metin, $parca ) {
	$yer = '' === (string) $parca ? false : strpos( (string) $metin, (string) $parca );
	if ( false === $yer ) {
		echo esc_html( $metin );
		return;
	}
	echo esc_html( substr( $metin, 0, $yer ) )
		. '<span class="gs-vurgu">' . esc_html( $parca ) . '</span>'
		. esc_html( substr( $metin, $yer + strlen( $parca ) ) );
}

/**
 * İKON SETİ: elle çizilmiş tek renk çizgi ikonlar (24×24, çizgi 1.8,
 * currentColor). Dış kütüphane ve dış istek yok; lisans yükü yok.
 * Bilinmeyen ad hiçbir şey basmaz (boş kutu görünmesin).
 */
function geoseo_icon( $ad, $sinif = '' ) {
	static $yollar = array(
		'grid'      => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
		'radar'     => '<path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 7a5 5 0 1 0 5 5"/><circle cx="12" cy="12" r="1.6"/><path d="M12 12l6.5-6.5"/>',
		'clipboard' => '<rect x="5" y="4.5" width="14" height="16.5" rx="2"/><path d="M9 4.5V3h6v1.5"/><path d="M8.5 13l2.5 2.5 4.5-5"/>',
		'shield'    => '<path d="M12 3l7 3v5.5c0 4.4-3 7.9-7 9.5-4-1.6-7-5.1-7-9.5V6z"/><path d="M8.8 12l2.2 2.2 4.2-4.4"/>',
		'sparkle'   => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M18.5 15.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/>',
		'file'      => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6M10 16.5h6"/>',
		'sliders'   => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
		'bot'       => '<rect x="4.5" y="8" width="15" height="11" rx="3"/><path d="M12 8V5"/><circle cx="12" cy="4" r="1"/><circle cx="9.5" cy="13.5" r="1.2"/><circle cx="14.5" cy="13.5" r="1.2"/>',
		'user'      => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/>',
		'pages'     => '<path d="M8 3h7l4 4v11H8z"/><path d="M5 7v14h11"/>',
		'gauge'     => '<path d="M4.2 17a8.5 8.5 0 1 1 15.6 0"/><path d="M12 13l3.5-4"/><circle cx="12" cy="13" r="1.4"/>',
		'mail'      => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
	);
	if ( ! isset( $yollar[ $ad ] ) ) {
		return;
	}
	echo '<svg class="gs-ikon ' . esc_attr( $sinif ) . '" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
		. $yollar[ $ad ] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sabit SVG yolu, kullanıcı girdisi değil.
		. '</svg>';
}

/**
 * Uygulama başlığı: marka, sekmeler, son kontrol + yeniden kontrol düğmesi.
 * WP alt menüsü yerinde kalır; sekmeler ekranın İÇİNDE de gezinmeyi sağlar.
 *
 * @param string $aktif Etkin sekmenin sayfa kimliği (admin.php?page=...).
 */
function geoseo_ui_header( $aktif ) {
	$snapshot = GEOSEO_Audit::snapshot();
	$sekmeler = array(
		'geoseo'            => array( geoseo_t( 'menu.dashboard' ), 'grid' ),
		'geoseo-visibility' => array( geoseo_t( 'geo.title' ), 'radar' ),
		'geoseo-audit'      => array( geoseo_t( 'menu.audit' ), 'clipboard' ),
		'geoseo-ai-access'  => array( geoseo_t( 'menu.aiAccess' ), 'shield' ),
		'geoseo-crawlers'   => array( geoseo_t( 'crawl.menu' ), 'bot' ),
		'geoseo-brain'      => array( geoseo_t( 'brain.title' ), 'sparkle' ),
		'geoseo-llms'       => array( geoseo_t( 'menu.llms' ), 'file' ),
		'geoseo-settings'   => array( geoseo_t( 'menu.settings' ), 'sliders' ),
	);
	?>
	<header class="gs-appbar">
		<div class="gs-appbar-row">
			<div class="gs-appbar-sol">
				<?php geoseo_ui_brand(); ?>
				<span class="gs-surum"><?php echo esc_html( GEOSEO_VERSION ); ?></span>
			</div>
			<div class="gs-appbar-meta">
				<span class="gs-meta-text" data-gs-audit-status>
					<?php
					echo esc_html(
						empty( $snapshot['time'] )
							? geoseo_t( 'app.neverChecked' )
							// human_time_diff WordPress'in kendi dilinde yazar ("2 hours").
							: geoseo_t( 'app.lastCheck', array( 'when' => human_time_diff( (int) $snapshot['time'] ) ) )
					);
					?>
				</span>
				<button type="button" class="gs-btn golge kucuk" data-gs-audit data-gs-reload="1">
					<?php echo esc_html( empty( $snapshot ) ? geoseo_t( 'wiz2.cta' ) : geoseo_t( 'app.checkNow' ) ); ?>
				</button>
			</div>
		</div>
		<nav class="gs-tabs" aria-label="Turksem GEO SEO">
			<?php foreach ( $sekmeler as $sayfa => $s ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $sayfa ) ); ?>"
					class="<?php echo $sayfa === $aktif ? 'aktif' : ''; ?>"
					<?php echo $sayfa === $aktif ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $s[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>
	<?php
	/* WordPress yönetici bildirimlerini (güncelleme uyarısı, başka eklentinin
	   duyurusu) bu işaretin hemen ARDINA taşır. İşaret yoksa sayfadaki ilk
	   h1/h2'yi arar ve bildirim bir kartın başlığının altına, panonun ortasına
	   düşerdi. Yoast ve Site Kit aynı işareti kullanır. */
	?>
	<hr class="wp-header-end">
	<?php
	/* Bekçi alarmı (1.1b): erişim kaybı varsa her ekranın tepesinde. Alarm
	   yalnız teyitli geçişte kurulur, erişim geri gelince kendiliğinden kalkar. */
	$alarm = GEOSEO_Watch::alert();
	if ( $alarm ) :
		?>
		<section class="gs-alert" role="alert">
			<strong class="baslik"><?php echo esc_html( geoseo_t( 'watch.bannerTitle' ) ); ?></strong>
			<p><?php echo esc_html( geoseo_t( 'watch.bannerBody', array( 'date' => geoseo_tarih( (int) $alarm['time'], false ) ) ) ); ?></p>
			<ul>
				<?php foreach ( $alarm['bots'] as $b ) : ?>
					<li>
						<strong><?php echo esc_html( $b['name'] ); ?></strong>:
						<?php echo esc_html( geoseo_t( 'access.state.' . $b['verdict'], array( 'edge' => $b['edge'] ) ) ); ?>
						<?php if ( ! empty( $b['status'] ) ) : ?>
							<span class="gs-meta-text"><?php echo esc_html( 'HTTP ' . (int) $b['status'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="gs-meta-text"><?php echo esc_html( geoseo_t( 'watch.bannerFix' ) ); ?></p>
		</section>
		<?php
	endif;
}

/**
 * Puan kadranı: yarım daire + büyük sayı + "100 üzerinden" + not rozeti.
 * turksem.com üye panelindeki ScoreDial ile aynı geometri (yarıçap 50,
 * çizgi 11, yuvarlak uç); kadran rengi tek grafik rengidir, durum rozettedir.
 */
function geoseo_ui_ring( $puan, $grade = null ) {
	$puan = max( 0, min( 100, (int) $puan ) );
	$yay  = M_PI * 50;
	$ton  = geoseo_grade_tone( $puan );
	?>
	<div class="gs-dial">
		<svg viewBox="0 0 120 68" aria-hidden="true" focusable="false">
			<path d="M 10 62 A 50 50 0 0 1 110 62" class="iz"/>
			<path d="M 10 62 A 50 50 0 0 1 110 62" class="deger" style="stroke-dasharray:<?php echo esc_attr( round( $yay * $puan / 100, 1 ) . ' ' . round( $yay, 1 ) ); ?>"/>
		</svg>
		<div class="gs-dial-ic">
			<span class="sayi"><?php echo esc_html( (string) $puan ); ?></span>
			<span class="alt"><?php echo esc_html( geoseo_t( 'score.of' ) ); ?></span>
		</div>
	</div>
	<?php if ( $grade ) : ?>
		<span class="gs-badge <?php echo esc_attr( $ton ); ?> buyuk"><?php echo esc_html( geoseo_grade_label( $grade ) ); ?></span>
	<?php endif; ?>
	<?php
}

/** Kategori çubukları (puan kartının alt kısmı). */
function geoseo_ui_category_bars( array $kategoriler ) {
	$meta = include GEOSEO_DIR . 'generated/check-meta.php';
	$dil  = GEOSEO_I18n::lang();
	asort( $kategoriler ); // en zayıf üste: göz önce yapılacak işe gitsin
	echo '<ul class="gs-catbars">';
	foreach ( $kategoriler as $kat => $skor ) {
		$skor = (int) $skor;
		printf(
			'<li><span class="ad">%1$s</span><span class="cubuk"><i class="ton-%2$s" style="width:%3$d%%"></i></span><span class="deger">%3$d</span></li>',
			esc_html( isset( $meta['category_label'][ $dil ][ $kat ] ) ? $meta['category_label'][ $dil ][ $kat ] : $kat ),
			esc_attr( geoseo_grade_tone( $skor ) ),
			(int) $skor
		);
	}
	echo '</ul>';
}

/**
 * Dört motorun erişim durumu: robots.txt kararı + sunucunun bota verdiği
 * cevap BİRLİKTE okunur. robots engeli kullanıcının kendi seçimidir (sarı),
 * sunucunun geri çevirmesi çoğu zaman habersizdir (kırmızı).
 *
 * @return array<int,array{ad:string,saglayici:string,bot:string,durum:string,ton:string,http:?int}>
 */
function geoseo_access_engines( array $snapshot ) {
	$motorlar = array(
		'gptbot'        => array( 'ChatGPT', 'OpenAI' ),
		'claudebot'     => array( 'Claude', 'Anthropic' ),
		'perplexitybot' => array( 'Perplexity', 'Perplexity AI' ),
		'googlebot'     => array( 'Google', geoseo_t( 'access.provGoogle' ) ),
	);
	// En yeni erişim sonucu: tam denetim ya da günlük bekçi (GEOSEO_Watch::latest_access).
	$erisim = GEOSEO_Watch::latest_access( $snapshot );
	$matris = isset( $snapshot['robots']['matrix'] ) && is_array( $snapshot['robots']['matrix'] ) ? $snapshot['robots']['matrix'] : array();
	// "kenar": kenar hizmeti TEST isteğimizi durdurdu; gerçek bot için kanıt
	// değil, bu yüzden kırmızı değil sarı (bkz. GEOSEO_Audit_Access::run).
	$tonlar = array( 'ok' => 'ok', 'robots' => 'warn', 'engelli' => 'fail', 'kisitli' => 'warn', 'farkli' => 'warn', 'kenar' => 'warn', 'unknown' => 'info', 'untestable' => 'info' );

	// Test denendi ama koşamadıysa "henüz denenmedi" yanlış olur: "test edilemedi".
	$denendi_kosamadi = isset( $erisim['status'] ) && in_array( $erisim['status'], array( 'baseline_failed', 'unreachable' ), true );

	$cikti = array();
	foreach ( $motorlar as $token => $m ) {
		$ajan  = isset( $erisim['agents'][ $token ] ) ? $erisim['agents'][ $token ] : null;
		$durum = $denendi_kosamadi ? 'untestable' : 'unknown';
		if ( isset( $matris[ $token ] ) && false === $matris[ $token ] ) {
			$durum = 'robots';
		} elseif ( $ajan && isset( $ajan['verdict'] ) ) {
			$durum = $ajan['verdict'];
		}
		// Bot adı kütükten: ham jeton ("gptbot") ekrana çıkmaz.
		$kutuk = GEOSEO_Bot_Matrix::get( $token );
		$cikti[] = array(
			'ad'        => $m[0],
			'saglayici' => $m[1],
			'bot'       => $ajan ? $ajan['name'] : ( $kutuk ? $kutuk['name'] : $token ),
			'denendi'   => (bool) $ajan,
			'durum'     => $durum,
			'ton'       => isset( $tonlar[ $durum ] ) ? $tonlar[ $durum ] : 'info',
			'http'      => $ajan && ! empty( $ajan['status'] ) ? (int) $ajan['status'] : null,
			'kenar'     => $ajan && ! empty( $ajan['edge'] ) ? (string) $ajan['edge'] : '',
		);
	}
	return $cikti;
}

/** "Yapay zeka sitenizi okuyabiliyor mu?" kartı (erişim + JS'siz okunabilirlik). */
function geoseo_ui_access_card( array $snapshot ) {
	$render = isset( $snapshot['render'] ) ? $snapshot['render'] : array();
	// En yeni erişim sonucu: tam denetim ya da günlük bekçi (GEOSEO_Watch::latest_access).
	$erisim = GEOSEO_Watch::latest_access( $snapshot );
	$durum  = isset( $erisim['status'] ) ? $erisim['status'] : '';
	$kenar  = ! empty( $erisim['edge'] ) ? (string) $erisim['edge'] : '';
	?>
	<section class="gs-card gs-access">
		<div class="gs-card-head">
			<div>
				<h2><?php echo esc_html( geoseo_t( 'access.title' ) ); ?></h2>
				<p class="gs-sub"><?php echo esc_html( geoseo_t( 'access.sub' ) ); ?></p>
			</div>
		</div>
		<div class="gs-card-body">
			<?php
			/* Test koşamadıysa nedenini söyleriz; dört karo "henüz denenmedi"
			   der ama sebepsiz bırakılmaz. */
			if ( 'baseline_failed' === $durum ) :
				?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'access.notTested', array( 'code' => (int) $erisim['baseline'] ) ) ); ?></p>
			<?php elseif ( 'unreachable' === $durum ) : ?>
				<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'access.notTestedNet' ) ); ?></p>
			<?php endif; ?>
			<div class="gs-engines">
				<?php foreach ( geoseo_access_engines( $snapshot ) as $m ) : ?>
					<div class="gs-engine ton-<?php echo esc_attr( $m['ton'] ); ?>">
						<div class="ust">
							<span class="ad"><?php echo esc_html( $m['ad'] ); ?></span>
							<span class="nokta" aria-hidden="true"></span>
						</div>
						<span class="saglayici"><?php echo esc_html( $m['saglayici'] ); ?></span>
						<strong class="durum"><?php echo esc_html( geoseo_t( 'access.state.' . $m['durum'], array( 'edge' => $m['kenar'] ) ) ); ?></strong>
						<?php if ( $m['denendi'] ) : // "… kimliğiyle denendi" yalnız gerçekten denendiyse yazılır. ?>
							<span class="kunye">
								<?php echo esc_html( geoseo_t( 'access.tested', array( 'bot' => $m['bot'] ) ) ); ?>
								<?php if ( $m['http'] ) : ?>
									· <?php echo esc_html( 'HTTP ' . $m['http'] ); ?>
								<?php endif; ?>
							</span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="gs-render">
				<div>
					<strong><?php echo esc_html( geoseo_t( 'render.title' ) ); ?></strong>
					<p class="gs-sub"><?php echo esc_html( geoseo_t( 'render.sub' ) ); ?></p>
				</div>
				<?php if ( isset( $render['ortalama'] ) && null !== $render['ortalama'] ) : ?>
					<?php $pct = (int) $render['ortalama']; ?>
					<div class="gs-render-deger ton-<?php echo esc_attr( geoseo_grade_tone( $pct ) ); ?>">
						<span class="cubuk"><i style="width:<?php echo esc_attr( (string) $pct ); ?>%"></i></span>
						<span><?php echo esc_html( geoseo_t( 'render.value', array( 'pct' => $pct ) ) ); ?></span>
					</div>
				<?php else : ?>
					<span class="gs-sub"><?php echo esc_html( geoseo_t( in_array( $durum, array( 'baseline_failed', 'unreachable' ), true ) ? 'render.untestable' : 'render.none' ) ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( 'ok' === $durum ) : ?>
				<p class="gs-footnote">
					<?php
					echo esc_html(
						$kenar
							? geoseo_t( 'access.edgeNoteCdn', array( 'edge' => $kenar ) )
							: geoseo_t( 'access.edgeNote' )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Sıradaki işler: önce sunucu engelleri (en pahalı sessiz hata), sonra
 * JS'siz okunamayan metin, sonra denetim bulguları (hata > uyarı > bilgi,
 * eşitlikte etkilenen sayfa sayısı).
 *
 * @return array<int,array{ton:string,baslik:string,adet:?int,rehber:string}>
 */
function geoseo_top_actions( array $snapshot ) {
	$meta = include GEOSEO_DIR . 'generated/check-meta.php';
	$dil  = GEOSEO_I18n::lang();
	$isler = array();

	$erisim = GEOSEO_Watch::latest_access( $snapshot );
	$erisim = isset( $erisim['status'] ) ? $erisim : array( 'status' => '' );
	if ( 'baseline_failed' === $erisim['status'] || 'unreachable' === $erisim['status'] ) {
		$isler[] = array(
			'ton'    => 'warn',
			'baslik' => geoseo_t( 'access.notTestedTitle' ),
			'adet'   => null,
			'rehber' => 'unreachable' === $erisim['status']
				? geoseo_t( 'access.notTestedNet' )
				: geoseo_t( 'access.notTested', array( 'code' => (int) $erisim['baseline'] ) ),
			'sira'   => 1,
		);
	}
	/* Her hüküm kendi başlığını alır: "sunucu geri çeviriyor" yalnız 401/403
	   için doğrudur; zaman aşımı ya da kenar hizmetinin test isteğimizi
	   durdurması aynı cümleyle anlatılırsa kullanıcı yanlış yeri kurcalar. */
	$hukum = array(
		'engelli' => array( 'fail', 'actions.blocked', 'actions.blockedFix', 0 ),
		'kisitli' => array( 'warn', 'actions.throttled', 'actions.throttledFix', 1 ),
		'farkli'  => array( 'warn', 'actions.different', 'actions.differentFix', 1 ),
		'kenar'   => array( 'warn', 'actions.blockedEdge', 'actions.blockedEdgeFix', 1 ),
	);
	foreach ( geoseo_access_engines( $snapshot ) as $m ) {
		if ( ! isset( $hukum[ $m['durum'] ] ) ) {
			continue;
		}
		$h       = $hukum[ $m['durum'] ];
		$deger   = array( 'bot' => $m['bot'], 'edge' => $m['kenar'] );
		$isler[] = array(
			'ton'    => $h[0],
			'baslik' => geoseo_t( $h[1], $deger ),
			'adet'   => null,
			'rehber' => geoseo_t( $h[2], $deger ),
			'sira'   => $h[3],
		);
	}
	if ( isset( $snapshot['render']['ortalama'] ) && null !== $snapshot['render']['ortalama'] && (int) $snapshot['render']['ortalama'] < 80 ) {
		$isler[] = array(
			'ton'    => 'warn',
			'baslik' => geoseo_t( 'actions.render' ),
			'adet'   => null,
			'rehber' => geoseo_t( 'actions.renderFix' ),
			'sira'   => 1,
		);
	}
	$agirlik = array( 'bad' => 2, 'warn' => 3, 'notice' => 4 );
	$tonlar  = array( 'bad' => 'fail', 'warn' => 'warn', 'notice' => 'info' );
	foreach ( (array) ( isset( $snapshot['findings'] ) ? $snapshot['findings'] : array() ) as $anahtar => $b ) {
		if ( ! isset( $agirlik[ $b['status'] ] ) ) {
			continue;
		}
		$rehber_anahtar = 0 === strpos( $anahtar, 'sec.' ) ? 'fix.sec' : 'fix.' . $anahtar;
		$rehber         = geoseo_t( $rehber_anahtar );
		$isler[]        = array(
			'ton'    => $tonlar[ $b['status'] ],
			'baslik' => isset( $meta['checks'][ $anahtar ]['label'][ $dil ] ) ? $meta['checks'][ $anahtar ]['label'][ $dil ] : $anahtar,
			'adet'   => isset( $b['count'] ) ? (int) $b['count'] : null,
			'rehber' => $rehber === $rehber_anahtar ? '' : $rehber,
			'sira'   => $agirlik[ $b['status'] ] * 100000 - ( isset( $b['count'] ) ? (int) $b['count'] : 0 ),
		);
	}
	usort(
		$isler,
		function ( $a, $b ) {
			return $a['sira'] - $b['sira'];
		}
	);
	return $isler;
}

/** "Sıradaki işler" kartı. */
function geoseo_ui_actions_card( array $snapshot, $adet = 3 ) {
	$isler = geoseo_top_actions( $snapshot );
	?>
	<section class="gs-card">
		<div class="gs-card-head">
			<h2><?php echo esc_html( geoseo_t( 'actions.title' ) ); ?></h2>
			<?php if ( count( $isler ) > $adet ) : ?>
				<a class="gs-link" href="<?php echo esc_url( admin_url( 'admin.php?page=geoseo-audit' ) ); ?>">
					<?php echo esc_html( geoseo_t( 'actions.all', array( 'n' => number_format_i18n( count( $isler ) ) ) ) ); ?> →</a>
			<?php endif; ?>
		</div>
		<div class="gs-card-body">
			<?php if ( ! $isler ) : ?>
				<p class="gs-empty-ok"><span class="gs-check" aria-hidden="true"></span><?php echo esc_html( geoseo_t( 'actions.empty' ) ); ?></p>
			<?php else : ?>
				<ol class="gs-actions">
					<?php foreach ( array_slice( $isler, 0, $adet ) as $is ) : ?>
						<li class="ton-<?php echo esc_attr( $is['ton'] ); ?>">
							<div class="baslik">
								<strong><?php echo esc_html( $is['baslik'] ); ?></strong>
								<?php if ( null !== $is['adet'] ) : ?>
									<span class="gs-chip"><?php echo esc_html( geoseo_t( 'actions.pages', array( 'n' => number_format_i18n( $is['adet'] ) ) ) ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $is['rehber'] ) : ?>
								<p><?php echo esc_html( $is['rehber'] ); ?></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/** Kilometre taşları: kurulumdan ilk yapay zeka ziyaretçisine kadar. */
function geoseo_ui_milestones( array $snapshot ) {
	// İpucu metni bu kartta YOK: aynı cümle bot etkinliği kartında duruyor
	// (yazı anayasası: paragraf ile yanındaki liste aynı şeyi söylemez).
	$ilk   = GEOSEO_Bot_Logger::milestones();
	$kurul = (int) get_option( 'geoseo_installed_at', 0 );
	$ilk_kontrol = (int) get_option( 'geoseo_first_check', 0 );
	if ( ! $ilk_kontrol ) {
		// 1.1 öncesi kurulum: ilk kontrol ayrı yazılmamıştı, tarihçenin en eskisi en yakın tahmin.
		$gecmis      = get_option( 'geoseo_audit_history', array() );
		$ilk_kontrol = is_array( $gecmis ) && ! empty( $gecmis[0]['time'] ) ? (int) $gecmis[0]['time'] : ( isset( $snapshot['time'] ) ? (int) $snapshot['time'] : 0 );
	}
	$taslar = array(
		array( 'ms.installed', $kurul ),
		array( 'ms.checked', $ilk_kontrol ),
		array( 'ms.firstBot', $ilk['bot'] ),
		array( 'ms.firstFetch', $ilk['fetch'] ),
		array( 'ms.firstVisitor', $ilk['visitor'] ),
	);
	?>
	<section class="gs-card">
		<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'ms.title' ) ); ?></h2></div>
		<div class="gs-card-body">
			<ol class="gs-milestones">
				<?php
				$bekleyen_ilk = true;
				foreach ( $taslar as $t ) :
					$tamam = ! empty( $t[1] ) || ( 'ms.installed' === $t[0] );
					$sinif = $tamam ? 'tamam' : ( $bekleyen_ilk ? 'sirada' : '' );
					if ( ! $tamam ) {
						$bekleyen_ilk = false;
					}
					?>
					<li class="<?php echo esc_attr( $sinif ); ?>">
						<span class="isaret" aria-hidden="true"></span>
						<span class="ad"><?php echo esc_html( geoseo_t( $t[0] ) ); ?></span>
						<span class="zaman">
							<?php
							if ( ! empty( $t[1] ) ) {
								echo esc_html( geoseo_tarih( (int) $t[1], false ) );
							} elseif ( ! $tamam ) {
								echo esc_html( geoseo_t( 'ms.waiting' ) );
							}
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
}

/**
 * Kıyas çipi: bu dönem ile önceki dönem. Önceki dönem 0 ise yüzde
 * HESAPLANMAZ (sıfırdan büyümenin yüzdesi anlamsızdır, "+∞%" ya da uydurma
 * bir sayı yazılmaz); yerine "önceki 7 gün N" yazılır.
 */
function geoseo_ui_delta( $bu, $onceki ) {
	$bu     = (int) $bu;
	$onceki = (int) $onceki;
	if ( $onceki <= 0 ) {
		echo '<span class="gs-kpi-alt">' . esc_html( geoseo_t( 'kpi.prevZero', array( 'n' => number_format_i18n( $onceki ) ) ) ) . '</span>';
		return;
	}
	$yuzde = (int) round( ( $bu - $onceki ) * 100 / $onceki );
	$yon   = $yuzde > 0 ? 'artis' : ( $yuzde < 0 ? 'dusus' : 'sabit' );
	echo '<span class="gs-kpi-alt"><span class="gs-delta ' . esc_attr( $yon ) . '">'
		. esc_html( ( $yuzde > 0 ? '+' : '' ) . number_format_i18n( $yuzde ) . '%' ) . '</span> '
		. esc_html( geoseo_t( 'kpi.vsPrev' ) ) . '</span>';
}

/** Pano gösterge şeridi: puan + son 7 günün üç ölçüsü, kıyaslı. */
function geoseo_ui_kpis( array $snapshot ) {
	$bu     = GEOSEO_Bot_Logger::window_summary( 7, 0 );
	$onceki = GEOSEO_Bot_Logger::window_summary( 14, 7 );
	$gecmis = get_option( 'geoseo_audit_history', array() );
	$gecmis = is_array( $gecmis ) ? array_values( $gecmis ) : array();
	$n      = count( $gecmis );
	?>
	<div class="gs-kpis">
		<div class="gs-kpi">
			<span class="gs-kpi-ad"><?php echo esc_html( geoseo_t( 'kpi.score' ) ); ?></span>
			<span class="gs-kpi-deger"><?php echo esc_html( (string) (int) $snapshot['overall'] ); ?><small>/100</small></span>
			<?php
			if ( $n >= 2 && isset( $gecmis[ $n - 2 ]['overall'] ) ) {
				$fark = (int) $gecmis[ $n - 1 ]['overall'] - (int) $gecmis[ $n - 2 ]['overall'];
				$yon  = $fark > 0 ? 'artis' : ( $fark < 0 ? 'dusus' : 'sabit' );
				echo '<span class="gs-kpi-alt"><span class="gs-delta ' . esc_attr( $yon ) . '">'
					. esc_html( ( $fark > 0 ? '+' : '' ) . number_format_i18n( $fark ) ) . '</span> '
					. esc_html( geoseo_t( 'kpi.scoreVs' ) ) . '</span>';
			} else {
				echo '<span class="gs-kpi-alt">' . esc_html( geoseo_t( 'kpi.scoreFirst' ) ) . '</span>';
			}
			?>
		</div>
		<?php
		$kutular = array(
			array( 'bot', 'kpi.visits', $bu['ai'], $onceki['ai'] ),
			array( 'user', 'kpi.visitors', $bu['referral'], $onceki['referral'] ),
			array( 'pages', 'kpi.pages', $bu['pages'], $onceki['pages'] ),
		);
		foreach ( $kutular as $k ) :
			?>
			<div class="gs-kpi">
				<span class="gs-kpi-ad"><?php echo esc_html( geoseo_t( $k[1] ) ); ?> <em><?php echo esc_html( geoseo_t( 'kpi.last7' ) ); ?></em></span>
				<span class="gs-kpi-deger"><?php echo esc_html( number_format_i18n( (int) $k[2] ) ); ?></span>
				<?php geoseo_ui_delta( $k[2], $k[3] ); ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Günlük yapay zeka botu ziyareti (grafik verisi). Yalnız yapay zeka
 * kategorileri; arama botları grafiğe girmez (alt başlık bunu söyler).
 * Gün sınırı tablo ile aynı: UTC.
 *
 * @return array<int,array{x:string,t:string,n:int}> x: kısa etiket, t: tam tarih.
 */
function geoseo_ai_daily( $gun = 30 ) {
	$seri = array();
	for ( $i = $gun - 1; $i >= 0; $i-- ) {
		$seri[ gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
	}
	foreach ( GEOSEO_Bot_Logger::daily_series( $gun ) as $satir ) {
		if ( isset( $seri[ $satir['gun'] ] ) && in_array( $satir['category'], array( 'ai-egitim', 'ai-arama', 'ai-kullanici' ), true ) ) {
			$seri[ $satir['gun'] ] += (int) $satir['adet'];
		}
	}
	$cikti = array();
	foreach ( $seri as $g => $adet ) {
		$an      = strtotime( $g . ' 12:00:00 UTC' );
		$cikti[] = array(
			'x' => wp_date( 'j M', $an ),
			't' => wp_date( (string) get_option( 'date_format', 'Y-m-d' ), $an ),
			'n' => $adet,
		);
	}
	return $cikti;
}

/**
 * Tanıtım turu adımları (1.1). Her adımın "canli" satırı bu sitenin GERÇEK
 * verisidir; veri yoksa ya da kesin değilse satır boş kalır ve basılmaz.
 *
 * @param string $tur      'full' (beş adım) ya da 'new' (1.0'dan gelene üç adım).
 * @param array  $snapshot Son denetim.
 * @param array  $botlar   GEOSEO_Bot_Logger::bot_summary( 30 ) (süzülmemiş).
 * @return array<int,array{ikon:string,baslik:string,govde:string,canli:string,not:string,sayfa:string,sayfa_ad:string}>
 */
function geoseo_tour_steps( $tur, array $snapshot, array $botlar ) {
	$toplam = number_format_i18n( count( GEOSEO_Bot_Matrix::crawlers() ) + GEOSEO_Crawlers::acik_sayi() );

	// Son 30 günde gelen farklı tarayıcı: belgeli ajanlar (ziyaretçi satırları
	// hariç) + açık liste ve izleme listesi (günlük özet).
	$gelen = array();
	foreach ( $botlar as $b ) {
		if ( 'referral' !== $b['category'] ) {
			$gelen[ 'b:' . strtolower( $b['bot'] ) ] = 1;
		}
	}
	foreach ( array_keys( GEOSEO_Crawlers::ozet( 30 ) ) as $k ) {
		$gelen[ 'c:' . $k ] = 1;
	}
	$gelen       = count( $gelen );
	$canli_gelen = $gelen ? geoseo_t( 'tour.3.live', array( 'n' => number_format_i18n( $gelen ) ) ) : '';

	// Mail durumu: ayardan; alıcı WordPress yönetici adresi.
	$canli_mail = geoseo_t(
		'tour.5.live',
		array(
			'alert'  => geoseo_t( GEOSEO_Settings::get( 'alert_email' ) ? 'tour.on' : 'tour.off' ),
			'digest' => geoseo_t( GEOSEO_Settings::get( 'digest' ) ? 'tour.on' : 'tour.off' ),
			'email'  => GEOSEO_Mailer::recipient(),
		)
	);

	$adim = function ( $ikon, $baslik, $govde, $canli, $sayfa, $sayfa_ad, $not = '' ) {
		return array(
			'ikon'     => $ikon,
			'baslik'   => $baslik,
			'govde'    => $govde,
			'canli'    => $canli,
			'not'      => $not,
			'sayfa'    => $sayfa,
			'sayfa_ad' => $sayfa_ad,
		);
	};

	if ( 'new' === $tur ) {
		return array(
			$adim( 'bot', geoseo_t( 'tour.3.title', array( 'total' => $toplam ) ), geoseo_t( 'new.1.body', array( 'total' => $toplam ) ), $canli_gelen, 'geoseo-crawlers', geoseo_t( 'crawl.menu' ) ),
			$adim( 'mail', geoseo_t( 'new.2.title' ), geoseo_t( 'new.2.body' ), $canli_mail, 'geoseo-settings', geoseo_t( 'menu.settings' ) ),
			$adim( 'grid', geoseo_t( 'new.3.title' ), geoseo_t( 'new.3.body' ), '', 'geoseo-settings', geoseo_t( 'menu.settings' ), geoseo_t( 'new.3.fix' ) ),
		);
	}

	// Puan: denetim koştuysa.
	$canli_puan = isset( $snapshot['overall'] ) && '' !== $snapshot['overall']
		? geoseo_t(
			'tour.1.live',
			array(
				'score' => (int) $snapshot['overall'],
				'grade' => geoseo_grade_label( isset( $snapshot['grade'] ) ? $snapshot['grade'] : '' ),
			)
		)
		: '';

	/* Erişim: yalnız dört motorun sonucu da KESİNSE. "Denenmedi", "test
	   edilemedi" ve "kenar" (CDN test isteğimizi durdurdu) bilinmiyor demektir;
	   "okuyamıyor" diye sayılırsa yanlış olur. */
	$motorlar = geoseo_access_engines( $snapshot );
	$kesin    = true;
	$sorunsuz = 0;
	foreach ( $motorlar as $m ) {
		if ( in_array( $m['durum'], array( 'unknown', 'untestable', 'kenar' ), true ) ) {
			$kesin = false;
		}
		if ( 'ok' === $m['durum'] ) {
			$sorunsuz++;
		}
	}
	$canli_erisim = $kesin && $motorlar
		? geoseo_t(
			count( $motorlar ) === $sorunsuz ? 'tour.2.liveAll' : 'tour.2.live',
			array(
				'ok' => number_format_i18n( $sorunsuz ),
				'n'  => number_format_i18n( count( $motorlar ) ),
			)
		)
		: '';

	$is       = count( geoseo_top_actions( $snapshot ) );
	$canli_is = $is ? geoseo_t( 'tour.4.live', array( 'n' => number_format_i18n( $is ) ) ) : geoseo_t( 'tour.4.liveNone' );

	return array(
		$adim( 'grid', geoseo_t( 'tour.1.title' ), geoseo_t( 'tour.1.body' ), $canli_puan, '', '' ),
		$adim( 'radar', geoseo_t( 'tour.2.title' ), geoseo_t( 'tour.2.body' ), $canli_erisim, 'geoseo-visibility', geoseo_t( 'geo.title' ) ),
		$adim( 'bot', geoseo_t( 'tour.3.title', array( 'total' => $toplam ) ), geoseo_t( 'tour.3.body', array( 'total' => $toplam ) ), $canli_gelen, 'geoseo-crawlers', geoseo_t( 'crawl.menu' ) ),
		$adim( 'clipboard', geoseo_t( 'tour.4.title' ), geoseo_t( 'tour.4.body' ), $canli_is, 'geoseo-audit', geoseo_t( 'menu.audit' ) ),
		$adim( 'mail', geoseo_t( 'tour.5.title' ), geoseo_t( 'tour.5.body' ), $canli_mail, 'geoseo-settings', geoseo_t( 'menu.settings' ) ),
	);
}

/**
 * Tanıtım turu diyaloğu (yerel <dialog>; dış kütüphane yok). Klavye: Esc
 * kapatır, sağ/sol ok adım değiştirir. $otomatik ise pano açılınca kendiliğinden
 * açılır ve kullanıcı için "görüldü" işaretlenir.
 */
function geoseo_ui_tour( $tur, array $snapshot, array $botlar, $otomatik ) {
	$adimlar = geoseo_tour_steps( $tur, $snapshot, $botlar );
	$n       = count( $adimlar );
	$ust     = 'new' === $tur ? geoseo_t( 'new.kicker' ) : geoseo_t( 'tour.welcome' );
	?>
	<dialog class="gs-tour" data-gs-tour="<?php echo esc_attr( $tur ); ?>" <?php echo $otomatik ? 'data-gs-tour-auto' : ''; ?>
		aria-labelledby="gs-tour-<?php echo esc_attr( $tur ); ?>-0"
		data-gs-tour-sayac="<?php echo esc_attr( geoseo_t( 'tour.step' ) ); ?>">
		<button type="button" class="gs-tour-x" data-gs-tour-close aria-label="<?php echo esc_attr( geoseo_t( 'common.close' ) ); ?>">&times;</button>
		<p class="gs-tour-ust"><?php echo esc_html( $ust ); ?></p>
		<?php foreach ( $adimlar as $i => $a ) : ?>
			<section class="gs-tour-adim" <?php echo $i ? 'hidden' : ''; ?> aria-labelledby="gs-tour-<?php echo esc_attr( $tur . '-' . $i ); ?>">
				<div class="gs-tour-no" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></div>
				<div class="gs-tour-metin">
					<h2 id="gs-tour-<?php echo esc_attr( $tur . '-' . $i ); ?>"><?php echo esc_html( $a['baslik'] ); ?></h2>
					<p><?php echo esc_html( $a['govde'] ); ?></p>
					<?php if ( '' !== $a['canli'] ) : ?>
						<p class="gs-tour-canli"><span class="etiket"><?php echo esc_html( geoseo_t( 'tour.liveTag' ) ); ?></span><span><?php echo esc_html( $a['canli'] ); ?></span></p>
					<?php endif; ?>
					<?php if ( '' !== $a['not'] ) : ?>
						<p class="gs-tour-not"><?php echo esc_html( $a['not'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $a['sayfa'] ) : ?>
						<a class="gs-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $a['sayfa'] ) ); ?>"><?php echo esc_html( geoseo_t( 'tour.open', array( 'page' => $a['sayfa_ad'] ) ) ); ?> &rarr;</a>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
		<footer class="gs-tour-alt">
			<div class="gs-tour-noktalar" aria-hidden="true">
				<?php for ( $i = 0; $i < $n; $i++ ) : ?>
					<span class="<?php echo 0 === $i ? 'aktif' : ''; ?>"></span>
				<?php endfor; ?>
			</div>
			<span class="gs-tour-sayac" data-gs-tour-yazi aria-live="polite"><?php echo esc_html( geoseo_t( 'tour.step', array( 'i' => number_format_i18n( 1 ), 'n' => number_format_i18n( $n ) ) ) ); ?></span>
			<div class="gs-tour-dugmeler">
				<button type="button" class="gs-btn golge kucuk" data-gs-tour-close data-gs-tour-gec><?php echo esc_html( geoseo_t( 'tour.skip' ) ); ?></button>
				<button type="button" class="gs-btn golge" data-gs-tour-geri hidden><?php echo esc_html( geoseo_t( 'common.back' ) ); ?></button>
				<button type="button" class="gs-btn birincil" data-gs-tour-ileri data-bitir="<?php echo esc_attr( geoseo_t( 'common.finish' ) ); ?>" data-ileri="<?php echo esc_attr( geoseo_t( 'common.next' ) ); ?>"><?php echo esc_html( 1 === $n ? geoseo_t( 'common.finish' ) : geoseo_t( 'common.next' ) ); ?></button>
			</div>
		</footer>
	</dialog>
	<?php
}
