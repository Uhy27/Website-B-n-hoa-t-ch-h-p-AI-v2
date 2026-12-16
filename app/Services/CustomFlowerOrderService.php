<?php
declare(strict_types=1);

/**
 * Bloomora - CustomFlowerOrderService
 * Nghiệp vụ Đặt hoa theo yêu cầu (thiết kế riêng), tách biệt hoàn toàn với bảng `orders`.
 */
class CustomFlowerOrderService
{
    public const FLOWER_TYPES = [
        'Hoa hồng',
        'Hoa tulip',
        'Hoa hướng dương',
        'Hoa lan hồ điệp',
        'Hoa cúc mẫu đơn',
        'Hoa baby',
        'Hoa ly',
        'Hoa mix nhiều loại',
        'Khác (ghi rõ mô tả)',
    ];

    public const DESIGN_STYLES = [
        'Bó hoa',
        'Giỏ hoa',
        'Bình hoa',
        'Kệ hoa',
        'Hộp hoa',
        'Thiết kế riêng',
    ];

    public const OCCASIONS = [
        'Sinh nhật',
        'Khai trương',
        'Kỷ niệm',
        'Cầu hôn',
        'Đám cưới',
        'Chúc mừng',
        'Chia buồn',
        'Khác',
    ];

    public const STATUS_LABELS = [
        'pending_confirmation' => 'Chờ xác nhận',
        'received'             => 'Đã tiếp nhận',
        'consulting'           => 'Đang tư vấn',
        'quoted'               => 'Đã báo giá',
        'customer_confirmed'   => 'Khách hàng đã xác nhận',
        'in_progress'          => 'Đang thực hiện',
        'completed'            => 'Đã hoàn thành',
        'cancelled'            => 'Đã hủy',
    ];

