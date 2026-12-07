<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 3. VIEW: PAYMENTS ================= -->
      <section id="view-payments" class="hidden space-y-5">
        <!-- Trạng thái cấu hình cổng thanh toán -->
        <div id="payGatewayHealthBanner" class="bg-white rounded-2xl border border-stone-200 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
          <div class="flex items-center space-x-2 text-stone-600">
            <i class="ph ph-plugs-connected text-base text-rose-600"></i>
            <span class="font-bold text-stone-800">Trạng thái kết nối cổng thanh toán:</span>
          </div>
          <div id="payGatewayBadges" class="flex flex-wrap items-center gap-2 text-[11px] text-stone-500">
            Đang kiểm tra cấu hình...
          </div>
        </div>

        <!-- Thẻ thống kê tổng quan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block mb-1">Thực Thu Ròng (Net Paid)</span>
            <h3 id="payTotalCollected" class="text-2xl font-bold text-emerald-600 font-serif-title">-- ₫</h3>
            <span id="payCountPaid" class="text-[11px] text-emerald-700 font-medium">-- giao dịch thành công</span>
          </div>
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block mb-1">COD Chờ Thu & Đang Chờ TT</span>
            <h3 id="payPendingCod" class="text-2xl font-bold text-amber-600 font-serif-title">-- ₫</h3>
            <span id="payPendingMeta" class="text-[11px] text-amber-700">-- giao dịch đang chờ</span>
          </div>
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block mb-1">Tổng Tiền Đã Hoàn (Refund)</span>
            <h3 id="payTotalRefunded" class="text-2xl font-bold text-purple-600 font-serif-title">-- ₫</h3>
            <span class="text-[11px] text-stone-400">Bao gồm hoàn một phần & toàn phần</span>
          </div>
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block mb-1">Cần Đối Soát / Thất Bại</span>
            <h3 id="payReconcileCount" class="text-2xl font-bold text-rose-600 font-serif-title">0</h3>
            <span id="payFailedExpiredMeta" class="text-[11px] text-stone-500">Lỗi / hết hạn: --</span>
          </div>
        </div>

        <!-- Tỷ trọng phương thức & doanh thu 14 ngày -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="bg-white rounded-2xl border border-stone-200 p-4">
            <h3 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <i class="ph ph-chart-pie-slice text-rose-600"></i>
              <span>Doanh Thu Theo Cổng / Phương Thức</span>
            </h3>
            <div id="payByMethodContainer" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
              <span class="text-stone-400">Đang tải...</span>
            </div>
          </div>
          <div class="bg-white rounded-2xl border border-stone-200 p-4">
            <h3 class="text-xs font-bold text-stone-700 uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <i class="ph ph-trend-up text-emerald-600"></i>
              <span>Dòng Tiền Thực Thu 14 Ngày Gần Nhất</span>
            </h3>
            <div id="payDailyRevenueContainer" class="flex items-end gap-1.5 h-20 overflow-x-auto pb-1 text-[10px] text-stone-500">
              <span>Đang tải...</span>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
              <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif-title">Sổ Giao Dịch, Webhook & Đối Soát Tài Chính</h2>
                <p class="text-xs text-stone-400">Theo dõi VietQR, VNPay, MoMo, COD — kiểm tra log Webhook và xử lý đối soát/hoàn tiền</p>
              </div>
              <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" onclick="exportPaymentsCsv()" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl font-semibold transition flex items-center space-x-1">
                  <i class="ph ph-file-csv text-base"></i>
                  <span>Xuất CSV</span>
                </button>
                <button type="button" onclick="loadPaymentsList(1)" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-semibold transition flex items-center space-x-1">
                  <i class="ph ph-arrows-clockwise"></i>
                  <span>Làm Mới / Đối Soát</span>
                </button>
              </div>
            </div>

            <!-- Thanh lọc nâng cao -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2 text-xs">
              <input type="text" id="paySearchInput" placeholder="Tìm mã đơn, mã TT, SĐT..." onkeydown="if(event.key==='Enter') loadPaymentsList(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none focus:ring-1 focus:ring-rose-500" />
              <select id="payMethodFilter" onchange="loadPaymentsList(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả phương thức</option>
                <option value="vietqr">VietQR (Ngân hàng)</option>
                <option value="vnpay">VNPay</option>
                <option value="momo">Ví MoMo</option>
                <option value="cod">Tiền mặt (COD)</option>
                <option value="bank_transfer">Chuyển khoản khác</option>
              </select>
              <select id="payProviderFilter" onchange="loadPaymentsList(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả cổng</option>
                <option value="bank_transfer">Bank / VietQR</option>
                <option value="vnpay">VNPay Gateway</option>
                <option value="momo">MoMo Wallet</option>
                <option value="cod">COD Nội Bộ</option>
              </select>
              <select id="payStatusFilter" onchange="loadPaymentsList(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="paid">Đã thanh toán (Paid)</option>
                <option value="pending">Đang chờ (Pending)</option>
                <option value="processing">Đang xác minh</option>
                <option value="unpaid">Chưa thanh toán (Nhóm)</option>
                <option value="failed">Thất bại (Failed)</option>
                <option value="expired">Hết hạn (Expired)</option>
                <option value="cancelled">Đã hủy</option>
                <option value="partially_refunded">Hoàn một phần</option>
                <option value="refunded">Đã hoàn tiền</option>
              </select>
              <input type="date" id="payDateFrom" onchange="loadPaymentsList(1)" title="Từ ngày" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none" />
              <div class="flex items-center gap-2">
                <input type="date" id="payDateTo" onchange="loadPaymentsList(1)" title="Đến ngày" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none" />
              </div>
            </div>
            <div class="flex items-center justify-between text-xs pt-1">
              <label class="inline-flex items-center space-x-2 cursor-pointer text-rose-700 font-semibold">
                <input type="checkbox" id="payReconcileOnly" onchange="loadPaymentsList(1)" class="rounded text-rose-600 focus:ring-rose-500" />
                <span>Chỉ hiển thị giao dịch bất thường / cần đối soát (lệch tiền, thanh toán kép, quá hạn, hủy đơn đã trả)</span>
              </label>
              <span id="payTotalRecordsLabel" class="text-[11px] text-stone-400">-- bản ghi</span>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Mã GD / Đơn Hàng</th>
                  <th class="py-3 px-4 font-semibold">Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Phương Thức & Cổng</th>
                  <th class="py-3 px-4 font-semibold">Số Tiền / Đã Hoàn</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái TT</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái Đơn & Cảnh Báo</th>
                  <th class="py-3 px-4 font-semibold">Thời Gian</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác Đối Soát</th>
                </tr>
              </thead>
              <tbody id="paymentsTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
          <div id="paymentsPagination" class="px-5 py-3 border-t border-stone-100 flex items-center justify-between text-xs text-stone-500"></div>
        </div>
      </section>

