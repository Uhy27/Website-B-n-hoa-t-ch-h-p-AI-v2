/**
 * Bloomora Admin - Module Loại Sản phẩm & Thuộc tính Động
 */

// ==========================================================================
// 5B. PHÂN HỆ QUẢN LÝ LOẠI SẢN PHẨM & THUỘC TÍNH ĐỘNG
// ==========================================================================
const ATTR_GROUP_LABELS = {
  floral: 'Hoa & Thành phần',
  appearance: 'Màu sắc & Kiểu dáng',
  packaging: 'Bao bì & Phụ kiện',
  specification: 'Kích thước & Thông số',
  variant: 'Quy cách & Biến thể',
  policy: 'Chính sách & Nội dung',
  general: 'Nhóm chung'
};

let currentProductTypeSubTab = 'attributes';
let selectedMappingTypeId = null;
let mappingDraftRows = [];
let modalAttrOptionsState = [];
let attrCodeManuallyEdited = false;

function switchProductTypeSubTab(tab) {
  currentProductTypeSubTab = tab;
  const isAttrs = tab === 'attributes';
  const isMapping = tab === 'mapping';
  const isTypes = tab === 'types';

  document.getElementById('attributesPanel')?.classList.toggle('hidden', !isAttrs);
  document.getElementById('typeMappingPanel')?.classList.toggle('hidden', !isMapping);
  document.getElementById('productTypesPanel')?.classList.toggle('hidden', !isTypes);

  const activeCls = 'px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm flex items-center space-x-1.5';
  const idleCls = 'px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5';
  if (document.getElementById('btnSubTabAttrs')) document.getElementById('btnSubTabAttrs').className = isAttrs ? activeCls : idleCls;
  if (document.getElementById('btnSubTabMapping')) document.getElementById('btnSubTabMapping').className = isMapping ? activeCls : idleCls;
  if (document.getElementById('btnSubTabTypes')) document.getElementById('btnSubTabTypes').className = isTypes ? activeCls : idleCls;

  if (isMapping) {
    renderTypeMappingPanel();
  }
}

async function loadProductTypesAndAttributes() {
  try {
    const [resT, resA] = await Promise.all([
      fetch('../api/admin/product_types.php'),
      fetch('../api/admin/attributes.php')
    ]);
    const jsonT = await resT.json();
    const jsonA = await resA.json();
    if (jsonT.success) currentProductTypes = jsonT.data || [];
    if (jsonA.success) currentAllAttributes = jsonA.data || [];
    renderProductTypesTable();
    renderAttributesTable();
    if (!selectedMappingTypeId && currentProductTypes.length > 0) {
      selectedMappingTypeId = currentProductTypes[0].id;
    }
    if (currentProductTypeSubTab === 'mapping') {
      renderTypeMappingPanel();
    }
  } catch (e) {
    showAdminToast('Không thể tải dữ liệu loại sản phẩm & thuộc tính.', 'error');
  }
}

function openTypeMappingForType(typeId) {
  selectedMappingTypeId = parseInt(typeId, 10);
  mappingDraftRows = [];
  switchProductTypeSubTab('mapping');
}

function renderProductTypesTable() {
  const tbody = document.getElementById('productTypesTableBody');
  if (!tbody) return;
  if (currentProductTypes.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-stone-400">Chưa có loại sản phẩm nào.</td></tr>`;
    return;
  }
  tbody.innerHTML = currentProductTypes.map(t => {
    const chips = (t.attributes || []).slice(0, 6).map(a =>
      `<span class="inline-block px-1.5 py-0.5 ${a.is_variant == 1 ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-stone-100 text-stone-700'} rounded text-[10px] mr-1 mb-1">${escapeHtml(a.name)}${a.is_required == 1 ? '<span class="text-rose-600">*</span>' : ''}</span>`
    ).join('') + ((t.attributes || []).length > 6 ? `<span class="text-[10px] text-stone-400">+${t.attributes.length - 6} khác</span>` : '');
    const isActive = t.status === 'active';
    return `
      <tr class="hover:bg-stone-50">
        <td class="py-3 px-4">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i class="ph ${escapeHtml(t.icon || 'ph-flower-lotus')}"></i></div>
            <div><strong class="text-stone-900">${escapeHtml(t.name)}</strong><p class="text-[10px] text-stone-400 line-clamp-1">${escapeHtml(t.description || '')}</p></div>
          </div>
        </td>
        <td class="py-3 px-4 font-mono text-[11px] text-stone-600">${escapeHtml(t.code)}<span class="block text-stone-400">/${escapeHtml(t.slug)}</span></td>
        <td class="py-3 px-4 max-w-xs">${chips || '<span class="text-stone-400 italic">Chưa gán thuộc tính</span>'}</td>
        <td class="py-3 px-4 text-center font-bold text-stone-800">${t.total_product_count || 0}</td>
        <td class="py-3 px-4 font-mono">${t.sort_order}</td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600'}">${isActive ? 'Hiển thị' : 'Đang ẩn'}</span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openTypeMappingForType(${t.id})" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] font-semibold">Gán Thuộc Tính</button>
          <button onclick="openProductTypeModal(${t.id})" class="px-2.5 py-1 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-lg text-[11px] font-semibold">Sửa</button>
          <button onclick="toggleProductTypeStatus(${t.id}, '${t.status}')" class="p-1.5 hover:bg-amber-50 text-amber-600 rounded-lg" title="${isActive ? 'Ẩn loại' : 'Hiện loại'}"><i class="ph ${isActive ? 'ph-eye-slash' : 'ph-eye'}"></i></button>
          <button onclick="deleteProductType(${t.id}, '${escapeHtml(t.name).replace(/'/g, "\\'")}', ${t.total_product_count || 0})" class="p-1.5 hover:bg-rose-100 text-rose-600 rounded-lg" title="Xóa an toàn"><i class="ph ph-trash"></i></button>
        </td>
      </tr>
    `;
  }).join('');
}

