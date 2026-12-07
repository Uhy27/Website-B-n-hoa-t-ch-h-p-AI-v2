<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 7. VIEW: INVENTORY & MATERIALS ================= -->
      <section id="view-inventory" class="hidden space-y-5">
        <!-- Sub Tabs -->
        <div class="flex items-center space-x-2 border-b border-stone-200 pb-2">
          <button onclick="switchInventorySubTab('materials')" id="btnInvMaterials" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm flex items-center space-x-1.5">
            <i class="ph ph-flower-tulip"></i>
            <span>Kho Nguyên Vật Liệu & Hoa Tươi</span>
          </button>
          <button onclick="switchInventorySubTab('products')" id="btnInvProducts" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5">
            <i class="ph ph-package"></i>
            <span>Kho Mẫu Hoa Thành Phẩm</span>
          </button>
        </div>

        <!-- Material Summary & Table -->
        <div id="materialsWrap" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Tổng Nguyên Liệu Đang Quản Lý</span>
              <h4 id="matTotalItems" class="text-xl font-bold text-stone-900 font-serif-title">-- Mặt hàng</h4>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Vật Tư Cần Nhập Thêm</span>
              <h4 id="matLowStockCount" class="text-xl font-bold text-rose-600 font-serif-title">-- Cảnh báo</h4>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
              <span class="text-xs text-stone-400 font-semibold block mb-0.5">Ước Tính Giá Trị Tồn Kho</span>
              <h4 id="matTotalValuation" class="text-xl font-bold text-emerald-600 font-serif-title">-- ₫</h4>
            </div>
          </div>

          <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
              <div>
                <h3 class="font-bold text-stone-900 font-serif-title text-base">Danh Mục Cành Hoa, Giấy Gói, Ruy Băng & Phụ Liệu</h3>
                <p class="text-xs text-stone-400">Kiểm soát chặt chẽ tỷ lệ hao hụt hoa tươi và phụ kiện cắm hoa</p>
              </div>

              <div class="flex items-center space-x-2 text-xs">
                <select id="matCategoryFilter" onchange="loadMaterialsList()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none">
                  <option value="all">Tất cả nhóm vật tư</option>
                  <option value="flower_fresh">Hoa tươi cắt cành</option>
                  <option value="wrapping_paper">Giấy gói lụa Hàn Quốc</option>
                  <option value="ribbon">Ruy băng / Nơ</option>
                  <option value="basket_vase">Giỏ gỗ / Bình gốm</option>
                  <option value="accessories">Xốp Oasis / Phụ kiện</option>
                </select>
                <button onclick="openMaterialModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1">
                  <i class="ph ph-plus-circle"></i>
                  <span>Thêm Vật Tư Mới</span>
                </button>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs text-stone-600">
                <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                  <tr>
                    <th class="py-3 px-4 font-semibold">Mã Vật Tư</th>
                    <th class="py-3 px-4 font-semibold">Tên Vật Liệu / Hoa</th>
                    <th class="py-3 px-4 font-semibold">Phân Loại</th>
                    <th class="py-3 px-4 font-semibold">Đơn Vị Tính</th>
                    <th class="py-3 px-4 font-semibold">Số Lượng Tồn</th>
                    <th class="py-3 px-4 font-semibold">Đơn Giá Vốn</th>
                    <th class="py-3 px-4 font-semibold">Nhà Cung Cấp</th>
                    <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                    <th class="py-3 px-4 font-semibold text-right">Điều Chỉnh Kho</th>
                  </tr>
                </thead>
                <tbody id="materialsTableBody" class="divide-y divide-stone-100">
                  <!-- Rendered via JS -->
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Product Inventory Wrap -->
        <div id="productInventoryWrap" class="hidden space-y-4">
          <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden p-5">
            <h3 class="font-bold text-stone-900 font-serif-title text-base mb-4">Tồn Kho Mẫu Hoa & Lịch Sử Xuất/Nhập/Bán</h3>
            <div id="prodInvTableContainer" class="overflow-x-auto">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>
      </section>

