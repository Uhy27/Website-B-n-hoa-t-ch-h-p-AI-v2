/**
 * BLOOMORA - LOGIC ỨNG DỤNG TÍCH HỢP REST API & MYSQL
 * Kết nối API Backend: categories.php, products.php, checkout.php, tracking.php, user/orders.php
 */

(function () {
  if (typeof window === 'undefined' || typeof window.fetch !== 'function' || window.__bloomoraCsrfWrapped) return;
  window.__bloomoraCsrfWrapped = true;
  const origFetch = window.fetch.bind(window);
  const csrfEndpoint = window.location.pathname.includes('/admin/') ? '../api/auth/csrf.php' : 'api/auth/csrf.php';
  async function getCsrfToken() {
    let meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content) return meta.content;
    try {
      const r = await origFetch(csrfEndpoint, { credentials: 'same-origin' });
      const j = await r.json();
      if (j && j.csrf_token) {
        if (!meta) {
          meta = document.createElement('meta');
          meta.name = 'csrf-token';
          document.head.appendChild(meta);
        }
        meta.content = j.csrf_token;
        return j.csrf_token;
      }
    } catch (e) {}
    return '';
  }
  window.fetch = async function (input, init = {}) {
    const method = ((init && init.method) || (input instanceof Request ? input.method : 'GET')).toUpperCase();
    const urlStr = typeof input === 'string' ? input : (input instanceof Request ? input.url : String(input));
    const isSameOrigin = !/^https?:\/\//i.test(urlStr) || urlStr.startsWith(window.location.origin);
    if (isSameOrigin && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
      const token = await getCsrfToken();
      if (token) {
        const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
        if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', token);
        init = Object.assign({}, init, { headers, credentials: init.credentials || 'same-origin' });
      }
    }
    return origFetch(input, init);
  };
})();

// Hàm mã hóa chuỗi HTML chống tấn công Stored / Reflected XSS
function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Format tiền tệ Việt Nam (VNĐ)
function formatCurrency(amount) {
  return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
}