    public const VALID_STATUSES = [
        'pending_confirmation',
        'received',
        'consulting',
        'quoted',
        'customer_confirmed',
        'in_progress',
        'completed',
        'cancelled',
    ];

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB
    private const ALLOWED_MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? getDBConnection();
        $this->ensureTable();
    }

    /**
     * Tự động đảm bảo bảng tồn tại khi chạy lần đầu trên môi trường chưa chạy tay migration 19.
     */
    public function ensureTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        $sqlFile = __DIR__ . '/../../database/migrations/19_custom_flower_orders.sql';
        if (is_file($sqlFile)) {
            $sql = (string)file_get_contents($sqlFile);
            if (trim($sql) !== '') {
                $this->pdo->exec($sql);
            }
        }
    }

    public static function getOptions(): array
    {
        return [
            'flower_types'  => self::FLOWER_TYPES,
            'design_styles' => self::DESIGN_STYLES,
            'occasions'     => self::OCCASIONS,
            'statuses'      => self::STATUS_LABELS,
        ];
    }

    /**
     * Xác thực toàn bộ dữ liệu đầu vào (dùng chung cho cả Khách hàng & Admin).
     */
    public function validate(array $input, bool $isAdmin = false): array
    {
        $errors = [];

        $name        = $this->cleanText((string)($input['customer_name'] ?? ''), 120);
        $phoneRaw    = $this->cleanText((string)($input['customer_phone'] ?? ''), 30);
        $email       = $this->cleanText((string)($input['customer_email'] ?? ''), 160);
        $flowerType  = $this->cleanText((string)($input['flower_type'] ?? ''), 120);
        $designStyle = $this->cleanText((string)($input['design_style'] ?? ''), 100);
        $occasion    = $this->cleanText((string)($input['occasion'] ?? ''), 100);
        $budgetRaw   = $input['budget'] ?? 0;
        $qtyRaw      = $input['quantity'] ?? 1;
        $delivDate   = trim((string)($input['delivery_date'] ?? ''));
        $delivTime   = $this->cleanText((string)($input['delivery_time'] ?? ''), 50);
        $address     = $this->cleanText((string)($input['delivery_address'] ?? ''), 255);
        $description = trim(str_replace("\0", '', strip_tags((string)($input['description'] ?? ''))));

        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            $errors['customer_name'] = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
        }

        $compactPhone = preg_replace('/[\s.\-()]/', '', $phoneRaw) ?? '';
        if ($compactPhone === '' || !preg_match('/^(0|\+84|84)[0-9]{8,11}$/', $compactPhone)) {
            $errors['customer_phone'] = 'Số điện thoại không hợp lệ (VD: 0908123456).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['customer_email'] = 'Địa chỉ email không đúng định dạng.';
        }

        if ($flowerType === '') {
            $errors['flower_type'] = 'Vui lòng chọn hoặc nhập loại hoa mong muốn.';
        }

        if ($designStyle === '') {
            $errors['design_style'] = 'Vui lòng chọn kiểu thiết kế.';
        }

        if ($occasion === '') {
            $errors['occasion'] = 'Vui lòng chọn mục đích đặt hoa.';
        }

        $budget = is_numeric($budgetRaw) ? round((float)$budgetRaw, 2) : -1;
        if ($budget < 50000 || $budget > 500000000) {
            $errors['budget'] = 'Ngân sách dự kiến phải từ 50.000đ trở lên.';
        }

        $quantity = is_numeric($qtyRaw) ? (int)$qtyRaw : 0;
        if ($quantity < 1 || $quantity > 100) {
            $errors['quantity'] = 'Số lượng phải từ 1 đến 100.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $delivDate)) {
            $errors['delivery_date'] = 'Vui lòng chọn ngày nhận hoa hợp lệ.';
        } else {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $delivDate);
            if (!$dt || $dt->format('Y-m-d') !== $delivDate) {
                $errors['delivery_date'] = 'Ngày nhận hoa không tồn tại.';
            } elseif (!$isAdmin) {
                $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
                if ($delivDate < $today) {
                    $errors['delivery_date'] = 'Ngày nhận hoa không thể ở trong quá khứ.';
                }
            }
        }

        if ($delivTime === '') {
            $errors['delivery_time'] = 'Vui lòng chọn giờ mong muốn nhận hoa.';
        }

        if ($address === '' || mb_strlen($address, 'UTF-8') < 5) {
            $errors['delivery_address'] = 'Vui lòng nhập địa chỉ giao hàng đầy đủ (tối thiểu 5 ký tự).';
        }

        $descLen = mb_strlen($description, 'UTF-8');
        if ($descLen < 10) {
            $errors['description'] = 'Vui lòng mô tả yêu cầu chi tiết hơn (tối thiểu 10 ký tự).';
        } elseif ($descLen > 3000) {
            $errors['description'] = 'Mô tả chi tiết tối đa 3.000 ký tự.';
        }

        $quotedPrice = null;
        if ($isAdmin && isset($input['quoted_price']) && $input['quoted_price'] !== '' && $input['quoted_price'] !== null) {
            if (!is_numeric($input['quoted_price']) || (float)$input['quoted_price'] < 0) {
                $errors['quoted_price'] = 'Giá báo cho khách hàng không hợp lệ.';
            } else {
                $quotedPrice = round((float)$input['quoted_price'], 2);
            }
        }

        $status = 'pending_confirmation';
        if ($isAdmin && isset($input['status']) && trim((string)$input['status']) !== '') {
            $reqStatus = trim((string)$input['status']);
            if (!in_array($reqStatus, self::VALID_STATUSES, true)) {
                $errors['status'] = 'Trạng thái xử lý không hợp lệ.';
            } else {
                $status = $reqStatus;
            }
        }

        $adminNote = $isAdmin ? trim(str_replace("\0", '', strip_tags((string)($input['admin_note'] ?? '')))) : null;
        if ($adminNote !== null && mb_strlen($adminNote, 'UTF-8') > 2000) {
            $adminNote = mb_substr($adminNote, 0, 2000, 'UTF-8');
        }

        return [
            'ok'     => empty($errors),
            'errors' => $errors,
            'data'   => [
                'customer_name'    => $name,
                'customer_phone'   => $compactPhone,
                'customer_email'   => $email,
                'flower_type'      => $flowerType,
                'design_style'     => $designStyle,
                'occasion'         => $occasion,
                'budget'           => $budget,
                'quantity'         => $quantity,
                'delivery_date'    => $delivDate,
                'delivery_time'    => $delivTime,
                'delivery_address' => $address,
                'description'      => $description,
                'quoted_price'     => $quotedPrice,
                'status'           => $status,
                'admin_note'       => ($adminNote !== null && $adminNote !== '') ? $adminNote : null,
            ],
        ];
    }

    /**
     * Tải lên ảnh mẫu tham khảo an toàn (kiểm tra dung lượng, MIME thực bằng finfo và getimagesize).
     */
    public function uploadReferenceImage(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Tải ảnh mẫu lên thất bại. Vui lòng thử lại.');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException('Ảnh mẫu tham khảo phải có dung lượng nhỏ hơn 5MB.');
        }
        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new InvalidArgumentException('Tệp hình ảnh tải lên không hợp lệ.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIME_EXT[$mime])) {
            throw new InvalidArgumentException('Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WEBP.');
        }
        if (@getimagesize($tmpPath) === false) {
            throw new InvalidArgumentException('Tệp tải lên không phải là hình ảnh hợp lệ.');
        }

        $ext = self::ALLOWED_MIME_EXT[$mime];
        $uploadDir = __DIR__ . '/../../uploads/custom_orders';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Không thể khởi tạo thư mục lưu ảnh mẫu.');
        }

        $filename = 'cfo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('Không thể lưu ảnh mẫu tham khảo lên máy chủ.');
        }

        return 'uploads/custom_orders/' . $filename;
    }

    /**
     * Tạo yêu cầu đặt hoa theo yêu cầu mới (Khách hàng hoặc Admin tạo trực tiếp).
     */
    public function create(array $input, ?int $customerId, ?array $imageFile = null, ?int $adminId = null): array
    {
        $isAdmin = $adminId !== null && $adminId > 0;
        $validated = $this->validate($input, $isAdmin);
        if (!$validated['ok']) {
            return [
                'ok'      => false,
                'http'    => 422,
                'message' => 'Vui lòng kiểm tra lại thông tin đặt hoa.',
                'errors'  => $validated['errors'],
            ];
        }

        $d = $validated['data'];
        if ($isAdmin && $d['status'] === 'quoted' && ($d['quoted_price'] === null || $d['quoted_price'] <= 0)) {
            return [
                'ok'      => false,
                'http'    => 422,
                'message' => 'Vui lòng nhập giá báo hợp lệ khi đặt trạng thái "Đã báo giá".',
                'errors'  => ['quoted_price' => 'Cần nhập giá báo > 0.'],
            ];
        }

        $imagePath = $this->uploadReferenceImage($imageFile);
        $requestCode = $this->generateRequestCode();

        $stmt = $this->pdo->prepare("
            INSERT INTO custom_flower_orders (
                request_code, customer_id, customer_name, customer_phone, customer_email,
                flower_type, design_style, occasion, budget, quantity,
                delivery_date, delivery_time, delivery_address, description, reference_image,
                quoted_price, status, admin_note, created_by, updated_by
            ) VALUES (
                :rc, :cid, :cn, :cp, :ce,
                :ft, :ds, :oc, :bg, :qty,
                :dd, :dt, :da, :desc, :img,
                :qp, :st, :an, :cb, :ub
            )
        ");
        $stmt->execute([
            ':rc'   => $requestCode,
            ':cid'  => ($customerId !== null && $customerId > 0) ? $customerId : null,
            ':cn'   => $d['customer_name'],
            ':cp'   => $d['customer_phone'],
            ':ce'   => $d['customer_email'],
            ':ft'   => $d['flower_type'],
            ':ds'   => $d['design_style'],
            ':oc'   => $d['occasion'],
            ':bg'   => $d['budget'],
            ':qty'  => $d['quantity'],
            ':dd'   => $d['delivery_date'],
            ':dt'   => $d['delivery_time'],
            ':da'   => $d['delivery_address'],
            ':desc' => $d['description'],
            ':img'  => $imagePath,
            ':qp'   => $isAdmin ? $d['quoted_price'] : null,
            ':st'   => $isAdmin ? $d['status'] : 'pending_confirmation',
            ':an'   => $isAdmin ? $d['admin_note'] : null,
            ':cb'   => $isAdmin ? $adminId : $customerId,
            ':ub'   => $isAdmin ? $adminId : null,
        ]);

        $newId = (int)$this->pdo->lastInsertId();
        if ($isAdmin) {
            log_activity($adminId, 'create_custom_flower_order', 'custom_flower_orders', $newId, "Tạo yêu cầu đặt hoa riêng #{$requestCode} ({$d['customer_name']})");
        }

        return [
            'ok'           => true,
            'http'         => 201,
            'message'      => "Đã gửi yêu cầu đặt hoa thành công! Mã yêu cầu của bạn là {$requestCode}.",
            'request_code' => $requestCode,
            'data'         => $this->getById($newId),
        ];
    }

    public function getById(int $id): ?array
    {
        $st = $this->pdo->prepare("
            SELECT cfo.*, u.full_name AS account_name
            FROM custom_flower_orders cfo
            LEFT JOIN users u ON u.id = cfo.customer_id
            WHERE cfo.id = :id
            LIMIT 1
        ");
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->formatRow($row) : null;
    }

    public function listForCustomer(int $customerId): array
    {
        $st = $this->pdo->prepare("
            SELECT * FROM custom_flower_orders
            WHERE customer_id = :cid
            ORDER BY created_at DESC, id DESC
            LIMIT 50
        ");
        $st->execute([':cid' => $customerId]);
        return array_map([$this, 'formatRow'], $st->fetchAll(PDO::FETCH_ASSOC));
    }

    public function lookupByCode(string $requestCode, string $phone): ?array
    {
        $code = strtoupper(trim($requestCode));
        $compactPhone = preg_replace('/[\s.\-()]/', '', trim($phone)) ?? '';
        if ($code === '' || $compactPhone === '') {
            return null;
        }
        $st = $this->pdo->prepare("
            SELECT * FROM custom_flower_orders
            WHERE request_code = :rc AND customer_phone = :ph
            LIMIT 1
        ");
        $st->execute([':rc' => $code, ':ph' => $compactPhone]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->formatRow($row) : null;
    }

    /**
     * Khách hàng xác nhận báo giá từ Admin (chỉ cho phép khi đang ở trạng thái 'quoted').
     * Không tự động tạo đơn hàng chính thức ở bảng `orders`.
     */
    public function customerConfirmQuote(int $id, int $customerId): array
    {
        $st = $this->pdo->prepare("SELECT * FROM custom_flower_orders WHERE id = :id AND customer_id = :cid LIMIT 1");
        $st->execute([':id' => $id, ':cid' => $customerId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'http' => 404, 'message' => 'Không tìm thấy yêu cầu đặt hoa của bạn.'];
        }
        if ($row['status'] !== 'quoted') {
            return ['ok' => false, 'http' => 409, 'message' => 'Chỉ có thể xác nhận khi yêu cầu đang ở trạng thái "Đã báo giá".'];
        }
        if ($row['quoted_price'] === null || (float)$row['quoted_price'] <= 0) {
            return ['ok' => false, 'http' => 409, 'message' => 'Yêu cầu chưa có giá báo hợp lệ từ cửa hàng.'];
        }

        $this->pdo->prepare("UPDATE custom_flower_orders SET status = 'customer_confirmed', updated_by = :uid WHERE id = :id")
            ->execute([':uid' => $customerId, ':id' => $id]);

        return [
            'ok'      => true,
            'http'    => 200,
            'message' => "Bạn đã xác nhận báo giá cho yêu cầu {$row['request_code']}. Bloomora sẽ tiến hành thực hiện mẫu hoa của bạn!",
            'data'    => $this->getById($id),
        ];
    }

    /**
     * Danh sách yêu cầu đặt hoa cho Admin (tìm kiếm, lọc trạng thái/ngày gửi, phân trang, KPI).
     */
    public function listForAdmin(array $filters = []): array
    {
        $q         = trim((string)($filters['q'] ?? ''));
        $status    = trim((string)($filters['status'] ?? ''));
        $dateFrom  = trim((string)($filters['date_from'] ?? ($filters['date'] ?? '')));
        $dateTo    = trim((string)($filters['date_to'] ?? ''));
        $page      = max(1, (int)($filters['page'] ?? 1));
        $limit     = max(5, min(50, (int)($filters['limit'] ?? 15)));
        $offset    = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(cfo.request_code LIKE :q1 OR cfo.customer_name LIKE :q2 OR cfo.customer_phone LIKE :q3 OR cfo.flower_type LIKE :q4)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if ($status !== '' && in_array($status, self::VALID_STATUSES, true)) {
            $where[] = 'cfo.status = :st';
            $params[':st'] = $status;
        }
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'DATE(cfo.created_at) >= :df';
            $params[':df'] = $dateFrom;
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'DATE(cfo.created_at) <= :dt';
            $params[':dt'] = $dateTo;
        } elseif ($dateFrom !== '' && !empty($filters['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['date'])) {
            $where[] = 'DATE(cfo.created_at) = :exact_d';
            $params[':exact_d'] = (string)$filters['date'];
        }

        $whereSql = implode(' AND ', $where);

        $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM custom_flower_orders cfo WHERE {$whereSql}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $sql = "
            SELECT cfo.*, u.full_name AS account_name
            FROM custom_flower_orders cfo
            LEFT JOIN users u ON u.id = cfo.customer_id
            WHERE {$whereSql}
            ORDER BY cfo.created_at DESC, cfo.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $st = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':limit', $limit, PDO::PARAM_INT);
        $st->bindValue(':offset', $offset, PDO::PARAM_INT);
        $st->execute();
        $items = array_map([$this, 'formatRow'], $st->fetchAll(PDO::FETCH_ASSOC));

        $sum = $this->pdo->query("
            SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN status = 'pending_confirmation' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status IN ('received','consulting','quoted') THEN 1 ELSE 0 END) AS quoting_count,
                SUM(CASE WHEN status IN ('customer_confirmed','in_progress') THEN 1 ELSE 0 END) AS working_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count
            FROM custom_flower_orders
        ")->fetch(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'pagination' => [
                'page'        => $page,
                'limit'       => $limit,
                'total'       => $total,
                'total_pages' => max(1, (int)ceil($total / $limit)),
            ],
            'summary' => [
                'total_all'       => (int)($sum['total_all'] ?? 0),
                'pending_count'   => (int)($sum['pending_count'] ?? 0),
                'quoting_count'   => (int)($sum['quoting_count'] ?? 0),
                'working_count'   => (int)($sum['working_count'] ?? 0),
                'completed_count' => (int)($sum['completed_count'] ?? 0),
            ],
        ];
    }

    /**
     * Admin cập nhật thông tin yêu cầu, báo giá, ghi chú nội bộ và trạng thái xử lý.
     */
    public function updateByAdmin(int $id, array $input, int $adminId, ?array $imageFile = null): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['ok' => false, 'http' => 404, 'message' => 'Không tìm thấy yêu cầu đặt hoa.'];
        }

        // Hỗ trợ cập nhật nhanh chỉ trạng thái/báo giá/ghi chú hoặc chỉnh sửa toàn bộ
        $merged = array_merge($existing, $input);
        $validated = $this->validate($merged, true);
        if (!$validated['ok']) {
            return [
                'ok'      => false,
                'http'    => 422,
                'message' => 'Dữ liệu cập nhật chưa hợp lệ.',
                'errors'  => $validated['errors'],
            ];
        }

        $d = $validated['data'];
        $oldStatus = (string)$existing['status'];
        $newStatus = (string)$d['status'];

        // Ràng buộc nghiệp vụ trạng thái: không cho sửa trạng thái đơn đã hoàn thành hoặc đã hủy
        if (in_array($oldStatus, ['completed', 'cancelled'], true) && $newStatus !== $oldStatus) {
            return [
                'ok'      => false,
                'http'    => 409,
                'message' => 'Yêu cầu đã ở trạng thái cuối (Đã hoàn thành / Đã hủy), không thể chuyển sang trạng thái khác.',
            ];
        }

        // Khi chuyển sang Đã báo giá / Khách đã xác nhận / Đang thực hiện / Hoàn thành cần có giá báo hợp lệ
        if (in_array($newStatus, ['quoted', 'customer_confirmed', 'in_progress', 'completed'], true) && ($d['quoted_price'] === null || $d['quoted_price'] <= 0)) {
            return [
                'ok'      => false,
                'http'    => 422,
                'message' => 'Vui lòng nhập Giá báo cho khách hàng (> 0) trước khi chuyển sang trạng thái "' . self::STATUS_LABELS[$newStatus] . '".',
                'errors'  => ['quoted_price' => 'Bắt buộc nhập giá báo cho khách hàng.'],
            ];
        }

        $newImagePath = $this->uploadReferenceImage($imageFile);
        $finalImage = $newImagePath ?? $existing['reference_image'];

        $stmt = $this->pdo->prepare("
            UPDATE custom_flower_orders
            SET customer_name = :cn,
                customer_phone = :cp,
                customer_email = :ce,
                flower_type = :ft,
                design_style = :ds,
                occasion = :oc,
                budget = :bg,
                quantity = :qty,
                delivery_date = :dd,
                delivery_time = :dt,
                delivery_address = :da,
                description = :desc,
                reference_image = :img,
                quoted_price = :qp,
                status = :st,
                admin_note = :an,
                updated_by = :ub
            WHERE id = :id
        ");
        $stmt->execute([
            ':cn'   => $d['customer_name'],
            ':cp'   => $d['customer_phone'],
            ':ce'   => $d['customer_email'],
            ':ft'   => $d['flower_type'],
            ':ds'   => $d['design_style'],
            ':oc'   => $d['occasion'],
            ':bg'   => $d['budget'],
            ':qty'  => $d['quantity'],
            ':dd'   => $d['delivery_date'],
            ':dt'   => $d['delivery_time'],
            ':da'   => $d['delivery_address'],
            ':desc' => $d['description'],
            ':img'  => $finalImage,
            ':qp'   => $d['quoted_price'],
            ':st'   => $newStatus,
            ':an'   => $d['admin_note'],
            ':ub'   => $adminId,
            ':id'   => $id,
        ]);

        if ($newImagePath && !empty($existing['reference_image'])) {
            $this->safeDeleteLocalImage((string)$existing['reference_image']);
        }

        log_activity($adminId, 'update_custom_flower_order', 'custom_flower_orders', $id, "Cập nhật yêu cầu #{$existing['request_code']} ({$oldStatus} -> {$newStatus})");

        return [
            'ok'      => true,
            'http'    => 200,
            'message' => "Đã cập nhật yêu cầu {$existing['request_code']} thành công.",
            'data'    => $this->getById($id),
        ];
    }

    public function deleteByAdmin(int $id, int $adminId): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['ok' => false, 'http' => 404, 'message' => 'Yêu cầu đặt hoa không tồn tại.'];
        }

        $this->pdo->prepare('DELETE FROM custom_flower_orders WHERE id = :id')->execute([':id' => $id]);

        if (!empty($existing['reference_image'])) {
            $this->safeDeleteLocalImage((string)$existing['reference_image']);
        }

        log_activity($adminId, 'delete_custom_flower_order', 'custom_flower_orders', $id, "Xóa yêu cầu đặt hoa riêng #{$existing['request_code']} ({$existing['customer_name']})");

        return [
            'ok'      => true,
            'http'    => 200,
            'message' => "Đã xóa yêu cầu {$existing['request_code']}.",
        ];
    }

    private function generateRequestCode(): string
    {
        $prefix = 'CF' . date('ymd');
        for ($i = 0; $i < 10; $i++) {
            $code = $prefix . '-' . strtoupper(bin2hex(random_bytes(2)));
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM custom_flower_orders WHERE request_code = :rc');
            $chk->execute([':rc' => $code]);
            if ((int)$chk->fetchColumn() === 0) {
                return $code;
            }
        }
        return $prefix . '-' . random_int(1000, 9999);
    }

    private function safeDeleteLocalImage(string $relPath): void
    {
        if (!preg_match('#^uploads/custom_orders/[a-zA-Z0-9_.-]+$#', $relPath)) {
            return;
        }
        $abs = realpath(__DIR__ . '/../../' . $relPath);
        $base = realpath(__DIR__ . '/../../uploads/custom_orders');
        if ($abs && $base && str_starts_with($abs, $base) && is_file($abs)) {
            @unlink($abs);
        }
    }

    private function formatRow(array $row): array
    {
        $st = (string)($row['status'] ?? 'pending_confirmation');
        $row['id'] = (int)$row['id'];
        $row['customer_id'] = $row['customer_id'] !== null ? (int)$row['customer_id'] : null;
        $row['budget'] = (float)$row['budget'];
        $row['quantity'] = (int)$row['quantity'];
        $row['quoted_price'] = $row['quoted_price'] !== null ? (float)$row['quoted_price'] : null;
        $row['status_label'] = self::STATUS_LABELS[$st] ?? $st;
        return $row;
    }

    private function cleanText(string $raw, int $maxLen): string
    {
        $clean = strip_tags($raw);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
        return sanitize_string($clean, $maxLen);
    }
}
