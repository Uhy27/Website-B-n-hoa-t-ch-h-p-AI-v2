<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 6. VIEW: CATEGORIES ================= -->
      <section id="view-categories" class="hidden space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Tổng Danh Mục</span>
              <h4 id="catStatTotal" class="text-xl font-bold text-stone-900 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-stone-100 text-stone-700 flex items-center justify-center text-lg"><i class="ph ph-folders"></i></div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Đang Hiển Thị (Client)</span>
              <h4 id="catStatActive" class="text-xl font-bold text-emerald-600 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg"><i class="ph ph-eye"></i></div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Đang Ẩn</span>
              <h4 id="catStatHidden" class="text-xl font-bold text-amber-600 font-serif-title">--</h4>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg"><i class="ph ph-eye-slash"></i></div>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Danh Mục Sản Phẩm</h2>
              <p class="text-xs text-stone-400">Phân cấp danh mục, xem sản phẩm liên kết, ẩn/hiện an toàn hoặc chuyển danh mục trước khi xóa</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input
                type="text"
                id="catSearchInput"
                onkeyup="if(event.key==='Enter') loadAdminCategories(1)"
                placeholder="Tìm tên, mã danh mục, slug..."
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:ring-1 focus:ring-rose-500 focus:outline-none w-48 sm:w-56"
              />
              <select id="catStatusFilter" onchange="loadAdminCategories(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="active">Đang hiển thị</option>
                <option value="hidden">Đang ẩn</option>
              </select>
              <select id="catSortFilter" onchange="loadAdminCategories(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="order_asc">Theo thứ tự hiển thị</option>
                <option value="newest">Mới tạo nhất</option>
                <option value="name_asc">Tên A - Z</option>
                <option value="products_desc">Nhiều sản phẩm nhất</option>
              </select>
              <button onclick="openCategoryModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1.5">
                <i class="ph ph-plus-circle text-base"></i>
                <span>Thêm Danh Mục</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Hình Ảnh</th>
                  <th class="py-3 px-4 font-semibold">Tên Danh Mục</th>
                  <th class="py-3 px-4 font-semibold">Mã Danh Mục</th>
                  <th class="py-3 px-4 font-semibold">Số Sản Phẩm</th>
                  <th class="py-3 px-4 font-semibold text-center">Thứ Tự</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold">Ngày Tạo</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="categoriesTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
          <div id="categoriesPagination" class="p-4 border-t border-stone-100 flex items-center justify-between text-xs text-stone-500"></div>
        </div>
      </section>

