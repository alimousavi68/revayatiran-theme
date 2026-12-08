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
 * متن پیش‌فرض قوانین و مقررات عضویت و استفاده از محتوای اختصاصی اتاق وضعیت
 */
function revayat_default_situation_room_terms_text(): string {
    return "عضویت و بهره‌مندی از خدمات و محتوای اختصاصی این پایگاه، منوط به پذیرش و رعایت ضوابط زیر است:\n\n"
        . "۱. تعهد به حفظ محرمانگی اطلاعات\n"
        . "تمامی اطلاعات، اسناد، گزارش‌ها، تحلیل‌ها و محتوایی که دسترسی به آن‌ها پس از احراز و تأیید هویت اعضا فراهم می‌شود، محرمانه و مختص استفاده اعضای مجاز است.\n\n"
        . "۲. ممنوعیت انتشار و بازنشر\n"
        . "اعضا متعهد می‌شوند از انتشار، بازنشر، انتقال، تکثیر، کپی‌برداری یا در اختیار قرار دادن تمام یا بخشی از محتوای اختصاصی سایت به اشخاص ثالث، در هر بستر و به هر شیوه‌ای، بدون کسب مجوز کتبی از مدیریت پایگاه خودداری کنند.\n\n"
        . "۳. مسئولیت حفاظت از اطلاعات\n"
        . "هر عضو مسئول حفظ محرمانگی اطلاعاتی است که از طریق حساب کاربری خود به آن‌ها دسترسی پیدا می‌کند و موظف است از هرگونه دسترسی یا استفاده غیرمجاز اشخاص دیگر از این اطلاعات جلوگیری کند.\n\n"
        . "۴. رعایت ضوابط دسترسی\n"
        . "دسترسی به محتوای اختصاصی سایت، بر اساس هویت تأییدشده و سطح دسترسی تعیین‌شده برای هر عضو صورت می‌گیرد. واگذاری حساب کاربری یا فراهم کردن امکان استفاده از دسترسی اختصاصی برای افراد فاقد مجوز، مجاز نیست.\n\n"
        . "۵. ضمانت اجرای تخلف\n"
        . "در صورت احراز نقض تعهدات فوق، مدیریت پایگاه حق دارد متناسب با نوع و میزان تخلف، دسترسی عضو را محدود یا به‌طور کامل لغو کند و در صورت لزوم، موضوع را از مسیرهای قانونی پیگیری نماید.";
}

/**
 * دریافت متن قوانین و مقررات عضویت و استفاده از محتوای اختصاصی اتاق وضعیت
 */
function revayat_get_situation_room_terms_content(): string {
    $text = trim( (string) get_theme_mod( 'revayat_terms_situation_content', revayat_default_situation_room_terms_text() ) );
    return '' !== $text ? wpautop( wp_kses_post( $text ) ) : '';
}

/**
 * متن پیش‌فرض قوانین و مقررات همکاری در شبکه تحلیلگران اتاق وضعیت
 */
