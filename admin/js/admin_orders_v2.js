/**
 * Bloomora Admin - Order Management v2 (PHẦN B, C, D, E, F)
 * - Bảng đơn hàng gọn: Mã đơn | Khách hàng | Ngày đặt | Tổng tiền | Thanh toán | Trạng thái đơn | Thao tác (Xem/Sửa)
 * - Cập nhật trạng thái đơn & thanh toán trực tiếp tại dòng (có loading, rollback khi lỗi, xác nhận hủy/hoàn tiền)
 * - Form Edit đầy đủ (Khách, Địa chỉ, Sản phẩm/SL, Phí ship, Giảm giá, PTTT, Ghi chú)
 */

const ORDER_TRANSITIONS_UI = {
  pending_payment: ['confirmed', 'received', 'preparing', 'cancelled'],
  received:        ['confirmed', 'preparing', 'cancelled'],
  confirmed:       ['preparing', 'photo_ready', 'delivering', 'cancelled'],
  preparing:       ['photo_ready', 'delivering', 'cancelled'],
  photo_ready:     ['delivering', 'completed', 'cancelled'],
  delivering:      ['completed', 'cancelled'],
  completed:       [],
  cancelled:       []
};

const ORDER_OPTION_LABELS = {
  pending_payment: 'Chờ xử lý (PENDING)',
  received:        'Tiếp nhận (PENDING)',
  confirmed:       'Đã xác nhận (CONFIRMED)',
  preparing:       'Đang cắm hoa (PROCESSING)',
  photo_ready:     'Đã chụp QC (PROCESSING)',
  delivering:      'Đang giao hàng (SHIPPING)',
  completed:       'Hoàn tất (COMPLETED)',
  cancelled:       'Đã hủy (CANCELLED)'
};

const PAYMENT_OPTION_LABELS = {
  unpaid:             'Chưa thanh toán (UNPAID)',
  pending:            'Chờ thanh toán (PENDING)',
  processing:         'Đang xác minh (PENDING)',
  paid:               'Đã thanh toán (PAID)',
  failed:             'Thất bại (FAILED)',
  expired:            'Hết hạn (FAILED)',
  cancelled:          'Đã hủy GD (FAILED)',
  partially_refunded: 'Hoàn 1 phần (PARTIAL)',
  refunded:           'Đã hoàn tiền (REFUNDED)'
};

let editOrderCatalogCache = null;
let editOrderCurrentData = null;
let editOrderItemsState = [];

