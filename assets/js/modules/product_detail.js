// ==========================================================================
// TRỢ GIÚP RENDER ĐỘNG SẢN PHẨM, THUỘC TÍNH ĐỘNG, BIẾN THỂ & COMBO
// ==========================================================================
function findProductInApp(idOrSlug) {
  const key = String(idOrSlug || '');
  const pools = [
    ...(AppState.activeDetailProduct ? [AppState.activeDetailProduct] : []),
    ...(AppState.activeQuickViewProduct ? [AppState.activeQuickViewProduct] : []),
    ...(Array.isArray(AppState.filteredProducts) ? AppState.filteredProducts : []),
    ...(Array.isArray(AppState.products) ? AppState.products : []),
    ...(typeof FLOWER_PRODUCTS !== 'undefined' && Array.isArray(FLOWER_PRODUCTS) ? FLOWER_PRODUCTS : [])
  ];
  return pools.find(p => String(p.id) === key || (p.slug && String(p.slug) === key)) || null;
}

function cacheHydratedProduct(full) {
  if (!full || !full.id) return;
  const idxF = AppState.filteredProducts.findIndex(p => String(p.id) === String(full.id));
  if (idxF >= 0) AppState.filteredProducts[idxF] = { ...AppState.filteredProducts[idxF], ...full };
  const idxP = AppState.products.findIndex(p => String(p.id) === String(full.id));
  if (idxP >= 0) {
    AppState.products[idxP] = { ...AppState.products[idxP], ...full };
  } else {
    AppState.products.push(full);
  }
}

function getDefaultVariantForProduct(product) {
  const vars = Array.isArray(product?.variants) ? product.variants.filter(v => !v.status || v.status === 'active') : [];
  if (vars.length === 0) return null;
  return vars.find(v => Number(v.available_stock ?? Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0))) > 0) || vars[0];
}

function getEffectiveProductStock(product, variant = null) {
  if (variant) {
    if (variant.available_stock !== undefined) return Math.max(0, Number(variant.available_stock));
    return Math.max(0, Number(variant.stock_quantity || 0) - Number(variant.reserved_quantity || 0));
  }
  if (product && product.available_stock !== undefined) return Math.max(0, Number(product.available_stock));
  return Math.max(0, Number(product?.stock_quantity || 0) - Number(product?.reserved_quantity || 0));
}

function getCartItemUnitPrice(item) {
  if (item && item.variantId && item.unitPrice !== undefined && item.unitPrice !== null) {
    return Number(item.unitPrice) || 0;
  }
  if (item && item.product) {
    return Number(item.product.price) || 0;
  }
  return 0;
}

function formatAttributeDisplayValue(attr) {
  if (!attr) return '';
  let val = attr.value_text !== undefined && attr.value_text !== null ? String(attr.value_text).trim() : '';
  if (attr.data_type === 'boolean') {
    if (val === '1' || val.toLowerCase() === 'true' || val.toLowerCase() === 'có') return 'Có';
    if (val === '0' || val.toLowerCase() === 'false' || val.toLowerCase() === 'không') return 'Không';
  }
  if ((attr.data_type === 'multi_select' || attr.data_type === 'multiselect') && Array.isArray(attr.value_json)) {
    if (!val) val = attr.value_json.join(', ');
  }
  if (attr.data_type === 'color' && attr.value_json && typeof attr.value_json === 'object') {
    val = attr.value_json.label || val || attr.value_json.color_hex || '';
  }
  if (attr.unit && val && !val.toLowerCase().includes(String(attr.unit).toLowerCase())) {
    if (!Number.isNaN(Number(val))) {
      val = `${val} ${attr.unit}`;
    }
  }
  return val;
}

function getAttributeColorHex(attr) {
  if (!attr) return null;
  if (attr.color_hex) return attr.color_hex;
  if (attr.value_json && typeof attr.value_json === 'object' && attr.value_json.color_hex) {
    return attr.value_json.color_hex;
  }
  return null;
}

function buildProductGalleryImages(product) {
  const imgs = [];
  const seen = new Set();
  const pushImg = (path, thumb, alt, variantId = null, imageType = 'detail') => {
    const clean = String(path || '').trim();
    if (!clean || seen.has(clean)) return;
    seen.add(clean);
    imgs.push({
      path: clean,
      thumb: String(thumb || clean).trim(),
      alt: alt || product.name || 'Bloomora',
      variantId,
      imageType
    });
  };
  if (Array.isArray(product.images)) {
    product.images.forEach(img => pushImg(
      img.image_path || img.path || img.url,
      img.thumbnail_path || img.image_path || img.path || img.url,
      img.alt_text,
      img.variant_id || null,
      img.image_type || (img.is_primary ? 'main' : 'detail')
    ));
  }
  pushImg(product.image || product.thumbnail, product.thumbnail_small || product.image || product.thumbnail, product.name, null, 'main');
  if (Array.isArray(product.gallery)) {
    product.gallery.forEach(g => pushImg(g, g, product.name, null, 'detail'));
  }
  return imgs;
}

function switchModalGalleryImage(mode, imagePath, btnEl = null) {
  const mainImg = document.getElementById(`${mode}MainImg`);
  if (mainImg && imagePath) {
    mainImg.src = imagePath;
  }
  const container = document.getElementById(`${mode}GalleryThumbs`);
  if (container && btnEl) {
    container.querySelectorAll('button').forEach(b => {
      b.classList.remove('ring-2', 'ring-rose-500', 'border-rose-500');
      b.classList.add('border-stone-200', 'opacity-75');
    });
    btnEl.classList.add('ring-2', 'ring-rose-500', 'border-rose-500');
    btnEl.classList.remove('border-stone-200', 'opacity-75');
  }
}

