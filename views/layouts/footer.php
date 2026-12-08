<?php
require_once __DIR__ . '/../../core/bootstrap.php';
$__bloomoraFooterStore = bloomora_get_store_info();
$__fEsc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
  <!-- ================= FOOTER THUẦN VIỆT CHI TIẾT ================= -->
  <footer class="bg-stone-900 text-stone-300 pt-16 pb-12 border-t border-stone-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 mb-12">

        <!-- Cột 1 & 2: Về Bloomora -->
        <div class="lg:col-span-2 space-y-4">
          <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center text-xl">
              <i class="ph ph-flower-lotus"></i>
            </div>
            <span class="font-serif-title text-xl font-bold text-white tracking-wide"><?= $__fEsc($__bloomoraFooterStore['store_name']) ?></span>
          </div>
          <p class="text-xs text-stone-400 leading-relaxed max-w-sm">
            Nền tảng thương mại điện tử hoa tươi cao cấp. Kết nối tình cảm, mang niềm vui và vượng khí
            từ Đắk Lắk đến hàng triệu gia đình và doanh nghiệp trên toàn quốc.
          </p>
          <div class="text-xs text-stone-400 space-y-2">
            <p><i class="ph ph-map-pin text-stone-400 mr-2"></i> <strong>Cửa hàng chính:</strong> <?= $__fEsc($__bloomoraFooterStore['store_address']) ?></p>
            <p><i class="ph ph-clock text-stone-400 mr-2"></i> <strong>Giờ mở cửa:</strong> <?= $__fEsc($__bloomoraFooterStore['store_opening_hours']) ?></p>
            <p><i class="ph ph-envelope-simple text-stone-400 mr-2"></i> <strong>Email:</strong> <?= $__fEsc($__bloomoraFooterStore['store_email']) ?></p>
          </div>
        </div>

        <!-- Cột 3: Dịch vụ hoa tươi -->
        <div class="space-y-3">
          <h4 class="text-sm font-bold text-white uppercase tracking-wider">Danh Mục Hoa</h4>
          <ul class="text-xs text-stone-400 space-y-2">
            <li><a href="javascript:void(0)" onclick="setCategory('khai-truong')"
                class="hover:text-rose-400 transition">Hoa Khai Trương</a></li>
            <li><a href="javascript:void(0)" onclick="setCategory('sinh-nhat')"
                class="hover:text-rose-400 transition">Hoa Chúc Mừng Sinh Nhật</a></li>
            <li><a href="javascript:void(0)" onclick="setCategory('tinh-yeu')" class="hover:text-rose-400 transition">Bó
                Hoa Tình Yêu / Cầu Hôn</a></li>
            <li><a href="javascript:void(0)" onclick="setCategory('lan-ho-diep')"
                class="hover:text-rose-400 transition">Lan Hồ Điệp Hoàng Gia</a></li>
            <li><a href="javascript:void(0)" onclick="setCategory('chia-buon')"
                class="hover:text-rose-400 transition">Hoa Tang Lễ / Viếng Phân Ưu</a></li>
          </ul>
        </div>

        <!-- Cột 4: Hỗ trợ khách hàng -->
        <div class="space-y-3">
          <h4 class="text-sm font-bold text-white uppercase tracking-wider">Chính Sách & Hỗ Trợ</h4>
          <ul class="text-xs text-stone-400 space-y-2">
            <li><a href="contact.php" class="hover:text-rose-400 transition font-semibold text-stone-200">Liên hệ &amp; Gửi góp ý</a></li>
            <li><a href="javascript:void(0)" onclick="openOrderTracking()" class="hover:text-rose-400 transition">Tra
                cứu trạng thái đơn hoa</a></li>
            <li><a href="javascript:void(0)" class="hover:text-rose-400 transition">Chính sách giao hỏa tốc 60 phút</a>
            </li>
            <li><a href="javascript:void(0)" class="hover:text-rose-400 transition">Chính sách hoàn tiền & đổi mới
                100%</a></li>
            <li><a href="javascript:void(0)" class="hover:text-rose-400 transition">Hướng dẫn thanh toán VietQR /
                MoMo</a></li>
            <li><a href="javascript:void(0)" class="hover:text-rose-400 transition">Xuất hóa đơn điện tử VAT Doanh
                nghiệp</a></li>
          </ul>
        </div>

        <!-- Cột 5: Kết nối & Thanh toán -->
        <div class="space-y-3">
          <h4 class="text-sm font-bold text-white uppercase tracking-wider">Tổng Đài Phục Vụ</h4>
          <div class="bg-stone-800 p-3.5 rounded-2xl border border-stone-700/80">
            <span class="text-[11px] text-stone-400 block">Hotline 24/7 (Miễn phí cước)</span>
            <a href="tel:19006868" class="text-lg font-bold text-rose-500 hover:underline block font-mono">1900 6868</a>
            <span class="text-[11px] text-stone-400 block mt-1">Zalo Hỗ Trợ Nhanh:</span>
            <a href="https://zalo.me/0908123456" target="_blank"
              class="text-sm font-bold text-sky-400 hover:underline font-mono">0908 123 456</a>
          </div>

          <div class="pt-2">
            <span class="text-[11px] text-stone-400 block mb-1.5">Chấp nhận thanh toán:</span>
            <div class="flex items-center space-x-2 text-stone-400 text-xs font-semibold">
              <span class="bg-stone-800 px-2 py-1 rounded border border-stone-700">VietQR</span>
              <span class="bg-stone-800 px-2 py-1 rounded border border-stone-700">MoMo</span>
              <span class="bg-stone-800 px-2 py-1 rounded border border-stone-700">Visa</span>
              <span class="bg-stone-800 px-2 py-1 rounded border border-stone-700">COD</span>
            </div>
          </div>
        </div>

      </div>

      <div
        class="border-t border-stone-800 pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-stone-500 gap-4">
        <p>© 2026 <?= $__fEsc($__bloomoraFooterStore['store_name']) ?>. Bản quyền đã được đăng ký. Cung cấp dịch vụ hoa tươi thuần Việt chất lượng cao.</p>
        <p class="text-stone-400">Thiết kế &amp; phát triển dành riêng cho người Việt</p>
      </div>
    </div>
  </footer>

  <!-- ================= FLOATING ACTION BUTTONS THUẦN VIỆT ================= -->
  <!-- Nút Chat AI, Chat Zalo & Hotline Rung Lắc (Thiết kế tròn tinh gọn, tự động ẩn khi mở Giỏ hàng hoặc Modal) -->
  <div id="floatingActionsGroup"
    class="fixed bottom-5 right-5 z-30 flex flex-col space-y-3 items-end transition-all duration-300">

    <!-- Nút Chat AI Bloomora -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Trợ lý AI Bloomora 24/7
      </span>
      <button id="bloomora-chat-btn"
        aria-label="Mở Trợ lý AI Bloomora"
        class="bloomora-chat-launcher w-12 h-12 rounded-full bg-gradient-to-r from-rose-600 to-rose-700 text-white shadow-xl hover:shadow-rose-600/40 flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/30"
        title="Trợ lý AI tư vấn hoa 24/7">
        <i class="ph ph-chat-circle-dots text-xl"></i>
      </button>
    </div>

    <!-- Nút Chat Zalo -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Tư vấn Zalo 24/7
      </span>
      <a href="https://zalo.me/0908123456" target="_blank"
        class="zalo-ring w-11 h-11 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-xl flex items-center justify-center text-sm font-black transition-all duration-300 hover:scale-110 border border-white/20"
        title="Chat tư vấn Zalo 24/7">
        Z
      </a>
    </div>

    <!-- Nút Hotline Gọi Ngay -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Hotline: 0908 123 456
      </span>
      <a href="tel:0908123456"
        class="pulse-ring phone-shake w-11 h-11 rounded-full bg-rose-600 hover:bg-rose-700 text-white shadow-xl flex items-center justify-center text-lg transition-all duration-300 hover:scale-110 border border-white/20"
        title="Gọi Hotline đặt hoa nhanh">
        <i class="ph ph-phone-call"></i>
      </a>
    </div>

  </div>

  <!-- Modular JavaScript Architecture (v3.5) -->
  <script src="assets/js/core/data.js?v=3.8"></script>
  <script src="assets/js/core/state.js?v=4.0"></script>
  <script src="assets/js/modules/catalog.js?v=4.1"></script>
  <script src="assets/js/modules/product_detail.js?v=4.1"></script>
  <script src="assets/js/modules/reviews.js?v=3.8"></script>
  <script src="assets/js/modules/cart_checkout.js?v=3.8"></script>
  <script src="assets/js/modules/auth_orders.js?v=3.8"></script>
  <script src="assets/js/pages/home.js?v=3.8"></script>
  <script src="assets/js/modules/chatbot.js?v=4.0"></script>
</body>

</html>