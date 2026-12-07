<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 11. VIEW: REPORTS ================= -->
      <section id="view-reports" class="hidden space-y-6">
        <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-stone-100 pb-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Báo Cáo Hoạt Động & Doanh Thu Chi Tiết</h2>
              <p class="text-xs text-stone-400">Số liệu tài chính, hiệu suất xử lý đơn và phân tích cơ cấu giỏ hàng</p>
            </div>
            <div class="flex items-center space-x-2 text-xs">
              <button onclick="printReportSummary()" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 font-semibold rounded-xl transition flex items-center space-x-1">
                <i class="ph ph-printer"></i>
                <span>In Báo Cáo</span>
              </button>
            </div>
          </div>

          <!-- Report Key Financial Grid -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="p-5 rounded-2xl bg-rose-50/60 border border-rose-100">
              <span class="text-xs text-stone-500 font-semibold block mb-1">Tổng Tiền Thu Về Thực Tế</span>
              <h3 id="repNetRevenue" class="text-2xl font-bold text-rose-700 font-serif-title">-- ₫</h3>
              <p class="text-[11px] text-stone-500 mt-1">Đã khấu trừ các đơn hủy</p>
            </div>
            <div class="p-5 rounded-2xl bg-blue-50/60 border border-blue-100">
              <span class="text-xs text-stone-500 font-semibold block mb-1">Giá Trị Trung Bình / Đơn (AOV)</span>
              <h3 id="repAOV" class="text-2xl font-bold text-blue-700 font-serif-title">-- ₫</h3>
              <p class="text-[11px] text-stone-500 mt-1">Mức chi tiêu trung bình mỗi lần đặt</p>
            </div>
            <div class="p-5 rounded-2xl bg-emerald-50/60 border border-emerald-100">
              <span class="text-xs text-stone-500 font-semibold block mb-1">Tỷ Lệ Giao Thành Công</span>
              <h3 id="repSuccessRate" class="text-2xl font-bold text-emerald-700 font-serif-title">-- %</h3>
              <p class="text-[11px] text-stone-500 mt-1">Đơn hoàn tất / Tổng đơn đặt</p>
            </div>
          </div>

          <!-- Visual Breakdown Tables -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
            <div>
              <h4 class="font-bold text-stone-900 text-sm mb-3">Hiệu Suất Theo Kênh Thanh Toán</h4>
              <div id="repPaymentTable" class="overflow-x-auto border border-stone-100 rounded-2xl">
                <!-- Rendered via JS -->
              </div>
            </div>
            <div>
              <h4 class="font-bold text-stone-900 text-sm mb-3">Thống Kê Đơn Theo Trạng Thái</h4>
              <div id="repStatusTable" class="overflow-x-auto border border-stone-100 rounded-2xl">
                <!-- Rendered via JS -->
              </div>
            </div>
          </div>
        </div>
      </section>

