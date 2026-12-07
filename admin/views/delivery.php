<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 4. VIEW: DELIVERY & QC ================= -->
      <section id="view-delivery" class="hidden space-y-5">
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 sm:p-6 border-b border-stone-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-bold text-stone-900 font-serif-title">Điều Phối Florist Cắm Hoa & Kiểm Định Chất Lượng (QC)</h2>
              <p class="text-xs text-stone-400">Kiểm tra 5 tiêu chí hoa tươi, chụp ảnh mẫu thành phẩm và bàn giao Shipper</p>
            </div>

            <div class="flex items-center space-x-2 text-xs">
              <button onclick="switchDeliveryStage('all')" id="btnStageAll" class="px-3 py-1.5 rounded-xl font-bold bg-stone-900 text-white">Tất Cả Đơn</button>
              <button onclick="switchDeliveryStage('florist')" id="btnStageFlorist" class="px-3 py-1.5 rounded-xl font-semibold bg-stone-100 text-stone-600 hover:bg-stone-200">Cần Cắm Hoa</button>
              <button onclick="switchDeliveryStage('qc')" id="btnStageQC" class="px-3 py-1.5 rounded-xl font-semibold bg-stone-100 text-stone-600 hover:bg-stone-200">Chờ Duyệt Ảnh QC</button>
              <button onclick="switchDeliveryStage('shipping')" id="btnStageShipping" class="px-3 py-1.5 rounded-xl font-semibold bg-stone-100 text-stone-600 hover:bg-stone-200">Đang Giao Hỏa Tốc</button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Đơn Hàng</th>
                  <th class="py-3 px-4 font-semibold">Người Nhận & Địa Chỉ</th>
                  <th class="py-3 px-4 font-semibold">Khung Giờ Giao</th>
                  <th class="py-3 px-4 font-semibold">Florist Phụ Trách</th>
                  <th class="py-3 px-4 font-semibold">Shipper Giao</th>
                  <th class="py-3 px-4 font-semibold">Tiêu Chuẩn QC</th>
                  <th class="py-3 px-4 font-semibold">Ảnh Thành Phẩm</th>
                  <th class="py-3 px-4 font-semibold text-right">Quy Trình</th>
                </tr>
              </thead>
              <tbody id="deliveryTableBody" class="divide-y divide-stone-100">
                <!-- Rendered via JS -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

