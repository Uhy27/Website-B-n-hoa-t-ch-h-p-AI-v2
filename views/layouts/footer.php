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
            <li><a href="index.php?category=khai-truong#productsSection"
                onclick="if(document.getElementById('productsGrid')){event.preventDefault();setCategory('khai-truong',true);}"
                class="hover:text-rose-400 transition">Hoa Khai Trương</a></li>
            <li><a href="index.php?category=sinh-nhat#productsSection"
                onclick="if(document.getElementById('productsGrid')){event.preventDefault();setCategory('sinh-nhat',true);}"
                class="hover:text-rose-400 transition">Hoa Chúc Mừng Sinh Nhật</a></li>
            <li><a href="index.php?category=tinh-yeu#productsSection"
                onclick="if(document.getElementById('productsGrid')){event.preventDefault();setCategory('tinh-yeu',true);}"
                class="hover:text-rose-400 transition">Bó Hoa Tình Yêu / Cầu Hôn</a></li>
            <li><a href="index.php?category=lan-ho-diep#productsSection"
                onclick="if(document.getElementById('productsGrid')){event.preventDefault();setCategory('lan-ho-diep',true);}"
                class="hover:text-rose-400 transition">Lan Hồ Điệp Hoàng Gia</a></li>
            <li><a href="index.php?category=chia-buon#productsSection"
                onclick="if(document.getElementById('productsGrid')){event.preventDefault();setCategory('chia-buon',true);}"
                class="hover:text-rose-400 transition">Hoa Tang Lễ / Viếng Phân Ưu</a></li>
          </ul>
        </div>

        <!-- Cột 4: Hỗ trợ khách hàng -->
        <div class="space-y-3">
          <h4 class="text-sm font-bold text-white uppercase tracking-wider">Chính Sách &amp; Hỗ Trợ</h4>
          <ul class="text-xs text-stone-400 space-y-2">
            <li><a href="contact.php" class="hover:text-rose-400 transition">Liên hệ &amp; Gửi góp ý</a></li>
            <li><a href="news.html" class="hover:text-rose-400 transition">Tin tức &amp; Kiến thức hoa</a></li>
            <li><button type="button" onclick="openOrderTracking()" class="text-left hover:text-rose-400 transition">Tra
                cứu trạng thái đơn hoa</button></li>
            <li><button type="button" onclick="openPolicyModal('delivery')" class="text-left hover:text-rose-400 transition">Chính sách giao hỏa tốc 60 phút</button></li>
            <li><button type="button" onclick="openPolicyModal('refund')" class="text-left hover:text-rose-400 transition">Chính sách hoàn tiền &amp; đổi mới 100%</button></li>
            <li><button type="button" onclick="openPolicyModal('payment')" class="text-left hover:text-rose-400 transition">Hướng dẫn thanh toán VietQR / MoMo</button></li>
            <li><button type="button" onclick="openPolicyModal('vat')" class="text-left hover:text-rose-400 transition">Xuất hóa đơn điện tử VAT Doanh nghiệp</button></li>
          </ul>
        </div>

        <!-- Cột 5: Kết nối & Thanh toán -->
        <div class="space-y-3">
          <h4 class="text-sm font-bold text-white uppercase tracking-wider">Tổng Đài Phục Vụ</h4>
          <div class="bg-stone-800 p-3.5 rounded-2xl border border-stone-700/80">
            <span class="text-[11px] text-stone-400 block">Hotline 24/7 (Miễn phí cước)</span>
            <a href="tel:<?= $__fEsc($__bloomoraFooterStore['hotline_tel']) ?>" class="text-lg font-bold text-rose-500 hover:underline block font-mono"><?= $__fEsc($__bloomoraFooterStore['hotline_primary']) ?></a>
            <span class="text-[11px] text-stone-400 block mt-1">Zalo Hỗ Trợ Nhanh:</span>
            <a href="<?= $__fEsc($__bloomoraFooterStore['zalo_url']) ?>" target="_blank" rel="noopener noreferrer"
              class="text-sm font-bold text-sky-400 hover:underline font-mono"><?= $__fEsc($__bloomoraFooterStore['zalo_phone']) ?></a>
          </div>

          <div class="pt-2">
            <span class="text-[11px] text-stone-400 block mb-1.5">Chấp nhận thanh toán:</span>
            <div class="flex flex-wrap items-center gap-1.5 text-stone-300 text-xs font-semibold">
              <button type="button" onclick="openPolicyModal('payment')" class="bg-stone-800 hover:border-rose-500 hover:text-white px-2 py-1 rounded border border-stone-700 transition">VietQR</button>
              <button type="button" onclick="openPolicyModal('payment')" class="bg-stone-800 hover:border-rose-500 hover:text-white px-2 py-1 rounded border border-stone-700 transition">MoMo</button>
              <button type="button" onclick="openPolicyModal('payment')" class="bg-stone-800 hover:border-rose-500 hover:text-white px-2 py-1 rounded border border-stone-700 transition">VNPay</button>
              <button type="button" onclick="openPolicyModal('payment')" class="bg-stone-800 hover:border-rose-500 hover:text-white px-2 py-1 rounded border border-stone-700 transition">COD</button>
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

  <!-- ================= MODAL CHÍNH SÁCH & HỖ TRỢ ================= -->
  <div id="policyInfoModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop"
    onclick="if(event.target===this) closePolicyModal()">
    <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-stone-200 overflow-hidden">
      <div class="flex items-center justify-between px-6 py-4 bg-stone-50 border-b border-stone-200">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
            <i id="policyModalIcon" class="ph ph-shield-check text-lg"></i>
          </div>
          <h3 id="policyModalTitle" class="font-serif-title text-base sm:text-lg font-bold text-stone-900 truncate">Chính Sách Bloomora</h3>
        </div>
        <button type="button" onclick="closePolicyModal()" aria-label="Đóng"
          class="w-8 h-8 rounded-full bg-stone-200/70 hover:bg-stone-200 text-stone-600 flex items-center justify-center transition shrink-0">
          <i class="ph ph-x text-base"></i>
        </button>
      </div>
      <div id="policyModalBody" class="px-6 py-5 text-xs sm:text-sm text-stone-700 space-y-3 max-h-[65vh] overflow-y-auto leading-relaxed"></div>
      <div class="px-6 py-3.5 bg-stone-50 border-t border-stone-200 flex flex-wrap items-center justify-between gap-2 text-xs">
        <a href="tel:<?= $__fEsc($__bloomoraFooterStore['hotline_tel']) ?>" class="inline-flex items-center gap-1.5 font-bold text-rose-700 hover:underline">
          <i class="ph ph-phone-call"></i><span>Hotline: <?= $__fEsc($__bloomoraFooterStore['hotline_primary']) ?></span>
        </a>
        <div class="flex items-center gap-2">
          <a href="contact.php" class="px-3.5 py-2 rounded-xl bg-white border border-stone-300 hover:border-rose-400 text-stone-700 font-semibold transition">Liên hệ hỗ trợ</a>
          <button type="button" onclick="closePolicyModal()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition">Đã hiểu</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= FLOATING ACTION BUTTONS THUẦN VIỆT ================= -->
  <div id="floatingActionsGroup"
    class="fixed bottom-3 right-3 sm:bottom-5 sm:right-5 z-30 flex flex-col space-y-2 sm:space-y-3 items-end transition-all duration-300">

    <!-- Nút Chat AI Bloomora -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Trợ lý AI Bloomora 24/7
      </span>
      <button id="bloomora-chat-btn"
        aria-label="Mở Trợ lý AI Bloomora"
        class="bloomora-chat-launcher w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-gradient-to-r from-rose-600 to-rose-700 text-white shadow-xl hover:shadow-rose-600/40 flex items-center justify-center transition-all duration-300 hover:scale-110 border border-white/30"
        title="Trợ lý AI tư vấn hoa 24/7">
        <i class="ph ph-chat-circle-dots text-lg sm:text-xl"></i>
      </button>
    </div>

    <!-- Nút Chat Zalo -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Tư vấn Zalo: <?= $__fEsc($__bloomoraFooterStore['zalo_phone']) ?>
      </span>
      <a href="<?= $__fEsc($__bloomoraFooterStore['zalo_url']) ?>" target="_blank" rel="noopener noreferrer"
        class="zalo-ring w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-xl flex items-center justify-center text-sm font-black transition-all duration-300 hover:scale-110 border border-white/20"
        title="Chat tư vấn Zalo 24/7">
        Z
      </a>
    </div>

    <!-- Nút Hotline Gọi Ngay -->
    <div class="relative group flex items-center">
      <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap bg-stone-900/90 text-white text-xs font-semibold px-3 py-1.5 rounded-xl opacity-0 group-hover:opacity-100 transition-opacity duration-200 shadow-xl border border-white/10">
        Hotline: <?= $__fEsc($__bloomoraFooterStore['hotline_primary']) ?>
      </span>
      <a href="tel:<?= $__fEsc($__bloomoraFooterStore['hotline_tel']) ?>"
        class="pulse-ring phone-shake w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-rose-600 hover:bg-rose-700 text-white shadow-xl flex items-center justify-center text-base sm:text-lg transition-all duration-300 hover:scale-110 border border-white/20"
        title="Gọi Hotline đặt hoa nhanh">
        <i class="ph ph-phone-call"></i>
      </a>
    </div>

  </div>

  <script>
    (function () {
      const S = <?= json_encode([
        'addr'    => $__fEsc($__bloomoraFooterStore['store_address']),
        'hours'   => $__fEsc($__bloomoraFooterStore['store_opening_hours']),
        'zalo'    => $__fEsc($__bloomoraFooterStore['zalo_phone']),
        'hotline' => $__fEsc($__bloomoraFooterStore['hotline_primary']),
        'email'   => $__fEsc($__bloomoraFooterStore['store_email']),
      ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      const POLICIES = {
        delivery: {
          icon: 'ph-lightning',
          title: 'Chính Sách Giao Hỏa Tốc 60 Phút',
          items: [
            'Giao nhanh 60–90 phút nội thành ' + S.addr + ' và điện hoa đối tác 63 tỉnh thành.',
            'Chụp ảnh sản phẩm thực tế gửi duyệt qua Zalo/Hotline trước khi giao.',
            'Miễn phí băng rôn in chữ vi tính và thiệp chúc mừng theo yêu cầu.',
            'Giờ phục vụ: ' + S.hours + '.'
          ]
        },
        refund: {
          icon: 'ph-arrows-clockwise',
          title: 'Chính Sách Hoàn Tiền & Đổi Mới 100%',
          items: [
            'Đổi mới miễn phí hoặc hoàn tiền 100% nếu hoa bị dập nát, héo úa hoặc không đúng mẫu cam kết khi nhận.',
            'Vui lòng chụp ảnh thực tế trong vòng 2 giờ kể từ lúc nhận hoa và gửi về Zalo ' + S.zalo + ' hoặc Hotline ' + S.hotline + '.',
            'Hoàn tiền chuyển khoản được xử lý trong 24 giờ làm việc.'
          ]
        },
        payment: {
          icon: 'ph-credit-card',
          title: 'Hướng Dẫn Thanh Toán VietQR / MoMo / VNPay / COD',
          items: [
            '<strong>VietQR (Chuyển khoản ngân hàng):</strong> Quét mã QR tự động sinh theo mã đơn hàng, xác nhận tức thì.',
            '<strong>Ví MoMo &amp; VNPay:</strong> Hỗ trợ thanh toán online an toàn qua cổng liên kết ngay tại bước Đặt hàng.',
            '<strong>COD (Tiền mặt):</strong> Thanh toán khi nhận hoa đối với đơn giao trực tiếp nội thành.'
          ]
        },
        vat: {
          icon: 'ph-receipt',
          title: 'Xuất Hóa Đơn Điện Tử VAT Doanh Nghiệp',
          items: [
            'Bloomora hỗ trợ xuất hóa đơn VAT điện tử hợp lệ cho đơn hàng cá nhân và doanh nghiệp.',
            'Quý khách ghi chú Tên công ty, Mã số thuế, Địa chỉ và Email nhận hóa đơn khi đặt hàng hoặc gửi về ' + S.email + '.',
            'Hóa đơn điện tử được phát hành trong vòng 1–2 ngày làm việc sau khi hoàn tất giao hoa.'
          ]
        }
      };

      window.openPolicyModal = function (key) {
        const data = POLICIES[key];
        const modal = document.getElementById('policyInfoModal');
        if (!data || !modal) return;
        const iconEl = document.getElementById('policyModalIcon');
        const titleEl = document.getElementById('policyModalTitle');
        const bodyEl = document.getElementById('policyModalBody');
        if (iconEl) iconEl.className = 'ph ' + data.icon + ' text-lg';
        if (titleEl) titleEl.textContent = data.title;
        if (bodyEl) {
          bodyEl.innerHTML = '<ul class="space-y-2.5">' + data.items.map(function (t) {
            return '<li class="flex items-start gap-2"><i class="ph-fill ph-check-circle text-rose-600 mt-0.5 shrink-0"></i><span>' + t + '</span></li>';
          }).join('') + '</ul>';
        }
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (typeof updateFloatingActionsVisibility === 'function') updateFloatingActionsVisibility();
      };

      window.closePolicyModal = function () {
        const modal = document.getElementById('policyInfoModal');
        if (!modal || modal.classList.contains('hidden')) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (typeof updateFloatingActionsVisibility === 'function') updateFloatingActionsVisibility();
      };

      window.toggleMobileMenu = function (force) {
        const panel = document.getElementById('mobileMenuPanel');
        const btn = document.getElementById('mobileMenuToggleBtn');
        if (!panel) return;
        const shouldOpen = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !shouldOpen);
        if (btn) btn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
      };
    })();
  </script>

  <!-- Modular JavaScript Architecture (v4.2) -->
  <script src="assets/js/core/data.js?v=4.2"></script>
  <script src="assets/js/core/state.js?v=4.2"></script>
  <script src="assets/js/modules/catalog.js?v=4.3"></script>
  <script src="assets/js/modules/product_detail.js?v=4.3"></script>
  <script src="assets/js/modules/reviews.js?v=4.2"></script>
  <script src="assets/js/modules/cart_checkout.js?v=4.3"></script>
  <script src="assets/js/modules/auth_orders.js?v=4.2"></script>
  <script src="assets/js/pages/home.js?v=4.2"></script>
  <script src="assets/js/modules/chatbot.js?v=4.2"></script>
</body>

</html>