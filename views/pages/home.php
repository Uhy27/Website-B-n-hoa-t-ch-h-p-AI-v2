  <!-- ================= HERO SECTION & SMART FILTER (Phối hợp phong cách FlowerDJ & FaSunflower) ================= -->
  <section class="relative bg-gradient-to-b from-stone-100 via-rose-50/40 to-stone-50 py-12 lg:py-16 overflow-hidden">
    <!-- Họa tiết hoa trang trí nền -->
    <div class="absolute -top-12 -right-12 w-96 h-96 bg-rose-200/40 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-8 -left-8 w-80 h-80 bg-amber-100/50 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">

        <!-- Cột Tiêu đề & Giới thiệu -->
        <div class="lg:col-span-7 space-y-5 text-center lg:text-left">
          <div
            class="inline-flex items-center space-x-2 bg-white/80 border border-rose-200 px-3.5 py-1.5 rounded-full text-xs font-semibold text-rose-700 shadow-sm">
            <span class="flex h-2 w-2 rounded-full bg-rose-600 animate-ping"></span>
            <span>Tiệm Hoa Trực Tuyến Được Yêu Thích 2026</span>
          </div>

          <h1 class="font-serif-title text-3xl sm:text-4xl lg:text-5xl font-extrabold text-stone-900 leading-tight">
            Trao Gửi Yêu Thương <br />
            <span class="text-rose-600 italic">Trọn Vẹn Sắc Hoa Việt</span>
          </h1>

          <p class="text-stone-600 text-sm sm:text-base max-w-xl mx-auto lg:mx-0 leading-relaxed">
            Hội tụ tinh hoa cắm hoa nghệ thuật phong cách Á Đông hiện đại. Cam kết 100% hoa tươi Đà Lạt & hoa nhập khẩu,
            giao hỏa tốc 60 phút, gửi ảnh chụp thật trước khi giao cho bạn tuyệt đối yên tâm.
          </p>

          <!-- 4 Cam kết vàng chuẩn thương hiệu -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
            <div class="flex items-center space-x-2 text-xs text-stone-700 font-medium">
              <i class="ph ph-lightning text-rose-600 text-lg"></i>
              <span>Giao nhanh 60-90p</span>
            </div>
            <div class="flex items-center space-x-2 text-xs text-stone-700 font-medium">
              <i class="ph ph-camera text-rose-600 text-lg"></i>
              <span>Gửi ảnh duyệt trước</span>
            </div>
            <div class="flex items-center space-x-2 text-xs text-stone-700 font-medium">
              <i class="ph ph-tag text-rose-600 text-lg"></i>
              <span>Tặng banner & thiệp</span>
            </div>
            <div class="flex items-center space-x-2 text-xs text-stone-700 font-medium">
              <i class="ph ph-arrows-clockwise text-rose-600 text-lg"></i>
              <span>Đổi trả nếu hoa dập</span>
            </div>
          </div>
        </div>

        <!-- Cột Hộp TÌM HOA NHANH THEO YÊU CẦU -->
        <div class="lg:col-span-5">
          <div class="glass-card p-6 rounded-3xl shadow-xl shadow-rose-900/5 border border-white">
            <div class="mb-4 pb-3 border-b border-stone-200">
              <h3 class="text-stone-900 font-bold text-base">TÌM HOA NHANH THEO Ý BẠN</h3>
              <span class="text-[11px] text-stone-400 font-normal">Chọn mẫu hoa ưng ý chỉ trong 5 giây</span>
            </div>

            <div class="space-y-3.5">
              <!-- Chọn Dịp tặng hoa -->
              <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">1. Bạn muốn tặng hoa dịp gì?</label>
                <select id="heroOccasionSelect"
                  class="w-full bg-white border border-stone-300 rounded-xl px-3.5 py-2.5 text-xs text-stone-800 font-medium focus:ring-2 focus:ring-rose-500 focus:outline-none">
                  <option value="all">Tất cả các dịp</option>
                  <option value="sinh-nhat">Hoa Sinh Nhật (Bó hoa / Giỏ sang trọng)</option>
                  <option value="tinh-yeu">Hoa Tình Yêu & Lãng Mạn (99 Hoa hồng, Juliet)</option>
                  <option value="khai-truong">Hoa Khai Trương (Kệ / Lẵng phát tài)</option>
                  <option value="tot-nghiep">Hoa Tốt Nghiệp & Tri Ân Thầy Cô</option>
                  <option value="ky-niem">Hoa Kỷ Niệm & Ngày Hạnh Phúc</option>
                  <option value="chia-buon">Hoa Tang Lễ & Chia Buồn Thành Kính</option>
                  <option value="hoa-theo-mua">Hoa Theo Mùa & Dịp Lễ Hội</option>
                  <option value="thiet-ke-dac-biet">Giỏ Hoa, Hộp Hoa & Thiết Kế Đặc Biệt</option>
                </select>
              </div>

              <!-- Chọn Mức ngân sách -->
              <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">2. Khoảng ngân sách của bạn?</label>
                <select id="heroBudgetSelect"
                  class="w-full bg-white border border-stone-300 rounded-xl px-3.5 py-2.5 text-xs text-stone-800 font-medium focus:ring-2 focus:ring-rose-500 focus:outline-none">
                  <option value="all">Tất cả mức giá</option>
                  <option value="under-500">Dưới 500.000₫ (Tiết kiệm)</option>
                  <option value="500-1000">500.000₫ - 1.000.000₫ (Phổ biến nhất)</option>
                  <option value="1000-2000">1.000.000₫ - 2.000.000₫ (Sang trọng)</option>
                  <option value="above-2000">Trên 2.000.000₫ (Cao cấp / VIP)</option>
                </select>
              </div>

              <!-- Chọn Khu vực nhận hoa -->
              <div>
                <label for="heroRegionSelect" class="block text-xs font-semibold text-stone-700 mb-1">3. Khu vực giao hoa?</label>
                <select id="heroRegionSelect"
                  class="w-full bg-white border border-stone-300 rounded-xl px-3.5 py-2.5 text-xs text-stone-800 font-medium focus:ring-2 focus:ring-rose-500 focus:outline-none">
                  <option value="Đắk Lắk">Đắk Lắk - Buôn Ma Thuột (Hỏa tốc 60p)</option>
                  <option value="TP. Hồ Chí Minh">TP. Hồ Chí Minh (Điện hoa đối tác)</option>
                  <option value="Hà Nội">Hà Nội (Điện hoa đối tác)</option>
                  <option value="Đà Nẵng & Tây Nguyên">Đà Nẵng &amp; Tây Nguyên</option>
                  <option value="Toàn quốc">Toàn bộ 63 Tỉnh Thành Việt Nam</option>
                </select>
              </div>

              <!-- Nút Tìm hoa ngay -->
              <button id="heroSearchBtn"
                class="w-full mt-2 py-3 bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 hover:to-rose-800 text-white rounded-xl font-bold text-sm shadow-lg shadow-rose-600/30 transition flex items-center justify-center">
                <span>Tìm Kiếm Mẫu Hoa Phù Hợp</span>
              </button>

              <!-- Nút Trợ lý AI tư vấn nhanh -->
              <button type="button" onclick="document.getElementById('bloomora-chat-btn')?.click()"
                class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/80 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5">
                <i class="ph ph-chat-circle-text text-base"></i>
                <span>Hoặc Hỏi Trợ Lý AI Tìm Hoa Theo Yêu Cầu</span>
              </button>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ================= DANH MỤC & BỘ LỌC SẢN PHẨM ================= -->
  <section id="productsSection" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Danh mục dạng chip nhỏ, cuộn ngang -->
    <div class="mb-4 bg-[#FFFDF9] px-4 py-3 rounded-2xl border border-stone-200/80">
      <div class="flex items-center justify-between gap-2 mb-2.5">
        <div class="flex items-baseline gap-2 min-w-0">
          <h2 id="currentSectionTitle" class="text-lg sm:text-xl font-bold text-stone-900 font-serif-title truncate">
            Tất Cả Mẫu Hoa Tươi
          </h2>
          <span id="productCount" class="text-[11px] text-stone-500 font-semibold shrink-0">
            Đang tải...
          </span>
        </div>
      </div>

      <div id="categoryContainer" class="flex items-center gap-1.5 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <!-- Render động từ catalog.js -->
      </div>
    </div>

    <!-- Thanh điều khiển Mobile Filter + Sắp xếp + Bộ lọc đang áp dụng -->
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
      <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" onclick="toggleFilterDrawer(true)"
          class="lg:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-stone-300 text-stone-800 text-xs font-bold shadow-xs hover:border-rose-400 transition">
          <i class="ph ph-sliders-horizontal text-sm text-rose-600"></i>
          <span>Bộ lọc</span>
          <span id="mobileFilterCountBadge" class="hidden px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[10px] font-bold">0</span>
        </button>
        <div id="activeFiltersBar" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]"></div>
      </div>

      <div class="flex items-center gap-1.5 text-xs ml-auto">
        <span class="text-stone-500 font-medium hidden sm:inline">Sắp xếp:</span>
        <select id="sortSelect"
          class="bg-white border border-stone-200 rounded-xl px-2.5 py-1.5 text-xs text-stone-800 font-medium focus:ring-1 focus:ring-rose-500 focus:outline-none">
          <option value="popular">Nổi bật &amp; Bán chạy</option>
          <option value="newest">Mới nhất</option>
          <option value="price-asc">Giá thấp đến cao</option>
          <option value="price-desc">Giá cao đến thấp</option>
          <option value="rating">Đánh giá cao nhất</option>
        </select>
      </div>
    </div>

    <!-- Mobile Filter Backdrop -->
    <div id="filterDrawerBackdrop" onclick="toggleFilterDrawer(false)"
      class="fixed inset-0 bg-stone-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <!-- BỐ CỤC 2 CỘT: SIDEBAR BỘ LỌC TRÁI (DESKTOP) + LƯỚI SẢN PHẨM -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- SIDEBAR BỘ LỌC GỌN (Desktop) / DRAWER (Mobile) -->
      <aside id="productFilterSidebar"
        class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-white p-4 overflow-y-auto shadow-2xl transform -translate-x-full transition-transform duration-200 lg:static lg:translate-x-0 lg:w-auto lg:col-span-3 lg:rounded-2xl lg:border lg:border-stone-200/90 lg:bg-[#FFFDF9] lg:shadow-xs lg:sticky lg:top-20 space-y-3">

        <div class="flex items-center justify-between pb-2.5 border-b border-stone-200/80">
          <div class="flex items-center gap-1.5">
            <i class="ph ph-funnel text-rose-600 text-sm"></i>
            <h3 class="font-serif-title text-sm font-bold text-stone-900">Bộ Lọc</h3>
            <span id="sidebarFilterCountBadge" class="hidden px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold leading-none">0</span>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" id="clearFiltersBtn" onclick="resetFilters()"
              class="text-[11px] font-bold text-rose-600 hover:text-rose-800 px-2 py-0.5 rounded-lg hover:bg-rose-50 transition">
              Xóa bộ lọc
            </button>
            <button type="button" aria-label="Đóng bộ lọc" onclick="toggleFilterDrawer(false)"
              class="lg:hidden w-7 h-7 rounded-full bg-stone-100 text-stone-600 flex items-center justify-center">
              <i class="ph ph-x text-sm"></i>
            </button>
          </div>
        </div>

        <!-- 1. Loại sản phẩm (Ẩn toàn bộ block khi DB chưa có loại SP active) -->
        <div id="productTypeSection" class="hidden">
          <span class="block text-[11px] font-bold text-stone-700 uppercase tracking-wider mb-1.5">Loại sản phẩm</span>
          <div id="productTypeContainer" class="grid grid-cols-2 gap-1.5 max-h-32 overflow-y-auto pr-0.5"></div>
        </div>

        <!-- 2. Khoảng giá (Chip gọn) -->
        <div class="pt-2 border-t border-stone-200/60">
          <span class="block text-[11px] font-bold text-stone-700 uppercase tracking-wider mb-1.5">Khoảng giá</span>
          <div class="flex flex-wrap gap-1 text-[11px]">
            <button type="button" onclick="setPriceRange('all')" data-range="all"
              class="price-filter-btn px-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:border-rose-400 transition">Tất cả</button>
            <button type="button" onclick="setPriceRange('under-500')" data-range="under-500"
              class="price-filter-btn px-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:border-rose-400 transition">&lt; 500k</button>
            <button type="button" onclick="setPriceRange('500-1000')" data-range="500-1000"
              class="price-filter-btn px-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:border-rose-400 transition">500k - 1tr</button>
            <button type="button" onclick="setPriceRange('1000-2000')" data-range="1000-2000"
              class="price-filter-btn px-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:border-rose-400 transition">1tr - 2tr</button>
            <button type="button" onclick="setPriceRange('above-2000')" data-range="above-2000"
              class="price-filter-btn px-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:border-rose-400 transition">&gt; 2tr</button>
          </div>
        </div>

        <!-- 3. Ưu đãi & Tồn kho (1 dòng 2 checkbox gọn) -->
        <div class="pt-2 border-t border-stone-200/60 grid grid-cols-2 gap-1.5">
          <label class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg bg-white border border-stone-200/80 text-[11px] text-stone-700 cursor-pointer select-none hover:border-rose-300 transition">
            <input type="checkbox" id="filterOnSaleCheckbox" onchange="toggleSaleFilter(this.checked)"
              class="w-3.5 h-3.5 rounded text-rose-600 border-stone-300 focus:ring-rose-500 shrink-0" />
            <span class="truncate font-medium">Giảm giá</span>
          </label>
          <label class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg bg-white border border-stone-200/80 text-[11px] text-stone-700 cursor-pointer select-none hover:border-rose-300 transition">
            <input type="checkbox" id="filterInStockCheckbox" onchange="toggleStockFilter(this.checked)"
              class="w-3.5 h-3.5 rounded text-rose-600 border-stone-300 focus:ring-rose-500 shrink-0" />
            <span class="truncate font-medium">Còn hàng</span>
          </label>
        </div>

        <!-- 4. Thuộc tính nổi bật (Accordion đóng/mở + Xem thêm bộ lọc) -->
        <div id="dynamicAttributeFiltersBar" class="hidden pt-2 border-t border-stone-200/60 text-xs"></div>

        <!-- 5. Xem thêm bộ lọc: Tông màu nhanh -->
        <details id="extraColorFilterDetails" class="pt-2 border-t border-stone-200/60 group">
          <summary class="flex items-center justify-between cursor-pointer list-none text-[11px] font-bold text-stone-700 uppercase tracking-wider select-none">
            <span>Tông màu chủ đạo</span>
            <i class="ph ph-caret-down text-xs text-stone-400 transition-transform group-open:rotate-180"></i>
          </summary>
          <div class="flex flex-wrap items-center gap-1.5 pt-2 text-[10px]">
            <button type="button" onclick="setColorFilter('all')" data-color="all"
              class="color-filter-btn px-2 h-6 rounded-full border border-stone-300 bg-stone-100 flex items-center justify-center font-bold"
              title="Tất cả màu">Tất cả</button>
            <button type="button" onclick="setColorFilter('do')" data-color="do"
              class="color-filter-btn w-6 h-6 rounded-full bg-red-600 shadow-xs" title="Đỏ"></button>
            <button type="button" onclick="setColorFilter('hong')" data-color="hong"
              class="color-filter-btn w-6 h-6 rounded-full bg-pink-400 shadow-xs" title="Hồng"></button>
            <button type="button" onclick="setColorFilter('vang')" data-color="vang"
              class="color-filter-btn w-6 h-6 rounded-full bg-amber-400 shadow-xs" title="Vàng/Cam"></button>
            <button type="button" onclick="setColorFilter('trang')" data-color="trang"
              class="color-filter-btn w-6 h-6 rounded-full bg-white border border-stone-300 shadow-xs" title="Trắng"></button>
            <button type="button" onclick="setColorFilter('tim')" data-color="tim"
              class="color-filter-btn w-6 h-6 rounded-full bg-purple-500 shadow-xs" title="Tím"></button>
            <button type="button" onclick="setColorFilter('xanh')" data-color="xanh"
              class="color-filter-btn w-6 h-6 rounded-full bg-sky-400 shadow-xs" title="Xanh"></button>
          </div>
        </details>
      </aside>

      <!-- KHU VỰC DANH SÁCH SẢN PHẨM (2–3 HÀNG MẶC ĐỊNH TRÊN TRANG CHỦ) -->
      <div class="lg:col-span-9">
        <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
          <!-- Danh sách sản phẩm được render động -->
        </div>

        <div class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
          <div id="productsPagination" class="flex items-center justify-center gap-1.5 text-xs"></div>
          <button type="button" id="viewAllProductsBtn" onclick="toggleViewAllProducts()"
            class="hidden px-5 py-2.5 rounded-full bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold transition shadow-xs">
            Xem tất cả sản phẩm
          </button>
        </div>
      </div>

    </div>

  </section>

  <!-- ================= BỘ SƯU TẬP NỔI BẬT THEO DỊP (BANNER BÁN CHẠY) ================= -->
  <section class="bg-stone-100 py-16 border-y border-stone-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-rose-600 font-bold text-xs uppercase tracking-widest">Dịch Vụ Chuyên Biệt</span>
        <h2 class="text-3xl font-bold font-serif-title text-stone-900 mt-1">Dịch Vụ Hoa Tươi Thuần Việt</h2>
        <p class="text-stone-500 text-sm mt-2">Được thiết kế tỉ mỉ bởi các nghệ nhân trên 10 năm kinh nghiệm trong ngành
          hoa tươi Việt Nam.</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Card 1: Khai trương -->
        <div class="bg-[#FFFDF9] rounded-3xl p-6 border border-stone-200/80 shadow-xs hover:shadow-md transition">
          <span class="text-[11px] uppercase tracking-widest font-bold text-amber-700 block mb-2">Sự Kiện &amp; Doanh Nghiệp</span>
          <h3 class="text-lg font-bold text-stone-900 mb-2 font-serif-title">Hoa Khai Trương Phát Tài</h3>
          <p class="text-stone-600 text-xs leading-relaxed mb-5">
            Kệ hoa 1 tầng, 2 tầng đứng hoành tráng, giỏ hoa để bàn lễ tân. Tặng kèm dải ruy băng lụa dập chữ nhũ vàng
            thương hiệu đối tác.
          </p>
          <button onclick="setCategory('khai-truong', true)"
            class="text-xs font-bold text-rose-700 hover:text-rose-800 inline-flex items-center gap-1">
            <span>Xem mẫu khai trương</span>
            <i class="ph ph-arrow-right text-sm"></i>
          </button>
        </div>

        <!-- Card 2: Bó 99 Bông Hồng Cầu Hôn -->
        <div class="bg-[#FFFDF9] rounded-3xl p-6 border border-stone-200/80 shadow-xs hover:shadow-md transition">
          <span class="text-[11px] uppercase tracking-widest font-bold text-rose-700 block mb-2">Tình Yêu &amp; Kỷ Niệm</span>
          <h3 class="text-lg font-bold text-stone-900 mb-2 font-serif-title">Bó 99 Bông Hồng Cầu Hôn</h3>
          <p class="text-stone-600 text-xs leading-relaxed mb-5">
            Hồng đỏ Ecuador cành dài 80cm nở to rực rỡ, trang trí đèn fairy light lung linh. Dịch vụ bảo mật người gửi
            tạo sự bất ngờ trọn vẹn.
          </p>
          <button onclick="setCategory('tinh-yeu', true)"
            class="text-xs font-bold text-rose-700 hover:text-rose-800 inline-flex items-center gap-1">
            <span>Xem bộ sưu tập tình yêu</span>
            <i class="ph ph-arrow-right text-sm"></i>
          </button>
        </div>

        <!-- Card 3: Lan Hồ Điệp Hoàng Gia -->
        <div class="bg-[#FFFDF9] rounded-3xl p-6 border border-stone-200/80 shadow-xs hover:shadow-md transition">
          <span class="text-[11px] uppercase tracking-widest font-bold text-amber-700 block mb-2">Quà Tặng Thượng Hạng</span>
          <h3 class="text-lg font-bold text-stone-900 mb-2 font-serif-title">Lan Hồ Điệp Hoàng Gia VIP</h3>
          <p class="text-stone-600 text-xs leading-relaxed mb-5">
            Tuyển chọn cành đại hồ điệp 10-14 bông/cành, chậu gốm tráng men Bát Tràng sang trọng. Độ tươi giữ từ 4 đến 8
            tuần liên tục.
          </p>
          <button onclick="setCategory('lan-ho-diep', true)"
            class="text-xs font-bold text-rose-700 hover:text-rose-800 inline-flex items-center gap-1">
            <span>Xem chậu lan hồ điệp</span>
            <i class="ph ph-arrow-right text-sm"></i>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= PHẢN HỒI KHÁCH HÀNG (REVIEWS THỰC TẾ) ================= -->
  <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="text-center max-w-2xl mx-auto mb-10">
      <span class="text-rose-600 font-bold text-xs uppercase tracking-widest">Đánh Giá Từ Khách Hàng</span>
      <h2 class="text-3xl font-bold font-serif-title text-stone-900 mt-1">Hơn 50,000 Khách Hàng Hài Lòng</h2>
      <p class="text-stone-500 text-sm mt-1">Trải nghiệm mua hoa trực tuyến an tâm số 1 với cam kết chất lượng tuyệt
        đối.</p>
    </div>

    <div id="reviewsContainer" class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Đánh giá khách hàng được render động từ js/app.js -->
    </div>
  </section>

