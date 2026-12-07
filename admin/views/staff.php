<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 12. VIEW: STAFF & RBAC ================= -->
      <section id="view-staff" class="hidden space-y-5">
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex items-center justify-between">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Nhân Sự & Phân Quyền (RBAC)</h2>
              <p class="text-xs text-stone-400">Phân quyền chức năng cho Admin, Manager, Florist, Shipper và Thủ kho</p>
            </div>
            <button onclick="openStaffModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1.5 text-xs">
              <i class="ph ph-user-plus text-base"></i>
              <span>Cấp Tài Khoản Mới</span>
            </button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Nhân Sự</th>
                  <th class="py-3 px-4 font-semibold">Email Đăng Nhập</th>
                  <th class="py-3 px-4 font-semibold">Số Điện Thoại</th>
                  <th class="py-3 px-4 font-semibold">Vai Trò (Role)</th>
                  <th class="py-3 px-4 font-semibold">Quyền Hạn Chức Năng</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="staffTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

