async function fetchCategories() {
  try {
    const res = await fetch('api/categories.php');
    if (res.ok) {
      const json = await res.json();
      if (json.success && json.data) {
        AppState.categories = json.data;
      }
    }
  } catch (e) {
    console.warn('API Categories chưa sẵn sàng, dùng dữ liệu khởi tạo:', e);
  }
  renderCategories();
}

// Render danh mục ở thanh menu & bộ lọc
function renderCategories() {
  const container = document.getElementById('categoryContainer');
  const rawCats = Array.isArray(AppState.categories) ? AppState.categories : [];
  const allEntry = rawCats.find(c => (c.slug || c.id) === 'all');
  // Bỏ item 'all' khỏi danh sách con để không trùng 2 nút "Tất cả"
  const subCats = rawCats.filter(c => (c.slug || c.id) !== 'all');
  const activeSlugs = new Set(subCats.map(c => c.slug || c.id));

  if (AppState.category !== 'all' && activeSlugs.size > 0 && !activeSlugs.has(AppState.category)) {
    const isLanAlias = AppState.category === 'lan-ho-diep' && activeSlugs.has('thiet-ke-dac-biet');
    if (!isLanAlias) {
      AppState.category = 'all';
    }
  }

  // Đồng bộ liên kết danh mục trên thanh điều hướng phụ (ẩn danh mục đã tắt ở Admin)
  document.querySelectorAll('[data-nav-cat]').forEach(el => {
    const slug = el.getAttribute('data-nav-cat');
    const visible = activeSlugs.size === 0 || activeSlugs.has(slug) || (slug === 'lan-ho-diep' && activeSlugs.has('thiet-ke-dac-biet'));
    el.classList.toggle('hidden', !visible);
  });

  // Đồng bộ dropdown chọn dịp ở Hero section (không nhân đôi option 'all')
  const heroOccEl = document.getElementById('heroOccasionSelect');
  if (heroOccEl && subCats.length > 0) {
    const targetVal = AppState.category !== 'all' && activeSlugs.has(AppState.category)
      ? AppState.category
      : (heroOccEl.value && activeSlugs.has(heroOccEl.value) ? heroOccEl.value : 'all');
    const optsHtml = ['<option value="all">Tất cả các dịp</option>']
      .concat(subCats.map(cat => {
        const slug = escapeHtml(cat.slug || cat.id || '');
        const label = escapeHtml(cat.name || '');
        return `<option value="${slug}">${label}</option>`;
      }))
      .join('');
    heroOccEl.innerHTML = optsHtml;
    heroOccEl.value = targetVal;
  }

  if (!container) return;

  const allCount = allEntry && allEntry.product_count !== undefined
    ? `<span class="text-[10px] opacity-75 font-mono">(${Number(allEntry.product_count) || 0})</span>`
    : '';
  const allPill = `
    <button type="button" onclick="setCategory('all')"
      class="category-pill shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium transition-all duration-200 border ${
        AppState.category === 'all'
          ? 'active bg-rose-700 text-white border-rose-700 shadow-xs'
          : 'bg-white text-stone-700 border-stone-200 hover:border-rose-300 hover:text-rose-700'
      }">
      <span>Tất cả</span>
      ${allCount}
    </button>
  `;

  container.innerHTML = allPill + subCats.map(cat => {
    const catSlug = escapeHtml(cat.slug || cat.id || '');
    const rawSlug = cat.slug || cat.id;
    const isActive = rawSlug === AppState.category;
    return `
      <button type="button"
        onclick="setCategory('${catSlug}')"
        class="category-pill shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium transition-all duration-200 border ${
          isActive
            ? 'active bg-rose-700 text-white border-rose-700 shadow-xs'
            : 'bg-white text-stone-700 border-stone-200 hover:border-rose-300 hover:text-rose-700'
        }"
      >
        <span>${escapeHtml(cat.name || '')}</span>
        ${cat.product_count !== undefined ? `<span class="text-[10px] opacity-75 font-mono">(${Number(cat.product_count) || 0})</span>` : ''}
      </button>
    `;
  }).join('');
}

function toggleCategoryExpand() {
  AppState.showAllCategories = !AppState.showAllCategories;
  renderCategories();
}

// 1B. GỌI API LẤY LOẠI SẢN PHẨM & BỘ LỌC THUỘC TÍNH ĐỘNG (api/product_types.php)
async function fetchProductTypes() {
  try {
    const res = await fetch('api/product_types.php');
    if (res.ok) {
      const json = await res.json();
      if (json.success && Array.isArray(json.data)) {
        AppState.productTypes = json.data;
        AppState.globalFilters = Array.isArray(json.global_filters) ? json.global_filters : [];
      }
    }
  } catch (e) {
    console.warn('Chưa tải được product_types:', e);
  }
  renderProductTypes();
  renderDynamicAttributeFilters();
}

