-- Bloomora Full Database Bundle (for phpMyAdmin Import)
SET NAMES utf8mb4;

-- === schema.sql ===
-- ===================================================
-- BLOOMORA DATABASE SCHEMA & INITIAL SEED DATA
-- Charset: utf8mb4_unicode_ci
-- ===================================================


SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_status_history`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. BẢNG PHÂN QUYỀN
CREATE TABLE `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB;

INSERT INTO `roles` (`id`, `name`, `description`) VALUES 
(1, 'admin', 'Quản trị viên toàn quyền hệ thống'),
(2, 'staff', 'Nhân viên cắm hoa & giao nhận'),
(3, 'customer', 'Khách hàng');

-- 2. BẢNG TÀI KHOẢN NGƯỜI DÙNG
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL DEFAULT 3,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `avatar` VARCHAR(255) NULL,
    `status` ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Mật khẩu mặc định: admin123
INSERT INTO `users` (`id`, `role_id`, `email`, `password_hash`, `full_name`, `phone`, `status`) VALUES
(1, 1, 'admin@bloomora.vn', '$2y$10$N5M8..CphqZPinYm6jUbputTUy4IOuzJkdRQZmKaDYhRSTHd7o.Jy', 'Quản Trị Viên Bloomora', '0908123456', 'active'),
(2, 2, 'florist@bloomora.vn', '$2y$10$N5M8..CphqZPinYm6jUbputTUy4IOuzJkdRQZmKaDYhRSTHd7o.Jy', 'Nghệ Nhân Cắm Hoa Mai Anh', '0912345678', 'active'),
(3, 3, 'khachhang@gmail.com', '$2y$10$N5M8..CphqZPinYm6jUbputTUy4IOuzJkdRQZmKaDYhRSTHd7o.Jy', 'Trần Tuấn Kiệt', '0987654321', 'active');

-- 3. BẢNG DANH MỤC HOA
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `icon` VARCHAR(50) DEFAULT 'ph-flower-lotus',
    `badge` VARCHAR(30) NULL,
    `display_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `badge`, `display_order`) VALUES
(1, 'Hoa Khai Trương', 'khai-truong', 'ph-storefront', 'Hot', 1),
(2, 'Hoa Sinh Nhật', 'sinh-nhat', 'ph-cake', NULL, 2),
(3, 'Tình Yêu & Valentine', 'tinh-yeu', 'ph-heart', 'Lãng mạn', 3),
(4, 'Lan Hồ Điệp VIP', 'lan-ho-diep', 'ph-crown', 'Sang trọng', 4),
(5, 'Tốt Nghiệp & Tri Ân', 'tot-nghiep', 'ph-graduation-cap', NULL, 5),
(6, 'Hoa Chia Buồn', 'chia-buon', 'ph-dove', NULL, 6);

-- 4. BẢNG SẢN PHẨM HOA
CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL UNIQUE,
    `price` DECIMAL(12, 2) NOT NULL,
    `sale_price` DECIMAL(12, 2) NULL,
    `stock_quantity` INT NOT NULL DEFAULT 50,
    `primary_flower` VARCHAR(150) NULL,
    `color` VARCHAR(50) NULL,
    `color_name` VARCHAR(100) NULL,
    `size_dimensions` VARCHAR(100) NULL,
    `meaning` TEXT NULL,
    `tags` VARCHAR(255) NULL,
    `thumbnail` VARCHAR(500) NOT NULL,
    `is_featured` TINYINT(1) DEFAULT 1,
    `is_active` TINYINT(1) DEFAULT 1,
    `rating` DECIMAL(3, 2) DEFAULT 5.00,
    `reviews_count` INT DEFAULT 10,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Nạp 18 sản phẩm hoa thuần Việt
INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `price`, `sale_price`, `stock_quantity`, `primary_flower`, `color`, `color_name`, `size_dimensions`, `meaning`, `tags`, `thumbnail`, `rating`, `reviews_count`) VALUES
(1, 1, 'KT01', 'Kệ Khai Trương Đại Cát Đại Lợi', 'ke-khai-truong-dai-cat-dai-loi', 1350000, 1600000, 25, 'Hướng dương Đà Lạt, Hồng cam Spirit, Đồng tiền đỏ, Lan vũ nữ', 'vang', 'Vàng & Đỏ Tài Lộc', 'Cao 175cm x Rộng 90cm', 'Biểu trưng cho khởi đầu rực rỡ, chiêu tài tấn bảo, làm ăn phát đạt thuận buồm xuôi gió.', 'Bán chạy nhất,Giao 60 phút', 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=800&q=80', 5.0, 48),
(2, 1, 'KT02', 'Lẵng Hoa Khai Trương Khởi Sắc Hoàng Kim', 'lang-khai-truong-khoi-sac-hoang-kim', 1850000, 2200000, 18, 'Hồng môn đỏ, Cúc mẫu đơn vàng nhập, Hồng Ohara cam, Cẩm chướng', 'vang', 'Tone Cam Vàng Hiện Đại', 'Cao 185cm x Rộng 95cm', 'Mang sinh khí dồi dào, thăng tiến vươn tầm cao mới, phúc lộc trường tồn.', 'Mẫu VIP,Freeship', 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?auto=format&fit=crop&w=800&q=80', 5.0, 36),
(3, 1, 'KT03', 'Giỏ Hoa Để Bàn Phát Tài Thịnh Vượng', 'gio-hoa-de-ban-phat-tai-thinh-vuong', 680000, 850000, 30, 'Hồng đỏ Sa Pa, Cúc tana, Cát tường song hỷ, Lá ngọc lan', 'do', 'Đỏ Rực Rỡ', 'Cao 55cm x Rộng 45cm', 'Thích hợp đặt quầy thu ngân, bàn lễ tân trong ngày khai trương mang lại may mắn cả năm.', 'Để bàn lễ tân,Giao nhanh', 'https://images.unsplash.com/photo-1582794543139-8ac9cb0f7b11?auto=format&fit=crop&w=800&q=80', 4.9, 62),
(4, 1, 'KT04', 'Kệ Hoa Khai Trương Pastel Phong Cách Hàn Quốc', 'ke-hoa-khai-truong-pastel-han-quoc', 1550000, 1800000, 15, 'Cúc mẫu đơn hồng, Hồng kem dâu, Phi yến trắng, Lá bạc dollar nhập', 'hong', 'Hồng Pastel & Trắng', 'Cao 170cm x Rộng 85cm', 'Phù hợp khai trương spa, thẩm mỹ viện, studio, showroom thời trang cao cấp.', 'Xu hướng 2026,Thanh lịch', 'https://images.unsplash.com/photo-1567696911980-2eed69a46042?auto=format&fit=crop&w=800&q=80', 5.0, 29),

(5, 2, 'SN01', 'Bó Hoa Nắng Ban Mai Rực Rỡ', 'bo-hoa-nang-ban-mai-ruc-ro', 490000, 580000, 40, 'Hướng dương hữu cơ Đà Lạt, Hoa baby trắng, Hoa sao tím', 'vang', 'Vàng Nắng Ấm Áp', 'Cao 60cm x Rộng 45cm', 'Gửi gắm niềm tin, năng lượng tích cực và nụ cười rạng ngời như ánh mặt trời cho tuổi mới.', 'Bán chạy,Giao 60 phút', 'https://images.unsplash.com/photo-1597848212624-a19eb35e2651?auto=format&fit=crop&w=800&q=80', 4.9, 114),
(6, 2, 'SN02', 'Giỏ Hoa Gỗ Vintage Hương Dịu Ngọt', 'gio-hoa-go-vintage-huong-diu-ngot', 750000, 890000, 22, 'Hồng Ohara nhập thơm ngát, Cẩm tú cầu hồng nhạt, Lan tường, Lá bạc', 'hong', 'Hồng Nhẹ Nhàng', 'Cao 50cm x Rộng 45cm', 'Lời tri ân sâu sắc và chúc cho người phụ nữ luôn an yên, dịu dàng và hạnh phúc đong đầy.', 'Tặng Mẹ / Sếp nữ,Giao 60 phút', 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=800&q=80', 5.0, 75),
(7, 2, 'SN03', 'Bó Hoa Cúc Họa Mi Thuần Khiết Hà Nội', 'bo-hoa-cuc-hoa-mi-thuan-khiet', 360000, 420000, 35, 'Cúc họa mi Nhật Tân trắng muốt, Giấy báo nghệ thuật cổ điển, Nơ gai', 'trang', 'Trắng Trong Trẻo', 'Cao 55cm x Rộng 40cm', 'Vẻ đẹp mộc mạc, tinh khôi và tình bạn chân thành không toan tính.', 'Giá tiết kiệm,Thanh thuần', 'https://images.unsplash.com/photo-1606041008023-472dfb5e530f?auto=format&fit=crop&w=800&q=80', 4.8, 88),
(8, 2, 'SN04', 'Lẵng Hoa Trái Cây Kèm Hoa Tươi Cao Cấp', 'lang-hoa-trai-cay-cao-cap', 1250000, 1500000, 12, 'Táo Envy New Zealand, Nho mẫu đơn Hàn Quốc, Hồng đỏ Sa Pa', 'do', 'Sắc Đỏ Phúc Lộc', 'Cao 45cm x Rộng 50cm', 'Món quà trọn vẹn cả sắc lẫn vị, tượng trưng cho sức khỏe dồi dào, vạn sự cát tường.', 'Combo 2 trong 1,Tặng người lớn tuổi', 'https://images.unsplash.com/photo-1615865417491-9941019fbc00?auto=format&fit=crop&w=800&q=80', 5.0, 42),

(9, 3, 'TY01', 'Bó 99 Bông Hồng Đỏ Ecuador Mãi Mãi Một Tình Yêu', 'bo-99-bong-hong-do-ecuador', 2650000, 3200000, 15, '99 bông hồng đỏ nhung Ecuador cành dài 80cm, Đính ngọc trai, Đèn led', 'do', 'Đỏ Nhung Say Đắm', 'Cao 75cm x Rộng 70cm', '99 bông hồng tượng trưng cho tình yêu vĩnh cửu trường tồn, không bao giờ phai nhạt.', 'Cầu hôn / Kỷ niệm,Bán chạy #1', 'https://images.unsplash.com/photo-1518895949257-7621c3c786d7?auto=format&fit=crop&w=800&q=80', 5.0, 153),
(10, 3, 'TY02', 'Bó Hoa Hồng Juliet Nàng Thơ Kiêu Kỳ', 'bo-hoa-hong-juliet-nang-tho', 880000, 1050000, 20, 'Hồng triệu đô Juliet David Austin, Cát tường trắng, Baby Hà Lan', 'vang', 'Cam Đào Pastel', 'Cao 60cm x Rộng 50cm', 'Loài hoa mệnh danh Nàng thơ, thể hiện sự nâng niu, trân trọng và say đắm nàng từ ánh nhìn đầu tiên.', 'Hồng Triệu Đô,Đốn tim nàng', 'https://images.unsplash.com/photo-1562690868-60bbe7293e94?auto=format&fit=crop&w=800&q=80', 5.0, 97),
(11, 3, 'TY03', 'Hộp Hoa Trái Tim Ngọt Ngào Kèm Socola', 'hop-hoa-trai-tim-kem-socola', 790000, 950000, 25, 'Hồng đỏ Pháp, Baby trắng, 12 viên socola Ferrero Rocher mạ vàng', 'do', 'Đỏ Hồng Ngọt Ngào', 'Hộp tim 32cm x 30cm', 'Hương vị ngọt ngào của tình yêu nồng thắm hòa quyện giữa hoa tươi và socola mê đắm.', 'Combo Lãng Mạn,Valentine', 'https://images.unsplash.com/photo-1544717305-2782549b5136?auto=format&fit=crop&w=800&q=80', 4.9, 64),
(12, 3, 'TY04', 'Bó Hoa Baby Cầu Vồng Giấc Mơ Thơ Mộng', 'bo-hoa-baby-cau-vong', 620000, 750000, 30, 'Hoa baby Hà Lan nhuộm màu hữu cơ pastel: hồng, tím, xanh, vàng', 'xanh', '7 Sắc Cầu Vồng', 'Cao 65cm x Rộng 55cm', 'Tượng trưng cho thế giới muôn màu khi có em bên cạnh, hoa có thể để khô ngắm suốt 2-3 năm.', 'Hoa tươi giữ lâu,Trend GenZ', 'https://images.unsplash.com/photo-1525310072745-f49212b5ac6d?auto=format&fit=crop&w=800&q=80', 4.9, 81),

(13, 4, 'LH01', 'Chậu Lan Hồ Điệp 5 Cành Phú Quý Bình An', 'chau-lan-ho-diep-5-canh-phu-quy', 1650000, 1950000, 10, '5 cành đại hồ điệp trắng Đà Lạt tuyển chọn 10-12 bông/cành, sen đá tài lộc', 'trang', 'Trắng Quý Phái', 'Cao 95cm x Rộng 60cm', 'Mang lại vượng khí, tài lộc dồi dào, sự bình an và hòa khí cho tư gia hay văn phòng giám đốc.', 'Chậu sứ Bát Tràng,Tươi trên 6 tuần', 'https://images.unsplash.com/photo-1507290439931-a861b5a38200?auto=format&fit=crop&w=800&q=80', 5.0, 38),
(14, 4, 'LH02', 'Chậu Lan Hồ Điệp Vàng Hoàng Kim 9 Cành', 'chau-lan-ho-diep-vang-hoang-kim-9-canh', 2950000, 3500000, 8, '9 cành lan hồ điệp vàng hoàng hậu cánh dày, cây cọ mini, thảm rêu xanh tự nhiên', 'vang', 'Vàng Hoàng Gia', 'Cao 110cm x Rộng 75cm', 'Số 9 cửu đỉnh tượng trưng cho sự trường cửu, thịnh vượng bền vững và thành công vượt bậc.', 'VIP Doanh Nghiệp,Đại Cát', 'https://images.unsplash.com/photo-1546842931-886c185b4c8c?auto=format&fit=crop&w=800&q=80', 5.0, 27),
(15, 4, 'LH03', 'Chậu Đại Lan Hồ Điệp Tím Huế 12 Cành', 'chau-dai-lan-ho-diep-tim-hue', 3850000, 4500000, 5, '12 cành đại hồ điệp tím vân hoa, tiểu cảnh tùng bồng lai, phụ kiện đá phong thủy', 'tim', 'Tím Thủy Chung', 'Cao 120cm x Rộng 85cm', 'Thể hiện tấm lòng son sắt, lòng biết ơn sâu sắc đối với cha mẹ hoặc đối tác chiến lược.', 'Quà tặng VIP,Đẳng cấp', 'https://images.unsplash.com/photo-1516205651411-aef33a44f7c2?auto=format&fit=crop&w=800&q=80', 5.0, 19),

(16, 5, 'TN01', 'Bó Hoa Hướng Dương Chắp Cánh Ước Mơ', 'bo-hoa-huong-duong-chap-canh-uoc-mo', 420000, 500000, 45, '3 bông hướng dương loại A, thạch thảo trắng, gấu bông tốt nghiệp mini', 'vang', 'Vàng Rực Rỡ', 'Cao 55cm x Rộng 40cm', 'Chúc bạn vững bước tương lai, công danh rộng mở và gặt hái ngàn thành tựu rực rỡ.', 'Tặng gấu cử nhân,Giao cổng trường', 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?auto=format&fit=crop&w=800&q=80', 4.9, 120),
(17, 5, 'TN02', 'Giỏ Hoa Tri Ân Thầy Cô Người Lái Đò Thầm Lặng', 'gio-hoa-tri-an-thay-co', 680000, 800000, 20, 'Hoa ly vàng thơm, Cẩm chướng hồng đại diện tình mẫu tử/sư phụ, Lan tường', 'hong', 'Hồng Cam Ấm Áp', 'Cao 55cm x Rộng 45cm', 'Tri ân công lao dạy dỗ dưỡng dục tựa biển trời của quý thầy cô giáo kính yêu.', 'Tri ân 20/11,Trang trọng', 'https://images.unsplash.com/photo-1487070183336-b863922373d4?auto=format&fit=crop&w=800&q=80', 5.0, 54),

(18, 6, 'CB01', 'Vòng Hoa Viếng Thành Kính Phân Ưu Tone Trắng', 'vong-hoa-vieng-thanh-kinh-phan-uu-trang', 950000, 1150000, 15, 'Lan thái trắng, Hoa ly trắng, Cúc mai trắng, Lá cau kiểng kết vòng tròn sinh tử', 'trang', 'Trắng Trang Nghiêm', 'Cao 175cm x Rộng 85cm', 'Bày tỏ lòng tiếc thương vô hạn, cầu chúc linh hồn người đã khuất an nghỉ nơi vĩnh hằng.', 'Giao viếng hỏa tốc,Trang nghiêm', 'https://images.unsplash.com/photo-1589244159943-460088ed5c92?auto=format&fit=crop&w=800&q=80', 5.0, 68);

-- 5. BẢNG ĐƠN HÀNG
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_code` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` INT NULL,
    `sender_name` VARCHAR(100) NOT NULL,
    `sender_phone` VARCHAR(20) NOT NULL,
    `is_anonymous` TINYINT(1) DEFAULT 0,
    `receiver_name` VARCHAR(100) NOT NULL,
    `receiver_phone` VARCHAR(20) NOT NULL,
    `receiver_address` VARCHAR(255) NOT NULL,
    `city` VARCHAR(50) DEFAULT 'Đắk Lắk',
    `delivery_date` DATE NOT NULL,
    `delivery_time_slot` VARCHAR(50) NOT NULL,
    `card_message` TEXT NULL,
    `ribbon_message` VARCHAR(255) NULL,
    `subtotal` DECIMAL(12, 2) NOT NULL,
    `shipping_fee` DECIMAL(12, 2) DEFAULT 0,
    `discount_amount` DECIMAL(12, 2) DEFAULT 0,
    `total_amount` DECIMAL(12, 2) NOT NULL,
    `payment_method` ENUM('cod', 'vietqr', 'momo', 'bank_transfer') DEFAULT 'vietqr',
    `payment_status` ENUM('unpaid', 'paid', 'refunded') DEFAULT 'paid',
    `order_status` ENUM('received', 'preparing', 'photo_ready', 'delivering', 'completed', 'cancelled') DEFAULT 'delivering',
    `photo_proof` VARCHAR(500) NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. BẢNG CHI TIẾT SẢN PHẨM TRONG ĐƠN (SNAPSHOT)
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `product_name` VARCHAR(200) NOT NULL,
    `product_sku` VARCHAR(50) NOT NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `total_price` DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. BẢNG LỊCH SỬ TIẾN ĐỘ ĐƠN HÀNG
CREATE TABLE `order_status_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `status` VARCHAR(50) NOT NULL,
    `note` VARCHAR(255) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nạp 2 đơn hàng mẫu ban đầu
