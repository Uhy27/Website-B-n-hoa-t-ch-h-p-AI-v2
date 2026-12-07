<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 6B. VIEW: PRODUCT TYPES & DYNAMIC ATTRIBUTES ================= -->
      <section id="view-product-types" class="hidden space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <button onclick="switchProductTypeSubTab('attributes')" id="btnSubTabAttrs" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm flex items-center space-x-1.5">
              <i class="ph ph-sliders"></i>
              <span>Thư Viện Thuộc Tính</span>
            </button>
            <button onclick="switchProductTypeSubTab('mapping')" id="btnSubTabMapping" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5">
              <i class="ph ph-tree-structure"></i>
              <span>Gán Thuộc Tính Theo Loại SP</span>
            </button>
            <button onclick="switchProductTypeSubTab('types')" id="btnSubTabTypes" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-stone-600 hover:text-stone-900 border border-stone-200 flex items-center space-x-1.5">
              <i class="ph ph-squares-four"></i>
              <span>Loại Sản Phẩm</span>
            </button>
          </div>
          <div class="flex items-center space-x-2">
            <button onclick="openProductTypeModal()" class="px-4 py-2 bg-white hover:bg-stone-50 text-stone-700 border border-stone-200 rounded-xl text-xs font-bold shadow-xs flex items-center space-x-1.5">
              <i class="ph ph-plus text-base"></i>
              <span>Thêm Loại Sản Phẩm</span>
            </button>
            <button onclick="openAttributeModal()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm flex items-center space-x-1.5">
              <i class="ph ph-plus text-base"></i>
              <span>Thêm Thuộc Tính</span>
            </button>
          </div>
        </div>

        <!-- Panel 1: Product Types -->
        <div id="productTypesPanel" class="hidden bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-stone-100">
            <h3 class="text-base font-bold text-stone-900 font-serif-title">Danh Sách Loại Sản Phẩm &amp; Bộ Thuộc Tính Riêng</h3>
            <p class="text-xs text-stone-400">Mỗi loại sản phẩm sở hữu bộ thuộc tính độc lập (Bó hoa, Giỏ hoa, Hộp hoa, Bình hoa, Kệ hoa, Vòng hoa, Chậu lan, Combo...)</p>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
                <tr>
                  <th class="py-3 px-4 font-semibold">Loại Sản Phẩm</th>
                  <th class="py-3 px-4 font-semibold">Mã Code / Slug</th>
                  <th class="py-3 px-4 font-semibold">Thuộc Tính Gắn Kết</th>
                  <th class="py-3 px-4 font-semibold text-center">Số SP Dùng</th>
                  <th class="py-3 px-4 font-semibold">Thứ Tự</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="productTypesTableBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>
        </div>

        <!-- Panel 2: Attributes Library (A. Danh sách thuộc tính) -->
        <div id="attributesPanel" class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-stone-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold text-stone-900 font-serif-title">Thư Viện Thuộc Tính Động</h3>
              <p class="text-xs text-stone-400">Quản lý tên, mã thuộc tính, nhóm, kiểu dữ liệu (TEXT, SELECT, MULTI_SELECT, NUMBER, BOOLEAN, COLOR...), giá trị và trạng thái</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <input type="text" id="attrSearchInput" oninput="renderAttributesTable()" placeholder="Tìm tên hoặc mã thuộc tính..." class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-xs text-stone-700 focus:outline-none w-52" />
              <select id="attrGroupFilter" onchange="renderAttributesTable()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-xs text-stone-700 focus:outline-none">
                <option value="all">Tất cả nhóm</option>
                <option value="floral">Hoa &amp; Thành phần</option>
                <option value="appearance">Màu sắc &amp; Kiểu dáng</option>
                <option value="packaging">Bao bì &amp; Phụ kiện</option>
                <option value="specification">Kích thước &amp; Thông số</option>
                <option value="variant">Quy cách &amp; Biến thể</option>
                <option value="policy">Chính sách &amp; Nội dung</option>
                <option value="general">Nhóm chung</option>
              </select>
              <select id="attrTypeFilter" onchange="renderAttributesTable()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-xs text-stone-700 focus:outline-none">
                <option value="all">Tất cả kiểu dữ liệu</option>
                <option value="text">TEXT</option>
                <option value="select">SELECT</option>
                <option value="multi_select">MULTI_SELECT</option>
                <option value="number">NUMBER</option>
                <option value="decimal">DECIMAL</option>
                <option value="boolean">BOOLEAN</option>
                <option value="color">COLOR</option>
                <option value="dimension">DIMENSION</option>
                <option value="date">DATE</option>
                <option value="textarea">TEXTAREA</option>
              </select>
              <select id="attrStatusFilter" onchange="renderAttributesTable()" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-xs text-stone-700 focus:outline-none">
                <option value="all">Tất cả trạng thái</option>
                <option value="active">Đang hoạt động</option>
                <option value="inactive">Đang tắt</option>
              </select>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
                <tr>
                  <th class="py-3 px-4 font-semibold">Thuộc Tính &amp; Mã</th>
                  <th class="py-3 px-4 font-semibold">Nhóm &amp; Kiểu Dữ Liệu</th>
                  <th class="py-3 px-4 font-semibold">Giá Trị / Đơn Vị</th>
                  <th class="py-3 px-4 font-semibold text-center">Loại SP Dùng</th>
                  <th class="py-3 px-4 font-semibold text-center">Dữ Liệu SP</th>
                  <th class="py-3 px-4 font-semibold text-center">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="attributesTableBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>
        </div>

        <!-- Panel 3: Assign Attributes to Product Types (C. Gán thuộc tính) -->
        <div id="typeMappingPanel" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
          <!-- Cột trái: Danh sách loại sản phẩm -->
          <div class="lg:col-span-4 bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-stone-100">
              <h3 class="text-sm font-bold text-stone-900 font-serif-title">1. Chọn Loại Sản Phẩm</h3>
              <p class="text-[11px] text-stone-400">Chọn loại để cấu hình bộ thuộc tính riêng</p>
            </div>
            <div id="mappingTypesList" class="divide-y divide-stone-100 max-h-[540px] overflow-y-auto p-2 space-y-1"></div>
          </div>

          <!-- Cột phải: Bảng cấu hình thuộc tính đã gắn -->
          <div class="lg:col-span-8 bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-stone-100 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="text-base font-bold text-stone-900 font-serif-title">
                  2. Thuộc Tính Của: <span id="mappingSelectedTypeName" class="text-rose-600">--</span>
                </h3>
                <p class="text-xs text-stone-400">Cấu hình Bắt buộc, Cho phép lọc Client, Tạo biến thể, Giá trị mặc định và Thứ tự hiển thị</p>
              </div>
              <button type="button" id="mappingSaveBtn" onclick="saveTypeMappingConfig()" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                Lưu Cấu Hình Loại SP
              </button>
            </div>

            <!-- Thanh thêm thuộc tính vào loại -->
            <div class="px-5 py-3 bg-stone-50/80 border-b border-stone-100 flex flex-wrap items-center gap-2 text-xs">
              <select id="mappingAddAttrSelect" class="flex-1 min-w-[220px] bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
                <option value="">-- Chọn thuộc tính để gắn vào loại này --</option>
              </select>
              <button type="button" onclick="addAttrToSelectedTypeMapping()" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-bold transition flex items-center gap-1">
                <i class="ph ph-plus"></i><span>Gắn Thuộc Tính</span>
              </button>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs text-stone-600">
                <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200">
                  <tr>
                    <th class="py-2.5 px-3 font-semibold w-20">Thứ tự</th>
                    <th class="py-2.5 px-3 font-semibold">Thuộc Tính</th>
                    <th class="py-2.5 px-3 font-semibold text-center">Bắt buộc</th>
                    <th class="py-2.5 px-3 font-semibold text-center">Lọc Client</th>
                    <th class="py-2.5 px-3 font-semibold text-center">Biến thể</th>
                    <th class="py-2.5 px-3 font-semibold text-center">Hiện SP</th>
                    <th class="py-2.5 px-3 font-semibold">Giá Trị Mặc Định</th>
                    <th class="py-2.5 px-3 font-semibold text-right">Gỡ</th>
                  </tr>
                </thead>
                <tbody id="mappingAttributesTableBody" class="divide-y divide-stone-100"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

