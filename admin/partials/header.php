<?php
if (!defined('BLOOMORA_ADMIN_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
?>
  <!-- ================= MAIN CONTENT WRAPPER ================= -->
  <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
    
    <!-- TOPBAR -->
    <header class="bg-white border-b border-stone-200 sticky top-0 z-20 h-16 flex items-center justify-between px-4 sm:px-6">
      <div class="flex items-center space-x-3">
        <button onclick="toggleSidebar()" class="md:hidden text-stone-600 hover:text-stone-900 text-2xl p-1 rounded-lg">
          <i class="ph ph-list"></i>
        </button>
        <div>
          <div class="flex items-center space-x-1.5 text-xs text-stone-400">
            <span>Bloomora Admin</span>
            <span>/</span>
            <span id="breadcrumbSection" class="text-stone-700 font-semibold">Bảng Điều Khiển</span>
          </div>
          <h1 id="pageTitle" class="text-sm sm:text-base font-bold text-stone-900 font-serif-title leading-tight">Trung Tâm Điều Hành Bloomora</h1>
        </div>
      </div>

      <div class="flex items-center space-x-3 text-xs">
        <!-- Live Clock -->
        <div class="hidden sm:flex items-center space-x-1 text-stone-500 bg-stone-50 border border-stone-200 px-3 py-1.5 rounded-xl font-mono text-[11px]">
          <i class="ph ph-clock text-rose-600"></i>
          <span id="liveClockDisplay">--:--:--</span>
        </div>

        <!-- Reload Data Button -->
        <button onclick="refreshCurrentView()" class="p-2 bg-stone-50 hover:bg-stone-100 text-stone-600 hover:text-stone-900 border border-stone-200 rounded-xl transition shadow-sm" title="Làm mới dữ liệu">
          <i id="refreshIcon" class="ph ph-arrows-clockwise text-base"></i>
        </button>

        <a href="../index.php" target="_blank" class="hidden sm:flex items-center space-x-1 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-xl border border-rose-200 transition">
          <i class="ph ph-shopping-bag"></i>
          <span>Khách Đặt Hoa</span>
        </a>
      </div>
    </header>

    <!-- VIEWS CONTAINER -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto space-y-6">

