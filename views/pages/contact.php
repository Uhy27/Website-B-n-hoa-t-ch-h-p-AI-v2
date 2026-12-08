<?php
declare(strict_types=1);
/**
 * Bloomora - Trang Thông Tin Liên Hệ (Contact Us)
 * Lấy thông tin cửa hàng thực tế từ DB và hỗ trợ khách hàng gửi yêu cầu trực tiếp về Gmail Bloomora.
 */
require_once __DIR__ . '/../../core/bootstrap.php';

init_secure_session();
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$contactService = new ContactService();
$storeInfo      = $contactService->getPublicStoreInfo();
$csrfToken      = $contactService->getCsrfToken();

$prefillName  = '';
$prefillEmail = '';
$prefillPhone = '';
if (!empty($_SESSION['user_id'])) {
    try {
        $pdo = getDBConnection();
        $st = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE id = :id LIMIT 1");
        $st->execute([':id' => (int)$_SESSION['user_id']]);
        if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
            $prefillName  = (string)$u['full_name'];
            $prefillEmail = (string)$u['email'];
            $prefillPhone = (string)($u['phone'] ?? '');
        }
    } catch (Throwable $e) {
    }
}

$esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$hotlineTel = preg_replace('/[^0-9+]/', '', explode('-', (string)$storeInfo['store_hotline'])[0]) ?: '19006868';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
  <title>Liên Hệ | <?= $esc($storeInfo['store_name']) ?></title>
  <meta name="description" content="Liên hệ với <?= $esc($storeInfo['store_name']) ?> để được tư vấn đặt hoa, hỗ trợ đơn hàng, góp ý dịch vụ." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/@phosphor-icons/web"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ["'Be Vietnam Pro'", '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
            serif: ["'Playfair Display'", "'Be Vietnam Pro'", 'Georgia', 'serif'],
          }
        }
      }
    }
  </script>
  <link rel="stylesheet" href="assets/css/base/variables.css?v=3.4" />
  <link rel="stylesheet" href="assets/css/pages/contact.css?v=3.4" />