// ---------- C. GÁN THUỘC TÍNH CHO TỪNG LOẠI SẢN PHẨM ----------
function renderTypeMappingPanel() {
  const listEl = document.getElementById('mappingTypesList');
  if (!listEl) return;

  if (currentProductTypes.length === 0) {
    listEl.innerHTML = `<div class="p-4 text-xs text-stone-400 text-center">Chưa có loại sản phẩm nào.</div>`;
    return;
  }
  if (!selectedMappingTypeId || !currentProductTypes.some(t => t.id == selectedMappingTypeId)) {
    selectedMappingTypeId = currentProductTypes[0].id;
  }

  const selType = currentProductTypes.find(t => t.id == selectedMappingTypeId);
  if (document.getElementById('mappingSelectedTypeName')) {
    document.getElementById('mappingSelectedTypeName').textContent = selType ? selType.name : '--';
  }

  // Nạp lại bản nháp theo loại đang chọn
  mappingDraftRows = (selType?.attributes || []).map((a, idx) => ({
    attribute_id: Number(a.id),
    name: a.name,
    code: a.code,
    data_type: a.data_type,
    options: a.options || [],
    is_required: Number(a.is_required) === 1 ? 1 : 0,
    is_filterable: Number(a.type_filterable ?? a.is_filterable) === 1 ? 1 : 0,
    is_variant: Number(a.is_variant) === 1 ? 1 : 0,
    is_visible: Number(a.is_visible) === 1 ? 1 : 0,
    sort_order: Number(a.sort_order ?? (idx + 1)),
    default_value: a.default_value || ''
  }));

  listEl.innerHTML = currentProductTypes.map(t => {
    const active = t.id == selectedMappingTypeId;
    return `
      <button type="button" onclick="selectedMappingTypeId=${t.id}; renderTypeMappingPanel();"
        class="w-full text-left px-3 py-2.5 rounded-xl flex items-center justify-between gap-2 transition ${active ? 'bg-rose-50 text-rose-900 border border-rose-200 font-bold' : 'hover:bg-stone-50 text-stone-700 border border-transparent'}">
        <div class="min-w-0">
          <div class="text-xs truncate">${escapeHtml(t.name)}</div>
          <div class="text-[10px] text-stone-400 font-mono">${escapeHtml(t.code)} • ${t.total_product_count || 0} SP</div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${active ? 'bg-rose-600 text-white' : 'bg-stone-100 text-stone-600'}">${(t.attributes || []).length}</span>
      </button>
    `;
  }).join('');

  renderMappingAttributesTable();
}

