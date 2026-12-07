<?php
declare(strict_types=1);

/**
 * API QUẢN TRỊ THUỘC TÍNH ĐỘNG
 * GET    /api/admin/attributes.php       - Danh sách thuộc tính, lựa chọn, loại SP đã gán & số lần sử dụng
 * POST   /api/admin/attributes.php       - Tạo thuộc tính mới + lựa chọn + gán vào loại SP (tùy chọn)
 * PUT    /api/admin/attributes.php?id=X  - Cập nhật thuộc tính (có bảo vệ đổi kiểu dữ liệu) & lựa chọn
 * PATCH  /api/admin/attributes.php?id=X  - Bật/tắt is_active / is_filterable
 * DELETE /api/admin/attributes.php?id=X  - Xóa an toàn (chặn nếu đang có sản phẩm sử dụng)
 */
require_once __DIR__ . '/../../core/bootstrap.php';

require_admin_auth();

const ALLOWED_DATA_TYPES = ['text', 'number', 'decimal', 'boolean', 'select', 'multi_select', 'color', 'date', 'textarea', 'dimension', 'image'];
const ALLOWED_ATTRIBUTE_GROUPS = ['general', 'floral', 'appearance', 'packaging', 'specification', 'policy', 'variant'];

try {
    $pdo = getDBConnection();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $adminId = (int)($_SESSION['user_id'] ?? 0);

    if ($method === 'GET') {
        $detailId = (int)($_GET['id'] ?? 0);
        $search = trim((string)($_GET['search'] ?? ''));
        $group = trim((string)($_GET['attribute_group'] ?? $_GET['group'] ?? ''));
        $dataType = trim((string)($_GET['data_type'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $where = [];
        $params = [];
        if ($detailId > 0) {
            $where[] = 'a.id = :id';
            $params[':id'] = $detailId;
        }
        if ($search !== '') {
            $where[] = '(a.name LIKE :s1 OR a.code LIKE :s2 OR a.description LIKE :s3)';
            $params[':s1'] = "%{$search}%";
            $params[':s2'] = "%{$search}%";
            $params[':s3'] = "%{$search}%";
        }
        if ($group !== '' && $group !== 'all') {
            $where[] = 'a.attribute_group = :grp';
            $params[':grp'] = $group;
        }
        if ($dataType !== '' && $dataType !== 'all') {
            $where[] = 'a.data_type = :dt';
            $params[':dt'] = $dataType;
        }
        if ($status === 'active') {
            $where[] = 'a.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'a.is_active = 0';
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $st = $pdo->prepare("
            SELECT a.*,
                   (SELECT COUNT(*) FROM product_attribute_values pav WHERE pav.attribute_id = a.id) AS values_count,
                   (SELECT COUNT(*) FROM product_type_attributes pta WHERE pta.attribute_id = a.id) AS types_count
            FROM attributes a
            {$whereSql}
            ORDER BY a.sort_order ASC, a.id ASC
        ");
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        if ($detailId > 0 && empty($rows)) {
            json_response(['success' => false, 'message' => 'Thuộc tính không tồn tại.'], 404);
        }

        $opts = $pdo->query("SELECT * FROM attribute_options ORDER BY attribute_id ASC, sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
        $optsByAttr = [];
        foreach ($opts as $o) {
            $o['id'] = (int)$o['id'];
            $o['attribute_id'] = (int)$o['attribute_id'];
            $o['sort_order'] = (int)$o['sort_order'];
            $o['is_active'] = (int)$o['is_active'];
            $o['color_hex'] = !empty($o['color_hex']) ? (string)$o['color_hex'] : null;
            $optsByAttr[$o['attribute_id']][] = $o;
        }

        $typeLinks = $pdo->query("
            SELECT pta.attribute_id, pt.id AS product_type_id, pt.name AS type_name, pt.code AS type_code,
                   pta.is_required, pta.is_filterable, pta.is_variant, pta.is_visible, pta.sort_order, pta.default_value
            FROM product_type_attributes pta
            INNER JOIN product_types pt ON pt.id = pta.product_type_id
            ORDER BY pt.sort_order ASC, pta.sort_order ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $typesByAttr = [];
        foreach ($typeLinks as $tl) {
            $tl['attribute_id'] = (int)$tl['attribute_id'];
            $tl['product_type_id'] = (int)$tl['product_type_id'];
            $tl['is_required'] = (int)$tl['is_required'];
            $tl['is_filterable'] = (int)$tl['is_filterable'];
            $tl['is_variant'] = (int)($tl['is_variant'] ?? 0);
            $tl['is_visible'] = (int)$tl['is_visible'];
            $tl['sort_order'] = (int)$tl['sort_order'];
            $typesByAttr[$tl['attribute_id']][] = $tl;
        }

        foreach ($rows as &$r) {
            $aid = (int)$r['id'];
            $r['id'] = $aid;
            $r['attribute_group'] = (string)($r['attribute_group'] ?? 'general');
            $r['sort_order'] = (int)($r['sort_order'] ?? 0);
            $r['is_filterable'] = (int)$r['is_filterable'];
            $r['is_active'] = (int)$r['is_active'];
            $r['values_count'] = (int)$r['values_count'];
            $r['types_count'] = (int)$r['types_count'];
            $r['options'] = $optsByAttr[$aid] ?? [];
            $r['assigned_types'] = $typesByAttr[$aid] ?? [];
        }
        unset($r);

        if ($detailId > 0) {
            $item = $rows[0];
            $usageStmt = $pdo->prepare("
                SELECT p.id, p.name, p.sku, pt.name AS product_type_name, pav.value_text
                FROM product_attribute_values pav
                INNER JOIN products p ON p.id = pav.product_id
                LEFT JOIN product_types pt ON pt.id = p.product_type_id
                WHERE pav.attribute_id = :aid
                ORDER BY p.id DESC
                LIMIT 10
            ");
            $usageStmt->execute([':aid' => $detailId]);
            $item['sample_products'] = $usageStmt->fetchAll(PDO::FETCH_ASSOC);
            json_response(['success' => true, 'data' => $item]);
        }

        json_response(['success' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $in = get_json_input();
        $name = sanitize_string($in['name'] ?? '', 150);
        if ($name === '') {
            json_response(['success' => false, 'message' => 'Tên thuộc tính là bắt buộc.'], 400);
        }

        $rawCode = trim((string)($in['code'] ?? '')) ?: str_replace('-', '_', ProductService::slugify($name));
        $code = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $rawCode));
        $code = trim(preg_replace('/_+/', '_', $code), '_');
        if ($code === '') {
            $code = 'attr_' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $dataType = trim((string)($in['data_type'] ?? 'text'));
        if (!in_array($dataType, ALLOWED_DATA_TYPES, true)) {
            json_response(['success' => false, 'message' => 'Kiểu dữ liệu thuộc tính không hợp lệ.'], 400);
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM attributes WHERE code = :c");
        $chk->execute([':c' => $code]);
        if ((int)$chk->fetchColumn() > 0) {
            json_response(['success' => false, 'message' => "Mã thuộc tính \"{$code}\" đã tồn tại."], 409);
        }

        $rawGroup = trim((string)($in['attribute_group'] ?? 'general'));
        $attrGroup = in_array($rawGroup, ALLOWED_ATTRIBUTE_GROUPS, true) ? $rawGroup : 'general';
        $sortOrder = max(0, (int)($in['sort_order'] ?? 0));
        $unit = isset($in['unit']) && trim((string)$in['unit']) !== '' ? sanitize_string($in['unit'], 40) : null;
        $desc = isset($in['description']) && trim((string)$in['description']) !== '' ? trim((string)$in['description']) : null;
        $isFilterable = !empty($in['is_filterable']) ? 1 : 0;
        $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : 1;

        $pdo->beginTransaction();

        $pdo->prepare("
            INSERT INTO attributes (name, code, data_type, attribute_group, unit, description, is_filterable, is_active, sort_order)
            VALUES (:n, :c, :dt, :grp, :u, :d, :filt, :act, :so)
        ")->execute([
            ':n' => $name, ':c' => $code, ':dt' => $dataType, ':grp' => $attrGroup, ':u' => $unit, ':d' => $desc, ':filt' => $isFilterable, ':act' => $isActive, ':so' => $sortOrder
        ]);
        $aid = (int)$pdo->lastInsertId();

        if (!empty($in['options']) && is_array($in['options'])) {
            saveAttributeOptions($pdo, $aid, $in['options']);
        }

        if (!empty($in['assign_type_ids']) && is_array($in['assign_type_ids'])) {
            $pta = $pdo->prepare("
                INSERT INTO product_type_attributes (product_type_id, attribute_id, is_required, is_filterable, is_variant, is_visible, sort_order)
                VALUES (:tid, :aid, :req, :filt, :var, 1, 99)
                ON DUPLICATE KEY UPDATE is_required = VALUES(is_required)
            ");
            foreach (array_unique(array_map('intval', $in['assign_type_ids'])) as $tid) {
                if ($tid > 0) {
                    $pta->execute([
                        ':tid'  => $tid,
                        ':aid'  => $aid,
                        ':req'  => !empty($in['is_required']) ? 1 : 0,
                        ':filt' => $isFilterable,
                        ':var'  => !empty($in['is_variant']) ? 1 : 0,
                    ]);
                }
            }
        } elseif (!empty($in['type_mappings']) && is_array($in['type_mappings'])) {
            $pta = $pdo->prepare("
                INSERT INTO product_type_attributes (product_type_id, attribute_id, is_required, is_filterable, is_variant, is_visible, sort_order, default_value)
                VALUES (:tid, :aid, :req, :filt, :var, :vis, :sort, :def)
                ON DUPLICATE KEY UPDATE is_required = VALUES(is_required), is_filterable = VALUES(is_filterable), is_variant = VALUES(is_variant), is_visible = VALUES(is_visible), default_value = VALUES(default_value)
            ");
            foreach ($in['type_mappings'] as $tm) {
                $tid = (int)($tm['product_type_id'] ?? 0);
                if ($tid > 0) {
                    $pta->execute([
                        ':tid'  => $tid,
                        ':aid'  => $aid,
                        ':req'  => !empty($tm['is_required']) ? 1 : 0,
                        ':filt' => array_key_exists('is_filterable', $tm) ? (!empty($tm['is_filterable']) ? 1 : 0) : $isFilterable,
                        ':var'  => !empty($tm['is_variant']) ? 1 : 0,
                        ':vis'  => array_key_exists('is_visible', $tm) ? (!empty($tm['is_visible']) ? 1 : 0) : 1,
                        ':sort' => (int)($tm['sort_order'] ?? 99),
                        ':def'  => isset($tm['default_value']) && trim((string)$tm['default_value']) !== '' ? sanitize_string($tm['default_value'], 255) : null,
                    ]);
                }
            }
        }

        log_activity($adminId, 'create_attribute', 'attributes', $aid, "Tạo thuộc tính: {$name} ({$code} / {$dataType})");
        $pdo->commit();

        json_response(['success' => true, 'message' => "Tạo thuộc tính \"{$name}\" thành công!", 'data' => ['id' => $aid, 'code' => $code]], 201);
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) json_response(['success' => false, 'message' => 'Thiếu ID thuộc tính.'], 400);
        $in = get_json_input();

        $curStmt = $pdo->prepare("SELECT * FROM attributes WHERE id = :id LIMIT 1");
        $curStmt->execute([':id' => $id]);
        $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cur) json_response(['success' => false, 'message' => 'Thuộc tính không tồn tại.'], 404);

        $name = array_key_exists('name', $in) ? sanitize_string($in['name'], 150) : (string)$cur['name'];
        if ($name === '') json_response(['success' => false, 'message' => 'Tên thuộc tính không được để trống.'], 400);

        $newType = array_key_exists('data_type', $in) ? trim((string)$in['data_type']) : (string)$cur['data_type'];
        if (!in_array($newType, ALLOWED_DATA_TYPES, true)) {
            json_response(['success' => false, 'message' => 'Kiểu dữ liệu không hợp lệ.'], 400);
        }

        // Bảo vệ dữ liệu thuộc tính sản phẩm hiện có khi thay đổi data_type
        if ($newType !== $cur['data_type']) {
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM product_attribute_values WHERE attribute_id = :aid");
            $cntStmt->execute([':aid' => $id]);
            $existingValCount = (int)$cntStmt->fetchColumn();
            if ($existingValCount > 0) {
                $safeTransitions = [
                    'text' => ['textarea', 'text'],
                    'textarea' => ['text', 'textarea'],
                    'number' => ['decimal', 'text', 'number'],
                    'decimal' => ['text', 'decimal'],
                    'select' => ['multi_select', 'text', 'select', 'color'],
                    'color' => ['text', 'select', 'color'],
                ];
                $allowedTargets = $safeTransitions[$cur['data_type']] ?? [$cur['data_type']];
                if (!in_array($newType, $allowedTargets, true)) {
                    json_response([
                        'success' => false,
                        'message' => "Không thể đổi kiểu dữ liệu từ '{$cur['data_type']}' sang '{$newType}' vì đã có {$existingValCount} sản phẩm đang lưu dữ liệu. Vui lòng tạo thuộc tính mới."
                    ], 409);
                }
            }
        }

        $attrGroup = array_key_exists('attribute_group', $in)
            ? (in_array(trim((string)$in['attribute_group']), ALLOWED_ATTRIBUTE_GROUPS, true) ? trim((string)$in['attribute_group']) : 'general')
            : (string)($cur['attribute_group'] ?? 'general');
        $sortOrder = array_key_exists('sort_order', $in) ? max(0, (int)$in['sort_order']) : (int)($cur['sort_order'] ?? 0);
        $unit = array_key_exists('unit', $in) ? (trim((string)$in['unit']) !== '' ? sanitize_string($in['unit'], 40) : null) : $cur['unit'];
        $desc = array_key_exists('description', $in) ? (trim((string)$in['description']) ?: null) : $cur['description'];
        $isFilterable = array_key_exists('is_filterable', $in) ? (!empty($in['is_filterable']) ? 1 : 0) : (int)$cur['is_filterable'];
        $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : (int)$cur['is_active'];

        $pdo->beginTransaction();

        $pdo->prepare("
            UPDATE attributes
            SET name = :n, data_type = :dt, attribute_group = :grp, unit = :u, description = :d, is_filterable = :filt, is_active = :act, sort_order = :so, updated_at = NOW()
            WHERE id = :id
        ")->execute([':n' => $name, ':dt' => $newType, ':grp' => $attrGroup, ':u' => $unit, ':d' => $desc, ':filt' => $isFilterable, ':act' => $isActive, ':so' => $sortOrder, ':id' => $id]);

        if (isset($in['options']) && is_array($in['options'])) {
            saveAttributeOptions($pdo, $id, $in['options']);
        }

        log_activity($adminId, 'update_attribute', 'attributes', $id, "Cập nhật thuộc tính: {$name}");
        $pdo->commit();

        json_response(['success' => true, 'message' => "Cập nhật thuộc tính \"{$name}\" thành công!"]);
    }

    if ($method === 'PATCH') {
        $id = (int)($_GET['id'] ?? 0);
        $in = get_json_input();
        if ($id <= 0) $id = (int)($in['id'] ?? 0);
        if ($id <= 0) json_response(['success' => false, 'message' => 'Thiếu ID thuộc tính.'], 400);

        $curStmt = $pdo->prepare("SELECT * FROM attributes WHERE id = :id LIMIT 1");
        $curStmt->execute([':id' => $id]);
        $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cur) json_response(['success' => false, 'message' => 'Thuộc tính không tồn tại.'], 404);

        $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : (int)$cur['is_active'];
        $isFilterable = array_key_exists('is_filterable', $in) ? (!empty($in['is_filterable']) ? 1 : 0) : (int)$cur['is_filterable'];

        $pdo->prepare("UPDATE attributes SET is_active = :act, is_filterable = :filt, updated_at = NOW() WHERE id = :id")
            ->execute([':act' => $isActive, ':filt' => $isFilterable, ':id' => $id]);

        json_response(['success' => true, 'message' => 'Đã cập nhật trạng thái thuộc tính.']);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        $in = get_json_input();
        if ($id <= 0) $id = (int)($in['id'] ?? 0);
        if ($id <= 0) json_response(['success' => false, 'message' => 'Thiếu ID thuộc tính.'], 400);

        $forceClear = (string)($_GET['force_clear_values'] ?? $in['force_clear_values'] ?? '0') === '1';

        $pdo->beginTransaction();
        $curStmt = $pdo->prepare("SELECT id, name FROM attributes WHERE id = :id LIMIT 1 FOR UPDATE");
        $curStmt->execute([':id' => $id]);
        $cur = $curStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cur) {
            $pdo->rollBack();
            json_response(['success' => false, 'message' => 'Thuộc tính không tồn tại.'], 404);
        }

        $valStmt = $pdo->prepare("SELECT COUNT(*) FROM product_attribute_values WHERE attribute_id = :aid");
        $valStmt->execute([':aid' => $id]);
        $valCnt = (int)$valStmt->fetchColumn();

        if ($valCnt > 0 && !$forceClear) {
            $pdo->rollBack();
            json_response([
                'success'      => false,
                'code'         => 'ATTRIBUTE_IN_USE',
                'values_count' => $valCnt,
                'message'      => "Không thể xóa thuộc tính \"{$cur['name']}\" vì đang có {$valCnt} giá trị trên sản phẩm. Vui lòng tắt trạng thái hoạt động hoặc xác nhận xóa kèm dữ liệu liên quan."
            ], 409);
        }

        if ($valCnt > 0) {
            $pdo->prepare("DELETE FROM product_attribute_values WHERE attribute_id = :aid")->execute([':aid' => $id]);
        }
        $pdo->prepare("DELETE FROM product_type_attributes WHERE attribute_id = :aid")->execute([':aid' => $id]);
        $pdo->prepare("DELETE FROM attributes WHERE id = :id")->execute([':id' => $id]);

        log_activity($adminId, 'delete_attribute', 'attributes', $id, "Xóa thuộc tính: {$cur['name']}");
        $pdo->commit();

        json_response(['success' => true, 'message' => "Đã xóa thuộc tính \"{$cur['name']}\"."]);
    }

    json_response(['success' => false, 'message' => 'Phương thức HTTP không được hỗ trợ.'], 405);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Admin Attributes] ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
}

function saveAttributeOptions(PDO $pdo, int $attrId, array $options): void
{
    $pdo->prepare("DELETE FROM attribute_options WHERE attribute_id = :aid")->execute([':aid' => $attrId]);
    $ins = $pdo->prepare("
        INSERT INTO attribute_options (attribute_id, option_label, option_value, color_hex, sort_order, is_active)
        VALUES (:aid, :lbl, :val, :hex, :so, :act)
    ");
    $seen = [];
    foreach ($options as $idx => $opt) {
        $lbl = is_array($opt) ? sanitize_string($opt['option_label'] ?? $opt['label'] ?? '', 150) : sanitize_string((string)$opt, 150);
        if ($lbl === '') continue;
        $val = is_array($opt) && trim((string)($opt['option_value'] ?? '')) !== ''
            ? sanitize_string($opt['option_value'], 150)
            : ProductService::slugify($lbl);
        if ($val === '') $val = 'opt_' . ($idx + 1);
        $lk = mb_strtolower($val, 'UTF-8');
        if (isset($seen[$lk])) continue;
        $seen[$lk] = true;

        $rawHex = is_array($opt) ? trim((string)($opt['color_hex'] ?? '')) : '';
        $hex = ($rawHex !== '' && preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawHex)) ? strtoupper($rawHex) : null;
        $isOptActive = is_array($opt) && array_key_exists('is_active', $opt) ? (!empty($opt['is_active']) ? 1 : 0) : 1;

        $ins->execute([
            ':aid' => $attrId,
            ':lbl' => $lbl,
            ':val' => $val,
            ':hex' => $hex,
            ':so'  => is_array($opt) && isset($opt['sort_order']) ? (int)$opt['sort_order'] : ($idx + 1),
            ':act' => $isOptActive,
        ]);
    }
}
