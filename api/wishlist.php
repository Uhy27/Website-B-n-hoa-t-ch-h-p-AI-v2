<?php
declare(strict_types=1);

/**
 * BLOOMORA - WISHLIST API
 * GET    /api/wishlist.php                - Lấy danh sách sản phẩm yêu thích của tài khoản đang đăng nhập
 * POST   /api/wishlist.php                - Thêm/gỡ (toggle) hoặc đồng bộ danh sách yêu thích từ trình duyệt
 * DELETE /api/wishlist.php?product_id=X   - Xóa sản phẩm khỏi danh sách yêu thích
 */
require_once __DIR__ . '/../core/bootstrap.php';

init_secure_session();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        if ($userId <= 0) {
            json_response([
                'success'     => true,
                'logged_in'   => false,
                'count'       => 0,
                'product_ids' => [],
                'data'        => []
            ]);
        }

        $st = $pdo->prepare("
            SELECT w.product_id, w.created_at AS wishlisted_at,
                   p.id, p.name, p.slug, p.sku, p.price, p.sale_price, p.thumbnail, p.thumbnail_small,
                   p.stock_quantity, p.reserved_quantity, p.stock_status, p.is_active
            FROM wishlists w
            INNER JOIN products p ON p.id = w.product_id AND p.is_active = 1
            WHERE w.user_id = :uid
            ORDER BY w.created_at DESC
        ");
        $st->execute([':uid' => $userId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $ids = array_map(fn($r) => (int)$r['product_id'], $rows);

        json_response([
            'success'     => true,
            'logged_in'   => true,
            'count'       => count($ids),
            'product_ids' => $ids,
            'data'        => $rows
        ]);
    }

    if ($userId <= 0) {
        json_response([
            'success' => false,
            'code'    => 'LOGIN_REQUIRED',
            'message' => 'Vui lòng đăng nhập để đồng bộ danh sách yêu thích.'
        ], 401);
    }

    if ($method === 'POST') {
        $in = get_json_input();
        require_csrf_token($in);

        // Đồng bộ danh sách yêu thích từ localStorage khi khách vừa đăng nhập
        if (!empty($in['sync_ids']) && is_array($in['sync_ids'])) {
            $ins = $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:uid, :pid)");
            $chk = $pdo->prepare("SELECT id FROM products WHERE id = :pid AND is_active = 1 LIMIT 1");
            foreach (array_slice(array_unique(array_map('intval', $in['sync_ids'])), 0, 50) as $pid) {
                if ($pid <= 0) continue;
                $chk->execute([':pid' => $pid]);
                if ($chk->fetchColumn()) {
                    $ins->execute([':uid' => $userId, ':pid' => $pid]);
                }
            }
            $ids = getUserWishlistIds($pdo, $userId);
            json_response([
                'success'     => true,
                'message'     => 'Đã đồng bộ danh sách yêu thích.',
                'count'       => count($ids),
                'product_ids' => $ids
            ]);
        }

        $productId = (int)($in['product_id'] ?? 0);
        $action = strtolower(trim((string)($in['action'] ?? 'toggle')));
        if ($productId <= 0) {
            json_response(['success' => false, 'message' => 'Mã sản phẩm không hợp lệ.'], 400);
        }

        $pChk = $pdo->prepare("SELECT id, name FROM products WHERE id = :pid AND is_active = 1 LIMIT 1");
        $pChk->execute([':pid' => $productId]);
        $prod = $pChk->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            json_response(['success' => false, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.'], 404);
        }

        $existsStmt = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = :uid AND product_id = :pid LIMIT 1");
        $existsStmt->execute([':uid' => $userId, ':pid' => $productId]);
        $exists = (bool)$existsStmt->fetchColumn();

        $inWishlist = $exists;
        if ($action === 'remove' || ($action === 'toggle' && $exists)) {
            $pdo->prepare("DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid")
                ->execute([':uid' => $userId, ':pid' => $productId]);
            $inWishlist = false;
            $msg = 'Đã xóa sản phẩm khỏi danh sách yêu thích.';
        } else {
            $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (:uid, :pid)")
                ->execute([':uid' => $userId, ':pid' => $productId]);
            $inWishlist = true;
            $msg = 'Đã thêm sản phẩm vào danh sách yêu thích!';
        }

        $ids = getUserWishlistIds($pdo, $userId);
        json_response([
            'success'     => true,
            'message'     => $msg,
            'in_wishlist' => $inWishlist,
            'count'       => count($ids),
            'product_ids' => $ids
        ]);
    }

    if ($method === 'DELETE') {
        $productId = (int)($_GET['product_id'] ?? 0);
        $in = null;
        if ($productId <= 0) {
            $in = get_json_input();
            $productId = (int)($in['product_id'] ?? 0);
        }
        require_csrf_token($in);
        if ($productId <= 0) {
            json_response(['success' => false, 'message' => 'Thiếu mã sản phẩm cần xóa.'], 400);
        }

        $pdo->prepare("DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid")
            ->execute([':uid' => $userId, ':pid' => $productId]);
        $ids = getUserWishlistIds($pdo, $userId);

        json_response([
            'success'     => true,
            'message'     => 'Đã xóa sản phẩm khỏi danh sách yêu thích.',
            'in_wishlist' => false,
            'count'       => count($ids),
            'product_ids' => $ids
        ]);
    }

    json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);
} catch (Throwable $e) {
    error_log('[Wishlist API Error] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Không thể xử lý danh sách yêu thích lúc này.'], 500);
}

function getUserWishlistIds(PDO $pdo, int $userId): array
{
    $st = $pdo->prepare("SELECT product_id FROM wishlists WHERE user_id = :uid ORDER BY created_at DESC");
    $st->execute([':uid' => $userId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