function renderMappingAttributesTable() {
  const tbody = document.getElementById('mappingAttributesTableBody');
  const addSel = document.getElementById('mappingAddAttrSelect');
  if (!tbody) return;

  mappingDraftRows.sort((a, b) => Number(a.sort_order) - Number(b.sort_order));
  const assignedIds = new Set(mappingDraftRows.map(r => Number(r.attribute_id)));

  if (addSel) {
    const available = currentAllAttributes.filter(a => Number(a.is_active) === 1 && !assignedIds.has(Number(a.id)));
    addSel.innerHTML = `<option value="">-- Chọn thuộc tính để gắn (${available.length} khả dụng) --</option>` +
      available.map(a => `<option value="${a.id}">${escapeHtml(a.name)} [${escapeHtml(a.code)}] (${escapeHtml(String(a.data_type).toUpperCase())})</option>`).join('');
  }

  if (mappingDraftRows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-stone-400">Loại sản phẩm này chưa có thuộc tính nào. Hãy chọn thuộc tính phía trên để gắn.</td></tr>`;
    return;
  }

  tbody.innerHTML = mappingDraftRows.map((row, idx) => {
    let defaultInputHtml = `<input type="text" value="${escapeHtml(row.default_value || '')}" oninput="mappingDraftRows[${idx}].default_value=this.value" placeholder="Mặc định..." class="w-32 bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 text-[11px]" />`;
    if ((row.data_type === 'select' || row.data_type === 'color') && Array.isArray(row.options) && row.options.length > 0) {
      defaultInputHtml = `
        <select onchange="mappingDraftRows[${idx}].default_value=this.value" class="w-32 bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 text-[11px]">
          <option value="">-- Không --</option>
          ${row.options.map(o => `<option value="${escapeHtml(o.option_value)}" ${row.default_value === o.option_value ? 'selected' : ''}>${escapeHtml(o.option_label)}</option>`).join('')}
        </select>`;
    } else if (row.data_type === 'boolean') {
      defaultInputHtml = `
        <select onchange="mappingDraftRows[${idx}].default_value=this.value" class="w-24 bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 text-[11px]">
          <option value="">-- Không --</option>
          <option value="1" ${row.default_value === '1' ? 'selected' : ''}>Có</option>
          <option value="0" ${row.default_value === '0' ? 'selected' : ''}>Không</option>
        </select>`;
    }

    return `
      <tr class="hover:bg-stone-50/80">
        <td class="py-2.5 px-3">
          <div class="flex items-center gap-1">
            <input type="number" min="0" value="${row.sort_order}" onchange="mappingDraftRows[${idx}].sort_order=parseInt(this.value||'0',10); renderMappingAttributesTable();" class="w-12 bg-stone-50 border border-stone-200 rounded px-1.5 py-1 text-center font-mono text-[11px]" />
            <div class="flex flex-col">
              <button type="button" onclick="moveMappingRow(${idx}, -1)" ${idx === 0 ? 'disabled' : ''} class="text-stone-400 hover:text-stone-900 disabled:opacity-30 leading-none"><i class="ph ph-caret-up"></i></button>
              <button type="button" onclick="moveMappingRow(${idx}, 1)" ${idx === mappingDraftRows.length - 1 ? 'disabled' : ''} class="text-stone-400 hover:text-stone-900 disabled:opacity-30 leading-none"><i class="ph ph-caret-down"></i></button>
            </div>
          </div>
        </td>
        <td class="py-2.5 px-3">
          <strong class="text-stone-900 block">${escapeHtml(row.name)}</strong>
          <span class="font-mono text-[10px] text-stone-400">${escapeHtml(row.code)} • ${escapeHtml(String(row.data_type).toUpperCase())}</span>
        </td>
        <td class="py-2.5 px-3 text-center"><input type="checkbox" ${row.is_required == 1 ? 'checked' : ''} onchange="mappingDraftRows[${idx}].is_required=this.checked?1:0" class="w-4 h-4 rounded text-rose-600" /></td>
        <td class="py-2.5 px-3 text-center"><input type="checkbox" ${row.is_filterable == 1 ? 'checked' : ''} onchange="mappingDraftRows[${idx}].is_filterable=this.checked?1:0" class="w-4 h-4 rounded text-rose-600" /></td>
        <td class="py-2.5 px-3 text-center"><input type="checkbox" ${row.is_variant == 1 ? 'checked' : ''} onchange="mappingDraftRows[${idx}].is_variant=this.checked?1:0" class="w-4 h-4 rounded text-purple-600" /></td>
        <td class="py-2.5 px-3 text-center"><input type="checkbox" ${row.is_visible == 1 ? 'checked' : ''} onchange="mappingDraftRows[${idx}].is_visible=this.checked?1:0" class="w-4 h-4 rounded text-emerald-600" /></td>
        <td class="py-2.5 px-3">${defaultInputHtml}</td>
        <td class="py-2.5 px-3 text-right">
          <button type="button" onclick="removeAttrFromMapping(${idx})" aria-label="Gỡ thuộc tính" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg"><i class="ph ph-x"></i></button>
        </td>
      </tr>
    `;
  }).join('');
}

function moveMappingRow(idx, dir) {
  const target = idx + dir;
  if (target < 0 || target >= mappingDraftRows.length) return;
  const tmp = mappingDraftRows[idx];
  mappingDraftRows[idx] = mappingDraftRows[target];
  mappingDraftRows[target] = tmp;
  mappingDraftRows.forEach((r, i) => { r.sort_order = i + 1; });
  renderMappingAttributesTable();
}

function addAttrToSelectedTypeMapping() {
  const sel = document.getElementById('mappingAddAttrSelect');
  const aid = parseInt(sel?.value || '0', 10);
  if (!aid) return;
  const attr = currentAllAttributes.find(a => Number(a.id) === aid);
  if (!attr) return;
  if (mappingDraftRows.some(r => Number(r.attribute_id) === aid)) return;

  mappingDraftRows.push({
    attribute_id: aid,
    name: attr.name,
    code: attr.code,
    data_type: attr.data_type,
    options: attr.options || [],
    is_required: 0,
    is_filterable: Number(attr.is_filterable) === 1 ? 1 : 0,
    is_variant: attr.attribute_group === 'variant' ? 1 : 0,
    is_visible: 1,
    sort_order: mappingDraftRows.length + 1,
    default_value: ''
  });
  renderMappingAttributesTable();
}

