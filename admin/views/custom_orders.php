<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= VIEW: QUẢN LÝ ĐẶT HOA THEO YÊU CẦU ================= -->
      <section id="view-custom-orders" class="hidden space-y-5">
        <!-- KPI Summary -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Tổng Yêu Cầu Thiết Kế</span>
            <h3 id="cfoStatTotal" class="text-2xl font-bold text-stone-900 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Chờ Xác Nhận</span>
            <h3 id="cfoStatPending" class="text-2xl font-bold text-amber-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Đang Tư Vấn / Báo Giá</span>
            <h3 id="cfoStatQuoting" class="text-2xl font-bold text-purple-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-xs text-stone-400 font-semibold block">Đã Xác Nhận / Thực Hiện</span>
            <h3 id="cfoStatWorking" class="text-2xl font-bold text-emerald-600 font-serif-title mt-1">0</h3>
          </div>
        </div>

        <!-- Bảng quản lý -->
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Quản Lý Đặt Hoa Theo Yêu Cầu</h2>
              <p class="text-xs text-stone-400">Tiếp nhận, tư vấn, báo giá &amp; theo dõi các mẫu hoa thiết kế riêng (tách biệt với đơn hàng có sẵn)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input type="text" id="cfoSearchInput" onkeyup="if(event.key==='Enter') loadAdminCustomOrders(1)"
                placeholder="Tìm mã yêu cầu, tên, SĐT..." class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 w-52 focus:outline-none focus:border-rose-500">
              <select id="cfoStatusFilter" onchange="loadAdminCustomOrders(1)" class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
                <option value="">Tất cả trạng thái</option>
                <option value="pending_confirmation">Chờ xác nhận</option>
                <option value="received">Đã tiếp nhận</option>
                <option value="consulting">Đang tư vấn</option>
                <option value="quoted">Đã báo giá</option>
                <option value="customer_confirmed">Khách hàng đã xác nhận</option>
                <option value="in_progress">Đang thực hiện</option>
                <option value="completed">Đã hoàn thành</option>
                <option value="cancelled">Đã hủy</option>
              </select>
              <input type="date" id="cfoDateFilter" onchange="loadAdminCustomOrders(1)" title="Lọc theo ngày gửi yêu cầu"
                class="bg-stone-50 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none">
              <button type="button" onclick="loadAdminCustomOrders(1)" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-bold transition">Lọc</button>
              <button type="button" onclick="openAdminCustomOrderModal()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-sm transition flex items-center gap-1">
                <i class="ph ph-plus-circle text-sm"></i>
                <span>Thêm Yêu Cầu</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Mã Yêu Cầu</th>
                  <th class="py-3 px-4 font-semibold">Tên Khách Hàng</th>
                  <th class="py-3 px-4 font-semibold">Số Điện Thoại</th>
                  <th class="py-3 px-4 font-semibold">Loại Hoa</th>
                  <th class="py-3 px-4 font-semibold">Kiểu Thiết Kế</th>
                  <th class="py-3 px-4 font-semibold">Ngân Sách / Báo Giá</th>
                  <th class="py-3 px-4 font-semibold">Ngày Nhận Hoa</th>
                  <th class="py-3 px-4 font-semibold">Ngày Gửi</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác</th>
                </tr>
              </thead>
              <tbody id="cfoTableBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>

          <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50 flex items-center justify-between text-xs">
            <span id="cfoPaginationInfo" class="text-stone-500">Tổng 0 yêu cầu</span>
            <div id="cfoPaginationControls" class="flex items-center gap-2"></div>
          </div>
        </div>
      </section>

      <!-- MODAL: XEM CHI TIẾT YÊU CẦU ĐẶT HOA -->
      <div id="adminCfoDetailModal" class="fixed inset-0 z-[55] hidden flex items-center justify-center p-4">
        <div onclick="closeAdminCfoDetailModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl z-10 border border-stone-200">
          <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
            <div>
              <h3 id="cfoDetailTitle" class="font-bold text-base text-stone-900 font-serif-title">Chi Tiết Yêu Cầu Đặt Hoa</h3>
              <p id="cfoDetailSub" class="text-xs text-stone-400"></p>
            </div>
            <button type="button" onclick="closeAdminCfoDetailModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
              <i class="ph ph-x"></i>
            </button>
          </div>
          <div id="cfoDetailBody" class="space-y-4 text-xs text-stone-700"></div>
        </div>
      </div>

      <!-- MODAL: THÊM / CHỈNH SỬA YÊU CẦU ĐẶT HOA -->
      <div id="adminCfoFormModal" class="fixed inset-0 z-[56] hidden flex items-center justify-center p-4">
        <div onclick="closeAdminCfoFormModal()" class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-y-auto p-6 shadow-2xl z-10 border border-stone-200">
          <div class="flex items-center justify-between pb-3 border-b border-stone-100 mb-4">
            <div>
              <h3 id="cfoFormModalTitle" class="font-bold text-base text-stone-900 font-serif-title">Thêm Yêu Cầu Đặt Hoa Mới</h3>
              <p class="text-xs text-stone-400">Nhập đầy đủ thông tin yêu cầu, giá báo và trạng thái xử lý</p>
            </div>
            <button type="button" onclick="closeAdminCfoFormModal()" class="w-8 h-8 rounded-full hover:bg-stone-100 flex items-center justify-center text-stone-400">
              <i class="ph ph-x"></i>
            </button>
          </div>

          <form id="adminCfoForm" onsubmit="handleAdminCfoSubmit(event)" enctype="multipart/form-data" class="space-y-3.5 text-xs">
            <input type="hidden" id="cfoEditId" name="id" value="" />

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Tên khách hàng *</label>
                <input type="text" id="cfoFName" name="customer_name" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Số điện thoại *</label>
                <input type="tel" id="cfoFPhone" name="customer_phone" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Email *</label>
                <input type="email" id="cfoFEmail" name="customer_email" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Loại hoa *</label>
                <input type="text" id="cfoFFlower" name="flower_type" list="cfoFlowerDatalist" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
                <datalist id="cfoFlowerDatalist">
                  <option value="Hoa hồng"><option value="Hoa tulip"><option value="Hoa hướng dương"><option value="Hoa lan hồ điệp"><option value="Hoa cúc mẫu đơn"><option value="Hoa baby"><option value="Hoa mix nhiều loại">
                </datalist>
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Kiểu thiết kế *</label>
                <select id="cfoFDesign" name="design_style" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500">
                  <option value="Bó hoa">Bó hoa</option>
                  <option value="Giỏ hoa">Giỏ hoa</option>
                  <option value="Bình hoa">Bình hoa</option>
                  <option value="Kệ hoa">Kệ hoa</option>
                  <option value="Hộp hoa">Hộp hoa</option>
                  <option value="Thiết kế riêng">Thiết kế riêng</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Mục đích đặt hoa *</label>
                <select id="cfoFOccasion" name="occasion" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500">
                  <option value="Sinh nhật">Sinh nhật</option>
                  <option value="Khai trương">Khai trương</option>
                  <option value="Kỷ niệm">Kỷ niệm</option>
                  <option value="Cầu hôn">Cầu hôn</option>
                  <option value="Đám cưới">Đám cưới</option>
                  <option value="Chúc mừng">Chúc mừng</option>
                  <option value="Chia buồn">Chia buồn</option>
                  <option value="Khác">Khác</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Ngân sách dự kiến *</label>
                <input type="number" id="cfoFBudget" name="budget" min="50000" step="10000" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Số lượng *</label>
                <input type="number" id="cfoFQty" name="quantity" min="1" max="100" value="1" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 font-mono outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Ngày nhận hoa *</label>
                <input type="date" id="cfoFDate" name="delivery_date" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Giờ nhận hoa *</label>
                <input type="text" id="cfoFTime" name="delivery_time" placeholder="08:00 - 10:00" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
              </div>
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Địa chỉ giao hàng *</label>
              <input type="text" id="cfoFAddress" name="delivery_address" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500" />
            </div>

            <div>
              <label class="block font-semibold text-stone-700 mb-1">Mô tả chi tiết yêu cầu *</label>
              <textarea id="cfoFDesc" name="description" rows="3" required class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/70">
              <div>
                <label class="block font-bold text-rose-800 mb-1">Giá báo cho khách hàng (VNĐ)</label>
                <input type="number" id="cfoFQuotedPrice" name="quoted_price" min="0" step="10000" placeholder="VD: 950000" class="w-full bg-white border border-rose-300 rounded-xl px-3 py-2 font-mono font-bold text-emerald-700 outline-none focus:border-rose-500" />
              </div>
              <div>
                <label class="block font-bold text-rose-800 mb-1">Trạng thái xử lý</label>
                <select id="cfoFStatus" name="status" class="w-full bg-white border border-rose-300 rounded-xl px-3 py-2 font-semibold outline-none focus:border-rose-500">
                  <option value="pending_confirmation">1. Chờ xác nhận</option>
                  <option value="received">2. Đã tiếp nhận</option>
                  <option value="consulting">3. Đang tư vấn</option>
                  <option value="quoted">4. Đã báo giá</option>
                  <option value="customer_confirmed">5. Khách hàng đã xác nhận</option>
                  <option value="in_progress">6. Đang thực hiện</option>
                  <option value="completed">7. Đã hoàn thành</option>
                  <option value="cancelled">8. Đã hủy</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Ghi chú nội bộ (chỉ Admin thấy)</label>
                <textarea id="cfoFAdminNote" name="admin_note" rows="2" placeholder="Ghi chú trao đổi với khách, florist phụ trách..." class="w-full bg-stone-50 border border-stone-300 rounded-xl px-3 py-2 outline-none focus:border-rose-500"></textarea>
              </div>
              <div>
                <label class="block font-semibold text-stone-700 mb-1">Ảnh mẫu tham khảo (tùy chọn)</label>
                <input type="file" id="cfoFImage" name="reference_image" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-stone-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-rose-50 file:text-rose-700 file:font-bold" />
                <div id="cfoFCurrentImg" class="mt-1.5 text-[11px] text-stone-400"></div>
              </div>
            </div>

            <div class="pt-3 border-t border-stone-100 flex items-center justify-end gap-2">
              <button type="button" onclick="closeAdminCfoFormModal()" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-xl font-semibold">Đóng</button>
              <button type="submit" id="cfoFSaveBtn" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Yêu Cầu</button>
            </div>
          </form>
        </div>
      </div>
