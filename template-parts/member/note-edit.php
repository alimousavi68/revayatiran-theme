<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$id = absint( $_GET['post_id'] ?? $_GET['edit_submission'] ?? 0 ); $note = $id ? Revayat_Companion_Member_Notes::get( $id, $args['user']->ID ) : null;
if ( $id && ! $note ) { echo '<p class="rv-member-notice">یادداشت در دسترس نیست.</p>'; return; }
$version       = $note ? (int) get_post_meta( $id, '_rv_note_version', true ) : 0;
$review_status = $note ? (string) get_post_meta( $id, '_revayat_review_status', true ) : '';
$editable      = ! $note || ( 'publish' !== $note->post_status && 'approved' !== $review_status );
$feedback      = $note ? get_post_meta( $id, '_revayat_editorial_note', true ) : '';
$limits   = class_exists( 'Revayat_Companion_Note_Media' ) ? Revayat_Companion_Note_Media::limits() : array( 'max_bytes' => MB_IN_BYTES, 'max_inline' => 4, 'min_dimension' => 300, 'max_dimension' => 2000, 'max_pixels' => 4000000, 'allowed_mimes' => array( 'image/jpeg', 'image/png', 'image/webp' ) );
$featured = ( $note && class_exists( 'Revayat_Companion_Note_Media' ) ) ? Revayat_Companion_Note_Media::featured_state( $id ) : array( 'featured_id' => 0, 'featured_url' => '' );
$inlines  = ( $note && class_exists( 'Revayat_Companion_Note_Media' ) ) ? Revayat_Companion_Note_Media::list_inline_images( $id, $args['user']->ID ) : array();
$mb_val   = $limits['max_bytes'] / MB_IN_BYTES;
$max_mb   = number_format_i18n( $mb_val, floor( $mb_val ) == $mb_val ? 0 : 1 );
$min_dim  = number_format_i18n( $limits['min_dimension'] ?? 300 );
$max_dim  = number_format_i18n( $limits['max_dimension'] ?? 2000 );
$max_tags = class_exists( 'Revayat_Companion_Member_Notes' ) ? Revayat_Companion_Member_Notes::MAX_TAGS : 3;
$tag_names = ( $note && taxonomy_exists( 'analyst_tag' ) ) ? wp_get_object_terms( $id, 'analyst_tag', array( 'fields' => 'names' ) ) : array();
$tag_names = is_wp_error( $tag_names ) ? array() : array_values( $tag_names );
$selected_fields = $note ? wp_get_object_terms( $id, 'analyst_field', array( 'fields' => 'all' ) ) : array();
$selected_fields = is_wp_error( $selected_fields ) ? array() : $selected_fields;
if ( $feedback ) { echo '<div class="rv-member-notice"><strong>پیام تحریریه</strong><p>' . esc_html( $feedback ) . '</p></div>'; }
if ( $note && 'pending' === $note->post_status && 'approved' !== $review_status ) { echo '<div class="rv-member-notice"><strong>در انتظار بررسی تحریریه</strong><p>پیش از تأیید یا رد مدیر می‌توانید یادداشت را ویرایش یا حذف کنید؛ با ذخیره تغییرات، یادداشت موقتاً به پیش‌نویس برمی‌گردد تا دوباره ارسال کنید.</p></div>'; }
?>
<?php if ( ! $editable ) : ?><article class="rv-member-card"><span class="rv-member-badge">منتشرشده</span><h2><?php echo esc_html( $note->post_title ); ?></h2><?php if ( $selected_fields || $tag_names ) : ?><div class="rv-note-pending-terms"><?php foreach ( $selected_fields as $sf ) { echo '<span class="rv-member-badge">' . esc_html( $sf->name ) . '</span>'; } foreach ( $tag_names as $tn ) { echo '<span class="rv-member-badge">#' . esc_html( $tn ) . '</span>'; } ?></div><?php endif; ?><?php if ( ! empty( $featured['featured_url'] ) ) : ?><figure class="rv-note-pending-cover"><img src="<?php echo esc_url( $featured['featured_url'] ); ?>" alt="<?php echo esc_attr( $note->post_title ); ?>"></figure><?php endif; ?><div class="rv-note-pending-body"><?php echo wp_kses_post( wpautop( $note->post_content ) ); ?></div><p>این یادداشت منتشر شده است و از پنل قابل ویرایش یا حذف نیست.</p><div class="rv-member-actions"><a class="rv-member-button" href="<?php echo esc_url( get_permalink( $id ) ); ?>">مشاهده یادداشت در سایت</a><a class="rv-member-secondary" href="<?php echo esc_url( home_url( '/dashboard/?view=notes' ) ); ?>">بازگشت به فهرست</a></div></article>
<?php else : $fields = get_terms( array( 'taxonomy' => 'analyst_field', 'hide_empty' => false ) ); $selected = wp_list_pluck( $selected_fields, 'term_id' ); ?>
<form class="rv-member-card rv-member-form rv-note-composer" data-rv-form data-dirty-guard data-note-editor enctype="multipart/form-data" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="revayat_member_note"><?php wp_nonce_field( 'rv_member_note', 'rv_nonce' ); ?><input type="hidden" name="post_id" value="<?php echo esc_attr( $id ); ?>"><input type="hidden" name="version" value="<?php echo esc_attr( $version ); ?>"><input type="hidden" name="request_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
<div class="rv-note-top-row">
	<label class="rv-note-title-field">عنوان یادداشت<input name="post_title" required minlength="5" maxlength="200" value="<?php echo esc_attr( $note->post_title ?? '' ); ?>" placeholder="عنوان دقیق و روشن برای یادداشت تحلیلی..."></label>
	<label class="rv-note-topic-field">موضوع<select name="analyst_field"><option value="0">انتخاب موضوع</option><?php if ( ! is_wp_error( $fields ) ) { foreach ( $fields as $field ) { echo '<option value="' . esc_attr( $field->term_id ) . '" ' . selected( in_array( $field->term_id, $selected, true ), true, false ) . '>' . esc_html( $field->name ) . '</option>'; } } ?></select></label>
