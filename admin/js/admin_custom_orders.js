/**
 * Bloomora Admin - Quản Lý Đặt Hoa Theo Yêu Cầu (Custom Flower Orders)
 * Hỗ trợ đầy đủ CRUD, tìm kiếm, lọc trạng thái/ngày gửi, xem ảnh mẫu, báo giá & cập nhật 8 trạng thái.
 */
(function () {
  'use strict';

  const API_URL = '../api/admin/custom_orders.php';
  let cfoPage = 1;
  let cfoItemsCache = [];

  const STATUS_META = {
    pending_confirmation: { text: 'Chờ xác nhận', cls: 'bg-amber-100 text-amber-800' },
    received:             { text: 'Đã tiếp nhận', cls: 'bg-sky-100 text-sky-800' },
    consulting:           { text: 'Đang tư vấn', cls: 'bg-indigo-100 text-indigo-800' },
    quoted:               { text: 'Đã báo giá', cls: 'bg-purple-100 text-purple-800' },
    customer_confirmed:   { text: 'Khách đã xác nhận', cls: 'bg-teal-100 text-teal-800' },
    in_progress:          { text: 'Đang thực hiện', cls: 'bg-blue-100 text-blue-800' },
    completed:            { text: 'Đã hoàn thành', cls: 'bg-emerald-100 text-emerald-800' },
    cancelled:            { text: 'Đã hủy', cls: 'bg-rose-100 text-rose-800' },
  };

  window.loadAdminCustomOrders = async function (page = 1) {
    cfoPage = page;
    const tbody = document.getElementById('cfoTableBody');
    if (tbody) {
      tbody.innerHTML = '<tr><td colspan="10" class="text-center py-10 text-stone-400">Đang tải danh sách yêu cầu đặt hoa...</td></tr>';
    }

    const q = document.getElementById('cfoSearchInput')?.value.trim() || '';
    const status = document.getElementById('cfoStatusFilter')?.value || '';
    const date = document.getElementById('cfoDateFilter')?.value || '';

    const params = new URLSearchParams({ page: String(page), limit: '15' });
    if (q) params.set('q', q);
    if (status) params.set('status', status);
    if (date) params.set('date', date);

    try {
      const res = await fetch(`${API_URL}?${params.toString()}`, { credentials: 'same-origin' });
      if (res.status === 401) { window.location.href = 'login.php'; return; }
      const json = await res.json();
      if (!json.success || !json.data) {
        if (tbody) tbody.innerHTML = `<tr><td colspan="10" class="text-center py-8 text-rose-500">${escapeHtml(json.message || 'Lỗi tải dữ liệu.')}</td></tr>`;
        return;
      }

      const { items = [], pagination = {}, summary = {} } = json.data;
      cfoItemsCache = items;

      const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v ?? 0); };
      setTxt('cfoStatTotal', summary.total_all);
      setTxt('cfoStatPending', summary.pending_count);
      setTxt('cfoStatQuoting', summary.quoting_count);
      setTxt('cfoStatWorking', summary.working_count);

      const badge = document.getElementById('badgeNewCustomOrders');
      if (badge) {
        const pending = Number(summary.pending_count || 0);
        badge.textContent = String(pending);
        badge.classList.toggle('hidden', pending <= 0);
      }

      renderTable(items);
      renderPagination(pagination);
    } catch (err) {
      if (tbody) tbody.innerHTML = '<tr><td colspan="10" class="text-center py-8 text-rose-500">Lỗi kết nối máy chủ.</td></tr>';
    }
  };

  function renderTable(items) {
    const tbody = document.getElementById('cfoTableBody');
    if (!tbody) return;
    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="text-center py-12 text-stone-400">Chưa có yêu cầu đặt hoa nào phù hợp.</td></tr>';
      return;
    }

    const canDelete = ['admin', 'manager'].includes(String(window.BLOOMORA_ADMIN_ROLE || ''));

    tbody.innerHTML = items.map((r) => {
      const st = STATUS_META[r.status] || { text: r.status_label || r.status, cls: 'bg-stone-100 text-stone-700' };
      return `
        <tr class="hover:bg-stone-50/80 transition">
          <td class="py-3 px-4 font-mono font-bold text-rose-700 whitespace-nowrap">${escapeHtml(r.request_code)}</td>
          <td class="py-3 px-4">
            <div class="font-bold text-stone-900">${escapeHtml(r.customer_name)}</div>
            <div class="text-[11px] text-stone-400">${escapeHtml(r.customer_email)}</div>
          </td>
          <td class="py-3 px-4 font-mono text-stone-700 whitespace-nowrap">${escapeHtml(r.customer_phone)}</td>
          <td class="py-3 px-4 font-medium text-stone-800">${escapeHtml(r.flower_type)}</td>
          <td class="py-3 px-4">
            <span class="font-semibold text-stone-800">${escapeHtml(r.design_style)}</span>
            <span class="block text-[10px] text-stone-400">SL: ${r.quantity} • ${escapeHtml(r.occasion)}</span>
          </td>
          <td class="py-3 px-4 whitespace-nowrap">
            <div class="font-mono font-bold text-stone-800">${formatMoney(r.budget)}</div>
            ${r.quoted_price ? `<div class="text-[10px] font-mono font-bold text-emerald-700">Báo: ${formatMoney(r.quoted_price)}</div>` : '<div class="text-[10px] text-stone-400">Chưa báo giá</div>'}
          </td>
          <td class="py-3 px-4 whitespace-nowrap text-stone-700">
            <div class="font-mono font-semibold">${escapeHtml(r.delivery_date)}</div>
            <div class="text-[10px] text-stone-400">${escapeHtml(r.delivery_time)}</div>
          </td>
          <td class="py-3 px-4 whitespace-nowrap font-mono text-[11px] text-stone-500">${escapeHtml(r.created_at || '')}</td>
          <td class="py-3 px-4 whitespace-nowrap">
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold ${st.cls}">${escapeHtml(st.text)}</span>
          </td>
          <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
            <button type="button" onclick="openAdminCfoDetailModal(${r.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Xem chi tiết">
              <i class="ph ph-eye text-sm"></i>
            </button>
            <button type="button" onclick="openAdminCustomOrderModal(${r.id})" class="p-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg transition" title="Sửa / Báo giá / Đổi trạng thái">
              <i class="ph ph-pencil-simple text-sm"></i>
            </button>
            ${canDelete ? `
              <button type="button" onclick="deleteAdminCustomOrder(${r.id}, '${escapeHtml(r.request_code)}')" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa yêu cầu">
                <i class="ph ph-trash text-sm"></i>
              </button>
            ` : ''}
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderPagination(p) {
    const info = document.getElementById('cfoPaginationInfo');
    const ctrl = document.getElementById('cfoPaginationControls');
    const page = Number(p.page || 1);
    const totalPages = Number(p.total_pages || 1);
    const total = Number(p.total || 0);
    if (info) info.textContent = `Trang ${page} / ${totalPages} (Tổng ${total} yêu cầu)`;
    if (ctrl) {
      ctrl.innerHTML = `
        <button type="button" ${page <= 1 ? 'disabled' : ''} onclick="loadAdminCustomOrders(${page - 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Trước</button>
        <button type="button" ${page >= totalPages ? 'disabled' : ''} onclick="loadAdminCustomOrders(${page + 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Sau</button>
      `;
    }
  }

  window.openAdminCfoDetailModal = async function (id) {
    const modal = document.getElementById('adminCfoDetailModal');
    const body = document.getElementById('cfoDetailBody');
    if (!modal || !body) return;
    modal.classList.remove('hidden');
    body.innerHTML = '<div class="py-10 text-center text-stone-400">Đang tải chi tiết...</div>';

    try {
      const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, { credentials: 'same-origin' });
      const json = await res.json();
      if (!json.success || !json.data) {
        body.innerHTML = `<div class="text-rose-600">${escapeHtml(json.message || 'Không tìm thấy yêu cầu.')}</div>`;
        return;
      }
      const r = json.data;
      const st = STATUS_META[r.status] || { text: r.status_label || r.status, cls: 'bg-stone-100 text-stone-700' };
      document.getElementById('cfoDetailTitle').textContent = `Yêu Cầu Đặt Hoa #${r.request_code}`;
      document.getElementById('cfoDetailSub').textContent = `Gửi lúc: ${r.created_at || ''} • Cập nhật: ${r.updated_at || ''}`;

      const imgHtml = r.reference_image
        ? `<div class="pt-2"><div class="font-bold text-stone-800 mb-1.5">Ảnh mẫu tham khảo:</div><a href="../${escapeHtml(r.reference_image)}" target="_blank" rel="noopener"><img src="../${escapeHtml(r.reference_image)}" alt="Ảnh mẫu" class="max-h-60 rounded-2xl border border-stone-200 shadow-xs object-contain" /></a></div>`
        : '<div class="text-stone-400 italic">Khách hàng không tải ảnh mẫu tham khảo.</div>';

      body.innerHTML = `
        <div class="flex items-center justify-between p-3 rounded-2xl bg-stone-50 border border-stone-200">
          <div>
            <span class="text-stone-400">Trạng thái hiện tại:</span>
            <span class="ml-2 px-2.5 py-1 rounded-full text-[11px] font-bold ${st.cls}">${escapeHtml(st.text)}</span>
          </div>
          <button type="button" onclick="closeAdminCfoDetailModal(); openAdminCustomOrderModal(${r.id});" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">
            Chỉnh sửa / Báo giá
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-1">
            <div class="font-bold text-stone-900 mb-1">Thông tin khách hàng</div>
            <div>Họ tên: <strong>${escapeHtml(r.customer_name)}</strong></div>
            <div>SĐT: <strong class="font-mono">${escapeHtml(r.customer_phone)}</strong></div>
            <div>Email: <strong>${escapeHtml(r.customer_email)}</strong></div>
            ${r.account_name ? `<div class="text-emerald-700">Tài khoản: <strong>${escapeHtml(r.account_name)}</strong></div>` : '<div class="text-stone-400">Khách vãng lai</div>'}
          </div>
          <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-1">
            <div class="font-bold text-stone-900 mb-1">Giao hàng &amp; Ngân sách</div>
            <div>Nhận hoa: <strong>${escapeHtml(r.delivery_date)} (${escapeHtml(r.delivery_time)})</strong></div>
            <div>Địa chỉ: <strong>${escapeHtml(r.delivery_address)}</strong></div>
            <div>Ngân sách dự kiến: <strong class="font-mono">${formatMoney(r.budget)}</strong> (SL: ${r.quantity})</div>
            <div>Giá báo chính thức: <strong class="font-mono text-emerald-700">${r.quoted_price ? formatMoney(r.quoted_price) : 'Chưa báo giá'}</strong></div>
          </div>
        </div>

        <div class="p-3.5 rounded-2xl bg-rose-50/40 border border-rose-200/70 space-y-1.5">
          <div class="font-bold text-stone-900">Chi tiết mẫu hoa mong muốn</div>
          <div>Loại hoa: <strong>${escapeHtml(r.flower_type)}</strong> • Kiểu thiết kế: <strong>${escapeHtml(r.design_style)}</strong> • Dịp: <strong>${escapeHtml(r.occasion)}</strong></div>
          <div class="p-3 rounded-xl bg-white border border-stone-200 whitespace-pre-line leading-relaxed">${escapeHtml(r.description)}</div>
        </div>

        ${imgHtml}

        ${r.admin_note ? `<div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900"><strong>Ghi chú nội bộ Admin:</strong> ${escapeHtml(r.admin_note)}</div>` : ''}
      `;
    } catch (err) {
      body.innerHTML = '<div class="text-rose-600">Lỗi tải chi tiết yêu cầu.</div>';
    }
  };

  window.closeAdminCfoDetailModal = function () {
    document.getElementById('adminCfoDetailModal')?.classList.add('hidden');
  };

  window.openAdminCustomOrderModal = async function (id = null) {
    const modal = document.getElementById('adminCfoFormModal');
    const form = document.getElementById('adminCfoForm');
    if (!modal || !form) return;

    form.reset();
    document.getElementById('cfoEditId').value = '';
    document.getElementById('cfoFCurrentImg').textContent = '';

    if (id) {
      let r = cfoItemsCache.find((x) => Number(x.id) === Number(id));
      if (!r) {
        const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, { credentials: 'same-origin' });
        const json = await res.json();
        r = json.data;
      }
      if (!r) { showAdminToast('Không tìm thấy yêu cầu.', 'error'); return; }

      document.getElementById('cfoFormModalTitle').textContent = `Chỉnh Sửa Yêu Cầu #${r.request_code}`;
      document.getElementById('cfoEditId').value = r.id;
      document.getElementById('cfoFName').value = r.customer_name || '';
      document.getElementById('cfoFPhone').value = r.customer_phone || '';
      document.getElementById('cfoFEmail').value = r.customer_email || '';
      document.getElementById('cfoFFlower').value = r.flower_type || '';
      document.getElementById('cfoFDesign').value = r.design_style || 'Bó hoa';
      document.getElementById('cfoFOccasion').value = r.occasion || 'Sinh nhật';
      document.getElementById('cfoFBudget').value = r.budget ?? '';
      document.getElementById('cfoFQty').value = r.quantity ?? 1;
      document.getElementById('cfoFDate').value = r.delivery_date || '';
      document.getElementById('cfoFTime').value = r.delivery_time || '';
      document.getElementById('cfoFAddress').value = r.delivery_address || '';
      document.getElementById('cfoFDesc').value = r.description || '';
      document.getElementById('cfoFQuotedPrice').value = r.quoted_price ?? '';
      document.getElementById('cfoFStatus').value = r.status || 'pending_confirmation';
      document.getElementById('cfoFAdminNote').value = r.admin_note || '';
      if (r.reference_image) {
        document.getElementById('cfoFCurrentImg').innerHTML = `Ảnh hiện tại: <a href="../${escapeHtml(r.reference_image)}" target="_blank" class="text-rose-600 underline font-semibold">Xem ảnh mẫu</a>`;
      }
    } else {
      document.getElementById('cfoFormModalTitle').textContent = 'Thêm Yêu Cầu Đặt Hoa Mới (Admin)';
      document.getElementById('cfoFDate').value = new Date().toISOString().slice(0, 10);
      document.getElementById('cfoFTime').value = '08:00 - 10:00';
      document.getElementById('cfoFStatus').value = 'received';
    }

    modal.classList.remove('hidden');
  };

  window.closeAdminCfoFormModal = function () {
    document.getElementById('adminCfoFormModal')?.classList.add('hidden');
  };

  window.handleAdminCfoSubmit = async function (e) {
    e.preventDefault();
    const form = document.getElementById('adminCfoForm');
    const btn = document.getElementById('cfoFSaveBtn');
    if (!form) return;

    const editId = document.getElementById('cfoEditId').value.trim();
    const fd = new FormData(form);
    fd.set('action', editId ? 'update' : 'create');

    if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu...'; }
    try {
      const res = await fetch(API_URL, {
        method: 'POST',
        credentials: 'same-origin',
        body: fd,
      });
      const json = await res.json();
      if (res.ok && json.success) {
        showAdminToast(json.message || 'Lưu yêu cầu thành công!', 'success');
        closeAdminCfoFormModal();
        loadAdminCustomOrders(cfoPage);
      } else {
        showAdminToast(json.message || 'Không thể lưu yêu cầu.', 'error');
      }
    } catch (err) {
      showAdminToast('Lỗi kết nối máy chủ.', 'error');
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = 'Lưu Yêu Cầu'; }
    }
  };

  window.deleteAdminCustomOrder = async function (id, code) {
    if (!confirm(`Bạn có chắc chắn muốn xóa yêu cầu đặt hoa "${code}"? Thao tác này không thể hoàn tác.`)) return;
    try {
      const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
        method: 'DELETE',
        credentials: 'same-origin',
      });
      const json = await res.json();
      if (res.ok && json.success) {
        showAdminToast(json.message || 'Đã xóa yêu cầu.', 'success');
        loadAdminCustomOrders(cfoPage);
      } else {
        showAdminToast(json.message || 'Không thể xóa yêu cầu.', 'error');
      }
    } catch (err) {
      showAdminToast('Lỗi kết nối máy chủ khi xóa.', 'error');
    }
  };
})();