function removeAttrFromMapping(idx) {
  mappingDraftRows.splice(idx, 1);
  mappingDraftRows.forEach((r, i) => { r.sort_order = i + 1; });
  renderMappingAttributesTable();
}

async function saveTypeMappingConfig(confirmRemoveUsed = false) {
  if (!selectedMappingTypeId) return;
  const btn = document.getElementById('mappingSaveBtn');
  if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu...'; }
  try {
    const res = await fetch(`../api/admin/product_types.php?id=${selectedMappingTypeId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        mapping_only: 1,
        confirm_remove_used: confirmRemoveUsed ? 1 : 0,
        attributes: mappingDraftRows.map((r, i) => ({
          attribute_id: r.attribute_id,
          is_required: r.is_required ? 1 : 0,
          is_filterable: r.is_filterable ? 1 : 0,
          is_variant: r.is_variant ? 1 : 0,
          is_visible: r.is_visible ? 1 : 0,
          sort_order: Number(r.sort_order || (i + 1)),
          default_value: r.default_value || ''
        }))
      })
    });
    const json = await res.json();
    if (res.status === 409 && json.code === 'ATTRIBUTES_IN_USE') {
      if (confirm(json.message)) {
        return saveTypeMappingConfig(true);
      }
      return;
    }
    if (json.success) {
      showAdminToast('Đã lưu cấu hình thuộc tính cho loại sản phẩm!');
      await loadProductTypesAndAttributes();
      renderTypeMappingPanel();
    } else {
      showAdminToast(json.message || 'Lỗi lưu cấu hình.', 'error');
    }
  } catch (e) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = 'Lưu Cấu Hình Loại SP'; }
  }
}

function openProductTypeModal(typeId = null) {
  showFormAlert('ptFormAlert', '');
  const t = typeId ? currentProductTypes.find(x => x.id == typeId) : null;
  document.getElementById('ptModalTitle').textContent = t ? `Cấu Hình Loại: ${t.name}` : 'Thêm Loại Sản Phẩm Mới';
  document.getElementById('ptEditId').value = t ? t.id : '';
  document.getElementById('ptName').value = t ? t.name : '';
  document.getElementById('ptCode').value = t ? t.code : '';
  document.getElementById('ptCode').readOnly = Boolean(t);
  document.getElementById('ptIcon').value = t ? (t.icon || 'ph-flower-lotus') : 'ph-flower-lotus';
  document.getElementById('ptSortOrder').value = t ? (t.sort_order ?? 1) : (currentProductTypes.length + 1);
  document.getElementById('ptStatus').value = t ? (t.status || 'active') : 'active';
  document.getElementById('ptDesc').value = t ? (t.description || '') : '';

  const assignedMap = {};
  if (t && Array.isArray(t.attributes)) {
    t.attributes.forEach(a => { assignedMap[a.id] = a; });
  }

  const listBox = document.getElementById('ptAttributesAssignList');
  listBox.innerHTML = currentAllAttributes.map(a => {
    const link = assignedMap[a.id] || null;
    return `
      <div class="flex flex-wrap items-center justify-between gap-2 py-1.5 px-2 hover:bg-white rounded-lg" data-pt-attr-id="${a.id}">
        <label class="flex items-center gap-2 cursor-pointer min-w-[180px]">
          <input type="checkbox" class="pt-attr-chk rounded text-rose-600" ${link ? 'checked' : ''} />
          <span class="font-semibold text-stone-800">${escapeHtml(a.name)}</span>
          <span class="text-[10px] font-mono text-stone-400">(${escapeHtml(a.data_type)})</span>
        </label>
        <div class="flex items-center flex-wrap gap-2.5 text-[11px]">
          <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" class="pt-attr-req rounded text-rose-600" ${link && link.is_required == 1 ? 'checked' : ''} /><span>Bắt buộc</span></label>
          <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" class="pt-attr-filt rounded text-rose-600" ${link ? (link.type_filterable == 1 ? 'checked' : '') : (a.is_filterable == 1 ? 'checked' : '')} /><span>Lọc Client</span></label>
          <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" class="pt-attr-var rounded text-purple-600" ${link && link.is_variant == 1 ? 'checked' : ''} /><span>Biến thể</span></label>
          <label class="flex items-center gap-1 cursor-pointer"><input type="checkbox" class="pt-attr-vis rounded text-rose-600" ${!link || link.is_visible == 1 ? 'checked' : ''} /><span>Hiện SP</span></label>
          <input type="number" min="0" value="${link ? (link.sort_order ?? 1) : 99}" class="pt-attr-sort w-12 bg-white border border-stone-300 rounded px-1.5 py-0.5 text-center" title="Thứ tự" />
        </div>
      </div>
    `;
  }).join('');

  document.getElementById('productTypeModal').classList.remove('hidden');
}

function closeProductTypeModal() {
  document.getElementById('productTypeModal').classList.add('hidden');
}

async function handleProductTypeSubmit(e, confirmRemoveUsed = false) {
  if (e) e.preventDefault();
  const id = document.getElementById('ptEditId').value;
  const isEdit = id !== '';
  const attrs = [];
  document.querySelectorAll('#ptAttributesAssignList [data-pt-attr-id]').forEach(row => {
    if (row.querySelector('.pt-attr-chk')?.checked) {
      attrs.push({
        attribute_id: parseInt(row.getAttribute('data-pt-attr-id'), 10),
        is_required: row.querySelector('.pt-attr-req')?.checked ? 1 : 0,
        is_filterable: row.querySelector('.pt-attr-filt')?.checked ? 1 : 0,
        is_variant: row.querySelector('.pt-attr-var')?.checked ? 1 : 0,
        is_visible: row.querySelector('.pt-attr-vis')?.checked ? 1 : 0,
        sort_order: parseInt(row.querySelector('.pt-attr-sort')?.value || '99', 10),
      });
    }
  });
  attrs.sort((a, b) => a.sort_order - b.sort_order);

  const payload = {
    name: document.getElementById('ptName').value.trim(),
    code: document.getElementById('ptCode').value.trim(),
    icon: document.getElementById('ptIcon').value.trim(),
    sort_order: parseInt(document.getElementById('ptSortOrder').value || '0', 10),
    status: document.getElementById('ptStatus').value,
    description: document.getElementById('ptDesc').value.trim(),
    attributes: attrs,
    confirm_remove_used: confirmRemoveUsed ? 1 : 0
  };

  try {
    const res = await fetch(isEdit ? `../api/admin/product_types.php?id=${id}` : '../api/admin/product_types.php', {
      method: isEdit ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (res.status === 409 && json.code === 'ATTRIBUTES_IN_USE') {
      if (confirm(json.message)) {
        return handleProductTypeSubmit(null, true);
      }
      return;
    }
    if (json.success) {
      showAdminToast(json.message);
      closeProductTypeModal();
      loadProductTypesAndAttributes();
    } else {
      showFormAlert('ptFormAlert', json.message || 'Lỗi lưu loại sản phẩm.');
    }
  } catch (err) {
    showFormAlert('ptFormAlert', 'Lỗi kết nối.');
  }
}

async function toggleProductTypeStatus(id, curStatus) {
  const newStatus = curStatus === 'active' ? 'hidden' : 'active';
  const res = await fetch(`../api/admin/product_types.php?id=${id}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ status: newStatus })
  });
  const json = await res.json();
  if (json.success) { showAdminToast(json.message); loadProductTypesAndAttributes(); }
}