function renderProductTypes() {
  const container = document.getElementById('productTypeContainer');
  const section = document.getElementById('productTypeSection');
  if (!container) return;
  const activeTypes = (AppState.productTypes || []).filter(t => Number(t.active_product_count || 0) > 0);
  if (activeTypes.length === 0) {
    container.innerHTML = '';
    if (section) section.classList.add('hidden');
    return;
  }
  if (section) section.classList.remove('hidden');
  const allBtn = `
    <button type="button" onclick="setProductType('all')"
      class="w-full px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition flex items-center justify-center ${
        AppState.productType === 'all'
          ? 'bg-stone-900 text-white border-stone-900 shadow-xs'
          : 'bg-white text-stone-600 border-stone-200 hover:border-rose-300 hover:text-rose-600'
      }">
      <span>Tất cả</span>
    </button>`;
  const typeBtns = activeTypes.map(t => {
    const active = AppState.productType === t.code;
    return `
      <button type="button" onclick="setProductType('${escapeHtml(t.code)}')"
        class="w-full px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition flex items-center justify-between gap-1 min-w-0 ${
          active
            ? 'bg-stone-900 text-white border-stone-900 shadow-xs'
            : 'bg-white text-stone-600 border-stone-200 hover:border-rose-300 hover:text-rose-600'
        }">
        <span class="truncate">${escapeHtml(t.name)}</span>
        <span class="text-[10px] opacity-70 font-mono shrink-0">(${Number(t.active_product_count || 0)})</span>
      </button>`;
  }).join('');
  container.innerHTML = allBtn + typeBtns;
}

function setProductType(typeCode) {
  AppState.productType = typeCode || 'all';
  AppState.dynamicFilters = {};
  AppState.page = 1;
  renderProductTypes();
  renderDynamicAttributeFilters();
  fetchProducts(1);
}