function buildProductDynamicSpecsHtml(product, compact = true) {
  const vis = Array.isArray(product?.visible_attributes)
    ? product.visible_attributes.filter(a => {
        const display = formatAttributeDisplayValue(a);
        return display !== '';
      })
    : [];

  if (vis.length === 0) {
    const fallbackItems = [];
    if (product.primary_flower) fallbackItems.push({ label: 'Hoa / Thành phần chính', val: product.primary_flower });
    if (product.color_name || product.colorName) fallbackItems.push({ label: 'Tone màu', val: product.color_name || product.colorName });
    if (product.size_dimensions || product.size) fallbackItems.push({ label: 'Kích thước', val: product.size_dimensions || product.size });
    if (product.stem_count > 0) fallbackItems.push({ label: 'Số lượng cành', val: `${product.stem_count} cành` });
    if (fallbackItems.length === 0) return '';
    return `
      <div class="grid grid-cols-2 gap-2 text-xs text-stone-600 mb-4 pb-4 border-b border-stone-100">
        ${fallbackItems.map(it => `
          <div class="p-2.5 bg-stone-50/80 rounded-xl border border-stone-100">
            <span class="text-stone-400 block text-[10px] uppercase font-bold tracking-wider">${escapeHtml(it.label)}</span>
            <strong class="text-stone-800 text-[11px] block mt-0.5">${escapeHtml(it.val)}</strong>
          </div>
        `).join('')}
      </div>
    `;
  }

  const gridItems = vis.filter(a => a.data_type !== 'textarea' && formatAttributeDisplayValue(a).length <= 90);
  const longItems = compact ? [] : vis.filter(a => a.data_type === 'textarea' || formatAttributeDisplayValue(a).length > 90);

  if (!compact) {
    return `
      <div class="mb-4 pb-4 border-b border-stone-100 space-y-2.5">
        ${gridItems.length > 0 ? `
          <div class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white">
            <table class="w-full text-left text-xs">
              <tbody class="divide-y divide-stone-100">
                ${gridItems.map((attr, idx) => {
                  const disp = formatAttributeDisplayValue(attr);
                  const hex = getAttributeColorHex(attr);
                  return `
                    <tr class="${idx % 2 === 0 ? 'bg-stone-50/50' : 'bg-white'}">
                      <th class="py-2 px-3.5 font-semibold text-stone-500 w-2/5">${escapeHtml(attr.name)}</th>
                      <td class="py-2 px-3.5 font-semibold text-stone-800">
                        <span class="inline-flex items-center gap-1.5">
                          ${hex ? `<span class="w-3 h-3 rounded-full border border-stone-300 shrink-0" style="background:${escapeHtml(hex)}"></span>` : ''}
                          <span>${escapeHtml(disp)}</span>
                        </span>
                      </td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>
        ` : ''}
        ${longItems.map(attr => `
          <div class="p-3 bg-stone-50/80 rounded-xl border border-stone-100 text-xs">
            <span class="text-stone-400 block text-[10px] uppercase font-bold tracking-wider mb-1">${escapeHtml(attr.name)}</span>
            <p class="text-stone-700 leading-relaxed whitespace-pre-line">${escapeHtml(formatAttributeDisplayValue(attr))}</p>
          </div>
        `).join('')}
      </div>
    `;
  }

  return `
    <div class="mb-4 pb-4 border-b border-stone-100 space-y-2.5">
      ${gridItems.length > 0 ? `
        <div class="grid grid-cols-2 gap-2 text-xs text-stone-600">
          ${gridItems.map(attr => {
            const disp = formatAttributeDisplayValue(attr);
            const hex = getAttributeColorHex(attr);
            return `
              <div class="p-2.5 bg-stone-50/90 rounded-xl border border-stone-100">
                <span class="text-stone-400 block text-[10px] uppercase font-bold tracking-wider truncate" title="${escapeHtml(attr.name)}">${escapeHtml(attr.name)}</span>
                <strong class="text-stone-800 text-[11px] font-semibold inline-flex items-center gap-1.5 mt-0.5 line-clamp-2" title="${escapeHtml(disp)}">
                  ${hex ? `<span class="w-2.5 h-2.5 rounded-full border border-stone-300 shrink-0" style="background:${escapeHtml(hex)}"></span>` : ''}
                  <span>${escapeHtml(disp)}</span>
                </strong>
              </div>
            `;
          }).join('')}
        </div>
      ` : ''}
    </div>
  `;
}

function buildComboItemsHtml(product) {
  const items = Array.isArray(product?.combo_items) ? product.combo_items : [];
  if (items.length === 0) return '';
  const typeIcons = {
    flower: 'ph-flower-tulip text-rose-500',
    teddy: 'ph-bear text-amber-600',
    card: 'ph-envelope-simple text-sky-600',
    chocolate: 'ph-cookie text-amber-800',
    balloon: 'ph-confetti text-purple-600',
    other: 'ph-gift text-emerald-600'
  };
  return `
    <div class="mb-4 p-3.5 bg-amber-50/60 border border-amber-200/70 rounded-2xl">
      <div class="flex items-center justify-between mb-2">
        <span class="text-xs font-bold text-amber-900 flex items-center gap-1.5">
          <i class="ph ph-package text-base text-amber-600"></i>
          Thành phần trong Combo (${items.length} món)
        </span>
      </div>
      <div class="space-y-1.5">
        ${items.map(c => {
          const icon = typeIcons[c.component_type] || typeIcons.other;
          const qtyStr = Number(c.quantity || 1) > 0 ? `${Number(c.quantity)}${c.unit ? ' ' + c.unit : ''}` : '';
          const linkNote = c.linked_product_sku ? ` (${c.linked_product_sku})` : '';
          return `
            <div class="flex items-start justify-between gap-2 text-xs bg-white/80 px-2.5 py-1.5 rounded-lg border border-amber-100">
              <div class="flex items-center gap-2 min-w-0">
                <i class="ph ${icon} text-base shrink-0"></i>
                <div class="min-w-0">
                  <span class="font-semibold text-stone-800 truncate block">${escapeHtml(c.component_name || c.linked_product_name || '')}</span>
                  ${c.notes ? `<span class="text-[10px] text-stone-500 block">${escapeHtml(c.notes)}</span>` : ''}
                </div>
              </div>
              <span class="text-[11px] font-bold text-rose-600 shrink-0 whitespace-nowrap">${escapeHtml(qtyStr)}${escapeHtml(linkNote)}</span>
            </div>
          `;
        }).join('')}
      </div>
    </div>
  `;
}

function buildVariantSelectorHtml(mode, product, activeVariant) {
  const vars = Array.isArray(product?.variants) ? product.variants.filter(v => !v.status || v.status === 'active') : [];
  if (vars.length === 0) return '';
  return `
    <div class="mb-4 pb-4 border-b border-stone-100">
      <div class="flex items-center justify-between mb-2">
        <span class="text-xs font-bold text-stone-800 uppercase tracking-wider flex items-center gap-1.5">
          <i class="ph ph-sliders-horizontal text-rose-600 text-sm"></i>
          Chọn phiên bản / kích thước:
        </span>
        <span class="text-[11px] text-stone-400">${vars.length} tùy chọn</span>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="${mode}VariantButtons">
        ${vars.map(v => {
          const isSelected = activeVariant && Number(activeVariant.id) === Number(v.id);
          const avail = Number(v.available_stock ?? Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0)));
          const out = avail <= 0;
          const attrVals = (v.attributes_json && typeof v.attributes_json === 'object') ? Object.values(v.attributes_json).filter(Boolean).join(' • ') : '';
          const metaLine = (attrVals && attrVals !== v.variant_name) ? `${attrVals} • ` : '';
          return `
            <button
              type="button"
              data-variant-id="${v.id}"
              onclick="selectProductVariant('${mode}', ${v.id})"
              ${out ? 'disabled' : ''}
              class="text-left p-2.5 rounded-xl border text-xs transition flex items-center justify-between gap-2 ${
                out
                  ? 'bg-stone-100 border-stone-200 text-stone-400 cursor-not-allowed opacity-70'
                  : isSelected
                    ? 'bg-rose-50 border-rose-500 ring-2 ring-rose-500/20 text-rose-900 font-semibold'
                    : 'bg-white border-stone-200 hover:border-rose-300 text-stone-700'
              }"
            >
              <div class="min-w-0">
                <div class="font-bold truncate">${escapeHtml(v.variant_name)}</div>
                <div class="text-[10px] ${out ? 'text-stone-400' : 'text-stone-500'} truncate">${metaLine}${out ? 'Hết hàng' : `Còn ${avail} mẫu`}</div>
              </div>
              <span class="font-bold text-rose-600 shrink-0">${formatCurrency(v.price)}</span>
            </button>
          `;
        }).join('')}
      </div>
    </div>
  `;
}

function selectProductVariant(mode, variantId) {
  const product = mode === 'detail' ? AppState.activeDetailProduct : AppState.activeQuickViewProduct;
  if (!product) return;
  const variant = (product.variants || []).find(v => Number(v.id) === Number(variantId));
  if (!variant) return;

  if (mode === 'detail') {
    AppState.activeDetailVariant = variant;
  } else {
    AppState.activeQuickViewVariant = variant;
  }

  // Đánh dấu nút biến thể đang chọn
  const wrap = document.getElementById(`${mode}VariantButtons`);
  if (wrap) {
    wrap.querySelectorAll('button[data-variant-id]').forEach(btn => {
      const match = Number(btn.getAttribute('data-variant-id')) === Number(variantId);
      btn.classList.toggle('bg-rose-50', match);
      btn.classList.toggle('border-rose-500', match);
      btn.classList.toggle('ring-2', match);
      btn.classList.toggle('ring-rose-500/20', match);
      btn.classList.toggle('text-rose-900', match);
      btn.classList.toggle('font-semibold', match);
      if (!match && !btn.disabled) {
        btn.classList.add('bg-white', 'border-stone-200', 'text-stone-700');
      }
    });
  }

  // Cập nhật Giá / Giá gốc / SKU / Tồn kho
  const priceEl = document.getElementById(`${mode}PriceDisplay`);
  const origEl = document.getElementById(`${mode}OrigPriceDisplay`);
  const discEl = document.getElementById(`${mode}DiscountBadge`);
  const skuEl = document.getElementById(`${mode}SkuDisplay`);
  const stockEl = document.getElementById(`${mode}StockDisplay`);
  const avail = getEffectiveProductStock(product, variant);

  if (priceEl) priceEl.textContent = formatCurrency(variant.price);
  if (skuEl) skuEl.textContent = variant.sku || product.sku || product.id;

  const orig = variant.original_price && Number(variant.original_price) > Number(variant.price)
    ? Number(variant.original_price)
    : 0;
  if (origEl) {
    if (orig > 0) {
      origEl.textContent = formatCurrency(orig);
      origEl.classList.remove('hidden');
    } else {
      origEl.classList.add('hidden');
    }
  }
  if (discEl) {
    if (orig > 0) {
      const pct = Math.round((1 - (Number(variant.price) / orig)) * 100);
      discEl.textContent = mode === 'detail' && pct > 0
        ? `Giảm ${pct}% • Tiết kiệm ${formatCurrency(orig - Number(variant.price))}`
        : `Tiết kiệm ${formatCurrency(orig - Number(variant.price))}`;
      discEl.classList.remove('hidden');
    } else {
      discEl.classList.add('hidden');
    }
  }
  if (stockEl) {
    stockEl.innerHTML = avail > 0
      ? `<span class="text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Còn ${avail} sản phẩm</span>`
      : `<span class="text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Tạm hết hàng</span>`;
  }

  // Giới hạn lại số lượng mua theo tồn kho khả dụng
  if (mode === 'detail') {
    AppState.activeDetailQty = Math.max(1, Math.min(AppState.activeDetailQty || 1, Math.max(1, avail)));
    const qEl = document.getElementById('detailQtyDisplay');
    if (qEl) { if ('value' in qEl) qEl.value = AppState.activeDetailQty; else qEl.textContent = AppState.activeDetailQty; }
  } else {
    qvQuantity = Math.max(1, Math.min(qvQuantity, Math.max(1, avail)));
    const qEl = document.getElementById('qvQtyDisplay');
    if (qEl) { if ('value' in qEl) qEl.value = qvQuantity; else qEl.textContent = qvQuantity; }
  }

  // Cập nhật trạng thái nút Thêm giỏ / Mua ngay / Số lượng
  const addBtn = document.getElementById(`${mode}AddToCartBtn`);
  const buyBtn = document.getElementById(`${mode}BuyNowBtn`);
  if (addBtn) addBtn.disabled = avail <= 0;
  if (buyBtn) buyBtn.disabled = avail <= 0;
  if (mode === 'detail') {
    ['detailQtyDisplay', 'detailQtyDecBtn', 'detailQtyIncBtn'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.disabled = avail <= 0;
    });
    const outBanner = document.getElementById('detailOutOfStockBanner');
    if (outBanner) outBanner.classList.toggle('hidden', avail > 0);
  }

  if (mode === 'detail' && typeof updateMobileStickyBar === 'function') {
    updateMobileStickyBar(variant.price, avail <= 0);
  }

  // Đổi ảnh xem trước nếu biến thể có ảnh gắn riêng
  const varImg = (product.images || []).find(im => Number(im.variant_id || 0) === Number(variantId));
  if (varImg && varImg.image_path) {
    switchModalGalleryImage(mode, varImg.image_path);
  }
}

