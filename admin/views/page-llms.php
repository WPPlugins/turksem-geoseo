<?php
// GEOSEO llms.txt sayfası — taslak düzenleyici + öz-denetim notu + DÜRÜST NOT.
// Dürüst not pazarlık konusu değildir: rakiplerin sattığı hype'ı biz satmayız;
// kanıt durumu kullanıcının gözünün önünde durur (marka farkı).
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- görünüm dosyası: GEOSEO_Admin::view() içinden method kapsamında include edilir, değişkenler global değildir.


/** @var string $govde @var bool $yayinda @var string $not @var bool $fiziksel */
?>
<div class="wrap geoseo">
	<?php geoseo_ui_header( 'geoseo-llms' ); ?>
	<h1><?php echo esc_html( geoseo_t( 'llms.title' ) ); ?></h1>
	<p class="gs-sub"><?php echo esc_html( geoseo_t( 'llms.sub' ) ); ?></p>

	<p class="gs-note durust"><?php echo esc_html( geoseo_t( 'llms.honest' ) ); ?></p>
	<?php if ( $fiziksel ) : ?>
		<p class="gs-note uyari"><?php echo esc_html( geoseo_t( 'llms.physicalFile' ) ); ?></p>
	<?php endif; ?>

	<div class="gs-card" data-gs-llms>
		<div class="gs-card-head">
			<h2><?php echo esc_html( geoseo_t( 'llms.draft' ) ); ?></h2>
			<span>
				<span class="gs-badge indigo"><?php echo esc_html( geoseo_t( 'llms.selfGrade', array( 'grade' => $not ) ) ); ?></span>
				<?php if ( $yayinda ) : ?>
					<span class="gs-badge ok"><?php echo esc_html( geoseo_t( 'llms.published', array( 'url' => home_url( '/llms.txt' ) ) ) ); ?></span>
				<?php endif; ?>
			</span>
		</div>
		<div class="gs-card-body">
			<textarea class="gs-textarea" name="body"><?php echo esc_textarea( $govde ); ?></textarea>
			<p style="margin-top:12px">
				<button type="button" class="gs-btn birincil" data-gs-llms-action="publish"><?php echo esc_html( geoseo_t( 'llms.publish' ) ); ?></button>
				<?php if ( $yayinda ) : ?>
					<button type="button" class="gs-btn golge" data-gs-llms-action="unpublish"><?php echo esc_html( geoseo_t( 'llms.unpublish' ) ); ?></button>
				<?php endif; ?>
				<span data-gs-notice role="status" style="display:none" class="gs-badge ok"></span>
			</p>
		</div>
	</div>
</div>
