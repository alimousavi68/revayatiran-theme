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

// دریافت تمام بولتن‌های منتشرشده اتاق وضعیت
$all_bulletins = get_posts(
	array(
		'post_type'      => 'situation_room',
		'post_status'    => 'publish',
		'posts_per_page' => 40,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

// دسته‌بندی موضوعی بر اساس گونه بولتن (bulletin_type)
$bulletins_by_type = array(
	'hero'       => array(),
	'monitoring' => array(),
	'foresight'  => array(),
	'strategic'  => array(),
	'dossier'    => array(),
	'other'      => array(),
);

foreach ( $all_bulletins as $bulletin_post ) {
	$b_type = (string) get_post_meta( $bulletin_post->ID, '_revayat_bulletin_type', true );
	if ( 'دیده‌بان' === $b_type || 'دیده‌بان روندها' === $b_type || 'monitoring' === $b_type ) {
		$bulletins_by_type['monitoring'][] = $bulletin_post;
	} elseif ( 'آینده‌نگاری' === $b_type || 'foresight' === $b_type ) {
		$bulletins_by_type['foresight'][] = $bulletin_post;
	} elseif ( 'مطالعات راهبردی' === $b_type || 'strategic' === $b_type ) {
		$bulletins_by_type['strategic'][] = $bulletin_post;
	} elseif ( 'پرونده ویژه' === $b_type || 'dossier' === $b_type ) {
		$bulletins_by_type['dossier'][] = $bulletin_post;
	} else {
		$bulletins_by_type['other'][] = $bulletin_post;
	}
}

// تابع کمکی برای استخراج تصویر شاخص یا تصویر پیش‌فرض بومی با پروتکل امن https
$get_post_image = static function ( $post_obj, $fallback = '' ) {
	if ( $post_obj instanceof WP_Post && has_post_thumbnail( $post_obj->ID ) ) {
		$thumb = get_the_post_thumbnail_url( $post_obj->ID, 'large' );
		if ( ! empty( $thumb ) ) {
			return set_url_scheme( $thumb, 'https' );
		}
	}
	if ( empty( $fallback ) ) {
		return set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero______.jpg', 'https' );
	}
	if ( str_starts_with( $fallback, 'http://' ) || str_starts_with( $fallback, 'https://' ) ) {
		return set_url_scheme( $fallback, 'https' );
	}
	return set_url_scheme( get_template_directory_uri() . '/' . ltrim( $fallback, '/' ), 'https' );
};

// تابع کمکی برای استخراج اطلاعات مؤلف و آواتار
$get_post_author_info = static function ( $post_obj, $fallback_name = 'دکتر رضا نصری', $fallback_desk = 'میز مطالعات ژئوپلیتیک' ) {
	$name   = $fallback_name;
	$desk   = $fallback_desk;
	$avatar = set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' );

	if ( $post_obj instanceof WP_Post ) {
		$meta_name = (string) get_post_meta( $post_obj->ID, '_revayat_author_name', true );
		$meta_desk = (string) get_post_meta( $post_obj->ID, '_revayat_author_desk', true );
		if ( ! empty( $meta_name ) ) {
			$name = $meta_name;
		} else {
			$user = get_userdata( $post_obj->post_author );
			if ( $user && ! empty( $user->display_name ) ) {
				$name = $user->display_name;
			}
		}
		if ( ! empty( $meta_desk ) ) {
			$desk = $meta_desk;
		}
		$meta_avatar = (string) get_post_meta( $post_obj->ID, '_revayat_author_avatar', true );
		if ( ! empty( $meta_avatar ) ) {
			$avatar = set_url_scheme( $meta_avatar, 'https' );
		}
	}

	return array(
		'name'   => $name,
		'desk'   => $desk,
		'avatar' => $avatar,
	);
};

// ── آماده‌سازی داده‌های بخش‌های پنج‌گانه ──

// ۱. هیرو: ۳ اسلاید اصلی + ۱ تحلیل دوم + ۲ پالس سریع
$hero_pool = ! empty( $all_bulletins ) ? $all_bulletins : array();

$s0_author  = isset( $hero_pool[0] ) ? $get_post_author_info( $hero_pool[0], 'دکتر رضا نصری', 'میز مطالعات ژئوپلیتیک • ۱۵ دقیقه مطالعه' ) : array( 'name' => 'دکتر رضا نصری', 'desk' => 'میز مطالعات ژئوپلیتیک • ۱۵ دقیقه مطالعه', 'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ) );
$s1_author  = isset( $hero_pool[1] ) ? $get_post_author_info( $hero_pool[1], 'کارگروه رصد هوایی', 'امنیت منطقه‌ای • ۱۲ دقیقه مطالعه' ) : array( 'name' => 'کارگروه رصد هوایی', 'desk' => 'امنیت منطقه‌ای • ۱۲ دقیقه مطالعه', 'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/0f1b74871a3e46e7ae950c05c65e6d2d.png', 'https' ) );
$s2_author  = isset( $hero_pool[2] ) ? $get_post_author_info( $hero_pool[2], 'میز اوراسیا', 'دیپلماسی منطقه‌ای • ۱۸ دقیقه مطالعه' ) : array( 'name' => 'میز اوراسیا', 'desk' => 'دیپلماسی منطقه‌ای • ۱۸ دقیقه مطالعه', 'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/a9d7f2cbb32944f1bcd60800dda1d236.png', 'https' ) );
$sub_author = isset( $hero_pool[3] ) ? $get_post_author_info( $hero_pool[3], 'میز تحلیل اقتصادی', 'امروز • ۱۲ دقیقه' ) : array( 'name' => 'میز تحلیل اقتصادی', 'desk' => 'امروز • ۱۲ دقیقه', 'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/0f1b74871a3e46e7ae950c05c65e6d2d.png', 'https' ) );
$p1_author  = isset( $hero_pool[4] ) ? $get_post_author_info( $hero_pool[4], 'کارگروه رصد داده', '۳ ساعت پیش • امنیت سایبری' ) : array( 'name' => 'کارگروه رصد داده', 'desk' => '۳ ساعت پیش • کارگروه رصد داده', 'avatar' => '' );
$p2_author  = isset( $hero_pool[5] ) ? $get_post_author_info( $hero_pool[5], 'میز شبه‌قاره', 'دیروز • دیپلماسی منطقه‌ای' ) : array( 'name' => 'میز شبه‌قاره', 'desk' => 'دیروز • میز شبه‌قاره', 'avatar' => '' );

