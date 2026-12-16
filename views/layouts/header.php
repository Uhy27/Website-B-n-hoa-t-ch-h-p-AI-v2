<?php
require_once __DIR__ . '/../../core/bootstrap.php';
$__bloomoraStore = bloomora_get_store_info();
$__esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!-- ================= THANH THÔNG BÁO ĐẦU TRANG ================= -->
<div class="bg-stone-900 text-stone-200 text-xs py-2 px-3 sm:px-4 border-b border-stone-800 overflow-hidden">
  <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 sm:gap-2">
    <div class="flex items-center space-x-2 min-w-0 max-w-full">
      <span class="bg-rose-600 text-white font-bold text-[10px] px-2 py-0.5 rounded-full uppercase tracking-wider shrink-0">Ưu đãi</span>
      <span class="truncate text-[11px] sm:text-xs">Miễn phí băng rôn in chữ vi tính &amp; Chụp ảnh hoa thực tế gửi duyệt trước khi giao.</span>
    </div>
    <div class="flex items-center justify-center flex-wrap gap-x-3 gap-y-1 text-[11px] text-stone-400 shrink-0">
      <span class="hidden sm:flex items-center"><i class="ph ph-clock mr-1 text-rose-500"></i> Giao 60-90p tại <?= $__esc($__bloomoraStore['store_address']) ?> &amp; Toàn quốc</span>
      <span class="hidden md:inline">|</span>
      <a href="tel:<?= $__esc($__bloomoraStore['hotline_tel']) ?>" class="flex items-center hover:text-white transition whitespace-nowrap">
        <i class="ph ph-phone-call mr-1 text-emerald-400"></i> Hotline: <strong class="text-white ml-1"><?= $__esc($__bloomoraStore['hotline_primary']) ?></strong>
      </a>
    </div>
  </div>
</div>

