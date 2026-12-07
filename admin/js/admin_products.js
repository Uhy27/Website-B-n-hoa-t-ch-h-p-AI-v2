/**
 * Bloomora Admin - Module Sản phẩm, Biến thể, Combo & Thư viện Ảnh
 */

// ==========================================================================
// 5. PHÂN HỆ SẢN PHẨM (Loại SP động, Thuộc tính, Biến thể, Ảnh & Combo)
// ==========================================================================
async function loadCategoryDropdown() {
  try {
    const res = await fetch('../api/admin/categories.php?all=1');
    const json = await res.json();
    if (json.success) {
      currentCategories = json.data || [];
      const filterSel = document.getElementById('productCategoryFilter');
      const modalSel = document.getElementById('prodCategoryId');

      if (filterSel) {
        const prev = filterSel.value;
        filterSel.innerHTML = `<option value="0">Tất cả danh mục</option>` +
          currentCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
        if (prev) filterSel.value = prev;
      }

      if (modalSel) {
        modalSel.innerHTML = currentCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
      }
    }
  } catch (e) {}
}

async function loadProductTypeDropdowns() {
  try {
    const res = await fetch('../api/admin/product_types.php');
    const json = await res.json();
    if (json.success) {
      currentProductTypes = json.data || [];
      const filterSel = document.getElementById('productTypeFilter');
      const modalSel = document.getElementById('prodProductTypeId');

      if (filterSel) {
        const prev = filterSel.value;
        filterSel.innerHTML = `<option value="0">Tất cả loại SP</option>` +
          currentProductTypes.map(t => `<option value="${t.id}">${escapeHtml(t.name)} (${t.active_product_count || 0})</option>`).join('');
        if (prev) filterSel.value = prev;
      }

      if (modalSel) {
        modalSel.innerHTML = currentProductTypes.map(t => `<option value="${t.id}">${escapeHtml(t.name)}</option>`).join('');
      }
    }
  } catch (e) {}
}