async function deleteProductType(id, name, prodCount) {
  let url = `../api/admin/product_types.php?id=${id}`;
  if (prodCount > 0) {
    const others = currentProductTypes.filter(t => t.id != id).map(t => `${t.id}: ${t.name}`).join('\n');
    const targetId = prompt(`Loại "${name}" đang có ${prodCount} sản phẩm sử dụng.\nNhập ID loại sản phẩm muốn chuyển sản phẩm sang trước khi xóa:\n${others}`);
    if (!targetId) return;
    url += `&reassign_to_type_id=${encodeURIComponent(targetId.trim())}`;
  } else if (!confirm(`Xác nhận xóa loại sản phẩm "${name}"?`)) {
    return;
  }
  const res = await fetch(url, { method: 'DELETE' });
  const json = await res.json();
  if (json.success) { showAdminToast(json.message); loadProductTypesAndAttributes(); }
  else showAdminToast(json.message || 'Không thể xóa.', 'error');
}

// ---------- A. DANH SÁCH THUỘC TÍNH & B. CHI TIẾT / QUẢN LÝ GIÁ TRỊ ----------
function renderAttributesTable() {
  const tbody = document.getElementById('attributesTableBody');
  if (!tbody) return;
  const q = (document.getElementById('attrSearchInput')?.value || '').trim().toLowerCase();
  const grpFilter = document.getElementById('attrGroupFilter')?.value || 'all';
  const typeFilter = document.getElementById('attrTypeFilter')?.value || 'all';
  const statusFilter = document.getElementById('attrStatusFilter')?.value || 'all';

  const list = currentAllAttributes.filter(a => {
    const matchQ = !q || a.name.toLowerCase().includes(q) || a.code.toLowerCase().includes(q) || (a.description || '').toLowerCase().includes(q);
    const matchGrp = grpFilter === 'all' || (a.attribute_group || 'general') === grpFilter;
    const matchType = typeFilter === 'all' || a.data_type === typeFilter;
    const matchStatus = statusFilter === 'all' || (statusFilter === 'active' ? a.is_active == 1 : a.is_active != 1);
    return matchQ && matchGrp && matchType && matchStatus;
  });

  if (list.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-stone-400">Không tìm thấy thuộc tính phù hợp.</td></tr>`;
    return;
  }
  tbody.innerHTML = list.map(a => {
    const grpLabel = ATTR_GROUP_LABELS[a.attribute_group || 'general'] || a.attribute_group || 'Chung';
    const optPreview = (a.options || []).slice(0, 4).map(o =>
      `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-stone-50 border border-stone-200 rounded text-[10px] mr-1 mb-0.5">
        ${o.color_hex ? `<span class="w-2.5 h-2.5 rounded-full border border-stone-300" style="background:${escapeHtml(o.color_hex)}"></span>` : ''}
        <span>${escapeHtml(o.option_label)}</span>
      </span>`
    ).join('') + ((a.options || []).length > 4 ? `<span class="text-[10px] text-stone-400">+${a.options.length - 4}</span>` : '');
    const active = Number(a.is_active) === 1;

    return `
      <tr class="hover:bg-stone-50">
        <td class="py-3 px-4">
          <strong class="text-stone-900 block">${escapeHtml(a.name)}</strong>
          <span class="font-mono text-[10px] text-stone-400">${escapeHtml(a.code)} • TT: ${a.sort_order ?? 0}</span>
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded bg-stone-100 font-mono text-[10px] font-bold text-stone-800 uppercase">${escapeHtml(a.data_type)}</span>
          <span class="block text-[10px] text-stone-400 mt-1">${escapeHtml(grpLabel)}</span>
        </td>
        <td class="py-3 px-4 max-w-xs">
          ${a.unit ? `<div class="text-[10px] text-stone-500 mb-0.5">Đơn vị: <strong>${escapeHtml(a.unit)}</strong></div>` : ''}
          ${(a.options || []).length > 0 ? `<div>${optPreview}</div>` : '<span class="text-[10px] text-stone-400 italic">Nhập trực tiếp</span>'}
        </td>
        <td class="py-3 px-4 text-center">
          <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold text-[11px]">${a.types_count || 0} loại</span>
        </td>
        <td class="py-3 px-4 text-center font-mono font-semibold">${a.values_count || 0}</td>
        <td class="py-3 px-4 text-center">
          <button type="button" onclick="toggleAttributeActive(${a.id}, ${active ? 1 : 0})"
            class="px-2 py-0.5 rounded-full text-[10px] font-bold transition ${active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-stone-200 text-stone-600 hover:bg-stone-300'}">
            ${active ? 'Hoạt động' : 'Đang tắt'}
          </button>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openAttributeModal(${a.id})" class="px-2.5 py-1 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-lg text-[11px] font-semibold">Chi tiết / Sửa</button>
          <button onclick="deleteAttribute(${a.id}, '${escapeHtml(a.name).replace(/'/g, "\\'")}', ${a.values_count || 0})" aria-label="Xóa thuộc tính" class="p-1.5 hover:bg-rose-100 text-rose-600 rounded-lg"><i class="ph ph-trash"></i></button>
        </td>
      </tr>
    `;
  }).join('');
}