INSERT INTO `orders` (`id`, `order_code`, `user_id`, `sender_name`, `sender_phone`, `is_anonymous`, `receiver_name`, `receiver_phone`, `receiver_address`, `city`, `delivery_date`, `delivery_time_slot`, `card_message`, `ribbon_message`, `subtotal`, `shipping_fee`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `photo_proof`) VALUES
(1, 'BL89241', 3, 'Nguyễn Văn Hùng', '0912345678', 0, 'Lê Thị Thu Thảo', '0988765432', 'Tòa nhà Landmark 81, P. 22, Q. Bình Thạnh', 'TP. Hồ Chí Minh', CURDATE(), 'Hỏa tốc 60-90 phút', 'Chúc em tuổi mới luôn xinh đẹp rạng ngời!', 'Chúc Mừng Sinh Nhật Thu Thảo', 1350000, 0, 1350000, 'vietqr', 'paid', 'delivering', 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=800&q=80'),
(2, 'BL90152', NULL, 'Công ty BĐS An Khang', '0903112233', 0, 'Ngân Hàng VIB Chi Nhánh Quận 1', '02838221144', 'Số 16 Phan Chu Trinh, P. Bến Thành, Quận 1', 'TP. Hồ Chí Minh', CURDATE(), 'Buổi sáng (08:00 - 11:30)', 'Kính chúc Chi nhánh khai trương Hồng Phát - Tấn Tài Tấn Lộc!', 'Công ty An Khang Kính Chúc Khai Trương Hồng Phát', 1850000, 0, 1850000, 'vietqr', 'paid', 'photo_ready', 'https://images.unsplash.com/photo-1526047932273-341f2a7631f9?auto=format&fit=crop&w=800&q=80');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `product_sku`, `unit_price`, `quantity`, `total_price`) VALUES
(1, 1, 'Kệ Khai Trương Đại Cát Đại Lợi', 'KT01', 1350000, 1, 1350000),
(2, 2, 'Lẵng Hoa Khai Trương Khởi Sắc Hoàng Kim', 'KT02', 1850000, 1, 1850000);

INSERT INTO `order_status_history` (`order_id`, `status`, `note`, `created_by`) VALUES
(1, 'received', 'Hệ thống đã tiếp nhận đơn hoa thành công', 1),
(1, 'preparing', 'Florist Mai Anh đang thực hiện cắm hoa', 2),
(1, 'photo_ready', 'Đã chụp ảnh hoa thật và gửi duyệt qua Zalo khách', 2),
(1, 'delivering', 'Shipper Minh Tuấn đang vận chuyển giao hoa', 2),
(2, 'received', 'Tiếp nhận đơn hàng doanh nghiệp', 1),
(2, 'preparing', 'Florist đang cắm lẵng hoa 2 tầng', 2),
(2, 'photo_ready', 'Đã chụp ảnh lẵng hoa kèm băng rôn vi tính', 2);

-- === 01_core_v2.sql ===
-- ===================================================================
-- BLOOMORA v2 MIGRATION — Promotions, Vouchers, Inventory & Reviews
-- Run AFTER schema.sql on database `bloomora_db`
-- Charset: utf8mb4_unicode_ci   Engine: InnoDB
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------------
-- 1. ALTER TABLE `products` — add cost_price
-- -------------------------------------------------------------------
SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'products'
      AND COLUMN_NAME  = 'cost_price'
);

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `products` ADD COLUMN `cost_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `sale_price`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Back-fill cost_price from price for existing rows
UPDATE `products` SET `cost_price` = `price` * 0.55 WHERE `cost_price` = 0.00;

-- -------------------------------------------------------------------
-- 2. ALTER TABLE `orders` — add voucher_code
-- -------------------------------------------------------------------
SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'orders'
      AND COLUMN_NAME  = 'voucher_code'
);

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `orders` ADD COLUMN `voucher_code` VARCHAR(50) NULL AFTER `ribbon_message`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------
-- 3. CREATE TABLE `campaigns`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `campaigns` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `name`                VARCHAR(200) NOT NULL,
    `slug`                VARCHAR(220) NOT NULL UNIQUE,
    `description`         TEXT NULL,
    `campaign_type`       ENUM('daily','monthly','yearly','holiday','flash_sale','clearance','loyalty') NOT NULL,
    `discount_type`       ENUM('percentage','fixed_amount') NOT NULL,
    `discount_value`      DECIMAL(12,2) NOT NULL,
    `min_order_value`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `max_discount_amount` DECIMAL(12,2) NULL,
    `budget_limit`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `budget_used`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `min_margin`          DECIMAL(5,2)  NOT NULL DEFAULT 20.00,
    `start_at`            DATETIME NOT NULL,
    `end_at`              DATETIME NOT NULL,
    `allow_stacking`      TINYINT(1) NOT NULL DEFAULT 0,
    `status`              ENUM('draft','scheduled','active','paused','expired','budget_exhausted') NOT NULL DEFAULT 'draft',
    `approval_status`     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `created_by`          INT NULL,
    `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 4. CREATE TABLE `vouchers`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vouchers` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id`         INT NULL,
    `code`                VARCHAR(50) NOT NULL UNIQUE,
    `description`         TEXT NULL,
    `discount_type`       ENUM('percentage','fixed_amount') NOT NULL,
    `discount_value`      DECIMAL(12,2) NOT NULL,
    `min_order_value`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `max_discount_amount` DECIMAL(12,2) NULL,
    `usage_limit`         INT NOT NULL DEFAULT 100,
    `used_count`          INT NOT NULL DEFAULT 0,
    `per_user_limit`      INT NOT NULL DEFAULT 1,
    `start_at`            DATETIME NOT NULL,
    `end_at`              DATETIME NOT NULL,
    `is_active`           TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 5. CREATE TABLE `promotion_schedules`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promotion_schedules` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id`     INT NOT NULL,
    `schedule_type`   ENUM('specific_date','date_range','recurring_weekly','recurring_monthly','holiday') NOT NULL,
    `day_of_week`     TINYINT NULL,
    `day_of_month`    VARCHAR(50) NULL,
    `month`           TINYINT NULL,
    `holiday_name`    VARCHAR(100) NULL,
    `start_time`      TIME NOT NULL DEFAULT '00:00:00',
    `end_time`        TIME NOT NULL DEFAULT '23:59:59',
    `is_active`       TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 6. CREATE TABLE `promotion_products`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promotion_products` (
    `id`                    INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id`           INT NOT NULL,
    `product_id`            INT NOT NULL,
    `custom_discount_value` DECIMAL(12,2) NULL,
    `max_quantity`          INT NOT NULL DEFAULT 0,
    `sold_quantity`         INT NOT NULL DEFAULT 0,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 7. CREATE TABLE `voucher_usages`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `voucher_usages` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `voucher_id`      INT NOT NULL,
    `order_id`        INT NOT NULL,
    `user_id`         INT NULL,
    `discount_amount` DECIMAL(12,2) NOT NULL,
    `status`          ENUM('used','refunded') NOT NULL DEFAULT 'used',
    `used_at`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`voucher_id`) REFERENCES `vouchers`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 8. CREATE TABLE `promotion_approvals`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promotion_approvals` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id`  INT NOT NULL,
    `admin_id`     INT NOT NULL,
    `action`       ENUM('submitted','approved','rejected','paused') NOT NULL,
    `note`         TEXT NULL,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`admin_id`)    REFERENCES `users`(`id`)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 9. CREATE TABLE `promotion_budget_logs`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promotion_budget_logs` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id`      INT NOT NULL,
    `order_id`         INT NOT NULL,
    `amount_deducted`  DECIMAL(12,2) NOT NULL,
    `budget_remaining` DECIMAL(12,2) NOT NULL,
    `type`             ENUM('spend','refund') NOT NULL,
    `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`order_id`)    REFERENCES `orders`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 10. CREATE TABLE `inventory_logs`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inventory_logs` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `product_id`         INT NOT NULL,
    `change_quantity`    INT NOT NULL,
    `remaining_quantity` INT NOT NULL,
    `reason`             ENUM('import','sale','cancel_refund','damage','clearance','audit_adjustment') NOT NULL,
    `order_id`           INT NULL,
    `user_id`            INT NULL,
    `note`               VARCHAR(255) NULL,
    `created_at`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 11. CREATE TABLE `reviews`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `product_id`    INT NOT NULL,
    `order_id`      INT NOT NULL,
    `user_id`       INT NULL,
    `customer_name` VARCHAR(100) NOT NULL,
    `rating`        TINYINT NOT NULL DEFAULT 5,
    `comment`       TEXT NULL,
    `is_approved`   TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- SAMPLE DATA — Campaign & Vouchers
-- -------------------------------------------------------------------

-- Campaign: Mừng Khai Trương Bloomora
INSERT INTO `campaigns` (
    `name`, `slug`, `description`, `campaign_type`,
    `discount_type`, `discount_value`, `min_order_value`, `max_discount_amount`,
    `budget_limit`, `budget_used`, `min_margin`,
    `start_at`, `end_at`,
    `allow_stacking`, `status`, `approval_status`, `created_by`
) VALUES (
    'Mừng Khai Trương Bloomora',
    'mung-khai-truong-bloomora',
    'Chương trình ưu đãi đặc biệt chào mừng Bloomora chính thức ra mắt. Áp dụng cho tất cả đơn hàng trong 30 ngày đầu tiên.',
    'holiday',
    'percentage', 10.00, 500000.00, 100000.00,
    5000000.00, 0.00, 20.00,
    NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY),
    0, 'active', 'approved', 1
);

SET @campaign_id = LAST_INSERT_ID();

-- Voucher 1: BLOOMORA10 — 10% giảm, tối đa 100k, đơn tối thiểu 500k
INSERT INTO `vouchers` (
    `campaign_id`, `code`, `description`,
    `discount_type`, `discount_value`, `min_order_value`, `max_discount_amount`,
    `usage_limit`, `used_count`, `per_user_limit`,
    `start_at`, `end_at`, `is_active`
) VALUES (
    @campaign_id,
    'BLOOMORA10',
    'Giảm 10% tối đa 100.000₫ cho đơn từ 500.000₫ — Mừng Khai Trương Bloomora',
    'percentage', 10.00, 500000.00, 100000.00,
    100, 0, 1,
    NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 1
);

-- Voucher 2: GIAM50K — giảm cố định 50k, đơn tối thiểu 600k
INSERT INTO `vouchers` (
    `campaign_id`, `code`, `description`,
    `discount_type`, `discount_value`, `min_order_value`, `max_discount_amount`,
    `usage_limit`, `used_count`, `per_user_limit`,
    `start_at`, `end_at`, `is_active`
) VALUES (
    @campaign_id,
    'GIAM50K',
    'Giảm trực tiếp 50.000₫ cho đơn từ 600.000₫ — Mừng Khai Trương Bloomora',
    'fixed_amount', 50000.00, 600000.00, NULL,
    100, 0, 1,
    NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 1
);

-- Approval record for the campaign
INSERT INTO `promotion_approvals` (`campaign_id`, `admin_id`, `action`, `note`) VALUES
(@campaign_id, 1, 'submitted', 'Đề xuất chương trình khai trương'),
(@campaign_id, 1, 'approved',  'Duyệt chương trình khai trương Bloomora');

SET FOREIGN_KEY_CHECKS = 1;

-- ===================================================================
-- MIGRATION v2 COMPLETE
-- ===================================================================

