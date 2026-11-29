<?php
/**
 * تنظیمات سفارشی‌سازی (Customizer) صفحه آرشیو اتاق وضعیت
 *
 * این فایل با پیروی از الگوی Schema-Driven فایل customizer.php، پنل مستقل
 * «روایت ایران — اتاق وضعیت» را ثبت کرده و مدیریت تیتر، زیرتیتر، نوع محتوا،
 * گونه بولتن، سطح محرمانگی، تعداد و ترتیب ۵ سکشن صفحه اتاق وضعیت را فراهم می‌کند.
 *
 * @package RevayatIran
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * فهرست بخش‌های صفحه اتاق وضعیت و مقادیر پیش‌فرض آن‌ها.
 *
 * @return array<string, array<string, mixed>>
 */
function revayat_sr_sections(): array {
	return array(
		'topbar'     => array(
			'label' => 'نوار بالای صفحه',
			'title' => 'اتاق وضعیت',
			'sub'   => 'سامانه رصد و ارزیابی مسائل اولویت‌دار',
			'badge' => 'بخش اختصاصی اعضای پژوهشگر',
		),
		'hero'       => array(
			'label'              => 'ویترین و هیرو',
			'slides_count'       => 3,
			'pulses_count'       => 2,
			'situation_category' => 'hero',
			'bulletin_type'      => '',
			'autoplay_ms'        => 5000,
		),
		'monitoring' => array(
			'label'              => 'بخش دیده‌بان',
			'title'              => 'دیده‌بان',
			'subtitle'           => 'روندنگاری و رصد مسائل اولویت‌دار تحولات جاری',
			'archive_label'      => 'مشاهده همه ←',
			'situation_category' => 'monitoring',
			'bulletin_type'      => '',
			'count'              => 6,
			'autoplay_ms'        => 3800,
		),
		'foresight'  => array(
			'label'              => 'بخش آینده‌نگاری',
			'title'              => 'آینده‌نگاری',
			'subtitle'           => 'سناریوخوانی تحولات، ارزیابی عدم‌قطعیت‌ها و پیش‌بینی افق‌های پیش‌رو',
			'archive_label'      => 'آرشیو سناریوخوانی‌ها ←',
			'situation_category' => 'foresight',
			'bulletin_type'      => '',
			'count'              => 4,
		),
		'strategic'  => array(
			'label'              => 'بخش مطالعات راهبردی',
			'title'              => 'مطالعات راهبردی',
			'subtitle'           => 'تحلیل‌های عمیق ساختاری و ارزیابی کلان تحولات منطقه‌ای',
			'archive_label'      => 'مخزن مطالعات راهبردی ←',
			'situation_category' => 'strategic',
			'bulletin_type'      => '',
			'count'              => 3,
		),
		'dossier'    => array(
			'label'              => 'بخش پرونده ویژه',
			'title'              => 'پرونده ویژه اتاق وضعیت',
			'subtitle'           => 'واکاوی عمیق، چندوجهی و اسنادی مسائل راهبردی اولویت‌دار',
			'archive_label'      => 'آرشیو پرونده‌های ویژه ←',
			'situation_category' => 'dossier',
			'bulletin_type'      => '',
			'notes_count'        => 4,
		),
	);
}

/**
 * گزینه‌های نوع محتوا (Post Types) مجاز برای سکشن‌های اتاق وضعیت.
 *
 * @return array<string, string>
 */
function revayat_sr_post_type_choices(): array {
	$choices = array(
		'situation_room' => 'بولتن اتاق وضعیت (situation_room)',
	);

	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $obj ) {
		if ( in_array( $name, array( 'attachment', 'page', 'situation_room' ), true ) ) {
			continue;
		}
		$choices[ $name ] = $obj->labels->singular_name . ' (' . $name . ')';
	}

	return $choices;
}

/**
 * گزینه‌های دسته‌بندی اختصاصی اتاق وضعیت (تاکسونومی situation_category).
 *
 * @return array<string, string>
 */
function revayat_sr_situation_category_choices(): array {
	$choices = array(
		'' => 'همه دسته‌بندی‌های اتاق وضعیت',
	);

	if ( taxonomy_exists( 'situation_category' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'situation_category',
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);
		if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$choices[ $term->slug ] = $term->name;
			}
		}
	}

	return $choices;
}