// Override renderOrdersTable để bảng chính chỉ hiển thị 7 cột gọn nhẹ chuẩn nghiệp vụ
window.renderOrdersTable = function (orders) {
  const tbody = document.getElementById('ordersTableBody');
  if (!tbody) return;

  if (!orders || orders.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-12 text-stone-400">Không có đơn hàng nào phù hợp với bộ lọc hiện tại.</td></tr>';
    return;
  }

  tbody.innerHTML = orders.map((o) => {
    const rawAllowedNext = ORDER_TRANSITIONS_UI[o.order_status] || [];
    const allowedNext = rawAllowedNext.filter((stKey) => {
      if (o.payment_status === 'refunded' && stKey !== 'cancelled') return false;
      if (stKey === 'completed') {
        if (o.payment_status === 'refunded' || o.payment_status === 'partially_refunded') return false;
        if (o.payment_method !== 'cod' && o.payment_status !== 'paid') return false;
      }
      return true;
    });
    const isTerminalOrder = ['completed', 'cancelled'].includes(o.order_status);

    const orderOptionsHtml = Object.keys(ORDER_OPTION_LABELS).map((stKey) => {
      const isCurrent = o.order_status === stKey;
      const isAllowed = isCurrent || allowedNext.includes(stKey);
      if (!isAllowed) return '';
      return `<option value="${stKey}" ${isCurrent ? 'selected' : ''}>${ORDER_OPTION_LABELS[stKey]}</option>`;
    }).join('');

    const allowedPayChoices = buildAllowedPaymentChoices(o);
    const payOptionsHtml = allowedPayChoices.map((pKey) => {
      const isCurrent = o.payment_status === pKey;
      return `<option value="${pKey}" ${isCurrent ? 'selected' : ''}>${PAYMENT_OPTION_LABELS[pKey] || pKey}</option>`;
    }).join('');

    const paySelectDisabled = allowedPayChoices.length <= 1;
    const payLockTitle = o.order_status === 'completed'
      ? 'Đơn hàng đã Hoàn tất — khóa đổi trạng thái thanh toán trực tiếp. Nếu cần hoàn tiền sau hoàn tất, Admin thực hiện tại mục Thanh toán.'
      : (o.payment_status === 'refunded' ? 'Đơn hàng đã hoàn tiền toàn bộ.' : '');
    const methodLabel = (PAYMENT_METHOD_MAP[o.payment_method]?.text || o.payment_method || '').toUpperCase();

    return `
      <tr class="hover:bg-stone-50/80 transition" id="order-row-${o.id}">
        <td class="py-3.5 px-4 font-mono font-bold text-rose-700 whitespace-nowrap">
          #${escapeHtml(o.order_code)}
        </td>
        <td class="py-3.5 px-4 min-w-[160px]">
          <div class="font-bold text-stone-900">${escapeHtml(o.receiver_name)}</div>
          <div class="text-[11px] text-stone-500 font-mono">${escapeHtml(o.receiver_phone)}</div>
        </td>
        <td class="py-3.5 px-4 whitespace-nowrap text-stone-600 font-mono text-[11px]">
          ${escapeHtml(o.created_at || o.delivery_date || '')}
        </td>
        <td class="py-3.5 px-4 whitespace-nowrap">
          <div class="font-bold text-stone-900">${formatMoney(o.total_amount)}</div>
          <span class="text-[10px] text-stone-400 font-semibold">${escapeHtml(methodLabel)}</span>
        </td>
        <td class="py-3.5 px-4 whitespace-nowrap">
          <div class="flex items-center gap-1.5">
            <select
              data-prev-val="${escapeHtml(o.payment_status)}"
              ${paySelectDisabled ? 'disabled' : ''}
              ${payLockTitle ? `title="${escapeHtml(payLockTitle)}"` : ''}
              onchange="handleInlinePaymentStatusChange(${Number(o.id)}, this)"
              class="text-[11px] font-semibold rounded-xl px-2.5 py-1.5 border ${getPaySelectClass(o.payment_status)} focus:outline-none focus:ring-1 focus:ring-rose-500 disabled:opacity-60 disabled:cursor-not-allowed">
              ${payOptionsHtml}
            </select>
            <i id="pay-spin-${o.id}" class="ph ph-spinner animate-spin text-rose-600 hidden"></i>
          </div>
        </td>
        <td class="py-3.5 px-4 whitespace-nowrap">
          <div class="flex items-center gap-1.5">
            <select
              data-prev-val="${escapeHtml(o.order_status)}"
              ${isTerminalOrder ? 'disabled' : ''}
              onchange="handleInlineOrderStatusChange(${Number(o.id)}, this)"
              class="text-[11px] font-semibold rounded-xl px-2.5 py-1.5 border ${getOrderSelectClass(o.order_status)} focus:outline-none focus:ring-1 focus:ring-rose-500 disabled:opacity-70">
              ${orderOptionsHtml}
            </select>
            <i id="ord-spin-${o.id}" class="ph ph-spinner animate-spin text-rose-600 hidden"></i>
          </div>
        </td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
          <button type="button" onclick="openOrderDetailModal(${Number(o.id)})"
            class="px-2.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-lg text-xs font-semibold transition">
            Xem
          </button>
          <button type="button" onclick="openEditOrderInfoModal(${Number(o.id)})"
            class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition">
            Sửa
          </button>
        </td>
      </tr>
    `;
  }).join('');
};

