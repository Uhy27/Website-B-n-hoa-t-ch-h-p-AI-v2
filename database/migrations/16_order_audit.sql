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