/**
 * گزینه‌های گونه بولتن (_revayat_bulletin_type).
 *
 * @return array<string, string>
 */
function revayat_sr_bulletin_type_choices(): array {
	return array(
		''                => 'همه گونه‌های بولتن',
		'دیده‌بان'        => 'دیده‌بان',
		'آینده‌نگاری'     => 'آینده‌نگاری',
		'مطالعات راهبردی' => 'مطالعات راهبردی',
		'پرونده ویژه'     => 'پرونده ویژه',
		'برآورد راهبردی'  => 'برآورد راهبردی',
		'سناریوی تقابل'   => 'سناریوی تقابل',
		'مستند تصویری'    => 'مستند تصویری',
		'بولتن آماری'     => 'بولتن آماری',
	);
}

/**
 * گزینه‌های سطح محرمانگی (تاکسونومی security_level).
 *
 * @return array<string, string>
 */
function revayat_sr_security_level_choices(): array {
	$choices = array(
		'' => 'همه سطوح محرمانگی',
	);

	if ( taxonomy_exists( 'security_level' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'security_level',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$choices[ $term->slug ] = $term->name;
			}
		}
	}

	return $choices;
}

/**
 * گزینه‌های دسته‌بندی استاندارد وردپرس (برای زمانی که نوع محتوا نوشته یا غیربولتن باشد).
 *
 * @return array<string, string>
 */
function revayat_sr_category_choices(): array {
	$choices = array(
		'' => 'همه دسته‌بندی‌ها',
	);

	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
		)
	);
	if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$choices[ (string) $term->term_id ] = $term->name;
		}
	}

	return $choices;
}

/**
 * اسکیمای کامل تنظیمات سفارشی‌سازی صفحه اتاق وضعیت.
 *
 * @return array<string, array<string, mixed>>
 */
