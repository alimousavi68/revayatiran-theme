<?php
/**
 * ثبت موقعیت‌های منو و تنظیمات ناوبری (Navigation)
 *
 * @package RevayatIran
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('revayat_register_menus')) {
    /**
     * ثبت موقعیت‌های استاندارد فهرست‌های وردپرس
     */
    function revayat_register_menus() {
        register_nav_menus([
            'primary-menu'  => esc_html__('منوی اصلی سربرگ (Desktop Primary)', 'revayatiran'),
            'top-menu'      => esc_html__('منوی نوار بالا (Top Bar)', 'revayatiran'),
            'mobile-menu'   => esc_html__('منوی کشویی موبایل (Mobile Drawer)', 'revayatiran'),
            'footer-col-1'  => esc_html__('فوتر: سرویس‌ها', 'revayatiran'),
            'footer-col-2'  => esc_html__('فوتر: درباره روایت ایران', 'revayatiran'),
            'footer-legal'  => esc_html__('پیوندهای قوانین و کپی‌رایت پایین فوتر', 'revayatiran'),
        ]);
    }
}
add_action('after_setup_theme', 'revayat_register_menus');

/** Archive actions share the native primary-menu destination; deletion removes the action. */
function revayat_archive_menu_url( string $source ): string {
    $locations = get_nav_menu_locations();
    $menu = $locations['primary-menu'] ?? 0;
    if ( ! $menu ) { return ''; }
    $term = 'multimedia' === $source ? null : get_term_by( 'slug', $source, 'category' );
    if ( 'multimedia' !== $source && ! $term ) { return ''; }
    foreach ( wp_get_nav_menu_items( $menu ) ?: array() as $item ) {
        if ( 'multimedia' === $source && 'post_type_archive' === $item->type && 'multimedia' === $item->object ) { return $item->url; }
        if ( $term && 'taxonomy' === $item->type && 'category' === $item->object && (int) $item->object_id === (int) $term->term_id ) { return $item->url; }
    }
    return '';
}

/**
 * بررسی فعال بودن الزام قوانین و مقررات در تنظیمات قالب
 */
function revayat_is_terms_enabled(): bool {
    return (bool) get_theme_mod( 'revayat_terms_enabled', true );
}

/**
 * دریافت منبع قوانین: 'page' یا 'custom_text'
 */
function revayat_get_terms_source(): string {
    return (string) get_theme_mod( 'revayat_terms_source', 'page' );
}

/**
 * دریافت متن مستقیم قوانین (تنظیم‌شده در سفارشی‌سازی یا فال‌بک از محتوای برگه)
 */
function revayat_get_terms_content(): string {
    $custom = trim( (string) get_theme_mod( 'revayat_terms_content', '' ) );
    if ( $custom ) {
        return wpautop( wp_kses_post( $custom ) );
    }
    // فال‌بک به محتوای برگه انتخاب‌شده
    $page_id = (int) get_theme_mod( 'revayat_terms_page_id', 0 );
    if ( ! $page_id ) {
        $page_id = (int) get_option( 'revayat_terms_page_id', 0 );
    }
    if ( ! $page_id ) {
        $page = get_page_by_path( 'rules' );
        $page_id = $page ? $page->ID : 0;
    }
    if ( $page_id ) {
        $page_post = get_post( $page_id );
        if ( $page_post && 'publish' === $page_post->post_status ) {
            return apply_filters( 'the_content', $page_post->post_content );
        }
    }
    return '';
}

/**
 * دریافت پیوند برگه رسمی قوانین و مقررات سایت
 */
function revayat_get_terms_url(): string {
    $page_id = (int) get_theme_mod( 'revayat_terms_page_id', 0 );
    if ( ! $page_id ) {
        $page_id = (int) get_option( 'revayat_terms_page_id', 0 );
    }
    if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
        return get_permalink( $page_id );
    }
    $page = get_page_by_path( 'rules' );
    if ( ! $page ) {
        $page = get_page_by_path( 'terms' );
    }
    if ( $page && 'publish' === $page->post_status ) {
        return get_permalink( $page->ID );
    }
    $privacy = get_privacy_policy_url();
    if ( $privacy ) {
        return $privacy;
    }
    return home_url( '/rules/' );
}
