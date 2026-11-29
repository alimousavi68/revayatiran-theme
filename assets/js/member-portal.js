(() => {
  'use strict';
  const dirty = new Set();
  const labels = {full_name:'نام و نام خانوادگی',bio:'بیوگرافی',referrer:'معرف',expertise:'حوزه تخصصی',sample_url:'پیوند نمونه تحلیل',national_id:'کد ملی',portrait:'عکس پرسنلی',national_card:'تصویر کارت ملی',consent:'تأیید شرایط',terms_consent:'قوانین و مقررات سایت'};
  const validationMessage = field => {
    const label = labels[field.name] || 'این فیلد';
    if (field.validity.valueMissing) {
      if (field.name === 'terms_consent') return 'برای ارسال درخواست، مطالعه و پذیرش قوانین و مقررات سایت الزامی است.';
      return field.type === 'checkbox' ? 'برای ارسال درخواست، صحت اطلاعات و شرایط را تأیید کنید.' : `${label} را وارد کنید.`;
    }
    const length = Array.from(field.value || '').length;
    if (field.minLength > 0 && length < field.minLength) return `${label} باید حداقل ${field.minLength.toLocaleString('fa-IR')} نویسه باشد؛ اکنون ${length.toLocaleString('fa-IR')} نویسه وارد کرده‌اید.`;
    if (field.validity.typeMismatch) return field.type === 'url' ? 'پیوند معتبر با http:// یا https:// وارد کنید.' : `${label} را با قالب معتبر وارد کنید.`;
    if (field.validity.patternMismatch) return `${label} را با قالب خواسته‌شده وارد کنید.`;
    if (field.validity.tooLong) return `${label} طولانی‌تر از حد مجاز است.`;
    if (field.validity.rangeUnderflow || field.validity.rangeOverflow || field.validity.badInput) return 'مقدار عددی را در محدوده مشخص‌شده وارد کنید.';
    return field.validity.valid ? '' : `${label} معتبر نیست؛ مقدار آن را بررسی کنید.`;
  };
  const applyApplication = (type, item) => {
    document.querySelectorAll(`[data-application-type="${type}"] [data-application-state]`).forEach(e => e.textContent = item.label);
    document.querySelectorAll(`[data-application-type="${type}"] [data-application-link]`).forEach(e => {e.href = item.url; e.textContent = item.state === 'none' ? 'شرایط و ثبت درخواست ←' : 'مشاهده و پیگیری ←';});
    const form = document.querySelector(`[data-application-form="${type}"]`);
    if (form && item.version < +form.elements.version.value && !['pending','approved'].includes(item.state)) return;
    if (form && (['pending','approved'].includes(item.state) || +form.elements.version.value !== item.version)) {
      form.dataset.stale = 'true';
      form.querySelectorAll('button').forEach(b => b.disabled = true);
      const track = form.querySelector('[data-application-track]'); if (track) {track.hidden = false; track.href = item.url;}
      const status = form.querySelector('[data-form-status]');
      if (status) {status.hidden = false; status.textContent = ['pending','approved'].includes(item.state) ? 'درخواست فعال دارید؛ ارسال دوباره لازم نیست. برای دیدن وضعیت، پیگیری درخواست را بزنید.' : 'وضعیت درخواست تغییر کرده است؛ برای ادامه، پیگیری درخواست را بزنید. متن این فرم حفظ شده است.';}
    }
  };
  let refreshing = false;
  async function refreshApplications() {
    if (refreshing || document.hidden || !document.querySelector('[data-application-type]') || !window.revayatMember?.statusNonce) return;
    refreshing = true;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(),8000);
    try {
      const data = new FormData(); data.set('action','revayat_application_status'); data.set('rv_nonce',revayatMember.statusNonce);
      const r = await fetch(revayatMember.endpoint,{method:'POST',body:data,credentials:'same-origin',cache:'no-store',signal:controller.signal});
      const payload = await r.json(); if (payload.success) Object.entries(payload.data).forEach(([type,item]) => applyApplication(type,item));
    } catch (_) { /* Existing server-rendered state remains; the write handler still guards duplicates. */ }
    finally {clearTimeout(timeout); refreshing = false;}
  }
  window.addEventListener('pageshow',refreshApplications);
  window.addEventListener('focus',refreshApplications);
  window.addEventListener('storage',event => {if (event.key === 'revayat-applications-changed') refreshApplications();});
  document.addEventListener('visibilitychange',refreshApplications);
  window.addEventListener('beforeunload', event => {
    if (dirty.size) { event.preventDefault(); event.returnValue = ''; }
  });
  let toastStack = null;
  const ensureToastStack = () => {
    if (toastStack && document.body.contains(toastStack)) return toastStack;
    toastStack = document.createElement('div');
    toastStack.className = 'rv-toast-stack';
    toastStack.setAttribute('aria-live', 'polite');
    toastStack.setAttribute('aria-atomic', 'true');
    document.body.appendChild(toastStack);
    return toastStack;
  };
  let loadingToast = null;
  const showToast = (message, variant = 'success') => {
    if (!message) return null;
    const stack = ensureToastStack();
    if (loadingToast) { loadingToast.remove(); loadingToast = null; }
    const toast = document.createElement('div');
    toast.className = `rv-toast is-${variant}`;
    toast.setAttribute('role', variant === 'error' ? 'alert' : 'status');
    const iconName = variant === 'error' ? 'warning-circle' : (variant === 'info' ? 'spinner' : 'check-circle');
    const icon = document.createElement('i');
    icon.className = `ph ph-${iconName}`;
    icon.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span');
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'rv-toast__close';
    close.setAttribute('aria-label', 'بستن اعلان');
    close.textContent = '×';
    const dismiss = () => {
      toast.classList.add('is-leaving');
      setTimeout(() => toast.remove(), 220);
      if (loadingToast === toast) loadingToast = null;
    };
    close.addEventListener('click', dismiss);
    toast.appendChild(icon);
    toast.appendChild(text);
    toast.appendChild(close);
    stack.appendChild(toast);
    if (variant === 'info') {
      loadingToast = toast;
    } else {
      setTimeout(dismiss, variant === 'error' ? 6000 : 4000);
    }
    return toast;
  };

  document.querySelectorAll('[data-rv-form]').forEach(form => {
    form.noValidate = true;
    let busy = false, mediaBusy = false, revision = 0, timer, previewURL, featuredURL;
    const status = form.querySelector('[data-form-status]');
    const tell = (message, error = false) => {
      if (status) {
        status.hidden = true;
        status.textContent = message;
        status.classList.toggle('is-error', error);
      }
      const isLoading = !error && /در حال/.test(String(message));
      showToast(message, error ? 'error' : (isLoading ? 'info' : 'success'));
    };
    const changed = () => {
      revision++;
      if (form.hasAttribute('data-dirty-guard')) dirty.add(form);
      clearTimeout(timer);
      if (form.hasAttribute('data-note-editor')) timer = setTimeout(() => {
        const title = form.elements.post_title.value.trim();
        if (!busy && !mediaBusy && title.length >= 5) save('draft', true);
      }, 20000);
    };
    // Reveal invalid fields before the browser attempts to focus a collapsed panel.
    form.addEventListener('invalid', event => {
      const panel = event.target.closest('details');
      if (panel) panel.open = true;
      event.preventDefault();
      tell(validationMessage(event.target) || 'موارد ضروری فرم را تکمیل کنید.', true);
    }, true);
    form.addEventListener('input', event => {
      if (event.target?.hasAttribute?.('aria-invalid')) event.target.removeAttribute('aria-invalid');
      changed();
    });
    form.addEventListener('change', changed);
    if (form.hasAttribute('data-note-editor')) {
      const attach = editor => { if (editor.id === 'rv-note-content') editor.on('input change undo redo', changed); };
      if (window.tinymce) {
        tinymce.editors.forEach(attach);
        tinymce.on('AddEditor', event => attach(event.editor));
      }

      const limits = window.revayatMember?.noteLimits || {};
      const maxBytes = limits.max_bytes || 1024 * 1024;
      const maxMbLabel = (maxBytes / (1024 * 1024)).toLocaleString('fa-IR', { maximumFractionDigits: 1 });
      const allowedMimes = limits.allowed_mimes || ['image/jpeg', 'image/png', 'image/webp'];
      const validNoteImage = file => {
        if (!file) return false;
        if (file.size <= 0 || file.size > maxBytes || !allowedMimes.includes(file.type)) {
          return false;
        }
        return true;
      };

      const featuredPreview = form.querySelector('[data-note-featured-preview]');
      const featuredEmpty = form.querySelector('[data-note-featured-empty]');
      const featuredInput = form.querySelector('[data-note-featured-input]');
      const featuredRemove = form.querySelector('[data-note-featured-remove]');
      const featuredDropzone = form.querySelector('[data-note-featured-dropzone]');
      const featuredActions = form.querySelector('[data-note-featured-actions]');
      const featuredChangeBtn = form.querySelector('[data-note-featured-change]');
      const featuredClearBtn = form.querySelector('[data-note-featured-clear]');

      const syncFeaturedUI = (url, clearInput = false) => {
        if (clearInput && featuredInput) featuredInput.value = '';
        if (clearInput && featuredURL) { URL.revokeObjectURL(featuredURL); featuredURL = undefined; }
        if (featuredPreview) {
          featuredPreview.src = url || '';
          featuredPreview.hidden = !url;
        }
        if (featuredEmpty) featuredEmpty.hidden = Boolean(url);
        if (featuredActions) featuredActions.hidden = !url;
        if (featuredDropzone) featuredDropzone.classList.toggle('has-image', Boolean(url));
        if (featuredRemove && clearInput) featuredRemove.value = '0';
      };

      const applyFeaturedFile = (file, fromDrop = false) => {
        if (!file) return;
        if (!validNoteImage(file)) {
          tell(`تصویر شاخص باید با فرمت JPG، PNG یا WebP و حداکثر ${maxMbLabel} مگابایت باشد.`, true);
          if (featuredInput) featuredInput.value = '';
          return;
        }
        if (fromDrop && featuredInput && typeof DataTransfer !== 'undefined') {
          try {
            const dt = new DataTransfer();
            dt.items.add(file);
            featuredInput.files = dt.files;
          } catch (_) { /* Fallback silently if browser disallows programmatic FileList assignment */ }
        }
        if (featuredURL) URL.revokeObjectURL(featuredURL);
        featuredURL = URL.createObjectURL(file);
        if (featuredRemove) featuredRemove.value = '0';
        syncFeaturedUI(featuredURL);
        changed();
        showToast('تصویر شاخص انتخاب شد؛ هنگام ذخیره پردازش و ثبت می‌شود.', 'success');
      };

      featuredInput?.addEventListener('change', event => {
        applyFeaturedFile(event.target.files[0], false);
      });

      featuredChangeBtn?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        featuredInput?.click();
      });

      featuredClearBtn?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        if (featuredRemove) featuredRemove.value = '1';
        syncFeaturedUI('', true);
        changed();
        showToast('تصویر شاخص حذف شد (با ذخیره ثبت نهایی می‌شود).', 'success');
      });

      if (featuredDropzone) {
        ['dragenter', 'dragover'].forEach(evtName => {
          featuredDropzone.addEventListener(evtName, event => {
            if (!event.dataTransfer?.types?.includes('Files')) return;
            event.preventDefault();
            event.stopPropagation();
            featuredDropzone.classList.add('is-dragover');
          });
        });
        ['dragleave', 'drop'].forEach(evtName => {
          featuredDropzone.addEventListener(evtName, event => {
            if (evtName === 'dragleave' && featuredDropzone.contains(event.relatedTarget)) return;
            featuredDropzone.classList.remove('is-dragover');
          });
        });
        featuredDropzone.addEventListener('drop', event => {
          const file = event.dataTransfer?.files?.[0];
          if (!file) return;
          event.preventDefault();
          event.stopPropagation();
          applyFeaturedFile(file, true);
        });
      }

      const inlineBox = form.querySelector('[data-note-inline-media]');
      const inlineInput = form.querySelector('[data-inline-image-input]');
      const inlineBtn = form.querySelector('[data-inline-upload-trigger]');
      const inlineList = form.querySelector('[data-inline-list]');
      const inlineQuota = form.querySelector('[data-inline-quota]');
      const inlineStatus = form.querySelector('[data-inline-status]');

      const tellInline = (message, error = false) => {
        if (inlineStatus) inlineStatus.hidden = true;
        if (!message) return;
        const isLoading = !error && /در حال/.test(String(message));
        showToast(message, error ? 'error' : (isLoading ? 'info' : 'success'));
      };

      const insertIntoEditor = item => {
        if (!item?.url) return;
        const editor = window.tinymce?.get('rv-note-content');
        const attrs = `src="${item.url}" alt="" class="rv-note-inline-img wp-image-${item.id}"${item.width ? ` width="${item.width}"` : ''}${item.height ? ` height="${item.height}"` : ''}`;
        const html = `<figure class="rv-note-figure"><img ${attrs} /></figure><p></p>`;
        if (editor && !editor.isHidden()) {
          editor.focus();
          editor.insertContent(html);
          editor.save();
        } else {
          const area = form.querySelector('#rv-note-content');
          if (area) { area.value = `${area.value}\n${html}`.trim(); }
        }
        changed();
      };

      const removeFromEditor = (attId, url) => {
        const editor = window.tinymce?.get('rv-note-content');
        if (editor) {
          const body = editor.getBody();
          body?.querySelectorAll(`img.wp-image-${attId}`).forEach(img => {
            const fig = img.closest('figure');
            if (fig && fig.querySelectorAll('img').length <= 1) fig.remove();
            else img.remove();
          });
          editor.save();
        }
        const area = form.querySelector('#rv-note-content');
        if (area && area.value) {
          const escUrl = url ? url.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') : '';
          const pattern = escUrl
            ? new RegExp(`<figure[^>]*>\\s*<img[^>]+(?:wp-image-${attId}\\b|${escUrl})[^>]*>\\s*</figure>|<img[^>]+(?:wp-image-${attId}\\b|${escUrl})[^>]*>`, 'gi')
            : new RegExp(`<figure[^>]*>\\s*<img[^>]+wp-image-${attId}\\b[^>]*>\\s*</figure>|<img[^>]+wp-image-${attId}\\b[^>]*>`, 'gi');
          area.value = area.value.replace(pattern, '').trim();
        }
        changed();
      };

      const renderInlineList = (items = [], maxInline = +(inlineBox?.dataset.maxInline || limits.max_inline || 4)) => {
        if (inlineQuota) {
          inlineQuota.textContent = `${items.length.toLocaleString('fa-IR')} از ${maxInline.toLocaleString('fa-IR')} تصویر`;
        }
        if (inlineBtn) {
          inlineBtn.disabled = items.length >= maxInline;
        }
        if (!inlineList) return;
        inlineList.textContent = '';
        items.forEach(item => {
          const card = document.createElement('div');
          card.className = 'rv-note-inline-chip';
          card.setAttribute('data-inline-item', '');
          card.dataset.attachmentId = String(item.id);
          card.dataset.url = item.url;
          card.dataset.width = String(item.width || 0);
          card.dataset.height = String(item.height || 0);

          const img = document.createElement('img');
          img.src = item.thumb_url || item.url;
          img.alt = '';
          card.appendChild(img);

          const dim = document.createElement('span');
          dim.textContent = `${item.width || 0}×${item.height || 0}`;
          card.appendChild(dim);

          const actions = document.createElement('div');
          actions.className = 'rv-note-inline-chip__btns';
          const insertBtn = document.createElement('button');
          insertBtn.type = 'button';
          insertBtn.className = 'rv-note-mini-btn';
          insertBtn.setAttribute('data-inline-insert', '');
          insertBtn.title = 'درج در محل نشانگر متن';
          insertBtn.textContent = 'درج';
          const deleteBtn = document.createElement('button');
          deleteBtn.type = 'button';
          deleteBtn.className = 'rv-note-mini-btn is-danger';
          deleteBtn.setAttribute('data-inline-delete', '');
          deleteBtn.title = 'حذف تصویر';
          deleteBtn.textContent = 'حذف';
          actions.appendChild(insertBtn);
          actions.appendChild(deleteBtn);
          card.appendChild(actions);
          inlineList.appendChild(card);
        });
      };

      const uploadInlineFile = async file => {
        if (!file) return;
        if (!validNoteImage(file)) {
          tellInline(`فقط تصویر JPG، PNG یا WebP تا ${maxMbLabel} مگابایت مجاز است.`, true);
          if (inlineInput) inlineInput.value = '';
          return;
        }
        if (busy || mediaBusy || !window.revayatMember?.noteMediaNonce) {
          if (inlineInput) inlineInput.value = '';
          return;
        }
        mediaBusy = true;
        clearTimeout(timer);
        if (inlineBtn) inlineBtn.disabled = true;
        tellInline('در حال بررسی امنیتی و بارگذاری تصویر…');
        try {
          const fd = new FormData();
          fd.set('action', 'revayat_note_inline_image_upload');
          fd.set('rv_nonce', revayatMember.noteMediaNonce);
          fd.set('post_id', form.elements.post_id?.value || '0');
          fd.set('post_title', form.elements.post_title?.value || '');
          fd.set('note_image', file);
          const response = await fetch(revayatMember.endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
          const payload = await response.json();
          if (!payload?.success) throw new Error(payload?.data?.message || 'بارگذاری تصویر انجام نشد.');
          const data = payload.data;
          if (data.post_id && form.elements.post_id) {
            form.elements.post_id.value = data.post_id;
            const url = new URL(location.href);
            url.searchParams.set('post_id', data.post_id);
            history.replaceState(null, '', url);
          }
          if (data.version !== undefined && form.elements.version) form.elements.version.value = data.version;
          if (data.request_key && form.elements.request_key) form.elements.request_key.value = data.request_key;
          renderInlineList(data.items, data.max_inline);
          if (data.item) insertIntoEditor(data.item);
          tellInline('تصویر اضافه و در متن درج شد.');
        } catch (err) {
          tellInline(err.message || 'خطا در بارگذاری تصویر.', true);
        } finally {
          mediaBusy = false;
          if (inlineInput) inlineInput.value = '';
          if (inlineBtn) {
            const count = inlineList?.querySelectorAll('[data-inline-item]').length || 0;
            const max = +(inlineBox?.dataset.maxInline || limits.max_inline || 4);
            inlineBtn.disabled = count >= max;
          }
        }
      };

      inlineBtn?.addEventListener('click', () => {
        if (!mediaBusy && !busy) inlineInput?.click();
      });

      inlineInput?.addEventListener('change', event => {
        uploadInlineFile(event.target.files[0]);
      });

      if (inlineBox) {
        ['dragenter', 'dragover'].forEach(evtName => {
          inlineBox.addEventListener(evtName, event => {
            if (!event.dataTransfer?.types?.includes('Files')) return;
            event.preventDefault();
            inlineBox.classList.add('is-dragover');
          });
        });
        ['dragleave', 'drop'].forEach(evtName => {
          inlineBox.addEventListener(evtName, event => {
            if (evtName === 'dragleave' && inlineBox.contains(event.relatedTarget)) return;
            inlineBox.classList.remove('is-dragover');
          });
        });
        inlineBox.addEventListener('drop', event => {
          const file = event.dataTransfer?.files?.[0];
          if (!file) return;
          event.preventDefault();
          event.stopPropagation();
          uploadInlineFile(file);
        });
      }

      inlineList?.addEventListener('click', async event => {
        const card = event.target.closest('[data-inline-item]');
        if (!card) return;
        if (event.target.closest('[data-inline-insert]')) {
          insertIntoEditor({
            id: card.dataset.attachmentId,
            url: card.dataset.url,
            width: card.dataset.width,
            height: card.dataset.height
          });
          tellInline('تصویر در محل نشانگر متن درج شد.');
          return;
        }
        const delBtn = event.target.closest('[data-inline-delete]');
        if (delBtn) {
          if (busy || mediaBusy || !window.revayatMember?.noteMediaNonce) return;
          mediaBusy = true;
          clearTimeout(timer);
          delBtn.disabled = true;
          tellInline('در حال حذف تصویر…');
          try {
            const fd = new FormData();
            fd.set('action', 'revayat_note_inline_image_delete');
            fd.set('rv_nonce', revayatMember.noteMediaNonce);
            fd.set('post_id', form.elements.post_id?.value || '0');
            fd.set('attachment_id', card.dataset.attachmentId || '0');
            const response = await fetch(revayatMember.endpoint, { method: 'POST', body: fd, credentials: 'same-origin' });
            const payload = await response.json();
            if (!payload?.success) throw new Error(payload?.data?.message || 'حذف تصویر ناموفق بود.');
            const data = payload.data;
            removeFromEditor(data.deleted_id, card.dataset.url);
            renderInlineList(data.items, data.max_inline);
            tellInline('تصویر از یادداشت حذف شد.');
          } catch (err) {
            delBtn.disabled = false;
            tellInline(err.message || 'خطا در حذف تصویر.', true);
          } finally {
            mediaBusy = false;
          }
        }
      });

      form._rvSyncNoteMedia = syncFeaturedUI;
      form._rvRenderInlineList = renderInlineList;

      const tagsWrap = form.querySelector('[data-note-tags]');
      const tagsBox = form.querySelector('[data-tags-box]');
      const tagEntry = form.querySelector('[data-tag-entry]');
      const tagsValue = form.querySelector('[data-tags-value]');
      const tagsQuota = form.querySelector('[data-tags-quota]');
      if (tagsWrap && tagsBox && tagEntry && tagsValue) {
        const maxTags = +(tagsWrap.dataset.maxTags || 3);
        let tags = tagsValue.value ? tagsValue.value.split(/[,،\r\n]+/).map(t => t.trim()).filter(Boolean).slice(0, maxTags) : [];

        const renderTags = (list = tags) => {
          tags = Array.isArray(list) ? list.slice(0, maxTags) : [];
          tagsValue.value = tags.join(',');
          if (tagsQuota) {
            tagsQuota.textContent = `${tags.length.toLocaleString('fa-IR')} از ${maxTags.toLocaleString('fa-IR')} برچسب`;
          }
          tagsBox.querySelectorAll('[data-tag-chip]').forEach(el => el.remove());
          tags.forEach(tag => {
            const chip = document.createElement('span');
            chip.className = 'rv-note-tag-chip';
            chip.setAttribute('data-tag-chip', tag);
            const label = document.createElement('span');
            label.textContent = `#${tag}`;
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.setAttribute('data-tag-remove', tag);
            rm.setAttribute('aria-label', 'حذف برچسب');
            rm.textContent = '×';
            chip.appendChild(label);
            chip.appendChild(rm);
            tagsBox.insertBefore(chip, tagEntry);
          });
          tagEntry.disabled = tags.length >= maxTags;
        };

        const addTag = raw => {
          const clean = String(raw || '').trim().replace(/^#+/, '').replace(/\s+/g, ' ');
          if (!clean) return false;
          if (/(?:https?:\/\/|www\.|@)/i.test(clean)) {
            tell('برچسب نباید شامل لینک یا ایمیل باشد.', true);
            return false;
          }
          const len = Array.from(clean).length;
          if (len < 2 || len > 32) {
            tell('هر برچسب باید بین ۲ تا ۳۲ نویسه باشد.', true);
            return false;
          }
          if (tags.some(t => t.toLowerCase() === clean.toLowerCase())) {
            tagEntry.value = '';
            return true;
          }
          if (tags.length >= maxTags) {
            tell(`حداکثر ${maxTags.toLocaleString('fa-IR')} برچسب مجاز است.`, true);
            return false;
          }
          tags.push(clean);
          tagEntry.value = '';
          renderTags(tags);
          changed();
          return true;
        };

        tagEntry.addEventListener('keydown', event => {
          if (event.key === 'Enter' || event.key === ',' || event.key === '،') {
            event.preventDefault();
            addTag(tagEntry.value);
          } else if (event.key === 'Backspace' && !tagEntry.value && tags.length) {
            tags.pop();
            renderTags(tags);
            changed();
          }
        });

        tagEntry.addEventListener('blur', () => {
          if (tagEntry.value.trim()) addTag(tagEntry.value);
        });

        tagsBox.addEventListener('click', event => {
          const rm = event.target.closest('[data-tag-remove]');
          if (rm) {
            const val = rm.getAttribute('data-tag-remove');
            tags = tags.filter(t => t !== val);
            renderTags(tags);
            changed();
            tagEntry.focus();
            return;
          }
          if (event.target === tagsBox && !tagEntry.disabled) tagEntry.focus();
        });

        form._rvCommitTags = () => {
          if (tagEntry.value.trim()) addTag(tagEntry.value);
        };
        form._rvSyncTags = renderTags;
        renderTags(tags);
      }
    }
    form.querySelector('[data-avatar-input]')?.addEventListener('change', event => {
      const file = event.target.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        tell('تصویر JPG، PNG یا WebP با حجم حداکثر ۲ مگابایت انتخاب کنید.', true); event.target.value = ''; return;
      }
      if (previewURL) URL.revokeObjectURL(previewURL);
      previewURL = URL.createObjectURL(file);
      form.querySelector('[data-avatar-preview]').src = previewURL;
    });
    async function save(mode, automatic = false) {
      if (busy || mediaBusy) return;
      busy = true; clearTimeout(timer);
      form.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
      window.tinymce?.triggerSave();
      if (typeof form._rvCommitTags === 'function') form._rvCommitTags();
      const sentRevision = revision;
      const data = new FormData(form);
      if (mode) data.set('mode', mode);
      const buttons = [...form.querySelectorAll('button')].filter(b => !b.closest('.mce-tinymce, .wp-editor-wrap') && b.type !== 'button');
      buttons.forEach(button => button.disabled = true);
      form.setAttribute('aria-busy', 'true');
      const submitter = buttons.find(b => b.value === mode) || (buttons.length === 1 ? buttons[0] : null);
      const originalLabel = submitter ? submitter.textContent : '';
      if (submitter) {
        submitter.textContent = (mode === 'submit' || mode === 'submit_draft') ? 'در حال ارسال…' : (mode === 'delete' ? 'در حال حذف…' : 'در حال ذخیره…');
      }
      tell(automatic ? 'در حال ذخیره خودکار…' : (mode === 'submit' || mode === 'submit_draft') ? 'در حال ارسال درخواست؛ لطفاً منتظر بمانید و دوباره ارسال نکنید…' : (mode === 'delete' ? 'در حال حذف یادداشت…' : 'در حال ذخیره…'));
      let navigating = false;
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 30000);
      try {
        const response = await fetch(revayatMember.endpoint, {method: 'POST', body: data, credentials: 'same-origin', signal: controller.signal});
        let payload;
        try { payload = await response.json(); } catch (_) { throw new Error('پاسخ سرور معتبر نیست؛ متن شما در فرم محفوظ است. صفحه را نبندید.'); }
        if (!payload.success) {
          if (payload.data?.application && form.dataset.applicationForm) applyApplication(form.dataset.applicationForm,payload.data.application);
          const field = payload.data?.field && form.elements.namedItem(payload.data.field);
          if (field?.focus) { const panel = field.closest('details'); if (panel) panel.open = true; field.focus(); }
          throw new Error(payload.data?.message || 'ثبت انجام نشد. دوباره تلاش کنید.');
        }
        const result = payload.data;
        for (const [key, value] of Object.entries({version: result.version, post_id: result.id, request_key: result.request_key})) {
          if (value !== undefined && form.elements[key]) form.elements[key].value = value;
        }
        if (result.id && form.hasAttribute('data-note-editor')) {
          const url = new URL(location.href); url.searchParams.set('post_id', result.id); history.replaceState(null, '', url);
        }
        if (sentRevision === revision) {
          dirty.delete(form);
          const avatar = form.querySelector('[data-avatar-preview]');
          if (avatar && result.avatar_url) {
            avatar.src = result.avatar_url;
            const upload = form.querySelector('[data-avatar-input]');
            if (upload) upload.value = '';
            if (form.elements.remove_avatar) form.elements.remove_avatar.checked = false;
            if (previewURL) { URL.revokeObjectURL(previewURL); previewURL = undefined; }
          }
          if (typeof form._rvSyncNoteMedia === 'function' && result.featured_url !== undefined) {
            form._rvSyncNoteMedia(result.featured_url, true);
          }
          if (typeof form._rvRenderInlineList === 'function' && Array.isArray(result.inline_images)) {
            form._rvRenderInlineList(result.inline_images);
          }
          if (typeof form._rvSyncTags === 'function' && Array.isArray(result.analyst_tags)) {
            form._rvSyncTags(result.analyst_tags);
          }
        }
        tell(result.message || 'ذخیره شد.');
        if (form.dataset.applicationForm) {try {localStorage.setItem('revayat-applications-changed',String(Date.now()));} catch (_) {}}
        if (result.redirect && result.redirect !== location.href) { navigating = true; dirty.delete(form); location.assign(result.redirect); }
        else if (result.reload || result.redirect) { navigating = true; dirty.delete(form); location.reload(); }
      } catch (error) {
        if (form.dataset.applicationForm) {
          await refreshApplications();
          if (error.name === 'AbortError' || error.name === 'TypeError') {const track = form.querySelector('[data-application-track]'); if (track) track.hidden = false;}
        }
        tell(error.name === 'AbortError' ? 'پاسخ سرور دیر رسید؛ ممکن است درخواست ثبت شده باشد. پیش از ارسال دوباره، پیگیری درخواست را بررسی کنید.' : error.message, true);
      }
      finally { clearTimeout(timeout); busy = false; form.removeAttribute('aria-busy'); if (submitter) submitter.textContent = originalLabel; buttons.forEach(button => {button.disabled = navigating || form.dataset.stale === 'true';}); }
    }
    form.addEventListener('submit', event => {
      event.preventDefault(); if (busy || mediaBusy || form.dataset.stale === 'true') return;
      if (event.submitter?.dataset.confirm && !window.confirm(event.submitter.dataset.confirm)) return;
      window.tinymce?.triggerSave();
      if (!event.submitter?.formNoValidate) {
        for (const field of form.elements) {
          if (!field.willValidate) continue;
          const message = validationMessage(field);
          if (message) {const panel = field.closest('details'); if (panel) panel.open = true; tell(message,true); field.setAttribute('aria-invalid','true'); field.focus(); field.scrollIntoView({block:'center',behavior:'auto'}); return;}
          field.removeAttribute('aria-invalid');
        }
      }
      save(event.submitter?.name === 'mode' ? event.submitter.value : '');
    });
  });

  document.addEventListener('click', e => {
    if (e.target.closest('[data-rv-terms-modal-open]')) {
      const modal = document.getElementById('rv-terms-modal');
      if (modal) { modal.hidden = false; document.body.style.overflow = 'hidden'; }
    } else if (e.target.closest('[data-rv-terms-modal-close]')) {
      const modal = document.getElementById('rv-terms-modal');
      if (modal) { modal.hidden = true; document.body.style.overflow = ''; }
    }
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      const modal = document.getElementById('rv-terms-modal');
      if (modal && !modal.hidden) { modal.hidden = true; document.body.style.overflow = ''; }
    }
  });
})();