function slugifyAttrKeyClient(text) {
  return String(text || '')
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd').replace(/Đ/g, 'D')
    .toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
}

function onAttributeNameInput() {
  const id = document.getElementById('attrEditId')?.value;
  if (id || attrCodeManuallyEdited) return;
  const nameEl = document.getElementById('attrName');
  const codeEl = document.getElementById('attrCode');
  if (nameEl && codeEl) codeEl.value = slugifyAttrKeyClient(nameEl.value);
}

function toggleAttrOptionsBlock() {
  const dt = document.getElementById('attrDataType')?.value;
  const showOpts = dt === 'select' || dt === 'multi_select' || dt === 'color';
  document.getElementById('attrOptionsBlock')?.classList.toggle('hidden', !showOpts);
  if (showOpts) {
    if (modalAttrOptionsState.length === 0) {
      addAttrOptionRow();
    } else {
      renderAttrOptionsRows();
    }
  }
}

function addAttrOptionRow() {
  modalAttrOptionsState.push({
    option_label: '',
    option_value: '',
    color_hex: document.getElementById('attrDataType')?.value === 'color' ? '#E11D48' : '',
    sort_order: modalAttrOptionsState.length + 1
  });
  renderAttrOptionsRows();
}

function removeAttrOptionRow(idx) {
  modalAttrOptionsState.splice(idx, 1);
  renderAttrOptionsRows();
}

