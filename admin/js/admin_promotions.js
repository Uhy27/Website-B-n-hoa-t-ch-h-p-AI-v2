/**
 * Bloomora Admin - Module Khuyến mãi & Voucher
 */

// ==========================================================================
// 8. PHÂN HỆ KHUYẾN MÃI & VOUCHER
// ==========================================================================
let currentPromotions = [];
let currentPromotionsPage = 1;
let promoScopeProductsCache = [];
let promoCodeCheckTimer = null;

const PROMO_STATUS_META = {
  draft:     { text: 'Nháp', cls: 'bg-stone-100 text-stone-600' },
  scheduled: { text: 'Đã lên lịch', cls: 'bg-blue-100 text-blue-800' },
  active:    { text: 'Đang diễn ra', cls: 'bg-emerald-100 text-emerald-800' },
  paused:    { text: 'Tạm dừng', cls: 'bg-amber-100 text-amber-800' },
  ended:     { text: 'Đã kết thúc', cls: 'bg-rose-100 text-rose-700' },
};

async function loadAdminVouchers() {
  return loadAdminPromotions(1);
}

async function loadAdminPromotions(page = 1) {
  currentPromotionsPage = page;
  const search = document.getElementById('promoSearchInput')?.value.trim() || '';
  const status = document.getElementById('promoStatusFilter')?.value || 'all';
  const discountType = document.getElementById('promoTypeFilter')?.value || 'all';
  const dateFrom = document.getElementById('promoDateFrom')?.value || '';
  const dateTo = document.getElementById('promoDateTo')?.value || '';
  const sort = document.getElementById('promoSortFilter')?.value || 'created_desc';

  const tbody = document.getElementById('vouchersTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang tải danh sách khuyến mãi...</td></tr>`;

  try {
    const q = new URLSearchParams({ search, status, discount_type: discountType, date_from: dateFrom, date_to: dateTo, sort, page, limit: 15 });
    const res = await fetch(`../api/admin/promotions.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success && json.data) {
      currentPromotions = json.data.items || json.data.vouchers || [];
      const st = json.data.stats || {};
      const elAct = document.getElementById('promoStatActive');
      const elSch = document.getElementById('promoStatScheduled');
      const elUsed = document.getElementById('promoStatTotalUsed');
      const elSaved = document.getElementById('promoStatTotalSaved');
      if (elAct) elAct.textContent = st.active ?? 0;
      if (elSch) elSch.textContent = `${st.scheduled ?? 0} / ${st.paused ?? 0}`;
      if (elUsed) elUsed.textContent = `${st.total_used ?? 0} lượt`;
      if (elSaved) elSaved.textContent = formatMoney(st.total_saved ?? 0);

      renderPromotionsTable(currentPromotions);
      renderPromotionsPagination(json.data.pagination);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message || 'Lỗi tải dữ liệu')}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối API khuyến mãi.</td></tr>`;
  }
}

function resetPromoFilters() {
  if (document.getElementById('promoSearchInput')) document.getElementById('promoSearchInput').value = '';
  if (document.getElementById('promoStatusFilter')) document.getElementById('promoStatusFilter').value = 'all';
  if (document.getElementById('promoTypeFilter')) document.getElementById('promoTypeFilter').value = 'all';
  if (document.getElementById('promoDateFrom')) document.getElementById('promoDateFrom').value = '';
  if (document.getElementById('promoDateTo')) document.getElementById('promoDateTo').value = '';
  if (document.getElementById('promoSortFilter')) document.getElementById('promoSortFilter').value = 'created_desc';
  loadAdminPromotions(1);
}

function renderPromotionsTable(items) {
  const tbody = document.getElementById('vouchersTableBody');
  if (!tbody) return;

  if (!items || items.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không có chương trình khuyến mãi nào phù hợp.</td></tr>`;
    return;
  }

  tbody.innerHTML = items.map(v => {
    const isPct = v.discount_type === 'percentage';
    const typeLabel = isPct
      ? '<span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-semibold text-[10px]">Phần trăm (%)</span>'
      : '<span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold text-[10px]">Tiền cố định (VNĐ)</span>';

    const valueStr = isPct ? `${Number(v.discount_value)}%` : formatMoney(v.discount_value);
    const maxCap = v.max_discount_per_order || v.max_discount_amount;
    const scopeMap = { all: 'Toàn bộ SP', category: `${v.scope_cat_count || 0} danh mục`, product: `${v.scope_prod_count || 0} sản phẩm` };
    const custMap = { all: '', new_customer: '• Khách mới', vip: '• VIP' };
    const stMeta = PROMO_STATUS_META[v.status] || PROMO_STATUS_META.paused;

    const totalLim = Number(v.usage_limit) || 0;
    const used = Number(v.used_count) || 0;
    const remStr = totalLim > 0 ? `${Math.max(0, totalLim - used)}` : '∞';
    const limStr = totalLim > 0 ? totalLim : '∞';

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4 max-w-[220px]">
          <button onclick="openPromotionDetailModal(${v.id})" class="font-bold text-stone-900 hover:text-rose-600 text-left block truncate w-full">${escapeHtml(v.program_name || v.campaign_name || v.code)}</button>
          <span class="text-[10px] text-stone-400 block">${scopeMap[v.scope_type] || 'Toàn bộ SP'} ${custMap[v.customer_scope] || ''}</span>
        </td>
        <td class="py-3 px-4">
          <span class="font-mono font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-100">${escapeHtml(v.code)}</span>
          ${v.batch_code ? `<span class="block text-[10px] text-stone-400 mt-0.5">Mã nhóm</span>` : ''}
        </td>
        <td class="py-3 px-4">${typeLabel}</td>
        <td class="py-3 px-4">
          <span class="font-bold text-stone-900 font-mono">${valueStr}</span>
          ${maxCap ? `<span class="block text-[10px] text-stone-500">Tối đa: ${formatMoney(maxCap)}</span>` : ''}
          <span class="block text-[10px] text-stone-400">Đơn tối thiểu: ${formatMoney(v.min_order_value)}</span>
        </td>
        <td class="py-3 px-4 font-mono text-[11px] text-stone-600 whitespace-nowrap">
          <div>${escapeHtml(formatDateVN(v.start_at))}</div>
          <div class="text-stone-400">&rarr; ${escapeHtml(formatDateVN(v.end_at))}</div>
        </td>
        <td class="py-3 px-4 font-mono text-[11px] whitespace-nowrap">
          <span>Tổng: <strong>${limStr}</strong></span> •
          <span class="text-rose-600">Dùng: <strong>${used}</strong></span> •
          <span class="text-emerald-700">Còn: <strong>${remStr}</strong></span>
          <span class="block text-[10px] text-stone-400">${v.per_user_limit > 0 ? `Tối đa ${v.per_user_limit} lượt/khách` : 'Không giới hạn/khách'}</span>
        </td>
        <td class="py-3 px-4">
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${stMeta.cls}">${stMeta.text}</span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openPromotionDetailModal(${v.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Xem chi tiết & lịch sử"><i class="ph ph-eye text-sm"></i></button>
          <button onclick="openPromotionModal(${v.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Chỉnh sửa"><i class="ph ph-pencil-simple text-sm"></i></button>
          ${(v.status === 'active' || v.status === 'scheduled')
            ? `<button onclick="handlePromotionStatusAction(${v.id}, 'pause')" class="p-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg transition" title="Tạm dừng"><i class="ph ph-pause text-sm"></i></button>`
            : (v.status === 'paused' || v.status === 'draft')
              ? `<button onclick="handlePromotionStatusAction(${v.id}, 'resume')" class="p-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg transition" title="Kích hoạt"><i class="ph ph-play text-sm"></i></button>`
              : ''}
          ${v.status !== 'ended'
            ? `<button onclick="handlePromotionStatusAction(${v.id}, 'end_now')" class="p-1.5 bg-stone-100 hover:bg-rose-100 text-stone-600 hover:text-rose-600 rounded-lg transition" title="Kết thúc chương trình"><i class="ph ph-stop-circle text-sm"></i></button>`
            : ''}
          ${used === 0
            ? `<button onclick="handleDeletePromotion(${v.id}, '${escapeHtml(v.code)}')" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa mã"><i class="ph ph-trash text-sm"></i></button>`
            : `<button disabled class="p-1.5 bg-stone-100 text-stone-300 rounded-lg cursor-not-allowed" title="Mã đã được sử dụng — không thể xóa để bảo toàn đối soát, hãy dùng Tạm dừng/Kết thúc"><i class="ph ph-trash text-sm"></i></button>`}
        </td>
      </tr>
    `;
  }).join('');
}

function renderPromotionsPagination(pagination) {
  const wrap = document.getElementById('promotionsPagination');
  if (!wrap || !pagination) return;
  const { total, page, total_pages } = pagination;
  wrap.innerHTML = `
    <span>Trang <strong>${page}</strong> / ${total_pages} (Tổng <strong>${total}</strong> chương trình)</span>
    <div class="flex items-center gap-1.5">
      <button ${page <= 1 ? 'disabled' : ''} onclick="loadAdminPromotions(${page - 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Trước</button>
      <button ${page >= total_pages ? 'disabled' : ''} onclick="loadAdminPromotions(${page + 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Sau</button>
    </div>
  `;
}

function openVoucherModal() {
  return openPromotionModal(null);
}

async function loadPromoScopeSelectors(selectedCategoryIds = [], selectedProductIds = []) {
  try {
    const [catRes, prodRes] = await Promise.all([
      fetch('../api/admin/categories.php?all=1'),
      fetch('../api/admin/products.php?limit=100')
    ]);
    const catJson = await catRes.json();
    const prodJson = await prodRes.json();

    const cats = catJson.success ? (catJson.data || []) : [];
    const prods = prodJson.success && prodJson.data ? (prodJson.data.items || []) : [];
    promoScopeProductsCache = prods;

    const catWrap = document.getElementById('promoCategoryChecklist');
    if (catWrap) {
      catWrap.innerHTML = cats.map(c => `
        <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-stone-50 cursor-pointer">
          <input type="checkbox" name="promo_cat_id" value="${c.id}" ${selectedCategoryIds.includes(Number(c.id)) ? 'checked' : ''} class="rounded text-rose-600 focus:ring-rose-500" />
          <span class="truncate">${escapeHtml(c.name)}</span>
        </label>
      `).join('');
    }

    renderPromoProductChecklist(prods, selectedProductIds);
  } catch (e) {}
}

function renderPromoProductChecklist(products, selectedIds = null) {
  const wrap = document.getElementById('promoProductChecklist');
  if (!wrap) return;
  const activeSel = selectedIds || Array.from(document.querySelectorAll('input[name="promo_prod_id"]:checked')).map(el => Number(el.value));
  wrap.innerHTML = products.map(p => `
    <label class="promo-prod-item flex items-center gap-2 p-1.5 rounded-lg hover:bg-stone-50 cursor-pointer" data-search="${escapeHtml((p.name + ' ' + p.sku).toLowerCase())}">
      <input type="checkbox" name="promo_prod_id" value="${p.id}" ${activeSel.includes(Number(p.id)) ? 'checked' : ''} class="rounded text-rose-600 focus:ring-rose-500" />
      <span class="truncate font-medium text-stone-800">${escapeHtml(p.name)}</span>
      <span class="font-mono text-[10px] text-stone-400 ml-auto">${escapeHtml(p.sku)}</span>
    </label>
  `).join('');
}

function filterPromoProductChecklist(kw) {
  const q = String(kw || '').toLowerCase().trim();
  document.querySelectorAll('.promo-prod-item').forEach(el => {
    const match = !q || (el.dataset.search || '').includes(q);
    el.classList.toggle('hidden', !match);
  });
}

function onPromoCodeModeChange() {
  const mode = document.getElementById('promoCodeMode')?.value || 'single';
  const batchWrap = document.getElementById('promoBatchCountWrap');
  const singleWrap = document.getElementById('promoSingleCodeWrap');
  const codeInput = document.getElementById('promoCode');
  if (mode === 'batch') {
    batchWrap?.classList.remove('hidden');
    singleWrap?.classList.add('hidden');
    if (codeInput) codeInput.required = false;
  } else {
    batchWrap?.classList.add('hidden');
    singleWrap?.classList.remove('hidden');
    if (codeInput) codeInput.required = true;
  }
}

function onPromoDiscountTypeChange() {
  const dtype = document.getElementById('promoDiscountType')?.value || 'percentage';
  const unit = document.getElementById('promoValueUnit');
  const maxWrap = document.getElementById('promoMaxDiscountWrap');
  const valInput = document.getElementById('promoDiscountValue');
  if (dtype === 'percentage') {
    if (unit) unit.textContent = '%';
    maxWrap?.classList.remove('hidden');
    if (valInput) { valInput.max = '100'; valInput.placeholder = '10, 15, 20...'; }
  } else {
    if (unit) unit.textContent = 'VNĐ';
    maxWrap?.classList.add('hidden');
    if (valInput) { valInput.removeAttribute('max'); valInput.placeholder = '50000'; }
  }
}

function onPromoScopeTypeChange() {
  const sc = document.getElementById('promoScopeType')?.value || 'all';
  document.getElementById('promoCategorySelectorWrap')?.classList.toggle('hidden', sc !== 'category');
  document.getElementById('promoProductSelectorWrap')?.classList.toggle('hidden', sc !== 'product');
}

async function generatePromotionCode() {
  const prefix = document.getElementById('promoPrefix')?.value.trim() || 'BLOOM';
  const msgEl = document.getElementById('promoCodeCheckMsg');
  try {
    const res = await fetch('../api/admin/promotions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'generate_code', prefix, count: 1 })
    });
    const json = await res.json();
    if (json.success && json.code) {
      document.getElementById('promoCode').value = json.code;
      if (msgEl) {
        msgEl.className = 'text-[11px] mt-1 block text-emerald-600 font-semibold';
        msgEl.textContent = `Đã tạo mã duy nhất: ${json.code}`;
      }
    }
  } catch (e) {}
}

function checkPromoCodeDuplicate() {
  clearTimeout(promoCodeCheckTimer);
  const code = document.getElementById('promoCode')?.value.trim() || '';
  const excludeId = document.getElementById('promoEditId')?.value || '0';
  const msgEl = document.getElementById('promoCodeCheckMsg');
  if (!msgEl) return;
  if (code.length < 2) {
    msgEl.className = 'text-[11px] mt-1 block text-stone-400';
    msgEl.textContent = 'Nhập tối thiểu 3 ký tự không dấu hoặc bấm "Tạo Mã Tự Động".';
    return;
  }
  promoCodeCheckTimer = setTimeout(async () => {
    try {
      const res = await fetch(`../api/admin/promotions.php?check_code=${encodeURIComponent(code)}&exclude_id=${excludeId}`);
      const json = await res.json();
      if (json.success) {
        msgEl.className = json.available
          ? 'text-[11px] mt-1 block text-emerald-600 font-semibold'
          : 'text-[11px] mt-1 block text-rose-600 font-semibold';
        msgEl.textContent = json.message;
      }
    } catch (e) {}
  }, 300);
}

async function openPromotionModal(promoId = null) {
  const modal = document.getElementById('promotionModal');
  const title = document.getElementById('promoModalTitle');
  const lockNotice = document.getElementById('promoLockNotice');
  showFormAlert('promoFormAlert', '');
  lockNotice?.classList.add('hidden');

  if (promoId) {
    title.textContent = 'Chỉnh Sửa Chương Trình Khuyến Mãi';
    document.getElementById('promoModeWrap')?.classList.add('hidden');
    document.getElementById('promoBatchCountWrap')?.classList.add('hidden');
    document.getElementById('promoSingleCodeWrap')?.classList.remove('hidden');

    try {
      const res = await fetch(`../api/admin/promotions.php?id=${promoId}`);
      const json = await res.json();
      if (!json.success || !json.data) {
        showAdminToast(json.message || 'Không tải được dữ liệu khuyến mãi.', 'error');
        return;
      }
      const p = json.data;
      const locked = !!p.is_locked_financials;

      document.getElementById('promoEditId').value = p.id;
      document.getElementById('promoName').value = p.program_name || '';
      document.getElementById('promoPrefix').value = p.prefix || 'BLOOM';
      document.getElementById('promoCode').value = p.code || '';
      document.getElementById('promoDesc').value = p.description || '';
      document.getElementById('promoDiscountType').value = p.discount_type || 'percentage';
      document.getElementById('promoDiscountValue').value = p.discount_value || '';
      document.getElementById('promoMaxDiscount').value = p.max_discount_amount || '';
      document.getElementById('promoMaxPerOrder').value = p.max_discount_per_order || '';
      document.getElementById('promoMinOrder').value = p.min_order_value ?? 0;
      document.getElementById('promoUsageLimit').value = p.usage_limit ?? 100;
      document.getElementById('promoPerUserLimit').value = p.per_user_limit ?? 1;
      document.getElementById('promoStartAt').value = toDatetimeLocalValue(p.start_at);
      document.getElementById('promoEndAt').value = toDatetimeLocalValue(p.end_at);
      document.getElementById('promoStatus').value = (p.status === 'draft' || p.status === 'paused') ? p.status : 'active';
      document.getElementById('promoScopeType').value = p.scope_type || 'all';
      document.getElementById('promoCustomerScope').value = p.customer_scope || 'all';

      ['promoCode', 'promoDiscountType', 'promoDiscountValue', 'promoMaxDiscount', 'promoMaxPerOrder', 'promoMinOrder', 'promoScopeType', 'promoCustomerScope'].forEach(fid => {
        const el = document.getElementById(fid);
        if (el) el.disabled = locked;
      });
      document.getElementById('btnGenPromoCode').disabled = locked;
      if (locked) lockNotice?.classList.remove('hidden');

      onPromoDiscountTypeChange();
      onPromoScopeTypeChange();
      const catIds = (p.scopes && p.scopes.category_ids) ? p.scopes.category_ids.map(Number) : [];
      const prodIds = (p.scopes && p.scopes.product_ids) ? p.scopes.product_ids.map(Number) : [];
      await loadPromoScopeSelectors(catIds, prodIds);
      modal.classList.remove('hidden');
    } catch (e) {
      showAdminToast('Lỗi tải chi tiết khuyến mãi.', 'error');
    }
  } else {
    title.textContent = 'Tạo Chương Trình Khuyến Mãi Mới';
    document.getElementById('promoEditId').value = '';
    document.getElementById('promoModeWrap')?.classList.remove('hidden');
    document.getElementById('promoCodeMode').value = 'single';

    ['promoCode', 'promoDiscountType', 'promoDiscountValue', 'promoMaxDiscount', 'promoMaxPerOrder', 'promoMinOrder', 'promoScopeType', 'promoCustomerScope'].forEach(fid => {
      const el = document.getElementById(fid);
      if (el) el.disabled = false;
    });
    document.getElementById('btnGenPromoCode').disabled = false;

    document.getElementById('promoName').value = '';
    document.getElementById('promoPrefix').value = 'BLOOM';
    document.getElementById('promoCode').value = '';
    document.getElementById('promoDesc').value = '';
    document.getElementById('promoDiscountType').value = 'percentage';
    document.getElementById('promoDiscountValue').value = '10';
    document.getElementById('promoMaxDiscount').value = '100000';
    document.getElementById('promoMaxPerOrder').value = '';
    document.getElementById('promoMinOrder').value = '300000';
    document.getElementById('promoUsageLimit').value = '100';
    document.getElementById('promoPerUserLimit').value = '1';
    document.getElementById('promoStatus').value = 'active';
    document.getElementById('promoScopeType').value = 'all';
    document.getElementById('promoCustomerScope').value = 'all';

    // Mặc định bắt đầu = hiện tại, kết thúc = +7 ngày (theo giờ Việt Nam)
    const now = new Date();
    const end = new Date(now.getTime() + 7 * 86400000);
    const fmt = d => {
      const pad = n => String(n).padStart(2, '0');
      return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    };
    document.getElementById('promoStartAt').value = fmt(now);
    document.getElementById('promoEndAt').value = fmt(end);

    onPromoCodeModeChange();
    onPromoDiscountTypeChange();
    onPromoScopeTypeChange();
    await loadPromoScopeSelectors([], []);
    await generatePromotionCode();
    modal.classList.remove('hidden');
  }
}

function closePromotionModal() {
  document.getElementById('promotionModal').classList.add('hidden');
}

function closeVoucherModal() {
  closePromotionModal();
}

async function handlePromotionSubmit(e) {
  e.preventDefault();
  const editId = document.getElementById('promoEditId').value;
  const isEdit = editId !== '';

  const programName = document.getElementById('promoName').value.trim();
  const discountType = document.getElementById('promoDiscountType').value;
  const discountValue = parseFloat(document.getElementById('promoDiscountValue').value);
  const startAt = document.getElementById('promoStartAt').value;
  const endAt = document.getElementById('promoEndAt').value;
  const scopeType = document.getElementById('promoScopeType').value;

  if (!programName) { showFormAlert('promoFormAlert', 'Vui lòng nhập Tên chương trình.'); return; }
  if (!discountType) { showFormAlert('promoFormAlert', 'Vui lòng chọn Loại giảm giá.'); return; }
  if (isNaN(discountValue) || discountValue <= 0) { showFormAlert('promoFormAlert', 'Giá trị giảm phải lớn hơn 0.'); return; }
  if (discountType === 'percentage' && discountValue > 100) { showFormAlert('promoFormAlert', 'Mức giảm phần trăm không được vượt quá 100%.'); return; }
  if (!startAt || !endAt || new Date(endAt) <= new Date(startAt)) {
    showFormAlert('promoFormAlert', 'Ngày giờ kết thúc phải sau ngày giờ bắt đầu.');
    return;
  }

  const categoryIds = Array.from(document.querySelectorAll('input[name="promo_cat_id"]:checked')).map(el => parseInt(el.value, 10));
  const productIds = Array.from(document.querySelectorAll('input[name="promo_prod_id"]:checked')).map(el => parseInt(el.value, 10));

  if (!isEdit && scopeType === 'category' && categoryIds.length === 0) {
    showFormAlert('promoFormAlert', 'Vui lòng chọn ít nhất 1 danh mục áp dụng.');
    return;
  }
  if (!isEdit && scopeType === 'product' && productIds.length === 0) {
    showFormAlert('promoFormAlert', 'Vui lòng chọn ít nhất 1 sản phẩm áp dụng.');
    return;
  }

  const payload = {
    action: isEdit ? 'update_promotion' : 'create_promotion',
    id: isEdit ? parseInt(editId, 10) : undefined,
    program_name: programName,
    description: document.getElementById('promoDesc').value.trim(),
    code_mode: document.getElementById('promoCodeMode')?.value || 'single',
    batch_count: parseInt(document.getElementById('promoBatchCount')?.value || '5', 10),
    prefix: document.getElementById('promoPrefix').value.trim().toUpperCase(),
    code: document.getElementById('promoCode').value.trim().toUpperCase(),
    discount_type: discountType,
    discount_value: discountValue,
    max_discount_amount: document.getElementById('promoMaxDiscount').value !== '' ? parseFloat(document.getElementById('promoMaxDiscount').value) : null,
    max_discount_per_order: document.getElementById('promoMaxPerOrder').value !== '' ? parseFloat(document.getElementById('promoMaxPerOrder').value) : null,
    min_order_value: parseFloat(document.getElementById('promoMinOrder').value || '0'),
    usage_limit: parseInt(document.getElementById('promoUsageLimit').value || '0', 10),
    per_user_limit: parseInt(document.getElementById('promoPerUserLimit').value || '0', 10),
    start_at: startAt,
    end_at: endAt,
    status: document.getElementById('promoStatus').value,
    scope_type: scopeType,
    customer_scope: document.getElementById('promoCustomerScope').value,
    category_ids: categoryIds,
    product_ids: productIds,
  };

  const btn = document.getElementById('promoSaveBtn');
  btn.disabled = true;
  btn.textContent = 'Đang lưu...';
  showFormAlert('promoFormAlert', '');

  try {
    const res = await fetch('../api/admin/promotions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message, 'success');
      closePromotionModal();
      loadAdminPromotions(currentPromotionsPage);
    } else {
      showFormAlert('promoFormAlert', json.message || 'Không thể lưu chương trình khuyến mãi.');
    }
  } catch (err) {
    showFormAlert('promoFormAlert', 'Lỗi kết nối máy chủ.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Lưu Chương Trình';
  }
}

async function openPromotionDetailModal(promoId) {
  const modal = document.getElementById('promotionDetailModal');
  const body = document.getElementById('promotionDetailBody');
  const sub = document.getElementById('promoDetailSubtitle');
  sub.textContent = 'Đang tải...';
  body.innerHTML = `<div class="py-10 text-center text-stone-400">Đang tải chi tiết chương trình...</div>`;
  modal.classList.remove('hidden');

  try {
    const res = await fetch(`../api/admin/promotions.php?id=${promoId}`);
    const json = await res.json();
    if (!json.success || !json.data) {
      body.innerHTML = `<div class="py-6 text-center text-rose-600">${escapeHtml(json.message || 'Không tìm thấy dữ liệu.')}</div>`;
      return;
    }

    const p = json.data;
    const stMeta = PROMO_STATUS_META[p.status] || PROMO_STATUS_META.paused;
    const isPct = p.discount_type === 'percentage';
    const valText = isPct ? `${p.discount_value}%` : formatMoney(p.discount_value);
    const scopeCats = (p.scopes && p.scopes.categories) ? p.scopes.categories : [];
    const scopeProds = (p.scopes && p.scopes.products) ? p.scopes.products : [];
    const usages = p.usages || [];

    sub.textContent = `Mã: ${p.code} • Hiệu lực: ${formatDateVN(p.start_at)} -> ${formatDateVN(p.end_at)}`;

    const usagesHtml = usages.length > 0
      ? `<table class="w-full text-left text-xs">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
            <tr>
              <th class="py-2 px-3">Mã Đơn</th>
              <th class="py-2 px-3">Khách Hàng</th>
              <th class="py-2 px-3">Số Tiền Giảm</th>
              <th class="py-2 px-3">Giá Trị Đơn</th>
              <th class="py-2 px-3">Trạng Thái Đơn</th>
              <th class="py-2 px-3">Trạng Thái Mã</th>
              <th class="py-2 px-3">Thời Gian</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            ${usages.map(u => `
              <tr>
                <td class="py-2 px-3 font-mono font-bold text-rose-600">#${escapeHtml(u.order_code || u.order_id)}</td>
                <td class="py-2 px-3">
                  <div class="font-semibold text-stone-800">${escapeHtml(u.customer_name)}</div>
                  <div class="text-[10px] text-stone-400 font-mono">${escapeHtml(u.customer_phone || u.customer_email || '')}</div>
                </td>
                <td class="py-2 px-3 font-mono font-bold text-emerald-700">-${formatMoney(u.discount_amount)}</td>
                <td class="py-2 px-3 font-mono">${formatMoney(u.order_total)}</td>
                <td class="py-2 px-3 text-[11px]">${escapeHtml(u.order_status)}</td>
                <td class="py-2 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${u.status === 'used' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600'}">
                    ${u.status === 'used' ? 'Đã áp dụng' : 'Đã hoàn lượt'}
                  </span>
                </td>
                <td class="py-2 px-3 font-mono text-[11px] text-stone-500">${escapeHtml(formatDateVN(u.used_at))}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>`
      : `<div class="py-8 text-center text-stone-400 italic">Chưa có đơn hàng nào sử dụng mã này.</div>`;

    body.innerHTML = `
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="md:col-span-2 p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-2.5">
          <div class="flex items-center justify-between flex-wrap gap-2">
            <h4 class="text-base font-bold text-stone-900 font-serif-title">${escapeHtml(p.program_name)}</h4>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold ${stMeta.cls}">${stMeta.text}</span>
          </div>
          <p class="text-stone-600">${escapeHtml(p.description || 'Không có mô tả chi tiết.')}</p>
          <div class="grid grid-cols-2 gap-2 pt-1 text-[11px] text-stone-600">
            <div>Mã KM: <strong class="font-mono text-rose-600 text-xs">${escapeHtml(p.code)}</strong></div>
            <div>Mức giảm: <strong class="font-mono text-stone-900">${valText}</strong> (${isPct ? 'Phần trăm %' : 'Tiền cố định VNĐ'})</div>
            <div>Giảm tối đa (%): <strong>${p.max_discount_amount ? formatMoney(p.max_discount_amount) : 'Không giới hạn'}</strong></div>
            <div>Giảm tối đa/đơn: <strong>${p.max_discount_per_order ? formatMoney(p.max_discount_per_order) : 'Không giới hạn'}</strong></div>
            <div>Đơn tối thiểu: <strong>${formatMoney(p.min_order_value)}</strong></div>
            <div>Giới hạn/khách: <strong>${p.per_user_limit > 0 ? `${p.per_user_limit} lượt` : 'Không giới hạn'}</strong></div>
            <div>Bắt đầu: <strong class="font-mono">${escapeHtml(formatDateVN(p.start_at))}</strong></div>
            <div>Kết thúc: <strong class="font-mono">${escapeHtml(formatDateVN(p.end_at))}</strong></div>
          </div>
        </div>

        <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-100 flex flex-col justify-between space-y-3">
          <div>
            <span class="text-[11px] uppercase font-bold text-rose-700 block">Hiệu Quả Khuyến Mãi</span>
            <div class="text-2xl font-extrabold text-rose-700 font-serif-title mt-1">${formatMoney(p.total_discount_given)}</div>
            <span class="text-[11px] text-stone-500">Tổng số tiền đã giảm cho khách</span>
          </div>
          <div class="space-y-1 text-[11px] text-stone-700 border-t border-rose-200/70 pt-2">
            <div class="flex justify-between"><span>Tổng lượt cho phép:</span><strong class="font-mono">${p.usage_limit > 0 ? p.usage_limit : 'Không giới hạn'}</strong></div>
            <div class="flex justify-between"><span>Đã sử dụng:</span><strong class="font-mono text-rose-600">${p.used_count}</strong></div>
            <div class="flex justify-between"><span>Số lượt còn lại:</span><strong class="font-mono text-emerald-700">${p.remaining_usage !== null ? p.remaining_usage : '∞'}</strong></div>
          </div>
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-2">
        <span class="font-bold text-stone-800 block">Phạm Vi & Điều Kiện Áp Dụng:</span>
        <div class="flex flex-wrap gap-2 text-[11px]">
          <span class="px-2.5 py-1 rounded-lg bg-white border border-stone-200 font-semibold">
            Khách hàng: ${p.customer_scope === 'new_customer' ? 'Khách hàng mới' : p.customer_scope === 'vip' ? 'Khách VIP' : 'Tất cả khách'}
          </span>
          ${p.scope_type === 'all' ? '<span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">Toàn bộ sản phẩm</span>' : ''}
          ${scopeCats.map(c => `<span class="px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 font-semibold">Danh mục: ${escapeHtml(c.name)}</span>`).join('')}
          ${scopeProds.map(pr => `<span class="px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 font-semibold">${escapeHtml(pr.sku)} - ${escapeHtml(pr.name)}</span>`).join('')}
        </div>
      </div>

      ${p.batch_codes && p.batch_codes.length > 1 ? `
        <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
          <span class="font-bold text-stone-800 block mb-2">Các Mã Riêng Thuộc Cùng Chiến Dịch (${p.batch_codes.length} mã):</span>
          <div class="flex flex-wrap gap-1.5">
            ${p.batch_codes.map(b => `<span class="px-2 py-0.5 rounded bg-white border border-stone-200 font-mono text-[11px] ${b.id == p.id ? 'border-rose-500 text-rose-600 font-bold' : ''}">${escapeHtml(b.code)} (${b.used_count}/${b.usage_limit || '∞'})</span>`).join('')}
          </div>
        </div>
      ` : ''}

      <div class="border border-stone-200 rounded-2xl overflow-hidden">
        <div class="px-4 py-3 bg-stone-50 border-b border-stone-200 font-bold text-stone-800">Lịch Sử Sử Dụng Mã (${usages.length} lượt)</div>
        <div class="max-h-64 overflow-y-auto">${usagesHtml}</div>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
        ${(p.status === 'active' || p.status === 'scheduled')
          ? `<button onclick="handlePromotionStatusAction(${p.id}, 'pause', true)" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold">Tạm Dừng</button>`
          : (p.status === 'paused' || p.status === 'draft')
            ? `<button onclick="handlePromotionStatusAction(${p.id}, 'resume', true)" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">Kích Hoạt Lại</button>`
            : ''}
        ${p.status !== 'ended'
          ? `<button onclick="handlePromotionStatusAction(${p.id}, 'end_now', true)" class="px-4 py-2 bg-stone-200 hover:bg-rose-100 text-stone-700 hover:text-rose-700 rounded-xl font-bold">Kết Thúc Chương Trình</button>`
          : ''}
        <button onclick="closePromotionDetailModal(); openPromotionModal(${p.id});" class="px-4 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-bold">Chỉnh Sửa</button>
      </div>
    `;
  } catch (e) {
    body.innerHTML = `<div class="py-6 text-center text-rose-600">Lỗi tải chi tiết khuyến mãi.</div>`;
  }
}

function closePromotionDetailModal() {
  document.getElementById('promotionDetailModal').classList.add('hidden');
}

async function handlePromotionStatusAction(id, action, fromDetailModal = false) {
  const confirmTexts = {
    pause: 'Tạm dừng chương trình khuyến mãi này? Khách hàng sẽ tạm thời không áp dụng được mã.',
    resume: 'Kích hoạt lại chương trình khuyến mãi này?',
    end_now: 'Kết thúc ngay chương trình khuyến mãi này? Sau khi kết thúc, mã sẽ hết hiệu lực ngay lập tức.'
  };
  if (confirmTexts[action] && !confirm(confirmTexts[action])) return;

  try {
    const res = await fetch('../api/admin/promotions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action, id })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message, 'success');
      loadAdminPromotions(currentPromotionsPage);
      if (fromDetailModal) openPromotionDetailModal(id);
    } else {
      showAdminToast(json.message || 'Không thể cập nhật trạng thái.', 'error');
    }
  } catch (e) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function handleDeletePromotion(id, code) {
  if (!confirm(`Bạn có chắc chắn muốn xóa mã khuyến mãi "${code}"?`)) return;
  try {
    const res = await fetch(`../api/admin/promotions.php?id=${id}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message, 'success');
      loadAdminPromotions(currentPromotionsPage);
    } else {
      showAdminToast(json.message || 'Không thể xóa mã.', 'error');
    }
  } catch (e) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

