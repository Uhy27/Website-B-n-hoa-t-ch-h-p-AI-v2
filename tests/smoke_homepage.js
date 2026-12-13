'use strict';
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

// 1. data.js: no old brand name, all local product images exist
const dataSrc = fs.readFileSync('assets/js/core/data.js', 'utf8');
assert(!dataSrc.includes('Mộc Lam'), 'Old brand name still in data.js');
const dataCtx = {};
vm.runInNewContext(dataSrc + '; this.FLOWER_PRODUCTS = FLOWER_PRODUCTS; this.REVIEWS_DATA = REVIEWS_DATA;', dataCtx);
assert(dataCtx.FLOWER_PRODUCTS.length >= 18, 'Expected >=18 products');
for (const p of dataCtx.FLOWER_PRODUCTS) {
  assert(!p.image.includes('unsplash.com'), 'Unsplash still in ' + p.id);
  assert(fs.existsSync(p.image), 'Missing local image: ' + p.image);
}

// 2. catalog.js: deduplicated "Tất cả", hidden empty product types, page=1 resets
const makeEl = () => {
  const classes = new Set();
  return {
    innerHTML: '', value: 'all', textContent: '', dataset: {},
    classList: {
      add: (...c) => c.forEach(x => classes.add(x)),
      remove: (...c) => c.forEach(x => classes.delete(x)),
      toggle: (c, force) => (force === undefined ? (classes.has(c) ? classes.delete(c) : classes.add(c)) : (force ? classes.add(c) : classes.delete(c))),
      contains: (c) => classes.has(c)
    },
    scrollIntoView() {}
  };
};
const els = {};
['categoryContainer', 'heroOccasionSelect', 'heroBudgetSelect', 'productTypeContainer', 'productTypeSection', 'productsGrid', 'currentSectionTitle', 'dynamicAttributeFiltersBar', 'activeFiltersBar'].forEach(id => {
  els[id] = makeEl();
});

let lastFetchedPage = null;
const ctx = {
  AppState: {
    categories: [
      { id: 'all', slug: 'all', name: 'Tất Cả Mẫu Hoa', product_count: 18 },
      { id: 1, slug: 'sinh-nhat', name: 'Hoa Sinh Nhật', product_count: 4 },
      { id: 2, slug: 'khai-truong', name: 'Hoa Khai Trương', product_count: 4 }
    ],
    productTypes: [], globalFilters: [], dynamicFilters: {},
    category: 'all', productType: 'all', priceRange: 'all', color: 'all',
    onSale: false, inStockOnly: false, searchQuery: '', sortBy: 'popular', page: 3, limit: 8,
    filteredProducts: [], products: []
  },
  escapeHtml: s => String(s ?? ''),
  document: { getElementById: id => els[id] || null, querySelectorAll: () => [] },
  window: { location: { href: '' } },
  console
};
vm.runInNewContext(fs.readFileSync('assets/js/modules/catalog.js', 'utf8'), ctx);
ctx.fetchProducts = (p) => { lastFetchedPage = p; if (p !== null && p !== undefined) ctx.AppState.page = p; };

ctx.renderCategories();
assert.strictEqual((els.categoryContainer.innerHTML.match(/setCategory\('all'\)/g) || []).length, 1, 'Duplicate all pill');
assert(els.categoryContainer.innerHTML.includes('(18)'), 'Missing total count on all pill');
assert.strictEqual((els.heroOccasionSelect.innerHTML.match(/value="all"/g) || []).length, 1, 'Duplicate all option in hero select');

ctx.renderProductTypes();
assert(els.productTypeSection.classList.contains('hidden'), 'Empty productTypeSection not hidden');
ctx.AppState.productTypes = [{ code: 'bouquet', name: 'Bó hoa', active_product_count: 5 }];
ctx.renderProductTypes();
assert(!els.productTypeSection.classList.contains('hidden'), 'Non-empty productTypeSection stayed hidden');

ctx.AppState.page = 3;
ctx.setCategory('sinh-nhat');
assert.strictEqual(lastFetchedPage, 1);

ctx.AppState.page = 2;
ctx.setPriceRange('500-1000');
assert.strictEqual(lastFetchedPage, 1);
assert.strictEqual(els.heroBudgetSelect.value, '500-1000');

ctx.AppState.page = 2;
ctx.setColorFilter('do');
assert.strictEqual(lastFetchedPage, 1);

ctx.AppState.page = 2;
ctx.AppState.onSale = true;
ctx.navFilterTheme('valentine', 'Hoa Valentine');
assert.strictEqual(lastFetchedPage, 1);
assert.strictEqual(ctx.AppState.onSale, false);

// 3. Footer policy modal & links check (static verification on template)
const footerHtml = fs.readFileSync('views/layouts/footer.php', 'utf8');
assert(!footerHtml.includes('javascript:void(0)'), 'Dead javascript:void(0) links still in footer.php');
for (const key of ['delivery', 'refund', 'payment', 'vat']) {
  assert(footerHtml.includes(`openPolicyModal('${key}')`), 'Missing policy link for ' + key);
}

console.log('smoke_homepage: ALL PASSED');