function revayat_sr_customizer_schema(): array {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}

	$sections              = revayat_sr_sections();
	$post_types            = revayat_sr_post_type_choices();
	$situation_categories  = revayat_sr_situation_category_choices();
	$bulletin_types        = revayat_sr_bulletin_type_choices();
	$security_levels       = revayat_sr_security_level_choices();
	$categories            = revayat_sr_category_choices();
	$orderby_choices  = array(
		'date'       => 'تاریخ انتشار',
		'modified'   => 'آخرین ویرایش',
		'title'      => 'عنوان',
		'menu_order' => 'ترتیب دستی',
	);
	$order_choices    = array(
		'DESC' => 'نزولی (جدیدترین)',
		'ASC'  => 'صعودی (قدیمی‌ترین)',
	);

	$schema = array();

	// ۱. تنظیمات نوار بالای صفحه
	$tb = $sections['topbar'];
	$schema['topbar_enabled'] = array( 'section' => 'topbar', 'label' => 'نمایش نوار بالای صفحه', 'type' => 'checkbox', 'default' => true );
	$schema['topbar_title']   = array( 'section' => 'topbar', 'label' => 'عنوان اصلی', 'type' => 'text', 'default' => $tb['title'] );
	$schema['topbar_sub']     = array( 'section' => 'topbar', 'label' => 'زیرعنوان توضیحی', 'type' => 'text', 'default' => $tb['sub'] );
	$schema['topbar_badge']   = array( 'section' => 'topbar', 'label' => 'متن نشان کناری', 'type' => 'text', 'default' => $tb['badge'] );

	// ۲. تنظیمات مشترک ۵ سکشن محتوایی
	foreach ( array( 'hero', 'monitoring', 'foresight', 'strategic', 'dossier' ) as $sec ) {
		$info = $sections[ $sec ];

		$schema[ $sec . '_enabled' ] = array(
			'section' => $sec,
			'label'   => 'نمایش این سکشن',
			'type'    => 'checkbox',
			'default' => true,
		);

		if ( 'hero' !== $sec ) {
			$schema[ $sec . '_title' ] = array(
				'section' => $sec,
				'label'   => 'تیتر بخش',
				'type'    => 'text',
				'default' => $info['title'],
			);
			$schema[ $sec . '_subtitle' ] = array(
				'section' => $sec,
				'label'   => 'زیرتیتر بخش',
				'type'    => 'textarea',
				'default' => $info['subtitle'],
			);
			$schema[ $sec . '_archive_label' ] = array(
				'section' => $sec,
				'label'   => 'متن لینک آرشیو',
				'type'    => 'text',
				'default' => $info['archive_label'],
			);
		}

		$schema[ $sec . '_post_type' ] = array(
			'section' => $sec,
			'label'   => 'نوع محتوا',
			'type'    => 'select',
			'choices' => $post_types,
			'default' => 'situation_room',
		);

		$schema[ $sec . '_situation_category' ] = array(
			'section'     => $sec,
			'label'       => 'دسته‌بندی متصل اتاق وضعیت',
			'type'        => 'select',
			'choices'     => $situation_categories,
			'default'     => $info['situation_category'],
			'description' => 'در صورت انتخاب «بولتن اتاق وضعیت»، مطالبی که سردبیر در این دسته تیک زده باشد در این سکشن نمایش داده می‌شوند.',
		);

		$schema[ $sec . '_bulletin_type' ] = array(
			'section'     => $sec,
			'label'       => 'گونه بولتن (فیلتر اختیاری متا)',
			'type'        => 'select',
			'choices'     => $bulletin_types,
			'default'     => $info['bulletin_type'],
			'description' => 'اختیاری؛ فقط در صورتی انتخاب کنید که بخواهید بر اساس متای قدیمی گونه بولتن هم فیلتر شود.',
		);

		$schema[ $sec . '_security_level' ] = array(
			'section' => $sec,
			'label'   => 'سطح محرمانگی',
			'type'    => 'select',
			'choices' => $security_levels,
			'default' => '',
		);

		$schema[ $sec . '_category' ] = array(
			'section'     => $sec,
			'label'       => 'دسته‌بندی وردپرس (برای نوشته‌های عادی)',
			'type'        => 'select',
			'choices'     => $categories,
			'default'     => '',
			'description' => 'تنها زمانی اعمال می‌شود که نوع محتوای انتخابی «نوشته» باشد.',
		);

		if ( 'hero' === $sec ) {
			$schema['hero_slides_count'] = array(
				'section' => 'hero',
				'label'   => 'تعداد اسلایدهای کروسل اصلی',
				'type'    => 'number',
				'min'     => 1,
				'max'     => 6,
				'default' => $info['slides_count'],
			);
			$schema['hero_pulses_count'] = array(
				'section' => 'hero',
				'label'   => 'تعداد پالس‌های سریع کناری',
				'type'    => 'number',
				'min'     => 0,
				'max'     => 4,
				'default' => $info['pulses_count'],
			);
			$schema['hero_autoplay_ms'] = array(
				'section'     => 'hero',
				'label'       => 'سرعت پخش خودکار (میلی‌ثانیه)',
				'type'        => 'number',
				'min'         => 0,
				'max'         => 15000,
				'default'     => $info['autoplay_ms'],
				'description' => 'مقدار ۰ پخش خودکار را غیرفعال می‌کند.',
			);
		} elseif ( 'dossier' === $sec ) {
			$schema['dossier_notes_count'] = array(
				'section' => 'dossier',
				'label'   => 'تعداد یادداشت‌های متصل',
				'type'    => 'number',
				'min'     => 1,
				'max'     => 8,
				'default' => $info['notes_count'],
			);
		} else {
			$max_items = 'strategic' === $sec ? 9 : ( 'foresight' === $sec ? 12 : 16 );
			$schema[ $sec . '_count' ] = array(
				'section' => $sec,
				'label'   => 'تعداد مطالب نمایشی',
				'type'    => 'number',
				'min'     => 1,
				'max'     => $max_items,
				'default' => $info['count'],
			);
			if ( 'monitoring' === $sec ) {
				$schema['monitoring_autoplay_ms'] = array(
					'section'     => 'monitoring',
					'label'       => 'سرعت پخش خودکار دیده‌بان (میلی‌ثانیه)',
					'type'        => 'number',
					'min'         => 0,
					'max'         => 15000,
					'default'     => $info['autoplay_ms'],
					'description' => 'مقدار ۰ پخش خودکار را غیرفعال می‌کند.',
				);
			}
		}

		$schema[ $sec . '_orderby' ] = array(
			'section' => $sec,
			'label'   => 'مرتب‌سازی بر اساس',
			'type'    => 'select',
			'choices' => $orderby_choices,
			'default' => 'date',
		);
		$schema[ $sec . '_order' ] = array(
			'section' => $sec,
			'label'   => 'جهت مرتب‌سازی',
			'type'    => 'select',
			'choices' => $order_choices,
			'default' => 'DESC',
		);
	}

	$cached = $schema;
	return $schema;
}

