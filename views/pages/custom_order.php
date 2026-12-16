<?php
declare(strict_types=1);
/**
 * Bloomora - Đặt Hoa Theo Yêu Cầu (Custom Flower Order)
 * Cho phép khách hàng đặt mẫu hoa thiết kế riêng, tải ảnh mẫu tham khảo,
 * nhận mã yêu cầu tra cứu & xem trạng thái + báo giá mới nhất nếu đã đăng nhập.
 */
require_once __DIR__ . '/../../core/bootstrap.php';

init_secure_session();
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$storeInfo = bloomora_get_store_info();
$csrfToken = csrf_token();
$isLoggedIn = !empty($_SESSION['user_id']);

$prefillName = '';
$prefillEmail = '';
$prefillPhone = '';
$prefillAddress = '';
if ($isLoggedIn) {
    try {
        $pdo = getDBConnection();
        $st = $pdo->prepare('SELECT full_name, email, phone, address FROM users WHERE id = :id LIMIT 1');
        $st->execute([':id' => (int)$_SESSION['user_id']]);
        if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
            $prefillName    = (string)$u['full_name'];
            $prefillEmail   = (string)$u['email'];
            $prefillPhone   = (string)($u['phone'] ?? '');
            $prefillAddress = (string)($u['address'] ?? '');
        }
    } catch (Throwable $ignore) {
    }
}

$esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$todayStr = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= $esc($csrfToken) ?>" />
  <title>Đặt Hoa Theo Yêu Cầu | <?= $esc($storeInfo['store_name']) ?></title>
  <meta name="description" content="Đặt thiết kế hoa tươi theo yêu cầu riêng tại <?= $esc($storeInfo['store_name']) ?>. Chọn loại hoa, kiểu dáng, ngân sách và gửi ảnh mẫu tham khảo." />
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
  <link rel="stylesheet" href="assets/css/base/variables.css?v=3.5" />
  <style>
    .cfo-field-error { color: #e11d48; font-size: 11px; margin-top: 4px; min-height: 15px; }
    .cfo-input-invalid { border-color: #e11d48 !important; background-color: #fff1f2 !important; }
  </style>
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
          <div class="font-serif text-xl sm:text-2xl font-bold tracking-tight text-stone-900 group-hover:text-rose-600 transition">BLOOMORA</div>
          <div class="text-[10px] uppercase tracking-widest text-amber-700 font-semibold -mt-0.5">TIỆM HOA TƯƠI TRỰC TUYẾN</div>
        </div>
      </a>

      <nav class="flex items-center gap-1.5 sm:gap-2.5 text-xs font-semibold">
        <a href="index.php" class="px-3 py-2 rounded-xl text-stone-600 hover:text-rose-700 hover:bg-rose-50 transition flex items-center gap-1.5">
          <i class="ph ph-storefront text-base"></i>
          <span class="hidden sm:inline">Cửa Hàng Hoa</span>
        </a>
        <a href="custom-order.php" class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200/80 flex items-center gap-1.5">
          <i class="ph ph-sparkle text-base"></i>
          <span>Đặt Hoa Theo Yêu Cầu</span>
        </a>
        <a href="news.html" class="px-3 py-2 rounded-xl text-stone-600 hover:text-rose-700 hover:bg-rose-50 transition hidden md:flex items-center gap-1.5">
          <i class="ph ph-newspaper text-base"></i>
          <span>Tin tức hoa</span>
        </a>
        <a href="contact.php" class="px-3 py-2 rounded-xl text-stone-600 hover:text-rose-700 hover:bg-rose-50 transition hidden sm:flex items-center gap-1.5">
          <i class="ph ph-envelope-simple text-base"></i>
          <span>Liên Hệ</span>
        </a>
      </nav>
    </div>
  </header>

  <main class="flex-1">
    <!-- HERO -->
    <section class="bg-gradient-to-br from-rose-50/80 via-[#FFFDF9] to-amber-50/50 border-b border-amber-100/80">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
        <div class="max-w-3xl space-y-3">
          <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-rose-100/80 border border-rose-200 text-rose-700 text-xs font-bold uppercase tracking-wider">
            <i class="ph ph-sparkle"></i>
            <span>Thiết Kế Hoa Độc Bản (Bespoke Floristry)</span>
          </span>
          <h1 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-bold text-stone-900 leading-tight">
            Đặt Hoa <span class="text-rose-700">Theo Yêu Cầu Riêng</span>
          </h1>
          <p class="text-stone-600 text-sm sm:text-base leading-relaxed">
            Bạn muốn một thiết kế không có sẵn trong danh mục? Hãy gửi ý tưởng, loại hoa, ngân sách và ảnh mẫu tham khảo. Đội ngũ Florist Bloomora sẽ tư vấn, báo giá chi tiết và chỉ thực hiện sau khi bạn xác nhận.
          </p>
        </div>
      </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- FORM ĐẶT HOA THEO YÊU CẦU -->
        <div class="lg:col-span-8">
          <div class="bg-white rounded-3xl border border-stone-200/90 shadow-sm p-6 sm:p-8">
            <div class="mb-6 pb-4 border-b border-stone-100 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="font-serif text-2xl font-bold text-stone-900">Thông Tin Yêu Cầu Thiết Kế Hoa</h2>
                <p class="text-xs text-stone-500 mt-1">Các trường đánh dấu <span class="text-rose-600 font-bold">*</span> là bắt buộc. Yêu cầu được lưu riêng biệt với đơn hàng có sẵn.</p>
              </div>
            </div>

            <!-- Thông báo kết quả / Mã yêu cầu -->
            <div id="cfoAlertBox" class="hidden mb-6 p-4 rounded-2xl border"></div>

            <form id="customFlowerOrderForm" novalidate enctype="multipart/form-data" class="space-y-5">
              <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>" />

              <!-- Nhóm 1: Thông tin người đặt -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label for="cfoName" class="block text-xs font-bold text-stone-700 mb-1.5">Họ và tên người đặt <span class="text-rose-600">*</span></label>
                  <input type="text" id="cfoName" name="customer_name" maxlength="120" required value="<?= $esc($prefillName) ?>" placeholder="Nguyễn Minh Anh"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-customer_name" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoPhone" class="block text-xs font-bold text-stone-700 mb-1.5">Số điện thoại liên hệ <span class="text-rose-600">*</span></label>
                  <input type="tel" id="cfoPhone" name="customer_phone" maxlength="30" required value="<?= $esc($prefillPhone) ?>" placeholder="0908 123 456"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-customer_phone" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoEmail" class="block text-xs font-bold text-stone-700 mb-1.5">Email <span class="text-rose-600">*</span></label>
                  <input type="email" id="cfoEmail" name="customer_email" maxlength="160" required value="<?= $esc($prefillEmail) ?>" placeholder="ban@example.com"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-customer_email" class="cfo-field-error"></p>
                </div>
              </div>

              <!-- Nhóm 2: Loại hoa, Kiểu thiết kế, Mục đích -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label for="cfoFlowerType" class="block text-xs font-bold text-stone-700 mb-1.5">Loại hoa mong muốn <span class="text-rose-600">*</span></label>
                  <select id="cfoFlowerType" name="flower_type" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition">
                    <option value="">-- Chọn loại hoa --</option>
                    <?php foreach (CustomFlowerOrderService::FLOWER_TYPES as $opt): ?>
                    <option value="<?= $esc($opt) ?>"><?= $esc($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <p id="err-flower_type" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoDesignStyle" class="block text-xs font-bold text-stone-700 mb-1.5">Kiểu thiết kế <span class="text-rose-600">*</span></label>
                  <select id="cfoDesignStyle" name="design_style" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition">
                    <option value="">-- Chọn kiểu thiết kế --</option>
                    <?php foreach (CustomFlowerOrderService::DESIGN_STYLES as $opt): ?>
                    <option value="<?= $esc($opt) ?>"><?= $esc($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <p id="err-design_style" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoOccasion" class="block text-xs font-bold text-stone-700 mb-1.5">Mục đích đặt hoa <span class="text-rose-600">*</span></label>
                  <select id="cfoOccasion" name="occasion" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition">
                    <option value="">-- Chọn dịp tặng --</option>
                    <?php foreach (CustomFlowerOrderService::OCCASIONS as $opt): ?>
                    <option value="<?= $esc($opt) ?>"><?= $esc($opt) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <p id="err-occasion" class="cfo-field-error"></p>
                </div>
              </div>

              <!-- Nhóm 3: Ngân sách, Số lượng, Ngày & Giờ nhận hoa -->
              <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                  <label for="cfoBudget" class="block text-xs font-bold text-stone-700 mb-1.5">Ngân sách dự kiến (VNĐ) <span class="text-rose-600">*</span></label>
                  <input type="number" id="cfoBudget" name="budget" min="50000" step="50000" required placeholder="800000"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm font-mono outline-none transition" />
                  <p id="err-budget" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoQuantity" class="block text-xs font-bold text-stone-700 mb-1.5">Số lượng <span class="text-rose-600">*</span></label>
                  <input type="number" id="cfoQuantity" name="quantity" min="1" max="100" required value="1"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm font-mono outline-none transition" />
                  <p id="err-quantity" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoDeliveryDate" class="block text-xs font-bold text-stone-700 mb-1.5">Ngày nhận hoa <span class="text-rose-600">*</span></label>
                  <input type="date" id="cfoDeliveryDate" name="delivery_date" min="<?= $esc($todayStr) ?>" required value="<?= $esc($todayStr) ?>"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                  <p id="err-delivery_date" class="cfo-field-error"></p>
                </div>

                <div>
                  <label for="cfoDeliveryTime" class="block text-xs font-bold text-stone-700 mb-1.5">Giờ nhận hoa <span class="text-rose-600">*</span></label>
                  <select id="cfoDeliveryTime" name="delivery_time" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition">
                    <option value="">-- Khung giờ --</option>
                    <option value="08:00 - 10:00">08:00 - 10:00</option>
                    <option value="10:00 - 12:00">10:00 - 12:00</option>
                    <option value="13:00 - 15:00">13:00 - 15:00</option>
                    <option value="15:00 - 17:00">15:00 - 17:00</option>
                    <option value="17:00 - 19:00">17:00 - 19:00</option>
                    <option value="19:00 - 21:00">19:00 - 21:00</option>
                  </select>
                  <p id="err-delivery_time" class="cfo-field-error"></p>
                </div>
              </div>

              <!-- Địa chỉ giao hàng -->
              <div>
                <label for="cfoAddress" class="block text-xs font-bold text-stone-700 mb-1.5">Địa chỉ giao hàng <span class="text-rose-600">*</span></label>
                <input type="text" id="cfoAddress" name="delivery_address" maxlength="255" required value="<?= $esc($prefillAddress) ?>" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố..."
                  class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition" />
                <p id="err-delivery_address" class="cfo-field-error"></p>
              </div>

              <!-- Mô tả chi tiết -->
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label for="cfoDescription" class="block text-xs font-bold text-stone-700">Mô tả chi tiết yêu cầu riêng <span class="text-rose-600">*</span></label>
                  <span id="cfoDescCount" class="text-[11px] text-stone-400">0 / 3000 ký tự</span>
                </div>
                <textarea id="cfoDescription" name="description" rows="4" maxlength="3000" required
                  placeholder="Mô tả tone màu chủ đạo, loại giấy gói, kích thước, nội dung thiệp/băng rôn hoặc phong cách bạn mong muốn..."
                  class="w-full px-3.5 py-3 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 text-sm outline-none transition resize-y"></textarea>
                <p id="err-description" class="cfo-field-error"></p>
              </div>

              <!-- Tải ảnh mẫu tham khảo -->
              <div>
                <label for="cfoRefImage" class="block text-xs font-bold text-stone-700 mb-1.5">
                  Hình ảnh mẫu tham khảo <span class="text-stone-400 font-normal">(JPG, PNG, WEBP — tối đa 5MB)</span>
                </label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 p-4 rounded-2xl border border-dashed border-stone-300 bg-stone-50/60">
                  <input type="file" id="cfoRefImage" name="reference_image" accept="image/jpeg,image/png,image/webp"
                    class="text-xs text-stone-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer" />
                  <div id="cfoImagePreviewWrap" class="hidden items-center gap-3">
                    <img id="cfoImagePreview" src="" alt="Xem trước ảnh mẫu" class="w-16 h-16 rounded-xl object-cover border border-stone-200 shadow-xs" />
                    <button type="button" id="cfoClearImageBtn" class="text-xs text-rose-600 hover:underline font-semibold">Gỡ ảnh</button>
                  </div>
                </div>
                <p id="err-reference_image" class="cfo-field-error"></p>
              </div>

              <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-t border-stone-100">
                <p class="text-[11px] text-stone-500 flex items-center gap-1.5">
                  <i class="ph ph-shield-check text-emerald-600 text-base"></i>
                  <span>Chỉ thực hiện sau khi bạn nhận &amp; xác nhận báo giá từ Bloomora.</span>
                </p>
                <button type="submit" id="cfoSubmitBtn"
                  class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl bg-gradient-to-r from-rose-700 to-rose-600 hover:from-rose-800 hover:to-rose-700 disabled:opacity-60 text-white text-sm font-bold shadow-lg shadow-rose-600/25 transition cursor-pointer">
                  <i id="cfoSubmitIcon" class="ph ph-paper-plane-tilt text-lg"></i>
                  <span id="cfoSubmitText">Gửi Yêu Cầu Đặt Hoa</span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- CỘT PHẢI: TRA CỨU MÃ & YÊU CẦU CỦA TÔI -->
        <aside class="lg:col-span-4 space-y-6">
          <!-- Tra cứu bằng mã yêu cầu -->
          <div class="bg-white rounded-3xl border border-stone-200/90 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2.5 pb-3 border-b border-stone-100">
              <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center">
                <i class="ph ph-magnifying-glass text-lg"></i>
              </div>
              <div>
                <h3 class="font-serif text-lg font-bold text-stone-900">Tra Cứu Yêu Cầu</h3>
                <p class="text-[11px] text-stone-400">Nhập mã yêu cầu &amp; SĐT đặt hoa</p>
              </div>
            </div>
            <form id="cfoLookupForm" class="space-y-3 text-xs">
              <input type="text" id="lookupCode" placeholder="Mã yêu cầu (VD: CF261216-AB12)" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 font-mono uppercase focus:bg-white focus:border-rose-500 outline-none" />
              <input type="tel" id="lookupPhone" placeholder="Số điện thoại đặt hoa" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50/50 focus:bg-white focus:border-rose-500 outline-none" />
              <button type="submit" class="w-full py-2.5 rounded-xl bg-stone-900 hover:bg-black text-white font-bold transition">
                Kiểm Tra Trạng Thái &amp; Báo Giá
              </button>
            </form>
            <div id="cfoLookupResult" class="hidden text-xs"></div>
          </div>

          <!-- Quy trình 4 bước -->
          <div class="bg-[#faf5ef] rounded-3xl border border-amber-200/70 p-6 space-y-3 text-xs text-stone-700">
            <div class="font-bold text-stone-900 text-sm flex items-center gap-2">
              <i class="ph ph-sparkle text-amber-600 text-base"></i>
              <span>Quy Trình Thiết Kế Hoa Riêng</span>
            </div>
            <ol class="space-y-2 list-decimal pl-4 text-stone-600 leading-relaxed">
              <li>Gửi yêu cầu kèm ngân sách &amp; ảnh mẫu tham khảo.</li>
              <li>Florist Bloomora tiếp nhận, tư vấn và gửi <strong>Báo giá</strong>.</li>
              <li>Bạn xem và <strong>Xác nhận báo giá</strong> trực tiếp trên tài khoản.</li>
              <li>Thực hiện cắm hoa, gửi ảnh duyệt &amp; giao đúng hẹn.</li>
            </ol>
          </div>
        </aside>
      </div>

      <!-- DANH SÁCH YÊU CẦU ĐẶT HOA CỦA TÔI (KHI ĐÃ ĐĂNG NHẬP) -->
      <section class="mt-10 bg-white rounded-3xl border border-stone-200/90 shadow-sm p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-stone-100 mb-5">
          <div>
            <h2 class="font-serif text-xl sm:text-2xl font-bold text-stone-900">Yêu Cầu Đặt Hoa Của Tôi</h2>
            <p class="text-xs text-stone-500 mt-0.5">Theo dõi trạng thái xử lý và báo giá mới nhất từ Bloomora</p>
          </div>
          <?php if ($isLoggedIn): ?>
          <button type="button" id="cfoRefreshMyBtn" class="px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition flex items-center gap-1.5">
            <i class="ph ph-arrows-clockwise"></i>
            <span>Làm mới</span>
          </button>
          <?php endif; ?>
        </div>

        <div id="cfoMyRequestsContainer">
          <?php if (!$isLoggedIn): ?>
          <div class="py-8 text-center text-sm text-stone-500">
            <p>Vui lòng <a href="index.php" class="text-rose-600 font-bold underline">đăng nhập tài khoản Bloomora</a> để xem danh sách và xác nhận báo giá cho các yêu cầu đặt hoa của bạn, hoặc dùng khung <strong>Tra Cứu Yêu Cầu</strong> ở phía trên.</p>
          </div>
          <?php else: ?>
          <div class="py-8 text-center text-xs text-stone-400">Đang tải danh sách yêu cầu của bạn...</div>
          <?php endif; ?>
        </div>
      </section>
    </section>
  </main>

  <footer class="bg-stone-900 text-stone-300 py-8 border-t border-stone-800 text-xs mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
      <div class="flex items-center gap-2">
        <i class="ph ph-flower-lotus text-rose-500 text-lg"></i>
        <span class="font-bold text-white tracking-wide"><?= $esc($storeInfo['store_name']) ?></span>
      </div>
      <div class="flex items-center gap-5 text-stone-400">
        <a href="index.php" class="hover:text-white transition">Trang chủ</a>
        <a href="custom-order.php" class="text-rose-400 font-semibold">Đặt hoa theo yêu cầu</a>
        <a href="contact.php" class="hover:text-white transition">Liên hệ</a>
      </div>
      <div class="text-stone-500">© 2026 Bloomora Florist</div>
    </div>
  </footer>

  <script>window.BLOOMORA_CFO_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>
  <script src="assets/js/pages/custom_order.js?v=1.0"></script>
</body>
</html>
