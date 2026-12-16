<?php
/**
 * BLOOMORA ADMIN 2.0 - HỆ THỐNG TRUNG TÂM ĐIỀU HÀNH & QUẢN TRỊ CỬA HÀNG HOA TƯƠI
 * Toàn diện 13 phân hệ: Dashboard, Orders, Payments, Delivery & QC, Products, Categories,
 * Inventory & Materials, Vouchers, Reviews, Customers, Reports, Staff/RBAC, Settings & Logs.
 */
define('BLOOMORA_ADMIN_ENTRY', true);
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

init_secure_session();

// Kiểm tra quyền nội bộ
$allowedRoles = ['admin', 'staff', 'manager', 'florist', 'shipper', 'warehouse'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role_name'] ?? '', $allowedRoles, true)) {
    header('Location: login.php');
    exit;
}

$adminId    = (int)$_SESSION['user_id'];
$adminName  = $_SESSION['full_name'] ?? 'Quản Trị Viên';
$adminEmail = $_SESSION['email'] ?? 'admin@bloomora.vn';
$rawRole    = $_SESSION['role_name'] ?? 'staff';

$roleLabels = [
    'admin'     => 'Quản Trị Viên Tối Cao',
    'manager'   => 'Quản Lý Cửa Hàng',
    'florist'   => 'Nghệ Nhân Florist',
    'shipper'   => 'Nhân Viên Giao Vận',
    'warehouse' => 'Thủ Kho Hoa Tươi',
    'staff'     => 'Nhân Viên Cửa Hàng'
];
$adminRole = $roleLabels[$rawRole] ?? 'Nhân Viên';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
  <script>window.BLOOMORA_ADMIN_ROLE = <?= json_encode($rawRole) ?>;</script>
  <title>Bloomora Admin 2.0 | Trung Tâm Điều Hành Quản Trị Hoa Tươi</title>

  <!-- Google Fonts Chuẩn Tiếng Việt -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/@phosphor-icons/web"></script>
  <link rel="stylesheet" href="../assets/css/base/style.css?v=3.2">

  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ["'Be Vietnam Pro'", '-apple-system', 'BlinkMacSystemFont', "'Segoe UI'", 'Roboto', "'Helvetica Neue'", 'Arial', 'sans-serif'],
            serif: ["'Playfair Display'", "'Be Vietnam Pro'", 'Georgia', "'Times New Roman'", 'serif'],
          },
          colors: {
            rose: {
              50: '#fff1f2',
              100: '#ffe4e6',
              200: '#fecdd3',
              500: '#f43f5e',
              600: '#e11d48',
              700: '#be123c',
              800: '#9f1239',
              900: '#881337',
              950: '#4c0519',
            }
          }
        }
      }
    }
  </script>

  <style>
    /* Custom Scrollbar */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #f1f1f1; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    /* Dark slim scrollbar & smooth scroll for Admin Sidebar */
    #adminSidebar {
      overscroll-behavior: contain;
      scrollbar-width: thin;
      scrollbar-color: rgba(255, 255, 255, 0.16) transparent;
    }
    #adminSidebar::-webkit-scrollbar { width: 4px; }
    #adminSidebar::-webkit-scrollbar-track { background: transparent; }
    #adminSidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 9999px; }
    #adminSidebar::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.28); }
    
    .sidebar-link.active {
      background: linear-gradient(90deg, #be123c 0%, #e11d48 100%);
      color: #ffffff !important;
      font-weight: 600;
      box-shadow: 0 4px 12px rgba(225, 29, 72, 0.25);
    }
    .sidebar-link.active i {
      color: #ffffff !important;
    }

    @media print {
      body * { visibility: hidden; }
      #invoicePrintSection, #invoicePrintSection * { visibility: visible; }
      #invoicePrintSection { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 20px; }
    }
  </style>
</head>
<body class="bg-stone-100 text-stone-800 antialiased min-h-screen flex flex-col md:flex-row">

<?php require __DIR__ . '/partials/sidebar.php'; ?>
<?php require __DIR__ . '/partials/header.php'; ?>
      <?php require __DIR__ . '/views/dashboard.php'; ?>
      <?php require __DIR__ . '/views/orders.php'; ?>
      <?php require __DIR__ . '/views/custom_orders.php'; ?>
      <?php require __DIR__ . '/views/payments.php'; ?>
      <?php require __DIR__ . '/views/delivery.php'; ?>
      <?php require __DIR__ . '/views/products.php'; ?>
      <?php require __DIR__ . '/views/categories.php'; ?>
      <?php require __DIR__ . '/views/product_types.php'; ?>
      <?php require __DIR__ . '/views/images.php'; ?>
      <?php require __DIR__ . '/views/inventory.php'; ?>
      <?php require __DIR__ . '/views/promotions.php'; ?>
      <?php require __DIR__ . '/views/reviews.php'; ?>
      <?php require __DIR__ . '/views/customers.php'; ?>
      <?php require __DIR__ . '/views/news.php'; ?>
      <?php require __DIR__ . '/views/news_ai.php'; ?>
      <?php require __DIR__ . '/views/contacts.php'; ?>
      <?php require __DIR__ . '/views/reports.php'; ?>
      <?php require __DIR__ . '/views/staff.php'; ?>
      <?php require __DIR__ . '/views/settings.php'; ?>
    </main>
  </div>

<?php require __DIR__ . '/partials/modals.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