function renderDynamicAttributeFilters() {
  const bar = document.getElementById('dynamicAttributeFiltersBar');
  if (!bar) return;

  const isAll = AppState.productType === 'all';
  const tObj = !isAll ? (AppState.productTypes || []).find(t => t.code === AppState.productType) : null;
  const filters = isAll ? (AppState.globalFilters || []) : (tObj ? (tObj.filters || []) : []);

  if (filters.length === 0) {
    bar.classList.add('hidden');
    bar.innerHTML = '';
    return;
  }

  const renderControl = (f) => {
    const curVal = AppState.dynamicFilters[f.code] || 'all';
    const hasColorSwatches = (f.data_type === 'color' || f.code === 'dominant_color') && (f.options || []).some(o => o.color_hex);

    if (hasColorSwatches) {
      return `
        <div class="space-y-1">
          <span class="block text-[11px] font-semibold text-stone-600">${escapeHtml(f.name)}</span>
          <div class="flex flex-wrap gap-1">
            <button type="button" onclick="setDynamicAttrFilter('${escapeHtml(f.code)}', 'all')"
              class="px-2 py-0.5 rounded-md text-[10px] font-semibold border transition ${curVal === 'all' ? 'bg-stone-900 text-white border-stone-900' : 'bg-white text-stone-600 border-stone-200 hover:border-rose-300'}">
              Tất cả
            </button>
            ${(f.options || []).map(o => {
              const active = String(curVal) === String(o.option_value);
              return `
                <button type="button" onclick="setDynamicAttrFilter('${escapeHtml(f.code)}', '${escapeHtml(o.option_value)}')"
                  class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold border transition ${active ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-stone-700 border-stone-200 hover:border-rose-300'}">
                  ${o.color_hex ? `<span class="w-2.5 h-2.5 rounded-full border border-stone-300 shrink-0" style="background:${escapeHtml(o.color_hex)}"></span>` : ''}
                  <span>${escapeHtml(o.option_label)}</span>
                </button>`;
            }).join('')}
          </div>
        </div>
      `;
    }

    const opts = (f.options || []).map(o =>
      `<option value="${escapeHtml(o.option_value)}" ${String(curVal) === String(o.option_value) ? 'selected' : ''}>${escapeHtml(o.option_label)}</option>`
    ).join('');
    return `
      <label class="block space-y-0.5">
        <span class="block text-[11px] font-semibold text-stone-600">${escapeHtml(f.name)}</span>
        <select onchange="setDynamicAttrFilter('${escapeHtml(f.code)}', this.value)" class="w-full h-7 text-[11px] font-medium text-stone-900 bg-white border border-stone-200 rounded-lg px-2 focus:outline-none focus:border-rose-400">
          <option value="all">Tất cả</option>
          ${opts}
        </select>
      </label>
    `;
  };

  const DEFAULT_VISIBLE = 2;
  const primaryFilters = filters.slice(0, DEFAULT_VISIBLE);
  const extraFilters = filters.slice(DEFAULT_VISIBLE);
  const activeDynCount = Object.values(AppState.dynamicFilters || {}).filter(v => v && v !== 'all').length;
  const shouldOpenAccordion = AppState.attrAccordionOpen !== undefined ? AppState.attrAccordionOpen : (!isAll || activeDynCount > 0);
  const showMore = Boolean(AppState.showMoreAttrFilters) || extraFilters.some(f => AppState.dynamicFilters[f.code] && AppState.dynamicFilters[f.code] !== 'all');
  const heading = isAll ? 'Thuộc tính nổi bật' : `Thuộc tính: ${escapeHtml(tObj.name)}`;

  bar.innerHTML = `
    <details class="group" ${shouldOpenAccordion ? 'open' : ''} ontoggle="AppState.attrAccordionOpen = this.open">
      <summary class="flex items-center justify-between cursor-pointer list-none select-none text-[11px] font-bold text-stone-700 uppercase tracking-wider">
        <span class="inline-flex items-center gap-1.5">
          <span>${heading}</span>
          ${activeDynCount > 0 ? `<span class="px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[10px] font-bold">${activeDynCount}</span>` : ''}
        </span>
        <i class="ph ph-caret-down text-xs text-stone-400 transition-transform group-open:rotate-180"></i>
      </summary>
      <div class="mt-2 space-y-2">
        ${primaryFilters.map(renderControl).join('')}
        ${extraFilters.length > 0 ? `
          <div class="${showMore ? 'space-y-2 pt-1.5 border-t border-stone-200/60' : 'hidden'}" id="extraAttrFiltersWrap">
            ${extraFilters.map(renderControl).join('')}
          </div>
          <button type="button" onclick="toggleMoreAttrFilters()"
            class="w-full py-1 text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:bg-rose-50/70 rounded-lg transition inline-flex items-center justify-center gap-1">
            <span>${showMore ? 'Thu gọn bộ lọc' : `Xem thêm bộ lọc (${extraFilters.length})`}</span>
            <i class="ph ${showMore ? 'ph-caret-up' : 'ph-caret-down'} text-xs"></i>
          </button>
        ` : ''}
      </div>
    </details>
  `;
  bar.classList.remove('hidden');
}

function toggleMoreAttrFilters() {
  AppState.showMoreAttrFilters = !AppState.showMoreAttrFilters;
  renderDynamicAttributeFilters();
}

function setDynamicAttrFilter(attrCode, val) {
  if (!val || val === 'all') {
    delete AppState.dynamicFilters[attrCode];
  } else {
    AppState.dynamicFilters[attrCode] = val;
  }
  AppState.page = 1;
  renderDynamicAttributeFilters();
  fetchProducts(1);
}

// 2. GỌI API LẤY SẢN PHẨM TỪ MYSQL KÈM BỘ LỌC (api/products.php)
async function fetchProducts(page = null) {
  if (page !== null) AppState.page = Math.max(1, page);
  const container = document.getElementById('productsGrid');
  if (container) {
    container.innerHTML = `
      <div class="col-span-full py-16 text-center text-stone-400">
        <div class="w-10 h-10 border-4 border-rose-600 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
        <p class="text-xs font-semibold">Đang tải sản phẩm từ kho Bloomora...</p>
      </div>
    `;
  }

  try {
    const params = new URLSearchParams({
      category: AppState.category,
      product_type: AppState.productType,
      price: AppState.priceRange,
      color: AppState.color,
      on_sale: AppState.onSale ? '1' : '0',
      in_stock: AppState.inStockOnly ? '1' : '0',
      q: AppState.searchQuery,
      sort: AppState.sortBy,
      page: AppState.page,
      limit: AppState.limit
    });
    if (AppState.dynamicFilters && Object.keys(AppState.dynamicFilters).length > 0) {
      params.set('filters', JSON.stringify(AppState.dynamicFilters));
    }

    const res = await fetch(`api/products.php?${params.toString()}`);
    if (res.ok) {
      const json = await res.json();
      if (json.success && json.data) {
        AppState.filteredProducts = json.data;
        AppState.products = json.data;
        AppState.pagination = json.pagination || null;
        renderProducts();
        renderProductsPagination(AppState.pagination);
        renderActiveFilters();
        return;
      }
    }
  } catch (e) {
    console.warn('Lỗi gọi API Products, sử dụng local filter fallback:', e);
  }

  // Fallback lọc offline nếu cần
  filterProductsOffline();
}

function renderProductsPagination(pag) {
  const el = document.getElementById('productsPagination');
  const viewAllBtn = document.getElementById('viewAllProductsBtn');
  if (viewAllBtn) {
    const total = Number(pag?.total || 0);
    if (total > 8) {
      viewAllBtn.classList.remove('hidden');
      viewAllBtn.textContent = AppState.showAllProducts
        ? 'Thu gọn hiển thị (8 mẫu)'
        : `Xem tất cả sản phẩm (${total})`;
    } else {
      viewAllBtn.classList.add('hidden');
    }
  }
  if (!el) return;
  if (!pag || pag.total_pages <= 1) {
    el.innerHTML = '';
    return;
  }
  const cur = Number(pag.page || 1);
  const totalPages = Number(pag.total_pages || 1);
  let btns = '';
  btns += `<button ${cur <= 1 ? 'disabled' : ''} onclick="fetchProducts(${cur - 1}); scrollToProducts();" class="px-3 py-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 disabled:opacity-40 font-semibold">Trước</button>`;
  for (let i = 1; i <= totalPages; i++) {
    btns += `<button onclick="fetchProducts(${i}); scrollToProducts();" class="w-8 h-8 rounded-xl font-bold ${i === cur ? 'bg-rose-700 text-white shadow-xs' : 'bg-white border border-stone-200 text-stone-700 hover:border-rose-300'}">${i}</button>`;
  }
  btns += `<button ${cur >= totalPages ? 'disabled' : ''} onclick="fetchProducts(${cur + 1}); scrollToProducts();" class="px-3 py-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 disabled:opacity-40 font-semibold">Sau</button>`;
  el.innerHTML = btns;
}

function toggleViewAllProducts() {
  AppState.showAllProducts = !AppState.showAllProducts;
  AppState.limit = AppState.showAllProducts ? 24 : 8;
  AppState.page = 1;
  fetchProducts(1);
}

function toggleSaleFilter(checked) {
  AppState.onSale = !!checked;
  AppState.page = 1;
  fetchProducts(1);
}

function toggleStockFilter(checked) {
  AppState.inStockOnly = !!checked;
  AppState.page = 1;
  fetchProducts(1);
}

function toggleFilterDrawer(open) {
  const sidebar = document.getElementById('productFilterSidebar');
  const backdrop = document.getElementById('filterDrawerBackdrop');
  if (!sidebar || !backdrop) return;
  if (open) {
    sidebar.classList.remove('-translate-x-full');
    backdrop.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
  } else {
    sidebar.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }
}

function renderActiveFilters() {
  const bar = document.getElementById('activeFiltersBar');
  if (!bar) return;

  const chips = [];
  if (AppState.category !== 'all') {
    const cat = (AppState.categories || []).find(c => (c.slug || c.id) === AppState.category);
    chips.push({ label: `Danh mục: ${cat ? cat.name : AppState.category}`, clear: "setCategory('all')" });
  }
  if (AppState.productType !== 'all') {
    const pt = (AppState.productTypes || []).find(t => t.code === AppState.productType);
    chips.push({ label: `Loại: ${pt ? pt.name : AppState.productType}`, clear: "setProductType('all')" });
  }
  if (AppState.priceRange !== 'all') {
    const priceLabels = { 'under-500': '< 500k', '500-1000': '500k - 1tr', '1000-2000': '1tr - 2tr', 'above-2000': '> 2tr' };
    chips.push({ label: `Giá: ${priceLabels[AppState.priceRange] || AppState.priceRange}`, clear: "setPriceRange('all')" });
  }
  if (AppState.onSale) {
    chips.push({ label: 'Đang khuyến mãi', clear: "document.getElementById('filterOnSaleCheckbox').checked=false; toggleSaleFilter(false)" });
  }
  if (AppState.inStockOnly) {
    chips.push({ label: 'Còn hàng', clear: "document.getElementById('filterInStockCheckbox').checked=false; toggleStockFilter(false)" });
  }
  if (AppState.color !== 'all') {
    chips.push({ label: `Màu: ${AppState.color}`, clear: "setColorFilter('all')" });
  }
  if (AppState.dynamicFilters && typeof AppState.dynamicFilters === 'object') {
    const tObj = AppState.productType !== 'all' ? (AppState.productTypes || []).find(t => t.code === AppState.productType) : null;
    const pool = [...(tObj?.filters || []), ...(AppState.globalFilters || [])];
    Object.entries(AppState.dynamicFilters).forEach(([code, val]) => {
      if (!val || val === 'all') return;
      const fMeta = pool.find(f => f.code === code);
      const opt = fMeta?.options?.find(o => String(o.option_value) === String(val));
      const fName = fMeta ? fMeta.name : code;
      const vLabel = opt ? opt.option_label : val;
      chips.push({
        label: `${fName}: ${vLabel}`,
        clear: `setDynamicAttrFilter('${escapeHtml(code)}', 'all')`
      });
    });
  }
  if (AppState.searchQuery.trim() !== '') {
    chips.push({ label: `Từ khóa: "${AppState.searchQuery.trim()}"`, clear: "AppState.searchQuery=''; const s=document.getElementById('searchInput'); if(s)s.value=''; const ms=document.getElementById('mobileSearchInput'); if(ms)ms.value=''; fetchProducts(1)" });
  }

  const sideBadge = document.getElementById('sidebarFilterCountBadge');
  const mobBadge = document.getElementById('mobileFilterCountBadge');
  const clearBtn = document.getElementById('clearFiltersBtn');
  if (sideBadge) {
    sideBadge.textContent = String(chips.length);
    sideBadge.classList.toggle('hidden', chips.length === 0);
  }
  if (mobBadge) {
    mobBadge.textContent = String(chips.length);
    mobBadge.classList.toggle('hidden', chips.length === 0);
  }
  if (clearBtn) {
    clearBtn.classList.toggle('opacity-40', chips.length === 0);
    clearBtn.classList.toggle('bg-rose-50', chips.length > 0);
  }

  if (chips.length === 0) {
    bar.innerHTML = '';
    bar.classList.add('hidden');
    return;
  }

  bar.classList.remove('hidden');
  bar.innerHTML = chips.map(ch => `
    <button type="button" onclick="${ch.clear}"
      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-semibold hover:bg-rose-100 transition">
      <span>${escapeHtml(ch.label)}</span>
      <i class="ph ph-x text-[10px]"></i>
    </button>
  `).join('') + `
    <button type="button" onclick="resetFilters()" class="text-[11px] font-bold text-stone-500 hover:text-rose-700 underline ml-1">
      Xóa tất cả
    </button>
  `;
}

// Lọc Offline phòng ngừa
function filterProductsOffline() {
  if (typeof FLOWER_PRODUCTS === 'undefined') return;
  let list = [...FLOWER_PRODUCTS];

  if (AppState.category !== 'all') {
    list = list.filter(p => p.category === AppState.category);
  }
  if (AppState.priceRange !== 'all') {
    switch (AppState.priceRange) {
      case 'under-500': list = list.filter(p => p.price < 500000); break;
      case '500-1000': list = list.filter(p => p.price >= 500000 && p.price <= 1000000); break;
      case '1000-2000': list = list.filter(p => p.price > 1000000 && p.price <= 2000000); break;
      case 'above-2000': list = list.filter(p => p.price > 2000000); break;
    }
  }
  if (AppState.color !== 'all') {
    list = list.filter(p => p.color === AppState.color);
  }
  if (AppState.searchQuery.trim() !== '') {
    const q = AppState.searchQuery.toLowerCase().trim();
    list = list.filter(p => p.name.toLowerCase().includes(q) || p.flowerTypes.toLowerCase().includes(q));
  }
  AppState.filteredProducts = list;
  renderProducts();
}

function syncPriceFilterButtons() {
  const range = AppState.priceRange || 'all';
  document.querySelectorAll('.price-filter-btn').forEach(btn => {
    const active = btn.dataset.range === range;
    btn.classList.toggle('active', active);
    btn.classList.toggle('bg-rose-50', active);
    btn.classList.toggle('text-rose-600', active);
    btn.classList.toggle('font-semibold', active);
    btn.classList.toggle('border-rose-400', active);
  });
  const heroBudgetEl = document.getElementById('heroBudgetSelect');
  if (heroBudgetEl) heroBudgetEl.value = range;
}

function syncColorFilterButtons() {
  const color = AppState.color || 'all';
  document.querySelectorAll('.color-filter-btn').forEach(btn => {
    const active = btn.dataset.color === color;
    btn.classList.toggle('ring-4', active);
    btn.classList.toggle('ring-rose-500', active);
  });
}

// Thay đổi danh mục (chuyển về trang chủ nếu đang ở trang phụ như product.php)
function setCategory(catId, shouldScroll = false) {
  const nextCat = catId || 'all';
  if (!document.getElementById('productsGrid')) {
    window.location.href = nextCat === 'all'
      ? 'index.php#productsSection'
      : `index.php?category=${encodeURIComponent(nextCat)}#productsSection`;
    return;
  }
  AppState.category = nextCat;
  AppState.page = 1;
  renderCategories();
  fetchProducts(1);

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    const current = AppState.categories.find(c => (c.slug || c.id) === nextCat);
    titleEl.textContent = (nextCat !== 'all' && current) ? current.name : 'Tất Cả Mẫu Hoa Tươi';
  }
  if (shouldScroll) scrollToProducts();
}