-- === 02_admin2.sql ===
-- ===================================================================
-- BLOOMORA ADMIN 2.0 MIGRATION
-- Bổ sung các bảng: materials, order_quality_checks, activity_logs,
-- store_settings và hoàn thiện roles, staff cho hệ thống quản trị hoa
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- 1. Mở rộng bảng `roles`
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(4, 'manager', 'Quản lý cửa hàng & điều hành kinh doanh'),
(5, 'shipper', 'Nhân viên giao nhận hỏa tốc'),
(6, 'warehouse', 'Thủ kho hoa tươi & nguyên phụ liệu')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- 2. Bổ sung nhân sự mẫu
-- Password hash cho 'admin123': $2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGPEWi9GQORtNVqeq
INSERT INTO `users` (`id`, `role_id`, `email`, `password_hash`, `full_name`, `phone`, `status`) VALUES
(4, 4, 'manager@bloomora.vn', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGPEWi9GQORtNVqeq', 'Nguyễn Thị Bích Trâm', '0908112233', 'active'),
(5, 5, 'shipper@bloomora.vn', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGPEWi9GQORtNVqeq', 'Lê Hoàng Nam (Shipper Express)', '0912334455', 'active'),
(6, 6, 'kho@bloomora.vn', '$2y$10$vI8aWBnW3fID.ZQ4/zo1G.q1lRps.9cGLcZEiGPEWi9GQORtNVqeq', 'Phạm Minh Đức (Thủ Kho)', '0934556677', 'active')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- 3. Tạo bảng `materials` (Quản lý nguyên vật liệu hoa tươi & phụ liệu)
CREATE TABLE IF NOT EXISTS `materials` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `sku`             VARCHAR(50) NOT NULL UNIQUE,
    `name`            VARCHAR(150) NOT NULL,
    `category`        ENUM('flower_fresh', 'flower_dry', 'wrapping_paper', 'ribbon', 'basket_vase', 'accessories') NOT NULL DEFAULT 'flower_fresh',
    `unit`            VARCHAR(30) NOT NULL,
    `stock_quantity`  INT NOT NULL DEFAULT 0,
    `min_stock_alert` INT NOT NULL DEFAULT 10,
    `cost_per_unit`   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `supplier`        VARCHAR(150) NULL,
    `status`          ENUM('in_stock', 'low_stock', 'out_of_stock') NOT NULL DEFAULT 'in_stock',
    `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu nguyên vật liệu xưởng hoa
INSERT INTO `materials` (`sku`, `name`, `category`, `unit`, `stock_quantity`, `min_stock_alert`, `cost_per_unit`, `supplier`, `status`) VALUES
('MAT-HOA-01', 'Hoa Hồng Đỏ Explorer Ecuador', 'flower_fresh', 'Cành', 180, 50, 18000.00, 'Dalay Farm Đà Lạt', 'in_stock'),
('MAT-HOA-02', 'Hoa Baby Trắng Hà Lan', 'flower_fresh', 'Bó (500g)', 25, 10, 85000.00, 'GreenImports SG', 'in_stock'),
('MAT-HOA-03', 'Hoa Cẩm Tú Cầu Xanh Lam Đà Lạt', 'flower_fresh', 'Cành lớn', 40, 15, 32000.00, 'Dalay Farm Đà Lạt', 'in_stock'),
('MAT-HOA-04', 'Hoa Cát Tường Song Hỷ', 'flower_fresh', 'Cành', 120, 30, 12000.00, 'Vườn Hoa Minh Tâm', 'in_stock'),
('MAT-HOA-05', 'Hoa Hướng Dương Lùn Cắt Cành', 'flower_fresh', 'Cành', 8, 20, 15000.00, 'Dalay Farm Đà Lạt', 'low_stock'),
('MAT-HOA-06', 'Hoa Lan Hồ Điệp Trắng Cành Lớn', 'flower_fresh', 'Cành (8-10 bông)', 3, 5, 180000.00, 'Orchid Farm Bảo Lộc', 'low_stock'),
('MAT-GIAY-01', 'Giấy Gói Lụa Hàn Quốc Màu Pastel Hồng', 'wrapping_paper', 'Xấp (20 tờ)', 45, 10, 65000.00, 'Phụ Kiện Hoa Kim Phụng', 'in_stock'),
('MAT-GIAY-02', 'Giấy Báo Vintage Chống Nước', 'wrapping_paper', 'Xấp (20 tờ)', 30, 10, 55000.00, 'Phụ Kiện Hoa Kim Phụng', 'in_stock'),
('MAT-RUY-01', 'Ruy Băng Voan Viền Ren 2.5cm Hồng', 'ribbon', 'Cuộn (45m)', 12, 5, 42000.00, 'Phụ Kiện Hoa Sài Gòn', 'in_stock'),
('MAT-RUY-02', 'Ruy Băng Lụa Ép Nhũ Vàng Bloomora', 'ribbon', 'Cuộn (50m)', 20, 5, 95000.00, 'In Ấn & Phụ Kiện Đại Nam', 'in_stock'),
('MAT-GIO-01', 'Giỏ Gỗ Vintage Quai Cầm Mộc', 'basket_vase', 'Cái', 35, 10, 48000.00, 'Mây Tre Đan Bình Dương', 'in_stock'),
('MAT-PHU-01', 'Xốp Cắm Hoa Oasis Chuẩn Hút Nước', 'accessories', 'Thùng (20 viên)', 15, 5, 210000.00, 'Oasis Floral VN', 'in_stock'),
('MAT-PHU-02', 'Thiệp Mỹ Thuật Kèm Phong Bì Ép Kim', 'accessories', 'Xấp (50 cái)', 85, 20, 120000.00, 'Bloomora Brand Pack', 'in_stock')
ON DUPLICATE KEY UPDATE `stock_quantity` = VALUES(`stock_quantity`);

-- 4. Bảng `order_quality_checks` (Kiểm định chất lượng thành phẩm trước khi xuất kho)
CREATE TABLE IF NOT EXISTS `order_quality_checks` (
    `id`                    INT AUTO_INCREMENT PRIMARY KEY,
    `order_id`              INT NOT NULL,
    `checked_by`            INT NULL,
    `flower_freshness`      TINYINT(1) NOT NULL DEFAULT 1,
    `color_accuracy`        TINYINT(1) NOT NULL DEFAULT 1,
    `stem_count_matched`    TINYINT(1) NOT NULL DEFAULT 1,
    `wrapping_standard`     TINYINT(1) NOT NULL DEFAULT 1,
    `card_message_verified` TINYINT(1) NOT NULL DEFAULT 1,
    `photo_proof_url`       VARCHAR(500) NULL,
    `notes`                 TEXT NULL,
    `created_at`            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`checked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng `activity_logs` (Audit Log - Nhật ký hệ thống quản trị)
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NULL,
    `action`      VARCHAR(100) NOT NULL,
    `module`      VARCHAR(50) NOT NULL,
    `entity_id`   INT NULL,
    `details`     TEXT NULL,
    `ip_address`  VARCHAR(45) NULL,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nhật ký mẫu ban đầu
INSERT INTO `activity_logs` (`user_id`, `action`, `module`, `entity_id`, `details`, `ip_address`) VALUES
(1, 'system_init', 'settings', NULL, 'Khởi động hệ thống Bloomora Admin 2.0 thành công', '127.0.0.1'),
(1, 'pricing_sync', 'products', NULL, 'Đồng bộ giá bán và cập nhật biên lợi nhuận cho toàn bộ danh mục hoa', '127.0.0.1'),
(2, 'qc_pass', 'quality_check', 1, 'Kiểm duyệt chất lượng bó hoa Hướng Dương Rạng Rỡ đạt 5/5 tiêu chí', '127.0.0.1');

-- 6. Bảng `store_settings` (Cấu hình thông tin cửa hàng & kênh thanh toán)
CREATE TABLE IF NOT EXISTS `store_settings` (
    `key_name`    VARCHAR(100) PRIMARY KEY,
    `key_value`   TEXT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `store_settings` (`key_name`, `key_value`, `description`) VALUES
('store_name', 'Bloomora Florist & Gifts', 'Tên thương hiệu cửa hàng'),
('store_hotline', '1900 6868 - 0988 123 456', 'Hotline chăm sóc khách hàng'),
('store_address', 'TP. Buôn Ma Thuột, Đắk Lắk', 'Địa chỉ cửa hàng chính'),
('store_email', 'contact@bloomora.vn', 'Email hỗ trợ chính thức'),
('store_opening_hours', '07:30 - 21:30 (Thứ 2 - Chủ Nhật)', 'Khung giờ hoạt động tiếp nhận và giao hoa'),
('vietqr_bank_id', 'MB', 'Mã ngân hàng nhận tiền VietQR (MBBank, VCB, ACB, ...)'),
('vietqr_account_no', '0988123456', 'Số tài khoản ngân hàng thụ hưởng'),
('vietqr_account_name', 'CONG TY TNHH BLOOMORA FLORIST', 'Tên chủ tài khoản thụ hưởng'),
('momo_phone', '0988123456', 'Số điện thoại nhận tiền MoMo Business'),
('free_shipping_threshold', '800000', 'Đơn hàng từ mức này trở lên được miễn phí giao hoa hỏa tốc')
ON DUPLICATE KEY UPDATE `key_value` = VALUES(`key_value`);

-- 7. Bổ sung trường gán người phụ trách vào bảng `orders` nếu chưa có
SET @col_florist := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'assigned_florist_id'
);
SET @sql_f = IF(@col_florist = 0,
    'ALTER TABLE `orders` ADD COLUMN `assigned_florist_id` INT NULL AFTER `photo_proof`',
    'SELECT 1'
);
PREPARE stmt_f FROM @sql_f;
EXECUTE stmt_f;
DEALLOCATE PREPARE stmt_f;

SET @col_shipper := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'assigned_shipper_id'
);
SET @sql_s = IF(@col_shipper = 0,
    'ALTER TABLE `orders` ADD COLUMN `assigned_shipper_id` INT NULL AFTER `assigned_florist_id`',
    'SELECT 1'
);
PREPARE stmt_s FROM @sql_s;
EXECUTE stmt_s;
DEALLOCATE PREPARE stmt_s;

SET FOREIGN_KEY_CHECKS = 1;

-- === 03_products_v3.sql ===
-- ===================================================================
-- BLOOMORA PRODUCT MANAGEMENT SYSTEM UPGRADE - SCHEMA MIGRATION v3
-- Chuẩn hóa thuộc tính hoa tươi & danh mục sản phẩm
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- 1. Bổ sung trường cho bảng `categories` nếu chưa có
SET @col_cat_desc := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'description'
);
SET @sql_cat_desc = IF(@col_cat_desc = 0,
    'ALTER TABLE `categories` ADD COLUMN `description` TEXT NULL AFTER `name`',
    'SELECT 1'
);
PREPARE stmt_cat_desc FROM @sql_cat_desc;
EXECUTE stmt_cat_desc;
DEALLOCATE PREPARE stmt_cat_desc;

SET @col_cat_img := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'image'
);
SET @sql_cat_img = IF(@col_cat_img = 0,
    'ALTER TABLE `categories` ADD COLUMN `image` VARCHAR(500) NULL AFTER `icon`',
    'SELECT 1'
);
PREPARE stmt_cat_img FROM @sql_cat_img;
EXECUTE stmt_cat_img;
DEALLOCATE PREPARE stmt_cat_img;

-- 2. Bổ sung các thuộc tính hoa chuyên biệt cho bảng `products`
SET @col_p_short := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'short_description'
);
SET @sql_p_short = IF(@col_p_short = 0,
    'ALTER TABLE `products` ADD COLUMN `short_description` VARCHAR(500) NULL AFTER `name`',
    'SELECT 1'
);
PREPARE stmt_p_short FROM @sql_p_short;
EXECUTE stmt_p_short;
DEALLOCATE PREPARE stmt_p_short;

SET @col_p_stem := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'stem_count'
);
SET @sql_p_stem = IF(@col_p_stem = 0,
    'ALTER TABLE `products` ADD COLUMN `stem_count` VARCHAR(50) NULL AFTER `primary_flower`',
    'SELECT 1'
);
PREPARE stmt_p_stem FROM @sql_p_stem;
EXECUTE stmt_p_stem;
DEALLOCATE PREPARE stmt_p_stem;

SET @col_p_sec := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'secondary_flower'
);
SET @sql_p_sec = IF(@col_p_sec = 0,
    'ALTER TABLE `products` ADD COLUMN `secondary_flower` VARCHAR(150) NULL AFTER `stem_count`',
    'SELECT 1'
);
PREPARE stmt_p_sec FROM @sql_p_sec;
EXECUTE stmt_p_sec;
DEALLOCATE PREPARE stmt_p_sec;

SET @col_p_wrap := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'wrapping_paper'
);
SET @sql_p_wrap = IF(@col_p_wrap = 0,
    'ALTER TABLE `products` ADD COLUMN `wrapping_paper` VARCHAR(150) NULL AFTER `size_dimensions`',
    'SELECT 1'
);
PREPARE stmt_p_wrap FROM @sql_p_wrap;
EXECUTE stmt_p_wrap;
DEALLOCATE PREPARE stmt_p_wrap;

SET @col_p_care := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'care_guide'
);
SET @sql_p_care = IF(@col_p_care = 0,
    'ALTER TABLE `products` ADD COLUMN `care_guide` TEXT NULL AFTER `meaning`',
    'SELECT 1'
);
PREPARE stmt_p_care FROM @sql_p_care;
EXECUTE stmt_p_care;
DEALLOCATE PREPARE stmt_p_care;

SET @col_p_gal := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'gallery'
);
SET @sql_p_gal = IF(@col_p_gal = 0,
    'ALTER TABLE `products` ADD COLUMN `gallery` TEXT NULL AFTER `thumbnail`',
    'SELECT 1'
);
PREPARE stmt_p_gal FROM @sql_p_gal;
EXECUTE stmt_p_gal;
DEALLOCATE PREPARE stmt_p_gal;

SET FOREIGN_KEY_CHECKS = 1;

