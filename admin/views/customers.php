<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 10. VIEW: CUSTOMERS ================= -->
      <section id="view-customers" class="hidden space-y-5">
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Hồ Sơ Khách Hàng & Phân Khúc VIP</h2>
              <p class="text-xs text-stone-400">Danh sách thành viên đăng ký, tổng chi tiêu hoa tươi và lịch sử giao dịch</p>
            </div>
            <div class="flex items-center space-x-2 text-xs">
              <input 
                type="text" 
                id="customerSearchInput" 
                onkeyup="if(event.key==='Enter') loadAdminCustomers()" 
                placeholder="Tìm tên, email, SĐT..." 
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none w-56"
              />
              <button onclick="loadAdminCustomers()" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-semibold transition">
                Tìm Kiếm
              </button>
              <button onclick="openCustomerModal()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition flex items-center space-x-1">
                <i class="ph ph-plus"></i>
                <span>Thêm Khách Hàng</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">ID</th>
                  <th class="py-3 px-4 font-semibold">Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Liên Hệ</th>
                  <th class="py-3 px-4 font-semibold">Tổng Đơn Đã Đặt</th>
                  <th class="py-3 px-4 font-semibold">Tổng Chi Tiêu</th>
                  <th class="py-3 px-4 font-semibold">Phân Khúc</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="customersTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