async function loadAdminProducts() {
  const cid = document.getElementById('productCategoryFilter')?.value || '0';
  const ptid = document.getElementById('productTypeFilter')?.value || '0';
  const status = document.getElementById('productStatusFilter')?.value || '';
  const stockStatus = document.getElementById('productStockFilter')?.value || '';
  const sort = document.getElementById('productSortFilter')?.value || 'id_desc';
  const search = document.getElementById('productSearchInput')?.value || '';
  const tbody = document.getElementById('productsTableBody');

  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang tải sản phẩm...</td></tr>`;

  try {
    const q = new URLSearchParams({ category_id: cid, product_type_id: ptid, status, stock_status: stockStatus, sort, search, limit: 150 });
    const res = await fetch(`../api/admin/products.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentProducts = json.data.items || [];
      renderProductsTable(currentProducts);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối sản phẩm.</td></tr>`;
  }
}

function renderProductsTable(products) {
  const tbody = document.getElementById('productsTableBody');
  if (!tbody) return;

  if (products.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không tìm thấy sản phẩm nào.</td></tr>`;
    return;
  }

  tbody.innerHTML = products.map(p => {
    const margin = Number(p.profit_margin) || 0;
    const marginColor = margin >= 35 ? 'text-emerald-600' : (margin >= 20 ? 'text-amber-600' : 'text-rose-600');
    const avail = p.available_stock !== undefined ? Number(p.available_stock) : Number(p.stock_quantity);
    const isLowStock = avail <= 5;
    const typeName = p.product_type_name || 'Chưa phân loại';
    const varCount = Number(p.variant_count || (p.variants ? p.variants.length : 0));
    const imgCount = Number(p.image_count || (p.images ? p.images.length : 1));
    const comboCount = Number(p.combo_count || (p.combo_items ? p.combo_items.length : 0));

    let priceHtml = formatMoney(p.price);
    if (varCount > 0 && p.price_min !== undefined && p.price_max !== undefined && p.price_min !== p.price_max) {
      priceHtml = `${formatMoney(p.price_min)} – ${formatMoney(p.price_max)}`;
    }

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4">
          <div class="flex items-center space-x-3">
            <img src="${escapeHtml(p.thumbnail)}" onclick="openAdminLightbox('${escapeHtml(p.thumbnail)}')" alt="${escapeHtml(p.name)}" class="w-12 h-12 rounded-xl object-cover border border-stone-200 cursor-pointer shadow-sm" />
            <div>
              <h4 class="font-bold text-stone-900 text-xs">${escapeHtml(p.name)}</h4>
              <div class="flex flex-wrap items-center gap-1 mt-0.5">
                <span class="px-1.5 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 rounded text-[10px] font-semibold">${escapeHtml(typeName)}</span>
                ${varCount > 0 ? `<span class="px-1.5 py-0.5 bg-purple-50 text-purple-700 border border-purple-200 rounded text-[10px] font-semibold">${varCount} biến thể</span>` : ''}
                ${comboCount > 0 ? `<span class="px-1.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 rounded text-[10px] font-semibold">${comboCount} thành phần</span>` : ''}
                ${imgCount > 1 ? `<span class="px-1.5 py-0.5 bg-stone-100 text-stone-600 rounded text-[10px]">${imgCount} ảnh</span>` : ''}
              </div>
              ${p.short_description ? `<p class="text-[10px] text-stone-500 line-clamp-1 italic max-w-xs mt-0.5">${escapeHtml(p.short_description)}</p>` : ''}
            </div>
          </div>
        </td>
        <td class="py-3 px-4">
          <span class="font-mono font-semibold text-stone-700 block">${escapeHtml(p.sku)}</span>
          <span class="text-[11px] text-stone-500 font-medium">${escapeHtml(p.categoryName || 'Hoa Tươi')}</span>
        </td>
        <td class="py-3 px-4 font-bold text-stone-900 font-mono">
          ${priceHtml}
          ${p.sale_price && Number(p.sale_price) > Number(p.price) ? `<span class="block text-[10px] text-rose-600 line-through">${formatMoney(p.sale_price)}</span>` : ''}
        </td>
        <td class="py-3 px-4 font-mono text-stone-600">${formatMoney(p.cost_price)}</td>
        <td class="py-3 px-4 font-bold ${marginColor} font-mono">${margin}%</td>
        <td class="py-3 px-4">
          <span class="font-bold font-mono ${isLowStock ? 'text-rose-600' : 'text-stone-800'}">${avail}</span>
          ${Number(p.reserved_quantity || 0) > 0 ? `<span class="block text-[10px] text-amber-600">Giữ chỗ: ${p.reserved_quantity}</span>` : ''}
          ${isLowStock ? `<span class="block text-[10px] text-rose-500 font-semibold">${avail === 0 ? 'Hết hàng!' : 'Sắp hết!'}</span>` : ''}
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${p.is_active == 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-500'}">
            ${p.is_active == 1 ? 'Đang bán' : 'Tạm ẩn'}
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openProductDetailModal(${p.id})" class="p-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg transition" title="Xem chi tiết đầy đủ">
            <i class="ph ph-eye text-sm"></i>
          </button>
          <button onclick="openProductModal(${p.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Chỉnh sửa sản phẩm">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button onclick="handleToggleProductActive(${p.id}, ${p.is_active})" class="p-1.5 ${p.is_active == 1 ? 'hover:bg-rose-50 text-rose-600' : 'hover:bg-emerald-50 text-emerald-600'} rounded-lg transition" title="${p.is_active == 1 ? 'Tạm ẩn' : 'Mở bán lại'}">
            <i class="ph ${p.is_active == 1 ? 'ph-eye-slash' : 'ph-check-circle'} text-sm"></i>
          </button>
          <button onclick="handleDeleteProduct(${p.id}, '${escapeHtml(p.name).replace(/'/g, "\\'")}')" class="p-1.5 hover:bg-rose-100 text-rose-500 rounded-lg transition" title="Lưu trữ / Xóa">
            <i class="ph ph-trash text-sm"></i>
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

async function openProductModal(prodId = null) {
  const modal = document.getElementById('productModal');
  const title = document.getElementById('productModalTitle');
  showFormAlert('prodFormAlert', '');
  document.getElementById('prodTypeChangeWarning')?.classList.add('hidden');
  document.getElementById('prodConfirmTypeChange').checked = false;

  if (currentCategories.length === 0) await loadCategoryDropdown();
  if (currentProductTypes.length === 0) await loadProductTypeDropdowns();

  modalAttrValuesState = {};
  modalProductImages = [];
  modalProductVariants = [];
  modalProductComboItems = [];

  if (prodId) {
    title.textContent = 'Đang tải thông tin sản phẩm...';
    modal.classList.remove('hidden');
    try {
      const res = await fetch(`../api/admin/products.php?id=${prodId}`);
      const json = await res.json();
      if (!json.success || !json.data) {
        showFormAlert('prodFormAlert', json.message || 'Không tải được dữ liệu sản phẩm.');
        return;
      }
      const p = json.data;
      title.textContent = `Chỉnh Sửa Sản Phẩm: ${p.name}`;
      document.getElementById('prodEditId').value = p.id;
      document.getElementById('prodOriginalTypeId').value = p.product_type_id || '';
      document.getElementById('prodName').value = p.name || '';
      document.getElementById('prodSku').value = p.sku || '';
      document.getElementById('prodSlug').value = p.slug || '';
      document.getElementById('prodCategoryId').value = p.category_id || (currentCategories[0]?.id || 1);
      document.getElementById('prodProductTypeId').value = p.product_type_id || (currentProductTypes[0]?.id || 1);
      document.getElementById('prodUnit').value = p.unit || '';
      document.getElementById('prodTags').value = p.tags || '';
      document.getElementById('prodPrice').value = p.price ?? 0;
      document.getElementById('prodCostPrice').value = p.cost_price ?? 0;
      document.getElementById('prodSalePrice').value = p.sale_price || '';
      document.getElementById('prodStockQty').value = p.stock_quantity ?? 0;
      document.getElementById('prodReservedQty').value = p.reserved_quantity ?? 0;
      document.getElementById('prodPrepTime').value = p.prep_time || '';
      document.getElementById('prodShortDesc').value = p.short_description || '';
      document.getElementById('prodDeliveryCond').value = p.delivery_conditions || '';
      document.getElementById('prodMeaning').value = p.meaning || '';
      document.getElementById('prodCareGuide').value = p.care_guide || '';
      document.getElementById('prodReplacePolicy').value = p.replacement_policy || '';
      document.getElementById('prodInternalNote').value = p.internal_note || '';
      document.getElementById('prodIsActive').checked = p.is_active == 1;
      document.getElementById('prodIsFeatured').checked = p.is_featured == 1;

      if (p.attribute_map) {
        Object.entries(p.attribute_map).forEach(([code, item]) => {
          modalAttrValuesState[code] = item;
        });
      }
      modalProductImages = (p.images || []).map((img, i) => ({
        image_path: img.image_path,
        alt_text: img.alt_text || p.name || '',
        is_primary: Number(img.is_primary) === 1 ? 1 : 0,
        sort_order: i + 1
      }));
      modalProductVariants = (p.variants || []).map(v => ({ ...v }));
      modalProductComboItems = (p.combo_items || []).map(c => ({ ...c }));

      renderDynamicProductAttributes(parseInt(document.getElementById('prodProductTypeId').value, 10));
      renderProductImagesGallery();
      renderProductVariantsRows();
      toggleComboSectionByType(parseInt(document.getElementById('prodProductTypeId').value, 10));
      renderProductComboRows();
    } catch (e) {
      showFormAlert('prodFormAlert', 'Lỗi kết nối tải chi tiết sản phẩm.');
    }
  } else {
    title.textContent = 'Thêm Sản Phẩm Mới (Đa Loại & Đa Thuộc Tính)';
    document.getElementById('prodEditId').value = '';
    document.getElementById('prodOriginalTypeId').value = '';
    document.getElementById('prodName').value = '';
    document.getElementById('prodSku').value = 'FLW-' + Math.floor(1000 + Math.random() * 9000);
    document.getElementById('prodSlug').value = '';
    document.getElementById('prodUnit').value = '';
    document.getElementById('prodTags').value = '';
    document.getElementById('prodPrice').value = '';
    document.getElementById('prodCostPrice').value = '0';
    document.getElementById('prodSalePrice').value = '';
    document.getElementById('prodStockQty').value = '20';
    document.getElementById('prodReservedQty').value = '0';
    document.getElementById('prodPrepTime').value = '60 - 90 phút';
    document.getElementById('prodShortDesc').value = '';
    document.getElementById('prodDeliveryCond').value = '';
    document.getElementById('prodMeaning').value = '';
    document.getElementById('prodCareGuide').value = '';
    document.getElementById('prodReplacePolicy').value = '';
    document.getElementById('prodInternalNote').value = '';
    document.getElementById('prodIsActive').checked = true;
    document.getElementById('prodIsFeatured').checked = false;

    const defaultTypeId = parseInt(document.getElementById('prodProductTypeId').value || currentProductTypes[0]?.id || 1, 10);
    renderDynamicProductAttributes(defaultTypeId);
    renderProductImagesGallery();
    renderProductVariantsRows();
    toggleComboSectionByType(defaultTypeId);
    renderProductComboRows();
    modal.classList.remove('hidden');
  }
}

function closeProductModal() {
  document.getElementById('productModal').classList.add('hidden');
}

function snapshotCurrentDynamicInputs() {
  const container = document.getElementById('prodDynamicAttrsContainer');
  if (!container) return;
  container.querySelectorAll('[data-attr-code]').forEach(wrapper => {
    const code = wrapper.getAttribute('data-attr-code');
    const dtype = wrapper.getAttribute('data-attr-type');
    if (!code) return;
    if (dtype === 'multi_select') {
      const checked = Array.from(wrapper.querySelectorAll('input[type="checkbox"]:checked')).map(c => c.value);
      const customNote = wrapper.querySelector('[data-multi-custom]')?.value.trim() || '';
      modalAttrValuesState[code] = { value_json: checked, value_text: customNote || checked.join(', ') };
    } else if (dtype === 'color') {
      const sel = wrapper.querySelector('select');
      if (sel && sel.value !== '') {
        modalAttrValuesState[code] = { value_json: { value: sel.value, label: sel.options[sel.selectedIndex]?.text || sel.value }, value_text: sel.value };
      } else {
        const hex = wrapper.querySelector('[data-color-hex]')?.value || '';
        const lbl = wrapper.querySelector('[data-color-label]')?.value.trim() || '';
        if (lbl) modalAttrValuesState[code] = { value_json: { value: lbl, label: lbl, color_hex: hex }, value_text: lbl };
      }
    } else if (dtype === 'dimension') {
      const h = wrapper.querySelector('[data-dim="height"]')?.value;
      const w = wrapper.querySelector('[data-dim="width"]')?.value;
      const l = wrapper.querySelector('[data-dim="length"]')?.value;
      const lbl = wrapper.querySelector('[data-dim="label"]')?.value.trim();
      modalAttrValuesState[code] = { value_json: { height: h, width: w, length: l, label: lbl }, value_text: lbl || '' };
    } else if (dtype === 'boolean') {
      const sel = wrapper.querySelector('select')?.value;
      if (sel !== '') modalAttrValuesState[code] = { value_number: Number(sel), value_text: sel === '1' ? 'Có' : 'Không' };
    } else {
      const input = wrapper.querySelector('input, select, textarea');
      if (input && input.value !== '') {
        modalAttrValuesState[code] = { value_text: input.value, value_number: input.value };
      }
    }
  });
}

async function handleAdminProductTypeChange(newTypeIdStr) {
  snapshotCurrentDynamicInputs();
  const newTypeId = parseInt(newTypeIdStr, 10);
  const prodId = document.getElementById('prodEditId').value;
  const origTypeId = parseInt(document.getElementById('prodOriginalTypeId').value || '0', 10);
  const warnBox = document.getElementById('prodTypeChangeWarning');
  const warnDetails = document.getElementById('prodTypeChangePreviewDetails');
  document.getElementById('prodConfirmTypeChange').checked = false;

  if (prodId && origTypeId > 0 && newTypeId !== origTypeId) {
    try {
      const res = await fetch(`../api/admin/products.php?preview_type_change=1&id=${prodId}&new_type_id=${newTypeId}`);
      const json = await res.json();
      if (json.success && json.data && json.data.has_existing_data) {
        const pv = json.data;
        let msg = `Giữ lại <strong>${pv.compatible_count}</strong> thuộc tính tương thích.`;
        if (pv.dropped_count > 0) {
          const dropNames = (pv.incompatible || []).map(x => `${escapeHtml(x.name)} (${escapeHtml(x.value || '')})`).join(', ');
          msg += `<br>Thuộc tính không áp dụng ở loại mới (${pv.dropped_count}): <span class="text-rose-700 font-semibold">${dropNames}</span>.`;
        }
        if ((pv.missing_required || []).length > 0) {
          msg += `<br>Trường bắt buộc cần bổ sung: <strong>${pv.missing_required.map(x => escapeHtml(x.name)).join(', ')}</strong>.`;
        }
        warnDetails.innerHTML = msg;
        warnBox.classList.remove('hidden');
      } else {
        warnBox.classList.add('hidden');
      }
    } catch (e) {}
  } else {
    warnBox?.classList.add('hidden');
  }

  renderDynamicProductAttributes(newTypeId);
  toggleComboSectionByType(newTypeId);
}

function toggleComboSectionByType(typeId) {
  const pt = currentProductTypes.find(t => t.id == typeId);
  const sec = document.getElementById('prodComboSection');
  if (sec) sec.classList.toggle('hidden', !pt || pt.code !== 'combo');
}

function renderDynamicProductAttributes(typeId) {
  const container = document.getElementById('prodDynamicAttrsContainer');
  const badge = document.getElementById('prodDynamicTypeBadge');
  if (!container) return;

  const pt = currentProductTypes.find(t => t.id == typeId);
  if (badge) badge.textContent = pt ? pt.name : '--';

  const schemas = pt ? (pt.attributes || []) : [];
  if (schemas.length === 0) {
    container.innerHTML = `<div class="col-span-full text-stone-400 py-3">Loại sản phẩm này chưa có thuộc tính động nào được gắn.</div>`;
    return;
  }

  container.innerHTML = schemas.map(sch => {
    const code = sch.code;
    const isVariantAttr = Number(sch.is_variant) === 1;
    const reqMark = sch.is_required == 1 ? '<span class="text-rose-600">*</span>' : '';
    const varBadge = isVariantAttr ? ' <span class="ml-1 px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 text-[9px] font-bold uppercase">Biến thể</span>' : '';
    const unitHint = sch.unit ? ` <span class="text-stone-400 font-normal">(${escapeHtml(sch.unit)})</span>` : '';
    const saved = modalAttrValuesState[code] || null;
    const savedText = saved?.value_text ?? sch.default_value ?? '';
    const savedNum = saved?.value_number ?? '';
    const savedJson = saved?.value_json ?? null;

    let fieldHtml = '';
    if (sch.data_type === 'select') {
      let currentVal = '';
      if (savedJson && typeof savedJson === 'object' && savedJson.value !== undefined) currentVal = savedJson.value;
      else if (typeof savedText === 'string') {
        const matchOpt = (sch.options || []).find(o => o.option_value === savedText || o.option_label === savedText);
        currentVal = matchOpt ? matchOpt.option_value : savedText;
      }
      fieldHtml = `<select class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
        <option value="">-- Chọn ${escapeHtml(sch.name)} --</option>
        ${(sch.options || []).map(o => `<option value="${escapeHtml(o.option_value)}" ${String(currentVal) === String(o.option_value) ? 'selected' : ''}>${escapeHtml(o.option_label)}</option>`).join('')}
      </select>`;
    } else if (sch.data_type === 'color') {
      let curVal = '';
      let curHex = '#E11D48';
      let curLabel = '';
      if (savedJson && typeof savedJson === 'object') {
        curVal = savedJson.value || '';
        curHex = savedJson.color_hex || curHex;
        curLabel = savedJson.label || savedText || '';
      } else if (savedText) {
        curLabel = savedText;
        const matchOpt = (sch.options || []).find(o => o.option_value === savedText || o.option_label === savedText);
        if (matchOpt) {
          curVal = matchOpt.option_value;
          if (matchOpt.color_hex) curHex = matchOpt.color_hex;
        }
      }
      if ((sch.options || []).length > 0) {
        fieldHtml = `
          <div class="space-y-1.5">
            <select class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
              <option value="">-- Chọn ${escapeHtml(sch.name)} --</option>
              ${(sch.options || []).map(o => `<option value="${escapeHtml(o.option_value)}" data-hex="${escapeHtml(o.color_hex || '')}" ${String(curVal) === String(o.option_value) ? 'selected' : ''}>${escapeHtml(o.option_label)}${o.color_hex ? ' (' + escapeHtml(o.color_hex) + ')' : ''}</option>`).join('')}
            </select>
            <div class="flex flex-wrap gap-1.5">
              ${(sch.options || []).map(o => `
                <button type="button" onclick="pickDynamicColorOption(this, '${escapeHtml(o.option_value)}')"
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-stone-200 bg-white hover:border-rose-400 text-[10px] text-stone-700">
                  <span class="w-2.5 h-2.5 rounded-full border border-stone-300" style="background:${escapeHtml(o.color_hex || '#e5e7eb')}"></span>
                  <span>${escapeHtml(o.option_label)}</span>
                </button>
              `).join('')}
            </div>
          </div>`;
      } else {
        fieldHtml = `
          <div class="flex items-center gap-2">
            <input type="color" data-color-hex="1" value="${escapeHtml(/^#[0-9a-fA-F]{6}$/.test(curHex) ? curHex : '#E11D48')}"
              oninput="const lbl=this.parentElement.querySelector('[data-color-label]'); if(lbl && (!lbl.value || lbl.value.startsWith('#'))) lbl.value=this.value.toUpperCase();"
              class="w-10 h-9 rounded-lg border border-stone-300 bg-white p-0.5 cursor-pointer shrink-0" />
            <input type="text" data-color-label="1" value="${escapeHtml(curLabel)}" placeholder="Tên màu (VD: Hồng phấn #F472B6)"
              class="flex-1 bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>`;
      }
    } else if (sch.data_type === 'multi_select') {
      const selectedArr = Array.isArray(savedJson) ? savedJson : [];
      const customDisplay = (savedText && !selectedArr.every(v => savedText.includes(v))) ? savedText : '';
      fieldHtml = `
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-2.5 space-y-2">
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-32 overflow-y-auto">
            ${(sch.options || []).map(o => `
              <label class="flex items-center gap-1.5 text-[11px] text-stone-700 cursor-pointer">
                <input type="checkbox" value="${escapeHtml(o.option_value)}" ${selectedArr.includes(o.option_value) ? 'checked' : ''} class="rounded text-rose-600" />
                <span class="truncate">${escapeHtml(o.option_label)}</span>
              </label>
            `).join('')}
          </div>
          <input type="text" data-multi-custom="1" value="${escapeHtml(customDisplay)}" placeholder="Mô tả chi tiết hiển thị (VD: Hồng Đỏ Ecuador & Baby...)" class="w-full bg-white border border-stone-200 rounded-lg px-2.5 py-1.5 text-[11px]" />
        </div>`;
    } else if (sch.data_type === 'boolean') {
      const defBool = sch.default_value === '1' || sch.default_value === 'Có' ? '1' : (sch.default_value === '0' || sch.default_value === 'Không' ? '0' : '');
      const bVal = savedNum === 1 || savedNum === '1' || savedText === 'Có' ? '1' : (savedNum === 0 || savedNum === '0' || savedText === 'Không' ? '0' : defBool);
      fieldHtml = `<select class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
        <option value="">-- Chọn --</option>
        <option value="1" ${bVal === '1' ? 'selected' : ''}>Có</option>
        <option value="0" ${bVal === '0' ? 'selected' : ''}>Không</option>
      </select>`;
    } else if (sch.data_type === 'number' || sch.data_type === 'decimal') {
      const step = sch.data_type === 'decimal' ? '0.01' : '1';
      const numVal = (savedNum !== '' && savedNum !== null) ? savedNum : (sch.default_value || '');
      fieldHtml = `<input type="number" min="0" step="${step}" value="${escapeHtml(numVal)}" placeholder="Nhập số${unitHint ? ' (' + escapeHtml(sch.unit) + ')' : ''}" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />`;
    } else if (sch.data_type === 'dimension') {
      const dj = (savedJson && typeof savedJson === 'object') ? savedJson : {};
      fieldHtml = `
        <div class="grid grid-cols-3 gap-1.5 mb-1.5">
          <input type="number" step="0.1" min="0" data-dim="height" value="${escapeHtml(dj.height ?? '')}" placeholder="Cao (cm)" class="bg-stone-50 border border-stone-300 rounded-lg px-2 py-1.5 text-[11px]" />
          <input type="number" step="0.1" min="0" data-dim="width" value="${escapeHtml(dj.width ?? '')}" placeholder="Rộng (cm)" class="bg-stone-50 border border-stone-300 rounded-lg px-2 py-1.5 text-[11px]" />
          <input type="number" step="0.1" min="0" data-dim="length" value="${escapeHtml(dj.length ?? '')}" placeholder="Dài (cm)" class="bg-stone-50 border border-stone-300 rounded-lg px-2 py-1.5 text-[11px]" />
        </div>
        <input type="text" data-dim="label" value="${escapeHtml(dj.label || savedText || '')}" placeholder="Hiển thị: VD Cao 55cm x Rộng 40cm" class="w-full bg-stone-50 border border-stone-300 rounded-lg px-2.5 py-1.5 text-[11px]" />`;
    } else if (sch.data_type === 'textarea') {
      fieldHtml = `<textarea rows="2" class="w-full bg-stone-50 border border-stone-300 rounded-xl p-2 text-stone-800 focus:outline-none">${escapeHtml(savedText)}</textarea>`;
    } else if (sch.data_type === 'date') {
      fieldHtml = `<input type="date" value="${escapeHtml(savedText)}" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />`;
    } else {
      fieldHtml = `<input type="text" value="${escapeHtml(savedText)}" placeholder="${escapeHtml(sch.description || '')}" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />`;
    }

    const spanFull = (sch.data_type === 'multi_select' || sch.data_type === 'textarea') ? 'sm:col-span-2' : '';
    return `
      <div class="${spanFull}" data-attr-code="${escapeHtml(code)}" data-attr-name="${escapeHtml(sch.name)}" data-attr-type="${escapeHtml(sch.data_type)}" data-attr-req="${sch.is_required}" data-attr-variant="${isVariantAttr ? 1 : 0}">
        <label class="block font-semibold text-stone-700 mb-1">${escapeHtml(sch.name)} ${reqMark}${unitHint}${varBadge}</label>
        ${fieldHtml}
      </div>
    `;
  }).join('');

  renderProductVariantsRows();
}

function pickDynamicColorOption(btn, optVal) {
  const wrapper = btn.closest('[data-attr-code]');
  const sel = wrapper?.querySelector('select');
  if (sel) sel.value = optVal;
}

function collectDynamicAttributePayload() {
  const payload = {};
  const container = document.getElementById('prodDynamicAttrsContainer');
  if (!container) return payload;

  container.querySelectorAll('[data-attr-code]').forEach(wrapper => {
    const code = wrapper.getAttribute('data-attr-code');
    const dtype = wrapper.getAttribute('data-attr-type');
    if (dtype === 'multi_select') {
      const checked = Array.from(wrapper.querySelectorAll('input[type="checkbox"]:checked')).map(c => c.value);
      const customNote = wrapper.querySelector('[data-multi-custom]')?.value.trim() || '';
      if (checked.length > 0) {
        payload[code] = customNote ? { values: checked, display_text: customNote } : checked;
      }
    } else if (dtype === 'color') {
      const sel = wrapper.querySelector('select');
      if (sel) {
        if (sel.value.trim() !== '') payload[code] = sel.value.trim();
      } else {
        const hex = wrapper.querySelector('[data-color-hex]')?.value || '';
        const lbl = wrapper.querySelector('[data-color-label]')?.value.trim() || '';
        if (lbl) {
          payload[code] = { value: lbl, label: lbl, color_hex: hex };
        }
      }
    } else if (dtype === 'color') {
      const sel = wrapper.querySelector('select');
      if (sel && sel.value !== '') {
        modalAttrValuesState[code] = { value_json: { value: sel.value, label: sel.options[sel.selectedIndex]?.text || sel.value }, value_text: sel.value };
      } else {
        const hex = wrapper.querySelector('[data-color-hex]')?.value || '';
        const lbl = wrapper.querySelector('[data-color-label]')?.value.trim() || '';
        if (lbl) modalAttrValuesState[code] = { value_json: { value: lbl, label: lbl, color_hex: hex }, value_text: lbl };
      }
    } else if (dtype === 'dimension') {
      const h = wrapper.querySelector('[data-dim="height"]')?.value;
      const w = wrapper.querySelector('[data-dim="width"]')?.value;
      const l = wrapper.querySelector('[data-dim="length"]')?.value;
      const lbl = wrapper.querySelector('[data-dim="label"]')?.value.trim();
      if (h || w || l || lbl) {
        payload[code] = { height: h || null, width: w || null, length: l || null, label: lbl || '' };
      }
    } else {
      const el = wrapper.querySelector('input, select, textarea');
      if (el && String(el.value).trim() !== '') {
        payload[code] = String(el.value).trim();
      }
    }
  });
  return payload;
}

// Quản lý thư viện nhiều hình ảnh
async function handleAdminUploadImages(fileInput) {
  const files = fileInput.files;
  if (!files || files.length === 0) return;

  const fd = new FormData();
  for (let i = 0; i < files.length; i++) {
    fd.append('images[]', files[i]);
  }
  fd.append('target', 'products');

  try {
    const res = await fetch('../api/admin/upload.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success && json.data?.paths) {
      json.data.paths.forEach(p => {
        modalProductImages.push({
          image_path: p,
          alt_text: document.getElementById('prodName')?.value.trim() || '',
          is_primary: modalProductImages.length === 0 ? 1 : 0,
          sort_order: modalProductImages.length + 1
        });
      });
      renderProductImagesGallery();
      showAdminToast(`Đã tải lên ${json.data.paths.length} ảnh!`);
    } else {
      showAdminToast(json.message || 'Lỗi tải ảnh lên.', 'error');
    }
  } catch (e) {
    showAdminToast('Không thể upload ảnh lúc này.', 'error');
  } finally {
    fileInput.value = '';
  }
}

function addProductImageUrlFromInput() {
  const input = document.getElementById('prodAddImageUrlInput');
  const url = input ? input.value.trim() : '';
  if (!url) return;
  modalProductImages.push({
    image_path: url,
    alt_text: document.getElementById('prodName')?.value.trim() || '',
    is_primary: modalProductImages.length === 0 ? 1 : 0,
    sort_order: modalProductImages.length + 1
  });
  input.value = '';
  renderProductImagesGallery();
}

function setPrimaryProductImage(idx) {
  modalProductImages = modalProductImages.map((img, i) => ({ ...img, is_primary: i === idx ? 1 : 0 }));
  renderProductImagesGallery();
}

function moveProductImage(idx, dir) {
  const next = idx + dir;
  if (next < 0 || next >= modalProductImages.length) return;
  const tmp = modalProductImages[idx];
  modalProductImages[idx] = modalProductImages[next];
  modalProductImages[next] = tmp;
  renderProductImagesGallery();
}

function removeProductImage(idx) {
  const wasPrim = modalProductImages[idx]?.is_primary === 1;
  modalProductImages.splice(idx, 1);
  if (wasPrim && modalProductImages.length > 0) modalProductImages[0].is_primary = 1;
  renderProductImagesGallery();
}

function renderProductImagesGallery() {
  const box = document.getElementById('prodImagesGalleryList');
  if (!box) return;
  if (modalProductImages.length === 0) {
    box.innerHTML = `<div class="col-span-full text-stone-400 italic py-2">Chưa có ảnh nào. Hãy tải ảnh từ máy hoặc dán URL ảnh phía trên.</div>`;
    return;
  }
  box.innerHTML = modalProductImages.map((img, idx) => `
    <div class="flex items-center gap-2.5 p-2 rounded-xl bg-white border ${img.is_primary == 1 ? 'border-rose-400 ring-1 ring-rose-300' : 'border-stone-200'}">
      <img src="${escapeHtml(img.image_path.startsWith('http') ? img.image_path : '../' + img.image_path)}" onerror="this.src='https://placehold.co/80x80?text=Err'" class="w-14 h-14 rounded-lg object-cover border border-stone-200 shrink-0" />
      <div class="flex-1 min-w-0 space-y-1">
        <div class="flex items-center gap-1.5">
          ${img.is_primary == 1
            ? `<span class="text-[10px] font-bold bg-rose-600 text-white px-2 py-0.5 rounded-full">Ảnh đại diện</span>`
            : `<button type="button" onclick="setPrimaryProductImage(${idx})" class="text-[10px] font-semibold bg-stone-100 hover:bg-rose-50 hover:text-rose-700 px-2 py-0.5 rounded-full">Đặt làm ảnh chính</button>`
          }
          <span class="text-[10px] text-stone-400 truncate">${escapeHtml(img.image_path)}</span>
        </div>
        <input type="text" value="${escapeHtml(img.alt_text || '')}" oninput="modalProductImages[${idx}].alt_text=this.value" placeholder="Mô tả ảnh (Alt text)" class="w-full text-[11px] bg-stone-50 border border-stone-200 rounded px-2 py-1" />
      </div>
      <div class="flex flex-col gap-1 shrink-0">
        <button type="button" onclick="moveProductImage(${idx}, -1)" class="p-1 bg-stone-100 hover:bg-stone-200 rounded text-[11px]" title="Lên"><i class="ph ph-arrow-up"></i></button>
        <button type="button" onclick="moveProductImage(${idx}, 1)" class="p-1 bg-stone-100 hover:bg-stone-200 rounded text-[11px]" title="Xuống"><i class="ph ph-arrow-down"></i></button>
        <button type="button" onclick="removeProductImage(${idx})" class="p-1 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded text-[11px]" title="Xóa ảnh"><i class="ph ph-trash"></i></button>
      </div>
    </div>
  `).join('');
}

// Quản lý biến thể sản phẩm & liên kết thuộc tính biến thể
function getVariantAttributesForCurrentType() {
  const typeId = parseInt(document.getElementById('prodProductTypeId')?.value || '0', 10);
  const pt = currentProductTypes.find(t => t.id == typeId);
  if (!pt || !Array.isArray(pt.attributes)) return [];
  return pt.attributes.filter(a => Number(a.is_variant) === 1);
}

function autoGenerateVariantsFromAttributes() {
  const varAttrs = getVariantAttributesForCurrentType();
  if (varAttrs.length === 0) return;

  const baseSku = (document.getElementById('prodSku')?.value.trim() || 'SKU').toUpperCase();
  const basePrice = parseFloat(document.getElementById('prodPrice')?.value || 0) || 0;
  const baseCost = parseFloat(document.getElementById('prodCostPrice')?.value || 0) || 0;

  // Lấy tối đa 2 thuộc tính có danh sách lựa chọn để tránh bùng nổ tổ hợp
  const pickAttrs = varAttrs.filter(a => Array.isArray(a.options) && a.options.length > 0).slice(0, 2);
  if (pickAttrs.length === 0) {
    addProductVariantRow();
    return;
  }

  let combos = [{}];
  pickAttrs.forEach(a => {
    const next = [];
    combos.forEach(c => {
      a.options.slice(0, 5).forEach(o => {
        next.push({ ...c, [a.code]: o.option_label || o.option_value });
      });
    });
    combos = next;
  });

  const existingNames = new Set(modalProductVariants.map(v => String(v.variant_name || '').toLowerCase()));
  let added = 0;
  combos.forEach((attrObj, idx) => {
    const vName = Object.values(attrObj).join(' - ');
    if (existingNames.has(vName.toLowerCase())) return;
    const skuSuffix = vName.replace(/[^a-zA-Z0-9]+/g, '').toUpperCase().slice(0, 6) || `V${modalProductVariants.length + 1}`;
    modalProductVariants.push({
      id: null,
      variant_name: vName,
      sku: `${baseSku}-${skuSuffix}`,
      attributes_json: attrObj,
      price: basePrice,
      original_price: '',
      cost_price: baseCost,
      stock_quantity: 10,
      status: 'active'
    });
    existingNames.add(vName.toLowerCase());
    added++;
  });

  if (added > 0) {
    renderProductVariantsRows();
    showAdminToast(`Đã tạo nhanh ${added} biến thể từ thuộc tính.`);
  } else {
    showAdminToast('Các tổ hợp biến thể đã tồn tại sẵn.', 'warning');
  }
}

function addProductVariantRow() {
  const baseSku = (document.getElementById('prodSku')?.value.trim() || 'SKU').toUpperCase();
  const idx = modalProductVariants.length + 1;
  const varAttrs = getVariantAttributesForCurrentType();
  const initAttrObj = {};
  const labelParts = [];
  varAttrs.forEach(a => {
    if (Array.isArray(a.options) && a.options.length > 0) {
      const opt = a.options[(idx - 1) % a.options.length];
      initAttrObj[a.code] = opt.option_label || opt.option_value;
      labelParts.push(opt.option_label || opt.option_value);
    }
  });

  modalProductVariants.push({
    id: null,
    variant_name: labelParts.length > 0 ? labelParts.join(' - ') : `Size ${idx === 1 ? 'S' : idx === 2 ? 'M' : 'L'}`,
    sku: `${baseSku}-V${idx}`,
    attributes_json: Object.keys(initAttrObj).length > 0 ? initAttrObj : null,
    price: parseFloat(document.getElementById('prodPrice')?.value || 0) || 0,
    original_price: '',
    cost_price: parseFloat(document.getElementById('prodCostPrice')?.value || 0) || 0,
    stock_quantity: 10,
    status: 'active'
  });
  renderProductVariantsRows();
}

function removeProductVariantRow(idx) {
  modalProductVariants.splice(idx, 1);
  renderProductVariantsRows();
}

function updateVariantAttrField(varIdx, attrCode, val) {
  const v = modalProductVariants[varIdx];
  if (!v) return;
  if (!v.attributes_json || typeof v.attributes_json !== 'object') v.attributes_json = {};
  if (String(val).trim() === '') {
    delete v.attributes_json[attrCode];
  } else {
    v.attributes_json[attrCode] = String(val).trim();
  }
  const vals = Object.values(v.attributes_json).filter(Boolean);
  if (vals.length > 0 && (!v.variant_name || v._autoNamed)) {
    v.variant_name = vals.join(' - ');
    v._autoNamed = true;
    const nameInput = document.getElementById(`prodVarName_${varIdx}`);
    if (nameInput) nameInput.value = v.variant_name;
  }
}

function renderProductVariantsRows() {
  const box = document.getElementById('prodVariantsContainer');
  const summaryEl = document.getElementById('prodVariantAttrSummary');
  const genBtn = document.getElementById('btnAutoGenVariants');
  const varAttrs = getVariantAttributesForCurrentType();

  if (summaryEl) {
    summaryEl.textContent = varAttrs.length > 0
      ? `Thuộc tính tạo biến thể của loại này: ${varAttrs.map(a => a.name).join(', ')}`
      : 'Không bắt buộc nếu sản phẩm chỉ bán 1 phiên bản tiêu chuẩn (gán thêm thuộc tính "Biến thể" ở Loại SP nếu muốn)';
  }
  if (genBtn) {
    const hasSelectOpts = varAttrs.some(a => Array.isArray(a.options) && a.options.length > 0);
    genBtn.classList.toggle('hidden', !hasSelectOpts);
  }

  if (!box) return;
  if (modalProductVariants.length === 0) {
    box.innerHTML = `<div class="text-stone-400 italic py-1">Chưa cấu hình biến thể (Sản phẩm bán theo 1 giá và 1 tồn kho chung).</div>`;
    return;
  }

  box.innerHTML = modalProductVariants.map((v, idx) => {
    const attrObj = (v.attributes_json && typeof v.attributes_json === 'object') ? v.attributes_json : {};
    const varAttrInputs = varAttrs.length > 0 ? `
      <div class="col-span-12 flex flex-wrap gap-2 pb-2 mb-1 border-b border-stone-200/70">
        ${varAttrs.map(a => {
          const curVal = attrObj[a.code] ?? '';
          if (Array.isArray(a.options) && a.options.length > 0) {
            return `
              <label class="flex items-center gap-1.5 text-[11px]">
                <span class="font-semibold text-purple-800">${escapeHtml(a.name)}:</span>
                <select onchange="updateVariantAttrField(${idx}, '${escapeHtml(a.code)}', this.value)" class="bg-white border border-purple-200 rounded-lg px-2 py-1 text-[11px]">
                  <option value="">-- Chọn --</option>
                  ${a.options.map(o => `<option value="${escapeHtml(o.option_label)}" ${curVal === o.option_label || curVal === o.option_value ? 'selected' : ''}>${escapeHtml(o.option_label)}</option>`).join('')}
                </select>
              </label>`;
          }
          return `
            <label class="flex items-center gap-1.5 text-[11px]">
              <span class="font-semibold text-purple-800">${escapeHtml(a.name)}:</span>
              <input type="text" value="${escapeHtml(curVal)}" oninput="updateVariantAttrField(${idx}, '${escapeHtml(a.code)}', this.value)" placeholder="${escapeHtml(a.unit || a.name)}" class="w-24 bg-white border border-purple-200 rounded-lg px-2 py-1 text-[11px]" />
            </label>`;
        }).join('')}
      </div>` : '';

    return `
    <div class="grid grid-cols-12 gap-2 items-center p-2.5 bg-stone-50 border border-stone-200 rounded-xl">
      ${varAttrInputs}
      <div class="col-span-3">
        <label class="block text-[10px] text-stone-500">Tên biến thể *</label>
        <input id="prodVarName_${idx}" type="text" value="${escapeHtml(v.variant_name || '')}" oninput="modalProductVariants[${idx}].variant_name=this.value; modalProductVariants[${idx}]._autoNamed=false;" placeholder="Size M (10 bông)" class="w-full bg-white border border-stone-300 rounded-lg px-2 py-1 text-xs" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">SKU *</label>
        <input type="text" value="${escapeHtml(v.sku || '')}" oninput="modalProductVariants[${idx}].sku=this.value" class="w-full bg-white border border-stone-300 rounded-lg px-2 py-1 font-mono uppercase text-xs" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">Giá bán *</label>
        <input type="number" min="0" step="1000" value="${v.price ?? 0}" oninput="modalProductVariants[${idx}].price=this.value" class="w-full bg-white border border-stone-300 rounded-lg px-2 py-1 text-xs" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">Tồn kho *</label>
        <input type="number" min="0" value="${v.stock_quantity ?? 0}" oninput="modalProductVariants[${idx}].stock_quantity=this.value" class="w-full bg-white border border-stone-300 rounded-lg px-2 py-1 text-xs" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">Trạng thái</label>
        <select onchange="modalProductVariants[${idx}].status=this.value" class="w-full bg-white border border-stone-300 rounded-lg px-2 py-1 text-xs">
          <option value="active" ${v.status === 'active' ? 'selected' : ''}>Đang bán</option>
          <option value="inactive" ${v.status === 'inactive' ? 'selected' : ''}>Ngừng bán</option>
        </select>
      </div>
      <div class="col-span-1 text-right pt-3">
        <button type="button" onclick="removeProductVariantRow(${idx})" aria-label="Xóa biến thể" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg"><i class="ph ph-trash"></i></button>
      </div>
    </div>
  `;
  }).join('');
}

// Quản lý thành phần Combo
function addProductComboRow() {
  modalProductComboItems.push({ component_product_id: '', component_name: '', quantity: 1, unit: 'sản phẩm', notes: '' });
  renderProductComboRows();
}

function removeProductComboRow(idx) {
  modalProductComboItems.splice(idx, 1);
  renderProductComboRows();
}

function renderProductComboRows() {
  const box = document.getElementById('prodComboRowsContainer');
  if (!box) return;
  const selfId = parseInt(document.getElementById('prodEditId')?.value || '0', 10);
  const availProds = currentProducts.filter(p => p.id != selfId && p.is_active == 1);

  if (modalProductComboItems.length === 0) {
    box.innerHTML = `<div class="text-amber-700 italic text-[11px]">Chưa có thành phần nào trong combo. Nhấn "+ Thêm Thành Phần".</div>`;
    return;
  }

  box.innerHTML = modalProductComboItems.map((c, idx) => `
    <div class="grid grid-cols-12 gap-2 items-center p-2 bg-white border border-amber-200 rounded-xl">
      <div class="col-span-4">
        <label class="block text-[10px] text-stone-500">Liên kết SP trong kho (tùy chọn)</label>
        <select onchange="modalProductComboItems[${idx}].component_product_id=this.value; if(this.value){const sp=currentProducts.find(x=>x.id==this.value); if(sp) modalProductComboItems[${idx}].component_name=sp.name;}" class="w-full bg-stone-50 border border-stone-300 rounded-lg px-2 py-1 text-[11px]">
          <option value="">-- Thành phần mô tả riêng --</option>
          ${availProds.map(ap => `<option value="${ap.id}" ${String(c.component_product_id || '') === String(ap.id) ? 'selected' : ''}>${escapeHtml(ap.sku)} - ${escapeHtml(ap.name)}</option>`).join('')}
        </select>
      </div>
      <div class="col-span-3">
        <label class="block text-[10px] text-stone-500">Tên thành phần *</label>
        <input type="text" value="${escapeHtml(c.component_name || '')}" oninput="modalProductComboItems[${idx}].component_name=this.value" placeholder="Hoa hồng đỏ / 3kg trái cây..." class="w-full bg-stone-50 border border-stone-300 rounded-lg px-2 py-1 text-[11px]" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">Số lượng *</label>
        <input type="number" step="0.1" min="0.1" value="${c.quantity ?? 1}" oninput="modalProductComboItems[${idx}].quantity=this.value" class="w-full bg-stone-50 border border-stone-300 rounded-lg px-2 py-1 text-[11px]" />
      </div>
      <div class="col-span-2">
        <label class="block text-[10px] text-stone-500">Đơn vị</label>
        <input type="text" value="${escapeHtml(c.unit || '')}" oninput="modalProductComboItems[${idx}].unit=this.value" placeholder="cành / kg / hũ" class="w-full bg-stone-50 border border-stone-300 rounded-lg px-2 py-1 text-[11px]" />
      </div>
      <div class="col-span-1 text-right pt-3">
        <button type="button" onclick="removeProductComboRow(${idx})" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg"><i class="ph ph-trash"></i></button>
      </div>
    </div>
  `).join('');
}

async function handleProductSubmit(e) {
  e.preventDefault();
  showFormAlert('prodFormAlert', '');
  const id = document.getElementById('prodEditId').value;
  const isEdit = id !== '';
  const origTypeId = parseInt(document.getElementById('prodOriginalTypeId').value || '0', 10);
  const typeId = parseInt(document.getElementById('prodProductTypeId').value, 10);

  if (isEdit && origTypeId > 0 && typeId !== origTypeId) {
    const warnVisible = !document.getElementById('prodTypeChangeWarning').classList.contains('hidden');
    if (warnVisible && !document.getElementById('prodConfirmTypeChange').checked) {
      showFormAlert('prodFormAlert', 'Vui lòng tích xác nhận chuyển đổi loại sản phẩm trước khi lưu.');
      return;
    }
  }

  if (modalProductImages.length === 0) {
    showFormAlert('prodFormAlert', 'Sản phẩm phải có ít nhất 1 hình ảnh đại diện.');
    return;
  }

  // Kiểm tra các thuộc tính bắt buộc ở Frontend trước khi gửi API
  const attrPayload = collectDynamicAttributePayload();
  const hasVariantsNow = modalProductVariants.length > 0;
  const missingReq = [];
  document.querySelectorAll('#prodDynamicAttrsContainer [data-attr-code]').forEach(w => {
    const isReq = w.getAttribute('data-attr-req') === '1';
    const isVarAttr = w.getAttribute('data-attr-variant') === '1';
    const code = w.getAttribute('data-attr-code');
    const aName = w.getAttribute('data-attr-name') || code;
    if (isReq && !(hasVariantsNow && isVarAttr) && (attrPayload[code] === undefined || attrPayload[code] === '')) {
      missingReq.push(aName);
    }
  });
  if (missingReq.length > 0) {
    showFormAlert('prodFormAlert', `Vui lòng nhập thuộc tính bắt buộc: ${missingReq.join(', ')}.`);
    return;
  }

  const primaryImg = modalProductImages.find(x => x.is_primary == 1) || modalProductImages[0];
  const pt = currentProductTypes.find(t => t.id == typeId);

  const payload = {
    name: document.getElementById('prodName').value.trim(),
    sku: document.getElementById('prodSku').value.trim().toUpperCase(),
    slug: document.getElementById('prodSlug').value.trim(),
    category_id: parseInt(document.getElementById('prodCategoryId').value, 10),
    product_type_id: typeId,
    confirm_type_change: document.getElementById('prodConfirmTypeChange').checked ? 1 : 0,
    unit: document.getElementById('prodUnit').value.trim(),
    tags: document.getElementById('prodTags').value.trim(),
    price: parseFloat(document.getElementById('prodPrice').value),
    cost_price: parseFloat(document.getElementById('prodCostPrice').value || 0),
    sale_price: document.getElementById('prodSalePrice').value ? parseFloat(document.getElementById('prodSalePrice').value) : null,
    stock_quantity: parseInt(document.getElementById('prodStockQty').value, 10),
    reserved_quantity: parseInt(document.getElementById('prodReservedQty').value || 0, 10),
    prep_time: document.getElementById('prodPrepTime').value.trim(),
    short_description: document.getElementById('prodShortDesc').value.trim(),
    delivery_conditions: document.getElementById('prodDeliveryCond').value.trim(),
    meaning: document.getElementById('prodMeaning').value.trim(),
    care_guide: document.getElementById('prodCareGuide').value.trim(),
    replacement_policy: document.getElementById('prodReplacePolicy').value.trim(),
    internal_note: document.getElementById('prodInternalNote').value.trim(),
    thumbnail: primaryImg.image_path,
    images: modalProductImages,
    attributes: collectDynamicAttributePayload(),
    variants: modalProductVariants,
    combo_items: (pt && pt.code === 'combo') ? modalProductComboItems : [],
    is_active: document.getElementById('prodIsActive').checked ? 1 : 0,
    is_featured: document.getElementById('prodIsFeatured').checked ? 1 : 0,
  };

  const btn = document.getElementById('prodSaveBtn');
  btn.disabled = true;
  btn.textContent = 'Đang lưu...';

  try {
    const url = isEdit ? `../api/admin/products.php?id=${id}` : '../api/admin/products.php';
    const method = isEdit ? 'PUT' : 'POST';
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message);
      closeProductModal();
      loadAdminProducts();
      loadProductTypeDropdowns();
    } else {
      showFormAlert('prodFormAlert', json.message || 'Không thể lưu sản phẩm.');
    }
  } catch (err) {
    showFormAlert('prodFormAlert', 'Lỗi kết nối máy chủ.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Lưu Sản Phẩm';
  }
}

async function openProductDetailModal(id) {
  const modal = document.getElementById('productDetailModal');
  const title = document.getElementById('prodDetailTitle');
  const content = document.getElementById('prodDetailContent');
  content.innerHTML = `<div class="py-10 text-center text-stone-400">Đang tải chi tiết sản phẩm...</div>`;
  modal.classList.remove('hidden');

  try {
    const res = await fetch(`../api/admin/products.php?id=${id}`);
    const json = await res.json();
    if (!json.success || !json.data) {
      content.innerHTML = `<div class="text-rose-500 py-6 text-center">${escapeHtml(json.message || 'Lỗi tải dữ liệu.')}</div>`;
      return;
    }
    const p = json.data;
    title.textContent = `${p.name} (${p.sku})`;

    const attrsHtml = (p.visible_attributes || []).length > 0
      ? (p.visible_attributes || []).map(a => `
          <div class="p-2.5 bg-stone-50 rounded-xl border border-stone-200/70">
            <span class="text-[10px] uppercase font-bold text-stone-400 block">${escapeHtml(a.name)}</span>
            <strong class="text-stone-800 text-xs inline-flex items-center gap-1.5 mt-0.5">
              ${a.color_hex ? `<span class="w-3 h-3 rounded-full border border-stone-300 shrink-0" style="background:${escapeHtml(a.color_hex)}"></span>` : ''}
              <span>${escapeHtml(a.value_text || (a.value_number !== null ? String(a.value_number) : '--'))}</span>
            </strong>
          </div>`).join('')
      : `<div class="col-span-full text-stone-400 italic">Chưa nhập thuộc tính riêng.</div>`;

    const varsHtml = (p.variants || []).length > 0
      ? `<table class="w-full text-left border border-stone-200 rounded-xl overflow-hidden text-xs">
          <thead class="bg-stone-50 text-[10px] uppercase text-stone-400">
            <tr><th class="py-2 px-3">Biến thể</th><th class="py-2 px-3">Thuộc tính</th><th class="py-2 px-3">SKU</th><th class="py-2 px-3">Giá bán</th><th class="py-2 px-3">Tồn kho</th><th class="py-2 px-3">Trạng thái</th></tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            ${p.variants.map(v => {
              const aJson = (v.attributes_json && typeof v.attributes_json === 'object') ? Object.entries(v.attributes_json).map(([k, val]) => `${escapeHtml(k)}: ${escapeHtml(val)}`).join(' • ') : '--';
              return `<tr>
              <td class="py-2 px-3 font-semibold">${escapeHtml(v.variant_name)}</td>
              <td class="py-2 px-3 text-[11px] text-stone-500">${aJson}</td>
              <td class="py-2 px-3 font-mono">${escapeHtml(v.sku)}</td>
              <td class="py-2 px-3 font-bold text-rose-600">${formatMoney(v.price)}</td>
              <td class="py-2 px-3">${v.stock_quantity}</td>
              <td class="py-2 px-3">${v.status === 'active' ? 'Đang bán' : 'Ngừng bán'}</td>
            </tr>`;
            }).join('')}
          </tbody>
        </table>`
      : `<p class="text-stone-400 italic">Sản phẩm không chia biến thể.</p>`;

    const comboHtml = (p.combo_items || []).length > 0
      ? `<div class="bg-amber-50 border border-amber-200 rounded-2xl p-3">
          <h5 class="font-bold text-amber-900 mb-2">Thành phần trong Combo</h5>
          <ul class="space-y-1 text-xs text-amber-900">
            ${p.combo_items.map(c => `<li>• <strong>${escapeHtml(c.linked_product_name || c.component_name)}</strong> — SL: <strong>${c.quantity} ${escapeHtml(c.unit || '')}</strong> ${c.notes ? `(${escapeHtml(c.notes)})` : ''}</li>`).join('')}
          </ul>
        </div>`
      : '';

    const imgsHtml = (p.images || []).map(img => `
      <div class="relative">
        <img src="${escapeHtml(img.image_path.startsWith('http') ? img.image_path : '../' + img.image_path)}" class="w-16 h-16 rounded-xl object-cover border ${img.is_primary == 1 ? 'border-rose-500 ring-2 ring-rose-300' : 'border-stone-200'}" />
        ${img.is_primary == 1 ? `<span class="absolute -top-1 -right-1 bg-rose-600 text-white text-[9px] px-1 rounded">Chính</span>` : ''}
      </div>`).join('');

    const logsHtml = (p.inventory_logs || []).length > 0
      ? (p.inventory_logs || []).slice(0, 6).map(l => `<div class="text-[11px] text-stone-600 flex justify-between border-b border-stone-100 py-1"><span>${escapeHtml(l.reason)} (${l.change_quantity > 0 ? '+' : ''}${l.change_quantity} → còn ${l.remaining_quantity}) ${l.note ? '• ' + escapeHtml(l.note) : ''}</span><span class="text-stone-400">${formatDateVN(l.created_at)}</span></div>`).join('')
      : `<p class="text-stone-400 italic">Chưa có biến động kho.</p>`;

    content.innerHTML = `
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="space-y-2">
          <img src="${escapeHtml(p.thumbnail.startsWith('http') ? p.thumbnail : '../' + p.thumbnail)}" class="w-full aspect-square object-cover rounded-2xl border border-stone-200" />
          <div class="flex flex-wrap gap-2 pt-1">${imgsHtml}</div>
        </div>
        <div class="md:col-span-2 space-y-3">
          <div class="flex flex-wrap gap-2">
            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 font-bold">${escapeHtml(p.product_type_name || 'Chưa phân loại')}</span>
            <span class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 font-semibold">${escapeHtml(p.categoryName || '')}</span>
            <span class="px-2.5 py-1 rounded-full ${p.is_active == 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600'} font-bold">${p.is_active == 1 ? 'Đang mở bán' : 'Đang ẩn'}</span>
          </div>
          <div class="grid grid-cols-3 gap-3 bg-stone-50 p-3 rounded-xl border border-stone-200">
            <div><span class="text-[10px] text-stone-400 block">Giá bán</span><strong class="text-rose-600 text-sm">${formatMoney(p.price)}</strong></div>
            <div><span class="text-[10px] text-stone-400 block">Giá vốn nội bộ</span><strong class="text-stone-800 text-sm">${formatMoney(p.cost_price)}</strong></div>
            <div><span class="text-[10px] text-stone-400 block">Tồn kho khả dụng</span><strong class="text-emerald-700 text-sm">${p.available_stock} (Đơn mua: ${p.order_count || 0})</strong></div>
          </div>
          ${p.short_description ? `<p class="text-stone-600 bg-stone-50 p-2.5 rounded-xl">${escapeHtml(p.short_description)}</p>` : ''}
          <div>
            <h5 class="font-bold text-stone-800 mb-1.5">Thuộc Tính Riêng Theo Loại</h5>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">${attrsHtml}</div>
          </div>
          ${comboHtml}
          <div>
            <h5 class="font-bold text-stone-800 mb-1.5">Biến Thể Sản Phẩm</h5>
            ${varsHtml}
          </div>
          ${p.internal_note ? `<div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-amber-900"><strong>Ghi chú nội bộ:</strong> ${escapeHtml(p.internal_note)}</div>` : ''}
          <div>
            <h5 class="font-bold text-stone-800 mb-1">Nhật Ký Kho Gần Đây</h5>
            ${logsHtml}
          </div>
        </div>
      </div>
      <div class="pt-3 border-t border-stone-100 flex justify-end gap-2">
        <button onclick="closeProductDetailModal(); openProductModal(${p.id});" class="px-4 py-2 bg-stone-900 text-white rounded-xl font-bold">Chỉnh Sửa</button>
      </div>
    `;
  } catch (e) {
    content.innerHTML = `<div class="text-rose-500 py-6 text-center">Lỗi kết nối.</div>`;
  }
}

function closeProductDetailModal() {
  document.getElementById('productDetailModal').classList.add('hidden');
}

async function handleToggleProductActive(id, currentActive) {
  const newActive = currentActive == 1 ? 0 : 1;
  try {
    const res = await fetch(`../api/admin/products.php?id=${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ is_active: newActive })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(newActive === 1 ? 'Đã mở bán lại sản phẩm.' : 'Đã tạm ẩn sản phẩm.');
      loadAdminProducts();
    }
  } catch (e) {}
}

