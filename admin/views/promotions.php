<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 8. VIEW: PROMOTIONS ================= -->
      <section id="view-promotions" class="hidden space-y-5">
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Đang Diễn Ra</span>
              <h4 id="promoStatActive" class="text-xl font-bold text-emerald-600 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg"><i class="ph ph-lightning"></i></div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Đã Lên Lịch / Tạm Dừng</span>
              <h4 id="promoStatScheduled" class="text-xl font-bold text-blue-600 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg"><i class="ph ph-calendar-check"></i></div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Tổng Lượt Đã Dùng</span>
              <h4 id="promoStatTotalUsed" class="text-xl font-bold text-stone-900 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg"><i class="ph ph-ticket"></i></div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Tổng Tiền Đã Giảm</span>
              <h4 id="promoStatTotalSaved" class="text-xl font-bold text-rose-600 font-serif-title">-- ₫</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg"><i class="ph ph-currency-circle-dollar"></i></div>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Chương Trình Khuyến Mãi & Mã Giảm Giá</h2>
                <p class="text-xs text-stone-400">Hẹn giờ tự động, giới hạn lượt dùng toàn hệ thống & từng tài khoản, phân phạm vi sản phẩm/danh mục</p>
              </div>
              <button onclick="openPromotionModal()" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1.5 text-xs w-max">
                <i class="ph ph-plus-circle text-base"></i>
                <span>Tạo Chương Trình Khuyến Mãi</span>
              </button>
            </div>

            <!-- Filters Bar -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input
                type="text"
                id="promoSearchInput"
                onkeyup="if(event.key==='Enter') loadAdminPromotions(1)"
                placeholder="Tìm tên chương trình hoặc mã..."
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:ring-1 focus:ring-rose-500 focus:outline-none w-48 sm:w-56"
              />
              <select id="promoStatusFilter" onchange="loadAdminPromotions(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="active">Đang diễn ra</option>
                <option value="scheduled">Đã lên lịch</option>
                <option value="paused">Tạm dừng</option>
                <option value="draft">Nháp</option>
                <option value="ended">Đã kết thúc</option>
              </select>
              <select id="promoTypeFilter" onchange="loadAdminPromotions(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả loại giảm</option>
                <option value="percentage">Giảm theo %</option>
                <option value="fixed_amount">Giảm tiền cố định (VNĐ)</option>
              </select>
              <input type="date" id="promoDateFrom" onchange="loadAdminPromotions(1)" title="Từ ngày" class="bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-1.5 text-stone-700 focus:outline-none" />
              <input type="date" id="promoDateTo" onchange="loadAdminPromotions(1)" title="Đến ngày" class="bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-1.5 text-stone-700 focus:outline-none" />
              <select id="promoSortFilter" onchange="loadAdminPromotions(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="created_desc">Mới tạo nhất</option>
                <option value="end_asc">Sắp hết hạn</option>
                <option value="end_desc">Kết thúc muộn nhất</option>
                <option value="used_desc">Dùng nhiều nhất</option>
              </select>
              <button onclick="resetPromoFilters()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">Đặt lại</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Chương Trình</th>
                  <th class="py-3 px-4 font-semibold">Mã KM</th>
                  <th class="py-3 px-4 font-semibold">Loại Giảm</th>
                  <th class="py-3 px-4 font-semibold">Giá Trị & Điều Kiện</th>
                  <th class="py-3 px-4 font-semibold">Thời Gian Hiệu Lực</th>
                  <th class="py-3 px-4 font-semibold">Lượt (Tổng / Dùng / Còn)</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="vouchersTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
          <div id="promotionsPagination" class="p-4 border-t border-stone-100 flex items-center justify-between text-xs text-stone-500"></div>
        </div>
      </section>

