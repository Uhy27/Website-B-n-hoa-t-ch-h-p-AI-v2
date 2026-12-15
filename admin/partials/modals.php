<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
  <!-- ================= MODALS SECTION ================= -->

  <!-- MODAL: ORDER DETAILS & PRINT INVOICE -->
  <div id="orderDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeOrderDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Chi Tiết Đơn Hàng & Phiếu Giao Hoa</h3>
          <p class="text-xs text-stone-400" id="detailOrderCodeHeader">Mã đơn: --</p>
        </div>
        <div class="flex items-center space-x-2">
          <button onclick="printOrderInvoice()" class="px-3 py-1.5 bg-stone-900 hover:bg-black text-white rounded-xl text-xs font-semibold flex items-center space-x-1 transition">
            <i class="ph ph-printer"></i>
            <span>In Phiếu Giao</span>
          </button>
          <button onclick="closeOrderDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
            <i class="ph ph-x"></i>
          </button>
        </div>
      </div>

      <div id="orderDetailContent" class="space-y-4 text-xs">
        <!-- Rendered via JS -->
      </div>
    </div>
  </div>

  <!-- PRINT INVOICE CONTAINER (Hidden until print) -->
  <div id="invoicePrintSection" class="hidden"></div>

  <!-- MODAL: UPDATE ORDER STATUS & PHOTO PROOF -->
  <div id="updateOrderModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeUpdateOrderModal()" class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900">Cập Nhật Trạng Thái & Ảnh Thành Phẩm</h3>
          <p class="text-xs text-stone-400" id="modalOrderCodeDisplay">Mã đơn: --</p>
        </div>
        <button onclick="closeUpdateOrderModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleUpdateOrderSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="modalOrderId" />

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Trạng Thái Đơn Hàng Mới:</label>
          <select id="modalOrderStatus" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:ring-1 focus:ring-rose-500 focus:outline-none">
            <option value="pending_payment">0. Chờ thanh toán trực tuyến</option>
            <option value="confirmed">1. Đã xác nhận thanh toán</option>
            <option value="received">1. Đã tiếp nhận đơn</option>
            <option value="preparing">2. Đang cắm hoa tươi</option>
            <option value="photo_ready">3. Đã chụp ảnh duyệt (Photo Proof Ready)</option>
            <option value="delivering">4. Shipper đang giao hỏa tốc</option>
            <option value="completed">5. Giao hoa thành công (Hoàn tất)</option>
            <option value="cancelled">Hủy đơn hàng (Hoàn kho; đơn đã trả không tự hoàn tiền)</option>
          </select>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Link Ảnh Thành Phẩm Hoa (Photo Proof):</label>
          <input 
            type="url" 
            id="modalPhotoProof" 
            placeholder="https://... hoặc uploads/photos/..." 
            class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none"
          />
          <span class="text-[11px] text-stone-400 mt-1 block">Ảnh này sẽ hiển thị cho khách tra cứu trên website trước khi shipper giao.</span>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Ghi Chú Tiến Độ:</label>
          <input 
            type="text" 
            id="modalNote" 
            placeholder="Ví dụ: Hoa đã cắm xong, in băng rôn rõ đẹp..." 
            class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none"
          />
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeUpdateOrderModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" id="modalSaveBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Lưu Thay Đổi
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: QUALITY CHECK (QC) & PHOTO PROOF -->
  <div id="qcModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeQCModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Kiểm Định Chất Lượng Thành Phẩm (QC)</h3>
          <p class="text-xs text-stone-400" id="qcOrderCodeDisplay">Đơn hàng: --</p>
        </div>
        <button onclick="closeQCModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleQCSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="qcOrderId" />

        <div class="p-3 bg-rose-50/70 border border-rose-100 rounded-2xl space-y-2">
          <span class="font-bold text-rose-800 block text-xs">Checklist 5 Tiêu Chí Bắt Buộc Trước Khi Xuất Xưởng:</span>
          
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="qc_fresh" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="text-stone-700 font-medium">1. Cành hoa tươi mới 100%, không dập cánh, đài hoa săn chắc.</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="qc_color" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="text-stone-700 font-medium">2. Đúng tông màu & loài hoa yêu cầu như mô tả mẫu.</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="qc_stems" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="text-stone-700 font-medium">3. Đủ số lượng bông / cành và đúng form dáng (bó/giỏ/hộp).</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="qc_wrap" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="text-stone-700 font-medium">4. Giấy gói lụa & nơ ruy băng chuẩn phong cách thương hiệu.</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="qc_card" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="text-stone-700 font-medium">5. Thiệp mỹ thuật / Băng rôn in đúng nội dung người gửi.</span>
          </label>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Ảnh Chụp Thành Phẩm Thực Tế (Photo Proof URL):</label>
          <input type="url" id="qc_photo_url" required placeholder="https://... hoặc uploads/photos/..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Ghi Chú Kiểm Định:</label>
          <input type="text" id="qc_notes" placeholder="Hoa nở đẹp 80%, giao đúng giờ..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeQCModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" id="qcSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Duyệt Đạt QC & Sẵn Sàng Giao
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT PRODUCT (DYNAMIC MULTI-TYPE, ATTRIBUTES, VARIANTS, IMAGES, COMBO) -->
  <div id="productModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeProductModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-4xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[92vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 id="productModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Thêm Sản Phẩm Mới</h3>
          <p class="text-xs text-stone-400">Chọn danh mục &amp; loại sản phẩm để tải đúng bộ thuộc tính chuyên biệt, biến thể và ảnh</p>
        </div>
        <button type="button" onclick="closeProductModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <div id="prodFormAlert" class="hidden"></div>

      <form onsubmit="handleProductSubmit(event)" class="space-y-5 text-xs">
        <input type="hidden" id="prodEditId" />
        <input type="hidden" id="prodOriginalTypeId" />

        <!-- Bước 1 & 2: Danh mục & Loại sản phẩm -->
        <div class="bg-rose-50/60 border border-rose-200/80 rounded-2xl p-4 space-y-3">
          <h4 class="font-bold text-rose-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
            <i class="ph ph-squares-four"></i>
            <span>1. Phân Loại Sản Phẩm (Danh mục &amp; Loại cấu trúc)</span>
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Danh Mục Hiển Thị *</label>
              <select id="prodCategoryId" required class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none"></select>
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Loại Sản Phẩm * <span class="text-stone-400 font-normal">(Quyết định bộ thuộc tính)</span></label>
              <select id="prodProductTypeId" required onchange="handleAdminProductTypeChange(this.value)" class="w-full bg-white border border-rose-300 rounded-xl px-3 py-2 font-semibold text-stone-900 focus:outline-none focus:ring-2 focus:ring-rose-500"></select>
            </div>
          </div>

          <!-- Cảnh báo khi đổi loại sản phẩm đã có dữ liệu thuộc tính -->
          <div id="prodTypeChangeWarning" class="hidden bg-amber-50 border border-amber-300 rounded-xl p-3 text-xs text-amber-900 space-y-2">
            <div class="font-bold flex items-center gap-1.5 text-amber-800">
              <i class="ph ph-warning text-base text-amber-600"></i>
              <span>Cảnh báo chuyển đổi loại sản phẩm</span>
            </div>
            <div id="prodTypeChangePreviewDetails" class="text-[11px] leading-relaxed"></div>
            <label class="flex items-center gap-2 font-semibold text-amber-900 cursor-pointer pt-1">
              <input type="checkbox" id="prodConfirmTypeChange" class="w-4 h-4 rounded text-amber-600" />
              <span>Tôi xác nhận chuyển loại sản phẩm và chấp nhận gỡ các thuộc tính không tương thích của loại cũ</span>
            </label>
          </div>
        </div>

        <!-- Khối 2: Thông tin chung & Kinh doanh / Vận hành -->
        <div class="bg-stone-50/70 border border-stone-200 rounded-2xl p-4 space-y-3">
          <h4 class="font-bold text-stone-700 uppercase tracking-wider text-[11px]">2. Thông Tin Cơ Bản, Giá &amp; Tồn Kho</h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
              <label class="block font-semibold text-stone-700 mb-1">Tên Sản Phẩm *</label>
              <input type="text" id="prodName" required placeholder="Bó Hoa Hồng Ecuador Đỏ Thắm..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Mã SKU *</label>
              <input type="text" id="prodSku" required placeholder="FLW-ROSE-01" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 font-mono uppercase text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Slug (URL)</label>
              <input type="text" id="prodSlug" placeholder="Tự động tạo từ tên nếu để trống" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 font-mono text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Đơn Vị Tính</label>
              <input type="text" id="prodUnit" placeholder="Bó / Giỏ / Hộp / Bình / Kệ / Chậu..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Tags Tìm Kiếm (phân cách dấu phẩy)</label>
              <input type="text" id="prodTags" placeholder="Bán chạy, Giao 60 phút, Quà tặng VIP" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giá Bán Niêm Yết (VNĐ) *</label>
              <input type="number" id="prodPrice" required min="0" step="1000" placeholder="650000" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giá Vốn (Cost VNĐ) *</label>
              <input type="number" id="prodCostPrice" required min="0" step="1000" placeholder="320000" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giá Gốc Trước Giảm (VNĐ)</label>
              <input type="number" id="prodSalePrice" min="0" step="1000" placeholder="790000" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Số Lượng Tồn Kho *</label>
              <input type="number" id="prodStockQty" required min="0" value="30" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Số Lượng Giữ Chỗ (Reserved)</label>
              <input type="number" id="prodReservedQty" min="0" value="0" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Thời Gian Chuẩn Bị</label>
              <input type="text" id="prodPrepTime" placeholder="60 - 90 phút" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Mô Tả Ngắn</label>
              <input type="text" id="prodShortDesc" placeholder="Giới thiệu ngắn gọn về sản phẩm..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Điều Kiện Vận Chuyển</label>
              <input type="text" id="prodDeliveryCond" placeholder="Giao lạnh / Xe chuyên dụng tránh dập cánh..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Ý Nghĩa &amp; Mô Tả Chi Tiết</label>
              <textarea id="prodMeaning" rows="2" placeholder="Thông điệp và mô tả chi tiết..." class="w-full bg-white border border-stone-300 rounded-xl p-2.5 text-stone-800 focus:outline-none"></textarea>
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Hướng Dẫn Bảo Quản</label>
              <textarea id="prodCareGuide" rows="2" placeholder="Hướng dẫn chăm sóc/bảo quản phù hợp với loại sản phẩm..." class="w-full bg-white border border-stone-300 rounded-xl p-2.5 text-stone-800 focus:outline-none"></textarea>
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Chính Sách Thay Thế Hoa Theo Mùa</label>
              <input type="text" id="prodReplacePolicy" placeholder="Thông báo trước nếu hoa phụ hết mùa..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Ghi Chú Nội Bộ Nhân Viên <span class="text-rose-500 font-normal">(Ẩn khỏi Client)</span></label>
              <input type="text" id="prodInternalNote" placeholder="Lưu ý cho Florist / Kho..." class="w-full bg-amber-50/70 border border-amber-200 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            </div>
          </div>
        </div>

        <!-- Khối 3: Thuộc Tính Riêng Theo Loại Sản Phẩm (Render động 100%) -->
        <div class="bg-white border border-stone-200 rounded-2xl p-4 space-y-3">
          <div class="flex items-center justify-between border-b border-stone-100 pb-2">
            <div>
              <h4 class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                <i class="ph ph-sliders-horizontal text-rose-600"></i>
                <span>3. Thuộc Tính Chuyên Biệt Theo Loại: <span id="prodDynamicTypeBadge" class="text-rose-600">--</span></span>
              </h4>
              <p class="text-[11px] text-stone-400">Chỉ hiển thị đúng các trường đặc trưng của loại sản phẩm đang chọn</p>
            </div>
          </div>
          <div id="prodDynamicAttrsContainer" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Dynamically rendered -->
          </div>
        </div>

        <!-- Khối 4: Thành Phần Combo (Chỉ hiện khi loại là Combo) -->
        <div id="prodComboSection" class="hidden bg-amber-50/60 border border-amber-200 rounded-2xl p-4 space-y-3">
          <div class="flex items-center justify-between">
            <div>
              <h4 class="font-bold text-amber-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                <i class="ph ph-package text-amber-600"></i>
                <span>4. Thành Phần Cấu Thành Combo (Quản lý có cấu trúc)</span>
              </h4>
              <p class="text-[11px] text-amber-700">Gắn trực tiếp sản phẩm thành phần hoặc định lượng rõ ràng trong bộ combo</p>
            </div>
            <button type="button" onclick="addProductComboRow()" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold text-[11px] flex items-center gap-1">
              <i class="ph ph-plus"></i><span>Thêm Thành Phần</span>
            </button>
          </div>
          <div id="prodComboRowsContainer" class="space-y-2"></div>
        </div>

        <!-- Khối 5: Thư Viện Nhiều Ảnh -->
        <div class="bg-stone-50/70 border border-stone-200 rounded-2xl p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                <i class="ph ph-images text-rose-600"></i>
                <span>5. Thư Viện Hình Ảnh Sản Phẩm</span>
              </h4>
              <p class="text-[11px] text-stone-400">Hỗ trợ nhiều ảnh, tải ảnh trực tiếp (JPG/PNG/WEBP ≤ 5MB), sắp xếp thứ tự &amp; chọn ảnh đại diện</p>
            </div>
            <label class="px-3 py-1.5 bg-stone-900 hover:bg-black text-white rounded-xl font-bold cursor-pointer flex items-center gap-1.5 text-[11px]">
              <i class="ph ph-upload-simple"></i>
              <span>Tải Ảnh Từ Máy</span>
              <input type="file" id="prodImageFiles" multiple accept=".jpg,.jpeg,.png,.webp,.gif" onchange="handleAdminUploadImages(this)" class="hidden" />
            </label>
          </div>
          <div class="flex gap-2">
            <input type="text" id="prodAddImageUrlInput" placeholder="Hoặc dán URL ảnh (https://... hoặc uploads/products/...)" class="flex-1 bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            <button type="button" onclick="addProductImageUrlFromInput()" class="px-3 py-2 bg-rose-100 hover:bg-rose-200 text-rose-700 rounded-xl font-bold">+ Thêm Ảnh</button>
          </div>
          <div id="prodImagesGalleryList" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
        </div>

        <!-- Khối 6: Biến Thể Sản Phẩm -->
        <div class="bg-white border border-stone-200 rounded-2xl p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                <i class="ph ph-git-branch text-purple-600"></i>
                <span>6. Biến Thể Sản Phẩm (SKU, Giá &amp; Tồn Kho Riêng)</span>
              </h4>
              <p id="prodVariantAttrSummary" class="text-[11px] text-stone-400">Không bắt buộc nếu sản phẩm chỉ bán 1 phiên bản tiêu chuẩn</p>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" id="btnAutoGenVariants" onclick="autoGenerateVariantsFromAttributes()" class="hidden px-3 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 rounded-xl font-bold text-[11px] transition">
                Tạo nhanh từ thuộc tính biến thể
              </button>
              <button type="button" onclick="addProductVariantRow()" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold text-[11px] flex items-center gap-1">
                <i class="ph ph-plus"></i><span>Thêm Biến Thể</span>
              </button>
            </div>
          </div>
          <div id="prodVariantsContainer" class="space-y-2"></div>
        </div>

        <div class="flex items-center space-x-6 pt-1">
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="prodIsActive" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="font-medium text-stone-700">Hiển thị mở bán trên website</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="prodIsFeatured" checked class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500" />
            <span class="font-medium text-stone-700">Đánh dấu nổi bật</span>
          </label>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeProductModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">Hủy</button>
          <button type="submit" id="prodSaveBtn" class="px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">Lưu Sản Phẩm</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: PRODUCT ADMIN DETAIL VIEW -->
  <div id="productDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeProductDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-4xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <h3 id="prodDetailTitle" class="font-bold text-base text-stone-900 font-serif-title">Chi Tiết Sản Phẩm</h3>
        <button type="button" onclick="closeProductDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <div id="prodDetailContent" class="space-y-4 text-xs"></div>
    </div>
  </div>

  <!-- MODAL: CREATE / EDIT PRODUCT TYPE & ASSIGN ATTRIBUTES -->
  <div id="productTypeModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeProductTypeModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <h3 id="ptModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Quản Lý Loại Sản Phẩm</h3>
        <button type="button" onclick="closeProductTypeModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400"><i class="ph ph-x"></i></button>
      </div>
      <div id="ptFormAlert" class="hidden"></div>
      <form onsubmit="handleProductTypeSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="ptEditId" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Loại Sản Phẩm *</label>
            <input type="text" id="ptName" required placeholder="VD: Bó hoa, Bình hoa..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Mã Code (duy nhất)</label>
            <input type="text" id="ptCode" placeholder="bouquet" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Icon (Phosphor class)</label>
            <input type="text" id="ptIcon" value="ph-flower-lotus" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono" />
          </div>
          <div class="grid grid-cols-2 gap-2">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Thứ tự</label>
              <input type="number" id="ptSortOrder" min="0" value="1" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
            </div>
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Trạng thái</label>
              <select id="ptStatus" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2">
                <option value="active">Hiển thị</option>
                <option value="hidden">Đang ẩn</option>
              </select>
            </div>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mô Tả</label>
          <textarea id="ptDesc" rows="2" class="w-full bg-stone-50 border border-stone-300 rounded-xl p-2.5"></textarea>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1.5">Bộ Thuộc Tính Áp Dụng Cho Loại Này (Tick chọn, thiết lập Bắt buộc / Lọc / Biến thể / Hiện SP / Thứ tự)</label>
          <div id="ptAttributesAssignList" class="border border-stone-200 rounded-2xl max-h-60 overflow-y-auto divide-y divide-stone-100 bg-stone-50/50 p-2 space-y-1"></div>
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end gap-2">
          <button type="button" onclick="closeProductTypeModal()" class="px-4 py-2 bg-stone-100 text-stone-600 rounded-xl">Hủy</button>
          <button type="submit" id="ptSaveBtn" class="px-5 py-2 bg-rose-600 text-white rounded-xl font-bold">Lưu Loại Sản Phẩm</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CREATE / EDIT / DETAIL DYNAMIC ATTRIBUTE -->
  <div id="attributeModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeAttributeModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[92vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <h3 id="attrModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Quản Lý Thuộc Tính Động</h3>
        <button type="button" onclick="closeAttributeModal()" aria-label="Đóng thuộc tính" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400"><i class="ph ph-x"></i></button>
      </div>
      <div id="attrFormAlert" class="hidden"></div>
      <form onsubmit="handleAttributeSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="attrEditId" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Thuộc Tính *</label>
            <input type="text" id="attrName" required oninput="onAttributeNameInput()" placeholder="VD: Số tầng, Màu sắc, Kiểu gói..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Mã Thuộc Tính (Key / Slug)</label>
            <input type="text" id="attrCode" placeholder="Tự sinh nếu để trống (VD: color)" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nhóm Thuộc Tính</label>
            <select id="attrGroup" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2">
              <option value="floral">Hoa &amp; Thành phần</option>
              <option value="appearance">Màu sắc &amp; Kiểu dáng</option>
              <option value="packaging">Bao bì &amp; Phụ kiện</option>
              <option value="specification">Kích thước &amp; Thông số</option>
              <option value="variant">Quy cách &amp; Biến thể</option>
              <option value="policy">Chính sách &amp; Nội dung</option>
              <option value="general" selected>Nhóm chung</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Kiểu Dữ Liệu *</label>
            <select id="attrDataType" onchange="toggleAttrOptionsBlock()" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2">
              <option value="text">TEXT (Nhập nội dung tự do)</option>
              <option value="select">SELECT (Chọn 1 giá trị)</option>
              <option value="multi_select">MULTI_SELECT (Chọn nhiều giá trị)</option>
              <option value="number">NUMBER (Số nguyên)</option>
              <option value="decimal">DECIMAL (Số thập phân)</option>
              <option value="boolean">BOOLEAN (Có / Không)</option>
              <option value="color">COLOR (Chọn màu sắc)</option>
              <option value="dimension">DIMENSION (Kích thước D×R×C)</option>
              <option value="date">DATE (Ngày tháng)</option>
              <option value="textarea">TEXTAREA (Đoạn văn dài)</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Đơn Vị Đo (nếu có)</label>
            <input type="text" id="attrUnit" placeholder="cm, cành, tầng, bông..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Thứ Tự Hiển Thị</label>
            <input type="number" id="attrSortOrder" min="0" value="0" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mô Tả Ngắn</label>
          <input type="text" id="attrDesc" placeholder="Giải thích ý nghĩa thuộc tính cho nhân viên nhập liệu..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2" />
        </div>

        <!-- B. Quản lý danh sách giá trị trực quan -->
        <div id="attrOptionsBlock" class="hidden bg-stone-50/80 border border-stone-200 rounded-2xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <div>
              <span class="font-bold text-stone-800 block">Danh Sách Giá Trị Thuộc Tính</span>
              <span class="text-[11px] text-stone-400">Thêm, sửa, sắp xếp hoặc xóa các lựa chọn cho thuộc tính này</span>
            </div>
            <button type="button" onclick="addAttrOptionRow()" class="px-3 py-1.5 bg-stone-900 hover:bg-black text-white rounded-xl font-bold text-[11px] flex items-center gap-1">
              <i class="ph ph-plus"></i><span>Thêm Giá Trị</span>
            </button>
          </div>
          <div id="attrOptionsRowsList" class="space-y-2 max-h-56 overflow-y-auto pr-1"></div>
        </div>

        <div class="flex flex-wrap items-center gap-5">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="attrIsFilterable" class="w-4 h-4 rounded text-rose-600" />
            <span class="font-medium text-stone-700">Mặc định cho phép lọc Client</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="attrIsActive" checked class="w-4 h-4 rounded text-rose-600" />
            <span class="font-medium text-stone-700">Đang hoạt động</span>
          </label>
        </div>

        <!-- Thông tin loại SP đang sử dụng thuộc tính này (hiện khi Sửa/Chi tiết) -->
        <div id="attrUsageDetailSection" class="hidden bg-rose-50/50 border border-rose-200/70 rounded-2xl p-3.5 space-y-2">
          <div class="flex items-center justify-between">
            <span class="font-bold text-rose-900">Loại Sản Phẩm Đang Sử Dụng Thuộc Tính Này</span>
            <span id="attrUsageCountBadge" class="text-[11px] font-semibold text-rose-700"></span>
          </div>
          <div id="attrAssignedTypesSummary" class="flex flex-wrap gap-1.5"></div>
          <div id="attrSampleProductsSummary" class="text-[11px] text-stone-500"></div>
        </div>

        <div class="pt-3 border-t border-stone-100 flex justify-end gap-2">
          <button type="button" onclick="closeAttributeModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-semibold">Hủy</button>
          <button type="submit" id="attrSaveBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm">Lưu Thuộc Tính</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT CATEGORY -->
  <div id="categoryModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeCategoryModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 id="catModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Thêm Danh Mục Mới</h3>
          <p class="text-xs text-stone-400">Thông tin chuẩn SEO, phân cấp và hiển thị danh mục sản phẩm</p>
        </div>
        <button onclick="closeCategoryModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <div id="catFormAlert" class="hidden mb-3 p-3 rounded-xl text-xs font-semibold"></div>

      <form onsubmit="handleCategorySubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="catEditId" />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Danh Mục <span class="text-rose-600">*</span></label>
            <input type="text" id="catName" required oninput="onCategoryNameInput()" placeholder="Ví dụ: Hoa Khai Trương" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Mã Danh Mục</label>
            <input type="text" id="catCode" placeholder="Tự động tạo nếu để trống (VD: DM-HKT-01)" class="w-full uppercase font-mono bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Slug (URL SEO) <span class="text-rose-600">*</span></label>
            <input type="text" id="catSlug" required oninput="this.dataset.manual='1'" placeholder="hoa-khai-truong" class="w-full font-mono bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Danh Mục Cha (Phân Cấp)</label>
            <select id="catParentId" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none">
              <option value="">-- Danh mục gốc (Không có cha) --</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Thứ Tự Hiển Thị</label>
            <input type="number" id="catDisplayOrder" min="0" value="0" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Trạng Thái Hiển Thị</label>
            <select id="catStatus" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:outline-none">
              <option value="active">Hiển thị (Hoạt động trên web)</option>
              <option value="hidden">Ẩn (Không hiện bên Client)</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Icon (Phosphor Class)</label>
            <input type="text" id="catIcon" value="ph-flower-lotus" class="w-full font-mono bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Huy Hiệu (Badge)</label>
            <input type="text" id="catBadge" placeholder="Mới, Hot, VIP..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Hình Ảnh Đại Diện (URL)</label>
          <div class="flex items-center gap-3">
            <input type="text" id="catImage" oninput="previewCategoryImage(this.value)" placeholder="https://..." class="flex-1 bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
            <img id="catImagePreview" src="" alt="Preview" class="hidden w-12 h-12 rounded-xl object-cover border border-stone-200 flex-shrink-0" />
          </div>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mô Tả Ngắn</label>
          <textarea id="catDescription" rows="2" placeholder="Mô tả đặc trưng của danh mục hoa..." class="w-full bg-stone-50 border border-stone-300 rounded-xl p-2.5 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none"></textarea>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeCategoryModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">Hủy</button>
          <button type="submit" id="catSaveBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">Lưu Danh Mục</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CATEGORY DETAIL -->
  <div id="categoryDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeCategoryDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-3xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Chi Tiết Danh Mục Sản Phẩm</h3>
          <p class="text-xs text-stone-400" id="catDetailSubtitle">--</p>
        </div>
        <button onclick="closeCategoryDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <div id="categoryDetailBody" class="space-y-4 text-xs"></div>
    </div>
  </div>

  <!-- MODAL: SAFE DELETE CATEGORY -->
  <div id="categoryDeleteModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeCategoryDeleteModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Xác Nhận Xóa Danh Mục</h3>
          <p class="text-xs text-stone-400" id="catDeleteTitle">--</p>
        </div>
        <button onclick="closeCategoryDeleteModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <div id="catDeleteBody" class="space-y-4 text-xs"></div>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT MATERIAL -->
  <div id="materialModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeMaterialModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 id="matModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Thêm Nguyên Vật Liệu Hoa Mới</h3>
          <p class="text-xs text-stone-400">Kiểm soát tồn kho hoa cành và phụ liệu xưởng</p>
        </div>
        <button onclick="closeMaterialModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleMaterialSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="matEditId" />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Nguyên Liệu / Hoa *</label>
            <input type="text" id="matName" required placeholder="Hoa Hồng Đỏ Ecuador..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Mã SKU *</label>
            <input type="text" id="matSku" placeholder="MAT-HOA-01" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nhóm Vật Liệu *</label>
            <select id="matCategory" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
              <option value="flower_fresh">Hoa tươi cắt cành</option>
              <option value="wrapping_paper">Giấy gói lụa Hàn Quốc</option>
              <option value="ribbon">Ruy băng voan / lụa</option>
              <option value="basket_vase">Giỏ gỗ / Bình cắm</option>
              <option value="accessories">Xốp Oasis / Phụ kiện</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Đơn Vị Tính *</label>
            <input type="text" id="matUnit" required placeholder="Cành, Bó, Cuộn, Tờ..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Số Lượng Tồn Ban Đầu *</label>
            <input type="number" id="matQty" required min="0" value="50" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Ngưỡng Báo Thiếu Hàng *</label>
            <input type="number" id="matMinAlert" required min="1" value="10" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Đơn Giá Vốn Nhập (VND) *</label>
            <input type="number" id="matCost" required min="0" step="500" placeholder="18000" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nhà Cung Cấp</label>
            <input type="text" id="matSupplier" placeholder="Dalay Farm Đà Lạt..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
          </div>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeMaterialModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Lưu Vật Tư
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADJUST MATERIAL STOCK -->
  <div id="materialAdjustModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeMaterialAdjustModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Điều Chỉnh Tồn Kho Vật Tư</h3>
          <p class="text-xs text-stone-400" id="matAdjustNameDisplay">Vật tư: --</p>
        </div>
        <button onclick="closeMaterialAdjustModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleMaterialAdjustSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="matAdjustId" />

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Số Lượng Thay Đổi (+ Nhập Thêm, - Xuất Hỏng):</label>
          <input type="number" id="matAdjustQty" required placeholder="Ví dụ: 50 hoặc -5" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Lý Do Điều Chỉnh:</label>
          <select id="matAdjustReason" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
            <option value="Nhập thêm lô hoa mới">Nhập thêm lô hoa mới từ vườn</option>
            <option value="Hao hụt, gãy cành trong vận chuyển">Hao hụt / gãy cành khi vận chuyển</option>
            <option value="Kiểm kê đối soát định kỳ">Kiểm kê định kỳ xưởng hoa</option>
          </select>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeMaterialAdjustModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Xác Nhận Cập Nhật
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT PROMOTION -->
  <div id="promotionModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closePromotionModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-3xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[92vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 id="promoModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Tạo Chương Trình Khuyến Mãi</h3>
          <p class="text-xs text-stone-400">Thiết lập điều kiện giảm giá, lịch chạy tự động (Asia/Ho_Chi_Minh) & phạm vi áp dụng</p>
        </div>
        <button onclick="closePromotionModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <div id="promoFormAlert" class="hidden mb-3 p-3 rounded-xl text-xs font-semibold"></div>
      <div id="promoLockNotice" class="hidden mb-3 p-3 rounded-xl text-xs bg-amber-50 border border-amber-200 text-amber-800">
        <i class="ph ph-lock-key mr-1"></i> Chương trình đã phát sinh đơn hàng áp dụng nên mã gốc và giá trị giảm được khóa để bảo toàn dữ liệu đối soát. Bạn vẫn có thể sửa tên, mô tả, gia hạn thời gian hoặc tăng số lượt sử dụng.
      </div>

      <form onsubmit="handlePromotionSubmit(event)" class="space-y-5 text-xs">
        <input type="hidden" id="promoEditId" />

        <!-- Nhóm 1: Thông tin chiến dịch & Mã -->
        <div class="p-4 rounded-2xl bg-stone-50/80 border border-stone-200/80 space-y-3">
          <div class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
            <i class="ph ph-megaphone text-rose-600 text-sm"></i>
            <span>1. Thông Tin Chương Trình & Mã Khuyến Mãi</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
              <label class="block font-semibold text-stone-700 mb-1">Tên Chương Trình <span class="text-rose-600">*</span></label>
              <input type="text" id="promoName" required placeholder="Ví dụ: Tuần Lễ Hoa Khai Trương / Sinh Nhật Tháng 11..." class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:ring-1 focus:ring-rose-500 focus:outline-none" />
            </div>

            <div id="promoModeWrap">
              <label class="block font-semibold text-stone-700 mb-1">Hình Thức Mã</label>
              <select id="promoCodeMode" onchange="onPromoCodeModeChange()" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
                <option value="single">Một mã chung cho chiến dịch</option>
                <option value="batch">Tạo nhiều mã riêng biệt ngẫu nhiên</option>
              </select>
            </div>

            <div id="promoBatchCountWrap" class="hidden">
              <label class="block font-semibold text-stone-700 mb-1">Số Lượng Mã Riêng (2–50 mã)</label>
              <input type="number" id="promoBatchCount" min="2" max="50" value="5" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-mono focus:outline-none" />
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Tiền Tố Mã (Prefix)</label>
              <div class="flex gap-2">
                <input type="text" id="promoPrefix" value="BLOOM" maxlength="12" placeholder="BLOOM, FLOWER..." class="w-32 uppercase font-mono bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
                <button type="button" id="btnGenPromoCode" onclick="generatePromotionCode()" class="flex-1 px-3 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-semibold transition flex items-center justify-center gap-1">
                  <i class="ph ph-sparkle"></i>
                  <span>Tạo Mã Tự Động</span>
                </button>
              </div>
            </div>

            <div id="promoSingleCodeWrap">
              <label class="block font-semibold text-stone-700 mb-1">Mã Khuyến Mãi (Code) <span class="text-rose-600">*</span></label>
              <input type="text" id="promoCode" oninput="checkPromoCodeDuplicate()" placeholder="BLOOM10, FLOWER20..." class="w-full uppercase font-mono bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-bold focus:ring-1 focus:ring-rose-500 focus:outline-none" />
              <span id="promoCodeCheckMsg" class="text-[11px] mt-1 block text-stone-400">Có thể nhập thủ công hoặc bấm "Tạo Mã Tự Động".</span>
            </div>

            <div class="sm:col-span-2">
              <label class="block font-semibold text-stone-700 mb-1">Mô Tả Chương Trình</label>
              <textarea id="promoDesc" rows="2" placeholder="Nội dung hiển thị cho khách hàng về ưu đãi và điều kiện..." class="w-full bg-white border border-stone-300 rounded-xl p-2.5 text-stone-800 focus:outline-none"></textarea>
            </div>
          </div>
        </div>

        <!-- Nhóm 2: Loại giảm giá & Giới hạn tiền -->
        <div class="p-4 rounded-2xl bg-stone-50/80 border border-stone-200/80 space-y-3">
          <div class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
            <i class="ph ph-percent text-rose-600 text-sm"></i>
            <span>2. Mức Giảm Giá & Giới Hạn Đơn Hàng</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Loại Giảm Giá <span class="text-rose-600">*</span></label>
              <select id="promoDiscountType" onchange="onPromoDiscountTypeChange()" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:outline-none">
                <option value="percentage">Giảm theo phần trăm (%)</option>
                <option value="fixed_amount">Giảm số tiền cố định (VNĐ)</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giá Trị Giảm <span class="text-rose-600">*</span></label>
              <div class="relative flex items-center">
                <input type="number" id="promoDiscountValue" required min="1" step="any" placeholder="10" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 pr-14 text-stone-900 font-mono font-bold focus:outline-none" />
                <span id="promoValueUnit" class="absolute right-3 font-bold text-rose-600 text-[11px] bg-rose-50 px-2 py-0.5 rounded">%</span>
              </div>
            </div>

            <div id="promoMaxDiscountWrap">
              <label class="block font-semibold text-stone-700 mb-1">Giảm Tối Đa (Khi dùng %)</label>
              <div class="relative flex items-center">
                <input type="number" id="promoMaxDiscount" min="0" step="1000" placeholder="100000" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 pr-14 text-stone-800 font-mono focus:outline-none" />
                <span class="absolute right-3 text-stone-400 text-[11px]">VNĐ</span>
              </div>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giá Trị Đơn Tối Thiểu</label>
              <div class="relative flex items-center">
                <input type="number" id="promoMinOrder" min="0" step="10000" value="0" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 pr-14 text-stone-800 font-mono focus:outline-none" />
                <span class="absolute right-3 text-stone-400 text-[11px]">VNĐ</span>
              </div>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Giảm Tối Đa Mỗi Đơn</label>
              <div class="relative flex items-center">
                <input type="number" id="promoMaxPerOrder" min="0" step="1000" placeholder="Không giới hạn" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 pr-14 text-stone-800 font-mono focus:outline-none" />
                <span class="absolute right-3 text-stone-400 text-[11px]">VNĐ</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Nhóm 3: Lượt dùng & Lịch chạy -->
        <div class="p-4 rounded-2xl bg-stone-50/80 border border-stone-200/80 space-y-3">
          <div class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
            <i class="ph ph-clock text-rose-600 text-sm"></i>
            <span>3. Lượt Sử Dụng, Hẹn Giờ & Trạng Thái (GMT+7 Việt Nam)</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Tổng Số Lượt Sử Dụng</label>
              <input type="number" id="promoUsageLimit" min="0" value="100" placeholder="0 = Không giới hạn" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-mono focus:outline-none" />
              <span class="text-[10px] text-stone-400">Nhập 0 nếu không giới hạn tổng lượt.</span>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Số Lượt Mỗi Khách</label>
              <input type="number" id="promoPerUserLimit" min="0" value="1" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-mono focus:outline-none" />
              <span class="text-[10px] text-stone-400">Mỗi tài khoản / SĐT (0 = không giới hạn).</span>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Trạng Thái Phát Hành</label>
              <select id="promoStatus" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:outline-none">
                <option value="active">Kích hoạt (Tự lên lịch / Đang diễn ra)</option>
                <option value="draft">Lưu Nháp (Chưa cho áp dụng)</option>
                <option value="paused">Tạm dừng</option>
              </select>
            </div>

            <div class="sm:col-span-1">
              <label class="block font-semibold text-stone-700 mb-1">Ngày Giờ Bắt Đầu <span class="text-rose-600">*</span></label>
              <input type="datetime-local" id="promoStartAt" required class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-mono focus:outline-none" />
            </div>

            <div class="sm:col-span-1">
              <label class="block font-semibold text-stone-700 mb-1">Ngày Giờ Kết Thúc <span class="text-rose-600">*</span></label>
              <input type="datetime-local" id="promoEndAt" required class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-mono focus:outline-none" />
            </div>
          </div>
        </div>

        <!-- Nhóm 4: Phạm vi & Đối tượng -->
        <div class="p-4 rounded-2xl bg-stone-50/80 border border-stone-200/80 space-y-3">
          <div class="font-bold text-stone-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
            <i class="ph ph-funnel text-rose-600 text-sm"></i>
            <span>4. Phạm Vi Sản Phẩm & Điều Kiện Khách Hàng</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Phạm Vi Áp Dụng</label>
              <select id="promoScopeType" onchange="onPromoScopeTypeChange()" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:outline-none">
                <option value="all">Toàn bộ sản phẩm</option>
                <option value="category">Chỉ áp dụng cho danh mục cụ thể</option>
                <option value="product">Chỉ áp dụng cho sản phẩm cụ thể</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Đối Tượng Khách Hàng</label>
              <select id="promoCustomerScope" class="w-full bg-white border border-stone-300 rounded-xl px-3 py-2 text-stone-800 font-semibold focus:outline-none">
                <option value="all">Tất cả khách hàng</option>
                <option value="new_customer">Chỉ khách hàng mới (Đơn đầu tiên)</option>
                <option value="vip">Chỉ khách hàng VIP (Từ 5 đơn / 3tr+)</option>
              </select>
            </div>
          </div>

          <div id="promoCategorySelectorWrap" class="hidden pt-2">
            <label class="block font-semibold text-stone-700 mb-1.5">Chọn Các Danh Mục Được Áp Dụng:</label>
            <div id="promoCategoryChecklist" class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-40 overflow-y-auto bg-white p-3 rounded-xl border border-stone-200"></div>
          </div>

          <div id="promoProductSelectorWrap" class="hidden pt-2 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <label class="font-semibold text-stone-700">Chọn Các Sản Phẩm Được Áp Dụng:</label>
              <input type="text" id="promoProductSearch" oninput="filterPromoProductChecklist(this.value)" placeholder="Lọc nhanh tên / SKU..." class="bg-white border border-stone-200 rounded-lg px-2.5 py-1 text-[11px] w-44 focus:outline-none" />
            </div>
            <div id="promoProductChecklist" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-48 overflow-y-auto bg-white p-3 rounded-xl border border-stone-200"></div>
          </div>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closePromotionModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">Hủy</button>
          <button type="submit" id="promoSaveBtn" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">Lưu Chương Trình</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: PROMOTION DETAIL & USAGE HISTORY -->
  <div id="promotionDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closePromotionDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-4xl w-full p-6 shadow-2xl z-10 border border-stone-200 max-h-[92vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Chi Tiết Chương Trình Khuyến Mãi</h3>
          <p class="text-xs text-stone-400" id="promoDetailSubtitle">--</p>
        </div>
        <button onclick="closePromotionDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <div id="promotionDetailBody" class="space-y-4 text-xs"></div>
    </div>
  </div>

  <!-- MODAL: ADD / EDIT STAFF -->
  <div id="staffModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeStaffModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 id="staffModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Cấp Tài Khoản Nhân Sự Mới</h3>
          <p class="text-xs text-stone-400">Phân quyền chức vụ cửa hàng</p>
        </div>
        <button onclick="closeStaffModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleStaffSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="staffEditId" />

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Họ Và Tên Nhân Sự *</label>
          <input type="text" id="staffName" required placeholder="Nguyễn Văn A..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Email Đăng Nhập *</label>
          <input type="email" id="staffEmail" required placeholder="staff@bloomora.vn" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Số Điện Thoại</label>
          <input type="text" id="staffPhone" placeholder="0908xxxxxx" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Vai Trò Chức Vụ (RBAC) *</label>
          <select id="staffRoleId" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none">
            <option value="1">1. Quản Trị Viên Tối Cao (Admin)</option>
            <option value="4">4. Quản Lý Cửa Hàng (Manager)</option>
            <option value="2">2. Nghệ Nhân Cắm Hoa (Florist)</option>
            <option value="5">5. Nhân Viên Giao Vận (Shipper)</option>
            <option value="6">6. Thủ Kho Hoa & Vật Liệu (Warehouse)</option>
          </select>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1" id="staffPasswordLabel">Mật Khẩu *</label>
          <input type="password" id="staffPassword" placeholder="••••••••" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none" />
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeStaffModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Lưu Nhân Sự
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: REJECT REVIEW -->
  <div id="rejectReviewModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeRejectModal()" class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Từ Chối Đánh Giá Vi Phạm</h3>
          <p class="text-xs text-stone-400">Ghi nhận lý do kiểm duyệt không hợp lệ</p>
        </div>
        <button onclick="closeRejectModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleRejectSubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="rejectReviewId" />

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Chọn hoặc nhập lý do từ chối:</label>
          <select id="rejectPresetReason" onchange="if(this.value) document.getElementById('rejectCustomReason').value = this.value" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 mb-2 focus:outline-none">
            <option value="">-- Chọn lý do mẫu --</option>
            <option value="Nội dung chứa từ ngữ thô tục, xúc phạm hoặc kích động">Từ ngữ thô tục, xúc phạm</option>
            <option value="Hình ảnh đính kèm không liên quan đến hoa hoặc không phù hợp">Ảnh không phù hợp / không liên quan</option>
            <option value="Đánh giá có tính chất spam, quảng cáo hoặc thông tin sai lệch">Spam / Quảng cáo</option>
            <option value="Nội dung để lộ thông tin riêng tư cá nhân">Lộ thông tin cá nhân</option>
          </select>

          <textarea id="rejectCustomReason" required rows="3" placeholder="Nhập lý do chi tiết từ chối..." class="w-full bg-stone-50 border border-stone-300 rounded-xl p-2.5 text-stone-800 focus:outline-none"></textarea>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" id="rejectSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition">
            Xác Nhận Từ Chối
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: REPLY REVIEW -->
  <div id="replyReviewModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeReplyModal()" class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 border border-stone-200">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <div>
          <h3 class="font-bold text-base text-stone-900 font-serif-title">Phản Hồi Chính Thức Từ Bloomora</h3>
          <p class="text-xs text-stone-400" id="replyModalCustomerName">Gửi lời cảm ơn hoặc hỗ trợ khách hàng</p>
        </div>
        <button onclick="closeReplyModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x"></i>
        </button>
      </div>

      <form onsubmit="handleReplySubmit(event)" class="space-y-4 text-xs">
        <input type="hidden" id="replyReviewId" />

        <div class="p-3 bg-stone-50 rounded-xl border border-stone-100 text-stone-700">
          <span class="block text-[11px] text-stone-400 font-semibold mb-1">Nhận xét của khách:</span>
          <p id="replyModalReviewText" class="italic text-xs"></p>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Nội dung phản hồi công khai của Shop:</label>
          <textarea id="replyContentInput" required rows="4" 
                    placeholder="Dạ Bloomora chân thành cảm ơn quý khách đã tin tưởng và ủng hộ..."
                    class="w-full bg-stone-50 border border-stone-300 rounded-xl p-3 text-stone-800 focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
          <span class="text-[11px] text-stone-400 mt-1 block">Phản hồi này sẽ được hiển thị công khai ngay dưới đánh giá của khách trên trang sản phẩm.</span>
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-end space-x-2">
          <button type="button" onclick="closeReplyModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-medium transition">
            Hủy
          </button>
          <button type="submit" id="replySubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow transition flex items-center space-x-1.5">
            <i class="ph ph-paper-plane-right"></i>
            <span>Đăng Phản Hồi</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: UPLOAD NHIỀU ẢNH VÀO THƯ MỤC SẢN PHẨM -->
  <div id="bulkImageUploadModal" class="fixed inset-0 z-[65] hidden flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-stone-100 p-6">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <h3 class="font-serif-title text-lg font-bold text-stone-900">Tải Lên Nhiều Ảnh Sản Phẩm</h3>
        <button type="button" onclick="closeBulkImageUploadModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-500">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <form onsubmit="handleBulkImageUploadSubmit(event)" class="space-y-4 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Sản phẩm <span class="text-rose-600">*</span></label>
            <select id="bulkImgProdSelect" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800"></select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Loại ảnh</label>
            <select id="bulkImgTypeSelect" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800">
              <option value="detail">Ảnh chi tiết (4:5 WebP)</option>
              <option value="main">Ảnh đại diện chính (1:1 WebP + Thumbnail)</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nguồn ảnh</label>
            <select id="bulkImgPlatform" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800">
              <option value="local_upload">Chụp thực tế / Tải lên nội bộ</option>
              <option value="unsplash">Unsplash</option>
              <option value="pexels">Pexels</option>
              <option value="pixabay">Pixabay</option>
              <option value="ai_generated">AI Generated (ghi rõ nguồn AI)</option>
              <option value="unknown">Khác</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tác giả / Studio</label>
            <input type="text" id="bulkImgAuthor" placeholder="VD: Bloomora Studio / Tên tác giả" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800" />
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">URL nguồn (nếu lấy từ Pexels/Unsplash/Pixabay)</label>
          <input type="url" id="bulkImgSourceUrl" placeholder="https://..." class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Thông tin giấy phép</label>
            <input type="text" id="bulkImgLicenseInfo" placeholder="VD: Pexels Free Commercial License" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-800" />
          </div>
          <label class="flex items-center space-x-2 pt-4 cursor-pointer">
            <input type="checkbox" id="bulkImgLicenseVerified" class="rounded text-rose-600 focus:ring-rose-500" />
            <span class="font-semibold text-stone-700">Đã xác minh quyền sử dụng thương mại</span>
          </label>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Chọn nhiều tệp ảnh (tối đa 10 ảnh/lần) <span class="text-rose-600">*</span></label>
          <input type="file" id="bulkImgFilesInput" multiple accept="image/*" required onchange="previewBulkSelectedImages(this.files)" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 text-stone-700" />
          <div id="bulkImgPreviewWrap" class="grid grid-cols-4 gap-2 mt-2"></div>
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeBulkImageUploadModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Hủy</button>
          <button type="submit" id="bulkImgSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Tải Lên &amp; Chuẩn Hóa</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CHỈNH SỬA NGUỒN, GIẤY PHÉP & THAY THẾ ẢNH -->
  <div id="editImageMetaModal" class="fixed inset-0 z-[65] hidden flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-stone-100 p-6">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
        <h3 class="font-serif-title text-lg font-bold text-stone-900">Chi Tiết &amp; Bản Quyền Hình Ảnh</h3>
        <button type="button" onclick="closeEditImageMetaModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-500">
          <i class="ph ph-x"></i>
        </button>
      </div>
      <form onsubmit="handleEditImageMetaSubmit(event)" class="space-y-3 text-xs">
        <input type="hidden" id="editImgId" />
        <div class="flex items-center gap-3 p-3 bg-stone-50 rounded-2xl border border-stone-200">
          <img id="editImgPreview" src="" alt="" class="w-16 h-16 rounded-xl object-cover border border-stone-200 bg-white" />
          <div class="min-w-0 flex-1">
            <div id="editImgPathText" class="font-mono text-[11px] text-stone-700 truncate"></div>
            <div id="editImgSpecsText" class="text-[11px] text-stone-400 mt-0.5"></div>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Loại ảnh</label>
            <select id="editImgType" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2">
              <option value="main">Ảnh đại diện (main)</option>
              <option value="detail">Ảnh chi tiết (detail)</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Thứ tự hiển thị</label>
            <input type="number" id="editImgSortOrder" min="1" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2" />
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mô tả Alt Text (SEO)</label>
          <input type="text" id="editImgAlt" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nền tảng nguồn</label>
            <select id="editImgPlatform" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2">
              <option value="local_upload">Nội bộ / Tự chụp</option>
              <option value="unsplash">Unsplash</option>
              <option value="pexels">Pexels</option>
              <option value="pixabay">Pixabay</option>
              <option value="ai_generated">AI Generated</option>
              <option value="unknown">Khác</option>
            </select>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tác giả</label>
            <input type="text" id="editImgAuthor" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2" />
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">URL nguồn ảnh</label>
          <input type="text" id="editImgSourceUrl" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2" />
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Thông tin giấy phép</label>
          <input type="text" id="editImgLicenseInfo" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2" />
        </div>
        <div class="flex items-center justify-between pt-1">
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="editImgLicenseVerified" class="rounded text-rose-600 focus:ring-rose-500" />
            <span class="font-semibold text-stone-700">Đã xác minh giấy phép</span>
          </label>
          <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" id="editImgIsPrimary" class="rounded text-rose-600 focus:ring-rose-500" />
            <span class="font-semibold text-rose-700">Đặt làm ảnh đại diện</span>
          </label>
        </div>
        <div class="p-3 bg-amber-50/70 rounded-xl border border-amber-200/60">
          <label class="block font-semibold text-amber-900 mb-1">Thay thế bằng tệp ảnh mới (tùy chọn):</label>
          <input type="file" id="editImgReplaceFile" accept="image/*" class="w-full text-[11px] text-stone-700" />
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeEditImageMetaModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Hủy</button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Thay Đổi</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CHI TIẾT GIAO DỊCH THANH TOÁN, WEBHOOK & HOÀN TIỀN -->
  <div id="paymentDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closePaymentDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative z-10 w-full max-w-3xl bg-white rounded-3xl p-6 shadow-2xl border border-stone-100 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between border-b border-stone-100 pb-3 mb-4">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Hồ sơ giao dịch & đối soát</span>
          <h3 id="payDetailTitle" class="text-lg font-bold text-stone-900 font-serif-title">Chi Tiết Thanh Toán</h3>
        </div>
        <button type="button" onclick="closePaymentDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x text-lg"></i>
        </button>
      </div>
      <div id="payDetailBody" class="space-y-4 text-xs text-stone-700">
        Đang tải dữ liệu...
      </div>
    </div>
  </div>

  <!-- MODAL: THAO TÁC ĐỐI SOÁT / XÁC NHẬN COD / HOÀN TIỀN -->
  <div id="paymentActionModal" class="fixed inset-0 z-[55] hidden flex items-center justify-center p-4">
    <div onclick="closePaymentActionModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative z-10 w-full max-w-md bg-white rounded-3xl p-6 shadow-2xl border border-stone-100">
      <div class="flex items-center justify-between border-b border-stone-100 pb-3 mb-4">
        <div>
          <h3 id="payActionTitle" class="text-base font-bold text-stone-900 font-serif-title">Thao Tác Giao Dịch</h3>
          <p id="payActionSubtitle" class="text-[11px] text-stone-500 mt-0.5"></p>
        </div>
        <button type="button" onclick="closePaymentActionModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
          <i class="ph ph-x text-lg"></i>
        </button>
      </div>
      <form onsubmit="submitPaymentActionModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="payActionType" />
        <input type="hidden" id="payActionOrderId" />
        <input type="hidden" id="payActionPaymentId" />

        <div id="payActionBankRefGroup" class="hidden">
          <label class="block font-semibold text-stone-700 mb-1">Mã GD / Mã Tham Chiếu Sao Kê Ngân Hàng (*):</label>
          <input type="text" id="payActionBankRef" placeholder="VD: FT25113000123456" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono text-stone-800 focus:outline-none focus:ring-1 focus:ring-rose-500" />
          <span class="text-[10px] text-amber-700 mt-1 block">Bắt buộc đối chiếu khớp sao kê thực tế mới được phép xác nhận thủ công.</span>
        </div>

        <div id="payActionAmountGroup" class="hidden">
          <label class="block font-semibold text-stone-700 mb-1">Số Tiền Hoàn Trả (VNĐ):</label>
          <input type="number" id="payActionAmount" min="1000" step="1000" class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono font-bold text-rose-700 focus:outline-none focus:ring-1 focus:ring-rose-500" />
          <span id="payActionMaxRefundHint" class="text-[10px] text-stone-500 mt-1 block"></span>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Ghi Chú / Lý Do Nghiệp Vụ:</label>
          <textarea id="payActionNote" rows="2" placeholder="Nhập lý do chi tiết phục vụ kiểm toán..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 text-stone-800 focus:outline-none focus:ring-1 focus:ring-rose-500"></textarea>
        </div>
        <div id="payActionPostCompleteGroup" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 space-y-2">
          <div class="font-bold text-[11px] flex items-center gap-1.5">
            <i class="ph ph-warning-circle text-amber-600 text-base"></i>
            <span>Quy trình đặc biệt: Hoàn tiền sau khi đơn hàng đã Hoàn tất (Chỉ Admin)</span>
          </div>
          <label class="flex items-start gap-2 text-[11px] cursor-pointer">
            <input type="checkbox" id="payActionPostCompleteConfirm" class="mt-0.5 rounded border-amber-400 text-rose-600 focus:ring-rose-500" />
            <span>Tôi xác nhận đã kiểm tra khiếu nại/bằng chứng thực tế và chịu trách nhiệm hoàn tiền cho đơn đã Hoàn tất này (bắt buộc nhập lý do tối thiểu 10 ký tự).</span>
          </label>
        </div>

        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closePaymentActionModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
          <button type="submit" id="payActionSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Xác Nhận</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: THÊM / SỬA KHÁCH HÀNG -->
  <div id="customerCrudModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeCustomerModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full shadow-2xl z-10 border border-stone-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50">
        <h3 id="customerModalTitle" class="text-base font-bold text-stone-900 font-serif-title">Thêm Khách Hàng Mới</h3>
        <button type="button" onclick="closeCustomerModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <form onsubmit="handleSaveCustomer(event)" class="p-6 space-y-3 text-xs">
        <input type="hidden" id="custIdInput" value="">
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Họ Và Tên <span class="text-rose-500">*</span></label>
          <input type="text" id="custNameInput" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Email <span class="text-rose-500">*</span></label>
          <input type="email" id="custEmailInput" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Số Điện Thoại</label>
            <input type="text" id="custPhoneInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Trạng Thái</label>
            <select id="custStatusInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <option value="active">Hoạt động</option>
              <option value="inactive">Tạm ngưng</option>
              <option value="banned">Bị khóa</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mật Khẩu <span class="text-stone-400 font-normal">(để trống nếu giữ nguyên / tạo ngẫu nhiên)</span></label>
          <input type="password" id="custPasswordInput" placeholder="Ít nhất 6 ký tự nếu đặt mới..." class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeCustomerModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Khách Hàng</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: THÊM / SỬA ĐÁNH GIÁ -->
  <div id="reviewCrudModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeReviewCrudModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full shadow-2xl z-10 border border-stone-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50">
        <h3 id="reviewCrudModalTitle" class="text-base font-bold text-stone-900 font-serif-title">Thêm Đánh Giá Mới</h3>
        <button type="button" onclick="closeReviewCrudModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <form onsubmit="handleSaveReviewCrud(event)" class="p-6 space-y-3 text-xs">
        <input type="hidden" id="revCrudIdInput" value="">
        <div id="revCrudProductRow">
          <label class="block font-semibold text-stone-700 mb-1">ID Sản Phẩm <span class="text-rose-500">*</span></label>
          <input type="number" id="revCrudProductIdInput" min="1" placeholder="Ví dụ: 1" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Khách Hàng <span class="text-rose-500">*</span></label>
            <input type="text" id="revCrudNameInput" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Số Sao (1 - 5)</label>
            <select id="revCrudRatingInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <option value="5">5 Sao</option>
              <option value="4">4 Sao</option>
              <option value="3">3 Sao</option>
              <option value="2">2 Sao</option>
              <option value="1">1 Sao</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Nội Dung Nhận Xét <span class="text-rose-500">*</span></label>
          <textarea id="revCrudCommentInput" rows="3" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500"></textarea>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Trạng Thái Kiểm Duyệt</label>
          <select id="revCrudStatusInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
            <option value="approved">Đã duyệt (Approved)</option>
            <option value="pending">Chờ duyệt (Pending)</option>
            <option value="hidden">Tạm ẩn (Hidden)</option>
            <option value="rejected">Từ chối (Rejected)</option>
          </select>
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeReviewCrudModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Đánh Giá</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: TẠO ĐƠN HÀNG MỚI (ADMIN) -->
  <div id="createOrderModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4">
    <div onclick="closeCreateOrderModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-5xl w-full max-h-[92vh] overflow-y-auto shadow-2xl z-10 border border-stone-200">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50 sticky top-0 z-20">
        <div>
          <h3 class="text-base font-bold text-stone-900 font-serif-title">Tạo Đơn Hàng Mới (Tại Quầy / Đặt Hộ)</h3>
          <p class="text-[11px] text-stone-400">Tìm kiếm sản phẩm theo tên, SKU hoặc danh mục, chọn biến thể và kiểm tra tồn kho tự động</p>
        </div>
        <button type="button" onclick="closeCreateOrderModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>

      <form onsubmit="handleCreateOrderSubmit(event)" class="p-5 sm:p-6 text-xs">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

          <!-- CỘT TRÁI: PRODUCT PICKER -->
          <div class="lg:col-span-7 space-y-3 bg-[#FFFDF9] p-4 rounded-2xl border border-stone-200/80">
            <div class="flex items-center justify-between">
              <span class="font-bold text-stone-800 text-sm flex items-center gap-1.5">
                <i class="ph ph-magnifying-glass text-rose-600"></i>
                <span>Chọn Sản Phẩm Hoa</span>
              </span>
              <button type="button" id="pickerClearFilterBtn" onclick="resetAdminProductPickerFilters()"
                class="hidden text-[11px] font-bold text-rose-600 hover:text-rose-800 underline">
                Xóa bộ lọc
              </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
              <div class="sm:col-span-7 relative">
                <i class="ph ph-magnifying-glass text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 text-sm pointer-events-none"></i>
                <input type="text" id="pickerSearchInput" oninput="onAdminPickerSearchInput()"
                  placeholder="Tìm tên hoa, SKU, không dấu..."
                  class="w-full bg-white border border-stone-200 rounded-xl pl-9 pr-3 py-2 focus:border-rose-500 focus:outline-none">
              </div>
              <div class="sm:col-span-5">
                <select id="pickerCategorySelect" onchange="onAdminPickerCategoryChange()"
                  class="w-full bg-white border border-stone-200 rounded-xl px-3 py-2 focus:border-rose-500 focus:outline-none">
                  <option value="0">Tất cả danh mục</option>
                </select>
              </div>
            </div>

            <div id="pickerProductResults" class="space-y-2 max-h-[380px] overflow-y-auto pr-1">
              <!-- Render từ admin_product_picker.js -->
            </div>

            <div id="pickerPaginationBar" class="flex items-center justify-between pt-2 border-t border-stone-200/70 text-[11px] text-stone-500"></div>
          </div>

          <!-- CỘT PHẢI: SẢN PHẨM ĐÃ CHỌN & THÔNG TIN ĐƠN -->
          <div class="lg:col-span-5 space-y-4">
            <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200/80 space-y-2.5">
              <div class="flex items-center justify-between">
                <span class="font-bold text-stone-800 text-sm">Sản Phẩm Đã Chọn</span>
                <span id="pickerSelectedCount" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">0 món</span>
              </div>

              <div id="pickerSelectedList" class="space-y-2 max-h-48 overflow-y-auto">
                <div class="text-center py-4 text-stone-400 italic">Chưa chọn sản phẩm nào. Hãy bấm "+ Thêm" ở cột bên trái.</div>
              </div>

              <div class="pt-2 border-t border-stone-200 space-y-1 text-xs">
                <div class="flex justify-between text-stone-500">
                  <span>Tạm tính:</span>
                  <strong id="pickerSubtotalVal" class="text-stone-800">0₫</strong>
                </div>
                <div class="flex justify-between text-stone-500">
                  <span>Phí giao dự kiến (Miễn phí &ge; 500k):</span>
                  <strong id="pickerShippingVal" class="text-stone-800">0₫</strong>
                </div>
                <div class="flex justify-between text-sm font-bold pt-1 border-t border-stone-200/70">
                  <span class="text-stone-900">Tổng tiền dự kiến:</span>
                  <span id="pickerTotalVal" class="text-rose-700">0₫</span>
                </div>
              </div>
            </div>

            <div class="space-y-3">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-stone-700 mb-1">Tên Người Nhận <span class="text-rose-500">*</span></label>
                  <input type="text" id="createOrderReceiverName" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                </div>
                <div>
                  <label class="block font-semibold text-stone-700 mb-1">SĐT Người Nhận <span class="text-rose-500">*</span></label>
                  <input type="text" id="createOrderReceiverPhone" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                </div>
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Địa Chỉ Giao Hoa <span class="text-rose-500">*</span></label>
                <input type="text" id="createOrderAddress" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              </div>
              <div class="grid grid-cols-3 gap-2">
                <div>
                  <label class="block font-semibold text-stone-700 mb-1">Ngày Giao</label>
                  <input type="date" id="createOrderDate" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2 focus:outline-none">
                </div>
                <div>
                  <label class="block font-semibold text-stone-700 mb-1">Khung Giờ</label>
                  <select id="createOrderSlot" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2 focus:outline-none">
                    <option value="09:00 - 11:00">09:00 - 11:00</option>
                    <option value="11:00 - 14:00">11:00 - 14:00</option>
                    <option value="14:00 - 17:00">14:00 - 17:00</option>
                    <option value="17:00 - 20:00">17:00 - 20:00</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-stone-700 mb-1">Thanh Toán</label>
                  <select id="createOrderPayment" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2 focus:outline-none">
                    <option value="cod">COD (Tiền mặt)</option>
                    <option value="vietqr">SePay / VietQR</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Lời Chúc Thiệp / Băng Rôn</label>
                <input type="text" id="createOrderRibbon" placeholder="Chúc mừng / Tặng yêu thương..." class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Ghi Chú Đơn Hàng</label>
                <textarea id="createOrderNotes" rows="2" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></textarea>
              </div>
            </div>

            <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
              <button type="button" onclick="closeCreateOrderModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
              <button type="submit" id="createOrderSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white rounded-xl font-bold shadow">Tạo Đơn Hàng</button>
            </div>
          </div>

        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CHỈNH SỬA ĐẦY ĐỦ ĐƠN HÀNG -->
  <div id="editOrderInfoModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeEditOrderInfoModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-3xl w-full max-h-[92vh] overflow-y-auto shadow-2xl z-10 border border-stone-200">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50 sticky top-0 z-10">
        <h3 id="editOrderInfoTitle" class="text-base font-bold text-stone-900 font-serif-title">Chỉnh Sửa Đơn Hàng</h3>
        <button type="button" onclick="closeEditOrderInfoModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <form onsubmit="handleEditOrderInfoSubmit(event)" class="p-6 space-y-4 text-xs">
        <input type="hidden" id="editOrdIdInput" value="">
        <div id="editOrdLockBanner" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-medium"></div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Người Đặt</label>
            <input type="text" id="editOrdSenderName" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">SĐT Người Đặt</label>
            <input type="text" id="editOrdSenderPhone" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tên Người Nhận <span class="text-rose-500">*</span></label>
            <input type="text" id="editOrdReceiverName" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">SĐT Người Nhận <span class="text-rose-500">*</span></label>
            <input type="text" id="editOrdReceiverPhone" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label class="block font-semibold text-stone-700 mb-1">Địa Chỉ Giao Hoa <span class="text-rose-500">*</span></label>
            <input type="text" id="editOrdAddress" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tỉnh / Thành Phố</label>
            <input type="text" id="editOrdCity" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Ngày Giao</label>
            <input type="date" id="editOrdDate" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Khung Giờ</label>
            <input type="text" id="editOrdSlot" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Phương Thức Thanh Toán</label>
            <select id="editOrdPaymentMethod" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <option value="cod">Tiền mặt (COD)</option>
              <option value="vietqr">VietQR</option>
              <option value="bank_transfer">Chuyển khoản</option>
              <option value="vnpay">VNPay</option>
              <option value="momo">MoMo</option>
            </select>
          </div>
        </div>

        <!-- Sản phẩm & Số lượng -->
        <div class="pt-2 border-t border-stone-100 space-y-2.5">
          <label class="block font-bold text-stone-800">Sản Phẩm &amp; Số Lượng (Backend tự kiểm tra kho &amp; tính lại giá)</label>
          <div id="editOrderItemsList" class="space-y-2"></div>
          <div class="flex gap-2">
            <select id="editOrdAddProductSelect" class="flex-1 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></select>
            <button type="button" id="editOrdAddProductBtn" onclick="addProductToEditOrder()"
              class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-semibold transition">+ Thêm SP</button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 bg-stone-50 p-3.5 rounded-2xl border border-stone-200/80 items-end">
          <div>
            <label class="block font-semibold text-stone-600 mb-1">Phí Giao Hàng (₫)</label>
            <input type="number" min="0" step="1000" id="editOrdShippingFee" oninput="recalcEditOrderPreview()"
              class="w-full bg-white border border-stone-200 rounded-xl px-3 py-2 font-mono">
          </div>
          <div>
            <label class="block font-semibold text-stone-600 mb-1">Giảm Giá (₫)</label>
            <input type="number" min="0" step="1000" id="editOrdDiscountAmount" oninput="recalcEditOrderPreview()"
              class="w-full bg-white border border-stone-200 rounded-xl px-3 py-2 font-mono">
          </div>
          <div>
            <span class="block text-[11px] text-stone-400">Tạm tính SP</span>
            <strong id="editOrdSubtotalPreview" class="text-sm text-stone-800">0₫</strong>
          </div>
          <div>
            <span class="block text-[11px] text-stone-400">Tổng dự kiến</span>
            <strong id="editOrdTotalPreview" class="text-base text-rose-700">0₫</strong>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Nội Dung Băng Rôn</label>
            <input type="text" id="editOrdRibbon" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Lời Chúc Thiệp</label>
            <input type="text" id="editOrdCard" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          </div>
        </div>

        <div>
          <label class="block font-semibold text-stone-700 mb-1">Ghi Chú Đơn Hàng</label>
          <textarea id="editOrdNotes" rows="2" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></textarea>
        </div>

        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeEditOrderInfoModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Thay Đổi</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: XÁC NHẬN XÓA ĐƠN HÀNG (BẮT BUỘC NHẬP LÝ DO) -->
  <div id="deleteOrderModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeDeleteOrderModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-md w-full shadow-2xl z-10 border border-rose-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-rose-100 flex items-center justify-between bg-rose-50">
        <div class="flex items-center space-x-2 text-rose-700">
          <i class="ph ph-warning-circle text-xl"></i>
          <h3 class="text-base font-bold font-serif-title">Xác Nhận Xóa Đơn Hàng</h3>
        </div>
        <button type="button" onclick="closeDeleteOrderModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <form onsubmit="handleDeleteOrderSubmit(event)" class="p-6 space-y-3 text-xs">
        <input type="hidden" id="delOrdIdInput" value="">
        <input type="hidden" id="delOrdCodeInput" value="">
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 leading-relaxed">
          Bạn đang yêu cầu xóa vĩnh viễn đơn hàng <strong id="delOrdCodeDisplay" class="font-mono text-rose-700">#--</strong>. Thao tác này sẽ hoàn tồn kho (nếu đơn chưa hủy) và được lưu vào nhật ký quản trị.
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Chọn nhanh lý do xóa</label>
          <select onchange="if(this.value) document.getElementById('delOrdReasonInput').value = this.value;" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
            <option value="">-- Hoặc tự nhập lý do bên dưới --</option>
            <option value="Khách yêu cầu hủy và xóa đơn đặt nhầm">Khách yêu cầu hủy và xóa đơn đặt nhầm</option>
            <option value="Đơn hàng trùng lặp hệ thống">Đơn hàng trùng lặp hệ thống</option>
            <option value="Đơn kiểm thử / spam không hợp lệ">Đơn kiểm thử / spam không hợp lệ</option>
            <option value="Không liên lạc được với người đặt">Không liên lạc được với người đặt</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Lý do xóa đơn hàng <span class="text-rose-500">*</span></label>
          <textarea id="delOrdReasonInput" rows="3" required minlength="3" placeholder="Nhập rõ lý do xóa đơn hàng (bắt buộc)..." class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500"></textarea>
        </div>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeDeleteOrderModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Hủy Bỏ</button>
          <button type="submit" id="delOrdSubmitBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Xác Nhận Xóa Đơn</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: THÊM / SỬA BÀI VIẾT TIN TỨC HOA -->
  <div id="newsPostModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeNewsPostModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-y-auto shadow-2xl z-10 border border-stone-200">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50">
        <h3 id="newsPostModalTitle" class="text-base font-bold text-stone-900 font-serif-title">Thêm Bài Viết Mới</h3>
        <button type="button" onclick="closeNewsPostModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <form onsubmit="handleSaveNewsPost(event)" class="p-6 space-y-3.5 text-xs">
        <input type="hidden" id="newsPostIdInput" value="">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Tiêu Đề Bài Viết <span class="text-rose-500">*</span></label>
            <input type="text" id="newsPostTitleInput" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-1 focus:ring-rose-500">
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Danh Mục <span class="text-rose-500">*</span></label>
            <select id="newsPostCategoryInput" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></select>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label class="block font-semibold text-stone-700 mb-1">Ảnh Đại Diện (URL hoặc Upload)</label>
            <div class="flex gap-2">
              <input type="text" id="newsPostThumbInput" placeholder="uploads/products/bouquets/PRD005/main.webp" class="flex-1 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <label class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold cursor-pointer">
                Upload
                <input type="file" accept="image/*" class="hidden" onchange="uploadNewsThumbnail(this)">
              </label>
            </div>
          </div>
          <div>
            <label class="block font-semibold text-stone-700 mb-1">Trạng Thái</label>
            <select id="newsPostStatusInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <option value="published">Xuất bản (Published)</option>
              <option value="draft">Bản nháp (Draft)</option>
              <option value="hidden">Ẩn bài viết (Hidden)</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Mô Tả Ngắn</label>
          <textarea id="newsPostExcerptInput" rows="2" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></textarea>
        </div>
        <div>
          <label class="block font-semibold text-stone-700 mb-1">Nội Dung Bài Viết (Hỗ trợ HTML &amp; &lt;img&gt;) <span class="text-rose-500">*</span></label>
          <textarea id="newsPostContentInput" rows="6" required class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 font-mono text-[11px] focus:outline-none"></textarea>
        </div>
        <label class="flex items-center space-x-2 cursor-pointer font-semibold text-stone-700">
          <input type="checkbox" id="newsPostFeaturedInput" class="rounded text-rose-600">
          <span>Đánh dấu bài viết Nổi Bật</span>
        </label>
        <div class="pt-3 border-t border-stone-100 flex justify-end space-x-2">
          <button type="button" onclick="closeNewsPostModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
          <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Bài Viết</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: QUẢN LÝ DANH MỤC TIN TỨC -->
  <div id="newsCategoryModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeNewsCategoryModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-lg w-full max-h-[88vh] overflow-y-auto shadow-2xl z-10 border border-stone-200">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50">
        <h3 class="text-base font-bold text-stone-900 font-serif-title">Danh Mục Tin Tức Hoa</h3>
        <button type="button" onclick="closeNewsCategoryModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>
      <div class="p-6 space-y-4 text-xs">
        <form onsubmit="handleSaveNewsCategory(event)" class="flex gap-2">
          <input type="text" id="newNewsCatName" required placeholder="Tên danh mục mới..." class="flex-1 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
          <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold">Thêm</button>
        </form>
        <div id="newsCategoriesListBox" class="space-y-2"></div>
      </div>
    </div>
  </div>

  <!-- MODAL: XEM TRƯỚC BÀI VIẾT AI -->
  <div id="newsAiPreviewModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="document.getElementById('newsAiPreviewModal').classList.add('hidden')" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[88vh] overflow-y-auto shadow-2xl z-10 border border-stone-200 p-6 space-y-3 text-xs">
      <div class="flex items-center justify-between pb-3 border-b border-stone-100">
        <h3 id="aiPreviewTitle" class="font-serif-title text-lg font-bold text-stone-900"></h3>
        <button type="button" onclick="document.getElementById('newsAiPreviewModal').classList.add('hidden')" class="p-1.5 text-stone-400 hover:text-stone-700"><i class="ph ph-x text-lg"></i></button>
      </div>
      <div id="aiPreviewMeta" class="text-[11px] text-stone-500"></div>
      <div id="aiPreviewBody" class="prose prose-sm max-w-none text-stone-700 leading-relaxed"></div>
    </div>
  </div>

  <!-- MODAL: LIGHTBOX ZOOM PHOTO -->
  <div id="adminLightboxModal" class="fixed inset-0 z-[70] hidden flex items-center justify-center bg-black/85 backdrop-blur-sm p-4" onclick="closeAdminLightbox()">
    <button type="button" onclick="closeAdminLightbox()" aria-label="Đóng ảnh" class="absolute top-4 right-4 text-white hover:text-rose-400 text-2xl p-2 transition">
      <i class="ph ph-x"></i>
    </button>
    <img id="adminLightboxImg" src="" alt="Ảnh hoa thực tế" class="max-w-full max-h-[90vh] rounded-2xl object-contain shadow-2xl border border-white/20" onclick="event.stopPropagation()" />
  </div>

  <!-- MODAL: CHI TIẾT & XỬ LÝ LIÊN HỆ KHÁCH HÀNG -->
  <div id="contactDetailModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div onclick="closeContactDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl z-10 border border-stone-200">
      <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between bg-stone-50">
        <div>
          <h3 class="text-base font-bold text-stone-900 font-serif-title">Chi Tiết Yêu Cầu Liên Hệ</h3>
          <p class="text-[11px] text-stone-400">Xem đầy đủ nội dung khách hàng và cập nhật tiến độ phản hồi</p>
        </div>
        <button type="button" onclick="closeContactDetailModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-lg"><i class="ph ph-x text-lg"></i></button>
      </div>

      <div class="p-6 space-y-5 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-stone-50 p-4 rounded-2xl border border-stone-100">
          <div><span class="text-stone-400 block">Họ và tên</span><strong id="contactDetailName" class="text-stone-900 text-sm"></strong></div>
          <div><span class="text-stone-400 block">Email</span><strong id="contactDetailEmail" class="text-rose-700"></strong></div>
          <div><span class="text-stone-400 block">Số điện thoại</span><strong id="contactDetailPhone" class="text-stone-800 font-mono"></strong></div>
          <div><span class="text-stone-400 block">Mã đơn hàng</span><strong id="contactDetailOrderCode" class="text-stone-800 font-mono"></strong></div>
          <div><span class="text-stone-400 block">Chủ đề</span><strong id="contactDetailSubject" class="text-stone-900"></strong></div>
          <div><span class="text-stone-400 block">Thời gian gửi</span><strong id="contactDetailCreatedAt" class="text-stone-600 font-mono"></strong></div>
        </div>

        <div>
          <span class="text-stone-500 font-semibold block mb-1.5">Trạng thái gửi Gmail SMTP:</span>
          <span id="contactDetailEmailStatus"></span>
        </div>

        <div>
          <span class="text-stone-500 font-semibold block mb-1.5">Nội dung liên hệ:</span>
          <div id="contactDetailMessage" class="p-4 rounded-2xl bg-[#fdfbf8] border border-stone-200 text-stone-800 text-sm leading-relaxed whitespace-pre-line"></div>
        </div>

        <form onsubmit="saveContactStatusUpdate(event)" class="space-y-4 pt-3 border-t border-stone-100">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-stone-700 mb-1">Cập nhật trạng thái xử lý</label>
              <select id="contactDetailStatusSelect" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="NEW">Mới (NEW)</option>
                <option value="PROCESSING">Đang xử lý (PROCESSING)</option>
                <option value="REPLIED">Đã phản hồi (REPLIED)</option>
                <option value="CLOSED">Đã đóng (CLOSED)</option>
              </select>
            </div>
            <div class="flex items-end">
              <a id="contactDetailMailtoBtn" href="#"
                class="w-full py-2 px-4 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-center transition flex items-center justify-center gap-2">
                <i class="ph ph-envelope-simple text-base"></i>
                <span>Mở Email Phản Hồi Khách</span>
              </a>
            </div>
          </div>

          <div>
            <label class="block font-semibold text-stone-700 mb-1">Ghi chú xử lý nội bộ</label>
            <textarea id="contactDetailAdminNote" rows="2" placeholder="Ghi chú nhân viên đã gọi hoặc phản hồi qua Gmail..."
              class="w-full bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none"></textarea>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" onclick="closeContactDetailModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-semibold">Đóng</button>
            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Trạng Thái</button>
          </div>
        </form>
      </div>
    </div>
  </div>

