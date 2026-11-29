<?php
/**
 * قالب آرشیو تاکسونومی برچسب‌های یادداشت تحلیلی (analyst_tag).
 *
 * چرا این فایل لازم است؟
 * وردپرس برای نمایش صفحات آرشیو `/analyst-tag/{slug}/` به فایل `taxonomy-analyst_tag.php` در ریشه قالب نیاز دارد.
 *
 * چه مسئولیتی دارد؟
 * ارجاع مستقیم به قالب مشترک `taxonomy-analyst_field.php` بدون تکرار هیچ‌گونه منطق یا چیدمان HTML.
 *
 * ارتباط با معماری:
 * منطق کوئری توسط `Revayat_Companion_Content_Service::get_archive_data` و استایل توسط بسته `analyst-archive` مدیریت می‌شود.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/taxonomy-analyst_field.php';