function updateProductUrlParam(slugOrNull) {
  try {
    const url = new URL(window.location.href);
    if (slugOrNull) {
      url.searchParams.set('product', slugOrNull);
    } else {
      url.searchParams.delete('product');
    }
    window.history.replaceState({}, '', url.toString());
  } catch (e) {
    // ignore
  }
}

// Modal Xem Nhanh Sản Phẩm (Quick View)
function openQuickView(productId) {
  const cached = findProductInApp(productId);
  if (!cached) return;

  renderQuickViewModal(cached);

  // Tải chi tiết đầy đủ (thư viện ảnh, thuộc tính hiển thị, biến thể, thành phần combo) từ API
  fetch(`api/products.php?id=${encodeURIComponent(cached.id)}`)
    .then(r => r.json())
    .then(json => {
      if (!json.success || !json.data) return;
      cacheHydratedProduct(json.data);
      const modal = document.getElementById('quickViewModal');
      if (modal && !modal.classList.contains('hidden') && AppState.activeQuickViewProduct && String(AppState.activeQuickViewProduct.id) === String(cached.id)) {
        const hadVariantId = AppState.activeQuickViewVariant ? AppState.activeQuickViewVariant.id : null;
        renderQuickViewModal(json.data, hadVariantId, false);
      }
    })
    .catch(() => {});
}

