<?php
declare(strict_types=1);

/**
 * GET /api/products.php
 * API Sản phẩm Client: hỗ trợ lọc theo category, product_type, price, color, từ khóa,
 * bộ lọc thuộc tính động (JSON `filters` hoặc `attr[code]`), sắp xếp, phân trang,
 * và xem chi tiết theo ?id=X hoặc ?slug=XXX. Không bao giờ trả về cost_price hay internal_note.
 */
require_once __DIR__ . '/../core/bootstrap.php';

api_only_method('GET');

try {
    $pdo = getDBConnection();

    // Truy vấn chi tiết 1 sản phẩm (?id=X hoặc ?slug=XXX)
    $singleId = (int)($_GET['id'] ?? 0);
    $singleSlug = trim((string)($_GET['slug'] ?? ''));
    if ($singleId > 0 || $singleSlug !== '') {
        $cond = $singleId > 0 ? 'p.id = :val' : 'p.slug = :val';
        $st = $pdo->prepare("
            SELECT p.id, p.category_id, p.product_type_id, p.sku, p.name, p.slug, p.price, p.sale_price,
                   p.stock_quantity, p.reserved_quantity, p.stock_status, p.unit,
                   p.short_description, p.primary_flower, p.secondary_flower,
                   p.stem_count, p.product_form, p.color, p.color_name, p.size_dimensions,
                   p.wrapping_paper, p.care_guide, p.prep_time, p.delivery_conditions, p.replacement_policy,
                   p.gallery, p.meaning, p.tags, p.thumbnail AS image, p.thumbnail, p.thumbnail_small,
                   p.is_featured, p.is_active, p.has_variants,
                   COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved'), 0) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS reviewsCount,
                   COALESCE((SELECT SUM(oi.quantity) FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = p.id AND o.order_status != 'cancelled'), 0) AS sold_count,
                   c.name AS categoryName, c.slug AS categorySlug, c.is_active AS cat_active, c.status AS cat_status,
                   pt.status AS pt_status
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_types pt ON pt.id = p.product_type_id
            WHERE {$cond}
            LIMIT 1
        ");
        $st->execute([':val' => $singleId > 0 ? $singleId : $singleSlug]);
        $prod = $st->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            json_response(['success' => false, 'code' => 'NOT_FOUND', 'message' => 'Sản phẩm không tồn tại trong hệ thống.'], 404);
        }
        $isDiscontinued = ((int)$prod['is_active'] !== 1)
            || ((int)($prod['cat_active'] ?? 0) !== 1)
            || (($prod['cat_status'] ?? 'inactive') !== 'active')
            || (!empty($prod['pt_status']) && $prod['pt_status'] !== 'active');
        if ($isDiscontinued) {
            json_response([
                'success' => false,
                'code'    => 'DISCONTINUED',
                'name'    => (string)$prod['name'],
                'message' => 'Sản phẩm này hiện đã ngừng kinh doanh.'
            ], 410);
        }
        unset($prod['cat_active'], $prod['cat_status'], $prod['pt_status'], $prod['is_active']);

        formatClientProductRow($prod);
        $prod['sold_count'] = (int)($prod['sold_count'] ?? 0);
        $arr = [$prod];
        ProductService::hydrateProducts($pdo, $arr, false);
        $full = $arr[0];

        // Tải khuyến mãi & voucher đang hoạt động áp dụng cho sản phẩm này (không lấy mã hết hạn/chưa bắt đầu)
        $full['active_promotions'] = [];
        if (class_exists('PromotionService')) {
            try {
                PromotionService::syncStatuses($pdo);
                $nowStr = PromotionService::nowString();
                $pStmt = $pdo->prepare("
                    SELECT v.id, v.code,
                           COALESCE(NULLIF(v.program_name,''), c.name, v.description, v.code) AS title,
                           v.description, v.discount_type, v.discount_value,
                           v.min_order_value, v.max_discount_amount, v.scope_type,
                           v.start_at, v.end_at
                    FROM vouchers v
                    LEFT JOIN campaigns c ON c.id = v.campaign_id
                    WHERE v.status = 'active'
                      AND v.is_active = 1
                      AND v.start_at <= :n1
                      AND v.end_at >= :n2
                      AND (v.usage_limit <= 0 OR v.used_count < v.usage_limit)
                      AND (v.campaign_id IS NULL OR (c.approval_status = 'approved' AND c.status = 'active' AND (c.budget_limit <= 0 OR c.budget_used < c.budget_limit)))
                      AND (
                        v.scope_type = 'all'
                        OR (v.scope_type = 'category' AND EXISTS (
                            SELECT 1 FROM promotion_categories pc
                            WHERE (pc.voucher_id = v.id OR (v.campaign_id IS NOT NULL AND pc.campaign_id = v.campaign_id))
                              AND pc.category_id = :cid
                        ))
                        OR (v.scope_type = 'product' AND EXISTS (
                            SELECT 1 FROM promotion_products pp
                            WHERE (pp.voucher_id = v.id OR (v.campaign_id IS NOT NULL AND pp.campaign_id = v.campaign_id))
                              AND pp.product_id = :pid
                        ))
                      )
                    ORDER BY v.discount_type = 'percentage' DESC, v.end_at ASC
                    LIMIT 4
                ");
                $pStmt->execute([
                    ':n1'  => $nowStr,
                    ':n2'  => $nowStr,
                    ':cid' => (int)$full['category_id'],
                    ':pid' => (int)$full['id'],
                ]);
                $promos = [];
                foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                    $promos[] = [
                        'id'                  => (int)$pr['id'],
                        'code'                => (string)$pr['code'],
                        'title'               => (string)$pr['title'],
                        'description'         => (string)($pr['description'] ?? ''),
                        'discount_type'       => (string)$pr['discount_type'],
                        'discount_value'      => (float)$pr['discount_value'],
                        'min_order_value'     => (float)$pr['min_order_value'],
                        'max_discount_amount' => $pr['max_discount_amount'] !== null ? (float)$pr['max_discount_amount'] : null,
                        'scope_type'          => (string)$pr['scope_type'],
                        'start_at'            => (string)$pr['start_at'],
                        'end_at'              => (string)$pr['end_at'],
                    ];
                }
                $full['active_promotions'] = $promos;
            } catch (Throwable $pe) {
                $full['active_promotions'] = [];
            }
        }

        // Tải tối đa 8 sản phẩm liên quan đang bán (cùng loại SP, cùng danh mục, cùng hoa chính, cùng tầm giá ±35% hoặc nổi bật)
        $basePrice = max(1.0, (float)$full['price']);
        $relStmt = $pdo->prepare("
            SELECT p.id, p.category_id, p.product_type_id, p.sku, p.name, p.slug, p.price, p.sale_price,
                   p.stock_quantity, p.reserved_quantity, p.stock_status, p.unit,
                   p.short_description, p.primary_flower, p.secondary_flower,
                   p.stem_count, p.product_form, p.color, p.color_name, p.size_dimensions,
                   p.wrapping_paper, p.care_guide, p.gallery, p.meaning, p.tags,
                   p.thumbnail AS image, p.thumbnail, p.thumbnail_small, p.has_variants, p.is_featured,
                   COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved'), 0) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS reviewsCount,
                   c.name AS categoryName, c.slug AS categorySlug
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id AND c.is_active = 1 AND c.status = 'active'
            LEFT JOIN product_types pt ON pt.id = p.product_type_id
            WHERE p.is_active = 1 AND p.id != :pid
              AND (pt.id IS NULL OR pt.status = 'active')
              AND (
                p.product_type_id = :ptid
                OR p.category_id = :cid
                OR (p.price BETWEEN :pmin AND :pmax)
                OR p.is_featured = 1
              )
            ORDER BY
              (p.category_id = :cid2) DESC,
              (p.product_type_id = :ptid2) DESC,
              (p.price BETWEEN :pmin2 AND :pmax2) DESC,
              p.is_featured DESC,
              reviewsCount DESC,
              p.id ASC
            LIMIT 8
        ");
        $relStmt->execute([
            ':pid'   => (int)$full['id'],
            ':ptid'  => (int)($full['product_type_id'] ?? 0),
            ':ptid2' => (int)($full['product_type_id'] ?? 0),
            ':cid'   => (int)$full['category_id'],
            ':cid2'  => (int)$full['category_id'],
            ':pmin'  => round($basePrice * 0.65, 2),
            ':pmax'  => round($basePrice * 1.35, 2),
            ':pmin2' => round($basePrice * 0.65, 2),
            ':pmax2' => round($basePrice * 1.35, 2),
        ]);
        $related = $relStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($related as &$rp) {
            formatClientProductRow($rp);
        }
        ProductService::hydrateProducts($pdo, $related, false);
        $full['related_products'] = $related;

        json_response(['success' => true, 'data' => $full]);
    }

    // Truy vấn danh sách sản phẩm
    $category    = trim((string)($_GET['category'] ?? 'all'));
    $productType = trim((string)($_GET['product_type'] ?? 'all'));
    $price       = trim((string)($_GET['price'] ?? 'all'));
    $color       = trim((string)($_GET['color'] ?? 'all'));
    $onSale      = !empty($_GET['on_sale']) && $_GET['on_sale'] !== '0';
    $inStock     = !empty($_GET['in_stock']) && $_GET['in_stock'] !== '0';
    $q           = trim((string)($_GET['q'] ?? ''));
    $sort        = trim((string)($_GET['sort'] ?? 'popular'));
    $page        = max(1, (int)($_GET['page'] ?? 1));
    $limit       = max(1, min(100, (int)($_GET['limit'] ?? 8)));
    $offset      = ($page - 1) * $limit;

    // Alias mapping cho đường dẫn truyền thống
    if ($category === 'lan-ho-diep') {
        $category = 'thiet-ke-dac-biet';
    }

    $where = [
        'p.is_active = 1',
        'c.is_active = 1',
        "c.status = 'active'",
        "(pt.id IS NULL OR pt.status = 'active')"
    ];
    $params = [];

    if ($category !== '' && $category !== 'all') {
        $where[] = 'c.slug = :category';
        $params[':category'] = $category;
    }

    if ($productType !== '' && $productType !== 'all') {
        if (ctype_digit($productType)) {
            $where[] = 'p.product_type_id = :ptype_id';
            $params[':ptype_id'] = (int)$productType;
        } else {
            $where[] = '(pt.code = :ptype_code OR pt.slug = :ptype_slug)';
            $params[':ptype_code'] = $productType;
            $params[':ptype_slug'] = $productType;
        }
    }

    if ($price === 'under-500') {
        $where[] = 'p.price < 500000';
    } elseif ($price === '500-1000') {
        $where[] = '(p.price >= 500000 AND p.price <= 1000000)';
    } elseif ($price === '1000-2000') {
        $where[] = '(p.price > 1000000 AND p.price <= 2000000)';
    } elseif ($price === 'above-2000') {
        $where[] = 'p.price > 2000000';
    }

    if ($onSale) {
        $where[] = '(p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price)';
    }

    if ($inStock) {
        $where[] = "(GREATEST(0, p.stock_quantity - p.reserved_quantity) > 0 AND p.stock_status != 'out_of_stock')";
    }

    if ($color !== '' && $color !== 'all') {
        $where[] = '(p.color = :color OR EXISTS (SELECT 1 FROM product_attribute_values pav_c INNER JOIN attributes a_c ON a_c.id = pav_c.attribute_id WHERE pav_c.product_id = p.id AND a_c.code = "dominant_color" AND JSON_UNQUOTE(JSON_EXTRACT(pav_c.value_json, "$.value")) = :color2))';
        $params[':color'] = $color;
        $params[':color2'] = $color;
    }

    if ($q !== '') {
        $where[] = '(p.name LIKE :kw1 OR p.primary_flower LIKE :kw2 OR p.secondary_flower LIKE :kw3 OR p.color_name LIKE :kw4 OR p.meaning LIKE :kw5 OR c.name LIKE :kw6 OR p.sku LIKE :kw7 OR p.short_description LIKE :kw8 OR pt.name LIKE :kw9 OR EXISTS (SELECT 1 FROM product_attribute_values pav_s WHERE pav_s.product_id = p.id AND pav_s.value_text LIKE :kw10))';
        $kw = '%' . $q . '%';
        for ($k = 1; $k <= 10; $k++) {
            $params[":kw{$k}"] = $kw;
        }
    }

    // Lọc theo thuộc tính động (?filters={"bouquet_style":"han-quoc"} hoặc ?attr[code]=val)
    $dynamicFilters = [];
    if (!empty($_GET['filters'])) {
        $decoded = json_decode((string)$_GET['filters'], true);
        if (is_array($decoded)) {
            $dynamicFilters = $decoded;
        }
    }
    if (!empty($_GET['attr']) && is_array($_GET['attr'])) {
        $dynamicFilters = array_merge($dynamicFilters, $_GET['attr']);
    }

    $attrMeta = [];
    if (!empty($dynamicFilters)) {
        foreach ($pdo->query("SELECT id, code, data_type FROM attributes WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC) as $am) {
            $attrMeta[$am['code']] = $am;
        }
        $fIdx = 0;
        foreach ($dynamicFilters as $attrCode => $attrVal) {
            $attrCode = trim((string)$attrCode);
            $valStr = is_array($attrVal) ? '' : trim((string)$attrVal);
            if ($attrCode === '' || !isset($attrMeta[$attrCode]) || ($valStr === '' && !is_array($attrVal)) || $valStr === 'all') {
                continue;
            }
            $meta = $attrMeta[$attrCode];
            $aid = (int)$meta['id'];
            $dtype = (string)$meta['data_type'];
            $fIdx++;
            $pKey = ":fval_{$fIdx}";

            if ($dtype === 'multi_select') {
                $targetVal = is_array($attrVal) ? trim((string)($attrVal[0] ?? '')) : $valStr;
                if ($targetVal === '' || $targetVal === 'all') continue;
                $pKeyA = ":fval_{$fIdx}_a";
                $pKeyB = ":fval_{$fIdx}_b";
                $where[] = "EXISTS (SELECT 1 FROM product_attribute_values pav_{$fIdx} WHERE pav_{$fIdx}.product_id = p.id AND pav_{$fIdx}.attribute_id = {$aid} AND (JSON_CONTAINS(pav_{$fIdx}.value_json, {$pKeyA}) OR pav_{$fIdx}.value_text LIKE {$pKeyB}))";
                $params[$pKeyA] = json_encode($targetVal, JSON_UNESCAPED_UNICODE);
                $params[$pKeyB] = '%' . $targetVal . '%';
            } elseif ($dtype === 'select' || $dtype === 'color') {
                $pKeyA = ":fval_{$fIdx}_a";
                $pKeyB = ":fval_{$fIdx}_b";
                $pKeyC = ":fval_{$fIdx}_c";
                $where[] = "EXISTS (SELECT 1 FROM product_attribute_values pav_{$fIdx} WHERE pav_{$fIdx}.product_id = p.id AND pav_{$fIdx}.attribute_id = {$aid} AND (JSON_UNQUOTE(JSON_EXTRACT(pav_{$fIdx}.value_json, '$.value')) = {$pKeyA} OR JSON_UNQUOTE(JSON_EXTRACT(pav_{$fIdx}.value_json, '$.color_hex')) = {$pKeyC} OR pav_{$fIdx}.value_text = {$pKeyB}))";
                $params[$pKeyA] = $valStr;
                $params[$pKeyB] = $valStr;
                $params[$pKeyC] = strtoupper($valStr);
            } elseif ($dtype === 'number' || $dtype === 'decimal' || $dtype === 'boolean') {
                if (!is_numeric($valStr)) continue;
                $where[] = "EXISTS (SELECT 1 FROM product_attribute_values pav_{$fIdx} WHERE pav_{$fIdx}.product_id = p.id AND pav_{$fIdx}.attribute_id = {$aid} AND pav_{$fIdx}.value_number = {$pKey})";
                $params[$pKey] = (float)$valStr;
            } else {
                $where[] = "EXISTS (SELECT 1 FROM product_attribute_values pav_{$fIdx} WHERE pav_{$fIdx}.product_id = p.id AND pav_{$fIdx}.attribute_id = {$aid} AND pav_{$fIdx}.value_text LIKE {$pKey})";
                $params[$pKey] = '%' . $valStr . '%';
            }
        }
    }

    $orderBy = 'p.is_featured DESC, reviewsCount DESC, p.id ASC';
    if ($sort === 'newest') $orderBy = 'p.id DESC';
    elseif ($sort === 'price-asc') $orderBy = 'p.price ASC';
    elseif ($sort === 'price-desc') $orderBy = 'p.price DESC';
    elseif ($sort === 'rating') $orderBy = 'rating DESC, reviewsCount DESC, p.id ASC';

    $whereSql = implode(' AND ', $where);

    $cntStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM products p
        INNER JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_types pt ON pt.id = p.product_type_id
        WHERE {$whereSql}
    ");
    $cntStmt->execute($params);
    $total = (int)$cntStmt->fetchColumn();

    $sql = "SELECT p.id, p.category_id, p.product_type_id, p.sku, p.name, p.slug, p.price, p.sale_price,
                   p.stock_quantity, p.reserved_quantity, p.stock_status, p.unit,
                   p.short_description, p.primary_flower, p.secondary_flower,
                   p.stem_count, p.product_form, p.color, p.color_name, p.size_dimensions,
                   p.wrapping_paper, p.care_guide, p.prep_time, p.delivery_conditions, p.replacement_policy,
                   p.gallery, p.meaning, p.tags,
                   p.thumbnail AS image, p.thumbnail, p.thumbnail_small, p.has_variants,
                   COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved'), 0) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS reviewsCount,
                   c.name AS categoryName, c.slug AS categorySlug
            FROM products p
            INNER JOIN categories c ON p.category_id = c.id
            LEFT JOIN product_types pt ON pt.id = p.product_type_id
            WHERE {$whereSql}
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as &$p) {
        formatClientProductRow($p);
    }
    unset($p);

    ProductService::hydrateProducts($pdo, $products, false);

    json_response([
        'success'    => true,
        'count'      => count($products),
        'total'      => $total,
        'pagination' => [
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
        ],
        'data'       => $products
    ]);
} catch (Throwable $e) {
    error_log('[Products API Error] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Lỗi truy vấn danh sách sản phẩm: ' . $e->getMessage()], 500);
}