async function handleDeleteProduct(id, name) {
  if (!confirm(`Bạn có chắc muốn lưu trữ hoặc xóa sản phẩm "${name}"?`)) return;
  try {
    const res = await fetch(`../api/admin/products.php?id=${id}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message);
      loadAdminProducts();
    } else {
      showAdminToast(json.message || 'Không thể xóa.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}


// ==========================================================================
// 5C. PHÂN HỆ QUẢN LÝ THƯ VIỆN HÌNH ẢNH & BẢN QUYỀN
// ==========================================================================
let adminImagesCache = [];
let adminMissingProductsCache = [];
let adminImagesProductsList = [];
let adminImagesCategoriesList = [];
let imgSearchTimer = null;

function resolveAdminImgSrc(path) {
  const p = String(path || '').trim();
  if (!p) return '';
  if (/^https?:\/\//i.test(p) || p.startsWith('data:')) return p;
  if (p.startsWith('../') || p.startsWith('/')) return p;
  return '../' + p;
}

function debounceLoadImages() {
  clearTimeout(imgSearchTimer);
  imgSearchTimer = setTimeout(() => loadAdminImagesLibrary(), 300);
}

async function ensureAdminCategoriesForImageFilter() {
  if (adminImagesCategoriesList.length > 0) return adminImagesCategoriesList;
  try {
    const res = await fetch('../api/admin/categories.php?all=1');
    const json = await res.json();
    if (json.success && Array.isArray(json.data)) {
      adminImagesCategoriesList = json.data;
    }
  } catch (e) {}
  return adminImagesCategoriesList;
}

function getSelectedImageCategoryIds(catIdNum) {
  if (!catIdNum || catIdNum <= 0) return [];
  const ids = [catIdNum];
  adminImagesCategoriesList.forEach(c => {
    if (Number(c.parent_id) === catIdNum) ids.push(Number(c.id));
  });
  return ids;
}

async function populateImageCategoryFilter() {
  const cats = await ensureAdminCategoriesForImageFilter();
  const catSel = document.getElementById('imgCategoryFilter');
  if (!catSel) return;
  const prev = catSel.value || '0';
  catSel.innerHTML = '<option value="0">Tất cả danh mục</option>' + cats.map(c =>
    `<option value="${c.id}">${c.parent_id ? '↳ ' : ''}${escapeHtml(c.name)}${c.status === 'hidden' ? ' (Đã ẩn)' : ''}</option>`
  ).join('');
  if ([...catSel.options].some(o => o.value === prev)) {
    catSel.value = prev;
  } else {
    catSel.value = '0';
  }
}

async function ensureAdminProductsForImageSelect() {
  if (adminImagesProductsList.length > 0) return adminImagesProductsList;
  try {
    const res = await fetch('../api/admin/products.php?limit=200&sort=id_asc');
    const json = await res.json();
    if (json.success && json.data && Array.isArray(json.data.items)) {
      adminImagesProductsList = json.data.items;
    }
  } catch (e) {}
  return adminImagesProductsList;
}

async function populateImageProductDropdowns() {
  await populateImageCategoryFilter();
  const prods = await ensureAdminProductsForImageSelect();
  const filterSel = document.getElementById('imgProductFilter');
  const bulkSel = document.getElementById('bulkImgProdSelect');
  const selectedCatId = Number(document.getElementById('imgCategoryFilter')?.value || '0');
  const allowedCatIds = getSelectedImageCategoryIds(selectedCatId);

  const filteredProds = (selectedCatId > 0)
    ? prods.filter(p => allowedCatIds.includes(Number(p.category_id)))
    : prods;

  if (filterSel) {
    const prev = filterSel.value || '0';
    filterSel.innerHTML = '<option value="0">Tất cả sản phẩm</option>' + filteredProds.map(p =>
      `<option value="${p.id}">PRD${String(p.id).padStart(3, '0')} • ${escapeHtml(p.sku)} - ${escapeHtml(p.name)}</option>`
    ).join('');
    filterSel.value = [...filterSel.options].some(o => o.value === prev) ? prev : '0';
  }
  if (bulkSel) {
    const prev = bulkSel.value || '';
    bulkSel.innerHTML = '<option value="">-- Chọn sản phẩm --</option>' + prods.map(p =>
      `<option value="${p.id}">PRD${String(p.id).padStart(3, '0')} • ${escapeHtml(p.sku)} - ${escapeHtml(p.name)}</option>`
    ).join('');
    if (prev) bulkSel.value = prev;
  }
}

function onImgCategoryFilterChange() {
  const prodSel = document.getElementById('imgProductFilter');
  if (prodSel) {
    // Đặt lại bộ lọc sản phẩm về Tất cả để khớp danh mục mới chọn
    prodSel.value = '0';
  }
  loadAdminImagesLibrary();
}

async function loadAdminImagesLibrary() {
  await populateImageProductDropdowns();
  const filterStatus = document.getElementById('imgFilterStatus')?.value || 'all';
  const catId = document.getElementById('imgCategoryFilter')?.value || '0';
  const prodId = document.getElementById('imgProductFilter')?.value || '0';
  const search = document.getElementById('imgSearchInput')?.value.trim() || '';

  const params = new URLSearchParams({ filter: filterStatus });
  if (Number(catId) > 0) params.set('category_id', catId);
  if (Number(prodId) > 0) params.set('product_id', prodId);
  if (search) params.set('search', search);

  const grid = document.getElementById('imagesLibraryGrid');
  if (grid) {
    grid.innerHTML = '<div class="col-span-full py-12 text-center text-xs text-stone-400">Đang tải thư viện hình ảnh...</div>';
  }

  try {
    const res = await fetch(`../api/admin/images.php?${params.toString()}`);
    const json = await res.json();
    if (!json.success) {
      showAdminToast(json.message || 'Không thể tải thư viện ảnh.', 'error');
      return;
    }
    adminImagesCache = Array.isArray(json.data) ? json.data : [];
    adminMissingProductsCache = Array.isArray(json.missing_products) ? json.missing_products : [];
    const audit = json.audit || {};

    const elTotal = document.getElementById('imgStatTotal');
    const elMain = document.getElementById('imgStatMainOk');
    const elDet = document.getElementById('imgStatDetailOk');
    const elIss = document.getElementById('imgStatIssues');
    const elUnv = document.getElementById('imgStatUnverified');
    if (elTotal) elTotal.textContent = `${audit.total_products ?? 0} SP / ${audit.total_images ?? 0} ảnh`;
    if (elMain) elMain.textContent = `${audit.with_primary_image ?? 0}/${audit.total_products ?? 0} SP`;
    if (elDet) elDet.textContent = `${audit.with_sufficient_details ?? 0}/${audit.total_products ?? 0} SP`;
    if (elIss) elIss.textContent = `${audit.duplicate_hash_groups ?? 0} trùng • ${(audit.broken_image_count ?? 0) + (audit.hotlink_image_count ?? 0)} lỗi/hotlink`;
    if (elUnv) elUnv.textContent = `${audit.unverified_license_count ?? 0} ảnh`;

    renderAdminImagesGrid();
    renderMissingImagesProducts();
  } catch (e) {
    console.error('Lỗi loadAdminImagesLibrary:', e);
    showAdminToast('Lỗi kết nối khi tải thư viện hình ảnh.', 'error');
  }
}

function renderAdminImagesGrid() {
  const grid = document.getElementById('imagesLibraryGrid');
  if (!grid) return;

  if (adminImagesCache.length === 0) {
    grid.innerHTML = '<div class="col-span-full py-12 text-center text-xs text-stone-400">Không có hình ảnh nào phù hợp bộ lọc hiện tại.</div>';
    return;
  }

  grid.innerHTML = adminImagesCache.map(img => {
    const previewSrc = resolveAdminImgSrc(img.thumbnail_path || img.image_path);
    const fullSrc = resolveAdminImgSrc(img.image_path);
    const sizeKB = img.file_size ? Math.round(Number(img.file_size) / 1024) + ' KB' : '--';
    const dimStr = (img.width && img.height) ? `${img.width}x${img.height}` : '--';
    const isMain = Number(img.is_primary) === 1 || img.image_type === 'main';

    return `
      <div class="bg-stone-50/70 rounded-2xl border ${img.is_broken ? 'border-rose-300 bg-rose-50/40' : 'border-stone-200'} overflow-hidden flex flex-col justify-between">
        <div>
          <div class="relative aspect-square bg-stone-100 overflow-hidden cursor-pointer group" onclick="openAdminLightbox('${escapeHtml(fullSrc)}')">
            <img src="${escapeHtml(previewSrc)}" alt="${escapeHtml(img.alt_text || img.product_name)}"
                 onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22400%22><rect width=%22400%22 height=%22400%22 fill=%22%23f5f5f4%22/><text x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%23a8a29e%22 font-size=%2214%22>Ảnh lỗi / Chưa tải được</text></svg>';"
                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy" />
            <div class="absolute top-2 left-2 flex flex-wrap gap-1">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${isMain ? 'bg-rose-600 text-white' : 'bg-stone-900/80 text-white'}">
                ${isMain ? 'Ảnh chính (1:1)' : `Chi tiết #${img.sort_order}`}
              </span>
              ${img.is_duplicate ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">Trùng ${img.duplicate_product_count} SP</span>` : ''}
              ${img.is_remote_hotlink ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white">Hotlink lỗi</span>' : ''}
            </div>
            <div class="absolute bottom-2 right-2">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${img.license_verified ? 'bg-emerald-600 text-white' : 'bg-stone-700/85 text-amber-200'}">
                ${img.license_verified ? 'Đã xác minh GP' : 'Chưa xác minh GP'}
              </span>
            </div>
          </div>

          <div class="p-3 space-y-1 text-xs">
            <div class="flex items-center justify-between gap-1">
              <span class="font-mono text-[10px] font-bold text-rose-600">${escapeHtml(img.prd_code)} • ${escapeHtml(img.product_sku)}</span>
              <span class="text-[10px] text-stone-400">${escapeHtml(dimStr)} • ${escapeHtml(sizeKB)}</span>
            </div>
            <div class="font-bold text-stone-900 line-clamp-1" title="${escapeHtml(img.product_name)}">${escapeHtml(img.product_name)}</div>
            <div class="flex items-center justify-between gap-1 text-[10px] text-stone-500">
              <span class="truncate">${escapeHtml(img.category_name || 'Chưa phân danh mục')}</span>
              <span class="text-stone-400 shrink-0">${escapeHtml(img.product_type_name || '')}</span>
            </div>
            <div class="text-[11px] text-stone-500 truncate" title="${escapeHtml(img.image_path)}">${escapeHtml(img.image_path)}</div>
            <div class="text-[10px] text-stone-500 truncate">
              Nguồn: <strong>${escapeHtml(img.source_platform || 'unknown')}</strong>${img.author ? ` • ${escapeHtml(img.author)}` : ''}
            </div>
          </div>
        </div>

        <div class="px-3 pb-3 pt-2 border-t border-stone-200/70 flex items-center justify-between gap-1 text-[11px]">
          ${!isMain ? `
            <button type="button" onclick="setAdminImagePrimary(${img.id})" class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-semibold transition" title="Đặt làm ảnh đại diện">
              Đại diện
            </button>
          ` : '<span class="px-2 py-1 text-emerald-700 font-bold">Đang đại diện</span>'}
          <div class="flex items-center gap-1 ml-auto">
            <button type="button" onclick="openEditImageMetaModal(${img.id})" class="px-2 py-1 bg-white border border-stone-200 hover:border-stone-400 text-stone-700 rounded-lg font-semibold transition">
              Sửa / Thay
            </button>
            <button type="button" onclick="deleteAdminImage(${img.id})" class="px-2 py-1 bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 rounded-lg font-semibold transition">
              Xóa
            </button>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function renderMissingImagesProducts() {
  const tbody = document.getElementById('missingImagesProductsBody');
  const badge = document.getElementById('missingProductsBadge');
  const selectedCatId = Number(document.getElementById('imgCategoryFilter')?.value || '0');
  const allowedCatIds = getSelectedImageCategoryIds(selectedCatId);

  const filteredMissing = selectedCatId > 0
    ? adminMissingProductsCache.filter(m => allowedCatIds.includes(Number(m.category_id)) || allowedCatIds.includes(Number(m.parent_category_id)))
    : adminMissingProductsCache;

  if (badge) badge.textContent = `${filteredMissing.length} sản phẩm`;
  if (!tbody) return;

  if (filteredMissing.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-emerald-600 font-semibold">Không có sản phẩm thiếu ảnh trong phạm vi lọc hiện tại!</td></tr>';
    return;
  }

  tbody.innerHTML = filteredMissing.map(m => `
    <tr class="hover:bg-stone-50">
      <td class="py-2.5 px-4 font-mono font-bold text-stone-800">${escapeHtml(m.prd_code)} <span class="text-stone-400">/ ${escapeHtml(m.sku)}</span></td>
      <td class="py-2.5 px-4 font-semibold text-stone-900">${escapeHtml(m.name)}</td>
      <td class="py-2.5 px-4 text-stone-500">
        <div>${escapeHtml(m.product_type_name || m.product_type_code || '--')}</div>
        ${m.category_name ? `<div class="text-[10px] text-stone-400">${escapeHtml(m.category_name)}</div>` : ''}
      </td>
      <td class="py-2.5 px-4 text-center">${m.has_main ? '<span class="text-emerald-600 font-bold">Có</span>' : '<span class="text-rose-600 font-bold">Thiếu</span>'}</td>
      <td class="py-2.5 px-4 text-center"><span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-bold">${m.detail_count}/3+</span></td>
      <td class="py-2.5 px-4 text-right">
        <button type="button" onclick="openBulkImageUploadModal(${m.product_id})" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[11px] font-bold">
          + Tải ảnh
        </button>
      </td>
    </tr>
  `).join('');
}

async function openBulkImageUploadModal(preselectProductId = null) {
  await populateImageProductDropdowns();
  const modal = document.getElementById('bulkImageUploadModal');
  if (!modal) return;
  const sel = document.getElementById('bulkImgProdSelect');
  if (sel && preselectProductId) sel.value = String(preselectProductId);
  const fileIn = document.getElementById('bulkImgFilesInput');
  if (fileIn) fileIn.value = '';
  const prev = document.getElementById('bulkImgPreviewWrap');
  if (prev) prev.innerHTML = '';
  modal.classList.remove('hidden');
}

function closeBulkImageUploadModal() {
  const modal = document.getElementById('bulkImageUploadModal');
  if (modal) modal.classList.add('hidden');
}

function previewBulkSelectedImages(files) {
  const wrap = document.getElementById('bulkImgPreviewWrap');
  if (!wrap) return;
  wrap.innerHTML = '';
  Array.from(files || []).slice(0, 10).forEach(f => {
    const url = URL.createObjectURL(f);
    const box = document.createElement('div');
    box.className = 'aspect-square rounded-xl overflow-hidden border border-stone-200 bg-stone-50';
    box.innerHTML = `<img src="${url}" class="w-full h-full object-cover" />`;
    wrap.appendChild(box);
  });
}

async function handleBulkImageUploadSubmit(e) {
  e.preventDefault();
  const pid = document.getElementById('bulkImgProdSelect')?.value;
  const files = document.getElementById('bulkImgFilesInput')?.files;
  if (!pid || !files || files.length === 0) {
    showAdminToast('Vui lòng chọn sản phẩm và ít nhất 1 tệp ảnh.', 'warning');
    return;
  }

  const fd = new FormData();
  fd.append('product_id', pid);
  fd.append('image_type', document.getElementById('bulkImgTypeSelect')?.value || 'detail');
  fd.append('source_platform', document.getElementById('bulkImgPlatform')?.value || 'local_upload');
  fd.append('author', document.getElementById('bulkImgAuthor')?.value.trim() || '');
  fd.append('source_url', document.getElementById('bulkImgSourceUrl')?.value.trim() || '');
  fd.append('license_info', document.getElementById('bulkImgLicenseInfo')?.value.trim() || '');
  fd.append('license_verified', document.getElementById('bulkImgLicenseVerified')?.checked ? '1' : '0');
  Array.from(files).forEach(f => fd.append('images[]', f));

  const btn = document.getElementById('bulkImgSubmitBtn');
  if (btn) btn.disabled = true;
  try {
    const res = await fetch('../api/admin/images.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (!json.success) {
      showAdminToast(json.message || 'Lỗi tải ảnh lên.', 'error');
      return;
    }
    showAdminToast(json.message || 'Đã lưu ảnh thành công!', 'success');
    if (Array.isArray(json.dup_warnings) && json.dup_warnings.length > 0) {
      showAdminToast('Cảnh báo trùng ảnh: ' + json.dup_warnings[0], 'warning');
    }
    closeBulkImageUploadModal();
    loadAdminImagesLibrary();
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ khi tải ảnh.', 'error');
  } finally {
    if (btn) btn.disabled = false;
  }
}

function openEditImageMetaModal(imgId) {
  const img = adminImagesCache.find(i => Number(i.id) === Number(imgId));
  if (!img) return;
  document.getElementById('editImgId').value = img.id;
  document.getElementById('editImgPreview').src = resolveAdminImgSrc(img.thumbnail_path || img.image_path);
  document.getElementById('editImgPathText').textContent = img.image_path;
  document.getElementById('editImgSpecsText').textContent = `${img.prd_code} • ${img.width || '--'}x${img.height || '--'} • ${img.mime_type || ''}`;
  document.getElementById('editImgType').value = img.image_type || 'detail';
  document.getElementById('editImgSortOrder').value = img.sort_order || 1;
  document.getElementById('editImgAlt').value = img.alt_text || '';
  document.getElementById('editImgPlatform').value = img.source_platform || 'unknown';
  document.getElementById('editImgAuthor').value = img.author || '';
  document.getElementById('editImgSourceUrl').value = img.source_url || '';
  document.getElementById('editImgLicenseInfo').value = img.license_info || '';
  document.getElementById('editImgLicenseVerified').checked = Number(img.license_verified) === 1;
  document.getElementById('editImgIsPrimary').checked = Number(img.is_primary) === 1;
  const repIn = document.getElementById('editImgReplaceFile');
  if (repIn) repIn.value = '';
  document.getElementById('editImageMetaModal')?.classList.remove('hidden');
}

function closeEditImageMetaModal() {
  document.getElementById('editImageMetaModal')?.classList.add('hidden');
}

async function handleEditImageMetaSubmit(e) {
  e.preventDefault();
  const id = Number(document.getElementById('editImgId')?.value || 0);
  if (!id) return;

  const replaceFile = document.getElementById('editImgReplaceFile')?.files?.[0];
  try {
    if (replaceFile) {
      const fd = new FormData();
      fd.append('replace_image_id', String(id));
      fd.append('image_type', document.getElementById('editImgType').value);
      fd.append('alt_text', document.getElementById('editImgAlt').value.trim());
      fd.append('source_platform', document.getElementById('editImgPlatform').value);
      fd.append('author', document.getElementById('editImgAuthor').value.trim());
      fd.append('source_url', document.getElementById('editImgSourceUrl').value.trim());
      fd.append('license_info', document.getElementById('editImgLicenseInfo').value.trim());
      fd.append('license_verified', document.getElementById('editImgLicenseVerified').checked ? '1' : '0');
      fd.append('image', replaceFile);
      const rUp = await fetch('../api/admin/images.php', { method: 'POST', body: fd });
      const jUp = await rUp.json();
      if (!jUp.success) {
        showAdminToast(jUp.message || 'Lỗi thay thế ảnh.', 'error');
        return;
      }
    }

    const res = await fetch(`../api/admin/images.php?id=${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id,
        image_type: document.getElementById('editImgType').value,
        sort_order: Number(document.getElementById('editImgSortOrder').value || 1),
        alt_text: document.getElementById('editImgAlt').value.trim(),
        source_platform: document.getElementById('editImgPlatform').value,
        author: document.getElementById('editImgAuthor').value.trim(),
        source_url: document.getElementById('editImgSourceUrl').value.trim(),
        license_info: document.getElementById('editImgLicenseInfo').value.trim(),
        license_verified: document.getElementById('editImgLicenseVerified').checked ? 1 : 0,
        is_primary: document.getElementById('editImgIsPrimary').checked ? 1 : 0,
      })
    });
    const json = await res.json();
    if (!json.success) {
      showAdminToast(json.message || 'Không thể cập nhật thông tin ảnh.', 'error');
      return;
    }
    showAdminToast('Đã cập nhật hình ảnh & bản quyền!', 'success');
    closeEditImageMetaModal();
    loadAdminImagesLibrary();
  } catch (err) {
    showAdminToast('Lỗi kết nối khi cập nhật hình ảnh.', 'error');
  }
}

async function setAdminImagePrimary(imgId) {
  try {
    const res = await fetch(`../api/admin/images.php?id=${imgId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: imgId, action: 'set_primary' })
    });
    const json = await res.json();
    if (!json.success) {
      showAdminToast(json.message || 'Không thể đặt ảnh đại diện.', 'error');
      return;
    }
    showAdminToast(json.message, 'success');
    loadAdminImagesLibrary();
  } catch (e) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function deleteAdminImage(imgId) {
  try {
    let res = await fetch(`../api/admin/images.php?id=${imgId}`, { method: 'DELETE' });
    let json = await res.json();
    if (res.status === 409 && json.requires_confirmation) {
      if (!confirm(`${json.message}\n\nBạn có chắc chắn muốn tiếp tục xóa?`)) return;
      res = await fetch(`../api/admin/images.php?id=${imgId}&confirm_delete=1`, { method: 'DELETE' });
      json = await res.json();
    }
    if (!json.success) {
      showAdminToast(json.message || 'Không thể xóa ảnh.', 'error');
      return;
    }
    showAdminToast(json.message, 'success');
    loadAdminImagesLibrary();
  } catch (e) {
    showAdminToast('Lỗi kết nối khi xóa ảnh.', 'error');
  }
}

async function syncImagesManifest() {
  try {
    const res = await fetch('../api/admin/images.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'export_manifest' })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(`Đã đồng bộ manifest JSON (${json.metadata?.total_images ?? 0} ảnh / ${json.metadata?.total_products ?? 0} SP)!`, 'success');
    } else {
      showAdminToast(json.message || 'Lỗi đồng bộ manifest.', 'error');
    }
  } catch (e) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

