<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
      <!-- ================= 10C. VIEW: AI TỰ ĐỘNG CẬP NHẬT TIN TỨC HOA ================= -->
      <section id="view-news-ai" class="hidden space-y-5">
        <!-- Dashboard Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm">
            <span class="text-[11px] text-stone-400 font-semibold block">Tổng Bài AI</span>
            <h3 id="statAiTotal" class="text-2xl font-bold text-stone-900 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-sm">
            <span class="text-[11px] text-amber-700 font-semibold block">Chờ Duyệt</span>
            <h3 id="statAiPending" class="text-2xl font-bold text-amber-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm">
            <span class="text-[11px] text-emerald-700 font-semibold block">Đã Xuất Bản</span>
            <h3 id="statAiPublished" class="text-2xl font-bold text-emerald-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-rose-200 shadow-sm">
            <span class="text-[11px] text-rose-700 font-semibold block">Bị Từ Chối</span>
            <h3 id="statAiRejected" class="text-2xl font-bold text-rose-600 font-serif-title mt-1">0</h3>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-stone-200 shadow-sm col-span-2">
            <span class="text-[11px] text-stone-400 font-semibold block">Cập Nhật Gần Nhất &amp; Trạng Thái AI Key</span>
            <div id="statAiLastRun" class="text-xs font-mono font-bold text-stone-800 mt-1">Chưa chạy</div>
            <div id="statAiKeyBadge" class="text-[11px] mt-1"></div>
          </div>
        </div>

        <!-- Cấu hình & Nguồn tin -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
          <form onsubmit="handleSaveNewsAiSettings(event)" class="lg:col-span-5 bg-white p-5 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
            <div class="flex items-center justify-between pb-2 border-b border-stone-100">
              <h3 class="font-serif-title text-base font-bold text-stone-900">Cấu Hình AI Tự Động</h3>
              <button type="button" onclick="triggerNewsAiRunNow(this)" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold shadow-xs transition flex items-center gap-1">
                <i class="ph ph-play"></i><span>Chạy Thu Thập Ngay</span>
              </button>
            </div>
            <label class="flex items-center justify-between p-2.5 rounded-xl bg-stone-50 border border-stone-200 cursor-pointer">
              <span class="font-bold text-stone-800">Bật tự động cập nhật theo lịch Cron</span>
              <input type="checkbox" id="aiAutoEnabledInput" class="rounded text-rose-600">
            </label>
            <div class="grid grid-cols-3 gap-2">
              <div>
                <label class="block font-semibold text-stone-600 mb-1">Số bài/lần</label>
                <input type="number" id="aiPostsPerRunInput" min="1" max="10" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2">
              </div>
              <div>
                <label class="block font-semibold text-stone-600 mb-1">Chu kỳ (phút)</label>
                <input type="number" id="aiFrequencyInput" min="15" max="10080" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2">
              </div>
              <div>
                <label class="block font-semibold text-stone-600 mb-1">Tối đa/ngày</label>
                <input type="number" id="aiDailyLimitInput" min="1" max="50" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2">
              </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block font-semibold text-stone-600 mb-1">AI Provider (.env)</label>
                <select id="aiProviderInput" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2">
                  <option value="gemini">Google Gemini (GEMINI_API_KEY)</option>
                  <option value="openai">OpenAI (OPENAI_API_KEY)</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-stone-600 mb-1">Model AI</label>
                <input type="text" id="aiModelInput" placeholder="gemini-2.0-flash" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2">
              </div>
            </div>
            <div>
              <label class="block font-semibold text-stone-600 mb-1">Chủ Đề Thu Thập (ngăn cách dấu phẩy)</label>
              <textarea id="aiTopicsInput" rows="2" class="w-full bg-stone-50 border border-stone-200 rounded-xl px-2.5 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow">Lưu Cấu Hình AI</button>
          </form>

          <!-- Quản lý Nguồn tin -->
          <div class="lg:col-span-7 bg-white p-5 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
            <h3 class="font-serif-title text-base font-bold text-stone-900 pb-2 border-b border-stone-100">Nguồn Tin Hoa Được Phép (RSS / API / Website)</h3>
            <form onsubmit="handleAddNewsSource(event)" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
              <input type="text" id="srcNameInput" required placeholder="Tên nguồn (VD: VnExpress Hoa)" class="sm:col-span-4 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2">
              <select id="srcTypeInput" class="sm:col-span-2 bg-stone-50 border border-stone-200 rounded-xl px-2 py-2">
                <option value="rss">RSS</option>
                <option value="api">API</option>
                <option value="website">Web</option>
              </select>
              <input type="url" id="srcUrlInput" required placeholder="https://..." class="sm:col-span-4 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2">
              <button type="submit" class="sm:col-span-2 py-2 bg-stone-900 hover:bg-black text-white rounded-xl font-bold">+ Nguồn</button>
            </form>
            <div id="newsAiSourcesList" class="space-y-2 max-h-60 overflow-y-auto"></div>
          </div>
        </div>

        <!-- Danh sách Bài viết AI chờ duyệt -->
        <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-stone-100 flex items-center justify-between">
            <div>
              <h3 class="font-serif-title text-base font-bold text-stone-900">Danh Sách Bài Viết Do AI Tạo (Chờ Duyệt &amp; Lịch Sử)</h3>
              <p class="text-xs text-stone-400">Mặc định bài viết AI ở trạng thái Chờ duyệt (Pending Review), chỉ lên trang chủ sau khi Admin duyệt xuất bản</p>
            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
              <thead class="bg-stone-50 text-[11px] text-stone-400 uppercase border-b border-stone-200/80">
                <tr>
                  <th class="py-3 px-4 font-semibold">Tiêu Đề Bài AI</th>
                  <th class="py-3 px-4 font-semibold">Nguồn Tham Khảo</th>
                  <th class="py-3 px-4 font-semibold">Danh Mục</th>
                  <th class="py-3 px-4 font-semibold">Thời Gian Tạo</th>
                  <th class="py-3 px-4 font-semibold">Trạng Thái</th>
                  <th class="py-3 px-4 font-semibold text-right">Thao Tác Duyệt</th>
                </tr>
              </thead>
              <tbody id="newsAiPostsBody" class="divide-y divide-stone-100"></tbody>
            </table>
          </div>
        </div>

        <!-- Nhật ký Cron Jobs & Lỗi -->
        <div class="bg-white p-5 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
          <h3 class="font-serif-title text-base font-bold text-stone-900">Nhật Ký Chạy Tự Động (Jobs &amp; Logs)</h3>
          <div id="newsAiLogsBox" class="space-y-1.5 max-h-52 overflow-y-auto font-mono text-[11px]"></div>
        </div>
      </section>