</div>
<section class="rv-note-editor-wrap" data-note-inline-media data-inline-dropzone data-max-inline="<?php echo esc_attr( $limits['max_inline'] ); ?>">
	<div class="rv-note-editor-head">
		<label for="rv-note-content">متن یادداشت</label>
		<div class="rv-note-inline-actions">
			<input type="file" accept="image/jpeg,image/png,image/webp" class="screen-reader-text" data-inline-image-input>
			<button type="button" class="rv-note-chip-btn" data-inline-upload-trigger title="یا تصویر را به این بخش بکشید و رها کنید" <?php echo count( $inlines ) >= $limits['max_inline'] ? 'disabled' : ''; ?>><i class="ph ph-image-square" aria-hidden="true"></i><span>افزودن تصویر</span></button>
			<span class="rv-member-badge rv-note-quota" data-inline-quota><?php echo esc_html( number_format_i18n( count( $inlines ) ) . ' از ' . number_format_i18n( $limits['max_inline'] ) ); ?> تصویر</span>
			<details class="rv-note-hint-pop">
				<summary aria-label="راهنما و توصیه بهینه‌سازی تصویر" title="راهنما و توصیه بهینه‌سازی تصویر"><i class="ph ph-info" aria-hidden="true"></i><span>راهنما</span></summary>
				<div class="rv-note-hint-pop__body rv-note-media-tip">
					<strong>محدودیت‌ها و ابزار رایگان کاهش حجم:</strong>
					<ul>
						<li>حداکثر <?php echo esc_html( number_format_i18n( $limits['max_inline'] ) ); ?> تصویر درون متن · هر تصویر تا <?php echo esc_html( $max_mb ); ?> مگابایت (JPG، PNG، WebP).</li>
						<li>ابعاد مجاز: <?php echo esc_html( $min_dim ); ?>×<?php echo esc_html( $min_dim ); ?> تا <?php echo esc_html( $max_dim ); ?>×<?php echo esc_html( $max_dim ); ?> پیکسل (یا کشیدن و رها کردن مستقیم در ویرایشگر).</li>
						<li>برای کاهش رایگان حجم و تغییر ابعاد تصویر قبل از آپلود می‌توانید از <a href="https://squoosh.app" target="_blank" rel="noopener noreferrer">Squoosh.app</a> (مستقیم در مرورگر و امن) استفاده کنید؛ متادیتای EXIF هنگام ذخیره حذف می‌شود.</li>
					</ul>
				</div>
			</details>
		</div>
	</div>
	<span class="rv-note-inline__status" data-inline-status role="status" hidden></span>
	<div class="rv-note-inline-strip" data-inline-list><?php foreach ( $inlines as $item ) : ?><div class="rv-note-inline-chip" data-inline-item data-attachment-id="<?php echo esc_attr( $item['id'] ); ?>" data-url="<?php echo esc_url( $item['url'] ); ?>" data-width="<?php echo esc_attr( $item['width'] ); ?>" data-height="<?php echo esc_attr( $item['height'] ); ?>"><img src="<?php echo esc_url( $item['thumb_url'] ); ?>" alt=""><span><?php echo esc_html( $item['width'] . '×' . $item['height'] ); ?></span><div class="rv-note-inline-chip__btns"><button type="button" class="rv-note-mini-btn" data-inline-insert title="درج در محل نشانگر متن">درج</button><button type="button" class="rv-note-mini-btn is-danger" data-inline-delete title="حذف تصویر">حذف</button></div></div><?php endforeach; ?></div>
	<?php wp_editor( $note->post_content ?? '', 'rv-note-content', array( 'textarea_name' => 'post_content', 'media_buttons' => false, 'textarea_rows' => 15, 'teeny' => true, 'quicktags' => false ) ); ?>
