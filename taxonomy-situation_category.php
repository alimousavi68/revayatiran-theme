<?php
/**
 * آرشیو دسته‌بندی اختصاصی اتاق وضعیت (Situation Category Archive)
 *
 * چرا این فایل لازم است؟
 * ارائه نمای فهرست دسته‌بندی‌شده بولتن‌های اتاق وضعیت برای نشانی‌های `/situation-category/{slug}/`
 * و اتصال مستقیم لینک‌های «مشاهده همه» هر سکشن به آرشیو واقعی همان دسته با حفظ ظاهر یکپارچه و محافظت‌شده.
 *
 * @package RevayatIran
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'situation-room-archive-view';
		return $classes;
	}
);

get_header();

$current_term = get_queried_object();
$term_name    = ( $current_term instanceof WP_Term ) ? $current_term->name : __( 'دسته‌بندی اتاق وضعیت', 'revayatiran' );
$term_desc    = ( $current_term instanceof WP_Term && '' !== trim( (string) $current_term->description ) )
	? $current_term->description
	: (string) revayat_sr_setting( 'topbar_sub' );
$archive_url  = (string) get_post_type_archive_link( 'situation_room' );
$all_terms    = taxonomy_exists( 'situation_category' )
	? get_terms( array( 'taxonomy' => 'situation_category', 'hide_empty' => false, 'orderby' => 'term_id', 'order' => 'ASC' ) )
	: array();
$to_fa        = static function ( string $value ): string {
	return function_exists( 'revayat_en2fa' ) ? revayat_en2fa( $value ) : $value;
};

$get_card_image = static function ( WP_Post $post_obj ): string {
	if ( has_post_thumbnail( $post_obj->ID ) ) {
		$thumb = get_the_post_thumbnail_url( $post_obj->ID, 'large' );
		if ( ! empty( $thumb ) ) {
			return set_url_scheme( $thumb, 'https' );
		}
	}
	if ( function_exists( 'revayat_get_situation_fallback_media' ) ) {
		$media = revayat_get_situation_fallback_media( array( 'title' => $post_obj->post_title ) );
		if ( ! empty( $media['url'] ) ) {
			return set_url_scheme( $media['url'], 'https' );
		}
	}
	return set_url_scheme(
		function_exists( 'revayat_get_placeholder_url' )
			? revayat_get_placeholder_url( 'news' )
			: ( get_template_directory_uri() . '/assets/images/placeholders/placeholder-news.svg' ),
		'https'
	);
};
?>

<section class="rv-situation-experience situation-room-shell" id="archive-situation-room">
	<div class="container">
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
					<h1 class="sr-brand-title"><?php echo esc_html( $term_name ); ?></h1>
					<span class="sr-brand-subtitle"><?php echo esc_html( $term_desc ); ?></span>
				</div>
			</div>

			<a href="<?php echo esc_url( $archive_url ); ?>" class="sr-category-tab">
				<?php esc_html_e( 'بازگشت به پرتال اتاق وضعیت ←', 'revayatiran' ); ?>
			</a>
		</header>

		<?php if ( ! is_wp_error( $all_terms ) && ! empty( $all_terms ) ) : ?>
			<nav class="sr-category-tabs" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های اتاق وضعیت', 'revayatiran' ); ?>">
				<a href="<?php echo esc_url( $archive_url ); ?>" class="sr-category-tab">
					<?php esc_html_e( 'همه بخش‌ها', 'revayatiran' ); ?>
				</a>
				<?php foreach ( $all_terms as $term_item ) : ?>
					<?php
					$term_link = get_term_link( $term_item );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$is_active = ( $current_term instanceof WP_Term && (int) $current_term->term_id === (int) $term_item->term_id );
					?>
					<a href="<?php echo esc_url( $term_link ); ?>" class="sr-category-tab<?php echo $is_active ? ' is-active' : ''; ?>">
						<?php echo esc_html( $term_item->name ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="sr-category-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					$post_obj = get_post();
					if ( ! $post_obj instanceof WP_Post ) {
						continue;
					}
					$excerpt = ! empty( $post_obj->post_excerpt )
						? $post_obj->post_excerpt
						: wp_trim_words( wp_strip_all_tags( $post_obj->post_content ), 22 );
					$horizon = trim( (string) get_post_meta( $post_obj->ID, '_revayat_scenario_horizon', true ) );
					$date    = '' !== $horizon ? $to_fa( $horizon ) : $to_fa( get_the_date( '', $post_obj ) );
					?>
					<a href="<?php echo esc_url( get_permalink( $post_obj->ID ) ); ?>" class="sr-category-card">
						<div class="ratio-16-9">
							<img src="<?php echo esc_url( $get_card_image( $post_obj ) ); ?>" alt="<?php echo esc_attr( get_the_title( $post_obj->ID ) ); ?>" loading="lazy" decoding="async">
						</div>
						<div class="card-content-area">
							<h2 class="card-item-title"><?php echo esc_html( get_the_title( $post_obj->ID ) ); ?></h2>
							<?php if ( '' !== $excerpt ) : ?>
								<p class="card-item-excerpt"><?php echo esc_html( $excerpt ); ?></p>
							<?php endif; ?>
							<span class="sr-post-date"><?php echo esc_html( $date ); ?></span>
						</div>
					</a>
				<?php endwhile; ?>
			</div>

			<?php
			$pagination = get_the_posts_pagination(
				array(
					'prev_text' => __( 'قبلی', 'revayatiran' ),
					'next_text' => __( 'بعدی', 'revayatiran' ),
				)
			);
			if ( $pagination ) :
				?>
				<div class="sr-pagination">
					<?php echo wp_kses_post( $pagination ); ?>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<div class="sr-empty-state" role="status">
				<div class="sr-empty-state__icon" aria-hidden="true">
					<i class="ph ph-file-dashed"></i>
				</div>
				<p class="sr-empty-state__text"><?php esc_html_e( 'هنوز بولتنی در این دسته‌بندی منتشر نشده است.', 'revayatiran' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
