/**
 * Bloomora Contact Us Frontend Logic
 * Validate realtime + inline error, chống spam nhấn gửi liên tục, gọi POST /api/contact.php.
 */
(function () {
  'use strict';

  const SUBJECT_OPTIONS = [
    'Tư vấn sản phẩm',
    'Hỏi về đơn hàng',
    'Thanh toán',
    'Giao hàng',
    'Khiếu nại',
    'Góp ý',
    'Khác'
  ];

  const MAX_MESSAGE_LEN = 2000;
  const MIN_MESSAGE_LEN = 10;

  let isSubmitting = false;

  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('bloomoraContactForm');
    if (!form) return;

    const msgInput = document.getElementById('contactMessage');
    const charCountEl = document.getElementById('contactCharCount');
    if (msgInput && charCountEl) {
      const updateCount = () => {
        const len = msgInput.value.length;
        charCountEl.textContent = `${len} / ${MAX_MESSAGE_LEN} ký tự`;
        charCountEl.classList.toggle('text-rose-600', len > MAX_MESSAGE_LEN);
      };
      msgInput.addEventListener('input', updateCount);
      updateCount();
    }

    // Xóa lỗi ngay khi người dùng chỉnh sửa lại trường nhập liệu
    ['full_name', 'email', 'phone', 'subject', 'order_code', 'message'].forEach((field) => {
      const el = form.elements[field];
      if (!el) return;
      el.addEventListener('input', () => clearFieldError(field));
      el.addEventListener('change', () => clearFieldError(field));
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (isSubmitting) return;

      clearAllErrors();
      hideAlert();

      const payload = {
        csrf_token: (form.elements.csrf_token?.value || '').trim(),
        website: (form.elements.website?.value || '').trim(),
        full_name: (form.elements.full_name?.value || '').trim(),
        email: (form.elements.email?.value || '').trim(),
        phone: (form.elements.phone?.value || '').trim(),
        subject: (form.elements.subject?.value || '').trim(),
        order_code: (form.elements.order_code?.value || '').trim().toUpperCase(),
        message: (form.elements.message?.value || '').trim()
      };

      const clientErrors = validateForm(payload);
      if (Object.keys(clientErrors).length > 0) {
        applyFieldErrors(clientErrors);
        const firstKey = Object.keys(clientErrors)[0];
        form.elements[firstKey]?.focus();
        return;
      }

      setLoading(true);
      try {
        const res = await fetch('api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify(payload)
        });

        const data = await res.json().catch(() => null);

        if (data && data.errors) {
          applyFieldErrors(data.errors);
        }

        if (res.ok && data && data.success) {
          showAlert('success', data.message || 'Cảm ơn bạn đã liên hệ với Bloomora! Chúng tôi đã nhận được thông tin và sẽ phản hồi bạn trong thời gian sớm nhất.');
          form.reset();
          if (msgInput && charCountEl) {
            charCountEl.textContent = `0 / ${MAX_MESSAGE_LEN} ký tự`;
          }
          // Nạp lại CSRF token mới nếu cần gửi tiếp lần sau
          refreshCsrfToken();
        } else {
          const msg = (data && data.message)
            ? data.message
            : 'Không thể gửi thông tin liên hệ lúc này. Vui lòng thử lại sau hoặc liên hệ trực tiếp với Bloomora.';
          showAlert('error', msg);
        }
      } catch (err) {
        console.error('[Contact Submit Error]', err);
        showAlert('error', 'Không thể gửi thông tin liên hệ lúc này. Vui lòng thử lại sau hoặc liên hệ trực tiếp với Bloomora.');
      } finally {
        setLoading(false);
      }
    });
  });

  function validateForm(p) {
    const errs = {};

    if (!p.full_name || p.full_name.length < 2) {
      errs.full_name = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
    } else if (p.full_name.length > 120) {
      errs.full_name = 'Họ và tên tối đa 120 ký tự.';
    }

    const emailRx = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    if (!p.email) {
      errs.email = 'Vui lòng nhập địa chỉ email.';
    } else if (!emailRx.test(p.email)) {
      errs.email = 'Địa chỉ email không đúng định dạng.';
    }

    if (p.phone) {
      const compact = p.phone.replace(/[\s.\-()]/g, '');
      if (!/^(0|\+84|84)[0-9]{8,11}$/.test(compact)) {
        errs.phone = 'Số điện thoại không hợp lệ (ví dụ: 0908123456).';
      }
    }

    if (!p.subject || !SUBJECT_OPTIONS.includes(p.subject)) {
      errs.subject = 'Vui lòng chọn chủ đề liên hệ.';
    }

    if (p.order_code && !/^[A-Z0-9\-]{3,40}$/.test(p.order_code)) {
      errs.order_code = 'Mã đơn hàng chỉ gồm chữ, số và dấu gạch ngang (3–40 ký tự).';
    }

    if (!p.message) {
      errs.message = 'Vui lòng nhập nội dung liên hệ.';
    } else if (p.message.length < MIN_MESSAGE_LEN) {
      errs.message = `Nội dung liên hệ cần tối thiểu ${MIN_MESSAGE_LEN} ký tự.`;
    } else if (p.message.length > MAX_MESSAGE_LEN) {
      errs.message = `Nội dung liên hệ tối đa ${MAX_MESSAGE_LEN} ký tự.`;
    }

    return errs;
  }

  function applyFieldErrors(errors) {
    const form = document.getElementById('bloomoraContactForm');
    if (!form) return;
    Object.entries(errors).forEach(([field, msg]) => {
      const input = form.elements[field];
      const errEl = document.getElementById(`err-${field}`);
      if (input) input.classList.add('contact-input-invalid');
      if (errEl) errEl.textContent = msg;
    });
  }

  function clearFieldError(field) {
    const form = document.getElementById('bloomoraContactForm');
    if (!form) return;
    const input = form.elements[field];
    const errEl = document.getElementById(`err-${field}`);
    if (input) input.classList.remove('contact-input-invalid');
    if (errEl) errEl.textContent = '';
  }

  function clearAllErrors() {
    ['full_name', 'email', 'phone', 'subject', 'order_code', 'message'].forEach(clearFieldError);
  }

  function setLoading(loading) {
    isSubmitting = loading;
    const btn = document.getElementById('contactSubmitBtn');
    const txt = document.getElementById('contactSubmitText');
    const icon = document.getElementById('contactSubmitIcon');
    if (!btn) return;
    btn.disabled = loading;
    if (loading) {
      if (txt) txt.textContent = 'Đang gửi thông tin...';
      if (icon) icon.className = 'ph ph-spinner animate-spin text-lg';
    } else {
      if (txt) txt.textContent = 'Gửi liên hệ';
      if (icon) icon.className = 'ph ph-paper-plane-tilt text-lg';
    }
  }

  function showAlert(type, message) {
    const box = document.getElementById('contactAlertBox');
    if (!box) return;
    box.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-900', 'bg-rose-50', 'border-rose-200', 'text-rose-900');

    if (type === 'success') {
      box.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
      box.innerHTML = `
        <div class="flex items-start gap-3">
          <i class="ph ph-check-circle text-emerald-600 text-xl mt-0.5 shrink-0"></i>
          <div class="text-sm font-medium leading-relaxed">${escapeHtml(message)}</div>
        </div>
      `;
    } else {
      box.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-900');
      box.innerHTML = `
        <div class="flex items-start gap-3">
          <i class="ph ph-warning-circle text-rose-600 text-xl mt-0.5 shrink-0"></i>
          <div class="text-sm font-medium leading-relaxed">${escapeHtml(message)}</div>
        </div>
      `;
    }
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideAlert() {
    const box = document.getElementById('contactAlertBox');
    if (box) box.classList.add('hidden');
  }

  async function refreshCsrfToken() {
    try {
      const res = await fetch('api/contact.php', { credentials: 'same-origin' });
      const data = await res.json();
      const input = document.querySelector('#bloomoraContactForm input[name="csrf_token"]');
      if (input && data && data.csrf_token) {
        input.value = data.csrf_token;
      }
    } catch (e) {
    }
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
})();