function buildAllowedPaymentChoices(o) {
  const cur = o.payment_status;
  // Đơn đã Hoàn tất: khóa toàn bộ thay đổi trạng thái thanh toán trực tiếp trên bảng đơn hàng
  if (o.order_status === 'completed') return [cur];
  if (cur === 'refunded') return ['refunded'];
  // Đơn đã Hủy: chỉ cho phép hoàn tiền nếu đã thu tiền trước đó
  if (o.order_status === 'cancelled') {
    if (cur === 'paid') return ['paid', 'partially_refunded', 'refunded'];
    if (cur === 'partially_refunded') return ['partially_refunded', 'refunded'];
    return [cur];
  }
  if (cur === 'paid') return ['paid', 'partially_refunded', 'refunded'];
  if (cur === 'partially_refunded') return ['partially_refunded', 'refunded'];
  if (o.payment_method === 'cod') return Array.from(new Set([cur, 'unpaid', 'paid', 'failed']));
  return Array.from(new Set([cur, 'pending', 'processing', 'paid', 'failed', 'expired']));
}

function getOrderSelectClass(st) {
  if (st === 'completed') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (st === 'cancelled') return 'bg-rose-50 text-rose-800 border-rose-200';
  if (st === 'delivering') return 'bg-purple-50 text-purple-800 border-purple-200';
  if (st === 'confirmed') return 'bg-sky-50 text-sky-800 border-sky-200';
  return 'bg-amber-50 text-amber-800 border-amber-200';
}

function getPaySelectClass(ps) {
  if (ps === 'paid') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (ps === 'refunded' || ps === 'partially_refunded') return 'bg-purple-50 text-purple-800 border-purple-200';
  if (ps === 'failed' || ps === 'expired' || ps === 'cancelled') return 'bg-rose-50 text-rose-800 border-rose-200';
  return 'bg-stone-50 text-stone-700 border-stone-200';
}

// Cập nhật trạng thái đơn trực tiếp trên từng dòng (PHẦN D)
async function handleInlineOrderStatusChange(orderId, selectEl) {
  const prevVal = selectEl.getAttribute('data-prev-val');
  const nextVal = selectEl.value;
  const order = (currentOrders || []).find(x => Number(x.id) === Number(orderId));
  const spin = document.getElementById(`ord-spin-${orderId}`);

  if (nextVal === 'cancelled') {
    const isPaid = order && order.payment_status === 'paid';
    const msg = isPaid
      ? `Đơn #${order.order_code} ĐÃ THANH TOÁN. Bạn có chắc chắn muốn HỦY đơn này không? (Kho sẽ hoàn 1 lần và đơn cần hoàn tiền riêng)`
      : `Bạn có chắc chắn muốn HỦY đơn hàng #${order ? order.order_code : orderId} và hoàn kho không?`;
    if (!confirm(msg)) {
      selectEl.value = prevVal;
      return;
    }
  }

  selectEl.disabled = true;
  if (spin) spin.classList.remove('hidden');

  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        action: 'update_order_status',
        orderId,
        status: nextVal,
        confirm_cancel_paid: (nextVal === 'cancelled' && order && order.payment_status === 'paid') ? 1 : 0,
        note: `Cập nhật trực tiếp trên bảng đơn hàng (${prevVal} -> ${nextVal})`
      })
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Không thể cập nhật trạng thái đơn hàng.');
    }

    showAdminToast(json.message || 'Đã cập nhật trạng thái đơn.');
    await loadAdminOrders();
  } catch (err) {
    selectEl.value = prevVal;
    selectEl.disabled = false;
    if (spin) spin.classList.add('hidden');
    showAdminToast(err.message || 'Lỗi cập nhật trạng thái đơn hàng', 'error');
  }
}

