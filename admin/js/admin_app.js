/**
 * BLOOMORA ADMIN 2.0 - BỘ ĐIỀU KHIỂN ỨNG DỤNG QUẢN TRỊ
 * Điều khiển toàn bộ 13 phân hệ quản trị SPA
 */

(function () {
  if (typeof window === 'undefined' || typeof window.fetch !== 'function' || window.__bloomoraCsrfWrapped) return;
  window.__bloomoraCsrfWrapped = true;
  const origFetch = window.fetch.bind(window);
  window.fetch = async function (input, init = {}) {
    const method = ((init && init.method) || (input instanceof Request ? input.method : 'GET')).toUpperCase();
    const urlStr = typeof input === 'string' ? input : (input instanceof Request ? input.url : String(input));
    const isSameOrigin = !/^https?:\/\//i.test(urlStr) || urlStr.startsWith(window.location.origin);
    if (isSameOrigin && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
      const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
      if (token) {
        const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
        if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', token);
        init = Object.assign({}, init, { headers, credentials: init.credentials || 'same-origin' });
      }
    }
    return origFetch(input, init);
  };
})();

// Trạng thái toàn cục
let currentView = 'dashboard';
let currentOrders = [];
let currentProducts = [];
let currentCategories = [];
let currentProductTypes = [];
let currentAllAttributes = [];
let modalProductImages = [];
let modalProductVariants = [];
let modalProductComboItems = [];
let modalAttrValuesState = {};
let currentMaterials = [];
let currentStaff = [];
let currentCustomers = [];
let currentDeliveryOrders = [];
let availableStaffList = [];
let deliveryStage = 'all';

// Bảng ánh xạ & hàm định dạng
const STATUS_MAP = {
  'pending_payment': { text: '0. Chờ thanh toán', bg: 'bg-amber-50 text-amber-700 border border-amber-200', border: 'border-amber-300' },
  'confirmed': { text: '1. Đã xác nhận đơn', bg: 'bg-emerald-100 text-emerald-800', border: 'border-emerald-300' },
  'received': { text: '1. Tiếp nhận', bg: 'bg-stone-100 text-stone-700', border: 'border-stone-300' },
  'preparing': { text: '2. Đang cắm hoa', bg: 'bg-amber-100 text-amber-800', border: 'border-amber-300' },
  'photo_ready': { text: '3. Đã chụp ảnh QC', bg: 'bg-blue-100 text-blue-800', border: 'border-blue-300' },
  'delivering': { text: '4. Đang giao hàng', bg: 'bg-purple-100 text-purple-800', border: 'border-purple-300' },
  'completed': { text: '5. Hoàn tất', bg: 'bg-emerald-100 text-emerald-800', border: 'border-emerald-300' },
  'cancelled': { text: 'Đã hủy', bg: 'bg-rose-100 text-rose-800', border: 'border-rose-300' },
};

const PAYMENT_METHOD_MAP = {
  'vietqr': { text: 'VietQR (Ngân hàng)', icon: 'ph-bank' },
  'vnpay': { text: 'Cổng VNPay', icon: 'ph-credit-card' },
  'momo': { text: 'Ví MoMo', icon: 'ph-wallet' },
  'cod': { text: 'Tiền mặt (COD)', icon: 'ph-money' },
  'bank_transfer': { text: 'Chuyển khoản', icon: 'ph-arrows-left-right' }
};

const PAYMENT_STATUS_MAP = {
  'paid': { text: 'Đã thanh toán', cls: 'bg-emerald-100 text-emerald-800' },
  'pending': { text: 'Chờ thanh toán', cls: 'bg-amber-100 text-amber-800' },
  'processing': { text: 'Đang xác minh', cls: 'bg-sky-100 text-sky-800' },
  'unpaid': { text: 'Chờ thu (COD)', cls: 'bg-stone-100 text-stone-700' },
  'failed': { text: 'Thất bại', cls: 'bg-rose-100 text-rose-800' },
  'expired': { text: 'Hết hạn', cls: 'bg-stone-200 text-stone-700' },
  'cancelled': { text: 'Đã hủy GD', cls: 'bg-stone-200 text-stone-600' },
  'partially_refunded': { text: 'Hoàn 1 phần', cls: 'bg-purple-100 text-purple-800' },
  'refunded': { text: 'Đã hoàn tiền', cls: 'bg-purple-100 text-purple-900' }
};

const PROVIDER_LABEL_MAP = {
  'bank_transfer': 'VietQR / Ngân hàng',
  'vnpay': 'VNPay 2.1.0',
  'momo': 'MoMo API v2',
  'cod': 'COD Nội Bộ'
};

let currentPaymentsPage = 1;
let currentPaymentsItems = [];

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function formatMoney(amount) {
  return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(Number(amount) || 0);
}

function showAdminToast(message, type = 'success') {
  let box = document.getElementById('adminToastContainer');
  if (!box) {
    box = document.createElement('div');
    box.id = 'adminToastContainer';
    box.className = 'fixed top-5 right-5 z-[90] flex flex-col items-end space-y-2 pointer-events-none';
    document.body.appendChild(box);
  }
  const el = document.createElement('div');
  const styles = type === 'error'
    ? 'bg-rose-600 text-white'
    : type === 'warning'
      ? 'bg-amber-600 text-white'
      : 'bg-stone-900 text-white';
  const icon = type === 'error' ? 'ph-x-circle' : type === 'warning' ? 'ph-warning-circle' : 'ph-check-circle';
  el.className = `pointer-events-auto px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold flex items-center gap-2 max-w-sm ${styles}`;
  el.innerHTML = `<i class="ph ${icon} text-base flex-shrink-0"></i><span>${escapeHtml(message)}</span>`;
  box.appendChild(el);
  setTimeout(() => {
    el.style.opacity = '0';
    el.style.transition = 'opacity 0.25s ease';
    setTimeout(() => el.remove(), 260);
  }, 3400);
}

function showFormAlert(elId, message, isError = true) {
  const el = document.getElementById(elId);
  if (!el) return;
  if (!message) {
    el.classList.add('hidden');
    el.textContent = '';
    return;
  }
  el.className = isError
    ? 'mb-3 p-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-700 block'
    : 'mb-3 p-3 rounded-xl text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-700 block';
  el.textContent = message;
}

