<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 9. VIEW: REVIEWS ================= -->
      <section id="view-reviews" class="hidden space-y-5">
        <!-- Review KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Tổng Số Đánh Giá</span>
              <h3 id="statRevTotal" class="text-2xl font-bold text-stone-900 font-serif-title">--</h3>
              <span class="text-[11px] text-stone-500">Khách hàng đã mua gửi về</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl">
              <i class="ph ph-chat-circle-dots"></i>
            </div>
          </div>

          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Đánh Giá Chờ Duyệt</span>
              <h3 id="statRevPending" class="text-2xl font-bold text-amber-600 font-serif-title">--</h3>
              <span class="text-[11px] text-amber-600 font-medium">Cần kiểm duyệt nội dung</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl">
              <i class="ph ph-hourglass-high"></i>
            </div>
          </div>

          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Đã Duyệt Công Khai</span>
              <h3 id="statRevApproved" class="text-2xl font-bold text-emerald-600 font-serif-title">--</h3>
              <span class="text-[11px] text-emerald-600 font-medium">Đang hiển thị trên web</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
              <i class="ph ph-seal-check"></i>
            </div>
          </div>

          <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-1">Từ Chối / Ẩn</span>
              <h3 id="statRevRejected" class="text-2xl font-bold text-rose-600 font-serif-title">--</h3>
              <span class="text-[11px] text-rose-500">Vi phạm tiêu chuẩn Bloomora</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl">
              <i class="ph ph-prohibit"></i>
            </div>
          </div>
        </div>

        <!-- Filter & Table -->
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Kiểm Duyệt Đánh Giá & Ảnh Thực Tế Của Khách Hàng</h2>
              <p class="text-xs text-stone-400">Xem ảnh hoa thực tế khách đăng, duyệt hiển thị, từ chối vi phạm và gửi phản hồi chính thức</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input id="qReviewFilter" type="search" placeholder="Tìm sản phẩm, khách hàng..." onkeydown="if(event.key==='Enter')loadAdminReviews(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 w-48 focus:outline-none focus:ring-1 focus:ring-rose-500" />
              <select id="statusReviewFilter" onchange="loadAdminReviews(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="pending">Chờ duyệt (Pending)</option>
                <option value="approved">Đã duyệt (Approved)</option>
                <option value="hidden">Tạm ẩn (Hidden)</option>
                <option value="rejected">Bị từ chối (Rejected)</option>
              </select>

              <select id="ratingReviewFilter" onchange="loadAdminReviews(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả số sao</option>
                <option value="5">5 Sao (Tuyệt vời)</option>
                <option value="4">4 Sao (Hài lòng)</option>
                <option value="3">3 Sao (Bình thường)</option>
                <option value="2">2 Sao (Chưa ưng ý)</option>
                <option value="1">1 Sao (Thất vọng)</option>
              </select>

              <button onclick="loadAdminReviews(1)" class="p-2 bg-stone-100 hover:bg-stone-200 rounded-xl text-stone-600 transition" title="Làm mới">
                <i class="ph ph-arrows-clockwise text-base"></i>
              </button>
              <button onclick="openReviewCrudModal()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition flex items-center space-x-1">
                <i class="ph ph-plus"></i>
                <span>Thêm Đánh Giá</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Sản Phẩm & Đơn</th>
                  <th class="py-3 px-4 font-semibold">Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Đánh Giá & Nhận Xét</th>
                  <th class="py-3 px-4 font-semibold">Ảnh Thực Tế</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold">Phản Hồi Shop</th>
                  <th class="py-3 px-4 font-semibold text-right">Kiểm Duyệt</th>
                </tr>
              </thead>
              <tbody id="reviewsTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

