/**
 * Bloomora Admin - Product Picker cho Tạo Đơn Hàng (PROMPT 4)
 * - Tìm theo tên, SKU, tiếng Việt có/không dấu với debounce 300ms & AbortController chống gọi trùng.
 * - Lọc danh mục động từ DB, phân trang 8 sản phẩm/trang (không tải toàn bộ catalog).
 * - Quản lý danh sách đã chọn (gộp trùng, biến thể, số lượng, kiểm tra tồn kho).
 */

const pickerState = {
  search: '',
  categoryId: 0,
  page: 1,
  limit: 8,
  items: [],
  selected: [], // [{ key, product_id, variant_id, name, variant_name, sku, unit_price, max_stock, quantity, thumbnail }]
  categoriesLoaded: false,
  debounceTimer: null,
  abortController: null,
  isSubmitting: false
};

window.openCreateOrderModal = async function () {
  const modal = document.getElementById('createOrderModal');
  if (!modal) return;

  const dateInput = document.getElementById('createOrderDate');
  if (dateInput && !dateInput.value) {
    dateInput.value = new Date().toISOString().slice(0, 10);
  }

  pickerState.search = '';
  pickerState.categoryId = 0;
  pickerState.page = 1;
  pickerState.selected = [];

  const searchEl = document.getElementById('pickerSearchInput');
  if (searchEl) searchEl.value = '';
  const catEl = document.getElementById('pickerCategorySelect');
  if (catEl) catEl.value = '0';

  renderPickerSelectedItems();
  syncPickerClearButton();
  modal.classList.remove('hidden');

  await Promise.all([
    loadAdminPickerCategories(),
    fetchAdminPickerProducts(1)
  ]);
};

async function loadAdminPickerCategories() {
  if (pickerState.categoriesLoaded) return;
  const sel = document.getElementById('pickerCategorySelect');
  if (!sel) return;

  try {
    const res = await fetch('../api/admin/categories.php?limit=100&status=active', { credentials: 'same-origin' });
    const json = await res.json();
    const cats = json.data?.items || json.data || [];
    if (Array.isArray(cats) && cats.length > 0) {
      sel.innerHTML = '<option value="0">Tất cả danh mục</option>' +
        cats.map(c => `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`).join('');
      pickerState.categoriesLoaded = true;
    }
  } catch (e) {
    console.warn('[Picker Categories]', e);
  }
}

function onAdminPickerSearchInput() {
  const val = (document.getElementById('pickerSearchInput')?.value || '').trim();
  pickerState.search = val;
  syncPickerClearButton();

  if (pickerState.debounceTimer) {
    clearTimeout(pickerState.debounceTimer);
  }
  pickerState.debounceTimer = setTimeout(() => {
    fetchAdminPickerProducts(1);
  }, 300);
}

function onAdminPickerCategoryChange() {
  pickerState.categoryId = Number(document.getElementById('pickerCategorySelect')?.value || 0);
  syncPickerClearButton();
  fetchAdminPickerProducts(1);
}

function resetAdminProductPickerFilters() {
  pickerState.search = '';
  pickerState.categoryId = 0;
  const searchEl = document.getElementById('pickerSearchInput');
  if (searchEl) searchEl.value = '';
  const catEl = document.getElementById('pickerCategorySelect');
  if (catEl) catEl.value = '0';
  syncPickerClearButton();
  fetchAdminPickerProducts(1);
}

function syncPickerClearButton() {
  const btn = document.getElementById('pickerClearFilterBtn');
  if (!btn) return;
  if (pickerState.search !== '' || pickerState.categoryId > 0) {
    btn.classList.remove('hidden');
  } else {
    btn.classList.add('hidden');
  }
}

