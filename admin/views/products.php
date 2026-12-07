<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 5. VIEW: PRODUCTS ================= -->
      <section id="view-products" class="hidden space-y-5">
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Danh Mục & Bảng Giá Hoa Tươi</h2>
              <p class="text-xs text-stone-400">Quản lý mẫu hoa, giá bán, giá vốn (cost), biên lợi nhuận % và tồn kho</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input 
                type="text" 
                id="productSearchInput" 
                onkeyup="if(event.key==='Enter') loadAdminProducts()" 
                placeholder="Tìm hoa, mã SKU..." 
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none w-48"
              />
              <select id="productCategoryFilter" onchange="loadAdminProducts()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="0">Tất cả danh mục</option>
              </select>
              <select id="productTypeFilter" onchange="loadAdminProducts()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="0">Tất cả loại SP</option>
              </select>
              <select id="productStatusFilter" onchange="loadAdminProducts()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="">Tất cả trạng thái</option>
                <option value="active">Đang mở bán</option>
                <option value="inactive">Tạm ngừng bán</option>
              </select>
              <select id="productStockFilter" onchange="loadAdminProducts()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="">Tất cả tồn kho</option>
                <option value="in_stock">Còn hàng dồi dào (>5)</option>
                <option value="low_stock">Sắp hết hàng (1-5)</option>
                <option value="out_of_stock">Hết hàng (0)</option>
              </select>
              <select id="productSortFilter" onchange="loadAdminProducts()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 font-medium focus:outline-none">
                <option value="id_desc">Mới nhất (ID giảm)</option>
                <option value="id_asc">Cũ nhất (ID tăng)</option>
                <option value="price_asc">Giá bán tăng dần</option>
                <option value="price_desc">Giá bán giảm dần</option>
                <option value="stock_asc">Tồn kho ít nhất</option>
                <option value="stock_desc">Tồn kho nhiều nhất</option>
                <option value="name_asc">Tên hoa A-Z</option>
                <option value="rating_desc">Đánh giá cao nhất</option>
              </select>
              <button onclick="openProductModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1.5">
                <i class="ph ph-plus-circle text-base"></i>
                <span>Thêm Hoa Mới</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Ảnh / Mẫu Hoa</th>
                  <th class="py-3 px-4 font-semibold">SKU / Phân Loại</th>
                  <th class="py-3 px-4 font-semibold">Giá Bán</th>
                  <th class="py-3 px-4 font-semibold">Giá Vốn (Cost)</th>
                  <th class="py-3 px-4 font-semibold">Biên Lợi Nhuận</th>
                  <th class="py-3 px-4 font-semibold">Tồn Kho</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="productsTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

