<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 6C. VIEW: PRODUCT IMAGE LIBRARY & LICENSE MANAGEMENT ================= -->
      <section id="view-images" class="hidden space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-[11px] text-stone-400 font-semibold block">Tổng Sản Phẩm / Ảnh</span>
            <h4 id="imgStatTotal" class="text-xl font-bold text-stone-900 font-serif-title mt-0.5">--</h4>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-[11px] text-stone-400 font-semibold block">Đủ Ảnh Đại Diện</span>
            <h4 id="imgStatMainOk" class="text-xl font-bold text-emerald-600 font-serif-title mt-0.5">--</h4>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-[11px] text-stone-400 font-semibold block">Đủ 3+ Ảnh Chi Tiết</span>
            <h4 id="imgStatDetailOk" class="text-xl font-bold text-sky-600 font-serif-title mt-0.5">--</h4>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-[11px] text-stone-400 font-semibold block">Trùng Ảnh / Lỗi / Hotlink</span>
            <h4 id="imgStatIssues" class="text-xl font-bold text-amber-600 font-serif-title mt-0.5">--</h4>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm col-span-2 lg:col-span-1">
            <span class="text-[11px] text-stone-400 font-semibold block">Chưa Xác Minh Giấy Phép</span>
            <h4 id="imgStatUnverified" class="text-xl font-bold text-rose-600 font-serif-title mt-0.5">--</h4>
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm p-5 space-y-4">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold text-stone-900 font-serif-title">Quản Lý Thư Viện Hình Ảnh &amp; Bản Quyền</h3>
              <p class="text-xs text-stone-400">Chuẩn hóa thư mục theo loại SP / PRDxxx, kiểm soát ảnh trùng lặp, ảnh lỗi và thông tin nguồn gốc</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <select id="imgFilterStatus" onchange="loadAdminImagesLibrary()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none">
                <option value="all">Tất cả hình ảnh</option>
                <option value="unverified">Chưa xác minh giấy phép</option>
                <option value="duplicates">Ảnh bị trùng giữa nhiều SP</option>
                <option value="broken">Ảnh lỗi / Hotlink chưa lưu cục bộ</option>
              </select>
              <select id="imgCategoryFilter" onchange="onImgCategoryFilterChange()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none max-w-[200px]">
                <option value="0">Tất cả danh mục</option>
              </select>
              <select id="imgProductFilter" onchange="loadAdminImagesLibrary()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none max-w-[220px]">
                <option value="0">Tất cả sản phẩm</option>
              </select>
              <input type="text" id="imgSearchInput" oninput="debounceLoadImages()" placeholder="Tìm theo tên, SKU, nguồn..." class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700 focus:outline-none w-48" />
              <button type="button" onclick="syncImagesManifest()" class="px-3.5 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 rounded-xl font-bold transition flex items-center space-x-1">
                <i class="ph ph-arrows-clockwise"></i>
                <span>Đồng Bộ JSON</span>
              </button>
              <button type="button" onclick="openBulkImageUploadModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center space-x-1.5">
                <i class="ph ph-upload-simple text-base"></i>
                <span>Tải Lên Nhiều Ảnh</span>
              </button>
            </div>
          </div>

          <div id="imagesLibraryGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <!-- Render động bởi admin_app.js -->
          </div>
        </div>

        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-stone-100 flex items-center justify-between">
            <div>
              <h3 class="text-sm font-bold text-stone-900 font-serif-title">Danh Sách Sản Phẩm Cần Bổ Sung Ảnh (Thiếu ảnh chính hoặc chưa đủ 3 ảnh chi tiết)</h3>
              <p class="text-xs text-stone-400">Bấm "+ Tải ảnh" để bổ sung ảnh trực tiếp vào thư mục PRDxxx của sản phẩm đó</p>
            </div>
            <span id="missingProductsBadge" class="text-xs font-bold px-3 py-1 rounded-full bg-rose-50 text-rose-700">0 sản phẩm</span>
          </div>
          <div class="overflow-x-auto max-h-80">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200 sticky top-0">
                <tr>
                  <th class="py-2.5 px-4 font-semibold">Mã PRD / SKU</th>
                  <th class="py-2.5 px-4 font-semibold">Tên Sản Phẩm</th>
                  <th class="py-2.5 px-4 font-semibold">Loại SP</th>
                  <th class="py-2.5 px-4 font-semibold text-center">Ảnh Chính</th>
                  <th class="py-2.5 px-4 font-semibold text-center">Ảnh Chi Tiết</th>
                  <th class="py-2.5 px-4 font-semibold text-right">Bổ Sung</th>
                </tr>
              </thead>
              <tbody id="missingImagesProductsBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>
        </div>
      </section>