-- === 04_product_system_v4.sql ===
-- ============================================================================
-- NÂNG CẤP HỆ THỐNG SẢN PHẨM BLOOMORA — MIGRATION v4
-- Hệ thống Loại sản phẩm động, Thuộc tính, Biến thể, Hình ảnh, Combo & Snapshot Đơn hàng
-- CSDL mục tiêu: bloomora_db | Bảng mã: utf8mb4_unicode_ci | Engine: InnoDB
-- An toàn & Idempotent: Giữ nguyên toàn bộ 80 sản phẩm, ID, đơn hàng & dữ liệu cũ
-- ============================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. BẢNG `product_types` (Loại sản phẩm)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_types` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(120) NOT NULL,
    `code`        VARCHAR(60)  NOT NULL,
    `slug`        VARCHAR(120) NOT NULL,
    `description` TEXT         NULL,
    `icon`        VARCHAR(60)  NOT NULL DEFAULT 'ph-flower-lotus',
    `status`      ENUM('active','hidden') NOT NULL DEFAULT 'active',
    `sort_order`  INT          NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_product_types_code` (`code`),
    UNIQUE KEY `uk_product_types_slug` (`slug`),
    INDEX `idx_product_types_status_sort` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. BẢNG `attributes` (Thuộc tính động)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attributes` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `name`          VARCHAR(150) NOT NULL,
    `code`          VARCHAR(80)  NOT NULL,
    `data_type`     ENUM('text','number','decimal','boolean','select','multi_select','date','textarea','dimension','image') NOT NULL DEFAULT 'text',
    `unit`          VARCHAR(40)  NULL,
    `description`   TEXT         NULL,
    `is_filterable` TINYINT(1)   NOT NULL DEFAULT 0,
    `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_attributes_code` (`code`),
    INDEX `idx_attributes_active_filter` (`is_active`, `is_filterable`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. BẢNG `attribute_options` (Lựa chọn của thuộc tính)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attribute_options` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `attribute_id` INT          NOT NULL,
    `option_label` VARCHAR(150) NOT NULL,
    `option_value` VARCHAR(150) NOT NULL,
    `sort_order`   INT          NOT NULL DEFAULT 0,
    `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY `uk_attr_option_val` (`attribute_id`, `option_value`),
    INDEX `idx_attr_options_sort` (`attribute_id`, `is_active`, `sort_order`),
    CONSTRAINT `fk_attr_options_attr` FOREIGN KEY (`attribute_id`) REFERENCES `attributes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. BẢNG `product_type_attributes` (Gán thuộc tính cho loại SP)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_type_attributes` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `product_type_id` INT          NOT NULL,
    `attribute_id`    INT          NOT NULL,
    `is_required`     TINYINT(1)   NOT NULL DEFAULT 0,
    `is_filterable`   TINYINT(1)   NOT NULL DEFAULT 0,
    `is_visible`      TINYINT(1)   NOT NULL DEFAULT 1,
    `sort_order`      INT          NOT NULL DEFAULT 0,
    `default_value`   VARCHAR(255) NULL,
    UNIQUE KEY `uk_ptype_attr` (`product_type_id`, `attribute_id`),
    INDEX `idx_pta_type_sort` (`product_type_id`, `sort_order`),
    CONSTRAINT `fk_pta_type` FOREIGN KEY (`product_type_id`) REFERENCES `product_types`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pta_attr` FOREIGN KEY (`attribute_id`) REFERENCES `attributes`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. BẢNG `product_attribute_values` (Giá trị thuộc tính của SP)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_attribute_values` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `product_id`   INT            NOT NULL,
    `attribute_id` INT            NOT NULL,
    `value_text`   TEXT           NULL,
    `value_number` DECIMAL(14,4)  NULL,
    `value_json`   TEXT           NULL,
    `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_prod_attr` (`product_id`, `attribute_id`),
    INDEX `idx_pav_attr_num` (`attribute_id`, `value_number`),
    INDEX `idx_pav_prod` (`product_id`),
    CONSTRAINT `fk_pav_prod` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pav_attr` FOREIGN KEY (`attribute_id`) REFERENCES `attributes`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. BẢNG `product_variants` (Biến thể sản phẩm)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_variants` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `product_id`        INT            NOT NULL,
    `sku`               VARCHAR(60)    NOT NULL,
    `variant_name`      VARCHAR(150)   NOT NULL,
    `attributes_json`   TEXT           NULL,
    `price`             DECIMAL(12,2)  NOT NULL,
    `original_price`    DECIMAL(12,2)  NULL,
    `cost_price`        DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    `stock_quantity`    INT            NOT NULL DEFAULT 0,
    `reserved_quantity` INT            NOT NULL DEFAULT 0,
    `status`            ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `sort_order`        INT            NOT NULL DEFAULT 0,
    `created_at`        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_product_variants_sku` (`sku`),
    INDEX `idx_pv_product_status` (`product_id`, `status`, `sort_order`),
    CONSTRAINT `fk_pv_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. BẢNG `product_images` (Thư viện ảnh sản phẩm)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_images` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT          NOT NULL,
    `variant_id` INT          NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `alt_text`   VARCHAR(255) NULL,
    `is_primary` TINYINT(1)   NOT NULL DEFAULT 0,
    `sort_order` INT          NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pi_prod_sort` (`product_id`, `is_primary`, `sort_order`),
    CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pi_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. BẢNG `product_combo_items` (Thành phần Combo)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_combo_items` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `combo_product_id`     INT           NOT NULL,
    `component_product_id` INT           NULL,
    `component_variant_id` INT           NULL,
    `component_name`       VARCHAR(200)  NULL,
    `quantity`             DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    `unit`                 VARCHAR(50)   NULL,
    `notes`                VARCHAR(255)  NULL,
    `sort_order`           INT           NOT NULL DEFAULT 0,
    `created_at`           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pci_combo` (`combo_product_id`, `sort_order`),
    INDEX `idx_pci_comp` (`component_product_id`),
    CONSTRAINT `fk_pci_combo`     FOREIGN KEY (`combo_product_id`)     REFERENCES `products`(`id`)         ON DELETE CASCADE,
    CONSTRAINT `fk_pci_component` FOREIGN KEY (`component_product_id`) REFERENCES `products`(`id`)         ON DELETE RESTRICT,
    CONSTRAINT `fk_pci_variant`   FOREIGN KEY (`component_variant_id`) REFERENCES `product_variants`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. MỞ RỘNG BẢNG `products` AN TOÀN (Thêm product_type_id & các cột vận hành)
-- ----------------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='product_type_id');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `product_type_id` INT NULL AFTER `category_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='reserved_quantity');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `reserved_quantity` INT NOT NULL DEFAULT 0 AFTER `stock_quantity`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='has_variants');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `has_variants` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='unit');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `unit` VARCHAR(50) NULL AFTER `reserved_quantity`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='prep_time');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `prep_time` VARCHAR(100) NULL AFTER `care_guide`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='delivery_conditions');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `delivery_conditions` VARCHAR(255) NULL AFTER `prep_time`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='replacement_policy');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `replacement_policy` VARCHAR(255) NULL AFTER `delivery_conditions`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='internal_note');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `internal_note` TEXT NULL AFTER `replacement_policy`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='updated_at');
SET @sql := IF(@col=0, 'ALTER TABLE `products` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND INDEX_NAME='idx_products_type');
SET @sql := IF(@idx=0, 'ALTER TABLE `products` ADD INDEX `idx_products_type` (`product_type_id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @fk := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='products' AND CONSTRAINT_NAME='fk_products_type');
SET @sql := IF(@fk=0, 'ALTER TABLE `products` ADD CONSTRAINT `fk_products_type` FOREIGN KEY (`product_type_id`) REFERENCES `product_types`(`id`) ON DELETE RESTRICT', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ----------------------------------------------------------------------------
-- 10. MỞ RỘNG BẢNG `order_items` AN TOÀN (Thêm snapshot biến thể & customization_json)
-- ----------------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='variant_id');
SET @sql := IF(@col=0, 'ALTER TABLE `order_items` ADD COLUMN `variant_id` INT NULL AFTER `product_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='variant_name');
SET @sql := IF(@col=0, 'ALTER TABLE `order_items` ADD COLUMN `variant_name` VARCHAR(150) NULL AFTER `product_name`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='variant_sku');
SET @sql := IF(@col=0, 'ALTER TABLE `order_items` ADD COLUMN `variant_sku` VARCHAR(60) NULL AFTER `product_sku`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='customization_json');
SET @sql := IF(@col=0, 'ALTER TABLE `order_items` ADD COLUMN `customization_json` TEXT NULL AFTER `total_price`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @fk := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='order_items' AND CONSTRAINT_NAME='fk_order_items_variant');
SET @sql := IF(@fk=0, 'ALTER TABLE `order_items` ADD CONSTRAINT `fk_order_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Bổ sung variant_id vào inventory_logs để theo dõi lịch sử kho theo từng biến thể
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='inventory_logs' AND COLUMN_NAME='variant_id');
SET @sql := IF(@col=0, 'ALTER TABLE `inventory_logs` ADD COLUMN `variant_id` INT NULL AFTER `product_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET FOREIGN_KEY_CHECKS = 1;

-- === 05_categories_upgrade.sql ===
-- ===================================================================
-- BLOOMORA CATEGORY MANAGEMENT UPGRADE MIGRATION
-- Target DB: bloomora_db | Charset: utf8mb4_unicode_ci
-- Preserves all existing categories & product relationships
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- Ensure table uses utf8mb4_unicode_ci
ALTER TABLE `categories` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. Add `code` column (Mã danh mục)
SET @col := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'code'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE `categories` ADD COLUMN `code` VARCHAR(50) NULL AFTER `name`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Add `parent_id` column (Danh mục cha phân cấp)
SET @col := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'parent_id'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE `categories` ADD COLUMN `parent_id` INT NULL DEFAULT NULL AFTER `slug`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Add `status` ENUM('active','hidden') synced with `is_active`
SET @col := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'status'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE `categories` ADD COLUMN `status` ENUM(\'active\',\'hidden\') NOT NULL DEFAULT \'active\' AFTER `is_active`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Add `created_at` and `updated_at`
SET @col := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'created_at'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE `categories` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'updated_at'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE `categories` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill unique category codes and sync `status` <-> `is_active`
UPDATE `categories`
SET `code` = CONCAT('DM', LPAD(`id`, 3, '0'))
WHERE `code` IS NULL OR TRIM(`code`) = '';

UPDATE `categories`
SET `status` = IF(`is_active` = 1, 'active', 'hidden');

-- Add UNIQUE index on `code` if missing
SET @idx := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND INDEX_NAME = 'uk_categories_code'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE `categories` ADD UNIQUE KEY `uk_categories_code` (`code`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Add foreign key for parent_id -> categories(id) ON DELETE SET NULL if missing
SET @fk := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND CONSTRAINT_NAME = 'fk_categories_parent'
);
SET @sql := IF(@fk = 0,
    'ALTER TABLE `categories` ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

-- === 06_image_system_v5.sql ===
-- ============================================================================
-- NÂNG CẤP HỆ THỐNG THƯ VIỆN & QUẢN LÝ HÌNH ẢNH BLOOMORA — MIGRATION v5
-- Mở rộng bảng `product_images` và `products` một cách an toàn (Idempotent)
-- Không xóa dữ liệu sản phẩm hay ảnh hiện có.
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS bloomora_add_col_if_missing $$
CREATE PROCEDURE bloomora_add_col_if_missing(
    IN p_table VARCHAR(64),
    IN p_col VARCHAR(64),
    IN p_def TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_col
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

DROP PROCEDURE IF EXISTS bloomora_add_idx_if_missing $$
CREATE PROCEDURE bloomora_add_idx_if_missing(
    IN p_table VARCHAR(64),
    IN p_idx VARCHAR(64),
    IN p_def TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND INDEX_NAME = p_idx
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD INDEX `', p_idx, '` ', p_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

-- 1. Mở rộng `product_images` với metadata nguồn, giấy phép, loại ảnh, kích thước và hash trùng lặp
CALL bloomora_add_col_if_missing('product_images', 'image_type', "ENUM('main','detail') NOT NULL DEFAULT 'detail' AFTER `alt_text`") $$
CALL bloomora_add_col_if_missing('product_images', 'thumbnail_path', "VARCHAR(500) NULL DEFAULT NULL AFTER `image_path`") $$
CALL bloomora_add_col_if_missing('product_images', 'source_url', "VARCHAR(500) NULL DEFAULT NULL AFTER `sort_order`") $$
CALL bloomora_add_col_if_missing('product_images', 'source_platform', "VARCHAR(50) NULL DEFAULT NULL AFTER `source_url`") $$
CALL bloomora_add_col_if_missing('product_images', 'author', "VARCHAR(150) NULL DEFAULT NULL AFTER `source_platform`") $$
CALL bloomora_add_col_if_missing('product_images', 'license_info', "VARCHAR(255) NULL DEFAULT NULL AFTER `author`") $$
CALL bloomora_add_col_if_missing('product_images', 'license_verified', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `license_info`") $$
CALL bloomora_add_col_if_missing('product_images', 'width', "INT UNSIGNED NULL DEFAULT NULL AFTER `license_verified`") $$
CALL bloomora_add_col_if_missing('product_images', 'height', "INT UNSIGNED NULL DEFAULT NULL AFTER `width`") $$
CALL bloomora_add_col_if_missing('product_images', 'file_size', "INT UNSIGNED NULL DEFAULT NULL AFTER `height`") $$
CALL bloomora_add_col_if_missing('product_images', 'mime_type', "VARCHAR(60) NULL DEFAULT NULL AFTER `file_size`") $$
CALL bloomora_add_col_if_missing('product_images', 'file_hash', "CHAR(64) NULL DEFAULT NULL AFTER `mime_type`") $$

CALL bloomora_add_idx_if_missing('product_images', 'idx_pi_file_hash', '(`file_hash`)') $$
CALL bloomora_add_idx_if_missing('product_images', 'idx_pi_type_primary', '(`product_id`, `image_type`, `is_primary`)') $$

-- 2. Mở rộng `products` lưu đường dẫn thumbnail nén nhẹ dùng cho danh sách sản phẩm
CALL bloomora_add_col_if_missing('products', 'thumbnail_small', "VARCHAR(500) NULL DEFAULT NULL AFTER `thumbnail`") $$

DROP PROCEDURE IF EXISTS bloomora_add_col_if_missing $$
DROP PROCEDURE IF EXISTS bloomora_add_idx_if_missing $$

DELIMITER ;

-- === 07_payment_system_v6.sql ===
-- ============================================================================
-- HỆ THỐNG THANH TOÁN TỰ ĐỘNG BLOOMORA — MIGRATION v6 (Idempotent)
-- Bảo toàn 100% đơn hàng, lịch sử và dữ liệu hiện có.
-- Hỗ trợ: payments, payment_transactions, payment_webhooks, refunds,
--         và mở rộng trạng thái đơn hàng/thanh toán trên bảng orders.
-- ============================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS bloomora_pay_add_col $$
CREATE PROCEDURE bloomora_pay_add_col(
    IN p_table VARCHAR(64),
    IN p_col VARCHAR(64),
    IN p_def TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_col
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_col, '` ', p_def);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$

-- 1. Mở rộng bảng `orders` an toàn (tương thích hoàn toàn với 25 đơn hàng cũ)
ALTER TABLE `orders`
    MODIFY COLUMN `payment_method` ENUM('cod','vietqr','vnpay','momo','bank_transfer') NOT NULL DEFAULT 'vietqr',
    MODIFY COLUMN `payment_status` ENUM('unpaid','pending','processing','paid','failed','expired','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'unpaid',
    MODIFY COLUMN `order_status` ENUM('pending_payment','confirmed','received','preparing','photo_ready','delivering','completed','cancelled') NOT NULL DEFAULT 'received' $$

CALL bloomora_pay_add_col('orders', 'payment_confirmed_at', "DATETIME NULL DEFAULT NULL AFTER `payment_status`") $$
CALL bloomora_pay_add_col('orders', 'paid_amount', "DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `payment_confirmed_at`") $$
CALL bloomora_pay_add_col('orders', 'payment_expires_at', "DATETIME NULL DEFAULT NULL AFTER `paid_amount`") $$

DROP PROCEDURE IF EXISTS bloomora_pay_add_col $$

DELIMITER ;

-- 2. Bảng `payments` — lưu thông tin phiên thanh toán gắn với từng đơn hàng
CREATE TABLE IF NOT EXISTS `payments` (
    `id`                      INT(11) NOT NULL AUTO_INCREMENT,
    `order_id`                INT(11) NOT NULL,
    `payment_code`            VARCHAR(40) NOT NULL,
    `payment_method`          ENUM('cod','vietqr','vnpay','momo','bank_transfer') NOT NULL,
    `provider`                VARCHAR(50) NOT NULL,
    `amount`                  DECIMAL(12,2) NOT NULL,
    `refunded_amount`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `currency`                CHAR(3) NOT NULL DEFAULT 'VND',
    `status`                  ENUM('pending','processing','paid','failed','expired','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
    `provider_transaction_id` VARCHAR(120) NULL DEFAULT NULL,
    `transaction_reference`   VARCHAR(80) NOT NULL,
    `payment_url`             TEXT NULL,
    `qr_content`              TEXT NULL,
    `qr_image_url`            VARCHAR(500) NULL DEFAULT NULL,
    `is_sandbox`              TINYINT(1) NOT NULL DEFAULT 1,
    `needs_reconciliation`    TINYINT(1) NOT NULL DEFAULT 0,
    `reconciliation_note`     VARCHAR(255) NULL DEFAULT NULL,
    `meta_json`               LONGTEXT NULL,
    `paid_at`                 DATETIME NULL DEFAULT NULL,
    `expired_at`              DATETIME NULL DEFAULT NULL,
    `created_at`              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_payments_code` (`payment_code`),
    UNIQUE KEY `uk_payments_tx_ref` (`transaction_reference`),
    UNIQUE KEY `uk_payments_provider_tx` (`provider`, `provider_transaction_id`),
    KEY `idx_payments_order` (`order_id`),
    KEY `idx_payments_status` (`status`, `created_at`),
    CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng `payment_transactions` — nhật ký từng lần khởi tạo/gửi/nhận kết quả thanh toán
CREATE TABLE IF NOT EXISTS `payment_transactions` (
    `id`                      INT(11) NOT NULL AUTO_INCREMENT,
    `payment_id`              INT(11) NOT NULL,
    `transaction_reference`   VARCHAR(80) NOT NULL,
    `provider_transaction_id` VARCHAR(120) NULL DEFAULT NULL,
    `amount`                  DECIMAL(12,2) NOT NULL,
    `transaction_type`        ENUM('create','return','webhook','query','retry','manual_verify','refund','reconcile') NOT NULL DEFAULT 'create',
    `status`                  VARCHAR(40) NOT NULL,
    `response_code`           VARCHAR(50) NULL DEFAULT NULL,
    `response_message`        VARCHAR(255) NULL DEFAULT NULL,
    `request_payload`         LONGTEXT NULL,
    `response_payload`        LONGTEXT NULL,
    `created_at`              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ptx_payment` (`payment_id`, `created_at`),
    KEY `idx_ptx_ref` (`transaction_reference`),
    CONSTRAINT `fk_ptx_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng `payment_webhooks` — lưu toàn bộ Webhook/IPN để đối soát & chống xử lý trùng lặp
CREATE TABLE IF NOT EXISTS `payment_webhooks` (
    `id`                      INT(11) NOT NULL AUTO_INCREMENT,
    `provider`                VARCHAR(50) NOT NULL,
    `event_id`                VARCHAR(120) NULL DEFAULT NULL,
    `transaction_reference`   VARCHAR(80) NULL DEFAULT NULL,
    `provider_transaction_id` VARCHAR(120) NULL DEFAULT NULL,
    `payload`                 LONGTEXT NOT NULL,
    `signature_valid`         TINYINT(1) NOT NULL DEFAULT 0,
    `processing_status`       ENUM('received','processed','duplicate','ignored','failed') NOT NULL DEFAULT 'received',
    `http_status`             INT(11) NOT NULL DEFAULT 200,
    `error_message`           TEXT NULL,
    `source_ip`               VARCHAR(45) NULL DEFAULT NULL,
    `received_at`             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `processed_at`            DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_webhook_provider_event` (`provider`, `event_id`),
    KEY `idx_webhook_tx_ref` (`transaction_reference`),
    KEY `idx_webhook_status` (`provider`, `processing_status`, `received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng `refunds` — quản lý yêu cầu & lịch sử hoàn tiền toàn phần / một phần
CREATE TABLE IF NOT EXISTS `refunds` (
    `id`                 INT(11) NOT NULL AUTO_INCREMENT,
    `payment_id`         INT(11) NOT NULL,
    `order_id`           INT(11) NOT NULL,
    `refund_reference`   VARCHAR(80) NOT NULL,
    `amount`             DECIMAL(12,2) NOT NULL,
    `reason`             VARCHAR(255) NOT NULL,
    `status`             ENUM('pending','processing','completed','failed') NOT NULL DEFAULT 'pending',
    `provider_refund_id` VARCHAR(120) NULL DEFAULT NULL,
    `requested_by`       INT(11) NULL DEFAULT NULL,
    `notes`              TEXT NULL,
    `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `completed_at`       DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_refund_ref` (`refund_reference`),
    KEY `idx_refund_payment` (`payment_id`),
    KEY `idx_refund_order` (`order_id`),
    CONSTRAINT `fk_refund_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_refund_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Đồng bộ lịch sử thanh toán cho các đơn hàng cũ chưa có bản ghi trong `payments`
INSERT INTO `payments` (
    `order_id`, `payment_code`, `payment_method`, `provider`, `amount`, `refunded_amount`,
    `currency`, `status`, `transaction_reference`, `is_sandbox`, `paid_at`, `created_at`
)
SELECT
    o.id,
    CONCAT('PAY', o.order_code),
    o.payment_method,
    CASE
        WHEN o.payment_method = 'cod' THEN 'cod'
        WHEN o.payment_method = 'vnpay' THEN 'vnpay'
        WHEN o.payment_method = 'momo' THEN 'momo'
        ELSE 'bank_transfer'
    END,
    o.total_amount,
    CASE WHEN o.payment_status = 'refunded' THEN o.total_amount ELSE 0.00 END,
    'VND',
    CASE
        WHEN o.payment_status = 'paid' THEN 'paid'
        WHEN o.payment_status = 'refunded' THEN 'refunded'
        WHEN o.order_status = 'cancelled' THEN 'cancelled'
        ELSE 'pending'
    END,
    CONCAT('BM', o.order_code),
    1,
    CASE WHEN o.payment_status IN ('paid','refunded') THEN o.created_at ELSE NULL END,
    o.created_at
FROM `orders` o
LEFT JOIN `payments` p ON p.order_id = o.id
WHERE p.id IS NULL;

UPDATE `orders`
SET `paid_amount` = `total_amount`,
    `payment_confirmed_at` = COALESCE(`payment_confirmed_at`, `created_at`)
WHERE `payment_status` = 'paid' AND `paid_amount` = 0;

-- === 08_social_auth_v7.sql ===
-- Migration v7: Bảng liên kết tài khoản mạng xã hội (Google & Facebook OAuth)
-- An toàn, idempotent, không thay đổi dữ liệu bảng users hiện có.

CREATE TABLE IF NOT EXISTS social_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider ENUM('google', 'facebook') NOT NULL,
    provider_user_id VARCHAR(191) NOT NULL,
    provider_email VARCHAR(150) NULL,
    provider_email_verified TINYINT(1) NOT NULL DEFAULT 0,
    provider_avatar VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_social_accounts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_social_provider_user (provider, provider_user_id),
    KEY idx_social_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- === 09_attributes_upgrade_v8.sql ===
-- ============================================================================
-- BLOOMORA - DYNAMIC PRODUCT ATTRIBUTES UPGRADE (MIGRATION v8)
-- Nâng cấp trên hệ thống bảng hiện có: attributes, attribute_options,
-- product_type_attributes, product_attribute_values, product_variants.
-- An toàn, Idempotent, không xóa hoặc làm mất dữ liệu 80 sản phẩm hiện tại.
-- ============================================================================


-- 1. Mở rộng `attributes`: thêm kiểu dữ liệu `color`, cột `attribute_group` và `sort_order`
ALTER TABLE `attributes`
  MODIFY COLUMN `data_type` ENUM(
    'text','number','decimal','boolean','select','multi_select','color','date','textarea','dimension','image'
  ) NOT NULL DEFAULT 'text';

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='attributes' AND COLUMN_NAME='attribute_group');
SET @sql := IF(@col=0, "ALTER TABLE `attributes` ADD COLUMN `attribute_group` VARCHAR(80) NOT NULL DEFAULT 'general' AFTER `data_type`", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='attributes' AND COLUMN_NAME='sort_order');
SET @sql := IF(@col=0, 'ALTER TABLE `attributes` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `is_active`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='attributes' AND INDEX_NAME='idx_attributes_group_sort');
SET @sql := IF(@idx=0, 'ALTER TABLE `attributes` ADD INDEX `idx_attributes_group_sort` (`attribute_group`, `sort_order`, `id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Mở rộng `attribute_options`: thêm `color_hex` cho kiểu `color` và lựa chọn màu
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='attribute_options' AND COLUMN_NAME='color_hex');
SET @sql := IF(@col=0, 'ALTER TABLE `attribute_options` ADD COLUMN `color_hex` VARCHAR(20) NULL AFTER `option_value`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Mở rộng `product_type_attributes`: thêm `is_variant` phân biệt thuộc tính mô tả vs tạo biến thể
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='product_type_attributes' AND COLUMN_NAME='is_variant');
SET @sql := IF(@col=0, 'ALTER TABLE `product_type_attributes` ADD COLUMN `is_variant` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_filterable`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='product_type_attributes' AND INDEX_NAME='idx_pta_variant');
SET @sql := IF(@idx=0, 'ALTER TABLE `product_type_attributes` ADD INDEX `idx_pta_variant` (`product_type_id`, `is_variant`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. Phân nhóm hợp lý cho các thuộc tính hiện có & gán thứ tự mặc định theo id nếu sort_order = 0
UPDATE `attributes` SET `sort_order` = `id` WHERE `sort_order` = 0;

UPDATE `attributes` SET `attribute_group` = 'floral'
WHERE `code` IN ('primary_flower','secondary_flower','flower_type','flower_cultivar','orchid_variety','stem_count','branch_count','pot_count','bloom_stage');

UPDATE `attributes` SET `attribute_group` = 'appearance'
WHERE `code` IN ('dominant_color','design_style','bouquet_style','arrangement_facing','box_style','box_arrangement','vase_style','vase_arrangement','stand_tiers','stand_structure','toy_style','card_theme','card_design_style');

UPDATE `attributes` SET `attribute_group` = 'packaging'
WHERE `code` IN ('wrapping_material','wrapping_color','ribbon_type','basket_material','basket_color','decor_accessories','box_material','box_color','vase_material','vase_color','includes_vase','frame_material','pot_material','pot_style','packaging_spec','combo_packaging','material','accessory_type');

UPDATE `attributes` SET `attribute_group` = 'specification'
WHERE `code` IN ('dimensions','overall_height_cm','overall_width_cm','basket_size','box_size','vase_height_cm','vase_diameter_cm','wreath_diameter_cm','pot_size','stem_length_cm','toy_height_cm','card_size','char_limit','sale_unit','usage_purpose','acc_unit');

UPDATE `attributes` SET `attribute_group` = 'policy'
WHERE `code` IN ('banner_template','combo_substitution','allow_custom_message');

-- 5. Bổ sung mã màu hex cho các option của thuộc tính `dominant_color`
UPDATE `attribute_options` ao
INNER JOIN `attributes` a ON a.id = ao.attribute_id AND a.code = 'dominant_color'
SET ao.color_hex = CASE ao.option_value
  WHEN 'do' THEN '#DC2626'
  WHEN 'hong' THEN '#F472B6'
  WHEN 'vang' THEN '#FACC15'
  WHEN 'cam' THEN '#FB923C'
  WHEN 'trang' THEN '#FFFFFF'
  WHEN 'tim' THEN '#A855F7'
  WHEN 'xanh' THEN '#38BDF8'
  WHEN 'pastel' THEN '#FBCFE8'
  ELSE ao.color_hex
END
WHERE ao.color_hex IS NULL;

-- 6. Bổ sung thuộc tính `size_tier` (Kích thước / Phiên bản) hỗ trợ tạo biến thể S / M / L nếu chưa tồn tại
INSERT INTO `attributes` (`name`, `code`, `data_type`, `attribute_group`, `unit`, `description`, `is_filterable`, `is_active`, `sort_order`)
SELECT 'Kích thước / Phiên bản', 'size_tier', 'select', 'variant', NULL, 'Kích thước tiêu chuẩn dùng để phân chia biến thể S / M / L', 1, 1, 14
WHERE NOT EXISTS (SELECT 1 FROM `attributes` WHERE `code` = 'size_tier');

SET @sizeTierId := (SELECT id FROM `attributes` WHERE `code` = 'size_tier' LIMIT 1);

INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size S', 'S', 1, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size M', 'M', 2, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size L', 'L', 3, 1 WHERE @sizeTierId IS NOT NULL;
INSERT IGNORE INTO `attribute_options` (`attribute_id`, `option_label`, `option_value`, `sort_order`, `is_active`)
SELECT @sizeTierId, 'Size VIP', 'VIP', 4, 1 WHERE @sizeTierId IS NOT NULL;

-- Gán `size_tier` làm thuộc tính biến thể (tùy chọn, không bắt buộc) cho các loại hoa phổ biến
INSERT IGNORE INTO `product_type_attributes`
  (`product_type_id`, `attribute_id`, `is_required`, `is_filterable`, `is_variant`, `is_visible`, `sort_order`, `default_value`)
SELECT pt.id, @sizeTierId, 0, 1, 1, 1, 15, NULL
FROM `product_types` pt
WHERE pt.code IN ('bouquet','basket','box','stand','orchid_pot') AND @sizeTierId IS NOT NULL;

-- === 10_wishlists_v9.sql ===
-- ============================================================================
-- BLOOMORA - WISHLISTS TABLE MIGRATION (v9)
-- Tạo bảng `wishlists` lưu danh sách sản phẩm yêu thích của người dùng đã đăng nhập.
-- ============================================================================


CREATE TABLE IF NOT EXISTS `wishlists` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT NOT NULL,
    `product_id` INT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_wishlist_user_product` (`user_id`, `product_id`),
    INDEX `idx_wishlist_user` (`user_id`, `created_at`),
    INDEX `idx_wishlist_product` (`product_id`),
    CONSTRAINT `fk_wishlists_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- === 11_news_v12.sql ===
-- Migration v12: Hệ thống Tin tức hoa Bloomora (news_categories & news_posts)
-- An toàn, idempotent, không trùng lặp và giữ nguyên dữ liệu hiện có.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS news_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description VARCHAR(500) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(260) NOT NULL UNIQUE,
    thumbnail VARCHAR(500) NULL,
    excerpt TEXT NULL,
    content LONGTEXT NOT NULL,
    author_id INT NULL,
    status ENUM('draft', 'published', 'hidden', 'deleted') NOT NULL DEFAULT 'published',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_news_posts_category FOREIGN KEY (category_id) REFERENCES news_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_news_posts_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    KEY idx_news_status_pub (status, published_at),
    KEY idx_news_cat_status (category_id, status),
    KEY idx_news_featured (is_featured, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO news_categories (id, name, slug, description, status) VALUES
(1, 'Ý nghĩa các loài hoa', 'y-nghia-cac-loai-hoa', 'Khám phá thông điệp cảm xúc đằng sau từng sắc hoa và cách chọn loài hoa thay lời muốn nói.', 'active'),
(2, 'Bí quyết chọn hoa', 'bi-quyet-chon-hoa', 'Hướng dẫn chọn bó hoa, giỏ hoa và kệ hoa chuẩn gu cho sinh nhật, khai trương và dịp lễ.', 'active'),
(3, 'Hướng dẫn chăm sóc hoa', 'huong-dan-cham-soc-hoa', 'Mẹo dưỡng nước, cắt gốc và bảo quản để hoa tươi rạng rỡ lâu ngày tại nhà hoặc văn phòng.', 'active'),
(4, 'Kinh nghiệm mua hoa', 'kinh-nghiem-mua-hoa', 'Lưu ý đặt hoa online đúng hẹn, kiểm tra độ tươi và cách phối màu tinh tế theo ngân sách.', 'active'),
(5, 'Hoa theo mùa', 'hoa-theo-mua', 'Cập nhật những loài hoa đẹp nhất theo từng mùa trong năm tại Đà Lạt và hoa nhập khẩu.', 'active'),
(6, 'Xu hướng quà tặng và trang trí hoa', 'xu-huong-qua-tang-va-trang-tri-hoa', 'Phong cách bó hoa tối giản Hàn Quốc, hộp mica cao cấp và xu hướng trang trí không gian sang trọng.', 'active');

INSERT IGNORE INTO news_posts (id, category_id, title, slug, thumbnail, excerpt, content, author_id, status, is_featured, published_at) VALUES
(1, 1, 'Ý Nghĩa Hoa Hồng Đỏ, Hồng Pastel Và Lan Hồ Điệp Trong Quà Tặng', 'y-nghia-hoa-hong-va-lan-ho-diep', 'uploads/products/bouquets/PRD005/main.webp',
 'Mỗi sắc hoa mang một ngôn ngữ riêng: hồng đỏ thay lời yêu mãnh liệt, hồng pastel dịu dàng tinh tế, còn lan hồ điệp tượng trưng cho thịnh vượng và tri ân.',
 '<p>Khi trao tặng một bó hoa tươi, điều khiến người nhận rung động không chỉ nằm ở vẻ đẹp bên ngoài mà còn ở <strong>thông điệp cảm xúc</strong> mà người tặng gửi gắm.</p><h3>1. Hoa hồng đỏ – Tình yêu sâu sắc và trân trọng</h3><p>Từ lâu hoa hồng đỏ Ecuador hay hồng Đà Lạt cánh dày là biểu tượng của tình yêu nồng nàn và lời cam kết chân thành. Bó hồng đỏ phối lá bạc rất phù hợp cho kỷ niệm ngày cưới, lễ tình nhân hoặc tỏ tình.</p><figure><img src=\"uploads/products/bouquets/PRD005/main.webp\" alt=\"Bó hoa hồng tươi Bloomora\"></figure><h3>2. Hồng pastel &amp; mẫu đơn – Sự dịu dàng thanh lịch</h3><p>Gam hồng kem, hồng phấn mang lại cảm giác nhẹ nhàng, hiện đại và tinh tế, thường được chọn tặng mẹ, chị gái, đồng nghiệp nữ hoặc đối tác yêu thích phong cách tối giản.</p><h3>3. Lan hồ điệp – Đẳng cấp và trường tồn</h3><p>Chậu lan hồ điệp trắng hoặc vàng tượng trưng cho phú quý, cát tường và lời chúc bền vững, là lựa chọn hàng đầu trong dịp khai trương, tân gia và chúc thọ.</p>',
 NULL, 'published', 1, '2026-11-28 09:00:00'),

(2, 2, 'Bí Quyết Chọn Kệ Hoa Khai Trương Hợp Tuổi, Hợp Ngành Nghề Kinh Doanh', 'bi-quyet-chon-ke-hoa-khai-truong', 'uploads/products/flower-stands/PRD001/main.webp',
 'Chọn đúng tông màu đỏ rực rỡ, vàng tài lộc hay xanh dương hiện đại giúp kệ hoa khai trương vừa nổi bật tại sự kiện vừa gửi gắm lời chúc hồng phát trọn vẹn.',
 '<p>Một kệ hoa chúc mừng khai trương chuẩn mực cần hài hòa giữa <strong>tông màu thương hiệu của gia chủ</strong>, không gian đặt kệ và ý nghĩa phong thủy may mắn.</p><h3>1. Tông vàng cam &amp; hướng dương – Năng lượng tài lộc</h3><p>Hoa hướng dương kết hợp lan vàng và hồng cam tượng trưng cho mặt trời rạng rỡ, khởi đầu hanh thông, đặc biệt hợp với cửa hàng mới mở, showroom và doanh nghiệp bán lẻ.</p><figure><img src=\"uploads/products/flower-stands/PRD002/main.webp\" alt=\"Kệ hoa khai trương tông vàng rực rỡ\"></figure><h3>2. Tông đỏ đô &amp; đồng tiền – Hồng phát may mắn</h3><p>Nếu gia chủ ưa chuộng sự trang trọng truyền thống, sắc đỏ kết hợp đồng tiền, môn đỏ và hoa ly tạo ấn tượng mạnh mẽ ngay từ lối vào sảnh.</p><h3>3. Mẹo ghi băng rôn chúc mừng tinh tế</h3><p>Nên viết ngắn gọn 1–2 vế rõ ràng tên người/công ty gửi tặng kèm lời chúc như <em>\"Khai Trương Hồng Phát – Mã Đáo Thành Công\"</em> để dễ đọc từ xa.</p>',
 NULL, 'published', 1, '2026-11-26 10:30:00'),

(3, 3, '5 Bước Chăm Sóc Để Hoa Cắm Bình Tươi Lâu Gấp Đôi Tại Nhà', '5-buoc-cham-soc-hoa-cam-binh-tuoi-lau', 'uploads/products/baskets/PRD003/main.webp',
 'Chỉ với vài thao tác đơn giản như cắt vát gốc 45 độ dưới vòi nước, tỉa sạch lá ngập nước và thay nước mỗi sáng, bình hoa tươi có thể rạng rỡ từ 5–7 ngày.',
 '<p>Hoa tươi sau khi nhận thường nhanh héo nếu vi khuẩn phát triển trong nước hoặc mạch dẫn nước ở cuống hoa bị tắc bọt khí.</p><h3>1. Rửa sạch bình và dùng nước mát sạch</h3><p>Bình cắm cần được rửa bằng nước ấm pha chút nước rửa chén để loại bỏ hoàn toàn vi khuẩn cũ trước khi đổ nước mới.</p><h3>2. Cắt vát gốc 45 độ</h3><p>Dùng kéo sắc cắt xéo cuống hoa khoảng 2–3cm dưới nước chảy giúp tăng diện tích hút nước và tránh bọt khí lọt vào thân.</p><figure><img src=\"uploads/products/baskets/PRD003/main.webp\" alt=\"Giỏ hoa tươi trang trí\"></figure><h3>3. Loại bỏ lá nằm dưới mực nước</h3><p>Lá ngâm nước sẽ nhanh úa và gây mùi hôi, làm hoa tàn sớm. Luôn tuốt sạch phần lá thấp hơn miệng bình.</p><h3>4. Đặt nơi thoáng mát</h3><p>Tránh ánh nắng gắt trực tiếp, luồng gió máy lạnh thổi thẳng và trái cây chín (do khí ethylene làm hoa nở bung nhanh).</p>',
 NULL, 'published', 0, '2026-11-24 14:15:00'),

(4, 4, 'Kinh Nghiệm Đặt Hoa Online Đúng Hẹn Mà Vẫn Đảm Bảo Chuẩn Mẫu', 'kinh-nghiem-dat-hoa-online-dung-hen', 'uploads/products/baskets/PRD006/main.webp',
 'Đặt trước ít nhất 2–4 giờ, chọn khung giờ giao cụ thể và yêu cầu ảnh chụp thành phẩm trước khi ship là 3 bí quyết vàng khi đặt hoa tặng từ xa.',
 '<p>Đặt hoa tươi online giúp bạn gửi trọn tình cảm dù ở xa, nhưng để món quà thật hoàn hảo khi đến tay người nhận, hãy lưu ý 4 kinh nghiệm thực tế sau:</p><ul><li><strong>Đặt sớm trước dịp cao điểm:</strong> Vào ngày 8/3, 20/10, 14/2 hoặc cuối tuần, đặt trước giúp nghệ nhân có đủ thời gian chọn từng cành hoa đẹp nhất.</li><li><strong>Kiểm tra ảnh thành phẩm (QC):</strong> Bloomora luôn chụp ảnh hoa thực tế gửi kiểm tra trước khi bàn giao cho shipper.</li><li><strong>Cung cấp SĐT người nhận chính xác:</strong> Ghi rõ khung giờ nhận lý tưởng (ví dụ 09:00–11:00) để hoa luôn giao đúng lúc tươi nhất.</li></ul><figure><img src=\"uploads/products/baskets/PRD006/main.webp\" alt=\"Giỏ hoa giao nhanh Bloomora\"></figure>',
 NULL, 'published', 0, '2026-11-20 08:45:00'),

(5, 5, 'Mùa Hoa Thu Đông: Sắc Tulip, Cúc Mẫu Đơn Và Hồng Phấn Lên Ngôi', 'mua-hoa-thu-dong-tulip-cuc-mau-don', 'uploads/products/flower-stands/PRD004/main.webp',
 'Tiết trời se lạnh cuối năm là thời điểm lý tưởng để các dòng hoa cánh dày như tulip Hà Lan, cúc mẫu đơn và hồng pastel đạt độ bền màu đẹp nhất.',
 '<p>Mỗi mùa trong năm thiên nhiên lại ưu ái một vài loài hoa nở rộ với sắc hương đặc trưng nhất. Trong tiết trời thu đông dịu nhẹ, các loại hoa ôn đới giữ dáng và bền cánh vượt trội.</p><h3>Tulip nhập khẩu – Vẻ đẹp thanh khiết</h3><p>Những đóa tulip trắng, hồng phấn hay vàng bơ chỉ cần phối tối giản với giấy gói kem mờ đã tạo nên món quà vô cùng trang nhã.</p><figure><img src=\"uploads/products/flower-stands/PRD004/main.webp\" alt=\"Thiết kế hoa pastel theo mùa\"></figure><h3>Cúc mẫu đơn – Bông tròn viên mãn</h3><p>Đường kính bông lớn, cánh xếp tầng dày dặn giúp cúc mẫu đơn dễ dàng trở thành điểm nhấn trung tâm trong các giỏ hoa tặng đối tác và gia đình.</p>',
 NULL, 'published', 0, '2026-11-18 16:00:00'),

(6, 6, 'Xu Hướng Quà Tặng Hoa Tối Giản: Hộp Mica Trong Suốt & Bó Hoa Kem Pastel', 'xu-huong-qua-tang-hoa-toi-gian', 'uploads/products/bouquets/PRD005/main.webp',
 'Thay cho phong cách phối quá nhiều màu rực, xu hướng quà tặng 2026 ưa chuộng bảng màu trắng kem – hồng phấn – champagne gold tối giản mà tinh tế.',
 '<p>Người yêu hoa hiện đại ngày càng đề cao sự <strong>tinh giản, thoáng mắt và tôn vinh dáng hoa tự nhiên</strong>. Ba xu hướng nổi bật nhất tại Bloomora năm nay gồm:</p><h3>1. Bảng màu Ivory – Soft Pink – Champagne</h3><p>Sự kết hợp giữa hoa trắng kem, hồng phấn nhạt và giấy gói ánh đồng nhẹ tạo cảm giác sang trọng, phù hợp mọi không gian văn phòng lẫn căn hộ tối giản.</p><h3>2. Hộp hoa Mica trong suốt sang trọng</h3><p>Thiết kế hộp mica giúp nhìn trọn vẹn kết cấu bông hoa từ mọi góc độ, chống gió bụi khi di chuyển và giữ ẩm cực tốt.</p><h3>3. Thiệp viết tay tối giản kèm QR lời chúc</h3><p>Một tấm thiệp kem giấy mỹ thuật in chữ thanh mảnh giúp món quà hoa trở thành kỷ vật đáng nhớ cho người nhận.</p>',
 NULL, 'published', 0, '2026-11-15 11:20:00');

-- === 12_news_ai_v14.sql ===
-- Migration v14: Hệ thống AI tự động thu thập & cập nhật Tin tức hoa Bloomora
-- Tận dụng bảng news_posts & news_categories hiện có, không tạo bảng bài viết trùng lặp.
SET NAMES utf8mb4;

ALTER TABLE news_posts
    MODIFY COLUMN status ENUM('draft', 'pending_review', 'published', 'hidden', 'rejected', 'deleted') NOT NULL DEFAULT 'published';

ALTER TABLE news_posts
    ADD COLUMN IF NOT EXISTS is_ai_generated TINYINT(1) NOT NULL DEFAULT 0 AFTER author_id,
    ADD COLUMN IF NOT EXISTS source_id INT NULL AFTER is_ai_generated,
    ADD COLUMN IF NOT EXISTS source_url VARCHAR(500) NULL AFTER source_id,
    ADD COLUMN IF NOT EXISTS source_name VARCHAR(150) NULL AFTER source_url,
    ADD COLUMN IF NOT EXISTS source_published_at DATETIME NULL AFTER source_name,
    ADD COLUMN IF NOT EXISTS fetched_at DATETIME NULL AFTER source_published_at,
    ADD COLUMN IF NOT EXISTS seo_keywords VARCHAR(500) NULL AFTER fetched_at,
    ADD COLUMN IF NOT EXISTS thumbnail_alt VARCHAR(255) NULL AFTER seo_keywords,
    ADD COLUMN IF NOT EXISTS image_missing TINYINT(1) NOT NULL DEFAULT 0 AFTER thumbnail_alt,
    ADD COLUMN IF NOT EXISTS rejection_reason VARCHAR(255) NULL AFTER image_missing,
    ADD COLUMN IF NOT EXISTS content_hash CHAR(64) NULL AFTER rejection_reason;

CREATE TABLE IF NOT EXISTS news_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    source_type ENUM('rss', 'api', 'website') NOT NULL DEFAULT 'rss',
    url VARCHAR(500) NOT NULL,
    category_id INT NULL,
    topic VARCHAR(150) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_fetched_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_news_sources_cat FOREIGN KEY (category_id) REFERENCES news_categories(id) ON DELETE SET NULL,
    KEY idx_sources_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_ai_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_ai_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trigger_type ENUM('cron', 'manual') NOT NULL DEFAULT 'cron',
    status ENUM('running', 'completed', 'failed') NOT NULL DEFAULT 'running',
    sources_checked INT NOT NULL DEFAULT 0,
    items_fetched INT NOT NULL DEFAULT 0,
    posts_created INT NOT NULL DEFAULT 0,
    duplicates_skipped INT NOT NULL DEFAULT 0,
    error_message TEXT NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at DATETIME NULL,
    KEY idx_ai_jobs_status (status, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_ai_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NULL,
    source_id INT NULL,
    level ENUM('info', 'warning', 'error') NOT NULL DEFAULT 'info',
    message VARCHAR(500) NOT NULL,
    context_json TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ai_logs_job FOREIGN KEY (job_id) REFERENCES news_ai_jobs(id) ON DELETE CASCADE,
    CONSTRAINT fk_ai_logs_source FOREIGN KEY (source_id) REFERENCES news_sources(id) ON DELETE SET NULL,
    KEY idx_ai_logs_job (job_id, level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO news_ai_settings (setting_key, setting_value) VALUES
('auto_enabled', '0'),
('posts_per_run', '3'),
('frequency_minutes', '360'),
('daily_limit', '10'),
('ai_provider', 'gemini'),
('ai_model', 'gemini-2.0-flash'),
('default_status', 'pending_review'),
('selected_topics', '["Top 10 loài hoa đẹp theo mùa","Ý nghĩa các loài hoa","Xu hướng hoa tươi","Cách chọn hoa theo dịp","Hướng dẫn chăm sóc hoa","Nghệ thuật cắm hoa","Kiến thức về hoa và cây cảnh","Gợi ý quà tặng bằng hoa"]'),
('last_run_at', ''),
('last_error', '');

INSERT IGNORE INTO news_sources (id, name, source_type, url, category_id, topic, is_active) VALUES
(1, 'VnExpress Đời Sống RSS', 'rss', 'https://vnexpress.net/rss/doi-song.rss', 3, 'Hướng dẫn chăm sóc hoa', 1),
(2, 'VnExpress Gia Đình & Đời Sống RSS', 'rss', 'https://vnexpress.net/rss/gia-dinh.rss', 3, 'Hướng dẫn chăm sóc hoa', 1);

-- === 13_ai_v1.sql ===
-- ===================================================================
-- BLOOMORA AI CHATBOT & RECOMMENDATION ENGINE MIGRATION (Phase 1)
-- Database: bloomora_db
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------------
-- 1. ADD AI METADATA TAGS TO TABLE `products`
-- -------------------------------------------------------------------

-- occasion_tags: sinh-nhat, khai-truong, tinh-yeu, tot-nghiep, chia-buon, 20-10, 8-3, 20-11, tan-gia...
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'occasion_tags');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `occasion_tags` VARCHAR(255) NULL AFTER `tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- recipient_tags: me, bo, nguoi-yeu, vo, crush, ban-be, dong-nghiep, doi-tac, thay-co, sep...
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'recipient_tags');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `recipient_tags` VARCHAR(255) NULL AFTER `occasion_tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- flower_type_tags: hong, huong-duong, lan-ho-diep, cuc, baby, cam-chuong, cat-tuong, ly...
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'flower_type_tags');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `flower_type_tags` VARCHAR(255) NULL AFTER `recipient_tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- color_tags: do, vang, hong, trang, tim, cam, xanh...
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'color_tags');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `color_tags` VARCHAR(150) NULL AFTER `flower_type_tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- style_tags: han-quoc, toi-gian, sang-trong, nhe-nhang, vintage, hien-dai, ruc-ro...
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'style_tags');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `style_tags` VARCHAR(255) NULL AFTER `color_tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- product_form: bo, gio, ke, hop, chau, lang
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'product_form');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `product_form` ENUM(\'bo\', \'gio\', \'ke\', \'hop\', \'chau\', \'lang\') NOT NULL DEFAULT \'bo\' AFTER `style_tags`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- stock_status: in_stock, low_stock, out_of_stock, pre_order
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'stock_status');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `products` ADD COLUMN `stock_status` ENUM(\'in_stock\', \'low_stock\', \'out_of_stock\', \'pre_order\') NOT NULL DEFAULT \'in_stock\' AFTER `stock_quantity`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- -------------------------------------------------------------------
-- 2. CREATE TABLE `ai_settings` (Dynamic Scoring Weights & LLM Config)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ai_settings` (`setting_key`, `setting_value`, `description`) VALUES
('weight_occasion', '0.25', 'Trọng số khớp dịp tặng (Occasion) - 25%'),
('weight_price', '0.25', 'Trọng số khớp ngân sách (Price/Budget) - 25%'),
('weight_recipient', '0.20', 'Trọng số khớp đối tượng nhận (Recipient) - 20%'),
('weight_color_flower', '0.15', 'Trọng số khớp màu sắc & loại hoa - 15%'),
('weight_style_form', '0.10', 'Trọng số khớp phong cách & hình thức (bó, giỏ, kệ...) - 10%'),
('weight_stock', '0.05', 'Trọng số trạng thái tồn kho thực tế - 5%'),
('ai_model', 'gemini-2.5-flash', 'Model AI sử dụng để phân tích intent & sinh câu trả lời'),
('gemini_api_key', '', 'Google Gemini API Key (tùy chọn lưu trong DB hoặc biến môi trường)'),
('max_recommendations', '4', 'Số lượng sản phẩm đề xuất tối đa trong 1 lần chat'),
('shop_hotline', '1900 8888', 'Hotline tư vấn khi khách cần hỗ trợ gấp hoặc ngoài phạm vi AI')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);


-- -------------------------------------------------------------------
-- 3. CREATE TABLE `ai_knowledge` (Grounding Knowledge Base)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_knowledge` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category` ENUM('meaning', 'care', 'faq', 'policy') NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `keywords` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ai_knowledge` (`category`, `title`, `keywords`, `content`) VALUES
('meaning', 'Ý nghĩa Hoa Hồng Đỏ', 'hong, do, tinh yeu, valentine, cau hon', 'Hoa hồng đỏ là biểu tượng tối cao của tình yêu say đắm, mãnh liệt và vĩnh cửu. Rất thích hợp tỏ tình, kỷ niệm ngày yêu, ngày cưới và dịp Valentine.'),
('meaning', 'Ý nghĩa Hoa Hướng Dương', 'huong duong, nang luong, sinh nhat, tot nghiep, niem tin', 'Hoa hướng dương luôn hướng về ánh mặt trời, đại diện cho niềm tin, ý chí vươn lên, năng lượng tích cực và sự thành công. Thích hợp tặng tốt nghiệp, sinh nhật bạn bè, đồng nghiệp.'),
('meaning', 'Ý nghĩa Lan Hồ Điệp', 'lan ho diep, sang trong, tai loc, khai truong, mung tho, sep, doi tac', 'Lan hồ điệp tượng trưng cho sự phú quý, thịnh vượng bền lâu, tài lộc dồi dào và đẳng cấp sang trọng. Thường dùng chúc mừng khai trương, thăng chức, tặng đối tác VIP hoặc mừng thọ.'),
('meaning', 'Ý nghĩa Hoa Cúc Họa Mi', 'cuc hoa mi, thuan khiet, trong treo, thanh xuan, moc mac', 'Cúc họa mi mang nét đẹp thuần khiết, giản dị, tinh khôi và gắn liền với thanh xuân rực rỡ. Rất được bạn trẻ, phái nữ yêu thích vào mùa thu đông.'),
('meaning', 'Ý nghĩa Cẩm Tú Cầu & Hoa Baby', 'baby, cam tu cau, biet on, thau hieu, ngot ngao', 'Hoa baby trắng thể hiện tình yêu ngây thơ, thuần khiết. Cẩm tú cầu tượng trưng cho sự biết ơn chân thành, lòng thấu hiểu sâu sắc.'),
('care', 'Hướng dẫn chăm sóc hoa cắm bình cắt cành', 'cham soc, giu tuoi, cat canh, nuoc', '1. Cắt vát gốc hoa một góc 45 độ bằng dao bén trước khi cắm.\n2. Bỏ sạch lá ngập trong nước để tránh phân hủy gây thối gốc.\n3. Dùng nước sạch pha thêm gói dưỡng hoa Bloomora tặng kèm.\n4. Thay nước 1-2 ngày/lần và cắt bớt 1cm gốc mỗi lần thay.\n5. Đặt hoa nơi thoáng mát, tránh ánh nắng trực tiếp, quạt gió và máy lạnh thổi thẳng vào hoa.'),
('care', 'Cách chăm sóc chậu Lan Hồ Điệp', 'lan ho diep, tuoi nuoc, anh sang', '1. Tưới nước 4-6 ngày/lần tùy độ ẩm không khí, tưới vào gốc, tuyệt đối không tưới lên cánh hoa.\n2. Đặt chậu nơi có ánh sáng tán xạ nhẹ (gần cửa sổ có rèm), nhiệt độ lý tưởng 20-28°C.\n3. Sau khi hoa tàn, cắt cuống hoa cách mắt ngủ thứ 2 để cây tiếp tục đâm chồi mới.'),
('policy', 'Chính sách giao hoa hỏa tốc', 'giao hang, thoi gian, hoa toc, phi ship, 60 phut', 'Bloomora hỗ trợ giao hoa hỏa tốc trong 60 - 90 phút tại TP. Buôn Ma Thuột, Đắk Lắk và hỗ trợ điện hoa toàn quốc. Miễn phí vận chuyển cho đơn hàng từ 800.000đ trong khu vực nội thành.'),
('policy', 'Quy trình chụp ảnh xác nhận trước khi giao', 'chup anh, xem hoa, chup hinh, photo proof', '100% đơn hàng tại Bloomora đều được nghệ nhân chụp ảnh sản phẩm thật và gửi qua Zalo/SMS cho quý khách duyệt trước khi nhân viên giao hoa lên đường.'),
('policy', 'Chính sách đổi trả & bảo hành độ tươi', 'doi tra, bao hanh, khieu nai, dap nat, hoa heo', 'Bloomora cam kết hoa tươi tối thiểu 3 ngày. Nếu sản phẩm giao đến bị dập nát, héo úa hoặc không giống mẫu cam kết, quý khách vui lòng phản hồi trong vòng 2 giờ kể từ khi nhận hoa để được đổi mới 100% hoặc hoàn tiền.');


-- -------------------------------------------------------------------
-- 4. CREATE TABLES `chat_sessions` & `chat_messages`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `chat_sessions` (
    `id` VARCHAR(64) PRIMARY KEY,
    `user_id` INT NULL,
    `guest_identifier` VARCHAR(100) NULL,
    `last_intent` VARCHAR(50) NULL,
    `context_data` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_id` VARCHAR(64) NOT NULL,
    `sender` ENUM('user', 'bot', 'system') NOT NULL,
    `message` TEXT NOT NULL,
    `intent` VARCHAR(50) NULL,
    `tool_called` VARCHAR(50) NULL,
    `metadata` JSON NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`session_id`) REFERENCES `chat_sessions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------------------------
-- 5. BACKFILL AI METADATA FOR 18 EXISTING PRODUCTS
-- -------------------------------------------------------------------

-- 1. Kệ Khai Trương Đại Cát Đại Lợi (KT01 - 1.350k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,thanh-lap,su-kien',
  `recipient_tags` = 'doi-tac,dong-nghiep,sep,doanh-nghiep',
  `flower_type_tags` = 'huong-duong,hong,lan',
  `color_tags` = 'vang,do',
  `style_tags` = 'sang-trong,ruc-ro,hien-dai',
  `product_form` = 'ke',
  `stock_status` = 'in_stock'
WHERE `sku` = 'KT01';

-- 2. Lẵng Hoa Khai Trương Khởi Sắc Hoàng Kim (KT02 - 1.850k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,ky-niem,su-kien',
  `recipient_tags` = 'doi-tac,sep,doanh-nghiep',
  `flower_type_tags` = 'cuc-mau-don,hong,cam-chuong',
  `color_tags` = 'cam,vang,do',
  `style_tags` = 'sang-trong,hien-dai',
  `product_form` = 'lang',
  `stock_status` = 'in_stock'
WHERE `sku` = 'KT02';

-- 3. Giỏ Hoa Để Bàn Phát Tài Thịnh Vượng (KT03 - 680k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,sinh-nhat,tan-gia',
  `recipient_tags` = 'ban-be,doi-tac,dong-nghiep',
  `flower_type_tags` = 'hong,cuc,cat-tuong',
  `color_tags` = 'do',
  `style_tags` = 'nhe-nhang,hien-dai',
  `product_form` = 'gio',
  `stock_status` = 'in_stock'
WHERE `sku` = 'KT03';

-- 4. Kệ Hoa Khai Trương Pastel Phong Cách Hàn Quốc (KT04 - 1.550k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,su-kien',
  `recipient_tags` = 'ban-be,doi-tac,sep',
  `flower_type_tags` = 'cuc-mau-don,hong,phi-yen',
  `color_tags` = 'hong,trang',
  `style_tags` = 'han-quoc,pastel,thanh-lich,nhe-nhang',
  `product_form` = 'ke',
  `stock_status` = 'in_stock'
WHERE `sku` = 'KT04';

-- 5. Bó Hoa Nắng Ban Mai Rực Rỡ (SN01 - 490k)
UPDATE `products` SET 
  `occasion_tags` = 'sinh-nhat,tot-nghiep,cam-on',
  `recipient_tags` = 'ban-be,nguoi-yeu,dong-nghiep,em-gai',
  `flower_type_tags` = 'huong-duong,baby',
  `color_tags` = 'vang,trang',
  `style_tags` = 'ruc-ro,tre-trung,nang-dong',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'SN01';

-- 6. Giỏ Hoa Gỗ Vintage Hương Dịu Ngọt (SN02 - 750k)
UPDATE `products` SET 
  `occasion_tags` = 'sinh-nhat,20-10,8-3,tri-an',
  `recipient_tags` = 'me,sep,thay-co,phu-nu',
  `flower_type_tags` = 'hong,cam-tu-cau,lan-tuong',
  `color_tags` = 'hong',
  `style_tags` = 'vintage,nhe-nhang,am-ap',
  `product_form` = 'gio',
  `stock_status` = 'in_stock'
WHERE `sku` = 'SN02';

-- 7. Bó Hoa Cúc Họa Mi Thuần Khiết Hà Nội (SN03 - 360k)
UPDATE `products` SET 
  `occasion_tags` = 'sinh-nhat,ky-niem,chup-anh,tang-me',
  `recipient_tags` = 'me,ban-be,nguoi-yeu,em-gai',
  `flower_type_tags` = 'cuc',
  `color_tags` = 'trang',
  `style_tags` = 'nhe-nhang,toi-gian,vintage,korean',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'SN03';

-- 8. Lẵng Hoa Trái Cây Kèm Hoa Tươi Cao Cấp (SN04 - 1.250k)
UPDATE `products` SET 
  `occasion_tags` = 'sinh-nhat,mung-tho,tham-benh,tri-an',
  `recipient_tags` = 'me,bo,ong-ba,nguoi-lon-tuoi,sep',
  `flower_type_tags` = 'hong',
  `color_tags` = 'do',
  `style_tags` = 'sang-trong,thiet-thuc',
  `product_form` = 'lang',
  `stock_status` = 'in_stock'
WHERE `sku` = 'SN04';

-- 9. Bó 99 Bông Hồng Đỏ Ecuador (TY01 - 2.650k)
UPDATE `products` SET 
  `occasion_tags` = 'tinh-yeu,valentine,cau-hon,ky-niem',
  `recipient_tags` = 'nguoi-yeu,vo',
  `flower_type_tags` = 'hong',
  `color_tags` = 'do',
  `style_tags` = 'sang-trong,lang-man,ruc-ro',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TY01';

-- 10. Bó Hoa Hồng Juliet Nàng Thơ Kiêu Kỳ (TY02 - 880k)
UPDATE `products` SET 
  `occasion_tags` = 'tinh-yeu,sinh-nhat,valentine,ky-niem',
  `recipient_tags` = 'nguoi-yeu,vo,crush',
  `flower_type_tags` = 'hong,cat-tuong,baby',
  `color_tags` = 'cam,vang',
  `style_tags` = 'han-quoc,nang-tho,nhe-nhang,sang-trong',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TY02';

-- 11. Hộp Hoa Trái Tim Ngọt Ngào Kèm Socola (TY03 - 790k)
UPDATE `products` SET 
  `occasion_tags` = 'tinh-yeu,valentine,ky-niem,sinh-nhat',
  `recipient_tags` = 'nguoi-yeu,vo',
  `flower_type_tags` = 'hong,baby',
  `color_tags` = 'do,hong',
  `style_tags` = 'lang-man,ngot-ngao',
  `product_form` = 'hop',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TY03';

-- 12. Bó Hoa Baby Cầu Vồng Giấc Mơ Thơ Mộng (TY04 - 620k)
UPDATE `products` SET 
  `occasion_tags` = 'sinh-nhat,tot-nghiep,tinh-yeu,ky-niem',
  `recipient_tags` = 'nguoi-yeu,ban-be,em-gai',
  `flower_type_tags` = 'baby',
  `color_tags` = 'xanh,hong,tim,vang',
  `style_tags` = 'tre-trung,pastel,mong-mo',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TY04';

-- 13. Chậu Lan Hồ Điệp 5 Cành Phú Quý Bình An (LH01 - 1.650k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,tan-gia,tet,chuc-tho',
  `recipient_tags` = 'sep,doi-tac,bo,me,nguoi-lon-tuoi',
  `flower_type_tags` = 'lan-ho-diep',
  `color_tags` = 'trang',
  `style_tags` = 'sang-trong,quy-phai,tinh-te',
  `product_form` = 'chau',
  `stock_status` = 'in_stock'
WHERE `sku` = 'LH01';

-- 14. Chậu Lan Hồ Điệp Vàng Hoàng Kim 9 Cành (LH02 - 2.950k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,tan-gia,tet,thang-chuc',
  `recipient_tags` = 'doi-tac,sep,doanh-nghiep',
  `flower_type_tags` = 'lan-ho-diep',
  `color_tags` = 'vang',
  `style_tags` = 'sang-trong,hoang-gia,dang-cap',
  `product_form` = 'chau',
  `stock_status` = 'in_stock'
WHERE `sku` = 'LH02';

-- 15. Chậu Đại Lan Hồ Điệp Tím Huế 12 Cành (LH03 - 3.850k)
UPDATE `products` SET 
  `occasion_tags` = 'khai-truong,tri-an,chuc-tho,tet',
  `recipient_tags` = 'me,bo,doi-tac,sep',
  `flower_type_tags` = 'lan-ho-diep',
  `color_tags` = 'tim',
  `style_tags` = 'sang-trong,quy-phai,thuy-chung',
  `product_form` = 'chau',
  `stock_status` = 'in_stock'
WHERE `sku` = 'LH03';

-- 16. Bó Hoa Hướng Dương Chắp Cánh Ước Mơ (TN01 - 420k)
UPDATE `products` SET 
  `occasion_tags` = 'tot-nghiep,chuc-mung,sinh-nhat',
  `recipient_tags` = 'ban-be,em-gai,dong-nghiep,hoc-sinh',
  `flower_type_tags` = 'huong-duong',
  `color_tags` = 'vang',
  `style_tags` = 'tre-trung,nang-dong,ruc-ro',
  `product_form` = 'bo',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TN01';

-- 17. Giỏ Hoa Tri Ân Thầy Cô Người Lái Đò Thầm Lặng (TN02 - 680k)
UPDATE `products` SET 
  `occasion_tags` = '20-11,tri-an,tot-nghiep,sinh-nhat',
  `recipient_tags` = 'thay-co,me,nguoi-lon-tuoi',
  `flower_type_tags` = 'ly,cam-chuong,lan-tuong',
  `color_tags` = 'hong,cam,vang',
  `style_tags` = 'trang-trong,am-ap,thanh-lich',
  `product_form` = 'gio',
  `stock_status` = 'in_stock'
WHERE `sku` = 'TN02';

-- 18. Vòng Hoa Viếng Thành Kính Phân Ưu Tone Trắng (CB01 - 950k)
UPDATE `products` SET 
  `occasion_tags` = 'chia-buon,tang-le',
  `recipient_tags` = 'gia-quyen,doi-tac',
  `flower_type_tags` = 'lan,ly,cuc',
  `color_tags` = 'trang',
  `style_tags` = 'trang-nghiem,thanh-kinh',
  `product_form` = 'ke',
  `stock_status` = 'in_stock'
WHERE `sku` = 'CB01';

SET FOREIGN_KEY_CHECKS = 1;

-- === 14_contacts.sql ===
-- Migration: Tạo bảng lưu lịch sử liên hệ khách hàng Bloomora (Contact Us)
CREATE TABLE IF NOT EXISTS contacts (
  id INT(11) NOT NULL AUTO_INCREMENT,
  customer_id INT(11) NULL,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NULL,
  subject VARCHAR(150) NOT NULL,
  order_code VARCHAR(40) NULL,
  message TEXT NOT NULL,
  status ENUM('NEW','PROCESSING','REPLIED','CLOSED') NOT NULL DEFAULT 'NEW',
  email_status ENUM('PENDING','SENT','FAILED','NOT_CONFIGURED') NOT NULL DEFAULT 'PENDING',
  email_error VARCHAR(500) NULL,
  admin_note TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contacts_customer (customer_id),
  KEY idx_contacts_status (status),
  KEY idx_contacts_email (email),
  KEY idx_contacts_order_code (order_code),
  KEY idx_contacts_created (created_at),
  CONSTRAINT fk_contacts_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- === 15_login_rate_limit.sql ===
-- Bloomora Login Rate Limiting Table
CREATE TABLE IF NOT EXISTS `login_rate_limits` (
    `rate_key` VARCHAR(128) NOT NULL PRIMARY KEY,
    `attempts` INT NOT NULL DEFAULT 0,
    `first_attempt_at` DATETIME NOT NULL,
    `locked_until` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_login_rl_locked_until` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- === 16_order_audit.sql ===
-- Migration an toàn: Bảng lưu vết chi tiết mọi thay đổi đơn hàng (trước/sau, người sửa, thời gian)
CREATE TABLE IF NOT EXISTS order_change_logs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  order_id INT(11) NOT NULL,
  changed_by INT(11) NULL,
  change_type VARCHAR(50) NOT NULL,
  field_name VARCHAR(80) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  reason VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ocl_order (order_id),
  KEY idx_ocl_user (changed_by),
  KEY idx_ocl_created (created_at),
  CONSTRAINT fk_ocl_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_ocl_user FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- === 17_promotions_upgrade.sql ===
-- ===================================================================
-- BLOOMORA PROMOTIONS & VOUCHERS PROFESSIONAL UPGRADE MIGRATION
-- Target DB: bloomora_db | Charset: utf8mb4_unicode_ci
-- Extends existing tables cleanly without removing data
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------------
-- 1. EXTEND `vouchers`
-- -------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='program_name');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `program_name` VARCHAR(200) NULL AFTER `campaign_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='prefix');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `prefix` VARCHAR(20) NULL AFTER `code`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='batch_code');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `batch_code` VARCHAR(64) NULL AFTER `prefix`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='max_discount_per_order');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `max_discount_per_order` DECIMAL(12,2) NULL AFTER `max_discount_amount`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='scope_type');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `scope_type` ENUM(\'all\',\'category\',\'product\') NOT NULL DEFAULT \'all\' AFTER `per_user_limit`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='customer_scope');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `customer_scope` ENUM(\'all\',\'new_customer\',\'vip\') NOT NULL DEFAULT \'all\' AFTER `scope_type`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='status');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `status` ENUM(\'draft\',\'scheduled\',\'active\',\'paused\',\'ended\') NOT NULL DEFAULT \'active\' AFTER `end_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='created_by');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `created_by` INT NULL AFTER `is_active`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='vouchers' AND COLUMN_NAME='updated_at');
SET @sql := IF(@col=0, 'ALTER TABLE `vouchers` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Backfill program_name & status from existing campaigns/vouchers
UPDATE `vouchers` v
LEFT JOIN `campaigns` c ON c.id = v.campaign_id
SET
    v.program_name = COALESCE(NULLIF(v.program_name, ''), c.name, v.description, CONCAT('Chương trình ', v.code)),
    v.status = CASE
        WHEN v.is_active = 0 THEN 'paused'
        WHEN NOW() > v.end_at THEN 'ended'
        WHEN NOW() < v.start_at THEN 'scheduled'
        ELSE 'active'
    END
WHERE v.program_name IS NULL OR v.program_name = '';

-- -------------------------------------------------------------------
-- 2. EXTEND `campaigns`
-- -------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='campaigns' AND COLUMN_NAME='max_discount_per_order');
SET @sql := IF(@col=0, 'ALTER TABLE `campaigns` ADD COLUMN `max_discount_per_order` DECIMAL(12,2) NULL AFTER `max_discount_amount`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='campaigns' AND COLUMN_NAME='scope_type');
SET @sql := IF(@col=0, 'ALTER TABLE `campaigns` ADD COLUMN `scope_type` ENUM(\'all\',\'category\',\'product\') NOT NULL DEFAULT \'all\' AFTER `min_margin`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='campaigns' AND COLUMN_NAME='customer_scope');
SET @sql := IF(@col=0, 'ALTER TABLE `campaigns` ADD COLUMN `customer_scope` ENUM(\'all\',\'new_customer\',\'vip\') NOT NULL DEFAULT \'all\' AFTER `scope_type`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -------------------------------------------------------------------
-- 3. EXTEND `promotion_products` TO SUPPORT `voucher_id` TOO
-- -------------------------------------------------------------------
ALTER TABLE `promotion_products` MODIFY COLUMN `campaign_id` INT NULL;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='promotion_products' AND COLUMN_NAME='voucher_id');
SET @sql := IF(@col=0, 'ALTER TABLE `promotion_products` ADD COLUMN `voucher_id` INT NULL AFTER `campaign_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @fk := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='promotion_products' AND CONSTRAINT_NAME='fk_pp_voucher');
SET @sql := IF(@fk=0, 'ALTER TABLE `promotion_products` ADD CONSTRAINT `fk_pp_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers`(`id`) ON DELETE CASCADE', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -------------------------------------------------------------------
-- 4. CREATE TABLE `promotion_categories`
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `promotion_categories` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT NULL,
    `voucher_id`  INT NULL,
    `category_id` INT NOT NULL,
    INDEX `idx_pc_voucher` (`voucher_id`),
    INDEX `idx_pc_campaign` (`campaign_id`),
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`voucher_id`)  REFERENCES `vouchers`(`id`)  ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 5. EXTEND `voucher_usages` (Audit trail + Guest phone + Single voucher per order)
-- -------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='voucher_usages' AND COLUMN_NAME='voucher_code');
SET @sql := IF(@col=0, 'ALTER TABLE `voucher_usages` ADD COLUMN `voucher_code` VARCHAR(50) NULL AFTER `voucher_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='voucher_usages' AND COLUMN_NAME='order_code');
SET @sql := IF(@col=0, 'ALTER TABLE `voucher_usages` ADD COLUMN `order_code` VARCHAR(20) NULL AFTER `order_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='voucher_usages' AND COLUMN_NAME='customer_phone');
SET @sql := IF(@col=0, 'ALTER TABLE `voucher_usages` ADD COLUMN `customer_phone` VARCHAR(20) NULL AFTER `user_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='voucher_usages' AND COLUMN_NAME='ip_address');
SET @sql := IF(@col=0, 'ALTER TABLE `voucher_usages` ADD COLUMN `ip_address` VARCHAR(45) NULL AFTER `customer_phone`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Enforce at most 1 active voucher usage per order
SET @idx := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='voucher_usages' AND INDEX_NAME='uk_voucher_usages_order');
SET @sql := IF(@idx=0, 'ALTER TABLE `voucher_usages` ADD UNIQUE KEY `uk_voucher_usages_order` (`order_id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -------------------------------------------------------------------
-- 6. EXTEND `orders` WITH `voucher_id` AND `voucher_snapshot`
-- -------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='voucher_id');
SET @sql := IF(@col=0, 'ALTER TABLE `orders` ADD COLUMN `voucher_id` INT NULL AFTER `voucher_code`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='voucher_snapshot');
SET @sql := IF(@col=0, 'ALTER TABLE `orders` ADD COLUMN `voucher_snapshot` TEXT NULL AFTER `voucher_id`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET FOREIGN_KEY_CHECKS = 1;

-- Upgrade legacy reviews table from 01_core_v2.sql
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `review_audit_logs`, `review_replies`, `review_images`, `reviews`;
SET FOREIGN_KEY_CHECKS=1;

-- === 18_reviews.sql ===
-- ===================================================================
-- BLOOMORA PRODUCT REVIEW & RATING SYSTEM MIGRATION
-- Database: bloomora_db
-- ===================================================================


SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------------
-- 1. TABLE: reviews
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
    `id`                   INT AUTO_INCREMENT PRIMARY KEY,
    `product_id`           INT NOT NULL,
    `order_id`             INT NOT NULL,
    `user_id`              INT NOT NULL,
    `customer_name`        VARCHAR(100) NOT NULL,
    `customer_avatar`      VARCHAR(255) NULL,
    `rating`               TINYINT NOT NULL,
    `title`                VARCHAR(200) NULL,
    `comment`              TEXT NULL,
    `flower_quality_tag`   VARCHAR(150) NULL COMMENT 'Tag nhanh: Hoa rất tươi, Đóng gói cẩn thận, Giống hình, Giao đúng giờ',
    `status`               ENUM('pending', 'approved', 'hidden', 'rejected') NOT NULL DEFAULT 'pending',
    `is_verified_purchase` TINYINT(1) NOT NULL DEFAULT 1,
    `rejection_reason`     VARCHAR(255) NULL,
    `moderated_by`         INT NULL,
    `moderated_at`         DATETIME NULL,
    `created_at`           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_order_product_user` (`order_id`, `product_id`, `user_id`),
    INDEX `idx_product_status` (`product_id`, `status`),
    INDEX `idx_rating` (`rating`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`product_id`)   REFERENCES `products`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`order_id`)     REFERENCES `orders`(`id`)   ON DELETE CASCADE,
    FOREIGN KEY (`user_id`)      REFERENCES `users`(`id`)    ON DELETE CASCADE,
    FOREIGN KEY (`moderated_by`) REFERENCES `users`(`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 2. TABLE: review_images
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `review_images` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `review_id`    INT NOT NULL,
    `image_path`   VARCHAR(255) NOT NULL,
    `image_status` ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_review_id` (`review_id`),
    FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 3. TABLE: review_replies (Official Shop Response)
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `review_replies` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `review_id`     INT NOT NULL,
    `user_id`       INT NOT NULL,
    `staff_name`    VARCHAR(100) NOT NULL,
    `reply_content` TEXT NOT NULL,
    `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_review_id` (`review_id`),
    FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 4. TABLE: review_audit_logs
-- -------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `review_audit_logs` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `review_id`  INT NOT NULL,
    `admin_id`   INT NOT NULL,
    `action`     VARCHAR(50) NOT NULL COMMENT 'approved, hidden, rejected, replied',
    `note`       VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_review_id` (`review_id`),
    FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`admin_id`)  REFERENCES `users`(`id`)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------
-- 5. SEED VERIFIED SAMPLE REVIEWS (Dựa trên sản phẩm thật đã giao)
-- -------------------------------------------------------------------

-- Cập nhật đơn hàng 1 của khách hàng 3 (Trần Tuấn Kiệt) sang 'completed' để có đơn hàng thật đã hoàn tất
UPDATE `orders` SET `order_status` = 'completed' WHERE `id` = 1;

-- Thêm 1 đánh giá mẫu đã duyệt cho sản phẩm 1 (Kệ Khai Trương Đại Cát Đại Lợi) từ đơn hàng 1 của user 3
INSERT INTO `reviews` (
    `id`, `product_id`, `order_id`, `user_id`, `customer_name`, `customer_avatar`,
    `rating`, `title`, `comment`, `flower_quality_tag`, `status`, `is_verified_purchase`,
    `moderated_by`, `moderated_at`
) VALUES (
    1, 1, 1, 3, 'Trần Tuấn Kiệt', NULL,
    5, 'Kệ hoa cực kỳ hoành tráng và tươi rói', 
    'Kệ hoa giao đúng giờ hẹn, hoa hướng dương nở to đều và màu vàng rất rực rỡ. Shop có gửi ảnh hoa thật qua Zalo trước khi giao nên mình rất an tâm. Khách mời khai trương ai cũng khen đẹp!',
    'Hoa tươi lâu, Giao đúng giờ, Giống hình 100%',
    'approved', 1, 1, NOW()
) ON DUPLICATE KEY UPDATE `status` = 'approved';

-- Phản hồi chính thức từ Shop cho review 1
INSERT INTO `review_replies` (`id`, `review_id`, `user_id`, `staff_name`, `reply_content`) VALUES
(1, 1, 1, 'Bloomora Florist', 'Dạ Bloomora chân thành cảm ơn anh Kiệt đã tin tưởng lựa chọn kệ hoa khai trương của tiệm! Chúc đối tác của anh khai trương hồng phát, vạn sự hanh thông ạ. Rất mong được phục vụ anh trong các dịp tới!')
ON DUPLICATE KEY UPDATE `reply_content` = VALUES(`reply_content`);

-- Đồng bộ điểm đánh giá ban đầu của Product 1
UPDATE `products` SET `rating` = 5.0, `reviews_count` = 1 WHERE `id` = 1;

SET FOREIGN_KEY_CHECKS = 1;