/**
 * پاک‌سازی و اعتبارسنجی مقادیر تنظیمات سفارشی‌سازی اتاق وضعیت.
 *
 * @param mixed  $value   مقدار ورودی.
 * @param object $setting آبجکت تنظیم Customizer.
 * @return mixed
 */
function revayat_sr_sanitize_customizer( $value, $setting ) {
	$prefix = 'revayat_sr_';
	$key    = str_starts_with( $setting->id, $prefix ) ? substr( $setting->id, strlen( $prefix ) ) : $setting->id;
	$field  = revayat_sr_customizer_schema()[ $key ] ?? null;

	if ( ! $field || ! is_scalar( $value ) ) {
		return $field['default'] ?? null;
	}

	switch ( $field['type'] ) {
		case 'checkbox':
			return in_array( $value, array( true, 1, '1' ), true );
		case 'number':
			return max( (int) $field['min'], min( (int) $field['max'], (int) $value ) );
		case 'select':
			return array_key_exists( (string) $value, $field['choices'] ) ? (string) $value : $field['default'];
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * خواندن امن یک تنظیم از اسکیمای اتاق وضعیت.
 *
 * @param string $key کلید تنظیم بدون پیشوند revayat_sr_.
 * @return mixed
 */
function revayat_sr_setting( string $key ) {
	$field = revayat_sr_customizer_schema()[ $key ] ?? null;
	if ( ! $field ) {
		return null;
	}

	$id = 'revayat_sr_' . $key;
	return revayat_sr_sanitize_customizer( get_theme_mod( $id, $field['default'] ), (object) array( 'id' => $id ) );
}

/**
 * ثبت پنل، بخش‌ها و کنترل‌های اتاق وضعیت در Customizer وردپرس.
 *
 * @param WP_Customize_Manager $manager مدیر Customizer.
 */
function revayat_sr_customize_register( $manager ): void {
	$manager->add_panel(
		'revayat_situation_room',
		array(
			'title'       => 'روایت ایران — اتاق وضعیت',
			'description' => 'مدیریت تیتر، زیرتیتر، نوع محتوا، گونه بولتن و تعداد نمایش سکشن‌های صفحه اتاق وضعیت.',
			'priority'    => 32,
		)
	);

	$priority = 10;
	foreach ( revayat_sr_sections() as $section_key => $info ) {
		$manager->add_section(
			'revayat_sr_' . $section_key,
			array(
				'title'    => $info['label'],
				'panel'    => 'revayat_situation_room',
				'priority' => $priority,
			)
		);
		$priority += 10;
	}

	foreach ( revayat_sr_customizer_schema() as $key => $field ) {
		$id = 'revayat_sr_' . $key;
		$manager->add_setting(
			$id,
			array(
				'default'           => $field['default'],
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => 'revayat_sr_sanitize_customizer',
				'transport'         => 'refresh',
			)
		);

		$args = array(
			'label'       => $field['label'],
			'section'     => 'revayat_sr_' . $field['section'],
			'type'        => $field['type'],
			'description' => $field['description'] ?? '',
		);

		if ( isset( $field['choices'] ) ) {
			$args['choices'] = $field['choices'];
		}
		if ( isset( $field['min'] ) ) {
			$args['input_attrs'] = array(
				'min'  => $field['min'],
				'max'  => $field['max'],
				'step' => str_ends_with( $key, 'autoplay_ms' ) ? 200 : 1,
			);
		}

		$manager->add_control( $id, $args );
	}
}
add_action( 'customize_register', 'revayat_sr_customize_register' );

/**
 * اجرای کوئری استاندارد برای دریافت مطالب یک سکشن بر اساس تنظیمات Customizer.
 *
 * @param string $section_key کلید سکشن (hero|monitoring|foresight|strategic|dossier).
 * @param int    $limit       تعداد حداکثر مطالب.
 * @return array<int, WP_Post>
 */
function revayat_sr_query_section_posts( string $section_key, int $limit = 6 ): array {
	$post_type          = (string) revayat_sr_setting( $section_key . '_post_type' );
	$situation_category = (string) revayat_sr_setting( $section_key . '_situation_category' );
	$bulletin_type      = (string) revayat_sr_setting( $section_key . '_bulletin_type' );
	$security_level     = (string) revayat_sr_setting( $section_key . '_security_level' );
	$category           = (string) revayat_sr_setting( $section_key . '_category' );
	$orderby            = (string) revayat_sr_setting( $section_key . '_orderby' );
	$order              = (string) revayat_sr_setting( $section_key . '_order' );

	$args = array(
		'post_type'      => $post_type ?: 'situation_room',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, $limit ),
		'orderby'        => $orderby ?: 'date',
		'order'          => $order ?: 'DESC',
		'no_found_rows'  => true,
	);

	if ( 'situation_room' === $args['post_type'] && '' !== $bulletin_type ) {
		if ( 'دیده‌بان' === $bulletin_type ) {
			$args['meta_query'] = array(
				array(
					'key'     => '_revayat_bulletin_type',
					'value'   => array( 'دیده‌بان', 'دیده‌بان روندها', 'monitoring' ),
					'compare' => 'IN',
				),
			);
		} else {
			$args['meta_query'] = array(
				array(
					'key'   => '_revayat_bulletin_type',
					'value' => $bulletin_type,
				),
			);
		}
	}

	if ( 'situation_room' === $args['post_type'] ) {
		$tax_queries = array();

		if ( '' !== $situation_category && taxonomy_exists( 'situation_category' ) ) {
			$tax_queries[] = array(
				'taxonomy'         => 'situation_category',
				'field'            => 'slug',
				'terms'            => $situation_category,
				'include_children' => true,
			);
		}

		if ( '' !== $security_level && taxonomy_exists( 'security_level' ) ) {
			$tax_queries[] = array(
				'taxonomy' => 'security_level',
				'field'    => 'slug',
				'terms'    => $security_level,
			);
		}

		if ( ! empty( $tax_queries ) ) {
			if ( count( $tax_queries ) > 1 ) {
				$tax_queries['relation'] = 'AND';
			}
			$args['tax_query'] = $tax_queries;
		}
	}

	if ( 'post' === $args['post_type'] && '' !== $category ) {
		$args['cat'] = absint( $category );
	}

	return get_posts( $args );
}

/**
 * تولید نشانی آرشیو واقعی هر سکشن بر اساس دسته‌بندی متصل آن در Customizer.
 *
 * @param string $section_key  کلید سکشن.
 * @param string $fallback_url نشانی جایگزین آرشیو.
 * @return string
 */
function revayat_sr_section_archive_url( string $section_key, string $fallback_url = '' ): string {
	$base_archive = $fallback_url ?: (string) get_post_type_archive_link( 'situation_room' );
	$post_type    = (string) revayat_sr_setting( $section_key . '_post_type' );

	if ( 'situation_room' === $post_type && taxonomy_exists( 'situation_category' ) ) {
		$cat_slug = (string) revayat_sr_setting( $section_key . '_situation_category' );
		if ( '' !== $cat_slug ) {
			$term_link = get_term_link( $cat_slug, 'situation_category' );
			if ( ! is_wp_error( $term_link ) ) {
				return (string) $term_link;
			}
		}
	} elseif ( 'post' === $post_type ) {
		$cat_id = absint( revayat_sr_setting( $section_key . '_category' ) );
		if ( $cat_id > 0 ) {
			$cat_link = get_category_link( $cat_id );
			if ( ! is_wp_error( $cat_link ) ) {
				return (string) $cat_link;
			}
		}
	}

	return $base_archive;
}