$hero_slides_data = array(
	array(
		'title'   => isset( $hero_pool[0] ) ? $hero_pool[0]->post_title : 'برآورد تحولات ترانزیتی منطقه پیرامونی و تغییر سناریوهای موازنه تجاری',
		'excerpt' => isset( $hero_pool[0] ) && ! empty( $hero_pool[0]->post_excerpt ) ? $hero_pool[0]->post_excerpt : 'بررسی روندهای اخیر نشان می‌دهد شتاب‌گیری مسیرهای رقیب نیازمند اتخاذ تدابیر چندجانبه، سرمایه‌گذاری متمرکز بر بنادر جنوبی و فعال‌سازی راهکارهای مکمل ترانزیتی است.',
		'author'  => $s0_author['name'],
		'desk'    => $s0_author['desk'],
		'avatar'  => $s0_author['avatar'],
		'image'   => isset( $hero_pool[0] ) ? $get_post_image( $hero_pool[0], 'assets/images/demo/posts/hero______.jpg' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero______.jpg', 'https' ),
		'url'     => isset( $hero_pool[0] ) ? get_permalink( $hero_pool[0]->ID ) : '#',
	),
	array(
		'title'   => isset( $hero_pool[1] ) ? $hero_pool[1]->post_title : 'آرایش جدید پایگاه‌های راداری پیرامونی و دلالت‌های آن بر بازدارندگی دفاعی',
		'excerpt' => isset( $hero_pool[1] ) && ! empty( $hero_pool[1]->post_excerpt ) ? $hero_pool[1]->post_excerpt : 'ارزیابی استقرار رادارهای بردبلند حاکی از پیاده‌سازی گام‌به‌گام شبکه دفاع موشکی منطقه‌ای توسط ائتلاف‌های فرامنطقه‌ای است.',
		'author'  => $s1_author['name'],
		'desk'    => $s1_author['desk'],
		'avatar'  => $s1_author['avatar'],
		'image'   => isset( $hero_pool[1] ) ? $get_post_image( $hero_pool[1], 'assets/images/situation-room/air-defense-radar.webp' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/air-defense-radar.webp', 'https' ),
		'url'     => isset( $hero_pool[1] ) ? get_permalink( $hero_pool[1]->ID ) : '#',
	),
	array(
		'title'   => isset( $hero_pool[2] ) ? $hero_pool[2]->post_title : 'موازنه قدرت در قفقاز جنوبی؛ واکاوی سناریوهای بازطراحی مرزهای ژئوپلیتیک',
		'excerpt' => isset( $hero_pool[2] ) && ! empty( $hero_pool[2]->post_excerpt ) ? $hero_pool[2]->post_excerpt : 'تحولات ماه‌های اخیر نشان می‌دهد مناقشه بر سر دالان‌های مواصلاتی وارد فاز چانه‌زنی‌های اقتصادی و تعهدات الزام‌آور حقوقی شده است.',
		'author'  => $s2_author['name'],
		'desk'    => $s2_author['desk'],
		'avatar'  => $s2_author['avatar'],
		'image'   => isset( $hero_pool[2] ) ? $get_post_image( $hero_pool[2], 'assets/images/demo/posts/hero__________.jpg' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero__________.jpg', 'https' ),
		'url'     => isset( $hero_pool[2] ) ? get_permalink( $hero_pool[2]->ID ) : '#',
	),
);

$sub_featured = array(
	'title'  => isset( $hero_pool[3] ) ? $hero_pool[3]->post_title : 'واکاوی اثرات بازتوزیع یارانه‌ها بر الگوی مصرف خانوارهای شهری',
	'author' => $sub_author['name'],
	'desk'   => $sub_author['desk'],
	'avatar' => $sub_author['avatar'],
	'image'  => isset( $hero_pool[3] ) ? $get_post_image( $hero_pool[3], 'assets/images/demo/posts/اقتصادایران-ak1549-ak3280-1200x800-1024x683.webp' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/اقتصادایران-ak1549-ak3280-1200x800-1024x683.webp', 'https' ),
	'url'    => isset( $hero_pool[3] ) ? get_permalink( $hero_pool[3]->ID ) : '#',
);

$pulse_1 = array(
	'title' => isset( $hero_pool[4] ) ? $hero_pool[4]->post_title : 'تغییر ترتیبات امنیتی در زیرساخت‌های پردازشی کشورهای همسایه',
	'desk'  => $p1_author['desk'],
	'image' => isset( $hero_pool[4] ) ? $get_post_image( $hero_pool[4], 'assets/images/situation-room/signals-intelligence.webp' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/signals-intelligence.webp', 'https' ),
	'url'   => isset( $hero_pool[4] ) ? get_permalink( $hero_pool[4]->ID ) : '#',
);

$pulse_2 = array(
	'title' => isset( $hero_pool[5] ) ? $hero_pool[5]->post_title : 'الگوی جدید میانجی‌گری همسایه شرقی در مدیریت بحران‌های مرزی',
	'desk'  => $p2_author['desk'],
	'image' => isset( $hero_pool[5] ) ? $get_post_image( $hero_pool[5], 'assets/images/demo/posts/جنگ+ایران+آمریکا+مذاکرات+پاکستان.webp' ) : set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/جنگ+ایران+آمریکا+مذاکرات+پاکستان.webp', 'https' ),
	'url'   => isset( $hero_pool[5] ) ? get_permalink( $hero_pool[5]->ID ) : '#',
);

// ۲. دیده‌بان: ۶ کارت برای اسلایدر افقی
$monitoring_cards = array(
	array(
		'title'   => 'تحرکات ماهواره‌ای پیرامونی و تغییر در سامانه‌های پیش‌اخطار مرزی',
		'excerpt' => 'نشانه‌هایی از توسعه زیرساخت‌های پایش تصویربرداری راداری در آن‌سوی مرزها به ثبت رسیده است.',
		'author'  => 'کارگروه رصد فضایی',
		'time'    => '۲ ساعت پیش',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/satellite-observation.webp', 'https' ),
		'url'     => '#',
	),
	array(
		'title'   => 'پایش جریان تردد کانتینری در تنگه هرمز پس از اعمال عوارض جدید',
		'excerpt' => 'تردد ناوگان‌های تجاری بین‌المللی کماکان ثبات خطوط کشتیرانی مستقیم جنوبی را ترجیح می‌دهد.',
		'author'  => 'میز ترابری و لجستیک',
		'time'    => '۴ ساعت پیش',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/14eeb1b8dc3a4bbd905999e407a01725.png', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/maritime-surveillance.webp', 'https' ),
		'url'     => '#',
	),
	array(
		'title'   => 'نوسان جریان نقدینگی در صنایع کامودیتی‌محور به دنبال تثبیت نرخ سوخت',
		'excerpt' => 'ورود حقوقی‌ها به سهام پتروپالایشی نشان‌دهنده چشم‌انداز مثبت سودآوری میان‌مدت است.',
		'author'  => 'میز تحلیل بورس',
		'time'    => 'امروز',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/a9d7f2cbb32944f1bcd60800dda1d236.png', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/شاخص-بورس-ak5259-ak4687-1200x800-1024x683.webp', 'https' ),
		'url'     => '#',
	),
	array(
		'title'   => 'روند توسعه خطوط آهن ترانزیتی شرق کشور در آستانه اتصال به شبکه سراسری',
		'excerpt' => 'پیشرفت فیزیکی قطعات راهبردی زاهدان-چابهار به ۸۵ درصد رسیده و بهره‌برداری آزمایشی نزدیک است.',
		'author'  => 'کارگروه زیرساخت',
		'time'    => 'دیروز',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/0f1b74871a3e46e7ae950c05c65e6d2d.png', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/219-os5jc-1-ak32467-800x534.webp', 'https' ),
		'url'     => '#',
	),
	array(
		'title'   => 'قراردادهای سوآپ گازی منطقه‌ای و تثبیت تراز پایداری شبکه در زمستان',
		'excerpt' => 'پایش جریان گاز ورودی از کشورهای شمالی حاکی از آمادگی کامل جهت تحویل بدون وقفه است.',
		'author'  => 'میز مطالعات انرژی',
		'time'    => 'دیروز',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero____________.jpg', 'https' ),
		'url'     => '#',
	),
	array(
		'title'   => 'رصد الگوهای حملات محروم‌سازی سرویس بر سامانه‌های حمل‌ونقل شهری',
		'excerpt' => 'اقدامات پیشگیرانه تیم‌های واکنش سریع مانع از بروز اختلال در سرویس‌دهی مترو شد.',
		'author'  => 'مرکز دفاع سایبری',
		'time'    => '۲ روز پیش',
		'avatar'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/a9d7f2cbb32944f1bcd60800dda1d236.png', 'https' ),
		'image'   => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/1404092612513063035069134.jpg', 'https' ),
		'url'     => '#',
	),
);

// جایگزینی با پست‌های موجود دیده‌بان در صورت وجود
if ( ! empty( $bulletins_by_type['monitoring'] ) ) {
	foreach ( $bulletins_by_type['monitoring'] as $idx => $m_post ) {
		if ( $idx >= 6 ) {
			break;
		}
		$author_data               = $get_post_author_info( $m_post, 'کارگروه رصد', 'دیروز' );
		$fallback_img              = $monitoring_cards[ $idx ]['image'] ?? 'assets/images/situation-room/satellite-observation.webp';
		$monitoring_cards[ $idx ] = array(
			'title'   => $m_post->post_title,
			'excerpt' => ! empty( $m_post->post_excerpt ) ? $m_post->post_excerpt : wp_trim_words( $m_post->post_content, 18 ),
			'author'  => $author_data['name'],
			'time'    => $author_data['desk'],
			'avatar'  => $author_data['avatar'],
			'image'   => $get_post_image( $m_post, $fallback_img ),
			'url'     => get_permalink( $m_post->ID ),
		);
	}
}

// ۳. آینده‌نگاری: ۲ کارت ماتریس سناریوخوانی
$foresight_items = array(
	array(
		'title'       => 'سناریوهای محتمل تغییر آرایش سیاست خارجی واشنگتن و اثرات آن بر توافقات منطقه',
		'baseline'    => 'تفویض مسئولیت‌های گشت‌زنی امنیتی به متحدان منطقه‌ای و تداوم مهار اقتصادی غیرمستقیم.',
		'alternative' => 'تمرکز بر حوزه شرق آسیا و کاهش تعهدات حضور فیزیکی در خلیج‌فارس.',
		'author'      => 'کارگروه آینده‌نگاری بین‌الملل',
		'horizon'     => 'افق ۶ ماهه • روابط چندجانبه',
		'avatar'      => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ),
		'image'       => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero__________.jpg', 'https' ),
		'url'         => '#',
	),
	array(
		'title'       => 'سناریوخوانی موازنه عرضه گاز و سوخت مایع در صنایع بالادستی طی زمستان',
		'baseline'    => 'سهمیه‌بندی پلکانی صنایع پتروشیمی همراه با مشوق‌های کاهش داوطلبانه بار مصرفی.',
		'alternative' => 'جایگزینی گسترده سوخت دوم در نیروگاه‌ها جهت جلوگیری از افت فشار خانگی.',
		'author'      => 'میز مطالعات انرژی',
		'horizon'     => 'افق ۳ ماهه • امنیت سوخت',
		'avatar'      => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/0f1b74871a3e46e7ae950c05c65e6d2d.png', 'https' ),
		'image'       => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero____________.jpg', 'https' ),
		'url'         => '#',
	),
);

if ( ! empty( $bulletins_by_type['foresight'] ) ) {
	foreach ( $bulletins_by_type['foresight'] as $idx => $f_post ) {
		if ( $idx >= 2 ) {
			break;
		}
		$author_data             = $get_post_author_info( $f_post, 'کارگروه آینده‌نگاری', 'افق ۶ ماهه' );
		$b_sc                    = (string) get_post_meta( $f_post->ID, '_revayat_scenario_baseline', true );
		$a_sc                    = (string) get_post_meta( $f_post->ID, '_revayat_scenario_alternative', true );
		$h_sc                    = (string) get_post_meta( $f_post->ID, '_revayat_scenario_horizon', true );
		$fallback_img            = $foresight_items[ $idx ]['image'] ?? 'assets/images/demo/posts/hero__________.jpg';

		$foresight_items[ $idx ] = array(
			'title'       => $f_post->post_title,
			'baseline'    => ! empty( $b_sc ) ? $b_sc : $foresight_items[ $idx ]['baseline'],
			'alternative' => ! empty( $a_sc ) ? $a_sc : $foresight_items[ $idx ]['alternative'],
			'author'      => $author_data['name'],
			'horizon'     => ! empty( $h_sc ) ? $h_sc : $author_data['desk'],
			'avatar'      => $author_data['avatar'],
			'image'       => $get_post_image( $f_post, $fallback_img ),
			'url'         => get_permalink( $f_post->ID ),
		);
	}
}

// ۴. مطالعات راهبردی: ۱ لید عریض + ۲ گزارش افقی
$strategic_lead = array(
	'title'  => 'فرصت‌های ژئواکونومیک ایران در تکمیل حلقه‌های ترانزیتی شرق و جنوب',
	'desc'   => 'این پژوهش جامع به بازخوانی جایگاه سرزمینی کشور در شبکه ترانزیت اوراسیا پرداخته و راهکارهای غلبه بر موانع تعرفه‌ای و حقوقی را در قالب یک چارچوب عملیاتی سه‌مرحله‌ای با مشارکت کشورهای همسایه تبیین می‌کند.',
	'author' => 'دکتر رضا نصری',
	'desk'   => 'میز مطالعات راهبردی • ۲۵ دقیقه زمان مطالعه',
	'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ),
	'image'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/1404041822335791233405404.jpg', 'https' ),
	'url'    => '#',
);

$strategic_duo = array(
	array(
		'title'  => 'راهبرد حفاظت از زیرساخت‌های حیاتی در برابر نسل جدید تهدیدات هوش مصنوعی',
		'author' => 'کارگروه دفاع سایبری',
		'desk'   => '۱۸ دقیقه مطالعه',
		'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/a9d7f2cbb32944f1bcd60800dda1d236.png', 'https' ),
		'image'  => set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/signals-intelligence.webp', 'https' ),
		'url'    => '#',
	),
	array(
		'title'  => 'ظرفیت‌سنجی تجاری پیمان‌های شانگهای و بریکس در خنثی‌سازی تحریم‌های مالی',
		'author' => 'دکتر مسعود حسینی',
		'desk'   => '۲۰ دقیقه مطالعه',
		'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/14eeb1b8dc3a4bbd905999e407a01725.png', 'https' ),
		'image'  => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero_____________.jpg', 'https' ),
		'url'    => '#',
	),
);