<!-- ================= ĐẦU TRANG CHÍNH & ĐIỀU HƯỚNG ================= -->
<header class="sticky top-0 z-40 glass-nav border-b border-stone-200/80 transition-all shadow-sm">
  <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16 sm:h-20 gap-2 sm:gap-3 lg:gap-4">

      <div class="flex items-center gap-2 min-w-0 shrink-0">
        <!-- Nút Menu Mobile -->
        <button type="button" id="mobileMenuToggleBtn" onclick="toggleMobileMenu()" aria-label="Mở menu điều hướng"
          aria-expanded="false" aria-controls="mobileMenuPanel"
          class="md:hidden w-9 h-9 rounded-xl border border-stone-200 bg-white text-stone-700 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center shrink-0 transition">
          <i class="ph ph-list text-lg"></i>
        </button>

        <!-- Logo thương hiệu Bloomora -->
        <a href="index.php" class="flex items-center space-x-2 sm:space-x-3 group shrink-0">
          <div
            class="w-9 h-9 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-gradient-to-tr from-rose-700 to-rose-500 flex items-center justify-center text-white shadow-lg shadow-rose-600/30 group-hover:scale-105 transition-transform shrink-0">
            <i class="ph ph-flower-lotus text-xl sm:text-2xl"></i>
          </div>
          <div>
            <div
              class="font-serif-title text-lg sm:text-2xl font-bold tracking-tight text-stone-900 group-hover:text-rose-600 transition leading-none">
              BLOOMORA
            </div>
            <div class="text-[9px] sm:text-[10px] uppercase tracking-wider sm:tracking-widest text-stone-400 font-semibold mt-0.5">
              HOA TƯƠI NGHỆ THUẬT
            </div>
          </div>
        </a>
      </div>

      <!-- Thanh tìm kiếm thông minh realtime (Desktop/Tablet) -->
      <div class="hidden md:flex flex-1 min-w-0 max-w-2xl mx-2 lg:mx-4 relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-stone-400">
          <i class="ph ph-magnifying-glass text-lg leading-none"></i>
        </span>
        <input type="text" id="searchInput" placeholder="Tìm hoa khai trương, hồng đỏ, lan hồ điệp..."
          class="w-full bg-stone-100 hover:bg-stone-50 focus:bg-white text-sm text-stone-800 pl-11 pr-4 py-2.5 rounded-full border border-stone-200 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 focus:outline-none transition" />
      </div>

      <!-- Tiện ích: Khu vực, Tra cứu đơn, Tài khoản & Giỏ hàng -->
      <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
        <!-- Khu vực phục vụ -->
        <div
          class="hidden xl:flex items-center space-x-1.5 text-xs text-stone-600 bg-stone-100 px-3 py-2 rounded-xl border border-stone-200 whitespace-nowrap">
          <i class="ph ph-map-pin text-rose-600 text-base"></i>
          <span class="text-stone-400">Giao đến:</span>
          <span id="headerDeliveryRegion" class="font-semibold text-stone-900">Đắk Lắk</span>
        </div>

        <!-- Tra cứu đơn hàng -->
        <button onclick="openOrderTracking()"
          class="hidden lg:flex items-center px-3 py-2 text-stone-600 hover:text-rose-700 hover:bg-rose-50 rounded-xl text-xs font-semibold transition whitespace-nowrap">
          <span>Tra Cứu Đơn</span>
        </button>

        <!-- Nút Tư vấn AI 24/7 -->
        <button onclick="document.getElementById('bloomora-chat-btn')?.click()"
          class="hidden lg:flex items-center space-x-1.5 px-3 py-2 text-rose-700 bg-rose-50 hover:bg-rose-100 hover:text-rose-800 border border-rose-200 rounded-xl text-xs font-bold transition shadow-xs whitespace-nowrap">
          <i class="ph ph-chat-circle-text text-base"></i>
          <span>Tư Vấn AI</span>
        </button>

        <!-- KHU VỰC TÀI KHOẢN (AUTH) -->
        <!-- 1. Khi chưa đăng nhập (Khách vãng lai) -->
        <div id="headerAuthGuest">
          <button onclick="openAuthModal('login')" aria-label="Đăng nhập"
            class="flex items-center space-x-1 sm:space-x-1.5 px-2.5 sm:px-3 py-2 text-stone-700 hover:text-rose-600 hover:bg-rose-50 rounded-xl text-xs font-semibold transition border border-stone-200 whitespace-nowrap">
            <i class="ph ph-user text-base text-rose-600"></i>
            <span class="hidden xs:inline sm:inline">Đăng Nhập</span>
          </button>
        </div>

        <!-- 2. Khi đã đăng nhập (Customer hoặc Admin) -->
        <div id="headerAuthUser" class="relative hidden">
          <button onclick="toggleUserDropdown()"
            class="flex items-center space-x-1.5 sm:space-x-2 px-2 sm:px-3 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-xl text-xs font-semibold transition border border-stone-200">
            <div id="headerUserAvatar"
              class="w-6 h-6 rounded-full bg-rose-600 text-white font-bold flex items-center justify-center text-[11px] shrink-0">
              U
            </div>
            <span id="headerUserName" class="hidden sm:inline max-w-[90px] truncate">Người dùng</span>
            <i class="ph ph-caret-down text-xs text-stone-500"></i>
          </button>

          <!-- Menu thả xuống -->
          <div id="userDropdownMenu"
            class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-stone-100 py-2 hidden z-50">
            <div class="px-4 py-2 border-b border-stone-100">
              <span id="dropdownFullName" class="block text-xs font-bold text-stone-900 truncate">Họ Tên</span>
              <span id="dropdownEmail" class="block text-[11px] text-stone-400 truncate">email@example.com</span>
              <span id="dropdownRoleBadge"
                class="inline-block mt-1 text-[10px] bg-rose-50 text-rose-600 font-bold px-2 py-0.5 rounded-full uppercase">Khách
                Hàng</span>
            </div>

            <a href="javascript:void(0)" onclick="openMyOrdersModal(); toggleUserDropdown(false);"
              class="flex items-center space-x-2 px-4 py-2.5 text-xs text-stone-700 hover:bg-stone-50 hover:text-rose-600 transition">
              <i class="ph ph-clock-counter-clockwise text-base text-stone-400"></i>
              <span>Lịch Sử Đơn Hàng</span>
            </a>

            <a href="javascript:void(0)" onclick="openSocialAccountsModal(); toggleUserDropdown(false);"
              class="flex items-center space-x-2 px-4 py-2.5 text-xs text-stone-700 hover:bg-stone-50 hover:text-rose-600 transition">
              <i class="ph ph-link-simple text-base text-stone-400"></i>
              <span>Liên Kết Tài Khoản</span>
            </a>

            <!-- Link Admin Portal (Chỉ hiện khi là Admin/Staff) -->
            <a id="dropdownAdminLink" href="admin/index.php" target="_blank"
              class="hidden flex items-center space-x-2 px-4 py-2.5 text-xs text-rose-600 hover:bg-rose-50 font-semibold transition">
              <i class="ph ph-gear text-base"></i>
              <span>Vào Trang Quản Trị</span>
            </a>

            <div class="border-t border-stone-100 mt-1 pt-1">
              <button onclick="handleCustomerLogout()"
                class="w-full text-left flex items-center space-x-2 px-4 py-2 text-xs text-stone-600 hover:text-rose-600 hover:bg-stone-50 transition">
                <i class="ph ph-sign-out text-base text-stone-400"></i>
                <span>Đăng Xuất</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Giỏ hàng -->
        <button onclick="toggleCartDrawer(true)" aria-label="Mở giỏ hàng"
          class="relative flex items-center space-x-1.5 sm:space-x-2 bg-rose-600 hover:bg-rose-700 text-white px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl font-semibold text-xs shadow-md shadow-rose-600/20 transition-all hover:scale-105 shrink-0">
          <i class="ph ph-shopping-bag text-base sm:text-lg"></i>
          <span class="hidden sm:inline">Giỏ Hàng</span>
          <span
            class="cart-badge hidden bg-white text-rose-600 text-[11px] font-extrabold px-1.5 py-0.2 rounded-full shadow">0</span>
        </button>
      </div>
    </div>

    <!-- Thanh tìm kiếm nhanh trên Mobile -->
    <div class="md:hidden pb-2.5">
      <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-stone-400">
          <i class="ph ph-magnifying-glass text-base leading-none"></i>
        </span>
        <input type="search" id="mobileSearchInput" placeholder="Tìm hoa khai trương, hồng đỏ, lan hồ điệp..."
          class="w-full bg-stone-100 focus:bg-white text-xs text-stone-800 pl-9 pr-3.5 py-2 rounded-full border border-stone-200 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 focus:outline-none transition" />
      </div>
    </div>
  </div>

  <!-- Menu điều hướng Mobile (Hamburger Panel) -->
  <div id="mobileMenuPanel" class="hidden md:hidden border-t border-stone-200 bg-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 py-3 space-y-3 text-xs">
      <div class="grid grid-cols-2 gap-1.5">
        <a href="index.php?category=sinh-nhat#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('sinh-nhat','Hoa Sinh Nhật Tươi Sắc');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Hoa Sinh Nhật</a>
        <a href="index.php?category=khai-truong#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('khai-truong','Hoa Khai Trương Hồng Phát');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Hoa Khai Trương</a>
        <a href="index.php?category=tinh-yeu#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('tinh-yeu','Hoa Tình Yêu Lãng Mạn');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Hoa Tình Yêu</a>
        <a href="index.php?category=lan-ho-diep#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('lan-ho-diep','Chậu Lan Hồ Điệp Sang Trọng');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Lan Hồ Điệp</a>
        <a href="index.php?category=tot-nghiep#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('tot-nghiep','Hoa Chúc Mừng Tốt Nghiệp');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Hoa Tốt Nghiệp</a>
        <a href="index.php?category=chia-buon#productsSection"
          onclick="if(document.getElementById('productsGrid')){event.preventDefault();navFilterCategory('chia-buon','Hoa Tang Lễ &amp; Chia Buồn');toggleMobileMenu(false);}"
          class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-rose-50 hover:text-rose-700 font-semibold text-stone-700 transition">Hoa Tang Lễ</a>
      </div>
      <div class="pt-2 border-t border-stone-100 grid grid-cols-2 gap-2">
        <a href="custom-order.php" class="col-span-2 flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-rose-600 text-white font-bold shadow-xs">
          <i class="ph ph-sparkle text-sm"></i><span>Đặt hoa theo yêu cầu</span>
        </a>
        <a href="news.html" class="flex items-center gap-1.5 px-3 py-2 rounded-xl border border-amber-200/80 bg-[#FFFDF9] font-bold text-stone-800">
          <i class="ph ph-newspaper text-rose-600 text-sm"></i><span>Tin tức hoa</span>
        </a>
        <a href="contact.php" class="flex items-center gap-1.5 px-3 py-2 rounded-xl border border-stone-200 bg-[#FFFDF9] font-bold text-stone-800">
          <i class="ph ph-envelope-simple text-rose-600 text-sm"></i><span>Liên hệ</span>
        </a>
        <button type="button" onclick="toggleMobileMenu(false); openOrderTracking();"
          class="flex items-center gap-1.5 px-3 py-2 rounded-xl border border-stone-200 bg-white font-semibold text-stone-700">
          <i class="ph ph-package text-rose-600 text-sm"></i><span>Tra Cứu Đơn</span>
        </button>
        <button type="button" onclick="toggleMobileMenu(false); document.getElementById('bloomora-chat-btn')?.click();"
          class="flex items-center gap-1.5 px-3 py-2 rounded-xl border border-rose-200 bg-rose-50 font-bold text-rose-700">
          <i class="ph ph-chat-circle-text text-sm"></i><span>Tư Vấn AI</span>
        </button>
      </div>
    </div>
  </div>
</header>