// Thay đổi khoảng giá
function setPriceRange(range) {
  AppState.priceRange = range || 'all';
  AppState.page = 1;
  syncPriceFilterButtons();
  fetchProducts(1);
}

// Thay đổi tông màu
function setColorFilter(color) {
  AppState.color = color || 'all';
  AppState.page = 1;
  syncColorFilterButtons();
  fetchProducts(1);
}

// Render danh sách sản phẩm
function renderProducts() {
  const container = document.getElementById('productsGrid');
  const countEl = document.getElementById('productCount');
  if (!container) return;

  if (countEl) {
    const totalShown = AppState.pagination?.total ?? AppState.filteredProducts.length;
    countEl.textContent = `${totalShown} sản phẩm`;
  }

  if (AppState.filteredProducts.length === 0) {
    container.innerHTML = `
      <div class="col-span-full py-16 text-center">
        <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
          <i class="ph ph-magnifying-glass"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-800 mb-2">Không tìm thấy sản phẩm phù hợp</h3>
        <p class="text-gray-500 text-sm max-w-md mx-auto mb-6">
          Rất tiếc không có sản phẩm nào khớp với bộ lọc hiện tại. Hãy thử xóa bớt bộ lọc hoặc chọn loại sản phẩm khác!
        </p>
        <button onclick="resetFilters()" class="px-5 py-2.5 bg-rose-600 text-white rounded-xl font-medium hover:bg-rose-700 transition">
          Xóa bộ lọc &amp; Xem tất cả
        </button>
      </div>
    `;
    return;
  }

  container.innerHTML = AppState.filteredProducts.map(p => {
    const activeVars = Array.isArray(p.variants) ? p.variants.filter(v => !v.status || v.status === 'active') : [];
    const hasVariants = activeVars.length > 0;
    const selectedVar = hasVariants ? getCardSelectedVariant(p, activeVars) : null;
    const effPrice = selectedVar ? Number(selectedVar.price) : Number(p.price);
    const effOrig = selectedVar
      ? (Number(selectedVar.original_price || 0) > effPrice ? Number(selectedVar.original_price) : 0)
      : (Number(p.originalPrice || p.price) > effPrice ? Number(p.originalPrice) : 0);
    const priceLabel = formatCurrency(effPrice);
    const discount = effOrig > effPrice ? Math.round(((effOrig - effPrice) / effOrig) * 100) : 0;
    const tags = Array.isArray(p.tags) ? p.tags : [];
    const avail = selectedVar
      ? Number(selectedVar.available_stock ?? Math.max(0, Number(selectedVar.stock_quantity || 0) - Number(selectedVar.reserved_quantity || 0)))
      : (p.available_stock !== undefined ? Number(p.available_stock) : (p.stock_quantity !== undefined ? Number(p.stock_quantity) : 99));
    const isOut = avail <= 0;

    // Hiển thị thuộc tính nổi bật đúng theo loại sản phẩm hiện tại (không dùng mẫu cố định chung)
    const firstAttr = Array.isArray(p.visible_attributes) && p.visible_attributes.length > 0
      ? p.visible_attributes[0]
      : null;
    const subtitleText = firstAttr
      ? `${firstAttr.name}: ${firstAttr.value_text}`
      : (p.short_description || p.flowerTypes || p.primary_flower || '');

    return `
      <div class="product-card group bg-white rounded-2xl overflow-hidden border border-gray-100 shadow-sm flex flex-col justify-between">
        <!-- Ảnh & Badge -->
        <div class="relative overflow-hidden aspect-square bg-stone-100 cursor-pointer" onclick="openQuickView('${p.id}')">
          <img 
            src="${escapeHtml(p.thumbnail_small || p.image || p.thumbnail)}" 
            alt="${escapeHtml(p.name)}" 
            onerror="bloomoraHandleImgError(this, '${escapeHtml(p.name)}')"
            class="img-zoom w-full h-full object-cover object-center ${isOut ? 'opacity-60 grayscale' : ''}"
            loading="lazy"
          />
          
          <div class="absolute top-3 left-3 flex flex-col gap-1.5 z-10">
            ${p.product_type_name ? `
              <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-white/95 text-stone-800 border border-stone-200 shadow-xs w-fit">
                ${escapeHtml(p.product_type_name)}
              </span>
            ` : ''}
            ${tags.slice(0, 1).map(t => `
              <span class="text-[10px] font-semibold px-2.5 py-0.5 rounded-full shadow-xs w-fit ${
                t.includes('Bán chạy') ? 'bg-amber-600 text-white' : 
                t.includes('60') ? 'bg-emerald-700 text-white' : 
                'bg-rose-700 text-white'
              }">
                ${escapeHtml(t)}
              </span>
            `).join('')}
          </div>

          ${isOut ? `
            <div class="absolute top-3 right-3 bg-stone-800 text-white font-bold text-xs px-2.5 py-1 rounded-lg shadow-sm z-10">Hết hàng</div>
          ` : discount > 0 ? `
            <div class="absolute top-3 right-3 bg-red-600 text-white font-bold text-xs px-2 py-1 rounded-lg shadow-sm z-10">
              -${discount}%
            </div>
          ` : ''}

          <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/65 via-black/20 to-transparent flex items-center justify-between gap-1.5 opacity-0 group-hover:opacity-100 transition-all duration-300 transform translate-y-2 group-hover:translate-y-0">
            <button 
              onclick="event.stopPropagation(); openQuickView('${p.id}')"
              class="flex-1 py-2 bg-white/95 hover:bg-white text-stone-800 text-xs font-semibold rounded-lg shadow transition flex items-center justify-center"
            >
              <span>Xem Nhanh</span>
            </button>
            <a 
              href="product.php?slug=${encodeURIComponent(p.slug || p.id)}"
              onclick="event.stopPropagation();"
              class="py-2 px-2.5 bg-stone-900/90 hover:bg-black text-white text-xs font-semibold rounded-lg shadow transition"
              title="Trang chi tiết đầy đủ"
            >
              Chi tiết
            </a>
            <button 
              onclick="event.stopPropagation(); addCardProductToCart('${p.id}')"
              ${isOut ? 'disabled' : ''}
              aria-label="Thêm vào giỏ"
              class="w-9 h-9 bg-rose-700 hover:bg-rose-800 disabled:bg-stone-400 text-white rounded-lg shadow flex items-center justify-center transition"
              title="Thêm vào giỏ"
            >
              <i class="ph ph-shopping-cart-simple text-base"></i>
            </button>
          </div>
        </div>

        <div class="p-4 flex-1 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 text-xs text-gray-400 mb-1.5">
              <span class="truncate">${escapeHtml(p.categoryName || 'Hoa Tươi')}</span>
              ${Number(p.reviewsCount || 0) > 0 ? `
                <div class="flex items-center text-amber-500 font-medium shrink-0">
                  <i class="ph ph-star-fill mr-1 text-xs"></i>
                  <span>${Number(p.rating).toFixed(1)}</span>
                  <span class="text-gray-400 ml-1">(${Number(p.reviewsCount)})</span>
                </div>
              ` : `
                <span class="text-[11px] text-stone-400 shrink-0 whitespace-nowrap">Chưa có đánh giá</span>
              `}
            </div>

            <a href="product.php?slug=${encodeURIComponent(p.slug || p.id)}"
              class="block font-semibold text-gray-900 text-base leading-snug line-clamp-2 hover:text-rose-700 transition mb-2"
              title="${escapeHtml(p.name)}"
            >
              ${escapeHtml(p.name)}
            </a>

            <p class="text-xs text-gray-500 line-clamp-1 mb-2.5">
              ${escapeHtml(subtitleText)}
            </p>

            ${hasVariants ? `
              <div class="flex flex-wrap gap-1.5 mb-3" data-card-variants="${p.id}">
                ${activeVars.map(v => {
                  const vAvail = Number(v.available_stock ?? Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0)));
                  const vOut = vAvail <= 0;
                  const isSel = selectedVar && Number(selectedVar.id) === Number(v.id);
                  const shortLabel = (v.attributes_json && typeof v.attributes_json === 'object' && v.attributes_json.size_tier)
                    ? v.attributes_json.size_tier
                    : v.variant_name;
                  return `
                    <button
                      type="button"
                      data-variant-btn="${v.id}"
                      onclick="selectCardVariant('${p.id}', ${v.id})"
                      ${vOut ? 'disabled' : ''}
                      title="${escapeHtml(v.variant_name)} - ${formatCurrency(v.price)}"
                      class="px-2 py-1 rounded-lg text-[11px] font-semibold border transition ${
                        vOut
                          ? 'bg-stone-100 border-stone-200 text-stone-400 cursor-not-allowed line-through'
                          : isSel
                            ? 'bg-rose-600 border-rose-600 text-white shadow-xs'
                            : 'bg-white border-stone-200 text-stone-700 hover:border-rose-400 hover:text-rose-700'
                      }"
                    >${escapeHtml(shortLabel)}</button>
                  `;
                }).join('')}
              </div>
            ` : ''}
          </div>

          <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="cardPrice-${p.id}" class="text-base font-bold text-rose-600 whitespace-nowrap">${priceLabel}</div>
              <div id="cardOrig-${p.id}" class="text-xs text-gray-400 line-through ${effOrig > effPrice ? '' : 'hidden'}">${effOrig > effPrice ? formatCurrency(effOrig) : ''}</div>
            </div>

            <button 
              id="cardAddBtn-${p.id}"
              type="button"
              onclick="addCardProductToCart('${p.id}')"
              ${isOut ? 'disabled' : ''}
              class="px-3 py-2 bg-rose-50 hover:bg-rose-700 disabled:bg-stone-100 disabled:text-stone-400 text-rose-700 hover:text-white rounded-xl text-xs font-semibold transition-all duration-200 shrink-0 whitespace-nowrap"
            >
              <span>${isOut ? 'Hết hàng' : 'Thêm giỏ'}</span>
            </button>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function getCardSelectedVariant(product, activeVars = null) {
  const vars = Array.isArray(activeVars)
    ? activeVars
    : (Array.isArray(product?.variants) ? product.variants.filter(v => !v.status || v.status === 'active') : []);
  if (vars.length === 0) return null;
  AppState.cardSelectedVariants = AppState.cardSelectedVariants || {};
  const savedId = AppState.cardSelectedVariants[String(product.id)];
  if (savedId) {
    const found = vars.find(v => Number(v.id) === Number(savedId));
    if (found) return found;
  }
  return vars.find(v => Number(v.available_stock ?? Math.max(0, Number(v.stock_quantity || 0) - Number(v.reserved_quantity || 0))) > 0) || vars[0];
}

function selectCardVariant(productId, variantId) {
  const product = findProductInApp(productId);
  if (!product) return;
  const vars = Array.isArray(product.variants) ? product.variants.filter(v => !v.status || v.status === 'active') : [];
  const chosen = vars.find(v => Number(v.id) === Number(variantId));
  if (!chosen) return;

  AppState.cardSelectedVariants = AppState.cardSelectedVariants || {};
  AppState.cardSelectedVariants[String(product.id)] = Number(chosen.id);

  const effPrice = Number(chosen.price);
  const effOrig = Number(chosen.original_price || 0) > effPrice ? Number(chosen.original_price) : 0;
  const priceEl = document.getElementById(`cardPrice-${product.id}`);
  const origEl = document.getElementById(`cardOrig-${product.id}`);
  if (priceEl) priceEl.textContent = formatCurrency(effPrice);
  if (origEl) {
    origEl.textContent = effOrig > effPrice ? formatCurrency(effOrig) : '';
    origEl.classList.toggle('hidden', !(effOrig > effPrice));
  }

  const wrap = document.querySelector(`[data-card-variants="${product.id}"]`);
  if (wrap) {
    wrap.querySelectorAll('[data-variant-btn]').forEach(btn => {
      if (btn.disabled) return;
      const active = Number(btn.getAttribute('data-variant-btn')) === Number(chosen.id);
      btn.className = `px-2 py-1 rounded-lg text-[11px] font-semibold border transition ${
        active
          ? 'bg-rose-600 border-rose-600 text-white shadow-xs'
          : 'bg-white border-stone-200 text-stone-700 hover:border-rose-400 hover:text-rose-700'
      }`;
    });
  }
}

function addCardProductToCart(productId) {
  const product = findProductInApp(productId);
  if (!product) return;
  const chosen = getCardSelectedVariant(product);
  addToCart(product.id, 1, '', [], chosen ? { variantId: chosen.id } : {});
}

// Reset toàn bộ bộ lọc
function resetFilters() {
  AppState.category = 'all';
  AppState.productType = 'all';
  AppState.dynamicFilters = {};
  AppState.priceRange = 'all';
  AppState.color = 'all';
  AppState.onSale = false;
  AppState.inStockOnly = false;
  AppState.showMoreAttrFilters = false;
  AppState.showAllProducts = false;
  AppState.searchQuery = '';
  AppState.sortBy = 'popular';
  AppState.page = 1;
  AppState.limit = 8;

  const searchInput = document.getElementById('searchInput');
  if (searchInput) searchInput.value = '';
  const mobileSearchInput = document.getElementById('mobileSearchInput');
  if (mobileSearchInput) mobileSearchInput.value = '';
  const heroOccEl = document.getElementById('heroOccasionSelect');
  if (heroOccEl) heroOccEl.value = 'all';
  const heroBudgetEl = document.getElementById('heroBudgetSelect');
  if (heroBudgetEl) heroBudgetEl.value = 'all';
  const saleCb = document.getElementById('filterOnSaleCheckbox');
  if (saleCb) saleCb.checked = false;
  const stockCb = document.getElementById('filterInStockCheckbox');
  if (stockCb) stockCb.checked = false;
  const sortSel = document.getElementById('sortSelect');
  if (sortSel) sortSel.value = 'popular';
  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) titleEl.textContent = 'Tất Cả Mẫu Hoa Tươi';

  renderCategories();
  renderProductTypes();
  renderDynamicAttributeFilters();
  syncPriceFilterButtons();
  syncColorFilterButtons();

  fetchProducts(1);
}

// Helper reset các bộ lọc phụ khi chọn từ thanh điều hướng trên cùng
function _resetSubFiltersForNav() {
  AppState.productType = 'all';
  AppState.dynamicFilters = {};
  AppState.priceRange = 'all';
  AppState.color = 'all';
  AppState.onSale = false;
  AppState.inStockOnly = false;
  AppState.page = 1;
  const saleCb = document.getElementById('filterOnSaleCheckbox');
  if (saleCb) saleCb.checked = false;
  const stockCb = document.getElementById('filterInStockCheckbox');
  if (stockCb) stockCb.checked = false;
  renderProductTypes();
  renderDynamicAttributeFilters();
  syncPriceFilterButtons();
  syncColorFilterButtons();
}

// Helper cuộn mượt đến danh sách sản phẩm
function scrollToProducts() {
  const el = document.getElementById('productsSection');
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

// 1. Lọc theo Danh mục từ Menu chính
function navFilterCategory(catSlug, title) {
  if (!document.getElementById('productsGrid')) {
    window.location.href = `index.php?category=${encodeURIComponent(catSlug || 'all')}#productsSection`;
    return;
  }
  _resetSubFiltersForNav();
  AppState.category = catSlug;
  AppState.searchQuery = '';
  const searchInput = document.getElementById('searchInput');
  if (searchInput) searchInput.value = '';
  const mobileSearchInput = document.getElementById('mobileSearchInput');
  if (mobileSearchInput) mobileSearchInput.value = '';

  renderCategories();
  fetchProducts(1);

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    titleEl.textContent = title || 'Danh Mục Hoa';
  }
  scrollToProducts();
}

