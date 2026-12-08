<?php
declare(strict_types=1);
/**
 * Bloomora - Trang Chi Tiết Sản Phẩm Riêng (?slug=... hoặc ?id=...)
 * Tích hợp SEO SSR (Title, Meta Description, Open Graph, JSON-LD Product + AggregateRating),
 * Breadcrumb điều hướng, Thư viện ảnh Lightbox, Biến thể, Thuộc tính động, Khuyến mãi, Yêu thích,
 * Chia sẻ, Chatbot tư vấn theo ngữ cảnh sản phẩm, Đánh giá xác minh & Thanh mua hàng cố định trên Mobile.
 */
require_once __DIR__ . '/../../core/bootstrap.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$pid = (int)($_GET['id'] ?? 0);
$slug = trim((string)($_GET['slug'] ?? ($_GET['product'] ?? '')));

$initialProduct = null;
$isDiscontinued = false;
if ($pid > 0 || $slug !== '') {
    try {
        $pdo = getDBConnection();
        $cond = $pid > 0 ? 'p.id = :val' : 'p.slug = :val';
        $st = $pdo->prepare("
            SELECT p.id, p.name, p.slug, p.sku, p.price, p.sale_price, p.short_description,
                   p.thumbnail, p.stock_quantity, p.reserved_quantity, p.is_active,
                   COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved'), 0) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS reviewsCount,
                   c.name AS categoryName, c.slug AS categorySlug, c.is_active AS cat_active, c.status AS cat_status
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE {$cond}
            LIMIT 1
        ");
        $st->execute([':val' => $pid > 0 ? $pid : $slug]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row) {
            if ((int)$row['is_active'] !== 1 || (int)($row['cat_active'] ?? 0) !== 1 || ($row['cat_status'] ?? '') !== 'active') {
                $isDiscontinued = true;
            }
            $initialProduct = $row;
        }
    } catch (Throwable $e) {
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir = (string)preg_replace('#/views/pages$#', '', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/flow/product.php')), '/'));
$baseUrl = "{$scheme}://{$host}{$baseDir}";

$pageTitle = $initialProduct
    ? htmlspecialchars((string)$initialProduct['name'], ENT_QUOTES, 'UTF-8') . ' | Bloomora Florist'
    : 'Chi Tiết Sản Phẩm | Bloomora Florist';

$metaDescRaw = $initialProduct && !empty($initialProduct['short_description'])
    ? mb_substr(trim(strip_tags((string)$initialProduct['short_description'])), 0, 160, 'UTF-8')
    : 'Bloomora Florist - Điện hoa tươi cao cấp tại Đắk Lắk. Hoa tươi thiết kế tinh tế, chụp ảnh duyệt trước khi giao, miễn phí thiệp & băng rôn.';
$metaDesc = htmlspecialchars($metaDescRaw, ENT_QUOTES, 'UTF-8');

$canonicalUrl = $initialProduct && !empty($initialProduct['slug'])
    ? "{$baseUrl}/product.php?slug=" . rawurlencode((string)$initialProduct['slug'])
    : "{$baseUrl}/product.php";

$ogImage = $initialProduct && !empty($initialProduct['thumbnail'])
    ? (preg_match('#^https?://#i', (string)$initialProduct['thumbnail'])
        ? (string)$initialProduct['thumbnail']
        : "{$baseUrl}/" . ltrim((string)$initialProduct['thumbnail'], '/'))
    : "{$baseUrl}/img/placeholder.jpg";

// Structured Data JSON-LD (Product + Offer + AggregateRating khi có đánh giá hợp lệ)
$jsonLd = null;
if ($initialProduct && !$isDiscontinued) {
    $availStock = max(0, (int)$initialProduct['stock_quantity'] - (int)($initialProduct['reserved_quantity'] ?? 0));
    $offerPrice = (!empty($initialProduct['sale_price']) && (float)$initialProduct['sale_price'] > 0 && (float)$initialProduct['sale_price'] < (float)$initialProduct['price'])
        ? (float)$initialProduct['sale_price']
        : (float)$initialProduct['price'];
    $jsonLd = [
        '@context'    => 'https://schema.org/',
        '@type'       => 'Product',
        'name'        => (string)$initialProduct['name'],
        'image'       => [$ogImage],
        'description' => $metaDescRaw,
        'sku'         => (string)$initialProduct['sku'],
        'brand'       => ['@type' => 'Brand', 'name' => 'Bloomora Florist'],
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => $canonicalUrl,
            'priceCurrency' => 'VND',
            'price'         => $offerPrice,
            'availability'  => $availStock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ((int)$initialProduct['reviewsCount'] > 0 && (float)$initialProduct['rating'] > 0) {
        $jsonLd['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => (float)$initialProduct['rating'],
            'reviewCount' => (int)$initialProduct['reviewsCount'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <title><?= $pageTitle ?></title>
  <meta name="description" content="<?= $metaDesc ?>">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Open Graph & Social Sharing -->
  <meta property="og:type" content="product">
  <meta property="og:site_name" content="Bloomora Florist">
  <meta property="og:title" content="<?= $pageTitle ?>">
  <meta property="og:description" content="<?= $metaDesc ?>">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($initialProduct && !$isDiscontinued): ?>
    <meta property="product:price:amount" content="<?= htmlspecialchars((string)$initialProduct['price'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="product:price:currency" content="VND">
  <?php endif; ?>

  <?php if ($jsonLd !== null): ?>
    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/@phosphor-icons/web"></script>
  <link rel="stylesheet" href="assets/css/base/variables.css?v=3.5">
  <link rel="stylesheet" href="assets/css/components/ui.css?v=3.5">
  <link rel="stylesheet" href="assets/css/pages/reviews_modals.css?v=3.5">
  <link rel="stylesheet" href="assets/css/components/chatbot.css?v=3.5">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ["'Be Vietnam Pro'", '-apple-system', 'BlinkMacSystemFont', "'Segoe UI'", 'Roboto', 'sans-serif'],
            serif: ["'Playfair Display'", "'Be Vietnam Pro'", 'Georgia', 'serif']
          }
        }
      }
    }
  </script>
</head>
<body class="bg-[#FFFDF9] text-stone-800 antialiased min-h-screen flex flex-col pb-20 lg:pb-0">

  <?php require __DIR__ . '/../layouts/header.php'; ?>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
    <!-- Breadcrumb & Nút quay lại danh mục -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <nav class="flex items-center gap-2 text-xs text-stone-500 flex-wrap" aria-label="Breadcrumb">
        <a href="index.php" class="hover:text-rose-700 font-semibold transition flex items-center gap-1">
          <i class="ph ph-house"></i>
          <span>Trang chủ</span>
        </a>
        <i class="ph ph-caret-right text-[10px]"></i>
        <?php if ($initialProduct && !empty($initialProduct['categoryName'])): ?>
          <a href="index.php?category=<?= rawurlencode((string)$initialProduct['categorySlug']) ?>#productsSection"
             class="hover:text-rose-700 transition font-medium">
            <?= htmlspecialchars((string)$initialProduct['categoryName'], ENT_QUOTES, 'UTF-8') ?>
          </a>
          <i class="ph ph-caret-right text-[10px]"></i>
          <span class="text-stone-900 font-semibold truncate max-w-xs sm:max-w-md"><?= htmlspecialchars((string)$initialProduct['name'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php else: ?>
          <span class="text-stone-900 font-semibold">Chi tiết sản phẩm</span>
        <?php endif; ?>
      </nav>

      <?php if ($initialProduct && !empty($initialProduct['categorySlug'])): ?>
        <a href="index.php?category=<?= rawurlencode((string)$initialProduct['categorySlug']) ?>#productsSection"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 hover:text-rose-700 transition">
          <i class="ph ph-arrow-left"></i>
          <span>Quay lại danh mục</span>
        </a>
      <?php endif; ?>
    </div>

    <!-- Nội dung chi tiết sản phẩm -->
    <div id="productPageDetailBody" class="bg-white rounded-3xl border border-stone-200/80 shadow-xs p-5 sm:p-8">
      <div class="py-16 text-center text-stone-400">
        <i class="ph ph-circle-notch animate-spin text-3xl text-rose-600"></i>
        <p class="text-xs mt-2">Đang tải thông tin sản phẩm...</p>
      </div>
    </div>

    <!-- Khu vực Đánh giá sản phẩm riêng -->
    <section id="productReviewsSection" class="mt-8 bg-white rounded-3xl border border-stone-200/80 shadow-xs p-5 sm:p-8">
      <div id="productReviewsContent">
        <div class="text-center py-8 text-stone-400">
          <i class="ph ph-circle-notch animate-spin text-2xl text-rose-600"></i>
          <p class="text-xs mt-2">Đang tải đánh giá sản phẩm...</p>
        </div>
      </div>
    </section>
  </main>

  <!-- Thanh mua hàng cố định trên Mobile -->
  <div id="mobileProductStickyBar" class="hidden lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-stone-200 px-4 py-3 shadow-[0_-4px_20px_rgba(0,0,0,0.06)]">
    <div class="flex items-center justify-between gap-3 max-w-xl mx-auto">
      <div class="min-w-0">
        <span class="block text-[10px] text-stone-400 uppercase font-semibold">Giá bán</span>
        <span id="mobileStickyPrice" class="text-base font-extrabold text-rose-600 font-serif-title truncate block">--</span>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button id="mobileStickyAddBtn" type="button" onclick="addDetailProductToCart(false)"
          class="px-3.5 py-2.5 bg-rose-50 text-rose-700 hover:bg-rose-100 disabled:bg-stone-100 disabled:text-stone-400 rounded-xl font-bold text-xs transition">
          Thêm giỏ
        </button>
        <button id="mobileStickyBuyBtn" type="button" onclick="addDetailProductToCart(true)"
          class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 disabled:bg-stone-300 text-white rounded-xl font-bold text-xs shadow-sm transition">
          Mua ngay
        </button>
      </div>
    </div>
  </div>

  <?php require __DIR__ . '/../components/modals_shop.php'; ?>
  <?php require __DIR__ . '/../components/modals_auth.php'; ?>
  <?php require __DIR__ . '/../layouts/footer.php'; ?>
  <script src="assets/js/pages/product.js?v=4.0"></script>
</body>
</html>
