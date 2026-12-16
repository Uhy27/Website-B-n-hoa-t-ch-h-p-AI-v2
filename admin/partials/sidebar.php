<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
$adminName = (string)($adminName ?? 'Quản Trị Viên');
$adminRole = (string)($adminRole ?? 'Nhân Viên');
?>
  <!-- ================= SIDEBAR (DESKTOP & MOBILE) ================= -->
  <aside id="adminSidebar" class="w-64 bg-stone-900 text-stone-300 flex-shrink-0 flex flex-col justify-between border-r border-stone-800 fixed md:sticky top-0 h-screen z-40 transition-transform duration-300 -translate-x-full md:translate-x-0 overflow-y-auto">
    <div>
      <!-- Brand Logo -->
      <div class="h-16 flex items-center justify-between px-5 border-b border-stone-800 bg-stone-950/60">
        <a href="index.php" class="flex items-center space-x-2.5">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-rose-700 to-rose-500 flex items-center justify-center text-white shadow-md shadow-rose-600/30">
            <i class="ph ph-flower-lotus text-xl"></i>
          </div>
          <div>
            <span class="font-serif-title text-base font-bold text-white tracking-wide block leading-none">BLOOMORA</span>
            <span class="text-[10px] text-rose-400 font-semibold tracking-wider uppercase">Admin 2.0 Pro</span>
          </div>
        </a>
        <button onclick="toggleSidebar()" class="md:hidden text-stone-400 hover:text-white text-xl">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <!-- Navigation Menu -->
      <nav class="p-3 space-y-4 text-xs">
        <!-- Nhóm 1: Tổng quan -->
        <div>
          <span class="px-3 text-[10px] font-bold tracking-wider text-stone-300 uppercase block mb-1.5">TỔNG QUAN</span>
          <div class="space-y-1">
            <button onclick="switchView('dashboard')" id="nav-dashboard" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-squares-four text-lg text-stone-400"></i>
              <span>Bảng Điều Khiển</span>
            </button>
          </div>
        </div>

        <!-- Nhóm 2: Bán hàng & Vận hành -->
        <div>
          <span class="px-3 text-[10px] font-bold tracking-wider text-stone-300 uppercase block mb-1.5">BÁN HÀNG & ĐƠN HÀNG</span>
          <div class="space-y-1">
            <button onclick="switchView('orders')" id="nav-orders" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-shopping-cart text-lg text-stone-400"></i>
                <span>Quản Lý Đơn Hàng</span>
              </div>
              <span id="badgeActiveOrders" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white">0</span>
            </button>
            <button onclick="switchView('custom-orders')" id="nav-custom-orders" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-sparkle text-lg text-stone-400"></i>
                <span>Đặt Hoa Theo Yêu Cầu</span>
              </div>
              <span id="badgeNewCustomOrders" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500 text-white">0</span>
            </button>
            <button onclick="switchView('payments')" id="nav-payments" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-credit-card text-lg text-stone-400"></i>
              <span>Thanh Toán & Đối Soát</span>
            </button>
            <button onclick="switchView('delivery')" id="nav-delivery" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-truck text-lg text-stone-400"></i>
                <span>Điều Phối & QC Giao Hoa</span>
              </div>
              <span id="badgePendingQC" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500 text-white">0</span>
            </button>
          </div>
        </div>

        <!-- Nhóm 3: Danh mục & Kho hoa -->
        <div>
          <span class="px-3 text-[10px] font-bold tracking-wider text-stone-300 uppercase block mb-1.5">DANH MỤC & KHO HOA</span>
          <div class="space-y-1">
            <button onclick="switchView('products')" id="nav-products" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-flower-tulip text-lg text-stone-400"></i>
              <span>Sản Phẩm Hoa Tươi</span>
            </button>
            <button onclick="switchView('product-types')" id="nav-product-types" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-sliders-horizontal text-lg text-stone-400"></i>
              <span>Loại SP &amp; Thuộc Tính</span>
            </button>
            <button onclick="switchView('images')" id="nav-images" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-images text-lg text-stone-400"></i>
              <span>Thư Viện Hình Ảnh</span>
            </button>
            <button onclick="switchView('categories')" id="nav-categories" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-tag text-lg text-stone-400"></i>
              <span>Danh Mục Hoa</span>
            </button>
            <button onclick="switchView('inventory')" id="nav-inventory" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-package text-lg text-stone-400"></i>
                <span>Kho & Nguyên Phụ Liệu</span>
              </div>
              <span id="badgeLowStock" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white">0</span>
            </button>
          </div>
        </div>

        <!-- Nhóm 4: Khách hàng & Marketing -->
        <div>
          <span class="px-3 text-[10px] font-bold tracking-wider text-stone-300 uppercase block mb-1.5">MARKETING & CHĂM SÓC</span>
          <div class="space-y-1">
            <button onclick="switchView('promotions')" id="nav-promotions" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-ticket text-lg text-stone-400"></i>
              <span>Khuyến Mãi & Vouchers</span>
            </button>
            <button onclick="switchView('reviews')" id="nav-reviews" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-star text-lg text-stone-400"></i>
                <span>Đánh Giá & Ảnh Thực Tế</span>
              </div>
              <span id="badgePendingReviews" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500 text-white">0</span>
            </button>
            <button onclick="switchView('customers')" id="nav-customers" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-users text-lg text-stone-400"></i>
              <span>Khách Hàng & VIP</span>
            </button>
            <button onclick="switchView('contacts')" id="nav-contacts" class="sidebar-link w-full flex items-center justify-between px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <div class="flex items-center space-x-3">
                <i class="ph ph-envelope-simple text-lg text-stone-400"></i>
                <span>Liên Hệ Khách Hàng</span>
              </div>
              <span id="badgeNewContacts" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white">0</span>
            </button>
            <button onclick="switchView('news')" id="nav-news" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-newspaper text-lg text-stone-400"></i>
              <span>Tin Tức Hoa</span>
            </button>
            <button onclick="switchView('news-ai')" id="nav-news-ai" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-sparkle text-lg text-stone-400"></i>
              <span>AI Tin Tức Tự Động</span>
            </button>
          </div>
        </div>

        <!-- Nhóm 5: Báo cáo & Hệ thống -->
        <div>
          <span class="px-3 text-[10px] font-bold tracking-wider text-stone-300 uppercase block mb-1.5">BÁO CÁO & HỆ THỐNG</span>
          <div class="space-y-1">
            <button onclick="switchView('reports')" id="nav-reports" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-chart-line-up text-lg text-stone-400"></i>
              <span>Báo Cáo & Phân Tích</span>
            </button>
            <button onclick="switchView('staff')" id="nav-staff" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-shield-check text-lg text-stone-400"></i>
              <span>Nhân Sự & Phân Quyền</span>
            </button>
            <button onclick="switchView('settings')" id="nav-settings" class="sidebar-link w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-stone-300 hover:text-white hover:bg-stone-800/80 transition">
              <i class="ph ph-gear-six text-lg text-stone-400"></i>
              <span>Cài Đặt & Nhật Ký</span>
            </button>
          </div>
        </div>
      </nav>
    </div>

    <!-- Admin User Info & Logout (Bottom) -->
    <div class="p-3 border-t border-stone-800 bg-stone-950/40">
      <div class="flex items-center space-x-3 p-2 rounded-xl bg-stone-800/60 mb-2">
        <div class="w-9 h-9 rounded-xl bg-rose-600 text-white font-bold flex items-center justify-center text-sm shadow">
          <?php echo htmlspecialchars(mb_substr($adminName, 0, 1), ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-xs font-semibold text-white truncate"><?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></p>
          <span class="text-[10px] text-rose-400 block truncate"><?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
      </div>

      <div class="flex items-center space-x-1">
        <a href="../index.php" target="_blank" class="flex-1 py-1.5 px-2 bg-stone-800 hover:bg-stone-700 text-stone-300 hover:text-white rounded-lg text-[11px] text-center font-medium transition flex items-center justify-center space-x-1">
          <i class="ph ph-arrow-square-out"></i>
          <span>Xem Shop</span>
        </a>
        <button onclick="handleAdminLogout()" class="py-1.5 px-2.5 bg-stone-800 hover:bg-rose-900/60 text-stone-400 hover:text-rose-300 rounded-lg text-[11px] font-medium transition" title="Đăng xuất">
          <i class="ph ph-sign-out text-sm"></i>
        </button>
      </div>
    </div>
  </aside>

  <!-- Backdrop mobile -->
  <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm z-30 hidden md:hidden"></div>