// 2. Lọc theo Chủ đề (Occasion / Keyword)
function navFilterTheme(keyword, title) {
  if (!document.getElementById('productsGrid')) {
    window.location.href = `index.php?q=${encodeURIComponent(keyword || '')}#productsSection`;
    return;
  }
  _resetSubFiltersForNav();
  AppState.category = 'all';
  AppState.searchQuery = keyword;
  const searchInput = document.getElementById('searchInput');
  if (searchInput) searchInput.value = keyword;
  const mobileSearchInput = document.getElementById('mobileSearchInput');
  if (mobileSearchInput) mobileSearchInput.value = keyword;

  renderCategories();
  fetchProducts(1);

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    titleEl.textContent = title || `Chủ Đề: ${keyword}`;
  }
  scrollToProducts();
}

// 3. Lọc theo Thiết kế (Bó, Giỏ, Hộp, Kệ, Chậu...)
function navFilterDesign(keyword, title) {
  if (!document.getElementById('productsGrid')) {
    window.location.href = `index.php?q=${encodeURIComponent(keyword || '')}#productsSection`;
    return;
  }
  _resetSubFiltersForNav();
  AppState.category = 'all';
  AppState.searchQuery = keyword;
  const searchInput = document.getElementById('searchInput');
  if (searchInput) searchInput.value = keyword;
  const mobileSearchInput = document.getElementById('mobileSearchInput');
  if (mobileSearchInput) mobileSearchInput.value = keyword;

  renderCategories();
  fetchProducts(1);

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    titleEl.textContent = title || `Thiết Kế: ${keyword}`;
  }
  scrollToProducts();
}

