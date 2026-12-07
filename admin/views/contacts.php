<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 10D. VIEW: QUẢN LÝ LIÊN HỆ KHÁCH HÀNG ================= -->
      <section id="view-contacts" class="hidden space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Tổng Liên Hệ</span>
            <h3 id="statContactsTotal" class="text-2xl font-bold text-stone-900 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Mới Chờ Xử Lý</span>
            <h3 id="statContactsNew" class="text-2xl font-bold text-rose-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Đã Phản Hồi</span>
            <h3 id="statContactsReplied" class="text-2xl font-bold text-emerald-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Email Lỗi / Chưa Gửi</span>
            <h3 id="statContactsEmailIssue" class="text-2xl font-bold text-amber-600 font-serif-title mt-1">0</h3>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Danh Sách Liên Hệ Từ Khách Hàng</h2>
              <p class="text-xs text-stone-400">Tra cứu theo tên, email, mã đơn hàng, lọc trạng thái và phản hồi nhanh qua Email</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input type="text" id="contactsSearchInput" onkeyup="if(event.key==='Enter') loadAdminContacts(1)"
                placeholder="Tìm tên, email, mã đơn..." class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-52 focus:outline-none">
              <select id="contactsStatusFilter" onchange="loadAdminContacts(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="">Tất cả trạng thái</option>
                <option value="NEW">Mới (NEW)</option>
                <option value="PROCESSING">Đang xử lý</option>
                <option value="REPLIED">Đã phản hồi</option>
                <option value="CLOSED">Đã đóng</option>
              </select>
              <select id="contactsEmailFilter" onchange="loadAdminContacts(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="">Trạng thái Gmail</option>
                <option value="SENT">Đã gửi Gmail</option>
                <option value="FAILED">Gửi thất bại</option>
                <option value="NOT_CONFIGURED">Chưa cấu hình SMTP</option>
              </select>
              <button type="button" onclick="loadAdminContacts(1)" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold transition">Lọc</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Chủ Đề &amp; Mã Đơn</th>
                  <th class="py-3 px-4 font-semibold">Nội Dung Tóm Tắt</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold">Gmail SMTP</th>
                  <th class="py-3 px-4 font-semibold">Thời Gian</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="contactsTableBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>

          <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50 flex items-center justify-between">
            <span id="contactsPaginationInfo" class="text-xs text-stone-500">Tổng 0 liên hệ</span>
            <div id="contactsPaginationControls" class="flex items-center gap-2"></div>
          </div>
        </div>
      </section>