function formatClientProductRow(array &$p): void
{
    $p['id'] = (int)$p['id'];
    $p['category_id'] = (int)$p['category_id'];
    $p['product_type_id'] = $p['product_type_id'] !== null ? (int)$p['product_type_id'] : null;
    $rawPrice = (float)$p['price'];
    $rawSale = ($p['sale_price'] !== null && (float)$p['sale_price'] > 0) ? (float)$p['sale_price'] : null;
    if ($rawSale !== null && $rawSale < $rawPrice) {
        $p['price'] = $rawSale;
        $p['originalPrice'] = $rawPrice;
    } elseif ($rawSale !== null && $rawSale > $rawPrice) {
        $p['price'] = $rawPrice;
        $p['originalPrice'] = $rawSale;
    } else {
        $p['price'] = $rawPrice;
        $p['originalPrice'] = $rawPrice;
    }
    $p['stock_quantity'] = (int)$p['stock_quantity'];
    $p['reserved_quantity'] = (int)($p['reserved_quantity'] ?? 0);
    $p['available_stock'] = max(0, $p['stock_quantity'] - $p['reserved_quantity']);
    $p['sale_price'] = $rawSale;
    $p['stem_count'] = (isset($p['stem_count']) && trim((string)$p['stem_count']) !== '') ? (string)$p['stem_count'] : null;
    $p['rating'] = (float)$p['rating'];
    $p['reviewsCount'] = (int)$p['reviewsCount'];
    $p['has_variants'] = (int)($p['has_variants'] ?? 0);
    $p['tags'] = !empty($p['tags']) ? array_values(array_filter(array_map('trim', explode(',', (string)$p['tags'])))) : [];
    $p['gallery'] = !empty($p['gallery']) ? (json_decode((string)$p['gallery'], true) ?: []) : [];
    $p['flowerTypes'] = $p['primary_flower'];
    $p['size'] = $p['size_dimensions'];
    $p['colorName'] = $p['color_name'];
}