function slugifyVietnamese(text) {
  return String(text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd')
    .replace(/[^a-z0-9\s-]/g, '')
    .trim()
    .replace(/[\s-]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

function formatDateVN(dtStr) {
  if (!dtStr) return '--';
  const s = String(dtStr).replace(' ', 'T');
  const d = new Date(s);
  if (isNaN(d.getTime())) return String(dtStr);
  const pad = n => String(n).padStart(2, '0');
  return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function toDatetimeLocalValue(dtStr) {
  if (!dtStr) return '';
  return String(dtStr).trim().replace(' ', 'T').slice(0, 16);
}

// Đóng/mở thanh bên trên thiết bị di động
function toggleSidebar() {
  const sb = document.getElementById('adminSidebar');
  const bd = document.getElementById('sidebarBackdrop');
  if (sb.classList.contains('-translate-x-full')) {
    sb.classList.remove('-translate-x-full');
    bd.classList.remove('hidden');
  } else {
    sb.classList.add('-translate-x-full');
    bd.classList.add('hidden');
  }
}

// Đồng hồ thời gian thực
function startClock() {
  const clockEl = document.getElementById('liveClockDisplay');
  function update() {
    const now = new Date();
    const timeStr = now.toLocaleTimeString('vi-VN', { hour12: false });
    const dateStr = now.toLocaleDateString('vi-VN', { weekday: 'short', day: '2-digit', month: '2-digit' });
    if (clockEl) clockEl.textContent = `${dateStr} • ${timeStr}`;
  }
  update();
  setInterval(update, 1000);
}

// ==========================================================================
// BỘ CHUYỂN ĐỔI MÀN HÌNH QUẢN TRỊ
// ==========================================================================
const VIEW_METADATA = {
  'dashboard':  { title: 'Bảng Điều Khiển Tổng Quan', breadcrumb: 'Tổng Quan / Bảng Điều Khiển' },
  'orders':        { title: 'Quản Lý Đơn Hàng & Tiến Trình Cắm Hoa', breadcrumb: 'Bán Hàng / Quản Lý Đơn Hàng' },
  'custom-orders': { title: 'Quản Lý Đặt Hoa Theo Yêu Cầu', breadcrumb: 'Bán Hàng / Đặt Hoa Theo Yêu Cầu' },
  'payments':   { title: 'Sổ Đối Soát Thanh Toán & Dòng Tiền', breadcrumb: 'Bán Hàng / Thanh Toán & Đối Soát' },
  'delivery':   { title: 'Điều Phối Florist & Kiểm Định QC Giao Hoa', breadcrumb: 'Bán Hàng / Điều Phối & QC' },
  'products':      { title: 'Quản Lý Sản Phẩm & Bảng Giá', breadcrumb: 'Danh Mục & Kho / Sản Phẩm' },
  'product-types': { title: 'Loại Sản Phẩm & Thuộc Tính Động', breadcrumb: 'Danh Mục & Kho / Loại SP & Thuộc Tính' },
  'images':        { title: 'Thư Viện Hình Ảnh & Bản Quyền', breadcrumb: 'Danh Mục & Kho / Thư Viện Hình Ảnh' },
  'categories':    { title: 'Danh Mục & Chủ Đề Hoa Tươi', breadcrumb: 'Danh Mục & Kho / Danh Mục Hoa' },
  'inventory':  { title: 'Quản Lý Kho Hoa & Nguyên Phụ Liệu', breadcrumb: 'Danh Mục & Kho / Kho & Nguyên Phụ Liệu' },
  'promotions': { title: 'Chiến Dịch Khuyến Mãi & Vouchers', breadcrumb: 'Marketing / Khuyến Mãi & Vouchers' },
  'reviews':    { title: 'Kiểm Duyệt Đánh Giá & Ảnh Thực Tế', breadcrumb: 'Marketing / Đánh Giá & Ảnh Thực Tế' },
  'customers':  { title: 'Hồ Sơ Khách Hàng & Phân Khúc VIP', breadcrumb: 'Marketing / Khách Hàng & VIP' },
  'contacts':   { title: 'Quản Lý Liên Hệ & Hỗ Trợ Khách Hàng', breadcrumb: 'Marketing / Liên Hệ Khách Hàng' },
  'news':       { title: 'Quản Lý Tin Tức Hoa & Bài Viết', breadcrumb: 'Marketing / Tin Tức Hoa' },
  'news-ai':    { title: 'AI Tự Động Cập Nhật Tin Tức Hoa', breadcrumb: 'Marketing / AI Tin Tức Tự Động' },
  'reports':    { title: 'Báo Cáo Hoạt Động & Doanh Thu Chi Tiết', breadcrumb: 'Báo Cáo / Doanh Thu & Hiệu Suất' },
  'staff':      { title: 'Quản Lý Nhân Sự & Phân Quyền RBAC', breadcrumb: 'Hệ Thống / Nhân Sự & Phân Quyền' },
  'settings':   { title: 'Cài Đặt Cửa Hàng & Nhật Ký Kiểm Toán', breadcrumb: 'Hệ Thống / Cài Đặt & Nhật Ký' },
};

function switchView(viewName) {
  currentView = viewName;

  // Ẩn tất cả views
  document.querySelectorAll('main > section').forEach(sec => {
    sec.classList.add('hidden');
  });

  // Gỡ active sidebar
  document.querySelectorAll('.sidebar-link').forEach(btn => {
    btn.classList.remove('active');
  });

  // Hiển thị view được chọn
  const targetView = document.getElementById(`view-${viewName}`);
  if (targetView) {
    targetView.classList.remove('hidden');
  }

  // Đánh dấu mục đang chọn trên thanh bên
  const activeBtn = document.getElementById(`nav-${viewName}`);
  if (activeBtn) {
    activeBtn.classList.add('active');
  }

  // Cập nhật Header & Breadcrumb
  const meta = VIEW_METADATA[viewName] || { title: 'Bloomora Admin', breadcrumb: 'Admin' };
  document.getElementById('pageTitle').textContent = meta.title;
  document.getElementById('breadcrumbSection').textContent = meta.breadcrumb;

  // Đóng sidebar nếu đang mở trên mobile
  if (window.innerWidth < 768) {
    const sb = document.getElementById('adminSidebar');
    const bd = document.getElementById('sidebarBackdrop');
    sb.classList.add('-translate-x-full');
    bd.classList.add('hidden');
  }

  // Cập nhật URL hash
  window.location.hash = viewName;

  // Gọi API tải dữ liệu của view tương ứng
  dispatchViewLoader(viewName);
}

function dispatchViewLoader(viewName) {
  switch (viewName) {
    case 'dashboard':
      loadDashboardData();
      break;
    case 'orders':
      loadAdminOrders();
      break;
    case 'custom-orders':
      if (typeof loadAdminCustomOrders === 'function') loadAdminCustomOrders(1);
      break;
    case 'payments':
      loadPaymentsList();
      break;
    case 'delivery':
      loadDeliveryData();
      break;
    case 'products':
      Promise.all([loadCategoryDropdown(), loadProductTypeDropdowns()]).then(() => loadAdminProducts());
      break;
    case 'product-types':
      loadProductTypesAndAttributes();
      break;
    case 'images':
      loadAdminImagesLibrary();
      break;
    case 'categories':
      loadAdminCategories(1);
      break;
    case 'inventory':
      loadMaterialsList();
      break;
    case 'promotions':
      loadAdminPromotions(1);
      break;
    case 'reviews':
      loadAdminReviews(1);
      break;
    case 'customers':
      loadAdminCustomers();
      break;
    case 'contacts':
      if (typeof loadAdminContacts === 'function') loadAdminContacts(1);
      break;
    case 'news':
      loadAdminNews();
      break;
    case 'news-ai':
      loadAdminNewsAI();
      break;
    case 'reports':
      loadReportsData();
      break;
    case 'staff':
      loadAdminStaff();
      break;
    case 'settings':
      loadStoreSettings();
      loadActivityLogs();
      break;
  }
}

function refreshCurrentView() {
  const icon = document.getElementById('refreshIcon');
  if (icon) icon.classList.add('animate-spin');
  dispatchViewLoader(currentView);
  setTimeout(() => {
    if (icon) icon.classList.remove('animate-spin');
  }, 700);
}

// ==========================================================================
// 1. PHÂN HỆ TỔNG QUAN (DASHBOARD)
// ==========================================================================
async function loadDashboardData() {
  try {
    const res = await fetch('../api/admin/stats.php');
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    if (!json.success) return;

    const { kpis, revenueTrend, statusDist, paymentDist, topProducts, recentActivities } = json.data;

    // Cập nhật 4 thẻ KPI tổng quan
    document.getElementById('dashTotalRevenue').textContent = formatMoney(kpis.totalRevenue);
    document.getElementById('dashTodayRevenue').textContent = formatMoney(kpis.todayRevenue);
    document.getElementById('dashTotalOrders').textContent = kpis.totalOrders;
    document.getElementById('dashPendingOrders').textContent = kpis.pendingOrders;
    document.getElementById('dashDeliveringOrders').textContent = kpis.deliveringOrders;

    const totalLowStock = (Number(kpis.lowStockProducts) || 0) + (Number(kpis.lowStockMaterials) || 0);
    document.getElementById('dashLowStockCount').textContent = `${totalLowStock} mục`;

    // Cập nhật số lượng trên thanh bên
    const badgeOrders = document.getElementById('badgeActiveOrders');
    if (badgeOrders) {
      const activeCount = (Number(kpis.pendingOrders) || 0) + (Number(kpis.deliveringOrders) || 0);
      if (activeCount > 0) {
        badgeOrders.textContent = activeCount;
        badgeOrders.classList.remove('hidden');
      } else {
        badgeOrders.classList.add('hidden');
      }
    }

    const badgeQC = document.getElementById('badgePendingQC');
    if (badgeQC) {
      if (kpis.photoReadyOrders > 0) {
        badgeQC.textContent = kpis.photoReadyOrders;
        badgeQC.classList.remove('hidden');
      } else {
        badgeQC.classList.add('hidden');
      }
    }

    const badgeLow = document.getElementById('badgeLowStock');
    if (badgeLow) {
      if (totalLowStock > 0) {
        badgeLow.textContent = totalLowStock;
        badgeLow.classList.remove('hidden');
      } else {
        badgeLow.classList.add('hidden');
      }
    }

    const badgeReviews = document.getElementById('badgePendingReviews');
    if (badgeReviews) {
      if (kpis.pendingReviews > 0) {
        badgeReviews.textContent = kpis.pendingReviews;
        badgeReviews.classList.remove('hidden');
      } else {
        badgeReviews.classList.add('hidden');
      }
    }

    // Vẽ biểu đồ xu hướng doanh thu 7 ngày
    renderRevenueChart(revenueTrend || []);

    // Vẽ thống kê theo trạng thái đơn
    renderStatusBreakdown(statusDist || {});

    // Vẽ thống kê theo phương thức thanh toán
    renderPaymentBreakdown(paymentDist || []);

    // Hiển thị sản phẩm bán chạy
    renderTopProducts(topProducts || []);

    // Hiển thị nhật ký hoạt động gần đây
    renderRecentActivities(recentActivities || []);

  } catch (err) {
    console.error('Lỗi tải dữ liệu Dashboard:', err);
  }
}

function renderRevenueChart(trendData) {
  const container = document.getElementById('revenueChartContainer');
  const labelsContainer = document.getElementById('chartDateLabels');
  if (!container || !labelsContainer) return;

  if (trendData.length === 0) {
    container.innerHTML = `<div class="text-center text-xs text-stone-400 w-full py-16">Chưa có giao dịch phát sinh trong 7 ngày qua.</div>`;
    labelsContainer.innerHTML = '';
    return;
  }

  const maxRev = Math.max(...trendData.map(d => Number(d.revenue) || 0), 100000);

  container.innerHTML = trendData.map(d => {
    const rev = Number(d.revenue) || 0;
    const heightPercent = Math.max(8, Math.round((rev / maxRev) * 100));
    return `
      <div class="flex-1 flex flex-col items-center h-full justify-end group relative cursor-pointer">
        <!-- Tooltip -->
        <div class="absolute -top-12 opacity-0 group-hover:opacity-100 transition-opacity bg-stone-900 text-white text-[10px] px-2.5 py-1 rounded-lg pointer-events-none whitespace-nowrap shadow-xl z-10 text-center font-mono">
          <div class="font-bold">${formatMoney(rev)}</div>
          <div class="text-stone-400">${d.order_count} đơn hàng</div>
        </div>
        <!-- Bar -->
        <div style="height: ${heightPercent}%;" class="w-full max-w-[42px] bg-gradient-to-t from-rose-700 to-rose-500 hover:from-rose-600 hover:to-rose-400 rounded-t-xl transition-all shadow-sm"></div>
      </div>
    `;
  }).join('');

  labelsContainer.innerHTML = trendData.map(d => {
    const parts = d.order_date.split('-');
    const label = `${parts[2]}/${parts[1]}`;
    return `<span class="flex-1 text-center truncate">${label}</span>`;
  }).join('');
}

function renderStatusBreakdown(statusDist) {
  const container = document.getElementById('statusBreakdownContainer');
  if (!container) return;

  const total = Object.values(statusDist).reduce((a, b) => a + Number(b), 0) || 1;

  const items = [
    { key: 'received', label: '1. Tiếp nhận', count: statusDist.received || 0, color: 'bg-stone-500' },
    { key: 'preparing', label: '2. Đang cắm hoa', count: statusDist.preparing || 0, color: 'bg-amber-500' },
    { key: 'photo_ready', label: '3. Đã duyệt ảnh QC', count: statusDist.photo_ready || 0, color: 'bg-blue-500' },
    { key: 'delivering', label: '4. Đang giao hàng', count: statusDist.delivering || 0, color: 'bg-purple-500' },
    { key: 'completed', label: '5. Hoàn tất', count: statusDist.completed || 0, color: 'bg-emerald-500' },
    { key: 'cancelled', label: 'Đã hủy', count: statusDist.cancelled || 0, color: 'bg-rose-500' },
  ];

  container.innerHTML = items.map(it => {
    const percent = Math.round((it.count / total) * 100);
    return `
      <div>
        <div class="flex items-center justify-between mb-1">
          <span class="text-stone-700 font-medium">${it.label}</span>
          <span class="font-bold text-stone-900 font-mono">${it.count} <span class="text-stone-400 font-normal">(${percent}%)</span></span>
        </div>
        <div class="w-full bg-stone-100 rounded-full h-2 overflow-hidden">
          <div class="${it.color} h-2 rounded-full" style="width: ${percent}%;"></div>
        </div>
      </div>
    `;
  }).join('');
}

function renderPaymentBreakdown(paymentDist) {
  const container = document.getElementById('paymentBreakdownContainer');
  if (!container) return;

  if (paymentDist.length === 0) {
    container.innerHTML = `<span class="text-stone-400 italic">Chưa có giao dịch.</span>`;
    return;
  }

  container.innerHTML = paymentDist.map(p => {
    const info = PAYMENT_METHOD_MAP[p.payment_method] || { text: p.payment_method, icon: 'ph-credit-card' };
    return `
      <div class="flex items-center justify-between p-2 rounded-xl bg-stone-50 border border-stone-100">
        <div class="flex items-center space-x-2">
          <i class="ph ${info.icon} text-base text-rose-600"></i>
          <span class="font-medium text-stone-700">${info.text}</span>
        </div>
        <div class="text-right">
          <span class="font-bold text-stone-900 block font-mono text-[11px]">${formatMoney(p.total)}</span>
          <span class="text-[10px] text-stone-400">${p.count} đơn</span>
        </div>
      </div>
    `;
  }).join('');
}

function renderTopProducts(products) {
  const container = document.getElementById('topProductsList');
  if (!container) return;

  if (products.length === 0) {
    container.innerHTML = `<div class="text-center py-6 text-stone-400 text-xs">Chưa có số liệu hoa bán chạy.</div>`;
    return;
  }

  container.innerHTML = products.map((p, idx) => {
    return `
      <div class="flex items-center justify-between p-2.5 rounded-2xl hover:bg-stone-50 transition border border-stone-100/80">
        <div class="flex items-center space-x-3">
          <span class="w-6 h-6 rounded-lg bg-stone-100 text-stone-600 font-extrabold flex items-center justify-center text-xs">#${idx + 1}</span>
          <img src="${escapeHtml(p.thumbnail)}" alt="${escapeHtml(p.name)}" class="w-11 h-11 rounded-xl object-cover border border-stone-200" />
          <div>
            <h4 class="font-semibold text-stone-900 text-xs">${escapeHtml(p.name)}</h4>
            <span class="text-[11px] text-stone-400">${formatMoney(p.price)}</span>
          </div>
        </div>
        <div class="text-right">
          <span class="font-bold text-rose-600 text-xs block font-mono">${formatMoney(p.total_sales)}</span>
          <span class="text-[11px] text-stone-500 font-medium">Đã cắm: ${p.total_sold} bó</span>
        </div>
      </div>
    `;
  }).join('');
}

function renderRecentActivities(activities) {
  const container = document.getElementById('recentActivityList');
  if (!container) return;

  if (activities.length === 0) {
    container.innerHTML = `<div class="text-center py-6 text-stone-400 text-xs">Chưa có nhật ký hoạt động nào.</div>`;
    return;
  }

  container.innerHTML = activities.map(act => {
    return `
      <div class="flex items-start space-x-2.5 pb-2.5 border-b border-stone-100 last:border-0 last:pb-0">
        <div class="w-2 h-2 rounded-full bg-rose-500 mt-1.5 flex-shrink-0"></div>
        <div class="flex-1 min-w-0">
          <p class="text-stone-800 leading-snug">${escapeHtml(act.details)}</p>
          <div class="flex items-center space-x-2 mt-0.5 text-[10px] text-stone-400">
            <span class="font-semibold text-stone-600">${escapeHtml(act.user_name || 'Hệ thống')}</span>
            <span>•</span>
            <span class="font-mono">${escapeHtml(act.created_at)}</span>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

// ==========================================================================
// 2. PHÂN HỆ QUẢN LÝ ĐƠN HÀNG
// ==========================================================================
async function loadAdminOrders() {
  const status = document.getElementById('orderStatusFilter')?.value || 'all';
  const payment = document.getElementById('orderPaymentFilter')?.value || 'all';
  const search = document.getElementById('orderSearchInput')?.value || '';
  const tbody = document.getElementById('ordersTableBody');

  if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-10 text-stone-400">Đang tải danh sách đơn hàng...</td></tr>`;

  try {
    const q = new URLSearchParams({ status, payment_status: payment, search });
    const res = await fetch(`../api/admin/orders.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentOrders = json.data;
      renderOrdersTable(json.data);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-8 text-rose-500">Lỗi kết nối API đơn hàng.</td></tr>`;
  }
}

function renderOrdersTable(orders) {
  const tbody = document.getElementById('ordersTableBody');
  if (!tbody) return;

  if (orders.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-12 text-stone-400">Không có đơn hàng nào phù hợp với bộ lọc hiện tại.</td></tr>`;
    return;
  }

  tbody.innerHTML = orders.map(o => {
    const st = STATUS_MAP[o.order_status] || { text: o.order_status, bg: 'bg-stone-100 text-stone-700' };
    const itemsSummary = (o.items && o.items.length > 0)
      ? o.items.map(it => `<div>• ${escapeHtml(it.product_name)} <span class="text-rose-600 font-bold">x${it.quantity}</span></div>`).join('')
      : '<span class="text-stone-400 italic">Mẫu hoa tiêu chuẩn</span>';

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4 font-mono font-bold text-rose-600 whitespace-nowrap">
          #${escapeHtml(o.order_code)}
        </td>
        <td class="py-3 px-4 min-w-[140px]">
          <div class="font-bold text-stone-900">${escapeHtml(o.receiver_name)}</div>
          <div class="text-[11px] text-stone-500">${escapeHtml(o.receiver_phone)}</div>
          <div class="text-[10px] text-stone-400">Người đặt: ${o.is_anonymous == 1 ? '<em class="text-rose-500">Ẩn danh</em>' : escapeHtml(o.sender_name)}</div>
        </td>
        <td class="py-3 px-4 max-w-xs">
          <div class="truncate text-stone-700" title="${escapeHtml(o.receiver_address)}">${escapeHtml(o.receiver_address)}</div>
          <div class="text-[11px] text-stone-500 font-mono">${escapeHtml(o.delivery_date)} • <strong>${escapeHtml(o.delivery_time_slot)}</strong></div>
        </td>
        <td class="py-3 px-4 max-w-xs text-[11px] text-stone-600">
          ${itemsSummary}
        </td>
        <td class="py-3 px-4 max-w-xs truncate text-stone-600 italic" title="${escapeHtml(o.ribbon_message || o.card_message || 'Không in')}">
          "${escapeHtml(o.ribbon_message || o.card_message || 'Không in')}"
        </td>
        <td class="py-3 px-4 font-bold text-stone-900 whitespace-nowrap">
          ${formatMoney(o.total_amount)}
          <span class="block text-[10px] text-stone-400 font-normal uppercase mt-0.5">
            ${escapeHtml(o.payment_method)} • <span class="font-bold ${(o.payment_status === 'paid') ? 'text-emerald-600' : (o.payment_status === 'refunded' || o.payment_status === 'partially_refunded' ? 'text-purple-600' : (o.payment_status === 'failed' || o.payment_status === 'expired' ? 'text-rose-600' : 'text-amber-600'))}">${escapeHtml(o.payment_status)}</span>
          </span>
        </td>
        <td class="py-3 px-4 whitespace-nowrap">
          <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold ${st.bg}">
            ${st.text}
          </span>
        </td>
        <td class="py-3 px-4 text-center">
          ${o.photo_proof ? `
            <img src="${escapeHtml(o.photo_proof)}" 
                 onclick="openAdminLightbox('${escapeHtml(o.photo_proof)}')" 
                 alt="Photo Proof" 
                 title="Bấm phóng to ảnh hoa thực tế" 
                 class="w-10 h-10 rounded-lg object-cover border border-stone-300 mx-auto cursor-pointer hover:opacity-80 shadow-sm" />
          ` : `<span class="text-stone-300 text-[11px] italic">Chưa chụp</span>`}
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openOrderDetailModal(${o.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Xem chi tiết & In phiếu">
            <i class="ph ph-eye text-sm"></i>
          </button>
          ${['pending_payment', 'received'].includes(o.order_status) ? `
            <button onclick="acceptAdminOrder(${o.id}, '${escapeHtml(o.order_code)}')" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow transition">
              Tiếp nhận đơn
            </button>
          ` : ''}
          <button onclick="openEditOrderInfoModal(${o.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa thông tin đơn">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button onclick="openUpdateOrderModal(${o.id})" class="px-2.5 py-1.5 bg-stone-900 hover:bg-black text-white rounded-lg text-xs font-semibold shadow transition">
            Cập nhật
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

// Xem chi tiết đơn hàng & In hóa đơn
async function openOrderDetailModal(orderId) {
  const modal = document.getElementById('orderDetailModal');
  const content = document.getElementById('orderDetailContent');
  const header = document.getElementById('detailOrderCodeHeader');

  content.innerHTML = `<div class="text-center py-10 text-stone-400">Đang tải chi tiết đơn hàng...</div>`;
  modal.classList.remove('hidden');

  try {
    const res = await fetch(`../api/admin/orders.php?id=${orderId}`);
    const json = await res.json();
    if (!json.success) {
      content.innerHTML = `<div class="text-rose-500 py-4">${escapeHtml(json.message)}</div>`;
      return;
    }

    const o = json.data;
    header.textContent = `Mã đơn: #${o.order_code} • Ngày đặt: ${o.created_at}`;

    let itemsTable = o.items.map(it => {
      let custHtml = '';
      if (it.variant_name || it.variant_sku) {
        custHtml += `<span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-semibold mr-1">Biến thể: ${escapeHtml(it.variant_name || '')} (${escapeHtml(it.variant_sku || '')})</span>`;
      }
      if (it.customization_json) {
        try {
          const cj = typeof it.customization_json === 'string' ? JSON.parse(it.customization_json) : it.customization_json;
          if (cj && typeof cj === 'object') {
            const parts = [];
            if (cj.ribbon_text) parts.push(`Băng rôn/Thiệp: "${escapeHtml(cj.ribbon_text)}"`);
            if (cj.pack_note) parts.push(`Đóng gói: ${escapeHtml(cj.pack_note)}`);
            if (Array.isArray(cj.addons) && cj.addons.length) parts.push(`Quà kèm: ${cj.addons.map(a => escapeHtml(a.name || a.id)).join(', ')}`);
            if (parts.length) custHtml += `<div class="text-[10px] text-stone-500 mt-0.5">${parts.join(' • ')}</div>`;
          }
        } catch (ignore) {}
      }
      return `
      <tr class="border-b border-stone-100">
        <td class="py-2 px-3">
          <span class="font-semibold text-stone-900 block">${escapeHtml(it.product_name)}</span>
          ${custHtml}
        </td>
        <td class="py-2 px-3 text-center">${it.quantity}</td>
        <td class="py-2 px-3 text-right">${formatMoney(it.unit_price)}</td>
        <td class="py-2 px-3 text-right font-bold">${formatMoney(it.total_price)}</td>
      </tr>
    `;
    }).join('');

    let historyTimeline = (o.history || []).map(h => `
      <div class="flex items-start space-x-2 text-[11px] pb-1.5">
        <i class="ph ph-check-circle text-emerald-600 mt-0.5"></i>
        <div>
          <span class="font-bold text-stone-800">${escapeHtml(h.status)}</span>: 
          <span class="text-stone-600">${escapeHtml(h.note || '')}</span>
          <span class="text-stone-400 text-[10px] ml-1 font-mono">(${escapeHtml(h.created_at)})</span>
        </div>
      </div>
    `).join('');

    content.innerHTML = `
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-stone-50 border border-stone-200">
        <div>
          <h4 class="font-bold text-stone-800 text-xs mb-1">Thông Tin Người Nhận Hoa:</h4>
          <p class="font-semibold text-stone-900">${escapeHtml(o.receiver_name)} - ${escapeHtml(o.receiver_phone)}</p>
          <p class="text-stone-600">${escapeHtml(o.receiver_address)}${o.city ? ', ' + escapeHtml(o.city) : ''}</p>
          <p class="text-rose-600 font-semibold mt-1">Giao: ${escapeHtml(o.delivery_date)} (${escapeHtml(o.delivery_time_slot)})</p>
        </div>
        <div>
          <h4 class="font-bold text-stone-800 text-xs mb-1">Người Gửi & Thanh Toán:</h4>
          <p class="text-stone-700">Người đặt: ${o.is_anonymous == 1 ? '<strong class="text-rose-600">Giấu danh tính (Ẩn danh)</strong>' : escapeHtml(o.sender_name + ' - ' + o.sender_phone)}</p>
          <p class="text-stone-700">Phương thức: <strong class="uppercase">${escapeHtml(o.payment_method)}</strong> (<span class="${o.payment_status === 'paid' ? 'text-emerald-600 font-bold' : 'text-amber-600'}">${escapeHtml(o.payment_status)}</span>)</p>
          ${o.payment ? `
            <div class="mt-1 text-[11px] text-stone-600 space-y-0.5">
              <div>Mã TT: <span class="font-mono font-semibold text-stone-900">${escapeHtml(o.payment.payment_code)}</span> • Tham chiếu: <span class="font-mono">${escapeHtml(o.payment.transaction_reference)}</span></div>
              ${o.payment.provider_transaction_id ? `<div>Mã GD cổng: <span class="font-mono text-emerald-700 font-bold">${escapeHtml(o.payment.provider_transaction_id)}</span></div>` : ''}
              ${Number(o.payment.refunded_amount || 0) > 0 ? `<div class="text-purple-700 font-semibold">Đã hoàn tiền: ${formatMoney(o.payment.refunded_amount)}</div>` : ''}
              <button type="button" onclick="closeOrderDetailModal(); switchView('payments'); setTimeout(() => openPaymentDetailModal(${o.payment.payment_id || o.payment.id}), 200);" class="mt-1 inline-flex items-center space-x-1 text-[11px] font-bold text-rose-600 hover:underline">
                <i class="ph ph-receipt"></i>
                <span>Xem hồ sơ giao dịch & webhook</span>
              </button>
            </div>
          ` : ''}
          <p class="text-stone-700 mt-1">Florist: ${escapeHtml(o.florist_name || 'Chưa gán')} • Shipper: ${escapeHtml(o.shipper_name || 'Chưa gán')}</p>
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 text-stone-800">
        <h4 class="font-bold text-amber-900 text-xs mb-1 flex items-center space-x-1">
          <i class="ph ph-envelope-open text-base"></i>
          <span>Thông Điệp Thiệp / Băng Rôn Cắm Kèm:</span>
        </h4>
        <p class="italic text-xs font-serif">"${escapeHtml(o.ribbon_message || o.card_message || 'Không yêu cầu in thiệp')}"</p>
      </div>

      <div class="border border-stone-200 rounded-2xl overflow-hidden">
        <table class="w-full text-xs text-left">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
            <tr>
              <th class="py-2 px-3">Mẫu Hoa</th>
              <th class="py-2 px-3 text-center">SL</th>
              <th class="py-2 px-3 text-right">Đơn Giá</th>
              <th class="py-2 px-3 text-right">Thành Tiền</th>
            </tr>
          </thead>
          <tbody>
            ${itemsTable}
          </tbody>
          <tfoot class="bg-stone-50 font-semibold border-t border-stone-200">
            <tr>
              <td colspan="3" class="py-2 px-3 text-right">Tạm tính:</td>
              <td class="py-2 px-3 text-right">${formatMoney(o.subtotal)}</td>
            </tr>
            <tr>
              <td colspan="3" class="py-2 px-3 text-right">Phí giao hoa:</td>
              <td class="py-2 px-3 text-right">${formatMoney(o.shipping_fee)}</td>
            </tr>
            <tr>
              <td colspan="3" class="py-2 px-3 text-right text-rose-600">Giảm giá voucher${o.voucher_code ? ` (<span class="font-mono font-bold">${escapeHtml(o.voucher_code)}</span>)` : ''}:</td>
              <td class="py-2 px-3 text-right text-rose-600">-${formatMoney(o.discount_amount)}</td>
            </tr>
            <tr class="text-base font-bold text-stone-900">
              <td colspan="3" class="py-2 px-3 text-right">Tổng thanh toán:</td>
              <td class="py-2 px-3 text-right text-rose-700">${formatMoney(o.total_amount)}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      ${o.photo_proof ? `
        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200 flex items-center space-x-3">
          <img src="${escapeHtml(o.photo_proof)}" onclick="openAdminLightbox('${escapeHtml(o.photo_proof)}')" class="w-14 h-14 rounded-xl object-cover border border-stone-300 cursor-pointer shadow-sm" />
          <div>
            <h5 class="font-bold text-stone-900 text-xs">Ảnh Mẫu Hoa Thực Tế Đã Duyệt QC:</h5>
            <span class="text-[11px] text-stone-500">Khách hàng có thể tra cứu và xem trước ảnh này.</span>
          </div>
        </div>
      ` : ''}

      <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200">
        <h5 class="font-bold text-stone-800 text-xs mb-2">Lịch Sử Vòng Đời Đơn Hàng:</h5>
        <div class="space-y-1">
          ${historyTimeline}
        </div>
      </div>
    `;

    // Chuẩn bị layout in hóa đơn
    preparePrintInvoice(o);

  } catch (err) {
    content.innerHTML = `<div class="text-rose-500 py-4">Lỗi nạp chi tiết đơn.</div>`;
  }
}

function closeOrderDetailModal() {
  document.getElementById('orderDetailModal').classList.add('hidden');
}

function preparePrintInvoice(o) {
  const printSec = document.getElementById('invoicePrintSection');
  if (!printSec) return;

  const itemsHtml = o.items.map((it, idx) => `
    <tr>
      <td style="border: 1px solid #ddd; padding: 6px; text-align: center;">${idx + 1}</td>
      <td style="border: 1px solid #ddd; padding: 6px;"><strong>${escapeHtml(it.product_name)}</strong></td>
      <td style="border: 1px solid #ddd; padding: 6px; text-align: center;">${it.quantity}</td>
      <td style="border: 1px solid #ddd; padding: 6px; text-align: right;">${formatMoney(it.unit_price)}</td>
      <td style="border: 1px solid #ddd; padding: 6px; text-align: right;">${formatMoney(it.total_price)}</td>
    </tr>
  `).join('');

  printSec.innerHTML = `
    <div style="font-family: 'Be Vietnam Pro', sans-serif; font-size: 13px; color: #111; line-height: 1.5;">
      <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #be123c; padding-bottom: 12px; margin-bottom: 16px;">
        <div>
          <h1 style="color: #be123c; font-size: 22px; font-weight: bold; margin: 0;">BLOOMORA FLORIST</h1>
          <p style="margin: 2px 0; font-size: 11px; color: #555;">Tiệm Hoa Tươi Thiết Kế Nghệ Thuật & Quà Tặng</p>
          <p style="margin: 2px 0; font-size: 11px; color: #555;">Hotline: 1900 6868 • contact@bloomora.vn</p>
        </div>
        <div style="text-align: right;">
          <h2 style="font-size: 18px; margin: 0; font-weight: bold;">PHIẾU GIAO HOA</h2>
          <p style="margin: 2px 0; font-family: monospace; font-weight: bold; color: #be123c;">Mã Đơn: #${escapeHtml(o.order_code)}</p>
          <p style="margin: 2px 0; font-size: 11px;">Ngày in: ${new Date().toLocaleString('vi-VN')}</p>
        </div>
      </div>

      <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
        <div style="width: 48%; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
          <h3 style="font-size: 12px; margin: 0 0 6px 0; text-transform: uppercase; color: #555;">Người Nhận Hoa:</h3>
          <p style="margin: 3px 0;"><strong>${escapeHtml(o.receiver_name)}</strong> - ${escapeHtml(o.receiver_phone)}</p>
          <p style="margin: 3px 0;">Địa chỉ: ${escapeHtml(o.receiver_address)}${o.city ? ', ' + escapeHtml(o.city) : ''}</p>
          <p style="margin: 3px 0; color: #be123c;"><strong>Giao ngày: ${escapeHtml(o.delivery_date)} (${escapeHtml(o.delivery_time_slot)})</strong></p>
        </div>
        <div style="width: 48%; border: 1px solid #eee; padding: 10px; border-radius: 8px;">
          <h3 style="font-size: 12px; margin: 0 0 6px 0; text-transform: uppercase; color: #555;">Người Đặt & Thanh Toán:</h3>
          <p style="margin: 3px 0;">Người đặt: ${o.is_anonymous == 1 ? '<em>Khách ẩn danh</em>' : escapeHtml(o.sender_name + ' (' + o.sender_phone + ')')}</p>
          <p style="margin: 3px 0;">Phương thức: <strong>${escapeHtml(o.payment_method).toUpperCase()}</strong> (${escapeHtml(o.payment_status)})</p>
          <p style="margin: 3px 0;">Florist: ${escapeHtml(o.florist_name || 'Xưởng Bloomora')} • Shipper: ${escapeHtml(o.shipper_name || 'Đội vận chuyển')}</p>
        </div>
      </div>

      <div style="background: #fff8f8; border: 1px dashed #e11d48; padding: 10px; border-radius: 8px; margin-bottom: 16px;">
        <strong style="color: #be123c;">NỘI DUNG THIỆP / BĂNG RÔN:</strong>
        <p style="font-style: italic; margin: 4px 0 0 0; font-size: 14px;">"${escapeHtml(o.ribbon_message || o.card_message || 'Không in thiệp')}"</p>
      </div>

      <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px;">
        <thead>
          <tr style="background: #f5f5f5;">
            <th style="border: 1px solid #ddd; padding: 6px; width: 40px;">STT</th>
            <th style="border: 1px solid #ddd; padding: 6px;">Tên Sản Phẩm Hoa</th>
            <th style="border: 1px solid #ddd; padding: 6px; width: 60px;">SL</th>
            <th style="border: 1px solid #ddd; padding: 6px; width: 100px;">Đơn Giá</th>
            <th style="border: 1px solid #ddd; padding: 6px; width: 120px;">Thành Tiền</th>
          </tr>
        </thead>
        <tbody>
          ${itemsHtml}
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4" style="border: 1px solid #ddd; padding: 6px; text-align: right;">Tạm tính:</td>
            <td style="border: 1px solid #ddd; padding: 6px; text-align: right;">${formatMoney(o.subtotal)}</td>
          </tr>
          <tr>
            <td colspan="4" style="border: 1px solid #ddd; padding: 6px; text-align: right;">Phí giao hoa:</td>
            <td style="border: 1px solid #ddd; padding: 6px; text-align: right;">${formatMoney(o.shipping_fee)}</td>
          </tr>
          ${o.discount_amount > 0 ? `
            <tr>
              <td colspan="4" style="border: 1px solid #ddd; padding: 6px; text-align: right; color: #be123c;">Voucher giảm giá:</td>
              <td style="border: 1px solid #ddd; padding: 6px; text-align: right; color: #be123c;">-${formatMoney(o.discount_amount)}</td>
            </tr>
          ` : ''}
          <tr style="font-size: 14px; font-weight: bold;">
            <td colspan="4" style="border: 1px solid #ddd; padding: 6px; text-align: right;">TỔNG TIỀN:</td>
            <td style="border: 1px solid #ddd; padding: 6px; text-align: right; color: #be123c;">${formatMoney(o.total_amount)}</td>
          </tr>
        </tfoot>
      </table>

      <div style="display: flex; justify-content: space-between; margin-top: 30px; text-align: center;">
        <div style="width: 30%;">
          <p><strong>Nghệ Nhân Florist</strong></p>
          <p style="font-size: 11px; color: #777;">(Ký & ghi rõ họ tên)</p>
        </div>
        <div style="width: 30%;">
          <p><strong>Nhân Viên Giao Hoa</strong></p>
          <p style="font-size: 11px; color: #777;">(Ký & ghi rõ họ tên)</p>
        </div>
        <div style="width: 30%;">
          <p><strong>Người Nhận Hoa</strong></p>
          <p style="font-size: 11px; color: #777;">(Ký nhận hoa tươi)</p>
        </div>
      </div>
    </div>
  `;
}

function printOrderInvoice() {
  window.print();
}

function openUpdateOrderModal(orderId) {
  const o = currentOrders.find(x => x.id == orderId);
  if (!o) return;

  document.getElementById('modalOrderId').value = o.id;
  document.getElementById('modalOrderCodeDisplay').textContent = `Mã: #${o.order_code} - Khách: ${o.receiver_name}`;
  document.getElementById('modalOrderStatus').value = o.order_status;
  document.getElementById('modalPhotoProof').value = o.photo_proof || '';
  document.getElementById('modalNote').value = `Cập nhật trạng thái đơn #${o.order_code}`;

  document.getElementById('updateOrderModal').classList.remove('hidden');
}

function closeUpdateOrderModal() {
  document.getElementById('updateOrderModal').classList.add('hidden');
}

async function handleUpdateOrderSubmit(e) {
  e.preventDefault();
  const orderId = document.getElementById('modalOrderId').value;
  const status = document.getElementById('modalOrderStatus').value;
  const photoProof = document.getElementById('modalPhotoProof').value.trim();
  const note = document.getElementById('modalNote').value.trim();
  const btn = document.getElementById('modalSaveBtn');

  btn.disabled = true;
  btn.textContent = 'Đang lưu...';

  try {
    let res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ orderId, status, photoProof, note })
    });
    let json = await res.json();

    // Bảo vệ khi hủy đơn hàng đã thanh toán trực tuyến
    if (res.status === 409 && json.code === 'CONFIRM_CANCEL_PAID') {
      const ok = confirm((json.message || 'Đơn hàng đã thanh toán trực tuyến.') + '\n\nLưu ý: Hủy đơn KHÔNG tự động hoàn tiền qua cổng và sẽ đánh dấu cần đối soát hoàn tiền. Bạn có chắc chắn muốn tiếp tục hủy?');
      if (!ok) return;
      res = await fetch('../api/admin/orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ orderId, status, photoProof, note, confirm_cancel_paid: 1 })
      });
      json = await res.json();
    }

    if (json.success) {
      closeUpdateOrderModal();
      loadAdminOrders();
      showAdminToast('Cập nhật trạng thái đơn thành công!');
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối máy chủ.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Lưu Thay Đổi';
  }
}

// ==========================================================================
// 3. PHÂN HỆ THANH TOÁN, WEBHOOK, HOÀN TIỀN & ĐỐI SOÁT
// ==========================================================================
function buildPaymentQueryParams(page = 1) {
  const q = new URLSearchParams();
  const method = document.getElementById('payMethodFilter')?.value || 'all';
  const provider = document.getElementById('payProviderFilter')?.value || 'all';
  const status = document.getElementById('payStatusFilter')?.value || 'all';
  const dateFrom = document.getElementById('payDateFrom')?.value || '';
  const dateTo = document.getElementById('payDateTo')?.value || '';
  const search = document.getElementById('paySearchInput')?.value.trim() || '';
  const reconcileOnly = document.getElementById('payReconcileOnly')?.checked ? '1' : '0';

  q.set('payment_method', method);
  q.set('provider', provider);
  q.set('payment_status', status);
  if (dateFrom) q.set('date_from', dateFrom);
  if (dateTo) q.set('date_to', dateTo);
  if (search) q.set('search', search);
  if (reconcileOnly === '1') q.set('reconcile_only', '1');
  q.set('page', String(page));
  q.set('limit', '30');
  return q;
}

function exportPaymentsCsv() {
  const q = buildPaymentQueryParams(1);
  q.set('export', 'csv');
  window.open(`../api/admin/payments.php?${q.toString()}`, '_blank', 'noopener');
}

function renderGatewayHealthBanner(health) {
  const box = document.getElementById('payGatewayBadges');
  if (!box || !health) return;
  const pill = (label, ok, extra = '') => `
    <span class="px-2.5 py-1 rounded-full font-semibold border ${ok ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">
      ${ok ? '●' : '○'} ${escapeHtml(label)}: ${ok ? 'Đã cấu hình' : 'Chưa cấu hình khóa'}${extra ? ' (' + escapeHtml(extra) + ')' : ''}
    </span>
  `;
  box.innerHTML = [
    `<span class="px-2.5 py-1 rounded-full font-bold bg-stone-100 text-stone-700 border border-stone-200">Môi trường: ${escapeHtml((health.env || 'sandbox').toUpperCase())}</span>`,
    pill('Bank/VietQR Webhook', !!health.bank_transfer),
    pill('VNPay', !!health.vnpay),
    pill('MoMo', !!health.momo),
    `<span class="px-2.5 py-1 rounded-full font-semibold border ${health.sandbox_simulator ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-stone-50 text-stone-500 border-stone-200'}">Sandbox Sim: ${health.sandbox_simulator ? 'Bật' : 'Tắt'}</span>`
  ].join('');
}

function renderPaymentAnalytics(byMethod = [], dailyRevenue = []) {
  const mBox = document.getElementById('payByMethodContainer');
  if (mBox) {
    if (!Array.isArray(byMethod) || byMethod.length === 0) {
      mBox.innerHTML = '<span class="text-stone-400">Chưa có dữ liệu giao dịch.</span>';
    } else {
      mBox.innerHTML = byMethod.map(row => `
        <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/80">
          <div class="text-[10px] font-bold text-stone-500 uppercase truncate">${escapeHtml(PROVIDER_LABEL_MAP[row.provider] || row.provider)}</div>
          <div class="font-bold text-stone-900 font-mono mt-0.5">${formatMoney(row.paid_amount || 0)}</div>
          <div class="text-[10px] text-stone-500">${row.paid_count || 0}/${row.tx_count || 0} đã thu</div>
        </div>
      `).join('');
    }
  }

  const dBox = document.getElementById('payDailyRevenueContainer');
  if (dBox) {
    if (!Array.isArray(dailyRevenue) || dailyRevenue.length === 0) {
      dBox.innerHTML = '<span class="text-stone-400">Chưa có doanh thu thực thu trong 14 ngày qua.</span>';
    } else {
      const maxAmt = Math.max(...dailyRevenue.map(d => Number(d.net_amount || 0)), 1);
      dBox.innerHTML = dailyRevenue.map(d => {
        const amt = Number(d.net_amount || 0);
        const hPct = Math.max(12, Math.round((amt / maxAmt) * 100));
        return `
          <div class="flex flex-col items-center justify-end h-full min-w-[38px]" title="${escapeHtml(d.pay_date)}: ${formatMoney(amt)} (${d.tx_count} GD)">
            <div class="w-6 rounded-t-md bg-emerald-500/85 hover:bg-emerald-600 transition" style="height: ${hPct}%"></div>
            <span class="text-[9px] text-stone-400 font-mono mt-1">${escapeHtml(String(d.pay_date || '').slice(5))}</span>
          </div>
        `;
      }).join('');
    }
  }
}

async function loadPaymentsList(page = 1) {
  currentPaymentsPage = page;
  const tbody = document.getElementById('paymentsTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang đối soát dữ liệu giao dịch & webhook...</td></tr>`;

  try {
    const q = buildPaymentQueryParams(page);
    const res = await fetch(`../api/admin/payments.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      // Cập nhật thẻ thống kê tài chính
      const s = json.summary || {};
      const elCollected = document.getElementById('payTotalCollected');
      const elPendingCod = document.getElementById('payPendingCod');
      const elTotalRefunded = document.getElementById('payTotalRefunded');
      const elCountPaid = document.getElementById('payCountPaid');
      const elPendingMeta = document.getElementById('payPendingMeta');
      const elReconcile = document.getElementById('payReconcileCount');
      const elFailedMeta = document.getElementById('payFailedExpiredMeta');
      const elTotalLabel = document.getElementById('payTotalRecordsLabel');

      if (elCollected) elCollected.textContent = formatMoney(s.total_collected);
      if (elPendingCod) elPendingCod.textContent = formatMoney(s.pending_cod);
      if (elTotalRefunded) elTotalRefunded.textContent = formatMoney(s.total_refunded);
      if (elCountPaid) elCountPaid.textContent = `${s.count_paid || 0} giao dịch đã thanh toán`;
      if (elPendingMeta) elPendingMeta.textContent = `${s.count_pending || 0} giao dịch đang chờ xử lý`;
      if (elReconcile) elReconcile.textContent = String(s.count_reconcile || 0);
      if (elFailedMeta) elFailedMeta.textContent = `Thất bại: ${s.count_failed || 0} • Hết hạn: ${s.count_expired || 0}`;

      renderGatewayHealthBanner(json.gateway_health);
      renderPaymentAnalytics(json.by_method, json.daily_revenue);

      const items = json.data?.items || [];
      currentPaymentsItems = items;
      const total = Number(json.data?.total || items.length);
      const limit = Number(json.data?.limit || 30);
      if (elTotalLabel) elTotalLabel.textContent = `Hiển thị ${items.length} / ${total} giao dịch`;

      renderPaymentsTable(items);
      renderPaymentsPagination(total, page, limit);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối máy chủ thanh toán.</td></tr>`;
  }
}

function renderPaymentsPagination(total, page, limit) {
  const box = document.getElementById('paymentsPagination');
  if (!box) return;
  const totalPages = Math.max(1, Math.ceil(total / limit));
  box.innerHTML = `
    <span>Trang <strong class="text-stone-800">${page}</strong> / ${totalPages} (Tổng ${total} giao dịch)</span>
    <div class="flex items-center gap-1.5">
      <button type="button" ${page <= 1 ? 'disabled' : `onclick="loadPaymentsList(${page - 1})"`} class="px-3 py-1 rounded-lg border border-stone-200 ${page <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-stone-100 text-stone-700 font-semibold'}">Trước</button>
      <button type="button" ${page >= totalPages ? 'disabled' : `onclick="loadPaymentsList(${page + 1})"`} class="px-3 py-1 rounded-lg border border-stone-200 ${page >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:bg-stone-100 text-stone-700 font-semibold'}">Sau</button>
    </div>
  `;
}

function renderPaymentsTable(items) {
  const tbody = document.getElementById('paymentsTableBody');
  if (!tbody) return;

  if (items.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không có giao dịch nào phù hợp bộ lọc.</td></tr>`;
    return;
  }

  tbody.innerHTML = items.map(tx => {
    const pInfo = PAYMENT_METHOD_MAP[tx.payment_method] || { text: tx.payment_method, icon: 'ph-credit-card' };
    const stInfo = PAYMENT_STATUS_MAP[tx.status] || { text: tx.status, cls: 'bg-stone-100 text-stone-700' };
    const ordSt = STATUS_MAP[tx.order_status] || { text: tx.order_status, bg: 'bg-stone-100 text-stone-700' };
    const refunded = Number(tx.refunded_amount || 0);
    const amount = Number(tx.amount || tx.total_amount || 0);
    const refundableLeft = Math.max(0, amount - refunded);
    const needRecon = Number(tx.needs_reconciliation || 0) === 1;
    const isCod = tx.provider === 'cod';
    const isPaidLike = tx.status === 'paid' || tx.status === 'partially_refunded';

    return `
      <tr class="hover:bg-stone-50 transition ${needRecon ? 'bg-rose-50/40' : ''}">
        <td class="py-3 px-4 whitespace-nowrap">
          <div class="font-mono font-bold text-rose-600">#${escapeHtml(tx.order_code)}</div>
          <div class="font-mono text-[10px] text-stone-500">${escapeHtml(tx.payment_code)}</div>
          ${tx.transaction_reference ? `<div class="font-mono text-[10px] text-stone-400">Ref: ${escapeHtml(tx.transaction_reference)}</div>` : ''}
        </td>
        <td class="py-3 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(tx.sender_name || tx.receiver_name)}</div>
          <div class="text-[11px] text-stone-400">${escapeHtml(tx.sender_phone || tx.receiver_phone)}</div>
        </td>
        <td class="py-3 px-4">
          <div class="flex items-center space-x-1.5 font-medium text-stone-800">
            <i class="ph ${pInfo.icon} text-rose-600 text-sm"></i>
            <span>${escapeHtml(pInfo.text)}</span>
          </div>
          <div class="text-[10px] text-stone-400">${escapeHtml(PROVIDER_LABEL_MAP[tx.provider] || tx.provider)}</div>
          ${tx.provider_transaction_id ? `<div class="font-mono text-[10px] text-emerald-700 font-semibold truncate max-w-[140px]" title="${escapeHtml(tx.provider_transaction_id)}">GD: ${escapeHtml(tx.provider_transaction_id)}</div>` : ''}
        </td>
        <td class="py-3 px-4 whitespace-nowrap">
          <div class="font-bold text-stone-900 font-mono text-sm">${formatMoney(amount)}</div>
          ${refunded > 0 ? `<div class="text-[10px] text-purple-700 font-semibold">Đã hoàn: -${formatMoney(refunded)}</div>` : ''}
        </td>
        <td class="py-3 px-4 whitespace-nowrap">
          <span class="px-2.5 py-1 rounded-full text-[11px] font-bold ${stInfo.cls}">${escapeHtml(stInfo.text)}</span>
          ${tx.paid_at ? `<div class="text-[10px] text-stone-400 font-mono mt-0.5">${escapeHtml(tx.paid_at)}</div>` : ''}
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold ${ordSt.bg}">${escapeHtml(ordSt.text)}</span>
          ${needRecon ? `
            <div class="mt-1 px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold inline-block" title="${escapeHtml(tx.reconciliation_note || 'Cần kiểm tra thủ công')}">
              ⚠ Cần đối soát${tx.reconciliation_note ? ': ' + escapeHtml(String(tx.reconciliation_note).slice(0, 42)) : ''}
            </div>
          ` : ''}
        </td>
        <td class="py-3 px-4 text-stone-400 font-mono text-[11px] whitespace-nowrap">
          ${escapeHtml(tx.created_at)}
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button type="button" onclick="openPaymentDetailModal(${tx.id})" class="px-2.5 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg font-semibold text-xs transition" title="Xem lịch sử giao dịch & webhook">
            Chi tiết
          </button>
          ${isCod && ['pending', 'processing', 'unpaid'].includes(tx.status) ? `
            <button type="button" onclick="openPaymentActionModal('confirm_cod', ${tx.order_id}, ${tx.id})" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs shadow-sm transition">
              Thu COD
            </button>
          ` : ''}
          ${!isCod && !isPaidLike && tx.status !== 'refunded' ? `
            <button type="button" onclick="openPaymentActionModal('manual_reconcile', ${tx.order_id}, ${tx.id})" class="px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold text-xs shadow-sm transition">
              Đối Soát
            </button>
            <button type="button" onclick="queryProviderStatus(${tx.id})" class="px-2 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 rounded-lg font-semibold text-xs transition" title="Truy vấn trạng thái từ cổng">
              Query
            </button>
          ` : ''}
          ${isPaidLike && refundableLeft > 0 ? (
            tx.order_status === 'completed'
              ? (window.BLOOMORA_ADMIN_ROLE === 'admin'
                ? `<button type="button" onclick="openPaymentActionModal('refund', ${tx.order_id}, ${tx.id})" class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg font-semibold text-xs transition" title="Quy trình hoàn tiền đặc biệt sau hoàn tất (chỉ Admin)">Hoàn Tiền (Admin)</button>`
                : `<button type="button" disabled class="px-2.5 py-1.5 bg-stone-100 text-stone-400 border border-stone-200 rounded-lg font-semibold text-xs cursor-not-allowed" title="Đơn đã Hoàn tất: chỉ Quản trị viên (Admin) mới có quyền hoàn tiền">Hoàn Tiền</button>`)
              : `<button type="button" onclick="openPaymentActionModal('refund', ${tx.order_id}, ${tx.id})" class="px-2.5 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 rounded-lg font-semibold text-xs transition">Hoàn Tiền</button>`
          ) : ''}
        </td>
      </tr>
    `;
  }).join('');
}

async function openPaymentDetailModal(paymentId) {
  const modal = document.getElementById('paymentDetailModal');
  const titleEl = document.getElementById('payDetailTitle');
  const bodyEl = document.getElementById('payDetailBody');
  if (!modal || !bodyEl) return;

  modal.classList.remove('hidden');
  bodyEl.innerHTML = '<div class="py-10 text-center text-stone-400">Đang tải chi tiết giao dịch, log webhook và hoàn tiền...</div>';

  try {
    const res = await fetch(`../api/admin/payments.php?id=${paymentId}`);
    const json = await res.json();
    if (!json.success || !json.data) {
      bodyEl.innerHTML = `<div class="py-8 text-center text-rose-600 font-semibold">${escapeHtml(json.message || 'Không tìm thấy giao dịch.')}</div>`;
      return;
    }

    const { payment: p, transactions = [], webhooks = [], refunds = [] } = json.data;
    const stInfo = PAYMENT_STATUS_MAP[p.status] || { text: p.status, cls: 'bg-stone-100 text-stone-700' };
    if (titleEl) titleEl.textContent = `Giao dịch ${p.payment_code} (#${p.order_code})`;

    const txRows = transactions.length > 0 ? transactions.map(t => `
      <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/80 space-y-1">
        <div class="flex items-center justify-between font-semibold">
          <span class="font-mono text-stone-800">${escapeHtml(t.transaction_type)} • ${escapeHtml(t.status)}</span>
          <span class="font-mono text-[10px] text-stone-400">${escapeHtml(t.created_at)}</span>
        </div>
        <div class="text-[11px] text-stone-600">Số tiền: <strong>${formatMoney(t.amount)}</strong>${t.provider_transaction_id ? ` • Mã cổng: <span class="font-mono">${escapeHtml(t.provider_transaction_id)}</span>` : ''}${t.response_message ? ` • ${escapeHtml(t.response_message)}` : ''}</div>
      </div>
    `).join('') : '<p class="text-stone-400 italic">Chưa có log lịch sử giao dịch.</p>';

    const whRows = webhooks.length > 0 ? webhooks.map(w => `
      <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/80 space-y-1">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="font-mono font-bold text-stone-800">${escapeHtml(w.provider)} • Event: ${escapeHtml(w.event_id || 'N/A')}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${w.processing_status === 'processed' ? 'bg-emerald-100 text-emerald-800' : (w.processing_status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')}">
            Chữ ký: ${w.signature_valid ? 'Hợp lệ' : 'Không hợp lệ'} • ${escapeHtml(w.processing_status)}
          </span>
        </div>
        ${w.error_message ? `<div class="text-[11px] text-rose-600">${escapeHtml(w.error_message)}</div>` : ''}
        <pre class="text-[10px] font-mono bg-white border border-stone-200 rounded-lg p-2 overflow-x-auto max-h-28 text-stone-600">${escapeHtml(typeof w.payload === 'object' ? JSON.stringify(w.payload, null, 2) : String(w.payload || ''))}</pre>
      </div>
    `).join('') : '<p class="text-stone-400 italic">Chưa có Webhook nào được ghi nhận cho giao dịch này.</p>';

    const rfRows = refunds.length > 0 ? refunds.map(r => `
      <div class="p-2.5 rounded-xl bg-purple-50/70 border border-purple-200 flex items-center justify-between">
        <div>
          <span class="font-mono font-bold text-purple-800">${escapeHtml(r.refund_reference)}</span>
          <span class="px-1.5 py-0.5 ml-1 rounded text-[10px] font-bold ${r.status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${escapeHtml(r.status)}</span>
          <span class="text-stone-700 ml-2">${escapeHtml(r.reason)}</span>
        </div>
        <div class="text-right font-mono font-bold text-purple-800">-${formatMoney(r.amount)}</div>
      </div>
    `).join('') : '<p class="text-stone-400 italic">Chưa có giao dịch hoàn tiền.</p>';

    bodyEl.innerHTML = `
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-stone-50 border border-stone-200">
        <div class="space-y-1">
          <div>Mã đơn: <strong class="font-mono text-rose-600">#${escapeHtml(p.order_code)}</strong> (${escapeHtml(p.order_status)})</div>
          <div>Khách hàng: <strong>${escapeHtml(p.sender_name)}</strong> (${escapeHtml(p.sender_phone)})</div>
          <div>Phương thức: <strong>${escapeHtml(p.payment_method)}</strong> / ${escapeHtml(p.provider)}</div>
          <div>Tham chiếu: <span class="font-mono font-semibold">${escapeHtml(p.transaction_reference)}</span></div>
        </div>
        <div class="space-y-1 sm:text-right">
          <div><span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold ${stInfo.cls}">${escapeHtml(stInfo.text)}</span></div>
          <div>Số tiền: <strong class="text-sm font-mono text-stone-900">${formatMoney(p.amount)}</strong></div>
          ${Number(p.refunded_amount || 0) > 0 ? `<div class="text-purple-700 font-semibold">Đã hoàn: ${formatMoney(p.refunded_amount)}</div>` : ''}
          <div>Mã GD cổng: <span class="font-mono font-semibold text-emerald-700">${escapeHtml(p.provider_transaction_id || 'Chưa có')}</span></div>
          <div>Thanh toán lúc: <span class="font-mono">${escapeHtml(p.paid_at || 'Chưa thanh toán')}</span></div>
        </div>
      </div>

      ${p.needs_reconciliation == 1 ? `
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold">
          ⚠ Cảnh báo đối soát: ${escapeHtml(p.reconciliation_note || 'Giao dịch cần kiểm tra và xác nhận thủ công.')}
        </div>
      ` : ''}

      <div class="space-y-2">
        <h4 class="font-bold text-stone-800 uppercase text-[11px] tracking-wider">Lịch Sử Trạng Thái Giao Dịch (payment_transactions)</h4>
        ${txRows}
      </div>

      <div class="space-y-2">
        <h4 class="font-bold text-stone-800 uppercase text-[11px] tracking-wider">Nhật Ký Webhook Nhận Được (đã che khóa bí mật)</h4>
        ${whRows}
      </div>

      <div class="space-y-2">
        <h4 class="font-bold text-stone-800 uppercase text-[11px] tracking-wider">Lịch Sử Hoàn Tiền (refunds)</h4>
        ${rfRows}
      </div>
    `;
  } catch (err) {
    bodyEl.innerHTML = '<div class="py-8 text-center text-rose-600">Lỗi kết nối khi tải chi tiết giao dịch.</div>';
  }
}

function closePaymentDetailModal() {
  document.getElementById('paymentDetailModal')?.classList.add('hidden');
}

function openPaymentActionModal(actionType, orderId, paymentId) {
  const tx = currentPaymentsItems.find(x => Number(x.id) === Number(paymentId)) || {};
  const modal = document.getElementById('paymentActionModal');
  if (!modal) return;

  document.getElementById('payActionType').value = actionType;
  document.getElementById('payActionOrderId').value = String(orderId || tx.order_id || '');
  document.getElementById('payActionPaymentId').value = String(paymentId || tx.id || '');
  document.getElementById('payActionBankRef').value = tx.provider_transaction_id || '';
  document.getElementById('payActionNote').value = '';

  const bankGroup = document.getElementById('payActionBankRefGroup');
  const amtGroup = document.getElementById('payActionAmountGroup');
  const bankInput = document.getElementById('payActionBankRef');
  const amtInput = document.getElementById('payActionAmount');
  const postCompleteGroup = document.getElementById('payActionPostCompleteGroup');
  const postCompleteCheckbox = document.getElementById('payActionPostCompleteConfirm');
  const titleEl = document.getElementById('payActionTitle');
  const subEl = document.getElementById('payActionSubtitle');

  bankGroup.classList.add('hidden');
  amtGroup.classList.add('hidden');
  if (postCompleteGroup) postCompleteGroup.classList.add('hidden');
  if (postCompleteCheckbox) postCompleteCheckbox.checked = false;
  bankInput.required = false;
  amtInput.required = false;
  modal.dataset.orderStatus = tx.order_status || '';

  if (actionType === 'confirm_cod') {
    titleEl.textContent = 'Xác Nhận Thu Tiền COD';
    subEl.textContent = `Đơn #${tx.order_code || orderId} • Số tiền: ${formatMoney(tx.amount || 0)}`;
    document.getElementById('payActionNote').value = 'Shipper đã thu đủ tiền mặt COD từ khách hàng';
  } else if (actionType === 'manual_reconcile') {
    titleEl.textContent = 'Đối Soát & Xác Nhận Thủ Công';
    subEl.textContent = `Đơn #${tx.order_code || orderId} • Khớp theo sao kê ngân hàng / cổng`;
    bankGroup.classList.remove('hidden');
    bankInput.required = true;
    document.getElementById('payActionNote').value = 'Đã kiểm tra sao kê ngân hàng khớp đúng số tiền';
  } else if (actionType === 'refund') {
    const maxRefund = Math.max(0, Number(tx.amount || 0) - Number(tx.refunded_amount || 0));
    const isCompleted = tx.order_status === 'completed';
    titleEl.textContent = isCompleted
      ? 'Hoàn Tiền Sau Hoàn Tất (Quy Trình Đặc Biệt - Admin)'
      : 'Hoàn Tiền Giao Dịch (Toàn Phần / Một Phần)';
    subEl.textContent = `Đơn #${tx.order_code || orderId} • Có thể hoàn tối đa: ${formatMoney(maxRefund)}`;
    amtGroup.classList.remove('hidden');
    amtInput.required = true;
    amtInput.max = String(maxRefund);
    amtInput.value = String(maxRefund);
    document.getElementById('payActionMaxRefundHint').textContent = `Tối đa còn lại: ${formatMoney(maxRefund)} (nhập nhỏ hơn để hoàn một phần).`;
    if (isCompleted && postCompleteGroup) {
      postCompleteGroup.classList.remove('hidden');
      document.getElementById('payActionNote').value = '';
    } else {
      document.getElementById('payActionNote').value = 'Hoàn tiền theo yêu cầu khách hàng / hủy đơn';
    }
  }

  modal.classList.remove('hidden');
}

function closePaymentActionModal() {
  document.getElementById('paymentActionModal')?.classList.add('hidden');
}

async function submitPaymentActionModal(e) {
  e.preventDefault();
  const actionType = document.getElementById('payActionType').value;
  const orderId = Number(document.getElementById('payActionOrderId').value || 0);
  const paymentId = Number(document.getElementById('payActionPaymentId').value || 0);
  const bankRef = document.getElementById('payActionBankRef').value.trim();
  const amount = document.getElementById('payActionAmount').value;
  const note = document.getElementById('payActionNote').value.trim();
  const btn = document.getElementById('payActionSubmitBtn');

  const payload = { action: actionType, orderId, paymentId, note };
  if (actionType === 'manual_reconcile') {
    if (!bankRef) {
      showAdminToast('Vui lòng nhập mã giao dịch / sao kê ngân hàng.', 'warning');
      return;
    }
    payload.bankRef = bankRef;
  }
  if (actionType === 'refund') {
    const modal = document.getElementById('paymentActionModal');
    const isCompleted = modal && modal.dataset.orderStatus === 'completed';
    if (isCompleted) {
      const postCb = document.getElementById('payActionPostCompleteConfirm');
      if (!postCb || !postCb.checked) {
        showAdminToast('Vui lòng tick xác nhận quy trình hoàn tiền sau hoàn tất (Admin).', 'warning');
        return;
      }
      if (note.length < 10) {
        showAdminToast('Hoàn tiền đơn đã Hoàn tất yêu cầu lý do chi tiết tối thiểu 10 ký tự.', 'warning');
        return;
      }
      payload.confirm_post_completion_refund = 1;
    } else if (note.length < 5) {
      showAdminToast('Vui lòng nhập lý do hoàn tiền rõ ràng (tối thiểu 5 ký tự).', 'warning');
      return;
    }
    payload.amount = Number(amount || 0);
    payload.reason = note;
  }

  btn.disabled = true;
  btn.textContent = 'Đang xử lý...';
  try {
    const res = await fetch('../api/admin/payments.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      closePaymentActionModal();
      showAdminToast(json.message || 'Thao tác thành công!', 'success');
      loadPaymentsList(currentPaymentsPage);
    } else {
      showAdminToast(json.message || 'Thao tác thất bại.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ thanh toán.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Xác Nhận';
  }
}

async function queryProviderStatus(paymentId) {
  try {
    const res = await fetch('../api/admin/payments.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'query_provider', paymentId })
    });
    const json = await res.json();
    showAdminToast(json.message || 'Đã truy vấn cổng thanh toán.', json.success ? 'success' : 'warning');
    loadPaymentsList(currentPaymentsPage);
  } catch (err) {
    showAdminToast('Lỗi khi truy vấn cổng thanh toán.', 'error');
  }
}

// ==========================================================================
// 4. PHÂN HỆ GIAO HÀNG & KIỂM ĐỊNH CHẤT LƯỢNG (QC)
// ==========================================================================
function switchDeliveryStage(stage) {
  deliveryStage = stage;
  ['btnStageAll', 'btnStageFlorist', 'btnStageQC', 'btnStageShipping'].forEach(id => {
    const btn = document.getElementById(id);
    if (btn) btn.className = 'px-3 py-1.5 rounded-xl font-semibold bg-stone-100 text-stone-600 hover:bg-stone-200';
  });

  const activeMap = {
    'all': 'btnStageAll',
    'florist': 'btnStageFlorist',
    'qc': 'btnStageQC',
    'shipping': 'btnStageShipping'
  };
  const activeBtn = document.getElementById(activeMap[stage]);
  if (activeBtn) activeBtn.className = 'px-3 py-1.5 rounded-xl font-bold bg-stone-900 text-white';

  loadDeliveryData();
}

async function loadDeliveryData() {
  const tbody = document.getElementById('deliveryTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang tải lịch trình điều phối hoa...</td></tr>`;

  try {
    const res = await fetch(`../api/admin/delivery.php?stage=${deliveryStage}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentDeliveryOrders = json.data.orders || [];
      availableStaffList = json.data.staff || [];
      renderDeliveryTable(currentDeliveryOrders);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối điều phối.</td></tr>`;
  }
}

function renderDeliveryTable(orders) {
  const tbody = document.getElementById('deliveryTableBody');
  if (!tbody) return;

  if (orders.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không có đơn hàng nào trong phân đoạn này.</td></tr>`;
    return;
  }

  tbody.innerHTML = orders.map(o => {
    const hasQC = o.flower_freshness === 1 || o.flower_freshness === '1';

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4 font-mono font-bold text-rose-600">
          #${escapeHtml(o.order_code)}
          <span class="block text-[10px] text-stone-400 font-normal uppercase">${escapeHtml(o.order_status)}</span>
        </td>
        <td class="py-3 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(o.receiver_name)} (${escapeHtml(o.receiver_phone)})</div>
          <div class="text-[11px] text-stone-500 truncate max-w-xs" title="${escapeHtml(o.receiver_address)}">${escapeHtml(o.receiver_address)}</div>
        </td>
        <td class="py-3 px-4 font-mono text-[11px]">
          <span class="font-bold text-stone-800">${escapeHtml(o.delivery_date)}</span>
          <span class="block text-rose-600 font-semibold">${escapeHtml(o.delivery_time_slot)}</span>
        </td>
        <td class="py-3 px-4">
          <span class="font-medium text-stone-800">${escapeHtml(o.florist_name || 'Chưa phân công')}</span>
          <button onclick="promptAssignStaff(${o.id}, 'florist')" class="text-[10px] text-rose-600 block hover:underline">Đổi Florist</button>
        </td>
        <td class="py-3 px-4">
          <span class="font-medium text-stone-800">${escapeHtml(o.shipper_name || 'Chưa bàn giao')}</span>
          <button onclick="promptAssignStaff(${o.id}, 'shipper')" class="text-[10px] text-rose-600 block hover:underline">Gán Shipper</button>
        </td>
        <td class="py-3 px-4">
          ${hasQC ? `
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center space-x-1 w-max">
              <i class="ph ph-check-circle"></i>
              <span>Đạt chuẩn 5/5 QC</span>
            </span>
          ` : `
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 w-max block">
              Chờ cắm & kiểm tra
            </span>
          `}
        </td>
        <td class="py-3 px-4 text-center">
          ${o.photo_proof ? `
            <img src="${escapeHtml(o.photo_proof)}" onclick="openAdminLightbox('${escapeHtml(o.photo_proof)}')" class="w-10 h-10 rounded-lg object-cover border border-stone-300 mx-auto cursor-pointer hover:opacity-80 shadow-sm" />
          ` : `<span class="text-stone-300 text-[11px]">Chưa có</span>`}
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openQCModal(${o.id})" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-bold text-xs shadow-sm transition">
            Kiểm Định QC
          </button>
          ${o.order_status === 'photo_ready' ? `
            <button onclick="handleStartDelivery(${o.id})" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-bold text-xs shadow-sm transition">
              Xuất Giao
            </button>
          ` : ''}
          ${o.order_status === 'delivering' ? `
            <button onclick="handleCompleteDelivery(${o.id})" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs shadow-sm transition">
              Hoàn Tất Giao
            </button>
          ` : ''}
        </td>
      </tr>
    `;
  }).join('');
}

function openQCModal(orderId) {
  const o = currentDeliveryOrders.find(x => x.id == orderId);
  if (!o) return;

  document.getElementById('qcOrderId').value = o.id;
  document.getElementById('qcOrderCodeDisplay').textContent = `Đơn: #${o.order_code} • Khách: ${o.receiver_name} (${o.delivery_time_slot})`;
  document.getElementById('qc_photo_url').value = o.photo_proof || '';
  document.getElementById('qc_notes').value = o.qc_notes || 'Hoa nở chuẩn đẹp 80%, cành lá tươi xanh.';

  document.getElementById('qcModal').classList.remove('hidden');
}

function closeQCModal() {
  document.getElementById('qcModal').classList.add('hidden');
}

async function handleQCSubmit(e) {
  e.preventDefault();
  const orderId = document.getElementById('qcOrderId').value;
  const photo_proof_url = document.getElementById('qc_photo_url').value.trim();
  const notes = document.getElementById('qc_notes').value.trim();
  const flower_freshness = document.getElementById('qc_fresh').checked;
  const color_accuracy = document.getElementById('qc_color').checked;
  const stem_count_matched = document.getElementById('qc_stems').checked;
  const wrapping_standard = document.getElementById('qc_wrap').checked;
  const card_message_verified = document.getElementById('qc_card').checked;

  try {
    const res = await fetch('../api/admin/delivery.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'submit_qc',
        orderId,
        photo_proof_url,
        notes,
        flower_freshness,
        color_accuracy,
        stem_count_matched,
        wrapping_standard,
        card_message_verified
      })
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
      closeQCModal();
      loadDeliveryData();
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối kiểm định QC.');
  }
}

async function handleStartDelivery(orderId) {
  if (!confirm('Xác nhận bàn giao hoa cho Shipper bắt đầu giao đến khách hàng?')) return;
  try {
    const res = await fetch('../api/admin/delivery.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'start_delivery', orderId })
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
      loadDeliveryData();
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối.');
  }
}

async function handleCompleteDelivery(orderId) {
  if (!confirm('Xác nhận Shipper đã giao hoa thành công đến tay người nhận?')) return;
  try {
    const res = await fetch('../api/admin/delivery.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'complete_delivery', orderId })
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
      loadDeliveryData();
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối.');
  }
}

function promptAssignStaff(orderId, type) {
  const staffRole = type === 'florist' ? 'florist' : 'shipper';
  const roleTitle = type === 'florist' ? 'Nghệ nhân Florist' : 'Nhân viên Shipper';
  const options = availableStaffList
    .filter(s => s.role_name === staffRole || s.role_name === 'staff')
    .map(s => `${s.id}: ${s.full_name} (${s.phone})`)
    .join('\n');

  const chosen = prompt(`Nhập ID ${roleTitle} phụ trách đơn này:\nDanh sách sẵn sàng:\n${options}`);
  if (!chosen) return;

  const staffId = parseInt(chosen.trim(), 10);
  if (isNaN(staffId)) { alert('ID không hợp lệ'); return; }

  const payload = { action: 'assign_staff', orderId };
  if (type === 'florist') payload.floristId = staffId;
  else payload.shipperId = staffId;

  fetch('../api/admin/delivery.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  }).then(r => r.json()).then(j => {
    if (j.success) {
      alert('Đã phân công thành công!');
      loadDeliveryData();
    } else {
      alert('Lỗi: ' + j.message);
    }
  });
}

// ==========================================================================
// 6. PHÂN HỆ DANH MỤC (CRUD đầy đủ, Xem chi tiết, Ẩn/Hiện, Xóa an toàn)
// ==========================================================================
let currentCategoriesPage = 1;
let allCategoriesCache = [];

async function loadAdminCategories(page = 1) {
  currentCategoriesPage = page;
  const search = document.getElementById('catSearchInput')?.value.trim() || '';
  const status = document.getElementById('catStatusFilter')?.value || 'all';
  const sort = document.getElementById('catSortFilter')?.value || 'order_asc';
  const tbody = document.getElementById('categoriesTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang tải danh mục sản phẩm...</td></tr>`;

  try {
    const q = new URLSearchParams({ search, status, sort, page, limit: 15 });
    const [res, allRes] = await Promise.all([
      fetch(`../api/admin/categories.php?${q.toString()}`),
      fetch('../api/admin/categories.php?all=1')
    ]);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    const allJson = await allRes.json().catch(() => ({ success: false }));
    if (allJson.success) {
      allCategoriesCache = allJson.data || [];
    }

    if (json.success) {
      currentCategories = json.data || [];
      if (json.stats) {
        const stTot = document.getElementById('catStatTotal');
        const stAct = document.getElementById('catStatActive');
        const stHid = document.getElementById('catStatHidden');
        if (stTot) stTot.textContent = json.stats.total ?? currentCategories.length;
        if (stAct) stAct.textContent = json.stats.active ?? 0;
        if (stHid) stHid.textContent = json.stats.hidden ?? 0;
      }
      renderCategoriesTable(currentCategories);
      renderCategoriesPagination(json.pagination);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối danh mục.</td></tr>`;
  }
}

function renderCategoriesTable(categories) {
  const tbody = document.getElementById('categoriesTableBody');
  if (!tbody) return;

  if (categories.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không tìm thấy danh mục nào phù hợp.</td></tr>`;
    return;
  }

  tbody.innerHTML = categories.map(c => {
    const isVisible = c.status === 'active' && Number(c.is_active) === 1;
    const imgHtml = c.image
      ? `<img src="${escapeHtml(c.image)}" alt="${escapeHtml(c.name)}" onclick="openAdminLightbox('${escapeHtml(c.image)}')" class="w-11 h-11 rounded-xl object-cover border border-stone-200 cursor-pointer shadow-xs" />`
      : `<div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg border border-rose-100"><i class="ph ${escapeHtml(c.icon || 'ph-flower-lotus')}"></i></div>`;

    return `
      <tr class="hover:bg-stone-50 transition ${!isVisible ? 'opacity-75 bg-stone-50/40' : ''}">
        <td class="py-3 px-4">${imgHtml}</td>
        <td class="py-3 px-4 max-w-xs">
          <div class="flex items-center flex-wrap gap-1.5">
            <button onclick="openCategoryDetailModal(${c.id})" class="font-bold text-stone-900 hover:text-rose-600 transition text-left">${escapeHtml(c.name)}</button>
            ${c.badge ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">${escapeHtml(c.badge)}</span>` : ''}
          </div>
          <div class="text-[11px] text-stone-400 font-mono truncate">${escapeHtml(c.slug)}</div>
          ${c.parent_name ? `<div class="text-[10px] text-purple-600 font-medium mt-0.5"><i class="ph ph-git-branch mr-0.5"></i>Thuộc: ${escapeHtml(c.parent_name)}</div>` : ''}
        </td>
        <td class="py-3 px-4 font-mono font-semibold text-stone-700">${escapeHtml(c.code || ('DM' + String(c.id).padStart(3, '0')))}</td>
        <td class="py-3 px-4">
          <button onclick="openCategoryDetailModal(${c.id})" class="font-bold font-mono text-stone-900 hover:text-rose-600 underline decoration-dotted">
            ${c.product_count || 0} sản phẩm
          </button>
          <span class="block text-[10px] text-stone-400">${c.active_product_count ?? c.product_count ?? 0} đang bán</span>
        </td>
        <td class="py-3 px-4 text-center font-mono text-stone-600 font-semibold">${c.display_order}</td>
        <td class="py-3 px-4">
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${isVisible ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600'}">
            ${isVisible ? 'Hiển thị' : 'Đang ẩn'}
          </span>
        </td>
        <td class="py-3 px-4 text-[11px] font-mono text-stone-500 whitespace-nowrap">${escapeHtml(formatDateVN(c.created_at))}</td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openCategoryDetailModal(${c.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Xem chi tiết">
            <i class="ph ph-eye text-sm"></i>
          </button>
          <button onclick="openCategoryModal(${c.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Chỉnh sửa">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button onclick="handleToggleCategoryVisibility(${c.id}, '${isVisible ? 'active' : 'hidden'}')" class="p-1.5 ${isVisible ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700'} rounded-lg transition" title="${isVisible ? 'Ẩn danh mục khỏi Client' : 'Hiện lại danh mục'}">
            <i class="ph ${isVisible ? 'ph-eye-slash' : 'ph-eye'} text-sm"></i>
          </button>
          <button onclick="openCategoryDeleteModal(${c.id})" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa danh mục">
            <i class="ph ph-trash text-sm"></i>
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

function renderCategoriesPagination(pagination) {
  const wrap = document.getElementById('categoriesPagination');
  if (!wrap || !pagination) return;
  const { total, page, total_pages } = pagination;
  wrap.innerHTML = `
    <span>Hiển thị trang <strong>${page}</strong> / ${total_pages} (Tổng <strong>${total}</strong> danh mục)</span>
    <div class="flex items-center gap-1.5">
      <button ${page <= 1 ? 'disabled' : ''} onclick="loadAdminCategories(${page - 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Trước</button>
      <button ${page >= total_pages ? 'disabled' : ''} onclick="loadAdminCategories(${page + 1})" class="px-3 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-100 disabled:opacity-40">Sau</button>
    </div>
  `;
}

function populateCategoryParentSelect(excludeId = null, selectedParentId = null) {
  const sel = document.getElementById('catParentId');
  if (!sel) return;
  const list = (allCategoriesCache.length ? allCategoriesCache : currentCategories).filter(c => c.id != excludeId);
  sel.innerHTML = `<option value="">-- Danh mục gốc (Không có cha) --</option>` +
    list.map(c => `<option value="${c.id}" ${selectedParentId == c.id ? 'selected' : ''}>${escapeHtml(c.name)} (${escapeHtml(c.code || '')})</option>`).join('');
}

function onCategoryNameInput() {
  const slugInput = document.getElementById('catSlug');
  const nameVal = document.getElementById('catName')?.value || '';
  if (slugInput && slugInput.dataset.manual !== '1') {
    slugInput.value = slugifyVietnamese(nameVal);
  }
}

function previewCategoryImage(url) {
  const img = document.getElementById('catImagePreview');
  if (!img) return;
  if (url && url.trim()) {
    img.src = url.trim();
    img.classList.remove('hidden');
  } else {
    img.src = '';
    img.classList.add('hidden');
  }
}

function openCategoryModal(catId = null) {
  const modal = document.getElementById('categoryModal');
  const title = document.getElementById('catModalTitle');
  const slugEl = document.getElementById('catSlug');
  showFormAlert('catFormAlert', '');

  if (catId) {
    const c = (allCategoriesCache.find(x => x.id == catId) || currentCategories.find(x => x.id == catId));
    if (!c) return;
    title.textContent = `Chỉnh Sửa Danh Mục: ${c.name}`;
    document.getElementById('catEditId').value = c.id;
    document.getElementById('catName').value = c.name || '';
    document.getElementById('catCode').value = c.code || '';
    slugEl.value = c.slug || '';
    slugEl.dataset.manual = '1';
    populateCategoryParentSelect(c.id, c.parent_id);
    document.getElementById('catDisplayOrder').value = c.display_order ?? 0;
    document.getElementById('catStatus').value = (c.status === 'hidden' || Number(c.is_active) === 0) ? 'hidden' : 'active';
    document.getElementById('catIcon').value = c.icon || 'ph-flower-lotus';
    document.getElementById('catBadge').value = c.badge || '';
    document.getElementById('catImage').value = c.image || '';
    document.getElementById('catDescription').value = c.description || '';
    previewCategoryImage(c.image || '');
  } else {
    title.textContent = 'Thêm Danh Mục Mới';
    document.getElementById('catEditId').value = '';
    document.getElementById('catName').value = '';
    document.getElementById('catCode').value = '';
    slugEl.value = '';
    slugEl.dataset.manual = '0';
    populateCategoryParentSelect(null, null);
    document.getElementById('catDisplayOrder').value = '0';
    document.getElementById('catStatus').value = 'active';
    document.getElementById('catIcon').value = 'ph-flower-lotus';
    document.getElementById('catBadge').value = '';
    document.getElementById('catImage').value = '';
    document.getElementById('catDescription').value = '';
    previewCategoryImage('');
  }

  modal.classList.remove('hidden');
}

function closeCategoryModal() {
  document.getElementById('categoryModal').classList.add('hidden');
}

async function handleCategorySubmit(e) {
  e.preventDefault();
  const id = document.getElementById('catEditId').value;
  const isEdit = id !== '';
  const name = document.getElementById('catName').value.trim();
  const slug = document.getElementById('catSlug').value.trim();

  if (!name) {
    showFormAlert('catFormAlert', 'Vui lòng nhập Tên danh mục.');
    return;
  }
  if (!slug) {
    showFormAlert('catFormAlert', 'Slug đường dẫn SEO không được để trống.');
    return;
  }

  const payload = {
    name,
    code: document.getElementById('catCode').value.trim(),
    slug,
    parent_id: document.getElementById('catParentId').value ? parseInt(document.getElementById('catParentId').value, 10) : null,
    display_order: parseInt(document.getElementById('catDisplayOrder').value || '0', 10),
    status: document.getElementById('catStatus').value,
    icon: document.getElementById('catIcon').value.trim() || 'ph-flower-lotus',
    badge: document.getElementById('catBadge').value.trim(),
    image: document.getElementById('catImage').value.trim(),
    description: document.getElementById('catDescription').value.trim(),
  };

  const btn = document.getElementById('catSaveBtn');
  btn.disabled = true;
  btn.textContent = 'Đang lưu...';
  showFormAlert('catFormAlert', '');

  try {
    const url = isEdit ? `../api/admin/categories.php?id=${id}` : '../api/admin/categories.php';
    const method = isEdit ? 'PUT' : 'POST';
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Lưu danh mục thành công!', 'success');
      closeCategoryModal();
      loadAdminCategories(currentCategoriesPage);
      loadCategoryDropdown();
    } else {
      showFormAlert('catFormAlert', json.message || 'Không thể lưu danh mục.');
    }
  } catch (err) {
    showFormAlert('catFormAlert', 'Lỗi kết nối máy chủ khi lưu danh mục.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Lưu Danh Mục';
  }
}

async function openCategoryDetailModal(catId) {
  const modal = document.getElementById('categoryDetailModal');
  const body = document.getElementById('categoryDetailBody');
  const sub = document.getElementById('catDetailSubtitle');
  sub.textContent = 'Đang tải...';
  body.innerHTML = `<div class="py-10 text-center text-stone-400">Đang tải thông tin chi tiết danh mục...</div>`;
  modal.classList.remove('hidden');

  try {
    const res = await fetch(`../api/admin/categories.php?id=${catId}`);
    const json = await res.json();
    if (!json.success || !json.data) {
      body.innerHTML = `<div class="py-6 text-center text-rose-600">${escapeHtml(json.message || 'Không tìm thấy danh mục.')}</div>`;
      return;
    }

    const c = json.data;
    const isVisible = c.status === 'active' && Number(c.is_active) === 1;
    sub.textContent = `Mã: ${c.code || '--'} • Slug: ${c.slug}`;

    const prodsHtml = (c.products && c.products.length > 0)
      ? `<table class="w-full text-left text-xs">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
            <tr>
              <th class="py-2 px-3">Sản Phẩm</th>
              <th class="py-2 px-3">SKU</th>
              <th class="py-2 px-3">Giá Bán</th>
              <th class="py-2 px-3 text-center">Tồn Kho</th>
              <th class="py-2 px-3">Trạng Thái</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            ${c.products.map(p => `
              <tr>
                <td class="py-2 px-3 flex items-center gap-2">
                  <img src="${escapeHtml(p.thumbnail)}" class="w-8 h-8 rounded-lg object-cover border border-stone-200" />
                  <span class="font-semibold text-stone-800">${escapeHtml(p.name)}</span>
                </td>
                <td class="py-2 px-3 font-mono text-stone-600">${escapeHtml(p.sku)}</td>
                <td class="py-2 px-3 font-mono font-bold text-rose-600">${formatMoney(p.price)}</td>
                <td class="py-2 px-3 text-center font-mono">${p.stock_quantity}</td>
                <td class="py-2 px-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${Number(p.is_active) === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500'}">
                    ${Number(p.is_active) === 1 ? 'Đang bán' : 'Tạm ẩn'}
                  </span>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>`
      : `<div class="py-6 text-center text-stone-400 italic">Danh mục này chưa có sản phẩm nào.</div>`;

    body.innerHTML = `
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-stone-50 border border-stone-200">
        <div class="sm:col-span-1">
          ${c.image
            ? `<img src="${escapeHtml(c.image)}" alt="${escapeHtml(c.name)}" class="w-full h-32 rounded-2xl object-cover border border-stone-200" />`
            : `<div class="w-full h-32 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-3xl border border-rose-100"><i class="ph ${escapeHtml(c.icon || 'ph-flower-lotus')}"></i></div>`
          }
        </div>
        <div class="sm:col-span-3 space-y-2">
          <div class="flex items-center justify-between flex-wrap gap-2">
            <h4 class="text-base font-bold text-stone-900 font-serif-title">${escapeHtml(c.name)}</h4>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold ${isVisible ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-600'}">
              ${isVisible ? 'Hiển thị trên web' : 'Đang ẩn'}
            </span>
          </div>
          <p class="text-stone-600 leading-relaxed">${escapeHtml(c.description || 'Chưa có mô tả cho danh mục này.')}</p>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-1 text-[11px] text-stone-500">
            <div>Mã danh mục: <strong class="font-mono text-stone-800">${escapeHtml(c.code || '--')}</strong></div>
            <div>Slug: <strong class="font-mono text-stone-800">${escapeHtml(c.slug)}</strong></div>
            <div>Danh mục cha: <strong class="text-stone-800">${escapeHtml(c.parent_name || 'Danh mục gốc')}</strong></div>
            <div>Thứ tự hiển thị: <strong class="font-mono text-stone-800">${c.display_order}</strong></div>
            <div>Ngày tạo: <strong class="font-mono text-stone-800">${escapeHtml(formatDateVN(c.created_at))}</strong></div>
            <div>Cập nhật: <strong class="font-mono text-stone-800">${escapeHtml(formatDateVN(c.updated_at))}</strong></div>
          </div>
        </div>
      </div>

      ${c.children && c.children.length > 0 ? `
        <div class="p-3 rounded-2xl bg-purple-50/70 border border-purple-100">
          <span class="font-bold text-purple-900 block mb-1.5">Danh Mục Con (${c.children.length}):</span>
          <div class="flex flex-wrap gap-1.5">
            ${c.children.map(ch => `<span class="px-2.5 py-1 bg-white border border-purple-200 rounded-lg text-[11px] font-semibold text-purple-800">${escapeHtml(ch.name)}</span>`).join('')}
          </div>
        </div>
      ` : ''}

      <div class="border border-stone-200 rounded-2xl overflow-hidden">
        <div class="px-4 py-3 bg-stone-50 border-b border-stone-200 flex items-center justify-between">
          <span class="font-bold text-stone-800">Danh Sách Sản Phẩm Thuộc Danh Mục (${c.product_count} sản phẩm)</span>
        </div>
        <div class="max-h-72 overflow-y-auto">${prodsHtml}</div>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2">
        <button onclick="closeCategoryDetailModal(); openCategoryModal(${c.id});" class="px-4 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-bold transition">Chỉnh Sửa Danh Mục</button>
      </div>
    `;
  } catch (err) {
    body.innerHTML = `<div class="py-6 text-center text-rose-600">Lỗi tải chi tiết danh mục.</div>`;
  }
}

function closeCategoryDetailModal() {
  document.getElementById('categoryDetailModal').classList.add('hidden');
}

async function handleToggleCategoryVisibility(id, currentStatus) {
  const newStatus = currentStatus === 'active' ? 'hidden' : 'active';
  const msg = newStatus === 'hidden'
    ? 'Ẩn danh mục này khỏi trang khách hàng? (Các sản phẩm liên kết vẫn giữ nguyên)'
    : 'Bật hiển thị lại danh mục này trên website?';
  if (!confirm(msg)) return;

  try {
    const res = await fetch(`../api/admin/categories.php?id=${id}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: newStatus })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message, 'success');
      loadAdminCategories(currentCategoriesPage);
      loadCategoryDropdown();
    } else {
      showAdminToast(json.message || 'Không thể đổi trạng thái danh mục.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

function openCategoryDeleteModal(catId) {
  const c = currentCategories.find(x => x.id == catId) || allCategoriesCache.find(x => x.id == catId);
  if (!c) return;
  const modal = document.getElementById('categoryDeleteModal');
  const title = document.getElementById('catDeleteTitle');
  const body = document.getElementById('catDeleteBody');

  title.textContent = `${c.name} (${c.code || '#' + c.id})`;
  const count = Number(c.product_count) || 0;
  const others = (allCategoriesCache.length ? allCategoriesCache : currentCategories).filter(x => x.id != c.id);

  if (count > 0) {
    body.innerHTML = `
      <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 space-y-1.5">
        <div class="font-bold flex items-center gap-1.5"><i class="ph ph-warning-circle text-base text-amber-600"></i> Không thể xóa trực tiếp</div>
        <p>Danh mục <strong>"${escapeHtml(c.name)}"</strong> hiện đang có <strong>${count} sản phẩm</strong> liên kết. Hệ thống không cho phép xóa dây chuyền để bảo toàn dữ liệu sản phẩm và đơn hàng.</p>
      </div>

      ${others.length > 0 ? `
        <div class="space-y-2">
          <label class="block font-semibold text-stone-700">Chuyển ${count} sản phẩm sang danh mục khác trước khi xóa:</label>
          <select id="catDeleteReassignTarget" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-medium focus:outline-none">
            ${others.map(o => `<option value="${o.id}">${escapeHtml(o.name)} (${escapeHtml(o.code || '')})</option>`).join('')}
          </select>
        </div>
      ` : ''}

      <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-stone-100">
        <button type="button" onclick="closeCategoryDeleteModal()" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium">Hủy</button>
        <button type="button" onclick="closeCategoryDeleteModal(); handleToggleCategoryVisibility(${c.id}, 'active');" class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold">Ẩn Thay Vì Xóa</button>
        ${others.length > 0 ? `<button type="button" onclick="confirmCategoryDelete(${c.id}, true)" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">Chuyển SP & Xóa</button>` : ''}
      </div>
    `;
  } else {
    body.innerHTML = `
      <p class="text-stone-600 leading-relaxed">
        Danh mục <strong>"${escapeHtml(c.name)}"</strong> hiện không có sản phẩm liên kết. Bạn có chắc chắn muốn xóa vĩnh viễn danh mục này?
      </p>
      <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
        <button type="button" onclick="closeCategoryDeleteModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium">Hủy</button>
        <button type="button" onclick="confirmCategoryDelete(${c.id}, false)" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">Xác Nhận Xóa</button>
      </div>
    `;
  }

  modal.classList.remove('hidden');
}

function closeCategoryDeleteModal() {
  document.getElementById('categoryDeleteModal').classList.add('hidden');
}

async function confirmCategoryDelete(catId, withReassign) {
  let url = `../api/admin/categories.php?id=${catId}`;
  if (withReassign) {
    const targetId = document.getElementById('catDeleteReassignTarget')?.value;
    if (!targetId) {
      showAdminToast('Vui lòng chọn danh mục đích.', 'warning');
      return;
    }
    url += `&reassign_to_id=${encodeURIComponent(targetId)}`;
  }

  try {
    const res = await fetch(url, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message, 'success');
      closeCategoryDeleteModal();
      loadAdminCategories(currentCategoriesPage);
      loadCategoryDropdown();
    } else {
      showAdminToast(json.message || 'Không thể xóa danh mục.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối khi xóa danh mục.', 'error');
  }
}

// ==========================================================================
// 7. PHÂN HỆ TỒN KHO & NGUYÊN VẬT LIỆU
// ==========================================================================
function switchInventorySubTab(tab) {
  const btnMat = document.getElementById('btnInvMaterials');
  const btnProd = document.getElementById('btnInvProducts');
  const wrapMat = document.getElementById('materialsWrap');
  const wrapProd = document.getElementById('productInventoryWrap');

  if (tab === 'materials') {
    btnMat.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm flex items-center space-x-1.5';
    btnProd.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5';
    wrapMat.classList.remove('hidden');
    wrapProd.classList.add('hidden');
    loadMaterialsList();
  } else {
    btnProd.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm flex items-center space-x-1.5';
    btnMat.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5';
    wrapMat.classList.add('hidden');
    wrapProd.classList.remove('hidden');
    loadProductInventory();
  }
}

async function loadMaterialsList() {
  const cat = document.getElementById('matCategoryFilter')?.value || 'all';
  const tbody = document.getElementById('materialsTableBody');

  if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-10 text-stone-400">Đang kiểm kê nguyên phụ liệu...</td></tr>`;

  try {
    const q = new URLSearchParams({ category: cat });
    const res = await fetch(`../api/admin/materials.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentMaterials = json.data || [];
      const s = json.summary || {};
      document.getElementById('matTotalItems').textContent = `${s.total_items || 0} mặt hàng`;
      document.getElementById('matLowStockCount').textContent = `${s.low_stock_count || 0} cảnh báo`;
      document.getElementById('matTotalValuation').textContent = formatMoney(s.total_valuation);

      renderMaterialsTable(currentMaterials);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="9" class="text-center py-8 text-rose-500">Lỗi kết nối nguyên vật liệu.</td></tr>`;
  }
}

function renderMaterialsTable(materials) {
  const tbody = document.getElementById('materialsTableBody');
  if (!tbody) return;

  if (materials.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-12 text-stone-400">Chưa có nguyên vật liệu nào trong nhóm này.</td></tr>`;
    return;
  }

  tbody.innerHTML = materials.map(m => {
    const isLow = m.status === 'low_stock' || m.status === 'out_of_stock';
    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4 font-mono font-bold text-stone-700">${escapeHtml(m.sku)}</td>
        <td class="py-3 px-4 font-semibold text-stone-900">${escapeHtml(m.name)}</td>
        <td class="py-3 px-4 text-stone-600">${escapeHtml(m.category)}</td>
        <td class="py-3 px-4 font-medium text-stone-800">${escapeHtml(m.unit)}</td>
        <td class="py-3 px-4 font-mono font-bold ${isLow ? 'text-rose-600' : 'text-stone-900'}">
          ${m.stock_quantity}
          <span class="block text-[10px] text-stone-400 font-normal">Cảnh báo khi &le; ${m.min_stock_alert}</span>
        </td>
        <td class="py-3 px-4 font-mono text-stone-800">${formatMoney(m.cost_per_unit)}</td>
        <td class="py-3 px-4 text-stone-500">${escapeHtml(m.supplier || 'Nội địa')}</td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${m.status === 'in_stock' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
            ${m.status === 'in_stock' ? 'Đủ hàng' : (m.status === 'low_stock' ? 'Sắp hết' : 'Hết hàng')}
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button type="button" onclick="openMaterialAdjustModal(${m.id})" class="px-2.5 py-1.5 bg-stone-900 hover:bg-black text-white rounded-lg text-xs font-semibold shadow-sm transition" title="Nhập/Xuất kho">
            Điều Chỉnh
          </button>
          <button type="button" onclick="openMaterialModal(${m.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa vật tư">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button type="button" onclick="deleteMaterial(${m.id}, '${escapeHtml(m.name)}')" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa vật tư">
            <i class="ph ph-trash text-sm"></i>
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

function openMaterialModal(matId = null) {
  const existing = matId ? (currentMaterials || []).find(x => Number(x.id) === Number(matId)) : null;
  if (existing) {
    document.getElementById('matModalTitle').textContent = 'Chỉnh Sửa Nguyên Vật Liệu';
    document.getElementById('matEditId').value = existing.id;
    document.getElementById('matName').value = existing.name || '';
    document.getElementById('matSku').value = existing.sku || '';
    document.getElementById('matCategory').value = existing.category || 'flower_fresh';
    document.getElementById('matUnit').value = existing.unit || 'Cành';
    document.getElementById('matQty').value = existing.stock_quantity ?? 0;
    document.getElementById('matMinAlert').value = existing.min_stock_alert ?? 10;
    document.getElementById('matCost').value = existing.cost_per_unit ?? 0;
    document.getElementById('matSupplier').value = existing.supplier || '';
  } else {
    document.getElementById('matModalTitle').textContent = 'Thêm Nguyên Vật Liệu Hoa Mới';
    document.getElementById('matEditId').value = '';
    document.getElementById('matName').value = '';
    document.getElementById('matSku').value = 'MAT-' + Math.floor(1000 + Math.random() * 9000);
    document.getElementById('matCategory').value = 'flower_fresh';
    document.getElementById('matUnit').value = 'Cành';
    document.getElementById('matQty').value = '50';
    document.getElementById('matMinAlert').value = '10';
    document.getElementById('matCost').value = '15000';
    document.getElementById('matSupplier').value = '';
  }
  document.getElementById('materialModal').classList.remove('hidden');
}

function closeMaterialModal() {
  document.getElementById('materialModal').classList.add('hidden');
}

async function handleMaterialSubmit(e) {
  e.preventDefault();
  const editId = document.getElementById('matEditId').value.trim();
  const payload = {
    name: document.getElementById('matName').value.trim(),
    sku: document.getElementById('matSku').value.trim(),
    category: document.getElementById('matCategory').value,
    unit: document.getElementById('matUnit').value.trim(),
    stock_quantity: parseInt(document.getElementById('matQty').value, 10),
    min_stock_alert: parseInt(document.getElementById('matMinAlert').value, 10),
    cost_per_unit: parseFloat(document.getElementById('matCost').value),
    supplier: document.getElementById('matSupplier').value.trim(),
  };

  try {
    const url = editId ? `../api/admin/materials.php?id=${encodeURIComponent(editId)}` : '../api/admin/materials.php';
    const res = await fetch(url, {
      method: editId ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || (editId ? 'Cập nhật vật tư thành công.' : 'Thêm vật tư thành công.'), 'success');
      closeMaterialModal();
      loadMaterialsList();
    } else {
      showAdminToast(json.message || 'Không thể lưu nguyên vật liệu.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function deleteMaterial(id, name) {
  if (!confirm(`Bạn có chắc chắn muốn xóa nguyên vật liệu "${name}"?`)) return;
  try {
    const res = await fetch(`../api/admin/materials.php?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã xóa nguyên vật liệu.', 'success');
      loadMaterialsList();
    } else {
      showAdminToast(json.message || 'Không thể xóa nguyên vật liệu.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ khi xóa vật tư.', 'error');
  }
}

function openMaterialAdjustModal(matId) {
  const m = currentMaterials.find(x => x.id == matId);
  if (!m) return;

  document.getElementById('matAdjustId').value = m.id;
  document.getElementById('matAdjustNameDisplay').textContent = `${m.name} (Tồn hiện tại: ${m.stock_quantity} ${m.unit})`;
  document.getElementById('matAdjustQty').value = '';
  document.getElementById('materialAdjustModal').classList.remove('hidden');
}

function closeMaterialAdjustModal() {
  document.getElementById('materialAdjustModal').classList.add('hidden');
}

async function handleMaterialAdjustSubmit(e) {
  e.preventDefault();
  const id = document.getElementById('matAdjustId').value;
  const adjust_quantity = parseInt(document.getElementById('matAdjustQty').value, 10);
  const reason = document.getElementById('matAdjustReason').value;

  if (isNaN(adjust_quantity) || adjust_quantity === 0) {
    alert('Vui lòng nhập số lượng điều chỉnh hợp lệ');
    return;
  }

  try {
    const res = await fetch(`../api/admin/materials.php?id=${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ adjust_quantity, reason })
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
      closeMaterialAdjustModal();
      loadMaterialsList();
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối máy chủ.');
  }
}

async function loadProductInventory() {
  const container = document.getElementById('prodInvTableContainer');
  if (!container) return;

  container.innerHTML = `<div class="text-center py-8 text-stone-400">Đang tải bảng tồn kho thành phẩm...</div>`;

  try {
    const res = await fetch('../api/admin/inventory.php');
    const json = await res.json();
    if (json.success) {
      const items = json.data.items || [];
      container.innerHTML = `
        <table class="w-full text-left text-xs text-stone-600">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
            <tr>
              <th class="py-3 px-4">Ảnh Mẫu Hoa</th>
              <th class="py-3 px-4">Mã SKU</th>
              <th class="py-3 px-4">Danh Mục</th>
              <th class="py-3 px-4">Số Lượng Tồn</th>
              <th class="py-3 px-4">Giá Niêm Yết</th>
              <th class="py-3 px-4 text-right">Nhập / Xuất Kho</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            ${items.map(p => `
              <tr class="hover:bg-stone-50">
                <td class="py-2.5 px-4">
                  <div class="flex items-center space-x-2">
                    <img src="${escapeHtml(p.thumbnail)}" class="w-10 h-10 rounded-lg object-cover border border-stone-200" />
                    <span class="font-bold text-stone-900">${escapeHtml(p.name)}</span>
                  </div>
                </td>
                <td class="py-2.5 px-4 font-mono font-semibold">${escapeHtml(p.sku)}</td>
                <td class="py-2.5 px-4">${escapeHtml(p.categoryName || 'Hoa')}</td>
                <td class="py-2.5 px-4 font-bold font-mono ${p.low_stock ? 'text-rose-600' : 'text-stone-800'}">
                  ${p.stock_quantity}
                  ${p.low_stock ? '<span class="block text-[10px] text-rose-500 font-semibold">Cần cắm thêm!</span>' : ''}
                </td>
                <td class="py-2.5 px-4 font-mono">${formatMoney(p.price)}</td>
                <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                  <button type="button" onclick="promptAdjustProductStock(${p.id}, '${escapeHtml(p.name)}')" class="px-2.5 py-1 bg-stone-900 hover:bg-black text-white rounded-lg text-xs font-semibold shadow-sm transition">
                    Nhập/Xuất
                  </button>
                  <button type="button" onclick="openProductModal(${p.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa sản phẩm">
                    <i class="ph ph-pencil-simple text-sm"></i>
                  </button>
                  <button type="button" onclick="deleteProductFromInventory(${p.id}, '${escapeHtml(p.name)}')" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa sản phẩm">
                    <i class="ph ph-trash text-sm"></i>
                  </button>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    }
  } catch (e) {
    container.innerHTML = `<div class="text-rose-500 py-4">Lỗi nạp tồn kho thành phẩm.</div>`;
  }
}

function promptAdjustProductStock(pid, name) {
  const qtyStr = prompt(`Nhập số lượng cắm thêm hoặc xuất hao hụt cho mẫu: ${name}\n(+ để nhập, - để xuất hỏng):`);
  if (!qtyStr) return;
  const quantity = parseInt(qtyStr.trim(), 10);
  if (isNaN(quantity) || quantity === 0) { alert('Số lượng không hợp lệ'); return; }

  const reason = quantity > 0 ? 'import' : 'damage';
  const note = prompt('Ghi chú lý do:') || 'Điều chỉnh từ trang quản trị';

  fetch('../api/admin/inventory.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ product_id: pid, quantity, reason, note })
  }).then(r => r.json()).then(j => {
    if (j.success) {
      alert('Đã cập nhật tồn kho thành phẩm thành công!');
      loadProductInventory();
    } else {
      alert('Lỗi: ' + j.message);
    }
  });
}

async function deleteProductFromInventory(pid, name) {
  if (typeof handleDeleteProduct === 'function') {
    await handleDeleteProduct(pid, name);
    loadProductInventory();
  }
}

// ==========================================================================
// 10. PHÂN HỆ KHÁCH HÀNG
// ==========================================================================
async function loadAdminCustomers() {
  const search = document.getElementById('customerSearchInput')?.value || '';
  const tbody = document.getElementById('customersTableBody');

  if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-stone-400">Đang tải danh sách khách hàng...</td></tr>`;

  try {
    const q = new URLSearchParams({ search, limit: 50 });
    const res = await fetch(`../api/admin/customers.php?${q.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentCustomers = json.data.items || [];
      renderCustomersTable(currentCustomers);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">Lỗi kết nối khách hàng.</td></tr>`;
  }
}

function renderCustomersTable(customers) {
  const tbody = document.getElementById('customersTableBody');
  if (!tbody) return;

  if (customers.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-stone-400">Không tìm thấy khách hàng nào.</td></tr>`;
    return;
  }

  tbody.innerHTML = customers.map(u => {
    const spent = Number(u.total_spent) || 0;
    const ordersCount = Number(u.total_orders) || 0;
    let tier = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-600">Khách Mới</span>';

    if (spent >= 3000000 || ordersCount >= 5) {
      tier = '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">👑 VIP Gold</span>';
    } else if (spent >= 1000000 || ordersCount >= 2) {
      tier = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">🌹 Thân Thiết</span>';
    }

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4 font-mono font-bold text-stone-500">#${u.id}</td>
        <td class="py-3 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(u.full_name)}</div>
          <div class="text-[10px] text-stone-400 font-mono">Đăng ký: ${escapeHtml(u.created_at ? u.created_at.substring(0, 10) : '')}</div>
        </td>
        <td class="py-3 px-4">
          <div class="text-stone-800">${escapeHtml(u.email)}</div>
          <div class="text-[11px] text-stone-500 font-mono">${escapeHtml(u.phone || 'Chưa cập nhật')}</div>
        </td>
        <td class="py-3 px-4 font-bold font-mono text-stone-900">${ordersCount} đơn</td>
        <td class="py-3 px-4 font-bold text-rose-600 font-mono">${formatMoney(spent)}</td>
        <td class="py-3 px-4">${tier}</td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${u.status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
            ${u.status === 'active' ? 'Hoạt động' : 'Bị khóa'}
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openCustomerModal(${u.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa khách hàng">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button onclick="handleToggleCustomer(${u.id}, '${u.status}')" class="px-2.5 py-1 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg text-xs font-semibold transition">
            ${u.status === 'active' ? 'Khóa' : 'Mở khóa'}
          </button>
          <button onclick="deleteAdminCustomer(${u.id}, '${escapeHtml(u.full_name)}')" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa khách hàng">
            <i class="ph ph-trash text-sm"></i>
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

async function handleToggleCustomer(id, currentStatus) {
  const newStatus = currentStatus === 'active' ? 'banned' : 'active';
  try {
    await fetch(`../api/admin/customers.php?id=${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: newStatus })
    });
    loadAdminCustomers();
  } catch (e) {}
}

function openCustomerModal(id = null) {
  const modal = document.getElementById('customerCrudModal');
  if (!modal) return;
  const cust = id ? currentCustomers.find(c => Number(c.id) === Number(id)) : null;
  document.getElementById('customerModalTitle').textContent = cust ? `Sửa Khách Hàng #${cust.id}` : 'Thêm Khách Hàng Mới';
  document.getElementById('custIdInput').value = cust ? cust.id : '';
  document.getElementById('custNameInput').value = cust ? (cust.full_name || '') : '';
  document.getElementById('custEmailInput').value = cust ? (cust.email || '') : '';
  document.getElementById('custPhoneInput').value = cust ? (cust.phone || '') : '';
  document.getElementById('custStatusInput').value = cust ? (cust.status || 'active') : 'active';
  document.getElementById('custPasswordInput').value = '';
  modal.classList.remove('hidden');
}

function closeCustomerModal() {
  document.getElementById('customerCrudModal')?.classList.add('hidden');
}

async function handleSaveCustomer(e) {
  e.preventDefault();
  const id = document.getElementById('custIdInput').value;
  const payload = {
    full_name: document.getElementById('custNameInput').value.trim(),
    email: document.getElementById('custEmailInput').value.trim(),
    phone: document.getElementById('custPhoneInput').value.trim(),
    status: document.getElementById('custStatusInput').value,
    password: document.getElementById('custPasswordInput').value
  };
  try {
    const url = id ? `../api/admin/customers.php?id=${id}` : '../api/admin/customers.php';
    const res = await fetch(url, {
      method: id ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Lưu khách hàng thành công!', 'success');
      closeCustomerModal();
      loadAdminCustomers();
    } else {
      showAdminToast(json.message || 'Không thể lưu khách hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function deleteAdminCustomer(id, name) {
  if (!confirm(`Xóa khách hàng "${name}" (#${id})?`)) return;
  try {
    const res = await fetch(`../api/admin/customers.php?id=${id}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã xóa khách hàng.', 'success');
      loadAdminCustomers();
    } else {
      showAdminToast(json.message || 'Không thể xóa khách hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

function openReviewCrudModal(id = null) {
  const modal = document.getElementById('reviewCrudModal');
  if (!modal) return;
  const rev = id ? currentAdminReviews.find(r => Number(r.id) === Number(id)) : null;
  document.getElementById('reviewCrudModalTitle').textContent = rev ? `Sửa Đánh Giá #${rev.id}` : 'Thêm Đánh Giá Mới';
  document.getElementById('revCrudIdInput').value = rev ? rev.id : '';
  document.getElementById('revCrudProductRow').classList.toggle('hidden', !!rev);
  document.getElementById('revCrudProductIdInput').value = rev ? (rev.product_id || '') : '1';
  document.getElementById('revCrudNameInput').value = rev ? (rev.user_name || '') : '';
  document.getElementById('revCrudRatingInput').value = rev ? String(rev.rating || 5) : '5';
  document.getElementById('revCrudCommentInput').value = rev ? (rev.comment || '') : '';
  document.getElementById('revCrudStatusInput').value = rev ? (rev.moderation_status || 'approved') : 'approved';
  modal.classList.remove('hidden');
}

function closeReviewCrudModal() {
  document.getElementById('reviewCrudModal')?.classList.add('hidden');
}

async function handleSaveReviewCrud(e) {
  e.preventDefault();
  const id = document.getElementById('revCrudIdInput').value;
  const payload = {
    customer_name: document.getElementById('revCrudNameInput').value.trim(),
    rating: Number(document.getElementById('revCrudRatingInput').value || 5),
    comment: document.getElementById('revCrudCommentInput').value.trim(),
    status: document.getElementById('revCrudStatusInput').value
  };
  try {
    let res;
    if (id) {
      res = await fetch(`../api/admin/reviews.php?id=${id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
    } else {
      payload.action = 'create';
      payload.product_id = Number(document.getElementById('revCrudProductIdInput').value || 0);
      res = await fetch('../api/admin/reviews.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
    }
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Lưu đánh giá thành công!', 'success');
      closeReviewCrudModal();
      loadAdminReviews(currentReviewsPage);
    } else {
      showAdminToast(json.message || 'Không thể lưu đánh giá.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function deleteAdminReview(id) {
  if (!confirm(`Xóa vĩnh viễn đánh giá #${id}?`)) return;
  try {
    const res = await fetch(`../api/admin/reviews.php?id=${id}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã xóa đánh giá.', 'success');
      loadAdminReviews(currentReviewsPage);
    } else {
      showAdminToast(json.message || 'Không thể xóa đánh giá.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function acceptAdminOrder(orderId, orderCode) {
  if (!confirm(`Xác nhận tiếp nhận xử lý đơn hàng #${orderCode}?\nSau khi tiếp nhận, khách hàng sẽ không thể tự hủy đơn.`)) return;
  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'accept_order', orderId })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || `Đã tiếp nhận đơn #${orderCode}`, 'success');
      loadAdminOrders();
    } else {
      showAdminToast(json.message || 'Không thể tiếp nhận đơn.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function openCreateOrderModal() {
  const modal = document.getElementById('createOrderModal');
  const sel = document.getElementById('createOrderProductId');
  const dateInput = document.getElementById('createOrderDate');
  if (!modal || !sel) return;
  if (dateInput && !dateInput.value) dateInput.value = new Date().toISOString().slice(0, 10);
  sel.innerHTML = '<option value="">Đang tải sản phẩm...</option>';
  modal.classList.remove('hidden');
  try {
    const res = await fetch('../api/admin/products.php?limit=100');
    const json = await res.json();
    const items = json.data?.items || json.data || [];
    sel.innerHTML = items.filter(p => Number(p.stock_quantity || 0) > 0 && Number(p.is_active ?? 1) === 1)
      .map(p => `<option value="${p.id}">${escapeHtml(p.name)} (${formatMoney(p.price)} • Kho: ${p.stock_quantity})</option>`).join('')
      || '<option value="">Không còn sản phẩm khả dụng</option>';
  } catch (e) {
    sel.innerHTML = '<option value="">Lỗi tải danh sách sản phẩm</option>';
  }
}

function closeCreateOrderModal() {
  document.getElementById('createOrderModal')?.classList.add('hidden');
}

async function handleCreateOrderSubmit(e) {
  e.preventDefault();
  const payload = {
    action: 'create',
    product_id: Number(document.getElementById('createOrderProductId').value || 0),
    quantity: Number(document.getElementById('createOrderQty').value || 1),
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
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã tạo đơn hàng mới thành công!', 'success');
      closeCreateOrderModal();
      loadAdminOrders();
    } else {
      showAdminToast(json.message || 'Không thể tạo đơn hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

function openEditOrderInfoModal(orderId) {
  const o = currentOrders.find(x => Number(x.id) === Number(orderId));
  if (!o) return;
  document.getElementById('editOrdIdInput').value = o.id;
  document.getElementById('editOrderInfoTitle').textContent = `Sửa Thông Tin Đơn #${o.order_code}`;
  document.getElementById('editOrdReceiverName').value = o.receiver_name || '';
  document.getElementById('editOrdReceiverPhone').value = o.receiver_phone || '';
  document.getElementById('editOrdAddress').value = o.receiver_address || '';
  document.getElementById('editOrdDate').value = o.delivery_date || '';
  document.getElementById('editOrdSlot').value = o.delivery_time_slot || '';
  document.getElementById('editOrdRibbon').value = o.ribbon_message || '';
  document.getElementById('editOrdCard').value = o.card_message || '';
  document.getElementById('editOrdNotes').value = o.notes || '';
  document.getElementById('editOrderInfoModal')?.classList.remove('hidden');
}

function closeEditOrderInfoModal() {
  document.getElementById('editOrderInfoModal')?.classList.add('hidden');
}

async function handleEditOrderInfoSubmit(e) {
  e.preventDefault();
  const payload = {
    action: 'edit_info',
    orderId: Number(document.getElementById('editOrdIdInput').value || 0),
    receiver_name: document.getElementById('editOrdReceiverName').value.trim(),
    receiver_phone: document.getElementById('editOrdReceiverPhone').value.trim(),
    receiver_address: document.getElementById('editOrdAddress').value.trim(),
    delivery_date: document.getElementById('editOrdDate').value,
    delivery_time_slot: document.getElementById('editOrdSlot').value.trim(),
    ribbon_message: document.getElementById('editOrdRibbon').value.trim(),
    card_message: document.getElementById('editOrdCard').value.trim(),
    notes: document.getElementById('editOrdNotes').value.trim()
  };
  try {
    const res = await fetch('../api/admin/orders.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã cập nhật thông tin đơn hàng!', 'success');
      closeEditOrderInfoModal();
      loadAdminOrders();
    } else {
      showAdminToast(json.message || 'Không thể cập nhật đơn hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

function openDeleteOrderModal(id, orderCode) {
  document.getElementById('delOrdIdInput').value = id;
  document.getElementById('delOrdCodeInput').value = orderCode;
  document.getElementById('delOrdCodeDisplay').textContent = `#${orderCode}`;
  document.getElementById('delOrdReasonInput').value = '';
  document.getElementById('deleteOrderModal')?.classList.remove('hidden');
}

function closeDeleteOrderModal() {
  document.getElementById('deleteOrderModal')?.classList.add('hidden');
}

async function handleDeleteOrderSubmit(e) {
  e.preventDefault();
  const id = document.getElementById('delOrdIdInput').value;
  const orderCode = document.getElementById('delOrdCodeInput').value;
  const reason = document.getElementById('delOrdReasonInput').value.trim();
  if (reason.length < 3) {
    showAdminToast('Vui lòng nhập lý do xóa đơn hàng (ít nhất 3 ký tự).', 'error');
    return;
  }
  const btn = document.getElementById('delOrdSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Đang xóa...';
  try {
    const res = await fetch(`../api/admin/orders.php?id=${id}`, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ reason })
    });
    const json = await res.json();
    if (json.success) {
      closeDeleteOrderModal();
      loadAdminOrders();
      showAdminToast(json.message || `Đã xóa đơn #${orderCode}. Lý do: ${reason}`, 'success');
    } else {
      showAdminToast(json.message || 'Không thể xóa đơn hàng.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Xác Nhận Xóa Đơn';
  }
}

// ==========================================================================
// 11. PHÂN HỆ BÁO CÁO
// ==========================================================================
async function loadReportsData() {
  try {
    const res = await fetch('../api/admin/stats.php');
    const json = await res.json();
    if (!json.success) return;

    const { kpis, paymentDist, statusDist } = json.data;
    const netRev = Number(kpis.totalRevenue) || 0;
    const totalOrders = Number(kpis.totalOrders) || 0;
    const completedOrders = Number(kpis.completedOrders) || 0;

    document.getElementById('repNetRevenue').textContent = formatMoney(netRev);
    const aov = totalOrders > 0 ? Math.round(netRev / totalOrders) : 0;
    document.getElementById('repAOV').textContent = formatMoney(aov);

    const successRate = totalOrders > 0 ? Math.round((completedOrders / totalOrders) * 100) : 100;
    document.getElementById('repSuccessRate').textContent = `${successRate}%`;

    // Bảng thống kê kênh thanh toán
    const payTable = document.getElementById('repPaymentTable');
    if (payTable) {
      payTable.innerHTML = `
        <table class="w-full text-left text-xs">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase">
            <tr>
              <th class="py-2.5 px-3">Phương Thức</th>
              <th class="py-2.5 px-3 text-center">Số Giao Dịch</th>
              <th class="py-2.5 px-3 text-right">Tổng Tiền</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            ${paymentDist.map(p => `
              <tr>
                <td class="py-2 px-3 font-semibold text-stone-800 uppercase">${escapeHtml(p.payment_method)}</td>
                <td class="py-2 px-3 text-center font-mono">${p.count}</td>
                <td class="py-2 px-3 text-right font-bold font-mono text-stone-900">${formatMoney(p.total)}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    }

    // Bảng thống kê trạng thái
    const stTable = document.getElementById('repStatusTable');
    if (stTable) {
      stTable.innerHTML = `
        <table class="w-full text-left text-xs">
          <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase">
            <tr>
              <th class="py-2.5 px-3">Trạng Thái Đơn</th>
              <th class="py-2.5 px-3 text-center">Số Lượng Đơn</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-stone-100">
            <tr><td class="py-2 px-3">1. Tiếp nhận</td><td class="py-2 px-3 text-center font-mono">${statusDist.received || 0}</td></tr>
            <tr><td class="py-2 px-3">2. Đang cắm hoa</td><td class="py-2 px-3 text-center font-mono">${statusDist.preparing || 0}</td></tr>
            <tr><td class="py-2 px-3">3. Đã duyệt ảnh QC</td><td class="py-2 px-3 text-center font-mono">${statusDist.photo_ready || 0}</td></tr>
            <tr><td class="py-2 px-3">4. Đang giao hàng</td><td class="py-2 px-3 text-center font-mono">${statusDist.delivering || 0}</td></tr>
            <tr><td class="py-2 px-3 font-bold text-emerald-700">5. Giao hoàn tất</td><td class="py-2 px-3 text-center font-mono font-bold text-emerald-700">${statusDist.completed || 0}</td></tr>
            <tr><td class="py-2 px-3 font-bold text-rose-600">Đã hủy đơn</td><td class="py-2 px-3 text-center font-mono font-bold text-rose-600">${statusDist.cancelled || 0}</td></tr>
          </tbody>
        </table>
      `;
    }
  } catch (e) {}
}

function printReportSummary() {
  window.print();
}

// ==========================================================================
// 12. PHÂN HỆ NHÂN SỰ & PHÂN QUYỀN (RBAC)
// ==========================================================================
async function loadAdminStaff() {
  const tbody = document.getElementById('staffTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-stone-400">Đang tải danh sách nhân sự...</td></tr>`;

  try {
    const res = await fetch('../api/admin/staff.php');
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      currentStaff = json.data || [];
      renderStaffTable(currentStaff);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">Lỗi kết nối nhân sự.</td></tr>`;
  }
}

function renderStaffTable(staff) {
  const tbody = document.getElementById('staffTableBody');
  if (!tbody) return;

  const roleBadges = {
    'admin': 'bg-rose-100 text-rose-800 border-rose-200',
    'manager': 'bg-purple-100 text-purple-800 border-purple-200',
    'florist': 'bg-amber-100 text-amber-800 border-amber-200',
    'shipper': 'bg-blue-100 text-blue-800 border-blue-200',
    'warehouse': 'bg-teal-100 text-teal-800 border-teal-200',
    'staff': 'bg-stone-100 text-stone-700 border-stone-200'
  };

  tbody.innerHTML = staff.map(u => {
    const badgeCls = roleBadges[u.role_name] || 'bg-stone-100 text-stone-700';
    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(u.full_name)}</div>
          <div class="text-[10px] text-stone-400 font-mono">Tạo lúc: ${escapeHtml(u.created_at ? u.created_at.substring(0, 10) : '')}</div>
        </td>
        <td class="py-3 px-4 font-mono text-stone-800">${escapeHtml(u.email)}</td>
        <td class="py-3 px-4 font-mono text-stone-600">${escapeHtml(u.phone || '---')}</td>
        <td class="py-3 px-4">
          <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border ${badgeCls}">
            ${escapeHtml(u.role_name.toUpperCase())}
          </span>
        </td>
        <td class="py-3 px-4 text-stone-600 text-[11px]">
          ${escapeHtml(u.role_desc || 'Thao tác nghiệp vụ')}
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${u.status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
            ${u.status === 'active' ? 'Hoạt động' : 'Đã khóa'}
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
          <button onclick="openStaffModal(${u.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa thông tin / Đổi mật khẩu">
            <i class="ph ph-pencil-simple text-sm"></i>
          </button>
          <button onclick="handleToggleStaffStatus(${u.id}, '${u.status}')" class="p-1.5 bg-stone-100 hover:bg-rose-100 text-stone-600 hover:text-rose-600 rounded-lg transition" title="Khóa/Mở khóa">
            <i class="ph ph-lock text-sm"></i>
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

function openStaffModal(staffId = null) {
  const modal = document.getElementById('staffModal');
  const title = document.getElementById('staffModalTitle');
  const passLabel = document.getElementById('staffPasswordLabel');

  if (staffId) {
    const u = currentStaff.find(x => x.id == staffId);
    if (!u) return;
    title.textContent = `Chỉnh Sửa Nhân Sự: ${u.full_name}`;
    passLabel.textContent = 'Mật Khẩu Mới (Bỏ trống nếu giữ nguyên):';
    document.getElementById('staffEditId').value = u.id;
    document.getElementById('staffName').value = u.full_name;
    document.getElementById('staffEmail').value = u.email;
    document.getElementById('staffEmail').disabled = true;
    document.getElementById('staffPhone').value = u.phone || '';
    document.getElementById('staffRoleId').value = u.role_id;
    document.getElementById('staffPassword').value = '';
  } else {
    title.textContent = 'Cấp Tài Khoản Nhân Sự Mới';
    passLabel.textContent = 'Mật Khẩu Khởi Tạo *';
    document.getElementById('staffEditId').value = '';
    document.getElementById('staffName').value = '';
    document.getElementById('staffEmail').value = '';
    document.getElementById('staffEmail').disabled = false;
    document.getElementById('staffPhone').value = '';
    document.getElementById('staffRoleId').value = '2';
    document.getElementById('staffPassword').value = 'staff123';
  }

  modal.classList.remove('hidden');
}

function closeStaffModal() {
  document.getElementById('staffModal').classList.add('hidden');
}

async function handleStaffSubmit(e) {
  e.preventDefault();
  const id = document.getElementById('staffEditId').value;
  const isEdit = id !== '';
  const payload = {
    full_name: document.getElementById('staffName').value.trim(),
    email: document.getElementById('staffEmail').value.trim(),
    phone: document.getElementById('staffPhone').value.trim(),
    role_id: parseInt(document.getElementById('staffRoleId').value, 10),
  };

  const pass = document.getElementById('staffPassword').value;
  if (isEdit) {
    if (pass) payload.new_password = pass;
  } else {
    payload.password = pass;
  }

  try {
    const url = isEdit ? `../api/admin/staff.php?id=${id}` : '../api/admin/staff.php';
    const method = isEdit ? 'PUT' : 'POST';
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
      closeStaffModal();
      loadAdminStaff();
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối máy chủ.');
  }
}

async function handleToggleStaffStatus(id, currentStatus) {
  const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
  try {
    await fetch(`../api/admin/staff.php?id=${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: newStatus })
    });
    loadAdminStaff();
  } catch (e) {}
}

// ==========================================================================
// 13. PHÂN HỆ CÀI ĐẶT & NHẬT KÝ HỆ THỐNG
// ==========================================================================
async function loadStoreSettings() {
  try {
    const res = await fetch('../api/admin/settings.php');
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (json.success) {
      const s = json.data;
      if (s.store_name) document.getElementById('cfg_store_name').value = s.store_name.value || '';
      if (s.store_hotline) document.getElementById('cfg_store_hotline').value = s.store_hotline.value || '';
      if (s.store_address) document.getElementById('cfg_store_address').value = s.store_address.value || '';
      if (s.store_email) document.getElementById('cfg_store_email').value = s.store_email.value || '';
      if (s.store_opening_hours) document.getElementById('cfg_store_opening_hours').value = s.store_opening_hours.value || '';
      if (s.vietqr_bank_id) document.getElementById('cfg_vietqr_bank_id').value = s.vietqr_bank_id.value || '';
      if (s.vietqr_account_no) document.getElementById('cfg_vietqr_account_no').value = s.vietqr_account_no.value || '';
      if (s.vietqr_account_name) document.getElementById('cfg_vietqr_account_name').value = s.vietqr_account_name.value || '';
      if (s.momo_phone) document.getElementById('cfg_momo_phone').value = s.momo_phone.value || '';
    }
  } catch (e) {}
}

async function saveStoreSettings() {
  const payload = {
    store_name: document.getElementById('cfg_store_name').value.trim(),
    store_hotline: document.getElementById('cfg_store_hotline').value.trim(),
    store_address: document.getElementById('cfg_store_address').value.trim(),
    store_email: document.getElementById('cfg_store_email').value.trim(),
    store_opening_hours: document.getElementById('cfg_store_opening_hours').value.trim(),
    vietqr_bank_id: document.getElementById('cfg_vietqr_bank_id').value.trim(),
    vietqr_account_no: document.getElementById('cfg_vietqr_account_no').value.trim(),
    vietqr_account_name: document.getElementById('cfg_vietqr_account_name').value.trim(),
    momo_phone: document.getElementById('cfg_momo_phone').value.trim(),
  };

  try {
    const res = await fetch('../api/admin/settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      alert(json.message);
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (e) {
    alert('Lỗi lưu cài đặt.');
  }
}

async function loadActivityLogs() {
  const mod = document.getElementById('logModuleFilter')?.value || 'all';
  const tbody = document.getElementById('logsTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-stone-400">Đang tải nhật ký kiểm toán...</td></tr>`;

  try {
    const q = new URLSearchParams({ module: mod, limit: 30 });
    const res = await fetch(`../api/admin/logs.php?${q.toString()}`);
    const json = await res.json();

    if (json.success) {
      renderActivityLogsTable(json.data.items || []);
    } else {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
    }
  } catch (e) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-rose-500">Lỗi kết nối nhật ký.</td></tr>`;
  }
}

function renderActivityLogsTable(logs) {
  const tbody = document.getElementById('logsTableBody');
  if (!tbody) return;

  if (logs.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-12 text-stone-400">Chưa có nhật ký hoạt động nào được ghi nhận.</td></tr>`;
    return;
  }

  tbody.innerHTML = logs.map(l => {
    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-2.5 px-4 font-mono text-stone-400 text-[11px] whitespace-nowrap">${escapeHtml(l.created_at)}</td>
        <td class="py-2.5 px-4 font-semibold text-stone-900 whitespace-nowrap">
          ${escapeHtml(l.user_name || 'Hệ thống')}
          <span class="block text-[10px] text-stone-400 font-normal">${escapeHtml(l.user_email || '')}</span>
        </td>
        <td class="py-2.5 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700 uppercase">
            ${escapeHtml(l.module)}
          </span>
        </td>
        <td class="py-2.5 px-4 font-mono font-semibold text-rose-600">${escapeHtml(l.action)}</td>
        <td class="py-2.5 px-4 text-stone-700 max-w-sm truncate" title="${escapeHtml(l.details || '')}">
          ${escapeHtml(l.details || '')}
        </td>
        <td class="py-2.5 px-4 font-mono text-stone-400 text-[11px]">${escapeHtml(l.ip_address || '127.0.0.1')}</td>
      </tr>
    `;
  }).join('');
}

// Lightbox
function openAdminLightbox(imgUrl) {
  const modal = document.getElementById('adminLightboxModal');
  const img = document.getElementById('adminLightboxImg');
  if (modal && img) {
    img.src = imgUrl;
    modal.classList.remove('hidden');
  }
}

function closeAdminLightbox() {
  const modal = document.getElementById('adminLightboxModal');
  if (modal) modal.classList.add('hidden');
}

// Logout
async function handleAdminLogout() {
  if (!confirm('Đăng xuất khỏi hệ thống Bloomora Admin?')) return;
  try {
    await fetch('../api/auth/logout.php', { method: 'POST' });
  } catch (e) {}
  window.location.href = 'login.php';
}

// ==========================================================================
// KHỞI TẠO ỨNG DỤNG ADMIN
// ==========================================================================
document.addEventListener('DOMContentLoaded', () => {
  startClock();

  // Kiểm tra URL hash (vd #orders, #products, ...)
  const initialHash = window.location.hash.replace('#', '');
  if (initialHash && VIEW_METADATA[initialHash]) {
    switchView(initialHash);
  } else {
    switchView('dashboard');
  }
});
