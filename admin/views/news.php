<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 10B. VIEW: QUẢN LÝ TIN TỨC HOA ================= -->
      <section id="view-news" class="hidden space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Tổng Bài Viết</span>
            <h3 id="statNewsTotal" class="text-2xl font-bold text-stone-900 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Đang Xuất Bản</span>
            <h3 id="statNewsPublished" class="text-2xl font-bold text-emerald-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Bài Viết Nổi Bật</span>
            <h3 id="statNewsFeatured" class="text-2xl font-bold text-amber-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Bản Nháp / Ẩn</span>
            <h3 id="statNewsHidden" class="text-2xl font-bold text-stone-600 font-serif-title mt-1">0</h3>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Tin Tức Hoa &amp; Danh Mục</h2>
              <p class="text-xs text-stone-400">Thêm, sửa, xóa mềm, xuất bản, ẩn và đánh dấu nổi bật bài viết trên trang Tin tức hoa</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input type="text" id="newsAdminSearch" onkeyup="if(event.key==='Enter') loadAdminNews()" placeholder="Tìm tiêu đề, slug..." class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-44 focus:outline-none">
              <select id="newsAdminCatFilter" onchange="loadAdminNews()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="0">Tất cả danh mục</option>
              </select>
              <select id="newsAdminStatusFilter" onchange="loadAdminNews()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="all">Tất cả (trừ đã xóa)</option>
                <option value="published">Đã xuất bản</option>
                <option value="draft">Bản nháp</option>
                <option value="hidden">Đang ẩn</option>
                <option value="deleted">Đã xóa mềm</option>
              </select>
              <button onclick="openNewsCategoryModal()" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-xl font-bold transition">+ Danh Mục Tin</button>
              <button onclick="openNewsPostModal()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">+ Thêm Bài Viết</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">ID</th>
                  <th class="py-3 px-4 font-semibold">Ảnh &amp; Tiêu Đề</th>
                  <th class="py-3 px-4 font-semibold">Danh Mục</th>
                  <th class="py-3 px-4 font-semibold">Nổi Bật</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold">Ngày Xuất Bản</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="newsAdminTableBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>
        </div>
      </section>

