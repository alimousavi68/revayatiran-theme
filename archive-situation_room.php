<?php
/**
 * آرشیو اختصاصی اتاق وضعیت (Situation Room Hub)
 *
 * @package RevayatIran
 * @version 2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// اعمال کلاس تم دارک یکپارچه به هدر و بادی در این صفحه
add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'situation-room-archive-view';
		return $classes;
	}
);

get_header();

// تابع تبدیل ارقام انگلیسی به فارسی
$to_fa = static function ( $value ) {
	return function_exists( 'revayat_en2fa' ) ? revayat_en2fa( (string) $value ) : (string) $value;
};

// دریافت تنظیمات سفارشی‌سازی هر بخش (Customizer)
$sr_topbar_enabled     = (bool) revayat_sr_setting( 'topbar_enabled' );
$sr_hero_enabled       = (bool) revayat_sr_setting( 'hero_enabled' );
$sr_monitoring_enabled = (bool) revayat_sr_setting( 'monitoring_enabled' );
$sr_foresight_enabled  = (bool) revayat_sr_setting( 'foresight_enabled' );
$sr_strategic_enabled  = (bool) revayat_sr_setting( 'strategic_enabled' );
$sr_dossier_enabled    = (bool) revayat_sr_setting( 'dossier_enabled' );

$hero_slides_count    = max( 1, (int) revayat_sr_setting( 'hero_slides_count' ) );
$hero_pulses_count    = max( 0, (int) revayat_sr_setting( 'hero_pulses_count' ) );
$hero_autoplay_ms     = max( 0, (int) revayat_sr_setting( 'hero_autoplay_ms' ) );
$monitoring_count     = max( 1, (int) revayat_sr_setting( 'monitoring_count' ) );
$monitoring_autoplay  = max( 0, (int) revayat_sr_setting( 'monitoring_autoplay_ms' ) );
$foresight_count      = max( 1, (int) revayat_sr_setting( 'foresight_count' ) );
$strategic_count      = max( 1, (int) revayat_sr_setting( 'strategic_count' ) );
$dossier_notes_count  = max( 1, (int) revayat_sr_setting( 'dossier_notes_count' ) );

// تابع کمکی برای استخراج تصویر شاخص واقعی یا پلیس‌هولدر بومی بدون داده ساختگی
$get_post_image = static function ( WP_Post $post_obj ): string {
	if ( has_post_thumbnail( $post_obj->ID ) ) {
		$thumb = get_the_post_thumbnail_url( $post_obj->ID, 'large' );
		if ( ! empty( $thumb ) ) {
			return set_url_scheme( $thumb, 'https' );
		}
	}

	if ( 'situation_room' === $post_obj->post_type && function_exists( 'revayat_get_situation_fallback_media' ) ) {
		$media = revayat_get_situation_fallback_media(
			array(
				'title' => $post_obj->post_title,
				'meta'  => array(
					'bulletin_type' => (string) get_post_meta( $post_obj->ID, '_revayat_bulletin_type', true ),
				),
			)
		);
		if ( ! empty( $media['url'] ) ) {
			return set_url_scheme( $media['url'], 'https' );
		}
	}

	$placeholder = function_exists( 'revayat_get_placeholder_url' )
		? revayat_get_placeholder_url( 'news' )
		: ( get_template_directory_uri() . '/assets/images/placeholders/placeholder-news.svg' );

	return set_url_scheme( $placeholder, 'https' );
};

// تابع کمکی برای استخراج تاریخ انتشار واقعی پست به ارقام فارسی
$get_post_date = static function ( WP_Post $post_obj ) use ( $to_fa ): string {
	return $to_fa( get_the_date( '', $post_obj ) );
};

// رندر یکنواخت حالت خالی واقعی در نبود داده منتشرشده
$render_sr_empty_state = static function ( string $message ): void {
	?>
	<div class="sr-empty-state" role="status">
		<div class="sr-empty-state__icon" aria-hidden="true">
			<i class="ph ph-file-dashed"></i>
		</div>
		<p class="sr-empty-state__text"><?php echo esc_html( $message ); ?></p>
	</div>
	<?php
};

// ── آماده‌سازی داده‌های واقعی بخش‌های پنج‌گانه بدون نمایش نام نویسنده و متعلقات آن ──

// ۱. هیرو: اسلایدهای اصلی + ۱ تحلیل دوم + پالس‌های سریع
$hero_pool        = $sr_hero_enabled ? revayat_sr_query_section_posts( 'hero', $hero_slides_count + 1 + $hero_pulses_count ) : array();
$hero_slides_data = array();
$hero_slide_slice = array_slice( $hero_pool, 0, $hero_slides_count );
foreach ( $hero_slide_slice as $h_post ) {
	if ( ! $h_post instanceof WP_Post ) {
		continue;
	}
	$hero_slides_data[] = array(
		'title'   => $h_post->post_title,
		'excerpt' => ! empty( $h_post->post_excerpt ) ? $h_post->post_excerpt : wp_trim_words( wp_strip_all_tags( $h_post->post_content ), 24 ),
		'date'    => $get_post_date( $h_post ),
		'image'   => $get_post_image( $h_post ),
		'url'     => get_permalink( $h_post->ID ),
	);
}

$sub_index    = count( $hero_slides_data );
$sub_post     = ( $sub_index > 0 && isset( $hero_pool[ $sub_index ] ) && $hero_pool[ $sub_index ] instanceof WP_Post ) ? $hero_pool[ $sub_index ] : null;
$sub_featured = null;
if ( $sub_post instanceof WP_Post ) {
	$sub_featured = array(
		'title' => $sub_post->post_title,
		'date'  => $get_post_date( $sub_post ),
		'image' => $get_post_image( $sub_post ),
		'url'   => get_permalink( $sub_post->ID ),
	);
}

$hero_pulses = array();
if ( $sub_featured && $hero_pulses_count > 0 ) {
	$pulse_slice = array_slice( $hero_pool, $sub_index + 1, $hero_pulses_count );
	foreach ( $pulse_slice as $p_post ) {
		if ( ! $p_post instanceof WP_Post ) {
			continue;
		}
		$hero_pulses[] = array(
			'title' => $p_post->post_title,
			'date'  => $get_post_date( $p_post ),
			'image' => $get_post_image( $p_post ),
			'url'   => get_permalink( $p_post->ID ),
		);
	}
}

// ۲. دیده‌بان: فقط مطالب واقعی منتشرشده
$monitoring_posts = $sr_monitoring_enabled ? revayat_sr_query_section_posts( 'monitoring', $monitoring_count ) : array();
$monitoring_cards = array();
foreach ( $monitoring_posts as $m_post ) {
	if ( ! $m_post instanceof WP_Post ) {
		continue;
	}
	$monitoring_cards[] = array(
		'title'   => $m_post->post_title,
		'excerpt' => ! empty( $m_post->post_excerpt ) ? $m_post->post_excerpt : wp_trim_words( wp_strip_all_tags( $m_post->post_content ), 18 ),
		'date'    => $get_post_date( $m_post ),
		'image'   => $get_post_image( $m_post ),
		'url'     => get_permalink( $m_post->ID ),
	);
}

// ۳. آینده‌نگاری: فقط مطالب و سناریوهای واقعی منتشرشده
$foresight_posts = $sr_foresight_enabled ? revayat_sr_query_section_posts( 'foresight', $foresight_count ) : array();
$foresight_items = array();
foreach ( $foresight_posts as $f_post ) {
	if ( ! $f_post instanceof WP_Post ) {
		continue;
	}
	$b_sc              = trim( (string) get_post_meta( $f_post->ID, '_revayat_scenario_baseline', true ) );
	$a_sc              = trim( (string) get_post_meta( $f_post->ID, '_revayat_scenario_alternative', true ) );
	$h_sc              = trim( (string) get_post_meta( $f_post->ID, '_revayat_scenario_horizon', true ) );
	$foresight_items[] = array(
		'title'       => $f_post->post_title,
		'excerpt'     => ! empty( $f_post->post_excerpt ) ? $f_post->post_excerpt : wp_trim_words( wp_strip_all_tags( $f_post->post_content ), 22 ),
		'baseline'    => $b_sc,
		'alternative' => $a_sc,
		'horizon'     => '' !== $h_sc ? $to_fa( $h_sc ) : $get_post_date( $f_post ),
		'image'       => $get_post_image( $f_post ),
		'url'         => get_permalink( $f_post->ID ),
	);
}

// ۴. مطالعات راهبردی: لید عریض + گزارش‌های افقی واقعی
$s_posts        = $sr_strategic_enabled ? revayat_sr_query_section_posts( 'strategic', $strategic_count ) : array();
$strategic_lead = null;
$strategic_duo  = array();
if ( ! empty( $s_posts ) && $s_posts[0] instanceof WP_Post ) {
	$lead_post      = $s_posts[0];
	$strategic_lead = array(
		'title' => $lead_post->post_title,
		'desc'  => ! empty( $lead_post->post_excerpt ) ? $lead_post->post_excerpt : wp_trim_words( wp_strip_all_tags( $lead_post->post_content ), 35 ),
		'date'  => $get_post_date( $lead_post ),
		'image' => $get_post_image( $lead_post ),
		'url'   => get_permalink( $lead_post->ID ),
	);

	foreach ( array_slice( $s_posts, 1, max( 0, $strategic_count - 1 ) ) as $sp ) {
		if ( ! $sp instanceof WP_Post ) {
			continue;
		}
		$strategic_duo[] = array(
			'title' => $sp->post_title,
			'date'  => $get_post_date( $sp ),
			'image' => $get_post_image( $sp ),
			'url'   => get_permalink( $sp->ID ),
		);
	}
}

// ۵. پرونده ویژه: کاور واقعی + یادداشت‌های متصل واقعی
$dossier_posts  = $sr_dossier_enabled ? revayat_sr_query_section_posts( 'dossier', 1 + $dossier_notes_count ) : array();
$dossier_anchor = null;
if ( ! empty( $dossier_posts ) && $dossier_posts[0] instanceof WP_Post ) {
	$d_post = $dossier_posts[0];
	$notes  = array();

	foreach ( array_slice( $dossier_posts, 1, $dossier_notes_count ) as $n_post ) {
		if ( ! $n_post instanceof WP_Post ) {
			continue;
		}
		$notes[] = array(
			'title' => $n_post->post_title,
			'date'  => $get_post_date( $n_post ),
			'image' => $get_post_image( $n_post ),
			'url'   => get_permalink( $n_post->ID ),
		);
	}

	$dossier_anchor = array(
		'title' => $d_post->post_title,
		'desc'  => ! empty( $d_post->post_excerpt ) ? $d_post->post_excerpt : wp_trim_words( wp_strip_all_tags( $d_post->post_content ), 30 ),
		'date'  => $get_post_date( $d_post ),
		'image' => $get_post_image( $d_post ),
		'url'   => get_permalink( $d_post->ID ),
		'notes' => $notes,
	);
}

$archive_url = get_post_type_archive_link( 'situation_room' );
?>

<section class="rv-situation-experience situation-room-shell" id="archive-situation-room">
	<div class="container">

		<?php if ( $sr_topbar_enabled ) : ?>
			<!-- نوار اختصاصی بالای پرتال اتاق وضعیت -->
			<header class="sr-topbar-strip">
				<div class="sr-topbar-strip__brand">
					<div class="sr-emblem" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<circle cx="12" cy="12" r="10"/>
							<path d="m12 12 5-3"/>
							<path d="M12 2a10 10 0 0 1 10 10"/>
						</svg>
					</div>
					<div class="sr-title-wrap">
						<h1 class="sr-brand-title"><?php echo esc_html( (string) revayat_sr_setting( 'topbar_title' ) ); ?></h1>
						<span class="sr-brand-subtitle"><?php echo esc_html( (string) revayat_sr_setting( 'topbar_sub' ) ); ?></span>
					</div>
				</div>

				<div class="sr-vip-tag">
					<span class="red-dot" aria-hidden="true"></span>
					<span><?php echo esc_html( (string) revayat_sr_setting( 'topbar_badge' ) ); ?></span>
				</div>
			</header>
		<?php endif; ?>

		<!-- بدنه اصلی ماگازینی پرتال اتاق وضعیت -->
		<div class="sr-hub-shell">

			<?php if ( $sr_hero_enabled ) : ?>
			<!-- ══════════════════════════════════════════════════
			     ۱. هیرو سکشن نامتقارن (عکس باز و چشم‌نواز + کپشن داک‌شده)
			     ══════════════════════════════════════════════════ -->
				<?php if ( empty( $hero_slides_data ) ) : ?>
					<section aria-label="<?php esc_attr_e( 'تحلیل‌های ویژه و مهم‌ترین گزارش‌های روز', 'revayatiran' ); ?>">
						<?php $render_sr_empty_state( __( 'هنوز بولتنی برای بخش ویترین اتاق وضعیت منتشر نشده است.', 'revayatiran' ) ); ?>
					</section>
				<?php else : ?>
					<?php $hero_has_side = ( null !== $sub_featured ) || ! empty( $hero_pulses ); ?>
					<section class="hero-magazine-grid<?php echo $hero_has_side ? '' : ' hero-magazine-grid--single'; ?>" aria-label="<?php esc_attr_e( 'تحلیل‌های ویژه و مهم‌ترین گزارش‌های روز', 'revayatiran' ); ?>">
						<!-- استیج کروسل اصلی هیرو -->
						<div class="hero-lead-stage" id="heroLeadStage">
							<div class="hero-slides-wrapper" id="heroSlidesWrapper">
								<?php foreach ( $hero_slides_data as $s_idx => $slide ) : ?>
									<article class="hero-slide-item <?php echo 0 === $s_idx ? 'active' : ''; ?>" data-index="<?php echo esc_attr( $s_idx ); ?>">
										<img src="<?php echo esc_url( $slide['image'] ); ?>" alt="<?php echo esc_attr( $slide['title'] ); ?>" class="hero-slide-photo" <?php echo 0 === $s_idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
									</article>
								<?php endforeach; ?>
							</div>

							<!-- کپشن باریک داک‌شده در پایین بدون مزاحمت برای تصویر -->
							<div class="hero-docked-caption">
								<h2 class="hero-lead-title" id="heroTitle">
									<a href="<?php echo esc_url( $hero_slides_data[0]['url'] ); ?>" id="heroTitleLink">
										<?php echo esc_html( $hero_slides_data[0]['title'] ); ?>
									</a>
								</h2>
								<?php if ( '' !== $hero_slides_data[0]['excerpt'] ) : ?>
									<p class="hero-lead-excerpt" id="heroExcerpt">
										<?php echo esc_html( $hero_slides_data[0]['excerpt'] ); ?>
									</p>
								<?php endif; ?>

								<div class="hero-controls-row">
									<span class="sr-post-date" id="heroDate"><?php echo esc_html( $hero_slides_data[0]['date'] ); ?></span>

									<?php if ( count( $hero_slides_data ) > 1 ) : ?>
										<!-- دکمه‌های ناوبری شیک و استاندارد در راست‌چین (RTL) -->
										<div style="display: flex; align-items: center; gap: 8px;">
											<button class="nav-btn" type="button" onclick="window.prevHeroSlide()" aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'قبلی', 'revayatiran' ); ?>">
												<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
													<path d="M9 18l6-6-6-6"/>
												</svg>
											</button>
											<button class="nav-btn" type="button" onclick="window.nextHeroSlide()" aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'بعدی', 'revayatiran' ); ?>">
												<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
													<path d="M15 18l-6-6 6-6"/>
												</svg>
											</button>
										</div>
									<?php endif; ?>
								</div>
							</div>
						</div>

						<?php if ( $hero_has_side ) : ?>
							<!-- ستون کناری نامتقارن: ۱ تحلیل منتخب دوم + پالس‌های سریع -->
							<div class="hero-side-stack">
								<?php if ( $sub_featured ) : ?>
									<a href="<?php echo esc_url( $sub_featured['url'] ); ?>" class="hero-sub-featured">
										<div class="ratio-16-9">
											<img src="<?php echo esc_url( $sub_featured['image'] ); ?>" alt="<?php echo esc_attr( $sub_featured['title'] ); ?>" loading="lazy" decoding="async">
										</div>
										<div class="sub-featured-body">
											<h3 class="sub-featured-title">
												<?php echo esc_html( $sub_featured['title'] ); ?>
											</h3>
											<span class="sr-post-date"><?php echo esc_html( $sub_featured['date'] ); ?></span>
										</div>
									</a>
								<?php endif; ?>

								<?php foreach ( $hero_pulses as $pulse_item ) : ?>
									<a href="<?php echo esc_url( $pulse_item['url'] ); ?>" class="hero-pulse-card">
										<div class="pulse-card-text">
											<h4 class="pulse-card-title"><?php echo esc_html( $pulse_item['title'] ); ?></h4>
											<span class="sr-post-date"><?php echo esc_html( $pulse_item['date'] ); ?></span>
										</div>
										<div style="width: 80px; flex-shrink: 0; border-radius: 8px; overflow: hidden;" class="ratio-16-9">
											<img src="<?php echo esc_url( $pulse_item['image'] ); ?>" alt="<?php echo esc_attr( $pulse_item['title'] ); ?>" loading="lazy">
										</div>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>
			<?php endif; ?>


			<?php if ( $sr_monitoring_enabled ) : ?>
			<!-- ══════════════════════════════════════════════════
			     ۲. بخش دیده‌بان (اسلایدر افقی با اسکرول هموار)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-monitoring-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-monitoring-title"><?php echo esc_html( (string) revayat_sr_setting( 'monitoring_title' ) ); ?></h2>
						<p class="section-subtitle"><?php echo esc_html( (string) revayat_sr_setting( 'monitoring_subtitle' ) ); ?></p>
					</div>
					<div class="section-actions-group">
						<?php if ( count( $monitoring_cards ) > 1 ) : ?>
							<button class="nav-btn" type="button" onclick="window.scrollMonitoring('prev')" aria-label="<?php esc_attr_e( 'دیده‌بان قبلی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'قبلی', 'revayatiran' ); ?>">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
									<path d="M9 18l6-6-6-6"/>
								</svg>
							</button>
							<button class="nav-btn" type="button" onclick="window.scrollMonitoring('next')" aria-label="<?php esc_attr_e( 'دیده‌بان بعدی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'بعدی', 'revayatiran' ); ?>">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
									<path d="M15 18l-6-6 6-6"/>
								</svg>
							</button>
						<?php endif; ?>
						<a href="<?php echo esc_url( revayat_sr_section_archive_url( 'monitoring', $archive_url ) ); ?>" class="link-archive"><?php echo esc_html( (string) revayat_sr_setting( 'monitoring_archive_label' ) ); ?></a>
					</div>
				</div>

				<?php if ( empty( $monitoring_cards ) ) : ?>
					<?php $render_sr_empty_state( __( 'هنوز گزارشی در بخش دیده‌بان منتشر نشده است.', 'revayatiran' ) ); ?>
				<?php else : ?>
					<div class="monitoring-track-wrap" id="monitoringTrackWrap">
						<div class="monitoring-scroll-track" id="monitoringTrack">
							<?php foreach ( $monitoring_cards as $m_idx => $m_card ) : ?>
								<a href="<?php echo esc_url( $m_card['url'] ); ?>" class="monitoring-card">
									<div class="ratio-16-9">
										<img src="<?php echo esc_url( $m_card['image'] ); ?>" alt="<?php echo esc_attr( $m_card['title'] ); ?>" loading="lazy" decoding="async">
									</div>
									<div class="card-content-area">
										<h3 class="card-item-title">
											<?php echo esc_html( $m_card['title'] ); ?>
										</h3>
										<?php if ( '' !== $m_card['excerpt'] ) : ?>
											<p class="card-item-excerpt">
												<?php echo esc_html( $m_card['excerpt'] ); ?>
											</p>
										<?php endif; ?>
										<span class="sr-post-date"><?php echo esc_html( $m_card['date'] ); ?></span>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</section>
			<?php endif; ?>


			<?php if ( $sr_foresight_enabled ) : ?>
			<!-- ══════════════════════════════════════════════════
			     ۳. بخش آینده‌نگاری (ماتریس تصمیم و سناریوخوانی مقایسه‌ای)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-foresight-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-foresight-title"><?php echo esc_html( (string) revayat_sr_setting( 'foresight_title' ) ); ?></h2>
						<p class="section-subtitle"><?php echo esc_html( (string) revayat_sr_setting( 'foresight_subtitle' ) ); ?></p>
					</div>
					<a href="<?php echo esc_url( revayat_sr_section_archive_url( 'foresight', $archive_url ) ); ?>" class="link-archive"><?php echo esc_html( (string) revayat_sr_setting( 'foresight_archive_label' ) ); ?></a>
				</div>

				<?php if ( empty( $foresight_items ) ) : ?>
					<?php $render_sr_empty_state( __( 'هنوز تحلیل سناریومحوری در بخش آینده‌نگاری منتشر نشده است.', 'revayatiran' ) ); ?>
				<?php else : ?>
					<div class="foresight-matrix-grid">
						<?php foreach ( $foresight_items as $f_idx => $f_card ) : ?>
							<a href="<?php echo esc_url( $f_card['url'] ); ?>" class="scenario-matrix-card">
								<div class="ratio-16-9">
									<img src="<?php echo esc_url( $f_card['image'] ); ?>" alt="<?php echo esc_attr( $f_card['title'] ); ?>" loading="lazy" decoding="async">
								</div>
								<div class="scenario-body-wrap">
									<h3 class="card-item-title" style="font-size: 17px;">
										<?php echo esc_html( $f_card['title'] ); ?>
									</h3>

									<?php if ( '' !== $f_card['baseline'] || '' !== $f_card['alternative'] ) : ?>
										<div class="scenario-dual-box">
											<?php if ( '' !== $f_card['baseline'] ) : ?>
												<div class="sc-entry">
													<span class="sc-line-badge active-line" aria-hidden="true"></span>
													<div>
														<strong style="color: #ffffff;"><?php esc_html_e( 'سناریوی مبنا (محتمل):', 'revayatiran' ); ?></strong>
														<?php echo esc_html( $f_card['baseline'] ); ?>
													</div>
												</div>
											<?php endif; ?>
											<?php if ( '' !== $f_card['alternative'] ) : ?>
												<div class="sc-entry">
													<span class="sc-line-badge" aria-hidden="true"></span>
													<div>
														<strong style="color: #ffffff;"><?php esc_html_e( 'سناریوی جایگزین:', 'revayatiran' ); ?></strong>
														<?php echo esc_html( $f_card['alternative'] ); ?>
													</div>
												</div>
											<?php endif; ?>
										</div>
									<?php elseif ( '' !== $f_card['excerpt'] ) : ?>
										<p class="card-item-excerpt"><?php echo esc_html( $f_card['excerpt'] ); ?></p>
									<?php endif; ?>

									<span class="sr-post-date"><?php echo esc_html( $f_card['horizon'] ); ?></span>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
			<?php endif; ?>


			<?php if ( $sr_strategic_enabled ) : ?>
			<!-- ══════════════════════════════════════════════════
			     ۴. مطالعات راهبردی (۱ لید عریض + گزارش‌های افقی)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-strategic-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-strategic-title"><?php echo esc_html( (string) revayat_sr_setting( 'strategic_title' ) ); ?></h2>
						<p class="section-subtitle"><?php echo esc_html( (string) revayat_sr_setting( 'strategic_subtitle' ) ); ?></p>
					</div>
					<a href="<?php echo esc_url( revayat_sr_section_archive_url( 'strategic', $archive_url ) ); ?>" class="link-archive"><?php echo esc_html( (string) revayat_sr_setting( 'strategic_archive_label' ) ); ?></a>
				</div>

				<?php if ( null === $strategic_lead ) : ?>
					<?php $render_sr_empty_state( __( 'هنوز پژوهشی در بخش مطالعات راهبردی منتشر نشده است.', 'revayatiran' ) ); ?>
				<?php else : ?>
					<div class="strategic-magazine-flow">
						<!-- مطالعه لید اصلی (کارت تمام‌کلیک) -->
						<a href="<?php echo esc_url( $strategic_lead['url'] ); ?>" class="strategic-lead-story">
							<div class="ratio-16-9" style="height: 100%;">
								<img src="<?php echo esc_url( $strategic_lead['image'] ); ?>" alt="<?php echo esc_attr( $strategic_lead['title'] ); ?>" loading="lazy" decoding="async">
							</div>
							<div class="strategic-lead-text">
								<div>
									<h3 class="strategic-lead-heading">
										<?php echo esc_html( $strategic_lead['title'] ); ?>
									</h3>
									<?php if ( '' !== $strategic_lead['desc'] ) : ?>
										<p class="strategic-lead-desc" style="margin-top: 12px;">
											<?php echo esc_html( $strategic_lead['desc'] ); ?>
										</p>
									<?php endif; ?>
								</div>
								<span class="sr-post-date"><?php echo esc_html( $strategic_lead['date'] ); ?></span>
							</div>
						</a>

						<?php if ( ! empty( $strategic_duo ) ) : ?>
							<!-- گزارش‌های افقی ماگازینی -->
							<div class="strategic-duo-grid">
								<?php foreach ( $strategic_duo as $s_item ) : ?>
									<a href="<?php echo esc_url( $s_item['url'] ); ?>" class="strategic-horizontal-item">
										<div class="ratio-16-9" style="height: 100%;">
											<img src="<?php echo esc_url( $s_item['image'] ); ?>" alt="<?php echo esc_attr( $s_item['title'] ); ?>" loading="lazy" decoding="async">
										</div>
										<div class="strategic-horizontal-body">
											<h4 class="card-item-title" style="font-size: 15px;">
												<?php echo esc_html( $s_item['title'] ); ?>
											</h4>
											<span class="sr-post-date"><?php echo esc_html( $s_item['date'] ); ?></span>
										</div>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>
			<?php endif; ?>


			<?php if ( $sr_dossier_enabled ) : ?>
			<!-- ══════════════════════════════════════════════════
			     ۵. پرونده ویژه اتاق وضعیت (هدینگ بزرگ با سربرگ استاندارد)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-dossier-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-dossier-title"><?php echo esc_html( (string) revayat_sr_setting( 'dossier_title' ) ); ?></h2>
						<p class="section-subtitle"><?php echo esc_html( (string) revayat_sr_setting( 'dossier_subtitle' ) ); ?></p>
					</div>
					<a href="<?php echo esc_url( revayat_sr_section_archive_url( 'dossier', $archive_url ) ); ?>" class="link-archive"><?php echo esc_html( (string) revayat_sr_setting( 'dossier_archive_label' ) ); ?></a>
				</div>

				<?php if ( null === $dossier_anchor ) : ?>
					<?php $render_sr_empty_state( __( 'هنوز پرونده ویژه‌ای در اتاق وضعیت منتشر نشده است.', 'revayatiran' ) ); ?>
				<?php else : ?>
					<?php $dossier_has_notes = ! empty( $dossier_anchor['notes'] ); ?>
					<div class="dossier-anchor-block<?php echo $dossier_has_notes ? '' : ' dossier-anchor-block--single'; ?>">
						<!-- ستون راست: کاور و تبیین پرونده (لینک یکپارچه) -->
						<a href="<?php echo esc_url( $dossier_anchor['url'] ); ?>" class="dossier-cover-link">
							<div class="ratio-16-9" style="border-radius: 14px;">
								<img src="<?php echo esc_url( $dossier_anchor['image'] ); ?>" alt="<?php echo esc_attr( $dossier_anchor['title'] ); ?>" loading="lazy" decoding="async">
							</div>
							<div>
								<h3 class="dossier-main-title">
									<?php echo esc_html( $dossier_anchor['title'] ); ?>
								</h3>
								<?php if ( '' !== $dossier_anchor['desc'] ) : ?>
									<p class="dossier-main-desc" style="margin-top: 10px;">
										<?php echo esc_html( $dossier_anchor['desc'] ); ?>
									</p>
								<?php endif; ?>
							</div>
							<span class="sr-post-date"><?php echo esc_html( $dossier_anchor['date'] ); ?></span>
						</a>

						<?php if ( $dossier_has_notes ) : ?>
							<!-- ستون چپ: یادداشت‌های مرتبط پرونده -->
							<div class="dossier-linked-list">
								<?php foreach ( $dossier_anchor['notes'] as $note ) : ?>
									<a href="<?php echo esc_url( $note['url'] ); ?>" class="dossier-linked-item">
										<div class="dossier-linked-thumb">
											<img src="<?php echo esc_url( $note['image'] ); ?>" alt="<?php echo esc_attr( $note['title'] ); ?>" loading="lazy">
										</div>
										<div class="dossier-linked-body">
											<h4 class="dossier-linked-title"><?php echo esc_html( $note['title'] ); ?></h4>
											<span class="sr-post-date"><?php echo esc_html( $note['date'] ); ?></span>
										</div>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>
			<?php endif; ?>

		</div>
	</div>
</section>

<!-- اسکریپت جاوااسکریپت ناوبری و پخش خودکار اسلایدرها -->
<script>
(function() {
	// ── ۱. پخش خودکار و ناوبری هیرو کروسل ──
	var heroSlides = <?php echo wp_json_encode( $hero_slides_data ); ?>;
	var currentHeroIdx = 0;
	var slideElements = document.querySelectorAll('.hero-slide-item');
	var titleEl = document.getElementById('heroTitle');
	var titleLinkEl = document.getElementById('heroTitleLink');
	var excerptEl = document.getElementById('heroExcerpt');
	var dateEl = document.getElementById('heroDate');
	var heroStage = document.getElementById('heroLeadStage');
	var heroTimer = null;
	var HERO_INTERVAL = <?php echo (int) $hero_autoplay_ms; ?>;

	function updateHeroDisplay(idx) {
		if (!heroSlides || !heroSlides.length) return;
		currentHeroIdx = (idx + heroSlides.length) % heroSlides.length;

		slideElements.forEach(function(el, i) {
			if (i === currentHeroIdx) {
				el.classList.add('active');
			} else {
				el.classList.remove('active');
			}
		});

		var cur = heroSlides[currentHeroIdx];
		if (cur) {
			if (titleLinkEl) {
				titleLinkEl.textContent = cur.title;
				titleLinkEl.href = cur.url || '#';
			} else if (titleEl) {
				titleEl.textContent = cur.title;
			}
			if (excerptEl) excerptEl.textContent = cur.excerpt;
			if (dateEl) dateEl.textContent = cur.date || '';
		}
	}

	function startHeroAutoplay() {
		stopHeroAutoplay();
		if (HERO_INTERVAL <= 0 || !heroSlides || heroSlides.length < 2) return;
		heroTimer = setInterval(function() {
			updateHeroDisplay(currentHeroIdx + 1);
		}, HERO_INTERVAL);
	}

	function stopHeroAutoplay() {
		if (heroTimer) {
			clearInterval(heroTimer);
			heroTimer = null;
		}
	}

	window.nextHeroSlide = function() {
		updateHeroDisplay(currentHeroIdx + 1);
		startHeroAutoplay();
	};

	window.prevHeroSlide = function() {
		updateHeroDisplay(currentHeroIdx - 1);
		startHeroAutoplay();
	};

	if (heroStage) {
		heroStage.addEventListener('mouseenter', stopHeroAutoplay);
		heroStage.addEventListener('mouseleave', startHeroAutoplay);
		heroStage.addEventListener('touchstart', stopHeroAutoplay, { passive: true });
	}

	startHeroAutoplay();

	// ── ۲. پخش خودکار و اسکرول هموار اسلایدر دیده‌بان ──
	var track = document.getElementById('monitoringTrack');
	var trackWrap = document.getElementById('monitoringTrackWrap');
	var monitoringTimer = null;
	var MONITORING_INTERVAL = <?php echo (int) $monitoring_autoplay; ?>;

	function getStep() {
		if (!track) return 340;
		var card = track.querySelector('.monitoring-card');
		return card ? (card.offsetWidth + 24) : 340;
	}

	function autoScrollMonitoring() {
		if (!track) return;
		var step = getStep();
		var maxScroll = track.scrollWidth - track.clientWidth;
		var currentAbs = Math.abs(track.scrollLeft);

		// اگر به انتهای اسلایدر رسید، به ابتدای اسلایدر بازمی‌گردد
		if (currentAbs >= maxScroll - 15) {
			track.scrollTo({ left: 0, behavior: 'smooth' });
		} else {
			track.scrollBy({ left: -step, behavior: 'smooth' });
		}
	}

	function startMonitoringAutoplay() {
		stopMonitoringAutoplay();
		if (MONITORING_INTERVAL <= 0 || !track) return;
		monitoringTimer = setInterval(autoScrollMonitoring, MONITORING_INTERVAL);
	}

	function stopMonitoringAutoplay() {
		if (monitoringTimer) {
			clearInterval(monitoringTimer);
			monitoringTimer = null;
		}
	}

	window.scrollMonitoring = function(direction) {
		if (!track) return;
		var step = getStep();
		if (direction === 'next') {
			track.scrollBy({ left: -step, behavior: 'smooth' });
		} else {
			track.scrollBy({ left: step, behavior: 'smooth' });
		}
		startMonitoringAutoplay();
	};

	if (trackWrap) {
		trackWrap.addEventListener('mouseenter', stopMonitoringAutoplay);
		trackWrap.addEventListener('mouseleave', startMonitoringAutoplay);
		trackWrap.addEventListener('touchstart', stopMonitoringAutoplay, { passive: true });
	}

	startMonitoringAutoplay();
})();
</script>

<?php
get_footer();
