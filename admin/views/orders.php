<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 2. VIEW: ORDERS ================= -->
      <section id="view-orders" class="hidden space-y-5">
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Đơn Hàng & Tiến Trình Cắm Hoa</h2>
              <p class="text-xs text-stone-400">Theo dõi chu kỳ 6 bước, chi tiết thiệp tặng và xuất phiếu giao hàng</p>
            </div>

            <!-- Filter Controls -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input 
                type="text" 
                id="orderSearchInput" 
                onkeyup="if(event.key==='Enter') loadAdminOrders()" 
                placeholder="Tìm mã đơn, tên, SĐT..." 
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:ring-1 focus:ring-rose-500 focus:outline-none w-44 sm:w-56"
              />
              <select id="orderStatusFilter" onchange="loadAdminOrders()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:ring-1 focus:ring-rose-500 focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="pending_payment">0. Chờ thanh toán</option>
                <option value="confirmed">1. Đã xác nhận TT</option>
                <option value="received">1. Đã tiếp nhận</option>
                <option value="preparing">2. Đang cắm hoa</option>
                <option value="photo_ready">3. Đã chụp ảnh QC</option>
                <option value="delivering">4. Đang giao hàng</option>
                <option value="completed">5. Hoàn tất</option>
                <option value="cancelled">Đã hủy</option>
              </select>
              <select id="orderPaymentFilter" onchange="loadAdminOrders()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:ring-1 focus:ring-rose-500 focus:outline-none">
                <option value="all">Tất cả thanh toán</option>
                <option value="paid">Đã thanh toán</option>
                <option value="unpaid">Chưa thanh toán</option>
                <option value="partially_refunded">Hoàn một phần</option>
                <option value="refunded">Đã hoàn tiền</option>
              </select>
              <button onclick="loadAdminOrders()" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-semibold transition flex items-center space-x-1">
                <i class="ph ph-magnifying-glass"></i>
                <span>Lọc</span>
              </button>
              <button onclick="openCreateOrderModal()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition flex items-center space-x-1">
                <i class="ph ph-plus"></i>
                <span>Tạo Đơn Hàng</span>
              </button>
            </div>
          </div>

          <!-- Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Mã Đơn</th>
                  <th class="py-3 px-4 font-semibold">Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Ngày Đặt</th>
                  <th class="py-3 px-4 font-semibold">Tổng Tiền</th>
                  <th class="py-3 px-4 font-semibold">Thanh Toán</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái Đơn</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="ordersTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