</head>
<body class="bg-[#FFFDF9] text-stone-800 antialiased min-h-screen flex flex-col">

  <!-- HEADER ĐỒNG BỘ BLOOMORA -->
  <header class="sticky top-0 z-40 bg-[#FFFDF9]/95 backdrop-blur border-b border-stone-200/80 shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
      <a href="index.php" class="flex items-center space-x-3 group">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-rose-700 to-rose-500 flex items-center justify-center text-white shadow-md shadow-rose-600/25">
          <i class="ph ph-flower-lotus text-2xl"></i>
        </div>
        <div>
          <div class="font-serif-title text-xl sm:text-2xl font-bold tracking-tight text-stone-900 group-hover:text-rose-600 transition">BLOOMORA</div>
          <div class="text-[10px] uppercase tracking-widest text-amber-700 font-semibold -mt-0.5">TIỆM HOA TƯƠI TRỰC TUYẾN</div>
        </div>
      </a>

      <nav class="flex items-center gap-1.5 sm:gap-3 text-xs font-semibold">
        <a href="index.php" class="px-3.5 py-2 rounded-xl text-stone-600 hover:text-rose-700 hover:bg-rose-50 transition flex items-center gap-1.5">
          <i class="ph ph-storefront text-base"></i>
          <span>Cửa Hàng Hoa</span>
        </a>
        <a href="news.html" class="px-3.5 py-2 rounded-xl text-stone-600 hover:text-rose-700 hover:bg-rose-50 transition hidden sm:flex items-center gap-1.5">
          <i class="ph ph-newspaper text-base"></i>
          <span>Tin tức hoa</span>
        </a>
        <a href="contact.php" class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200/80 flex items-center gap-1.5">
          <i class="ph ph-envelope-simple text-base"></i>
          <span>Liên Hệ</span>
        </a>
      </nav>
    </div>
  </header>

  <main class="flex-1">
    <!-- HERO -->
    <section class="contact-hero-bg border-b border-amber-100/80">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
        <div class="max-w-2xl space-y-3">
          <span class="inline-block px-3.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold uppercase tracking-wider">
            Chăm Sóc Khách Hàng
          </span>
          <h1 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-bold text-stone-900 leading-tight">
            Kết Nối Cùng <span class="text-rose-700">Bloomora</span>
          </h1>
          <p class="text-stone-600 text-sm sm:text-base leading-relaxed">
            Mỗi bó hoa đều mang theo một câu chuyện trân quý. Nếu bạn cần tư vấn thiết kế hoa riêng, kiểm tra đơn hàng hay gửi góp ý dịch vụ, hãy nhắn tin trực tiếp cho đội ngũ Bloomora tại đây.
          </p>
        </div>
      </div>
    </section>

    <!-- NỘI DUNG CHÍNH: THÔNG TIN CỬA HÀNG + FORM LIÊN HỆ -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

        <!-- A. THÔNG TIN CỬA HÀNG -->
        <aside class="lg:col-span-5 space-y-6">
          <div class="bg-white rounded-3xl border border-stone-200/90 shadow-sm p-6 sm:p-7 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-stone-100">
              <div class="w-11 h-11 rounded-2xl bg-rose-50 border border-rose-100 text-rose-700 flex items-center justify-center text-xl">
                <i class="ph ph-flower-lotus"></i>
              </div>
              <div>
                <div class="text-[11px] uppercase tracking-widest text-amber-700 font-bold">Thông Tin Chính Thức</div>
                <h2 class="font-serif text-xl font-bold text-stone-900"><?= $esc($storeInfo['store_name']) ?></h2>
              </div>
            </div>

            <div class="space-y-4 text-sm">
              <?php if ($storeInfo['store_address'] !== ''): ?>
              <div class="flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-stone-50 border border-stone-200/80 text-rose-600 flex items-center justify-center shrink-0">
                  <i class="ph ph-map-pin text-lg"></i>
                </div>
                <div>
                  <div class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Địa chỉ cửa hàng</div>
                  <p class="text-stone-800 font-medium mt-0.5 leading-relaxed"><?= $esc($storeInfo['store_address']) ?></p>
                </div>
              </div>
              <?php endif; ?>

              <div class="flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-stone-50 border border-stone-200/80 text-rose-600 flex items-center justify-center shrink-0">
                  <i class="ph ph-phone-call text-lg"></i>
                </div>
                <div>
                  <div class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Số điện thoại / Hotline</div>
                  <a href="tel:<?= $esc($hotlineTel) ?>" class="text-stone-900 font-bold hover:text-rose-700 transition mt-0.5 inline-block">
                    <?= $esc($storeInfo['store_hotline']) ?>
                  </a>
                </div>
              </div>

              <?php if ($storeInfo['store_email'] !== ''): ?>
              <div class="flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-stone-50 border border-stone-200/80 text-rose-600 flex items-center justify-center shrink-0">
                  <i class="ph ph-envelope-simple text-lg"></i>
                </div>
                <div>
                  <div class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Email liên hệ</div>
                  <a href="mailto:<?= $esc($storeInfo['store_email']) ?>" class="text-rose-700 font-semibold hover:underline mt-0.5 inline-block">
                    <?= $esc($storeInfo['store_email']) ?>
                  </a>
                </div>
              </div>
              <?php endif; ?>

              <div class="flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-stone-50 border border-stone-200/80 text-amber-600 flex items-center justify-center shrink-0">
                  <i class="ph ph-clock text-lg"></i>
                </div>
                <div>
                  <div class="text-xs font-semibold text-stone-400 uppercase tracking-wider">Giờ hoạt động</div>
                  <p class="text-stone-800 font-medium mt-0.5"><?= $esc($storeInfo['store_opening_hours']) ?></p>
                </div>
              </div>
            </div>

            <!-- Kênh hỗ trợ trực tuyến đã có trên Bloomora -->
            <div class="pt-4 border-t border-stone-100">
              <div class="text-xs font-semibold text-stone-500 mb-3">Kết nối nhanh qua kênh trực tuyến</div>
              <div class="flex flex-wrap gap-2.5">
                <a href="<?= $esc($storeInfo['zalo_url']) ?>" target="_blank" rel="noopener"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-bold transition">
                  <span class="w-5 h-5 rounded-full bg-sky-600 text-white flex items-center justify-center text-[11px] font-black">Z</span>
                  <span>Chat Zalo (<?= $esc($storeInfo['zalo_phone']) ?>)</span>
                </a>
                <a href="tel:<?= $esc($hotlineTel) ?>"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition">
                  <i class="ph ph-phone-call text-base text-rose-600"></i>
                  <span>Gọi Hotline Ngay</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Cam kết hỗ trợ -->
          <div class="bg-[#faf5ef] rounded-3xl border border-amber-200/70 p-6 space-y-3 text-xs text-stone-700">
            <div class="font-bold text-stone-900 text-sm">
              Cam Kết Phản Hồi Từ Bloomora
            </div>
            <ul class="space-y-2 leading-relaxed list-disc pl-4 text-stone-600">
              <li>Yêu cầu của bạn được chuyển thẳng tới Gmail bộ phận chăm sóc khách hàng Bloomora.</li>
              <li>Tư vấn hoa sự kiện, hoa cưới, đơn doanh nghiệp &amp; xuất hóa đơn VAT trong ngày.</li>
              <li>Bảo mật tuyệt đối thông tin cá nhân và mã đơn hàng của quý khách.</li>
            </ul>
          </div>
        </aside>

        <!-- B. FORM GỬI LIÊN HỆ -->
        <div class="lg:col-span-7">
          <div class="bg-white rounded-3xl border border-stone-200/90 shadow-sm p-6 sm:p-8">
            <div class="mb-6 pb-4 border-b border-stone-100">
              <h2 class="font-serif text-2xl font-bold text-stone-900">Gửi Thông Tin Liên Hệ</h2>
              <p class="text-xs sm:text-sm text-stone-500 mt-1">Vui lòng điền thông tin bên dưới, các mục có dấu <span class="text-rose-600 font-bold">*</span> là bắt buộc.</p>
            </div>

            <!-- Thông báo kết quả -->
            <div id="contactAlertBox" class="hidden mb-6 p-4 rounded-2xl border"></div>

            <form id="bloomoraContactForm" novalidate class="space-y-5 relative">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />

              <!-- Honeypot chống bot spam -->
              <div class="contact-honeypot-wrap" aria-hidden="true">
                <label for="contactWebsiteField">Website</label>
                <input type="text" id="contactWebsiteField" name="website" tabindex="-1" autocomplete="off" value="" />
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="contactFullName" class="block text-xs font-bold text-stone-700 mb-1.5">
                    Họ và tên <span class="text-rose-600">*</span>
                  </label>
                  <input type="text" id="contactFullName" name="full_name" maxlength="120" required
                    value="<?= $esc($prefillName) ?>"
                    placeholder="Nguyễn Minh Anh"
                    class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-full_name" class="contact-field-error"></p>
                </div>

                <div>
                  <label for="contactEmail" class="block text-xs font-bold text-stone-700 mb-1.5">
                    Email <span class="text-rose-600">*</span>
                  </label>
                  <input type="email" id="contactEmail" name="email" maxlength="160" required
                    value="<?= $esc($prefillEmail) ?>"
                    placeholder="ban@example.com"
                    class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-email" class="contact-field-error"></p>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="contactPhone" class="block text-xs font-bold text-stone-700 mb-1.5">
                    Số điện thoại <span class="text-stone-400 font-normal">(không bắt buộc)</span>
                  </label>
                  <input type="tel" id="contactPhone" name="phone" maxlength="30"
                    value="<?= $esc($prefillPhone) ?>"
                    placeholder="0908 123 456"
                    class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-phone" class="contact-field-error"></p>
                </div>

                <div>
                  <label for="contactOrderCode" class="block text-xs font-bold text-stone-700 mb-1.5">
                    Mã đơn hàng <span class="text-stone-400 font-normal">(không bắt buộc)</span>
                  </label>
                  <input type="text" id="contactOrderCode" name="order_code" maxlength="40"
                    placeholder="VD: BLM20261201"
                    class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm font-mono uppercase outline-none transition" />
                  <p id="err-order_code" class="contact-field-error"></p>
                </div>
              </div>

              <div>
                <label for="contactSubject" class="block text-xs font-bold text-stone-700 mb-1.5">
                  Chủ đề liên hệ <span class="text-rose-600">*</span>
                </label>
                <select id="contactSubject" name="subject" required
                  class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition">
                  <option value="">-- Chọn chủ đề bạn cần hỗ trợ --</option>
                  <?php foreach (ContactService::SUBJECT_OPTIONS as $opt): ?>
                  <option value="<?= $esc($opt) ?>"><?= $esc($opt) ?></option>
                  <?php endforeach; ?>
                </select>
                <p id="err-subject" class="contact-field-error"></p>
              </div>

              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label for="contactMessage" class="block text-xs font-bold text-stone-700">
                    Nội dung liên hệ <span class="text-rose-600">*</span>
                  </label>
                  <span id="contactCharCount" class="text-[11px] text-stone-400">0 / 2000 ký tự</span>
                </div>
                <textarea id="contactMessage" name="message" rows="5" maxlength="2000" required
                  placeholder="Mô tả chi tiết nhu cầu tư vấn hoa, câu hỏi về đơn hàng hoặc góp ý của bạn..."
                  class="w-full px-4 py-3 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition resize-y"></textarea>
                <p id="err-message" class="contact-field-error"></p>
              </div>

              <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-[11px] text-stone-500 flex items-center gap-1.5">
                  <i class="ph ph-lock-key text-emerald-600 text-sm"></i>
                  <span>Thông tin được mã hóa bảo mật &amp; gửi trực tiếp tới bộ phận hỗ trợ.</span>
                </p>
                <button type="submit" id="contactSubmitBtn"
                  class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl bg-gradient-to-r from-rose-700 to-rose-600 hover:from-rose-800 hover:to-rose-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold shadow-lg shadow-rose-600/25 transition-all cursor-pointer">
                  <i id="contactSubmitIcon" class="ph ph-paper-plane-tilt text-lg"></i>
                  <span id="contactSubmitText">Gửi liên hệ</span>
                </button>
              </div>
            </form>
          </div>
        </div>

      </div>
    </section>
  </main>

  <footer class="bg-stone-900 text-stone-300 py-8 border-t border-stone-800 text-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
      <div class="flex items-center gap-2">
        <i class="ph ph-flower-lotus text-rose-500 text-lg"></i>
        <span class="font-bold text-white tracking-wide"><?= $esc($storeInfo['store_name']) ?></span>
      </div>
      <div class="flex items-center gap-5 text-stone-400">
        <a href="index.php" class="hover:text-white transition">Trang chủ</a>
        <a href="news.html" class="hover:text-white transition">Tin tức hoa</a>
        <a href="contact.php" class="text-rose-400 font-semibold">Liên hệ</a>
      </div>
      <div class="text-stone-500">© 2026 Bloomora Florist</div>
    </div>
  </footer>

  <script src="assets/js/pages/contact.js?v=3.8"></script>
</body>
</html>