// 4. Lọc theo Loại hoa (Hồng, Hướng dương, Lan hồ điệp...)
function navFilterFlower(keyword, title) {
  if (!document.getElementById('productsGrid')) {
    window.location.href = `index.php?q=${encodeURIComponent(keyword || '')}#productsSection`;
    return;
  }
  _resetSubFiltersForNav();
  AppState.category = 'all';
  AppState.searchQuery = keyword;
  const searchInput = document.getElementById('searchInput');
  if (searchInput) searchInput.value = keyword;
  const mobileSearchInput = document.getElementById('mobileSearchInput');
  if (mobileSearchInput) mobileSearchInput.value = keyword;

  renderCategories();
  fetchProducts(1);

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    titleEl.textContent = title || `Loại Hoa: ${keyword}`;
  }
  scrollToProducts();
}

// 5. Lọc Hoa tươi giảm giá / Flash Sale
function navFilterSale() {
  AppState.category = 'all';
  AppState.searchQuery = '';
  AppState.priceRange = 'all';
  AppState.color = 'all';
  AppState.onSale = true;
  AppState.page = 1;

  const saleCb = document.getElementById('filterOnSaleCheckbox');
  if (saleCb) saleCb.checked = true;

  const titleEl = document.getElementById('currentSectionTitle');
  if (titleEl) {
    titleEl.textContent = 'Hoa Tươi Khuyến Mãi - Ưu Đãi Đặc Biệt';
  }

  renderCategories();
  fetchProducts(1);
  scrollToProducts();
}