function renderAttrOptionsRows() {
  const box = document.getElementById('attrOptionsRowsList');
  if (!box) return;
  const dt = document.getElementById('attrDataType')?.value || 'select';
  const isColorType = dt === 'color' || document.getElementById('attrCode')?.value === 'dominant_color';

  if (modalAttrOptionsState.length === 0) {
    box.innerHTML = `<div class="text-stone-400 italic text-[11px] py-2">Chưa có giá trị nào. Nhấn "+ Thêm Giá Trị" để thêm.</div>`;
    return;
  }

  box.innerHTML = modalAttrOptionsState.map((opt, idx) => `
    <div class="grid grid-cols-12 gap-2 items-center bg-white p-2 rounded-xl border border-stone-200">
      <div class="${isColorType ? 'col-span-4' : 'col-span-5'}">
        <input type="text" value="${escapeHtml(opt.option_label || '')}" placeholder="Tên hiển thị (VD: Hồng, Size M)"
          oninput="modalAttrOptionsState[${idx}].option_label=this.value; if(!modalAttrOptionsState[${idx}]._customVal){modalAttrOptionsState[${idx}].option_value=slugifyAttrKeyClient(this.value).replace(/_/g,'-'); const vEl=document.getElementById('attrOptVal_${idx}'); if(vEl)vEl.value=modalAttrOptionsState[${idx}].option_value;}"
          class="w-full bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 text-xs" />
      </div>
      <div class="${isColorType ? 'col-span-3' : 'col-span-4'}">
        <input id="attrOptVal_${idx}" type="text" value="${escapeHtml(opt.option_value || '')}" placeholder="Mã (VD: hong)"
          oninput="modalAttrOptionsState[${idx}].option_value=this.value; modalAttrOptionsState[${idx}]._customVal=true;"
          class="w-full bg-stone-50 border border-stone-200 rounded-lg px-2 py-1 font-mono text-[11px]" />
      </div>
      ${isColorType ? `
        <div class="col-span-3 flex items-center gap-1">
          <input type="color" value="${escapeHtml(/^#[0-9a-fA-F]{6}$/.test(opt.color_hex || '') ? opt.color_hex : '#E11D48')}"
            onchange="modalAttrOptionsState[${idx}].color_hex=this.value.toUpperCase(); this.nextElementSibling.value=this.value.toUpperCase();"
            class="w-7 h-7 rounded border border-stone-200 cursor-pointer shrink-0 p-0.5" />
          <input type="text" value="${escapeHtml(opt.color_hex || '')}" placeholder="#hex"
            oninput="modalAttrOptionsState[${idx}].color_hex=this.value"
            class="w-full bg-stone-50 border border-stone-200 rounded-lg px-1.5 py-1 font-mono text-[10px]" />
        </div>
      ` : ''}
      <div class="${isColorType ? 'col-span-1' : 'col-span-2'}">
        <input type="number" min="1" value="${opt.sort_order ?? (idx + 1)}"
          oninput="modalAttrOptionsState[${idx}].sort_order=parseInt(this.value||'1',10)"
          class="w-full bg-stone-50 border border-stone-200 rounded-lg px-1 py-1 text-center text-[11px]" title="Thứ tự" />
      </div>
      <div class="col-span-1 text-right">
        <button type="button" onclick="removeAttrOptionRow(${idx})" aria-label="Xóa giá trị" class="p-1 text-rose-600 hover:bg-rose-50 rounded-lg"><i class="ph ph-x"></i></button>
      </div>
    </div>
  `).join('');
}

async function openAttributeModal(attrId = null) {
  showFormAlert('attrFormAlert', '');
  attrCodeManuallyEdited = false;
  const a = attrId ? currentAllAttributes.find(x => x.id == attrId) : null;
  document.getElementById('attrModalTitle').textContent = a ? `Chi Tiết & Sửa Thuộc Tính: ${a.name}` : 'Thêm Thuộc Tính Động Mới';
  document.getElementById('attrEditId').value = a ? a.id : '';
  document.getElementById('attrName').value = a ? a.name : '';
  document.getElementById('attrCode').value = a ? a.code : '';
  document.getElementById('attrCode').readOnly = Boolean(a);
  document.getElementById('attrGroup').value = a ? (a.attribute_group || 'general') : 'general';
  document.getElementById('attrDataType').value = a ? a.data_type : 'text';
  document.getElementById('attrUnit').value = a ? (a.unit || '') : '';
  document.getElementById('attrSortOrder').value = a ? (a.sort_order ?? 0) : (currentAllAttributes.length + 1);
  document.getElementById('attrDesc').value = a ? (a.description || '') : '';
  document.getElementById('attrIsFilterable').checked = a ? a.is_filterable == 1 : false;
  document.getElementById('attrIsActive').checked = a ? a.is_active == 1 : true;

  modalAttrOptionsState = (a && Array.isArray(a.options))
    ? a.options.map((o, idx) => ({
        option_label: o.option_label || '',
        option_value: o.option_value || '',
        color_hex: o.color_hex || '',
        sort_order: o.sort_order ?? (idx + 1),
        _customVal: true
      }))
    : [];

  toggleAttrOptionsBlock();

  const usageBox = document.getElementById('attrUsageDetailSection');
  if (a) {
    usageBox?.classList.remove('hidden');
    renderAttrUsageSummary(a.assigned_types || [], a.values_count || 0, []);
    try {
      const res = await fetch(`../api/admin/attributes.php?id=${a.id}`);
      const json = await res.json();
      if (json.success && json.data) {
        renderAttrUsageSummary(json.data.assigned_types || [], json.data.values_count || 0, json.data.sample_products || []);
      }
    } catch (e) {}
  } else {
    usageBox?.classList.add('hidden');
  }

  document.getElementById('attributeModal').classList.remove('hidden');
}