if ( ! empty( $bulletins_by_type['strategic'] ) ) {
	$s_posts = $bulletins_by_type['strategic'];
	if ( isset( $s_posts[0] ) ) {
		$author_data    = $get_post_author_info( $s_posts[0], 'دکتر رضا نصری', 'میز مطالعات راهبردی' );
		$strategic_lead = array(
			'title'  => $s_posts[0]->post_title,
			'desc'   => ! empty( $s_posts[0]->post_excerpt ) ? $s_posts[0]->post_excerpt : wp_trim_words( $s_posts[0]->post_content, 35 ),
			'author' => $author_data['name'],
			'desk'   => $author_data['desk'],
			'avatar' => $author_data['avatar'],
			'image'  => $get_post_image( $s_posts[0], $strategic_lead['image'] ),
			'url'    => get_permalink( $s_posts[0]->ID ),
		);
	}
	if ( isset( $s_posts[1] ) ) {
		$author_data       = $get_post_author_info( $s_posts[1], 'کارگروه مطالعات', '۱۸ دقیقه مطالعه' );
		$strategic_duo[0] = array(
			'title'  => $s_posts[1]->post_title,
			'author' => $author_data['name'],
			'desk'   => $author_data['desk'],
			'avatar' => $author_data['avatar'],
			'image'  => $get_post_image( $s_posts[1], $strategic_duo[0]['image'] ),
			'url'    => get_permalink( $s_posts[1]->ID ),
		);
	}
	if ( isset( $s_posts[2] ) ) {
		$author_data       = $get_post_author_info( $s_posts[2], 'کارگروه مطالعات', '۲۰ دقیقه مطالعه' );
		$strategic_duo[1] = array(
			'title'  => $s_posts[2]->post_title,
			'author' => $author_data['name'],
			'desk'   => $author_data['desk'],
			'avatar' => $author_data['avatar'],
			'image'  => $get_post_image( $s_posts[2], $strategic_duo[1]['image'] ),
			'url'    => get_permalink( $s_posts[2]->ID ),
		);
	}
}