async function fetchAdminPickerProducts(page = 1) {
  pickerState.page = Math.max(1, page);
  const listEl = document.getElementById('pickerProductResults');
  const pagEl = document.getElementById('pickerPaginationBar');
  if (!listEl) return;

  if (pickerState.abortController) {
    pickerState.abortController.abort();
  }
  pickerState.abortController = new AbortController();

  listEl.innerHTML = `
    <div class="py-10 text-center text-stone-400">
      <i class="ph ph-spinner animate-spin text-2xl text-rose-600"></i>
      <p class="mt-1.5 text-xs">Đang tìm kiếm sản phẩm...</p>
    </div>
  `;

  try {
    const params = new URLSearchParams({
      status: 'active',
      limit: String(pickerState.limit),
      page: String(pickerState.page)
    });
    if (pickerState.search !== '') params.set('search', pickerState.search);
    if (pickerState.categoryId > 0) params.set('category_id', String(pickerState.categoryId));

    const res = await fetch(`../api/admin/products.php?${params.toString()}`, {
      credentials: 'same-origin',
      signal: pickerState.abortController.signal
    });
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Lỗi tải danh sách sản phẩm.');
    }

    const items = json.data?.items || json.data || [];
    const pag = json.pagination || { page: pickerState.page, total_pages: 1, total: items.length };
    pickerState.items = items;

    renderPickerProductList(items);
    renderPickerPagination(pag, pagEl);
  } catch (err) {
    if (err.name === 'AbortError') return;
    listEl.innerHTML = `
      <div class="py-8 text-center text-rose-600 text-xs">
        <i class="ph ph-warning-circle text-2xl block mb-1"></i>
        <span>${escapeHtml(err.message || 'Không thể tải danh sách sản phẩm.')}</span>
      </div>
    `;
  }
}

function renderPickerProductList(items) {
  const listEl = document.getElementById('pickerProductResults');
  if (!listEl) return;

  if (!items || items.length === 0) {
    listEl.innerHTML = `
      <div class="py-10 text-center text-stone-400 text-xs">
        <i class="ph ph-flower-lotus text-3xl block mb-1 text-stone-300"></i>
        <span>Không tìm thấy sản phẩm phù hợp với từ khóa/danh mục đã chọn.</span>
      </div>
    `;
    return;
  }

  listEl.innerHTML = items.map((p) => {
    const thumb = p.thumbnail_small || p.thumbnail || '';
    const thumbSrc = thumb ? (thumb.startsWith('http') ? thumb : `../${thumb}`) : '';
    const activeVariants = Array.isArray(p.variants) ? p.variants.filter(v => (v.status || 'active') === 'active') : [];
    const hasVars = activeVariants.length > 0;

    const basePrice = Number(p.price || 0);
    const salePrice = (p.sale_price !== null && p.sale_price !== undefined && Number(p.sale_price) > 0 && Number(p.sale_price) < basePrice)
      ? Number(p.sale_price)
      : null;
    const effPrice = salePrice !== null ? salePrice : basePrice;

    const availStock = hasVars
      ? activeVariants.reduce((sum, v) => sum + Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0)), 0)
      : Math.max(0, Number(p.stock_quantity || 0) - Number(p.reserved_quantity || 0));
    const isOut = availStock <= 0 || p.stock_status === 'out_of_stock';

    const varSelectHtml = hasVars ? `
      <select id="picker-var-${p.id}" onchange="onPickerVariantChange(${p.id})"
        class="mt-1.5 w-full bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 text-[11px] font-medium focus:outline-none">
        ${activeVariants.map(v => {
          const vAvail = Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0));
          return `<option value="${Number(v.id)}" data-price="${Number(v.price)}" data-stock="${vAvail}" data-sku="${escapeHtml(v.sku || p.sku || '')}" ${vAvail <= 0 ? 'disabled' : ''}>
            ${escapeHtml(v.variant_name)} — ${formatMoney(v.price)} (Kho: ${vAvail})
          </option>`;
        }).join('')}
      </select>
    ` : '';

    return `
      <div class="flex items-start gap-3 p-2.5 bg-white rounded-xl border border-stone-200/80 hover:border-rose-300 transition">
        <img src="${escapeHtml(thumbSrc)}" alt="${escapeHtml(p.name)}"
          onerror="this.style.display='none'"
          class="w-14 h-14 rounded-lg object-cover bg-stone-100 shrink-0 border border-stone-100" />
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2">
            <div class="font-bold text-stone-900 text-xs leading-snug line-clamp-1">${escapeHtml(p.name)}</div>
            <span id="picker-stock-${p.id}" class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full ${isOut ? 'bg-stone-100 text-stone-500' : 'bg-emerald-50 text-emerald-700'}">
              ${isOut ? 'Hết hàng' : `Còn ${availStock}`}
            </span>
          </div>
          <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px]">
            ${p.sku ? `<span class="font-mono text-stone-400">SKU: ${escapeHtml(p.sku)}</span>` : ''}
            <span id="picker-price-${p.id}" class="font-bold text-rose-700">${formatMoney(effPrice)}</span>
            ${salePrice !== null ? `<span class="line-through text-stone-400 text-[10px]">${formatMoney(basePrice)}</span>` : ''}
          </div>
          ${varSelectHtml}
        </div>
        <button type="button" onclick="addAdminPickerProduct(${Number(p.id)})" ${isOut ? 'disabled' : ''}
          class="shrink-0 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:bg-stone-200 disabled:text-stone-400 text-white text-[11px] font-bold transition">
          + Thêm
        </button>
      </div>
    `;
  }).join('');
}

