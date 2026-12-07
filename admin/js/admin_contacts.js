/**
 * Bloomora Admin - Module Quản Lý Liên Hệ Khách Hàng (Contact Us)
 * Sử dụng escapeHtml() và showAdminToast() từ admin_app.js.
 */
let currentContactsPage = 1;
let activeContactDetailId = 0;

const CONTACT_STATUS_BADGE = {
  NEW:        { label: 'Mới (NEW)',        cls: 'bg-rose-100 text-rose-700 border-rose-200' },
  PROCESSING: { label: 'Đang xử lý',       cls: 'bg-amber-100 text-amber-700 border-amber-200' },
  REPLIED:    { label: 'Đã phản hồi',      cls: 'bg-emerald-100 text-emerald-700 border-emerald-200' },
  CLOSED:     { label: 'Đã đóng',          cls: 'bg-stone-200 text-stone-700 border-stone-300' }
};

const CONTACT_EMAIL_BADGE = {
  SENT:           { label: 'Đã gửi Gmail',       cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  FAILED:         { label: 'Gửi Gmail thất bại', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
  NOT_CONFIGURED: { label: 'Chưa cấu hình SMTP', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
  PENDING:        { label: 'Đang chờ gửi',       cls: 'bg-stone-100 text-stone-600 border-stone-200' }
};

async function loadAdminContacts(page = 1) {
  currentContactsPage = page;
  const q = (document.getElementById('contactsSearchInput')?.value || '').trim();
  const status = (document.getElementById('contactsStatusFilter')?.value || '').trim();
  const emailStatus = (document.getElementById('contactsEmailFilter')?.value || '').trim();

  const tbody = document.getElementById('contactsTableBody');
  if (tbody) {
    tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-stone-400">Đang tải danh sách liên hệ...</td></tr>';
  }

  try {
    const params = new URLSearchParams({
      page: String(page),
      limit: '15'
    });
    if (q) params.set('q', q);
    if (status) params.set('status', status);
    if (emailStatus) params.set('email_status', emailStatus);

    const res = await fetch(`../api/admin/contacts.php?${params.toString()}`, { credentials: 'same-origin' });
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    if (!json.success || !json.data) {
      throw new Error(json.message || 'Không thể tải dữ liệu liên hệ.');
    }

    const { items = [], summary = {}, pagination = {} } = json.data;
    updateContactsSummary(summary);
    renderContactsTable(items);
    renderContactsPagination(pagination);
  } catch (err) {
    console.error('[loadAdminContacts]', err);
    if (tbody) {
      tbody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-rose-600">${escapeHtml(err.message || 'Lỗi tải dữ liệu')}</td></tr>`;
    }
  }
}

function updateContactsSummary(summary) {
  const setTxt = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = String(val ?? 0);
  };
  setTxt('statContactsTotal', summary.total_all);
  setTxt('statContactsNew', summary.new_count);
  setTxt('statContactsReplied', summary.replied_count);
  setTxt('statContactsEmailIssue', summary.email_issue_count);

  const badge = document.getElementById('badgeNewContacts');
  if (badge) {
    const newCount = Number(summary.new_count || 0);
    if (newCount > 0) {
      badge.textContent = String(newCount);
      badge.classList.remove('hidden');
    } else {
      badge.classList.add('hidden');
    }
  }
}

function renderContactsTable(items) {
  const tbody = document.getElementById('contactsTableBody');
  if (!tbody) return;

  if (!items || items.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-stone-400">Chưa có yêu cầu liên hệ nào khớp điều kiện lọc.</td></tr>';
    return;
  }

  tbody.innerHTML = items.map((c) => {
    const st = CONTACT_STATUS_BADGE[c.status] || CONTACT_STATUS_BADGE.NEW;
    const em = CONTACT_EMAIL_BADGE[c.email_status] || CONTACT_EMAIL_BADGE.PENDING;
    const shortMsg = (c.message || '').length > 75 ? `${c.message.slice(0, 75)}...` : (c.message || '');
    const mailtoHref = `mailto:${encodeURIComponent(c.email)}?subject=${encodeURIComponent('Re: [Bloomora] ' + (c.subject || 'Phản hồi liên hệ'))}`;

    return `
      <tr class="hover:bg-stone-50/80 transition">
        <td class="py-3.5 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(c.full_name)}</div>
          <div class="text-[11px] text-stone-500">${escapeHtml(c.email)}</div>
          ${c.phone ? `<div class="text-[11px] text-stone-400 font-mono">${escapeHtml(c.phone)}</div>` : ''}
        </td>
        <td class="py-3.5 px-4">
          <span class="inline-block px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 font-semibold text-[11px]">${escapeHtml(c.subject)}</span>
          ${c.order_code ? `<div class="mt-1 font-mono text-[11px] text-rose-700 font-bold">Đơn: ${escapeHtml(c.order_code)}</div>` : ''}
        </td>
        <td class="py-3.5 px-4 max-w-xs">
          <p class="text-stone-600 line-clamp-2">${escapeHtml(shortMsg)}</p>
        </td>
        <td class="py-3.5 px-4">
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-bold ${st.cls}">${st.label}</span>
        </td>
        <td class="py-3.5 px-4">
          <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-semibold ${em.cls}">${em.label}</span>
        </td>
        <td class="py-3.5 px-4 text-stone-500 whitespace-nowrap font-mono text-[11px]">
          ${escapeHtml(c.created_at || '')}
        </td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
          <button type="button" onclick="openContactDetailModal(${Number(c.id)})"
            class="px-2.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-lg font-semibold text-[11px] transition">
            Chi tiết
          </button>
          <a href="${mailtoHref}"
            class="inline-flex items-center px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-semibold text-[11px] transition">
            <i class="ph ph-envelope-simple mr-1"></i> Email
          </a>
        </td>
      </tr>
    `;
  }).join('');
}

function renderContactsPagination(pagination) {
  const infoEl = document.getElementById('contactsPaginationInfo');
  const ctrlEl = document.getElementById('contactsPaginationControls');
  const page = Number(pagination.page || 1);
  const totalPages = Number(pagination.total_pages || 1);
  const total = Number(pagination.total || 0);

  if (infoEl) {
    infoEl.textContent = `Tổng ${total} liên hệ • Trang ${page}/${totalPages}`;
  }
  if (!ctrlEl) return;

  ctrlEl.innerHTML = `
    <button type="button" ${page <= 1 ? 'disabled' : ''} onclick="loadAdminContacts(${page - 1})"
      class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white text-stone-700 disabled:opacity-40 text-xs font-semibold">Trước</button>
    <button type="button" ${page >= totalPages ? 'disabled' : ''} onclick="loadAdminContacts(${page + 1})"
      class="px-3 py-1.5 rounded-lg border border-stone-200 bg-white text-stone-700 disabled:opacity-40 text-xs font-semibold">Sau</button>
  `;
}

async function openContactDetailModal(id) {
  activeContactDetailId = id;
  try {
    const res = await fetch(`../api/admin/contacts.php?id=${encodeURIComponent(id)}`, { credentials: 'same-origin' });
    const json = await res.json();
    if (!json.success || !json.data) {
      showAdminToast(json.message || 'Không tìm thấy chi tiết liên hệ', 'error');
      return;
    }

    const c = json.data;
    document.getElementById('contactDetailName').textContent = c.full_name || '';
    document.getElementById('contactDetailEmail').textContent = c.email || '';
    document.getElementById('contactDetailPhone').textContent = c.phone || 'Không cung cấp';
    document.getElementById('contactDetailSubject').textContent = c.subject || '';
    document.getElementById('contactDetailOrderCode').textContent = c.order_code || 'Không có';
    document.getElementById('contactDetailCreatedAt').textContent = c.created_at || '';
    document.getElementById('contactDetailMessage').textContent = c.message || '';

    const em = CONTACT_EMAIL_BADGE[c.email_status] || CONTACT_EMAIL_BADGE.PENDING;
    const emailStatusBox = document.getElementById('contactDetailEmailStatus');
    emailStatusBox.className = `inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold ${em.cls}`;
    emailStatusBox.textContent = em.label + (c.email_error ? ` (${c.email_error})` : '');

    document.getElementById('contactDetailStatusSelect').value = c.status || 'NEW';
    document.getElementById('contactDetailAdminNote').value = c.admin_note || '';

    const replyBtn = document.getElementById('contactDetailMailtoBtn');
    if (replyBtn) {
      replyBtn.href = `mailto:${encodeURIComponent(c.email)}?subject=${encodeURIComponent('Re: [Bloomora] ' + (c.subject || 'Phản hồi liên hệ'))}`;
    }

    document.getElementById('contactDetailModal').classList.remove('hidden');
  } catch (err) {
    showAdminToast('Lỗi kết nối khi mở chi tiết liên hệ', 'error');
  }
}

function closeContactDetailModal() {
  document.getElementById('contactDetailModal')?.classList.add('hidden');
  activeContactDetailId = 0;
}

async function saveContactStatusUpdate(event) {
  event.preventDefault();
  if (!activeContactDetailId) return;

  const status = document.getElementById('contactDetailStatusSelect').value;
  const adminNote = document.getElementById('contactDetailAdminNote').value;

  try {
    const res = await fetch('../api/admin/contacts.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        id: activeContactDetailId,
        status,
        admin_note: adminNote
      })
    });
    const json = await res.json();
    if (!json.success) {
      showAdminToast(json.message || 'Cập nhật thất bại', 'error');
      return;
    }

    showAdminToast('Đã cập nhật trạng thái liên hệ thành công.');
    closeContactDetailModal();
    loadAdminContacts(currentContactsPage);
  } catch (err) {
    showAdminToast('Lỗi hệ thống khi cập nhật liên hệ', 'error');
  }
}
