<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 13. VIEW: SETTINGS & SYSTEM LOGS ================= -->
      <section id="view-settings" class="hidden space-y-6">
        <!-- Store Settings Form -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-stone-200 shadow-sm space-y-5">
          <div class="border-b border-stone-100 pb-3 flex items-center justify-between">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Cấu Hình Thông Tin Cửa Hàng & Kênh Thanh Toán</h2>
              <p class="text-xs text-stone-400">Thông tin xuất hiện trên hóa đơn giao hoa và tài khoản nhận tiền</p>
            </div>
            <button onclick="saveStoreSettings()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition text-xs flex items-center space-x-1">
              <i class="ph ph-floppy-disk"></i>
              <span>Lưu Cài Đặt</span>
            </button>
          </div>

          <form id="storeSettingsForm" onsubmit="event.preventDefault(); saveStoreSettings();" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Tên Cửa Hàng / Thương Hiệu</label>
              <input type="text" id="cfg_store_name" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Hotline Chăm Sóc Khách Hàng</label>
              <input type="text" id="cfg_store_hotline" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div class="sm:col-span-2">
              <label class="block font-semibold text-stone-700 mb-1">Địa Chỉ Xưởng Hoa / Showroom</label>
              <input type="text" id="cfg_store_address" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Email Tiếp Nhận Đơn</label>
              <input type="email" id="cfg_store_email" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Khung Giờ Hoạt Động</label>
              <input type="text" id="cfg_store_opening_hours" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Ngân Hàng Nhận Tiền VietQR</label>
              <input type="text" id="cfg_vietqr_bank_id" placeholder="MB, VCB, ACB..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Số Tài Khoản VietQR</label>
              <input type="text" id="cfg_vietqr_account_no" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Tên Chủ Tài Khoản Thụ Hưởng</label>
              <input type="text" id="cfg_vietqr_account_name" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Số Điện Thoại Ví MoMo Business</label>
              <input type="text" id="cfg_momo_phone" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>
          </form>
        </div>

        <!-- Audit Activity Logs -->
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h3 class="font-bold text-stone-900 font-serif-title text-base">Nhật Ký Kiểm Toán Toàn Bộ Hệ Thống (Audit Trail)</h3>
              <p class="text-xs text-stone-400">Truy vết tất cả thao tác của quản trị viên và nhân viên kèm IP</p>
            </div>
            <div class="flex items-center space-x-2 text-xs">
              <select id="logModuleFilter" onchange="loadActivityLogs()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none">
                <option value="all">Tất cả phân hệ</option>
                <option value="orders">Đơn hàng</option>
                <option value="payments">Thanh toán</option>
                <option value="products">Sản phẩm</option>
                <option value="materials">Nguyên vật liệu</option>
                <option value="staff">Nhân sự</option>
                <option value="settings">Cài đặt</option>
              </select>
              <button onclick="loadActivityLogs()" class="p-2 bg-stone-100 hover:bg-stone-200 rounded-xl text-stone-600 transition">
                <i class="ph ph-arrows-clockwise text-base"></i>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Thời Gian</th>
                  <th class="py-3 px-4 font-semibold">Người Thực Hiện</th>
                  <th class="py-3 px-4 font-semibold">Phân Hệ</th>
                  <th class="py-3 px-4 font-semibold">Hành Động</th>
                  <th class="py-3 px-4 font-semibold">Chi Tiết Thao Tác</th>
                  <th class="py-3 px-4 font-semibold">Địa Chỉ IP</th>
                </tr>
              </thead>
              <tbody id="logsTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