function onPickerVariantChange(productId) {
  const sel = document.getElementById(`picker-var-${productId}`);
  const opt = sel?.options[sel.selectedIndex];
  if (!opt) return;
  const priceEl = document.getElementById(`picker-price-${productId}`);
  const stockEl = document.getElementById(`picker-stock-${productId}`);
  if (priceEl) priceEl.textContent = formatMoney(Number(opt.getAttribute('data-price') || 0));
  const st = Number(opt.getAttribute('data-stock') || 0);
  if (stockEl) stockEl.textContent = st > 0 ? `Còn ${st}` : 'Hết hàng';
}

function renderPickerPagination(pag, el) {
  if (!el) return;
  const page = Number(pag.page || 1);
  const totalPages = Number(pag.total_pages || 1);
  const total = Number(pag.total || 0);
  el.innerHTML = `
    <span>${total} sản phẩm • Trang ${page}/${totalPages}</span>
    <div class="flex items-center gap-1.5">
      <button type="button" ${page <= 1 ? 'disabled' : ''} onclick="fetchAdminPickerProducts(${page - 1})"
        class="px-2.5 py-1 rounded-lg border border-stone-200 bg-white disabled:opacity-40 font-semibold">Trước</button>
      <button type="button" ${page >= totalPages ? 'disabled' : ''} onclick="fetchAdminPickerProducts(${page + 1})"
        class="px-2.5 py-1 rounded-lg border border-stone-200 bg-white disabled:opacity-40 font-semibold">Sau</button>
    </div>
  `;
}

function addAdminPickerProduct(productId) {
  const prod = pickerState.items.find(p => Number(p.id) === Number(productId));
  if (!prod) return;

  const activeVariants = Array.isArray(prod.variants) ? prod.variants.filter(v => (v.status || 'active') === 'active') : [];
  let variantId = null;
  let variantName = '';
  let sku = prod.sku || '';
  let unitPrice = (prod.sale_price !== null && Number(prod.sale_price) > 0 && Number(prod.sale_price) < Number(prod.price))
    ? Number(prod.sale_price)
    : Number(prod.price);
  let maxStock = Math.max(0, Number(prod.stock_quantity || 0) - Number(prod.reserved_quantity || 0));

  if (activeVariants.length > 0) {
    const varSel = document.getElementById(`picker-var-${productId}`);
    const chosenId = Number(varSel?.value || activeVariants[0].id);
    const chosenVar = activeVariants.find(v => Number(v.id) === chosenId) || activeVariants[0];
    variantId = Number(chosenVar.id);
    variantName = chosenVar.variant_name || '';
    sku = chosenVar.sku || sku;
    unitPrice = Number(chosenVar.price || unitPrice);
    maxStock = Math.max(0, Number(chosenVar.stock_quantity || 0) - Number(chosenVar.reserved_quantity || 0));
  }

  if (maxStock <= 0) {
    showAdminToast('Sản phẩm/biến thể này hiện đã hết hàng.', 'warning');
    return;
  }

  const key = `${productId}:${variantId || 0}`;
  const existing = pickerState.selected.find(s => s.key === key);
  if (existing) {
    if (existing.quantity >= maxStock) {
      showAdminToast(`Tồn kho tối đa chỉ còn ${maxStock} sản phẩm.`, 'warning');
      return;
    }
    existing.quantity += 1;
  } else {
    pickerState.selected.push({
      key,
      product_id: Number(productId),
      variant_id: variantId,
      name: prod.name,
      variant_name: variantName,
      sku,
      unit_price: unitPrice,
      max_stock: maxStock,
      quantity: 1
    });
  }

  renderPickerSelectedItems();
}

function updatePickerSelectedQty(idx, rawVal) {
  const item = pickerState.selected[idx];
  if (!item) return;
  let next = parseInt(String(rawVal || '1'), 10);
  if (isNaN(next) || next < 1) next = 1;
  if (next > item.max_stock) {
    next = item.max_stock;
    showAdminToast(`Số lượng vượt quá tồn kho (tối đa ${item.max_stock}).`, 'warning');
  }
  item.quantity = next;
  renderPickerSelectedItems();
}

function removePickerSelectedItem(idx) {
  pickerState.selected.splice(idx, 1);
  renderPickerSelectedItems();
}

