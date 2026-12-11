-- ============================================================================
-- BLOOMORA - WISHLISTS TABLE MIGRATION (v9)
-- Tạo bảng `wishlists` lưu danh sách sản phẩm yêu thích của người dùng đã đăng nhập.
-- ============================================================================

USE `bloomora_db`;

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
