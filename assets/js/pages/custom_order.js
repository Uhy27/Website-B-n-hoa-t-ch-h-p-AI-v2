/**
 * Bloomora - Custom Flower Order (Customer Frontend)
 * Lưu trữ 100% qua MySQL API (/api/custom_orders.php), không dùng localStorage.
 */
(function () {
  'use strict';

  const API_URL = 'api/custom_orders.php';
  const MAX_IMG_BYTES = 5 * 1024 * 1024;
  const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

  const STATUS_BADGE = {
    pending_confirmation: { text: 'Chờ xác nhận', cls: 'bg-amber-100 text-amber-800' },
    received:             { text: 'Đã tiếp nhận', cls: 'bg-sky-100 text-sky-800' },
    consulting:           { text: 'Đang tư vấn', cls: 'bg-indigo-100 text-indigo-800' },
    quoted:               { text: 'Đã báo giá', cls: 'bg-purple-100 text-purple-800' },
    customer_confirmed:   { text: 'Khách hàng đã xác nhận', cls: 'bg-teal-100 text-teal-800' },
    in_progress:          { text: 'Đang thực hiện', cls: 'bg-blue-100 text-blue-800' },
    completed:            { text: 'Đã hoàn thành', cls: 'bg-emerald-100 text-emerald-800' },
    cancelled:            { text: 'Đã hủy', cls: 'bg-rose-100 text-rose-800' },
  };

  let isSubmitting = false;

  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('customFlowerOrderForm');
    if (form) {
      initForm(form);
    }
    const lookupForm = document.getElementById('cfoLookupForm');
    if (lookupForm) {
      lookupForm.addEventListener('submit', handleLookupSubmit);
    }
    const refreshBtn = document.getElementById('cfoRefreshMyBtn');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', loadMyRequests);
    }
    if (window.BLOOMORA_CFO_LOGGED_IN) {
      loadMyRequests();
    }
  });

  function initForm(form) {
    const descEl = document.getElementById('cfoDescription');
    const countEl = document.getElementById('cfoDescCount');
    if (descEl && countEl) {
      const updateCount = () => { countEl.textContent = `${descEl.value.length} / 3000 ký tự`; };
      descEl.addEventListener('input', updateCount);
      updateCount();
    }

    const fileInput = document.getElementById('cfoRefImage');
    const previewWrap = document.getElementById('cfoImagePreviewWrap');
    const previewImg = document.getElementById('cfoImagePreview');
    const clearBtn = document.getElementById('cfoClearImageBtn');

    if (fileInput) {
      fileInput.addEventListener('change', () => {
        clearFieldError('reference_image');
        const f = fileInput.files && fileInput.files[0];
        if (!f) {
          previewWrap?.classList.add('hidden');
          return;
        }
        if (!ALLOWED_MIMES.includes(f.type)) {
          setFieldError('reference_image', 'Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WEBP.');
          fileInput.value = '';
          previewWrap?.classList.add('hidden');
          return;
        }
        if (f.size > MAX_IMG_BYTES) {
          setFieldError('reference_image', 'Dung lượng ảnh vượt quá 5MB.');
          fileInput.value = '';
          previewWrap?.classList.add('hidden');
          return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
          if (previewImg) previewImg.src = String(ev.target?.result || '');
          previewWrap?.classList.remove('hidden');
          previewWrap?.classList.add('flex');
        };
        reader.readAsDataURL(f);
      });
    }

    if (clearBtn && fileInput) {
      clearBtn.addEventListener('click', () => {
        fileInput.value = '';
        previewWrap?.classList.add('hidden');
        clearFieldError('reference_image');
      });
    }

    Array.from(form.elements).forEach((el) => {
      if (!el.name) return;
      el.addEventListener('input', () => clearFieldError(el.name));
      el.addEventListener('change', () => clearFieldError(el.name));
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (isSubmitting) return;

      clearAllErrors();
      hideAlert();

      const errs = validateClient(form);
      if (Object.keys(errs).length > 0) {
        Object.entries(errs).forEach(([k, msg]) => setFieldError(k, msg));
        const first = Object.keys(errs)[0];
        form.elements[first]?.focus();
        return;
      }

      setSubmitting(true);
      try {
        const fd = new FormData(form);
        const csrf = getCsrfToken(form);
        const res = await fetch(API_URL, {
          method: 'POST',
          headers: csrf ? { 'X-CSRF-Token': csrf } : {},
          credentials: 'same-origin',
          body: fd,
        });
        const data = await res.json().catch(() => null);

        if (data && data.errors) {
          Object.entries(data.errors).forEach(([k, msg]) => setFieldError(k, msg));
        }

        if (res.ok && data && data.success) {
          const code = data.request_code || data.data?.request_code || '';
          showAlert('success', `${data.message || 'Gửi yêu cầu thành công!'} ${code ? `Hãy lưu lại mã ${code} để tiện tra cứu.` : ''}`);
          form.reset();
          previewWrap?.classList.add('hidden');
          if (countEl) countEl.textContent = '0 / 3000 ký tự';
          if (window.BLOOMORA_CFO_LOGGED_IN) {
            loadMyRequests();
          }
        } else {
          showAlert('error', (data && data.message) || 'Không thể gửi yêu cầu lúc này. Vui lòng thử lại.');
        }
      } catch (err) {
        console.error('[CustomOrder Submit]', err);
        showAlert('error', 'Lỗi kết nối máy chủ. Vui lòng thử lại sau.');
      } finally {
        setSubmitting(false);
      }
    });
  }

  function validateClient(form) {
    const errs = {};
    const v = (n) => (form.elements[n]?.value || '').trim();

    if (v('customer_name').length < 2) errs.customer_name = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
    const compactPhone = v('customer_phone').replace(/[\s.\-()]/g, '');
    if (!/^(0|\+84|84)[0-9]{8,11}$/.test(compactPhone)) errs.customer_phone = 'Số điện thoại không hợp lệ (VD: 0908123456).';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('customer_email'))) errs.customer_email = 'Địa chỉ email không đúng định dạng.';
    if (!v('flower_type')) errs.flower_type = 'Vui lòng chọn loại hoa mong muốn.';
    if (!v('design_style')) errs.design_style = 'Vui lòng chọn kiểu thiết kế.';
    if (!v('occasion')) errs.occasion = 'Vui lòng chọn mục đích đặt hoa.';

    const budget = Number(v('budget'));
    if (!Number.isFinite(budget) || budget < 50000) errs.budget = 'Ngân sách dự kiến phải từ 50.000đ trở lên.';
    const qty = parseInt(v('quantity'), 10);
    if (!Number.isFinite(qty) || qty < 1 || qty > 100) errs.quantity = 'Số lượng phải từ 1 đến 100.';
    if (!v('delivery_date')) errs.delivery_date = 'Vui lòng chọn ngày nhận hoa.';
    if (!v('delivery_time')) errs.delivery_time = 'Vui lòng chọn khung giờ nhận hoa.';
    if (v('delivery_address').length < 5) errs.delivery_address = 'Vui lòng nhập địa chỉ giao hàng đầy đủ.';
    if (v('description').length < 10) errs.description = 'Vui lòng mô tả chi tiết tối thiểu 10 ký tự.';

    return errs;
  }

  async function handleLookupSubmit(e) {
    e.preventDefault();
    const code = (document.getElementById('lookupCode')?.value || '').trim().toUpperCase();
    const phone = (document.getElementById('lookupPhone')?.value || '').trim();
    const box = document.getElementById('cfoLookupResult');
    if (!box) return;

    box.classList.remove('hidden');
    box.innerHTML = '<div class="text-stone-400 py-2">Đang tra cứu...</div>';

    try {
      const res = await fetch(`${API_URL}?code=${encodeURIComponent(code)}&phone=${encodeURIComponent(phone)}`, { credentials: 'same-origin' });
      const data = await res.json().catch(() => null);
      if (!res.ok || !data || !data.success || !data.data) {
        box.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700">${escapeHtml(data?.message || 'Không tìm thấy yêu cầu.')}</div>`;
        return;
      }
      const r = data.data;
      const st = STATUS_BADGE[r.status] || { text: r.status_label || r.status, cls: 'bg-stone-100 text-stone-700' };
      box.innerHTML = `
        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono font-bold text-rose-700">${escapeHtml(r.request_code)}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${st.cls}">${escapeHtml(st.text)}</span>
          </div>
          <div class="text-stone-700"><strong>${escapeHtml(r.flower_type)}</strong> • ${escapeHtml(r.design_style)} (SL: ${r.quantity})</div>
          <div class="text-stone-500">Nhận hoa: ${escapeHtml(r.delivery_date)} (${escapeHtml(r.delivery_time)})</div>
          <div class="text-stone-600">Ngân sách: <strong>${formatMoney(r.budget)}</strong></div>
          <div class="text-emerald-700 font-bold">Giá báo từ Bloomora: ${r.quoted_price ? formatMoney(r.quoted_price) : '<span class="text-stone-400 font-normal">Đang cập nhật</span>'}</div>
        </div>
      `;
    } catch (err) {
      box.innerHTML = '<div class="p-3 rounded-xl bg-rose-50 text-rose-700">Lỗi kết nối khi tra cứu.</div>';
    }
  }

  async function loadMyRequests() {
    const container = document.getElementById('cfoMyRequestsContainer');
    if (!container) return;
    try {
      const res = await fetch(API_URL, { credentials: 'same-origin' });
      const data = await res.json().catch(() => null);
      if (!res.ok || !data || !data.success) return;

      const list = Array.isArray(data.my_requests) ? data.my_requests : [];
      if (list.length === 0) {
        container.innerHTML = '<div class="py-8 text-center text-sm text-stone-400">Bạn chưa gửi yêu cầu đặt hoa thiết kế riêng nào.</div>';
        return;
      }

      container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          ${list.map((r) => {
            const st = STATUS_BADGE[r.status] || { text: r.status_label || r.status, cls: 'bg-stone-100 text-stone-700' };
            return `
              <div class="p-4 rounded-2xl border border-stone-200 bg-stone-50/40 flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <span class="font-mono font-bold text-rose-700 text-sm">${escapeHtml(r.request_code)}</span>
                    <div class="text-xs font-bold text-stone-900 mt-0.5">${escapeHtml(r.flower_type)} • ${escapeHtml(r.design_style)}</div>
                    <div class="text-[11px] text-stone-500">Dịp: ${escapeHtml(r.occasion)} • SL: ${r.quantity}</div>
                  </div>
                  <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 ${st.cls}">${escapeHtml(st.text)}</span>
                </div>
                <div class="text-xs text-stone-600 space-y-1">
                  <div>Nhận hoa: <strong>${escapeHtml(r.delivery_date)} (${escapeHtml(r.delivery_time)})</strong></div>
                  <div>Ngân sách dự kiến: <strong>${formatMoney(r.budget)}</strong></div>
                  <div>Báo giá Bloomora: ${r.quoted_price ? `<strong class="text-emerald-700 text-sm">${formatMoney(r.quoted_price)}</strong>` : '<span class="text-stone-400 italic">Chưa có báo giá</span>'}</div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-stone-200/70 text-[11px] text-stone-400">
                  <span>Gửi lúc: ${escapeHtml(r.created_at || '')}</span>
                  ${r.status === 'quoted' && r.quoted_price ? `
                    <button type="button" onclick="window.confirmCustomOrderQuote(${r.id}, '${escapeHtml(r.request_code)}', ${Number(r.quoted_price)})"
                      class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer">
                      Xác nhận báo giá
                    </button>
                  ` : ''}
                </div>
              </div>
            `;
          }).join('')}
        </div>
      `;
    } catch (err) {
      container.innerHTML = '<div class="py-6 text-center text-xs text-rose-600">Không thể tải danh sách yêu cầu của bạn.</div>';
    }
  }

  window.confirmCustomOrderQuote = async function (id, code, price) {
    if (!confirm(`Bạn xác nhận đồng ý báo giá ${formatMoney(price)} cho yêu cầu ${code}?`)) return;
    try {
      const csrf = getCsrfToken();
      const res = await fetch(API_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          ...(csrf ? { 'X-CSRF-Token': csrf } : {}),
        },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'confirm_quote', id }),
      });
      const data = await res.json().catch(() => null);
      if (res.ok && data && data.success) {
        showAlert('success', data.message || 'Đã xác nhận báo giá thành công!');
        loadMyRequests();
      } else {
        showAlert('error', data?.message || 'Không thể xác nhận báo giá.');
      }
    } catch (err) {
      showAlert('error', 'Lỗi kết nối máy chủ.');
    }
  };

  function getCsrfToken(form = null) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content) return meta.content;
    return form?.elements?.csrf_token?.value || '';
  }

  function setFieldError(name, msg) {
    const form = document.getElementById('customFlowerOrderForm');
    const el = form?.elements?.[name];
    const errEl = document.getElementById(`err-${name}`);
    if (el) el.classList.add('cfo-input-invalid');
    if (errEl) errEl.textContent = msg;
  }

  function clearFieldError(name) {
    const form = document.getElementById('customFlowerOrderForm');
    const el = form?.elements?.[name];
    const errEl = document.getElementById(`err-${name}`);
    if (el) el.classList.remove('cfo-input-invalid');
    if (errEl) errEl.textContent = '';
  }

  function clearAllErrors() {
    ['customer_name', 'customer_phone', 'customer_email', 'flower_type', 'design_style', 'occasion', 'budget', 'quantity', 'delivery_date', 'delivery_time', 'delivery_address', 'description', 'reference_image'].forEach(clearFieldError);
  }

  function setSubmitting(loading) {
    isSubmitting = loading;
    const btn = document.getElementById('cfoSubmitBtn');
    const txt = document.getElementById('cfoSubmitText');
    const icon = document.getElementById('cfoSubmitIcon');
    if (btn) btn.disabled = loading;
    if (txt) txt.textContent = loading ? 'Đang gửi yêu cầu...' : 'Gửi Yêu Cầu Đặt Hoa';
    if (icon) icon.className = loading ? 'ph ph-spinner animate-spin text-lg' : 'ph ph-paper-plane-tilt text-lg';
  }

  function showAlert(type, msg) {
    const box = document.getElementById('cfoAlertBox');
    if (!box) return;
    box.className = 'mb-6 p-4 rounded-2xl border text-sm font-medium ' + (type === 'success'
      ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
      : 'bg-rose-50 border-rose-200 text-rose-900');
    box.textContent = msg;
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideAlert() {
    document.getElementById('cfoAlertBox')?.classList.add('hidden');
  }

  function formatMoney(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return '0đ';
    return new Intl.NumberFormat('vi-VN').format(n) + 'đ';
  }

  function escapeHtml(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
})();