// Cập nhật trạng thái thanh toán trực tiếp trên từng dòng (PHẦN D + Quy tắc chống đánh dấu PAID giả)
async function handleInlinePaymentStatusChange(orderId, selectEl) {
  const prevVal = selectEl.getAttribute('data-prev-val');
  const nextVal = selectEl.value;
  const order = (currentOrders || []).find(x => Number(x.id) === Number(orderId));
  const spin = document.getElementById(`pay-spin-${orderId}`);

  if (order && order.order_status === 'completed') {
    selectEl.value = prevVal;
    showAdminToast('Đơn hàng đã Hoàn tất không thể đổi trạng thái thanh toán trực tiếp. Admin vui lòng dùng quy trình Hoàn tiền tại mục Thanh toán.', 'warning');
    return;
  }

  let transactionRef = '';
  let reason = '';

  if (nextVal === 'refunded' || nextVal === 'partially_refunded') {
    if (!confirm(`Xác nhận chuyển trạng thái thanh toán đơn #${order ? order.order_code : orderId} sang "${PAYMENT_OPTION_LABELS[nextVal]}"?`)) {
      selectEl.value = prevVal;
      return;
    }
    reason = prompt('Nhập lý do hoàn tiền / đối soát:', 'Hoàn tiền theo yêu cầu khách hàng') || '';
    if (!reason.trim()) {
      selectEl.value = prevVal;
      return;
    }
  } else if (nextVal === 'paid' && order && order.payment_method !== 'cod') {
    transactionRef = prompt('Đơn thanh toán online yêu cầu bằng chứng giao dịch.\nNhập mã giao dịch ngân hàng / SePay (>= 6 ký tự):', '') || '';
    if (transactionRef.trim().length < 6) {
      showAdminToast('Cần nhập mã giao dịch hợp lệ tối thiểu 6 ký tự để xác nhận thanh toán online.', 'warning');
      selectEl.value = prevVal;
      return;
    }
    reason = prompt('Nhập ghi chú đối soát:', 'Đã kiểm tra sao kê ngân hàng trùng khớp số tiền') || '';
    if (reason.trim().length < 5) {
      selectEl.value = prevVal;
      return;
    }
  }

  selectEl.disabled = true;
  if (spin) spin.classList.remove('hidden');

  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        action: 'update_payment_status',
        orderId,
        payment_status: nextVal,
        transaction_ref: transactionRef.trim(),
        reason: reason.trim(),
        confirm_refund: (nextVal === 'refunded' || nextVal === 'partially_refunded') ? 1 : 0
      })
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Không thể cập nhật trạng thái thanh toán.');
    }

    showAdminToast(json.message || 'Đã cập nhật thanh toán.');
    await loadAdminOrders();
  } catch (err) {
    selectEl.value = prevVal;
    selectEl.disabled = false;
    if (spin) spin.classList.add('hidden');
    showAdminToast(err.message || 'Lỗi cập nhật thanh toán', 'error');
  }
}

// Form Edit đơn hàng đầy đủ (PHẦN E)
async function loadCatalogForOrderEdit() {
  if (editOrderCatalogCache) return editOrderCatalogCache;
  try {
    const res = await fetch('../api/admin/products.php?limit=200', { credentials: 'same-origin' });
    const json = await res.json();
    if (json.success && Array.isArray(json.data)) {
      editOrderCatalogCache = json.data;
      return editOrderCatalogCache;
    }
  } catch (e) {
  }
  return [];
}

