<?php
/**
 * GEOSEO — boş durum çizimleri (elle çizilmiş satır içi SVG, site çizgi dili).
 *
 * NEDEN SVG: önceki dört webp yapay zeka üretimiydi (stüdyo render) ve taze
 * kurulumda dört ekranın dördü boş durum gösterdiğinden ilk izlenim "yapay
 * zeka işi" oluyordu (sahip geri bildirimi 2026-08-21). Sitenin asıl görsel
 * dili çizgi illüstrasyondur; stüdyo render üslubu sahip kararıyla /tools
 * kartlarına kısıtlıdır. Çizimler artık koddadır: dosya yok, istek yok.
 *
 * Kurallar (docs/gorsel-tasarim.md): beyaz zemin, ince mürekkep çizgisi,
 * TEK indigo vurgu #282d79, dış çerçeve/jenerik süsleme YOK; animasyon
 * çizimin İÇİNDE yaşar (yalnız CSS; prefers-reduced-motion'da durur).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Boş durum çizimini basar. Tüm işaretleme statik ve elle yazılmıştır;
 * değişken içermez.
 *
 * @param string $ad    bots|brain|audit|wizard.
 * @param bool   $genis Geniş boy (240px) için true.
 */
function geoseo_illus( $ad, $genis = false ) {
	$sinif = $genis ? 'gs-illus genis' : 'gs-illus';
	switch ( $ad ) {
		case 'bots':
			// Radar dinliyor: küçük bot sinyal yayar, çanak ona dönüktür.
			?>
			<svg class="<?php echo esc_attr( $sinif ); ?>" viewBox="0 0 120 120" fill="none" aria-hidden="true">
				<g stroke="#1b2025" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M46 38 76 68"/>
					<path d="M46 38a22 22 0 0 0 30 30"/>
					<path d="M50 64v32M42 96h16"/>
					<rect x="86" y="16" width="14" height="11" rx="3"/>
					<path d="M93 16v-5"/>
					<circle cx="93" cy="9.5" r="1.5" fill="#1b2025"/>
					<circle cx="90.5" cy="21.5" r="1.3" fill="#1b2025" stroke="none"/>
					<circle cx="96.5" cy="21.5" r="1.3" fill="#1b2025" stroke="none"/>
				</g>
				<g class="akan" stroke="#282d79" stroke-width="2" stroke-linecap="round">
					<path d="M79 31a14 14 0 0 1 3-18"/>
					<path d="M71 37a23 23 0 0 1 5-30"/>
					<path d="M64 42a30 30 0 0 1 7-38"/>
				</g>
			</svg>
			<?php
			break;

		case 'brain':
			// Bağlı değil: yapay zeka çipi fişe uzanır, priz bekler, kıvılcım gidip gelir.
			?>
			<svg class="<?php echo esc_attr( $sinif ); ?>" viewBox="0 0 120 120" fill="none" aria-hidden="true">
				<g stroke="#1b2025" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<rect x="20" y="30" width="40" height="36" rx="8"/>
					<path d="M30 44h8v12h10M38 44v-8h6"/>
					<circle cx="48" cy="56" r="1.6" fill="#1b2025" stroke="none"/>
					<circle cx="44" cy="36" r="1.6" fill="#1b2025" stroke="none"/>
					<path d="M20 38h-6M20 48h-6M20 58h-6"/>
					<path d="M60 48c14 0 10 26 22 26"/>
					<rect x="106" y="62" width="12" height="24" rx="4"/>
					<circle cx="112" cy="71" r="1.6" fill="#1b2025" stroke="none"/>
					<circle cx="112" cy="79" r="1.6" fill="#1b2025" stroke="none"/>
				</g>
				<g stroke="#282d79" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<rect x="82" y="68" width="12" height="12" rx="3"/>
					<path d="M94 71h6M94 77h6"/>
				</g>
				<g class="nabiz" fill="#282d79">
					<circle cx="102.5" cy="71" r="1.4"/>
					<circle cx="103.5" cy="78" r="1.4"/>
				</g>
			</svg>
			<?php
			break;

		case 'audit':
			// İlk denetim bekliyor: panoda boş kutular, büyüteç işe hazır.
			?>
			<svg class="<?php echo esc_attr( $sinif ); ?>" viewBox="0 0 120 120" fill="none" aria-hidden="true">
				<g stroke="#1b2025" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<rect x="34" y="18" width="48" height="82" rx="7"/>
					<rect x="50" y="12" width="16" height="11" rx="4"/>
					<rect x="42" y="34" width="9" height="9" rx="2"/>
					<path d="M44 38.5 46 41l3.5-5"/>
					<path d="M56 38.5h18"/>
					<rect x="42" y="52" width="9" height="9" rx="2"/>
					<path d="M56 56.5h18"/>
					<rect x="42" y="70" width="9" height="9" rx="2"/>
					<path d="M56 74.5h14"/>
				</g>
				<g stroke="#282d79" stroke-width="2.2" stroke-linecap="round">
					<circle cx="84" cy="84" r="13"/>
					<path d="m93.5 93.5 10.5 10.5"/>
				</g>
			</svg>
			<?php
			break;

		case 'wizard':
			// Yol başlıyor: başlangıç noktasından bayrağa kesikli patika.
			?>
			<svg class="<?php echo esc_attr( $sinif ); ?>" viewBox="0 0 120 120" fill="none" aria-hidden="true">
				<g stroke="#1b2025" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="20" cy="100" r="3" fill="#1b2025" stroke="none"/>
					<path class="akan" d="M20 100c24-8 10-34 36-42s18-24 36-32"/>
					<path d="M92 26V8"/>
				</g>
				<path d="M92 9l17 5.5L92 20Z" fill="#282d79"/>
			</svg>
			<?php
			break;
	}
}
