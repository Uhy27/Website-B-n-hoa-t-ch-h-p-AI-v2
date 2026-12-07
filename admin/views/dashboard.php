<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 1. VIEW: DASHBOARD ================= -->
      <section id="view-dashboard" class="space-y-6">
        <!-- TOP 4 KPI CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
          <!-- Doanh thu thực tế -->
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Tổng Doanh Thu</span>
              <h3 id="dashTotalRevenue" class="text-2xl font-bold text-stone-900 font-serif-title">-- ₫</h3>
              <span class="text-[11px] text-emerald-600 font-medium">Hôm nay: <strong id="dashTodayRevenue" class="font-bold">-- ₫</strong></span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-stone-50 border border-stone-200/80 text-stone-600 flex items-center justify-center text-xl">
              <i class="ph ph-money"></i>
            </div>
          </div>

          <!-- Tổng đơn hàng -->
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Tổng Số Đơn Hàng</span>
              <h3 id="dashTotalOrders" class="text-2xl font-bold text-stone-900 font-serif-title">--</h3>
              <span class="text-[11px] text-blue-600 font-medium">Khách hàng & vãng lai</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-stone-50 border border-stone-200/80 text-stone-600 flex items-center justify-center text-xl">
              <i class="ph ph-shopping-cart"></i>
            </div>
          </div>

          <!-- Đang xử lý & Giao -->
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Đang Xử Lý / Cắm Hoa</span>
              <h3 id="dashPendingOrders" class="text-2xl font-bold text-amber-600 font-serif-title">--</h3>
              <span class="text-[11px] text-purple-600 font-medium">Đang giao: <strong id="dashDeliveringOrders">--</strong></span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-stone-50 border border-stone-200/80 text-stone-600 flex items-center justify-center text-xl">
              <i class="ph ph-flower-lotus"></i>
            </div>
          </div>

          <!-- Tồn kho & Vật tư cảnh báo -->
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Cảnh Báo Tồn Kho</span>
              <h3 id="dashLowStockCount" class="text-2xl font-bold text-rose-600 font-serif-title">--</h3>
              <span class="text-[11px] text-rose-500 font-medium">Sản phẩm & vật tư sắp hết</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50/80 border border-rose-200/70 text-rose-600 flex items-center justify-center text-xl">
              <i class="ph ph-warning-circle"></i>
            </div>
          </div>
        </div>

        <!-- 7-DAY REVENUE CHART & ORDER STATUS BREAKDOWN -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- 7-Day Trend (2 cols) -->
          <div class="lg:col-span-2 bg-white p-5 sm:p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="font-bold text-stone-900 text-base font-serif-title">Biểu Đồ Doanh Thu 7 Ngày Gần Nhất</h3>
                <p class="text-xs text-stone-400">Doanh thu hoa tươi thực thu theo ngày</p>
              </div>
              <span class="px-2.5 py-1 bg-rose-50 text-rose-700 text-xs font-semibold rounded-lg border border-rose-100">Live Data</span>
            </div>
            <!-- Render Bars Container -->
            <div id="revenueChartContainer" class="h-64 flex items-end justify-between pt-8 pb-2 px-2 border-b border-stone-100 gap-2">
              <div class="text-center text-xs text-stone-400 w-full py-16">Đang tổng hợp dữ liệu doanh thu...</div>
            </div>
            <div id="chartDateLabels" class="flex justify-between text-[11px] text-stone-400 px-2 font-mono"></div>
          </div>

          <!-- Status & Payment Breakdown (1 col) -->
          <div class="bg-white p-5 sm:p-6 rounded-3xl border border-stone-200 shadow-sm space-y-5">
            <div>
              <h3 class="font-bold text-stone-900 text-base font-serif-title">Cơ Cấu Trạng Thái Đơn</h3>
              <p class="text-xs text-stone-400">Tiến trình vận hành hoa hôm nay</p>
            </div>

            <div id="statusBreakdownContainer" class="space-y-3 text-xs">
              <!-- Rendered via JS -->
            </div>

            <div class="pt-4 border-t border-stone-100">
              <h4 class="font-semibold text-stone-800 text-xs mb-2">Kênh Thanh Toán Phổ Biến</h4>
              <div id="paymentBreakdownContainer" class="space-y-2 text-xs">
                <!-- Rendered via JS -->
              </div>
            </div>
          </div>
        </div>

        <!-- TOP SELLING FLOWERS & RECENT ACTIVITY TIMELINE -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Top Products -->
          <div class="bg-white p-5 sm:p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="font-bold text-stone-900 text-base font-serif-title">Top Hoa Tươi Bán Chạy Nhất</h3>
                <p class="text-xs text-stone-400">Xếp hạng theo số lượng cắm và doanh số</p>
              </div>
              <button onclick="switchView('products')" class="text-xs text-rose-600 font-semibold hover:underline">Xem tất cả</button>
            </div>
            <div id="topProductsList" class="space-y-3">
              <!-- Rendered via JS -->
            </div>
          </div>

          <!-- Recent Audit Logs -->
          <div class="bg-white p-5 sm:p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="font-bold text-stone-900 text-base font-serif-title">Nhật Ký Hoạt Động Gần Đây</h3>
                <p class="text-xs text-stone-400">Ghi nhận thao tác kiểm duyệt, đơn hàng và kho</p>
              </div>
              <button onclick="switchView('settings')" class="text-xs text-rose-600 font-semibold hover:underline">Chi tiết</button>
            </div>
            <div id="recentActivityList" class="space-y-3 text-xs">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>
      </section>