function renderAttrUsageSummary(assignedTypes, valCount, sampleProducts) {
  const badge = document.getElementById('attrUsageCountBadge');
  const typesWrap = document.getElementById('attrAssignedTypesSummary');
  const prodsWrap = document.getElementById('attrSampleProductsSummary');
  if (badge) badge.textContent = `${valCount} sản phẩm đang lưu giá trị`;
  if (typesWrap) {
    typesWrap.innerHTML = assignedTypes.length > 0
      ? assignedTypes.map(tl => `
          <button type="button" onclick="closeAttributeModal(); openTypeMappingForType(${tl.product_type_id});"
            class="px-2.5 py-1 rounded-full bg-white border border-rose-200 text-rose-800 text-[11px] font-semibold hover:bg-rose-100 transition">
            ${escapeHtml(tl.type_name)}
            ${tl.is_required == 1 ? '• Bắt buộc' : ''}
            ${tl.is_filterable == 1 ? '• Lọc' : ''}
            ${tl.is_variant == 1 ? '• Biến thể' : ''}
          </button>`).join('')
      : `<span class="text-stone-400 italic text-[11px]">Chưa gắn vào loại sản phẩm nào.</span>`;
  }
  if (prodsWrap) {
    prodsWrap.innerHTML = sampleProducts.length > 0
      ? `Sản phẩm mẫu đang dùng: ${sampleProducts.slice(0, 5).map(p => `<span class="font-medium text-stone-700">${escapeHtml(p.name)}</span>`).join(', ')}`
      : '';
  }
}

function closeAttributeModal() {
  document.getElementById('attributeModal').classList.add('hidden');
}

async function handleAttributeSubmit(e) {
  e.preventDefault();
  const id = document.getElementById('attrEditId').value;
  const isEdit = id !== '';
  const dt = document.getElementById('attrDataType').value;
  let options = [];
  if (dt === 'select' || dt === 'multi_select' || dt === 'color') {
    options = modalAttrOptionsState
      .filter(o => String(o.option_label || '').trim() !== '')
      .map((o, idx) => ({
        option_label: String(o.option_label).trim(),
        option_value: String(o.option_value || '').trim(),
        color_hex: String(o.color_hex || '').trim(),
        sort_order: Number(o.sort_order || (idx + 1))
      }));
  }

  const payload = {
    name: document.getElementById('attrName').value.trim(),
    code: document.getElementById('attrCode').value.trim(),
    attribute_group: document.getElementById('attrGroup').value,
    data_type: dt,
    unit: document.getElementById('attrUnit').value.trim(),
    sort_order: parseInt(document.getElementById('attrSortOrder').value || '0', 10),
    description: document.getElementById('attrDesc').value.trim(),
    is_filterable: document.getElementById('attrIsFilterable').checked ? 1 : 0,
    is_active: document.getElementById('attrIsActive').checked ? 1 : 0,
    options
  };

  const res = await fetch(isEdit ? `../api/admin/attributes.php?id=${id}` : '../api/admin/attributes.php', {
    method: isEdit ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const json = await res.json();
  if (json.success) {
    showAdminToast(json.message);
    closeAttributeModal();
    loadProductTypesAndAttributes();
  } else {
    showFormAlert('attrFormAlert', json.message || 'Lỗi lưu thuộc tính.');
  }
}

async function toggleAttributeActive(id, curActive) {
  const res = await fetch(`../api/admin/attributes.php?id=${id}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ is_active: curActive ? 0 : 1 })
  });
  const json = await res.json();
  if (json.success) {
    showAdminToast(json.message);
    loadProductTypesAndAttributes();
  }
}

async function deleteAttribute(id, name, valCnt) {
  if (valCnt > 0) {
    if (confirm(`Không thể xóa thuộc tính "${name}" vì đang có ${valCnt} dữ liệu sản phẩm sử dụng.\n\nBạn có muốn chuyển thuộc tính này sang trạng thái "Đang tắt" thay cho xóa không?`)) {
      return toggleAttributeActive(id, 1);
    }
    return;
  }
  if (!confirm(`Xác nhận xóa thuộc tính "${name}"?`)) {
    return;
  }
  const res = await fetch(`../api/admin/attributes.php?id=${id}`, { method: 'DELETE' });
  const json = await res.json();
  if (json.success) { showAdminToast(json.message); loadProductTypesAndAttributes(); }
  else showAdminToast(json.message || 'Không thể xóa.', 'error');
}