</section>
<div class="rv-note-meta-grid">
	<div class="rv-note-meta-col">
		<label class="rv-note-excerpt-field">خلاصه (اختیاری)<textarea name="post_excerpt" rows="3" maxlength="1500" placeholder="چکیده کوتاه یادداشت برای نمایش در فهرست‌ها و ابتدای صفحه..."><?php echo esc_textarea( $note->post_excerpt ?? '' ); ?></textarea></label>
		<section class="rv-note-tags-field" data-note-tags data-max-tags="<?php echo esc_attr( $max_tags ); ?>">
			<div class="rv-note-tags-field__head">
				<label for="rv-note-tag-input">برچسب‌ها (اختیاری)</label>
				<span class="rv-member-badge rv-note-quota" data-tags-quota><?php echo esc_html( number_format_i18n( count( $tag_names ) ) . ' از ' . number_format_i18n( $max_tags ) ); ?> برچسب</span>
			</div>
			<div class="rv-note-tag-box" data-tags-box>
				<?php foreach ( $tag_names as $tname ) : ?>
					<span class="rv-note-tag-chip" data-tag-chip="<?php echo esc_attr( $tname ); ?>"><span>#<?php echo esc_html( $tname ); ?></span><button type="button" data-tag-remove="<?php echo esc_attr( $tname ); ?>" aria-label="حذف برچسب">×</button></span>
				<?php endforeach; ?>
				<input id="rv-note-tag-input" type="text" data-tag-entry maxlength="32" placeholder="مثلاً: امنیت انرژی (Enter)" <?php echo count( $tag_names ) >= $max_tags ? 'disabled' : ''; ?>>
			</div>
			<input type="hidden" name="analyst_tags" data-tags-value value="<?php echo esc_attr( implode( ',', $tag_names ) ); ?>">
			<small class="rv-member-help">اگر موضوع کلی‌تر انتخاب کردید، تا <?php echo esc_html( number_format_i18n( $max_tags ) ); ?> برچسب کوتاه با Enter یا ویرگول بسازید.</small>
		</section>
	</div>
	<section class="rv-note-featured-card" data-note-featured>
		<div class="rv-note-featured-card__head">
			<span>تصویر شاخص</span>
			<details class="rv-note-hint-pop">
				<summary aria-label="راهنما و توصیه تصویر شاخص" title="راهنما و توصیه تصویر شاخص"><i class="ph ph-info" aria-hidden="true"></i><span>توصیه</span></summary>
				<div class="rv-note-hint-pop__body rv-note-media-tip">
					<strong>توصیه بهینه‌سازی تصویر:</strong>
					<p>پیش از بارگذاری، تصویر را با ابزار رایگان <a href="https://squoosh.app" target="_blank" rel="noopener noreferrer">Squoosh.app</a> به فرمت WebP یا JPG فشرده و حداکثر <?php echo esc_html( $max_dim ); ?>×<?php echo esc_html( $max_dim ); ?> پیکسل تبدیل کنید تا هم زیر <?php echo esc_html( $max_mb ); ?> مگابایت بماند و هم سرعت صفحه حفظ شود (حداقل <?php echo esc_html( $min_dim ); ?>×<?php echo esc_html( $min_dim ); ?> پیکسل).</p>
				</div>
			</details>
		</div>
		<div class="rv-note-dropzone <?php echo ! empty( $featured['featured_url'] ) ? 'has-image' : ''; ?>" data-note-featured-dropzone>
			<input id="rv-note-featured-input" type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" class="screen-reader-text" data-note-featured-input>
			<input type="hidden" name="remove_featured_image" value="0" data-note-featured-remove>
			<label for="rv-note-featured-input" class="rv-note-dropzone__surface" data-note-featured-trigger>
				<img src="<?php echo esc_url( $featured['featured_url'] ?? '' ); ?>" alt="پیش‌نمایش تصویر شاخص" data-note-featured-preview <?php echo empty( $featured['featured_url'] ) ? 'hidden' : ''; ?>>
				<div class="rv-note-dropzone__empty" data-note-featured-empty <?php echo ! empty( $featured['featured_url'] ) ? 'hidden' : ''; ?>>
					<i class="ph ph-cloud-arrow-up" aria-hidden="true"></i>
					<strong>تصویر را بکشید و رها کنید یا کلیک کنید</strong>
					<small>فرمت JPG، PNG یا WebP · حداکثر <?php echo esc_html( $max_mb ); ?> مگابایت · <?php echo esc_html( $min_dim ); ?> تا <?php echo esc_html( $max_dim ); ?> پیکسل</small>
				</div>
			</label>
			<div class="rv-note-dropzone__actions" data-note-featured-actions <?php echo empty( $featured['featured_url'] ) ? 'hidden' : ''; ?>>
				<button type="button" class="rv-note-overlay-btn" data-note-featured-change title="تغییر تصویر شاخص"><i class="ph ph-arrows-clockwise" aria-hidden="true"></i><span>تغییر</span></button>
				<button type="button" class="rv-note-overlay-btn is-danger" data-note-featured-clear title="حذف تصویر شاخص"><i class="ph ph-trash" aria-hidden="true"></i><span>حذف</span></button>
			</div>
		</div>
	</section>
</div>
<p class="rv-member-help">پیش‌نویس به‌صورت خودکار ذخیره می‌شود. ارسال برای بررسی، یادداشت را تا تصمیم تحریریه آماده انتشار می‌کند (حداقل ۵۰ نویسه متن).</p><p data-form-status role="status" hidden></p><div class="rv-member-actions"><button class="rv-member-secondary" name="mode" value="draft" formnovalidate>ذخیره پیش‌نویس</button><button class="rv-member-button" name="mode" value="submit">ارسال برای بررسی</button><?php if ( $note && 'publish' !== $note->post_status ) : ?><button class="rv-member-secondary rv-note-delete-action" name="mode" value="delete" formnovalidate data-confirm="آیا از حذف کامل این یادداشت و تصاویر پیوست آن مطمئن هستید؟">حذف یادداشت</button><?php endif; ?></div></form>
<?php endif; ?>