window.openEditOrderInfoModal = async function (orderId) {
  const modal = document.getElementById('editOrderInfoModal');
  if (!modal) return;
  modal.classList.remove('hidden');

  try {
    const [ordRes, catalog] = await Promise.all([
      fetch(`../api/admin/orders.php?id=${encodeURIComponent(orderId)}`, { credentials: 'same-origin' }),
      loadCatalogForOrderEdit()
    ]);
    const ordJson = await ordRes.json();
    if (!ordJson.success || !ordJson.data) {
      showAdminToast(ordJson.message || 'Không tải được dữ liệu đơn hàng', 'error');
      closeEditOrderInfoModal();
      return;
    }

    const o = ordJson.data;
    editOrderCurrentData = o;
    editOrderItemsState = (o.items || []).map(it => ({
      product_id: Number(it.product_id),
      variant_id: it.variant_id ? Number(it.variant_id) : null,
      product_name: it.product_name,
      variant_name: it.variant_name || '',
      unit_price: Number(it.unit_price),
      quantity: Number(it.quantity)
    }));

    const isLocked = ['completed', 'cancelled'].includes(o.order_status) || ['refunded', 'partially_refunded'].includes(o.payment_status);

    document.getElementById('editOrderInfoTitle').textContent = `Chỉnh Sửa Đơn Hàng #${o.order_code}`;
    document.getElementById('editOrdIdInput').value = o.id;
    document.getElementById('editOrdSenderName').value = o.sender_name || '';
    document.getElementById('editOrdSenderPhone').value = o.sender_phone || '';
    document.getElementById('editOrdReceiverName').value = o.receiver_name || '';
    document.getElementById('editOrdReceiverPhone').value = o.receiver_phone || '';
    document.getElementById('editOrdAddress').value = o.receiver_address || '';
    document.getElementById('editOrdCity').value = o.city || 'Đắk Lắk';
    document.getElementById('editOrdDate').value = o.delivery_date || '';
    document.getElementById('editOrdSlot').value = o.delivery_time_slot || '';
    document.getElementById('editOrdShippingFee').value = Number(o.shipping_fee || 0);
    document.getElementById('editOrdDiscountAmount').value = Number(o.discount_amount || 0);
    document.getElementById('editOrdPaymentMethod').value = o.payment_method || 'cod';
    document.getElementById('editOrdPaymentMethod').disabled = (o.payment_status === 'paid' || isLocked);
    document.getElementById('editOrdRibbon').value = o.ribbon_message || '';
    document.getElementById('editOrdCard').value = o.card_message || '';
    document.getElementById('editOrdNotes').value = o.notes || '';

    const lockBanner = document.getElementById('editOrdLockBanner');
    if (lockBanner) {
      if (isLocked) {
        lockBanner.classList.remove('hidden');
        lockBanner.textContent = 'Đơn hàng đã hoàn tất / đã hủy / đã hoàn tiền: chỉ cho phép cập nhật ghi chú nội bộ, khóa sửa sản phẩm & số tiền.';
      } else if (o.payment_status === 'paid') {
        lockBanner.classList.remove('hidden');
        lockBanner.textContent = 'Lưu ý: Đơn hàng ĐÃ THANH TOÁN. Nếu thay đổi giá trị đơn hàng, hệ thống sẽ giữ nguyên giao dịch SePay gốc và gắn cờ đối soát chênh lệch.';
      } else {
        lockBanner.classList.add('hidden');
      }
    }

    const addSelect = document.getElementById('editOrdAddProductSelect');
    if (addSelect) {
      addSelect.innerHTML = '<option value="">-- Chọn mẫu hoa để thêm vào đơn --</option>' +
        catalog.map(p => `<option value="${Number(p.id)}">${escapeHtml(p.name)} (${formatMoney(p.sale_price && Number(p.sale_price) > 0 && Number(p.sale_price) < Number(p.price) ? p.sale_price : p.price)} • Kho: ${Number(p.stock_quantity)})</option>`).join('');
      addSelect.disabled = isLocked;
    }
    const addBtn = document.getElementById('editOrdAddProductBtn');
    if (addBtn) addBtn.disabled = isLocked;

    renderEditOrderItems(isLocked);
    recalcEditOrderPreview();
  } catch (err) {
    showAdminToast('Lỗi tải thông tin chỉnh sửa đơn hàng', 'error');
    closeEditOrderInfoModal();
  }
};