// ۵. پرونده ویژه: کاور + ۴ یادداشت متصل (بدون شماره)
$dossier_anchor = array(
	'title'  => 'موازنه قدرت در قفقاز جنوبی؛ پیامدهای دالان‌های جدید بر منافع راهبردی ایران',
	'desc'   => 'مجموعه‌ای از یادداشت‌های تخصصی، تحلیل مواضع بازیگران فرامنطقه‌ای و سناریوهای مهار تنش در مرزهای شمال‌غرب کشور در این پرونده جامع توسط شورای پژوهش گردآوری شده است.',
	'author' => 'دبیر پرونده: شورای تحلیل اتاق وضعیت',
	'desk'   => '۴ یادداشت تحلیلی متصل',
	'avatar' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/avatars/رضانصری.webp', 'https' ),
	'image'  => set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/satellite-observation.webp', 'https' ),
	'url'    => '#',
	'notes'  => array(
		array(
			'title' => 'دلالت‌های حقوقی تغییر مسیرهای تاریخی ترانزیت بر معاهدات بین‌المللی',
			'meta'  => '۱۲ دقیقه مطالعه',
			'image' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/hero______.jpg', 'https' ),
			'url'   => '#',
		),
		array(
			'title' => 'ارزیابی انگیزه کشورهای حوزه خزر در گسترش مسیرهای مواصلاتی شرقی',
			'meta'  => '۱۵ دقیقه مطالعه',
			'image' => set_url_scheme( get_template_directory_uri() . '/assets/images/situation-room/signals-intelligence.webp', 'https' ),
			'url'   => '#',
		),
		array(
			'title' => 'سناریوهای موازنه تجاری در صورت تسریع در احداث خطوط ریلی شمال',
			'meta'  => '۱۰ دقیقه مطالعه',
			'image' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/219-os5jc-1-ak32467-800x534.webp', 'https' ),
			'url'   => '#',
		),
		array(
			'title' => 'نقش بازیگران ثالث در پیچیده‌سازی مذاکرات صلح دوجانبه باکو و ایروان',
			'meta'  => '۱۴ دقیقه مطالعه',
			'image' => set_url_scheme( get_template_directory_uri() . '/assets/images/demo/posts/جنگ+ایران+آمریکا+مذاکرات+پاکستان.webp', 'https' ),
			'url'   => '#',
		),
	),
);