function renderQuickViewModal(product, preserveVariantId = null, resetState = true) {
  AppState.activeQuickViewProduct = product;
  if (resetState) {
    qvQuantity = 1;
    const isKhaiTruong = (product.categorySlug || product.category) === 'khai-truong';
    const isChiaBuon = (product.categorySlug || product.category) === 'chia-buon';
    const typeCode = product.product_type_code || '';
    if (typeCode === 'greeting_card') {
      AppState.activeRibbonText = 'Gửi trọn yêu thương và những lời chúc tốt đẹp nhất đến bạn!';
    } else {
      AppState.activeRibbonText = isKhaiTruong
        ? 'Chúc Mừng Khai Trương Hồng Phát - Vạn Sự Hanh Thông'
        : isChiaBuon
        ? 'Kính Viếng - Thành Kính Phân Ưu Cùng Tang Quyến'
        : 'Chúc Mừng Sinh Nhật - Tuổi Mới Luôn Xinh Đẹp & Bình An!';
    }
  }

  let activeVar = null;
  if (preserveVariantId && Array.isArray(product.variants)) {
    activeVar = product.variants.find(v => Number(v.id) === Number(preserveVariantId)) || null;
  }
  if (!activeVar) {
    activeVar = getDefaultVariantForProduct(product);
  }
  AppState.activeQuickViewVariant = activeVar;

  const modal = document.getElementById('quickViewModal');
  const content = document.getElementById('quickViewContent');
  if (!modal || !content) return;

  const tags = Array.isArray(product.tags) ? product.tags : [];
  const gallery = buildProductGalleryImages(product);
  const mainPhoto = gallery[0]?.path || product.image || product.thumbnail;
  const effPrice = activeVar ? Number(activeVar.price) : Number(product.price);
  const effOrig = activeVar
    ? (Number(activeVar.original_price || 0) > effPrice ? Number(activeVar.original_price) : 0)
    : (Number(product.originalPrice || product.price) > effPrice ? Number(product.originalPrice) : 0);
  const effSku = activeVar ? (activeVar.sku || product.sku || product.id) : (product.sku || product.id);
  const availStock = getEffectiveProductStock(product, activeVar);
  const isOut = availStock <= 0;

  const typeCode = product.product_type_code || '';
  const customLabel = (typeCode === 'stand' || typeCode === 'wreath')
    ? 'In Băng Rôn / Liễn Chúc Mừng Miễn Phí'
    : typeCode === 'greeting_card'
      ? 'Nội Dung Ghi Trên Thiệp (Miễn Phí)'
      : 'Lời Chúc Băng Rôn / Thiệp Tặng Kèm (Miễn Phí)';

  content.innerHTML = `
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-6 lg:p-8">
      <!-- Cột 1: Ảnh đa góc & Cam kết -->
      <div>
        <div class="rounded-2xl overflow-hidden aspect-square bg-stone-100 shadow-md relative group">
          <img id="qvMainImg" src="${escapeHtml(mainPhoto)}" alt="${escapeHtml(product.name)}"
               onerror="bloomoraHandleImgError(this, '${escapeHtml(product.name)}')"
               onclick="openProductImageLightbox(this.src, '${escapeHtml(product.name)}')"
               class="w-full h-full object-cover cursor-zoom-in" />
          <button type="button" onclick="openProductImageLightbox(document.getElementById('qvMainImg')?.src || '${escapeHtml(mainPhoto)}', '${escapeHtml(product.name)}')"
                  class="absolute bottom-3 right-3 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-stone-700 shadow flex items-center justify-center opacity-0 group-hover:opacity-100 transition" title="Phóng to ảnh">
            <i class="ph ph-magnifying-glass-plus text-lg"></i>
          </button>
          <div class="absolute top-4 left-4 flex flex-col gap-2">
            ${product.product_type_name ? `
              <span class="text-xs font-bold px-3 py-1 rounded-full bg-white/95 text-stone-800 shadow border border-stone-200 w-fit">
                ${escapeHtml(product.product_type_name)}
              </span>
            ` : ''}
            ${tags.map(t => `
              <span class="text-xs font-bold px-3 py-1 rounded-full bg-rose-600 text-white shadow w-fit">
                ${escapeHtml(t)}
              </span>
            `).join('')}
          </div>
        </div>

        ${gallery.length > 1 ? `
          <div id="qvGalleryThumbs" class="mt-3 flex items-center gap-2 overflow-x-auto pb-1">
            ${gallery.map((g, idx) => `
              <button type="button" onclick="switchModalGalleryImage('qv', '${escapeHtml(g.path)}', this)"
                class="w-14 h-16 rounded-xl overflow-hidden border shrink-0 transition ${idx === 0 ? 'ring-2 ring-rose-500 border-rose-500' : 'border-stone-200 opacity-75 hover:opacity-100'}">
                <img src="${escapeHtml(g.path)}" alt="${escapeHtml(g.alt)}" class="w-full h-full object-cover" />
              </button>
            `).join('')}
          </div>
        ` : ''}

        <!-- Cam kết chất lượng chuẩn Bloomora -->
        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
          <div class="p-2.5 bg-rose-50 rounded-xl">
            <i class="ph ph-camera text-rose-600 text-xl block mb-1"></i>
            <span class="text-[11px] font-medium text-gray-700">Chụp ảnh duyệt trước</span>
          </div>
          <div class="p-2.5 bg-rose-50 rounded-xl">
            <i class="ph ph-truck text-rose-600 text-xl block mb-1"></i>
            <span class="text-[11px] font-medium text-gray-700">Giao hỏa tốc 60p</span>
          </div>
          <div class="p-2.5 bg-rose-50 rounded-xl">
            <i class="ph ph-shield-check text-rose-600 text-xl block mb-1"></i>
            <span class="text-[11px] font-medium text-gray-700">Đổi mới nếu hoa héo</span>
          </div>
        </div>

        <a href="product.php?slug=${encodeURIComponent(product.slug || product.id)}"
          class="mt-3 w-full py-2.5 px-4 bg-[#FFFDF9] hover:bg-rose-50 text-stone-800 hover:text-rose-700 border border-stone-200 hover:border-rose-200 rounded-xl text-xs font-bold transition flex items-center justify-center">
          <span>Chi tiết sản phẩm</span>
        </a>
      </div>

      <!-- Cột 2: Thông số động theo loại SP, Biến thể, Combo & Tùy biến -->
      <div class="flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between text-xs text-gray-500 mb-2 gap-2">
            <span class="uppercase tracking-wider font-semibold text-rose-600 truncate">${escapeHtml(product.categoryName || 'Hoa Tươi Nghệ Thuật')}</span>
            <span class="shrink-0">Mã SP: <strong id="qvSkuDisplay" class="text-gray-800">${escapeHtml(effSku)}</strong></span>
          </div>

          <h2 class="text-2xl font-bold text-gray-900 mb-1.5 font-serif-title">${escapeHtml(product.name)}</h2>

          <div class="flex items-center flex-wrap gap-2 mb-3 text-xs">
            ${Number(product.reviewsCount || 0) > 0 ? `
              <a href="product.php?slug=${encodeURIComponent(product.slug || product.id)}#productReviewsSection" class="flex items-center text-amber-500 hover:text-amber-600 font-semibold transition" title="Xem chi tiết đánh giá">
                <span class="flex text-amber-400 mr-1.5 text-sm">${renderStarsHTML(product.rating)}</span>
                <strong class="text-stone-900 text-sm mr-1">${Number(product.rating).toFixed(1)}</strong>
                <span class="text-stone-500 underline">(${Number(product.reviewsCount)} đánh giá)</span>
              </a>
            ` : `
              <span class="text-stone-400 font-medium flex items-center gap-1">
                <i class="ph ph-star text-stone-300 text-sm"></i>
                <span>Chưa có đánh giá</span>
              </span>
            `}
            <span id="qvStockDisplay">
              ${isOut
                ? '<span class="text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Tạm hết hàng</span>'
                : `<span class="text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Còn ${availStock} sản phẩm</span>`}
            </span>
          </div>

          <div class="flex items-center flex-wrap gap-2 mb-4">
            <span id="qvPriceDisplay" class="text-2xl font-extrabold text-rose-600">${formatCurrency(effPrice)}</span>
            <span id="qvOrigPriceDisplay" class="text-sm text-gray-400 line-through ${effOrig > effPrice ? '' : 'hidden'}">${effOrig > effPrice ? formatCurrency(effOrig) : ''}</span>
            <span id="qvDiscountBadge" class="text-xs font-bold px-2 py-0.5 rounded bg-red-100 text-red-600 ${effOrig > effPrice ? '' : 'hidden'}">
              ${effOrig > effPrice ? `Tiết kiệm ${formatCurrency(effOrig - effPrice)}` : ''}
            </span>
          </div>

          ${product.short_description ? `
            <p class="text-stone-600 text-xs leading-relaxed mb-3.5 bg-stone-50 p-3 rounded-xl border border-stone-200/60">
              ${escapeHtml(product.short_description)}
            </p>
          ` : ''}

          <!-- Biến thể sản phẩm (nếu có) -->
          <div id="qvVariantsWrap">
            ${buildVariantSelectorHtml('qv', product, activeVar)}
          </div>

          <!-- Thành phần Combo (nếu là Combo) -->
          <div id="qvComboWrap">
            ${buildComboItemsHtml(product)}
          </div>

          <!-- Thuộc tính động riêng của Loại sản phẩm -->
          <div id="qvDynamicSpecsWrap">
            ${buildProductDynamicSpecsHtml(product, true)}
          </div>

          <div class="text-xs text-stone-500 mb-4 space-y-1.5">
            ${product.meaning ? `<p class="italic text-stone-600"><strong>Ý nghĩa:</strong> "${escapeHtml(product.meaning)}"</p>` : ''}
            ${product.care_guide ? `
              <p class="text-[11px] text-amber-800 bg-amber-50/70 p-2.5 rounded-lg border border-amber-200/50">
                <strong>Cách chăm sóc:</strong> ${escapeHtml(product.care_guide)}
              </p>
            ` : ''}
            ${product.prep_time ? `
              <p class="text-[11px] text-stone-600"><strong>Thời gian chuẩn bị:</strong> ${escapeHtml(product.prep_time)}</p>
            ` : ''}
          </div>

          <!-- Tùy chỉnh lời chúc / băng rôn / ghi chú đóng gói -->
          <div class="bg-gray-50 p-4 rounded-xl mb-4 border border-gray-200 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-gray-700 flex items-center">
                <i class="ph ph-text-t text-rose-600 mr-1.5 text-base"></i>
                ${escapeHtml(customLabel)}
              </span>
              <span class="text-[10px] text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded font-medium">Miễn phí</span>
            </div>

            <div id="ribbonPreview" class="ribbon-banner-preview p-2.5 rounded-lg text-center text-xs sm:text-sm">
              ${escapeHtml(AppState.activeRibbonText)}
            </div>

            <input 
              type="text" 
              id="ribbonTextInput"
              value="${escapeHtml(AppState.activeRibbonText)}"
              oninput="updateRibbonLiveText(this.value)"
              placeholder="Nhập nội dung băng rôn hoặc lời chúc trên thiệp..."
              class="w-full text-xs px-3 py-2 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:outline-none"
            />
            <input 
              type="text" 
              id="qvPackNoteInput"
              placeholder="Ghi chú riêng (VD: phối giấy kem, giao bí mật, không để giá...)"
              class="w-full text-xs px-3 py-2 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-rose-500 focus:outline-none"
            />
          </div>

          <!-- Quà tặng kèm thêm (Add-ons) -->
          <div class="mb-5">
            <span class="text-xs font-bold text-gray-700 block mb-2">Tùy chọn quà tặng kèm thêm:</span>
            <div class="grid grid-cols-2 gap-2">
              ${(typeof GIFT_ADDONS !== 'undefined' ? GIFT_ADDONS : []).map(addon => `
                <label class="flex items-center p-2.5 bg-white border border-gray-200 rounded-xl cursor-pointer hover:border-rose-400 transition text-xs">
                  <input type="checkbox" name="qv_addon" value="${escapeHtml(addon.id)}" class="rounded text-rose-600 focus:ring-rose-500 mr-2">
                  <div class="flex-1 truncate">
                    <span class="font-medium text-gray-800 block truncate">${escapeHtml(addon.name)}</span>
                    <span class="text-rose-600 font-semibold">+${formatCurrency(addon.price)}</span>
                  </div>
                </label>
              `).join('')}
            </div>
          </div>
        </div>

        <!-- Nút đặt hàng -->
        <div class="pt-4 border-t border-gray-100 flex flex-wrap sm:flex-nowrap items-stretch gap-2.5">
          <div class="flex items-center border border-gray-300 rounded-xl overflow-hidden bg-white h-11 shrink-0">
            <button type="button" onclick="decrementQVQty()" class="px-3 h-full text-gray-500 hover:bg-gray-100"><i class="ph ph-minus"></i></button>
            <input id="qvQtyDisplay" type="number" min="1" inputmode="numeric" value="${qvQuantity}"
              onfocus="this.select()"
              onkeydown="if(['e','E','+','-','.'].includes(event.key))event.preventDefault();"
              oninput="setQuickViewQty(this.value, true)" onchange="setQuickViewQty(this.value, false)"
              class="w-11 h-full text-center font-bold text-sm text-gray-800 border-x border-gray-200 focus:bg-rose-50/40 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
            <button type="button" onclick="incrementQVQty()" class="px-3 h-full text-gray-500 hover:bg-gray-100"><i class="ph ph-plus"></i></button>
          </div>

          <button 
            id="qvAddToCartBtn"
            type="button"
            onclick="addQuickViewToCart(false)"
            ${isOut ? 'disabled' : ''}
            class="flex-1 min-w-[120px] h-11 px-4 bg-rose-50 text-rose-700 hover:bg-rose-100 disabled:bg-stone-100 disabled:text-stone-400 rounded-xl font-bold text-sm whitespace-nowrap transition flex items-center justify-center"
          >
            <span>${isOut ? 'Hết hàng' : 'Thêm Vào Giỏ'}</span>
          </button>

          <button 
            id="qvBuyNowBtn"
            type="button"
            onclick="addQuickViewToCart(true)"
            ${isOut ? 'disabled' : ''}
            class="flex-1 min-w-[120px] h-11 px-4 bg-rose-600 hover:bg-rose-700 disabled:bg-stone-300 text-white rounded-xl font-bold text-sm whitespace-nowrap shadow-lg shadow-rose-600/30 transition flex items-center justify-center"
          >
            <span>Mua Ngay</span>
          </button>
        </div>
      </div>
    </div>
  `;

  if (resetState) {
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    updateFloatingActionsVisibility();
  }
}

function closeQuickView() {
  const modal = document.getElementById('quickViewModal');
  if (modal) {
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
    updateFloatingActionsVisibility();
  }
}

// ==========================================================================
// TRANG / MODAL CHI TIẾT SẢN PHẨM ĐẦY ĐỦ (?product=slug)
// ==========================================================================
async function openProductDetailModal(idOrSlug) {
  const modal = document.getElementById('productDetailModal');
  const content = document.getElementById('productDetailContent');
  if (!modal || !content) return;

  AppState.activeDetailQty = 1;
  AppState.activeDetailVariant = null;
  modal.classList.remove('hidden');
  document.body.classList.add('overflow-hidden');
  updateFloatingActionsVisibility();

  const cached = findProductInApp(idOrSlug);
  if (cached) {
    AppState.activeDetailProduct = cached;
    renderProductDetailBody(cached);
  } else {
    content.innerHTML = `
      <div class="py-16 text-center text-stone-400">
        <i class="ph ph-circle-notch animate-spin text-3xl text-rose-600"></i>
        <p class="text-xs mt-2">Đang tải chi tiết sản phẩm...</p>
      </div>
    `;
  }

  try {
    const isNum = /^\d+$/.test(String(idOrSlug));
    const query = isNum ? `id=${encodeURIComponent(idOrSlug)}` : `slug=${encodeURIComponent(idOrSlug)}`;
    const res = await fetch(`api/products.php?${query}`);
    const json = await res.json();
    if (json.success && json.data) {
      const full = json.data;
      cacheHydratedProduct(full);
      AppState.activeDetailProduct = full;
      updateProductUrlParam(full.slug || full.id);
      renderProductDetailBody(full);
    } else if (!cached) {
      content.innerHTML = `<div class="py-16 text-center text-rose-600 text-sm font-medium">${escapeHtml(json.message || 'Không tìm thấy sản phẩm.')}</div>`;
    }
  } catch (e) {
    if (!cached) {
      content.innerHTML = `<div class="py-16 text-center text-rose-600 text-sm">Không thể kết nối máy chủ để tải sản phẩm.</div>`;
    }
  }
}

function closeProductDetailModal() {
  const modal = document.getElementById('productDetailModal');
  if (modal) {
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
    updateFloatingActionsVisibility();
    updateProductUrlParam(null);
  }
}

function incrementDetailQty() {
  const maxStock = getEffectiveProductStock(AppState.activeDetailProduct, AppState.activeDetailVariant) || 99;
  if ((AppState.activeDetailQty || 1) >= maxStock) {
    showToast(`Số lượng tối đa còn lại là ${maxStock} sản phẩm.`, 'warning');
    return;
  }
  AppState.activeDetailQty = (AppState.activeDetailQty || 1) + 1;
  const el = document.getElementById('detailQtyDisplay');
  if (el) { if ('value' in el) el.value = AppState.activeDetailQty; else el.textContent = AppState.activeDetailQty; }
}

function decrementDetailQty() {
  if ((AppState.activeDetailQty || 1) > 1) {
    AppState.activeDetailQty--;
    const el = document.getElementById('detailQtyDisplay');
    if (el) { if ('value' in el) el.value = AppState.activeDetailQty; else el.textContent = AppState.activeDetailQty; }
  }
}

function setDetailQty(rawVal, isLive = false) {
  const maxStock = getEffectiveProductStock(AppState.activeDetailProduct, AppState.activeDetailVariant) || 99;
  const parsed = parseInt(String(rawVal || '').replace(/\D+/g, ''), 10);
  if (isLive && (rawVal === '' || isNaN(parsed))) return;
  let next = isNaN(parsed) || parsed < 1 ? 1 : parsed;
  if (next > maxStock) {
    next = maxStock;
    showToast(`Số lượng tối đa còn lại là ${maxStock} sản phẩm.`, 'warning');
  }
  AppState.activeDetailQty = next;
  const el = document.getElementById('detailQtyDisplay');
  if (el && (!isLive || parsed > maxStock)) el.value = next;
}

let _detailActionBusy = false;
let _detailGalleryList = [];
let _detailGalleryIndex = 0;

// ==========================================================================
// YÊU THÍCH (WISHLIST) & CHIA SẺ SẢN PHẨM
// ==========================================================================
const WISHLIST_STORAGE_KEY = 'bloomora_wishlist_ids';

function getGuestWishlistIds() {
  try {
    const raw = localStorage.getItem(WISHLIST_STORAGE_KEY);
    const arr = raw ? JSON.parse(raw) : [];
    return Array.isArray(arr) ? arr.map(Number).filter(n => n > 0) : [];
  } catch (e) {
    return [];
  }
}

function saveGuestWishlistIds(ids) {
  try {
    localStorage.setItem(WISHLIST_STORAGE_KEY, JSON.stringify(Array.from(new Set(ids.map(Number).filter(n => n > 0)))));
  } catch (e) {}
}

async function loadWishlistState() {
  const guestIds = getGuestWishlistIds();
  AppState.wishlistIds = guestIds;
  try {
    const res = await fetch('api/wishlist.php', { credentials: 'same-origin' });
    if (res.ok) {
      const json = await res.json();
      if (json.success && json.logged_in) {
        if (guestIds.length > 0) {
          const syncRes = await fetch('api/wishlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ sync_ids: guestIds })
          });
          const syncJson = await syncRes.json().catch(() => null);
          if (syncJson && syncJson.success && Array.isArray(syncJson.product_ids)) {
            AppState.wishlistIds = syncJson.product_ids.map(Number);
            saveGuestWishlistIds([]);
          } else {
            AppState.wishlistIds = (json.product_ids || []).map(Number);
          }
        } else {
          AppState.wishlistIds = (json.product_ids || []).map(Number);
        }
      }
    }
  } catch (e) {}
  updateWishlistButtonsUI();
}

function isProductWishlisted(productId) {
  return Array.isArray(AppState.wishlistIds) && AppState.wishlistIds.includes(Number(productId));
}

function updateWishlistButtonsUI() {
  document.querySelectorAll('[data-wishlist-btn]').forEach(btn => {
    const pid = Number(btn.getAttribute('data-wishlist-btn'));
    const active = isProductWishlisted(pid);
    btn.classList.toggle('bg-rose-50', active);
    btn.classList.toggle('border-rose-300', active);
    btn.classList.toggle('text-rose-600', active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('border-stone-200', !active);
    btn.classList.toggle('text-stone-600', !active);
    const icon = btn.querySelector('i');
    if (icon) {
      icon.className = active ? 'ph-fill ph-heart text-base text-rose-600' : 'ph ph-heart text-base';
    }
    const lbl = btn.querySelector('span');
    if (lbl) lbl.textContent = active ? 'Đã yêu thích' : 'Yêu thích';
  });
}

async function toggleProductWishlist(productId) {
  const pid = Number(productId);
  if (!pid) return;
  try {
    const res = await fetch('api/wishlist.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ product_id: pid, action: 'toggle' })
    });
    if (res.status === 401) {
      // Khách chưa đăng nhập: lưu trên trình duyệt localStorage
      const cur = new Set(getGuestWishlistIds());
      const added = !cur.has(pid);
      if (added) cur.add(pid); else cur.delete(pid);
      const next = Array.from(cur);
      saveGuestWishlistIds(next);
      AppState.wishlistIds = next;
      updateWishlistButtonsUI();
      showToast(added ? 'Đã lưu vào danh sách yêu thích trên thiết bị!' : 'Đã bỏ khỏi danh sách yêu thích.', 'success');
      return;
    }
    const json = await res.json();
    if (json.success) {
      AppState.wishlistIds = (json.product_ids || []).map(Number);
      updateWishlistButtonsUI();
      showToast(json.message || 'Đã cập nhật yêu thích.', 'success');
    } else {
      showToast(json.message || 'Không thể cập nhật yêu thích.', 'warning');
    }
  } catch (e) {
    showToast('Lỗi kết nối khi cập nhật yêu thích.', 'error');
  }
}

async function shareProductDetail(productId) {
  const prod = AppState.activeDetailProduct || findProductInApp(productId);
  const url = prod && prod.slug
    ? `${window.location.origin}${window.location.pathname.replace(/[^/]*$/, '')}product.php?slug=${encodeURIComponent(prod.slug)}`
    : window.location.href;
  const title = prod ? `${prod.name} | Bloomora Florist` : document.title;

  if (navigator.share) {
    try {
      await navigator.share({ title, text: prod?.short_description || title, url });
      return;
    } catch (e) {
      if (e && e.name === 'AbortError') return;
    }
  }
  try {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      await navigator.clipboard.writeText(url);
    } else {
      const tmp = document.createElement('input');
      tmp.value = url;
      document.body.appendChild(tmp);
      tmp.select();
      document.execCommand('copy');
      document.body.removeChild(tmp);
    }
    showToast('Đã sao chép đường dẫn sản phẩm!', 'success');
  } catch (e) {
    showToast('Không thể sao chép link tự động.', 'warning');
  }
}

function copyPromoVoucherCode(code) {
  if (!code) return;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(code).then(() => {
      showToast(`Đã sao chép mã ưu đãi ${code}!`, 'success');
    }).catch(() => showToast(`Mã ưu đãi: ${code}`, 'info'));
  } else {
    showToast(`Mã ưu đãi: ${code}`, 'info');
  }
}

function switchDetailGalleryTo(idx) {
  if (!_detailGalleryList.length) return;
  _detailGalleryIndex = ((idx % _detailGalleryList.length) + _detailGalleryList.length) % _detailGalleryList.length;
  const g = _detailGalleryList[_detailGalleryIndex];
  const thumbsWrap = document.getElementById('detailGalleryThumbs');
  const btnEl = thumbsWrap ? thumbsWrap.querySelectorAll('button')[_detailGalleryIndex] : null;
  switchModalGalleryImage('detail', g.path, btnEl);
  const counterEl = document.getElementById('detailGalleryCounter');
  if (counterEl && _detailGalleryList.length > 1) {
    counterEl.textContent = `${_detailGalleryIndex + 1} / ${_detailGalleryList.length}`;
  }
}

function openDetailLightboxAtCurrent() {
  const prod = AppState.activeDetailProduct;
  openProductImageLightbox(
    _detailGalleryList[_detailGalleryIndex]?.path || prod?.image || prod?.thumbnail || '',
    prod?.name || 'Bloomora Florist',
    _detailGalleryList,
    _detailGalleryIndex
  );
}

function switchProductDetailTab(tabKey) {
  document.querySelectorAll('[data-detail-tab-btn]').forEach(btn => {
    const active = btn.getAttribute('data-detail-tab-btn') === tabKey;
    btn.classList.toggle('border-rose-600', active);
    btn.classList.toggle('text-rose-700', active);
    btn.classList.toggle('bg-rose-50/50', active);
    btn.classList.toggle('border-transparent', !active);
    btn.classList.toggle('text-stone-500', !active);
  });
  document.querySelectorAll('[data-detail-tab-panel]').forEach(panel => {
    panel.classList.toggle('hidden', panel.getAttribute('data-detail-tab-panel') !== tabKey);
  });
}

function updateMobileStickyBar(price, isOut) {
  const bar = document.getElementById('mobileProductStickyBar');
  if (!bar) return;
  bar.classList.remove('hidden');
  const priceEl = document.getElementById('mobileStickyPrice');
  if (priceEl) priceEl.textContent = formatCurrency(price);
  const addBtn = document.getElementById('mobileStickyAddBtn');
  const buyBtn = document.getElementById('mobileStickyBuyBtn');
  if (addBtn) addBtn.disabled = Boolean(isOut);
  if (buyBtn) buyBtn.disabled = Boolean(isOut);
}

function buildProductPromotionsHtml(product) {
  const promos = Array.isArray(product?.active_promotions) ? product.active_promotions : [];
  if (promos.length === 0) return '';
  return `
    <div class="mb-4 p-3.5 rounded-2xl bg-[#FAF6F0] border border-amber-200/80 space-y-2">
      <div class="text-xs font-bold text-amber-900 uppercase tracking-wider">Ưu đãi đang áp dụng</div>
      <div class="space-y-1.5">
        ${promos.map(pr => {
          const discLabel = pr.discount_type === 'percentage'
            ? `Giảm ${Number(pr.discount_value)}%`
            : `Giảm ${formatCurrency(pr.discount_value)}`;
          const minOrder = Number(pr.min_order_value || 0) > 0 ? ` • Đơn từ ${formatCurrency(pr.min_order_value)}` : '';
          const expStr = pr.end_at ? ` • HSD: ${escapeHtml(String(pr.end_at).slice(0, 10))}` : '';
          return `
            <div class="flex items-center justify-between gap-2 bg-white px-3 py-2 rounded-xl border border-amber-100 text-xs">
              <div class="min-w-0">
                <div class="font-bold text-stone-800 truncate">${escapeHtml(pr.title)} <span class="text-rose-600">(${discLabel})</span></div>
                <div class="text-[10px] text-stone-500">Mã: <strong class="font-mono text-stone-800">${escapeHtml(pr.code)}</strong>${minOrder}${expStr}</div>
              </div>
              <button type="button" onclick="copyPromoVoucherCode('${escapeHtml(pr.code)}')"
                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] shrink-0 transition">
                Sao chép
              </button>
            </div>`;
        }).join('')}
      </div>
    </div>
  `;
}

function addDetailProductToCart(buyNow = false) {
  if (_detailActionBusy) return;
  const product = AppState.activeDetailProduct;
  if (!product) return;

  _detailActionBusy = true;
  setTimeout(() => { _detailActionBusy = false; }, 500);

  const ribbonInput = document.getElementById('detailCardMsgInput');
  const packNoteInput = document.getElementById('detailPackNoteInput');
  const checkedAddons = Array.from(document.querySelectorAll('input[name="detail_addon"]:checked'))
    .map(input => (typeof GIFT_ADDONS !== 'undefined' ? GIFT_ADDONS.find(a => a.id === input.value) : null))
    .filter(Boolean);

  const ok = addToCart(
    product.id,
    AppState.activeDetailQty || 1,
    ribbonInput ? ribbonInput.value.trim() : '',
    checkedAddons,
    {
      variantId: AppState.activeDetailVariant ? AppState.activeDetailVariant.id : null,
      packNote: packNoteInput ? packNoteInput.value.trim() : ''
    }
  );
  if (!ok) return;

  const detailModal = document.getElementById('productDetailModal');
  if (detailModal && !detailModal.classList.contains('hidden')) {
    closeProductDetailModal();
  }
  if (buyNow) {
    openCheckoutDrawer();
  }
}

function renderProductDetailBody(product, targetContainerId = 'productDetailContent', options = {}) {
  const content = document.getElementById(targetContainerId);
  if (!content || !product) return;

  const isDedicated = Boolean(options && options.isDedicatedPage);
  const activeVar = AppState.activeDetailVariant || getDefaultVariantForProduct(product);
  AppState.activeDetailVariant = activeVar;

  const gallery = buildProductGalleryImages(product);
  _detailGalleryList = gallery;
  _detailGalleryIndex = 0;

  const mainPhoto = gallery[0]?.path || product.image || product.thumbnail || 'img/placeholder.jpg';
  const tags = Array.isArray(product.tags) ? product.tags : [];
  const effPrice = activeVar ? Number(activeVar.price) : Number(product.price);
  const effOrig = activeVar
    ? (Number(activeVar.original_price || 0) > effPrice ? Number(activeVar.original_price) : 0)
    : (Number(product.originalPrice || product.price) > effPrice ? Number(product.originalPrice) : 0);
  const discountPct = effOrig > effPrice ? Math.round((1 - (effPrice / effOrig)) * 100) : 0;
  const effSku = activeVar ? (activeVar.sku || product.sku || product.id) : (product.sku || product.id);
  const availStock = getEffectiveProductStock(product, activeVar);
  const isOut = availStock <= 0;
  const soldCount = Number(product.sold_count || 0);
  const wishlisted = isProductWishlisted(product.id);

  const typeCode = product.product_type_code || '';
  const customPlaceholder = (typeCode === 'stand' || typeCode === 'wreath')
    ? 'Ví dụ: Công ty ABC Chúc Mừng Khai Trương Hồng Phát'
    : typeCode === 'greeting_card'
      ? 'Ví dụ: Chúc mừng ngày đặc biệt tràn ngập yêu thương...'
      : 'Ví dụ: Chúc bạn luôn vui vẻ và hạnh phúc...';

  const related = Array.isArray(product.related_products) ? product.related_products : [];
  related.forEach(rp => cacheHydratedProduct(rp));
  const specsHtml = buildProductDynamicSpecsHtml(product, false);

  content.innerHTML = `
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <!-- Cột trái: Thư viện ảnh, Prev/Next, Swipe & Lightbox -->
      <div class="lg:col-span-5 space-y-3.5">
        <div id="detailMainImgWrap" class="rounded-2xl overflow-hidden aspect-square bg-stone-100 shadow-sm relative border border-stone-200/70 group">
          <img id="detailMainImg" src="${escapeHtml(mainPhoto)}" alt="${escapeHtml(product.name)}"
               onerror="bloomoraHandleImgError(this, '${escapeHtml(product.name)}')"
               onclick="openDetailLightboxAtCurrent()"
               class="w-full h-full object-cover cursor-zoom-in transition duration-300" />

          ${gallery.length > 1 ? `
            <button type="button" onclick="event.stopPropagation(); switchDetailGalleryTo(_detailGalleryIndex - 1)"
              aria-label="Ảnh trước"
              class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-stone-800 shadow flex items-center justify-center transition">
              <i class="ph ph-caret-left text-lg"></i>
            </button>
            <button type="button" onclick="event.stopPropagation(); switchDetailGalleryTo(_detailGalleryIndex + 1)"
              aria-label="Ảnh tiếp theo"
              class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-stone-800 shadow flex items-center justify-center transition">
              <i class="ph ph-caret-right text-lg"></i>
            </button>
            <span id="detailGalleryCounter" class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full bg-black/55 text-white text-[11px] font-mono">
              1 / ${gallery.length}
            </span>
          ` : ''}

          <button type="button" onclick="openDetailLightboxAtCurrent()"
                  aria-label="Phóng to ảnh"
                  class="absolute bottom-3 right-3 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-stone-700 shadow flex items-center justify-center transition" title="Phóng to ảnh">
            <i class="ph ph-magnifying-glass-plus text-lg"></i>
          </button>

          <div class="absolute top-3.5 left-3.5 flex flex-col gap-1.5">
            ${product.product_type_name ? `
              <span class="text-xs font-bold px-3 py-1 rounded-full bg-white/95 text-stone-800 shadow-xs border border-stone-200 w-fit">
                ${escapeHtml(product.product_type_name)}
              </span>
            ` : ''}
            ${discountPct > 0 ? `
              <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-rose-600 text-white shadow-xs w-fit">-${discountPct}%</span>
            ` : ''}
            ${tags.slice(0, 2).map(t => `<span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-stone-900/85 text-white shadow-xs w-fit">${escapeHtml(t)}</span>`).join('')}
          </div>
        </div>

        ${gallery.length > 1 ? `
          <div id="detailGalleryThumbs" class="flex items-center gap-2 overflow-x-auto pb-1">
            ${gallery.map((g, idx) => `
              <button type="button" onclick="switchDetailGalleryTo(${idx})"
                class="w-16 h-20 rounded-xl overflow-hidden border shrink-0 transition ${idx === 0 ? 'ring-2 ring-rose-500 border-rose-500' : 'border-stone-200 opacity-75 hover:opacity-100'}">
                <img src="${escapeHtml(g.thumb || g.path)}" alt="${escapeHtml(g.alt)}" loading="lazy" class="w-full h-full object-cover" />
              </button>
            `).join('')}
          </div>
        ` : ''}
      </div>

      <!-- Cột phải: Thông tin sản phẩm, Giá, Khuyến mãi, Biến thể & Hành động -->
      <div class="lg:col-span-7 flex flex-col justify-between space-y-5">
        <div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500 mb-2">
            <span class="uppercase tracking-wider font-bold text-rose-600">${escapeHtml(product.categoryName || 'Hoa Tươi Bloomora')}</span>
            <span>SKU: <strong id="detailSkuDisplay" class="font-mono text-stone-800">${escapeHtml(effSku)}</strong></span>
          </div>

          <h1 class="text-2xl sm:text-3xl font-bold text-stone-900 font-serif-title mb-2.5">${escapeHtml(product.name)}</h1>

          <div class="flex flex-wrap items-center gap-3 mb-4 text-xs">
            ${Number(product.reviewsCount || 0) > 0 ? `
              <button type="button" onclick="scrollToReviews()" class="flex items-center text-amber-500 font-semibold hover:underline">
                <span class="flex text-amber-400 mr-1.5 text-sm">${renderStarsHTML(product.rating)}</span>
                <strong class="text-stone-900 text-sm mr-1">${Number(product.rating).toFixed(1)}</strong>
                <span class="text-stone-500">(${Number(product.reviewsCount)} đánh giá)</span>
              </button>
            ` : `
              <span class="text-stone-400 font-medium">Chưa có đánh giá</span>
            `}
            ${soldCount > 0 ? `<span class="text-stone-500">• Đã bán <strong class="text-stone-800">${soldCount}</strong></span>` : ''}
            <span id="detailStockDisplay">
              ${isOut
                ? '<span class="text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Tạm hết hàng</span>'
                : `<span class="text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full text-[11px] font-bold">Còn ${availStock} sản phẩm</span>`}
            </span>
          </div>

          <div class="flex items-center flex-wrap gap-3 mb-4 p-4 rounded-2xl bg-rose-50/50 border border-rose-100">
            <span id="detailPriceDisplay" class="text-3xl font-extrabold text-rose-600 font-serif-title">${formatCurrency(effPrice)}</span>
            <span id="detailOrigPriceDisplay" class="text-sm text-stone-400 line-through ${effOrig > effPrice ? '' : 'hidden'}">${effOrig > effPrice ? formatCurrency(effOrig) : ''}</span>
            <span id="detailDiscountBadge" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-rose-600 text-white ${effOrig > effPrice ? '' : 'hidden'}">
              ${effOrig > effPrice ? `Giảm ${discountPct}% • Tiết kiệm ${formatCurrency(effOrig - effPrice)}` : ''}
            </span>
          </div>

          ${product.short_description ? `
            <p class="text-stone-700 text-sm leading-relaxed mb-4">${escapeHtml(product.short_description)}</p>
          ` : ''}

          <!-- Khuyến mãi & Voucher đang áp dụng -->
          ${buildProductPromotionsHtml(product)}

          <!-- Chọn Biến thể -->
          <div id="detailVariantsWrap">
            ${buildVariantSelectorHtml('detail', product, activeVar)}
          </div>

          <!-- Thành phần Combo (nếu có) -->
          <div id="detailComboWrap">
            ${buildComboItemsHtml(product)}
          </div>

          <!-- Thông báo khi sản phẩm / biến thể đang chọn tạm hết hàng -->
          <div id="detailOutOfStockBanner" class="${isOut ? '' : 'hidden'} mb-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
            <i class="ph ph-warning-circle text-lg text-amber-600 shrink-0 mt-0.5"></i>
            <div>
              <strong class="block">Mẫu hoa này hiện tạm hết hàng</strong>
              <span class="text-[11px] text-amber-800">Bạn có thể lưu vào Yêu thích hoặc bấm "Tư vấn AI về mẫu hoa này" để tìm mẫu tương tự đang có sẵn.</span>
            </div>
          </div>

          <!-- Tùy chỉnh lời chúc & ghi chú -->
          <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200/80 space-y-2.5 mb-4">
            <span class="text-xs font-bold text-stone-800 block">Tùy chỉnh lời chúc / băng rôn / đóng gói</span>
            <input type="text" id="detailCardMsgInput" placeholder="${escapeHtml(customPlaceholder)}"
              class="w-full text-xs px-3 py-2.5 bg-white border border-stone-300 rounded-xl focus:ring-2 focus:ring-rose-500 focus:outline-none" />
            <input type="text" id="detailPackNoteInput" placeholder="Ghi chú riêng cho Florist (nếu có)..."
              class="w-full text-xs px-3 py-2 bg-white border border-stone-200 rounded-xl focus:ring-2 focus:ring-rose-500 focus:outline-none" />
          </div>

          <!-- Quà tặng kèm thêm -->
          <div class="mb-4">
            <span class="text-xs font-bold text-stone-700 block mb-2">Chọn thêm quà tặng đi kèm:</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              ${(typeof GIFT_ADDONS !== 'undefined' ? GIFT_ADDONS : []).map(addon => `
                <label class="flex items-center p-2.5 bg-white border border-stone-200 rounded-xl cursor-pointer hover:border-rose-400 transition text-xs">
                  <input type="checkbox" name="detail_addon" value="${escapeHtml(addon.id)}" class="rounded text-rose-600 focus:ring-rose-500 mr-2">
                  <div class="flex-1 truncate">
                    <span class="font-medium text-stone-800 block truncate">${escapeHtml(addon.name)}</span>
                    <span class="text-rose-600 font-semibold">+${formatCurrency(addon.price)}</span>
                  </div>
                </label>
              `).join('')}
            </div>
          </div>
        </div>

        <!-- Số lượng, Mua ngay, Thêm giỏ, Yêu thích, Chia sẻ & Tư vấn AI -->
        <div class="pt-4 border-t border-stone-200 space-y-3">
          <div class="flex flex-wrap sm:flex-nowrap items-stretch gap-2.5">
            <div class="flex items-center border border-stone-300 rounded-xl overflow-hidden bg-white h-11 shrink-0">
              <button id="detailQtyDecBtn" type="button" aria-label="Giảm số lượng" onclick="decrementDetailQty()" ${isOut ? 'disabled' : ''} class="px-3.5 h-full text-stone-600 hover:bg-stone-100 disabled:opacity-40"><i class="ph ph-minus"></i></button>
              <input id="detailQtyDisplay" type="number" min="1" inputmode="numeric" value="1" ${isOut ? 'disabled' : ''}
                onfocus="this.select()"
                onkeydown="if(['e','E','+','-','.'].includes(event.key))event.preventDefault();"
                oninput="setDetailQty(this.value, true)" onchange="setDetailQty(this.value, false)"
                class="w-12 h-full text-center font-bold text-sm text-stone-900 border-x border-stone-200 focus:bg-rose-50/40 focus:outline-none disabled:bg-stone-100 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
              <button id="detailQtyIncBtn" type="button" aria-label="Tăng số lượng" onclick="incrementDetailQty()" ${isOut ? 'disabled' : ''} class="px-3.5 h-full text-stone-600 hover:bg-stone-100 disabled:opacity-40"><i class="ph ph-plus"></i></button>
            </div>

            <button id="detailAddToCartBtn" type="button" onclick="addDetailProductToCart(false)" ${isOut ? 'disabled' : ''}
              class="flex-1 min-w-[130px] h-11 px-4 bg-rose-50 text-rose-700 hover:bg-rose-100 disabled:bg-stone-100 disabled:text-stone-400 rounded-xl font-bold text-sm whitespace-nowrap transition flex items-center justify-center">
              <span>${isOut ? 'Tạm hết hàng' : 'Thêm Giỏ Hàng'}</span>
            </button>

            <button id="detailBuyNowBtn" type="button" onclick="addDetailProductToCart(true)" ${isOut ? 'disabled' : ''}
              class="flex-1 min-w-[130px] h-11 px-4 bg-rose-600 hover:bg-rose-700 disabled:bg-stone-300 text-white rounded-xl font-bold text-sm whitespace-nowrap shadow-lg shadow-rose-600/25 transition flex items-center justify-center">
              <span>Mua Ngay</span>
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" data-wishlist-btn="${product.id}" onclick="toggleProductWishlist(${product.id})"
              class="px-3.5 py-2 rounded-xl border font-semibold transition inline-flex items-center gap-1.5 ${wishlisted ? 'bg-rose-50 border-rose-300 text-rose-600' : 'bg-white border-stone-200 text-stone-600 hover:border-rose-300'}">
              <i class="${wishlisted ? 'ph-fill ph-heart text-base text-rose-600' : 'ph ph-heart text-base'}"></i>
              <span>${wishlisted ? 'Đã yêu thích' : 'Yêu thích'}</span>
            </button>

            <button type="button" onclick="shareProductDetail(${product.id})"
              class="px-3.5 py-2 rounded-xl border border-stone-200 bg-white hover:border-stone-300 text-stone-600 font-semibold transition inline-flex items-center gap-1.5">
              <i class="ph ph-share-network text-base"></i>
              <span>Chia sẻ</span>
            </button>

            <button type="button" onclick="if(typeof openBloomoraChatWithProduct==='function'){openBloomoraChatWithProduct(AppState.activeDetailProduct);}else{document.getElementById('bloomora-chat-btn')?.click();}"
              class="px-3.5 py-2 rounded-xl border border-amber-200 bg-[#FAF6F0] hover:bg-amber-50 text-amber-900 font-semibold transition inline-flex items-center gap-1.5 ml-auto">
              <i class="ph ph-chat-circle-text text-base text-rose-600"></i>
              <span>Tư vấn AI về mẫu hoa này</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- KHU VỰC THÔNG TIN CHI TIẾT 5 TAB -->
    <div class="mt-8 pt-6 border-t border-stone-200">
      <div class="flex items-center gap-1 overflow-x-auto border-b border-stone-200 pb-px mb-5 text-xs">
        <button type="button" data-detail-tab-btn="desc" onclick="switchProductDetailTab('desc')"
          class="px-4 py-2.5 font-bold border-b-2 border-rose-600 text-rose-700 bg-rose-50/50 rounded-t-xl whitespace-nowrap transition">
          Mô tả sản phẩm
        </button>
        <button type="button" data-detail-tab-btn="specs" onclick="switchProductDetailTab('specs')"
          class="px-4 py-2.5 font-bold border-b-2 border-transparent text-stone-500 hover:text-stone-800 rounded-t-xl whitespace-nowrap transition">
          Thông số &amp; Đặc điểm
        </button>
        <button type="button" data-detail-tab-btn="care" onclick="switchProductDetailTab('care')"
          class="px-4 py-2.5 font-bold border-b-2 border-transparent text-stone-500 hover:text-stone-800 rounded-t-xl whitespace-nowrap transition">
          Hướng dẫn bảo quản
        </button>
        <button type="button" data-detail-tab-btn="delivery" onclick="switchProductDetailTab('delivery')"
          class="px-4 py-2.5 font-bold border-b-2 border-transparent text-stone-500 hover:text-stone-800 rounded-t-xl whitespace-nowrap transition">
          Chính sách giao hàng
        </button>
        <button type="button" data-detail-tab-btn="return" onclick="switchProductDetailTab('return')"
          class="px-4 py-2.5 font-bold border-b-2 border-transparent text-stone-500 hover:text-stone-800 rounded-t-xl whitespace-nowrap transition">
          Đổi trả &amp; Hỗ trợ
        </button>
      </div>

      <div data-detail-tab-panel="desc" class="space-y-3 text-sm text-stone-700 leading-relaxed">
        ${product.short_description ? `<p class="whitespace-pre-line">${escapeHtml(product.short_description)}</p>` : ''}
        ${product.meaning ? `
          <div class="p-4 rounded-2xl bg-[#FAF6F0] border border-stone-200/70">
            <h4 class="text-xs font-bold uppercase tracking-wider text-rose-700 mb-1">Ý nghĩa thiết kế</h4>
            <p class="text-sm text-stone-700 whitespace-pre-line">${escapeHtml(product.meaning)}</p>
          </div>
        ` : ''}
        ${(!product.short_description && !product.meaning) ? `<p class="text-xs text-stone-400 italic">Mô tả chi tiết cho sản phẩm này đang được Bloomora cập nhật.</p>` : ''}
      </div>

      <div data-detail-tab-panel="specs" class="hidden">
        ${specsHtml || '<p class="text-xs text-stone-400 italic">Thông số chi tiết cho sản phẩm này đang được cập nhật.</p>'}
      </div>

      <div data-detail-tab-panel="care" class="hidden text-sm text-stone-700 leading-relaxed">
        ${product.care_guide
          ? `<div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/70 whitespace-pre-line">${escapeHtml(product.care_guide)}</div>`
          : '<p class="text-xs text-stone-400 italic">Hướng dẫn bảo quản chi tiết cho mẫu hoa này đang được cập nhật. Bạn có thể hỏi Trợ lý AI hoặc liên hệ Bloomora để được tư vấn trực tiếp.</p>'}
      </div>

      <div data-detail-tab-panel="delivery" class="hidden space-y-3 text-sm text-stone-700 leading-relaxed">
        ${product.prep_time ? `<div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/70"><strong class="text-stone-900">Thời gian chuẩn bị:</strong> ${escapeHtml(product.prep_time)}</div>` : ''}
        ${product.delivery_conditions
          ? `<div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/70 whitespace-pre-line">${escapeHtml(product.delivery_conditions)}</div>`
          : (!product.prep_time ? '<p class="text-xs text-stone-400 italic">Thông tin giao hàng chi tiết của mẫu hoa này đang được cập nhật.</p>' : '')}
      </div>

      <div data-detail-tab-panel="return" class="hidden text-sm text-stone-700 leading-relaxed">
        ${product.replacement_policy
          ? `<div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/70 whitespace-pre-line">${escapeHtml(product.replacement_policy)}</div>`
          : '<p class="text-xs text-stone-400 italic">Chính sách đổi trả &amp; hỗ trợ riêng cho sản phẩm này đang được cập nhật. Nếu cần hỗ trợ nhanh, vui lòng <a href="contact.php" class="text-rose-600 underline font-semibold">liên hệ Bloomora</a>.</p>'}
      </div>
    </div>

    ${related.length > 0 ? `
      <div class="mt-8 pt-6 border-t border-stone-200">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-serif-title text-lg font-bold text-stone-900">Sản Phẩm Liên Quan &amp; Gợi Ý</h3>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
          ${related.map(rp => {
            const rpHref = `product.php?slug=${encodeURIComponent(rp.slug || rp.id)}`;
            const rpClick = isDedicated ? `window.location.href='${rpHref}'` : `openProductDetailModal('${escapeHtml(rp.slug || rp.id)}')`;
            const rpPrice = Number(rp.price_min ?? rp.price);
            const rpOrig = Number(rp.originalPrice || rp.price);
            const rpHasVars = Array.isArray(rp.variants) && rp.variants.length > 0;
            const rpOut = !rpHasVars && getEffectiveProductStock(rp) <= 0;
            return `
              <div class="group bg-white rounded-2xl border border-stone-200/80 overflow-hidden hover:border-rose-300 hover:shadow-md transition flex flex-col justify-between">
                <div onclick="${rpClick}" class="cursor-pointer">
                  <div class="aspect-square bg-stone-100 overflow-hidden relative">
                    <img src="${escapeHtml(rp.thumbnail_small || rp.image || rp.thumbnail)}" alt="${escapeHtml(rp.name)}"
                         onerror="bloomoraHandleImgError(this, '${escapeHtml(rp.name)}')"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy" />
                  </div>
                  <div class="p-3 pb-2">
                    <div class="text-[10px] text-stone-400 font-semibold mb-0.5 truncate">${escapeHtml(rp.product_type_name || rp.categoryName || '')}</div>
                    <div class="text-xs font-bold text-stone-900 line-clamp-2 group-hover:text-rose-600 transition mb-1">${escapeHtml(rp.name)}</div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <span class="text-xs font-extrabold text-rose-600">${formatCurrency(rpPrice)}</span>
                      ${rpOrig > rpPrice ? `<span class="text-[10px] text-stone-400 line-through">${formatCurrency(rpOrig)}</span>` : ''}
                    </div>
                    ${Number(rp.reviewsCount || 0) > 0 ? `<div class="text-[10px] text-amber-600 mt-1 font-semibold">★ ${Number(rp.rating).toFixed(1)} (${Number(rp.reviewsCount)})</div>` : ''}
                  </div>
                </div>
                <div class="px-3 pb-3 pt-1">
                  <button type="button" ${rpOut ? 'disabled' : ''} onclick="addToCart(${rp.id}, 1)"
                    class="w-full py-1.5 rounded-xl bg-stone-50 hover:bg-rose-50 disabled:bg-stone-100 disabled:text-stone-400 text-stone-700 hover:text-rose-700 border border-stone-200 hover:border-rose-200 text-[11px] font-bold transition">
                    ${rpOut ? 'Hết hàng' : 'Thêm giỏ'}
                  </button>
                </div>
              </div>
            `;
          }).join('')}
        </div>
      </div>
    ` : ''}
  `;

  // Gắn sự kiện vuốt (touch swipe) trên ảnh chính cho Mobile
  const imgWrap = document.getElementById('detailMainImgWrap');
  if (imgWrap && gallery.length > 1) {
    let startX = null;
    imgWrap.addEventListener('touchstart', (ev) => { startX = ev.touches?.[0]?.clientX ?? null; }, { passive: true });
    imgWrap.addEventListener('touchend', (ev) => {
      if (startX === null) return;
      const dx = (ev.changedTouches?.[0]?.clientX ?? startX) - startX;
      startX = null;
      if (Math.abs(dx) > 40) switchDetailGalleryTo(_detailGalleryIndex + (dx < 0 ? 1 : -1));
    }, { passive: true });
  }

  if (isDedicated) {
    updateMobileStickyBar(effPrice, isOut);
  }
}

