/**
 * Bloomora - Dedicated Product Detail Page Controller (product.php)
 */
document.addEventListener('DOMContentLoaded', async () => {
  const container = document.getElementById('productPageDetailBody');
  if (!container) return;

  if (typeof loadWishlistState === 'function') {
    loadWishlistState();
  }

  const params = new URLSearchParams(window.location.search);
  const idParam = params.get('id');
  const slugParam = params.get('slug') || params.get('product');

  if (!idParam && !slugParam) {
    container.innerHTML = `
      <div class="py-14 text-center space-y-3">
        <i class="ph ph-flower-lotus text-4xl text-rose-400"></i>
        <h2 class="font-serif-title text-xl font-bold text-stone-900">Không tìm thấy thông tin sản phẩm</h2>
        <p class="text-xs text-stone-500">Vui lòng chọn một mẫu hoa từ trang cửa hàng để xem chi tiết.</p>
        <a href="index.php" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-rose-700 text-white text-xs font-bold hover:bg-rose-800 transition">
          <i class="ph ph-arrow-left"></i>
          <span>Quay lại cửa hàng</span>
        </a>
      </div>
    `;
    document.getElementById('productReviewsSection')?.classList.add('hidden');
    return;
  }

  try {
    const query = idParam
      ? `id=${encodeURIComponent(idParam)}`
      : `slug=${encodeURIComponent(slugParam)}`;
    const res = await fetch(`api/products.php?${query}`);
    const json = await res.json().catch(() => null);

    if (res.status === 410 || (json && json.code === 'DISCONTINUED')) {
      container.innerHTML = `
        <div class="py-14 text-center space-y-3">
          <i class="ph ph-archive text-4xl text-amber-500"></i>
          <h2 class="font-serif-title text-xl font-bold text-stone-900">Sản phẩm hiện đã ngừng kinh doanh</h2>
          <p class="text-xs text-stone-500 max-w-md mx-auto">
            ${json?.name ? `Mẫu hoa <strong>${escapeHtml(json.name)}</strong>` : 'Mẫu hoa bạn đang tìm'} tạm ngừng phục vụ. Bạn có thể tham khảo nhiều mẫu hoa tươi mới nhất tại Bloomora.
          </p>
          <a href="index.php" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-rose-700 text-white text-xs font-bold hover:bg-rose-800 transition">
            <span>Khám phá mẫu hoa khác</span>
          </a>
        </div>
      `;
      document.getElementById('productReviewsSection')?.classList.add('hidden');
      return;
    }

    if (!res.ok || !json || !json.success || !json.data) {
      container.innerHTML = `
        <div class="py-14 text-center space-y-3">
          <i class="ph ph-warning-circle text-4xl text-rose-500"></i>
          <h2 class="font-serif-title text-xl font-bold text-stone-900">Sản phẩm không tồn tại</h2>
          <p class="text-xs text-stone-500">Đường dẫn có thể đã thay đổi hoặc sản phẩm không còn trên hệ thống.</p>
          <a href="index.php" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-rose-700 text-white text-xs font-bold hover:bg-rose-800 transition">
            <span>Quay lại cửa hàng</span>
          </a>
        </div>
      `;
      document.getElementById('productReviewsSection')?.classList.add('hidden');
      return;
    }

    const product = json.data;
    AppState.activeDetailProduct = product;
    AppState.activeDetailQty = 1;
    AppState.activeDetailVariant = null;
    if (typeof cacheHydratedProduct === 'function') {
      cacheHydratedProduct(product);
    }

    renderProductDetailBody(product, 'productPageDetailBody', { isDedicatedPage: true });

    if (typeof loadProductReviews === 'function') {
      await loadProductReviews(product.id, 1);
    }
  } catch (err) {
    console.error('[Product Page Error]', err);
    container.innerHTML = `
      <div class="py-14 text-center space-y-3">
        <i class="ph ph-wifi-slash text-4xl text-rose-500"></i>
        <h2 class="font-serif-title text-lg font-bold text-stone-900">Không thể kết nối máy chủ</h2>
        <p class="text-xs text-stone-500">Vui lòng kiểm tra kết nối mạng và thử tải lại trang.</p>
        <button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-full bg-stone-900 text-white text-xs font-bold hover:bg-black transition">
          Thử lại
        </button>
      </div>
    `;
  }
});