function renderEditOrderItems(isLocked = false) {
  const box = document.getElementById('editOrderItemsList');
  if (!box) return;

  box.innerHTML = editOrderItemsState.map((it, idx) => `
    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-stone-50 border border-stone-200/80">
      <div class="flex-1 min-w-0">
        <div class="font-semibold text-stone-900 truncate">${escapeHtml(it.product_name)}</div>
        <div class="text-[11px] text-stone-500">
          ${it.variant_name ? `Biến thể: ${escapeHtml(it.variant_name)} • ` : ''}Đơn giá HT: <strong class="text-rose-700">${formatMoney(it.unit_price)}</strong>
        </div>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <input type="number" min="1" value="${it.quantity}" ${isLocked ? 'disabled' : ''}
          onchange="updateEditOrderItemQty(${idx}, this.value)"
          class="w-16 text-center py-1 px-2 rounded-lg border border-stone-300 bg-white font-bold text-xs" />
        ${!isLocked && editOrderItemsState.length > 1 ? `
          <button type="button" onclick="removeEditOrderItem(${idx})" class="p-1.5 text-rose-600 hover:bg-rose-100 rounded-lg" title="Xóa sản phẩm">
            <i class="ph ph-trash"></i>
          </button>
        ` : ''}
      </div>
    </div>
  `).join('');
}

function updateEditOrderItemQty(idx, val) {
  const q = Math.max(1, parseInt(val || '1', 10) || 1);
  if (editOrderItemsState[idx]) {
    editOrderItemsState[idx].quantity = q;
    recalcEditOrderPreview();
  }
}

function removeEditOrderItem(idx) {
  if (editOrderItemsState.length <= 1) return;
  editOrderItemsState.splice(idx, 1);
  renderEditOrderItems(false);
  recalcEditOrderPreview();
}

function addProductToEditOrder() {
  const sel = document.getElementById('editOrdAddProductSelect');
  const pid = Number(sel?.value || 0);
  if (!pid || !editOrderCatalogCache) return;
  const prod = editOrderCatalogCache.find(p => Number(p.id) === pid);
  if (!prod) return;

  const existing = editOrderItemsState.find(i => i.product_id === pid && !i.variant_id);
  if (existing) {
    existing.quantity += 1;
  } else {
    const unit = (prod.sale_price && Number(prod.sale_price) > 0 && Number(prod.sale_price) < Number(prod.price))
      ? Number(prod.sale_price)
      : Number(prod.price);
    editOrderItemsState.push({
      product_id: pid,
      variant_id: null,
      product_name: prod.name,
      variant_name: '',
      unit_price: unit,
      quantity: 1
    });
  }
  sel.value = '';
  renderEditOrderItems(false);
  recalcEditOrderPreview();
}

function recalcEditOrderPreview() {
  const sub = editOrderItemsState.reduce((acc, it) => acc + (Number(it.unit_price) * Number(it.quantity)), 0);
  const ship = Math.max(0, Number(document.getElementById('editOrdShippingFee')?.value || 0));
  const disc = Math.max(0, Number(document.getElementById('editOrdDiscountAmount')?.value || 0));
  const total = Math.max(0, sub + ship - Math.min(disc, sub + ship));

  const subEl = document.getElementById('editOrdSubtotalPreview');
  const totEl = document.getElementById('editOrdTotalPreview');
  if (subEl) subEl.textContent = formatMoney(sub);
  if (totEl) totEl.textContent = formatMoney(total);
}