if ( ! empty( $bulletins_by_type['dossier'] ) ) {
	$d_post                   = $bulletins_by_type['dossier'][0];
	$author_data              = $get_post_author_info( $d_post, 'شورای تحلیل اتاق وضعیت', '۴ یادداشت متصل' );
	$dossier_anchor['title']  = $d_post->post_title;
	$dossier_anchor['desc']   = ! empty( $d_post->post_excerpt ) ? $d_post->post_excerpt : $dossier_anchor['desc'];
	$dossier_anchor['author'] = $author_data['name'];
	$dossier_anchor['desk']   = $author_data['desk'];
	$dossier_anchor['avatar'] = $author_data['avatar'];
	$dossier_anchor['image']  = $get_post_image( $d_post, $dossier_anchor['image'] );
	$dossier_anchor['url']    = get_permalink( $d_post->ID );
}

$connected_post_ids = array( 478, 473, 466, 480 );
foreach ( $dossier_anchor['notes'] as $n_k => $n_v ) {
	if ( isset( $connected_post_ids[ $n_k ] ) && get_post_status( $connected_post_ids[ $n_k ] ) ) {
		$dossier_anchor['notes'][ $n_k ]['url'] = get_permalink( $connected_post_ids[ $n_k ] );
	}
}

$archive_url = get_post_type_archive_link( 'situation_room' );
?>