function revayat_default_analyst_terms_text(): string {
    return "فعالیت و انتشار محتوا در شبکه تحلیلگران اتاق وضعیت، منوط به پذیرش و رعایت ضوابط زیر است:\n\n"
        . "۱. حقوق مجموعه نسبت به محتوای منتشرشده\n"
        . "حقوق مادی و معنوی آثار متعلق به پدیدآورنده آن‌هاست؛ با این حال، انتشار محتوا در شبکه تحلیلگران به مجموعه اجازه می‌دهد از آن در چارچوب فعالیت‌های رسانه‌ای و تحلیلی خود، از جمله انتشار، بازنشر، آرشیو، بازنشر گزیده‌ها و معرفی آثار در وب‌سایت و سایر بسترهای رسمی مجموعه استفاده کند. این استفاده با حفظ حقوق پدیدآورنده و ذکر نام وی، مگر در موارد توافق‌شده، صورت می‌گیرد.\n\n"
        . "۲. حق ویرایش و نظارت محتوایی\n"
        . "مدیریت مجموعه حق دارد پیش از انتشار، محتوا را از نظر ساختار، نگارش، دقت اطلاعاتی و انطباق با سیاست‌های تحریریه بررسی کند و در صورت نیاز، اصلاحات نگارشی و محتوایی لازم را اعمال یا از انتشار آن خودداری نماید. تغییرات اساسی در موضع و نتیجه‌گیری تحلیلی نویسنده، بدون هماهنگی با وی مجاز نیست.\n\n"
        . "۳. مسئولیت صحت و اعتبار اطلاعات\n"
        . "هر تحلیلگر مسئول صحت اطلاعات، داده‌ها، مستندات و ارجاعات به‌کاررفته در نوشته خود است و موظف است میان واقعیت‌های تأییدشده، داده‌های اولیه، گمانه‌زنی‌ها و برداشت‌های شخصی تمایز قائل شود. استفاده از اطلاعات ساختگی، منابع غیرقابل اتکا به‌عنوان مستند قطعی و نقل‌قول‌های تحریف‌شده مجاز نیست.\n\n"
        . "۴. رعایت ملاحظات امنیتی و محرمانگی\n"
        . "با توجه به ماهیت تخصصی و امنیتی اتاق وضعیت، تحلیلگران موظف‌اند از انتشار اطلاعات طبقه‌بندی‌شده، داده‌های محرمانه، اطلاعات هویتی و شخصی افراد و جزئیاتی که افشای آن‌ها می‌تواند امنیت اشخاص، منابع اطلاعاتی یا منافع عمومی را به خطر بیندازد، خودداری کنند. انتشار اطلاعات دریافتی از منابع غیرعمومی نیز باید با رعایت ملاحظات محرمانگی و بدون افشای هویت منابع صورت گیرد.\n\n"
        . "۵. رعایت اصول حرفه‌ای و اخلاقی\n"
        . "تحلیلگران موظف‌اند در نگارش و انتشار آثار خود، اصول امانتداری علمی و رسانه‌ای، رعایت حقوق مالکیت فکری، پرهیز از سرقت ادبی، تحریف واقعیت، تخریب اشخاص و انتساب اتهامات اثبات‌نشده را رعایت کنند. همچنین استفاده از آثار دیگران بدون ارجاع مناسب یا مجوز لازم مجاز نیست.\n\n"
        . "۶. مسئولیت انتشار و بازنگری محتوا\n"
        . "مجموعه در پذیرش، انتشار، ویرایش یا حذف آثار منتشرشده اختیار دارد و می‌تواند در صورت مشاهده مغایرت با ضوابط فوق، نسبت به توقف انتشار یا حذف محتوا اقدام کند. تحلیلگر نیز موظف است در صورت اطلاع از وجود خطا، نقص مستندات یا تغییر در اعتبار اطلاعات منتشرشده، موضوع را به مدیریت مجموعه اطلاع دهد.\n\n"
        . "۷. پذیرش و التزام به مقررات\n"
        . "فعالیت در شبکه تحلیلگران به منزله پذیرش مفاد این مقررات و تعهد به رعایت آن‌هاست. هرگونه تخلف از ضوابط فوق می‌تواند متناسب با نوع و میزان تخلف، به تذکر، تعلیق فعالیت یا لغو دسترسی فرد به شبکه تحلیلگران منجر شود و در صورت لزوم، موضوع از مسیرهای قانونی پیگیری خواهد شد.";
}

/**
 * دریافت متن قوانین و مقررات همکاری در شبکه تحلیلگران اتاق وضعیت
 */
function revayat_get_analyst_terms_content(): string {
    $text = trim( (string) get_theme_mod( 'revayat_terms_analyst_content', revayat_default_analyst_terms_text() ) );
    return '' !== $text ? wpautop( wp_kses_post( $text ) ) : '';
}

/**
 * دریافت متن مستقیم قوانین (تنظیم‌شده در سفارشی‌سازی یا فال‌بک از محتوای برگه)
 */
function revayat_get_terms_content( string $context = 'general' ): string {
    if ( 'situation' === $context ) {
        return revayat_get_situation_room_terms_content();
    }
    if ( 'analyst' === $context ) {
        return revayat_get_analyst_terms_content();
    }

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
    return '<h4>قوانین و مقررات عضویت و استفاده از محتوای اختصاصی اتاق وضعیت</h4>'
        . revayat_get_situation_room_terms_content()
        . '<hr style="margin:20px 0;opacity:0.2;">'
        . '<h4>قوانین و مقررات همکاری در شبکه تحلیلگران اتاق وضعیت</h4>'
        . revayat_get_analyst_terms_content();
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
    return function_exists( 'revayat_get_page_url' ) ? revayat_get_page_url( 'rules' ) : home_url( '/rules/' );
}