function renderPickerSelectedItems() {
  const box = document.getElementById('pickerSelectedList');
  const countBadge = document.getElementById('pickerSelectedCount');
  const subEl = document.getElementById('pickerSubtotalVal');
  const shipEl = document.getElementById('pickerShippingVal');
  const totEl = document.getElementById('pickerTotalVal');

  if (!box) return;

  const totalQty = pickerState.selected.reduce((s, it) => s + it.quantity, 0);
  if (countBadge) countBadge.textContent = `${totalQty} món`;

  if (pickerState.selected.length === 0) {
    box.innerHTML = '<div class="text-center py-4 text-stone-400 italic">Chưa chọn sản phẩm nào. Hãy bấm "+ Thêm" ở cột bên trái.</div>';
    if (subEl) subEl.textContent = '0₫';
    if (shipEl) shipEl.textContent = '0₫';
    if (totEl) totEl.textContent = '0₫';
    return;
  }

  let subtotal = 0;
  box.innerHTML = pickerState.selected.map((it, idx) => {
    const lineTotal = it.unit_price * it.quantity;
    subtotal += lineTotal;
    return `
      <div class="p-2.5 bg-white rounded-xl border border-stone-200 flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
          <div class="font-bold text-stone-900 truncate">${escapeHtml(it.name)}</div>
          <div class="text-[10px] text-stone-500">
            ${it.variant_name ? `${escapeHtml(it.variant_name)} • ` : ''}${formatMoney(it.unit_price)} × ${it.quantity} = <strong class="text-rose-700">${formatMoney(lineTotal)}</strong>
          </div>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" onclick="updatePickerSelectedQty(${idx}, ${it.quantity - 1})" class="w-6 h-6 rounded-lg bg-stone-100 hover:bg-stone-200 font-bold">-</button>
          <input type="number" min="1" max="${it.max_stock}" value="${it.quantity}"
            onchange="updatePickerSelectedQty(${idx}, this.value)"
            class="w-11 text-center py-0.5 rounded-lg border border-stone-300 font-bold text-xs" />
          <button type="button" onclick="updatePickerSelectedQty(${idx}, ${it.quantity + 1})" class="w-6 h-6 rounded-lg bg-stone-100 hover:bg-stone-200 font-bold">+</button>
          <button type="button" onclick="removePickerSelectedItem(${idx})" class="p-1 text-rose-600 hover:bg-rose-50 rounded-lg ml-0.5" title="Xóa">
            <i class="ph ph-trash"></i>
          </button>
        </div>
      </div>
    `;
  }).join('');

  const shipping = subtotal >= 500000 ? 0 : 30000;
  if (subEl) subEl.textContent = formatMoney(subtotal);
  if (shipEl) shipEl.textContent = formatMoney(shipping);
  if (totEl) totEl.textContent = formatMoney(subtotal + shipping);
}

window.handleCreateOrderSubmit = async function (e) {
  e.preventDefault();
  if (pickerState.isSubmitting) return;
  if (pickerState.selected.length === 0) {
    showAdminToast('Vui lòng chọn ít nhất 1 sản phẩm trước khi tạo đơn hàng.', 'warning');
    return;
  }

  const submitBtn = document.getElementById('createOrderSubmitBtn');
  pickerState.isSubmitting = true;
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'Đang tạo đơn...';
  }

  const payload = {
    action: 'create',
    items: pickerState.selected.map(it => ({
      product_id: it.product_id,
      variant_id: it.variant_id,
      quantity: it.quantity
    })),
    receiver_name: document.getElementById('createOrderReceiverName').value.trim(),
    receiver_phone: document.getElementById('createOrderReceiverPhone').value.trim(),
    receiver_address: document.getElementById('createOrderAddress').value.trim(),
    delivery_date: document.getElementById('createOrderDate').value,
    delivery_time_slot: document.getElementById('createOrderSlot').value,
    payment_method: document.getElementById('createOrderPayment').value,
    ribbon_message: document.getElementById('createOrderRibbon').value.trim(),
    notes: document.getElementById('createOrderNotes').value.trim()
  };

  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (res.ok && json.success) {
      showAdminToast(json.message || 'Đã tạo đơn hàng mới thành công!', 'success');
      closeCreateOrderModal();
      loadAdminOrders();
    } else {
      showAdminToast(json.message || 'Không thể tạo đơn hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  } finally {
    pickerState.isSubmitting = false;
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Tạo Đơn Hàng';
    }
  }
};