<section class="rv-situation-experience situation-room-shell" id="archive-situation-room">
	<div class="container">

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
					<h1 class="sr-brand-title"><?php esc_html_e( 'اتاق وضعیت', 'revayatiran' ); ?></h1>
					<span class="sr-brand-subtitle"><?php esc_html_e( 'سامانه رصد و ارزیابی مسائل اولویت‌دار', 'revayatiran' ); ?></span>
				</div>
			</div>

			<div class="sr-vip-tag">
				<span class="red-dot" aria-hidden="true"></span>
				<span><?php esc_html_e( 'بخش اختصاصی اعضای پژوهشگر', 'revayatiran' ); ?></span>
			</div>
		</header>

		<!-- بدنه اصلی ماگازینی پرتال اتاق وضعیت -->
		<div class="sr-hub-shell">

			<!-- ══════════════════════════════════════════════════
			     ۱. هیرو سکشن نامتقارن (عکس باز و چشم‌نواز + کپشن داک‌شده)
			     ══════════════════════════════════════════════════ -->
			<section class="hero-magazine-grid" aria-label="<?php esc_attr_e( 'تحلیل‌های ویژه و مهم‌ترین گزارش‌های روز', 'revayatiran' ); ?>">
				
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
						<p class="hero-lead-excerpt" id="heroExcerpt">
							<?php echo esc_html( $hero_slides_data[0]['excerpt'] ); ?>
						</p>

						<div class="hero-controls-row">
							<div class="author-box-inline">
								<img src="<?php echo esc_url( $hero_slides_data[0]['avatar'] ); ?>" alt="<?php echo esc_attr( $hero_slides_data[0]['author'] ); ?>" class="author-avatar-lg" id="heroAvatar">
								<div class="author-details-text">
									<span class="author-name-text" id="heroAuthor"><?php echo esc_html( $hero_slides_data[0]['author'] ); ?></span>
									<span class="author-meta-sub" id="heroDesk"><?php echo esc_html( $hero_slides_data[0]['desk'] ); ?></span>
								</div>
							</div>

							<!-- دکمه‌های ناوبری شیک و استاندارد در راست‌چین (RTL) -->
							<div style="display: flex; align-items: center; gap: 8px;">
								<!-- قبلی: اشاره به راست در RTL -->
								<button class="nav-btn" type="button" onclick="window.prevHeroSlide()" aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'قبلی', 'revayatiran' ); ?>">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
										<path d="M9 18l6-6-6-6"/>
									</svg>
								</button>
								<!-- بعدی: اشاره به چپ در RTL -->
								<button class="nav-btn" type="button" onclick="window.nextHeroSlide()" aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'بعدی', 'revayatiran' ); ?>">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
										<path d="M15 18l-6-6 6-6"/>
									</svg>
								</button>
							</div>
						</div>
					</div>
				</div>

				<!-- ستون کناری نامتقارن: ۱ تحلیل منتخب دوم + ۲ پالس سریع -->
				<div class="hero-side-stack">
					<!-- تحلیل دوم شاخص (کارت به‌صورت یکپارچه کلیک‌خور) -->
					<a href="<?php echo esc_url( $sub_featured['url'] ); ?>" class="hero-sub-featured">
						<div class="ratio-16-9">
							<img src="<?php echo esc_url( $sub_featured['image'] ); ?>" alt="<?php echo esc_attr( $sub_featured['title'] ); ?>" loading="lazy" decoding="async">
						</div>
						<div class="sub-featured-body">
							<h3 class="sub-featured-title">
								<?php echo esc_html( $sub_featured['title'] ); ?>
							</h3>
							<div class="author-box-inline">
								<img src="<?php echo esc_url( $sub_featured['avatar'] ); ?>" alt="<?php echo esc_attr( $sub_featured['author'] ); ?>" class="author-avatar-lg">
								<div class="author-details-text">
									<span class="author-name-text"><?php echo esc_html( $sub_featured['author'] ); ?></span>
									<span class="author-meta-sub"><?php echo esc_html( $sub_featured['desk'] ); ?></span>
								</div>
							</div>
						</div>
					</a>

					<!-- پالس سریع ۱ -->
					<a href="<?php echo esc_url( $pulse_1['url'] ); ?>" class="hero-pulse-card">
						<div class="pulse-card-text">
							<h4 class="pulse-card-title"><?php echo esc_html( $pulse_1['title'] ); ?></h4>
							<span class="author-meta-sub"><?php echo esc_html( $pulse_1['desk'] ); ?></span>
						</div>
						<div style="width: 80px; flex-shrink: 0; border-radius: 8px; overflow: hidden;" class="ratio-16-9">
							<img src="<?php echo esc_url( $pulse_1['image'] ); ?>" alt="<?php echo esc_attr( $pulse_1['title'] ); ?>" loading="lazy">
						</div>
					</a>

					<!-- پالس سریع ۲ -->
					<a href="<?php echo esc_url( $pulse_2['url'] ); ?>" class="hero-pulse-card">
						<div class="pulse-card-text">
							<h4 class="pulse-card-title"><?php echo esc_html( $pulse_2['title'] ); ?></h4>
							<span class="author-meta-sub"><?php echo esc_html( $pulse_2['desk'] ); ?></span>
						</div>
						<div style="width: 80px; flex-shrink: 0; border-radius: 8px; overflow: hidden;" class="ratio-16-9">
							<img src="<?php echo esc_url( $pulse_2['image'] ); ?>" alt="<?php echo esc_attr( $pulse_2['title'] ); ?>" loading="lazy">
						</div>
					</a>
				</div>

			</section>


			<!-- ══════════════════════════════════════════════════
			     ۲. بخش دیده‌بان (اسلایدر افقی ۶ کارتی با اسکرول هموار)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-monitoring-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-monitoring-title"><?php esc_html_e( 'دیده‌بان', 'revayatiran' ); ?></h2>
						<p class="section-subtitle"><?php esc_html_e( 'روندنگاری و رصد مسائل اولویت‌دار تحولات جاری', 'revayatiran' ); ?></p>
					</div>
					<div class="section-actions-group">
						<!-- قبلی (حرکت به راست در RTL) -->
						<button class="nav-btn" type="button" onclick="window.scrollMonitoring('prev')" aria-label="<?php esc_attr_e( 'دیده‌بان قبلی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'قبلی', 'revayatiran' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
								<path d="M9 18l6-6-6-6"/>
							</svg>
						</button>
						<!-- بعدی (حرکت به چپ در RTL) -->
						<button class="nav-btn" type="button" onclick="window.scrollMonitoring('next')" aria-label="<?php esc_attr_e( 'دیده‌بان بعدی', 'revayatiran' ); ?>" title="<?php esc_attr_e( 'بعدی', 'revayatiran' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
								<path d="M15 18l-6-6 6-6"/>
							</svg>
						</button>
						<a href="<?php echo esc_url( add_query_arg( 'bulletin_type', 'دیده‌بان', $archive_url ) ); ?>" class="link-archive"><?php esc_html_e( 'مشاهده همه ←', 'revayatiran' ); ?></a>
					</div>
				</div>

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
									<p class="card-item-excerpt">
										<?php echo esc_html( $m_card['excerpt'] ); ?>
									</p>
									<div class="byline-row">
										<img src="<?php echo esc_url( $m_card['avatar'] ); ?>" alt="<?php echo esc_attr( $m_card['author'] ); ?>" class="author-avatar-lg">
										<div class="author-details-text">
											<span class="author-name-text"><?php echo esc_html( $m_card['author'] ); ?></span>
											<span class="author-meta-sub"><?php echo esc_html( $m_card['time'] ); ?></span>
										</div>
									</div>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>


			<!-- ══════════════════════════════════════════════════
			     ۳. بخش آینده‌نگاری (ماتریس تصمیم و سناریوخوانی مقایسه‌ای)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-foresight-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-foresight-title"><?php esc_html_e( 'آینده‌نگاری', 'revayatiran' ); ?></h2>
						<p class="section-subtitle"><?php esc_html_e( 'سناریوخوانی تحولات، ارزیابی عدم‌قطعیت‌ها و پیش‌بینی افق‌های پیش‌رو', 'revayatiran' ); ?></p>
					</div>
					<a href="<?php echo esc_url( add_query_arg( 'bulletin_type', 'آینده‌نگاری', $archive_url ) ); ?>" class="link-archive"><?php esc_html_e( 'آرشیو سناریوخوانی‌ها ←', 'revayatiran' ); ?></a>
				</div>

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
								
								<!-- باکس مقایسه دو سناریو -->
								<div class="scenario-dual-box">
									<div class="sc-entry">
										<span class="sc-line-badge active-line" aria-hidden="true"></span>
										<div>
											<strong style="color: #ffffff;"><?php esc_html_e( 'سناریوی مبنا (محتمل):', 'revayatiran' ); ?></strong>
											<?php echo esc_html( $f_card['baseline'] ); ?>
										</div>
									</div>
									<div class="sc-entry">
										<span class="sc-line-badge" aria-hidden="true"></span>
										<div>
											<strong style="color: #ffffff;"><?php esc_html_e( 'سناریوی جایگزین:', 'revayatiran' ); ?></strong>
											<?php echo esc_html( $f_card['alternative'] ); ?>
										</div>
									</div>
								</div>

								<div class="byline-row">
									<img src="<?php echo esc_url( $f_card['avatar'] ); ?>" alt="<?php echo esc_attr( $f_card['author'] ); ?>" class="author-avatar-lg">
									<div class="author-details-text">
										<span class="author-name-text"><?php echo esc_html( $f_card['author'] ); ?></span>
										<span class="author-meta-sub"><?php echo esc_html( $f_card['horizon'] ); ?></span>
									</div>
								</div>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</section>


			<!-- ══════════════════════════════════════════════════
			     ۴. مطالعات راهبردی (۱ لید عریض + ۲ گزارش افقی)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-strategic-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-strategic-title"><?php esc_html_e( 'مطالعات راهبردی', 'revayatiran' ); ?></h2>
						<p class="section-subtitle"><?php esc_html_e( 'تحلیل‌های عمیق ساختاری و ارزیابی کلان تحولات منطقه‌ای', 'revayatiran' ); ?></p>
					</div>
					<a href="<?php echo esc_url( add_query_arg( 'bulletin_type', 'مطالعات راهبردی', $archive_url ) ); ?>" class="link-archive"><?php esc_html_e( 'مخزن مطالعات راهبردی ←', 'revayatiran' ); ?></a>
				</div>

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
								<p class="strategic-lead-desc" style="margin-top: 12px;">
									<?php echo esc_html( $strategic_lead['desc'] ); ?>
								</p>
							</div>
							<div class="byline-row">
								<img src="<?php echo esc_url( $strategic_lead['avatar'] ); ?>" alt="<?php echo esc_attr( $strategic_lead['author'] ); ?>" class="author-avatar-lg">
								<div class="author-details-text">
									<span class="author-name-text"><?php echo esc_html( $strategic_lead['author'] ); ?></span>
									<span class="author-meta-sub"><?php echo esc_html( $strategic_lead['desk'] ); ?></span>
								</div>
							</div>
						</div>
					</a>

					<!-- ۲ گزارش افقی ماگازینی (هر کارت یکپارچه کلیک‌خور) -->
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
									<div class="byline-row">
										<img src="<?php echo esc_url( $s_item['avatar'] ); ?>" alt="<?php echo esc_attr( $s_item['author'] ); ?>" class="author-avatar-lg">
										<div class="author-details-text">
											<span class="author-name-text"><?php echo esc_html( $s_item['author'] ); ?></span>
											<span class="author-meta-sub"><?php echo esc_html( $s_item['desk'] ); ?></span>
										</div>
									</div>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>


			<!-- ══════════════════════════════════════════════════
			     ۵. پرونده ویژه اتاق وضعیت (هدینگ بزرگ با سربرگ استاندارد)
			     ══════════════════════════════════════════════════ -->
			<section aria-labelledby="section-dossier-title">
				<div class="section-header">
					<div class="section-title-wrap">
						<h2 class="section-title" id="section-dossier-title"><?php esc_html_e( 'پرونده ویژه اتاق وضعیت', 'revayatiran' ); ?></h2>
						<p class="section-subtitle"><?php esc_html_e( 'واکاوی عمیق، چندوجهی و اسنادی مسائل راهبردی اولویت‌دار', 'revayatiran' ); ?></p>
					</div>
					<a href="<?php echo esc_url( add_query_arg( 'bulletin_type', 'پرونده ویژه', $archive_url ) ); ?>" class="link-archive"><?php esc_html_e( 'آرشیو پرونده‌های ویژه ←', 'revayatiran' ); ?></a>
				</div>

				<div class="dossier-anchor-block">
					<!-- ستون راست: کاور و تبیین پرونده (لینک یکپارچه) -->
					<a href="<?php echo esc_url( $dossier_anchor['url'] ); ?>" class="dossier-cover-link">
						<div class="ratio-16-9" style="border-radius: 14px;">
							<img src="<?php echo esc_url( $dossier_anchor['image'] ); ?>" alt="<?php echo esc_attr( $dossier_anchor['title'] ); ?>" loading="lazy" decoding="async">
						</div>
						<div>
							<h3 class="dossier-main-title">
								<?php echo esc_html( $dossier_anchor['title'] ); ?>
							</h3>
							<p class="dossier-main-desc" style="margin-top: 10px;">
								<?php echo esc_html( $dossier_anchor['desc'] ); ?>
							</p>
						</div>
						<div class="byline-row">
							<img src="<?php echo esc_url( $dossier_anchor['avatar'] ); ?>" alt="<?php echo esc_attr( $dossier_anchor['author'] ); ?>" class="author-avatar-lg">
							<div class="author-details-text">
								<span class="author-name-text"><?php echo esc_html( $dossier_anchor['author'] ); ?></span>
								<span class="author-meta-sub"><?php echo esc_html( $dossier_anchor['desk'] ); ?></span>
							</div>
						</div>
					</a>

					<!-- ستون چپ: یادداشت‌های مرتبط پرونده (بدون شماره و باوقار) -->
					<div class="dossier-linked-list">
						<?php foreach ( $dossier_anchor['notes'] as $n_idx => $note ) : ?>
							<a href="<?php echo esc_url( $note['url'] ); ?>" class="dossier-linked-item">
								<div class="dossier-linked-thumb">
									<img src="<?php echo esc_url( $note['image'] ); ?>" alt="<?php echo esc_attr( $note['title'] ); ?>" loading="lazy">
								</div>
								<div class="dossier-linked-body">
									<h4 class="dossier-linked-title"><?php echo esc_html( $note['title'] ); ?></h4>
									<span class="author-meta-sub"><?php echo esc_html( $note['meta'] ); ?></span>
								</div>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>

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
	var authorEl = document.getElementById('heroAuthor');
	var deskEl = document.getElementById('heroDesk');
	var avatarEl = document.getElementById('heroAvatar');
	var heroStage = document.getElementById('heroLeadStage');
	var heroTimer = null;
	var HERO_INTERVAL = 5000;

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
			if (authorEl) authorEl.textContent = cur.author;
			if (deskEl) deskEl.textContent = cur.desk;
			if (avatarEl && cur.avatar) avatarEl.src = cur.avatar;
		}
	}

	function startHeroAutoplay() {
		stopHeroAutoplay();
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
	var MONITORING_INTERVAL = 3800;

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