// Fallback khi ảnh sản phẩm bị lỗi (tuyệt đối không hiển thị ảnh của sản phẩm khác)
function bloomoraImgFallbackDataUri(label = 'Bloomora Florist') {
  const safeText = String(label || 'Bloomora Florist').slice(0, 32).replace(/[<>&"']/g, '');
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600"><rect width="600" height="600" fill="#fff1f2"/><circle cx="300" cy="245" r="56" fill="#fecdd3"/><text x="300" y="255" text-anchor="middle" font-size="36" fill="#e11d48" font-family="sans-serif">✿</text><text x="300" y="345" text-anchor="middle" font-size="22" font-weight="bold" fill="#881337" font-family="sans-serif">${safeText}</text><text x="300" y="378" text-anchor="middle" font-size="14" fill="#9f1239" font-family="sans-serif">Ảnh sản phẩm đang được cập nhật</text></svg>`;
  return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
}

function bloomoraHandleImgError(imgEl, label = '') {
  if (!imgEl || imgEl.dataset.fbApplied === '1') return;
  imgEl.dataset.fbApplied = '1';
  imgEl.onerror = null;
  imgEl.src = bloomoraImgFallbackDataUri(label || imgEl.alt || 'Bloomora');
}

let _lightboxItems = [];
let _lightboxIdx = 0;
let _lightboxTouchX = null;

function openProductImageLightbox(imgSrc, caption = '', galleryItems = null, startIndex = 0) {
  const lb = document.getElementById('reviewImageLightbox');
  if (!lb) return;

  if (Array.isArray(galleryItems) && galleryItems.length > 0) {
    _lightboxItems = galleryItems.map(g => ({
      src: g.path || g.src || g,
      caption: g.alt || caption || 'Hình ảnh sản phẩm Bloomora Florist'
    }));
    _lightboxIdx = Math.max(0, Math.min(Number(startIndex) || 0, _lightboxItems.length - 1));
  } else {
    _lightboxItems = [{ src: imgSrc, caption: caption || 'Hình ảnh sản phẩm Bloomora Florist' }];
    _lightboxIdx = 0;
  }

  renderLightboxCurrent();
  lb.classList.remove('hidden');
  updateFloatingActionsVisibility();
}

function renderLightboxCurrent() {
  const lbImg = document.getElementById('reviewLightboxImg');
  const lbCap = document.getElementById('reviewLightboxCaption');
  const lbCounter = document.getElementById('reviewLightboxCounter');
  const prevBtn = document.getElementById('lightboxPrevBtn');
  const nextBtn = document.getElementById('lightboxNextBtn');
  const item = _lightboxItems[_lightboxIdx];
  if (!item || !lbImg) return;

  lbImg.src = item.src;
  if (lbCap) lbCap.textContent = item.caption || 'Hình ảnh sản phẩm Bloomora Florist';
  const hasMulti = _lightboxItems.length > 1;
  if (prevBtn) prevBtn.classList.toggle('hidden', !hasMulti);
  if (nextBtn) nextBtn.classList.toggle('hidden', !hasMulti);
  if (lbCounter) {
    lbCounter.classList.toggle('hidden', !hasMulti);
    if (hasMulti) lbCounter.textContent = `${_lightboxIdx + 1} / ${_lightboxItems.length}`;
  }
}

function navigateLightbox(dir) {
  if (_lightboxItems.length <= 1) return;
  _lightboxIdx = (_lightboxIdx + dir + _lightboxItems.length) % _lightboxItems.length;
  renderLightboxCurrent();
}

document.addEventListener('keydown', (e) => {
  const lb = document.getElementById('reviewImageLightbox');
  if (!lb || lb.classList.contains('hidden')) return;
  if (e.key === 'ArrowLeft') navigateLightbox(-1);
  else if (e.key === 'ArrowRight') navigateLightbox(1);
  else if (e.key === 'Escape' && typeof closeReviewLightbox === 'function') closeReviewLightbox();
});

document.addEventListener('touchstart', (e) => {
  const lb = document.getElementById('reviewImageLightbox');
  if (!lb || lb.classList.contains('hidden')) return;
  _lightboxTouchX = e.touches?.[0]?.clientX ?? null;
}, { passive: true });

document.addEventListener('touchend', (e) => {
  const lb = document.getElementById('reviewImageLightbox');
  if (!lb || lb.classList.contains('hidden') || _lightboxTouchX === null) return;
  const endX = e.changedTouches?.[0]?.clientX ?? _lightboxTouchX;
  const delta = endX - _lightboxTouchX;
  _lightboxTouchX = null;
  if (Math.abs(delta) > 45) {
    navigateLightbox(delta < 0 ? 1 : -1);
  }
}, { passive: true });

// Ứng dụng Quản lý State
const AppState = {
  categories: typeof CATEGORIES !== 'undefined' ? [...CATEGORIES] : [],
  productTypes: [],
  globalFilters: [],
  products: typeof FLOWER_PRODUCTS !== 'undefined' ? [...FLOWER_PRODUCTS] : [],
  filteredProducts: typeof FLOWER_PRODUCTS !== 'undefined' ? [...FLOWER_PRODUCTS] : [],
  category: 'all',
  productType: 'all',
  dynamicFilters: {},
  priceRange: 'all',
  color: 'all',
  onSale: false,
  inStockOnly: false,
  showAllCategories: false,
  showAllProducts: false,
  searchQuery: '',
  sortBy: 'popular',
  page: 1,
  limit: 8,
  pagination: null,
  cart: [],
  wishlistIds: [],
  activeQuickViewProduct: null,
  activeQuickViewVariant: null,
  activeDetailProduct: null,
  activeDetailVariant: null,
  activeRibbonText: 'Chúc Mừng Khai Trương Hồng Phát - Vạn Sự Hanh Thông',
  activeRibbonColor: 'red',
  lastCreatedOrder: null,
  currentUser: null,
  activePromotions: [],
  appliedVoucher: null,
  isLoading: false,
  reviews: {
    productId: null,
    summary: null,
    eligibility: null,
    items: [],
    pagination: null,
    ratingFilter: 'all',
    hasImageFilter: false,
    sortBy: 'priority',
    isFormOpen: false,
    selectedStars: 5,
    selectedTags: [],
    selectedFiles: []
  }
};

// Khởi tạo khi DOM sẵn sàng
document.addEventListener('DOMContentLoaded', async () => {
  loadCartFromStorage();
  setupEventListeners();
  updateCartUI();

  const urlParams = new URLSearchParams(window.location.search);
  const hasCatalog = Boolean(document.getElementById('productsGrid'));

  // Đọc sẵn ?category= và ?q= từ URL (dùng cho breadcrumb/footer/search từ trang khác)
  if (hasCatalog) {
    const urlCat = (urlParams.get('category') || '').trim();
    const urlQ = (urlParams.get('q') || '').trim();
    if (urlCat) AppState.category = urlCat;
    if (urlQ) {
      AppState.searchQuery = urlQ;
      const s = document.getElementById('searchInput');
      const ms = document.getElementById('mobileSearchInput');
      if (s) s.value = urlQ;
      if (ms) ms.value = urlQ;
    }
    if (typeof syncPriceFilterButtons === 'function') syncPriceFilterButtons();
    renderReviews();
  }

  // Bắn song song các API khởi tạo thay vì chờ tuần tự để tải lưới sản phẩm nhanh hơn
  const tasks = [checkAuthSession(), fetchCategories(), fetchProductTypes(), fetchActivePromotions()];
  if (hasCatalog) {
    tasks.push(fetchProducts(1));
  }
  await Promise.all(tasks);

  if (hasCatalog && AppState.category !== 'all') {
    const titleEl = document.getElementById('currentSectionTitle');
    const current = (AppState.categories || []).find(c => (c.slug || c.id) === AppState.category);
    if (titleEl && current) titleEl.textContent = current.name;
  }

  const urlSlug = urlParams.get('product');
  if (urlSlug) {
    openProductDetailModal(urlSlug);
  }

  const payResult = urlParams.get('payment_result');
  const payCode = urlParams.get('payment_code') || urlParams.get('order_code');
  if (payResult && payCode) {
    openPaymentModalByCode(payCode, payResult);
  }
});

// Lưu / Tải giỏ hàng từ localStorage
function saveCartToStorage() {
  localStorage.setItem('bloomora_cart', JSON.stringify(AppState.cart));
}

function loadCartFromStorage() {
  try {
    const saved = localStorage.getItem('bloomora_cart');
    if (saved) {
      AppState.cart = JSON.parse(saved);
    }
  } catch (e) {
    AppState.cart = [];
  }
}

// 1. GỌI API LẤY DANH MỤC TỪ DATABASE (api/categories.php)