window.handleEditOrderInfoSubmit = async function (event) {
  event.preventDefault();
  const orderId = Number(document.getElementById('editOrdIdInput').value || 0);
  if (!orderId) return;

  const payload = {
    action: 'edit_order_full',
    orderId,
    sender_name: document.getElementById('editOrdSenderName').value.trim(),
    sender_phone: document.getElementById('editOrdSenderPhone').value.trim(),
    receiver_name: document.getElementById('editOrdReceiverName').value.trim(),
    receiver_phone: document.getElementById('editOrdReceiverPhone').value.trim(),
    receiver_address: document.getElementById('editOrdAddress').value.trim(),
    city: document.getElementById('editOrdCity').value.trim(),
    delivery_date: document.getElementById('editOrdDate').value,
    delivery_time_slot: document.getElementById('editOrdSlot').value.trim(),
    shipping_fee: Number(document.getElementById('editOrdShippingFee').value || 0),
    discount_amount: Number(document.getElementById('editOrdDiscountAmount').value || 0),
    payment_method: document.getElementById('editOrdPaymentMethod').value,
    ribbon_message: document.getElementById('editOrdRibbon').value.trim(),
    card_message: document.getElementById('editOrdCard').value.trim(),
    notes: document.getElementById('editOrdNotes').value.trim(),
    items: editOrderItemsState.map(i => ({
      product_id: i.product_id,
      variant_id: i.variant_id,
      quantity: i.quantity
    }))
  };

  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
      showAdminToast(json.message || 'Không thể lưu chỉnh sửa đơn hàng', 'error');
      return;
    }

    showAdminToast(json.message, json.reconciliation_warning ? 'warning' : 'success');
    closeEditOrderInfoModal();
    await loadAdminOrders();
  } catch (err) {
    showAdminToast('Lỗi kết nối khi lưu chỉnh sửa đơn hàng', 'error');
  }
};

// Mở rộng openOrderDetailModal để hiển thị thêm bảng Lịch sử thay đổi chi tiết (order_change_logs)
const __origOpenOrderDetailModal = window.openOrderDetailModal;
window.openOrderDetailModal = async function (orderId) {
  await __origOpenOrderDetailModal(orderId);
  try {
    const res = await fetch(`../api/admin/orders.php?id=${encodeURIComponent(orderId)}`, { credentials: 'same-origin' });
    const json = await res.json();
    const content = document.getElementById('orderDetailContent');
    if (!json.success || !json.data || !content) return;

    const logs = json.data.change_logs || [];
    if (logs.length === 0) return;

    const logsHtml = `
      <div class="mt-4 pt-4 border-t border-stone-200">
        <h4 class="font-bold text-stone-800 text-xs mb-2 flex items-center gap-1.5">
          <i class="ph ph-clock-counter-clockwise text-rose-600 text-base"></i>
          <span>Lịch Sử Chỉnh Sửa &amp; Giá Trị Trước / Sau:</span>
        </h4>
        <div class="max-h-48 overflow-y-auto border border-stone-200 rounded-2xl">
          <table class="w-full text-[11px] text-left">
            <thead class="bg-stone-50 text-stone-400 uppercase border-b border-stone-200">
              <tr>
                <th class="py-2 px-3">Thời Gian</th>
                <th class="py-2 px-3">Người Sửa</th>
                <th class="py-2 px-3">Trường</th>
                <th class="py-2 px-3">Trước &rarr; Sau</th>
                <th class="py-2 px-3">Ghi Chú</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
              ${logs.map(l => `
                <tr>
                  <td class="py-1.5 px-3 font-mono text-stone-500 whitespace-nowrap">${escapeHtml(l.created_at || '')}</td>
                  <td class="py-1.5 px-3 font-semibold text-stone-800">${escapeHtml(l.changed_by_name || ('Admin #' + (l.changed_by || 'Hệ thống')))}</td>
                  <td class="py-1.5 px-3 font-mono text-rose-700">${escapeHtml(l.field_name)}</td>
                  <td class="py-1.5 px-3 text-stone-700">
                    <span class="line-through text-stone-400">${escapeHtml(l.old_value ?? '')}</span>
                    &rarr;
                    <strong class="text-emerald-700">${escapeHtml(l.new_value ?? '')}</strong>
                  </td>
                  <td class="py-1.5 px-3 text-stone-500">${escapeHtml(l.reason || '')}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;
    content.insertAdjacentHTML('beforeend', logsHtml);
  } catch (ignore) {
  }
};
