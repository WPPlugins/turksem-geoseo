<?php
/**
 * GEOSEO AI Erişim Matrisi.
 *
 * Kütükteki her satır sağlayıcısının belgesine dayanır ve kaynağı yanında
 * durur. Rakip listelerdeki şişirme (var olmayan bot adları) burada yok;
 * sayı yerine doğrulanabilirlik satıyoruz.
 *
 * ÜÇ KATEGORİ HATASI BURADA DÜZELTİLİR:
 * 1. Google-Extended ve Applebot-Extended TARAYICI DEĞİLDİR. Hiç istek
 *    yapmazlar, bot tablosunda asla görünmezler; yalnız alınmış içeriğin
 *    sonradan nasıl kullanılacağını söylerler. Ayrı bölümde, ayrı notla.
 * 2. Kullanıcı tetiklemeli getiriciler (ChatGPT-User, Perplexity-User,
 *    Meta-ExternalFetcher) sağlayıcılarının KENDİ belgesine göre robots.txt
 *    kuralını uygulamayabilir. "Engelle" demek onları durdurmayabilir ve
 *    kullanıcı bunu ÖNCEDEN bilmelidir.
 * 3. Arama botunu engellemek görünürlüğü kapatır; eğitim botunu engellemek
 *    meşru bir tercihtir. İkisi aynı dille anlatılmaz.
 */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var array $gruplar @var array $kurallar @var bool $fiziksel */

$aciklama = array(
	'arama'        => 'ai.searchWarning',
	'ai-arama'     => 'ai.aiSearchNote',
	'ai-egitim'    => 'ai.trainingNote',
	'ai-kullanici' => 'geo.ignoresRobots',
);
// Sıra kasıtlı: görünürlüğü besleyenler önce, jetonlar en sonda.
$sira = array( 'arama', 'ai-arama', 'ai-egitim', 'ai-kullanici', 'jeton' );
?>
<div class="wrap geoseo">
	<h1><?php echo esc_html( geoseo_t( 'ai.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'ai.sub' ) ); ?></p>

	<?php if ( $fiziksel ) : ?>
		<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'ai.physicalRobots' ) ); ?></p>
	<?php endif; ?>
	<p class="gs-note"><?php echo esc_html( geoseo_t( 'ai.managedBlock' ) ); ?></p>
	<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'geo.listNote' ) ); ?></p>

	<form data-gs-matrix>
		<?php foreach ( $sira as $kategori ) : ?>
			<?php if ( empty( $gruplar[ $kategori ] ) ) { continue; } ?>
			<div class="gs-card">
				<div class="gs-card-head"><h2><?php echo esc_html( geoseo_t( 'botcat.' . $kategori ) ); ?></h2></div>
				<div class="gs-card-body">
					<?php if ( 'jeton' === $kategori ) : ?>
						<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'geo.tokenNote' ) ); ?></p>
					<?php elseif ( isset( $aciklama[ $kategori ] ) ) : ?>
						<p class="gs-sub"><?php echo esc_html( geoseo_t( $aciklama[ $kategori ] ) ); ?></p>
					<?php endif; ?>

					<?php foreach ( $gruplar[ $kategori ] as $ajan ) : ?>
						<?php $secili = isset( $kurallar[ $ajan['token'] ] ) ? $kurallar[ $ajan['token'] ] : 'default'; ?>
						<div class="gs-matrix-row">
							<span>
								<?php echo esc_html( $ajan['name'] ); ?>
								<span class="gs-sub"><?php echo esc_html( $ajan['vendor'] ); ?>
									<?php if ( $ajan['docs'] ) : ?>
										· <a href="<?php echo esc_url( $ajan['docs'] ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php echo esc_html( geoseo_t( 'geo.docsLink' ) ); ?></a>
									<?php else : ?>
										· <?php echo esc_html( geoseo_t( 'geo.noDocs' ) ); ?>
									<?php endif; ?>
								</span>
							</span>
							<select data-bot="<?php echo esc_attr( $ajan['token'] ); ?>">
								<option value="default" <?php selected( 'default', $secili ); ?>><?php echo esc_html( geoseo_t( 'ai.allow' ) ); ?></option>
								<option value="allow" <?php selected( 'allow', $secili ); ?>><?php echo esc_html( geoseo_t( 'ai.allow' ) . ' (robots.txt)' ); ?></option>
								<option value="block" <?php selected( 'block', $secili ); ?>><?php echo esc_html( geoseo_t( 'ai.block' ) ); ?></option>
							</select>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endforeach; ?>
		<p><button type="submit" class="gs-btn birincil"><?php echo esc_html( geoseo_t( 'common.save' ) ); ?></button>
		<span data-gs-notice style="display:none" class="gs-badge ok"></span></p>
	</form>
</div>
